<?php

namespace App\Http\Controllers;

use App\Enums\MatchQueue;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Services\Stats\Duel;
use App\Services\Stats\RankScore;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Two friends against each other; the address keeps the choice, so it can be shared. */
class DuelController extends Controller
{
    /** Modes offered; ARAM is left out of duels. */
    private const MODES = [MatchQueue::Solo, MatchQueue::Flex, MatchQueue::Normal];

    public function __invoke(Request $request, Duel $duel): View
    {
        $players = Player::active()->orderBy('id')->get();
        $a = $players->firstWhere('id', (int) $request->query('a'));
        $b = $players->firstWhere('id', (int) $request->query('b'));
        $allTime = $request->query('period') === 'all';
        $mode = MatchQueue::fromSlug($request->query('mode'));
        $mode = in_array($mode, self::MODES, true) ? $mode : null;
        $result = $a && $b && ! $a->is($b)
            ? $duel->between($a, $b, $allTime ? null : Duel::RECENT_DAYS, $mode)
            : null;

        return view('duel', [
            'players' => $players,
            'a' => $a,
            'b' => $b,
            'allTime' => $allTime,
            'mode' => $mode,
            'modes' => self::MODES,
            'duel' => $result,
            'ranks' => ['a' => $this->rank($a), 'b' => $this->rank($b)],
        ]);
    }

    /** The newest Solo/Duo rank, otherwise Flex. */
    private function rank(?Player $player): ?string
    {
        if ($player === null) {
            return null;
        }

        $snapshot = RankSnapshot::query()
            ->where('player_id', $player->id)
            ->orderByRaw("CASE WHEN queue_type = 'RANKED_SOLO_5x5' THEN 0 ELSE 1 END")
            ->orderByDesc('captured_at')
            ->orderByDesc('id')
            ->first();

        return $snapshot ? RankScore::label($snapshot->tier, $snapshot->rank, $snapshot->league_points) : null;
    }
}
