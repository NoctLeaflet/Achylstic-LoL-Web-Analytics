<?php

/*
|--------------------------------------------------------------------------
| Celetukan bot Discord (Achylstic)
|--------------------------------------------------------------------------
| Dipakai oleh App\Services\Discord\QuipPicker. Silakan tambah atau ubah kalimat.
| Kalimat hanya dipakai kalau semua placeholder-nya punya nilai. {lp} belum
| diketahui per game, jadi kalimat yang memakai {lp} saat ini dilewati.
|
| Placeholder yang tersedia:
|   {name}      nama pemain (display name di grup)
|   {champ}     champion yang dipakai pemain
|   {enemy}     champion lawan di lane yang sama
|   {kills} {deaths} {assists}  angka K/D/A
|   {kda}       nilai KDA (mis. 2.30)
|   {cs}        CS per menit
|   {lp}        perubahan LP (angka, tanpa tanda)
|   {tier}      rank baru (mis. PLATINUM IV)
|   {streak}    jumlah streak menang/kalah
|   {minutes}   durasi game dalam menit
|
| Urutan prioritas yang disarankan saat memilih kategori:
|   pentakill > promoted/demoted > feeding > carry_loss > stomp_win
|   > win_streak/loss_streak > long_game/short_game > low_cs > win/loss
*/

return [

    // ---------- Hasil dasar ----------

    'win' => [
        'GG {name}! {champ} hari ini lagi on, jangan lupa bersyukur.',
        '{name} menang. Tim lawan lagi ngecek replay sambil bengong.',
        '+{lp} LP masuk kantong. Kerja bagus, {name}.',
        '{enemy} pulang dengan kepala tertunduk. Nice one, {name}.',
        'Menang ya menang. Nggak usah dibahas siapa yang carry, {name}.',
        '{name} lagi rajin naik tangga. Pelan-pelan asal sampai.',
        'Satu langkah lebih dekat ke rank impian. Lanjut, {name}!',
        'Nexus lawan meledak, mood {name} naik.',
        '{champ} di tangan {name} tuh beda rasanya.',
        'Win is a win. Screenshot dulu sebelum lupa, {name}.',
    ],

    'loss' => [
        'Tough loss buat {name}. Tenang, {enemy} memang lagi OP Parah.',
        '{name} kalah, tapi yang penting mental tetap aman. Kan?',
        '-{lp} LP. Anggap aja sedekah ke Riot, {name}.',
        'Nggak apa-apa {name}, matchmaking memang suka bercanda.',
        '{enemy} perlu di-nerf. Bukan salah {name}, tentu saja.',
        'Kalah bukan akhir dunia. Akhir dunia itu kalau lanjut tilt, {name}.',
        '{name} kasih kesempatan tim lawan buat bahagia hari ini. Sangat Mulia.',
        'Istirahat sebentar, minum air, terus coba lagi, {name}.',
        'Tim lawan pasti smurf. Pasti. Ya kan, {name}?',
        'Game ini nggak usah diceritain ke siapa-siapa ya, {name}.',
        'Pura-pura gak lihat hasil matchnya {name}.',
    ],

    // ---------- Performa individu ----------

    'stomp_win' => [ // menang dengan KDA tinggi (mis. KDA >= 5)
        '{kills}/{deaths}/{assists}?? {name}, ini ranked atau latihan lawan bot?',
        '{name} main {champ} kayak pemegang patent-nya.',
        'KDA {kda}. Laporan resmi: {enemy} sudah pensiun dini.',
        'Tim lawan minta {name} di-ban, bukan {champ}-nya.',
        '{name} hari ini bukan pemain, tapi bencana alam.',
        'Ada yang lihat {enemy}? Terakhir kelihatan di fountain, nangis.',
        '{name} carry sampai punggungnya pegal. Kasih koyo.',
        'Pantas MMR lawan turun. {name} lagi kerasukan.',
    ],

    'carry_loss' => [ // kalah tapi KDA/damage paling bagus di tim
        '{kills}/{deaths}/{assists} tapi tetap kalah. {name}, kamu perlu tim yang lebih baik.',
        '{name} udah berusaha maksimal. Sisanya biar Tuhan dan matchmaking yang jawab.',
        'Carry 1v9 itu berat, {name}. Kadang 9-nya termasuk tim sendiri.',
        'Statistik bilang menang, nexus bilang kalah. Sabar ya {name}.',
        'KDA {kda} tapi defeat. {name} korban sistem.',
        '{name} jadi satu-satunya alasan game ini nggak kalah di menit 15.',
        'Punggung {name} butuh tukang urut, bukan defeat screen.',
        '{name} udah gendong sejauh ini, nexusnya aja yang nggak mau diajak kerja sama.',
        'Skor {name} bagus, hasilnya enggak. Hidup memang nggak adil.',
        'Kalah terhormat ala {name}: statistik cakep, hati hancur.',
    ],

    'feeding' => [ // deaths tinggi (mis. deaths >= 10 dan KDA < 1)
        '{deaths} kali mati. {name} lagi ngumpulin sedekah poin buat {enemy}?',
        '{name} hari ini jadi ATM berjalan buat tim lawan.',
        'Shutdown gold {enemy} disponsori oleh {name}.',
        '{name}, fountain itu tempat belanja, bukan tempat nongkrong.',
        'Respawn timer {name} hari ini lebih lama dari durasi gamenya.',
        'Tenang {name}, kematianmu nggak sia-sia. {enemy} jadi kaya.',
        '{name} main {champ} kayak baru unlock tadi pagi.',
        'Grey screen simulator, starring {name}.',
    ],

    'low_cs' => [ // CS/menit rendah untuk role non-support (mis. < 4.5)
        '{cs} CS/min. Minion-minion itu juga butuh perhatian, {name}.',
        '{name} vegetarian, nggak makan minion.',
        'Wave-nya lewat, {name} cuma ngelihatin. Damai banget.',
        'Last hit itu fitur, bukan saran, {name}.',
        '{name} membiarkan minion hidup. Pasifis sejati.',
        'Minion lawan kirim ucapan terima kasih buat {name}.',
        '{cs} CS/min. {name} lagi diet gold, ya?',
        'Cannon minion lewat gitu aja. {name}, itu uang jajanmu.',
        '{name} farming-nya santai, kayak lagi mancing.',
        'Gold gratis berbaris rapi, {name} memilih jalan-jalan.',
    ],

    'pentakill' => [
        'PENTAKILL! {name} baru saja menghapus satu tim penuh pakai {champ}.',
        'Lima nyawa, satu {name}. Klip ini wajib diupload.',
        'Tim lawan baru sadar kalau {name} itu bos terakhirnya.',
        'PENTA! Screenshot, bingkai, gantung di ruang tamu, {name}.',
        'Lima berturut-turut. {name} nggak kenal kata sisakan buat teman.',
        '{champ} milik {name} lagi buka layanan antar ke fountain, lima sekaligus.',
        'Announcer sampai capek teriak. Selamat atas pentakill-nya, {name}!',
        'PENTAKILL. Mulai sekarang {name} boleh sombong sampai minggu depan.',
        'Satu tim lawan jadi cuplikan highlight {name}.',
        '{name} borong semuanya. Teman satu tim cuma bisa jadi saksi.',
    ],

    // ---------- Durasi game ----------

    'short_game' => [ // < 20 menit
        '{minutes} menit doang. Lebih cepat dari masak mi instan.',
        'Surrender di menit {minutes}. Seseorang di game ini nyerah duluan.',
        'Game kilat, {name}. Mie belum mateng, game udah selesai.',
        'Speedrun ranked berhasil dalam {minutes} menit.',
        '{minutes} menit, belum sempat full item udah bubar.',
        'Cepat amat, {name}. Kopinya masih panas.',
        'Game {minutes} menit. Loading screen-nya hampir lebih berkesan.',
        'Selesai dalam {minutes} menit. {name} ada janji lain, ya?',
        'Tamat sebelum seru-serunya. Next game, {name}.',
        '{minutes} menit aja, hemat kuota hemat emosi.',
    ],

    'long_game' => [ // > 40 menit
        '{minutes} menit. {name} main ranked atau ikut maraton?',
        'Game sepanjang film bioskop. Popcornnya habis, {name}?',
        'Setelah {minutes} menit penuh drama, akhirnya selesai juga.',
        'Elder dragon pun bosan nungguin game ini selesai.',
        '{minutes} menit. {name} sudah makan belum?',
        'Inventory penuh, mental kosong. Game {minutes} menit yang melelahkan.',
        'Game selama ini harusnya dapat uang lembur, {name}.',
        '{minutes} menit kemudian, akhirnya ada yang ingat buat dorong nexus.',
        'Waktu {name} masuk game, matahari masih di posisi berbeda.',
        'Maraton {minutes} menit selesai. Peregangan dulu, {name}.',
    ],

    // ---------- Streak ----------

    'win_streak' => [ // streak menang >= 3
        '{streak} menang beruntun! {name} lagi panas, jangan diganggu.',
        '{name} on fire. Ada yang punya alat pemadam?',
        'Win streak {streak}. Riot mulai curiga sama {name}.',
        'Jangan berhenti sekarang {name}, Hokimu belum habis.',
        '{streak} kali menang terus. Bagi resepnya dong, {name}.',
        'Antre di belakang {name}, tiket gendongan masih tersedia.',
        '{name} lagi nggak bisa direm. Win ke-{streak}!',
        'Streak {streak}. Teman-teman mendadak rajin ngajak {name} duo.',
        '{name} menang lagi, menang terus. Lawan mulai trauma.',
        'Sudah {streak} kemenangan. Tolong {name} disisakan buat yang lain.',
    ],

    'loss_streak' => [ // streak kalah >= 3
        '{streak} kalah beruntun. {name}, mungkin ini tanda buat tidur.',
        'Loss streak {streak}. Saatnya {name} pindah ke ARAM dulu.',
        'Matchmaking lagi nguji kesabaran {name}. Jangan pukul monitor ya.',
        '{name}, uninstall itu bukan solusi. Tidur itu solusi.',
        'Kalah ke-{streak}. {name}, coba mandi dulu, siapa tahu hokinya balik.',
        '{streak} defeat berjejer rapi. Koleksi yang tidak diinginkan, {name}.',
        'Pelan-pelan {name}, tangga rank turunnya jangan sambil lari.',
        'Loss streak {streak}. Grup doa bersama buat {name} sudah dibuka.',
        '{name}, tombol "Find Match" bisa istirahat dulu.',
        'Badai pasti berlalu, {name}. Cuma ini badainya sudah {streak} game.',
    ],

    // ---------- Perubahan rank ----------

    'promoted' => [
        'Naik ke {tier}! Selamat {name}, akhirnya kerja keras terbayar.',
        '{name} resmi {tier}. Udara di atas lebih segar ya?',
        'Promosi ke {tier}. Traktirannya kapan, {name}?',
        'Welcome to {tier}, {name}. Jangan buru-buru turun lagi.',
        'Level up! {name} sekarang warga {tier}.',
        '{tier} unlocked. {name} resmi boleh sok ngajarin.',
        'Border baru, gaya baru. Congrats {name}, {tier} cocok buatmu.',
        '{name} tembus {tier}. Grup chat harap siap dipamerin.',
        'Akhirnya {tier} juga! {name} bisa tidur nyenyak malam ini.',
        'Tangga rank nambah satu: {name} mendarat di {tier}.',
    ],

    'demoted' => [
        '{name} turun ke {tier}. Anggap aja mundur selangkah buat lompat lebih jauh.',
        'Demote ke {tier}. Sementara aja kok, {name}. Semoga.',
        '{tier} kangen sama {name}, jadi dia mampir lagi.',
        'Turun ke {tier}. Nggak apa-apa {name}, yang penting masih main.',
        '{name} balik ke {tier}, katanya mau reuni sama teman lama.',
        'Pendaratan darurat di {tier}. {name} selamat, LP tidak.',
        '{tier} lagi butuh bantuan, jadi {name} turun tangan langsung.',
        'Jangan sedih {name}, dari {tier} pemandangan ke atas lebih jelas.',
        '{name} mampir dulu di {tier}. Besok naik lagi, kan?',
        'Demote itu cuma plot twist. Comeback arc {name} dimulai dari {tier}.',
    ],

    // ---------- Command /leaderboard ----------

    'leaderboard_top' => [ // {name}, {rank}
        '{name} duduk di puncak dengan {rank}. Yang lain tolong jangan cuma nonton.',
        'Raja sementara: {name}. Takhta {rank} bisa direbut kapan saja.',
        '{name} lagi memandang kalian semua dari {rank}.',
        'Hormat dulu ke {name}, penghuni lantai paling atas.',
        '{rank} milik {name}. Katanya sih nggak joki.',
        'Selama {name} masih di atas, grup chat harap sabar sama pamernya.',
    ],

    'leaderboard_drop' => [ // {name}, {lp} = LP yang hilang 7 hari terakhir
        '{name} minus {lp} LP minggu ini. Ada yang bisa antar pulang ke rank lama?',
        'Donatur LP minggu ini: {name}, total {lp} LP. Terima kasih atas kebaikannya.',
        '{name} kehilangan {lp} LP. Kalau ada yang nemu, tolong dikembalikan.',
        'Grafik LP {name} lagi main perosotan, turun {lp}.',
        '{lp} LP {name} menguap minggu ini. Penyelidikan masih berlangsung.',
        '{name} turun {lp} LP. Bukan salah dia, salah tombol "Find Match".',
    ],

    'leaderboard_bottom' => [ // {name}, {rank}
        '{name} menjaga fondasi klasemen dari {rank}. Tanpa dia semua ambruk.',
        'Paling bawah: {name} ({rank}). Tenang, cuma ada satu arah dari sini.',
        '{name} lagi mengumpulkan tenaga di {rank}. Katanya.',
        'Salam hangat dari lantai dasar, ditandatangani {name}.',
        '{name} di {rank}. Anak tangga pertama juga butuh penghuni.',
        'Semua legenda mulai dari bawah, kan, {name}?',
    ],

    // ---------- Nemesis dan mangsa (halaman pemain) ----------

    'rival_nemesis' => [ // {name}, {enemy}, {games}, {wins}, {losses}
        'Setiap ketemu {enemy}, {name} mendadak lupa cara main.',
        '{losses} dari {games} kali, {enemy} pulang tertawa. Sabar ya {name}.',
        '{name} dan {enemy}: hubungan yang tidak sehat.',
        'Kalau lawan pick {enemy}, {name} sudah boleh pamit ke grup.',
        '{enemy} punya {name} sebagai langganan tetap.',
        'Rekor lawan {enemy}: {wins} menang dari {games}. Ban aja, {name}.',
        '{name} masih menunggu hari baik buat ketemu {enemy}.',
        'Nama {enemy} sudah cukup bikin {name} keringat dingin.',
    ],

    'rival_prey' => [ // {name}, {enemy}, {games}, {wins}, {losses}
        '{enemy} lawan {name} itu bukan duel, itu donasi.',
        '{name} menang {wins} dari {games} lawan {enemy}. Kasihan dikit, dong.',
        'Kalau ada {enemy} di seberang, {name} langsung senyum.',
        '{enemy} sudah mengajukan surat keberatan terhadap {name}.',
        'Menu favorit {name}: {enemy}, disajikan di lane.',
        '{wins} kali menang. {enemy} mulai menghindari {name}.',
        '{name} hafal {enemy} luar dalam, {wins} buktinya.',
        'Para pemain {enemy}, hati-hati kalau ketemu {name}.',
    ],

    // ---------- Duel 1 lawan 1 ----------

    'duel_telak' => [ // {name} = pemenang, {enemy} = yang kalah
        '{name} menang telak. {enemy}, mau lapor ke siapa?',
        'Ini bukan duel, ini latihan {name} pakai {enemy}.',
        '{enemy} diminta pulang dulu, {name} terlalu jauh.',
        'Skor bicara: {name} kelas berat, {enemy} masih pemanasan.',
        '{name} menyapu bersih. {enemy} cuma kebagian debunya.',
        'Wasit menghentikan pertandingan demi keselamatan {enemy}.',
        '{enemy}, tutorial masih buka kalau mau coba lagi lawan {name}.',
    ],

    'duel_tipis' => [ // {name} = pemenang, {enemy} = yang kalah
        '{name} unggul, tapi tipis. {enemy} masih punya alasan minta tanding ulang.',
        'Beda tipis! {name} boleh sombong, tapi jangan lama-lama.',
        '{enemy} kalah sehelai rambut dari {name}.',
        '{name} menang, napasnya masih ngos-ngosan.',
        'Satu game lagi dan {enemy} bisa membalik keadaan.',
        '{name} di depan. {enemy} sudah menyiapkan alasan.',
        'Menang tipis tetap menang, ya {name}.',
    ],

    'duel_seri' => [ // {name} dan {enemy}
        '{name} dan {enemy} seimbang. Selesaikan di Howling Abyss.',
        'Seri! {name} dan {enemy} sama kuat, atau sama lemahnya.',
        'Wasit bingung. {name} vs {enemy} harus tanding ulang.',
        '{name} dan {enemy}: dua nama, satu level.',
        'Tidak ada pemenang. Traktir patungan, {name} dan {enemy}.',
    ],

    // ---------- Synergy (podium) ----------

    'synergy_great' => [
        'Satu klik, satu pikiran.',
        'Duet paling bisa diandalkan. Sisanya tinggal nebeng.',
        'Kalau mereka satu tim, musuh boleh mulai ketik FF.',
        'Komunikasi lancar, kemenangan lancar. Curiga satu kontrakan.',
        'Pasangan emas. Jangan dipisahkan, nanti winrate-nya nangis.',
    ],

    'synergy_good' => [
        'Gank-nya datang tepat waktu. Kadang.',
        'Sudah klop, tinggal berhenti saling rebut farm.',
        'Chemistry-nya terasa, apalagi pas menang.',
        'Duet yang layak diajak lagi besok.',
        'Satu inisiasi, satu follow-up. Biasanya.',
    ],

    'synergy_ok' => [
        'Menang bisa, kalah juga jago. Seimbang.',
        'Hubungan biasa saja, tidak ada drama berarti.',
        'Masih tahap kenalan di dalam teamfight.',
        'Koin dilempar tiap kali mereka main bareng.',
    ],

    'synergy_weak' => [
        'Sinyalnya putus-putus. Coba pakai voice chat.',
        'Satu maju, satu farm. Begitulah ceritanya.',
        'Niatnya bagus, eksekusinya menyusul.',
        'Perlu latihan ping yang benar.',
    ],

    'synergy_bad' => [
        'Mungkin lebih baik jadi teman di luar game saja.',
        'Setiap queue bareng adalah ujian persahabatan.',
        'Yang salah selalu yang satunya, menurut yang satunya.',
        'Terapi pasangan dibuka, silakan daftar.',
    ],

    // ---------- Sorotan menu Champion ----------

    'champion_mostPlayed' => [
        'Kalau tidak di-ban, pasti muncul.',
        'Sudah hafal skillnya, tinggal hafal cara menangnya.',
        'Champion select belum mulai, sudah ada yang nge-lock.',
        'Satu grup, satu cinta.',
    ],

    'champion_bestWinrate' => [
        'Kalau dipilih, lawan boleh mulai gelisah.',
        'Resep menang yang belum bocor.',
        'Simpan untuk game penentuan.',
        'Angkanya bagus, jangan sampai kena nerf.',
    ],

    'champion_bestKda' => [
        'Susah mati, gampang pamer.',
        'KDA cantik, tinggal ingat objektif.',
        'Main aman sampai jadi seni.',
        'Mati itu pilihan, dan dia jarang memilihnya.',
    ],

    'champion_worst' => [
        'Dipilih dengan yakin, ditutup dengan GG.',
        'Cintanya besar, menangnya kecil.',
        'Mungkin sudah waktunya istirahat sebentar.',
        'Lawan berharap kalian pick ini lagi.',
    ],

    // ---------- Home: sorotan minggu ini ----------

    'home_climber' => [
        'Lift-nya cuma naik, tombol turunnya rusak.',
        'LP naik terus, teman satu grup mulai curiga.',
        '{name} lagi rajin. Tolong jangan diganggu.',
        'Minggu ini tangganya milik {name}.',
        'Naiknya halus, pamernya jangan kencang-kencang.',
    ],

    'home_game' => [
        'Lawannya minta ganti server.',
        '{champ} di tangan {name} minggu ini beda cerita.',
        'Rekaman game ini layak diputar saat kumpul.',
        '{name} hari itu tidak menerima keluhan.',
        'Sekali seumur hidup, atau seminggu sekali?',
    ],

    'home_duo' => [
        'Satu kontrakan atau bagaimana?',
        'Chemistry-nya sudah seperti soto dan nasi.',
        'Jangan dipisah, nanti dua-duanya kalah.',
        'Lawan cukup lihat nama kalian, langsung dodge.',
        'Komunikasi tanpa mic, tetap nyambung.',
    ],

    // ---------- Notifikasi "sedang main" (+ ajakan taruhan) ----------
    // Dipilih menurut jumlah teman di game: solo, duo, trio, quad (4), full (5), atau versus (saling lawan).
    // {name} dan {champ} hanya ada kalau sendirian, {left} dan {right} (nama tiap kubu) hanya untuk versus.

    'live_title_solo' => [
        '🎮 {name} lagi main',
        '⚔️ {name} sedang beraksi',
        '🚨 {name} baru saja masuk game',
        '👀 {name} diam-diam queue',
        '🔥 {name} turun gunung',
        '📢 Pengumuman: {name} online',
        '🐺 {name} berburu sendirian',
        '🎬 Episode baru: {name} solo queue',
        '☕ {name} mulai sesi ngantor di Rift',
        '🛎️ {name} dipanggil matchmaking',
        '🧗 {name} lanjut mendaki',
        '🎲 {name} mengadu nasib',
        '📡 Terdeteksi: {name} di dalam game',
        '🥷 {name} menyelinap ke lobby',
        '🏃 {name} gas satu game',
        '🌙 {name} belum mau tidur',
    ],

    'live_title_duo' => [
        '🤝 Duo turun lapangan',
        '👯 Berdua saja, katanya',
        '🔥 Duet maut dimulai',
        '🎮 Paket hemat isi 2',
        '🛵 Boncengan masuk Rift',
        '💞 Duo andalan beraksi',
        '🚨 Awas, ada duo lewat',
        '🥢 Sepasang sumpit siap tempur',
        '🎭 Duo komedi atau duo carry?',
        '👀 Dua orang kita satu game',
    ],

    'live_title_trio' => [
        '🔺 Trio sudah kumpul',
        '🎮 Tiga serangkai beraksi',
        '🚨 3 anak grup satu game',
        '🍜 Mie 3 rasa turun ke Rift',
        '🔥 Segitiga maut aktif',
        '👀 Tiga orang kita ketahuan main bareng',
        '🎸 Band 3 personel naik panggung',
        '⚔️ Trio siap bikin onar',
    ],

    'live_title_quad' => [
        '🎮 4 sekawan beraksi',
        '🚗 Satu mobil isi 4 berangkat',
        '🔥 Kurang satu lagi jadi lengkap',
        '🚨 4 orang kita di satu game',
        '🃏 Kartu as empat biji keluar',
        '👀 Berempat, satu orang asing jadi saksi',
        '⚔️ Pasukan 4 orang turun',
        '📢 Rombongan 4 orang berangkat',
    ],

    'live_title_full' => [
        '🏆 FULL PARTY! 5 orang turun semua',
        '🚨 Formasi lengkap, lima lawan dunia',
        '🔥 Tim impian (katanya) sudah komplit',
        '📢 Rapat akbar di Summoner\'s Rift',
        '🦸 Avengers grup berkumpul',
        '⚔️ Full 5, tidak ada orang luar',
        '🎉 Lengkap! Voice chat pasti ramai',
        '👑 Skuad utama diturunkan',
    ],

    'live_title_versus' => [
        '⚔️ PERANG SAUDARA',
        '🥊 Teman lawan teman!',
        '🔥 {left} vs {right}',
        '🍿 Siapkan camilan, ada duel internal',
        '🚨 Grup terpecah jadi dua kubu',
        '👀 {left} ketemu {right} di seberang',
        '💔 Persahabatan dijeda sebentar',
        '🏟️ Laga panas antar teman',
    ],

    'live_start_solo' => [
        '{name} main sendirian. Kalau kalah, tidak ada yang bisa disalahkan.',
        '{champ} dipilih dengan penuh keyakinan. Mari kita lihat.',
        'Doakan {name}. Atau doakan timnya.',
        '{name} bilang "satu game lagi". Kita semua tahu itu bohong.',
        'Chat grup mohon tenang, {name} sedang konsentrasi.',
        'LP {name} sedang dalam bahaya.',
        '{champ} {name} versi hari ini: dewa atau beban?',
        '{name} yakin menang. Datanya belum tentu setuju.',
        'Empat orang asing akan segera mengenal {name}.',
        '{name} masuk tanpa backup. Berani atau nekat?',
        'Kalau {name} feeding, kita pura-pura tidak lihat.',
        '{champ} sudah dipanaskan, tinggal pembuktian.',
        'Nasib {name} sekarang di tangan matchmaking.',
        '{name} tidak ajak-ajak. Ada rahasia apa?',
        'Target {name}: menang. Target cadangan: tidak tilt.',
        'Semoga mid tidak minta jungle terus.',
        '{name} pegang {champ}. Lawan harap waspada, tim harap sabar.',
        'Satu orang, satu mimpi, satu nexus.',
    ],

    'live_start_duo' => [
        'Kalau menang berkat berdua, kalau kalah salah tiga orang lainnya.',
        'Duo paling kompak, sampai salah satunya salah engage.',
        'Satu ngegank, satu lagi masih beli item. Klasik.',
        'Persahabatan diuji selama kurang lebih 30 menit.',
        'Siapa carry, siapa numpang? Kita lihat.',
        'Komunikasi aman, asal mic-nya tidak mute.',
        'Berdua lebih baik. Kecuali berdua feeding.',
        'Tolong jangan berantem soal siapa yang ambil kill.',
        'Chemistry mereka akan diukur pakai KDA.',
        'Duo ini bisa jadi legenda, bisa jadi bahan meme.',
        'Yang kalah traktir. Yang menang juga boleh.',
        'Lawan belum tahu mereka teleponan.',
    ],

    'live_start_trio' => [
        'Tiga kepala, tiga rencana, nol yang dijalankan.',
        'Biasanya yang bertiga selalu ada satu yang jadi korban.',
        'Kalau dua setuju, yang ketiga tetap maju sendiri.',
        'Voting objektif: dragon dulu atau ribut dulu?',
        'Trio ini sudah latihan. Di dalam mimpi.',
        'Dua orang asing akan jadi penonton drama.',
        'Semoga tidak ada yang merasa jadi obat nyamuk.',
        'Tiga lawan satu itu strategi, bukan curang.',
        'Satu engage, satu follow, satu lagi farming.',
        'Formasi segitiga: indah di teori.',
    ],

    'live_start_quad' => [
        'Empat teman, satu orang random yang malang.',
        'Kurang satu orang. Siapa yang tidak diajak?',
        'Si orang kelima belum tahu apa yang menantinya.',
        'Empat suara di voice, tidak ada yang mendengar.',
        'Kalau kalah, si random yang disalahkan. Maaf ya.',
        'Baron call empat orang, dengan empat pendapat.',
        'Hampir full party. Hampir juga menang, semoga lebih.',
        'Rapat strategi dimulai, notulennya KDA.',
        'Empat orang kompak itu langka, mari kita saksikan.',
        'Yang kelima: semangat, kamu tidak sendiri. Eh, sendiri.',
    ],

    'live_start_full' => [
        'Tidak ada random untuk disalahkan. Hati-hati.',
        'Kalau kalah, rapat evaluasi dibuka di voice chat.',
        'Lima orang, lima pendapat, satu nexus.',
        'Ini ujian sebenarnya: kerja sama atau saling tuding.',
        'Lawan dapat paket lengkap hari ini.',
        'Shotcaller-nya siapa? Semuanya. Masalahnya di situ.',
        'Full party kalah itu seni. Jangan dipamerkan.',
        'Teamfight pertama menentukan suasana grup seminggu.',
        'Semua sudah kumpul, tinggal otaknya.',
        'Menang jadi kenangan, kalah jadi bahan ledekan.',
    ],

    'live_start_versus' => [
        '{left} atau {right}, siapa yang pulang dengan kepala tegak?',
        'Yang kalah dilarang bilang "tadi lag".',
        'Teman di chat, musuh di lane.',
        'Hasil game ini akan diungkit sampai bulan depan.',
        'Pilih kubumu, jangan jadi netral.',
        'Tidak ada ampun, walau kemarin masih duo.',
        'Satu akan menang, satu akan cari alasan.',
        'Ping tanda tanya sudah disiapkan kedua pihak.',
        '{left} kontra {right}. Grup resmi terbelah.',
        'Silakan saling bunuh, tapi tetap saling sayang.',
    ],

    // A bingo square was taken. {name}, {square}.
    'bingo_claim' => [
        '{name} tidak menunggu undangan.',
        'Yang lain masih baca soal, {name} sudah mengambil kotaknya.',
        'Cepat tangan, cepat poin. {name} jelas paham aturannya.',
        '{name} mencoret satu kotak dari papan bersama.',
        'Kotak ini sudah ada pemiliknya. Selamat, {name}.',
        'Siapa cepat dia dapat, dan {name} yang cepat.',
        'Papan makin sempit. {name} makin tenang.',
        'Satu kotak lagi jadi milik {name}. Yang lain tinggal rebut sisanya.',
    ],

    // A new guide video on Belajar > Video.
    'video_new' => [
        'Satu guide baru, satu kesalahan lebih sedikit di Rift.',
        'Nonton dulu sebelum queue berikutnya.',
        'Durasinya pendek, ilmunya tidak.',
        'Catatan kecil yang bisa menyelamatkan satu game.',
        'Sambil nunggu queue, boleh sambil belajar.',
        'Guide baru, siapa tahu langsung kepakai malam ini.',
        'Jangan cuma disimpan, ditonton juga ya.',
        'Biar tidak mati konyol di game berikutnya.',
    ],

    'live_bet' => [
        'Jangan lupa pasang taruhan!',
        'Menang atau kalah? Pasang tebakanmu.',
        'Pasar taruhan sudah dibuka, koinmu jangan nganggur.',
        'Percaya atau tidak? Buktikan pakai Poro Coin.',
        'Waktunya jadi juragan: tebak hasilnya.',
        'Feeling-mu bilang apa? Taruh koinnya.',
        'Cuan Poro Coin menunggu, gas bet.',
        'Jangan cuma nonton, pasang koinmu!',
        'Siapa tahu hari ini kamu peramal.',
        'Dukung temanmu pakai koin, bukan cuma emot.',
        'Saatnya buktikan kamu paling kenal teman sendiri.',
        'Odds sudah terpasang, nyalimu bagaimana?',
        'Poro lapar, kasih makan taruhan.',
        'Tebak benar, dompet tebal.',
        'Penghoetang mau bangkit? Ini jalannya. Atau jalan makin dalam.',
        'Bandar sudah buka lapak, silakan mampir.',
        'Koin disimpan tidak beranak. Coba ditaruh.',
        'Satu klik saja: menang atau kalah?',
        'Yang diam saja nanti menyesal waktu odds-nya cair.',
        'Ramalan hari ini ada di tanganmu.',
    ],

    // ---------- Halaman Live ----------

    'live_busy' => [
        'Dukung, atau siapkan bahan ledekan.',
        'Jangan di-spam chat dulu, lagi serius.',
        'LP sedang dipertaruhkan. Hening sebentar.',
        'Yang tidak diajak, silakan menonton dengan ikhlas.',
        'Semoga mid-nya tidak jadi bahan rapat.',
    ],

    'live_quiet' => [
        'Siapa yang berani mulai duluan?',
        'Rift kosong, LP semua orang aman.',
        'Teman-teman sedang menyentuh rumput. Langka.',
        'Satu game saja, katanya. Siapa duluan?',
        'Hening. Terlalu hening.',
    ],

    // ---------- Formasi 5 terbaik ----------

    'formation' => [
        'Di atas kertas ini tim impian. Di lapangan, tetap tergantung siapa yang lagi mood.',
        'Avengers versi grup ini sudah berkumpul. Semoga tidak ada yang AFK.',
        'Kalau susunan ini masih kalah, salahkan rumusnya, jangan temannya.',
        'Lima terbaik menurut angka. Yang tidak masuk, silakan protes lewat winrate.',
        'Formasi sudah jadi. Tinggal cari waktu yang kelimanya bisa online.',
        'Susunan paling menjanjikan. Janji belum tentu ditepati.',
    ],

    // ---------- Tantangan mingguan ({name} = pemenang) ----------

    'challenge_vision' => [
        '{name} melihat segalanya. Termasuk kesalahan kalian.',
        'Ward {name} ada di mana-mana. Jangan-jangan juga di rumahmu.',
        '{name} pasang mata lebih banyak daripada CCTV minimarket.',
    ],

    'challenge_bomber' => [
        '{name} datang, damage meter menangis.',
        'Semua kena. {name} tidak pilih-pilih target.',
        '{name} meledak minggu ini. Dalam arti yang baik.',
    ],

    'challenge_survivor' => [
        '{name} susah sekali mati. Sudah dicek, bukan karena AFK.',
        '{name} tahu kapan harus kabur. Itu seni.',
        'Fountain jarang melihat {name} minggu ini.',
    ],

    'challenge_friend' => [
        '{name} bagi-bagi assist seperti bagi-bagi takjil.',
        'Di mana ada kill, di situ ada {name}.',
        '{name} teman yang selalu ikut, minimal nitip satu auto attack.',
    ],

    'challenge_streak' => [
        '{name} sedang tidak bisa dihentikan. Jangan diajak ngobrol.',
        'Menang terus. {name} sebaiknya jangan matikan komputernya.',
        '{name} panas sekali, monitornya sampai berasap.',
    ],

    'challenge_farmer' => [
        'Panen raya! {name} lupa kalau ada teamfight.',
        '{name} menyapu semua minion, tidak ada yang tersisa untuk tim.',
        'Petani sukses minggu ini: {name}.',
    ],

    'challenge_steady' => [
        '{name} stabil seperti harga yang tidak pernah turun.',
        'Tidak pernah heboh, selalu beres. Itu {name}.',
        '{name} konsisten. Kata yang langka di grup ini.',
    ],

    'challenge_explorer' => [
        '{name} mencoba semua champion dan tetap menang.',
        'One-trick? {name} tidak kenal istilah itu.',
        'Champion pool {name} lebih luas dari lapangan bola.',
    ],

    // ---------- Rekap bulanan ({name} = pemain atau duo di kartu) ----------

    'month_cover' => [
        'Sebulan penuh perjuangan. Sebagian bahkan menang.',
        'Angka segini, jam tidurnya ke mana?',
        'Rapor sebulan sudah keluar. Orang tua tidak perlu tahu.',
    ],

    'month_mvp' => [
        '{name} menggendong. Punggungnya perlu dicek.',
        'Bulan ini milik {name}. Yang lain numpang lewat.',
        '{name} main serius, yang lain main-main.',
    ],

    'month_climber' => [
        '{name} naik terus. Jangan lupa teman yang masih di bawah.',
        'Tangga ranked terasa pendek buat {name}.',
        '{name} sedang mengejar mimpi, satu LP demi satu LP.',
    ],

    'month_champions' => [
        'Yang paling sering dipilih belum tentu yang paling sering menang.',
        'Champion pool grup: dalam di satu sisi, dangkal di sisi lain.',
        'Ban champion ini kalau mau lihat teman panik.',
    ],

    'month_duo' => [
        '{name}: dipisah sebentar saja, dua-duanya kalah.',
        '{name} sudah seperti paket data: tidak bisa dipisah.',
        'Kimia {name} bulan ini tidak bisa dijelaskan sains.',
    ],

    'month_game' => [
        'Rekaman game {name} ini wajib disimpan. Kapan lagi.',
        '{name} sekali itu jadi pro player.',
        'Satu game ini cukup buat {name} pamer sampai tahun depan.',
    ],

    'month_unlucky' => [
        'Tenang, bulan depan masih ada. Sayangnya.',
        'Kenangan yang lebih baik tidak diingat.',
        'Semua pahlawan pernah jatuh. Ada yang berkali-kali.',
    ],

    'month_habits' => [
        'Ada yang rajin, ada yang lupa jam tidur.',
        'Dedikasi seperti ini sayang kalau tidak dibayar.',
        'Kesehatan mata dan punggung mohon diperhatikan.',
    ],

    'month_collector' => [
        'Lemari lencana {name} mulai penuh.',
        '{name} koleksi lencana seperti koleksi alasan.',
        'Misi apa pun, {name} ada di sana.',
    ],

    // ---------- Kartu rangkuman ----------

    'summary_duo' => [ // {name} = "A & B", {wins}, {games}
        '{name}: {wins} menang dari {games}. Jangan dipisah.',
        'Paket hemat minggu ini: {name}.',
        '{name} lagi sehati, {wins} kemenangan dari {games} game.',
        'Kalau ketemu {name} satu tim, lawan boleh pasrah.',
        '{name} resmi duo paling bikin iri.',
    ],

    // ---------- Command /cek ----------

    'cek_kda_down' => [ // {name}, {now}, {before}, {percent}
        'KDA {name} terjun {percent}%, dari {before} jadi {now}. Parasutnya mana?',
        '{name} sekarang KDA {now}, dulu {before}. Kembalikan {name} yang lama.',
        'KDA turun {percent}%. {name} lagi rajin silaturahmi ke fountain.',
        'Dulu {before}, sekarang {now}. {name}, ada yang mau diceritakan?',
        'KDA {name} diskon {percent}%. Sayangnya bukan yang kita tunggu.',
        '{name} lagi eksperimen: seberapa rendah KDA bisa turun dari {before}.',
    ],

    'cek_cs_down' => [ // {name}, {now}, {before}, {percent}
        'CS/min {name} turun {percent}%. Minion mengaku kesepian.',
        'Dulu {before} CS/min, sekarang {now}. {name} sudah kenyang?',
        '{name} jadi dermawan, minion dibiarkan hidup. Turun {percent}%.',
        'Farm {name} lagi musim paceklik: {now} CS/min.',
        'Cannon minion kirim surat: {name}, kenapa kita menjauh?',
        '{percent}% minion {name} berhasil lolos. Selamat untuk para minion.',
    ],

    'cek_damage_down' => [ // {name}, {now}, {before}, {percent}
        'Damage {name} turun {percent}%. Pedangnya lagi diasah ya?',
        '{name} sekarang {now} damage/menit. Lawan merasa dipijat.',
        'Dulu {before} damage/menit, sekarang {now}. {name} lagi cinta damai?',
        'Tim lawan berterima kasih, damage {name} berkurang {percent}%.',
        '{name} mulai pelit damage. Ayo dibagi sedikit.',
        'Skill {name} akhir-akhir ini lebih sering kena angin.',
    ],

    'cek_vision_down' => [ // {name}, {now}, {before}, {percent}
        'Vision {name} turun {percent}%. Peta gelap, hati ikut gelap.',
        '{name}, ward itu gratis lho. Vision tinggal {now} per menit.',
        'Jungle lawan nyaman sekali sejak vision {name} turun {percent}%.',
        'Dulu {before}, sekarang {now} vision/menit. {name} main sambil merem?',
        'Trinket {name} tercatat sebagai pengangguran.',
        '{name} percaya penuh pada insting, ward sudah tidak diperlukan.',
    ],

    'cek_winrate_down' => [ // {name}, {now}, {before} = winrate %, {percent} = poin
        'Winrate {name} dari {before}% jadi {now}%. Hoki lagi cuti.',
        '{name} turun {percent} poin winrate. Saatnya ganti kursi gaming?',
        'Winrate {now}%. {name}, koin dilempar pun peluangnya lebih jelas.',
        'Dulu {before}%, sekarang {now}%. Matchmaking dan {name} lagi marahan.',
        '{name} lagi fase penurunan winrate {percent} poin. Semoga cepat pulih.',
        'Winrate {name} butuh ditolong. Ada relawan duo?',
    ],

    'cek_lp_down' => [ // {name}, {lp}
        '{lp} LP melayang dari {name} minggu ini. Al-Fatihah.',
        '{name} minus {lp} LP. Rank lama melambaikan tangan.',
        'Minggu yang berat: {name} kehilangan {lp} LP.',
        '{name} menyumbang {lp} LP untuk kesejahteraan lawan.',
        'LP {name} turun {lp}. Istirahat dulu, jangan dibalas dendam.',
        '{lp} LP hilang. {name}, dompet LP-mu bocor.',
    ],

    'cek_loss_streak' => [ // {name}, {streak}
        '{name} lagi kalah {streak} kali beruntun. Tolong jangan diajak ngomong dulu.',
        '{streak} defeat berturut-turut. {name}, minum air dulu.',
        'Loss streak {streak}. Grup sepakat {name} butuh pelukan.',
        '{name} konsisten: {streak} game, {streak} kalah.',
        'Sudah {streak} kali, {name}. Tombol uninstall jangan dilirik.',
        '{streak} kekalahan antre rapi di riwayat {name}.',
    ],

    'cek_win_streak' => [ // {name}, {streak}
        '{name} menang {streak} kali beruntun. Siapa yang kasih makan?',
        'Awas panas: {name} lagi streak {streak}.',
        '{streak} win berturut-turut. {name} mode serius sudah aktif.',
        '{name} nggak kenal kalah sejak {streak} game lalu.',
    ],

    'cek_lp_up' => [ // {name}, {lp}
        '{name} panen {lp} LP minggu ini. Traktiran ditunggu.',
        '+{lp} LP buat {name}. Tangga rank dinaiki dua-dua.',
        'Minggu cerah: {name} naik {lp} LP.',
        '{name} lagi nabung LP, sudah {lp} minggu ini.',
    ],

    'cek_up' => [ // {name}, {stat}, {percent}
        '{stat} {name} naik {percent}%. Habis latihan di mana?',
        '{name} upgrade: {stat} naik {percent}%.',
        'Ada kemajuan! {stat} {name} naik {percent}%.',
        '{name} diam-diam jago, {stat} melonjak {percent}%.',
    ],

    'cek_stable' => [ // {name}
        '{name} stabil. Nggak naik, nggak turun, kayak harga diri.',
        'Performa {name} datar-datar saja. Ayo dong bikin kejutan.',
        '{name} konsisten. Itu pujian, sebagian besar.',
        'Tidak ada berita dari {name}. Aman, atau terlalu aman?',
    ],

    'cek_new' => [ // {name}
        '{name} belum cukup main buat dikomentari. Gas dulu beberapa game.',
        'Data {name} masih tipis. Main lagi biar bisa diroasting dengan adil.',
        '{name} lolos hari ini karena datanya kurang.',
    ],

    // ---------- Kabar Bank Poro (Senin pagi) ----------

    'bank_rich' => [
        'Kaya raya, tapi tetap mati di lane. Uang tidak bisa membeli skill.',
        'Dompet tebal, KDA tipis. Seimbang, kata semesta.',
        'Pasti ini hasil roda hadiah. Mustahil dari skill.',
        'Orang kaya baru. Tolong jangan pamer di voice chat.',
    ],

    'bank_debtor' => [
        'Gelar ini diberikan dengan bangga. Bunga 5% ikut menyampaikan salam.',
        'Kalau utang itu olahraga, dia sudah juara nasional.',
        'Bank tidak lupa. Bank hanya menunggu dengan sabar, sambil melihat jam.',
        'Dia berutang, kita yang deg-degan.',
    ],

    'bank_negative' => [
        'Saldo minus tapi masih sempat main ranked. Prioritas yang menarik.',
        'Wilayah disita, harga diri menyusul. Klaim bonus harian dulu.',
        'Bukan bangkrut, hanya sedang pre-kaya.',
    ],

    'bank_quiet' => [
        'Bank kehabisan korban minggu ini. Pasti ada yang khilaf lagi.',
        'Tidak ada yang berutang. Mencurigakan, atau semuanya sedang menabung dari roda hadiah.',
    ],
];
