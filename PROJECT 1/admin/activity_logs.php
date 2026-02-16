<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

// Fetch Logs
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

try {
    // Get total count
    $count_stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs");
    $total_logs = $count_stmt->fetchColumn();
    $total_pages = ceil($total_logs / $per_page);

    // Get logs with user details
    $stmt = $pdo->prepare("
        SELECT l.*, u.username, u.role 
        FROM activity_logs l 
        LEFT JOIN users u ON l.user_id = u.id 
        ORDER BY l.created_at DESC 
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Error fetching logs: " . $e->getMessage();
}
?>

<div class="page-header">
    <div class="page-title">
        <h1>Activity Logs</h1>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert-error">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date/Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($logs) > 0): ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td style="white-space: nowrap;">
                                <?php echo date('M d, Y H:i', strtotime($log['created_at'])); ?>
                            </td>
                            <td>
                                <?php if ($log['username']): ?>
                                    <span class="badge badge-info">
                                        <?php echo htmlspecialchars($log['username']); ?>
                                        <small>(
                                            <?php echo $log['role']; ?>)
                                        </small>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">System/Unknown</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: var(--text-main);">
                                    <?php echo htmlspecialchars($log['action_type']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-warning" style="background: #fef3c7; color: #92400e;">
                                    <?php echo htmlspecialchars($log['target_entity']); ?>
                                </span>
                            </td>
                            <td>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($log['details']); ?>
                                </small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">No activity logs found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div style="margin-top: 1rem; display: flex; justify-content: flex-end; gap: 0.5rem;">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>" class="btn btn-sm btn-secondary">Previous</a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <a href="?page=<?php echo $i; ?>"
                    class="btn btn-sm <?php echo $i == $page ? 'btn-primary' : 'btn-secondary'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>" class="btn btn-sm btn-secondary">Next</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>