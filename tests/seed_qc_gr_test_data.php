<?php
/**
 * Seed realistic In-Process QC records and GR status records for testing & verification
 * Adheres strictly to data integrity (no truncate/drop).
 */

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/helpers.php';
require_once __DIR__ . '/../app/services/inventory_service.php';

$db = getDbConnection();

echo "Starting seeding test data for QC & GR...\n";

// 1. Seed In-Process QC records for SPKs 149, 155, 157
$inProcessQCs = [
    [
        'pdo_id' => 149,
        'date' => '2026-11-22',
        'params' => 'Suhu Oven Lini 2: 215°C, Kadar Air Adonan Biskuit: 2.8% (Standar <3.0%), Ketebalan Keping: 4.1mm',
        'result' => 'pass',
        'findings' => 'Proses pembakaran biskuit stabil, tekstur renyah merata, tidak ada gosong.',
        'notes' => 'Lini berjalan normal, lanjutkan pemrosesan batch.',
    ],
    [
        'pdo_id' => 149,
        'date' => '2026-11-23',
        'params' => 'Organoleptik: Aroma kelapa gurih alami, Kerapatan Seal Kemasan Sachet: 100% vakum',
        'result' => 'pass',
        'findings' => 'Kadar air akhir 2.3%, seal kedap udara tanpa kebocoran.',
        'notes' => 'Kualitas batch tahap akhir siap rilis kemasan sekunder.',
    ],
    [
        'pdo_id' => 155,
        'date' => '2026-11-29',
        'params' => 'Kadar Air Adonan: 3.4% (Toleransi <3.0%), Warna Permukaan: Agak pucat zona 3',
        'result' => 'conditional',
        'findings' => 'Suhu pemanggangan zona 3 turun 8 derajat dari set point mesin.',
        'notes' => 'Diinstruksikan kalibrasi burner dan evaluasi batch keping 15 menit lagi.',
    ],
    [
        'pdo_id' => 157,
        'date' => '2026-11-29',
        'params' => 'Brix Sirup Gula: 82%, Kadar Gula Reduksi: 14.2%, Viskositas Sirup: Standar Mayora QA',
        'result' => 'pass',
        'findings' => 'Aroma kopi robusta kuat, tidak ada kristalisasi butiran gula.',
        'notes' => 'Lini pencetakan dan pendinginan permen berjalan optimal.',
    ],
];

foreach ($inProcessQCs as $qc) {
    // Check if inspection already exists
    $stmt = $db->prepare("SELECT id FROM qc_inspections WHERE ref_type = 'production' AND ref_id = :pdo_id AND parameters = :params");
    $stmt->execute([':pdo_id' => $qc['pdo_id'], ':params' => $qc['params']]);
    if (!$stmt->fetch()) {
        $num = generateDocNumber('QC-IP', 'qc_inspections', 'inspection_number');
        $insert = $db->prepare("
            INSERT INTO qc_inspections 
            (inspection_number, ref_type, ref_id, inspection_date, inspector_id, parameters, result, findings, notes, created_by, created_at)
            VALUES 
            (:num, 'production', :pdo_id, :idate, 5, :params, :res, :find, :notes, 1, NOW())
        ");
        $insert->execute([
            ':num'    => $num,
            ':pdo_id' => $qc['pdo_id'],
            ':idate'  => $qc['date'],
            ':params' => $qc['params'],
            ':res'    => $qc['result'],
            ':find'   => $qc['findings'],
            ':notes'  => $qc['notes'],
        ]);
        echo "  [OK] Seeded In-Process QC: {$num} for SPK {$qc['pdo_id']} ({$qc['result']})\n";
    }
}

// 2. Seed GR Records with various statuses:
// A. Accepted GR from PO 130 (PT Salim Ivomas Pratama Tbk - Lesitin Kedelai)
// Check if PO 130 already has GR
$stmtGr130 = $db->prepare("SELECT id FROM goods_receipts WHERE purchase_order_id = 130");
$stmtGr130->execute();
$existingGr130 = $stmtGr130->fetch();

if (!$existingGr130) {
    $db->beginTransaction();
    $grNum130 = generateDocNumber('GR', 'goods_receipts', 'gr_number');
    $db->prepare("
        INSERT INTO goods_receipts (gr_number, purchase_order_id, supplier_id, warehouse_id, receipt_date, do_supplier, notes, status, created_at, created_by)
        VALUES (:num, 130, 15, 1, '2026-11-28', 'SJ-SIP-9921', 'Pengiriman bahan baku Lesitin Kedelai dari PT Salim Ivomas Pratama', 'accepted', NOW(), 1)
    ")->execute([':num' => $grNum130]);
    $grId130 = $db->lastInsertId();

    // PO item 130 (item 42: qty 790, price 45000)
    $db->prepare("
        INSERT INTO goods_receipt_items (goods_receipt_id, purchase_order_item_id, item_id, qty_received, qty_accepted, qty_rejected, notes)
        VALUES (:grid, 130, 42, 790.00, 790.00, 0.00, 'Lolos uji lab Mayora QA')
    ")->execute([':grid' => $grId130]);

    // Update PO 130
    $db->prepare("UPDATE purchase_order_items SET qty_received = 790.00 WHERE id = 130")->execute();
    $db->prepare("UPDATE purchase_orders SET status = 'received' WHERE id = 130")->execute();

    // Add inventory stock
    InventoryService::addStock(42, 1, 790.00, 'goods_receipt', $grId130, $grNum130, 'Penerimaan Lesitin Kedelai lolos QC', 1, $db);

    // QC inspection record
    $qcNum130 = generateDocNumber('QC-IN', 'qc_inspections', 'inspection_number');
    $db->prepare("
        INSERT INTO qc_inspections (inspection_number, ref_type, ref_id, inspection_date, inspector_id, parameters, result, findings, notes, created_by, created_at)
        VALUES (:num, 'goods_receipt', :grid, '2026-11-28', 5, 'Kadar air <1.0%, Viskositas pasta normal, Acid value <30 mg KOH/g', 'pass', 'Memenuhi standar sertifikat halal dan CoA produsen', 'Lolos QC, stok ditambahkan ke gudang', 1, NOW())
    ")->execute([':num' => $qcNum130, ':grid' => $grId130]);

    $db->commit();
    echo "  [OK] Seeded Accepted un-invoiced GR: {$grNum130} (ID: {$grId130}) from PO 130\n";
}

// B. Partially Accepted GR from PO 128 (PT Bogasari Flour Mills - Karton Beng-Beng)
$stmtGr128 = $db->prepare("SELECT id FROM goods_receipts WHERE purchase_order_id = 128");
$stmtGr128->execute();
$existingGr128 = $stmtGr128->fetch();

if (!$existingGr128) {
    $db->beginTransaction();
    $grNum128 = generateDocNumber('GR', 'goods_receipts', 'gr_number');
    $db->prepare("
        INSERT INTO goods_receipts (gr_number, purchase_order_id, supplier_id, warehouse_id, receipt_date, do_supplier, notes, status, created_at, created_by)
        VALUES (:num, 128, 1, 4, '2026-11-28', 'SJ-BFM-8841', 'Penerimaan master karton Beng-Beng, sebagian kemasan lembab/rusak akibat cuaca', 'partially_accepted', NOW(), 1)
    ")->execute([':num' => $grNum128]);
    $grId128 = $db->lastInsertId();

    // PO item 128 (item 60: qty 680, price 5200) -> 500 accepted, 180 rejected
    $db->prepare("
        INSERT INTO goods_receipt_items (goods_receipt_id, purchase_order_item_id, item_id, qty_received, qty_accepted, qty_rejected, notes)
        VALUES (:grid, 128, 60, 680.00, 500.00, 180.00, '500 karton utuh diterima, 180 karton basah ditolak untuk retur')
    ")->execute([':grid' => $grId128]);

    // Update PO 128
    $db->prepare("UPDATE purchase_order_items SET qty_received = 500.00 WHERE id = 128")->execute();
    $db->prepare("UPDATE purchase_orders SET status = 'partially_received' WHERE id = 128")->execute();

    // Add inventory stock for accepted ONLY (500)
    InventoryService::addStock(60, 4, 500.00, 'goods_receipt', $grId128, $grNum128, 'Penerimaan karton Beng-Beng lolos QC', 1, $db);

    // QC inspection record
    $qcNum128 = generateDocNumber('QC-IN', 'qc_inspections', 'inspection_number');
    $db->prepare("
        INSERT INTO qc_inspections (inspection_number, ref_type, ref_id, inspection_date, inspector_id, parameters, result, findings, notes, created_by, created_at)
        VALUES (:num, 'goods_receipt', :grid, '2026-11-28', 5, 'Uji Bursting Strength, Kadar Kelembaban Karton (Maks. 9%), Kerapian Cetak Logo', 'conditional', '180 karton di baris belakang truk lembab terkena rembesan air hujan (kelembaban 14.5%)', '500 karton lolos masuk stok, 180 karton dikarantina di area retur vendor', 1, NOW())
    ")->execute([':num' => $qcNum128, ':grid' => $grId128]);

    $db->commit();
    echo "  [OK] Seeded Partially Accepted un-invoiced GR: {$grNum128} (ID: {$grId128}) from PO 128\n";
}

// C. Draft GR from PO 136 (PT Sumatra Kopi Perkasa)
$stmtGr136 = $db->prepare("SELECT id FROM goods_receipts WHERE purchase_order_id = 136");
$stmtGr136->execute();
$existingGr136 = $stmtGr136->fetch();

if (!$existingGr136) {
    $db->beginTransaction();
    $grNum136 = generateDocNumber('GR', 'goods_receipts', 'gr_number');
    $db->prepare("
        INSERT INTO goods_receipts (gr_number, purchase_order_id, supplier_id, warehouse_id, receipt_date, do_supplier, notes, status, created_at, created_by)
        VALUES (:num, 136, 14, 4, '2026-11-29', 'SJ-SKP-1102', 'Truk vendor tiba di dock penerimaan 2, dokumen surat jalan terlampir', 'draft', NOW(), 1)
    ")->execute([':num' => $grNum136]);
    $grId136 = $db->lastInsertId();

    // PO item 136 (item 61: qty 510, price 3800)
    $db->prepare("
        INSERT INTO goods_receipt_items (goods_receipt_id, purchase_order_item_id, item_id, qty_received, qty_accepted, qty_rejected, notes)
        VALUES (:grid, 136, 61, 510.00, 0.00, 0.00, 'Menunggu sampling dan pemeriksaan laboratorium QC')
    ")->execute([':grid' => $grId136]);

    $db->commit();
    echo "  [OK] Seeded Draft GR: {$grNum136} (ID: {$grId136}) from PO 136\n";
}

// D. Rejected GR from a sample rejected delivery
// Check if a rejected GR already exists
$stmtGrRej = $db->prepare("SELECT id FROM goods_receipts WHERE status = 'rejected'");
$stmtGrRej->execute();
$existingGrRej = $stmtGrRej->fetch();

if (!$existingGrRej) {
    $db->beginTransaction();
    // Create an auxiliary PO for rejected delivery
    $poNumRej = generateDocNumber('PO', 'purchase_orders', 'po_number');
    $db->prepare("
        INSERT INTO purchase_orders (po_number, purchase_requisition_id, supplier_id, po_date, expected_delivery, total_amount, status, created_by, created_at)
        VALUES (:ponum, NULL, 15, '2026-11-25', '2026-11-27', 4995000.00, 'approved', 1, NOW())
    ")->execute([':ponum' => $poNumRej]);
    $poIdRej = $db->lastInsertId();

    $db->prepare("
        INSERT INTO purchase_order_items (purchase_order_id, item_id, qty_ordered, qty_received, unit_price, subtotal)
        VALUES (:poid, 42, 100.00, 0.00, 45000.00, 4500000.00)
    ")->execute([':poid' => $poIdRej]);

    $grNumRej = generateDocNumber('GR', 'goods_receipts', 'gr_number');
    $db->prepare("
        INSERT INTO goods_receipts (gr_number, purchase_order_id, supplier_id, warehouse_id, receipt_date, do_supplier, notes, status, created_at, created_by)
        VALUES (:num, :poid, 15, 1, '2026-11-27', 'SJ-SIP-9877', 'Bahan baku berbau tengik dan drum kemasan mengalami kebocoran', 'rejected', NOW(), 1)
    ")->execute([':num' => $grNumRej, ':poid' => $poIdRej]);
    $grIdRej = $db->lastInsertId();

    $db->prepare("
        INSERT INTO goods_receipt_items (goods_receipt_id, purchase_order_item_id, item_id, qty_received, qty_accepted, qty_rejected, notes)
        VALUES (:grid, NULL, 42, 100.00, 0.00, 100.00, 'Ditolak total oleh QC Lab karena tidak memenuhi standar mutu')
    ")->execute([':grid' => $grIdRej]);

    $qcNumRej = generateDocNumber('QC-IN', 'qc_inspections', 'inspection_number');
    $db->prepare("
        INSERT INTO qc_inspections (inspection_number, ref_type, ref_id, inspection_date, inspector_id, parameters, result, findings, notes, created_by, created_at)
        VALUES (:num, 'goods_receipt', :grid, '2026-11-27', 5, 'Kadar Asam Lemak Bebas (FFA), Uji Organoleptik Bau/Rasa, Segel Drum', 'fail', 'Bau tengik menyengat (FFA 4.8%, melebihi ambang batas maks 1.5%), 2 drum bocor', 'Ditolak total di pintu kedatangan (reject return to vendor). Tidak masuk ke stok gudang.', 1, NOW())
    ")->execute([':num' => $qcNumRej, ':grid' => $grIdRej]);

    $db->commit();
    echo "  [OK] Seeded Rejected GR: {$grNumRej} (ID: {$grIdRej}) with QC rejection\n";
}

echo "Seeding completed successfully!\n";
