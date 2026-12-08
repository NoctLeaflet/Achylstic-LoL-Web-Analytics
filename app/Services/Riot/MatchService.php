<?php

namespace App\Services\Riot;

use App\Enums\MatchQueue;
use App\Events\MatchRecorded;
use App\Models\GameMatch;
use App\Models\Player;
use App\Services\Riot\Exceptions\RiotApiException;
use App\Services\Riot\Exceptions\RiotAuthException;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * match-v5: match id lists and match details.
 *
 * A finished match never changes, so a match id that already exists in the
 * database is never fetched again.
 */
class MatchService
{
    /** How many of the newest ids the quick check looks at (a few games between two runs at most). */
    public const QUICK_CHECK_COUNT = 5;

    public function __construct(
        private readonly RiotClient $riot,
        private readonly TimelineParser $timelines,
        private readonly DataDragonService $ddragon,
    ) {}

    /**
     * Most recent match ids of a player, newest first.
     *
     * @return list<string>
     */
    public function fetchMatchIds(string $puuid, int $count = 20, ?int $queueId = null, int $start = 0): array
    {
        $query = ['start' => $start, 'count' => $count];

        if ($queueId !== null) {
            $query = ['queue' => $queueId] + $query;
        }

        $ids = $this->riot->region('/lol/match/v5/matches/by-puuid/'.rawurlencode($puuid).'/ids', $query);

        return array_values(array_filter($ids ?? [], 'is_string'));
    }

    /**
     * @return array<string, mixed>|null raw match-v5 payload, null when Riot no longer has the match
     */
    public function fetchMatch(string $matchId): ?array
    {
        return $this->riot->region('/lol/match/v5/matches/'.rawurlencode($matchId));
    }

    /**
     * @return array<string, mixed>|null raw match-v5 timeline, null when Riot does not have it
     */
    public function fetchTimeline(string $matchId): ?array
    {
        return $this->riot->region('/lol/match/v5/matches/'.rawurlencode($matchId).'/timeline');
    }

    /**
     * Fetch the timeline of a stored match and keep the item purchases and skill
     * order of every participant. A match Riot has no timeline for is marked as
     * fetched too, so it is not asked for again.
     *
     * @return bool whether build data was stored
     */
    public function syncTimeline(GameMatch $match): bool
    {
        return $this->storeTimeline($match, $this->fetchTimeline($match->match_id));
    }

    /**
     * @param  array<string, mixed>|null  $timeline  raw timeline, null = not available
     * @return bool whether build data was stored
     */
    public function storeTimeline(GameMatch $match, ?array $timeline): bool
    {
        $builds = $timeline === null ? [] : $this->timelines->parse($timeline);
        $events = $timeline === null ? null : $this->timelines->events($timeline);

        DB::transaction(function () use ($match, $builds, $events) {
            foreach ($match->participants()->get() as $participant) {
                if (isset($builds[$participant->puuid])) {
                    $participant->update($builds[$participant->puuid]);
                }
            }

            $match->update(['timeline_fetched_at' => now(), 'timeline_events' => $events]);
        });

        return $builds !== [];
    }

    /**
     * Fetch and store the new matches of one player in every tracked game mode
     * (see MatchQueue::tracked()). $count applies to each mode separately.
     *
     * @return int number of matches stored
     */
    public function syncPlayer(Player $player, int $count = 20, bool $quick = false): int
    {
        $recent = [];

        if ($quick) {
            // One cheap request: the newest ids of every mode. When all of them are stored, or were
            // already seen to be games of a mode we do not track, there is nothing new and the
            // per-mode requests (one per tracked mode) are skipped.
            $recent = $this->fetchMatchIds($player->puuid, self::QUICK_CHECK_COUNT);
            $stored = GameMatch::whereIn('match_id', $recent)->pluck('match_id')->all();
            $unseen = array_filter(array_diff($recent, $stored), fn (string $id) => ! Cache::has($this->ignoredKey($id)));

            if ($unseen === []) {
                return 0;
            }
        }

        $stored = 0;
        $playerIdsByPuuid = Player::pluck('id', 'puuid')->all();

        foreach (MatchQueue::tracked() as $queue) {
            $ids = $this->fetchMatchIds($player->puuid, $count, $queue->queueId());

            if ($ids === []) {
                continue;
            }

            $known = GameMatch::whereIn('match_id', $ids)->pluck('match_id')->all();

            // Riot lists the newest match first. Store them oldest first so that
            // notifications and win streaks follow the order the games were played.
            foreach (array_reverse(array_values(array_diff($ids, $known))) as $matchId) {
                $payload = $this->fetchMatch($matchId);
                $match = $payload === null ? null : $this->store($payload, $playerIdsByPuuid);

                if ($match === null) {
                    continue;
                }

                $stored++;
                $this->fetchTimelineQuietly($match);
            }
        }

        // What is still not stored after a full pass belongs to a mode we do not track (Swiftplay, Arena...).
        // Remember it, so the quick check does not run the full pass again for the same games.
        foreach (array_diff($recent, GameMatch::whereIn('match_id', $recent)->pluck('match_id')->all()) as $id) {
            Cache::put($this->ignoredKey($id), true, now()->addDay());
        }

        return $stored;
    }

    private function ignoredKey(string $matchId): string
    {
        return "riot.untracked-match.{$matchId}";
    }

    /**
     * Best-effort timeline for a match that was just stored, so builds are there
     * right away. A hiccup is only logged: riot:sync-timelines picks the match up
     * later. An expired key still stops the sync.
     */
    private function fetchTimelineQuietly(GameMatch $match): void
    {
        if ($match->isRemake()) {
            return;
        }

        try {
            $this->syncTimeline($match);
        } catch (RiotAuthException $e) {
            throw $e;
        } catch (RiotApiException $e) {
            Log::warning('Could not fetch the match timeline, will retry later', ['match_id' => $match->match_id, 'status' => $e->status]);
        }
    }

    /**
     * Persist a match and all of its participants. Participants that belong to
     * one of our players get their player_id filled in.
     *
     * @param  array<string, mixed>  $payload  raw match-v5 response
     * @param  array<string, int>  $playerIdsByPuuid
     * @return GameMatch|null null when the payload is malformed or the match was stored concurrently
     */
    public function store(array $payload, array $playerIdsByPuuid = []): ?GameMatch
    {
        $matchId = $payload['metadata']['matchId'] ?? null;
        $info = $payload['info'] ?? null;

        if (! is_string($matchId) || ! is_array($info) || empty($info['participants'])) {
            Log::warning('Skipping malformed Riot match payload', ['match_id' => is_string($matchId) ? $matchId : null]);

            return null;
        }

        // Built before the transaction: the champion names may need a request to Data Dragon.
        $rows = array_map(fn (array $participant) => $this->participantRow($participant, $playerIdsByPuuid), $info['participants']);

        try {
            $match = DB::transaction(function () use ($matchId, $info, $rows) {
                $match = GameMatch::create([
                    'match_id' => $matchId,
                    'queue_id' => (int) ($info['queueId'] ?? 0),
                    'game_version' => $info['gameVersion'] ?? null,
                    'game_mode' => $info['gameMode'] ?? null,
                    'game_duration' => (int) ($info['gameDuration'] ?? 0),
                    'game_start_at' => Carbon::createFromTimestampMs((int) ($info['gameStartTimestamp'] ?? 0)),
                ]);

                $match->participants()->createMany($rows);

                return $match;
            });
        } catch (UniqueConstraintViolationException) {
            // Another process stored this match first; the data is identical.
            return null;
        }

        // After the commit, so listeners see the match with all its participants.
        MatchRecorded::dispatch($match);

        return $match;
    }

    /** Ping names of match-v5 that are kept (only the ones that were used). */
    private const PING_KEYS = ['allInPings', 'assistMePings', 'basicPings', 'commandPings', 'dangerPings', 'enemyMissingPings', 'enemyVisionPings', 'getBackPings', 'holdPings', 'needVisionPings', 'onMyWayPings', 'pushPings', 'visionClearedPings'];

    /**
     * The extra numbers of the build panel: wards killed, control wards, casts per ability and the used pings.
     *
     * @param  array<string, mixed>  $p  one entry of info.participants
     * @return array<string, mixed>
     */
    private function detailRow(array $p): array
    {
        $pings = [];

        foreach (self::PING_KEYS as $key) {
            if ((int) ($p[$key] ?? 0) > 0) {
                $pings[$key] = (int) $p[$key];
            }
        }

        return [
            'damage_to_objectives' => (int) ($p['damageDealtToObjectives'] ?? 0),
            'wards_killed' => (int) ($p['wardsKilled'] ?? 0),
            'control_wards_bought' => (int) ($p['visionWardsBoughtInGame'] ?? 0),
            'spell_casts' => [
                'q' => (int) ($p['spell1Casts'] ?? 0), 'w' => (int) ($p['spell2Casts'] ?? 0),
                'e' => (int) ($p['spell3Casts'] ?? 0), 'r' => (int) ($p['spell4Casts'] ?? 0),
                'd' => (int) ($p['summoner1Casts'] ?? 0), 'f' => (int) ($p['summoner2Casts'] ?? 0),
            ],
            'pings' => $pings,
        ];
    }

    /**
     * Fill the extra numbers of a stored match again from Riot (for matches stored before they were kept).
     *
     * @param  array<string, mixed>  $payload  raw match-v5 response
     */
    public function storeDetails(GameMatch $match, array $payload): void
    {
        $rows = [];

        foreach ($payload['info']['participants'] ?? [] as $p) {
            $rows[(string) ($p['puuid'] ?? '')] = $this->detailRow($p);
        }

        DB::transaction(function () use ($match, $rows) {
            foreach ($match->participants()->get() as $participant) {
                if (isset($rows[$participant->puuid])) {
                    $participant->update($rows[$participant->puuid]);
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>  $p  one entry of info.participants
     * @param  array<string, int>  $playerIdsByPuuid
     * @return array<string, mixed>
     */
    private function participantRow(array $p, array $playerIdsByPuuid): array
    {
        $puuid = (string) ($p['puuid'] ?? '');

        return [
            'player_id' => $playerIdsByPuuid[$puuid] ?? null,
            'puuid' => $puuid,
            'riot_id_name' => $p['riotIdGameName'] ?? $p['summonerName'] ?? null,
            'riot_id_tag' => $p['riotIdTagline'] ?? null,
            'champion_id' => (int) ($p['championId'] ?? 0),
            // match-v5 sends the internal name ("MonkeyKing", "Khazix"); keep the one players know.
            'champion_name' => $this->ddragon->championNames()[(int) ($p['championId'] ?? 0)] ?? (string) ($p['championName'] ?? ''),
            'team_id' => (int) ($p['teamId'] ?? 0),
            'team_position' => ($p['teamPosition'] ?? '') ?: null,
            'win' => (bool) ($p['win'] ?? false),
            'kills' => (int) ($p['kills'] ?? 0),
            'deaths' => (int) ($p['deaths'] ?? 0),
            'assists' => (int) ($p['assists'] ?? 0),
            'penta_kills' => (int) ($p['pentaKills'] ?? 0),
            'total_minions_killed' => (int) ($p['totalMinionsKilled'] ?? 0),
            'neutral_minions_killed' => (int) ($p['neutralMinionsKilled'] ?? 0),
            'gold_earned' => (int) ($p['goldEarned'] ?? 0),
            'total_damage_dealt_to_champions' => (int) ($p['totalDamageDealtToChampions'] ?? 0),
            'damage_taken' => (int) ($p['totalDamageTaken'] ?? 0),
            'vision_score' => (int) ($p['visionScore'] ?? 0),
            'wards_placed' => (int) ($p['wardsPlaced'] ?? 0),
            ...$this->detailRow($p),
            'items' => array_map(fn (int $slot) => (int) ($p["item{$slot}"] ?? 0), range(0, 6)),
            'summoner_spells' => [(int) ($p['summoner1Id'] ?? 0), (int) ($p['summoner2Id'] ?? 0)],
            'perks' => $p['perks'] ?? null,
        ];
    }
}
