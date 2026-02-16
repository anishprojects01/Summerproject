<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('staff');

$error = '';
$success = '';

// Handle Supply Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firm_id = $_POST['firm_id'];
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $supply_date = $_POST['supply_date'];

    // Fetch current rate
    $stmt = $pdo->prepare("SELECT rate FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if ($product && $quantity > 0) {
        $rate = $product['rate'];
        $amount = $quantity * $rate;
        $created_by = $_SESSION['user_id'];

        try {
            $stmt = $pdo->prepare("INSERT INTO supplies (firm_id, product_id, quantity, rate, amount, supply_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$firm_id, $product_id, $quantity, $rate, $amount, $supply_date, $created_by]);
            $success = "Supply added successfully!";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Invalid product or quantity.";
    }
}

// Fetch Clients and Products for Dropdowns
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
$products = $pdo->query("SELECT id, name, unit, rate FROM products ORDER BY name")->fetchAll();

// Fetch Recent Supplies (Only by this staff or all? Usually staff sees their own or all. Let's show all for transparency in small firms, or restrict. Prompt says 'view invoices only' for invoices, doesn't specify supplies. I'll show their own recent entries.)
$user_id = $_SESSION['user_id'];
$recent_supplies = $pdo->prepare("
    SELECT s.*, c.name as client_name, p.name as product_name, p.unit 
    FROM supplies s 
    JOIN clients c ON s.firm_id = c.id 
    JOIN products p ON s.product_id = p.id 
    WHERE s.created_by = ?
    ORDER BY s.created_at DESC LIMIT 20
");
$recent_supplies->execute([$user_id]);
$supplies = $recent_supplies->fetchAll();
?>

<div class="page-header">
    <h2>Daily Supply Entry</h2>
</div>

<?php if ($error): ?>
    <div class="alert"
        style="background-color: #fee2e2; color: #991b1b; padding: 1rem; margin-bottom: 1rem; border-radius: 0.5rem;">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert"
        style="background-color: #dcfce7; color: #166534; padding: 1rem; margin-bottom: 1rem; border-radius: 0.5rem;">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <form method="POST" action="" id="supplyForm">
        <div class="grid-cards"
            style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 0;">
            <div class="form-group">
                <label for="firm_id">Select Client *</label>
                <select name="firm_id" id="firm_id" required>
                    <option value="">-- Choose Client --</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?php echo $client['id']; ?>">
                            <?php echo htmlspecialchars($client['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="product_id">Select Product *</label>
                <select name="product_id" id="product_id" required onchange="updateRate()">
                    <option value="" data-rate="0" data-unit="">-- Choose Product --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['id']; ?>" data-rate="<?php echo $product['rate']; ?>"
                            data-unit="<?php echo $product['unit']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?> (Rs.
                            <?php echo $product['rate']; ?>/
                            <?php echo $product['unit']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <input type="number" step="0.01" name="quantity" id="quantity" required oninput="calculateAmount()"
                        placeholder="0.00">
                    <span id="unit_display" style="font-weight: bold; color: var(--text-muted);"></span>
                </div>
            </div>

            <div class="form-group">
                <label for="amount">Total Amount (Rs.)</label>
                <input type="text" id="amount" readonly style="background-color: #f1f5f9;">
            </div>

            <div class="form-group">
                <label for="supply_date">Date *</label>
                <input type="date" name="supply_date" id="supply_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div class="text-right mt-4">
            <button type="submit" class="btn btn-primary">Add Supply Entry</button>
        </div>
    </form>
</div>

<h3>My Recent Entries</h3>
<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Rate</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($supplies) > 0): ?>
                    <?php foreach ($supplies as $supply): ?>
                        <tr>
                            <td>
                                <?php echo date('M d, Y', strtotime($supply['supply_date'])); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($supply['client_name']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($supply['product_name']); ?>
                            </td>
                            <td>
                                <?php echo $supply['quantity'] . ' ' . $supply['unit']; ?>
                            </td>
                            <td>
                                <?php echo number_format($supply['rate'], 2); ?>
                            </td>
                            <td>
                                <?php echo number_format($supply['amount'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No recent supplies found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function updateRate() {
        const productSelect = document.getElementById('product_id');
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        const rate = selectedOption.getAttribute('data-rate');
        const unit = selectedOption.getAttribute('data-unit');

        document.getElementById('unit_display').innerText = unit ? unit : '';
        calculateAmount();
    }

    function calculateAmount() {
        const productSelect = document.getElementById('product_id');
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        const rate = parseFloat(selectedOption.getAttribute('data-rate')) || 0;
        const quantity = parseFloat(document.getElementById('quantity').value) || 0;

        if (quantity < 0) {
            document.getElementById('quantity').value = 0;
            return;
        }

        const total = rate * quantity;
        document.getElementById('amount').value = total.toFixed(2);
    }
</script>

<?php require_once '../includes/footer.php'; ?>