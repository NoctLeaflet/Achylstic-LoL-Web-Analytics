<?php

/*
|--------------------------------------------------------------------------
| Missions: small tasks that pay Poro Coin
|--------------------------------------------------------------------------
|
| Each day takes `per_day` missions from `daily`, each week `per_week` from `weekly`, moving on
| through the list so every mission comes back. Progress is counted from data the site already
| has (nothing is tracked separately); the reward is claimed with a button before the period ends.
|
| metric: what is counted
|   daily_bonus  the daily wallet bonus claimed
|   games, wins  finished games / won games of all accounts of the member (queues below, remakes excluded)
|   guess, quiz  finished Tebak champion riddles / the group quiz of the linked player
|   bets         bets placed         bet_wins   bets won
|   region_claim claims of region income
|   region_invest bought, upgraded or fortified regions
|   predict      a weekly prediction was made
|   guess_days   different days with a finished riddle
| needs_player: only offered to members linked to a player.
|
*/

return [
    'per_day' => 3,
    'per_week' => 3,

    // Ranked Solo/Duo, Flex, Normal Draft and Blind.
    'queues' => [420, 440, 400, 430],

    'chest' => ['daily' => 50, 'weekly' => 200],

    'daily' => [
        'daily_bonus' => ['icon' => '🎁', 'title' => 'Klaim bonus harian', 'metric' => 'daily_bonus', 'target' => 1, 'reward' => 20],
        'win_game' => ['icon' => '⚔️', 'title' => 'Menangkan 1 game ranked atau normal', 'metric' => 'wins', 'target' => 1, 'reward' => 60, 'needs_player' => true],
        'play_games' => ['icon' => '🎮', 'title' => 'Mainkan 2 game', 'metric' => 'games', 'target' => 2, 'reward' => 50, 'needs_player' => true],
        'guess' => ['icon' => '🎯', 'title' => 'Selesaikan 1 Tebak champion', 'metric' => 'guess', 'target' => 1, 'reward' => 30, 'needs_player' => true],
        'quiz' => ['icon' => '🧠', 'title' => 'Selesaikan Kuis grup', 'metric' => 'quiz', 'target' => 1, 'reward' => 30, 'needs_player' => true],
        'bet' => ['icon' => '🎰', 'title' => 'Pasang 1 taruhan', 'metric' => 'bets', 'target' => 1, 'reward' => 40],
        'region' => ['icon' => '🗺️', 'title' => 'Klaim pemasukan wilayah', 'metric' => 'region_claim', 'target' => 1, 'reward' => 30],
    ],

    'weekly' => [
        'play_10' => ['icon' => '🎮', 'title' => 'Mainkan 10 game', 'metric' => 'games', 'target' => 10, 'reward' => 150, 'needs_player' => true],
        'win_5' => ['icon' => '🏅', 'title' => 'Menangkan 5 game', 'metric' => 'wins', 'target' => 5, 'reward' => 200, 'needs_player' => true],
        'bet_wins' => ['icon' => '🏆', 'title' => 'Menangkan 3 taruhan', 'metric' => 'bet_wins', 'target' => 3, 'reward' => 200],
        'predict' => ['icon' => '🔮', 'title' => 'Ikut prediksi mingguan', 'metric' => 'predict', 'target' => 1, 'reward' => 50],
        'guess_days' => ['icon' => '🧩', 'title' => 'Tebak champion di 4 hari berbeda', 'metric' => 'guess_days', 'target' => 4, 'reward' => 150, 'needs_player' => true],
        'invest' => ['icon' => '🏰', 'title' => 'Beli atau tingkatkan wilayah', 'metric' => 'region_invest', 'target' => 1, 'reward' => 100],
    ],
];
