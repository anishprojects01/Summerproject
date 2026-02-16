<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

$id = '';
$name = '';
$unit = 'kg';
$rate = '';
$default_cost_price = '';
$is_edit = false;
$error = '';

if (isset($_GET['id'])) {
    $is_edit = true;
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if ($product) {
        $name = $product['name'];
        $unit = $product['unit'];
        $rate = $product['rate'];
        $default_cost_price = $product['default_cost_price'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $unit = trim($_POST['unit']);
    $rate = trim($_POST['rate']);
    $default_cost_price = trim($_POST['default_cost_price']);

    if (empty($name) || empty($rate)) {
        $error = "Name and Rate are required.";
    } elseif (!is_numeric($rate) || $rate <= 0) {
        $error = "Rate must be greater than zero.";
    } elseif (!is_numeric($default_cost_price) && $default_cost_price != '') {
        $error = "Cost Price must be a number.";
    } elseif ($default_cost_price < 0) {
        $error = "Cost Price cannot be negative.";
    } else {
        try {
            if ($is_edit) {
                $stmt = $pdo->prepare("UPDATE products SET name=?, unit=?, rate=?, default_cost_price=? WHERE id=?");
                $stmt->execute([$name, $unit, $rate, $default_cost_price, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (name, unit, rate, default_cost_price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $unit, $rate, $default_cost_price]);
            }
            echo "<script>window.location.href='products.php';</script>";
            exit();
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<div class="page-header">
    <h2>
        <?php echo $is_edit ? 'Edit Product' : 'Add New Product'; ?>
    </h2>
    <a href="products.php" class="btn btn-primary" style="background-color: var(--secondary-color);">Back to List</a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <?php if ($error): ?>
        <div class="alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
        </div>

        <div class="form-group">
            <label for="unit">Unit *</label>
            <select id="unit" name="unit" required>
                <option value="kg" <?php echo $unit == 'kg' ? 'selected' : ''; ?>>kg</option>
                <option value="pcs" <?php echo $unit == 'pcs' ? 'selected' : ''; ?>>pcs</option>
                <option value="dozen" <?php echo $unit == 'dozen' ? 'selected' : ''; ?>>dozen</option>
                <option value="box" <?php echo $unit == 'box' ? 'selected' : ''; ?>>box</option>
            </select>
        </div>

        <div class="form-group">
            <label for="rate">Rate (Rs.) *</label>
            <input type="number" step="0.01" min="0.01" id="rate" name="rate"
                value="<?php echo htmlspecialchars($rate); ?>" required>
        </div>

        <div class="form-group">
            <label for="default_cost_price">Default Cost Price (Rs.)</label>
            <input type="number" step="0.01" min="0" id="default_cost_price" name="default_cost_price"
                value="<?php echo htmlspecialchars($default_cost_price); ?>">
            <small style="color: var(--text-muted); display: block; margin-top: 5px;">Base market rate
                (optional)</small>
        </div>

        <div class="text-right">
            <button type="submit" class="btn btn-primary">
                <?php echo $is_edit ? 'Update Product' : 'Save Product'; ?>
            </button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>