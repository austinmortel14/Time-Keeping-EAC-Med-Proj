<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('intern');

$userId = $_SESSION['user_id'];
$leaveRequests = getInternLeaveRequests($userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $startDate = sanitizeInput($_POST['start_date']);
    $endDate = sanitizeInput($_POST['end_date']);
    $reason = sanitizeInput($_POST['reason']);
    
    if (submitLeaveRequest($userId, $startDate, $endDate, $reason)) {
        $_SESSION['success'] = "Leave request submitted!";
        header('Location: leave.php');
        exit();
    } else {
        $error = "Failed to submit leave request.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Request Leave</title>
    <link rel="stylesheet" href="../assets/styles.css">
</head>
<body>
    <header>
        <h1>Request Leave</h1>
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
            <h2>New Leave Request</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="reason">Reason</label>
                    <textarea id="reason" name="reason" rows="3" required></textarea>
                </div>
                <button type="submit">Submit Request</button>
            </form>
        </div>

        <div class="card">
            <h2>Your Leave History</h2>
            <?php if (empty($leaveRequests)): ?>
                <p>No leave requests found.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Dates</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leaveRequests as $request): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request['start_date'] . ' to ' . $request['end_date']); ?></td>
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