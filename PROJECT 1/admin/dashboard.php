<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
checkRole('admin'); // Only admin access

// Fetch Statistics
try {
    // Total Clients
    $stmt = $pdo->query("SELECT COUNT(*) FROM clients");
    $total_clients = $stmt->fetchColumn();

    // Total Products
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $total_products = $stmt->fetchColumn();

    // Total Invoices
    $stmt = $pdo->query("SELECT COUNT(*) FROM invoices");
    $total_invoices = $stmt->fetchColumn();

    // Total Revenue (Real-Time from Supplies)
    $stmt = $pdo->query("SELECT SUM(amount) FROM supplies");
    $total_sales = $stmt->fetchColumn() ?: 0;

    // Calculate Gross Profit
    $stmt = $pdo->query("SELECT SUM((rate - cost_price) * quantity) FROM supplies");
    $gross_profit = $stmt->fetchColumn() ?: 0;

    // Total Overdue Invoices
    $stmt = $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Overdue'");
    $total_overdue = $stmt->fetchColumn();

} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>Admin Dashboard</h1>
    </div>
</div>

<div class="grid-cards">
    <div class="card stat-card">
        <div class="stat-title">Total Clients</div>
        <div class="stat-value">
            <?php echo $total_clients; ?>
        </div>
        <div class="stat-icon"><i class="fas fa-building" style="color:var(--primary-color); opacity:0.5"></i></div>
    </div>

    <div class="card stat-card">
        <div class="stat-title">Gross Profit</div>
        <div class="stat-value" style="color: #10b981;"> <!-- Emerald Green -->
            <small style="font-size:0.5em; color:var(--text-muted);">Rs.</small>
            <?php echo number_format($gross_profit, 0); ?>
        </div>
        <div class="stat-icon"><i class="fas fa-chart-line" style="color:#10b981; opacity:0.5"></i></div>
    </div>

    <div class="card stat-card">
        <div class="stat-title">Total Products</div>
        <div class="stat-value">
            <?php echo $total_products; ?>
        </div>
        <div class="stat-icon"><i class="fas fa-box" style="color:var(--primary-color); opacity:0.5"></i></div>
    </div>

    <div class="card stat-card">
        <div class="stat-title">Invoices Generated</div>
        <div class="stat-value">
            <?php echo $total_invoices; ?>
        </div>
        <div class="stat-icon"><i class="fas fa-file-invoice" style="color:var(--primary-color); opacity:0.5"></i>
        </div>
    </div>

    <div class="card stat-card">
        <div class="stat-title">Overdue Invoices</div>
        <div class="stat-value" style="color: #ef4444;">
            <?php echo $total_overdue; ?>
        </div>
        <div class="stat-icon"><i class="fas fa-exclamation-circle" style="color:#ef4444; opacity:0.5"></i></div>
    </div>

    <div class="card stat-card">
        <div class="stat-title">Total Revenue</div>
        <div class="stat-value">
            <small style="font-size:0.5em; color:var(--text-muted);">Rs.</small>
            <?php echo number_format($total_sales, 0); ?>
        </div>
        <div class="stat-icon"><i class="fas fa-money-bill-wave" style="color:var(--primary-color); opacity:0.5"></i>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Quick Actions</h3>
    </div>
    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <a href="supplies.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Supply</a>
        <a href="invoices.php" class="btn btn-primary"><i class="fas fa-file-invoice"></i> Generate Invoice</a>
        <a href="clients.php" class="btn btn-secondary"><i class="fas fa-building"></i> Manage Clients</a>
    </div>
</div>
</div>

<?php require_once '../includes/footer.php'; ?>