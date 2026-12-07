<?php

namespace App\Services\Wallet;

use App\Models\Loan;
use App\Models\Member;
use App\Models\RegionDuel;
use App\Models\RegionHolding;
use App\Services\Regions\Regions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bank Poro. A member asks for a loan, the admin approves it, and the scheduler collects it at the deadline:
 * the full amount plus flat interest is taken from the balance. When the balance cannot cover it the balance
 * goes negative and regions are seized, only as many as the shortfall needs, and they return to neutral.
 * Registered as a singleton so the "Penghoetang" lookup runs once per request.
 */
final class Loans
{
    /** @var array{id: int|null}|null */
    private ?array $holder = null;

    public function __construct(private readonly Wallet $wallet, private readonly Regions $regions) {}

    /** @return array{min: int, max: int, rate: int, min_days: int, max_days: int, presets: list<int>} */
    public function terms(): array
    {
        return array_intersect_key(config('bank'), array_flip(['min', 'max', 'rate', 'min_days', 'max_days', 'presets']));
    }

    public function interest(int $amount): int
    {
        return (int) ceil($amount * (int) config('bank.rate') / 100);
    }

    public function active(Member $member): ?Loan
    {
        return Loan::where('member_id', $member->id)->where('status', Loan::ACTIVE)->first();
    }

    public function pending(Member $member): ?Loan
    {
        return Loan::where('member_id', $member->id)->where('status', Loan::PENDING)->first();
    }

    /** The last rejected request, while it is recent enough to mention. */
    public function rejectedNotice(Member $member): ?Loan
    {
        return Loan::where('member_id', $member->id)->where('status', Loan::REJECTED)
            ->where('updated_at', '>=', now()->subDays((int) config('bank.rejected_notice_days')))
            ->latest('id')->first();
    }

    /** Why this member cannot ask for a loan now, or null when they can. */
    public function blockedReason(Member $member): ?string
    {
        if ($this->active($member) !== null) {
            return 'Kamu masih punya pinjaman aktif. Lunasi dulu (dipotong otomatis saat jatuh tempo).';
        }

        if ($this->pending($member) !== null) {
            return 'Permintaan pinjamanmu masih menunggu admin.';
        }

        if ($member->coins < 0) {
            return 'Saldomu masih minus. Pulihkan dulu lewat bonus harian.';
        }

        return null;
    }

    /** @throws ValidationException */
    public function request(Member $member, int $amount, int $days): Loan
    {
        $t = $this->terms();

        if ($amount < $t['min'] || $amount > $t['max']) {
            $this->fail('Jumlah pinjaman '.number_format($t['min'], 0, ',', '.').' sampai '.number_format($t['max'], 0, ',', '.').' koin.');
        }

        if ($days < $t['min_days'] || $days > $t['max_days']) {
            $this->fail('Jatuh tempo '.$t['min_days'].' sampai '.$t['max_days'].' hari.');
        }

        return DB::transaction(function () use ($member, $amount, $days) {
            // The member row lock makes two parallel requests queue up, so only one can pass the checks.
            $locked = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isApproved()) {
                $this->fail('Akunmu belum aktif.');
            }

            if ($reason = $this->blockedReason($locked)) {
                $this->fail($reason);
            }

            $interest = $this->interest($amount);

            return Loan::create([
                'member_id' => $locked->id, 'amount' => $amount, 'interest' => $interest, 'total' => $amount + $interest,
                'term_days' => $days, 'status' => Loan::PENDING,
            ]);
        });
    }

    /** The member takes the pending request back. */
    public function cancel(Member $member): bool
    {
        return Loan::where('member_id', $member->id)->where('status', Loan::PENDING)->update(['status' => Loan::CANCELLED, 'updated_at' => now()]) > 0;
    }

    /**
     * Pays the loan out and starts the clock. The deadline counts from now, not from the request.
     *
     * @throws ValidationException
     */
    public function approve(Loan $loan): Loan
    {
        DB::transaction(function () use ($loan) {
            $fresh = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $member = Member::whereKey($fresh->member_id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== Loan::PENDING) {
                $this->fail('Permintaan ini sudah diproses.');
            }

            if ($this->active($member) !== null) {
                $this->fail($member->display_name.' masih punya pinjaman aktif.');
            }

            if ($member->coins < 0) {
                $this->fail('Saldo '.$member->display_name.' masih minus. Tolak saja atau tunggu sampai pulih.');
            }

            $fresh->forceFill(['status' => Loan::ACTIVE, 'approved_at' => now(), 'due_at' => now()->addDays($fresh->term_days)])->save();
            $this->wallet->add($member, $fresh->amount, 'loan', 'Pinjaman bank '.number_format($fresh->amount, 0, ',', '.').' · '.$fresh->term_days.' hari', 'loan:'.$fresh->id);
            $loan->setRawAttributes($fresh->getAttributes(), true);
        });

        $this->forget();

        return $loan;
    }

    /** @throws ValidationException */
    public function reject(Loan $loan): void
    {
        $changed = Loan::whereKey($loan->id)->where('status', Loan::PENDING)->update(['status' => Loan::REJECTED, 'updated_at' => now()]);

        if ($changed === 0) {
            $this->fail('Permintaan ini sudah diproses.');
        }
    }

    /**
     * Collects every loan whose deadline has passed.
     *
     * @return int loans collected
     */
    public function settleDue(): int
    {
        $count = 0;

        foreach (Loan::where('status', Loan::ACTIVE)->where('due_at', '<=', now())->orderBy('due_at')->get() as $loan) {
            $count += $this->settle($loan) ? 1 : 0;
        }

        $this->forget();

        return $count;
    }

    private function settle(Loan $loan): bool
    {
        return DB::transaction(function () use ($loan) {
            $fresh = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== Loan::ACTIVE) {
                return false;
            }

            $member = Member::whereKey($fresh->member_id)->lockForUpdate()->firstOrFail();

            // Region income that is waiting belongs to the member and counts towards the debt.
            $this->regions->claimAll($member);
            $member->refresh();

            $this->wallet->add($member, -$fresh->total, 'loan_repay', 'Pelunasan pinjaman + bunga '.$fresh->interest, 'loan-repay:'.$fresh->id, allowNegative: true);

            $shortfall = max(-$member->coins, 0);
            $seized = $shortfall > 0 ? $this->seize($member, $fresh, $shortfall) : 0;

            $fresh->forceFill(['status' => Loan::REPAID, 'settled_at' => now(), 'shortfall' => $shortfall, 'seized' => $seized])->save();

            return true;
        });
    }

    /**
     * Takes just enough regions to cover the shortfall: the cheapest single region that covers it, otherwise the
     * dearest ones first until it is covered. A region under an active duel is left alone. Returns how many were taken.
     */
    private function seize(Member $member, Loan $loan, int $shortfall): int
    {
        $duelling = RegionDuel::where('status', RegionDuel::ACTIVE)->pluck('region')->all();

        $options = RegionHolding::where('member_id', $member->id)->get()
            ->reject(fn (RegionHolding $h) => in_array($h->region, $duelling, true))
            ->map(fn (RegionHolding $h) => ['holding' => $h, 'value' => $this->regions->seizeValue($h->region)])
            ->sortBy('value')->values();

        $single = $options->first(fn (array $o) => $o['value'] >= $shortfall);
        $picked = [];

        if ($single !== null) {
            $picked = [$single];
        } else {
            $left = $shortfall;

            foreach ($options->reverse() as $option) {
                if ($left <= 0) {
                    break;
                }

                $picked[] = $option;
                $left -= $option['value'];
            }
        }

        foreach ($picked as $option) {
            $key = $option['holding']->region;
            $this->wallet->add($member, $option['value'], 'loan_seize', 'Wilayah disita: '.$this->regions->name($key), 'loan-seize:'.$loan->id.':'.$key);
            $option['holding']->delete();
        }

        return count($picked);
    }

    /** What the member owes: an active loan with its interest, plus any negative balance. */
    public function debtOf(Member $member): int
    {
        $loan = $this->active($member);

        return ($loan?->total ?? 0) + max(-$member->coins, 0);
    }

    /** Id of the "Penghoetang": the member with the biggest debt (the earliest account on a tie), or null. */
    public function penghoetangId(): ?int
    {
        if ($this->holder === null) {
            $this->holder = ['id' => $this->debtors()->keys()->first()];
        }

        return $this->holder['id'];
    }

    /** @return Collection<int, int> debt per member id, biggest first */
    public function debtors(): Collection
    {
        $debt = Member::where('status', Member::APPROVED)->where('coins', '<', 0)->pluck('coins', 'id')->map(fn ($c) => -(int) $c);

        foreach (Loan::where('status', Loan::ACTIVE)->selectRaw('member_id, SUM(total) as owed')->groupBy('member_id')->pluck('owed', 'member_id') as $id => $owed) {
            $debt[$id] = ($debt[$id] ?? 0) + (int) $owed;
        }

        return $debt->filter(fn (int $d) => $d > 0)->sortBy(fn (int $d, int $id) => [-$d, $id])->map(fn ($d) => (int) $d);
    }

    /** @return array{circulation: int, debt: int, negative: int, pending: int} */
    public function summary(): array
    {
        return [
            'circulation' => (int) Member::where('coins', '>', 0)->sum('coins'),
            'debt' => (int) Loan::where('status', Loan::ACTIVE)->sum('total'),
            'negative' => Member::where('coins', '<', 0)->count(),
            'pending' => Loan::where('status', Loan::PENDING)->count(),
        ];
    }

    public function forget(): void
    {
        $this->holder = null;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['loan' => $message]);
    }
}
