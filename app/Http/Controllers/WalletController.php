<?php

namespace App\Http\Controllers;

use App\Models\CoinTransaction;
use App\Models\Loan;
use App\Models\Member;
use App\Services\Wallet\Loans;
use App\Services\Wallet\Transfers;
use App\Services\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The Poro Coin wallet of a logged-in member. */
class WalletController extends Controller
{
    public function show(Request $request, Wallet $wallet, Transfers $transfers, Loans $loans): View
    {
        $member = $this->member($request, $wallet);
        $exchangeable = $wallet->exchangeable($member);
        $weekStart = $wallet->weekStart();

        $week = CoinTransaction::where('member_id', $member->id)->where('created_at', '>=', $weekStart->copy()->utc());

        return view('member.wallet', [
            'member' => $member,
            'recipients' => $transfers->recipients($member),
            'allowance' => $transfers->allowance($member),
            'transferHistory' => $transfers->history($member),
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
            'bank' => [
                'terms' => $loans->terms(),
                'active' => $loans->active($member),
                'pending' => $loans->pending($member),
                'rejected' => $loans->rejectedNotice($member),
                'blocked' => $loans->blockedReason($member),
                'debt' => $loans->debtOf($member),
                'holder' => $loans->penghoetangId() === $member->id,
                'seized' => Loan::where('member_id', $member->id)->where('status', Loan::REPAID)->where('seized', '>', 0)->latest('settled_at')->first(),
            ],
        ]);
    }

    public function borrow(Request $request, Wallet $wallet, Loans $loans): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer'],
            'days' => ['required', 'integer'],
        ], ['amount.required' => 'Isi jumlah pinjaman.', 'amount.integer' => 'Jumlah harus angka.', 'days.required' => 'Pilih jatuh tempo.', 'days.integer' => 'Jatuh tempo tidak valid.']);

        $loan = $loans->request($this->member($request, $wallet), (int) $data['amount'], (int) $data['days']);

        return $this->done('Permintaan pinjaman '.number_format($loan->amount, 0, ',', '.').' koin dikirim. Tunggu persetujuan admin.');
    }

    public function cancelLoan(Request $request, Wallet $wallet, Loans $loans): RedirectResponse
    {
        $done = $loans->cancel($this->member($request, $wallet));

        return $this->done($done ? 'Permintaan pinjaman dibatalkan.' : 'Tidak ada permintaan yang bisa dibatalkan.');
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

    public function send(Request $request, Wallet $wallet, Transfers $transfers): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:'.(int) config('transfers.note_max')],
        ], ['amount.required' => 'Isi jumlah koin.', 'amount.integer' => 'Jumlah harus angka.', 'note.max' => 'Catatan terlalu panjang.']);

        $member = $this->member($request, $wallet);
        $transfers->send($member, (int) $data['to'], (int) $data['amount'], $data['note'] ?? null);

        return $this->done('Terkirim '.number_format((int) $data['amount'], 0, ',', '.').' koin.')->with('transfer_done', true);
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
