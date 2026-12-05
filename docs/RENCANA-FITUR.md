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
