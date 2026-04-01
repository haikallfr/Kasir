<?php
include __DIR__ . '/../bootstrap.php';

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    // User is logged in, redirect based on role
    if ($_SESSION['user_role'] === 'Owner') {
        header('Location: owner/dashboard.php');
    } else {
        // Assuming 'Kasir' is the default role for non-owners
        header('Location: kasir/kasir.php');
    }
    exit;
} else {
    // User is not logged in, redirect to login page
    header('Location: login.php');
    exit;
}
?>