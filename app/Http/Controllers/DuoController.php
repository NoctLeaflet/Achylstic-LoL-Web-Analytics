<?php

namespace App\Http\Controllers;

use App\Enums\MatchQueue;
use App\Services\Stats\Synergy;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The Synergy page: which friends do best on the same team. */
class DuoController extends Controller
{
    private const SORTS = ['winrate' => 'Winrate', 'games' => 'Paling sering', 'worst' => 'Perlu terapi'];

    public function __invoke(Request $request, Synergy $synergy): View
    {
        $mode = MatchQueue::fromSlug($request->query('mode'));
        $mode = in_array($mode, MatchQueue::tracked(), true) ? $mode : null;
        $sort = $request->query('sort');
        $sort = is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'winrate';

        $data = $synergy->build($mode);
        $numbered = collect($data['ranked'])->map(fn (array $pair, int $index) => $pair + ['place' => $index + 1]);

        $list = match ($sort) {
            'games' => $numbered->sortByDesc('games'),
            'worst' => $numbered->reverse(),
            default => $numbered->slice(3),   // the best three are on the podium
        };

        return view('duos', $data + [
            'list' => $list->values()->all(),
            'sort' => $sort,
            'sorts' => self::SORTS,
            'minGames' => Synergy::MIN_GAMES,
            'mode' => $mode,
            'modes' => MatchQueue::tracked(),
        ]);
    }
}
