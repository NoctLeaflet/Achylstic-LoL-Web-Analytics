<?php

namespace App\Services\Member;

use App\Models\Bet;
use App\Models\Member;
use App\Models\MemberCollectible;
use App\Models\RegionHolding;
use App\Services\Gacha\Gacha;
use Illuminate\Support\Collection;

/**
 * What members may see of each other: the look, the gacha collection and the betting record.
 * Reading only. Coins, coin history, missions and open bets stay private.
 */
final class Showcase
{
    public function __construct(
        private readonly Gacha $gacha,
        private readonly Avatars $avatars,
        private readonly Badges $badges,
    ) {}

    /**
     * Every approved member as a card, the biggest collections first.
     *
     * @return Collection<int, array{member: Member, banner: string|null, banners: int, icons: int, badges: int, regions: int}>
     */
    public function directory(): Collection
    {
        $members = Member::where('status', Member::APPROVED)->get();
        $ids = $members->modelKeys();

        $items = MemberCollectible::whereIn('member_id', $ids)->selectRaw('member_id, kind, COUNT(*) as total')->groupBy('member_id', 'kind')->get();
        $regions = RegionHolding::whereIn('member_id', $ids)->selectRaw('member_id, COUNT(*) as total')->groupBy('member_id')->pluck('total', 'member_id');
        $badges = $this->badges->counts($ids);
        $count = fn (Member $member, string $kind) => (int) ($items->first(fn ($row) => $row->member_id === $member->id && $row->kind === $kind)?->total ?? 0);

        return $members->map(fn (Member $member) => [
            'member' => $member,
            'banner' => $this->avatars->bannerUrl($member),
            'banners' => $count($member, MemberCollectible::BANNER),
            'icons' => $count($member, MemberCollectible::ICON),
            'badges' => $badges[$member->id] ?? 0,
            'regions' => (int) ($regions[$member->id] ?? 0),
        ])->sort(fn (array $a, array $b) => [$b['banners'] + $b['icons'], $a['member']->display_name] <=> [$a['banners'] + $a['icons'], $b['member']->display_name])->values();
    }

    /**
     * What the member got from the gacha (the free starter icons are left out), rarest first.
     *
     * @return array{banners: list<array<string, mixed>>, icons: list<array<string, mixed>>, rarities: list<array{label: string, color: string, count: int}>}
     */
    public function collection(Member $member): array
    {
        $order = array_keys((array) config('gacha.rarities'));

        $items = MemberCollectible::where('member_id', $member->id)->orderByDesc('obtained_at')->orderByDesc('id')->get()
            ->map(fn (MemberCollectible $row) => $this->gacha->item($row->kind, $row->ref, $row->name))
            // A stable sort: within one rarity the newest stays first.
            ->sortByDesc(fn (array $item) => array_search($item['rarity'], $order, true))
            ->values();

        $rarities = collect(array_reverse($order))->map(fn (string $key) => [
            'label' => (string) config("gacha.rarities.{$key}.label"),
            'color' => (string) config("gacha.rarities.{$key}.color"),
            'count' => $items->where('rarity', $key)->count(),
        ])->all();

        return [
            'banners' => $items->where('kind', MemberCollectible::BANNER)->values()->all(),
            'icons' => $items->where('kind', MemberCollectible::ICON)->values()->all(),
            'rarities' => $rarities,
        ];
    }

    /**
     * The record of the finished bets.
     *
     * @return array{won: int, lost: int, winrate: int|null, net: int, best: int, recent: list<Bet>}
     */
    public function bets(Member $member): array
    {
        $decided = Bet::where('member_id', $member->id)->where('status', Bet::SETTLED)->whereIn('outcome', ['won', 'lost'])->get(['outcome', 'payout', 'matched']);
        $won = $decided->where('outcome', 'won');
        $gain = fn (Bet $bet) => $bet->payout - $bet->matched;

        return [
            'won' => $won->count(),
            'lost' => $decided->count() - $won->count(),
            'winrate' => $decided->isEmpty() ? null : (int) round($won->count() / $decided->count() * 100),
            'net' => (int) $decided->sum($gain),
            'best' => (int) ($won->map($gain)->max() ?? 0),
            'recent' => Bet::with('player')->where('member_id', $member->id)->where('status', Bet::SETTLED)->whereIn('outcome', ['won', 'lost'])->orderByDesc('settled_at')->limit(5)->get()->all(),
        ];
    }
}
