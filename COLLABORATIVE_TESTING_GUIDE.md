# PANDUAN PENGUJIAN KOLABORATIF (COLLABORATIVE TESTING)
### Sistem Informasi Akuntansi (SIA) PT Mayora Indah Tbk

Panduan ini disusun untuk seluruh anggota kelompok proyek agar dapat melakukan audit, pengujian transaksi mandiri, dan validasi integrasi antar-siklus secara serentak pada website online yang telah dideploy di InfinityFree.

---

## 1. Akses Pengujian & Kredensial Akun

Setiap anggota kelompok dapat membuka URL website pengujian secara bersamaan dari perangkat dan jaringan masing-masing (tanpa perlu laptop penyedia menyala):

- **Kata Sandi Seluruh Akun Demo:** **`password`**

| Nama Anggota / PIC | Siklus yang Diuji | Username | Peran Utama dalam Sistem |
|---|---|---|---|
| **PIC Administrator** | Master Data, User & Audit | `admin` | Memantau seluruh aktivitas sistem & log audit |
| **PIC Pengadaan** | Siklus Pengeluaran | `purchasing` | Mengajukan PR, membuat PO ke vendor |
| **PIC Gudang** | Siklus Persediaan & Logistik | `gudang` | Mencatat Penerimaan Barang (GR) & Surat Jalan (DO) |
| **PIC Mutu (QC)** | Pengendalian Kualitas | `qc` | Melakukan Uji QC Bahan Masuk & In-Process Lini |
| **PIC Produksi** | Siklus Konversi | `ppic` | Menjadwalkan SPK, mengeluarkan bahan, input output |
| **PIC Penjualan** | Siklus Pendapatan | `penjualan` | Menginput pesanan pelanggan (SO) & menagih piutang |
| **PIC Keuangan** | Keuangan & Akuntansi | `finance` | Memverifikasi 3-Way Matching, kas/bank, jurnal |
| **PIC SDM** | Siklus SDM & Payroll | `hr` | Mengelola data pegawai, presensi, hitung PPh 21 |
| **PIC Manajer** | Pengawasan & Otorisasi | `manager` | Menyetujui PR, PO, Payroll, Mutasi, dan Cuti |

---

## 2. Skenario Pengujian Lintas Siklus (End-to-End Simulation)

Anggota kelompok disarankan menjalankan alur pengujian terpadu berikut secara berurutan:

```
[1. Purchasing] Buat PO Bahan Baku
       │
       ▼
[2. Gudang] Catat Penerimaan Barang (GR)
       │
       ▼
[3. QC Lab] Lakukan "Uji & Keputusan QC" pada Detail GR
       │ (Stok bertambah otomatis hanya untuk kuantitas lolos)
       ▼
[4. Finance] Buat Tagihan Pemasok (3-Way Matching)
       │
       ▼
[5. PPIC] Jadwalkan SPK Produksi & Keluarkan Bahan Baku
       │
       ▼
[6. QC Pabrik] Catat Hasil In-Process QC pada Lini Berjalan
       │
       ▼
[7. PPIC] Selesaikan SPK & Catat Output Barang Jadi ke Gudang
       │
       ▼
[8. Sales] Input Sales Order & Kirim Barang Jadi ke Pelanggan
       │
       ▼
[9. Finance] Terbitkan Faktur Penjualan & Catat Kwitansi Pelunasan
```

---

## 3. Aturan Data Pengujian & Pencegahan Konflik

1. **Gunakan Kode Transaksi Unik / Pengenal Diri:**
   - Saat membuat PO, SO, atau SPK baru, tambahkan inisial Anda pada kolom catatan (*notes*) atau referensi. Contoh: `PO Bahan Biskuit Roma (Test by Dimas)`.
2. **Uji Validasi Form:**
   - Coba masukkan data yang tidak valid (misal kuantitas 0 atau tanggal lampau) untuk memastikan validasi server bekerja dengan baik.
3. **Pencatatan Temuan Bug:**
   - Jika menemukan kendala tampilan, kesalahan kalkulasi, atau galat sistem, catat:
     - URL halaman saat error terjadi.
     - Role pengguna yang sedang aktif.
     - Tindakan yang dilakukan sebelum error.
     - Tangkapan layar (*screenshot*) pesan galat.
4. **Isolasi Database Testing:**
   - Database yang digunakan saat ini adalah **Database Testing**, sehingga seluruh anggota bebas melakukan eksperimen tanpa khawatir merusak database master final.
