<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';
checkRole('staff');
?>

<div class="page-header">
    <h2>Staff User Guide</h2>
</div>

<div class="card">
    <h3>Welcome</h3>
    <p>As a Staff member, your primary role is to ensure daily supplies are recorded accurately.</p>

    <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid #eee;">

    <h3>1. Daily Supply Entry</h3>
    <p>Navigate to <strong>Supply Entry</strong> to record new transactions.</p>
    <ul>
        <li><strong>Select Firm:</strong> Choose the client firm receiving the goods.</li>
        <li><strong>Select Product:</strong> Choose the item being supplied.</li>
        <li><strong>Quantity:</strong> Enter the amount (in kg, pcs, etc.).</li>
        <li><strong>Amount:</strong> This is calculated automatically.</li>
        <li><strong>Date:</strong> Defaults to today, but can be changed if backdating is allowed.</li>
    </ul>

    <h3>2. Reviewing Entries</h3>
    <p>On the Supply Entry page, you can see a list of your <strong>Recent Entries</strong> at the bottom. Use this to
        verify that you haven't missed anything or entered duplicates.</p>

    <h3>3. Dashboard</h3>
    <p>Your dashboard shows a quick summary of how many entries you've made today and the total value.</p>
</div>

<?php require_once '../includes/footer.php'; ?>