<?php

namespace App\Services\Draft;

use App\Services\Stats\Lanes;
use Illuminate\Http\Request;

/**
 * What the visitor of Tim Building chose, carried in the address so a draft can
 * be shared:
 *
 *   players=1,2,3              who is playing
 *   roles=1.TOP,3.MIDDLE       lanes the visitor set (the rest is suggested)
 *   picks=1.54,JUNGLE.113      champion per friend (player id) or per lane left to someone outside the group
 */
final class DraftSelection
{
    public const MIN_PLAYERS = 3;

    public const MAX_PLAYERS = 5;

    /**
     * @param  list<int>  $players
     * @param  array<int, string>  $roles  player id => lane
     * @param  array<int|string, int>  $picks  player id or lane => champion id
     */
    public function __construct(
        public readonly array $players = [],
        public readonly array $roles = [],
        public readonly array $picks = [],
    ) {}

    /** @param  list<int>  $activeIds */
    public static function fromRequest(Request $request, array $activeIds): self
    {
        $players = array_map('intval', self::items($request->query('players')));
        $players = array_slice(array_values(array_unique(array_intersect($players, $activeIds))), 0, self::MAX_PLAYERS);
        $roles = [];

        foreach (self::items($request->query('roles')) as $item) {
            [$id, $lane] = array_pad(explode('.', $item, 2), 2, '');

            if (in_array((int) $id, $players, true) && isset(Lanes::LABELS[$lane]) && ! in_array($lane, $roles, true)) {
                $roles[(int) $id] = $lane;
            }
        }

        $picks = [];

        foreach (self::items($request->query('picks')) as $item) {
            [$owner, $champion] = array_pad(explode('.', $item, 2), 2, '');
            $owner = isset(Lanes::LABELS[$owner]) ? $owner : (in_array((int) $owner, $players, true) ? (int) $owner : null);

            if ($owner !== null && (int) $champion > 0 && ! in_array((int) $champion, $picks, true)) {
                $picks[$owner] = (int) $champion;
            }
        }

        return new self($players, $roles, $picks);
    }

    public function url(): string
    {
        $join = fn (array $values) => implode(',', array_map(fn ($key, $value) => "{$key}.{$value}", array_keys($values), $values));
        $query = array_filter([
            'players' => implode(',', $this->players),
            'roles' => $join($this->roles),
            'picks' => $join($this->picks),
        ]);

        // Commas and dots are safe in a query and keep shared links readable.
        return route('draft').($query === [] ? '' : '?'.str_replace('%2C', ',', http_build_query($query)));
    }

    public function togglePlayer(int $id): self
    {
        if (! in_array($id, $this->players, true)) {
            return new self([...$this->players, $id], $this->roles, $this->picks);
        }

        $roles = $this->roles;
        $picks = $this->picks;
        unset($roles[$id], $picks[$id]);

        return new self(array_values(array_diff($this->players, [$id])), $roles, $picks);
    }

    /**
     * Fix lanes chosen by the visitor.
     *
     * @param  array<int, string>  $lanes  player id => lane
     */
    public function withRoles(array $lanes): self
    {
        $kept = array_filter($this->roles, fn (string $lane, int $id) => ! isset($lanes[$id]) && ! in_array($lane, $lanes, true), ARRAY_FILTER_USE_BOTH);

        return new self($this->players, $kept + $lanes, $this->picks);
    }

    public function withoutRoles(): self
    {
        return new self($this->players, [], $this->picks);
    }

    /** Pick a champion for a friend or an outside lane; picking the same one again takes it back. */
    public function togglePick(int|string $owner, int $champion): self
    {
        $picked = ($this->picks[$owner] ?? null) === $champion;
        $picks = array_filter($this->picks, fn (int $other) => $other !== $champion);
        unset($picks[$owner]);

        if (! $picked) {
            $picks[$owner] = $champion;
        }

        return new self($this->players, $this->roles, $picks);
    }

    /** @return list<string> */
    private static function items(mixed $value): array
    {
        return is_string($value) && $value !== '' ? array_slice(explode(',', $value), 0, 20) : [];
    }
}
