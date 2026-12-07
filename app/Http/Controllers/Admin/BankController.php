<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoinTransaction;
use App\Models\Loan;
use App\Models\Member;
use App\Models\RegionHolding;
use App\Services\Wallet\Loans;
use App\Services\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Admin page "Bank": loan requests, running loans, and coins given by hand. */
class BankController extends Controller
{
    public function index(Loans $loans): View
    {
        $pending = Loan::with('member.player')->where('status', Loan::PENDING)->orderBy('id')->get();

        return view('admin.bank', [
            'summary' => $loans->summary(),
            'pending' => $pending,
            // What the admin needs to judge a request: balance, regions, and how earlier loans went.
            'history' => Loan::whereIn('member_id', $pending->pluck('member_id'))->where('status', Loan::REPAID)
                ->get()->groupBy('member_id')
                ->map(fn ($rows) => ['repaid' => $rows->count(), 'short' => $rows->where('shortfall', '>', 0)->count()]),
            'regionCounts' => RegionHolding::whereIn('member_id', $pending->pluck('member_id'))->selectRaw('member_id, COUNT(*) as n')->groupBy('member_id')->pluck('n', 'member_id'),
            'running' => Loan::with('member')->where('status', Loan::ACTIVE)->orderBy('due_at')->get(),
            'negative' => Member::where('coins', '<', 0)->orderBy('coins')->get(),
            'holder' => $loans->penghoetangId(),
            'members' => Member::where('status', Member::APPROVED)->orderBy('display_name')->get(['id', 'display_name', 'username', 'coins']),
            'grants' => CoinTransaction::with('member:id,display_name')->where('type', 'admin_grant')->orderByDesc('id')->limit(8)->get(),
            'terms' => $loans->terms(),
        ]);
    }

    public function approve(Loan $loan, Loans $loans): RedirectResponse
    {
        $loans->approve($loan);

        return $this->back('Pinjaman '.$loan->member->display_name.' disetujui dan '.number_format($loan->amount, 0, ',', '.').' koin sudah masuk dompetnya.');
    }

    public function reject(Loan $loan, Loans $loans): RedirectResponse
    {
        $loans->reject($loan);

        return $this->back('Permintaan '.$loan->member->display_name.' ditolak.');
    }

    public function grant(Request $request, Wallet $wallet): RedirectResponse
    {
        $data = $request->validate([
            'member' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000'],
            'note' => ['nullable', 'string', 'max:80'],
        ], ['amount.required' => 'Isi jumlah koin.', 'amount.integer' => 'Jumlah harus angka.', 'amount.min' => 'Jumlah minimal 1 koin.', 'amount.max' => 'Jumlah terlalu besar.']);

        $member = Member::where('status', Member::APPROVED)->find($data['member']);

        if ($member === null) {
            return back()->withErrors(['grant' => 'Pilih member yang aktif.'])->withInput();
        }

        $wallet->ensureStart($member);
        $note = trim((string) ($data['note'] ?? ''));
        $wallet->add($member, (int) $data['amount'], 'admin_grant', Str::limit('Hadiah admin'.($note !== '' ? ': '.$note : ''), 120, ''), null);

        return $this->back(number_format((int) $data['amount'], 0, ',', '.').' koin diberikan ke '.$member->display_name.'.');
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('admin.bank')->with('status', $message);
    }
}
