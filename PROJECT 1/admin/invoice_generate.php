<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

$error = '';
$success = '';

// Check if linked from a Tender
$pre_tender_id = isset($_GET['tender_id']) ? $_GET['tender_id'] : '';

// Fetch Clients & Won Tenders for Dropdown
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
$tenders = $pdo->query("SELECT id, title, client_id, status FROM tenders WHERE status = 'Won' ORDER BY created_at DESC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Mode could be 'monthly' (legacy) or 'tender' (new)
    $mode = isset($_POST['mode']) ? $_POST['mode'] : 'monthly';

    // Legacy Monthly Invoice
    if ($mode === 'monthly') {
        $firm_id = $_POST['firm_id'];
        $month = $_POST['month']; // Format YYYY-MM

        if (empty($firm_id) || empty($month)) {
            $error = "Please select both Client and Month.";
        } else {
            try {
                // Check duplicate
                $stmt = $pdo->prepare("SELECT id FROM invoices WHERE firm_id = ? AND month_year = ? AND tender_id IS NULL");
                $stmt->execute([$firm_id, $month]);
                if ($stmt->fetch()) {
                    $error = "Invoice for this client and month already exists.";
                } else {
                    // Calculate Subtotal from Supplies
                    list($year, $month_num) = explode('-', $month);
                    $stmt = $pdo->prepare("
                        SELECT SUM(amount) FROM supplies 
                        WHERE firm_id = ? AND YEAR(supply_date) = ? AND MONTH(supply_date) = ?
                    ");
                    $stmt->execute([$firm_id, $year, $month_num]);
                    $subtotal = $stmt->fetchColumn() ?: 0;

                    if ($subtotal > 0) {
                        $vat_rate = 0.13;
                        $vat_amount = $subtotal * $vat_rate;
                        $grand_total = $subtotal + $vat_amount;
                        $invoice_no = "INV-" . str_replace('-', '', $month) . "-" . $firm_id . "-" . rand(100, 999);

                        $stmt = $pdo->prepare("
                            INSERT INTO invoices (invoice_no, firm_id, month_year, subtotal, vat_amount, grand_total, generated_by) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$invoice_no, $firm_id, $month, $subtotal, $vat_amount, $grand_total, $_SESSION['user_id']]);
                        $success = "Monthly Invoice generated successfully! <a href='invoices.php'>View List</a>";
                    } else {
                        $error = "No supplies found for this client in " . date('F Y', strtotime($month . '-01'));
                    }
                }
            } catch (PDOException $e) {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
    // New Tender Invoice
    elseif ($mode === 'tender') {
        $tender_id = $_POST['tender_id'];
        $month = date('Y-m'); // Default to current month for record keeping

        if (empty($tender_id)) {
            $error = "Please select a Tender.";
        } else {
            try {
                // Fetch Tender Details
                $stmt = $pdo->prepare("SELECT * FROM tenders WHERE id = ?");
                $stmt->execute([$tender_id]);
                $tender = $stmt->fetch();

                if (!$tender) {
                    $error = "Invalid Tender.";
                } else {
                    $firm_id = $tender['client_id']; // This is the client

                    // Check duplicate for this tender?
                    // Maybe allow multiple invoices? For now, assume one invoice per tender.
                    $check = $pdo->prepare("SELECT id FROM invoices WHERE tender_id = ?");
                    $check->execute([$tender_id]);
                    if ($check->fetch()) {
                        $error = "Invoice already exists for this tender.";
                    } else {
                        // Calculate Total from Tender Items
                        $stmt = $pdo->prepare("SELECT SUM(final_bid_price * estimated_qty) FROM tender_items WHERE tender_id = ?");
                        $stmt->execute([$tender_id]);
                        $subtotal = $stmt->fetchColumn() ?: 0;

                        // NOTE: Tender Bid Price usually is inclusive or exclusive? 
                        // Assuming Bid Price is BEFORE VAT.
                        $vat_rate = 0.13;
                        $vat_amount = $subtotal * $vat_rate;
                        $grand_total = $subtotal + $vat_amount;

                        $invoice_no = "TINV-" . $tender_id . "-" . date('ymd') . "-" . rand(100, 999);

                        $stmt = $pdo->prepare("
                            INSERT INTO invoices (invoice_no, firm_id, tender_id, month_year, subtotal, vat_amount, grand_total, generated_by) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$invoice_no, $firm_id, $tender_id, $month, $subtotal, $vat_amount, $grand_total, $_SESSION['user_id']]);
                        $success = "Tender Invoice generated successfully! <a href='invoices.php'>View List</a>";
                    }
                }
            } catch (PDOException $e) {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="page-header">
    <h2>Generate Invoice</h2>
    <a href="invoices.php" class="btn btn-primary" style="background-color: var(--secondary-color);">Back to List</a>
</div>

<div class="card"
    style="max-width: 700px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);">
    <?php if ($error): ?>
        <div class="alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert"
            style="background-color: #dcfce7; color: #166534; padding: 1rem; margin-bottom: 1rem; border-radius: 0.5rem; text-align: center;">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <!-- Segmented Control for Mode Switching -->
    <div style="display:flex; justify-content:center; margin-bottom: 2rem;">
        <div style="display:flex; background:#f1f5f9; border-radius:999px; padding:0.35rem; border: 1px solid #e2e8f0;">
            <button type="button" onclick="switchMode('tender')" id="btn-tender"
                style="border:none; background:transparent; padding: 0.6rem 1.5rem; border-radius:999px; font-weight:600; cursor:pointer; transition:all 0.2s; color: var(--text-muted);">
                From Tender
            </button>
            <button type="button" onclick="switchMode('monthly')" id="btn-monthly"
                style="border:none; background:transparent; padding: 0.6rem 1.5rem; border-radius:999px; font-weight:600; cursor:pointer; transition:all 0.2s; color: var(--text-muted);">
                From Daily Supplies
            </button>
        </div>
    </div>

    <form method="POST" action="">
        <input type="hidden" name="mode" id="mode_input" value="<?php echo $pre_tender_id ? 'tender' : 'tender'; ?>">

        <!-- Tender Section -->
        <div id="section-tender">
            <div class="form-group">
                <label for="tender_id" style="font-weight: 600; margin-bottom: 0.5rem; display: block;">Select Won
                    Tender *</label>
                <select name="tender_id" id="tender_id"
                    style="width: 100%; padding: 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background-color: #fff;">
                    <option value="">-- Choose Tender --</option>
                    <?php foreach ($tenders as $tender): ?>
                        <option value="<?php echo $tender['id']; ?>" <?php echo $pre_tender_id == $tender['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($tender['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted" style="display: block; margin-top: 0.5rem;">Only 'Won' tenders appear
                    here.</small>
            </div>

            <div
                style="display: flex; gap: 1rem; padding: 1rem; background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 0.5rem; margin-top: 1.5rem; align-items: flex-start;">
                <div style="color: #2563eb; margin-top: 2px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                </div>
                <div style="font-size: 0.9rem; color: #1e40af; line-height: 1.5;">
                    Generating invoice from a Tender will pull all items and their Final Bid Prices as agreed in the
                    contract.
                </div>
            </div>
        </div>

        <!-- Monthly Section -->
        <div id="section-monthly" style="display:none;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="firm_id" style="font-weight: 600; margin-bottom: 0.5rem; display: block;">Select Client
                        *</label>
                    <select name="firm_id" id="firm_id"
                        style="width: 100%; padding: 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background-color: #fff;">
                        <option value="">-- Choose Client --</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['id']; ?>">
                                <?php echo htmlspecialchars($client['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="month" style="font-weight: 600; margin-bottom: 0.5rem; display: block;">Select Month
                        *</label>
                    <input type="month" name="month" id="month" value="<?php echo date('Y-m'); ?>"
                        style="width: 100%; padding: 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background-color: #fff;">
                </div>
            </div>

            <div
                style="display: flex; gap: 1rem; padding: 1rem; background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.5rem; align-items: flex-start;">
                <div style="color: #16a34a; margin-top: 2px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                </div>
                <div style="font-size: 0.9rem; color: #166534; line-height: 1.5;">
                    This will calculate the total of all daily supply entries for the selected month and client.
                </div>
            </div>
        </div>

        <div class="text-right" style="margin-top: 2rem; border-top: 1px solid #f1f5f9; padding-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem; font-size: 1rem;">Generate
                Invoice</button>
        </div>
    </form>
</div>

<script>
    function switchMode(mode) {
        document.getElementById('mode_input').value = mode;
        const btnTender = document.getElementById('btn-tender');
        const btnMonthly = document.getElementById('btn-monthly');
        const secTender = document.getElementById('section-tender');
        const secMonthly = document.getElementById('section-monthly');

        const activeStyle = "background: #fff; color: var(--primary-color); box-shadow: 0 1px 3px rgba(0,0,0,0.1);";
        const inactiveStyle = "background: transparent; color: var(--text-muted); box-shadow: none;";

        if (mode === 'tender') {
            secTender.style.display = 'block';
            secMonthly.style.display = 'none';

            btnTender.style.cssText = btnTender.style.cssText + activeStyle;
            btnMonthly.style.cssText = btnMonthly.style.cssText + inactiveStyle;
        } else {
            secTender.style.display = 'none';
            secMonthly.style.display = 'block';

            btnMonthly.style.cssText = btnMonthly.style.cssText + activeStyle;
            btnTender.style.cssText = btnTender.style.cssText + inactiveStyle;
        }
    }

    // Initialize based on PHP logic (if pre_tender_id exists, show tender, otherwise default to tender)
    <?php if ($pre_tender_id): ?>
        switchMode('tender');
    <?php else: ?>
        // Run on load with default
        document.addEventListener("DOMContentLoaded", function () {
            switchMode('tender');
        });
    <?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>