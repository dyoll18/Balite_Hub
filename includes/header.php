<?php
if (!isset($pageTitle)) $pageTitle = 'Balite-Hub';

// Start session if not started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Initialize notifications in session if not exists
if (!isset($_SESSION['notifications'])) {
    $_SESSION['notifications'] = [
        ['id' => 1, 'message' => 'Bagong document request mula kay Juan Dela Cruz', 'time' => '5 minutos ang nakalipas', 'type' => 'document', 'link' => 'documents.php', 'read' => false],
        ['id' => 2, 'message' => 'Bagong residente na nag-register', 'time' => '1 oras ang nakalipas', 'type' => 'resident', 'link' => 'residents.php', 'read' => false],
        ['id' => 3, 'message' => 'Document ready for pickup: REQ-2024-0001', 'time' => '3 oras ang nakalipas', 'type' => 'document', 'link' => 'documents.php', 'read' => false],
    ];
}

// Count unread notifications
$unreadCount = count(array_filter($_SESSION['notifications'], function($n) { return !$n['read']; }));

// Mark all as read when opening dropdown
if (isset($_GET['mark_all_read'])) {
    foreach ($_SESSION['notifications'] as &$notif) {
        $notif['read'] = true;
    }
    unset($notif);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'count' => 0]);
    exit();
}

// Mark single notification as read
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    foreach ($_SESSION['notifications'] as &$notif) {
        if ($notif['id'] == $id) {
            $notif['read'] = true;
            break;
        }
    }
    unset($notif);
    $unreadCount = count(array_filter($_SESSION['notifications'], function($n) { return !$n['read']; }));
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'count' => $unreadCount]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="tl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Barangay Balite</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Notification Styles - Fixed Position */
        .notifications-container {
            position: relative;
        }
        #notifDropdown {
            display: none;
            position: fixed !important;
            right: 20px !important;
            top: 70px !important;
            width: 380px;
            max-height: 500px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            z-index: 9999 !important;
            overflow: hidden;
        }
        #notifDropdown.show {
            display: block !important;
        }
        .notif-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notif-header button {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
        }
        .notif-header button:hover {
            background: rgba(255,255,255,0.3);
        }
        .notif-list {
            max-height: 350px;
            overflow-y: auto;
        }
        .notif-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f3f4f6;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }
        .notif-item:hover {
            background: #f8fafc;
        }
        /* UNREAD notification style - with blue left border and background */
        .notif-item.unread {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
        }
        .notif-item.unread:hover {
            background: #dbeafe;
        }
        /* READ notification style - normal */
        .notif-item.read {
            opacity: 0.7;
        }
        .notif-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .notif-item.unread .notif-icon {
            background: #3b82f6;
            color: white;
        }
        .notif-item.read .notif-icon {
            background: #e5e7eb;
            color: #6b7280;
        }
        .notif-content {
            flex: 1;
        }
        .notif-content p {
            margin: 0 0 5px 0;
            font-size: 14px;
            color: #374151;
            font-weight: 500;
        }
        .notif-item.read .notif-content p {
            font-weight: normal;
        }
        .notif-content small {
            color: #6b7280;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .notif-badge {
            width: 8px;
            height: 8px;
            background: #3b82f6;
            border-radius: 50%;
            flex-shrink: 0;
            margin-top: 5px;
        }
        .notif-item.read .notif-badge {
            display: none;
        }
        .notif-footer {
            padding: 12px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
        }
        .notif-footer a {
            color: #3b82f6;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }
        .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 600;
            min-width: 18px;
            text-align: center;
            display: <?php echo $unreadCount > 0 ? 'block' : 'none'; ?>;
        }
        .badge.hidden {
            display: none !important;
        }
        .notifications {
            position: relative;
            padding: 10px;
            cursor: pointer;
            border-radius: 10px;
            transition: background 0.2s;
        }
        .notifications:hover {
            background: #f3f4f6;
        }
        .notifications i {
            font-size: 20px;
            color: #6b7280;
        }
        .notifications.has-unread i {
            color: #3b82f6;
            animation: gentle-bell 2s ease-in-out infinite;
        }
        @keyframes gentle-bell {
            0%, 100% { transform: rotate(0deg); }
            10% { transform: rotate(10deg); }
            20% { transform: rotate(-10deg); }
            30% { transform: rotate(5deg); }
            40% { transform: rotate(-5deg); }
            50% { transform: rotate(0deg); }
        }
        .empty-notif {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
        .empty-notif i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #d1d5db;
        }
    </style>
</head>
<body>
    <?php if (isset($_SESSION['user_id'])): ?>
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-landmark"></i>
                <span>Balite-Hub</span>
            </div>
            <button class="close-sidebar" onclick="toggleSidebar()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-details">
                <h4><?php echo htmlspecialchars($_SESSION['full_name']); ?></h4>
                <span class="role-badge <?php echo $_SESSION['role']; ?>">
                    <?php echo ucfirst($_SESSION['role']); ?>
                </span>
            </div>
        </div>

        <ul class="nav-links">
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="<?php echo in_array(basename($_SERVER['PHP_SELF']), ['residents.php', 'add_resident.php', 'edit_resident.php', 'view_resident.php']) ? 'active' : ''; ?>">
                <a href="residents.php">
                    <i class="fas fa-users"></i>
                    <span>Mga Residente</span>
                </a>
            </li>
            <li class="<?php echo in_array(basename($_SERVER['PHP_SELF']), ['documents.php', 'request_document.php']) ? 'active' : ''; ?>">
                <a href="documents.php">
                    <i class="fas fa-file-alt"></i>
                    <span>Dokumento</span>
                </a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                <a href="reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Ulat</span>
                </a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                <a href="settings.php">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li class="logout">
                <a href="logout.php" onclick="return confirm('Sigurado ka bang gusto mong mag-log out?')">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Mag-log Out</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="main-content">
        <header class="top-bar">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="top-bar-right">
                <div class="notifications-container">
                    <div class="notifications <?php echo $unreadCount > 0 ? 'has-unread' : ''; ?>" onclick="toggleNotifications()" id="notifBell">
                        <i class="fas fa-bell"></i>
                        <span class="badge" id="notifBadge" data-count="<?php echo $unreadCount; ?>"><?php echo $unreadCount; ?></span>
                    </div>
                    
                    <!-- Notification Dropdown -->
                    <div id="notifDropdown">
                        <div class="notif-header">
                            <span><i class="fas fa-bell"></i> Mga Notification</span>
                            <?php if ($unreadCount > 0): ?>
                            <button onclick="markAllRead(event)">Mark all as read</button>
                            <?php endif; ?>
                        </div>
                        <div class="notif-list" id="notifList">
                            <?php 
                            $hasNotifications = !empty($_SESSION['notifications']);
                            if ($hasNotifications):
                                // Sort: unread first, then by id descending
                                usort($_SESSION['notifications'], function($a, $b) {
                                    if ($a['read'] != $b['read']) return $a['read'] ? 1 : -1;
                                    return $b['id'] - $a['id'];
                                });
                                
                                foreach ($_SESSION['notifications'] as $notif): 
                                    $icon = $notif['type'] == 'document' ? 'fa-file-alt' : 'fa-user';
                            ?>
                            <a href="<?php echo $notif['link']; ?>" 
                               class="notif-item <?php echo $notif['read'] ? 'read' : 'unread'; ?>" 
                               onclick="markAsRead(<?php echo $notif['id']; ?>, event)"
                               data-id="<?php echo $notif['id']; ?>">
                                <div class="notif-icon">
                                    <i class="fas <?php echo $icon; ?>"></i>
                                </div>
                                <div class="notif-content">
                                    <p><?php echo $notif['message']; ?></p>
                                    <small><i class="far fa-clock"></i> <?php echo $notif['time']; ?></small>
                                </div>
                                <?php if (!$notif['read']): ?>
                                <div class="notif-badge"></div>
                                <?php endif; ?>
                            </a>
                            <?php endforeach; else: ?>
                            <div class="empty-notif">
                                <i class="fas fa-inbox"></i>
                                <p>Walang notification</p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="notif-footer">
                            <a href="documents.php">Tingnan lahat <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
                <div class="current-time" id="currentTime" style="margin-left: 20px; font-weight: 500; color: #6b7280;"></div>
            </div>
        </header>
        
        <div class="content-wrapper">
    <?php endif; ?>

    <script>
    let notifDropdownOpen = false;
    
    function toggleNotifications() {
        const dropdown = document.getElementById('notifDropdown');
        const bell = document.getElementById('notifBell');
        
        if (!notifDropdownOpen) {
            dropdown.classList.add('show');
            notifDropdownOpen = true;
            
            // If opening and there are unread notifications, 
            // we DON'T mark all as read automatically anymore
            // User must click individual notifications or "Mark all as read"
        } else {
            dropdown.classList.remove('show');
            notifDropdownOpen = false;
        }
    }
    
    // Mark single notification as read
    function markAsRead(id, event) {
        // Don't prevent default - let the link work
        // But mark as read via AJAX
        
        fetch('?mark_read=1&id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateNotificationUI(data.count);
                    
                    // Update this specific item visually
                    const item = document.querySelector('.notif-item[data-id="' + id + '"]');
                    if (item) {
                        item.classList.remove('unread');
                        item.classList.add('read');
                        const badge = item.querySelector('.notif-badge');
                        if (badge) badge.remove();
                    }
                }
            })
            .catch(err => console.error('Error:', err));
    }
    
    // Mark all as read
    function markAllRead(event) {
        event.preventDefault();
        event.stopPropagation();
        
        fetch('?mark_all_read=1')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateNotificationUI(0);
                    
                    // Update all items visually
                    document.querySelectorAll('.notif-item').forEach(item => {
                        item.classList.remove('unread');
                        item.classList.add('read');
                        const badge = item.querySelector('.notif-badge');
                        if (badge) badge.remove();
                    });
                    
                    // Remove the "Mark all as read" button
                    const btn = event.target;
                    if (btn) btn.remove();
                }
            })
            .catch(err => console.error('Error:', err));
    }
    
    // Update badge and bell icon
    function updateNotificationUI(count) {
        const badge = document.getElementById('notifBadge');
        const bell = document.getElementById('notifBell');
        
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'block';
            badge.dataset.count = count;
            bell.classList.add('has-unread');
        } else {
            badge.style.display = 'none';
            badge.textContent = '0';
            badge.dataset.count = '0';
            bell.classList.remove('has-unread');
        }
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const container = document.querySelector('.notifications-container');
        const dropdown = document.getElementById('notifDropdown');
        
        if (!container.contains(event.target) && notifDropdownOpen) {
            dropdown.classList.remove('show');
            notifDropdownOpen = false;
        }
    });
    
    // Update time
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('tl-PH', { 
            hour: '2-digit', 
            minute: '2-digit',
            hour12: true 
        });
        const timeDiv = document.getElementById('currentTime');
        if (timeDiv) {
            timeDiv.innerHTML = '<i class="far fa-clock"></i> ' + timeString;
        }
    }
    setInterval(updateTime, 1000);
    updateTime();
    </script>