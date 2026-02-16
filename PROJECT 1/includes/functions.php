<?php
// Function to log activity
function logActivity($pdo, $action, $target, $details = null)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $user_id = $_SESSION['user_id'] ?? null;

    if (!$user_id) {
        // Try to find user from global if possible, or log as system (NULL)
        // If not logged in, we can't log user_id.
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action_type, target_entity, details) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $target, $details]);
    } catch (PDOException $e) {
        // Silently fail logging to not disrupt main flow
        error_log("Logging Error: " . $e->getMessage());
    }
}
?>