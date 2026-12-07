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

    // Roda hukuman. [ikon, judul singkat (tampil di roda), penjelasan]. Tambahkan yang baru di bagian
    // bawah: link hukuman yang sudah dibagikan memakai nomor urutnya. Roda paling enak dibaca dengan 6 sampai 12 isi.
    'wheel' => [
        ['🎤', 'Nyanyi', 'Menyanyikan satu lagu yang diminta grup. Wajib direkam dan dikirim ke grup.'],
        ['🧼', 'Cuci piring', 'Mencuci piring setelah makan bersama, atau menawarkan diri kalau tidak ada yang makan bareng.'],
        ['🥤', 'Traktir minum', 'Mentraktir satu teman yang paling sering menang minggu ini minuman pilihannya.'],
        ['🕺', 'Joget', 'Berjoget 30 detik di depan kamera dan mengirimnya ke grup.'],
        ['📣', 'Puji lawan', 'Di game berikutnya, ketik pujian tulus untuk lawan di chat setelah game selesai.'],
        ['🍜', 'Traktir mie', 'Mentraktir satu mangkuk mie untuk grup. Tidak harus mahal, harus ikhlas.'],
        ['🙇', 'Minta maaf', 'Minta maaf ke tim dengan kalimat paling dramatis yang bisa kamu karang.'],
        ['🧢', 'Foto lucu', 'Mengganti foto profil Discord dengan foto lucu pilihan grup selama sehari.'],
        ['🐔', 'Suara ayam', 'Setiap kali mati di game berikutnya, wajib berkokok di voice chat.'],
        ['🙊', 'Diam semua', 'Satu game penuh tanpa bicara di voice chat dan tanpa ping.'],
    ],

];
