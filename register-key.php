<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = sanitizeInput($_POST['role']);
    $count = (int)$_POST['count'];
    
    $keys = [];
    for ($i = 0; $i < $count; $i++) {
        $key = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("INSERT INTO registration_keys (key_value, role, created_by) VALUES (?, ?, ?)");
        $stmt->execute([$key, $role, $_SESSION['user_id']]);
        $keys[] = $key;
    }
    
    $_SESSION['generated_keys'] = $keys;
    header("Location: register-key.php");
    exit();
}

$unusedKeys = $pdo->query("SELECT * FROM registration_keys WHERE used_at IS NULL")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Generate Registration Keys</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Generate Registration Keys</h1>
        
        <?php if (isset($_SESSION['generated_keys'])): ?>
            <div class="alert alert-success">
                <h3>Generated Keys:</h3>
                <ul>
                    <?php foreach ($_SESSION['generated_keys'] as $key): ?>
                        <li><code><?= $key ?></code> (Role: <?= $_POST['role'] ?>)</li>
                    <?php endforeach; ?>
                </ul>
                <p>Share these keys with new staff/interns</p>
            </div>
            <?php unset($_SESSION['generated_keys']); ?>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="role">Account Type</label>
                <select id="role" name="role" required>
                    <option value="intern">Intern</option>
                    <option value="it_staff">IT Staff</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="count">Number of Keys</label>
                <input type="number" id="count" name="count" min="1" max="10" value="1" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Generate Keys</button>
        </form>
        
        <h2>Unused Keys</h2>
        <?php if ($unusedKeys): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Key</th>
                        <th>Role</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($unusedKeys as $key): ?>
                    <tr>
                        <td><code><?= $key['key_value'] ?></code></td>
                        <td><?= ucfirst($key['role']) ?></td>
                        <td><?= date('M j, Y', strtotime($key['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No unused registration keys</p>
        <?php endif; ?>
    </div>
</body>
</html>