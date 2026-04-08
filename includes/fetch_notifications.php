<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$view = isset($_POST['view']) ? $_POST['view'] : '';

// Mark as read if viewing
if ($view === 'yes') {
    $update_sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

// Fetch notifications
$sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
$output = '';

while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
    $bg_class = $row['is_read'] ? 'bg-light' : 'bg-white';
    $icon = '';
    
    switch($row['type']) {
        case 'success': $icon = '✅'; break;
        case 'warning': $icon = '⚠️'; break;
        case 'error': $icon = '❌'; break;
        default: $icon = 'ℹ️';
    }
    
    $output .= '
    <li class="dropdown-item p-3 border-bottom '.$bg_class.'">
        <div class="d-flex align-items-start">
            <span class="me-2">'.$icon.'</span>
            <div>
                <strong class="d-block text-dark">'.htmlspecialchars($row['title']).'</strong>
                <small class="text-muted">'.htmlspecialchars($row['message']).'</small>
                <small class="d-block text-muted mt-1">'.date('M d, Y h:i A', strtotime($row['created_at'])).'</small>
            </div>
        </div>
    </li>';
}

// Get unread count
$count_sql = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0";
$stmt = $conn->prepare($count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$count_result = $stmt->get_result();
$unread_count = $count_result->fetch_assoc()['unread'];

if (empty($output)) {
    $output = '<li class="dropdown-item text-center py-3 text-muted">No new notifications</li>';
}

echo json_encode([
    'notification' => $output,
    'unseen_count' => $unread_count
]);
?>