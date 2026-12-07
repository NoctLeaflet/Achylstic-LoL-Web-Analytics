<?php

// Poro Coin bets on the running games of friends. Virtual coins only.
return [
    // Betting is open this many minutes after the game started.
    'window_minutes' => 8,

    'min_stake' => 50,

    // The system plays the opponent for at most this many coins per game, so a lone bettor still has a bet.
    'system_cover' => 500,

    // A game that never shows up as a stored match is refunded after this many hours.
    'refund_after_hours' => 24,
];
