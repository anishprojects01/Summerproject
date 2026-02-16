<?php
require_once '../includes/db.php';

$stmt = $pdo->query("SELECT id, name FROM products");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($products as $p) {
    if (strpos($p['name'], '(') !== false) {
        echo $p['name'] . "\n";
    }
}
?>