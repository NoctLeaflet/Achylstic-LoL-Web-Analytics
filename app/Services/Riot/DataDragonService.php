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

    /** The wide splash art of a champion's base skin. These are not versioned. */
    public function championSplash(?string $championName, ?int $championId = null): ?string
    {
        $file = $championId ? ($this->championFiles()[$championId] ?? null) : null;
        $file ??= $championName;

        return $file ? $this->baseUrl().'/cdn/img/champion/splash/'.rawurlencode($file).'_0.jpg' : null;
    }

    /** The tall loading-screen art of a champion's base skin. Not versioned either. */
    public function championLoading(?string $championName, ?int $championId = null): ?string
    {
        $file = $championId ? ($this->championFiles()[$championId] ?? null) : null;
        $file ??= $championName;

        return $file ? $this->baseUrl().'/cdn/img/champion/loading/'.rawurlencode($file).'_0.jpg' : null;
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
