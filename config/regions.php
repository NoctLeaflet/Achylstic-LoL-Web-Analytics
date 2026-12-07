<?php

// Runeterra regions that members buy with Poro Coin. Virtual coins only.
return [
    // Price of the next region of a member: base price + this share per region they already own.
    'price_step' => 0.40,

    // Weekly income grows by this share of the base income per level above 1 (max_level).
    'level_income_step' => 0.20,
    'max_level' => 5,
    // Upgrade and fortress cost this share of the base price.
    'upgrade_cost' => 0.25,
    'fortress_cost' => 0.30,
    'max_fortress' => 3,
    // Defense points per fortress level, added to the owner's average score in a duel.
    'fortress_points' => 2,

    // Unclaimed income stops piling up after this many days.
    'income_cap_days' => 14,

    'duel' => [
        'days' => 7,
        'min_games' => 5,
        // Attack fee (gone) and deposit (back unless the challenger wins), as shares of the base price.
        'fee' => 0.10,
        'deposit' => 0.40,
        // After defending successfully the region cannot be attacked for this many days.
        'shield_days' => 3,
        // One attack per challenger per this many days.
        'cooldown_days' => 7,
        // Queues that count: Ranked Solo/Duo, Ranked Flex, Normal Draft, Normal Blind.
        'queues' => [420, 440, 400, 430],
    ],

    // Art: the splash art of a champion from Data Dragon. A file public/images/regions/{key}.(webp|jpg|png)
    // replaces it, so own artwork can be dropped in later without touching code.
    'regions' => [
        'demacia' => ['name' => 'Demacia', 'icon' => '🛡️', 'color' => '#f59e0b', 'art' => 'Garen', 'price' => 4500, 'income' => 220],
        'noxus' => ['name' => 'Noxus', 'icon' => '⚔️', 'color' => '#dc2626', 'art' => 'Darius', 'price' => 4500, 'income' => 220],
        'ionia' => ['name' => 'Ionia', 'icon' => '🌸', 'color' => '#ec4899', 'art' => 'Irelia', 'price' => 5000, 'income' => 240],
        'piltover' => ['name' => 'Piltover', 'icon' => '⚙️', 'color' => '#64748b', 'art' => 'Caitlyn', 'price' => 5500, 'income' => 260],
        'zaun' => ['name' => 'Zaun', 'icon' => '🧪', 'color' => '#84cc16', 'art' => 'Jinx', 'price' => 4000, 'income' => 200],
        'shurima' => ['name' => 'Shurima', 'icon' => '☀️', 'color' => '#f97316', 'art' => 'Azir', 'price' => 3500, 'income' => 170],
        'freljord' => ['name' => 'Freljord', 'icon' => '❄️', 'color' => '#38bdf8', 'art' => 'Ashe', 'price' => 3000, 'income' => 150],
        'bilgewater' => ['name' => 'Bilgewater', 'icon' => '⚓', 'color' => '#0ea5e9', 'art' => 'MissFortune', 'price' => 3000, 'income' => 150],
        'targon' => ['name' => 'Targon', 'icon' => '⛰️', 'color' => '#a78bfa', 'art' => 'Leona', 'price' => 3750, 'income' => 180],
        'shadow-isles' => ['name' => 'Shadow Isles', 'icon' => '👻', 'color' => '#2dd4bf', 'art' => 'Thresh', 'price' => 2500, 'income' => 130],
        'bandle-city' => ['name' => 'Bandle City', 'icon' => '🍄', 'color' => '#c084fc', 'art' => 'Teemo', 'price' => 2250, 'income' => 110],
        'ixtal' => ['name' => 'Ixtal', 'icon' => '🌿', 'color' => '#22c55e', 'art' => 'Qiyana', 'price' => 3250, 'income' => 160],
    ],
];
