<?php

/*
|--------------------------------------------------------------------------
| Kata Pelatih (pop-up "Saran Pelatih" di halaman Pemain)
|--------------------------------------------------------------------------
| Dipakai oleh App\Services\Stats\PlayerCoach. Silakan tambah atau ubah
| kalimat. {name} diganti nama panggilan pemain. Kalimat yang tampil berganti
| setiap pemain punya match baru, dan tetap sama saat halaman dimuat ulang.
|
|   verdict  celetukan utama kalau hal ini kelemahan terbesar
|   jokes    celetukan di kartu kelemahan
|   tips     saran perbaikan (3 yang tampil; tambahkan lagi biar bergantian)
|   close    celetukan kartu "Bisa diasah": tertinggal tipis atau setara
|   ahead    celetukan kartu "Bisa diasah": sudah unggul, tinggal dilebarkan
|   praise   pujian kalau hal ini justru yang paling bagus
*/

return [

    'metrics' => [

        'kill_participation' => [
            'verdict' => [
                'Skill ada, {name}. Yang kurang cuma hadirnya pas war.',
                '{name}, timmu rindu. Sesekali mampir ke teamfight.',
            ],
            'jokes' => [
                'Tim lagi perang, kamu lagi asyik bertani. Panennya bagus?',
                'War sudah bubar, {name} baru kelihatan di minimap.',
                'Teman-temanmu berantem berempat. Yang kelima ke mana?',
            ],
            'tips' => [
                'Lihat minimap tiap kali selesai membersihkan satu wave.',
                'Dorong wave dulu, baru jalan bantu tim.',
                'Datang ke objective 30 detik lebih awal.',
                'Simpan Teleport atau ultimate untuk war yang penting.',
            ],
            'close' => [
                'Dikit lagi, {name}. War berikutnya jangan datang pas sudah selesai.',
                'War-mu nyaris setara. Datang lima detik lebih cepat, beres.',
            ],
            'ahead' => [
                'Sudah rajin war, {name}. Sekarang pastikan hadirnya yang berdampak.',
                'Kehadiran war aman. Berikutnya: jadi yang membuka jalan.',
            ],
            'praise' => [
                'Kamu rajin hadir pas war. Tim senang punya teman sepertimu.',
            ],
        ],

        'deaths' => [
            'verdict' => [
                '{name}, nyawamu cuma satu per respawn. Dihemat sedikit.',
                'Beraninya sudah lulus, {name}. Sabarnya yang masih remedial.',
            ],
            'jokes' => [
                'Layar abu-abu bukan mode hemat baterai.',
                'Penjaga fountain sudah hafal wajahmu.',
                'Maju paling depan itu bagus, kalau timmu ikut di belakang.',
            ],
            'tips' => [
                'Kalau jungler lawan tidak kelihatan, anggap dia ada di dekatmu.',
                'Jangan kejar musuh melewati sungai tanpa vision.',
                'Pulang saat HP tipis, wave bisa menyusul.',
                'Hitung spell penting lawan sebelum maju.',
            ],
            'close' => [
                'Tinggal kurangi satu mati yang tidak perlu, {name}.',
                'Nyawamu hampir sehemat lawan. Satu kali sabar lagi.',
            ],
            'ahead' => [
                'Sudah susah dibunuh, {name}. Coba pertahankan sambil lebih berani bantu tim.',
                'Jumlah matimu aman. Jangan lengah di menit akhir.',
            ],
            'praise' => [
                'Kamu susah dibunuh. Lawan sampai capek mengincar.',
            ],
        ],

        'vision' => [
            'verdict' => [
                'Tanganmu jago, {name}. Matamu yang masih cuti.',
                '{name} main tanpa lampu. Berani, tapi jangan.',
            ],
            'jokes' => [
                'Map-mu gelap banget, jungler lawan sampai merasa di rumah sendiri.',
                'Ward itu dipasang, bukan disimpan buat kenang-kenangan.',
                'Trinketmu masih segel, ya?',
            ],
            'tips' => [
                'Support dan jungler: tukar ke Oracle Lens untuk menyapu ward lawan.',
                'Beli Control Ward tiap pulang kalau ada sisa 75 gold.',
                'Pasang ward 1 menit sebelum dragon atau grub muncul.',
                'Pakai trinket begitu cooldown selesai, jangan ditimbun.',
            ],
            'close' => [
                'Vision-mu nyaris setara, {name}. Satu ward lagi, lewat deh lawanmu.',
                'Map-mu sudah remang-remang. Tinggal dinyalakan sedikit lagi.',
            ],
            'ahead' => [
                'Vision sudah unggul, {name}. Sekarang sapu juga ward lawan.',
                'Map-mu terang. Ajak tim memanfaatkannya buat objective.',
            ],
            'praise' => [
                'Map terang benderang. Jungler lawan susah cari celah.',
            ],
        ],

        'cs' => [
            'verdict' => [
                '{name}, minion juga punya perasaan. Jangan dibiarkan lewat.',
                'War boleh, {name}, tapi gajinya ada di wave.',
            ],
            'jokes' => [
                'Minion lewat begitu saja, gold-nya ikut pamit.',
                'Last hit itu bukan mitos, boleh dicoba.',
                'Tower-mu kenyang, kamu yang kelaparan.',
            ],
            'tips' => [
                'Latih last hit 10 menit di Practice Tool sebelum ranked.',
                'Ambil wave samping dulu selagi tidak ada objective.',
                'Habis gank atau war, cari wave atau camp terdekat sebelum pulang.',
                'Pulang setelah mendorong wave, supaya minion tidak hangus.',
            ],
            'close' => [
                'CS tinggal selisih tipis, {name}. Beberapa minion lagi.',
                'Farming hampir setara. Jangan biarkan wave samping mubazir.',
            ],
            'ahead' => [
                'CS-mu sudah di depan, {name}. Coba lebarkan jaraknya.',
                'Panen aman. Pastikan item hasilnya dibawa ke war.',
            ],
            'praise' => [
                'Farming-mu rapi. Sekarang pakai item hasil panen itu buat bantu tim.',
            ],
        ],

        'damage' => [
            'verdict' => [
                '{name}, damage-mu masih sopan sekali. Boleh agak galak.',
                'Lawan keluar war dengan HP penuh, {name}. Coba disapa.',
            ],
            'jokes' => [
                'Skill-mu mengenai angin dengan sangat konsisten.',
                'Lawan mengira kamu cuma mau kenalan.',
                'Damage chart-mu minta tolong dicarikan.',
            ],
            'tips' => [
                'Poke saat lawan sedang last hit, mereka harus pilih salah satu.',
                'Serang target terdekat yang aman, tidak harus carry lawan.',
                'Jangan simpan ultimate terlalu lama, pakai saat ada war.',
                'Utamakan item damage inti sebelum item pelengkap.',
            ],
            'close' => [
                'Damage-mu tinggal sedikit lagi menyalip, {name}.',
                'Hampir setara damage-nya. Satu poke tambahan tiap war.',
            ],
            'ahead' => [
                'Damage sudah unggul, {name}. Sekarang arahkan ke target yang tepat.',
                'Pukulanmu terasa. Tantangan berikutnya: kena lebih sering, matinya tidak.',
            ],
            'praise' => [
                'Damage-mu mantap. Lawan terasa kalau kamu ada.',
            ],
        ],

    ],

    // Celetukan utama kalau tidak ada kelemahan yang mencolok.
    'all_good' => [
        'Sejauh ini aman, {name}. Pelatih bingung mau marah soal apa.',
        'Rapi, {name}. Pertahankan, jangan sampai besok jadi bahan celetukan.',
    ],

    'roles' => [

        'TOP' => [
            'icon' => '🛡️',
            'jokes' => ['Pulau Top itu tenang, {name}. Sesekali kirim kabar ke tim.'],
            'tips' => [
                'Atur wave' => 'Tahan wave dekat tower sendiri kalau jungler lawan belum kelihatan.',
                'Trade' => 'Serang saat skill penting lawan sedang cooldown, lalu mundur sebelum wave membalas.',
                'Teleport' => 'Simpan Teleport untuk war dragon atau saat lane bawah butuh bantuan.',
                'Split push' => 'Dorong sisi yang jauh dari objective, dan mundur kalau lawan menghilang dari map.',
            ],
        ],

        'JUNGLE' => [
            'icon' => '🌿',
            'jokes' => ['Hutan itu rumahmu, {name}. Sesekali tengok juga tetangga di lane.'],
            'tips' => [
                'Early game' => 'Tentukan rute dari awal: lane mana yang paling gampang di-gank, lalu akhiri clear di dekat sana.',
                'Gank' => 'Gank saat wave dekat tower sendiri atau saat lawan sudah pakai Flash. Kalau tidak ada peluang, lanjut farm.',
                'Objective' => 'Lihat timer dragon dan grub. Ajak lane terdekat dorong wave dulu sebelum mulai.',
                'Lacak lawan' => 'Perhatikan di sisi mana jungler lawan muncul, lalu ambil kesempatan di sisi sebaliknya.',
            ],
        ],

        'MIDDLE' => [
            'icon' => '⚡',
            'jokes' => ['Mid itu pusat dunia, {name}. Dunianya jangan cuma satu lane.'],
            'tips' => [
                'Farming' => 'Bersihkan wave secepat mungkin, itu tiketmu untuk bergerak lebih dulu.',
                'Roaming' => 'Roam setelah wave terdorong ke tower lawan, bukan saat wave menuju towermu.',
                'Vision sungai' => 'Ward sungai di sisi jungler lawan bermain, supaya tidak kena gank dari samping.',
                'Objective' => 'Kamu paling dekat ke dragon dan grub. Datang lebih awal dari mid lawan.',
            ],
        ],

        'BOTTOM' => [
            'icon' => '🏹',
            'jokes' => ['{name}, ADC yang hidup lebih berguna daripada ADC yang berani.'],
            'tips' => [
                'Farming' => 'Item adalah nyawamu. Jangan lewatkan wave demi kejar kill yang belum pasti.',
                'Posisi saat war' => 'Berdiri di belakang frontline dan tunggu skill penangkap lawan terpakai.',
                'Jaga jarak' => 'Serang dari jarak terjauh, lalu bergerak di antara auto attack.',
                'Fokus target' => 'Pukul yang bisa kamu jangkau dengan aman, walaupun itu tank.',
            ],
        ],

        'UTILITY' => [
            'icon' => '💚',
            'jokes' => ['Support itu pahlawan tanpa CS, {name}. Pahlawan juga perlu pasang ward.'],
            'tips' => [
                'Vision' => 'Selesaikan quest support secepatnya, lalu habiskan ward sebelum pulang.',
                'Lindungi carry' => 'Simpan satu skill untuk menghentikan siapa pun yang melompat ke carry-mu.',
                'Roaming' => 'Roam bersama jungler saat ADC aman di bawah tower atau sedang pulang.',
                'Buka war' => 'Cek posisi timmu dulu sebelum membuka war, jangan sendirian.',
            ],
        ],

    ],

];
