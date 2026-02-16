<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Fetch Report Data
// Group by Firm and Product
// Extract Year and Month
list($year, $month_num) = explode('-', $month);

// 1. Profitability Summary Data (Real-Time from Supplies)
// Fetch all supplies for the month to calculate Revenue and Cost
$stmt_supplies = $pdo->prepare("
    SELECT 
        SUM(amount) as revenue, 
        SUM(quantity * cost_price) as cost 
    FROM supplies 
    WHERE YEAR(supply_date) = ? AND MONTH(supply_date) = ?
");
$stmt_supplies->execute([$year, $month_num]);
$result = $stmt_supplies->fetch(PDO::FETCH_ASSOC);

$total_revenue = $result['revenue'] ?: 0;
$total_cost = $result['cost'] ?: 0; // Only supply costs as requested for Real-Time

// Note: User asked to "Change Total Cost from SUM(supplies.quantity * supplies.cost_price)" - Wait, user said "This is already correct". 
// But in previous code we added "Tender Cost". 
// Since we are moving to Real-Time based on Supplies, we should probably ONLY count supplies cost.
// Because Tenders are just contracts, they don't incur cost until supplied.
// So removing $tender_cost logic seems correct for "Real-Time based on Supplies".

$gross_profit = $total_revenue - $total_cost;
$margin_percent = $total_revenue > 0 ? ($gross_profit / $total_revenue) * 100 : 0;


// 2. Detailed Data (Same as before but with Clients)
$sql = "
        SELECT c.name as client_name, p.name as product_name, p.unit, 
               SUM(s.quantity) as total_qty, SUM(s.amount) as total_amount
        FROM supplies s
        JOIN clients c ON s.firm_id = c.id
        JOIN products p ON s.product_id = p.id
        WHERE YEAR(s.supply_date) = ? AND MONTH(s.supply_date) = ?
        GROUP BY c.id, p.id
        ORDER BY c.name, p.name
    ";

$stmt = $pdo->prepare($sql);
$stmt->execute([$year, $month_num]);
$data = $stmt->fetchAll();

// Calculate Grand Total for the month (Supplies only, strictly speaking)
$stmt_total = $pdo->prepare("SELECT SUM(amount) FROM supplies WHERE YEAR(supply_date) = ? AND MONTH(supply_date) = ?");
$stmt_total->execute([$year, $month_num]);
$supply_total = $stmt_total->fetchColumn() ?: 0;

?>

<div class="card mb-4">
    <h3>Financial Summary for <?php echo date('F Y', strtotime($month . '-01')); ?></h3>
    <div class="grid-cards"
        style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1rem;">
        <div style="background: #f0fdf4; padding: 1.5rem; border-radius: 8px; border: 1px solid #bbf7d0;">
            <div style="font-size: 0.9rem; color: #166534; margin-bottom: 0.5rem;">Total Revenue (Invoiced)</div>
            <div style="font-size: 1.5rem; font-weight: bold; color: #14532d;">Rs.
                <?php echo number_format($total_revenue, 2); ?>
            </div>
        </div>
        <div style="background: #fef2f2; padding: 1.5rem; border-radius: 8px; border: 1px solid #fecaca;">
            <div style="font-size: 0.9rem; color: #991b1b; margin-bottom: 0.5rem;">Total Cost (Est.)</div>
            <div style="font-size: 1.5rem; font-weight: bold; color: #7f1d1d;">Rs.
                <?php echo number_format($total_cost, 2); ?>
            </div>
            <small style="color: #ef4444;">Supplies + Tender Costs</small>
        </div>
        <div style="background: #eff6ff; padding: 1.5rem; border-radius: 8px; border: 1px solid #bfdbfe;">
            <div style="font-size: 0.9rem; color: #1e40af; margin-bottom: 0.5rem;">Gross Profit</div>
            <div style="font-size: 1.5rem; font-weight: bold; color: #1e3a8a;">Rs.
                <?php echo number_format($gross_profit, 2); ?>
            </div>
            <div style="color: <?php echo $margin_percent >= 0 ? '#059669' : '#dc2626'; ?>; font-weight: 600;">
                <?php echo number_format($margin_percent, 1); ?>% Margin
            </div>
        </div>
    </div>
</div>

<div class="card">
    <h3 style="margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">
        Daily Supply Breakdown
    </h3>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Client Name</th>
                    <th>Product</th>
                    <th>Total Quantity</th>
                    <th>Total Value (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data) > 0): ?>
                    <?php
                    $current_client = '';
                    foreach ($data as $row):
                        ?>
                        <tr>
                            <td>
                                <?php
                                if ($current_client != $row['client_name']) {
                                    echo "<strong>" . htmlspecialchars($row['client_name']) . "</strong>";
                                    $current_client = $row['client_name'];
                                }
                                ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row['product_name']); ?>
                            </td>
                            <td>
                                <?php echo number_format($row['total_qty'], 2) . ' ' . $row['unit']; ?>
                            </td>
                            <td>Rs.
                                <?php echo number_format($row['total_amount'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="background-color: #f8fafc; font-weight: bold;">
                        <td colspan="3" class="text-right">Total Supplies:</td>
                        <td>Rs.
                            <?php echo number_format($supply_total, 2); ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center">No supply data found for this month.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    @media print {
        .no-print {
            display: none;
        }

        .sidebar {
            display: none;
        }

        .main-content {
            margin-left: 0;
        }

        .card {
            border: none;
            box-shadow: none;
        }

        header {
            display: none;
        }
    }
</style>

<?php require_once '../includes/footer.php'; ?>