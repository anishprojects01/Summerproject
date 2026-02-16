<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
// checkRole('admin'); // Optional: Add if strict auth needed for API

header('Content-Type: application/json');

if (!isset($_GET['tender_id'])) {
    echo json_encode(['error' => 'No Tender ID provided']);
    exit;
}

$tender_id = $_GET['tender_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM tender_documents WHERE tender_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$tender_id]);
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($docs);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>