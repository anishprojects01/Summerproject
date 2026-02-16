<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

checkRole('admin');

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
list($year, $month_num) = explode('-', $month);

$sql = "
    SELECT s.supply_date, c.name as client_name, p.name as product_name, 
           s.quantity, p.unit, s.rate, s.amount, s.created_at
    FROM supplies s
    JOIN clients c ON s.firm_id = c.id
    JOIN products p ON s.product_id = p.id
    WHERE YEAR(s.supply_date) = ? AND MONTH(s.supply_date) = ?
    ORDER BY s.supply_date ASC, c.name ASC
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$year, $month_num]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Set Headers
    $filename = "monthly_report_" . $month . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Headers
    fputcsv($output, ['Supply Date', 'Client', 'Product', 'Quantity', 'Unit', 'Rate', 'Amount', 'Entry Time']);

    // Data
    foreach ($data as $row) {
        fputcsv($output, [
            $row['supply_date'],
            $row['client_name'],
            $row['product_name'],
            $row['quantity'],
            $row['unit'],
            $row['rate'],
            $row['amount'],
            $row['created_at']
        ]);
    }
    fclose($output);
    exit;

} catch (PDOException $e) {
    die("Error exporting data: " . $e->getMessage());
}
?>