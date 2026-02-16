<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
checkRole('admin'); // Ensure only admins can delete

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid Request Method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'No Document ID provided']);
    exit;
}

$doc_id = $data['id'];

try {
    // Get file path first
    $stmt = $pdo->prepare("SELECT file_path FROM tender_documents WHERE id = ?");
    $stmt->execute([$doc_id]);
    $doc = $stmt->fetch();

    if ($doc) {
        $filePath = '../../' . $doc['file_path']; // Adjust path relative to admin/api/

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Delete from DB
        $del = $pdo->prepare("DELETE FROM tender_documents WHERE id = ?");
        $del->execute([$doc_id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Document not found']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>