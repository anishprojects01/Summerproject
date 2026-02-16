<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

// Filters
$firm_id = isset($_GET['firm_id']) ? $_GET['firm_id'] : '';
$month = isset($_GET['month']) ? $_GET['month'] : '';

$sql = "
    SELECT i.*, c.name as client_name, u.full_name as generator_name 
    FROM invoices i 
    JOIN clients c ON i.firm_id = c.id 
    JOIN users u ON i.generated_by = u.id 
    WHERE 1=1
";
$params = [];

if ($firm_id) {
    $sql .= " AND i.firm_id = ?";
    $params[] = $firm_id;
}
if ($month) {
    $sql .= " AND i.month_year = ?";
    $params[] = $month;
}

$sql .= " ORDER BY i.generated_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $invoices = $stmt->fetchAll();

    // Fetch clients for filter
    $clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();

} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}
?>

<div class="page-header">
    <h2>Invoice Management</h2>
    <a href="invoice_generate.php" class="btn btn-primary"><i class="fas fa-magic"></i> Generate New Invoice</a>
</div>

<div class="card mb-4">
    <form method="GET" style="display: flex; gap: 1rem; align-items: end; flex-wrap: wrap;">
        <div class="form-group" style="margin-bottom: 0; min-width: 200px;">
            <label for="firm_id">Filter by Client</label>
            <select name="firm_id" id="firm_id">
                <option value="">All Clients</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client['id']; ?>" <?php echo $firm_id == $client['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($client['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="month">Filter by Month</label>
            <input type="month" name="month" id="month" value="<?php echo $month; ?>">
        </div>

        <button type="submit" class="btn btn-primary" style="height: 42px;">Search</button>
        <?php if ($firm_id || $month): ?>
            <a href="invoices.php" class="btn btn-danger"
                style="height: 42px; background-color: var(--secondary-color);">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Client Name</th>
                    <th>Month</th>
                    <th>Subtotal</th>
                    <th>VAT (13%)</th>
                    <th>Grand Total</th>
                    <th>Generated Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($invoices) > 0): ?>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td><strong>
                                    <?php echo htmlspecialchars($inv['invoice_no']); ?>
                                </strong></td>
                            <td>
                                <?php echo htmlspecialchars($inv['client_name']); ?>
                            </td>
                            <td>
                                <?php echo date('F Y', strtotime($inv['month_year'] . '-01')); ?>
                            </td>
                            <td>Rs.
                                <?php echo number_format($inv['subtotal'], 2); ?>
                            </td>
                            <td>Rs.
                                <?php echo number_format($inv['vat_amount'], 2); ?>
                            </td>
                            <td><strong>Rs.
                                    <?php echo number_format($inv['grand_total'], 2); ?>
                                </strong></td>
                            <td>
                                <?php echo date('Y-m-d', strtotime($inv['generated_at'])); ?>
                            </td>
                            <td>
                                <!-- Status Dropdown -->
                                <?php
                                $statusColors = [
                                    'Generated' => 'badge-secondary', // Gray
                                    'Sent' => 'badge-info',      // Blue
                                    'Paid' => 'badge-success',   // Green
                                    'Overdue' => 'badge-danger'   // Red
                                ];
                                $badgeClass = $statusColors[$inv['status']] ?? 'badge-secondary';
                                ?>
                                <select onchange="updateInvoiceStatus(<?php echo $inv['id']; ?>, this.value)"
                                    style="padding: 4px 8px; border-radius: 4px; border: 1px solid #cbd5e1; font-size: 0.85rem; background-color: white; cursor: pointer;">
                                    <option value="Generated" <?php echo $inv['status'] == 'Generated' ? 'selected' : ''; ?>>
                                        Generated</option>
                                    <option value="Sent" <?php echo $inv['status'] == 'Sent' ? 'selected' : ''; ?>>Sent</option>
                                    <option value="Paid" <?php echo $inv['status'] == 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                    <option value="Overdue" <?php echo $inv['status'] == 'Overdue' ? 'selected' : ''; ?>>Overdue
                                    </option>
                                </select>
                            </td>
                            <td>
                                <a href="invoice_view.php?id=<?php echo $inv['id']; ?>" class="btn btn-sm btn-primary"
                                    target="_blank">
                                    <i class="fas fa-eye"></i> View/Print
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center">No invoices found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function updateInvoiceStatus(id, newStatus) {
        // Optional: Add visual feedback (like disabling the select or showing a spinner)

        fetch('api/update_invoice_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id: id, status: newStatus })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Determine color for toast/notification (optional)
                    // For now, maybe just a console log or a small native toast if implemented
                    // alert('Status updated'); // Too intrusive, maybe just silence or a custom toast

                    // Visual feedback: briefly flash the row or input
                    // But since it's a select, the value is already changed by the user.
                    console.log('Invoice ' + id + ' updated to ' + newStatus);
                } else {
                    alert('Failed to update status: ' + (data.message || 'Unknown error'));
                    // Revert change if possible, or reload page
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating status');
            });
    }
</script>

<?php require_once '../includes/footer.php'; ?>