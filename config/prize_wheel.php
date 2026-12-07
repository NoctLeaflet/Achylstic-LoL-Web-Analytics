<?php

// Roda hadiah: one free spin per member per day (Indonesian time). The prize is picked on the server by
// weight, the page only animates it. The order here is the order of the slices on the wheel, so add or
// change prizes only together with their weights. The average prize should stay below the daily bonus
// (config/wallet.php), so the wheel is a treat and not the main income.
return [
    // [coins, weight, slice colour]. Amounts must be different from each other.
    'prizes' => [
        [10, 26, '#9d174d'],
        [15, 20, '#0c4a6e'],
        [20, 16, '#065f46'],
        [30, 14, '#7c2d12'],
        [50, 12, '#4c1d95'],
        [80, 7, '#134e4a'],
        [150, 4, '#831843'],
        [300, 1, '#b45309'],
    ],

    // From this many coins on, a win counts as the jackpot.
    'jackpot' => 300,
];
