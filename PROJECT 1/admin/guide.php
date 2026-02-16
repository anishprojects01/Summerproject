<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';
checkRole('admin');
?>

<div class="page-header">
    <h2>Admin User Guide</h2>
</div>

<div class="card">
    <h3>Getting Started</h3>
    <p>Welcome to the Billing & Tender Management System. As an Admin, you have full control over the system.</p>

    <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid #eee;">

    <h3>1. Managing Clients</h3>
    <p>Go to the <strong>Clients</strong> module to add new client firms. You must add at least one client before adding
        supplies or tenders.</p>

    <h3>2. Managing Suppliers</h3>
    <p>Go to <strong>Suppliers</strong> to manage your vendors. You can link these suppliers to tender items to
        calculate costs.</p>

    <h3>3. Managing Products</h3>
    <p>Go to the <strong>Products</strong> module to define your inventory items.</p>
    <ul>
        <li>Set the Name, Unit (kg, pcs), and Rate.</li>
        <li><strong>Default Cost Price</strong>: Set a base cost price to help estimate profits.</li>
    </ul>

    <h3>4. Tenders & Costing</h3>
    <p>Go to <strong>Tenders</strong> to manage project bids.</p>
    <ul>
        <li>Create a Tender (e.g., "Annual Vegetable Supply").</li>
        <li><strong>Costing Engine</strong>: Add products to the tender. Link a Supplier and set a Margin %. The system
            calculates your Final Bid Price.</li>
        <li>Once won, change status to <strong>Won</strong> to enable invoicing.</li>
    </ul>

    <h3>5. Daily Supply Entry</h3>
    <p>Go to <strong>Supply Entry</strong> to record daily transactions for Ad-hoc sales.</p>
    <ul>
        <li>Select a Client and Product.</li>
        <li>Enter Quantity. Amount is calculated based on Product Rate.</li>
    </ul>

    <h3>6. Generating Invoices</h3>
    <p>Go to <strong>Invoices</strong>. You have two options:</p>
    <ul>
        <li><strong>From Tender (Project)</strong>: Generates an invoice based on the items and bid prices from a Won
            Tender.</li>
        <li><strong>From Daily Supplies</strong>: Aggregates all daily entries for a Client/Month (Legacy mode).</li>
    </ul>

    <h3>7. Reports & Profit</h3>
    <p>Use the <strong>Reports</strong> section to view Financial Summaries.</p>
    <ul>
        <li>View Total Revenue, Estimated Costs, and <strong>Gross Profit</strong>.</li>
        <li>See detailed breakdowns of supplies.</li>
    </ul>
</div>

<?php require_once '../includes/footer.php'; ?>