<?php

/*
|--------------------------------------------------------------------------
| Bingo Rebutan: one shared 4 x 4 board per week
|--------------------------------------------------------------------------
|
| The first game of a member (with a linked account) that completes the challenge of a square takes it.
| "First" is the end time of the game, not the moment of the sync. A taken square stays taken. A member
| can take `per_day` squares per day (Indonesian time). Only ranked and normal queues of config/missions.php
| count, remakes never do.
|
| Every challenge is about one game and works for every role. `test` keys:
|   stat + min/max   kills, deaths, assists, kda, vision, damage, gold, objectives, penta
|   win              the game must be won
|   min_minutes / max_minutes   length of the game
|   queue            only these queue ids
|   friend           a tracked friend played in the same team
|   first_blood      the member got the first kill of the game
|   kill_share       share of the team kills (kills + assists)
|
| Each week takes `mix` challenges of each level, shuffled by the week, so everybody sees the same board.
|
*/

return [
    'per_day' => 2,

    // Poro Coin. Squares and lines are paid at once, the ranks when the week is settled.
    'reward' => [
        'square' => 40,
        'line' => 100,
        'last' => 50,
        'ranks' => [1 => 400, 2 => 150, 3 => 75],
    ],

    // The week is settled this many hours after it ended, so late synced games still count.
    'grace_hours' => 3,

    'mix' => ['easy' => 6, 'medium' => 6, 'hard' => 4],

    // The weekly title of the winner (shown next to the name until the next winner).
    'title' => ['key' => 'bingo_king', 'label' => 'Raja Bingo', 'icon' => '🍀'],

    'challenges' => [
        // Easy
        'win' => ['level' => 'easy', 'icon' => '🏆', 'title' => 'Menang 1 game', 'test' => ['win' => true]],
        'kda3' => ['level' => 'easy', 'icon' => '🎯', 'title' => 'KDA 3 atau lebih', 'test' => ['stat' => 'kda', 'min' => 3]],
        'assist10' => ['level' => 'easy', 'icon' => '🤝', 'title' => '10 assist atau lebih', 'test' => ['stat' => 'assists', 'min' => 10]],
        'vision25' => ['level' => 'easy', 'icon' => '👁️', 'title' => 'Vision score 25+', 'test' => ['stat' => 'vision', 'min' => 25]],
        'gold12k' => ['level' => 'easy', 'icon' => '💰', 'title' => 'Kumpulkan 12.000 gold', 'test' => ['stat' => 'gold', 'min' => 12000]],
        'survive' => ['level' => 'easy', 'icon' => '🛡️', 'title' => 'Mati 3 kali atau kurang (game 15+ menit)', 'test' => ['stat' => 'deaths', 'max' => 3, 'min_minutes' => 15]],
        'friend' => ['level' => 'easy', 'icon' => '👯', 'title' => 'Satu tim dengan teman grup', 'test' => ['friend' => true]],

        // Medium
        'win_fast' => ['level' => 'medium', 'icon' => '⚡', 'title' => 'Menang di bawah 25 menit', 'test' => ['win' => true, 'max_minutes' => 25]],
        'win_clean' => ['level' => 'medium', 'icon' => '✨', 'title' => 'Menang dengan mati 2 kali atau kurang', 'test' => ['win' => true, 'stat' => 'deaths', 'max' => 2]],
        'kda5' => ['level' => 'medium', 'icon' => '📈', 'title' => 'KDA 5 atau lebih', 'test' => ['stat' => 'kda', 'min' => 5]],
        'kills8' => ['level' => 'medium', 'icon' => '⚔️', 'title' => '8 kill atau lebih', 'test' => ['stat' => 'kills', 'min' => 8]],
        'first_blood' => ['level' => 'medium', 'icon' => '🩸', 'title' => 'Dapat first blood', 'test' => ['first_blood' => true]],
        'damage25k' => ['level' => 'medium', 'icon' => '💥', 'title' => 'Damage ke champion 25.000+', 'test' => ['stat' => 'damage', 'min' => 25000]],
        'vision40' => ['level' => 'medium', 'icon' => '🔭', 'title' => 'Vision score 40+', 'test' => ['stat' => 'vision', 'min' => 40]],
        'ranked_win' => ['level' => 'medium', 'icon' => '🥇', 'title' => 'Menang di ranked Solo/Duo', 'test' => ['win' => true, 'queue' => [420]]],
        'objectives15k' => ['level' => 'medium', 'icon' => '🐉', 'title' => 'Damage ke objektif 15.000+', 'test' => ['stat' => 'objectives', 'min' => 15000]],
        'friend_win' => ['level' => 'medium', 'icon' => '🎉', 'title' => 'Menang bareng teman grup', 'test' => ['friend' => true, 'win' => true]],

        // Hard
        'kda8' => ['level' => 'hard', 'icon' => '👑', 'title' => 'KDA 8 atau lebih', 'test' => ['stat' => 'kda', 'min' => 8]],
        'kills15' => ['level' => 'hard', 'icon' => '🔥', 'title' => '15 kill atau lebih', 'test' => ['stat' => 'kills', 'min' => 15]],
        'deathless' => ['level' => 'hard', 'icon' => '😇', 'title' => 'Tanpa mati di game 20+ menit', 'test' => ['stat' => 'deaths', 'max' => 0, 'min_minutes' => 20]],
        'damage40k' => ['level' => 'hard', 'icon' => '☄️', 'title' => 'Damage ke champion 40.000+', 'test' => ['stat' => 'damage', 'min' => 40000]],
        'assist20' => ['level' => 'hard', 'icon' => '🙌', 'title' => '20 assist atau lebih', 'test' => ['stat' => 'assists', 'min' => 20]],
        'kill_share' => ['level' => 'hard', 'icon' => '🎖️', 'title' => 'Ikut 75% kill tim dan menang', 'test' => ['win' => true, 'kill_share' => 0.75]],
        'gold18k' => ['level' => 'hard', 'icon' => '🏦', 'title' => 'Kumpulkan 18.000 gold', 'test' => ['stat' => 'gold', 'min' => 18000]],
        'penta' => ['level' => 'hard', 'icon' => '🌟', 'title' => 'Pentakill', 'test' => ['stat' => 'penta', 'min' => 1]],
        'win_long' => ['level' => 'hard', 'icon' => '⏳', 'title' => 'Menang di game 35+ menit', 'test' => ['win' => true, 'min_minutes' => 35]],
    ],
];
