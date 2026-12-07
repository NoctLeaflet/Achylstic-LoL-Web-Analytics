<?php

/*
|--------------------------------------------------------------------------
| Isi menu "Seru" yang ditulis sendiri
|--------------------------------------------------------------------------
| Dipakai oleh FunController. Silakan tambah atau ubah.
|
|   roulette.levels   tingkat kegilaan dan jumlah aturan tiap putaran
|   roulette.roles    role yang bisa keluar
|   roulette.rules    aturan aneh: [ikon, teks]. Jangan ubah urutan yang sudah ada
|                     (link tantangan yang sudah dibagikan memakai nomor urutnya),
|                     tambahkan yang baru di bagian bawah.
*/

return [

    'roulette' => [

        'levels' => [
            'santai' => ['label' => 'Santai', 'icon' => '😌', 'rules' => 1],
            'gila' => ['label' => 'Gila', 'icon' => '😜', 'rules' => 2],
            'chaos' => ['label' => 'Chaos', 'icon' => '🤪', 'rules' => 3],
        ],

        'roles' => [
            'top' => ['label' => 'Top', 'icon' => '🛡️'],
            'jungle' => ['label' => 'Jungle', 'icon' => '🌿'],
            'mid' => ['label' => 'Mid', 'icon' => '⚡'],
            'adc' => ['label' => 'ADC', 'icon' => '🏹'],
            'support' => ['label' => 'Support', 'icon' => '💚'],
        ],

        'rules' => [
            ['🚫', 'Tanpa Flash. Ganti dengan Ghost atau Heal, bebas.'],
            ['🛒', 'Item pertama harus yang paling murah di toko.'],
            ['🏠', 'Tidak boleh recall sebelum menit 8.'],
            ['🙈', 'Tidak boleh memasang ward sama sekali.'],
            ['🤝', 'Skill ultimate hanya boleh dipakai untuk menyelamatkan teman.'],
            ['🐢', 'Hanya boleh membeli sepatu setelah kill pertama.'],
            ['🔇', 'Tidak boleh ping dan tidak boleh mengetik di chat.'],
            ['🎯', 'Skill pertama harus selalu dipakai ke arah musuh yang paling jauh.'],
            ['🌀', 'Setiap kali mati, ganti urutan skill yang kamu maksimalkan.'],
            ['👑', 'Kalau ada tim yang minta, kamu wajib mengikuti satu perintah teman.'],
            ['🧊', 'Tidak boleh memakai skill pertama sebelum level 3.'],
            ['🎒', 'Item terakhir yang dibeli harus item yang tidak biasa untuk champion itu.'],
            ['🕺', 'Setiap kali kamu membunuh, wajib menari (emote) sebelum bergerak lagi.'],
            ['🔄', 'Sebelum membuka Baron atau Dragon, kamu harus berjalan satu putaran ke bush.'],
        ],

    ],

];
