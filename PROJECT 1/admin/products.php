<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        echo "<script>window.location.href='products.php?msg=deleted';</script>";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch Products
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY name ASC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching products: " . $e->getMessage());
}
?>

<div class="page-header">
    <h2>Manage Products</h2>
    <a href="product_form.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Product</a>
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
                    <th>Product Name</th>
                    <th>Unit</th>
                    <th>Rate (Rs.)</th>
                    <th>Default Cost Price (Rs.)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $index => $product): ?>
                        <tr>
                            <td>
                                <?php echo $index + 1; ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($product['name']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($product['unit']); ?>
                            </td>
                            <td>
                                <?php echo number_format($product['rate'], 2); ?>
                            </td>
                            <td>
                                <?php echo number_format($product['default_cost_price'], 2); ?>
                            </td>
                            <td>
                                <a href="product_form.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary"
                                    style="margin-right: 5px;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Are you sure you want to delete this product?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">No products found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>