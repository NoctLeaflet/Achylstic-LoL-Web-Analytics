<?php

namespace App\Services\Stats;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * "Rekor grup": the most of everything any friend ever did, over every stored
 * match (remakes excluded). Scoring all matches is heavy, so the result is kept
 * until a new match is stored.
 */
final class GroupRecords
{
    public function __construct(private readonly MatchScore $scores) {}

    /**
     * @return list<array{key: string, title: string, value: string, player: Player, champion_id: int, champion_name: string, date: Carbon}>
     */
    public function build(): array
    {
        $players = Player::active()->get()->keyBy('id');

        if ($players->isEmpty()) {
            return [];
        }

        $signature = GameMatch::query()->count().':'.GameMatch::query()->max('id').':'.$players->keys()->implode(',');
        $stored = Cache::get('group.records');

        if (! is_array($stored) || ($stored['signature'] ?? null) !== $signature) {
            $stored = ['signature' => $signature, 'records' => $this->compute($players->keys()->all())];
            Cache::forever('group.records', $stored);
        }

        $games = MatchParticipant::query()
            ->whereIn('id', array_column($stored['records'], 'participant_id'))
            ->with('gameMatch')
            ->get()
            ->keyBy('id');

        return collect($stored['records'])
            ->filter(fn (array $record) => $games->has($record['participant_id']))
            ->map(function (array $record) use ($games, $players) {
                $game = $games[$record['participant_id']];

                return [
                    'key' => $record['key'],
                    'title' => $record['title'],
                    'value' => $record['value'],
                    'player' => $players[$game->player_id],
                    'champion_id' => $game->champion_id,
                    'champion_name' => $game->champion_name,
                    'date' => $game->gameMatch->game_start_at,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $playerIds
     * @return list<array{key: string, title: string, value: string, participant_id: int}>
     */
    private function compute(array $playerIds): array
    {
        $rows = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', $playerIds)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->orderBy('matches.game_start_at')
            ->orderBy('matches.id')
            ->toBase()
            ->get([
                'match_participants.id', 'match_participants.match_id', 'match_participants.player_id', 'match_participants.win',
                'match_participants.kills', 'match_participants.deaths', 'match_participants.assists',
                'match_participants.total_damage_dealt_to_champions as damage',
            ]);

        if ($rows->isEmpty()) {
            return [];
        }

        // The first to reach a number keeps the record.
        $most = fn (string $column) => $rows->reduce(fn ($best, $row) => $best === null || $row->{$column} > $best->{$column} ? $row : $best);
        $kills = $most('kills');
        $assists = $most('assists');
        $damage = $most('damage');
        $deaths = $most('deaths');

        [$scoreRow, $score] = $this->bestScore($rows, $playerIds);
        [$streakRow, $streak] = $this->longestWinStreak($rows);

        $records = [
            ['key' => 'kills', 'title' => 'Kill terbanyak', 'value' => "{$kills->kills} kill", 'participant_id' => $kills->id],
            ['key' => 'assists', 'title' => 'Assist terbanyak', 'value' => "{$assists->assists} assist", 'participant_id' => $assists->id],
            ['key' => 'damage', 'title' => 'Damage tertinggi', 'value' => number_format($damage->damage / 1000, 1, '.', '').'k', 'participant_id' => $damage->id],
            ['key' => 'score', 'title' => 'Skor tertinggi', 'value' => (string) $score, 'participant_id' => $scoreRow],
        ];

        if ($streak >= 2) {
            $records[] = ['key' => 'streak', 'title' => 'Win streak terpanjang', 'value' => "{$streak} beruntun", 'participant_id' => $streakRow];
        }

        $records[] = ['key' => 'deaths', 'title' => 'Mati terbanyak', 'value' => "{$deaths->deaths} kali", 'participant_id' => $deaths->id];

        return $records;
    }

    /**
     * A score never changes, so only matches stored since the last time are scored
     * (all of them again when the group changes).
     *
     * @param  Collection<int, object>  $rows
     * @param  list<int>  $playerIds
     * @return array{0: int, 1: int} participant id and score
     */
    private function bestScore(Collection $rows, array $playerIds): array
    {
        $ours = $rows->pluck('id')->flip();
        $group = implode(',', $playerIds);
        $known = Cache::get('group.records.score');
        $usable = is_array($known) && ($known['group'] ?? null) === $group && $ours->has($known['participant_id']);
        $best = $usable ? [$known['participant_id'], $known['score']] : [(int) $rows->first()->id, -1];
        $scoredUpTo = $usable ? $known['upto'] : 0;

        foreach ($rows->pluck('match_id')->unique()->filter(fn ($id) => $id > $scoredUpTo)->chunk(200) as $matchIds) {
            foreach ($this->scores->forMatches($matchIds->values()->all()) as $participantId => $result) {
                if ($ours->has($participantId) && $result['score'] > $best[1]) {
                    $best = [$participantId, $result['score']];
                }
            }
        }

        Cache::forever('group.records.score', [
            'group' => $group, 'upto' => $rows->max('match_id'), 'participant_id' => $best[0], 'score' => $best[1],
        ]);

        return $best;
    }

    /**
     * @param  Collection<int, object>  $rows  oldest first
     * @return array{0: int, 1: int} participant id of the last win of the run, and its length
     */
    private function longestWinStreak(Collection $rows): array
    {
        $running = [];
        $best = [(int) $rows->first()->id, 0];

        foreach ($rows as $row) {
            $running[$row->player_id] = $row->win ? ($running[$row->player_id] ?? 0) + 1 : 0;

            if ($running[$row->player_id] > $best[1]) {
                $best = [(int) $row->id, $running[$row->player_id]];
            }
        }

        return $best;
    }
}
