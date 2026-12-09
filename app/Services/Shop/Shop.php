<?php

namespace App\Services\Shop;

use App\Models\Bet;
use App\Models\BingoBoard;
use App\Models\ChallengeWin;
use App\Models\Member;
use App\Models\MemberItem;
use App\Models\RegionHolding;
use App\Services\Admin\AdminOverview;
use App\Services\Bingo\Bingo;
use App\Services\Challenges\ChallengeCatalog;
use App\Services\Wallet\InsufficientCoins;
use App\Services\Wallet\Wallet;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cosmetics: titles and avatar frames. Bought with Poro Coin (some need a condition), plus the weekly
 * titles that are earned by winning a weekly challenge. They change nothing in scores, bets or regions.
 */
final class Shop
{
    private const TIERS = ['IRON', 'BRONZE', 'SILVER', 'GOLD', 'PLATINUM', 'EMERALD', 'DIAMOND', 'MASTER', 'GRANDMASTER', 'CHALLENGER'];

    public const WEEKLY_PREFIX = 'weekly:';

    public function __construct(private readonly Wallet $wallet, private readonly AdminOverview $overview) {}

    /** The badge to show next to a member's name, or null for the free default. */
    public static function badge(?string $key): ?array
    {
        if ($key === null || $key === config('shop.default_title')) {
            return null;
        }

        if ($key === config('bingo.title.key')) {
            return ['label' => config('bingo.title.label'), 'icon' => config('bingo.title.icon'), 'rarity' => 'weekly'];
        }

        if (str_starts_with($key, self::WEEKLY_PREFIX)) {
            $mission = ChallengeCatalog::MISSIONS[substr($key, strlen(self::WEEKLY_PREFIX))] ?? null;

            return $mission ? ['label' => $mission['name'], 'icon' => $mission['icon'], 'rarity' => 'weekly'] : null;
        }

        $title = config("shop.titles.$key");

        return $title ? ['label' => $title['name'], 'icon' => null, 'rarity' => $title['rarity']] : null;
    }

    /** Colors of the avatar ring, or null for the free default. */
    public static function frame(?string $key): ?array
    {
        if ($key === null || $key === config('shop.default_frame')) {
            return null;
        }

        $frame = config("shop.frames.$key");

        return $frame ? ['color' => $frame['color'], 'glow' => $frame['glow']] : null;
    }

    /**
     * Everything the shop page shows for a member.
     *
     * @return array{titles: list<array<string, mixed>>, weekly: list<array<string, mixed>>, frames: list<array<string, mixed>>}
     */
    public function overview(Member $member): array
    {
        $bought = MemberItem::where('member_id', $member->id)->get()->groupBy('kind')->map(fn ($rows) => $rows->pluck('item')->all());
        $context = $this->context($member);

        $build = function (string $kind, string $key, array $item, ?string $equipped, array $own) use ($member, $context) {
            $free = (int) $item['price'] === 0;
            $owned = $free || in_array($key, $own, true);
            $lock = $owned ? null : $this->lock($item['requires'] ?? [], $context);

            return $item + [
                'key' => $key,
                'kind' => $kind,
                'owned' => $owned,
                'equipped' => ($equipped ?? config("shop.default_$kind")) === $key,
                'lock' => $lock,
                'affordable' => $member->coins >= $item['price'],
            ];
        };

        $titles = [];
        foreach (config('shop.titles') as $key => $item) {
            $titles[] = $build('title', $key, $item, $member->title_key, $bought->get('title', []));
        }

        $frames = [];
        foreach (config('shop.frames') as $key => $item) {
            $frames[] = $build('frame', $key, $item, $member->frame_key, $bought->get('frame', []));
        }

        $wins = $member->player_id === null
            ? collect()
            : ChallengeWin::where('player_id', $member->player_id)->get()->groupBy('challenge');
        $weekly = [];
        foreach (ChallengeCatalog::MISSIONS as $key => $mission) {
            $rows = $wins->get($key);
            $weekly[] = $mission + [
                'key' => $key,
                'item' => self::WEEKLY_PREFIX.$key,
                'owned' => $rows !== null,
                'wins' => $rows?->count() ?? 0,
                'last' => $rows?->max('week_start'),
                'equipped' => $member->title_key === self::WEEKLY_PREFIX.$key,
            ];
        }

        // The Raja Bingo title is held by the winner of the latest Bingo week, until the next winner.
        $crowns = BingoBoard::where('king_member_id', $member->id)->whereNotNull('settled_at');
        $weekly[] = [
            'icon' => config('bingo.title.icon'),
            'name' => config('bingo.title.label'),
            'description' => 'Juara Bingo Rebutan minggu lalu. Gelarnya dipegang sampai ada juara baru',
            'key' => 'bingo',
            'item' => config('bingo.title.key'),
            'owned' => app(Bingo::class)->kingId() === $member->id,
            'wins' => (clone $crowns)->count(),
            'last' => (clone $crowns)->max('week_start'),
            'equipped' => $member->title_key === config('bingo.title.key'),
        ];

        return ['titles' => $titles, 'weekly' => $weekly, 'frames' => $frames];
    }

    /** @throws ValidationException */
    public function buy(Member $member, string $kind, string $key): void
    {
        $item = $this->find($kind, $key);

        if ((int) $item['price'] === 0 || $this->hasItem($member, $kind, $key)) {
            $this->fail('Item ini sudah jadi milikmu.');
        }

        if ($this->lock($item['requires'] ?? [], $this->context($member)) !== null) {
            $this->fail('Syarat item ini belum terpenuhi.');
        }

        $this->wallet->ensureStart($member);

        try {
            DB::transaction(function () use ($member, $kind, $key, $item) {
                MemberItem::create(['member_id' => $member->id, 'kind' => $kind, 'item' => $key, 'price' => $item['price']]);
                $this->wallet->add($member, -$item['price'], 'shop', 'Toko: '.$item['name'], 'shop:'.$kind.':'.$key);
            });
        } catch (UniqueConstraintViolationException) {
            $this->fail('Item ini sudah jadi milikmu.');
        } catch (InsufficientCoins) {
            $this->fail('Saldo tidak cukup.');
        }
    }

    /** @throws ValidationException */
    public function equip(Member $member, string $kind, string $key): void
    {
        $column = $kind === MemberItem::TITLE ? 'title_key' : 'frame_key';
        $default = config("shop.default_$kind");

        if ($kind === MemberItem::TITLE && $key === config('bingo.title.key')) {
            if (app(Bingo::class)->kingId() !== $member->id) {
                $this->fail('Gelar Raja Bingo dipegang juara minggu lalu.');
            }
        } elseif ($kind === MemberItem::TITLE && str_starts_with($key, self::WEEKLY_PREFIX)) {
            $mission = substr($key, strlen(self::WEEKLY_PREFIX));

            if (! isset(ChallengeCatalog::MISSIONS[$mission]) || ! $this->wonWeekly($member, $mission)) {
                $this->fail('Gelar mingguan ini belum kamu menangkan.');
            }
        } else {
            $item = $this->find($kind, $key);

            if ((int) $item['price'] > 0 && ! $this->hasItem($member, $kind, $key)) {
                $this->fail('Item ini belum kamu beli.');
            }
        }

        $member->forceFill([$column => $key === $default ? null : $key])->save();
    }

    private function hasItem(Member $member, string $kind, string $key): bool
    {
        return MemberItem::where(['member_id' => $member->id, 'kind' => $kind, 'item' => $key])->exists();
    }

    private function wonWeekly(Member $member, string $mission): bool
    {
        return $member->player_id !== null && ChallengeWin::where(['player_id' => $member->player_id, 'challenge' => $mission])->exists();
    }

    /** @return array<string, mixed> */
    private function find(string $kind, string $key): array
    {
        $item = config('shop.'.($kind === MemberItem::TITLE ? 'titles' : 'frames').'.'.$key);

        if (! in_array($kind, [MemberItem::TITLE, MemberItem::FRAME], true) || $item === null) {
            $this->fail('Item tidak dikenal.');
        }

        return $item;
    }

    /** What the conditions are checked against. @return array<string, mixed> */
    private function context(Member $member): array
    {
        $tier = null;

        if ($member->player !== null) {
            $tier = $this->overview->profiles(new EloquentCollection([$member->player]))[$member->player_id]['tier'] ?? null;
        }

        return [
            'regions' => RegionHolding::where('member_id', $member->id)->count(),
            'bet_wins' => Bet::where('member_id', $member->id)->where('outcome', 'won')->count(),
            'daily_streak' => $this->wallet->daily($member)['streak'],
            'tier' => $tier === null ? -1 : (int) array_search(strtoupper($tier), self::TIERS, true),
        ];
    }

    /** The text of the first unmet condition, or null when everything is met. */
    private function lock(array $requires, array $context): ?string
    {
        foreach ($requires as $type => $value) {
            [$met, $text] = match ($type) {
                'regions' => [$context['regions'] >= $value, 'Syarat: punya '.$value.' wilayah'],
                'bet_wins' => [$context['bet_wins'] >= $value, 'Syarat: '.$value.' taruhan menang'],
                'daily_streak' => [$context['daily_streak'] >= $value, 'Syarat: '.$value.' hari beruntun bonus harian'],
                'tier' => [$context['tier'] >= array_search($value, self::TIERS, true), 'Syarat: rank '.ucfirst(strtolower($value)).' ke atas'],
                default => [true, ''],
            };

            if (! $met) {
                return $text;
            }
        }

        return null;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['shop' => $message]);
    }
}
