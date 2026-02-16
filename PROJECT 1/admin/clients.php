<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
        $stmt->execute([$id]);

        echo "<script>window.location.href='clients.php?msg=deleted';</script>";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch Clients
try {
    $stmt = $pdo->query("SELECT * FROM clients ORDER BY name ASC");
    $clients = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching clients: " . $e->getMessage());
}
?>

<div class="page-header">
    <h2>Manage Clients</h2>
    <a href="client_form.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Client</a>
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
                    <th>Client Name</th>
                    <th>Address</th>
                    <th>Phone</th>
                    <th>VAT Number</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($clients) > 0): ?>
                    <?php foreach ($clients as $index => $client): ?>
                        <tr>
                            <td>
                                <?php echo $index + 1; ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($client['name']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($client['address']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($client['phone']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($client['vat_number']); ?>
                            </td>
                            <td>
                                <a href="client_form.php?id=<?php echo $client['id']; ?>" class="btn btn-sm btn-primary"
                                    style="margin-right: 5px;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="clients.php?delete=<?php echo $client['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Are you sure you want to delete this client?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No clients found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>