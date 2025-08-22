<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Check if user is already logged in
if (isAuthenticated()) {
    // Redirect to appropriate dashboard based on role
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'it_staff':
            header('Location: it-staff/dashboard.php');
            break;
        case 'intern':
            header('Location: intern/dashboard.php');
            break;
        default:
            header('Location: login.php');
    }
    exit();
} else {
    // Not logged in - redirect to login page
    header('Location: login.php');
    exit();
}  