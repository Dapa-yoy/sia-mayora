<?php
/**
 * Test Otomatisasi Siklus Produksi & Buku Besar PT Mayora Indah Tbk.
 * Menguji seluruh rute yang telah di-redesign sesuai 11 acuan desain di folder design/
 */

$port = 8000;
$baseUrl = "http://127.0.0.1:{$port}";
$cookieFile = __DIR__ . '/test_cookie.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

echo "=================================================================\n";
echo "PENGUJIAN SIKLUS PRODUKSI & BUKU BESAR (PT MAYORA INDAH TBK)\n";
echo "=================================================================\n\n";

// 1. Ambil Token CSRF dari Halaman Login
$ch = curl_init($baseUrl . '/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$token = $matches[1] ?? '';

if (empty($token)) {
    echo "[FAIL] Gagal mengekstrak CSRF token dari halaman login.\n";
    exit(1);
}

// 2. Login sebagai Administrator
$ch = curl_init($baseUrl . '/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $token,
    'username'   => 'admin',
    'password'   => 'admin123',
]));
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$res = curl_exec($ch);
$loginCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($loginCode !== 200) {
    echo "[FAIL] Login gagal dengan HTTP Code: {$loginCode}\n";
    exit(1);
}
echo "[OK] Berhasil login ke sistem sebagai Administrator (HTTP 200).\n\n";

// Ambil ID SPK pertama untuk pengujian halaman detail
require_once __DIR__ . '/../app/config/database.php';
$db = getDbConnection();
$samplePdoId = (int)$db->query("SELECT id FROM production_orders ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;

// 3. Daftar Halaman & Tab Siklus Produksi yang Diuji
$testEndpoints = [
    [
        'url'      => '/index.php?page=dashboard/ppic',
        'title'    => 'Dashboard Operasional Produksi & PPIC',
        'asserts'  => ['Dashboard Operasional Produksi', 'Production Order Berjalan', 'Efisiensi Mesin (OEE)', 'prodTrendsChart'],
    ],
    [
        'url'      => '/index.php?page=production/order_create',
        'title'    => 'Form Pembuatan SPK 2 Kolom',
        'asserts'  => ['Buat Production Order', 'Kebutuhan Bahan Baku (BOM)', 'Estimasi Biaya Produksi'],
    ],
    [
        'url'      => '/index.php?page=production/machine_logs',
        'title'    => 'Verifikasi Kesiapan Mesin Pabrik',
        'asserts'  => ['Verifikasi Kesiapan & Status Mesin Pabrik', 'Mesin Siap Operasi', 'checklist sanitasi'],
    ],
    [
        'url'      => '/index.php?page=production/material_issues&tab=issue',
        'title'    => 'Pengeluaran Bahan Baku (Tab Issue)',
        'asserts'  => ['Pengeluaran & Penerimaan Bahan Baku', 'Material Issue Slip', 'Lot / Batch FEFO'],
    ],
    [
        'url'      => '/index.php?page=production/material_issues&tab=history',
        'title'    => 'Bukti Bon Pengeluaran Bahan (Tab History)',
        'asserts'  => ['Riwayat Dokumen Bukti Pengeluaran Bahan', 'Lihat Rincian'],
    ],
    [
        'url'      => '/index.php?page=production/material_issues&tab=return',
        'title'    => 'Pengembalian Sisa Bahan (Tab Return)',
        'asserts'  => ['Pengembalian Sisa Bahan Baku ke Gudang', 'Material Return'],
    ],
    [
        'url'      => '/index.php?page=production/outputs&tab=input',
        'title'    => 'Form Input Realisasi Produksi (Tab Input)',
        'asserts'  => ['Input Data Realisasi Produksi', 'Realisasi Kuantitas Output', 'Tingkat Efisiensi'],
    ],
    [
        'url'      => '/index.php?page=production/outputs&tab=good',
        'title'    => 'Barang Jadi Lolos Standar (Tab Good)',
        'asserts'  => ['Riwayat Barang Jadi Lulus Standar', 'Lolos Standar'],
    ],
    [
        'url'      => '/index.php?page=production/outputs&tab=scrap',
        'title'    => 'Catatan Scrap & Afkir (Tab Scrap)',
        'asserts'  => ['Catatan Produk Gagal', 'Penyebab & Disposisi'],
    ],
    [
        'url'      => '/index.php?page=production/qc_inspections&tab=pending',
        'title'    => 'Antrean Pengujian Mutu Lab QC (Tab Pending)',
        'asserts'  => ['Quality Control', 'Antrean Inspeksi (Pending)', 'Parameter Uji Lab'],
    ],
    [
        'url'      => '/index.php?page=production/qc_inspections&tab=in_process',
        'title'    => 'In-Process QC Lantai Produksi (Tab In-Process)',
        'asserts'  => ['Quality Control', 'In-Process QC (Lantai Produksi)'],
    ],
    [
        'url'      => '/index.php?page=production/qc_inspections&tab=history',
        'title'    => 'Riwayat & Sertifikasi Rilis Lab QC (Tab History)',
        'asserts'  => ['Riwayat & Sertifikasi Rilis', 'Detail Lab'],
    ],
    [
        'url'      => '/index.php?page=production/hpp_summary',
        'title'    => 'Dashboard HPP & Analisis Biaya 3 Unsur (Mode Rekap)',
        'asserts'  => ['Dashboard Harga Pokok Produksi', 'Komposisi 3 Unsur Biaya Manufaktur', 'Tren Estimasi HPP per Unit'],
    ],
    [
        'url'      => '/index.php?page=production/hpp_summary&id=' . $samplePdoId,
        'title'    => 'Verifikasi Biaya Produksi Detail SPK (Mode Detail)',
        'asserts'  => ['Verifikasi Biaya Produksi', 'Rincian Pemakaian Bahan Baku Langsung', 'Tenaga Kerja Langsung (BTKL)', 'Biaya Overhead Pabrik (BOP)'],
    ],
    [
        'url'      => '/index.php?page=reports/journals&tab=journal',
        'title'    => 'Daftar Jurnal Umum Double-Entry',
        'asserts'  => ['Buku Jurnal Umum', 'Daftar Jurnal Umum (General Journal)', 'BERIMBANG'],
    ],
    [
        'url'      => '/index.php?page=reports/journals&tab=ledger',
        'title'    => 'Buku Besar T-Account Akun Manufaktur',
        'asserts'  => ['Buku Besar Akun (General Ledger T-Account)', 'Lembar Mutasi Buku Besar', 'Saldo Berjalan'],
    ],
    [
        'url'      => '/index.php?page=production/order_detail&id=' . $samplePdoId,
        'title'    => 'Detail SPK Terintegrasi',
        'asserts'  => ['Perintah Produksi', 'Pengeluaran Bahan', 'Input Realisasi', 'HPP & Verifikasi'],
    ],
];

$passCount = 0;
$failCount = 0;

foreach ($testEndpoints as $idx => $test) {
    $fullUrl = $baseUrl . $test['url'];
    $ch = curl_init($fullUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $rawHtml = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $stepNum = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
    $hasErrors = false;
    $missingAsserts = [];

    if ($httpCode !== 200) {
        $hasErrors = true;
        $missingAsserts[] = "HTTP status code: {$httpCode}";
    } else {
        // Cek apakah ada PHP Fatal error atau Uncaught Exception
        if (stripos($rawHtml, 'Fatal error') !== false || stripos($rawHtml, 'Uncaught Exception') !== false || stripos($rawHtml, 'Parse error') !== false) {
            $hasErrors = true;
            $missingAsserts[] = 'Terdapat PHP Fatal/Parse Error pada halaman!';
        }

        // Normalisasi entitas HTML (&amp; -> &, &bull; -> •, dsb.)
        $decodedHtml = html_entity_decode($rawHtml, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Cek asserts konten
        foreach ($test['asserts'] as $str) {
            if (mb_stripos($decodedHtml, $str) === false && mb_stripos($rawHtml, $str) === false) {
                $missingAsserts[] = "String assert tidak ditemukan: '{$str}'";
                $hasErrors = true;
            }
        }
    }

    if (!$hasErrors) {
        $passCount++;
        echo "[PASS] [{$stepNum}] {$test['title']} (HTTP 200 OK)\n";
    } else {
        $failCount++;
        echo "[FAIL] [{$stepNum}] {$test['title']} (HTTP {$httpCode})\n";
        foreach ($missingAsserts as $m) {
            echo "       -> {$m}\n";
        }
    }
}

echo "\n=================================================================\n";
echo "RINGKASAN PENGUJIAN:\n";
echo "Total Pengujian  : " . count($testEndpoints) . "\n";
echo "Berhasil (PASS)  : {$passCount}\n";
echo "Gagal (FAIL)     : {$failCount}\n";
echo "=================================================================\n";

if ($failCount === 0) {
    echo "SELURUH MODUL SIKLUS PRODUKSI DAN BUKU BESAR BERHASIL TERVERIFIKASI SEMPURNA!\n";
    exit(0);
} else {
    echo "ADA PENGUJIAN YANG GAGAL. SILAKAN PERIKSA LOG DI ATAS.\n";
    exit(1);
}
