<?php

namespace App\Http\Controllers;

use App\Services\Stats\HomeOverview;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(HomeOverview $overview): View
    {
        $totals = $overview->totals();

        return view('home', [
            'playerCount' => $totals['players'],
            'matchCount' => $totals['matches'],
            'hours' => $totals['hours'],
            'kills' => $totals['kills'],
            'live' => $overview->live(),
            'highlights' => $overview->highlights(),
            'podium' => $overview->podium(),
            'recent' => $overview->recent(),
            'lastGameEndedAt' => $overview->lastGameEndedAt(),
        ]);
    }
}
