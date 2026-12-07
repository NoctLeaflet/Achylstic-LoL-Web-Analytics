<?php

namespace App\Services\Member;

use App\Models\Member;
use App\Services\Riot\DataDragonService;

/**
 * The picture of a member: a Data Dragon profile icon or a champion skin tile.
 * Choices are checked against Data Dragon's own lists; with no choice the letter avatar shows.
 */
final class Avatars
{
    public const ICON = 'icon';

    public const CHAMPION = 'champion';

    /** Icons per page of the picker. */
    public const PAGE = 48;

    public function __construct(private readonly DataDragonService $ddragon) {}

    /** The image URL of a member, or null for the letter avatar. */
    public function url(?Member $member): ?string
    {
        if ($member === null || $member->avatar_type === null || $member->avatar_ref === null) {
            return null;
        }

        if ($member->avatar_type === self::ICON) {
            return $this->ddragon->profileIcon((int) $member->avatar_ref);
        }

        [$file, $skin] = $this->split($member->avatar_ref);

        return $file === null ? null : $this->ddragon->championTile($file, $skin);
    }

    /**
     * One page of profile icons, newest first. A search is an icon number or part of one.
     *
     * @return array{items: list<array{ref: string, url: string|null}>, more: bool}
     */
    public function icons(string $query = '', int $offset = 0): array
    {
        $ids = $this->ddragon->profileIconIds();
        $query = trim($query);

        if ($query !== '') {
            $ids = array_values(array_filter($ids, fn (int $id) => str_contains((string) $id, $query)));
        }

        $page = array_slice($ids, max($offset, 0), self::PAGE);

        return [
            'items' => array_map(fn (int $id) => ['ref' => (string) $id, 'url' => $this->ddragon->profileIcon($id)], $page),
            'more' => max($offset, 0) + self::PAGE < count($ids),
        ];
    }

    /**
     * Champions for the picker, filtered by name.
     *
     * @return list<array{file: string, name: string, url: string}>
     */
    public function champions(string $query = ''): array
    {
        $query = mb_strtolower(trim($query));
        $list = [];

        foreach ($this->ddragon->championTraits() as $champion) {
            if ($query === '' || str_contains(mb_strtolower($champion['name']), $query)) {
                $list[] = ['file' => $champion['file'], 'name' => $champion['name'], 'url' => $this->ddragon->championTile($champion['file'])];
            }
        }

        usort($list, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return $list;
    }

    /**
     * @return list<array{num: int, name: string, url: string}>
     */
    public function skins(string $file): array
    {
        return array_map(
            fn (array $skin) => $skin + ['url' => $this->ddragon->championTile($file, $skin['num'])],
            $this->ddragon->championSkins($file),
        );
    }

    /** Saves a choice when it exists in Data Dragon; false when it is not valid. Type "none" goes back to the letter. */
    public function choose(Member $member, string $type, ?string $ref): bool
    {
        if ($type === 'none') {
            $member->forceFill(['avatar_type' => null, 'avatar_ref' => null])->save();

            return true;
        }

        $ref = (string) $ref;

        if ($type === self::ICON) {
            if (! ctype_digit($ref) || ! in_array((int) $ref, $this->ddragon->profileIconIds(), true)) {
                return false;
            }

            $ref = (string) (int) $ref;
        } elseif ($type === self::CHAMPION) {
            [$file, $skin] = $this->split($ref);

            if ($file === null || ! in_array($skin, array_column($this->ddragon->championSkins($file), 'num'), true)) {
                return false;
            }

            $ref = "{$file}:{$skin}";
        } else {
            return false;
        }

        $member->forceFill(['avatar_type' => $type, 'avatar_ref' => $ref])->save();

        return true;
    }

    /**
     * "Ahri:3" => ["Ahri", 3]; [null, 0] when malformed.
     *
     * @return array{0: string|null, 1: int}
     */
    private function split(string $ref): array
    {
        if (! preg_match('/^([A-Za-z0-9]{1,30}):(\d{1,3})$/', $ref, $match)) {
            return [null, 0];
        }

        return [$match[1], (int) $match[2]];
    }
}
