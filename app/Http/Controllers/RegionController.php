<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\RegionDuel;
use App\Services\Regions\Duels;
use App\Services\Regions\Regions;
use App\Services\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The map of regions, buying and upgrading them, attacking, and the Duel Performa page. */
class RegionController extends Controller
{
    public function index(Request $request, Regions $regions, Duels $duels): View
    {
        $duels->settleDue();
        /** @var Member|null $member */
        $member = $request->user('member');

        if ($member) {
            app(Wallet::class)->ensureStart($member);
        }

        $list = $regions->overview($member);
        $mine = collect($list)->where('mine', true);

        return view('regions.index', [
            'regions' => $list,
            'member' => $member,
            'linked' => $member?->player_id !== null,
            'weekly' => (int) $mine->sum('income'),
            'accrued' => (int) $mine->sum('accrued'),
            'owned' => $mine->count(),
            'cap' => (int) config('regions.income_cap_days'),
            'rules' => config('regions'),
        ]);
    }

    public function duel(Request $request, Duels $duels, Regions $regions, string $region): View
    {
        abort_unless(isset($regions->catalog()[$region]), 404);
        $duels->settleDue();

        $current = RegionDuel::with(['challenger', 'owner'])->where('region', $region)->orderByDesc('id')->first();
        $history = RegionDuel::with(['challenger', 'owner'])->where('region', $region)->where('status', RegionDuel::FINISHED)->orderByDesc('id')->limit(10)->get();

        return view('regions.duel', [
            'key' => $region,
            'region' => $regions->catalog()[$region],
            'image' => $regions->image($region, $regions->catalog()[$region]['art']),
            'duel' => $current,
            'standing' => $current ? $duels->standing($current) : null,
            'history' => $history,
            'minGames' => (int) config('regions.duel.min_games'),
        ]);
    }

    public function buy(Request $request, Regions $regions, string $region): RedirectResponse
    {
        $regions->buy($request->user('member'), $region);

        return $this->done($regions->name($region).' sekarang milikmu.');
    }

    public function upgrade(Request $request, Regions $regions, string $region): RedirectResponse
    {
        $holding = $regions->upgrade($request->user('member'), $region);

        return $this->done($regions->name($region).' naik ke level '.$holding->level.'.');
    }

    public function fortress(Request $request, Regions $regions, string $region): RedirectResponse
    {
        $holding = $regions->fortress($request->user('member'), $region);

        return $this->done('Benteng '.$regions->name($region).' naik ke level '.$holding->fortress.'.');
    }

    public function claim(Request $request, Regions $regions): RedirectResponse
    {
        $coins = $regions->claimAll($request->user('member'));

        return $this->done($coins > 0 ? 'Pemasukan wilayah diklaim: +'.number_format($coins, 0, ',', '.').' Poro Coin.' : 'Belum ada pemasukan untuk diklaim.');
    }

    public function attack(Request $request, Duels $duels, Regions $regions, string $region): RedirectResponse
    {
        abort_unless(isset($regions->catalog()[$region]), 404);
        $duels->start($request->user('member'), $region);

        return redirect()->route('regions.duel', $region)->with('status', 'Serangan dimulai. Duel Performa berlangsung '.config('regions.duel.days').' hari.');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('regions')->with('status', $message);
    }
}
