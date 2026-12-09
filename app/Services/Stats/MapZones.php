<?php

namespace App\Services\Stats;

/**
 * Names the part of Summoner's Rift a point is in, seen from the team of the player: the three lanes,
 * the river, the jungle of the own or the enemy side, and the two bases. Points are percentages of
 * the map picture (x from the left, y from the top), like everywhere else on the heat map.
 */
final class MapZones
{
    public const LABELS = [
        'top' => 'Top lane',
        'mid' => 'Mid lane',
        'bot' => 'Bot lane',
        'river' => 'sungai',
        'jungle_own' => 'jungle sendiri',
        'jungle_enemy' => 'jungle lawan',
        'base_own' => 'base sendiri',
        'base_enemy' => 'base lawan',
    ];

    private const BLUE = 100;

    /** How wide a lane or the river is, as a share of the map. */
    private const BAND = 0.09;

    /** @return key of LABELS */
    public static function of(float $xPercent, float $yPercent, int $team): string
    {
        // u to the right and v upwards, both 0-1: the blue base is at (0, 0), the red one at (1, 1).
        $u = min(max($xPercent / 100, 0), 1);
        $v = min(max(1 - $yPercent / 100, 0), 1);

        if ($u < 0.17 && $v < 0.17) {
            return $team === self::BLUE ? 'base_own' : 'base_enemy';
        }

        if ($u > 0.83 && $v > 0.83) {
            return $team === self::BLUE ? 'base_enemy' : 'base_own';
        }

        if (($u < 0.22 && $v > 0.22) || ($v > 0.78 && $u < 0.78)) {
            return 'top';
        }

        if (($v < 0.22 && $u > 0.22) || ($u > 0.78 && $v < 0.78)) {
            return 'bot';
        }

        if (abs($u - $v) < self::BAND) {
            return 'mid';
        }

        if (abs($u + $v - 1) < self::BAND) {
            return 'river';
        }

        // The river runs from the top left to the bottom right: below it is the blue half.
        $blueHalf = $u + $v < 1;

        return $blueHalf === ($team === self::BLUE) ? 'jungle_own' : 'jungle_enemy';
    }
}
