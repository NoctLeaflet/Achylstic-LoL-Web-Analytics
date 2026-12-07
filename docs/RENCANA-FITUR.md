# Rencana fitur baru

Disusun 5 Desember 2026. Upload ke hosting dilakukan sekali di akhir, setelah semua tahap yang dipilih selesai.

## Cara kerja tiap tahap

1. **Ulas**: sepakati isi dan aturannya.
2. **Contoh**: tampilan contoh dengan data dummy.
3. **Konfirmasi**: disetujui atau direvisi.
4. **Terapkan**: dipasang ke web dengan data asli.
5. **Cek**: test, lalu dilihat di komputer dan HP.
6. **Simpan**: commit, lalu tandai selesai di tabel di bawah.

## Tahapan

| Tahap | Fitur | Tingkat kerja | Status |
|---|---|---|---|
| 0 | Simpan tampilan baru dan cari champion (commit) | Ringan | Belum |
| 1 | Nemesis dan mangsa | Ringan | Diterapkan, commit beef827 |
| 2 | Duel 1 lawan 1 | Ringan | Diterapkan, commit beef827 |
| 3 | Pembagi tim custom | Sedang | Digantikan oleh 7d |
| 4 | Formasi 5 terbaik | Sedang | Diterapkan, commit beef827 |
| 5 | Tantangan mingguan | Sedang | Diterapkan, commit beef827 |
| 6 | Rekap bulanan ala "Wrapped" | Sedang | Diterapkan, commit beef827 |
| 7 | Bisa dipasang di HP | Ringan | Diterapkan, commit beef827 |
| 7b | Revisi: Lv di grafik Exp, menu Synergy, Formasi hanya lima terbaik | Ringan | Diterapkan, commit beef827 |
| 7c | Revisi: tampilan baru Synergy | Sedang | Diterapkan, commit beef827 |
| 7d | Revisi: menu Tim Building menggantikan Pembagi tim | Sedang | Diterapkan, commit beef827 |
| 7e | Revisi: tampilan baru menu Champion | Sedang | Diterapkan, commit beef827 |
| 7f | Revisi: halaman detail Build champion | Sedang | Diterapkan, commit beef827 |
| 7g | Revisi: halaman awal Build | Sedang | Diterapkan, commit beef827 |
| 7h | Revisi: tampilan baru Home | Sedang | Diterapkan, commit beef827 |
| 7i | Revisi: tampilan baru Live | Sedang | Diterapkan, commit beef827 |
| 7j | Revisi: halaman Pemain dan animasi (pindah halaman, hover) | Sedang | Diterapkan, commit beef827 |
| 7k | Revisi: tampilan baru Admin dan Login | Sedang | Diterapkan dan di-commit |
| 8 | Upload ke achylstic.online dan cek akhir | Ringan | Diunggah 2026-12-05, halaman publik sudah dicek |
| 9 | Kata Pelatih: saran dan celetukan di halaman Pemain | Sedang | Diunggah 2026-12-05, halaman pemain sudah dicek |
| 10 | Belajar: ensiklopedia champion, kamus item dan rune, glosarium dan panduan pemula | Sedang | Selesai dibuat dan dites (675 test hijau), belum di-commit dan diunggah |
| 11 | Tebak Champion harian (SELESAI) dengan papan skor teman | Sedang | Belum |
| 12 | Roulette tantangan (SELESAI) | Ringan | Belum |
| 13 | Roda hukuman dan nasib (diganti Roda hadiah di tahap 30) | Ringan | Belum |
| 14 | (SELESAI) Kuis tentang grup | Sedang | Belum |
| 15 | (SELESAI) Akun member: daftar, persetujuan admin, login, tautan ke pemain | Besar | Ya (jalankan `php artisan migrate`) |
| 16 | (SELESAI) Dompet koin: bonus harian dan mingguan, konversi poin tebakan, dana darurat | Sedang | Direncanakan |
| 17 | (SELESAI) Betting koin virtual di game teman | Besar | Ya (jalankan `php artisan migrate`) |
| 18 | (SELESAI) Aset region: beli, upgrade, klaim mingguan, perebutan lewat Duel Performa dan perisai | Besar | Ya (jalankan `php artisan migrate`) |
| 19 | (SELESAI) Integrasi akun: skor Tebak dan Kuis ikut akun, dashboard pribadi. Prediksi mingguan dan toko kosmetik ditunda (fitur ikuti pemain dibatalkan) (toko jadi tahap 20) | Sedang | Tidak ada migrasi |
| 20 | (SELESAI) Toko gelar dan bingkai (Poro Coin) plus 8 gelar mingguan dari juara tantangan mingguan | Sedang | Ya (jalankan `php artisan migrate`) |
| 21 | (SELESAI) Prediksi mingguan (popup): tebak climber of the week, hadiah 300 koin, bonus tebakan berani, papan penebak | Sedang | Ya (jalankan `php artisan migrate`) |
| 22 | (SELESAI) Misi harian dan mingguan (popup di dashboard): 3 misi per periode, hadiah diklaim dengan tombol, peti bonus jika semua selesai | Sedang | Ya (jalankan `php artisan migrate`) |
| 23 | (SELESAI) Kirim koin antar member (popup di dompet): batas 500 koin per hari, minimal 10, tanpa potongan, catatan, riwayat kirim | Kecil | Tidak ada migrasi |
| 24 | (SELESAI) Lencana pencapaian permanen (8 lencana) di dashboard akun, banner lencana baru, jumlah lencana di papan penebak | Sedang | Ya (jalankan `php artisan migrate`) |
| 25 | (SELESAI) Papan peringkat member /peringkat: tab Kekayaan, Naik minggu ini, Lencana, dengan podium dan baris milik sendiri | Kecil | Tidak ada migrasi |
| 26 | (SELESAI) Event mingguan: banner dan tab Event di popup Misi, hadiah misi dikali 2, 2 misi khusus (Minggu ARAM Mayhem, Penaruh, Tebak), sinkron ARAM Mayhem (2400) diaktifkan | Sedang | Tidak ada migrasi |
| 27 | (SELESAI) Champion vs level sendiri (popup di halaman pemain): grafik gelembung dengan gambar champion, mode Semua game / Ranked + Normal / ARAM, minimal 3/5/10 game | Sedang | Tidak ada migrasi |
| 28 | (SELESAI) Profil member dirapikan: ikon gear untuk pengaturan akun, ikon profil (Data Dragon atau champion + skin), tombol kembali di Toko | Sedang | 2 kolom di members (migrasi) |
| 29 | (SELESAI) Navbar dirapikan (menu Lainnya berkelompok, menu akun, Login Admin di footer), Champion grup pindah ke Belajar > Champion, panduan role dengan popup, Item tidak membuka item otomatis | Sedang | Tidak ada migrasi |
| 30 | (SELESAI) Roda hadiah menggantikan Roda hukuman: satu putaran gratis per hari, hadiah koin ditentukan server | Ringan | Tidak ada migrasi |
| 31 | (SELESAI) Bank Poro: pinjaman koin 100-2.500, 1-7 hari, bunga flat 5%, persetujuan admin, tagih otomatis, saldo minus + sita wilayah secukupnya, gelar Penghoetang, admin dibagi Player/Member/Bank, beri koin manual | Sedang | Ada migrasi (tabel loans, saldo bertanda) |
| 32 | (SELESAI) Kabar Bank Poro mingguan ke Discord: member terkaya, Penghoetang, saldo minus, lengkap dengan celetukan satir | Ringan | Tidak ada migrasi |
| 33 | (SELESAI) Tampilan seragam: hero bergambar, tab bergaris bawah, kartu beraksen di Peringkat, Seru, Belajar, Rune, Dompet; Masuk dan Daftar dua kolom | Sedang | Tidak ada migrasi |
| 34 | (SELESAI) Panduan lebih menarik: istilah dikelompokkan dengan contoh kalimat, 8 kesalahan umum dengan celetukan nama pemain dari data 30 hari, kartu dan popup role dengan jagoan grup | Sedang | Tidak ada migrasi |
| 35 | (SELESAI) Profil member lebih rapi: Wilayahku bergambar (kartu per wilayah dengan gambar champion), Taruhan dan Riwayat koin ditumpuk sehingga jeda kosong hilang | Ringan | Tidak ada migrasi |
| 36 | (SELESAI) Gacha Poro di menu Seru: tarik ikon profil dan banner skin champion dengan Poro Coin (1x 300, 10x 2.700 minimal 1 Langka, pity 60, duplikat dapat koin kembali). Profil kini punya banner (skin champion) dan ikon hanya yang dimiliki; harga wilayah naik 2,5x (kenaikan per wilayah 0,40) dan harga toko 3x | Besar | 1 migrasi (member_collectibles, gacha_pulls, kolom banner/pity di members); jalankan `php artisan migrate --force` |
| 37 | (SELESAI) Match lebih lengkap: panel pemain dengan laning phase menit 15, wards, statistik per menit, spell casted dan pings; tombol Timeline (selisih gold, objektif, daftar dan peta kill); tombol Compare per baris dihapus; tooltip menang/kalah/winrate di grafik Per jam; satu member bisa punya akun tambahan (smurf) lewat admin | Besar | 2 migrasi; jalankan `php artisan migrate --force`, lalu `riot:backfill-details` (atau tunggu jadwal tiap jam) untuk match lama |
| 38 | (SELESAI) Toko hanya untuk membeli; memasang gelar dan bingkai pindah ke Pengaturan profil (tab Gelar dan bingkai) | Ringan | Tidak ada migrasi |
| 39 | (SELESAI) Menu Mastery berbentuk kartu dengan bar level, tombol Tantang di profil dihapus, tombol Cari Champion (rekomendasi dari gaya main dan lane, tanpa win/pick/ban rate); form pinjam di Dompet disembunyikan dulu | Sedang | Tidak ada migrasi |

Urutannya dari yang ringan dan cepat terasa. Tahap boleh dilewati atau ditukar.

## Isi tiap tahap

### 1. Nemesis dan mangsa
Di halaman pemain: champion lawan yang paling sering mengalahkan pemain, dan yang paling sering dia kalahkan, dengan celetukan.
Perlu diputuskan: lawan satu lane atau semua champion tim lawan; minimal jumlah pertemuan; mode yang dihitung.

### 2. Duel 1 lawan 1
Pilih dua teman, keluar pemenang per kategori (KDA, CS, damage, vision, winrate, rekor saling melawan) dan vonis akhir.
Diputuskan: halaman sendiri (`/duel`), 30 hari terakhir atau semua waktu, minimal 5 game per pemain, ARAM dan remake tidak dihitung.

### 3. Pembagi tim custom
Pilih 6 sampai 10 pemain, web membagi dua tim seimbang berdasarkan rank dan skor, bisa diacak ulang dan disalin.
Diputuskan: halaman sendiri (`/tim`), 60% rank dan 40% skor 30 hari, role diatur otomatis (bisa dimatikan), jumlah ganjil memakai satu cadangan, hasil bisa disalin sebagai teks atau link.

### 4. Formasi 5 terbaik
Susunan pemain per role dengan winrate bersama terbaik.
Diputuskan: halaman `/formasi` dengan dua bagian. Formasi ideal (perkiraan, minimal 10 game di role) dan lima yang sudah terbukti (minimal 5 game bersama), semua waktu tanpa ARAM dan remake.

### 5. Tantangan mingguan
Beberapa misi tiap Senin, pemenangnya mendapat lencana.
Diputuskan: halaman `/tantangan`, 3 misi per minggu bergiliran dari 8 misi, minimal 3 game (5 untuk rata-rata), pemenang disimpan di tabel `challenge_wins` dan ikut di pesan Discord Senin 09.00 WIB. Saat upload: `migrate --force` lalu `challenges:close`.

### 6. Rekap bulanan
Cerita sebulan grup dalam beberapa kartu untuk dibagikan.
Diputuskan: halaman `/bulanan` dengan sembilan kartu, selalu tersedia untuk tiap bulan yang ada datanya, dan pesan Discord singkat tanggal 1 pukul 09.00 WIB. Tanpa migrasi.

### 7. Bisa dipasang di HP
Ikon Achylstic di layar utama, terbuka seperti aplikasi. Hanya bisa diuji penuh setelah ada di hosting (HTTPS).
Diputuskan: nama "Achylstic", mulai dari Leaderboard, jalan pintas Leaderboard, Live, Matches, dan Tantangan, tombol "📲 Pasang di HP" di menu "Lainnya" (tanpa popup, iPhone mendapat petunjuk), tanpa internet hanya tampil halaman "Tidak ada koneksi", tanpa notifikasi push.

### 7b–7d. Revisi sebelum upload
Formasi: formasi perkiraan dan cadangan dihapus, yang tampil kelompok lima orang dengan rekor terbaik.
Contoh tampilan: [synergy.html](mockups/synergy.html) dan [tim-building.html](mockups/tim-building.html).

Synergy: podium tiga pasangan, kartu paling sering bareng, lagi panas dan perlu terapi, daftar yang bisa diurutkan (10 pertama) dan peta kecocokan. Kartu rival dan kolom berhadapan dihapus.

Tim Building (`/tim-building`): 3 sampai 5 pemain, role disarankan dan bisa diubah, pick champion, kekurangan tim, saran ban dari riwayat grup, kombo minimal 2 game. Daftar champion engage dan pelindung diisi manual di `config/draft.php`. Ditunda: tombol "Susun draft" di halaman Live dan input pick lawan.

### 7e. Menu Champion
Contoh tampilan: [champion.html](mockups/champion.html). Diterapkan: empat sorotan bergambar splash, filter lane, cari, urutan, kartu champion yang membuka build, dan andalan tiap member.

### 7f. Halaman Build
Contoh tampilan: [build.html](mockups/build.html). Usulan: kepala bergambar splash, filter member berupa ikon, build andalan, urutan item dari timeline (hanya item jadi), lawan di lane, perbandingan member. Diterapkan; menu Build tetap ada di menu atas.

### 7g. Halaman awal Build
Contoh tampilan: [build-awal.html](mockups/build-awal.html). Usulan: banner dengan pencarian dan filter member, tiga resep paling manjur (minimal 8 game), daftar champion yang langsung menampilkan rune utama, item dan spell, serta item dan rune favorit grup. Diterapkan. Sekalian: pembacaan cache Data Dragon dimemo per request agar halaman tidak menjalankan ribuan query.

### 7h. Home
Contoh tampilan: [home.html](mockups/home.html). Usulan: hero berwarna dengan potongan splash dan empat angka, strip siapa yang sedang main, sorotan minggu ini, tiga teratas klasemen, ubin menu, dan game terakhir. Disetujui setelah warna pelangi pada "carry" dan tombol utama diganti satu warna, lalu diterapkan (`HomeOverview`, `home.blade.php`, candaan `home_*` di `config/quips.php`). Bagian "Cara kerjanya" dan ajakan penutup dihapus.

### 7i. Live
Contoh tampilan: [live.html](mockups/live.html) (tambahkan `?sepi` untuk keadaan tanpa game). Usulan: banner status dengan tiga angka, game berjalan memakai kartu loading champion, pemain dikelompokkan (baru selesai, hari ini, sudah lama). Disetujui lalu diterapkan (`live.blade.php`, `LiveController`, candaan `live_*` di `config/quips.php`).

### 7j. Pemain dan animasi
Contoh interaktif: [player.html](mockups/player.html) (buka di Chrome atau Edge). Usulan: hero dengan splash champion andalan dan cincin winrate, 10 game terakhir tanpa scrollbar, statistik berwarna dengan pembanding rata-rata grup, kartu champion andalan, animasi pindah halaman (Sweep / Geser / Zoom) dan hover menu serta kartu. Disetujui dengan animasi Sweep, lalu diterapkan (`players/show.blade.php`, `app.css` bagian view transition, `nav-fx`, `fx-lift`). Sweep diperiksa di Chrome 158 headless.

### 7k. Admin
Contoh tampilan: [admin.html](mockups/admin.html) (tambahkan `?login` untuk halaman masuk). Usulan: banner dengan empat kartu kesehatan, peringatan dengan tombol salin, kartu sinkron dan tambah teman, pemain sebagai kartu dengan pencarian dan filter. Sudah diterapkan sesuai contoh.

### 8. Upload dan cek akhir
`.\deploy\make-update.ps1`, upload, cron `migrate` dan `view:clear`, lalu cek tiap halaman. Lihat
[DEPLOY-CPANEL.md](DEPLOY-CPANEL.md). Slash command Discord menunggu tiket hosting `TIK-JW9UJ7`.

### 9. Kata Pelatih
Contoh tampilan: [saran.html](mockups/saran.html). Usulan: 20 game terakhir dibandingkan dengan lawan satu lane; paling banyak tiga kelemahan (war bersama, CS, jumlah mati, vision, damage) dengan celetukan dan langkah latihan, plus satu pujian; minimal 10 game; ARAM dan remake tidak dihitung; support tidak dinilai CS dan damage. Ditambah kartu tips untuk role utama (role terbanyak di 20 game itu), empat tips per role. Letak: tombol "Saran Pelatih" di halaman Pemain yang membuka pop-up seperti Mastery dan Achievement. Disetujui dan diterapkan (`PlayerCoach`, `config/coach.php`, `partials/coach.blade.php`). Sebuah angka disebut kelemahan kalau tertinggal minimal 10% dari lawan lane. Tanpa migrasi.
Revisi: kalau tidak ada kelemahan, tampil satu kartu "Bisa diasah" (angka yang paling tipis keunggulannya atau tertinggal sedikit) dengan celetukan halus dan saran.

### 10. Belajar
Contoh tampilan: [belajar.html](mockups/belajar.html). Usulan: satu menu "Belajar" dengan halaman awal `/belajar` dan tiga bagian.
- **Ensiklopedia champion** (`/belajar/champion` dan `/belajar/champion/{id}`): daftar dengan cari dan filter peran, lalu halaman tiap champion berisi passive dan empat skill, statistik dasar, cerita singkat, tips bermain dan tips melawan dari Data Dragon, serta kartu "Di grup kita" (siapa yang memainkannya, dari data sendiri). Menyambung ke halaman Build.
- **Kamus item dan rune** (`/belajar/item`): item dengan harga, resep, dan efek; rune per pohon. Ada pencarian. Revisi: item yang efeknya sulit dipahami (Terminus, Sterak's Gage, Zhonya's Hourglass, Guardian Angel, Liandry's Torment, Heartsteel) punya kotak "💡 Cara kerjanya" berisi penjelasan bahasa mudah, contoh kejadian, dan item cocok untuk siapa. Teksnya ditulis sendiri di `config/belajar.php` (kunci: id item) dan sengaja tanpa angka yang berubah tiap patch. Alasannya: deskripsi Data Dragon sering tidak membawa angka (misalnya Terminus menulis "0 magic damage"), jadi angka yang kosong ditandai "ada di dalam game". Item tanpa penjelasan hanya menampilkan teks Riot. Bagian "Champion yang sering memakainya" dihitung dari semua peserta di match yang tersimpan (bukan hanya teman): champion, jumlah game, dan winrate, tampil kalau item dipakai minimal 5 kali, ditambah teman yang pernah membelinya.
- **Glosarium dan panduan pemula** (`/belajar/panduan`): arti istilah (gank, CS, wave, tempo, dst.) dan panduan singkat per role. Isi ditulis sendiri di `config/belajar.php`.
Data dari Data Dragon berbahasa Indonesia (`id_ID`, sudah dicek tersedia, dengan cadangan `en_US`), di-cache seperti data lain, tanpa API key dan tanpa tabel baru. Daftar tier champion dan build global tetap tidak dibuat (di luar cakupan CLAUDE.md).

### 11. Tebak Champion harian
Satu tebakan baru tiap hari (waktu WIB), dengan beberapa mode (ikon skill, splash yang di-zoom, petunjuk bertahap). Jawaban dicek di server, tidak dikirim ke browser. Papan skor teman: pemain memilih namanya dari daftar grup tanpa login (jujur-jujuran), skor disimpan di tabel baru sehingga perlu `migrate` saat upload. Perlu diputuskan: mode apa saja, cara hitung skor, dan pembatasan percobaan.

### 12. Roulette tantangan
Putar untuk mendapat champion, role, dan aturan aneh untuk game berikutnya (misalnya "tanpa Flash"), bisa dibagikan lewat link. Daftar aturan ada di `config/fun.php` supaya mudah ditambah. Tanpa database.

### 13. Roda hukuman dan nasib
Roda putar dengan hukuman lucu yang bisa ditambah di `config/fun.php`. Saran "korban" diambil dari data (kalah beruntun terbanyak atau paling sering mati minggu ini). Tanpa database.

### 14. Kuis tentang grup
Sepuluh pertanyaan dari data kalian (misalnya siapa yang paling sering mati minggu ini), empat pilihan, jawaban dihitung dari match asli. Skor ikut papan skor milik tahap 11, jadi dikerjakan sesudahnya.

## Rencana akun member dan ekonomi koin (tahap 15 sampai 19)
Ide dari pemilik, disepakati arahnya pada 2026-12-07. Aturan dasar: **koin virtual saja, tanpa uang asli** (taruhan uang asli melanggar hukum dan kebijakan Riot). Tiap tahap tetap dimulai dari contoh tampilan.

### 15. Akun member
Member mendaftar (username, nama profil, password), admin menyetujui (status menunggu, disetujui, ditolak, nonaktif), lalu akun aktif. Login terpisah dari admin (guard sendiri) dan tidak punya akses ke area admin. Password di-hash, percobaan login dibatasi, lupa password direset admin (tanpa email). Hanya admin yang bisa menautkan akun ke pemain; satu pemain untuk satu akun. Perlu `migrate`.

### 16. Dompet koin
Koin awal, bonus harian (klaim sekali sehari, ada streak), bonus mingguan, poin Tebak dan Kuis dikonversi jadi koin, dana darurat kecil sekali seminggu kalau hampir bangkrut. Semua koin masuk dan keluar dicatat di satu riwayat transaksi. Pemasukan pasif dibuat lebih kecil dari pemasukan aktif.

### 17. Betting
Taruhan menang atau kalah di game teman yang sedang berjalan (memakai halaman Live), dengan batas waktu beberapa menit pertama. Pembayaran lewat kolam taruhan (pemenang membagi total koin). Diselesaikan otomatis saat match masuk lewat sync. Pemain yang ditautkan tidak boleh bertaruh melawan dirinya sendiri. Yang masih perlu dicek: cara mencocokkan game Live dengan match yang nanti tersimpan.

### 18. Aset region
Region Runeterra (Demacia, Noxus, Ionia, Piltover, Zaun, Shurima, Freljord, dan seterusnya) dibeli dengan koin dan menghasilkan koin mingguan yang harus diklaim (klaim yang terlewat tertampung maksimal sekitar dua minggu). Aset bisa di-upgrade. **Satu pemilik per region.** Harga naik tiap pembelian berikutnya.

Perebutan lewat **Duel Performa**: penantang membayar biaya serang, lalu selama 7 hari (usulan awal) dibandingkan rata-rata skor performa kedua pihak dari game yang dimainkan (memakai perhitungan skor match yang sudah ada). Masing-masing minimal 5 game. Seri dimenangkan pemilik. Pemilik tidak bisa menolak. Hanya member yang ditautkan ke pemain yang bisa memiliki atau menyerang.
- **Perisai:** setelah berhasil bertahan, wilayah tidak bisa diserang selama 3 hari.
- Satu serangan per penantang per minggu.
- Pemilik yang menang mendapat sebagian biaya serang; kalau kalah, pemilik lama mendapat kompensasi kecil.
- Level benteng (dibeli pemilik) menambah poin bertahan.

**Yang dibuat:** halaman `/wilayah` (peta 12 region dengan banner) dan `/wilayah/{region}/duel`; aturan dan angka ada di `config/regions.php`. Harga wilayah berikutnya +25% per wilayah yang sudah dimiliki; upgrade sampai level 5 (+20% pemasukan per level); benteng sampai 3 (+2 poin per level). Duel 7 hari, game Solo/Duo, Flex, Normal (ARAM tidak), minimal 5 game, biaya 10% + jaminan 40% harga. Menang: wilayah pindah dan jaminan jadi kompensasi pemilik lama; kalah: jaminan kembali, separuh biaya ke pemilik, perisai 3 hari. `regions:settle` jalan tiap 10 menit. Gambar bisa diganti dengan menaruh `public/images/regions/{key}.webp|jpg|png` (key: demacia, noxus, ionia, piltover, zaun, shurima, freljord, bilgewater, targon, shadow-isles, bandle-city, ixtal); bawaannya splash champion dari Data Dragon.
- Bisa ditambah nanti: Duel Kuis (untuk yang belum tertaut), lelang, perang mingguan.
Belum diputuskan: durasi duel (7 hari atau 3 hari) dan apakah ada perang mingguan serentak.

### 19. Integrasi akun
Skor Tebak dan Kuis ikut akun (menggantikan pilihan nama lewat cookie), prediksi mingguan (misalnya siapa climber of the week), dashboard pribadi (koin, riwayat, streak, rank pemain yang ditautkan), toko kosmetik (gelar dan bingkai).

### Letak di menu
Dua menu baru: "Belajar" (tahap 10) dan "Seru" (tahap 11 sampai 14, satu halaman awal `/seru`). Header sudah berisi delapan menu, jadi usulannya Compare dan Synergy dipindah ke satu menu "Lainnya" di header; di HP keduanya masuk menu "Lainnya" yang sudah ada. Menunggu persetujuan.