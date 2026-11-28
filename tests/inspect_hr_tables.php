<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== employee_mutations columns ===\n";
$m = $pdo->query("SELECT * FROM employee_mutations LIMIT 1")->fetch(PDO::FETCH_ASSOC);
print_r(array_keys($m ?: []));
if ($m) print_r($m);

echo "\n=== employee_trainings columns ===\n";
$t = $pdo->query("SELECT * FROM employee_trainings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
print_r(array_keys($t ?: []));
if ($t) print_r($t);

echo "\n=== employee_terminations columns ===\n";
$term = $pdo->query("SELECT * FROM employee_terminations LIMIT 1")->fetch(PDO::FETCH_ASSOC);
print_r(array_keys($term ?: []));
if ($term) print_r($term);
