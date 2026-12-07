<?php

namespace App\Services\Regions;

use App\Models\Member;
use App\Models\RegionDuel;
use App\Models\RegionHolding;
use App\Services\Riot\DataDragonService;
use App\Services\Wallet\InsufficientCoins;
use App\Services\Wallet\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Region ownership: buying, upgrading, fortresses and the weekly income. One owner per region;
 * taking a region from its owner goes through a Duel (see Duels). Only members linked to a player play.
 */
final class Regions
{
    private const WEEK = 7 * 86400;

    public function __construct(private readonly Wallet $wallet) {}

    /** @return array<string, array<string, mixed>> */
    public function catalog(): array
    {
        return config('regions.regions');
    }

    public function name(string $key): string
    {
        return config("regions.regions.$key.name", $key);
    }

    /** Price of the next region for this member: it grows 25% for every region they already own. */
    public function price(string $key, Member $member): int
    {
        $owned = RegionHolding::where('member_id', $member->id)->count();

        return $this->round(config("regions.regions.$key.price") * (1 + (float) config('regions.price_step') * $owned));
    }

    /** What a region is worth when the bank seizes it: its base price, whatever the owner paid. */
    public function seizeValue(string $key): int
    {
        return (int) config("regions.regions.$key.price", 0);
    }

    public function weeklyIncome(string $key, int $level): int
    {
        return (int) round(config("regions.regions.$key.income") * (1 + (float) config('regions.level_income_step') * ($level - 1)));
    }

    /** Income that waits to be claimed, never more than the cap. */
    public function accrued(RegionHolding $holding): int
    {
        $seconds = min(max((int) $holding->claimed_at->diffInSeconds(now(), false), 0), (int) config('regions.income_cap_days') * 86400);

        return (int) floor($this->weeklyIncome($holding->region, $holding->level) * $seconds / self::WEEK);
    }

    public function upgradeCost(string $key): int
    {
        return $this->round(config("regions.regions.$key.price") * (float) config('regions.upgrade_cost'));
    }

    public function fortressCost(string $key): int
    {
        return $this->round(config("regions.regions.$key.price") * (float) config('regions.fortress_cost'));
    }

    public function fortressPoints(int $level): int
    {
        return $level * (int) config('regions.fortress_points');
    }

    /** Attack fee (gone) and deposit (kept by the system until the duel ends). */
    public function duelCost(string $key): array
    {
        $price = config("regions.regions.$key.price");

        return [
            'fee' => $this->round($price * (float) config('regions.duel.fee')),
            'deposit' => $this->round($price * (float) config('regions.duel.deposit')),
        ];
    }

    /** @throws ValidationException */
    public function requireLinked(Member $member): void
    {
        if ($member->player_id === null) {
            $this->fail('Hanya akun yang sudah ditautkan ke pemain yang bisa memiliki atau menyerang wilayah. Minta admin menautkan akunmu.');
        }
    }

    /** @throws ValidationException */
    public function buy(Member $member, string $key): RegionHolding
    {
        $this->requireKnown($key);
        $this->requireLinked($member);
        $this->wallet->ensureStart($member);
        $price = $this->price($key, $member);

        try {
            return DB::transaction(function () use ($member, $key, $price) {
                $holding = RegionHolding::create(['region' => $key, 'member_id' => $member->id, 'level' => 1, 'fortress' => 0, 'claimed_at' => now()]);
                $this->wallet->add($member, -$price, 'region_buy', 'Beli wilayah '.$this->name($key), 'region-buy:'.$holding->id);

                return $holding;
            });
        } catch (UniqueConstraintViolationException) {
            $this->fail('Wilayah ini sudah ada pemiliknya.');
        } catch (InsufficientCoins) {
            $this->fail('Saldo tidak cukup untuk membeli wilayah ini.');
        }
    }

    /** @throws ValidationException */
    public function upgrade(Member $member, string $key): RegionHolding
    {
        $holding = $this->owned($member, $key);

        if ($holding->level >= (int) config('regions.max_level')) {
            $this->fail('Wilayah ini sudah di level tertinggi.');
        }

        $this->pay($member, $this->upgradeCost($key), 'region_upgrade', 'Upgrade '.$this->name($key).' ke level '.($holding->level + 1), 'region-up:'.$holding->id.':'.($holding->level + 1));
        // Income earned so far is paid at the old rate before the rate changes.
        $this->payout($holding);
        $holding->forceFill(['level' => $holding->level + 1])->save();

        return $holding;
    }

    /** @throws ValidationException */
    public function fortress(Member $member, string $key): RegionHolding
    {
        $holding = $this->owned($member, $key);

        if ($holding->fortress >= (int) config('regions.max_fortress')) {
            $this->fail('Benteng sudah di level tertinggi.');
        }

        $this->pay($member, $this->fortressCost($key), 'region_fortress', 'Benteng '.$this->name($key).' level '.($holding->fortress + 1), 'region-fort:'.$holding->id.':'.($holding->fortress + 1));
        $holding->forceFill(['fortress' => $holding->fortress + 1])->save();

        return $holding;
    }

    /**
     * Pays the waiting income of all regions of the member.
     *
     * @return int coins paid
     */
    public function claimAll(Member $member): int
    {
        return DB::transaction(function () use ($member) {
            $holdings = RegionHolding::where('member_id', $member->id)->lockForUpdate()->get();
            $total = 0;

            foreach ($holdings as $holding) {
                $total += $this->accrued($holding);
                $holding->forceFill(['claimed_at' => now()])->save();
            }

            if ($total > 0) {
                $this->wallet->add($member, $total, 'region_income', 'Pemasukan wilayah ('.$holdings->count().')', null);
            }

            return $total;
        });
    }

    /** Hands a region to a new owner: the old owner gets the income earned so far, the fortress starts over. */
    public function transfer(RegionHolding $holding, Member $newOwner): void
    {
        $this->payout($holding);
        $holding->forceFill(['member_id' => $newOwner->id, 'fortress' => 0, 'claimed_at' => now(), 'shield_until' => null])->save();
    }

    /**
     * Everything the page shows, per region.
     *
     * @return list<array<string, mixed>>
     */
    public function overview(?Member $member): array
    {
        $holdings = RegionHolding::with('member')->get()->keyBy('region');
        $duels = RegionDuel::where('status', RegionDuel::ACTIVE)->get()->keyBy('region');
        $recent = RegionDuel::where('challenger_id', $member?->id ?? 0)->where('starts_at', '>=', now()->subDays((int) config('regions.duel.cooldown_days')))->exists();
        $mineCount = $member === null ? 0 : $holdings->where('member_id', $member->id)->count();

        return collect($this->catalog())->map(function (array $region, string $key) use ($holdings, $duels, $member, $recent, $mineCount) {
            $holding = $holdings->get($key);
            $mine = $holding !== null && $member !== null && $holding->member_id === $member->id;
            $duel = $duels->get($key);
            $level = $holding->level ?? 1;
            $cost = $this->duelCost($key);
            $price = $member === null ? $region['price'] : $this->price($key, $member);

            return $region + [
                'key' => $key,
                'holding' => $holding,
                'owner' => $holding?->member,
                'mine' => $mine,
                'duel' => $duel,
                'income' => $this->weeklyIncome($key, $level),
                'accrued' => $holding ? $this->accrued($holding) : 0,
                'price_for_me' => $price,
                'upgrade_cost' => $this->upgradeCost($key),
                'fortress_cost' => $this->fortressCost($key),
                'defense' => $holding ? $this->fortressPoints($holding->fortress) : 0,
                'fee' => $cost['fee'],
                'deposit' => $cost['deposit'],
                'shielded' => $holding?->shielded() ?? false,
                'can_attack' => $holding !== null && ! $mine && $duel === null && ! ($holding->shielded()) && $member?->player_id !== null && ! $recent,
                'cooldown' => $recent && $holding !== null && ! $mine && $duel === null && ! $holding->shielded(),
                'image' => $this->image($key, $region['art']),
                'owned_by_me_count' => $mineCount,
            ];
        })->values()->all();
    }

    /** A dropped-in file public/images/regions/{key}.* wins over the champion splash. */
    public function art(string $champion): string
    {
        return app(DataDragonService::class)->championSplash($champion) ?? '';
    }

    public function image(string $key, string $champion): string
    {
        foreach (['webp', 'jpg', 'png'] as $ext) {
            if (is_file(public_path("images/regions/$key.$ext"))) {
                return asset("images/regions/$key.$ext");
            }
        }

        return $this->art($champion);
    }

    private function payout(RegionHolding $holding): void
    {
        $coins = $this->accrued($holding);

        if ($coins > 0) {
            $this->wallet->add($holding->member, $coins, 'region_income', 'Pemasukan '.$this->name($holding->region), null);
        }

        $holding->forceFill(['claimed_at' => now()])->save();
    }

    private function pay(Member $member, int $amount, string $type, string $label, string $ref): void
    {
        try {
            $this->wallet->add($member, -$amount, $type, $label, $ref);
        } catch (InsufficientCoins) {
            $this->fail('Saldo tidak cukup.');
        }
    }

    private function owned(Member $member, string $key): RegionHolding
    {
        $this->requireKnown($key);
        $holding = RegionHolding::where('region', $key)->where('member_id', $member->id)->first();

        if ($holding === null) {
            $this->fail('Wilayah ini bukan milikmu.');
        }

        return $holding;
    }

    private function requireKnown(string $key): void
    {
        if (! isset($this->catalog()[$key])) {
            $this->fail('Wilayah tidak dikenal.');
        }
    }

    private function round(float $value): int
    {
        return (int) (round($value / 10) * 10);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['region' => $message]);
    }
}
