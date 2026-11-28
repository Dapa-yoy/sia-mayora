# CHECKLIST PENGUJIAN REGRESI SISTEM (REGRESSION TESTING CHECKLIST)
## Sistem Informasi Akuntansi & Operasional Manufaktur — PT Mayora Indah Tbk.
### Branch: `dimas` | Tanggal Audit: 28 November 2026

---

## 1. PETUNJUK PENGGUNAAN CHECKLIST

Checklist pengujian regresi ini disusun sebagai panduan kendali mutu (*quality assurance*) komprehensif bagi tim QA, Developer, dan Tim Bisnis PT Mayora Indah Tbk. Seluruh skenario pengujian pada checklist ini telah dieksekusi dan diverifikasi pada branch `dimas` pasca-perbaikan 9 kelompok bug sistem.

---

## 2. MATRIKS CHECKLIST PENGUJIAN REGRESI

### SIKLUS 1: PENERIMAAN & PENJUALAN (SALES & AR)

| ID Uji | Sub-Modul | Rute / Halaman | Prasyarat | Langkah Pengujian | Expected Outcome | Actual Outcome | Status | Sign-Off |
|---|---|---|---|---|---|---|---|---|
| **REG-SAL-01** | Faktur Penjualan | `index.php?page=receiving_sales/invoice_create` | Surat Jalan (DO) berstatus `delivered` | 1. Buka form Buat Faktur.<br>2. Pilih DO terkait.<br>3. Submit faktur. | Jurnal terbit mendebit Akun 1200 (Piutang Usaha) via `JournalService::requireAccountIdByCode('1200')`. | Jurnal mendebit Akun 1200 (ID 5) secara dinamis. Bebas akun 8. | **PASS** | QA-Lead |
| **REG-SAL-02** | Kuitansi Pelanggan | `index.php?page=receiving_sales/receipt_create` | Faktur Penjualan berstatus `unpaid` | 1. Buka form Penerimaan Kas.<br>2. Input nominal pelunasan.<br>3. Simpan kuitansi. | Jurnal pelunasan mengkredit Akun 1200 (Piutang Usaha) dinamis. | Jurnal mengkredit Akun 1200 (ID 5) dinamis. Saldo piutang berkurang. | **PASS** | QA-Lead |
| **REG-SAL-03** | Retur Penjualan | `index.php?page=receiving_sales/returns` | Faktur berstatus `paid` atau `partially_paid` | 1. Ajukan nota retur penjualan barang rusak.<br>2. Setujui retur. | Jurnal mendebit Akun 4200 (Retur) dan mengkredit Akun 1200 dinamis. | Jurnal kredit ke Akun 1200 dinamis tanpa error. | **PASS** | QA-Lead |
| **REG-SAL-04** | Kartu Piutang | `index.php?page=receiving_sales/receivables` | Data transaksi pelanggan tersedia | 1. Buka monitoring piutang.<br>2. Filter berdasarkan jatuh tempo. | Saldo piutang per pelanggan akurat dan sinkron dengan Buku Besar. | Data piutang konsisten dengan kartu saldo. | **PASS** | QA-Lead |

---

### SIKLUS 2: PENGADAAN & PENGELUARAN (PROCUREMENT & AP)

| ID Uji | Sub-Modul | Rute / Halaman | Prasyarat | Langkah Pengujian | Expected Outcome | Actual Outcome | Status | Sign-Off |
|---|---|---|---|---|---|---|---|---|
| **REG-PRC-01** | Permintaan Pembelian | `index.php?page=expenditure_procurement/pr_create` | Login role Purchasing / PPIC | 1. Buat PR material kemasan.<br>2. Submit dokumen. | PR tersimpan berstatus `pending_approval` dan ternotifikasi ke Manajer. | PR terbit dan masuk antrean persetujuan manajer. | **PASS** | QA-Lead |
| **REG-PRC-02** | Otorisasi PR | `index.php?page=expenditure_procurement/pr_detail&id=X` | Login role Manager | 1. Buka rincian PR `pending_approval`.<br>2. Klik tombol "Setujui PR". | Status PR berubah menjadi `approved`, notifikasi approval terselesaikan. | Status PR `approved`, siap diterbitkan PO. | **PASS** | QA-Lead |
| **REG-PRC-03** | Penerimaan Barang (GR) | `index.php?page=expenditure_procurement/gr_create` | PO berstatus `approved` | 1. Input GR barang datang di gudang.<br>2. Simpan penerimaan. | Stok fisik bertambah, jurnal penerimaan persediaan terbit seimbang. | Mutasi stok bertambah, jurnal persediaan seimbang. | **PASS** | QA-Lead |
| **REG-PRC-04** | Pelunasan Pemasok | `index.php?page=expenditure_procurement/payment_create` | Tagihan vendor berstatus `unpaid` | 1. Bayar faktur vendor via Bank Mandiri (1130).<br>2. Submit pelunasan. | Jurnal mendebit Utang Usaha (2100) dan mengkredit Bank Mandiri (1130) dinamis. | Akun 1130 terkredit secara dinamis via `JournalService`. | **PASS** | QA-Lead |

---

### SIKLUS 3: PRODUKSI & MANUFAKTUR (PPIC & PRODUCTION)

| ID Uji | Sub-Modul | Rute / Halaman | Prasyarat | Langkah Pengujian | Expected Outcome | Actual Outcome | Status | Sign-Off |
|---|---|---|---|---|---|---|---|---|
| **REG-PRD-01** | Kalkulasi MRP ke PR | `index.php?page=production/mrp` | Kebutuhan bahan baku terdeteksi kurang | 1. Jalankan kalkulasi MRP.<br>2. Klik "Generate PR Otomatis". | PR baru terbit berstatus `pending_approval` dan terdaftar di `ApprovalService`. | Status PR langsung `pending_approval` dan manajer dapat menyetujuinya. | **PASS** | QA-Lead |
| **REG-PRD-02** | Realisasi SPK & HPP | `index.php?page=production/order_detail&id=X` | SPK berstatus `in_progress` | 1. Input kuantitas output barang jadi.<br>2. Klik "Selesaikan Produksi". | HPP dihitung dinamis (BBL 65%, BTKL 20%, BOP 15%) dari `items.cost_price`. | Jurnal barang jadi mendebit Akun 1340 & mengkredit Akun 5200 dinamis. | **PASS** | QA-Lead |
| **REG-PRD-03** | Kesiapan Mesin | `index.php?page=production/machine_logs&tab=logs` | Master mesin aktif | 1. Buka tab Log Kesiapan Mesin.<br>2. Input log durasi dan operator. | Log operasional mesin tersimpan, checklist sanitasi & suhu tercatat. | Halaman merender HTTP 200, log baru tampil pada tabel riwayat. | **PASS** | QA-Lead |
| **REG-PRD-04** | Preventive Maintenance | `index.php?page=production/machine_logs&tab=maintenance` | Master mesin tersedia | 1. Klik "+ Buat Jadwal PM".<br>2. Pilih mesin & tanggal rencana.<br>3. Mulai pengerjaan. | Status mesin berubah ke `maintenance`. Setelah diselesaikan, status mesin kembali `active`. | Siklus jadwal PM dan sinkronisasi status mesin berfungsi 100%. | **PASS** | QA-Lead |

---

### SIKLUS 4: SDM & PENGGAJIAN (HR & PAYROLL)

| ID Uji | Sub-Modul | Rute / Halaman | Prasyarat | Langkah Pengujian | Expected Outcome | Actual Outcome | Status | Sign-Off |
|---|---|---|---|---|---|---|---|---|
| **REG-HR-01** | Perhitungan Gaji & PTKP | `index.php?page=hr_payroll/payroll` | Periode payroll berstatus `draft` / `review` | 1. Klik "Hitung Ulang (Recalculate)".<br>2. Periksa rincian potongan PPh 21. | PPh 21 memperhitungkan PTKP PMK 101/2016 (TK/0 s/d K/3) dan tarif progresif UU HPP. | Pajak karyawan K/3 terbukti lebih rendah dibanding TK/0. Tunjangan tetap terbaca. | **PASS** | QA-Lead |
| **REG-HR-02** | Otorisasi Payroll Finance | `index.php?page=hr_payroll/approvals` | Periode payroll berstatus `submitted` | 1. Login role Finance.<br>2. Setujui pencairan gaji periode payroll. | Jurnal mendebit Beban Gaji dan mengkredit Akun 1130 (Bank Payroll). | Akun 1130 terkredit dinamis. Saldo persediaan pabrik tidak terpotong. | **PASS** | QA-Lead |
| **REG-HR-03** | Rekonsiliasi Transaksi HR | `index.php?page=reports/notifications` | Terdapat usulan mutasi/diklat pending | 1. Login role Manager.<br>2. Periksa daftar notifikasi. | Antrean pending HR muncul di notifikasi dan berkurang saat transaksi disetujui. | Notifikasi terhubung dan auto-resolved saat approval manajer dieksekusi. | **PASS** | QA-Lead |

---

### SIKLUS 5: PELAPORAN EKSEKUTIF & AKUNTANSI (REPORTS & GL)

| ID Uji | Sub-Modul | Rute / Halaman | Prasyarat | Langkah Pengujian | Expected Outcome | Actual Outcome | Status | Sign-Off |
|---|---|---|---|---|---|---|---|---|
| **REG-REP-01** | Laporan Penjualan | `index.php?page=reports/index&tab=penjualan` | Transaksi penjualan ada di periode | 1. Buka tab Penjualan.<br>2. Klik "Unduh CSV". | Halaman tampil HTTP 200, tabel rekap faktur muncul, CSV terunduh sempurna. | Render 100% OK, CSV terunduh tanpa pesan error. | **PASS** | QA-Lead |
| **REG-REP-02** | Laporan Pengadaan | `index.php?page=reports/index&tab=pengadaan` | Transaksi PO ada di periode | 1. Buka tab Pengadaan.<br>2. Periksa kolom tgl kirim janji. | Menampilkan kolom `expected_delivery` tanpa PHP Warning array key. | Kolom tampil presisi, CSV terunduh rapi. | **PASS** | QA-Lead |
| **REG-REP-03** | Laporan Produksi | `index.php?page=reports/index&tab=produksi` | Data SPK & biaya produksi tersedia | 1. Buka tab Produksi.<br>2. Klik "Unduh CSV". | Halaman HTTP 200 (Fix BUG-02), aggregasi biaya HPP tampil akurat. | Bebas error HTTP 500, data biaya terurai per komponen. | **PASS** | QA-Lead |
| **REG-REP-04** | Laporan Payroll | `index.php?page=reports/index&tab=payroll` | Data payroll records tersedia | 1. Buka tab Payroll.<br>2. Klik "Unduh CSV". | Halaman HTTP 200 (Fix BUG-03), rekap gaji karyawan tampil presisi. | Bebas error HTTP 500, seluruh kolom gaji valid. | **PASS** | QA-Lead |
| **REG-REP-05** | Keseimbangan Buku Besar | `index.php?page=reports/journals` | 1.121 voucher jurnal di database | 1. Jalankan audit double-entry.<br>2. Cek selisih debit-kredit. | Total Debit = Total Kredit pada seluruh voucher jurnal akuntansi. | Seluruh 1.121 entri seimbang (0 voucher timpang). | **PASS** | QA-Lead |

---

## 3. PENGUJIAN BATASAN & PENANGANAN KESALAHAN (EDGE CASES)

| Skenario Uji | Tindakan Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| **Akun GL Tidak Ada** | Panggilan `requireAccountIdByCode('99999')` | Sistem melempar exception deskriptif dan membatalkan transaksi (`rollback`) | **PASS** |
| **Tanda Baca Notifikasi** | Transaksi dengan karakter khusus pada nama karyawan/produk | Disanitasi dengan aman oleh `e()` dan PDO prepared statements | **PASS** |
| **Preventive Maintenance Mesin** | Input estimasi biaya bernilai negatif atau 0 | Form menangani nilai minimal 0 (`min="0"`) tanpa error database | **PASS** |
| **PTKP Karyawan Tidak Dikenal** | Karyawan dengan kode PTKP kosong atau asing | Fallback aman ke tarif default `TK/0` (Rp 54.000.000/tahun) | **PASS** |
| **Penandaan Notifikasi Ganda** | Menandai 'Sudah Dibaca' berulang kali pada notifikasi yang sama | Klausa `UNIQUE KEY` pada `notification_reads` mencegah duplikasi data | **PASS** |

---

## 4. PERNYATAAN PERSETUJUAN QA (SIGN-OFF)

* **Tanggal Pelaksanaan:** 28 November 2026
* **Status Keseluruhan:** **100% PASSED (READY FOR STAGING / PRODUCTION)**
* **Rekomendasi Rilis:** Seluruh checklist pengujian regresi telah berhasil diverifikasi dan disetujui untuk branch `dimas` PT Mayora Indah Tbk.
