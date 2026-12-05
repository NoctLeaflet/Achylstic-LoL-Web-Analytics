# Achylstic di hosting cPanel tanpa Terminal (achylstic.online)

Web ini live di <https://achylstic.online>: hosting cPanel **hostinggratis.id**, domain dari Hostinger.
Panduan ini memakai **File Manager** dan **Cron Jobs** saja, karena akunnya tidak punya Terminal.
Untuk VPS, lihat [DEPLOY.md](DEPLOY.md).

| Bagian | Lokasi |
|---|---|
| Aplikasi dan `.env` | `/home/achylstia8p4/achylstic` |
| Folder publik | `/home/achylstia8p4/public_html` |
| PHP untuk cron | `/opt/cpanel/ea-php83/root/usr/bin/php` |
| Database | `achylstia8p4_achylstic` |

**Data asli sekarang ada di hosting.** Jangan mengimpor ulang database dari laptop, karena data di server
akan tertimpa data lama.

## Memperbarui web

Perubahan di laptop tidak naik sendiri. Urutannya:

### 1. Di laptop

Uji dan commit dulu perubahannya. Yang dikemas hanya yang sudah di-commit. Lalu dari folder
`C:\laragon\www\Achylstic`:

```powershell
.\deploy\make-update.ps1
```

Kalau PowerShell menolak menjalankan skrip:

```powershell
powershell -ExecutionPolicy Bypass -File .\deploy\make-update.ps1
```

Tunggu sampai muncul "Selesai" (bisa beberapa menit). Hasilnya dua file di folder Downloads:

| File | Extract di folder |
|---|---|
| `achylstic-update-app.zip` | `achylstic` |
| `achylstic-update-public.zip` | `public_html` |

Zip ini tidak berisi `.env`, folder `storage`, atau `public_html/.htaccess`, jadi pengaturan, backup, versi
PHP, dan pengalihan HTTPS di server tetap utuh.

### 2. Backup dulu (kalau ada perubahan database)

Backup otomatis berjalan tiap pukul 10.30 WIB. Untuk backup saat ini juga, pakai cron sekali jalan
(lihat bagian [Menjalankan perintah sekali](#menjalankan-perintah-sekali)) dengan perintah `db:backup`.

### 3. Upload di cPanel

1. **File Manager** → folder `achylstic` → **Upload** `achylstic-update-app.zip`.
2. Klik kanan → **Extract** ke `/achylstic`, izinkan menimpa. Hapus zip-nya.
3. Folder `public_html` → upload `achylstic-update-public.zip` → **Extract** ke `/public_html`. Hapus zip-nya.

### 4. Selesaikan pembaruan

Jalankan sekali lewat **Cron Jobs** (Once Per Minute), tunggu 2 menit, lalu **hapus** cron-nya:

```bash
cd /home/achylstia8p4/achylstic && /opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force >> storage/logs/update.log 2>&1 && /opt/cpanel/ea-php83/root/usr/bin/php artisan view:clear >> storage/logs/update.log 2>&1
```

Buka `storage/logs/update.log`: tidak boleh ada pesan error. Perintah ini aman dijalankan walaupun tidak
ada perubahan database.

### 5. Cek

Buka web dengan **Ctrl+F5**, lalu login admin. Cron utama tidak perlu diubah.

Pasang di HP: buka `https://achylstic.online` di HP, menu **Lainnya** → **📲 Pasang di HP**. Pastikan
`manifest.json`, `sw.js`, dan `offline.html` ada di `public_html`. Setelah terpasang, coba mode pesawat:
harus muncul halaman "Tidak ada koneksi".

## Menjalankan perintah sekali

Tambahkan cron **baru** dengan jadwal **Once Per Minute**, tunggu 1 sampai 2 menit, lalu hapus. Jangan lupa
menghapusnya, karena perintahnya terus berulang. Bentuknya:

```bash
cd /home/achylstia8p4/achylstic && /opt/cpanel/ea-php83/root/usr/bin/php artisan PERINTAH >> storage/logs/sekali.log 2>&1
```

| PERINTAH | Gunanya |
|---|---|
| `db:backup` | Backup database sekarang |
| `discord:test` | Kirim pesan tes ke Discord |
| `players:relink` | Perbaiki pemain setelah ganti API key dari aplikasi lain |
| `challenges:close` | Hitung pemenang tantangan 4 minggu ke belakang (sekali setelah fitur tantangan pertama kali diupload; selanjutnya otomatis tiap pagi) |
| `migrate --force` | Terapkan perubahan database |

Password admin diganti dengan `admin:set-password`, tetapi perintahnya meminta input. Tanpa Terminal, ganti
dengan opsi `--password=` pada cron sekali jalan, lalu segera hapus cron dan file log-nya.

## Cron utama

Satu cron ini menjalankan semua sinkron, notifikasi Discord, dan backup. Biarkan selalu aktif:

```bash
cd /home/achylstia8p4/achylstic && /opt/cpanel/ea-php83/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Jangan menjalankan `start-achylstic.bat` di laptop bersamaan, supaya pesan Discord tidak dobel.

## Mengubah pengaturan

Edit `achylstic/.env` lewat File Manager (aktifkan **Show Hidden Files** di Settings), lalu simpan.
Perubahan langsung berlaku. Isi `.env` bersifat rahasia: jangan di-screenshot atau dikirim ke siapa pun.

**Riot API key:** development key hangus tiap 24 jam. Ajukan **Personal API Key** di
<https://developer.riotgames.com>.

## Backup

File backup ada di `achylstic/storage/app/backups/`, disimpan 14 yang terbaru. Karena berada di server yang
sama, unduh file terbaru ke komputermu secara berkala, misalnya seminggu sekali.

## Masalah yang sering muncul

| Gejala | Yang dicek |
|---|---|
| "require a PHP version >= 8.3.0" | **Select PHP Version**: pilih 8.3; di MultiPHP Manager pilih ulang 8.3 |
| Error database atau "could not find driver" | Extensions: `nd_pdo_mysql` aktif; isian `DB_` di `.env` |
| Error 500 | File di `storage/logs/`; izin file harus 644 dan folder 755 |
| Error 419 saat login | Buka dengan `https://`; nyalakan **Force HTTPS Redirect** di Domains |
| Tampilan tanpa CSS | `public_html/build/manifest.json` harus ada |
| Perubahan tidak terlihat | Ulangi langkah 4 (`view:clear`), lalu Ctrl+F5 |
| Data tidak terbarui | Cron utama masih ada; `storage/logs/riot-sync.log` |
| "API key kedaluwarsa/invalid" | Ganti `RIOT_API_KEY` di `.env` |

## Memasang dari nol (server baru)

1. Arahkan nameserver domain ke hosting, pilih PHP 8.3 dan aktifkan `nd_pdo_mysql`.
2. Buat database dan user (**MySQL Database Wizard**, ALL PRIVILEGES), impor file `.sql` lewat phpMyAdmin.
   Ekspor dari laptop dengan:

   ```powershell
   & "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe" -u root --single-transaction --no-tablespaces --result-file="$HOME\Downloads\achylstic.sql" achylstic
   ```

3. Buat paket pemasangan:

   ```powershell
   .\deploy\make-update.ps1 -FirstInstall
   ```

4. Extract `achylstic-install-app.zip` ke folder baru `achylstic` (di luar `public_html`) dan
   `achylstic-install-public.zip` ke `public_html`.
5. Di folder `achylstic`, ganti nama `.env.production.example` menjadi `.env`. Isi `APP_URL`, `DB_*`,
   `RIOT_API_KEY`, `DISCORD_WEBHOOK_URL`, dan `APP_KEY`. Nilai `APP_KEY` dibuat di laptop dengan
   `php artisan key:generate --show`.
6. Pilih ulang PHP 8.3 (file `.htaccess` baru saja diganti).
7. Terbitkan sertifikat (**SSL/TLS Status** atau menu SSL), nyalakan **Force HTTPS Redirect**.
8. Pasang [cron utama](#cron-utama), sesuaikan username.
