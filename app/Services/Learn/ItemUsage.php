<?php

namespace App\Services\Learn;

use App\Models\GameMatch;
use App\Models\Player;
use App\Services\Riot\DataDragonService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Which champions end a game with an item, and which of the friends bought it.
 *
 * It counts the final items of every participant of the stored matches (not
 * only the friends), so it says what happens in the games this group plays,
 * not in the whole world. Remakes do not count. The result is kept until a new
 * participant is stored.
 */
final class ItemUsage
{
    /** An item used fewer times than this says too little about champions. */
    public const MIN_USES = 5;

    public const SHOWN_CHAMPIONS = 6;

    /** Champions that bought the item only once are noise. */
    private const MIN_CHAMPION_GAMES = 2;

    private const KEPT_CHAMPIONS = 12;

    public function __construct(private readonly DataDragonService $ddragon) {}

    /** Matches the numbers come from. */
    public function games(): int
    {
        return $this->usage()['games'];
    }

    /**
     * @return array{
     *     uses: int,
     *     enough: bool,
     *     champions: list<array{champion_id: int, name: string, games: int, winrate: int}>,
     *     friends: list<array{player: Player, count: int}>
     * }
     */
    public function forItem(int $itemId): array
    {
        $item = $this->usage()['items'][$itemId] ?? ['uses' => 0, 'champions' => [], 'players' => []];
        $enough = $item['uses'] >= self::MIN_USES;
        $names = $this->ddragon->championNames();

        $champions = $enough
            ? collect($item['champions'])
                ->filter(fn (array $c) => $c['games'] >= self::MIN_CHAMPION_GAMES)
                ->sortByDesc('games')
                ->take(self::SHOWN_CHAMPIONS)
                ->map(fn (array $c, int $id) => [
                    'champion_id' => $id,
                    'name' => $names[$id] ?? $c['name'],
                    'games' => $c['games'],
                    'winrate' => (int) round($c['wins'] / $c['games'] * 100),
                ])
                ->values()
                ->all()
            : [];

        $buyers = collect($item['players'])->sortDesc()->take(5);
        $players = Player::query()->whereIn('id', $buyers->keys())->get()->keyBy('id');

        return [
            'uses' => $item['uses'],
            'enough' => $enough,
            'champions' => $champions,
            'friends' => $buyers
                ->filter(fn (int $count, int $id) => $players->has($id))
                ->map(fn (int $count, int $id) => ['player' => $players[$id], 'count' => $count])
                ->values()
                ->all(),
        ];
    }

    /** @return array{games: int, items: array<int, array{uses: int, champions: array<int, array{name: string, games: int, wins: int}>, players: array<int, int>}>} */
    private function usage(): array
    {
        $signature = DB::table('match_participants')->selectRaw('COUNT(*) as total, COALESCE(MAX(id), 0) as newest')->first();
        $signature = "{$signature->total}:{$signature->newest}";

        $stored = Cache::get('learn.item-usage');

        if (is_array($stored) && ($stored['signature'] ?? null) === $signature) {
            return $stored['data'];
        }

        $data = $this->count();
        Cache::forever('learn.item-usage', ['signature' => $signature, 'data' => $data]);

        return $data;
    }

    /** @return array{games: int, items: array<int, array<string, mixed>>} */
    private function count(): array
    {
        $items = [];

        DB::table('match_participants')
            ->join('matches', 'matches.id', '=', 'match_participants.match_id')
            ->where('matches.game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)
            ->select('match_participants.id as pid', 'match_participants.champion_id', 'match_participants.champion_name', 'match_participants.win', 'match_participants.player_id', 'match_participants.items')
            ->chunkById(2000, function ($rows) use (&$items) {
                foreach ($rows as $row) {
                    $bought = json_decode((string) $row->items, true);

                    foreach (array_unique(array_filter(is_array($bought) ? $bought : [])) as $itemId) {
                        $itemId = (int) $itemId;
                        $items[$itemId]['uses'] = ($items[$itemId]['uses'] ?? 0) + 1;

                        $champion = $items[$itemId]['champions'][(int) $row->champion_id] ?? ['name' => (string) $row->champion_name, 'games' => 0, 'wins' => 0];
                        $champion['games']++;
                        $champion['wins'] += $row->win ? 1 : 0;
                        $items[$itemId]['champions'][(int) $row->champion_id] = $champion;

                        if ($row->player_id !== null) {
                            $items[$itemId]['players'][(int) $row->player_id] = ($items[$itemId]['players'][(int) $row->player_id] ?? 0) + 1;
                        }
                    }
                }
            }, 'match_participants.id', 'pid');

        // Keep what is shown, so the cached copy stays small.
        foreach ($items as $itemId => $item) {
            uasort($item['champions'], fn (array $a, array $b) => $b['games'] <=> $a['games']);
            $items[$itemId]['champions'] = array_slice($item['champions'], 0, self::KEPT_CHAMPIONS, true);
            $items[$itemId]['players'] = $item['players'] ?? [];
        }

        return [
            'games' => GameMatch::query()->where('game_duration', '>=', GameMatch::REMAKE_MAX_DURATION_SECONDS)->count(),
            'items' => $items,
        ];
    }
}
