<?php

// Weekly events (Monday to Sunday, Indonesian time). The missions in `always` are there every week; on top
// of them one event of `events` runs per week and that list repeats in order.
// While an event runs, the reward of every daily and weekly mission is multiplied by `multiplier`
// (the chests are not). The missions of this file have fixed rewards.
//
// Mission: icon, title, metric, target, reward. The metrics are the ones of config/missions.php.
// `games` and `wins` may carry `queues` (match-v5 queue ids); without it they use missions.queues.
//
// Two metrics are personal, so every member gets a different task (they need a linked player):
//   champion_wins  wins with one champion, drawn at random from all champions
//   role_wins      wins in one lane, a different one for each member and week
// Their title takes :champion or :role.
// (ARAM Mayhem cannot be used for missions: Riot does not give its matches to the API.)
return [
    'always' => [
        'champion' => ['icon' => '🦸', 'title' => 'Menangkan 2 game dengan :champion', 'metric' => 'champion_wins', 'target' => 2, 'reward' => 200],
        'role' => ['icon' => '🧭', 'title' => 'Menangkan 5 game sebagai :role', 'metric' => 'role_wins', 'target' => 5, 'reward' => 200],
    ],

    'events' => [
        'guess' => [
            'icon' => '🧩',
            'title' => 'Minggu Tebak',
            'text' => 'Selesaikan Tebak dan Kuis, hadiah misi dikali 2.',
            'multiplier' => 2,
            'needs_player' => true,
            'missions' => [
                'days' => ['icon' => '🧩', 'title' => 'Selesaikan Tebak di 3 hari berbeda', 'metric' => 'guess_days', 'target' => 3, 'reward' => 120],
                'quiz' => ['icon' => '🧠', 'title' => 'Selesaikan 2 Kuis grup', 'metric' => 'quiz', 'target' => 2, 'reward' => 150],
            ],
        ],
        'bets' => [
            'icon' => '🎯',
            'title' => 'Minggu Penaruh',
            'text' => 'Pasang dan menangkan taruhan, hadiah misi dikali 2.',
            'multiplier' => 2,
            'needs_player' => false,
            'missions' => [
                'bet' => ['icon' => '🎯', 'title' => 'Pasang 3 taruhan', 'metric' => 'bets', 'target' => 3, 'reward' => 100],
                'win' => ['icon' => '💰', 'title' => 'Menangkan 2 taruhan', 'metric' => 'bet_wins', 'target' => 2, 'reward' => 200],
            ],
        ],
    ],
];
