<?php

// Sending Poro Coin from one member to another. No fee; the limit counts per day (Indonesian time).
return [
    'min' => 10,
    'daily_limit' => 500,
    'note_max' => 60,
    // Quick amounts shown as buttons in the popup.
    'quick' => [50, 100, 150, 250],
];
