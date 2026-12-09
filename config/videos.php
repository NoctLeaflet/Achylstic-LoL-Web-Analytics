<?php

// The guide videos (YouTube Shorts) of the channel, shown on Belajar > Video.
return [
    // Public id of the channel (not a secret). The feed gives its newest 15 videos.
    'channel_id' => env('YOUTUBE_CHANNEL_ID', 'UC8Cu5hBFV88Crn4HjjbV6HQ'),

    // Words that suggest a topic when a new video arrives, tried in this order (the first topic that
    // matches wins, so the more specific ones come first). A guess is shown with a "cek" mark in the
    // admin until the admin confirms it. A title that fits none is left without a topic.
    'keywords' => [
        'vision' => ['ward', 'vision', 'sweeper'],
        'wave' => ['wave', 'crash', 'bounce'],
        'jungle' => ['gank', 'jungle', 'jungler', 'dragon', 'baron', 'herald', 'camp'],
        'item' => ['item', 'skin', 'build', 'rune', 'penetration'],
        'macro' => ['recall', 'split push', 'roam', 'rotasi', 'macro', 'objektif', 'objective', 'tower', 'turret'],
        'laning' => ['trade', 'freeze', 'push', 'laning', 'last hit', 'harass', 'lane'],
    ],

    // Words in a video title that tie it to a term of Belajar > Panduan, by the name of the term. A term
    // that is not listed is matched by its own name.
    'terms' => [
        'Wave' => ['wave'],
        'Freeze' => ['freeze'],
        'Last hit' => ['last hit', 'trade hit'],
        'Gank' => ['gank'],
        'Roam' => ['roam'],
        'Ward' => ['ward'],
        'Vision' => ['vision', 'ward'],
        'Objective' => ['objektif', 'objective', 'dragon', 'baron'],
        'Recall' => ['recall'],
        'Poke' => ['trade'],
        'Item spike' => ['item'],
    ],

    // The topics an admin can give a video: key => icon and label.
    'topics' => [
        'laning' => ['icon' => '🛣️', 'label' => 'Laning'],
        'wave' => ['icon' => '🌊', 'label' => 'Wave'],
        'vision' => ['icon' => '👁️', 'label' => 'Vision'],
        'macro' => ['icon' => '🧭', 'label' => 'Macro & Rotasi'],
        'jungle' => ['icon' => '🌲', 'label' => 'Jungle & Gank'],
        'item' => ['icon' => '🛡️', 'label' => 'Item & Skin'],
        'tips' => ['icon' => '💡', 'label' => 'Tips lain'],
    ],
];
