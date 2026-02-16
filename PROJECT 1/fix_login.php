<?php
require_once 'includes/db.php';

echo "<h1>Password Fix Tool</h1>";

$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    // 1. Update Admin
    $stmt = $pdo->prepare("UPDATE users SET password = :pass WHERE username = 'admin'");
    $stmt->execute(['pass' => $hash]);
    echo "<p style='color:green'>✅ Admin password updated to: <strong>$password</strong></p>";

    // 2. Update Staff
    $stmt = $pdo->prepare("UPDATE users SET password = :pass WHERE username = 'staff'");
    $stmt->execute(['pass' => $hash]);
    echo "<p style='color:green'>✅ Staff password updated to: <strong>$password</strong></p>";

    echo "<hr><p>You can now go to the <a href='login.php'>Login Page</a> and try again.</p>";
    echo "<p>User: <strong>admin</strong> | Pass: <strong>password123</strong></p>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error updating database: " . $e->getMessage() . "</p>";
    echo "<p>Please ensure your database connection in <code>includes/db.php</code> is correct.</p>";
}
?>