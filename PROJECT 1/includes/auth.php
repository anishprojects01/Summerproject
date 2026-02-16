<?php
session_start();

// Function to check if user is logged in
function checkLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }
}

// Function to check if user has required role
function checkRole($allowed_role)
{
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $allowed_role) {
        // Redirect to their respective dashboard if they try to access unauthorized page
        if (isset($_SESSION['role'])) {
            header("Location: ../" . $_SESSION['role'] . "/dashboard.php");
        } else {
            header("Location: ../login.php");
        }
        exit();
    }
}

// Function to get current user data
function getCurrentUser()
{
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'name' => $_SESSION['full_name'] ?? null,
        'role' => $_SESSION['role'] ?? null
    ];
}
?>