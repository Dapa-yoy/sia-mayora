# Panduan Deployment Cloudflare Tunnel & Verifikasi Reviewer
**Sistem Informasi Akuntansi (SIA) PT Mayora Indah Tbk**

Panduan ini berisi instruksi operasional untuk menjalankan aplikasi secara lokal dan mengeksposnya ke internet secara aman menggunakan **Cloudflare Tunnel (Quick Tunnel)** untuk kebutuhan review eksternal tanpa mengekspos database MySQL atau port sensitif ke publik.

---

## 1. Arsitektur & Keamanan Deployment

- **Basis Data:** MariaDB / MySQL lokal (`127.0.0.1:3306`), database `projek_sia`. Basis data **TIDAK** diekspos ke internet.
- **Web Server:** PHP 8.2 Built-in Server terikat secara lokal pada `127.0.0.1:8000` dengan Document Root `public/`.
- **Tunnel:** `cloudflared` bertindak sebagai reverse-proxy keluar (*outbound-only tunnel* ke jaringan Cloudflare edge). Port masuk (*ingress port*) lokal tetap tertutup.
- **HTTPS & Cookie:** Seluruh sesi HTTPS diamankan dengan atribut cookie `SameSite=Lax`, `HttpOnly=true`, dan `Secure=true` saat mendeteksi header Cloudflare SSL (`HTTP_CF_VISITOR` / `HTTP_X_FORWARDED_PROTO`).
- **File Protection:** Akses langsung ke folder internal (`/app`, `/database`, `/tests`, `/.git`, berkas `.env`, `.sql`, `.log`) diblokir dengan respon HTTP 403 / 404.

---

## 2. Cara Menjalankan Layanan Lokal

### A. Memastikan MySQL Lokal Aktif
Jalankan servis MySQL/MariaDB (misalnya melalui XAMPP Control Panel atau service Windows):
```powershell
# Memeriksa status port 3306
Get-NetTCPConnection -LocalPort 3306 -ErrorAction SilentlyContinue
```
Pastikan database `projek_sia` aktif dan dapat diakses dengan akun root lokal.

### B. Menjalankan PHP Server
Jalankan PHP Built-in Server dari direktori root proyek dengan document root mengarah ke folder `public`:
```powershell
# Buka terminal di C:\Users\Hype AMD\projek SIA
php -S 127.0.0.1:8000 -t public
```
Aplikasi kini dapat diakses secara lokal di: `http://localhost:8000` atau `http://127.0.0.1:8000`.

---

## 3. Menjalankan Cloudflare Quick Tunnel

### A. Memeriksa Instalasi Cloudflared
Pastikan binary `cloudflared` telah terpasang:
```powershell
cloudflared --version
# Output: cloudflared version 2026.11.2 (built 2026-11-23T03:41 UTC)
```
*(Lokasi binary di Windows: `C:\Program Files (x86)\cloudflared\cloudflared.exe`)*

### B. Opsi 1: Mode Terbuka (Public Quick Tunnel)
Gunakan mode ini jika reviewer ingin langsung mengakses halaman login tanpa gerbang Cloudflare Access OTP:
```powershell
cloudflared tunnel --url http://127.0.0.1:8000
```

### C. Opsi 2: Mode Terproteksi Email Reviewer (Zero Trust Access OTP)
Gunakan opsi ini untuk membatasi akses hanya kepada reviewer berwenang:
```powershell
cloudflared tunnel --url http://127.0.0.1:8000 --allowed-mail reviewer@example.com
```
*Catatan: Anda dapat memasukkan lebih dari satu email dengan memisahkannya dengan koma atau menambahkan flag `--allowed-mail email2@example.com`.*

---

## 4. Cara Mendapatkan URL Review
Saat perintah `cloudflared tunnel` dieksekusi, perhatikan blok teks pada terminal:
```text
+--------------------------------------------------------------------------------------------+
|  Your quick Tunnel has been created! Visit it at (it may take some time to be reachable):  |
|  https://xxxxxxxx-xxxx-xxxx.trycloudflare.com                                              |
+--------------------------------------------------------------------------------------------+
```
Salin URL HTTPS berakhiran `.trycloudflare.com` tersebut dan berikan kepada reviewer.

---

## 5. Kredensial Login 9 Role Demo

Seluruh role di bawah ini menggunakan kata sandi terstandarisasi: **`password`**

| No | Role | Username | Password | Modul / Dashboard Utama |
|---|---|---|---|---|
| 1 | **Administrator Sistem** | `admin` | `password` | `dashboard/admin` (Direksi & Eksekutif) |
| 2 | **Finance & Akuntansi** | `finance` | `password` | `dashboard/finance` (Faktur, Jurnal, Kas) |
| 3 | **Purchasing / Pengadaan** | `purchasing` | `password` | `dashboard/purchasing` (PR & PO Supplier) |
| 4 | **PPIC / Produksi** | `ppic` | `password` | `dashboard/ppic` (SPK, MRP, Lini Produksi) |
| 5 | **Quality Control (QC)** | `qc` | `password` | `dashboard/qc` (QC Masuk & QC In-Process) |
| 6 | **Petugas Gudang** | `gudang` | `password` | `dashboard/gudang` (GR, DO, Saldo Stok) |
| 7 | **Penjualan & Piutang** | `penjualan` | `password` | `dashboard/penjualan` (Sales Order & AR) |
| 8 | **HRD & Payroll** | `hr` | `password` | `dashboard/hr` (Karyawan, Presensi, Gaji) |
| 9 | **Supervisor / Manajer** | `manager` | `password` | `dashboard/manager` (Approval Terpadu) |

---

## 6. Prosedur Manajemen & Revisi Selama Tunnel Berjalan

### A. Melakukan Revisi Aplikasi Saat Tunnel Aktif
PHP Built-in Server membaca source code langsung dari filesystem setiap kali ada request:
- Anda dapat mengedit file PHP, CSS, atau template blade secara langsung.
- Perubahan akan langsung aktif seketika tanpa perlu me-restart PHP server atau Cloudflare tunnel.
- Cukup refresh halaman di browser reviewer (tekan `Ctrl + F5` untuk bypass cache browser).

### B. Menghentikan Cloudflare Tunnel
Untuk menutup akses internet, tekan kombinasi tombol `Ctrl + C` pada jendela terminal `cloudflared`, atau melalui PowerShell:
```powershell
Stop-Process -Name "cloudflared" -Force -ErrorAction SilentlyContinue
```

### C. Menjalankan Kembali Tunnel
Apabila sesi tunnel ditutup atau koneksi terputus:
1. Pastikan server PHP lokal di port 8000 masih berjalan.
2. Jalankan kembali:
   ```powershell
   cloudflared tunnel --url http://127.0.0.1:8000
   ```
3. Cloudflare akan menerbitkan URL baru `.trycloudflare.com`.

---

## 7. Panduan Pemecahan Masalah (Troubleshooting)

| Gejala Masalah | Kemungkinan Penyebab | Tindakan Perbaikan |
|---|---|---|
| **Error 502 Bad Gateway di browser** | PHP server lokal mati atau port 8000 tertutup | Jalankan ulang `php -S 127.0.0.1:8000 -t public` dan pastikan terminal tidak tertutup. |
| **Error 1033 / Tunnel Connection Failed** | Port lokal tidak cocok atau firewall memblokir cloudflared | Pastikan target URL pada perintah tunnel adalah `http://127.0.0.1:8000`. |
| **Email OTP Cloudflare Access tidak masuk** | Reviewer memasukkan email yang tidak terdaftar di `--allowed-mail` | Periksa parameter `--allowed-mail` atau gunakan mode publik tanpa restriction. |
| **Sesi login ter-logout sendiri** | Cookie hilang karena pengaturan HTTPS | Fitur auto-detect Cloudflare HTTPS telah aktif di `app/includes/auth.php` dengan `SameSite=Lax`. Pastikan browser mengizinkan cookie pihak pertama. |
| **Hasil pencarian tabel kosong / SQL error** | Named parameter duplicate di PDO | Pastikan opsi `PDO::ATTR_EMULATE_PREPARES => true` pada `app/config/database.php` telah terpasang. |
| **Mixed Content Warning** | Tautan CSS/JS menggunakan `http://` | Seluruh aset aplikasi telah menggunakan URL relatif (`css/style.css`, `js/app.js`), aman terhadap mixed content. |
