<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/header.php';
checkRole('admin');

$id = '';
$name = '';
$contact_person = '';
$address = '';
$phone = '';
$email = '';
$is_edit = false;
$error = '';

if (isset($_GET['id'])) {
    $is_edit = true;
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->execute([$id]);
    $supplier = $stmt->fetch();

    if ($supplier) {
        $name = $supplier['name'];
        $contact_person = $supplier['contact_person'];
        $address = $supplier['address'];
        $phone = $supplier['phone'];
        $email = $supplier['email'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $contact_person = trim($_POST['contact_person']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    if (empty($name) || empty($address)) {
        $error = "Name and Address are required.";
    } else {
        try {
            if ($is_edit) {
                $stmt = $pdo->prepare("UPDATE suppliers SET name=?, contact_person=?, address=?, phone=?, email=? WHERE id=?");
                $stmt->execute([$name, $contact_person, $address, $phone, $email, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, address, phone, email) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $contact_person, $address, $phone, $email]);
            }
            echo "<script>window.location.href='suppliers.php';</script>";
            exit();
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<div class="page-header">
    <h2>
        <?php echo $is_edit ? 'Edit Supplier' : 'Add New Supplier'; ?>
    </h2>
    <a href="suppliers.php" class="btn btn-primary" style="background-color: var(--secondary-color);">Back to List</a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <?php if ($error): ?>
        <div class="alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Supplier Name *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
        </div>

        <div class="form-group">
            <label for="contact_person">Contact Person</label>
            <input type="text" id="contact_person" name="contact_person"
                value="<?php echo htmlspecialchars($contact_person); ?>">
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
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>">
        </div>

        <div class="text-right">
            <button type="submit" class="btn btn-primary">
                <?php echo $is_edit ? 'Update Supplier' : 'Save Supplier'; ?>
            </button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>