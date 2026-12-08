<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\Betting\Bets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Placing a bet from the popup on the Live page. */
class BetController extends Controller
{
    public function store(Request $request, Bets $bets): RedirectResponse
    {
        $data = $request->validate([
            'live_game' => ['required', 'integer'],
            'side' => ['required', 'in:win,lose'],
            'stake' => ['required', 'integer', 'min:1'],
        ], [
            'stake.required' => 'Isi besar taruhan.',
            'stake.integer' => 'Besar taruhan harus berupa angka.',
        ]);

        /** @var Member $member */
        $member = $request->user('member');
        $bet = $bets->place($member, (int) $data['live_game'], $data['side'], (int) $data['stake']);

        return redirect()->route('live')
            ->with('bet_status', 'Taruhan dipasang: '.$bet->player->name.($bet->side === 'win' ? ' menang' : ' kalah').' · '.number_format($bet->stake, 0, ',', '.').' Poro Coin di odds '.number_format($bet->odds, 2, ',', '.').'x.');
    }
}
