<?php

namespace App\Http\Controllers;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Services\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The Poro Coin wallet of a logged-in member. */
class WalletController extends Controller
{
    public function show(Request $request, Wallet $wallet): View
    {
        $member = $this->member($request, $wallet);
        $exchangeable = $wallet->exchangeable($member);
        $weekStart = $wallet->weekStart();

        $week = CoinTransaction::where('member_id', $member->id)->where('created_at', '>=', $weekStart->copy()->utc());

        return view('member.wallet', [
            'member' => $member,
            'daily' => $wallet->daily($member),
            'weeklyClaimed' => $wallet->weeklyClaimed($member),
            'weeklyAmount' => (int) config('wallet.weekly'),
            'canEmergency' => $wallet->canClaimEmergency($member),
            'emergency' => config('wallet.emergency'),
            'points' => array_sum(array_map(fn ($play) => $play->points, $exchangeable)) * (int) config('wallet.points_rate'),
            'linked' => $member->player_id !== null,
            'weekIn' => (int) (clone $week)->where('amount', '>', 0)->sum('amount'),
            'weekOut' => (int) abs((clone $week)->where('amount', '<', 0)->sum('amount')),
            'transactions' => CoinTransaction::where('member_id', $member->id)->orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function daily(Request $request, Wallet $wallet): RedirectResponse
    {
        $row = $wallet->claimDaily($this->member($request, $wallet));

        return $this->done($row ? 'Bonus harian +'.$row->amount.' Poro Coin.' : 'Bonus harian hari ini sudah diklaim.');
    }

    public function weekly(Request $request, Wallet $wallet): RedirectResponse
    {
        $row = $wallet->claimWeekly($this->member($request, $wallet));

        return $this->done($row ? 'Bonus mingguan +'.$row->amount.' Poro Coin.' : 'Bonus minggu ini sudah diklaim.');
    }

    public function points(Request $request, Wallet $wallet): RedirectResponse
    {
        $gained = $wallet->exchangePoints($this->member($request, $wallet));

        return $this->done($gained > 0 ? 'Poin ditukar: +'.$gained.' Poro Coin.' : 'Belum ada poin yang bisa ditukar.');
    }

    public function emergency(Request $request, Wallet $wallet): RedirectResponse
    {
        $row = $wallet->claimEmergency($this->member($request, $wallet));

        return $this->done($row ? 'Dana darurat +'.$row->amount.' Poro Coin.' : 'Dana darurat belum bisa diklaim.');
    }

    private function member(Request $request, Wallet $wallet): Member
    {
        /** @var Member $member */
        $member = $request->user('member');
        $wallet->ensureStart($member);

        return $member;
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('member.wallet')->with('status', $message);
    }
}
