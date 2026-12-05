<?php

namespace App\Services\Stats;

use App\Models\GameMatch;
use App\Models\MatchParticipant;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Services\Discord\QuipPicker;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The jokes shown next to a player on the website. They stay the same until the
 * player has new data (a new match, or a new rank snapshot), so everybody sees
 * the same line and a page reload does not change it.
 *
 * Each joke has a tone: "bad" (something dropped), "good" (going well) or "flat".
 */
final class PlayerQuips
{
    public const PER_PLAYER = 2;

    public function __construct(
        private readonly PlayerMood $moods,
        private readonly QuipPicker $picker,
    ) {}

    /**
     * @param  Collection<int, Player>  $players
     * @return array<int, list<array{tone: string, text: string}>> by player id
     */
    public function forPlayers(Collection $players): array
    {
        $ids = $players->pluck('id')->all();
        $signatures = $this->signatures($ids);
        $result = [];

        foreach ($players as $player) {
            $key = "player.quips.{$player->id}";
            $signature = $signatures[$player->id];
            $stored = Cache::get($key);

            if (! is_array($stored) || ($stored['signature'] ?? null) !== $signature) {
                $stored = ['signature' => $signature, 'jokes' => $this->write($player)];
                Cache::forever($key, $stored);
            }

            $result[$player->id] = $stored['jokes'];
        }

        return $result;
    }

    /** @return list<array{tone: string, text: string}> */
    public function for(Player $player): array
    {
        return $this->forPlayers(collect([$player]))[$player->id];
    }

    /**
     * The newest match and rank snapshot of every player: it changes exactly when there is news.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function signatures(array $ids): array
    {
        $matches = MatchParticipant::query()
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->whereIn('match_participants.player_id', $ids)
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->groupBy('match_participants.player_id')
            ->selectRaw('match_participants.player_id as player_id, MAX(match_participants.id) as newest')
            ->toBase()
            ->pluck('newest', 'player_id');

        $snapshots = RankSnapshot::query()
            ->whereIn('player_id', $ids)
            ->groupBy('player_id')
            ->selectRaw('player_id, MAX(id) as newest')
            ->toBase()
            ->pluck('newest', 'player_id');

        $signatures = [];

        foreach ($ids as $id) {
            $signatures[$id] = ($matches[$id] ?? 0).':'.($snapshots[$id] ?? 0);
        }

        return $signatures;
    }

    /** @return list<array{tone: string, text: string}> */
    private function write(Player $player): array
    {
        $mood = $this->moods->of($player);

        [$topics, $tone] = match (true) {
            $mood['bad'] !== [] => [$mood['bad'], 'bad'],
            $mood['good'] !== [] => [$mood['good'], 'good'],
            default => [[[$mood['trend'] === null ? 'cek_new' : 'cek_stable', []]], 'flat'],
        };

        $used = [];
        $jokes = [];

        foreach (array_slice($topics, 0, self::PER_PLAYER) as [$category, $values]) {
            $line = $this->picker->pick([$category], ['name' => $player->name] + $values, $used);

            if ($line !== null) {
                $jokes[] = ['tone' => $tone, 'text' => $line];
            }
        }

        return $jokes;
    }
}
