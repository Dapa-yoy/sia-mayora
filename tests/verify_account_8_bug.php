<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$lines8 = $pdo->query("SELECT COUNT(*) FROM journal_entry_lines WHERE account_id = 8")->fetchColumn();
$lines5 = $pdo->query("SELECT COUNT(*) FROM journal_entry_lines WHERE account_id = 5")->fetchColumn();

echo "Journal Lines for Account ID 8 (Persediaan Material Kemasan): $lines8\n";
echo "Journal Lines for Account ID 5 (Piutang Usaha): $lines5\n";

$samples = $pdo->query("SELECT jel.id, je.entry_number, jel.account_id, a.code, a.name, jel.description, jel.debit, jel.credit 
FROM journal_entry_lines jel 
JOIN journal_entries je ON jel.journal_entry_id = je.id 
JOIN accounts a ON jel.account_id = a.id 
WHERE jel.account_id = 8 LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

echo "\nSample entries in Account 8:\n";
foreach ($samples as $s) {
    echo "  - [{$s['entry_number']}] {$s['code']} {$s['name']} | {$s['description']} | D: {$s['debit']} | C: {$s['credit']}\n";
}
