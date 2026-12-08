<?php

namespace App\Services\Riot;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Data Dragon: static asset URLs (champion, item and profile icons).
 *
 * The latest game version comes from /api/versions.json and is cached. This is
 * a public CDN, so it does not use RiotClient, the API key or its rate limits.
 * When the version cannot be determined the URL helpers return null and the
 * views fall back to a placeholder.
 *
 * Pages ask for many icons, so cache reads are memoised for the request or job:
 * with the database cache store every read would otherwise be a query.
 */
class DataDragonService
{
    private const VERSION_KEY = 'ddragon.version';

    private const LAST_KNOWN_KEY = 'ddragon.version.last-known';

    private const ABILITY_VIDEOS = 'https://d28xe8vt774jo5.cloudfront.net/champion-abilities';

    /**
     * Short clip of one ability (key P, Q, W, E or R) from the CDN behind the champion pages of the
     * official website. Data Dragon has no videos and this address is not a documented API, so a
     * page must still work when a file is missing.
     *
     * @return array{webm: string, mp4: string, poster: string}
     */
    public function abilityVideo(int $championId, string $key): array
    {
        $id = sprintf('%04d', $championId);
        $file = self::ABILITY_VIDEOS."/{$id}/ability_{$id}_{$key}1";

        return ['webm' => "{$file}.webm", 'mp4' => "{$file}.mp4", 'poster' => "{$file}.jpg"];
    }

    public function version(): ?string
    {
        $cached = Cache::memo()->get(self::VERSION_KEY);

        if (is_string($cached)) {
            return $cached;
        }

        $latest = $this->fetchLatestVersion();

        if ($latest !== null) {
            Cache::memo()->put(self::VERSION_KEY, $latest, now()->addHours(6));
            Cache::memo()->forever(self::LAST_KNOWN_KEY, $latest);

            return $latest;
        }

        // Data Dragon is unreachable: reuse the last known version and retry soon.
        $lastKnown = Cache::memo()->get(self::LAST_KNOWN_KEY);

        if (is_string($lastKnown)) {
            Cache::memo()->put(self::VERSION_KEY, $lastKnown, now()->addMinutes(5));

            return $lastKnown;
        }

        return null;
    }

    /**
     * Champion portrait. The numeric champion id is preferred because Data Dragon
     * file names differ from match-v5 champion names for a few champions
     * ("FiddleSticks" vs "Fiddlesticks.png"); the name is the fallback.
     */
    public function championIcon(?string $championName, ?int $championId = null): ?string
    {
        $file = $championId ? ($this->championFiles()[$championId] ?? null) : null;
        $file ??= $championName;

        return $file ? $this->asset('champion', "{$file}.png") : null;
    }

    /**
     * File name of a champion's artwork (splash, loading, tile). Same as the icon name except for
     * Fiddlesticks: the current art is "FiddleSticks", while "Fiddlesticks" is a leftover from before
     * the rework (and has no tile at all). The CDN is case sensitive.
     */
    private function artFile(string $file): string
    {
        return rawurlencode(strcasecmp($file, 'Fiddlesticks') === 0 ? 'FiddleSticks' : $file);
    }

    /** The wide splash art of a champion's base skin. These are not versioned. */
    public function championSplash(?string $championName, ?int $championId = null): ?string
    {
        $file = $championId ? ($this->championFiles()[$championId] ?? null) : null;
        $file ??= $championName;

        return $file ? $this->baseUrl().'/cdn/img/champion/splash/'.$this->artFile($file).'_0.jpg' : null;
    }

    /** The wide splash art of one skin of a champion (file name such as "Ahri"). Not versioned. */
    public function championSplashSkin(string $file, int $skin = 0): string
    {
        return $this->baseUrl().'/cdn/img/champion/splash/'.$this->artFile($file).'_'.$skin.'.jpg';
    }

    /** The tall loading-screen art of a champion's base skin. Not versioned either. */
    public function championLoading(?string $championName, ?int $championId = null): ?string
    {
        $file = $championId ? ($this->championFiles()[$championId] ?? null) : null;
        $file ??= $championName;

        return $file ? $this->baseUrl().'/cdn/img/champion/loading/'.$this->artFile($file).'_0.jpg' : null;
    }

    /**
     * Data Dragon image name per champion id, e.g. 9 => "Fiddlesticks".
     * Empty when Data Dragon cannot be reached (icons then fall back to names).
     *
     * @return array<int, string>
     */
    public function championFiles(): array
    {
        return $this->staticData('champions', function (string $version) {
            $champions = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/champion.json")->json('data') ?? [];
            $files = [];

            foreach ($champions as $champion) {
                $files[(int) $champion['key']] = (string) $champion['id'];
            }

            return $files;
        });
    }

    /**
     * Display name per champion id, e.g. 62 => "Wukong" (the image file is "MonkeyKing").
     * Empty when Data Dragon cannot be reached.
     *
     * @return array<int, string>
     */
    public function championNames(): array
    {
        return $this->staticData('champion-names', function (string $version) {
            $champions = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/champion.json")->json('data') ?? [];
            $names = [];

            foreach ($champions as $champion) {
                $names[(int) $champion['key']] = (string) $champion['name'];
            }

            return $names;
        });
    }

    /**
     * What Data Dragon says about each champion, by numeric id. "attack" and
     * "magic" are its 0-10 ratings. Empty when Data Dragon cannot be reached.
     *
     * @return array<int, array{file: string, name: string, tags: list<string>, attack: int, magic: int, range: int}>
     */
    public function championTraits(): array
    {
        return $this->staticData('champion-traits', function (string $version) {
            $champions = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/champion.json")->json('data') ?? [];
            $traits = [];

            foreach ($champions as $champion) {
                $traits[(int) $champion['key']] = [
                    'file' => (string) $champion['id'],
                    'name' => (string) ($champion['name'] ?? $champion['id']),
                    'tags' => array_values($champion['tags'] ?? []),
                    'attack' => (int) ($champion['info']['attack'] ?? 0),
                    'magic' => (int) ($champion['info']['magic'] ?? 0),
                    'range' => (int) ($champion['stats']['attackrange'] ?? 0),
                ];
            }

            return $traits;
        });
    }

    public function itemIcon(?int $itemId): ?string
    {
        return $itemId ? $this->asset('item', "{$itemId}.png") : null;
    }

    /**
     * Summoner spells by numeric id (4 = Flash), with the image file name.
     * Empty when Data Dragon cannot be reached.
     *
     * @return array<int, array{name: string, image: string}>
     */
    public function summonerSpells(): array
    {
        return $this->staticData('summoner-spells', function (string $version) {
            $spells = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/summoner.json")->json('data') ?? [];
            $result = [];

            foreach ($spells as $spell) {
                $result[(int) $spell['key']] = ['name' => (string) $spell['name'], 'image' => (string) ($spell['image']['full'] ?? '')];
            }

            return $result;
        });
    }

    public function spellIcon(?int $spellId): ?string
    {
        $image = $this->summonerSpells()[$spellId]['image'] ?? '';

        return $image !== '' ? $this->asset('spell', $image) : null;
    }

    /**
     * The four basic abilities of a champion in Q, W, E, R order, with their icons.
     * Empty when Data Dragon cannot be reached.
     *
     * @return list<array{name: string, icon: string|null}>
     */
    public function championAbilities(int $championId): array
    {
        $file = $this->championFiles()[$championId] ?? null;

        if ($file === null) {
            return [];
        }

        return $this->staticData("abilities-{$file}", function (string $version) use ($file) {
            $spells = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/champion/{$file}.json")->json("data.{$file}.spells") ?? [];

            return array_map(fn (array $spell) => [
                'name' => (string) ($spell['name'] ?? ''),
                'icon' => ! empty($spell['image']['full']) ? $this->asset('spell', $spell['image']['full']) : null,
            ], array_slice($spells, 0, 4));
        });
    }

    public function profileIcon(?int $profileIconId): ?string
    {
        return $profileIconId !== null ? $this->asset('profileicon', "{$profileIconId}.png") : null;
    }

    /**
     * Every profile icon id Data Dragon has, newest (highest id) first.
     * Empty when Data Dragon cannot be reached.
     *
     * @return list<int>
     */
    public function profileIconIds(): array
    {
        return $this->staticData('profile-icon-ids', function (string $version) {
            $ids = array_map('intval', array_keys(Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/profileicon.json")->json('data') ?? []));
            rsort($ids);

            return $ids;
        });
    }

    /**
     * The skins of one champion (file name such as "Ahri"), skin 0 first. Chromas (colour variants,
     * marked with "parentSkin") are left out: they have no artwork of their own.
     * Empty when the champion is unknown or Data Dragon cannot be reached.
     *
     * @return list<array{num: int, name: string}>
     */
    public function championSkins(string $file): array
    {
        if (! in_array($file, $this->championFiles(), true)) {
            return [];
        }

        return $this->staticData("skins-v2-{$file}", function (string $version) use ($file) {
            $skins = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/champion/{$file}.json")->json("data.{$file}.skins") ?? [];

            return array_map(fn (array $skin) => [
                'num' => (int) $skin['num'],
                'name' => (int) $skin['num'] === 0 ? 'Klasik' : (string) $skin['name'],
            ], array_values(array_filter($skins, fn (array $skin) => ! isset($skin['parentSkin']))));
        });
    }

    /** The square tile of a champion skin. Not versioned. */
    public function championTile(string $file, int $skin = 0): string
    {
        return $this->baseUrl().'/cdn/img/champion/tiles/'.$this->artFile($file).'_'.$skin.'.jpg';
    }

    /**
     * Item names and whether an item is noise in a build (potions, wards,
     * trinkets), by item id. Empty when Data Dragon cannot be reached.
     *
     * @return array<int, array{name: string, skip: bool}>
     */
    public function items(): array
    {
        return $this->staticData('items', function (string $version) {
            $items = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/item.json")->json('data') ?? [];
            $result = [];

            foreach ($items as $id => $item) {
                $tags = $item['tags'] ?? [];

                $result[(int) $id] = [
                    'name' => (string) ($item['name'] ?? ''),
                    'skip' => ($item['consumed'] ?? false) || in_array('Consumable', $tags, true) || in_array('Trinket', $tags, true),
                ];
            }

            return $result;
        });
    }

    /**
     * Where an item stands in a build, by item id: its price, whether it is a
     * finished pair of boots, and whether it is a finished big item (nothing left
     * to buy from it), as opposed to a component. Empty when Data Dragon cannot be reached.
     *
     * @return array<int, array{gold: int, boots: bool, finished: bool}>
     */
    public function itemTiers(): array
    {
        return $this->staticData('item-tiers', function (string $version) {
            $items = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/item.json")->json('data') ?? [];
            $result = [];

            foreach ($items as $id => $item) {
                $gold = (int) ($item['gold']['total'] ?? 0);
                $upgraded = (int) ($item['depth'] ?? 1) >= 2;
                $boots = in_array('Boots', $item['tags'] ?? [], true);
                $buyable = array_filter($item['into'] ?? [], fn ($next) => $items[$next]['gold']['purchasable'] ?? false);

                $result[(int) $id] = [
                    'gold' => $gold,
                    'boots' => $boots && $upgraded,
                    'finished' => ! $boots && $upgraded && $gold >= 2000 && $buyable === [],
                ];
            }

            return $result;
        });
    }

    /**
     * The rune trees (Precision, Domination, ...) with their rows of runes,
     * by tree id. Icons are paths for perkImage(). Empty when Data Dragon cannot be reached.
     *
     * @return array<int, array{id: int, name: string, icon: string, slots: list<list<array{id: int, name: string, icon: string}>>}>
     */
    public function runeTrees(): array
    {
        return $this->staticData('runes', function (string $version) {
            $trees = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/en_US/runesReforged.json")->json() ?? [];
            $result = [];

            foreach ($trees as $tree) {
                $result[(int) $tree['id']] = [
                    'id' => (int) $tree['id'],
                    'name' => (string) $tree['name'],
                    'icon' => (string) $tree['icon'],
                    'slots' => array_map(
                        fn (array $slot) => array_map(
                            fn (array $rune) => ['id' => (int) $rune['id'], 'name' => (string) $rune['name'], 'icon' => (string) $rune['icon']],
                            $slot['runes'] ?? [],
                        ),
                        $tree['slots'] ?? [],
                    ),
                ];
            }

            return $result;
        });
    }

    /** URL of a rune or rune shard image, from a path like "perk-images/Styles/7201_Precision.png". These are not versioned. */
    public function perkImage(string $path): string
    {
        return $this->baseUrl().'/cdn/img/'.implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /** Languages of the "Belajar" pages, best first: Indonesian when Riot has it, else English. */
    private const LEARN_LOCALES = ['id_ID', 'en_US'];

    /**
     * Every champion for the encyclopedia, by numeric id and sorted by name.
     * Empty when Data Dragon cannot be reached.
     *
     * @return array<int, array{id: int, file: string, name: string, title: string, tags: list<string>, blurb: string, difficulty: int, resource: string}>
     */
    public function learnChampions(): array
    {
        return $this->staticData('learn-champions-v2', function () {
            $list = [];

            foreach ($this->localized('champion')['data'] ?? [] as $champion) {
                $list[(int) $champion['key']] = [
                    'id' => (int) $champion['key'],
                    'file' => (string) $champion['id'],
                    'name' => (string) $champion['name'],
                    'title' => (string) ($champion['title'] ?? ''),
                    'tags' => array_values($champion['tags'] ?? []),
                    'blurb' => (string) ($champion['blurb'] ?? ''),
                    'difficulty' => (int) ($champion['info']['difficulty'] ?? 0),
                    'resource' => (string) ($champion['partype'] ?? ''),
                ];
            }

            uasort($list, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

            return $list;
        });
    }

    /**
     * One champion with passive, the four abilities, base stats and tips. Null when
     * the champion is unknown or Data Dragon cannot be reached.
     *
     * @return array<string, mixed>|null
     */
    public function learnChampion(int $championId): ?array
    {
        $champion = $this->learnChampions()[$championId] ?? null;

        if ($champion === null) {
            return null;
        }

        $file = $champion['file'];
        $detail = $this->staticData("learn-champion-{$file}", function () use ($file) {
            $data = $this->localized("champion/{$file}")['data'][$file] ?? null;

            if ($data === null) {
                return [];
            }

            $plain = fn (?string $text) => trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', (string) $text))));
            $stats = $data['stats'] ?? [];

            return [
                'stats' => [
                    'hp' => $stats['hp'] ?? null, 'mp' => $stats['mp'] ?? null, 'armor' => $stats['armor'] ?? null,
                    'spellblock' => $stats['spellblock'] ?? null, 'attackdamage' => $stats['attackdamage'] ?? null,
                    'attackrange' => $stats['attackrange'] ?? null, 'movespeed' => $stats['movespeed'] ?? null,
                    'hpregen' => $stats['hpregen'] ?? null,
                ],
                'passive' => [
                    'name' => (string) ($data['passive']['name'] ?? ''),
                    'description' => $plain($data['passive']['description'] ?? ''),
                    'icon' => ! empty($data['passive']['image']['full']) ? $this->asset('passive', $data['passive']['image']['full']) : null,
                ],
                'spells' => array_map(fn (array $spell, int $index) => [
                    'key' => ['Q', 'W', 'E', 'R'][$index] ?? '?',
                    'name' => (string) ($spell['name'] ?? ''),
                    'description' => $plain($spell['description'] ?? ''),
                    'cooldown' => (string) ($spell['cooldownBurn'] ?? ''),
                    'range' => (string) ($spell['rangeBurn'] ?? ''),
                    'icon' => ! empty($spell['image']['full']) ? $this->asset('spell', $spell['image']['full']) : null,
                ], array_slice($data['spells'] ?? [], 0, 4), array_keys(array_slice($data['spells'] ?? [], 0, 4))),
                'ally_tips' => array_map($plain, $data['allytips'] ?? []),
                'enemy_tips' => array_map($plain, $data['enemytips'] ?? []),
            ];
        });

        return $detail === [] ? null : $champion + $detail;
    }

    /**
     * Items bought on Summoner's Rift, by id, plus the ones such an item turns into by itself
     * (Muramana, Seraph's Embrace, ...): those have "from" = the item that was bought. "description" is Riot's own markup
     * (see ItemText); "finished" is a big item with nothing left to buy from it.
     * Empty when Data Dragon cannot be reached.
     *
     * @return array<int, array{id: int, name: string, plaintext: string, description: string, gold: int, base: int, sell: int, from: list<int>, into: list<int>, tags: list<string>, boots: bool, finished: bool}>
     */
    public function learnItems(): array
    {
        return $this->staticData('learn-items-v2', function () {
            $items = $this->localized('item')['data'] ?? [];
            $result = [];

            foreach ($items as $id => $item) {
                // The bought item an upgrade comes from; transforming items are never in the shop themselves.
                $source = ! ($item['gold']['purchasable'] ?? false) ? ($items[$item['specialRecipe'] ?? 0] ?? null) : null;
                $transforms = $source !== null && ($source['gold']['purchasable'] ?? false) && ($source['maps']['11'] ?? false)
                    && (int) ($source['depth'] ?? 1) >= 2;

                if ((! ($item['gold']['purchasable'] ?? false) && ! $transforms) || ! ($item['maps']['11'] ?? false) || ($item['name'] ?? '') === '') {
                    continue;
                }

                $gold = (int) ($item['gold']['total'] ?? 0);
                $tags = array_values($item['tags'] ?? []);
                $boots = in_array('Boots', $tags, true);
                $upgraded = (int) ($item['depth'] ?? 1) >= 2;
                $buyable = array_filter($item['into'] ?? [], fn ($next) => $items[$next]['gold']['purchasable'] ?? false);

                $result[(int) $id] = [
                    'id' => (int) $id,
                    'name' => (string) $item['name'],
                    'plaintext' => (string) ($item['plaintext'] ?? ''),
                    'description' => (string) ($item['description'] ?? ''),
                    'gold' => $gold,
                    'base' => (int) ($item['gold']['base'] ?? 0),
                    'sell' => (int) ($item['gold']['sell'] ?? 0),
                    'from' => array_map('intval', $transforms ? [$item['specialRecipe']] : ($item['from'] ?? [])),
                    'into' => array_map('intval', $item['into'] ?? []),
                    'tags' => $tags,
                    'boots' => $boots && $upgraded,
                    'finished' => ! $boots && ($upgraded || $transforms) && $gold >= 2000 && $buyable === [] && ! in_array('Consumable', $tags, true),
                ];
            }

            return $result;
        });
    }

    /**
     * The rune trees with every rune and its short description.
     * Empty when Data Dragon cannot be reached.
     *
     * @return list<array{id: int, name: string, icon: string, slots: list<list<array{id: int, name: string, icon: string, text: string}>>}>
     */
    public function learnRunes(): array
    {
        return $this->staticData('learn-runes', function () {
            $trees = [];

            foreach ($this->localized('runesReforged') as $tree) {
                $trees[] = [
                    'id' => (int) $tree['id'],
                    'name' => (string) $tree['name'],
                    'icon' => (string) $tree['icon'],
                    'slots' => array_map(
                        fn (array $slot) => array_map(fn (array $rune) => [
                            'id' => (int) $rune['id'],
                            'name' => (string) $rune['name'],
                            'icon' => (string) $rune['icon'],
                            'text' => trim(preg_replace('/\s+/', ' ', strip_tags(str_replace('<br>', ' ', (string) ($rune['shortDesc'] ?? ''))))),
                        ], $slot['runes'] ?? []),
                        $tree['slots'] ?? [],
                    ),
                ];
            }

            return $trees;
        });
    }

    /**
     * A Data Dragon file of the current version in the first language that has it.
     *
     * @return array<mixed>
     */
    private function localized(string $path): array
    {
        $version = $this->version();

        if ($version === null) {
            return [];
        }

        foreach (self::LEARN_LOCALES as $locale) {
            $response = Http::timeout(10)->get($this->baseUrl()."/cdn/{$version}/data/{$locale}/{$path}.json");
            $json = $response->successful() ? $response->json() : null;

            if (is_array($json) && $json !== []) {
                return $json;
            }
        }

        return [];
    }

    /**
     * Static data of the current game version, cached per version. A failed
     * download is remembered for a few minutes only, so it is retried soon.
     *
     * @param  callable(string): array<mixed>  $fetch
     * @return array<mixed>
     */
    private function staticData(string $name, callable $fetch): array
    {
        $version = $this->version();

        if ($version === null) {
            return [];
        }

        $key = "ddragon.{$name}.{$version}";
        $cached = Cache::memo()->get($key);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $data = $fetch($version);
        } catch (Throwable) {
            $data = [];
        }

        Cache::memo()->put($key, $data, $data === [] ? now()->addMinutes(5) : now()->addDay());

        return $data;
    }

    private function asset(string $folder, string $file): ?string
    {
        $version = $this->version();

        if ($version === null) {
            return null;
        }

        return $this->baseUrl()."/cdn/{$version}/img/{$folder}/".rawurlencode($file);
    }

    private function fetchLatestVersion(): ?string
    {
        try {
            $response = Http::timeout(5)->get($this->baseUrl().'/api/versions.json');
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $latest = $response->json()[0] ?? null;

        return is_string($latest) && $latest !== '' ? $latest : null;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.ddragon.base_url'), '/');
    }
}
