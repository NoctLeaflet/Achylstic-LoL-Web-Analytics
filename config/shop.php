<?php

/*
|--------------------------------------------------------------------------
| Shop: titles and frames (cosmetics only)
|--------------------------------------------------------------------------
|
| Bought once with Poro Coin, kept forever. `requires` (optional) is checked when buying:
|   regions     => owns at least N regions
|   bet_wins    => at least N won bets
|   daily_streak => a daily-bonus streak of at least N days
|   tier        => the linked player is at least this tier (e.g. GOLD)
| Weekly titles are not listed here: they come from ChallengeCatalog::MISSIONS and are earned by
| winning that mission (a stored ChallengeWin of the linked player). Equipped value: "weekly:{mission}".
|
| Rarity: common, rare, epic, legendary.
|
*/

return [
    // Free defaults, owned by everybody and not shown next to names.
    'default_title' => 'pendatang',
    'default_frame' => 'polos',

    'titles' => [
        'pendatang' => ['name' => 'Pendatang', 'rarity' => 'common', 'price' => 0],
        'tukang-gank' => ['name' => 'Tukang Gank', 'rarity' => 'common', 'price' => 600],
        'penjaga-wards' => ['name' => 'Penjaga Wards', 'rarity' => 'common', 'price' => 900],
        'raja-lane' => ['name' => 'Raja Lane', 'rarity' => 'rare', 'price' => 2400],
        'penakluk-baron' => ['name' => 'Penakluk Baron', 'rarity' => 'rare', 'price' => 3000],
        'tuan-tanah' => ['name' => 'Tuan Tanah', 'rarity' => 'epic', 'price' => 6000, 'requires' => ['regions' => 3]],
        'dewa-taruhan' => ['name' => 'Dewa Taruhan', 'rarity' => 'epic', 'price' => 7500, 'requires' => ['bet_wins' => 10]],
        'legenda-achylstic' => ['name' => 'Legenda Achylstic', 'rarity' => 'legendary', 'price' => 15000, 'requires' => ['daily_streak' => 20]],
    ],

    // color = border and glow colors of the avatar ring.
    'frames' => [
        'polos' => ['name' => 'Polos', 'rarity' => 'common', 'price' => 0, 'color' => '#475569', 'glow' => null],
        'mint' => ['name' => 'Mint', 'rarity' => 'common', 'price' => 900, 'color' => '#6ee7b7', 'glow' => '#065f46'],
        'mawar' => ['name' => 'Mawar', 'rarity' => 'rare', 'price' => 2100, 'color' => '#fb7185', 'glow' => '#881337'],
        'es-freljord' => ['name' => 'Es Freljord', 'rarity' => 'rare', 'price' => 2700, 'color' => '#7dd3fc', 'glow' => '#075985'],
        'emas-demacia' => ['name' => 'Emas Demacia', 'rarity' => 'epic', 'price' => 6000, 'color' => '#f59e0b', 'glow' => '#78350f'],
        'void' => ['name' => 'Void', 'rarity' => 'legendary', 'price' => 12000, 'color' => '#c084fc', 'glow' => '#581c87', 'requires' => ['tier' => 'GOLD']],
    ],
];
