<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
checkLogin(); // Allow staff to view too? Prompt says "Staff: view invoices only".

$id = isset($_GET['id']) ? $_GET['id'] : '';
if (!$id) {
    die("Invalid Invoice ID");
}

try {
    // Fetch Invoice Details
    $stmt = $pdo->prepare("
        SELECT i.*, c.name as client_name, c.address as client_address, c.phone as client_phone, c.vat_number as client_vat,
               u.full_name as generator_name, t.title as tender_title 
        FROM invoices i 
        JOIN clients c ON i.firm_id = c.id 
        JOIN users u ON i.generated_by = u.id 
        LEFT JOIN tenders t ON i.tender_id = t.id 
        WHERE i.id = ?
    ");
    $stmt->execute([$id]);
    $invoice = $stmt->fetch();

    if (!$invoice) {
        die("Invoice not found");
    }

    $items = [];

    // Check if Tender Invoice or Monthly Invoice
    if (!empty($invoice['tender_id'])) {
        // Fetch Tender Items
        $stmt = $pdo->prepare("
            SELECT ti.*, p.name as product_name, p.unit, ti.final_bid_price as rate, 
                   (ti.final_bid_price * ti.quantity) as amount 
            FROM tender_items ti 
            JOIN products p ON ti.product_id = p.id 
            WHERE ti.tender_id = ?
            ORDER BY p.name ASC
        ");
        $stmt->execute([$invoice['tender_id']]);
        $items = $stmt->fetchAll();
    } else {
        // Fetch Supply Items for this invoice timeframe (Legacy)
        list($year, $month_num) = explode('-', $invoice['month_year']);
        $stmt = $pdo->prepare("
            SELECT s.*, p.name as product_name, p.unit 
            FROM supplies s 
            JOIN products p ON s.product_id = p.id 
            WHERE s.firm_id = ? 
            AND YEAR(s.supply_date) = ? 
            AND MONTH(s.supply_date) = ?
            ORDER BY s.supply_date ASC
        ");
        $stmt->execute([$invoice['firm_id'], $year, $month_num]);
        $items = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?php echo $invoice['invoice_no']; ?></title>
    <style>
        :root {
            --primary-color: #16a34a;
            --text-color: #1f2937;
            --text-muted: #6b7280;
            --border-color: #e5e7eb;
        }

        body {
            background-color: #e5e5e5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-color);
            margin: 0;
            padding: 2rem 0;
            -webkit-print-color-adjust: exact;
        }

        /* Buttons outside the paper */
        .action-bar {
            text-align: center;
            margin-bottom: 2rem;
            display: flex;
            justify-content: center;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.25rem;
            border-radius: 0.375rem;
            border: none;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.2s;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-secondary {
            background-color: #6b7280;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

        /* The Paper Container */
        .paper-container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        /* Header Layout */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid var(--primary-color);
        }

        .logo-section {
            flex: 0 0 auto;
        }

        .invoice-logo {
            max-height: 120px;
            width: auto;
        }

        .company-info {
            text-align: right;
        }

        .company-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0 0 0.25rem 0;
        }

        .company-details p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
            line-height: 1.4;
        }

        /* Main Title */
        .invoice-title-row {
            margin-bottom: 2rem;
        }

        .invoice-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-color);
            margin: 0;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        /* Info Grid (Bill To + Details) */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2.5rem;
        }

        .bill-to h3,
        .invoice-details h3 {
            font-size: 0.85rem;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 700;
            margin: 0 0 0.5rem 0;
            letter-spacing: 0.5px;
        }

        .bill-to p {
            margin: 0;
            line-height: 1.5;
        }

        .bill-to strong {
            font-size: 1.1rem;
            display: block;
            margin-bottom: 0.2rem;
        }

        .invoice-meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .invoice-meta-table td {
            padding: 0.25rem 0;
        }

        .meta-label {
            font-weight: 600;
            width: 40%;
            color: var(--text-muted);
        }

        .meta-value {
            text-align: right;
            font-weight: 600;
        }

        /* Data Table */
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }

        .invoice-table th {
            background-color: #f3f4f6;
            color: var(--text-color);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
            padding: 12px;
            border-bottom: 2px solid #e5e7eb;
        }

        .invoice-table td {
            padding: 12px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.95rem;
        }

        .col-left {
            text-align: left;
        }

        .col-center {
            text-align: center;
        }

        .col-right {
            text-align: right;
        }

        /* Totals */
        .totals-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 4rem;
        }

        .totals-table {
            width: 300px;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 0.5rem 0;
            text-align: right;
        }

        .totals-label {
            color: var(--text-muted);
            padding-right: 1rem !important;
        }

        .grand-total-row td {
            padding-top: 1rem;
            border-top: 2px solid var(--primary-color);
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        /* Signatures */
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            margin-top: 4rem;
        }

        .sig-box {
            text-align: center;
        }

        .sig-line {
            border-top: 1px dashed #9ca3af;
            margin-bottom: 0.5rem;
            width: 80%;
            margin-left: auto;
            margin-right: auto;
        }

        .sig-box p {
            margin: 0;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* Footer */
        .invoice-footer {
            margin-top: 3rem;
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-muted);
            border-top: 1px solid #f3f4f6;
            padding-top: 1.5rem;
        }

        @media print {
            @page {
                size: A4;
                margin: 0;
            }

            body {
                background: white;
                padding: 0;
                margin: 0;
                width: 100%;
                height: 100%;
            }

            .action-bar,
            .print-hidden-btn {
                display: none !important;
            }

            .paper-container {
                width: 210mm;
                min-height: 297mm;
                /* Force full height for footer positioning */
                padding: 15mm 15mm 10mm 15mm;
                /* Top, Right, Bottom-clearance, Left */
                margin: 0 auto;
                box-shadow: none;
                border: none;
                background: white;
                box-sizing: border-box;
                position: relative;

                /* CRITICAL: Scale down slightly to ensure fit on various printers */
                transform: scale(0.98);
                transform-origin: top center;
            }

            /* Compress vertical spacing for print */
            .invoice-header {
                margin-bottom: 1rem !important;
                padding-bottom: 1rem !important;
            }

            .invoice-title-row {
                margin-bottom: 1rem !important;
            }

            .info-grid {
                margin-bottom: 1.5rem !important;
                gap: 1rem !important;
            }

            .invoice-table {
                margin-bottom: 1rem !important;
            }

            .invoice-table th,
            .invoice-table td {
                padding: 8px !important;
                /* Reduce cell padding */
            }

            .totals-section {
                margin-bottom: 2rem !important;
            }

            .signatures {
                margin-top: 2rem !important;
                gap: 2rem !important;
            }

            /* Footer Positioning */
            .invoice-footer {
                position: absolute;
                bottom: 15mm;
                /* Stick to bottom of the A4 container */
                left: 0;
                width: 100%;
                margin: 0;
                padding: 0;
                border: none;
            }
        }
    </style>
</head>

<body>
    <!-- Action Buttons -->
    <div class="action-bar">
        <button onclick="window.print()" class="btn btn-primary print-hidden-btn">
            Print Invoice
        </button>
        <a href="invoices.php" class="btn btn-secondary print-hidden-btn">
            Back to List
        </a>
    </div>

    <!-- Paper Container -->
    <div class="paper-container">

        <!-- Header: Logo Left, Company Right -->
        <div class="invoice-header">
            <div class="logo-section">
                <img src="../assets/images/company-logo.png" class="invoice-logo" alt="Logo">
            </div>
            <div class="company-info">
                <h2 class="company-name">Likhu Trading Pvt. Ltd.</h2>
                <div class="company-details">
                    <p>Kathmandu, Nepal</p>
                    <p>Phone: +977-01-444444</p>
                    <p>VAT No: 123456789</p>
                </div>
            </div>
        </div>

        <div class="invoice-title-row">
            <h1 class="invoice-title">Invoice</h1>
        </div>

        <!-- Info Grid -->
        <div class="info-grid">
            <!-- Left: Bill To -->
            <div class="bill-to">
                <h3>Bill To</h3>
                <p>
                    <strong><?php echo htmlspecialchars($invoice['client_name']); ?></strong>
                    <?php echo htmlspecialchars($invoice['client_address']); ?><br>
                    <?php if ($invoice['client_phone'])
                        echo "Phone: " . htmlspecialchars($invoice['client_phone']) . "<br>"; ?>
                    <?php if ($invoice['client_vat'])
                        echo "VAT No: " . htmlspecialchars($invoice['client_vat']); ?>
                </p>
            </div>

            <!-- Right: Invoice Details -->
            <div class="invoice-details">
                <h3>Invoice Details</h3>
                <table class="invoice-meta-table">
                    <tr>
                        <td class="meta-label">Invoice No:</td>
                        <td class="meta-value"><?php echo htmlspecialchars($invoice['invoice_no']); ?></td>
                    </tr>
                    <tr>
                        <td class="meta-label">Date:</td>
                        <td class="meta-value"><?php echo date('M d, Y'); ?></td>
                    </tr>
                    <tr>
                        <td class="meta-label">Month/Ref:</td>
                        <td class="meta-value"><?php echo htmlspecialchars($invoice['month_year']); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Data Table -->
        <table class="invoice-table">
            <thead>
                <tr>
                    <th class="col-left">Date/Item</th>
                    <th class="col-center">Qty</th>
                    <th class="col-right">Rate</th>
                    <th class="col-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="col-left">
                            <strong><?php echo htmlspecialchars($item['product_name']); ?></strong><br>
                            <small class="text-muted" style="color:#6b7280; font-size:0.8em">
                                <?php echo isset($item['supply_date']) ? date('M d, Y', strtotime($item['supply_date'])) : (isset($item['description']) ? $item['description'] : ''); ?>
                            </small>
                        </td>
                        <td class="col-center">
                            <?php echo $item['quantity'] . ' ' . $item['unit']; ?>
                        </td>
                        <td class="col-right">
                            Rs. <?php echo number_format($item['rate'], 2); ?>
                        </td>
                        <td class="col-right">
                            Rs. <?php echo number_format($item['amount'], 2); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals-section">
            <table class="totals-table">
                <tr>
                    <td class="totals-label">Subtotal</td>
                    <td>Rs. <?php echo number_format($invoice['subtotal'], 2); ?></td>
                </tr>
                <tr>
                    <td class="totals-label">VAT (13%)</td>
                    <td>Rs. <?php echo number_format($invoice['vat_amount'], 2); ?></td>
                </tr>
                <tr class="grand-total-row">
                    <td class="totals-label" style="color:var(--primary-color);">Total</td>
                    <td>Rs. <?php echo number_format($invoice['grand_total'], 2); ?></td>
                </tr>
            </table>
        </div>

        <!-- Signatures -->
        <div class="signatures">
            <div class="sig-box">
                <div class="sig-line"></div>
                <p>Prepared By<br><strong><?php echo htmlspecialchars($invoice['generator_name']); ?></strong></p>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <p>Authorized Signature</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="invoice-footer">
            <p>Thank you for your business!</p>
            <p style="margin-top:0.25rem;">Likhu Trading Pvt. Ltd. | Kathmandu, Nepal | contact@likhu.com</p>
        </div>

    </div>
</body>

</html>