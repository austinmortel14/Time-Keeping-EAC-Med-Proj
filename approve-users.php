<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('admin');

// Handle approval
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$id]);
    $_SESSION['success'] = "User approved successfully";
    header("Location: approve-users.php");
    exit();
}

// Get pending users
$pendingUsers = $pdo->query("SELECT * FROM users WHERE status = 'pending'")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Approve Users</title>
    <link rel="stylesheet" href="../assets/styles.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <h1>Approve Pending Users</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if ($pendingUsers): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingUsers as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= ucfirst($user['role']) ?></td>
                        <td>
                            <a href="approve-users.php?approve=<?= $user['id'] ?>" class="btn btn-success">Approve</a>
                            <a href="#" class="btn btn-danger">Reject</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No pending user approvals</p>
        <?php endif; ?>
    </div>
</body>
</html>