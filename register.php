<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = sanitizeInput($_POST['key']);
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    
    // Validate
    if ($password !== $confirm) {
        $error = "Passwords don't match";
    } else {
        // Check if key is valid
        $stmt = $pdo->prepare("SELECT * FROM registration_keys WHERE key_value = ? AND used_at IS NULL");
        $stmt->execute([$key]);
        $keyData = $stmt->fetch();
        
        if ($keyData) {
            // Create user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, email, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            if ($stmt->execute([$username, $hashed, $keyData['role'], $full_name, $email])) {
                // Mark key as used
                $pdo->prepare("UPDATE registration_keys SET used_at = NOW() WHERE id = ?")->execute([$keyData['id']]);
                $_SESSION['success'] = "Registration successful! Your account will be activated by an admin shortly.";
                header("Location: login.php");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        } else {
            $error = "Invalid or already used registration key";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register Account</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <div class="login-container">
        <h1>Register New Account</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="key">Registration Key</label>
                <input type="text" id="key" name="key" required>
                <small>Get this from your supervisor</small>
            </div>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Register</button>
        </form>
        
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
</body>
</html>