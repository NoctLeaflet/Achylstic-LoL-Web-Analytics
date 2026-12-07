<?php

/*
|--------------------------------------------------------------------------
| Isi menu "Belajar" yang ditulis sendiri
|--------------------------------------------------------------------------
| Dipakai oleh LearnController. Silakan tambah atau ubah. Data champion, item
| dan rune sendiri datang dari Data Dragon, bukan dari file ini.
|
|   items   penjelasan "Cara kerjanya" untuk item yang efeknya sulit dipahami.
|           Kuncinya id item. Tulis tanpa angka yang berubah tiap patch.
|           intro      kalimat pembuka
|           sequence   (opsional) urutan efek: [teks, warna]
|           legend     (opsional) arti tiap efek: [teks, warna]
|           example    contoh kejadian di game
|           extra      tambahan (opsional)
|           fit        cocok untuk siapa
|           unfit      (opsional) kurang cocok untuk siapa
|   terms   glosarium istilah
|   roles   panduan singkat tiap role
*/

return [

    'items' => [

        // Terminus
        3302 => [
            'intro' => 'Terminus punya dua efek yang bergantian setiap kali kamu memukul champion musuh (memukul minion tidak ikut dihitung giliran):',
            'sequence' => [['Light', '#fbbf24'], ['Dark', '#a78bfa'], ['Light', '#fbbf24'], ['Dark', '#a78bfa'], ['Light', '#fbbf24'], ['Dark', '#a78bfa']],
            'legend' => [
                ['Light = kamu jadi lebih tahan (Armor dan Magic Resist naik 5 detik)', '#fbbf24'],
                ['Dark = seranganmu lebih menembus (penetrasi Armor dan Magic naik 5 detik)', '#a78bfa'],
            ],
            'example' => 'Kamu memukul musuh empat kali dalam tiga detik. Pukulan pertama memberi Light, kedua Dark, dan seterusnya. Karena efeknya bertahan 5 detik dan terus diperbarui, selama bertarung kamu mendapat dua-duanya sekaligus: lebih tahan dan lebih menembus.',
            'extra' => 'Setiap serangan biasa juga memberi damage sihir tambahan (efek on-hit), jadi item ini paling berguna untuk champion yang banyak memukul.',
            'fit' => 'Marksman dan fighter yang bertarung dengan serangan biasa.',
            'unfit' => 'Champion yang mengandalkan skill.',
        ],

        // Sterak's Gage
        3053 => [
            'intro' => 'Sterak\'s Gage adalah tameng darurat yang menyala sendiri.',
            'example' => 'Darahmu tinggal sedikit di atas sepertiga, lalu satu serangan besar membuatnya turun di bawah 30%. Saat itu juga kamu mendapat shield yang pelan-pelan mengecil selama beberapa detik, sehingga kamu sering selamat dari serangan yang seharusnya mematikan dan masih bisa membalas.',
            'extra' => 'Item ini juga memberi tambahan Attack Damage dan Tenacity (lebih tahan efek yang menghalangi geraknya).',
            'fit' => 'Fighter yang masuk ke tengah musuh dan sering dijadikan sasaran burst.',
            'unfit' => 'Champion yang bertarung dari jauh dan jarang kena damage.',
        ],

        // Zhonya's Hourglass
        3157 => [
            'intro' => 'Zhonya\'s Hourglass punya tombol aktif yang membuatmu kebal sebentar.',
            'legend' => [
                ['Saat aktif kamu tidak bisa terkena damage apa pun.', '#38bdf8'],
                ['Tapi kamu juga tidak bisa bergerak, menyerang, atau memakai skill.', '#fb7185'],
            ],
            'example' => 'Assassin lawan melompat dan menghabiskan skill-nya padamu. Tepat sebelum mati, kamu menekan Zhonya. Serangannya sia-sia, dan saat stasis berakhir kamu kembali beraksi sementara skill lawan masih cooldown.',
            'extra' => 'Bisa juga dipakai untuk menghindari skill penentu lawan, atau menunggu timmu datang.',
            'fit' => 'Penyihir dan champion tipis yang sering diincar assassin.',
            'unfit' => 'Champion yang harus terus bergerak untuk bertarung.',
        ],

        // Guardian Angel
        3026 => [
            'intro' => 'Guardian Angel memberi satu nyawa cadangan.',
            'example' => 'Kamu terkena damage yang seharusnya mematikan. Alih-alih mati, kamu masuk stasis sebentar, lalu hidup kembali dengan setengah dari darah dasarmu dan mana penuh. Selama stasis kamu tidak bisa bergerak, tapi juga tidak bisa dibunuh.',
            'extra' => 'Efek ini punya cooldown yang panjang, jadi hanya bisa dipakai sekali dalam beberapa menit.',
            'fit' => 'Carry yang bergantung pada tetap hidup di akhir game.',
            'unfit' => 'Champion yang sudah cukup tahan dan lebih butuh damage.',
        ],

        // Liandry's Torment
        6653 => [
            'intro' => 'Liandry\'s Torment membuat skill-mu terus melukai musuh setelah mengenainya.',
            'example' => 'Kamu mengenai tank lawan dengan satu skill. Selama beberapa detik berikutnya ia terbakar, dan damage-nya dihitung dari persentase darah maksimumnya, jadi makin besar darahnya, makin terasa. Makin lama kamu bertarung, damage-mu makin naik sampai batas tertentu.',
            'fit' => 'Penyihir dan mage yang skill-nya sering mengenai target, terutama melawan tim yang berdarah tebal.',
            'unfit' => 'Champion yang hanya sempat memakai satu skill lalu menghilang.',
        ],

        // Heartsteel
        3084 => [
            'intro' => 'Heartsteel membuat tank makin gemuk seiring game berjalan.',
            'example' => 'Saat sebuah champion musuh berada di dekatmu beberapa saat, serangan berikutnya ke dia memberi damage tambahan berdasarkan darah maksimummu. Sebagian dari damage itu menjadi tambahan darah maksimum yang tetap. Makin sering kamu menang adu pukul, makin tebal darahmu, dan badanmu pun ikut membesar.',
            'fit' => 'Tank yang sering berada di dekat musuh dan memukul.',
            'unfit' => 'Champion yang jarang bertarung jarak dekat.',
        ],

    ],

    'terms' => [
        ['CS', 'Creep score: jumlah minion dan monster yang kamu habisi. Makin tinggi, makin banyak gold.'],
        ['Last hit', 'Memberi pukulan terakhir ke minion supaya gold-nya masuk ke kamu. Latihan paling dasar.'],
        ['Gank', 'Jungler datang ke lane untuk menyerang bersama laner. Paling berhasil kalau lawan sudah maju terlalu jauh.'],
        ['Wave', 'Rombongan minion di satu lane. Mengatur wave (menahan, mendorong, membekukan) adalah seni tersendiri.'],
        ['Tempo', 'Siapa yang bergerak lebih dulu dan memaksa lawan bereaksi.'],
        ['Roam', 'Meninggalkan lane untuk membantu lane lain, biasanya setelah wave didorong.'],
        ['Objective', 'Target besar seperti dragon, grub, Baron, dan tower yang memberi keuntungan ke seluruh tim.'],
        ['Ward', 'Penanda penglihatan di peta. Tanpa ward, kamu bermain dalam gelap.'],
        ['Vision', 'Seberapa luas peta yang kamu lihat. Dihitung lewat vision score.'],
        ['Kiting', 'Menyerang sambil bergerak mundur supaya lawan sulit mengenaimu.'],
        ['Poke', 'Menyerang dari jauh sedikit demi sedikit tanpa mengajak bertarung habis-habisan.'],
        ['All-in', 'Menyerang dengan seluruh skill dan item, siap menang atau mati.'],
        ['Snowball', 'Keunggulan kecil yang membesar karena kill dan gold terus bertambah.'],
        ['Carry', 'Pemain yang damage-nya menentukan hasil war. Tim melindunginya.'],
        ['Peel', 'Melindungi carry dengan menahan atau menjauhkan lawan darinya.'],
        ['Kill participation', 'Berapa persen kill timmu yang kamu ikut (kill atau assist). Tanda seberapa sering kamu hadir di war.'],
        ['Cooldown', 'Waktu tunggu sebelum skill atau item bisa dipakai lagi.'],
        ['On-hit', 'Efek tambahan yang muncul setiap kali kamu melakukan serangan biasa.'],
    ],

    'roles' => [
        [
            'icon' => '🛡️', 'name' => 'Top', 'tone' => 'orange', 'level' => 'Sedang',
            'text' => 'Pulau terpencil, duel satu lawan satu.',
            'task' => 'Menjaga lane atas, menang duel, dan jadi tank atau pembunuh yang menekan dari samping. Kamu bermain jauh dari teman, jadi kamu yang memutuskan kapan menekan dan kapan mundur.',
            'phases' => [
                ['Awal', 'Atur wave minion, jangan terlalu maju. Kalau musuh kuat, biarkan wave datang ke turret-mu.'],
                ['Tengah', 'Pakai Teleport untuk bergabung di objective. Dorong lane lalu bantu dragon atau grub.'],
                ['Akhir', 'Pecah tim musuh dari sisi lain, atau jaga barisan depan sebagai tank.'],
            ],
            'starters' => [['Garen', 'Garen'], ['Malphite', 'Malphite'], ['Darius', 'Darius'], ['Sion', 'Sion']],
            'mistakes' => ['Mengejar musuh sampai jauh di bawah turret mereka.', 'Lupa memakai Teleport untuk pertarungan penting.', 'Terus dorong lane sampai mudah di-gank.'],
            'tips' => ['Pelajari kapan harus menahan wave dan kapan mendorongnya.', 'Lihat minimap sebelum maju.'],
        ],
        [
            'icon' => '🌿', 'name' => 'Jungle', 'tone' => 'green', 'level' => 'Tinggi',
            'text' => 'Rute, gank, dan objective.',
            'task' => 'Mengatur rute di hutan, membantu lane yang butuh (gank), dan merebut objective seperti dragon dan baron. Kamu pemimpin tak resmi: pegang timer objective.',
            'phases' => [
                ['Awal', 'Bersihkan camp, ambil scuttle, lalu cari lane yang bisa di-gank.'],
                ['Tengah', 'Dragon, grub, dan vision di sungai. Bantu lane yang sedang menang.'],
                ['Akhir', 'Baron dan elder, jaga carry, dan ingat timer objective.'],
            ],
            'starters' => [['Amumu', 'Amumu'], ['Warwick', 'Warwick'], ['MasterYi', 'Master Yi'], ['Sejuani', 'Sejuani']],
            'mistakes' => ['Terlalu lama di hutan sendiri tanpa membantu tim.', 'Lupa timer dragon dan grub.', 'Gank lane yang sedang tertekan jauh di bawah turret.'],
            'tips' => ['Lihat minimap tiap beberapa detik.', 'Tanyakan lane mana yang butuh bantuan.'],
        ],
        [
            'icon' => '⚡', 'name' => 'Mid', 'tone' => 'purple', 'level' => 'Sedang',
            'text' => 'Pusat peta, roaming tepat waktu.',
            'task' => 'Menguasai jalur tengah, yang dekat ke semua sisi peta. Farming rapi dan roaming di saat yang tepat membuat seluruh tim bergerak lebih cepat.',
            'phases' => [
                ['Awal', 'Fokus farming dan jaga level. Dorong wave lalu bantu jungler kalau ada kesempatan.'],
                ['Tengah', 'Roaming ke lane lain setelah mendorong wave. Rebut vision di sungai.'],
                ['Akhir', 'Jadi sumber damage sihir atau burst. Jaga posisi supaya tidak mudah ditangkap.'],
            ],
            'starters' => [['Ahri', 'Ahri'], ['Annie', 'Annie'], ['Malzahar', 'Malzahar'], ['Lux', 'Lux']],
            'mistakes' => ['Roaming sebelum mendorong wave, jadi kehilangan farming.', 'Tidak memberi tahu tim saat meninggalkan lane.', 'Terlalu sering mati demi mengejar kill.'],
            'tips' => ['Dorong wave dulu, baru roaming.', 'Beri ping saat musuh menghilang dari lane.'],
        ],
        [
            'icon' => '🏹', 'name' => 'ADC', 'tone' => 'red', 'level' => 'Tinggi',
            'text' => 'Damage utama di akhir game.',
            'task' => 'Memberi damage utama lewat serangan biasa, terutama di akhir game. Posisi dalam pertarungan adalah segalanya, dan item adalah nyawamu.',
            'phases' => [
                ['Awal', 'Farming dengan support. Jaga jarak dan hindari duel yang tidak perlu.'],
                ['Tengah', 'Ikut dragon dan turret. Selalu dekat dengan support.'],
                ['Akhir', 'Berdiri di belakang barisan, serang yang terdekat dan aman dulu.'],
            ],
            'starters' => [['Ashe', 'Ashe'], ['Caitlyn', 'Caitlyn'], ['Jinx', 'Jinx'], ['MissFortune', 'Miss Fortune']],
            'mistakes' => ['Maju terlalu depan di pertarungan tim.', 'Berpisah dari support dan jadi sasaran gank.', 'Lupa membeli item pertahanan saat musuh punya assassin.'],
            'tips' => ['Latihan last hit (CS) lebih penting dari kill di awal.', 'Pikirkan jalan mundur sebelum menyerang.'],
        ],
        [
            'icon' => '💚', 'name' => 'Support', 'tone' => 'cyan', 'level' => 'Sedang',
            'text' => 'Vision dan melindungi tim.',
            'task' => 'Menjaga vision, melindungi carry, dan membuka pertarungan yang tepat. Pasang ward, buka war yang tepat, dan jaga carry tetap hidup.',
            'phases' => [
                ['Awal', 'Pasang ward di semak dan bantu ADC lewat poke atau perlindungan.'],
                ['Tengah', 'Bawa vision ke objective dan sungai. Gabung dengan jungler untuk mengincar sasaran.'],
                ['Akhir', 'Pasang vision sebelum objective besar. Jaga carry dari assassin musuh.'],
            ],
            'starters' => [['Soraka', 'Soraka'], ['Lulu', 'Lulu'], ['Leona', 'Leona'], ['Nautilus', 'Nautilus']],
            'mistakes' => ['Tidak memasang ward atau tidak mengganti ward yang rusak.', 'Mengambil minion yang seharusnya untuk ADC.', 'Membuka pertarungan sendirian tanpa tim siap.'],
            'tips' => ['Beli ward kontrol dan pasang sebelum objective.', 'Perhatikan cooldown kemampuan musuh.'],
        ],
    ],

];
