<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('it_staff');

$userId = $_SESSION['user_id'];
$currentUser = currentUser();
$tasks = getTasksByStaff($userId);
$interns = getAllInterns();
$recentActivity = getRecentActivity();

// Handle task creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    if (isset($_POST['create_task'])) {
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $internId = (int)$_POST['intern_id'];
        
        if (createTask($title, $description, $internId, $userId)) {
            $_SESSION['success'] = "Task created successfully!";
        } else {
            $_SESSION['error'] = "Failed to create task.";
        }
    }
    
    header("Location: dashboard.php");
    exit();
}

// Generate new CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Staff Dashboard</title>
    <link rel="stylesheet" href="../assets/styles.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>EAC Timekeeping</h2>
                <p>Welcome, <?= htmlspecialchars($currentUser['full_name']) ?></p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="tasks.php">Task Management</a>
                <a href="interns.php">Intern Overview</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="content-header">
                <h1>IT Staff Dashboard</h1>
                <div class="header-actions">
                    <span class="current-date"><?= date('F j, Y') ?></span>
                </div>
            </header>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php elseif (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <!-- Task Management Card -->
                <div class="card">
                    <div class="card-header">
                        <h2>Assign New Task</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            
                            <div class="form-group">
                                <label for="title">Task Title</label>
                                <input type="text" id="title" name="title" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" rows="3"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="intern_id">Assign to Intern</label>
                                <select id="intern_id" name="intern_id" required>
                                    <option value="">Select Intern</option>
                                    <?php foreach ($interns as $intern): ?>
                                        <option value="<?= $intern['id'] ?>"><?= htmlspecialchars($intern['full_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <button type="submit" name="create_task" class="btn btn-primary">Assign Task</button>
                        </form>
                    </div>
                </div>

                <!-- Recent Tasks Card -->
                <div class="card">
                    <div class="card-header">
                        <h2>Recent Tasks</h2>
                        <a href="tasks.php" class="btn btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($tasks)): ?>
                            <p class="no-data">No tasks assigned yet</p>
                        <?php else: ?>
                            <ul class="task-list">
                                <?php foreach (array_slice($tasks, 0, 5) as $task): ?>
                                <li class="task-item <?= $task['status'] ?>">
                                    <div class="task-info">
                                        <h3><?= htmlspecialchars($task['title']) ?></h3>
                                        <p>Assigned to: <?= htmlspecialchars($task['full_name']) ?></p>
                                    </div>
                                    <div class="task-meta">
                                        <span class="task-status <?= $task['status'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $task['status'])) ?>
                                        </span>
                                        <a href="view_task.php?id=<?= $task['id'] ?>" class="btn btn-sm">View</a>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Intern Activity Card -->
                <div class="card">
                    <div class="card-header">
                        <h2>Intern Activity</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentActivity)): ?>
                            <p class="no-data">No recent activity</p>
                        <?php else: ?>
                            <ul class="activity-list">
                                <?php foreach ($recentActivity as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-icon">
                                        <?php if ($activity['type'] === 'clock_in'): ?>
                                            <i class="icon-log-in"></i>
                                        <?php elseif ($activity['type'] === 'clock_out'): ?>
                                            <i class="icon-log-out"></i>
                                        <?php elseif ($activity['type'] === 'task_completed'): ?>
                                            <i class="icon-check"></i>
                                        <?php else: ?>
                                            <i class="icon-activity"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="activity-content">
                                        <p>
                                            <strong><?= htmlspecialchars($activity['full_name']) ?></strong>
                                            <?= $activity['description'] ?>
                                        </p>
                                        <small><?= formatDateTime($activity['created_at']) ?></small>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Stats Card -->
                <div class="card">
                    <div class="card-header">
                        <h2>Quick Stats</h2>
                    </div>
                    <div class="card-body stats-grid">
                        <div class="stat-item">
                            <div class="stat-value"><?= count(getActiveInterns()) ?></div>
                            <div class="stat-label">Active Interns</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?= count(array_filter($tasks, fn($t) => $t['status'] === 'pending')) ?></div>
                            <div class="stat-label">Pending Tasks</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?= count(array_filter($tasks, fn($t) => $t['status'] === 'completed')) ?></div>
                            <div class="stat-label">Completed Tasks</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?= count($interns) ?></div>
                            <div class="stat-label">Total Interns</div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/scripts.js"></script>
</body>
</html>