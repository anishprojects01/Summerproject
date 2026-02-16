<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
checkLogin();
$currentUser = getCurrentUser();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing System</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>_4">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <img src="../assets/images/company-logo.png?v=<?php echo time(); ?>" alt="Company Logo">
                    <div class="brand-text">
                        <span class="brand-title">Likhu Trading</span>
                        <span class="brand-subtitle">Pvt. Ltd.</span>
                    </div>
                </div>
            </div>
            <ul class="nav-links">
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <li>
                        <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="clients.php" class="<?php echo $current_page == 'clients.php' ? 'active' : ''; ?>">
                            <i class="fas fa-building"></i> Clients
                        </a>
                    </li>
                    <li>
                        <a href="suppliers.php" class="<?php echo $current_page == 'suppliers.php' ? 'active' : ''; ?>">
                            <i class="fas fa-truck"></i> Suppliers
                        </a>
                    </li>
                    <li>
                        <a href="tenders.php" class="<?php echo $current_page == 'tenders.php' ? 'active' : ''; ?>">
                            <i class="fas fa-gavel"></i> Tenders
                        </a>
                    </li>
                    <li>
                        <a href="products.php" class="<?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
                            <i class="fas fa-box"></i> Products
                        </a>
                    </li>
                    <li>
                        <a href="supplies.php" class="<?php echo $current_page == 'supplies.php' ? 'active' : ''; ?>">
                            <i class="fas fa-truck-loading"></i> Supply Entry
                        </a>
                    </li>
                    <li>
                        <a href="invoices.php" class="<?php echo $current_page == 'invoices.php' ? 'active' : ''; ?>">
                            <i class="fas fa-file-invoice-dollar"></i> Invoices
                        </a>
                    </li>
                    <li>
                        <a href="reports.php" class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                            <i class="fas fa-chart-line"></i> Reports
                        </a>
                    </li>
                    <li>
                        <a href="users.php" class="<?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i> Users
                        </a>
                    </li>
                    <li>
                        <a href="activity_logs.php"
                            class="<?php echo $current_page == 'activity_logs.php' ? 'active' : ''; ?>">
                            <i class="fas fa-history"></i> Activity Log
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="supplies.php" class="<?php echo $current_page == 'supplies.php' ? 'active' : ''; ?>">
                            <i class="fas fa-truck-loading"></i> Supply Entry
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <header>
                <div class="page-title">
                    <!-- Page title via JavaScript or simple breadcrumb if needed -->
                </div>
                <div class="user-menu">
                    <span>
                        <i class="fas fa-user-circle" style="color: var(--text-muted); margin-right: 0.5rem;"></i>
                        <strong><?php echo htmlspecialchars($currentUser['name']); ?></strong>
                    </span>
                    <span class="badge"
                        style="background: rgba(0,0,0,0.05); padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; text-transform: uppercase;">
                        <?php echo htmlspecialchars($currentUser['role']); ?>
                    </span>
                    <a href="../logout.php" style="color: var(--error); font-size: 0.9rem; margin-left: 1rem;">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>
            <div class="container">