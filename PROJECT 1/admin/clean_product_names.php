<?php
// Use absolute path for reliability
require_once __DIR__ . '/../includes/db.php';

// Fetch products with brackets
$stmt = $pdo->query("SELECT id, name FROM products WHERE name LIKE '%(%)%'");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($products) . " products to clean.\n";

foreach ($products as $p) {
    $oldName = $p['name'];
    // Remove brackets and content, trim whitespace
    $newName = trim(preg_replace('/\s*\(.*?\)/', '', $oldName));

    if ($newName !== $oldName && !empty($newName)) {
        $update = $pdo->prepare("UPDATE products SET name = ? WHERE id = ?");
        $update->execute([$newName, $p['id']]);
        echo "Updated: '$oldName' -> '$newName'\n";
    }
}
echo "Done.\n";
?>