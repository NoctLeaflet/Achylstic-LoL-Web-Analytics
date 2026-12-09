<?php

namespace App\Http\Controllers;

use App\Enums\MatchQueue;
use App\Models\Player;
use App\Services\Stats\Lanes;
use App\Services\Stats\PlayerHeatmap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** The points of the heat map on the player page, loaded when the section is opened. */
class PlayerHeatmapController extends Controller
{
    public function __invoke(Request $request, Player $player, PlayerHeatmap $heatmap): JsonResponse
    {
        $role = $request->query('role');
        $champion = $request->query('champion');

        $mode = (string) $request->query('mode', 'early');
        $queue = MatchQueue::fromSlug($request->query('queue'));
        $role = is_string($role) && isset(Lanes::LABELS[$role]) ? $role : null;
        $champion = is_numeric($champion) ? (int) $champion : null;

        // Reading up to 100 timelines is the heavy part; a few minutes old is fine for a map of habits.
        $key = 'heatmap.'.implode('.', [$player->id, $mode, $queue?->value ?? 'all', $role ?? '-', $champion ?? '-']);

        return response()->json(Cache::remember($key, now()->addMinutes(10), fn () => $heatmap->for($player, $mode, $queue, $role, $champion)));
    }
}
