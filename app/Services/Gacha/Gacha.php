<?php

namespace App\Services\Gacha;

use App\Models\GachaPull;
use App\Models\Member;
use App\Models\MemberCollectible;
use App\Services\Riot\DataDragonService;
use App\Services\Wallet\InsufficientCoins;
use App\Services\Wallet\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gacha Poro: Poro Coin for profile icons and banners.
 *
 * A pull is decided on the server inside one database transaction: the coins are taken first
 * (InsufficientCoins when the balance is too low), then the results are drawn and stored. When
 * nothing can be drawn (Data Dragon is down) the transaction is rolled back and no coin is lost.
 * A duplicate gives some coins back. The rarity of an item is fixed (a hash of its number), so
 * the same icon is always the same rarity, and the odds shown on the page are the real ones.
 */
final class Gacha
{
    /** How many champions are tried for a banner of the wanted rarity before an icon is drawn instead. */
    private const BANNER_TRIES = 10;

    public function __construct(
        private readonly DataDragonService $ddragon,
        private readonly Wallet $wallet,
    ) {}

    /** The fixed rarity of an item: "common", "rare", "epic" or "legendary". */
    public static function rarityOf(string $kind, string $ref): string
    {
        $value = crc32($kind.':'.$ref) % 100;
        $edge = 0;

        foreach ((array) config('gacha.rarities') as $key => $rarity) {
            $edge += (int) $rarity['weight'];

            if ($value < $edge) {
                return $key;
            }
        }

        return 'common';
    }

    /** The price of a pull of this size, or null when the size is not offered. */
    public function cost(int $count): ?int
    {
        return match ($count) {
            1 => (int) config('gacha.cost'),
            10 => (int) config('gacha.ten_cost'),
            default => null,
        };
    }

    /**
     * Whether the member can use this item: everybody has the starter icons.
     */
    public function owns(Member $member, string $kind, string $ref): bool
    {
        if ($kind === MemberCollectible::ICON && in_array((int) $ref, (array) config('gacha.starter_icons'), true) && ctype_digit($ref)) {
            return true;
        }

        return MemberCollectible::where('member_id', $member->id)->where('kind', $kind)->where('ref', $ref)->exists();
    }

    /**
     * What the member owns, newest first. Icons include the starter set.
     *
     * @return array{icons: list<array<string, mixed>>, banners: list<array<string, mixed>>}
     */
    public function collection(Member $member): array
    {
        $rows = MemberCollectible::where('member_id', $member->id)->orderByDesc('obtained_at')->orderByDesc('id')->get();

        $icons = $rows->where('kind', MemberCollectible::ICON)->map(fn (MemberCollectible $row) => $this->item(MemberCollectible::ICON, $row->ref, $row->name))->values()->all();
        $owned = array_column($icons, 'ref');

        foreach ((array) config('gacha.starter_icons') as $id) {
            if (! in_array((string) $id, $owned, true)) {
                $icons[] = $this->item(MemberCollectible::ICON, (string) $id, null);
            }
        }

        $banners = $rows->where('kind', MemberCollectible::BANNER)->map(fn (MemberCollectible $row) => $this->item(MemberCollectible::BANNER, $row->ref, $row->name))->values()->all();

        return ['icons' => $icons, 'banners' => $banners];
    }

    /**
     * Draws and stores a pull of $count (1 or 10).
     *
     * @return array{results: list<array<string, mixed>>, spent: int, refund: int, new: int}
     *
     * @throws InsufficientCoins
     * @throws GachaUnavailable
     */
    public function pull(Member $member, int $count): array
    {
        $cost = $this->cost($count) ?? throw new \InvalidArgumentException('Unknown pull size.');
        $batch = (string) Str::uuid();

        return DB::transaction(function () use ($member, $count, $cost, $batch) {
            $locked = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            $this->wallet->add($member, -$cost, 'gacha', 'Gacha '.$count.'×', 'gacha:'.$batch);

            $owned = [];
            foreach ($this->collection($locked) as $items) {
                foreach ($items as $item) {
                    $owned[$item['kind'].':'.$item['ref']] = true;
                }
            }

            $pity = (int) $locked->gacha_pity;
            $draws = [];

            for ($i = 0; $i < $count; $i++) {
                $pity++;
                $rarity = $pity >= (int) config('gacha.pity') ? 'legendary' : $this->roll();
                $pity = $rarity === 'legendary' ? 0 : $pity;
                $draws[] = $rarity;
            }

            // Ten pulls always hold a result of at least the guaranteed rarity.
            if ($count === 10 && ! $this->hasAtLeast($draws, (string) config('gacha.ten_guarantee'))) {
                $draws[9] = (string) config('gacha.ten_guarantee');
            }

            $results = [];
            $refund = 0;
            $new = 0;

            foreach ($draws as $drawn) {
                $item = $this->pick($drawn);
                $key = $item['kind'].':'.$item['ref'];
                $isNew = ! isset($owned[$key]);
                $rarity = self::rarityOf($item['kind'], $item['ref']);
                $back = $isNew ? 0 : (int) config("gacha.rarities.{$rarity}.refund");

                if ($isNew) {
                    $owned[$key] = true;
                    $new++;
                    MemberCollectible::create([
                        'member_id' => $member->id, 'kind' => $item['kind'], 'ref' => $item['ref'], 'name' => $item['name'], 'obtained_at' => now(),
                    ]);
                }

                GachaPull::create([
                    'member_id' => $member->id, 'batch' => $batch, 'kind' => $item['kind'], 'ref' => $item['ref'], 'name' => $item['name'],
                    'rarity' => $rarity, 'is_new' => $isNew, 'refund' => $back, 'created_at' => now(),
                ]);

                $refund += $back;
                $results[] = $this->item($item['kind'], $item['ref'], $item['name']) + ['is_new' => $isNew, 'refund' => $back];
            }

            if ($refund > 0) {
                $this->wallet->add($member, $refund, 'gacha_refund', 'Gacha: koin kembali dari duplikat', 'gacha:'.$batch.':refund');
            }

            Member::whereKey($member->id)->update([
                'gacha_pity' => $pity,
                'gacha_total' => DB::raw('gacha_total + '.$count),
            ]);

            return ['results' => $results, 'spent' => $cost, 'refund' => $refund, 'new' => $new];
        });
    }

    /** Pulls left until a legendary result is certain. */
    public function pityLeft(Member $member): int
    {
        return max((int) config('gacha.pity') - (int) $member->gacha_pity, 1);
    }

    /**
     * The look of one item: its picture and label.
     *
     * @return array{kind: string, ref: string, name: string, url: string|null, rarity: string, label: string, color: string}
     */
    public function item(string $kind, string $ref, ?string $name): array
    {
        $rarity = self::rarityOf($kind, $ref);
        $url = null;

        if ($kind === MemberCollectible::ICON) {
            $url = $this->ddragon->profileIcon((int) $ref);
            $name ??= 'Ikon #'.$ref;
        } else {
            [$file, $skin] = $this->splitBanner($ref);
            $url = $file === null ? null : $this->ddragon->championSplashSkin($file, $skin);
            $name ??= (string) $file;
        }

        return [
            'kind' => $kind, 'ref' => $ref, 'name' => $name, 'url' => $url, 'rarity' => $rarity,
            'label' => (string) config("gacha.rarities.{$rarity}.label"), 'color' => (string) config("gacha.rarities.{$rarity}.color"),
        ];
    }

    /**
     * "Ahri:3" => ["Ahri", 3]; [null, 0] when malformed.
     *
     * @return array{0: string|null, 1: int}
     */
    public function splitBanner(string $ref): array
    {
        if (! preg_match('/^([A-Za-z0-9]{1,30}):(\d{1,3})$/', $ref, $match)) {
            return [null, 0];
        }

        return [$match[1], (int) $match[2]];
    }

    /** One rarity by the configured odds. */
    private function roll(): string
    {
        $rarities = (array) config('gacha.rarities');
        $total = (int) array_sum(array_column($rarities, 'weight'));
        $value = random_int(1, $total);
        $edge = 0;

        foreach ($rarities as $key => $rarity) {
            $edge += (int) $rarity['weight'];

            if ($value <= $edge) {
                return $key;
            }
        }

        return 'common';
    }

    /**
     * @param  list<string>  $draws
     */
    private function hasAtLeast(array $draws, string $minimum): bool
    {
        $order = array_keys((array) config('gacha.rarities'));
        $floor = array_search($minimum, $order, true);

        foreach ($draws as $rarity) {
            if (array_search($rarity, $order, true) >= $floor) {
                return true;
            }
        }

        return false;
    }

    /**
     * A random item of the wanted rarity: a banner (by the configured share) or an icon.
     *
     * @return array{kind: string, ref: string, name: string|null}
     *
     * @throws GachaUnavailable
     */
    private function pick(string $rarity): array
    {
        if (random_int(1, 100) <= (int) config('gacha.banner_share')) {
            $banner = $this->randomBanner($rarity);

            if ($banner !== null) {
                return $banner;
            }
        }

        $ids = array_values(array_filter(
            $this->ddragon->profileIconIds(),
            fn (int $id) => self::rarityOf(MemberCollectible::ICON, (string) $id) === $rarity,
        ));

        // No icon of that rarity (a tiny list): any icon, and the real rarity of it is shown.
        $ids = $ids === [] ? $this->ddragon->profileIconIds() : $ids;

        if ($ids === []) {
            throw new GachaUnavailable('Data Dragon belum terjangkau.');
        }

        return ['kind' => MemberCollectible::ICON, 'ref' => (string) $ids[array_rand($ids)], 'name' => null];
    }

    /**
     * @return array{kind: string, ref: string, name: string|null}|null
     */
    private function randomBanner(string $rarity): ?array
    {
        $champions = array_values($this->ddragon->championTraits());

        if ($champions === []) {
            return null;
        }

        for ($try = 0; $try < self::BANNER_TRIES; $try++) {
            $champion = $champions[array_rand($champions)];
            $skins = array_values(array_filter(
                $this->ddragon->championSkins($champion['file']),
                fn (array $skin) => self::rarityOf(MemberCollectible::BANNER, $champion['file'].':'.$skin['num']) === $rarity,
            ));

            if ($skins !== []) {
                $skin = $skins[array_rand($skins)];

                return [
                    'kind' => MemberCollectible::BANNER,
                    'ref' => $champion['file'].':'.$skin['num'],
                    'name' => $skin['num'] === 0 ? $champion['name'] : $skin['name'],
                ];
            }
        }

        return null;
    }
}
