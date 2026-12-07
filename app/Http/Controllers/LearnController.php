<?php

namespace App\Http\Controllers;

use App\Services\Learn\ChampionGroup;
use App\Services\Learn\ItemText;
use App\Services\Learn\ItemUsage;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\GuideCallouts;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Belajar": general League of Legends knowledge. Champions, items and runes
 * come from Data Dragon (cached); terms and role guides are in config/belajar.php.
 */
class LearnController extends Controller
{
    /** Champions drawn on the cards of the start page. */
    private const CARD_CHAMPIONS = ['champions' => 'Ahri', 'items' => 'Ornn', 'guide' => 'Garen'];

    /** Filters of the item list: label => Data Dragon tags. */
    private const ITEM_FILTERS = [
        'damage' => ['Damage', ['Damage', 'CriticalStrike', 'AttackSpeed', 'ArmorPenetration', 'LifeSteal', 'OnHit']],
        'sihir' => ['Sihir', ['SpellDamage', 'MagicPenetration']],
        'pertahanan' => ['Pertahanan', ['Armor', 'SpellBlock', 'Health', 'Tenacity']],
        'sepatu' => ['Sepatu', ['Boots']],
        'support' => ['Support', ['GoldPer', 'Vision']],
    ];

    public function __construct(private readonly DataDragonService $ddragon) {}

    public function hub(): View
    {
        $champions = array_values($this->ddragon->learnChampions());
        // Every term of every group, as [term, meaning].
        $terms = collect(config('belajar.terms'))->flatMap(fn (array $group) => $group['items'])->map(fn (array $item) => [$item[0], $item[2]])->values()->all();
        $day = (int) now()->format('z');

        return view('learn.hub', [
            'championCount' => count($champions),
            'cards' => self::CARD_CHAMPIONS,
            'term' => $terms[$day % max(count($terms), 1)] ?? null,
            // The same champion all day, a different one tomorrow.
            'champion' => $champions === [] ? null : $champions[($day * 7) % count($champions)],
        ]);
    }

    public function champions(): View
    {
        $champions = array_values($this->ddragon->learnChampions());
        $day = (int) now()->format('z');

        return view('learn.champions', [
            'champions' => $champions,
            // How many champions each role has, for the filter chips.
            'roles' => collect($champions)->pluck('tags')->flatten()->countBy()->sortKeys()->all(),
            // The same champion all day, as on the Belajar start page.
            'feature' => $champions === [] ? null : $champions[($day * 7) % count($champions)],
        ]);
    }

    public function champion(int $championId, ChampionGroup $group): View
    {
        $champion = $this->ddragon->learnChampion($championId);

        abort_if($champion === null, 404);

        return view('learn.champion', [
            'champion' => $champion,
            'players' => $group->players($championId),
        ]);
    }

    public function items(ItemText $text, ItemUsage $usage, ?int $itemId = null): View
    {
        $items = $this->ddragon->learnItems();
        $explained = config('belajar.items');

        $selected = $items[$itemId ?? 0] ?? null;

        abort_if($itemId !== null && $selected === null && $items !== [], 404);

        // No item opens until one is asked for: the page then shows a hint to pick one.

        $list = collect($items)
            ->filter(fn (array $item) => $item['finished'] || $item['boots'])
            // Data Dragon lists some items again under a higher id (another mode's variant, other price): show the base one only.
            ->sortBy('id')
            ->unique('name')
            ->map(fn (array $item) => $item + [
                'filters' => collect(self::ITEM_FILTERS)
                    ->filter(fn (array $filter) => array_intersect($filter[1], $item['tags']) !== [])
                    ->keys()
                    ->all(),
                'explained' => isset($explained[$item['id']]),
            ])
            ->sortBy('name')
            ->values()
            ->all();

        return view('learn.items', [
            'list' => $list,
            'filters' => array_map(fn (array $filter) => $filter[0], self::ITEM_FILTERS),
            'selected' => $selected,
            'parts' => $selected ? array_map(fn (int $id) => $items[$id] ?? null, array_values(array_unique($selected['from']))) : [],
            'upgrades' => $selected ? array_values(array_filter(array_map(fn (int $id) => $items[$id] ?? null, $selected['into']))) : [],
            'partCounts' => $selected ? array_count_values($selected['from']) : [],
            'text' => $selected ? $text->parse($selected['description']) : null,
            'how' => $selected ? ($explained[$selected['id']] ?? null) : null,
            'usage' => $selected ? $usage->forItem($selected['id']) : null,
            'usageGames' => $usage->games(),
            'minUses' => ItemUsage::MIN_USES,
            'hard' => collect($explained)->keys()->filter(fn ($id) => isset($items[$id]))->map(fn ($id) => $items[$id])->values()->all(),
        ]);
    }

    public function runes(Request $request): View
    {
        $trees = $this->ddragon->learnRunes();
        $tree = collect($trees)->firstWhere('id', (int) $request->query('tree')) ?? ($trees[0] ?? null);

        return view('learn.runes', ['trees' => $trees, 'tree' => $tree]);
    }

    public function guide(GuideCallouts $callouts): View
    {
        return view('learn.guide', [
            'terms' => config('belajar.terms'),
            'mistakes' => $callouts->attach(config('belajar.mistakes')),
            'roles' => $callouts->attachToRoles(config('belajar.roles')),
        ]);
    }
}
