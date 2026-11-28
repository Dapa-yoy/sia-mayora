<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== SCANNING HISTORICAL JOURNAL ENTRIES WITH ACCOUNT ID 8 (Persediaan Kemasan used as Piutang) ===\n";
$stmt8 = $pdo->query("
    SELECT jel.id AS line_id, je.id AS entry_id, je.entry_number, je.entry_date, je.ref_type, je.ref_id, je.ref_number,
           jel.account_id, a.code AS current_code, a.name AS current_name,
           jel.description, jel.debit, jel.credit
    FROM journal_entry_lines jel
    JOIN journal_entries je ON jel.journal_entry_id = je.id
    JOIN accounts a ON jel.account_id = a.id
    WHERE jel.account_id = 8
    ORDER BY je.entry_date ASC, je.id ASC
");
$lines8 = $stmt8->fetchAll(PDO::FETCH_ASSOC);
echo "Total lines using Account ID 8: " . count($lines8) . "\n";
foreach ($lines8 as $l) {
    $amount = max((float)$l['debit'], (float)$l['credit']);
    $side = ((float)$l['debit'] > 0) ? 'DEBIT' : 'CREDIT';
    echo "  Entry: {$l['entry_number']} | Date: {$l['entry_date']} | Ref: {$l['ref_type']} #{$l['ref_number']} | $side: " . number_format($amount, 2) . " | Desc: {$l['description']}\n";
}

echo "\n=== SCANNING HISTORICAL JOURNAL ENTRIES WITH ACCOUNT ID 6 (Persediaan used in Payroll disbursement) ===\n";
$stmt6 = $pdo->query("
    SELECT jel.id AS line_id, je.id AS entry_id, je.entry_number, je.entry_date, je.ref_type, je.ref_id, je.ref_number,
           jel.account_id, a.code AS current_code, a.name AS current_name,
           jel.description, jel.debit, jel.credit
    FROM journal_entry_lines jel
    JOIN journal_entries je ON jel.journal_entry_id = je.id
    JOIN accounts a ON jel.account_id = a.id
    WHERE jel.account_id = 6 AND je.ref_type = 'payroll_payment'
    ORDER BY je.entry_date ASC, je.id ASC
");
$lines6 = $stmt6->fetchAll(PDO::FETCH_ASSOC);
echo "Total lines in payroll_payment using Account ID 6: " . count($lines6) . "\n";
foreach ($lines6 as $l) {
    $amount = max((float)$l['debit'], (float)$l['credit']);
    $side = ((float)$l['debit'] > 0) ? 'DEBIT' : 'CREDIT';
    echo "  Entry: {$l['entry_number']} | Date: {$l['entry_date']} | Ref: {$l['ref_type']} #{$l['ref_number']} | $side: " . number_format($amount, 2) . " | Desc: {$l['description']}\n";
}

echo "\n=== SCANNING ALL JOURNAL ENTRIES IN PAYROLL_PAYMENT ===\n";
$stmtPay = $pdo->query("
    SELECT jel.id AS line_id, je.id AS entry_id, je.entry_number, je.entry_date, je.ref_type, je.ref_number,
           jel.account_id, a.code AS current_code, a.name AS current_name,
           jel.debit, jel.credit, jel.description
    FROM journal_entry_lines jel
    JOIN journal_entries je ON jel.journal_entry_id = je.id
    JOIN accounts a ON jel.account_id = a.id
    WHERE je.ref_type IN ('payroll_accrual', 'payroll_payment')
    ORDER BY je.id ASC, jel.id ASC
");
$payLines = $stmtPay->fetchAll(PDO::FETCH_ASSOC);
echo "Total lines in payroll journals: " . count($payLines) . "\n";
foreach ($payLines as $p) {
    $side = ((float)$p['debit'] > 0) ? 'Dr ' . number_format($p['debit'], 2) : 'Cr ' . number_format($p['credit'], 2);
    echo "  [{$p['entry_number']}] Ref: {$p['ref_number']} | Acc [{$p['current_code']}] {$p['current_name']} | $side | {$p['description']}\n";
}
