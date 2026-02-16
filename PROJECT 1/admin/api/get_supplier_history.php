<?php
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$product_id = isset($_GET['product_id']) ? $_GET['product_id'] : null;

if (!$product_id) {
    echo json_encode(['error' => 'Missing product_id']);
    exit;
}

try {
    // Logic: fetch the most recent entry for each supplier for this product
    // We can use the supply_entries table if correct, but supply_entries table (supplies)
    // currently records "firm_id" which is CLIENT, not SUPPLIER.
    // Wait, the user request says: "Query the database for the last known cost_price of this product from all different Suppliers."

    // PROBLEM: The current system might NOT match suppliers to products in `supplies` table. 
    // `supplies` table links `firm_id` (Clients) to products. It's a SALES table.
    // However, the user asked to "Add 'Supplier Cost Rate'" to `supplies.php`. 
    // This implies we are recording what we PAID. But `supplies` table is confusingly named if it's sales.
    // Let's re-read `supplies.php`. 
    // It says "Daily Supply Entry" to "Select Client Store". This confirms `supplies` is OUTGOING (Sales).
    // The `cost_price` we just added is valid (Store what we paid).
    // BUT, who was the supplier? The `supplies` table DOES NOT have `supplier_id`.

    // SO, extracting "Supplier Rates" from `supplies` table is impossible if we don't store the supplier.
    // The user's prompt said: "Supplier Comparison Matrix... Query... from all different Suppliers."

    // ALTERNATIVE: Look at `tender_items`. It HAS `supplier_id` (added in previous works?).
    // Let's check `tender_details.php`.
    // It has: `supplier_id`, `supplier_cost`.
    // SO, we can verify if we can get historical data from `tender_items`.

    $stmt = $pdo->prepare("
        SELECT s.name as supplier_name, ti.supplier_cost, ti.created_at
        FROM tender_items ti
        JOIN suppliers s ON ti.supplier_id = s.id
        WHERE ti.product_id = ? AND ti.supplier_cost > 0
        ORDER BY ti.created_at DESC
    ");

    // If we want distinct per supplier, we might need a subquery or group by.
    // Let's get all and process in PHP or use a smarter query.
    // Smarter query: row_number or group by id.

    $stmt = $pdo->prepare("
        SELECT s.name as supplier_name, ti.supplier_cost, MAX(ti.created_at) as last_date
        FROM tender_items ti
        JOIN suppliers s ON ti.supplier_id = s.id
        WHERE ti.product_id = ? AND ti.supplier_cost > 0
        GROUP BY s.id, s.name, ti.supplier_cost
        ORDER BY ti.supplier_cost ASC
    ");

    // Actually, simply grouping by supplier and picking the latest might be tricky with just group by in strict mode if prices vary.
    // Let's just fetch all recent ones and unique them in PHP.

    $stmt = $pdo->prepare("
        SELECT s.name as supplier_name, ti.supplier_cost, ti.created_at
        FROM tender_items ti
        JOIN suppliers s ON ti.supplier_id = s.id
        WHERE ti.product_id = ? AND ti.supplier_cost > 0
        ORDER BY ti.created_at DESC
        LIMIT 50
    ");

    $stmt->execute([$product_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process to get uniqueness
    $unique_suppliers = [];
    foreach ($results as $row) {
        if (!isset($unique_suppliers[$row['supplier_name']])) {
            $unique_suppliers[$row['supplier_name']] = $row;
        }
    }

    // Re-index
    echo json_encode(array_values($unique_suppliers));

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>