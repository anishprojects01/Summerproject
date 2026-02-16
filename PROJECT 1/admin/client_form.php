<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

$id = '';
$name = '';
$address = '';
$phone = '';
$vat_number = '';
$is_edit = false;
$error = '';

if (isset($_GET['id'])) {
    $is_edit = true;
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();

    if ($client) {
        $name = $client['name'];
        $address = $client['address'];
        $phone = $client['phone'];
        $vat_number = $client['vat_number'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $vat_number = trim($_POST['vat_number']);

    if (empty($name) || empty($address)) {
        $error = "Name and Address are required.";
    } else {
        try {
            if ($is_edit) {
                $stmt = $pdo->prepare("UPDATE clients SET name=?, address=?, phone=?, vat_number=? WHERE id=?");
                $stmt->execute([$name, $address, $phone, $vat_number, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO clients (name, address, phone, vat_number) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $address, $phone, $vat_number]);
            }
            echo "<script>window.location.href='clients.php';</script>";
            exit();
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<div class="page-header">
    <h2>
        <?php echo $is_edit ? 'Edit Client' : 'Add New Client'; ?>
    </h2>
    <a href="clients.php" class="btn btn-primary" style="background-color: var(--secondary-color);">Back to List</a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <?php if ($error): ?>
        <div class="alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Client Name *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
        </div>

        <div class="form-group">
            <label for="address">Address *</label>
            <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($address); ?>" required>
        </div>

        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
        </div>

        <div class="form-group">
            <label for="vat_number">VAT Number</label>
            <input type="text" id="vat_number" name="vat_number" value="<?php echo htmlspecialchars($vat_number); ?>">
        </div>

        <div class="text-right">
            <button type="submit" class="btn btn-primary">
                <?php echo $is_edit ? 'Update Client' : 'Save Client'; ?>
            </button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>