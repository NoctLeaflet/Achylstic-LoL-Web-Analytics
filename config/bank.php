<?php

/*
|--------------------------------------------------------------------------
| Bank Poro: loans in Poro Coin
|--------------------------------------------------------------------------
|
| One loan per member at a time, approved by the admin, repaid automatically at the
| deadline (no installments). Interest is flat: borrow 1000 at 5% and repay 1050.
|
*/

return [
    'min' => 100,
    'max' => 2500,
    'rate' => 5,
    'min_days' => 1,
    'max_days' => 7,
    // Amounts offered as quick buttons on the wallet page.
    'presets' => [500, 1000, 1500, 2500],
    // A rejected request is still mentioned to the member for this many days.
    'rejected_notice_days' => 3,
];
