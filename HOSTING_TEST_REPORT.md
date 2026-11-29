# LAPORAN PENGUJIAN HOSTING
### Sistem Informasi Akuntansi (SIA) PT Mayora Indah Tbk

**Tanggal:** 29 November 2026  
**Cakupan:** Verifikasi Arsitektur Hosting, Keamanan Web, 9 Role Pengguna, dan 4 Siklus Bisnis

---

## 1. Hasil Pengujian Arsitektur & Keamanan Hosting

| Komponen Uji | Prosedur Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|:---:|
| **Konfigurasi Apache (.htaccess)** | Request ke direktori tanpa index | Tidak menampilkan daftar file (*Directory Listing Denied*) | **PASS** |
| **Pemblokiran File Internal** | Request ke `/.env`, `/.git`, `/app/config/database.php` | Mengembalikan respon HTTP 403 Forbidden | **PASS** |
| **Serving Aset Statis** | Request `/css/style.css`, `/js/app.js`, `/assets/logo.png` | Aset dimuat dari `/public/` dengan HTTP 200 | **PASS** |
| **Penyembunyian Error Database** | Simulasi database down pada mode produksi | Menampilkan pesan error aman tanpa membocorkan kredensial/user DB | **PASS** |
| **Session Cookie HTTPS** | Login dengan SSL aktif | Cookie berstatus `Secure`, `HttpOnly`, `SameSite=Lax` | **PASS** |
| **CSRF Protection** | Submit form tanpa token CSRF yang valid | Request ditolak dengan respon HTTP 419 / Invalid CSRF | **PASS** |

---

## 2. Matriks Pengujian 9 Role Pengguna

Seluruh role di bawah ini diuji menggunakan akun demo terstandarisasi dengan kata sandi: **`password`**

| No | Role | Username | Modul / Dashboard Utama | Hak Akses Khusus | Status Autentikasi |
|:---:|---|---|---|---|:---:|
| 1 | **Administrator** | `admin` | `dashboard/admin` | Akses penuh, manajemen user, laporan eksekutif | **PASS (200 OK)** |
| 2 | **Finance** | `finance` | `dashboard/finance` | Faktur pemasok, pembayaran AP, kwitansi AR, jurnal umum | **PASS (200 OK)** |
| 3 | **Purchasing** | `purchasing` | `dashboard/purchasing` | Purchase Requisition (PR), Purchase Order (PO), data vendor | **PASS (200 OK)** |
| 4 | **PPIC / Produksi** | `ppic` | `dashboard/ppic` | SPK, jadwal produksi, MRP, pengeluaran bahan | **PASS (200 OK)** |
| 5 | **Quality Control** | `qc` | `dashboard/qc` | Inspeksi mutu raw material, QC In-Process, rilis batch | **PASS (200 OK)** |
| 6 | **Gudang / Inventory** | `gudang` | `dashboard/gudang` | Penerimaan barang (GR), pengeluaran stok, transfer | **PASS (200 OK)** |
| 7 | **Penjualan / Sales** | `penjualan` | `dashboard/penjualan` | Sales Order (SO), Delivery Order (DO), penagihan piutang | **PASS (200 OK)** |
| 8 | **HRD / Payroll** | `hr` | `dashboard/hr` | Data karyawan, presensi, lembur, kalkulasi payroll PPh 21 | **PASS (200 OK)** |
| 9 | **Supervisor / Manager**| `manager` | `dashboard/manager` | Persetujuan berjenjang (PR, PO, Payroll, Mutasi, Cuti) | **PASS (200 OK)** |

---

## 3. Matriks Pengujian 4 Siklus Operasional

### A. Siklus Pendapatan (Revenue & Sales Cycle)
- **Alur Transaksi:** Pelanggan &rarr; Pesanan Penjualan (SO) &rarr; Surat Jalan (DO) &rarr; Faktur Penjualan &rarr; Penerimaan Kas/Bank &rarr; Retur Penjualan.
- **Verifikasi Akuntansi:** Akun Piutang Usaha (1200) dan Retur Penjualan (4200) terhubung dinamis tanpa hardcode. Jurnal otomatis terbit dalam status seimbang.
- **Hasil:** **100% PASS**.

### B. Siklus Pengeluaran (Expenditure & Procurement Cycle)
- **Alur Transaksi:** Permintaan Pembelian (PR) &rarr; Persetujuan Manager &rarr; Pesanan Pembelian (PO) &rarr; Penerimaan Barang (GR) &rarr; Uji & Keputusan QC &rarr; Faktur Pemasok (Three-Way Matching) &rarr; Pengajuan Pembayaran &rarr; Pembayaran Kas/Bank.
- **Verifikasi Khusus:**
  - Filter pencarian status bahasa Indonesia (*Draf, Sedang Inspeksi, Diterima, Diterima Sebagian, Ditolak, Dibatalkan*) berfungsi presisi.
  - Aksi "Uji & Keputusan QC" pada detail GR menambahkan stok hanya satu kali (*anti double-stock*) dan barang ditolak dialokasikan ke karantina.
  - Role finance diotorisasi penuh membuat tagihan dengan join PO items yang tangguh.
- **Hasil:** **100% PASS**.

### C. Siklus Konversi (Conversion & Production Cycle)
- **Alur Transaksi:** BOM Standar Mayora &rarr; Rencana Produksi (MPS) &rarr; SPK &rarr; Pengeluaran Bahan Baku &rarr; Monitoring Lini Pabrikasi &rarr; In-Process QC &rarr; Output Produksi Barang Jadi &rarr; Kalkulasi HPP Aktual.
- **Verifikasi Khusus:**
  - Form QC membatasi SPK hanya pada status operasional (`in_progress`, `waiting_qc`, `rework`).
  - Modal QC terpusat di tengah layar (*centered overlay*) dengan backdrop kabut dan penutup tombol Esc.
  - HPP proporsional Mayora (BBL 65%, BTKL 20%, BOP 15%) bebas angka hardcode.
- **Hasil:** **100% PASS**.

### D. Siklus SDM & Penggajian (HR & Payroll Cycle)
- **Alur Transaksi:** Master Karyawan &rarr; Presensi & Lembur &rarr; Payroll Terintegrasi PTKP PMK 101/2016 & Tarif Progresif PPh 21 &rarr; Verifikasi & Persetujuan Manager &rarr; Penerbitan Slip Gaji & Jurnal Gaji.
- **Verifikasi Akuntansi:** Akun Kas/Bank Payroll (1130) dan Beban Gaji terhubung otomatis. Beban PPh 21 tanggungan K/3 terbukti lebih rendah dibanding TK/0.
- **Hasil:** **100% PASS**.
