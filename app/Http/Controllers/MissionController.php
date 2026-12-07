<?php

namespace App\Http\Controllers;

use App\Services\Missions\Missions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Claims the reward of a mission; the missions themselves are shown in a popup on the dashboard. */
class MissionController extends Controller
{
    public function claim(Request $request, Missions $missions): RedirectResponse
    {
        $data = $request->validate(['scope' => ['required', 'in:daily,weekly,event'], 'mission' => ['required', 'string', 'max:30']]);
        $coins = $missions->claim($request->user('member'), $data['scope'], $data['mission']);

        return redirect()->route('member.profile')->with('mission_status', 'Hadiah misi diklaim: +'.number_format($coins, 0, ',', '.').' Poro Coin.')->with('mission_tab', $data['scope']);
    }
}
