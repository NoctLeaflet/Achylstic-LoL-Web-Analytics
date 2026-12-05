<?php

namespace App\Http\Controllers;

use App\Services\Stats\MonthlyRecap;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** One month of the group as cards; /bulanan?bulan=2026-11 picks the month. */
class MonthlyController extends Controller
{
    public function __invoke(Request $request, MonthlyRecap $recap): View
    {
        $months = $recap->months();
        $asked = $request->query('bulan');
        $month = in_array($asked, $months, true) ? $asked : $recap->defaultMonth($months);

        return view('monthly', ['months' => $months, 'selected' => $month, 'recap' => $recap->build($month)]);
    }
}
