<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    
    if (isset($_POST['clock_in'])) {
        if (clockIn($userId)) {
            $_SESSION['success'] = "Clocked in successfully!";
        } else {
            $_SESSION['error'] = "You're already clocked in!";
        }
    } elseif (isset($_POST['clock_out'])) {
        if (clockOut($userId)) {
            $_SESSION['success'] = "Clocked out successfully!";
        } else {
            $_SESSION['error'] = "No active clock-in found!";
        }
    }
}

header('Location: ../intern/dashboard.php');
exit();