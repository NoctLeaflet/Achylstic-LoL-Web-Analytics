<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Services\Learn\ChampionGroup;
use App\Services\Learn\ItemText;
use App\Services\Learn\ItemUsage;
use App\Services\Riot\DataDragonService;
use App\Services\Stats\GuideCallouts;
use App\Services\Stats\ItemClasses;
use App\Services\Youtube\RelatedVideos;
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
            'videos' => Video::shown()->orderByDesc('published_at')->limit(4)->get(),
        ]);
    }

    /** The guide videos, newest first, with the topic filter. */
    public function videos(Request $request): View
    {
        $all = Video::shown()->orderByDesc('published_at')->get();
        $topics = (array) config('videos.topics');
        $topic = $request->query('topik');
        $topic = is_string($topic) && isset($topics[$topic]) ? $topic : null;

        // ?video=ID opens that video at once (the links from the Panduan page); an unknown id is ignored.
        $open = $all->firstWhere('video_id', $request->query('video'));

        return view('learn.videos', [
            'open' => $open === null ? null : ['id' => $open->video_id, 'title' => $open->title, 'url' => $open->watchUrl()],
            'videos' => $topic === null ? $all : $all->where('topic', $topic)->values(),
            'total' => $all->count(),
            'topics' => collect($topics)->map(fn (array $info, string $key) => $info + ['count' => $all->where('topic', $key)->count()])->all(),
            'topic' => $topic,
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
            'skins' => array_map(fn (array $skin) => [
                'name' => $skin['num'] === 0 ? $champion['name'].' klasik' : $skin['name'],
                'splash' => $this->ddragon->championSplashSkin($champion['file'], $skin['num']),
            ], $this->ddragon->championSkins($champion['file'])),
        ]);
    }

    public function items(ItemText $text, ItemUsage $usage, ItemClasses $classes, ?int $itemId = null): View
    {
        $items = $this->ddragon->learnItems();
        $explained = config('belajar.items');
        // A stage that shares another item's explanation (Archangel's Staff and Seraph's Embrace, for example).
        $how = fn (int $id) => $explained[config('belajar.item_aliases')[$id] ?? $id] ?? null;

        $selected = $items[$itemId ?? 0] ?? null;

        abort_if($itemId !== null && $selected === null && $items !== [], 404);

        // No item opens until one is asked for: the page then shows a hint to pick one.

        $list = collect($items)
            ->filter(fn (array $item) => $item['finished'] || $item['boots'])
            // Data Dragon lists some items again under a higher id (another mode's variant, other price): show the base one only.
            ->sortBy('id')
            ->unique('name')
            ->map(fn (array $item) => $item + [
                // Boots have their own category instead of a champion class.
                'filters' => $item['boots'] ? ['shoes'] : $classes->for($item),
                'explained' => $how($item['id']) !== null,
            ])
            ->sortBy('name')
            ->values()
            ->all();

        return view('learn.items', [
            'list' => $list,
            'filters' => array_combine(ItemClasses::CLASSES, array_map('ucfirst', ItemClasses::CLASSES)) + ['shoes' => 'Shoes'],
            'selected' => $selected,
            'parts' => $selected ? array_map(fn (int $id) => $items[$id] ?? null, array_values(array_unique($selected['from']))) : [],
            'upgrades' => $selected ? array_values(array_filter(array_map(fn (int $id) => $items[$id] ?? null, $selected['into']))) : [],
            'partCounts' => $selected ? array_count_values($selected['from']) : [],
            'text' => $selected ? $text->parse($selected['description']) : null,
            'how' => $selected ? $how($selected['id']) : null,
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

    public function guide(GuideCallouts $callouts, RelatedVideos $related): View
    {
        $terms = (array) config('belajar.terms');

        return view('learn.guide', [
            'terms' => $terms,
            // The guide videos that explain a term, shown on its card.
            'relatedVideos' => $related->forTerms(collect($terms)->flatMap(fn (array $group) => array_column($group['items'], 0))->all()),
            'mistakes' => $callouts->attach(config('belajar.mistakes')),
            'roles' => $callouts->attachToRoles(config('belajar.roles')),
        ]);
    }
}
