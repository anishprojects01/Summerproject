<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkLogin(); // Both admin and staff can access, but we'll restrict if needed. 
// For admin/supplies.php, usually admin access.
if (getCurrentUser()['role'] !== 'admin' && strpos($_SERVER['PHP_SELF'], 'admin') !== false) {
    checkRole('admin');
}

$error = '';
$success = '';

// Initialize variables to avoid undefined warnings
$firm_id = '';
$product_id = '';
$quantity = '';
$rate = '';
$cost_price = '';
$amount = '';
$supply_date = date('Y-m-d');

// Handle Supply Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firm_id = $_POST['firm_id']; // keeping column name for now as per schema
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $supply_date = $_POST['supply_date'];

    // Fetch current rate and cost
    $stmt = $pdo->prepare("SELECT rate, default_cost_price FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        $error = "Invalid product selected.";
    } elseif ($quantity <= 0) {
        $error = "Quantity must be greater than zero.";
    } else {
        // Use posted rate if manually changed, or logic handling
        // But for security, if contract exists, we might want to enforce it server-side too. 
        // For now, trust the POST rate as it might be manually adjusted if no contract.
        $rate = $_POST['rate'];
        $cost_price = $_POST['cost_price'];
        $amount = $quantity * $rate;
        $created_by = $_SESSION['user_id'];

        try {
            $stmt = $pdo->prepare("INSERT INTO supplies (firm_id, product_id, quantity, rate, cost_price, amount, supply_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$firm_id, $product_id, $quantity, $rate, $cost_price, $amount, $supply_date, $created_by]);
            
            $success = "Supply entry added successfully.";
            
            // Log Activity
            logActivity($pdo, 'Create', 'Supply', "Added supply for Product ID: $product_id, Qty: $quantity");
            
            // Reset form
            $firm_id = '';
            $product_id = '';
            $quantity = '';
            $rate = '';
            $amount = 0;
            $supply_date = date('Y-m-d');
            $success = '';
            $error = '';
            $cost_price = 0; // Initialize cost_price if needed for display
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch Clients and Products for Dropdowns
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
$products = $pdo->query("SELECT id, name, unit, rate FROM products ORDER BY name")->fetchAll();

// Fetch Recent Supplies (Update query to include cost_price if needed for display, otherwise keep as is)
$recent_supplies = $pdo->query("
    SELECT s.*, c.name as client_name, p.name as product_name, p.unit, u.username 
    FROM supplies s 
    JOIN clients c ON s.firm_id = c.id 
    JOIN products p ON s.product_id = p.id 
    JOIN users u ON s.created_by = u.id 
    ORDER BY s.created_at DESC LIMIT 20
")->fetchAll();
?>

<div class="page-header">
    <h2>Daily Supply Entry</h2>
</div>

<div class="card">
    <?php if ($success): ?>
        <div class="alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-grid grid-2">
            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?php echo $supply_date; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="firm_id">Select Client Store</label>
                <select name="firm_id" id="firm_id" required onchange="checkContract()">
                    <option value="">-- Select Client --</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?php echo $client['id']; ?>" <?php echo $firm_id == $client['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($client['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid grid-3">
            <div class="form-group">
                <label for="product_id">Product</label>
                <select name="product_id" id="product_id" required onchange="updateProductDetails()">
                    <option value="">-- Select Product --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['id']; ?>" 
                                data-unit="<?php echo $product['unit']; ?>"
                                data-rate="<?php echo $product['rate']; ?>"
                                <?php echo $product_id == $product['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($product['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity (<span id="unit-display">Unit</span>)</label>
                <input type="number" step="0.01" id="quantity" name="quantity" value="<?php echo $quantity; ?>" 
                       required oninput="calculateAmount()">
            </div>

            <div class="form-group">
                <label for="cost_price">Supplier Cost (Rs.)</label>
                <input type="number" step="0.01" id="cost_price" name="cost_price" value="<?php echo $cost_price; ?>" 
                       required>
                <small class="text-muted" style="font-size: 0.75rem;">Buying Price</small>
            </div>
        </div>

        <div class="form-grid grid-2">
            <div class="form-group">
                <label for="rate">Sell Rate (Rs.) <span id="contract_msg" class="badge badge-success" style="font-size: 0.7em; margin-left: 5px;"></span></label>
                <input type="number" step="0.01" id="rate" name="rate" value="<?php echo $rate; ?>" 
                       required oninput="calculateAmount()">
            </div>

            <div class="form-group">
                <label for="amount">Total Amount (Rs.)</label>
                <input type="text" id="amount" name="amount" value="<?php echo $amount; ?>" readonly 
                       style="background-color: #f3f4f6; font-weight: bold;">
            </div>
        </div>

        <div class="text-right" style="margin-top: 1rem;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Add Entry
            </button>
        </div>
    </form>
</div>

<div class="page-header" style="margin-top: 2rem;">
    <h2>Recent Entries</h2>
</div>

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
                    <th>Entry By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($recent_supplies) > 0): ?>
                    <?php foreach ($recent_supplies as $supply): ?>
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
                            <td><span class="badge badge-success">
                                    <?php echo htmlspecialchars($supply['username']); ?>
                                </span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No recent supplies found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function updateProductDetails() {
        const productSelect = document.getElementById('product_id');
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        const defaultRate = selectedOption.getAttribute('data-rate');
        const defaultCost = selectedOption.getAttribute('data-cost');
        const unit = selectedOption.getAttribute('data-unit');

        document.getElementById('unit_display').innerText = unit ? unit : '';
        document.getElementById('cost_price').value = defaultCost;

        // Only set rate if not locked by contract (which is handled by checkContract)
        // But checkContract also depends on Product. So let's call checkContract.
        // For now, set default first, then check contract override.
        // We only set default rate if valid and no contract active.

        if (defaultRate) {
            // If contract is NOT active, we might want to auto-fill default. 
            // Logic: Check contract. If found, use that. If not, use default.
        }

        checkContract();
    }

    function calculateAmount() {
        const rate = parseFloat(document.getElementById('rate').value) || 0;
        const quantity = parseFloat(document.getElementById('quantity').value) || 0;

        if (quantity < 0) {
            document.getElementById('quantity').value = 0;
            return;
        }

        const total = rate * quantity;
        document.getElementById('amount').value = total.toFixed(2);
    }

    function checkContract() {
        const clientId = document.getElementById('firm_id').value;
        const productId = document.getElementById('product_id').value;
        const rateInput = document.getElementById('rate');
        const msgSpan = document.getElementById('contract_msg');

        // Reset defaults
        rateInput.readOnly = false;
        rateInput.style.backgroundColor = "white";
        msgSpan.innerText = "";

        if (clientId && productId) {
            fetch(`api/get_contract_rate.php?client_id=${clientId}&product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.found) {
                        rateInput.value = data.rate;
                        rateInput.readOnly = true;
                        rateInput.style.backgroundColor = "#f0fdf4"; // Light green
                        msgSpan.innerText = "Contract Active ✔";
                        calculateAmount();
                    } else {
                        // If no contract, use product default rate if field is empty or was previous contract rate? 
                        // It's safer to just set default rate from product data attribute
                        const productSelect = document.getElementById('product_id');
                        const selectedOption = productSelect.options[productSelect.selectedIndex];
                        const defaultRate = selectedOption.getAttribute('data-rate');
                        if (defaultRate && !rateInput.value) {
                            rateInput.value = defaultRate;
                        }
                        calculateAmount();
                    }
                })
                .catch(err => console.error(err));
        } else {
            // If missing selections, maybe set default rate
            const productSelect = document.getElementById('product_id');
            const selectedOption = productSelect.options[productSelect.selectedIndex];
            const defaultRate = selectedOption.getAttribute('data-rate');
            if (defaultRate) rateInput.value = defaultRate;
            calculateAmount();
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>