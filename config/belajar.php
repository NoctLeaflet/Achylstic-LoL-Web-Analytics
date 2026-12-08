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
|   terms   glosarium istilah, dikelompokkan, tiap istilah punya contoh kalimat
|   mistakes kesalahan umum semua role, dengan celetukan dari data grup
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

        // Seraph's Embrace (grows out of Archangel's Staff)
        3040 => [
            'intro' => 'Seraph\'s Embrace tidak dijual di toko. Kamu membeli Archangel\'s Staff, lalu item itu berubah sendiri.',
            'legend' => [
                ['Tahap 1: setiap skill yang mengenai target menambah Mana maksimum (dua kali lipat dari champion).', '#38bdf8'],
                ['Tahap 2: setelah tambahan Mana mencapai 360, item berubah menjadi Seraph\'s Embrace.', '#a78bfa'],
            ],
            'example' => 'Kamu membeli Archangel\'s Staff di menit 12 dan terus memukul dengan skill. Beberapa menit kemudian item berubah sendiri. Setelah itu, kalau serangan lawan akan menurunkan darahmu di bawah 30%, kamu mendapat shield selama beberapa detik.',
            'extra' => 'Mana tambahanmu juga diubah menjadi Ability Power, jadi makin banyak Mana, makin sakit skill-mu. Beli lebih awal supaya cepat berubah.',
            'fit' => 'Mage yang sering memakai skill dan boros Mana.',
            'unfit' => 'Champion tanpa Mana, atau game yang sudah terlalu larut untuk menumpuk.',
        ],

        // Muramana (grows out of Manamune)
        3042 => [
            'intro' => 'Muramana tidak dijual di toko. Kamu membeli Manamune, lalu item itu berubah sendiri.',
            'legend' => [
                ['Tahap 1: serangan biasa dan skill yang mengenai target menambah Mana maksimum.', '#38bdf8'],
                ['Tahap 2: setelah tambahan Mana mencapai 360, item berubah menjadi Muramana.', '#a78bfa'],
            ],
            'example' => 'Setelah berubah, setiap pukulan dan skill-mu ke champion musuh membawa damage fisik tambahan yang dihitung dari Mana maksimummu.',
            'extra' => 'Sebagian Mana juga menjadi Attack Damage. Beli Manamune (atau Tear) sedini mungkin karena menumpuknya butuh waktu.',
            'fit' => 'Champion yang memakai skill terus-menerus, seperti Ezreal atau Jayce.',
            'unfit' => 'Champion tanpa Mana atau yang jarang memakai skill.',
        ],

        // Winter's Approach (turns into Fimbulwinter)
        3119 => [
            'intro' => 'Winter\'s Approach adalah tahap awal. Ia berubah sendiri menjadi Fimbulwinter yang tidak dijual di toko.',
            'legend' => [
                ['Tahap 1: serangan dan skill yang mengenai target menambah Mana maksimum.', '#38bdf8'],
                ['Tahap 2: setelah tambahan Mana mencapai 360, menjadi Fimbulwinter.', '#a78bfa'],
            ],
            'example' => 'Sebagai Fimbulwinter, setiap kali kamu menghentikan gerak champion musuh (stun, knock up, dan sejenisnya; untuk champion jarak dekat, slow juga dihitung) kamu mendapat shield. Shield-nya jauh lebih besar kalau ada lebih dari satu musuh di dekatmu.',
            'extra' => 'Item ini juga menambah darah dari Mana yang kamu punya.',
            'fit' => 'Tank ber-Mana yang punya skill untuk menahan musuh.',
            'unfit' => 'Champion tanpa Mana atau tanpa efek stun dan slow.',
        ],

        // Diadem of Songs (grows out of Whispering Circlet)
        2530 => [
            'intro' => 'Diadem of Songs tidak dijual di toko. Kamu membeli Whispering Circlet, lalu item itu berubah sendiri.',
            'legend' => [
                ['Tahap 1: skill yang mengenai target menambah Mana maksimum.', '#38bdf8'],
                ['Tahap 2: setelah tambahan Mana mencapai 360, menjadi Diadem of Songs.', '#a78bfa'],
            ],
            'example' => 'Saat war, selama kamu (atau teman yang baru kamu heal atau shield) sedang bertarung melawan champion, item ini tiap detik menyembuhkan teman di dekatmu yang darahnya paling sedikit.',
            'extra' => 'Kekuatan heal dan shield-mu juga naik.',
            'fit' => 'Support yang rajin heal atau shield dan selalu dekat tim.',
            'unfit' => 'Support yang tugasnya membuka war dan menyerang.',
        ],

        // Rod of Ages
        6657 => [
            'intro' => 'Rod of Ages makin kuat hanya karena waktu berjalan, tanpa perlu dipukulkan ke siapa pun.',
            'example' => 'Tiap menit item ini menambah darah, Mana, dan Ability Power, sampai 10 kali. Begitu penuh, kamu langsung naik satu level.',
            'extra' => 'Sebagian damage dari champion kembali menjadi Mana, dan Mana yang kamu pakai memulihkan darah.',
            'fit' => 'Mage tahan lama yang bisa menunggu sampai item ini matang.',
            'unfit' => 'Dibeli terlalu larut, atau kalau tim butuh damage besar sekarang juga.',
        ],

        // Death's Dance
        6333 => [
            'intro' => 'Death\'s Dance tidak mengurangi damage seketika, tetapi menundanya.',
            'example' => 'Kamu kena pukulan besar. Sebagian damage-nya tidak langsung hilang dari darahmu, melainkan dicicil selama 3 detik. Kalau champion yang kamu lukai mati dalam waktu itu, sisa cicilannya dihapus dan kamu malah pulih.',
            'fit' => 'Fighter yang bertarung lama dan sering ikut menghabisi musuh.',
            'unfit' => 'Champion yang jarang kena damage.',
        ],

        // Trinity Force (the "Spellblade" family)
        3078 => [
            'intro' => 'Trinity Force punya efek Spellblade: pakai skill dulu, lalu pukulan biasa berikutnya jadi lebih sakit.',
            'sequence' => [['Skill', '#38bdf8'], ['Pukul', '#fbbf24'], ['Skill', '#38bdf8'], ['Pukul', '#fbbf24']],
            'example' => 'Jangan menghamburkan semua skill sekaligus. Selipkan satu pukulan biasa di antara tiap skill supaya efeknya terpakai berkali-kali.',
            'extra' => 'Lich Bane, Essence Reaver, Iceborn Gauntlet, dan Dusk and Dawn memakai Spellblade juga, dengan bonus yang berbeda. Membeli dua sekaligus tidak ada gunanya.',
            'fit' => 'Champion yang menggabungkan skill dan serangan biasa.',
            'unfit' => 'Champion yang hampir tidak pernah memukul biasa.',
        ],

        // Guinsoo's Rageblade
        3124 => [
            'intro' => 'Guinsoo\'s Rageblade menggandakan efek on-hit setelah kamu cukup banyak memukul.',
            'sequence' => [['1', '#64748b'], ['2', '#64748b'], ['3', '#64748b'], ['4 penuh', '#fbbf24'], ['tiap pukulan ke-3 dobel', '#a78bfa']],
            'example' => 'Empat pukulan pertama menaikkan Attack Speed. Setelah penuh, setiap pukulan ketiga menjalankan efek on-hit dua kali.',
            'fit' => 'Champion on-hit yang banyak memukul.',
            'unfit' => 'Champion yang mengandalkan crit atau skill.',
        ],

        // Stormrazor (the "Energized" family)
        3095 => [
            'intro' => 'Stormrazor punya serangan Energized: muatannya terisi saat kamu bergerak dan memukul.',
            'example' => 'Jalan-jalan sebentar sebelum war sampai muatannya penuh. Pukulan pertamamu memberi damage sihir tambahan dan membuatmu lari lebih cepat sesaat.',
            'extra' => 'Rapid Firecannon dan Voltaic Cyclosword memakai muatan yang sama: yang satu menambah jarak serang, yang lain menambah lethality.',
            'fit' => 'Marksman yang sering membuka serangan dari jarak aman.',
            'unfit' => 'Champion yang jarang memukul biasa.',
        ],

        // Morellonomicon (the "Grievous Wounds" family)
        3165 => [
            'intro' => 'Morellonomicon memasang Grievous Wounds: penyembuhan musuh berkurang 40%.',
            'example' => 'Lawan punya champion yang terus menyembuhkan diri. Kenai dia dengan damage sihir, lalu selama 3 detik heal-nya jauh berkurang sehingga timmu bisa menghabisinya.',
            'extra' => 'Versi untuk champion lain: Mortal Reminder (marksman), Chempunk Chainsword (fighter), dan Thornmail (tank, saat dipukul).',
            'fit' => 'Mage yang melawan tim dengan banyak heal atau lifesteal.',
            'unfit' => 'Kalau lawan hampir tidak punya penyembuhan.',
        ],

        // Banshee's Veil (spell shield)
        3102 => [
            'intro' => 'Banshee\'s Veil memberi Spell Shield yang menangkis satu skill musuh.',
            'example' => 'Lawan melempar skill penahan ke arahmu. Skill itu hangus mengenai tameng, kamu tidak terkena apa pun. Tameng muncul lagi setelah beberapa waktu tanpa kena damage champion.',
            'extra' => 'Edge of Night melakukan hal yang sama untuk champion Attack Damage.',
            'fit' => 'Carry yang bisa mati karena satu skill kunci.',
            'unfit' => 'Kalau lawan lebih banyak serangan biasa daripada skill.',
        ],

        // Knight's Vow
        3109 => [
            'intro' => 'Knight\'s Vow mengikatmu dengan satu teman.',
            'example' => 'Tekan item untuk memilih teman (biasanya carry). Selama kalian berdekatan, kamu menanggung sebagian damage yang dia terima, dan kamu pulih dari sebagian damage yang dia berikan ke champion.',
            'fit' => 'Tank support yang selalu menempel carry.',
            'unfit' => 'Kalau darahmu tipis atau kamu sering jauh dari tim.',
        ],

        // Actualizer
        2522 => [
            'intro' => 'Actualizer punya tombol aktif yang menukar Mana dengan tenaga ekstra.',
            'legend' => [
                ['Selama 8 detik damage, shield, dan heal skill-mu naik, dan cooldown skill biasa lebih cepat.', '#38bdf8'],
                ['Tapi biaya Mana tiap skill menjadi dua kali lipat.', '#fb7185'],
            ],
            'example' => 'Nyalakan tepat saat war dimulai, bukan saat farming, supaya Mana-mu tidak habis sia-sia.',
            'fit' => 'Mage dengan Mana banyak yang bisa memakai skill berulang dalam war.',
            'unfit' => 'Champion yang sering kehabisan Mana.',
        ],

    ],

    // Items that share an explanation above: the stage before or after, so no second chip is needed.
    'item_aliases' => [3003 => 3040, 3004 => 3042, 3121 => 3119, 2526 => 2530],

    'terms' => [
        'farming' => ['label' => 'Farming', 'icon' => '🌾', 'color' => '#4ade80', 'hint' => 'cari gold dari minion', 'items' => [
            ['CS', 'creep score', 'Jumlah minion dan monster yang kamu habisi. Makin tinggi, makin banyak gold.', 'CS-ku 80 di menit 10, lumayan lah.'],
            ['Last hit', null, 'Memberi pukulan terakhir ke minion supaya gold-nya masuk ke kamu. Latihan paling dasar.', 'Fokus last hit dulu, jangan asal spam skill.'],
            ['Wave', null, 'Rombongan minion di satu lane. Mengatur wave (menahan, mendorong, membekukan) adalah seni tersendiri.', 'Wave-nya udah numpuk di tower kita.'],
            ['Freeze', null, 'Menahan wave di dekat turret-mu supaya lawan sulit farming tanpa berani maju.', 'Freeze dulu, tunggu jungler dateng.'],
            ['Farm', null, 'Mengumpulkan gold dari minion dan monster, bukan dari kill.', 'Dia lagi farm di jungle, jangan diganggu.'],
            ['Item spike', null, 'Saat sebuah item selesai dibeli dan champion tiba-tiba jauh lebih kuat.', 'Setelah item spike pertama, dia berani all-in.'],
        ]],
        'fight' => ['label' => 'Bertarung', 'icon' => '⚔️', 'color' => '#fb7185', 'hint' => 'cara adu pukul', 'items' => [
            ['Kiting', null, 'Menyerang sambil bergerak mundur supaya lawan sulit mengenaimu.', 'ADC-nya jago kite, susah dikejar.'],
            ['Poke', null, 'Menyerang dari jauh sedikit demi sedikit tanpa mengajak bertarung habis-habisan.', 'Poke terus sampai darahnya tinggal setengah.'],
            ['All-in', null, 'Menyerang dengan seluruh skill dan item, siap menang atau mati.', 'Dia tinggal sedikit, all-in aja!'],
            ['Burst', null, 'Damage besar dalam waktu singkat, sering membunuh sebelum lawan sempat bereaksi.', 'Kena burst assassin, langsung mati.'],
            ['CC', 'crowd control', 'Efek yang menghalangi lawan bergerak atau menyerang, seperti stun, slow, dan knock up.', 'Simpan CC-mu buat carry mereka.'],
            ['Cooldown', null, 'Waktu tunggu sebelum skill atau item bisa dipakai lagi.', 'Flash-nya masih cooldown, sikat sekarang!'],
            ['On-hit', null, 'Efek tambahan yang muncul setiap kali kamu melakukan serangan biasa.', 'Build on-hit cocok buat champion yang banyak mukul.'],
        ]],
        'map' => ['label' => 'Peta', 'icon' => '🗺️', 'color' => '#38bdf8', 'hint' => 'bergerak dan melihat', 'items' => [
            ['Gank', null, 'Jungler datang ke lane untuk menyerang bersama laner. Paling berhasil kalau lawan sudah maju terlalu jauh.', 'Mid push terus, ayo gank!'],
            ['Roam', null, 'Meninggalkan lane untuk membantu lane lain, biasanya setelah wave didorong.', 'Dorong wave dulu baru roam ke bawah.'],
            ['Ward', null, 'Penanda penglihatan di peta. Tanpa ward, kamu bermain dalam gelap.', 'Pasang ward di semak sungai dong.'],
            ['Vision', null, 'Seberapa luas peta yang kamu lihat. Dihitung lewat vision score.', 'Vision kita kurang, makanya sering kena gank.'],
            ['Objective', null, 'Target besar seperti dragon, grub, Baron, dan tower yang memberi keuntungan ke seluruh tim.', 'Dragon muncul 30 detik lagi, siap-siap.'],
            ['Recall', null, 'Pulang ke base untuk membeli item dan memulihkan darah.', 'Wave sudah didorong, saatnya recall.'],
        ]],
        'team' => ['label' => 'Tim', 'icon' => '🤝', 'color' => '#fbbf24', 'hint' => 'kerja sama', 'items' => [
            ['Carry', null, 'Pemain yang damage-nya menentukan hasil war. Tim melindunginya.', 'Kamu carry-nya, kami jagain.'],
            ['Peel', null, 'Melindungi carry dengan menahan atau menjauhkan lawan darinya.', 'Support, peel ADC dulu!'],
            ['Snowball', null, 'Keunggulan kecil yang membesar karena kill dan gold terus bertambah.', 'Jangan kasih first blood, nanti dia snowball.'],
            ['Tempo', null, 'Siapa yang bergerak lebih dulu dan memaksa lawan bereaksi.', 'Kita pegang tempo, lawan cuma ngikutin.'],
            ['Kill participation', 'KP', 'Berapa persen kill timmu yang kamu ikut (kill atau assist). Tanda seberapa sering kamu hadir di war.', 'KP-nya 70%, rajin banget ikut war.'],
        ]],
    ],

    /*
    | Kesalahan umum untuk semua role. "metric" memilih pemain grup yang disebut di celetukan
    | (lihat App\Services\Stats\GuideCallouts); "quips" memakai {name} dan {value},
    | "plain" dipakai kalau datanya belum cukup. freq: 3 sering banget, 2 sering, 1 cukup sering.
    */
    'mistakes' => [
        ['title' => 'Tidak melirik minimap', 'group' => 'Peta', 'color' => '#38bdf8', 'freq' => 3, 'metric' => 'avg_deaths',
            'wrong' => 'Fokus ke lane sendiri sampai tiba-tiba di-gank.',
            'right' => 'Lirik minimap tiap beberapa detik, terutama saat musuh hilang.',
            'why' => 'Satu lirikan murah, tapi bisa menyelamatkan satu nyawa.',
            'quips' => ['{name} rata-rata mati {value} kali per game. Katanya minimap, tapi kayaknya dipakai buat alas gelas.', 'Rata-rata mati {value} kali per game: {name} jelas lebih sering melihat layar abu-abu daripada minimap.'],
            'plain' => ['Minimap itu gratis, lho. Dipakai saja.']],
        ['title' => 'Maju tanpa ward', 'group' => 'Peta', 'color' => '#38bdf8', 'freq' => 3, 'metric' => 'low_vision',
            'wrong' => 'Mengejar musuh ke semak gelap tanpa melihat apa pun.',
            'right' => 'Pasang ward dulu, dan beli Control Ward tiap kembali ke base.',
            'why' => 'Musuh yang tidak terlihat sering berarti jungler yang menunggu.',
            'quips' => ['Vision {name} cuma {value} per menit. Ward-nya dipelihara di inventory, bukan dipasang.', '{name} bermain dengan vision {value} per menit. Ternyata gelap itu romantis, katanya.'],
            'plain' => ['Ward murah, nyawa mahal. Hitung sendiri.']],
        ['title' => 'Mengejar kill, lupa objective', 'group' => 'Lane', 'color' => '#4ade80', 'freq' => 2, 'metric' => null,
            'wrong' => 'Menang war lalu pulang atau lanjut mengejar satu musuh.',
            'right' => 'Setelah menang war, langsung ambil tower, dragon, atau Baron.',
            'why' => 'Kill hilang nilainya kalau tidak jadi tower.',
            'quips' => [],
            'plain' => ['Dapat 3 kill lalu pulang beli item itu sah. Tapi tower musuh tetap berdiri, sayang.', 'Kill itu enak dilihat, tower itu yang bikin menang.']],
        ['title' => 'Overextend', 'group' => 'Lane', 'color' => '#4ade80', 'freq' => 3, 'metric' => 'max_deaths',
            'wrong' => 'Mendorong terlalu jauh padahal tidak tahu di mana jungler lawan.',
            'right' => 'Mundur ke sisi aman saat tidak punya penglihatan.',
            'why' => 'Dua minion tambahan tidak sebanding dengan satu kematian.',
            'quips' => ['Rekor {name}: mati {value} kali dalam satu game. Beliau memang pemberani, tapi sepertinya terlalu.', '{name} pernah mati {value} kali dalam satu game. Itu bukan overextend lagi, itu wisata.'],
            'plain' => ['Dua minion tambahan tidak sebanding dengan satu kematian.']],
        ['title' => 'Bertarung sendirian', 'group' => 'Tim', 'color' => '#fbbf24', 'freq' => 2, 'metric' => 'low_kp',
            'wrong' => 'Membuka war saat teman masih jauh.',
            'right' => 'Tunggu tim berkumpul, buka war bersama.',
            'why' => 'War 4 lawan 5 hampir selalu kalah.',
            'quips' => ['Kehadiran {name} di war cuma {value}%. Sisanya? Jalan-jalan sendiri di hutan.', '{name} ikut war hanya {value}% dari kill tim. Sepertinya lebih suka main solo.'],
            'plain' => ['War paling enak itu rame-rame.']],
        ['title' => 'Item tidak menyesuaikan lawan', 'group' => 'Tim', 'color' => '#fbbf24', 'freq' => 1, 'metric' => null,
            'wrong' => 'Membeli build yang sama terus walau lawan penuh assassin atau tank.',
            'right' => 'Cek tim lawan, lalu tambah item pertahanan atau penetrasi.',
            'why' => 'Satu item yang pas bisa mengubah hasil war.',
            'quips' => [],
            'plain' => ['Lawan sudah 4 assassin, tapi buildnya masih sama seperti game kemarin. Konsisten, sih.', 'Lawan penuh tank? Build damage biasa tidak akan menolong.']],
        ['title' => 'Menyalahkan tim saat kalah', 'group' => 'Mental', 'color' => '#c084fc', 'freq' => 3, 'metric' => 'loss_streak',
            'wrong' => 'Mengetik panjang di chat dan ikut emosi.',
            'right' => 'Mute yang toxic, lalu cari satu hal yang bisa kamu perbaiki.',
            'why' => 'Pemain yang tilt biasanya mati lebih sering.',
            'quips' => ['{name} sedang kalah {value} kali beruntun. Waktunya mute chat, minum air, lalu main normal.', 'Kalah {value} kali beruntun, {name}. Mungkin ini bukan salah tim, mungkin salah jadwal.'],
            'plain' => ['Mute, napas, main lagi. Itu saja.']],
        ['title' => 'Champion baru langsung di ranked', 'group' => 'Mental', 'color' => '#c084fc', 'freq' => 1, 'metric' => 'many_champions',
            'wrong' => 'Mencoba champion yang belum dikuasai di game yang menentukan LP.',
            'right' => 'Latihan dulu di normal atau ARAM sampai hafal skill dan combo.',
            'why' => 'LP lebih mahal daripada latihan.',
            'quips' => ['{name} sudah coba {value} champion berbeda di ranked bulan ini. Eksperimen yang mahal, Bos.', '{value} champion berbeda di ranked: {name} mengira ranked itu laboratorium.'],
            'plain' => ['LP lebih mahal daripada latihan.']],
    ],
    /*
    | Celetukan di popup tiap role ("Di grup kalian"). {name} = pemain, {role} = nama role,
    | {value} = angkanya. Dipilih sehari sekali. Pemain baru disebut setelah cukup game di role itu.
    |   king    winrate tertinggi   most    paling sering main   deaths   rata-rata mati terbanyak
    */
    'role_quips' => [
        'king' => ['{name} menang {value}% di {role}. Yang lain tinggal mengangguk hormat.', '{name} menang {value}% saat main {role}. Boleh ditiru, jangan ditantang.'],
        'most' => ['{name} main {role} {value} kali. Kayaknya KTP-nya sudah pindah ke sana.', '{value} game di {role}: {name} jelas sudah betah.'],
        'deaths' => ['{name} rata-rata mati {value} kali di {role}. Jangan seperti {name}, tolong.', 'Di {role}, {name} mati {value} kali per game. Hantu pun kalah semangat.'],
    ],
    'roles' => [
        [
            'icon' => '🛡️', 'name' => 'Top', 'position' => 'TOP', 'tone' => 'orange', 'level' => 'Sedang',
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
            'icon' => '🌿', 'name' => 'Jungle', 'position' => 'JUNGLE', 'tone' => 'green', 'level' => 'Tinggi',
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
            'icon' => '⚡', 'name' => 'Mid', 'position' => 'MIDDLE', 'tone' => 'purple', 'level' => 'Sedang',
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
            'icon' => '🏹', 'name' => 'ADC', 'position' => 'BOTTOM', 'tone' => 'red', 'level' => 'Tinggi',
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
            'icon' => '💚', 'name' => 'Support', 'position' => 'UTILITY', 'tone' => 'cyan', 'level' => 'Sedang',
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
