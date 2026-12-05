# Command bot Discord

Bot menjawab slash command dengan data dari database web. Discord mengirim tiap perintah ke
`https://achylstic.online/discord/interactions`, jadi tidak ada program yang perlu menyala terus.
Webhook notifikasi yang sudah ada tetap berjalan seperti biasa.

| Command | Jawaban |
|---|---|
| `/leaderboard [antrian]` | Peringkat grup, Solo/Duo atau Flex, dengan celetukan soal juara dan minggu terburuk |
| `/cek pemain` | Naik turunnya KDA, CS, damage, vision, winrate, LP seminggu, dan streak, dengan celetukan |
| `/rank pemain` | Rank, LP, winrate, dan target |
| `/last pemain` | Match terakhir: hasil, K/D/A, skor, MVP/ACE atau urutan |
| `/live` | Siapa yang sedang main |
| `/duo pemain1 pemain2` | Rekor satu tim dan saling melawan |
| `/climber [periode] [antrian]` | Yang paling banyak naik LP |

Nama pemain muncul sebagai saran saat diketik.

`/cek` membandingkan 10 game terakhir dengan sampai 40 game sebelumnya. Penurunan 15% ke atas (winrate 15
poin) dikomentari, paling banyak dua celetukan. CS tidak dinilai untuk pemain yang lebih sering support.
Riot tidak menyediakan MMR, jadi yang diukur adalah LP dan rank. Kalimatnya ada di `config/quips.php`
(kategori `leaderboard_*` dan `cek_*`).

## Pemasangan

**Token bot adalah rahasia.** Salin langsung ke `.env`; jangan ditempel di chat atau di-screenshot.

### 1. Buat aplikasi di Discord

1. Buka <https://discord.com/developers/applications>, klik **New Application**, beri nama `Achylstic`.
2. Di **General Information**, catat **Application ID** dan **Public Key**.
3. Di menu **Bot**, klik **Reset Token**, lalu salin tokennya.

### 2. Undang bot ke server

1. Menu **OAuth2** → **URL Generator**, centang scope **applications.commands**.
2. Buka URL yang dihasilkan, pilih server grupmu, setujui.
3. Di Discord: **User Settings → Advanced → Developer Mode** (aktifkan), lalu klik kanan nama server →
   **Copy Server ID**.

### 3. Daftarkan command (dari laptop)

Isi di `.env` laptop:

```dotenv
DISCORD_APPLICATION_ID=
DISCORD_BOT_TOKEN=
DISCORD_GUILD_ID=
```

Lalu:

```powershell
php artisan discord:register-commands
```

Jalankan lagi setiap kali daftar command berubah.

### 4. Naikkan ke hosting

1. Commit, lalu ikuti [DEPLOY-CPANEL.md](DEPLOY-CPANEL.md) bagian **Memperbarui web**.
2. Di **Select PHP Version → Extensions**, centang **sodium**.
3. Di `.env` hosting, isi:

```dotenv
DISCORD_PUBLIC_KEY=
DISCORD_GUILD_ID=
```

Server hanya butuh dua nilai itu; token bot tidak perlu disimpan di hosting.

### 5. Sambungkan

Di Developer Portal → **General Information** → **Interactions Endpoint URL**, isi:

```text
https://achylstic.online/discord/interactions
```

Klik **Save Changes**. Discord langsung menguji alamat itu. Kalau berhasil tersimpan, ketik `/leaderboard`
di server.

## Kalau bermasalah

| Gejala | Yang dicek |
|---|---|
| Endpoint URL tidak mau tersimpan | Update sudah terupload; ekstensi `sodium` aktif; `DISCORD_PUBLIC_KEY` benar |
| Command tidak muncul | `discord:register-commands` sudah sukses; bot diundang dengan scope `applications.commands` |
| "Bot ini hanya untuk server grup kami" | `DISCORD_GUILD_ID` di hosting sama dengan ID servermu |
| "The application did not respond" | `achylstic/storage/logs/` di hosting |

## Pengembangan

Test command membutuhkan ekstensi `sodium`. Tanpa itu test-nya dilewati. Aktifkan di Laragon
(**PHP → Extensions → sodium**), atau jalankan:

```powershell
php -d extension=sodium vendor/phpunit/phpunit/phpunit
```
