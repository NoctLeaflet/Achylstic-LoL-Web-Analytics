<?php

// Poro Coin: virtual coins only, never real money.
return [
    'start' => 1000,

    // Day 1 pays `base`, every following day in a row adds `step`, up to day `max_day`.
    'daily' => ['base' => 50, 'step' => 10, 'max_day' => 7],

    // Once per week, from Monday (Indonesian time).
    'weekly' => 300,

    // A member below `below` coins can claim `amount` once a week.
    'emergency' => ['below' => 50, 'amount' => 200],

    // Coins per Tebak or Kuis point.
    'points_rate' => 1,
];
