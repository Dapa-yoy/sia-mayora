# EVALUASI DAMPAK DATA HISTORIS (HISTORICAL DATA IMPACT ANALYSIS)
## Sistem Informasi Akuntansi & Operasional Manufaktur — PT Mayora Indah Tbk.
### Branch: `dimas` | Tanggal Audit Data: 28 November 2026

---

## 1. TUJUAN & PRINSIP DASAR AUDIT HISTORIS

Sesuai instruksi kerja tata kelola data perusahaan (*data governance*) PT Mayora Indah Tbk:
1. **Dilarang keras melakukan DROP TABLE, TRUNCATE, maupun penghapusan basis data.**
2. **Dilarang keras menghapus atau memodifikasi secara destruktif histori transaksi bisnis yang telah tercatat.**
3. **Seluruh perbaikan kode program harus menjamin kompatibilitas ke belakang (*backward compatibility*) terhadap data yang sudah ada.**

Dokumen ini menyajikan evaluasi mendalam mengenai dampak perbaikan bug terhadap data historis, verifikasi keabsahan 1.121 voucher jurnal umum, analisis tabel baru, serta jaminan integritas referensial.

---

## 2. HASIL AUDIT FORENSIK JURNAL UMUM (1.121 VOUCHER)

### 2.1. Audit Pemetaan Akun Piutang Penjualan (BUG-04)
* **Kekhawatiran Awal:** Adanya kekhawatiran bahwa transaksi penjualan lama mendebit Akun ID 8 (`1320 - Persediaan Kemasan`) alih-alih Akun ID 5 (`1200 - Piutang Usaha`).
* **Metode Investigasi:** Menjalankan query audit forensik pada seluruh baris detail jurnal (`journal_entry_lines`):
  ```sql
  SELECT COUNT(*) FROM journal_entry_lines jel
  JOIN journal_entries je ON jel.journal_entry_id = je.id
  WHERE je.ref_type IN ('sales_invoice', 'sales_receipt', 'sales_return')
    AND jel.account_id IN (8, 6);
  ```
* **Temuan Nyata:**
  - Total voucher jurnal di database: **1.121 entri**.
  - Baris jurnal penjualan yang mereferensikan Akun 8 atau 6: **0 (NOL) BARIS**.
  - Seluruh jurnal transaksi penjualan historis terbukti **telah menggunakan Akun ID 5 (`1200 - Piutang Usaha`)**.
* **Kesimpulan & Keputusan:**
  Cacat pada BUG-04 murni berada pada lapisan kode formulir baru (`invoice_create.php`, `receipt_create.php`, `returns.php`), di mana developer sebelumnya mengetikkan angka hardcoded `8`. Data historis awal (yang dimasukkan melalui database seeder profesional) menggunakan pemetaan akun yang benar.
  **Keputusan Tata Kelola:** **TIDAK DIPERLUKAN UPDATE / KOREKSI DATA PADA JURNAL HISTORIS**, sehingga integritas jejak audit (*audit trail*) dan buku besar tetap murni tanpa manipulasi langsung ke basis data.

---

### 2.2. Audit Keseimbangan Double-Entry (Debit vs Credit)
* **Kriteria:** Total debit harus tepat sama dengan total kredit pada setiap nomor entri jurnal umum (`ABS(total_debit - total_credit) <= 0.01`).
* **Hasil Pengujian SQL:**
  ```sql
  SELECT je.id, je.entry_number, SUM(jel.debit) as d, SUM(jel.credit) as c 
  FROM journal_entries je 
  JOIN journal_entry_lines jel ON je.id = jel.journal_entry_id 
  GROUP BY je.id, je.entry_number 
  HAVING ABS(d - c) > 0.01;
  ```
  *Hasil:* **0 Baris Ditemukan (100% Balanced).**
* **Dampak Perbaikan BUG-07 (HPP SPK):**
  Perbaikan HPP pada modul produksi menghasilkan jurnal barang jadi baru yang seimbang:
  - Debit: `1340 - Persediaan Barang Jadi` (Nilai HPP Standar)
  - Kredit: `5200 - Biaya Bahan Baku Terpakai` (Nilai HPP Standar)
  Tidak ada selisih ataupun jurnal gantung (*unposted suspense account*).

---

## 3. PERUBAHAN SKEMA BASIS DATA (NON-DESTRUCTIVE SCHEMA EXPANSION)

Seluruh modifikasi skema basis data dilakukan secara aditif tanpa mengubah struktur kolom tabel yang sudah ada (*zero regression to existing tables*):

### 3.1. Tabel Baru: `notification_reads`
* **Tujuan:** Menyelesaikan BUG-01 agar penandaan status baca (*read status*) per-user tidak mengotori tabel utama `notifications` atau menimpa status pengguna lain.
* **Struktur:**
  ```sql
  CREATE TABLE IF NOT EXISTS notification_reads (
      id INT AUTO_INCREMENT PRIMARY KEY,
      notification_id INT NOT NULL,
      user_id INT NOT NULL,
      read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_notif_user (notification_id, user_id),
      CONSTRAINT fk_nr_notif FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
      CONSTRAINT fk_nr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
  ```
* **Dampak Data:** Zero impact pada tabel `notifications` maupun `users`. Data lama di tabel `notifications` tetap utuh.

---

### 3.2. Tabel Baru: `machine_maintenance_schedules`
* **Tujuan:** Menyelesaikan BUG-09 untuk menyediakan struktur data jadwal perawatan preventif mesin pabrik Mayora.
* **Struktur:**
  ```sql
  CREATE TABLE IF NOT EXISTS machine_maintenance_schedules (
      id INT AUTO_INCREMENT PRIMARY KEY,
      machine_id INT NOT NULL,
      schedule_code VARCHAR(50) NOT NULL UNIQUE,
      maintenance_type ENUM('preventive', 'corrective', 'overhaul', 'calibration') NOT NULL DEFAULT 'preventive',
      scheduled_date DATE NOT NULL,
      completion_date DATE NULL,
      technician_name VARCHAR(100) NOT NULL,
      scope_of_work TEXT NOT NULL,
      status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
      cost_estimate DECIMAL(15,2) NOT NULL DEFAULT 0.00,
      notes TEXT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      created_by INT NULL,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      updated_by INT NULL,
      CONSTRAINT fk_maint_machine FOREIGN KEY (machine_id) REFERENCES machines(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
  ```
* **Dampak Data:** Tabel `machines` tetap utuh (18 unit mesin operasional Mayora tetap aktif). Kolom `machines.status` hanya disinkronkan menjadi `maintenance` saat pemeliharaan mesin dimulai, dan dipulihkan kembali ke `active` saat selesai.

---

## 4. ANALISIS KOMPATIBILITAS KE BELAKANG (BACKWARD COMPATIBILITY)

| Siklus / Entitas Bisnis | Kondisi Data Sebelum Perbaikan | Dampak Setelah Perbaikan Kode | Kompatibilitas |
|---|---|---|---|
| **Faktur & Piutang Penjualan** | 424 faktur tercatat di database dengan saldo piutang normal | Faktur baru menggunakan akun 1200 via `JournalService`. Faktur lama tetap valid dan dapat dilunasi. | **100% Kompatibel** |
| **Kuitansi & Kas Masuk** | Riwayat penerimaan kas lama tetap terikat ke faktur terkait | Pelunasan baru mengkredit akun 1200 dinamis. Buku besar piutang sinkron. | **100% Kompatibel** |
| **Penggajian (Payroll Periods)** | Periode penggajian lama (`PAY-202610`, `PAY-202611`) tersimpan rapi | Periode yang berstatus `approved` tidak tersentuh. Periode baru/recalculated menghitung PPh 21 berbasis PTKP. | **100% Kompatibel** |
| **Perintah Produksi (SPK)** | 28 SPK historis dengan catatan biaya operasional | SPK baru menghitung proporsi standar Mayora (BBL 65%, BTKL 20%, BOP 15%). Laporan produksi membaca kedua data dengan aman. | **100% Kompatibel** |
| **MRP & Pengadaan (PR)** | Kebutuhan material masa lalu tetap tercatat | Auto-PR berikutnya terbit berstatus `pending_approval` dan langsung masuk antrean otorisasi manajer. | **100% Kompatibel** |

---

## 5. KESIMPULAN & JAMINAN KEAMANAN DATA

1. **Integritas Historis Murni:** Tidak ada transaksi, jurnal, pesanan penjualan, penerimaan barang, atau slip gaji lama yang hilang, terhapus, maupun berubah nilainya.
2. **Zero Destructive Migration:** Tidak ada operasi database yang bersifat merusak.
3. **Data Governance Compliant:** Seluruh langkah perbaikan memenuhi standar audit teknologi informasi dan pengendalian internal akuntansi (Internal Controls over Financial Reporting).
