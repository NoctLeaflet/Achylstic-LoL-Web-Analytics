<?php

namespace App\Http\Controllers;

use App\Services\Predictions\Predictions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Saves the weekly guess of a logged-in member; the popup itself lives on other pages. */
class PredictionController extends Controller
{
    public function store(Request $request, Predictions $predictions): RedirectResponse
    {
        $data = $request->validate(['player' => ['required', 'integer']]);
        $guess = $predictions->pick($request->user('member'), (int) $data['player']);

        return back()->with('prediction_status', 'Tebakanmu tersimpan: '.$guess->player->name.'.');
    }
}
