<?php

// Weekly events (Monday to Sunday, Indonesian time). One event runs per week and the list repeats in order.
// While an event runs, the reward of every daily and weekly mission is multiplied by `multiplier`
// (the chests are not), and the event adds its own missions with fixed rewards.
//
// Event mission: icon, title, metric, target, reward. The metrics are the ones of config/missions.php.
// `games` and `wins` may carry `queues` (match-v5 queue ids); without it they use missions.queues.
// 450 ARAM and 2400 ARAM Mayhem need to be in services.riot.tracked_queues to be counted.
return [
    'events' => [
        'aram' => [
            'icon' => '🌀',
            'title' => 'Minggu ARAM Mayhem',
            'text' => 'Main ARAM atau ARAM Mayhem, hadiah misi dikali 2.',
            'multiplier' => 2,
            'needs_player' => true,
            'missions' => [
                'play' => ['icon' => '🌀', 'title' => 'Mainkan 3 game ARAM / Mayhem', 'metric' => 'games', 'target' => 3, 'reward' => 120, 'queues' => [450, 2400]],
                'win' => ['icon' => '🏆', 'title' => 'Menangkan 2 game ARAM / Mayhem', 'metric' => 'wins', 'target' => 2, 'reward' => 200, 'queues' => [450, 2400]],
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
    ],
];
