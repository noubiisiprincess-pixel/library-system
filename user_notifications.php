<?php
ob_start();
@session_start();
@include 'config.php';

// Suppress errors from displaying
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Security Check - Users only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'] ?? 'Member';

// Fetch user's library card status
$user_query = $conn->prepare("SELECT library_card_id FROM users WHERE user_id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_data = $user_query->get_result()->fetch_assoc();
$has_card = !empty($user_data['library_card_id']);

// Mark notifications as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $notif_id = (int)$_GET['mark_read'];
    $mark = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
    if ($mark) {
        $mark->bind_param("ii", $notif_id, $user_id);
        $mark->execute();
    }
    header("Location: user_notifications.php");
    exit();
}

// Fetch all notifications for this user - use wildcard select to get all data
// Don't specify created_at since it might not exist
$notif_query = $conn->query("
    SELECT notification_id, user_id, message, type
    FROM notifications
    WHERE user_id = $user_id
");

// If query fails, try with * to see what columns actually exist
if (!$notif_query) {
    $notif_query = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id");
}

// Count unread (if column exists)
$unread_count = 0;
$unread_check = $conn->query("SELECT COUNT(*) as unread FROM notifications WHERE user_id = $user_id");
if ($unread_check) {
    $unread_data = $unread_check->fetch_assoc();
    $unread_count = $unread_data['unread'] ?? 0;
}

// System notifications based on user status
$system_notifications = [];

// Only show basic library card warning if needed
if (!$has_card) {
    $system_notifications[] = [
        'type' => 'warning',
        'icon' => 'fa-exclamation-circle',
        'title' => 'Waiting for Library Card Assignment',
        'message' => 'Your account is pending admin approval. Once your library card ID is assigned, you\'ll be able to borrow books from our library.',
        'action' => 'Contact the librarian to activate your account.',
        'color' => '#991b1b'
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications | Library System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, sans-serif;
            background: var(--bg-light);
            margin: 0;
            color: var(--text-gray);
        }

        nav {
            background: #0f172a;
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            border-bottom: 2px solid #3b82f6;
        }

        nav h1 { margin: 0; font-size: 1.3rem; }
        nav a { color: #3b82f6; text-decoration: none; font-weight: 600; margin-left: 25px; }
        nav a:hover { color: #2563eb; }

        .container { max-width: 900px; margin: 0 auto; padding: 30px 20px; }

        .breadcrumb {
            color: white;
            margin-bottom: 25px;
            font-size: 0.9rem;
        }

        .breadcrumb a {
            color: #60a5fa;
            text-decoration: none;
            margin: 0 5px;
        }

        .header-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-section h2 {
            margin: 0;
            color: #1e293b;
        }

        .unread-badge {
            background: #ef4444;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .notification-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 5px solid;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .notification-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .notification-card.unread {
            background: #f8fafc;
        }

        /* Card Types */
        .notification-card.warning {
            border-left-color: #dc2626;
            background: #fef2f2;
        }

        .notification-card.danger {
            border-left-color: #dc2626;
            background: #fef2f2;
        }

        .notification-card.info {
            border-left-color: #3b82f6;
            background: #eff6ff;
        }

        .notification-card.pending {
            border-left-color: #f59e0b;
            background: #fffbeb;
        }

        .notification-card.success {
            border-left-color: #10b981;
            background: #f0fdf4;
        }

        .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .notif-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
            color: #1e293b;
            font-size: 1.1rem;
        }

        .notif-icon {
            font-size: 1.4rem;
        }

        .notif-time {
            font-size: 0.8rem;
            color: #64748b;
        }

        .notif-message {
            margin: 12px 0 0 0;
            color: #475569;
            line-height: 1.6;
        }

        .notif-action {
            margin-top: 10px;
            font-size: 0.85rem;
            color: #64748b;
            font-style: italic;
        }

        .btn-read {
            font-size: 0.8rem;
            padding: 4px 10px;
            background: #e2e8f0;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            color: #64748b;
            text-decoration: none;
        }

        .btn-read:hover {
            background: #cbd5e1;
        }

        .notification-link {
            text-decoration: none;
            color: inherit;
            display: block;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .notification-link:hover {
            transform: translateX(5px);
        }

        .notification-link:hover .notification-card {
            box-shadow: 0 6px 16px rgba(0,0,0,0.12);
            border-left-width: 6px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #64748b;
            background: white;
            border-radius: 12px;
        }

        .empty-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .system-notice {
            background: linear-gradient(135deg, #dbeafe 0%, #e0e7ff 100%);
            border: 2px dashed #3b82f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #1e40af;
            font-size: 0.9rem;
        }

        .system-notice i {
            margin-right: 8px;
        }

        @media (max-width: 768px) {
            .header-section {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }

            .notif-header {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>

<nav>
    <h1><i class="fas fa-bell"></i> Notifications</h1>
    <div>
        <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="user_profile.php"><i class="fas fa-user"></i> Profile</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">
    <div class="breadcrumb">
        <a href="user_dashboard.php">Dashboard</a> / Notifications
    </div>

    <div class="header-section">
        <h2><i class="fas fa-bell"></i> Your Notifications</h2>
        <?php if ($unread_count > 0): ?>
            <span class="unread-badge"><i class="fas fa-envelope"></i> <?php echo $unread_count; ?> Unread</span>
        <?php endif; ?>
    </div>

    <!-- System Notifications (Important Messages) -->
    <?php if (count($system_notifications) > 0): ?>
        <div style="margin-bottom: 30px;">
            <h3 style="color: white; margin-bottom: 15px;"><i class="fas fa-info-circle"></i> Important Messages</h3>
            
            <?php foreach ($system_notifications as $notif): ?>
                <div class="notification-card <?php echo $notif['type']; ?>">
                    <div class="notif-header">
                        <h3 class="notif-title" style="color: <?php echo $notif['color']; ?>;">
                            <i class="fas <?php echo $notif['icon']; ?>"></i>
                            <?php echo $notif['title']; ?>
                        </h3>
                    </div>
                    <p class="notif-message"><?php echo $notif['message']; ?></p>
                    <p class="notif-action"><i class="fas fa-arrow-right"></i> <?php echo $notif['action']; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Database Notifications -->
    <div>
        <h3 style="color: white; margin-bottom: 15px;"><i class="fas fa-envelope"></i> Inbox</h3>
        
        <?php if ($notif_query && $notif_query->num_rows > 0): ?>
            <?php while ($notif = $notif_query->fetch_assoc()): ?>
                <a href="view_notification.php?id=<?php echo $notif['notification_id']; ?>" class="notification-link">
                    <div class="notification-card">
                        <div class="notif-header">
                            <h3 class="notif-title">
                                <?php 
                                    $type_icons = [
                                        'Borrow Request' => 'fa-book',
                                        'Admin Alert' => 'fa-exclamation-triangle',
                                        'Book Approved' => 'fa-check-circle',
                                        'Book Returned' => 'fa-undo',
                                        'Reminder' => 'fa-clock',
                                        'Activation' => 'fa-check-circle'
                                    ];
                                    $icon = $type_icons[$notif['type']] ?? 'fa-bell';
                                ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                                <?php echo htmlspecialchars($notif['type']); ?>
                            </h3>
                            <span class="notif-time">Recently</span>
                        </div>
                        <p class="notif-message"><?php echo htmlspecialchars($notif['message']); ?></p>
                    </div>
                </a>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                <h3>No Notifications Yet</h3>
                <p>You'll receive notifications here about your library activities.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
