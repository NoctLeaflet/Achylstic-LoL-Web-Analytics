<?php

/*
|--------------------------------------------------------------------------
| Weekly prediction: who is the climber of the week?
|--------------------------------------------------------------------------
|
| A week runs Monday 00:00 to Sunday 23:59 (Indonesian time). Members pick one active player
| until `closes_day` (1 = Monday ... 7 = Sunday) at 23:59. The week is settled after it ended, by the
| biggest LP gain of Solo/Duo (Flex when nobody gained there). Ties: every tied player wins.
|
*/

return [
    'reward' => 300,

    // Extra reward when the winner was chosen by less than this share of all guesses of the week.
    'bold_below' => 0.25,
    'bold_bonus' => 150,

    'closes_day' => 2,
];
