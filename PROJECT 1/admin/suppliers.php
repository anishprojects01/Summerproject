<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);

        echo "<script>window.location.href='suppliers.php?msg=deleted';</script>";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch Suppliers
try {
    $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY name ASC");
    $suppliers = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching suppliers: " . $e->getMessage());
}
?>

<div class="page-header">
    <h2>Manage Suppliers</h2>
    <a href="supplier_form.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Supplier</a>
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
                    <th>#</th>
                    <th>Supplier Name</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($suppliers) > 0): ?>
                    <?php foreach ($suppliers as $index => $supplier): ?>
                        <tr>
                            <td>
                                <?php echo $index + 1; ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($supplier['name']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($supplier['contact_person'] ?? '-'); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($supplier['phone'] ?? '-'); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($supplier['email'] ?? '-'); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($supplier['address']); ?>
                            </td>
                            <td>
                                <a href="supplier_form.php?id=<?php echo $supplier['id']; ?>" class="btn btn-sm btn-primary"
                                    style="margin-right: 5px;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="suppliers.php?delete=<?php echo $supplier['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Are you sure you want to delete this supplier?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No suppliers found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>