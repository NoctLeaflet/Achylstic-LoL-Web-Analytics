<?php

namespace App\Http\Controllers;

use App\Services\Stats\WeeklySummary;
use Illuminate\View\View;

/** The card of the week, meant to be screenshotted and shared. */
class SummaryController extends Controller
{
    public function __invoke(WeeklySummary $summary): View
    {
        return view('summary', ['summary' => $summary->build()]);
    }
}
