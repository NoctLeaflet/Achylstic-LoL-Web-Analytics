<?php

// The guide videos (YouTube Shorts) of the channel, shown on Belajar > Video.
return [
    // Public id of the channel (not a secret). The feed gives its newest 15 videos.
    'channel_id' => env('YOUTUBE_CHANNEL_ID', 'UC8Cu5hBFV88Crn4HjjbV6HQ'),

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
