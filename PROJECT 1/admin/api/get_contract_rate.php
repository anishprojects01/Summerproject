<?php
require_once '../../includes/db.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['found' => false, 'error' => 'Unauthorized']);
    exit;
}

$client_id = isset($_GET['client_id']) ? $_GET['client_id'] : null;
$product_id = isset($_GET['product_id']) ? $_GET['product_id'] : null;

if (!$client_id || !$product_id) {
    echo json_encode(['found' => false, 'error' => 'Missing parameters']);
    exit;
}

try {
    // Look for a WON tender for this client that includes this product
    // We get the final_bid_price from tender_items
    $stmt = $pdo->prepare("
        SELECT ti.final_bid_price 
        FROM tenders t
        JOIN tender_items ti ON t.id = ti.tender_id
        WHERE t.client_id = ? 
          AND ti.product_id = ? 
          AND t.status = 'Won'
        ORDER BY t.created_at DESC 
        LIMIT 1
    ");

    $stmt->execute([$client_id, $product_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        echo json_encode([
            'found' => true,
            'rate' => $result['final_bid_price']
        ]);
    } else {
        echo json_encode(['found' => false]);
    }

} catch (PDOException $e) {
    echo json_encode(['found' => false, 'error' => $e->getMessage()]);
}
?>