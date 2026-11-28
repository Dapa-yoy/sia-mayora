# LAPORAN PENGUJIAN AKHIR SISTEM (FINAL TEST REPORT)
## Sistem Informasi Akuntansi & Operasional Manufaktur — PT Mayora Indah Tbk.
### Branch: `dimas` | Tanggal Pengujian: 28 November 2026

---

## 1. RINGKASAN PENGUJIAN AKHIR

Pengujian akhir menyeluruh (*Final End-to-End & Regression Testing*) telah dilaksanakan terhadap seluruh modul, siklus proses bisnis, dan subsistem pelaporan Sistem Informasi Akuntansi PT Mayora Indah Tbk pada branch repositori `dimas`. 

Pengujian ini bertujuan memvalidasi bahwa seluruh **9 perbaikan bug** telah terpasang dengan benar, tidak menimbulkan regresi (*side effects*) pada modul lain, seluruh laporan operasional merender status HTTP 200, dan prinsip akuntansi *double-entry bookkeeping* terjaga 100% seimbang (*balanced*).

### Ringkasan Statistik Pengujian:

| Parameter Pengujian | Target | Hasil Aktual | Status |
|---|---|---|---|
| **Cakupan Siklus Bisnis** | 4 Siklus Utama + 1 Modul Laporan | 5 Siklus Diuji Penuh | **100% COVERED** |
| **Total Automated Regression Tests** | 25 Kasus Uji Kritis | 25 Passed, 0 Failed | **100% PASS** |
| **Status Temuan Cacat (Defect Closure)** | 9 Bug (BUG-01 s/d BUG-09) | 9 Resolved & Closed | **100% RESOLVED** |
| **HTTP 500 / Fatal Error Crash** | 0 Crash Tolerated | 0 Crash Terdeteksi | **PASS (0 ERROR)** |
| **Keseimbangan Buku Besar (GL Balancing)** | Total Debit = Total Kredit | 1.121 Voucher Seimbang | **100% BALANCED** |
| **Kontaminasi Data Historis** | 0 Baris Kontaminasi Akun 8/6 | 0 Baris Kontaminasi | **CLEAN & SAFE** |
| **Integritas Relasi Basis Data (FK)** | 256 Foreign Keys Utuh | 0 Orphan Record | **VALID** |

---

## 2. LINGKUNGAN PENGUJIAN

* **Sistem Operasi:** Windows 11 Pro / AMD Architecture
* **Web Server:** Apache / XAMPP v3.3.0
* **Bahasa Pemrograman:** PHP 8.2 (PHP CLI: `C:\xampp\php\php.exe`)
* **Basis Data:** MySQL / MariaDB 10.4.x (Karakter Set: `utf8mb4_unicode_ci`)
* **Host / URL Aplikasi:** `http://localhost:8000`
* **Git Repository / Branch:** `mohamadazan12-cmyk/sia-mayora` / branch `dimas`
* **Metodologi Pengujian:** White-box Unit Testing, Integration Testing, Functional Regression Testing, Database Audit & UI Snapshot Inspection.

---

## 3. HASIL PENGUJIAN REGRESI PER SIKLUS (REGRESSION SUITE EXECUTION)

Berikut adalah rekapitulasi eksekusi automated regression test suite (`tests/full_system_regression_test.php`):

### Siklus 1: Penerimaan & Penjualan (Sales & AR)
| No | Kasus Uji | Ekspektasi | Hasil Aktual | Status |
|---|---|---|---|---|
| 1.1 | Pendaftaran Akun Piutang 1200 | Akun 1200 terdaftar sebagai Piutang Usaha di tabel `accounts` | Akun ID 5, Kode `1200`, Nama `Piutang Usaha` | **PASS** |
| 1.2 | Penjurnalan Faktur Penjualan | Menggunakan dynamic resolution `requireAccountIdByCode('1200')` | Debit Akun 1200 dinamis, Kredit Akun 4100 dinamis | **PASS** |
| 1.3 | Penjurnalan Penerimaan Kas / Pelunasan | Menggunakan dynamic resolution `requireAccountIdByCode('1200')` | Debit Akun Kas/Bank, Kredit Akun 1200 dinamis | **PASS** |
| 1.4 | Penjurnalan Retur Penjualan | Menggunakan dynamic resolution Akun 1200 & 4200 | Debit Akun 4200 (Retur), Kredit Akun 1200 | **PASS** |
| 1.5 | Verifikasi Jurnal Historis Piutang | Zero kontaminasi Akun ID 8 atau Akun ID 6 pada jurnal piutang | 0 baris salah akun dari 1.121 voucher | **PASS** |

### Siklus 2: SDM & Penggajian (HR & Payroll)
| No | Kasus Uji | Ekspektasi | Hasil Aktual | Status |
|---|---|---|---|---|
| 2.1 | Pendaftaran Akun Bank Payroll 1130 | Akun 1130 terdaftar sebagai Bank Mandiri Distribusi/Payroll | Akun ID 4, Kode `1130`, Tipe Kas & Bank | **PASS** |
| 2.2 | Penjurnalan Pencairan Gaji | Menggunakan dynamic resolution `requireAccountIdByCode(['1130',...])` | Kredit Akun 1130 dinamis, saldo persediaan aman | **PASS** |
| 2.3 | Validasi Tarif PTKP PMK 101/2016 | TK/0: 54jt, K/1: 63jt, K/2: 67.5jt, K/3: 72jt/tahun | Nilai pengurang PTKP presisi sesuai aturan perpajakan | **PASS** |
| 2.4 | Kalkulasi Progresif PPh 21 UU HPP | Beban pajak tanggungan K/3 lebih rendah dari TK/0 pada bruto sama | Bruto 10 Juta: TK/0 Rp 154.583 vs K/3 Rp 79.583 | **PASS** |

### Siklus 3: Produksi & Manufaktur (PPIC & Production)
| No | Kasus Uji | Ekspektasi | Hasil Aktual | Status |
|---|---|---|---|---|
| 3.1 | Eliminasi Biaya Flat Hardcoded | Kode SPK bersih dari angka hardcoded 52500, 12000, 10500 | Seluruh konstanta diganti formula proporsional dinamis | **PASS** |
| 3.2 | Formula Biaya Standar Mayora | Alokasi BBL 65%, BTKL 20%, BOP 15% dari `items.cost_price` | Perhitungan matematis akurat membaca harga standar barang | **PASS** |
| 3.3 | Penjurnalan Barang Jadi Produksi | Mendebit Akun 1340 dan mengkredit Akun 5200 dinamis | Jurnal double-entry seimbang Rp 25.000.000 (500 unit) | **PASS** |
| 3.4 | Workflow Auto-PR dari MRP | PR terbit berstatus `pending_approval` dan tercatat di ApprovalService | PR masuk antrean approval manajer secara otomatis | **PASS** |
| 3.5 | Skema Tabel Preventive Maintenance | Tabel `machine_maintenance_schedules` terbentuk dengan FK valid | Struktur tabel MySQL terverifikasi lengkap | **PASS** |
| 3.6 | Tata Kelola Jadwal Pemeliharaan | Siklus PM terjadwal -> pengerjaan (mesin maintenance) -> selesai | Status mesin tersinkronisasi otomatis (active <-> maintenance) | **PASS** |

### Siklus 4: Notifikasi Terpadu & Rekonsiliasi
| No | Kasus Uji | Ekspektasi | Hasil Aktual | Status |
|---|---|---|---|---|
| 4.1 | Skema Tabel `notification_reads` | Tabel pelacak status baca per-user terbentuk di database | Relasi foreign key ke user dan notifikasi valid | **PASS** |
| 4.2 | Sinkronisasi Badge & Service | `NotificationService::getUnreadCount()` akurat dan responsif | Nilai badge topbar konsisten dengan Pusat Notifikasi | **PASS** |
| 4.3 | Rekonsiliasi Transaksi Pending | Transaksi pending operasional terjembatani ke notifikasi | 6 antrean pending (mutasi, diklat, hak akhir) terhubung | **PASS** |
| 4.4 | Bebas Duplikasi Parameter PDO | Query pagination `reports/notifications.php` bebas crash | Pagination integer aman tanpa error PDOException | **PASS** |

### Siklus 5: Subsistem Pelaporan & CSV Export
| No | Kasus Uji | Ekspektasi | Hasil Aktual | Status |
|---|---|---|---|---|
| 5.1 | Laporan Siklus Penjualan (Web & CSV) | HTTP 200, tabel faktur tampil, CSV terunduh | Length > 10.000 bytes, bebas error | **PASS** |
| 5.2 | Laporan Siklus Pengadaan (Web & CSV) | HTTP 200, tabel PO tampil, CSV terunduh | Length > 12.000 bytes, `expected_delivery` tampil | **PASS** |
| 5.3 | Laporan Siklus Produksi (Web & CSV) | HTTP 200, rekap biaya HPP tampil, CSV terunduh | Length > 15.000 bytes, aggregasi `cost_type` presisi | **PASS** |
| 5.4 | Laporan Siklus Payroll (Web & CSV) | HTTP 200, rekap gaji tampil, CSV terunduh | Length > 14.000 bytes, kolom valid database tampil | **PASS** |
| 5.5 | Laporan Siklus Persediaan (Web) | HTTP 200, monitoring stok gudang Mayora tampil | Length > 8.000 bytes, saldo stok presisi | **PASS** |
| 5.6 | Keseimbangan Jurnal Umum (GL) | Seluruh voucher akuntansi seimbang (Total Debit = Total Kredit) | 0 voucher tidak seimbang dari 1.121 entri | **PASS** |

---

## 4. VERIFIKASI PENGUJIAN TAMPILAN ANTARMUKA (UI RENDERING)

Pengujian visual dan fungsionalitas UI dilakukan pada halaman-halaman yang mengalami perubahan:

1. **Pusat Notifikasi (`index.php?page=reports/notifications`):**
   - Filter "Semua", "Belum Dibaca", dan "Sudah Dibaca" bekerja secara instan.
   - Filter Kategori (SDM, Produksi, Pengadaan, Penjualan, Keuangan) menampilkan data relevan.
   - Tombol *"✓ Tandai Semua Sudah Dibaca"* memperbarui status visual kartu menjadi abu-abu dan mereset badge topbar menjadi 0.
2. **Modul Kesiapan & Pemeliharaan Mesin (`index.php?page=production/machine_logs`):**
   - Tab Navigation Mayora (Merah-Putih) berpindah mulus antara `📋 Log Kesiapan & Checklist` dan `🛠️ Jadwal Preventive Maintenance`.
   - 4 Kartu KPI menyesuaikan secara dinamis: Total Jadwal, Sedang Dikerjakan, Terjadwal, dan Selesai.
   - Modal Input Jadwal PM dan Modal Selesaikan Pemeliharaan merespons klik dengan dialog terstruktur.
3. **Detail SPK Produksi (`index.php?page=production/order_detail`):**
   - Menampilkan kartu ringkasan HPP hasil produksi barang jadi dengan proporsi standar Mayora (BBL 65%, BTKL 20%, BOP 15%).
4. **Laporan 4 Siklus (`index.php?page=reports/index`):**
   - Seluruh tab (Penjualan, Pengadaan, Produksi, Payroll, Persediaan) merender tabel data interaktif dengan total nilai rupiah di bagian footer.
   - Tombol "Unduh CSV" langsung mengunduh berkas spreadsheet dengan header kolom yang rapi.

---

## 5. KESIMPULAN & REKOMENDASI RELEASE

Berdasarkan hasil pengujian komprehensif di atas:
1. **Zero Critical Defect:** Tidak ada lagi bug kritis pemetaan akun, bug kalkulasi pajak, maupun crash query database.
2. **Zero Historical Corruption:** Histori 1.121 transaksi akuntansi Mayora tetap utuh, valid, dan seimbang.
3. **100% Test Pass Rate:** Seluruh 25 kasus uji otomatis regresi berhasil lulus (*PASS*).

**Rekomendasi:**
Sistem Informasi Akuntansi & Manufaktur PT Mayora Indah Tbk pada branch `dimas` dinyatakan **LULUS UJI KELAYAKAN SISTEM (PRODUCTION-READY)** dan siap dipresentasikan kepada manajemen serta pengguna akhir.
