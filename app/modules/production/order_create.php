<?php
/**
 * Modul Produksi: Buat Perintah Kerja Produksi Baru (PPIC)
 * PT Mayora Indah Tbk. - Manufaktur & Distribusi
 * Sesuai Acuan Desain: Buat Production Order (Produksi).png
 */

$pageTitle = 'Buat Production Order Baru';
$breadcrumbCategory = 'Produksi';

$db = getDbConnection();
$user = currentUser();

// Ambil daftar produk jadi yang memiliki Formula Resep (BOM) aktif
$productsWithBom = $db->query("
    SELECT i.*, b.id AS bom_id, b.code AS bom_code, b.name AS bom_name, u.name AS unit_name
    FROM items i
    JOIN boms b ON i.id = b.product_item_id
    LEFT JOIN units u ON i.unit_id = u.id
    WHERE i.is_active = 1 AND b.is_active = 1
    ORDER BY i.name ASC
")->fetchAll();

$warehousesMat = $db->query("SELECT * FROM warehouses WHERE type IN ('bahan_baku', 'umum') AND is_active = 1 ORDER BY name ASC")->fetchAll();
$warehousesOut = $db->query("SELECT * FROM warehouses WHERE type IN ('barang_jadi', 'umum') AND is_active = 1 ORDER BY name ASC")->fetchAll();

$selectedProductId = (int)($_GET['product_id'] ?? ($_POST['product_item_id'] ?? 0));
$targetQty = parseDecimal($_GET['target_qty'] ?? ($_POST['target_qty'] ?? 10000));
$materialWhId = (int)($_GET['warehouse_material_id'] ?? ($_POST['warehouse_material_id'] ?? 1));
$shiftVal = trim($_POST['shift'] ?? ($_GET['shift'] ?? 'Shift 1 (07:00 - 15:00)'));

// Mode Edit jika ada parameter id
$editId = (int)($_GET['id'] ?? ($_POST['edit_id'] ?? 0));
$isEdit = false;
$existingOrder = null;
$selectedWhOutId = (int)($_POST['warehouse_output_id'] ?? 0);
$plannedStartVal = trim($_POST['planned_start'] ?? date('Y-m-d'));
$plannedEndVal   = trim($_POST['planned_end'] ?? date('Y-m-d', strtotime('+2 days')));
$notesVal        = trim($_POST['notes'] ?? '');

if ($editId > 0) {
    $stmtExist = $db->prepare("SELECT * FROM production_orders WHERE id = :id");
    $stmtExist->execute([':id' => $editId]);
    $existingOrder = $stmtExist->fetch();
    if ($existingOrder) {
        if (!in_array($existingOrder['status'], ['draft', 'pending_approval'])) {
            setFlash('error', "Perintah produksi ({$existingOrder['po_number']}) tidak dapat diedit karena statusnya '{$existingOrder['status']}'.");
            header("Location: index.php?page=production/order_detail&id={$editId}");
            exit;
        }
        $isEdit = true;
        $pageTitle = 'Edit Production Order: ' . $existingOrder['po_number'];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['product_id'])) {
            $selectedProductId = (int)$existingOrder['product_item_id'];
            $targetQty = (float)$existingOrder['target_qty'];
            $materialWhId = (int)$existingOrder['warehouse_material_id'];
            $selectedWhOutId = (int)$existingOrder['warehouse_output_id'];
            $plannedStartVal = $existingOrder['planned_start'];
            $plannedEndVal   = $existingOrder['planned_end'];
            $notesVal        = $existingOrder['notes'] ?? '';
            if (preg_match('/\[Shift:\s*([^\]]+)\]/', $notesVal, $m)) {
                $shiftVal = trim($m[1]);
                $notesVal = trim(str_replace($m[0], '', $notesVal));
            }
        }
    }
}

// Nomor Dokumen Preview (Auto)
if ($isEdit) {
    $docNumberPreview = $existingOrder['po_number'];
} else {
    $lastId = (int)$db->query("SELECT COALESCE(MAX(id), 0) FROM production_orders")->fetchColumn();
    $docNumberPreview = 'PO-' . date('Ym') . '-' . str_pad((string)($lastId + 1), 4, '0', STR_PAD_LEFT);
}

// Default ke produk pertama jika belum ada yang terpilih
if ($selectedProductId <= 0 && !empty($productsWithBom)) {
    $selectedProductId = (int)$productsWithBom[0]['id'];
}

$bomItems = [];
$selectedProduct = null;

if ($selectedProductId > 0) {
    foreach ($productsWithBom as $p) {
        if ($p['id'] == $selectedProductId) {
            $selectedProduct = $p;
            break;
        }
    }

    if ($selectedProduct) {
        $stmtBi = $db->prepare("
            SELECT bi.*, i.code AS item_code, i.name AS item_name, i.cost_price, u.name AS unit_name,
                   COALESCE(sb.qty_available, 0) AS stock_available
            FROM bom_items bi
            JOIN items i ON bi.item_id = i.id
            LEFT JOIN units u ON bi.unit_id = u.id
            LEFT JOIN stock_balances sb ON (i.id = sb.item_id AND sb.warehouse_id = :wh_id)
            WHERE bi.bom_id = :bom_id
            ORDER BY bi.id ASC
        ");
        $stmtBi->execute([
            ':bom_id' => $selectedProduct['bom_id'],
            ':wh_id'  => $materialWhId,
        ]);
        $bomItems = $stmtBi->fetchAll();
    }
}

// Hitung Estimasi Biaya Bahan (BBL), BTKL, BOP, dan Total HPP
$totalBBL = 0.0;
$allMaterialsAvailable = true;

foreach ($bomItems as &$bi) {
    $qtyNeeded = (float)$bi['qty_per_unit'] * $targetQty;
    $bi['qty_needed'] = $qtyNeeded;
    $unitPrice = (float)($bi['cost_price'] > 0 ? $bi['cost_price'] : 15000);
    $bi['line_cost'] = $qtyNeeded * $unitPrice;
    $bi['is_sufficient'] = ($bi['stock_available'] >= $qtyNeeded);
    if (!$bi['is_sufficient']) {
        $allMaterialsAvailable = false;
    }
    $totalBBL += $bi['line_cost'];
}
unset($bi);

// Estimasi BTKL ~ 22% dan BOP ~ 16% dari nilai BBL (atau proporsi standar industri F&B Mayora)
$estBTKL = $targetQty > 0 ? ($totalBBL * 0.22) : 0;
$estBOP  = $targetQty > 0 ? ($totalBBL * 0.16) : 0;
$estTotalProductionCost = $totalBBL + $estBTKL + $estBOP;
$estHppPerUnit = $targetQty > 0 ? ($estTotalProductionCost / $targetQty) : 0;

$errors = [];

// Proses Submit Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_order'])) {
    requireCsrf();

    $productId    = (int)($_POST['product_item_id'] ?? 0);
    $target       = parseDecimal($_POST['target_qty'] ?? 0);
    $whMatId      = (int)($_POST['warehouse_material_id'] ?? 0);
    $whOutId      = (int)($_POST['warehouse_output_id'] ?? 0);
    $plannedStart = trim($_POST['planned_start'] ?? date('Y-m-d'));
    $plannedEnd   = trim($_POST['planned_end'] ?? date('Y-m-d', strtotime('+2 days')));
    $rawNotes     = trim($_POST['notes'] ?? '');
    $selectedShift = trim($_POST['shift'] ?? 'Shift 1 (07:00 - 15:00)');
    $statusAction = $_POST['status_action'] ?? 'approved';

    // Format catatan dengan metadata shift
    $finalNotes = "[Shift: {$selectedShift}]" . ($rawNotes !== '' ? " {$rawNotes}" : '');

    if ($productId <= 0) {
        $errors[] = 'Produk yang akan diproduksi wajib dipilih.';
    }
    if ($target <= 0) {
        $errors[] = 'Target kuantitas produksi harus lebih besar dari 0.';
    }
    if ($whMatId <= 0 || $whOutId <= 0) {
        $errors[] = 'Gudang asal bahan baku dan gudang tujuan barang jadi wajib ditentukan.';
    }

    if (empty($errors) && $selectedProduct) {
        $db->beginTransaction();
        try {
            if ($isEdit) {
                $status = ($statusAction === 'draft') ? 'draft' : 'approved';
                $stmtUpd = $db->prepare("
                    UPDATE production_orders 
                    SET target_qty = :target, warehouse_material_id = :wh_mat, warehouse_output_id = :wh_out,
                        planned_start = :pstart, planned_end = :pend, notes = :notes, status = :status,
                        updated_at = NOW(), updated_by = :uid
                    WHERE id = :id
                ");
                $stmtUpd->execute([
                    ':target' => $target,
                    ':wh_mat' => $whMatId,
                    ':wh_out' => $whOutId,
                    ':pstart' => $plannedStart,
                    ':pend'   => $plannedEnd,
                    ':notes'  => $finalNotes,
                    ':status' => $status,
                    ':uid'    => $user['id'],
                    ':id'     => $editId,
                ]);

                // Perbarui kebutuhan bahan produksi
                $db->prepare("DELETE FROM production_materials WHERE production_order_id = :id")->execute([':id' => $editId]);

                $stmtMat = $db->prepare("
                    INSERT INTO production_materials 
                    (production_order_id, item_id, qty_planned, qty_actual, unit_id, notes)
                    VALUES 
                    (:pdo_id, :item_id, :qty_planned, 0, :unit_id, :notes)
                ");

                foreach ($bomItems as $bi) {
                    $qtyNeeded = (float)$bi['qty_per_unit'] * $target;
                    $stmtMat->execute([
                        ':pdo_id'      => $editId,
                        ':item_id'     => $bi['item_id'],
                        ':qty_planned' => $qtyNeeded,
                        ':unit_id'     => $bi['unit_id'],
                        ':notes'       => "Standar formula BOM: {$bi['qty_per_unit']} per unit produk",
                    ]);
                }

                logAudit($user['id'], 'update', 'production_orders', $editId, $existingOrder, [
                    'po_number'  => $existingOrder['po_number'],
                    'target_qty' => $target,
                    'status'     => $status,
                ]);

                $db->commit();
                setFlash('success', "Production Order {$existingOrder['po_number']} berhasil diperbarui.");
                header('Location: index.php?page=production/order_detail&id=' . $editId);
                exit;
            } else {
                $spkNumber = generateDocNumber('PO', 'production_orders', 'po_number');
                $status = ($statusAction === 'draft') ? 'draft' : 'approved';

                $stmtPdo = $db->prepare("
                    INSERT INTO production_orders 
                    (po_number, product_item_id, bom_id, warehouse_material_id, warehouse_output_id, 
                     target_qty, actual_qty, scrap_qty, planned_start, planned_end, notes, status, created_by, created_at)
                    VALUES 
                    (:pnum, :pid, :bid, :wh_mat, :wh_out,
                     :target, 0, 0, :pstart, :pend, :notes, :status, :created_by, NOW())
                ");
                $stmtPdo->execute([
                    ':pnum'       => $spkNumber,
                    ':pid'        => $productId,
                    ':bid'        => $selectedProduct['bom_id'],
                    ':wh_mat'     => $whMatId,
                    ':wh_out'     => $whOutId,
                    ':target'     => $target,
                    ':pstart'     => $plannedStart,
                    ':pend'       => $plannedEnd,
                    ':notes'      => $finalNotes,
                    ':status'     => $status,
                    ':created_by' => $user['id'],
                ]);
                $pdoId = $db->lastInsertId();

                // Simpan alokasi kebutuhan bahan baku dari BOM
                $stmtMat = $db->prepare("
                    INSERT INTO production_materials 
                    (production_order_id, item_id, qty_planned, qty_actual, unit_id, notes)
                    VALUES 
                    (:pdo_id, :item_id, :qty_planned, 0, :unit_id, :notes)
                ");

                foreach ($bomItems as $bi) {
                    $qtyNeeded = (float)$bi['qty_per_unit'] * $target;
                    $stmtMat->execute([
                        ':pdo_id'      => $pdoId,
                        ':item_id'     => $bi['item_id'],
                        ':qty_planned' => $qtyNeeded,
                        ':unit_id'     => $bi['unit_id'],
                        ':notes'       => "Formula BOM: {$bi['qty_per_unit']} {$bi['unit_name']}/unit",
                    ]);
                }

                // Simpan estimasi komponen biaya awal ke production_costs
                $stmtCost = $db->prepare("
                    INSERT INTO production_costs (production_order_id, cost_type, description, amount, created_at, created_by)
                    VALUES (:pdo_id, :ctype, :desc, :amt, NOW(), :uid)
                ");
                $stmtCost->execute([':pdo_id' => $pdoId, ':ctype' => 'material', ':desc' => 'Estimasi Biaya Bahan Baku Langsung (BOM)', ':amt' => $totalBBL, ':uid' => $user['id']]);
                $stmtCost->execute([':pdo_id' => $pdoId, ':ctype' => 'labor', ':desc' => 'Estimasi Biaya Tenaga Kerja Langsung (BTKL)', ':amt' => $estBTKL, ':uid' => $user['id']]);
                $stmtCost->execute([':pdo_id' => $pdoId, ':ctype' => 'overhead', ':desc' => 'Estimasi Biaya Overhead Pabrik (BOP)', ':amt' => $estBOP, ':uid' => $user['id']]);

                logAudit($user['id'], 'create', 'production_orders', $pdoId, null, [
                    'po_number'  => $spkNumber,
                    'product_id' => $productId,
                    'target_qty' => $target,
                    'status'     => $status,
                ]);

                $db->commit();
                setFlash('success', "Production Order {$spkNumber} berhasil diterbitkan dengan status " . strtoupper($status) . ".");
                header('Location: index.php?page=production/order_detail&id=' . $pdoId);
                exit;
            }
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Gagal menyimpan Production Order: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
/* Styling presisi layout 2 kolom Buat Production Order */
.po-grid-container {
    display: grid;
    grid-template-columns: 1.15fr 0.85fr;
    gap: 24px;
    align-items: start;
}
@media (max-width: 1024px) {
    .po-grid-container {
        grid-template-columns: 1fr;
    }
}
.po-section-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    margin-bottom: 20px;
    overflow: hidden;
}
.po-section-header {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 14px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.po-section-title {
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.po-section-body {
    padding: 18px;
}
.po-summary-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 16px;
    margin-top: 14px;
}
.po-summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    color: #475569;
    padding: 6px 0;
}
.po-summary-row.total {
    border-top: 2px dashed #cbd5e1;
    margin-top: 8px;
    padding-top: 10px;
    font-weight: 700;
    font-size: 15px;
    color: #0f172a;
}
.po-summary-row.hpp-unit {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 6px;
    padding: 10px 12px;
    margin-top: 10px;
    color: #991b1b;
    font-weight: 700;
    font-size: 14px;
}
.badge-bom {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 9999px;
}
.badge-stock-ok {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.badge-stock-warn {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.form-static-input {
    background-color: #f8fafc !important;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-weight: 500;
    font-size: 13px;
    cursor: default;
}
</style>

<!-- Header Breadcrumb & Actions -->
<div class="page-header" style="margin-bottom: 20px;">
    <div>
        <div style="font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 4px;">
            <span>Produksi</span> &nbsp;/&nbsp; 
            <a href="index.php?page=production/orders" style="color: #64748b; text-decoration: none;">Production Orders</a> &nbsp;/&nbsp; 
            <span style="color: #EE2726;"><?= $isEdit ? 'Edit Order' : 'Buat Production Order' ?></span>
        </div>
        <h1 class="page-title" style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 0;">
            <?= $isEdit ? 'Edit Production Order: ' . e($existingOrder['po_number']) : 'Buat Production Order Baru' ?>
        </h1>
        <div class="page-subtitle" style="font-size: 13px; color: #64748b; margin-top: 4px;">
            Buat perintah produksi baru untuk memulai proses manufaktur dan alokasi kebutuhan bahan baku
        </div>
    </div>
    <div class="page-actions" style="display: flex; gap: 8px;">
        <a href="index.php?page=production/orders" class="btn btn-secondary" style="border-radius: 6px; padding: 8px 16px; font-size: 13px; font-weight: 600;">
            Batal
        </a>
        <button type="button" onclick="document.getElementById('actionDraftInput').value='draft'; document.getElementById('mainPoForm').submit();" class="btn btn-secondary" style="border-radius: 6px; padding: 8px 16px; font-size: 13px; font-weight: 600; background: #ffffff; border-color: #cbd5e1;">
            Simpan Draft
        </button>
        <button type="button" onclick="document.getElementById('actionDraftInput').value='approved'; document.getElementById('mainPoForm').submit();" class="btn btn-primary" style="background: #EE2726; border-color: #EE2726; border-radius: 6px; padding: 8px 20px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <?= $isEdit ? 'Perbarui Production Order' : 'Buat Production Order' ?>
        </button>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="border-radius: 8px; margin-bottom: 20px;">
        <strong style="display: flex; align-items: center; gap: 6px;">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            Peringatan Validasi:
        </strong>
        <ul style="margin-left: 24px; margin-top: 6px; font-size: 13px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Form Utama -->
<form id="mainPoForm" action="index.php?page=production/order_create<?= $isEdit ? '&id=' . $editId : '' ?>" method="POST">
    <?= csrfField() ?>
    <input type="hidden" name="submit_order" value="1">
    <input type="hidden" id="actionDraftInput" name="status_action" value="approved">
    <?php if ($isEdit): ?>
        <input type="hidden" name="edit_id" value="<?= $editId ?>">
    <?php endif; ?>

    <div class="po-grid-container">
        
        <!-- ========================================== -->
        <!-- KOLOM KIRI: DOKUMEN, TARGET, JADWAL, CATATAN -->
        <!-- ========================================== -->
        <div>
            
            <!-- Card 1: Informasi Dokumen -->
            <div class="po-section-card">
                <div class="po-section-header">
                    <h3 class="po-section-title">
                        <svg width="18" height="18" fill="none" stroke="#64748b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Informasi Dokumen
                    </h3>
                    <span style="font-size: 11px; font-weight: 600; color: #16a34a; background: #dcfce7; padding: 2px 8px; border-radius: 4px;">
                        Status: <?= $isEdit ? strtoupper($existingOrder['status']) : 'OTOMATIS (TERJADWAL)' ?>
                    </span>
                </div>
                <div class="po-section-body">
                    <div class="form-row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" style="font-size: 12px; font-weight: 600; color: #475569;">No. Dokumen (PO Number)</label>
                                <input type="text" class="form-control form-static-input" value="<?= e($docNumberPreview) ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" style="font-size: 12px; font-weight: 600; color: #475569;">Tanggal Pembuatan</label>
                                <input type="text" class="form-control form-static-input" value="<?= date('d F Y') ?>" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="form-row" style="margin-bottom: 0;">
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-size: 12px; font-weight: 600; color: #475569;">Dibuat Oleh</label>
                                <input type="text" class="form-control form-static-input" value="<?= e($user['full_name']) ?> (<?= e($user['role_name'] ?? 'PPIC Planner') ?>)" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-size: 12px; font-weight: 600; color: #475569;">Departemen</label>
                                <input type="text" class="form-control form-static-input" value="PPIC / Manufaktur PT Mayora" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Target & Jadwal Produksi -->
            <div class="po-section-card">
                <div class="po-section-header">
                    <h3 class="po-section-title">
                        <svg width="18" height="18" fill="none" stroke="#64748b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        Target &amp; Jadwal Produksi
                    </h3>
                    <?php if ($selectedProduct): ?>
                        <span class="badge-bom">
                            Resep Aktif: <?= e($selectedProduct['bom_code']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="po-section-body">
                    
                    <!-- Pilihan Produk Jadi -->
                    <div class="form-group">
                        <label class="form-label required" style="font-size: 12px; font-weight: 600; color: #1e293b;">
                            Produk Jadi yang Diproduksi
                        </label>
                        <select name="product_item_id" class="form-control" style="font-weight: 600; font-size: 13.5px;" onchange="window.location.href='index.php?page=production/order_create<?= $isEdit ? '&id=' . $editId : '' ?>&product_id=' + this.value + '&target_qty=' + encodeURIComponent(document.getElementById('inputTargetQty').value) + '&warehouse_material_id=' + document.getElementById('selectWhMat').value;">
                            <?php foreach ($productsWithBom as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= ($selectedProductId == $p['id']) ? 'selected' : '' ?>>
                                    <?= e($p['name']) ?> (<?= e($p['code']) ?>) &bull; Satuan: <?= e($p['unit_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Target Kuantitas & Satuan -->
                    <div class="form-row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label required" style="font-size: 12px; font-weight: 600; color: #1e293b;">
                                    Kuantitas Target Batch
                                </label>
                                <div style="display: flex; gap: 8px;">
                                    <input type="number" id="inputTargetQty" name="target_qty" class="form-control" style="font-weight: 700; font-size: 15px; color: #0f172a;" value="<?= (float)$targetQty ?>" min="1" step="any" onchange="window.location.href='index.php?page=production/order_create<?= $isEdit ? '&id=' . $editId : '' ?>&product_id=<?= $selectedProductId ?>&target_qty=' + encodeURIComponent(this.value) + '&warehouse_material_id=' + document.getElementById('selectWhMat').value;" required>
                                    <span class="btn btn-secondary" style="font-weight: 600; cursor: default; background: #f1f5f9;">
                                        <?= e($selectedProduct['unit_name'] ?? 'Karton') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" style="font-size: 12px; font-weight: 600; color: #475569;">
                                    Shift Produksi
                                </label>
                                <select name="shift" class="form-control" style="font-size: 13px;">
                                    <option value="Shift 1 (07:00 - 15:00)" <?= $shiftVal === 'Shift 1 (07:00 - 15:00)' ? 'selected' : '' ?>>Shift 1 (07:00 - 15:00)</option>
                                    <option value="Shift 2 (15:00 - 23:00)" <?= $shiftVal === 'Shift 2 (15:00 - 23:00)' ? 'selected' : '' ?>>Shift 2 (15:00 - 23:00)</option>
                                    <option value="Shift 3 (23:00 - 07:00)" <?= $shiftVal === 'Shift 3 (23:00 - 07:00)' ? 'selected' : '' ?>>Shift 3 (23:00 - 07:00)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Gudang Bahan & Gudang Output -->
                    <div class="form-row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label required" style="font-size: 12px; font-weight: 600; color: #1e293b;">
                                    Gudang Asal Bahan Baku
                                </label>
                                <select id="selectWhMat" name="warehouse_material_id" class="form-control" onchange="window.location.href='index.php?page=production/order_create<?= $isEdit ? '&id=' . $editId : '' ?>&product_id=<?= $selectedProductId ?>&target_qty=' + encodeURIComponent(document.getElementById('inputTargetQty').value) + '&warehouse_material_id=' + this.value;" required>
                                    <?php foreach ($warehousesMat as $wm): ?>
                                        <option value="<?= $wm['id'] ?>" <?= $materialWhId == $wm['id'] ? 'selected' : '' ?>>
                                            <?= e($wm['name']) ?> (<?= e($wm['code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label required" style="font-size: 12px; font-weight: 600; color: #1e293b;">
                                    Gudang Tujuan Barang Jadi
                                </label>
                                <select name="warehouse_output_id" class="form-control" required>
                                    <?php foreach ($warehousesOut as $wo): ?>
                                        <option value="<?= $wo['id'] ?>" <?= ($selectedWhOutId == $wo['id'] || ($selectedWhOutId == 0 && $wo['type'] === 'barang_jadi')) ? 'selected' : '' ?>>
                                            <?= e($wo['name']) ?> (<?= e($wo['code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Jadwal Mulai & Selesai -->
                    <div class="form-row" style="margin-bottom: 0;">
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label required" style="font-size: 12px; font-weight: 600; color: #1e293b;">
                                    Rencana Tanggal Mulai
                                </label>
                                <input type="date" name="planned_start" class="form-control" value="<?= e($plannedStartVal) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label required" style="font-size: 12px; font-weight: 600; color: #1e293b;">
                                    Rencana Tanggal Selesai
                                </label>
                                <input type="date" name="planned_end" class="form-control" value="<?= e($plannedEndVal) ?>" required>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Card 3: Catatan & Instruksi Khusus -->
            <div class="po-section-card">
                <div class="po-section-header">
                    <h3 class="po-section-title">
                        <svg width="18" height="18" fill="none" stroke="#64748b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Catatan &amp; Instruksi Khusus Produksi
                    </h3>
                </div>
                <div class="po-section-body">
                    <div class="form-group" style="margin-bottom: 0;">
                        <textarea name="notes" rows="3" class="form-control" style="font-size: 13px; line-height: 1.5;" placeholder="Tuliskan instruksi teknis kepada Supervisor Lini, contoh: Perhatikan parameter suhu oven rotary 185°C, ketebalan biskuit 4.2mm, dan pastikan cetakan higienis."><?= e($notesVal) ?></textarea>
                    </div>
                </div>
            </div>

        </div>

        <!-- ========================================== -->
        <!-- KOLOM KANAN: KEBUTUHAN BAHAN (BOM) & BIAYA -->
        <!-- ========================================== -->
        <div>

            <!-- Card Kebutuhan Bahan Baku (BOM) -->
            <div class="po-section-card">
                <div class="po-section-header">
                    <div>
                        <h3 class="po-section-title">
                            <svg width="18" height="18" fill="none" stroke="#64748b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            Kebutuhan Bahan Baku (Otomatis BOM)
                        </h3>
                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                            Berdasarkan target <?= number_format($targetQty) ?> <?= e($selectedProduct['unit_name'] ?? 'Unit') ?>
                        </div>
                    </div>
                    <?php if ($allMaterialsAvailable): ?>
                        <span class="badge-stock-ok">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Stok Lengkap
                        </span>
                    <?php else: ?>
                        <span class="badge-stock-warn">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Stok Perlu Reorder
                        </span>
                    <?php endif; ?>
                </div>

                <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                    <table class="table" style="margin-bottom: 0; font-size: 12.5px;">
                        <thead>
                            <tr style="background: #f8fafc;">
                                <th style="padding: 10px 12px;">Bahan Baku</th>
                                <th class="text-right" style="padding: 10px 12px;">Kebutuhan</th>
                                <th class="text-right" style="padding: 10px 12px;">Stok Gudang</th>
                                <th class="text-center" style="padding: 10px 12px;">Status</th>
                                <th class="text-right" style="padding: 10px 12px;">Est. Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bomItems)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted" style="padding: 24px;">
                                        Tidak ada formula resep bahan baku untuk produk ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($bomItems as $bi): ?>
                                    <tr>
                                        <td style="padding: 10px 12px;">
                                            <div style="font-weight: 600; color: #1e293b;"><?= e($bi['item_name']) ?></div>
                                            <div style="font-size: 11px; color: #64748b;"><?= e($bi['item_code']) ?> &bull; <?= formatNumber($bi['qty_per_unit'], 4) ?> / unit</div>
                                        </td>
                                        <td class="text-right" style="padding: 10px 12px; font-weight: 600; color: #0f172a;">
                                            <?= formatNumber($bi['qty_needed'], 2) ?>
                                            <span style="font-size: 11px; color: #64748b;"><?= e($bi['unit_name']) ?></span>
                                        </td>
                                        <td class="text-right" style="padding: 10px 12px; color: <?= $bi['is_sufficient'] ? '#16a34a' : '#dc2626' ?>; font-weight: 500;">
                                            <?= formatNumber($bi['stock_available'], 2) ?>
                                        </td>
                                        <td class="text-center" style="padding: 10px 12px;">
                                            <?php if ($bi['is_sufficient']): ?>
                                                <span class="badge-stock-ok">Cukup</span>
                                            <?php else: ?>
                                                <span class="badge-stock-warn">Kurang</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right" style="padding: 10px 12px; font-weight: 600; color: #334155;">
                                            Rp <?= number_format($bi['line_cost'], 0, ',', '.') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!$allMaterialsAvailable): ?>
                    <div style="background: #fffbeb; border-top: 1px solid #fef3c7; padding: 10px 16px; font-size: 12px; color: #92400e; display: flex; align-items: center; justify-content: space-between;">
                        <span>Terdapat bahan dengan stok kurang dari kebutuhan SPK.</span>
                        <a href="index.php?page=production/mrp" class="btn btn-sm btn-secondary" style="font-size: 11px; padding: 3px 8px; font-weight: 600;">
                            Buka MRP &amp; Buat PR &rarr;
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Card Ringkasan & Estimasi Biaya Produksi (HPP) -->
            <div class="po-section-card">
                <div class="po-section-header">
                    <h3 class="po-section-title">
                        <svg width="18" height="18" fill="none" stroke="#64748b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Ringkasan &amp; Estimasi Biaya Manufaktur
                    </h3>
                </div>
                <div class="po-section-body" style="padding-top: 12px;">
                    <div class="po-summary-box">
                        <div class="po-summary-row">
                            <span>Biaya Bahan Baku Langsung (BBL):</span>
                            <span style="font-weight: 600; color: #1e293b;">Rp <?= number_format($totalBBL, 0, ',', '.') ?></span>
                        </div>
                        <div class="po-summary-row">
                            <span>Estimasi Tenaga Kerja Langsung (BTKL):</span>
                            <span style="font-weight: 600; color: #1e293b;">Rp <?= number_format($estBTKL, 0, ',', '.') ?></span>
                        </div>
                        <div class="po-summary-row">
                            <span>Estimasi Overhead Pabrik (BOP):</span>
                            <span style="font-weight: 600; color: #1e293b;">Rp <?= number_format($estBOP, 0, ',', '.') ?></span>
                        </div>
                        <div class="po-summary-row total">
                            <span>Estimasi Total Biaya Manufaktur:</span>
                            <span style="color: #EE2726; font-size: 16px;">Rp <?= number_format($estTotalProductionCost, 0, ',', '.') ?></span>
                        </div>
                        <div class="po-summary-row hpp-unit">
                            <span>Estimasi HPP per Satuan:</span>
                            <span>Rp <?= number_format($estHppPerUnit, 2, ',', '.') ?> / <?= e($selectedProduct['unit_name'] ?? 'Unit') ?></span>
                        </div>
                    </div>

                    <div style="margin-top: 18px; display: flex; flex-direction: column; gap: 8px;">
                        <button type="button" onclick="document.getElementById('actionDraftInput').value='approved'; document.getElementById('mainPoForm').submit();" class="btn btn-primary btn-block" style="background: #EE2726; border-color: #EE2726; font-weight: 700; padding: 12px; font-size: 14px; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <?= $isEdit ? 'Simpan & Perbarui Production Order' : 'Terbitkan Production Order' ?>
                        </button>
                        <button type="button" onclick="document.getElementById('actionDraftInput').value='draft'; document.getElementById('mainPoForm').submit();" class="btn btn-secondary btn-block" style="font-weight: 600; padding: 10px; font-size: 13px; border-radius: 8px; background: #ffffff; border-color: #cbd5e1;">
                            Simpan sebagai Draft Perencanaan
                        </button>
                    </div>
                </div>
            </div>

        </div>

    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
