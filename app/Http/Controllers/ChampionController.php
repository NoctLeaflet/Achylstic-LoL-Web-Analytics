<?php

namespace App\Http\Controllers;

use App\Enums\MatchQueue;
use App\Services\Discord\QuipPicker;
use App\Services\Stats\ChampionStats;
use App\Services\Stats\Lanes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * What the group plays: champion cards (filtered by lane, sorted by games,
 * winrate or KDA) under four highlights, and each player's favourite champion.
 */
class ChampionController extends Controller
{
    private const SORTS = ['games' => 'Paling sering', 'winrate' => 'Winrate', 'kda' => 'KDA'];

    /** Cards shown before "Tampilkan semua". */
    private const FIRST_CARDS = 12;

    public function __invoke(Request $request, ChampionStats $stats, QuipPicker $picker): View
    {
        $mode = MatchQueue::fromSlug($request->query('mode'));
        $mode = in_array($mode, MatchQueue::tracked(), true) ? $mode : null;
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'games';

        $lanes = collect(Lanes::LABELS)->mapWithKeys(fn (string $label, string $position) => [strtolower($label) => $position])->all();
        $lane = array_key_exists((string) $request->query('lane'), $lanes) ? (string) $request->query('lane') : null;

        $champions = collect($stats->forGroup($mode));
        $enough = $champions->filter(fn (array $c) => $c['games'] >= ChampionStats::MIN_GAMES_FOR_HIGHLIGHT);
        $best = fn (string $key) => $enough
            ->sort(fn (array $a, array $b) => [$b[$key], $b['games'], $a['champion_name']] <=> [$a[$key], $a['games'], $b['champion_name']])
            ->first();

        // The champion with the most defeats left over after its wins.
        $worst = $enough
            ->filter(fn (array $c) => $c['winrate'] < 50)
            ->sort(fn (array $a, array $b) => [$b['games'] - 2 * $b['wins'], $b['games'], $a['champion_name']] <=> [$a['games'] - 2 * $a['wins'], $a['games'], $b['champion_name']])
            ->first();

        $highlights = ['mostPlayed' => $best('games'), 'bestWinrate' => $best('winrate'), 'bestKda' => $best('kda'), 'worst' => $worst];

        // Winrate and KDA lists hide champions with too few games; the games list shows all.
        $list = ($sort === 'games' ? $champions : $enough)
            ->when($lane !== null, fn ($list) => $list->where('lane', $lanes[$lane]));

        return view('champions', $highlights + [
            'champions' => $list
                ->sort(fn (array $a, array $b) => [$b[$sort], $b['games'], $a['champion_name']] <=> [$a[$sort], $a['games'], $b['champion_name']])
                ->values()
                ->all(),
            'quips' => collect($highlights)->filter()->map(fn (array $c, string $kind) => $this->joke($picker, $kind, $c['champion_id']))->all(),
            'favourites' => $stats->favourites($mode),
            'minGames' => ChampionStats::MIN_GAMES_FOR_HIGHLIGHT,
            'firstCards' => self::FIRST_CARDS,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'lane' => $lane,
            'lanes' => $lanes,
            'mode' => $mode,
            'modes' => MatchQueue::tracked(),
            'total' => $champions->count(),
        ]);
    }

    /** A line about a highlighted champion; it stays while the champion keeps the spot. */
    private function joke(QuipPicker $picker, string $kind, int $championId): ?string
    {
        return Cache::remember(
            "champion.quip.{$kind}.{$championId}",
            now()->addDays(30),
            fn () => $picker->pick(["champion_{$kind}"], []),
        );
    }
}
