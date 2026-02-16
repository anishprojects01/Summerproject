<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

if (!isset($_GET['id'])) {
    die("Invalid Request");
}

$tender_id = $_GET['id'];
$error = '';
$success = '';

// Fetch Tender Info
$stmt = $pdo->prepare("SELECT t.*, c.name as client_name FROM tenders t JOIN clients c ON t.client_id = c.id WHERE t.id = ?");
$stmt->execute([$tender_id]);
$tender = $stmt->fetch();

if (!$tender) {
    die("Tender not found");
}

// Handle Add Item
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
    $product_id = $_POST['product_id'];
    $supplier_id = !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null;
    $supplier_cost = !empty($_POST['supplier_cost']) ? $_POST['supplier_cost'] : 0;
    $margin_percent = !empty($_POST['margin_percent']) ? $_POST['margin_percent'] : 0;
    $estimated_qty = !empty($_POST['estimated_qty']) ? $_POST['estimated_qty'] : 1; // Default to 1 if empty

    // Calculate final price logic
    // If supplier cost given, add margin. 
    // Bid Price = Supplier Cost + (Supplier Cost * Margin / 100)

    $margin_amount = ($supplier_cost * $margin_percent) / 100;
    $final_bid_price = $supplier_cost + $margin_amount;

    // Allow manual override if user entered a specific bid price? 
    // For now, let's trust the formula or add an override field later. 
    // Actually, user might want to set a fixed price. Let's start with auto-calc.

    try {
        $stmt = $pdo->prepare("INSERT INTO tender_items (tender_id, product_id, supplier_id, supplier_cost, margin_percent, margin_amount, final_bid_price, estimated_qty) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tender_id, $product_id, $supplier_id, $supplier_cost, $margin_percent, $margin_amount, $final_bid_price, $estimated_qty]);
        $success = "Item added to tender.";
    } catch (PDOException $e) {
        $error = "Error adding item: " . $e->getMessage();
    }
}

// Handle Delete Item
if (isset($_GET['delete_item'])) {
    $item_id = $_GET['delete_item'];
    $pdo->prepare("DELETE FROM tender_items WHERE id = ?")->execute([$item_id]);
    echo "<script>window.location.href='tender_details.php?id=$tender_id';</script>";
}

// Fetch Tender Items
$items_stmt = $pdo->prepare("
    SELECT ti.*, p.name as product_name, p.unit, s.name as supplier_name 
    FROM tender_items ti 
    JOIN products p ON ti.product_id = p.id 
    LEFT JOIN suppliers s ON ti.supplier_id = s.id 
    WHERE ti.tender_id = ?
");
$items_stmt->execute([$tender_id]);
$items = $items_stmt->fetchAll();

// Fetch Products & Suppliers for Dropdowns
$products = $pdo->query("SELECT id, name, default_cost_price FROM products ORDER BY name")->fetchAll();
$suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();
?>

<div class="page-header">
    <div style="flex:1;">
        <h2>Tender Costing: <?php echo htmlspecialchars($tender['title']); ?></h2>
        <p class="text-muted">Client: <?php echo htmlspecialchars($tender['client_name']); ?> | Status: <span
                class="badge badge-info"><?php echo $tender['status']; ?></span></p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="tenders.php" class="btn btn-secondary" style="background-color: #64748b; color:white;">Back to List</a>
        <?php if ($tender['status'] == 'Won'): ?>
            <a href="invoice_generate.php?tender_id=<?php echo $tender['id']; ?>" class="btn btn-success"
                style="background-color: #10b981; color:white;"><i class="fas fa-file-invoice"></i> Generate Invoice</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Add New Item / Costing Form -->
<div class="card mb-4" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
    <h3 style="margin-top: 0; font-size: 1.1rem; margin-bottom: 1rem;">Add Product & Calculate Cost</h3>
    <form method="POST" action="" class="grid-cards"
        style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; align-items: end;">
        <input type="hidden" name="add_item" value="1">

        <div class="form-group" style="margin-bottom:0;">
            <label>Product</label>
            <select name="product_id" id="product_id" required onchange="fetchDefaultCost(this)">
                <option value="">Select Product</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?php echo $p['id']; ?>" data-cost="<?php echo $p['default_cost_price']; ?>">
                        <?php echo htmlspecialchars($p['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label>Supplier (Optional)</label>
            <select name="supplier_id">
                <option value="">Link Later / Unknown</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label>Cost Price (Rs.)</label>
            <input type="number" step="0.01" name="supplier_cost" id="supplier_cost" required placeholder="Buy Price"
                oninput="calcMargin()">
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label>Margin (%)</label>
            <input type="number" step="0.01" name="margin_percent" id="margin_percent" value="20" required
                oninput="calcMargin()">
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label>Tentative Qty</label>
            <input type="number" step="1" name="estimated_qty" id="estimated_qty" value="1" required
                oninput="calcMargin()">
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label>Final Bid Price / Total</label>
            <input type="text" id="final_bid_display" readonly
                style="background: #e2e8f0; font-weight: bold; font-size: 0.9em;">
            <small id="total_row_display" style="display:block; color:#059669; font-weight:bold;"></small>
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <button type="submit" class="btn btn-primary" style="width: 100%;">Add Item</button>
        </div>
    </form>

    <!-- Supplier Comparison Matrix -->
    <div id="supplier-comparison"
        style="margin-top: 1rem; padding: 1rem; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 6px; display: none;">
        <h4
            style="margin-top: 0; font-size: 0.95rem; color: #92400e; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-search-dollar"></i> Supplier Price History
            <span id="comp-product-name" style="font-weight: normal; color: #555;"></span>
        </h4>
        <div style="overflow-x: auto;">
            <table class="table-sm" style="width: 100%; font-size: 0.85rem;">
                <thead>
                    <tr style="background: rgba(255,255,255,0.5);">
                        <th style="padding: 4px 8px;">Supplier</th>
                        <th style="padding: 4px 8px;">Last Cost Price</th>
                        <th style="padding: 4px 8px;">Date</th>
                    </tr>
                </thead>
                <tbody id="comp-table-body">
                    <!-- Loaded via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Items List -->
<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Linked Supplier</th>
                    <th>Cost Price</th>
                    <th>Margin</th>
                    <th>Bid Price</th>
                    <th>Est. Qty</th>
                    <th>Total Value</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($items) > 0): ?>
                    <?php
                    $total_bid = 0;
                    $total_cost = 0;
                    $grand_total_value = 0;
                    ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $qty = $item['estimated_qty'] ?: 1; // Fallback to 1
                        $row_total = $item['final_bid_price'] * $qty;

                        $total_bid += $item['final_bid_price'];
                        $total_cost += $item['supplier_cost'];
                        $grand_total_value += $row_total;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['product_name']); ?> (<?php echo $item['unit']; ?>)</td>
                            <td><?php echo $item['supplier_name'] ? htmlspecialchars($item['supplier_name']) : '<span class="text-muted">-</span>'; ?>
                            </td>
                            <td>Rs. <?php echo number_format($item['supplier_cost'], 2); ?></td>
                            <td>
                                <?php echo $item['margin_percent']; ?>%
                                <small class="text-muted">(Rs. <?php echo number_format($item['margin_amount'], 2); ?>)</small>
                            </td>
                            <td style="font-weight: bold; color: #15803d;">Rs.
                                <?php echo number_format($item['final_bid_price'], 2); ?>
                            </td>
                            <td><?php echo number_format($qty); ?></td>
                            <td style="font-weight: bold;">Rs. <?php echo number_format($row_total, 2); ?></td>
                            <td>
                                <a href="tender_details.php?id=<?php echo $tender_id; ?>&delete_item=<?php echo $item['id']; ?>"
                                    class="text-danger" onclick="return confirm('Remove this item?')"><i
                                        class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="background: #f8fafc; font-weight: bold; border-top: 2px solid #cbd5e1;">
                        <td colspan="6" class="text-right" style="font-size: 1.1em;">Total Tender Value:</td>
                        <td style="font-size: 1.1em; color: #059669;">Rs.
                            <?php echo number_format($grand_total_value, 2); ?></td>
                        <td></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center">No items added to this tender yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function fetchDefaultCost(select) {
        const cost = select.options[select.selectedIndex].getAttribute('data-cost');
        if (cost) {
            document.getElementById('supplier_cost').value = cost;
            calcMargin();
        }

        // Fetch Supplier History
        fetchSupplierHistory(select.value, select.options[select.selectedIndex].text);
    }

    function fetchSupplierHistory(productId, productName) {
        const container = document.getElementById('supplier-comparison');
        const tbody = document.getElementById('comp-table-body');
        const nameSpan = document.getElementById('comp-product-name');

        if (!productId) {
            container.style.display = 'none';
            return;
        }

        container.style.display = 'block';
        nameSpan.innerText = `for ${productName}`;
        tbody.innerHTML = '<tr><td colspan="3">Loading...</td></tr>';

        fetch(`api/get_supplier_history.php?product_id=${productId}`)
            .then(res => res.json())
            .then(data => {
                tbody.innerHTML = '';
                if (data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No history found.</td></tr>';
                    return;
                }

                // Sort by cost to find cheapest
                data.sort((a, b) => parseFloat(a.supplier_cost) - parseFloat(b.supplier_cost));

                data.forEach((row, index) => {
                    const isCheapest = index === 0;
                    const rowStyle = isCheapest ? 'background-color: #d1fae5; font-weight: bold;' : '';
                    const icon = isCheapest ? '<i class="fas fa-check-circle text-success"></i> ' : '';

                    const tr = `
                        <tr style="${rowStyle}">
                            <td style="padding: 4px 8px;">${icon}${row.supplier_name || 'Restock'}</td>
                            <td style="padding: 4px 8px;">Rs. ${parseFloat(row.supplier_cost).toFixed(2)}</td>
                            <td style="padding: 4px 8px; color: #666;">${new Date(row.created_at).toLocaleDateString()}</td>
                        </tr>
                    `;
                    tbody.innerHTML += tr;
                });
            })
            .catch(err => {
                console.error(err);
                tbody.innerHTML = '<tr><td colspan="3" class="text-danger">Error loading data</td></tr>';
            });
    }

    function calcMargin() {
        const cost = parseFloat(document.getElementById('supplier_cost').value) || 0;
        const marginPct = parseFloat(document.getElementById('margin_percent').value) || 0;
        const qty = parseFloat(document.getElementById('estimated_qty').value) || 1;

        const marginAmount = (cost * marginPct) / 100;
        const finalPrice = cost + marginAmount;
        const totalRowIndex = finalPrice * qty;

        document.getElementById('final_bid_display').value = 'Rs. ' + finalPrice.toFixed(2);
        document.getElementById('total_row_display').innerText = 'Total: Rs. ' + totalRowIndex.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>

<?php require_once '../includes/footer.php'; ?>