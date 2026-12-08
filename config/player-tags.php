<?php

/*
 * The tags in the header of a player page (App\Services\Stats\PlayerTags works out who gets which).
 * Rename a tag or change its colour here; removing a line switches that tag off.
 * Colours: green = strength, amber = play style, red = something to work on.
 */

return [
    // Tags are judged on this many of the latest Summoner's Rift games (no ARAM, no remakes).
    'games' => 20,
    'min_games' => 10,

    // "Top / bottom 25%" is measured against the same role in the latest stored matches.
    'baseline_matches' => 1500,
    'baseline_min_samples' => 40,

    'tags' => [
        'vision' => ['green', 'Vision Focused'],
        'ward_hunter' => ['green', 'Ward Hunter'],
        'farm' => ['green', 'Farm Machine'],
        'damage' => ['green', 'Damage Dealer'],
        'frontliner' => ['green', 'Frontliner'],
        'team_player' => ['green', 'Team Player'],
        'survivor' => ['green', 'Survivor'],
        'kda' => ['green', 'KDA Player'],
        'lane_bully' => ['green', 'Lane Bully'],
        'first_blood' => ['green', 'First Blood'],
        'objective' => ['green', 'Objective Taker'],
        'penta' => ['green', 'Penta Legend'],
        'comeback' => ['green', 'Comeback King'],

        'generalist' => ['amber', 'Generalist'],
        'one_trick' => ['amber', 'One Trick'],
        'flex' => ['amber', 'Flex Pick'],
        'night_owl' => ['amber', 'Night Owl'],
        'pings' => ['amber', 'Ping Master'],
        'duo' => ['amber', 'Duo Lover'],
        'late_game' => ['amber', 'Late Game'],

        'dies' => ['red', 'Sering Tumbang'],
        'low_vision' => ['red', 'Minim Vision'],
        'low_farm' => ['red', 'Kurang Farm'],
        'loner' => ['red', 'Penyendiri'],
        'no_objective' => ['red', 'Puasa Objective'],
        'lane_loser' => ['red', 'Kalah Lane'],
        'low_damage' => ['red', 'Minim Damage'],
        'first_victim' => ['red', 'Tumbal First Blood'],
    ],
];
