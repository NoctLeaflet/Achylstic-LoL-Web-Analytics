<?php

namespace App\Http\Controllers;

use App\Services\Challenges\WeeklyChallenges;
use App\Services\Stats\ServerActivity;
use Illuminate\View\View;

/** The missions of this week, last week's winners and every badge won so far. */
class ChallengeController extends Controller
{
    public function __invoke(WeeklyChallenges $challenges): View
    {
        $now = now()->setTimezone(ServerActivity::TIMEZONE);
        $week = $challenges->weekOf($now);
        $left = max((int) $now->diffInHours($week->addWeek()), 0);

        return view('challenges', [
            'week' => $week,
            'daysLeft' => intdiv($left, 24),
            'hoursLeft' => $left % 24,
            'missions' => $challenges->standings($week),
            'winners' => $challenges->winners($week->subWeek()),
            'board' => $challenges->board(),
        ]);
    }
}
