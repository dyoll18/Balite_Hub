<?php
$host = '127.0.0.1';
$port = 3306;
$username = 'root';
$password = '';
$database = 'balite_hub';

// Create connection
$conn = new mysqli($host, $username, $password, $database, $port);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Function to check if user is logged in
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit();
    }
}

// FIXED: Generate resident ID - finds highest existing and adds 1
function generateResidentId($conn) {
    $year = date('Y');
    $prefix = 'BAL-' . $year . '-';
    
    // Get the highest existing ID for this year
    $result = $conn->query("SELECT resident_id FROM residents WHERE resident_id LIKE '$prefix%' ORDER BY resident_id DESC LIMIT 1");
    
    if ($result && $result->num_rows > 0) {
        $lastId = $result->fetch_assoc()['resident_id'];
        // Extract number after last hyphen
        $parts = explode('-', $lastId);
        $lastNum = intval(end($parts));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

// FIXED: Generate request code - finds highest existing and adds 1
function generateRequestCode($conn) {
    $year = date('Y');
    $prefix = 'REQ-' . $year . '-';
    
    // Get the highest existing request code for this year
    $result = $conn->query("SELECT request_code FROM document_requests WHERE request_code LIKE '$prefix%' ORDER BY request_code DESC LIMIT 1");
    
    if ($result && $result->num_rows > 0) {
        $lastCode = $result->fetch_assoc()['request_code'];
        $parts = explode('-', $lastCode);
        $lastNum = intval(end($parts));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}
// ==================== NOTIFICATION FUNCTIONS ====================

function addNotification($message, $type, $link) {
    if (!isset($_SESSION['notifications'])) {
        $_SESSION['notifications'] = [];
    }
    
    $newNotif = [
        'id' => time() . rand(1000, 9999),
        'message' => $message,
        'time' => 'Ngayon lang',
        'type' => $type,
        'link' => $link,
        'read' => false,
        'created_at' => time()
    ];
    
    // Add to beginning (newest first)
    array_unshift($_SESSION['notifications'], $newNotif);
    
    // Keep only last 20 notifications
    if (count($_SESSION['notifications']) > 20) {
        $_SESSION['notifications'] = array_slice($_SESSION['notifications'], 0, 20);
    }
    
    return $newNotif['id'];
}

function timeAgo($timestamp) {
    $seconds = time() - $timestamp;
    
    if ($seconds < 60) return 'Ngayon lang';
    if ($seconds < 3600) return floor($seconds / 60) . ' minuto ang nakalipas';
    if ($seconds < 86400) return floor($seconds / 3600) . ' oras ang nakalipas';
    return floor($seconds / 86400) . ' araw ang nakalipas';
}
?>