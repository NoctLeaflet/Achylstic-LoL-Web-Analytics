<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\Shop\Shop;
use App\Services\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The shop of a logged-in member: buy titles and avatar frames. Wearing them is done in the profile settings. */
class ShopController extends Controller
{
    public function index(Request $request, Shop $shop, Wallet $wallet): View
    {
        /** @var Member $member */
        $member = $request->user('member');
        $wallet->ensureStart($member);

        return view('member.shop', ['member' => $member->fresh('player'), 'linked' => $member->player_id !== null] + $shop->overview($member));
    }

    public function buy(Request $request, Shop $shop): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', 'in:title,frame'], 'item' => ['required', 'string', 'max:40']]);
        $shop->buy($request->user('member'), $data['kind'], $data['item']);

        return redirect()->route('member.shop', ['tab' => $data['kind'] === 'frame' ? 'bingkai' : 'gelar'])->with('status', 'Item dibeli. Pasang di Pengaturan profil (ikon roda gigi di profilmu).');
    }

    /** Equipping lives on the profile: the settings pop-up lists what the member owns. */
    public function equip(Request $request, Shop $shop): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', 'in:title,frame'], 'item' => ['required', 'string', 'max:40']]);
        $shop->equip($request->user('member'), $data['kind'], $data['item']);

        return redirect()->route('member.profile', ['tampilan' => 1])->with('status', 'Terpasang.');
    }
}
