<?php

// Poro Coin bets on the running games of friends. Virtual coins only.
return [
    // Betting is open this many minutes after the game started.
    'window_minutes' => 8,

    'min_stake' => 50,

    // Modes without bets and without a "playing now" message in Discord. ARAM Mayhem (2400): Riot does not
    // give its matches to the API, so a bet could never be paid. Modes whose matches are not stored
    // (services.riot.tracked_queues) take no bets either, but are still announced.
    'closed_queues' => [2400],

    // The system is the opponent of every bet. Odds come from the friends' recent winrate:
    // (1 - margin) / chance, kept between `min` and `max`. There is no maximum stake.
    'odds' => ['margin' => 0.05, 'min' => 1.2, 'max' => 4.0, 'recent_games' => 20],

    // A game that never shows up as a stored match is refunded after this many hours.
    'refund_after_hours' => 24,
];
