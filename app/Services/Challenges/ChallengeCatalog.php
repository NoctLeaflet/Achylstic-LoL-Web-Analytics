<?php

namespace App\Services\Challenges;

use App\Support\Format;

/** The pool of weekly missions. The order matters: each week takes the next three. */
final class ChallengeCatalog
{
    public const MIN_GAMES = 3;

    public const MIN_GAMES_AVERAGE = 5;

    public const MISSIONS = [
        'vision' => ['icon' => '👁️', 'name' => 'Mata Dewa', 'description' => 'Vision score tertinggi dalam satu game', 'minimum' => self::MIN_GAMES, 'unit' => 'vision'],
        'bomber' => ['icon' => '💣', 'name' => 'Tukang Bom', 'description' => 'Damage per menit tertinggi dalam satu game', 'minimum' => self::MIN_GAMES, 'unit' => 'dmg/mnt'],
        'survivor' => ['icon' => '🛡️', 'name' => 'Susah Mati', 'description' => 'Rata-rata death terendah minggu ini', 'minimum' => self::MIN_GAMES_AVERAGE, 'unit' => 'death'],
        'friend' => ['icon' => '🤝', 'name' => 'Sahabat Sejati', 'description' => 'Assist terbanyak dalam satu game', 'minimum' => self::MIN_GAMES, 'unit' => 'assist'],
        'streak' => ['icon' => '🔥', 'name' => 'Lagi Panas', 'description' => 'Rentetan menang terpanjang minggu ini', 'minimum' => self::MIN_GAMES, 'unit' => 'menang beruntun'],
        'farmer' => ['icon' => '🌾', 'name' => 'Petani Teladan', 'description' => 'CS per menit tertinggi dalam satu game', 'minimum' => self::MIN_GAMES, 'unit' => 'CS/mnt'],
        'steady' => ['icon' => '🎯', 'name' => 'Si Konsisten', 'description' => 'Skor rata-rata tertinggi minggu ini', 'minimum' => self::MIN_GAMES_AVERAGE, 'unit' => 'skor'],
        'explorer' => ['icon' => '🧭', 'name' => 'Petualang', 'description' => 'Menang dengan champion berbeda terbanyak', 'minimum' => self::MIN_GAMES, 'unit' => 'champion'],
    ];

    public const PER_WEEK = 3;

    /** @return list<string> the missions of the week with this running number */
    public static function forWeek(int $number): array
    {
        $keys = array_keys(self::MISSIONS);

        // Three of eight, moving on by three: every mission comes back before any pattern repeats.
        return array_map(fn (int $i) => $keys[($number * self::PER_WEEK + $i) % count($keys)], range(0, self::PER_WEEK - 1));
    }

    public static function value(string $key, float $value): string
    {
        return Format::number($value, match ($key) {
            'farmer', 'survivor', 'steady' => 1,
            default => 0,
        });
    }
}
