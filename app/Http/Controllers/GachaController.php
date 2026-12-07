<?php

namespace App\Http\Controllers;

use App\Models\GachaPull;
use App\Models\Member;
use App\Services\Gacha\Gacha;
use App\Services\Gacha\GachaUnavailable;
use App\Services\Wallet\InsufficientCoins;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Gacha Poro: pull icons and banners with Poro Coin. Open to read, a member account is needed to pull. */
class GachaController extends Controller
{
    private const TABS = ['tarik', 'koleksi', 'riwayat'];

    public function show(Request $request, Gacha $gacha): View
    {
        /** @var Member|null $member */
        $member = $request->user('member');
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'tarik';

        return view('fun.gacha', [
            'member' => $member,
            'tab' => $tab,
            'rarities' => config('gacha.rarities'),
            'cost' => $gacha->cost(1),
            'tenCost' => $gacha->cost(10),
            'pity' => (int) config('gacha.pity'),
            'pityLeft' => $member ? $gacha->pityLeft($member) : (int) config('gacha.pity'),
            'collection' => $member ? $gacha->collection($member) : null,
            'history' => $member && $tab === 'riwayat'
                ? GachaPull::where('member_id', $member->id)->orderByDesc('id')->limit(40)->get()->map(fn (GachaPull $pull) => $gacha->item($pull->kind, $pull->ref, $pull->name) + ['is_new' => $pull->is_new, 'refund' => $pull->refund, 'at' => $pull->created_at])->all()
                : [],
            'recent' => $member
                ? GachaPull::where('member_id', $member->id)->orderByDesc('id')->limit(6)->get()->map(fn (GachaPull $pull) => $gacha->item($pull->kind, $pull->ref, $pull->name))->all()
                : [],
            'result' => session('gacha'),
        ]);
    }

    public function pull(Request $request, Gacha $gacha): RedirectResponse
    {
        $data = $request->validate(['count' => ['required', 'integer', 'in:1,10']]);

        /** @var Member $member */
        $member = $request->user('member');

        try {
            $result = $gacha->pull($member, (int) $data['count']);
        } catch (InsufficientCoins) {
            return redirect()->route('fun.gacha')->withErrors(['gacha' => 'Poro Coin kamu belum cukup untuk tarikan ini.']);
        } catch (GachaUnavailable) {
            return redirect()->route('fun.gacha')->withErrors(['gacha' => 'Data Dragon belum terjangkau, koinmu tidak dipotong. Coba lagi nanti.']);
        }

        return redirect()->route('fun.gacha')->with('gacha', $result);
    }
}
