<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid form submission. Please try again.";
    } else {
        $username = sanitizeInput($_POST['username']);
        $password = $_POST['password'];
        
        $user = authenticateUser($username, $password);
        
        if ($user) {
            loginUser($user);
            
            // Redirect to appropriate dashboard
            $redirect = match($user['role']) {
                'admin' => 'admin/dashboard.php',
                'it_staff' => 'it-staff/dashboard.php',
                'intern' => 'intern/dashboard.php',
                default => 'login.php'
            };
            
            header("Location: $redirect");
            exit();
        } else {
            $error = "Invalid username or password";
        }
    }
}

// Generate new CSRF token for the form
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EAC Med Cavite Timekeeping</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <img src="assets/images/logo.png" alt="EAC Med Cavite Logo" class="logo">
            <h1>Intern Timekeeping System</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" class="login-form">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Login</button>
        </form>
        
        <div class="login-footer">
            <p>Need help? Contact IT support</p>
        </div>
    </div>
    
    <script src="assets/scripts.js"></script>
</body>
</html>