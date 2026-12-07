<?php

namespace App\Services\Wallet;

use App\Models\CoinTransaction;
use App\Models\Member;
use App\Services\Fun\DailyGuess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Coins sent from one member to another. Both sides go through the wallet ledger in one transaction,
 * so coins are never created or lost. The daily limit is checked under the sender's row lock.
 */
final class Transfers
{
    public function __construct(private readonly Wallet $wallet, private readonly Loans $loans) {}

    /** Members who can receive coins: approved, and not the sender. */
    public function recipients(Member $from): Collection
    {
        return Member::where('status', Member::APPROVED)->whereKeyNot($from->id)->orderBy('display_name')->get();
    }

    /**
     * @return array{limit: int, sent: int, left: int, min: int}
     */
    public function allowance(Member $from): array
    {
        $limit = (int) config('transfers.daily_limit');
        $sent = $this->sentToday($from->id);

        return ['limit' => $limit, 'sent' => $sent, 'left' => max($limit - $sent, 0), 'min' => (int) config('transfers.min')];
    }

    /** @return \Illuminate\Support\Collection<int, CoinTransaction> */
    public function history(Member $member, int $limit = 20): \Illuminate\Support\Collection
    {
        return CoinTransaction::where('member_id', $member->id)->whereIn('type', ['transfer_out', 'transfer_in'])->orderByDesc('id')->limit($limit)->get();
    }

    /** @throws ValidationException */
    public function send(Member $from, int $toId, int $amount, ?string $note): void
    {
        // Coins borrowed from the bank cannot be passed on to friends.
        if ($this->loans->active($from) !== null) {
            $this->fail('Kirim koin dikunci selama kamu punya pinjaman bank.');
        }

        $to = Member::where('status', Member::APPROVED)->find($toId);

        if ($to === null || $to->id === $from->id) {
            $this->fail('Pilih member lain yang aktif sebagai penerima.');
        }

        $min = (int) config('transfers.min');

        if ($amount < $min) {
            $this->fail('Minimal kirim '.$min.' koin.');
        }

        $this->wallet->ensureStart($from);
        $this->wallet->ensureStart($to);

        $note = $note === null ? null : trim($note);
        $pair = (string) Str::uuid();

        try {
            DB::transaction(function () use ($from, $to, $amount, $note, $pair) {
                Member::whereKey($from->id)->lockForUpdate()->firstOrFail();

                if ($amount > (int) config('transfers.daily_limit') - $this->sentToday($from->id)) {
                    $this->fail('Melebihi batas kirim hari ini.');
                }

                $suffix = $note !== null && $note !== '' ? ' · '.$note : '';
                $this->wallet->add($from, -$amount, 'transfer_out', Str::limit('Kirim ke '.$to->display_name.$suffix, 120, ''), 'send:'.$pair);
                $this->wallet->add($to, $amount, 'transfer_in', Str::limit('Kiriman dari '.$from->display_name.$suffix, 120, ''), 'recv:'.$pair);
            });
        } catch (InsufficientCoins) {
            $this->fail('Saldo tidak cukup.');
        }
    }

    private function sentToday(int $memberId): int
    {
        $start = CarbonImmutable::now(DailyGuess::TIMEZONE)->startOfDay();

        return (int) abs(CoinTransaction::where('member_id', $memberId)->where('type', 'transfer_out')
            ->whereBetween('created_at', [$start->utc(), $start->endOfDay()->utc()])->sum('amount'));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['transfer' => $message]);
    }
}
