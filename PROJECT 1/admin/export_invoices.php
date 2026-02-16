<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

checkRole('admin');

// Filters
$firm_id = isset($_GET['firm_id']) ? $_GET['firm_id'] : '';
$month = isset($_GET['month']) ? $_GET['month'] : '';

$sql = "
    SELECT i.invoice_no, c.name as client_name, i.month_year, 
           i.subtotal, i.vat_amount, i.grand_total, i.status, i.generated_at
    FROM invoices i 
    JOIN clients c ON i.firm_id = c.id 
    WHERE 1=1
";
$params = [];

if ($firm_id) {
    $sql .= " AND i.firm_id = ?";
    $params[] = $firm_id;
}
if ($month) {
    $sql .= " AND i.month_year = ?";
    $params[] = $month;
}

$sql .= " ORDER BY i.generated_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Set Headers for CSV Download
    $filename = "invoices_export_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Add Column Headers
    fputcsv($output, ['Invoice No', 'Client Name', 'Month', 'Subtotal', 'VAT (13%)', 'Grand Total', 'Status', 'Generated Date']);

    // Add Data
    foreach ($invoices as $inv) {
        fputcsv($output, [
            $inv['invoice_no'],
            $inv['client_name'],
            $inv['month_year'],
            $inv['subtotal'],
            $inv['vat_amount'],
            $inv['grand_total'],
            $inv['status'],
            $inv['generated_at']
        ]);
    }
    fclose($output);
    exit;

} catch (PDOException $e) {
    die("Error exporting data: " . $e->getMessage());
}
?>