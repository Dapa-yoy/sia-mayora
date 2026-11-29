# PANDUAN DEPLOYMENT KE INFINITYFREE FREE HOSTING
### Sistem Informasi Akuntansi (SIA) PT Mayora Indah Tbk

Panduan ini berisi langkah operasional menyeluruh untuk mendeploy aplikasi SIA PT Mayora Indah Tbk ke layanan **InfinityFree Free Hosting** (biaya Rp0, URL tetap, dan mandiri tanpa ketergantungan pada localhost/laptop).

---

## 1. Arsitektur Deployment InfinityFree

- **Hosting Provider:** InfinityFree (Free cPanel/vPanel Hosting).
- **Web Server:** Apache dengan `mod_rewrite` aktif via `.htaccess`.
- **PHP Version:** PHP 8.2 Native (didukung penuh oleh InfinityFree).
- **Database Server:** Remote MySQL / MariaDB InfinityFree.
- **Root Directory:** `/htdocs/`.
- **Mekanisme Transfer:** Automated FTPS/FTP via terminal (`tools/deploy_infinityfree.php`) atau CI/CD GitHub Actions (`.github/workflows/deploy.yml`).
- **Keamanan:** Kredensial sensitif diisolasi ke `.deploy_config.json` lokal dan `app/config/env.php` di server (keduanya berada dalam `.gitignore`).

---

## 2. Langkah Persiapan Akun & Domain di InfinityFree

1. **Daftar Akun InfinityFree:**
   - Kunjungi [https://www.infinityfree.com/](https://www.infinityfree.com/).
   - Daftar dengan email aktif dan lakukan verifikasi email.
2. **Buat Akun Hosting Baru (Hosting Account):**
   - Masuk ke Client Area ([https://dash.infinityfree.com/](https://dash.infinityfree.com/)).
   - Klik tombol **"Create Account"**.
3. **Pilih Subdomain Gratis (Free Subdomain):**
   - Pilih salah satu domain ekstensi gratis, contoh:
     - `great-site.net`
     - `infinityfreeapp.com`
     - `lovestoblog.com`
     - `epizy.com`
   - Masukkan subdomain yang diinginkan, misalnya: `sia-mayora-review` atau `sia-mayora`.
   - Domain lengkap: `http://sia-mayora-review.great-site.net` (atau subdomain yang Anda pilih).
4. **Catat Informasi Kredensial dari Control Panel:**
   Setelah akun hosting aktif (biasanya 1–2 menit), buka rincian akun di dashboard:
   - **FTP Details:**
     - FTP Host: `ftpupload.net`
     - FTP Username: (contoh: `if0_38123456`)
     - FTP Password: (klik *Show* pada password akun hosting)
     - Port: `21`
   - **MySQL Details:**
     - Masuk ke **Control Panel (vPanel)** &rarr; **MySQL Databases**.
     - Buat database baru, contoh: `sia_testing`.
     - Nama database lengkap akan berbentuk: `if0_38123456_sia_testing`.
     - Catat **MySQL Hostname** (contoh: `sql100.infinityfree.com` atau `sql304.epizy.com`).
     - MySQL Username dan Password sama dengan kredensial akun vPanel.

---

## 3. Langkah Migrasi Database ke phpMyAdmin InfinityFree

1. **Berkas SQL Siap Pakai:**
   - Proyek telah mengekspor dump database bersih yang 100% kompatibel dengan phpMyAdmin InfinityFree:
     - `database/infinityfree_dump.sql` (1.85 MB)
     - `database/dump_testing.sql` (untuk environment testing bersama tim)
     - `database/dump_final.sql` (baseline bersih untuk demo akhir)
   - *Catatan teknis:* Berkas SQL ini bebas dari perintah `CREATE DATABASE`, `USE`, dan klausa `DEFINER=root@localhost`, sehingga dipastikan tidak akan memicu galat `#1227 - Access denied`.
2. **Impor ke phpMyAdmin:**
   - Buka **Control Panel (vPanel)** InfinityFree.
   - Klik **phpMyAdmin**, lalu pilih database yang telah dibuat (misal `if0_38123456_sia_testing`).
   - Pilih tab **Import**.
   - Klik **Choose File** &rarr; pilih berkas `database/infinityfree_dump.sql`.
   - Pastikan Character set bernilai `utf-8`.
   - Klik tombol **Go / Kirim** di bagian bawah.
   - Tunggu hingga muncul pesan hijau sukses (*90 tabel dan 3 view berhasil diimpor*).

---

## 4. Eksekusi Deployment Aplikasi (Satu Perintah)

Tersedia skrip otomatisasi di terminal lokal untuk mengunggah seluruh berkas proyek ke InfinityFree:

1. Buka berkas `.deploy_config.json` di root direktori proyek.
2. Isi nilai sesuai akun InfinityFree Anda:
   ```json
   {
     "app_url": "http://sia-mayora-review.great-site.net",
     "ftp_host": "ftpupload.net",
     "ftp_port": 21,
     "ftp_user": "if0_38123456",
     "ftp_pass": "PASSWORD_HOSTING_ANDA",
     "ftp_ssl": true,
     "ftp_dir": "/htdocs",
     "db_host": "sql100.infinityfree.com",
     "db_port": 3306,
     "db_name": "if0_38123456_sia_testing",
     "db_user": "if0_38123456",
     "db_pass": "PASSWORD_HOSTING_ANDA"
   }
   ```
3. Jalankan skrip deployment:
   ```powershell
   php tools/deploy_infinityfree.php
   ```
4. Skrip akan secara otomatis:
   - Terhubung melalui FTPS/FTP terenkripsi.
   - Mengenerate berkas bootstrap koneksi cloud `app/config/env.php`.
   - Memfilter dan mengunggah hanya berkas produksi (mengabaikan `.git`, `tests`, `backups`, dan SQL lokal).
   - Memvalidasi respon HTTP live ke URL website Anda.

---

## 5. Konfigurasi CI/CD Otomatis (GitHub Actions)

Jika ingin deployment otomatis setiap kali ada `git push origin dimas`:

1. Buka repository GitHub Anda &rarr; **Settings** &rarr; **Secrets and variables** &rarr; **Actions**.
2. Tambahkan 3 secret berikut:
   - `FTP_SERVER`: `ftpupload.net`
   - `FTP_USERNAME`: Username FTP InfinityFree Anda (`if0_...`)
   - `FTP_PASSWORD`: Password hosting InfinityFree Anda
3. Setiap commit dan push ke branch `dimas` akan otomatis diuji sintaksisnya dan dideploy langsung ke `/htdocs/` di InfinityFree melalui alur kerja `.github/workflows/deploy.yml`.

---

## 6. Prosedur Pembaruan, Backup, dan Rollback

### A. Memperbarui Kode (Update)
- Ubah kode pada branch `dimas` seperti biasa.
- Jalankan `php tools/deploy_infinityfree.php` (atau lakukan git push jika CI/CD aktif).
- Perubahan akan langsung aktif pada URL yang sama tanpa mereset database.

### B. Backup Database Online
- Buka phpMyAdmin di vPanel InfinityFree.
- Pilih database `if0_..._sia_testing` &rarr; tab **Export** &rarr; Format **SQL** &rarr; **Go**.
- Simpan berkas cadangan ke komputer lokal.

### C. Rollback Versi
- Gunakan `git checkout <commit_hash_sebelumnya>` atau buat revert commit.
- Jalankan `php tools/deploy_infinityfree.php` untuk mengembalikan versi stabil.

---

## 7. Pengalihan Deployment dari Branch `dimas` ke `main`

Setelah proses audit dan pengujian bersama anggota kelompok selesai serta mendapat persetujuan:

1. Lakukan Pull Request / Merge dari branch `dimas` ke branch `main`:
   ```powershell
   git checkout main
   git merge dimas
   git push origin main
   ```
2. Workflow GitHub Actions (`.github/workflows/deploy.yml`) telah dikonfigurasi untuk memicu deployment baik dari branch `dimas` maupun `main`.
3. Pengalihan ini **tidak akan merubah URL website** maupun database, karena database cloud tetap berjalan di host yang sama.
