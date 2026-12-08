<?php

/*
 * Which champion classes an item suits, by Data Dragon item id. Used by the class filter on Belajar > Item.
 * Data Dragon only has stat tags, which cannot tell an assassin item from a fighter item, so this is
 * written by hand. Items not listed here fall back to App\Services\Stats\ItemClasses::guess().
 *
 * Classes: tank, fighter, assassin, mage, marksman, support. An item may suit more than one.
 */

return [
    // Mage
    2503 => ['mage'], 2522 => ['mage'], 3003 => ['mage'], 3089 => ['mage'], 3100 => ['mage'],
    3102 => ['mage'], 3115 => ['mage'], 3116 => ['mage'], 3118 => ['mage'], 3135 => ['mage'],
    3137 => ['mage'], 3152 => ['mage'], 3157 => ['mage'], 3165 => ['mage'], 4628 => ['mage'],
    4629 => ['mage'], 4633 => ['mage'], 4645 => ['mage'], 4646 => ['mage'], 6653 => ['mage'],
    6655 => ['mage'], 6657 => ['mage'], 8010 => ['mage'], 3146 => ['mage', 'assassin'],
    2510 => ['mage', 'fighter'], 3124 => ['marksman', 'mage'], 6621 => ['mage', 'support'],

    // Support (enchanters and tank supports)
    2065 => ['support'], 3504 => ['support'], 4005 => ['support'], 3107 => ['support'],
    6616 => ['support'], 6617 => ['support'], 6620 => ['support', 'mage'], 3222 => ['support'],
    3190 => ['support', 'tank'], 3109 => ['support', 'tank'], 3050 => ['support', 'tank'],
    2524 => ['support', 'tank'],

    // Items that grow out of a bought one (and Whispering Circlet before Diadem of Songs)
    3040 => ['mage'], 3042 => ['fighter', 'marksman'], 3121 => ['tank'], 2526 => ['support'], 2530 => ['support'],

    // Tank
    2502 => ['tank'], 2504 => ['tank'], 2525 => ['tank'], 3068 => ['tank'], 3075 => ['tank'],
    3083 => ['tank'], 3084 => ['tank'], 3065 => ['tank'], 3110 => ['tank'], 3143 => ['tank'],
    3742 => ['tank'], 4401 => ['tank'], 6662 => ['tank', 'fighter'], 6664 => ['tank'],
    6665 => ['tank'], 8020 => ['tank'], 3119 => ['tank'], 2501 => ['tank', 'fighter'],

    // Fighter
    3071 => ['fighter'], 3073 => ['fighter'], 3078 => ['fighter'], 3074 => ['fighter'],
    3153 => ['fighter', 'marksman'], 3161 => ['fighter'], 3181 => ['fighter'], 6609 => ['fighter'],
    6610 => ['fighter'], 6631 => ['fighter'], 6692 => ['fighter', 'assassin'], 2517 => ['fighter'],
    2520 => ['fighter'], 3748 => ['fighter', 'tank'], 3053 => ['fighter', 'tank'],
    3026 => ['fighter', 'tank'], 6333 => ['fighter', 'tank'], 3156 => ['fighter'],
    3139 => ['fighter', 'marksman'], 3091 => ['fighter', 'marksman'], 3004 => ['fighter', 'marksman'],
    6694 => ['fighter', 'assassin'], 6698 => ['assassin', 'fighter'], 6699 => ['assassin', 'fighter'],

    // Assassin
    3179 => ['assassin'], 3142 => ['assassin'], 3814 => ['assassin', 'fighter'], 6695 => ['assassin'],
    6696 => ['assassin'], 6697 => ['assassin'], 6676 => ['assassin', 'marksman'],

    // Marksman
    2512 => ['marksman'], 2523 => ['marksman'], 3031 => ['marksman'], 3032 => ['marksman'],
    3033 => ['marksman'], 3036 => ['marksman'], 3046 => ['marksman'], 3072 => ['marksman', 'fighter'],
    3085 => ['marksman'], 3087 => ['marksman'], 3094 => ['marksman'], 3095 => ['marksman'],
    3302 => ['marksman', 'fighter'], 3508 => ['marksman'], 6672 => ['marksman'], 6673 => ['marksman'],
    6675 => ['marksman'],
];
