<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('intern');

$userId = $_SESSION['user_id'];
$overtimeRequests = getInternOvertimeRequests($userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = sanitizeInput($_POST['date']);
    $hours = (float)$_POST['hours'];
    $reason = sanitizeInput($_POST['reason']);
    
    if ($hours > 4) {
        $error = "Maximum overtime is 4 hours per day.";
    } elseif (submitOvertimeRequest($userId, $date, $hours, $reason)) {
        $_SESSION['success'] = "Overtime request submitted!";
        header('Location: overtime.php');
        exit();
    } else {
        $error = "Failed to submit overtime request.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Request Overtime</title>
    <link rel="stylesheet" href="../assets/styles.css">
</head>
<body>
    <header>
        <h1>Request Overtime</h1>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="../logout.php">Logout</a>
        </nav>
    </header>

    <div class="container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php elseif (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>New Overtime Request</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="hours">Hours (max 4)</label>
                    <input type="number" id="hours" name="hours" min="0.5" max="4" step="0.5" required>
                </div>
                <div class="form-group">
                    <label for="reason">Reason</label>
                    <textarea id="reason" name="reason" rows="3" required></textarea>
                </div>
                <button type="submit">Submit Request</button>
            </form>
        </div>

        <div class="card">
            <h2>Your Overtime History</h2>
            <?php if (empty($overtimeRequests)): ?>
                <p>No overtime requests found.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Hours</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($overtimeRequests as $request): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request['date']); ?></td>
                                <td><?php echo htmlspecialchars($request['hours']); ?></td>
                                <td><?php echo htmlspecialchars($request['reason']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $request['status'] === 'approved' ? 'success' : ($request['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                        <?php echo ucfirst($request['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>