<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$stmt = $pdo->query("SELECT ref_type, COUNT(*) as cnt, MIN(entry_date) as min_date, MAX(entry_date) as max_date FROM journal_entries GROUP BY ref_type");
$types = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "=== JOURNAL ENTRIES BY REF_TYPE ===\n";
foreach ($types as $t) {
    echo "Ref Type: {$t['ref_type']} | Count: {$t['cnt']} | Date range: {$t['min_date']} to {$t['max_date']}\n";
}

$stmtAccountsUsed = $pdo->query("
    SELECT jel.account_id, a.code, a.name, COUNT(*) as usage_count, SUM(jel.debit) as total_debit, SUM(jel.credit) as total_credit
    FROM journal_entry_lines jel
    JOIN accounts a ON jel.account_id = a.id
    GROUP BY jel.account_id
    ORDER BY a.code ASC
");
echo "\n=== ACCOUNTS CURRENTLY USED IN JOURNAL_ENTRY_LINES ===\n";
foreach ($stmtAccountsUsed->fetchAll(PDO::FETCH_ASSOC) as $au) {
    echo sprintf("%-6s | ID: %-2d | Lines: %-4d | Dr: %15s | Cr: %15s | %s\n",
        $au['code'], $au['account_id'], $au['usage_count'],
        number_format($au['total_debit'], 2), number_format($au['total_credit'], 2), $au['name']
    );
}
