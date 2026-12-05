<?php

namespace App\Http\Controllers;

use App\Services\Stats\BestFive;
use App\Services\Stats\Lanes;
use Illuminate\View\View;

/** The best five of the group: friends who really played together, best record first. */
class FormationController extends Controller
{
    public function __invoke(BestFive $bestFive): View
    {
        $formation = $bestFive->build();
        $text = '';

        if ($best = $formation['best']) {
            $lines = array_map(fn (array $m) => (Lanes::LABELS[$m['position']] ?? '-').': '.$m['player']->name, $best['members']);
            $text = "🏆 Formasi 5 terbaik ({$best['wins']} menang, {$best['losses']} kalah)\n".implode("\n", $lines);
        }

        return view('formation', ['formation' => $formation, 'text' => $text]);
    }
}
