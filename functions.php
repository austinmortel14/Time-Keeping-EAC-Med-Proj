<?php
require_once 'db.php';

/**
 * USER AUTHENTICATION FUNCTIONS
 */

// Authenticate user credentials
function authenticateUser($username, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return false;
}

// Get user by ID
function getUserById($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

// Get all users by role
function getUsersByRole($role) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE role = ? ORDER BY full_name");
    $stmt->execute([$role]);
    return $stmt->fetchAll();
}

/**
 * TIME TRACKING FUNCTIONS
 */

// Clock in user
function clockIn($userId) {
    global $pdo;
    
    // Check if already clocked in today
    $stmt = $pdo->prepare("SELECT id FROM time_logs WHERE user_id = ? AND date = CURDATE() AND clock_out IS NULL");
    $stmt->execute([$userId]);
    
    if ($stmt->fetch()) {
        return false; // Already clocked in
    }
    
    $stmt = $pdo->prepare("INSERT INTO time_logs (user_id, clock_in, date) VALUES (?, NOW(), CURDATE())");
    return $stmt->execute([$userId]);
}

// Clock out user
function clockOut($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("UPDATE time_logs SET clock_out = NOW() WHERE user_id = ? AND date = CURDATE() AND clock_out IS NULL");
    return $stmt->execute([$userId]);
}

// Get current time log for user
function getCurrentTimeLog($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM time_logs WHERE user_id = ? AND date = CURDATE() AND clock_out IS NULL");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

// Get time logs for user with optional date filter
function getTimeLogs($userId, $date = null, $limit = null) {
    global $pdo;
    
    $sql = "SELECT * FROM time_logs WHERE user_id = ?";
    $params = [$userId];
    
    if ($date) {
        $sql .= " AND date = ?";
        $params[] = $date;
    }
    
    $sql .= " ORDER BY date DESC, clock_in DESC";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Get weekly logs for user
function getWeeklyLogs($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM time_logs WHERE user_id = ? AND date BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND CURDATE() ORDER BY date DESC, clock_in DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Get monthly summary for user
function getMonthlySummary($userId, $yearMonth) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            date,
            MIN(clock_in) as clock_in,
            MAX(clock_out) as clock_out,
            SEC_TO_TIME(SUM(TIME_TO_SEC(TIMEDIFF(COALESCE(clock_out, NOW()), clock_in)))) as total_hours
        FROM time_logs
        WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?
        GROUP BY date
        ORDER BY date
    ");
    $stmt->execute([$userId, $yearMonth]);
    return $stmt->fetchAll();
}

// Calculate hours between two timestamps
function calculateHours($clockIn, $clockOut = null) {
    if (!$clockOut) return 0;
    
    $start = new DateTime($clockIn);
    $end = new DateTime($clockOut);
    $diff = $start->diff($end);
    
    return $diff->h + ($diff->i / 60) + ($diff->s / 3600);
}

// Get today's hours summary
function getTodaysHours($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT clock_in, clock_out FROM time_logs WHERE user_id = ? AND date = CURDATE()");
    $stmt->execute([$userId]);
    $log = $stmt->fetch();
    
    if (!$log) return 0;
    
    return calculateHours($log['clock_in'], $log['clock_out'] ?? null);
}

/**
 * LEAVE REQUEST FUNCTIONS
 */

// Submit leave request
function submitLeaveRequest($userId, $startDate, $endDate, $reason) {
    global $pdo;
    
    // Validate dates
    if ($startDate > $endDate) {
        return false;
    }
    
    $stmt = $pdo->prepare("INSERT INTO leave_requests (user_id, start_date, end_date, reason) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, $startDate, $endDate, $reason]);
}

// Get leave requests for user
function getInternLeaveRequests($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Get pending leave requests
function getPendingLeaveRequests() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT lr.*, u.full_name 
        FROM leave_requests lr 
        JOIN users u ON lr.user_id = u.id 
        WHERE lr.status = 'pending' 
        ORDER BY lr.created_at DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Approve/reject leave request
function processLeaveRequest($requestId, $action, $adminId, $response = '') {
    global $pdo;
    
    if (!in_array($action, ['approve', 'reject'])) {
        return false;
    }
    
    $status = $action === 'approve' ? 'approved' : 'rejected';
    
    $stmt = $pdo->prepare("
        UPDATE leave_requests 
        SET status = ?, admin_id = ?, response = ?, responded_at = NOW() 
        WHERE id = ?
    ");
    return $stmt->execute([$status, $adminId, $response, $requestId]);
}

/**
 * OVERTIME REQUEST FUNCTIONS
 */

// Submit overtime request
function submitOvertimeRequest($userId, $date, $hours, $reason) {
    global $pdo;
    
    // Validate hours
    if ($hours <= 0 || $hours > 4) {
        return false;
    }
    
    $stmt = $pdo->prepare("INSERT INTO overtime_requests (user_id, date, hours, reason) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, $date, $hours, $reason]);
}

// Get overtime requests for user
function getInternOvertimeRequests($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM overtime_requests WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Get pending overtime requests
function getPendingOvertimeRequests() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT or.*, u.full_name 
        FROM overtime_requests or 
        JOIN users u ON or.user_id = u.id 
        WHERE or.status = 'pending' 
        ORDER BY or.created_at DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Approve/reject overtime request
function processOvertimeRequest($requestId, $action, $adminId, $response = '') {
    global $pdo;
    
    if (!in_array($action, ['approve', 'reject'])) {
        return false;
    }
    
    $status = $action === 'approve' ? 'approved' : 'rejected';
    
    $stmt = $pdo->prepare("
        UPDATE overtime_requests 
        SET status = ?, admin_id = ?, response = ?, responded_at = NOW() 
        WHERE id = ?
    ");
    return $stmt->execute([$status, $adminId, $response, $requestId]);
}

/**
 * TASK MANAGEMENT FUNCTIONS
 */

// Create new task
function createTask($title, $description, $internId, $staffId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO tasks (title, description, assigned_to, assigned_by, status) 
        VALUES (?, ?, ?, ?, 'pending')
    ");
    return $stmt->execute([$title, $description, $internId, $staffId]);
}

// Get tasks assigned to intern
function getInternTasks($internId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name as staff_name 
        FROM tasks t 
        JOIN users u ON t.assigned_by = u.id 
        WHERE t.assigned_to = ? 
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$internId]);
    return $stmt->fetchAll();
}

// Get tasks assigned by staff
function getTasksByStaff($staffId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name 
        FROM tasks t 
        JOIN users u ON t.assigned_to = u.id 
        WHERE t.assigned_by = ? 
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$staffId]);
    return $stmt->fetchAll();
}

// Update task status
function updateTaskStatus($taskId, $status) {
    global $pdo;
    
    if (!in_array($status, ['pending', 'in_progress', 'completed'])) {
        return false;
    }
    
    $stmt = $pdo->prepare("
        UPDATE tasks 
        SET status = ?, completed_at = CASE WHEN ? = 'completed' THEN NOW() ELSE NULL END 
        WHERE id = ?
    ");
    return $stmt->execute([$status, $status, $taskId]);
}

// Get task details
function getTaskDetails($taskId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT t.*, 
               intern.full_name as intern_name,
               staff.full_name as staff_name
        FROM tasks t
        JOIN users intern ON t.assigned_to = intern.id
        JOIN users staff ON t.assigned_by = staff.id
        WHERE t.id = ?
    ");
    $stmt->execute([$taskId]);
    return $stmt->fetch();
}

/**
 * UTILITY FUNCTIONS
 */

// Sanitize input data
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Get status badge class
function getStatusClass($status) {
    switch ($status) {
        case 'completed':
        case 'approved':
            return 'success';
        case 'rejected':
            return 'danger';
        case 'in_progress':
            return 'info';
        default: // pending
            return 'warning';
    }
}

// Format date for display
function formatDate($dateString, $format = 'M j, Y') {
    if (!$dateString) return '';
    $date = new DateTime($dateString);
    return $date->format($format);
}

// Format time for display
function formatTime($timeString, $format = 'h:i A') {
    if (!$timeString) return '';
    $time = new DateTime($timeString);
    return $time->format($format);
}

// Redirect with message
function redirectWithMessage($url, $type, $message) {
    $_SESSION[$type] = $message;
    header("Location: $url");
    exit();
}

// Get all interns
function getAllInterns() {
    return getUsersByRole('intern');
}

// Get all IT staff
function getAllITStaff() {
    return getUsersByRole('it_staff');
}

// Check if user can clock in today
function canClockInToday($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT id 
        FROM time_logs 
        WHERE user_id = ? AND date = CURDATE() AND clock_out IS NULL
    ");
    $stmt->execute([$userId]);
    return !$stmt->fetch();
}

// Check if user has pending leave on date
function hasPendingLeave($userId, $date) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT id 
        FROM leave_requests 
        WHERE user_id = ? 
          AND status = 'approved' 
          AND ? BETWEEN start_date AND end_date
    ");
    $stmt->execute([$userId, $date]);
    return $stmt->fetch();
}

// Get user's total worked hours this month
function getMonthlyHours($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(TIMEDIFF(COALESCE(clock_out, NOW()), clock_in)))) as total
        FROM time_logs
        WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result ? $result['total'] : '00:00:00';
}

// Get recent time logs (for admin dashboard)
function getRecentTimeLogs($limit = 5) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT tl.*, u.full_name 
        FROM time_logs tl
        JOIN users u ON tl.user_id = u.id
        ORDER BY tl.date DESC, tl.clock_in DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// Get weekly hours summary for intern
function getWeeklyHoursSummary($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            DAYNAME(date) as day,
            date,
            SEC_TO_TIME(SUM(TIME_TO_SEC(TIMEDIFF(COALESCE(clock_out, NOW()), clock_in)))) as total_time,
            SUM(TIME_TO_SEC(TIMEDIFF(COALESCE(clock_out, NOW()), clock_in))) / 3600 as hours
        FROM time_logs
        WHERE user_id = ? AND date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()
        GROUP BY date
        ORDER BY date
    ");
    $stmt->execute([$userId]);
    
    $days = $stmt->fetchAll();
    $total = array_sum(array_column($days, 'hours'));
    
    // Fill in missing days
    $weekDays = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dayName = date('l', strtotime($date));
        
        $found = false;
        foreach ($days as $day) {
            if ($day['date'] == $date) {
                $weekDays[] = [
                    'day' => $dayName,
                    'date' => $date,
                    'total_time' => $day['total_time'],
                    'hours' => (float)$day['hours']
                ];
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $weekDays[] = [
                'day' => $dayName,
                'date' => $date,
                'total_time' => '00:00:00',
                'hours' => 0
            ];
        }
    }
    
    return [
        'days' => $weekDays,
        'total' => round($total, 2)
    ];
}

// Shorten text for display
function shortenText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

// Format date and time
function formatDateTime($datetime) {
    if (!$datetime) return '';
    return date('M j, Y h:i A', strtotime($datetime));
}

// Get recent activity for IT staff dashboard
function getRecentActivity() {
    global $pdo;
    
    // Get recent clock ins/outs
    $stmt = $pdo->query("
        (SELECT 
            tl.id,
            u.full_name,
            tl.clock_in as created_at,
            CASE 
                WHEN tl.clock_out IS NULL THEN 'clock_in'
                ELSE 'clock_out'
            END as type,
            CONCAT(
                CASE 
                    WHEN tl.clock_out IS NULL THEN 'Clocked in at '
                    ELSE 'Clocked out at '
                END,
                TIME(tl.clock_in)
            ) as description
        FROM time_logs tl
        JOIN users u ON tl.user_id = u.id
        WHERE tl.date = CURDATE()
        ORDER BY tl.clock_in DESC
        LIMIT 5)
        
        UNION
        
        (SELECT 
            t.id,
            u.full_name,
            t.completed_at as created_at,
            'task_completed' as type,
            CONCAT('Completed task: ', t.title) as description
        FROM tasks t
        JOIN users u ON t.assigned_to = u.id
        WHERE t.status = 'completed' AND DATE(t.completed_at) = CURDATE()
        ORDER BY t.completed_at DESC
        LIMIT 5)
        
        ORDER BY created_at DESC
        LIMIT 5
    ");
    
    return $stmt->fetchAll();
}

// Get active interns (currently clocked in)
function getActiveInterns() {
    global $pdo;
    
    $stmt = $pdo->query("
        SELECT u.id, u.full_name, tl.clock_in
        FROM users u
        JOIN time_logs tl ON u.id = tl.user_id
        WHERE u.role = 'intern' 
          AND tl.date = CURDATE() 
          AND tl.clock_out IS NULL
        ORDER BY tl.clock_in
    ");
    
    return $stmt->fetchAll();
}