<?php

/*
|--------------------------------------------------------------------------
| Gacha Poro: ikon profil dan banner untuk Poro Coin
|--------------------------------------------------------------------------
|
| Hasil tarikan ditentukan di server. Kelangkaan sebuah ikon atau banner tetap (dihitung dari
| nomornya), jadi sebuah barang selalu punya kelangkaan yang sama.
|
|   cost / ten_cost   harga 1 tarikan dan 10 tarikan (10 tarikan sedikit lebih murah)
|   pity              tarikan ke sekian tanpa Legendaris pasti Legendaris
|   banner_share      persen tarikan yang mencoba banner (sisanya ikon)
|   rarities          bobot peluang (jumlahnya 100), warna, dan koin kembali untuk duplikat
|
*/

return [
    'cost' => 300,
    'ten_cost' => 2700,
    'pity' => 60,
    'banner_share' => 50,
    // Ten pulls always hold at least one result of this rarity or better.
    'ten_guarantee' => 'rare',

    'rarities' => [
        'common' => ['label' => 'Biasa', 'weight' => 70, 'color' => '#94a3b8', 'refund' => 30],
        'rare' => ['label' => 'Langka', 'weight' => 22, 'color' => '#38bdf8', 'refund' => 100],
        'epic' => ['label' => 'Epik', 'weight' => 7, 'color' => '#c084fc', 'refund' => 350],
        'legendary' => ['label' => 'Legendaris', 'weight' => 1, 'color' => '#fbbf24', 'refund' => 1000],
    ],

    // Free icons of every member (Data Dragon's classic icons), so a new member can already pick one.
    'starter_icons' => [1, 2, 3, 4, 5, 6],
];
