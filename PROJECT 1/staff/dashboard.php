<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('staff');

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Fetch Staff Statistics
try {
    // Total Entries Today
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM supplies WHERE created_by = ? AND supply_date = ?");
    $stmt->execute([$user_id, $today]);
    $entries_today = $stmt->fetchColumn();

    // Total Amount Today
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM supplies WHERE created_by = ? AND supply_date = ?");
    $stmt->execute([$user_id, $today]);
    $amount_today = $stmt->fetchColumn() ?: 0;

} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>

<div class="page-header">
    <h2>Staff Dashboard</h2>
</div>

<div class="grid-cards">
    <div class="card stat-card">
        <div class="stat-label">Entries Today</div>
        <div class="stat-value">
            <?php echo $entries_today; ?>
        </div>
        <i class="fas fa-edit"></i>
    </div>

    <div class="card stat-card">
        <div class="stat-label">Value Added Today</div>
        <div class="stat-value">Rs.
            <?php echo number_format($amount_today, 2); ?>
        </div>
        <i class="fas fa-coins"></i>
    </div>
</div>

<div class="card">
    <h3>Quick Actions</h3>
    <div style="display: flex; gap: 1rem; margin-top: 1rem;">
        <a href="supplies.php" class="btn btn-primary"><i class="fas fa-plus" style="margin-right: 0.5rem;"></i> New
            Supply Entry</a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>