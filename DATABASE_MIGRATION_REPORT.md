# LAPORAN MIGRASI BASIS DATA
### Sistem Informasi Akuntansi (SIA) PT Mayora Indah Tbk

**Tanggal:** 29 November 2026  
**Basis Data Sumber:** MariaDB 10.4.32 (Localhost XAMPP Port 3306)  
**Basis Data Sasaran:** MySQL / MariaDB InfinityFree Hosting  
**Nama Database Sumber:** `projek_sia`

---

## 1. Ringkasan Eksekutif Migrasi

Migrasi basis data dilakukan untuk memindahkan skema lengkap dan seluruh data historis dari database lokal ke server database cloud InfinityFree tanpa kehilangan data transaksi, tanpa mengubah integritas double-entry akuntansi, dan tanpa melanggar batasan hak akses (*privilege restrictions*) pada shared hosting.

---

## 2. Inventarisasi Skema & Data Basis Data

Basis data memuat total **90 tabel basis (*base tables*)** dan **3 views**, yang dikelompokkan dalam 4 siklus operasional bisnis dan master data:

### A. Tabel Siklus Pendapatan & Penjualan (Revenue & Sales)
- `customers`, `customer_orders`, `customer_order_items`, `sales_orders`, `sales_order_items`
- `delivery_orders`, `delivery_order_items`, `delivery_proofs`
- `sales_invoices`, `sales_invoice_items`, `customer_receipts`, `customer_receipt_allocations`
- `customer_returns`, `customer_return_items`, `credit_notes`, `credit_overrides`
- `collection_reminders`

### B. Tabel Siklus Pengeluaran & Pengadaan (Expenditure & Procurement)
- `suppliers`, `purchase_requisitions`, `purchase_requisition_items`
- `purchase_orders`, `purchase_order_items`
- `goods_receipts`, `goods_receipt_items`, `three_way_matches`
- `supplier_invoices`, `ap_vouchers`, `payment_requests`, `supplier_payments`, `supplier_payment_allocations`
- `supplier_returns`, `supplier_return_items`, `debit_memos`

### C. Tabel Siklus Konversi & Manufaktur (Conversion & Production)
- `boms`, `bom_items`, `production_schedules`, `production_orders`
- `material_requisitions`, `material_requisition_items`, `material_issues`, `material_issue_items`
- `material_returns`, `material_return_items`
- `machines`, `machine_logs`, `machine_maintenance_schedules`
- `qc_inspections`, `quality_standards`, `production_outputs`, `product_batches`
- `scrap_records`, `job_time_tickets`, `move_tickets`, `production_materials`, `production_costs`

### D. Tabel Siklus SDM & Penggajian (HR & Payroll)
- `departments`, `positions`, `employees`
- `attendance_records`, `leave_overtime_requests`
- `payroll_periods`, `payroll_components`, `payroll_records`, `payroll_record_components`, `payroll_approvals`, `payslips`
- `employee_trainings`, `employee_mutations`, `employee_terminations`, `employee_change_requests`
- Views: `v_mutasi_promosi`, `v_pelatihan`, `v_pemberhentian`

### E. Tabel Akuntansi, Persediaan, & Master Sistem
- `accounts`, `account_mappings`, `journal_entries`, `journal_entry_lines`
- `budgets`, `budget_lines`
- `warehouses`, `items`, `item_categories`, `units`, `stock_balances`, `stock_movements`
- `users`, `roles`, `approvals`, `audit_logs`, `notifications`, `notification_reads`, `csrf_tokens`

---

## 3. Penyesuaian Kompatibilitas untuk InfinityFree

Pada server shared hosting gratis seperti InfinityFree:
1. **Peniadaan `CREATE DATABASE` dan `USE`:**
   Nama database di InfinityFree dibuat melalui vPanel dengan awalan ID akun (contoh: `if0_38123456_sia_testing`). Perintah `CREATE DATABASE` dihapus dari SQL dump karena akun hosting tidak memiliki hak akses administratif root.
2. **Pembersihan Klausa `DEFINER`:**
   Pada views (`v_mutasi_promosi`, `v_pelatihan`, `v_pemberhentian`), klausa default `DEFINER=`root`@`localhost`` dihapus dan digantikan dengan `SQL SECURITY INVOKER`. Hal ini mencegah galat `#1227 - Access denied; you need SUPER privilege`.
3. **Karakter Set UTF-8:**
   Seluruh data diekspor menggunakan `utf8mb4` dengan enkapsulasi quote PDO standar untuk mencegah korupsi karakter pada teks Bahasa Indonesia dan format tanggal.
4. **Nonaktifkan Foreign Key Selama Impor:**
   SQL dump diawali dengan `SET FOREIGN_KEY_CHECKS=0;` dan diakhiri dengan `SET FOREIGN_KEY_CHECKS=1;` agar tabel dengan dependensi sirkular dapat diimpor tanpa urutan khusus.

---

## 4. Validasi Hasil Ekspor & Integritas Data

- **Ukuran Berkas:** 1.85 MB (jauh di bawah batas unggah phpMyAdmin InfinityFree yaitu 10 MB).
- **Jumlah Baris Data Historis:**
  - Akun Bagan Rekening (COA): 55 akun master akuntansi.
  - Entri Jurnal Akuntansi: 1.124 entri dengan saldo debit dan kredit seimbang (0 selisih).
  - Data Karyawan: 43 record karyawan lengkap dengan status PTKP.
  - Data Penerimaan Barang (GR): 136 record dengan status lengkap (draft, inspecting, accepted, partially_accepted, rejected, cancelled).
  - SPK Produksi: 157 order produksi terdata.
- **Ketersediaan Berkas:**
  - `database/infinityfree_dump.sql`
  - `database/dump_testing.sql` (testing environment)
  - `database/dump_final.sql` (baseline demo environment)
  - `database/export_infinityfree_dump.php` (generator ekspor otomatis)
