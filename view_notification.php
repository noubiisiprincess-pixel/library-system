<?php
ob_start();
session_start();
include 'config.php';

// Security Check - Users only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get notification ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: user_notifications.php");
    exit();
}

$notification_id = (int)$_GET['id'];

// Fetch the notification
$notif_query = $conn->prepare("
    SELECT notification_id, user_id, message, type
    FROM notifications
    WHERE notification_id = ? AND user_id = ?
");
if (!$notif_query) {
    die("Database error: " . $conn->error);
}
$notif_query->bind_param("ii", $notification_id, $user_id);
if (!$notif_query->execute()) {
    die("Query error: " . $notif_query->error);
}
$notif_result = $notif_query->get_result();

if ($notif_result->num_rows === 0) {
    header("Location: user_notifications.php");
    exit();
}

$notification = $notif_result->fetch_assoc();
$notification['is_read'] = true; // Assume read since no column exists
$notification['created_at'] = date('Y-m-d H:i:s'); // Use current date as placeholder

// Determine styling based on type
$type_styles = [
    'Borrow Request' => ['icon' => 'fa-book', 'color' => '#3b82f6', 'bg' => '#eff6ff', 'border' => '#3b82f6'],
    'Admin Alert' => ['icon' => 'fa-exclamation-triangle', 'color' => '#dc2626', 'bg' => '#fef2f2', 'border' => '#dc2626'],
    'Book Approved' => ['icon' => 'fa-check-circle', 'color' => '#10b981', 'bg' => '#f0fdf4', 'border' => '#10b981'],
    'Book Returned' => ['icon' => 'fa-undo', 'color' => '#10b981', 'bg' => '#f0fdf4', 'border' => '#10b981'],
    'Reminder' => ['icon' => 'fa-clock', 'color' => '#f59e0b', 'bg' => '#fffbeb', 'border' => '#f59e0b'],
    'Activation' => ['icon' => 'fa-check-circle', 'color' => '#10b981', 'bg' => '#f0fdf4', 'border' => '#10b981'],
    'New User' => ['icon' => 'fa-user-plus', 'color' => '#3b82f6', 'bg' => '#eff6ff', 'border' => '#3b82f6'],
];

$style = $type_styles[$notification['type']] ?? ['icon' => 'fa-bell', 'color' => '#64748b', 'bg' => '#f8fafc', 'border' => '#cbd5e1'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Details | Library System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, sans-serif;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            margin: 0;
            color: #1e293b;
            min-height: 100vh;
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
        nav a { color: #3b82f6; text-decoration: none; font-weight: 600; margin-left: 25px; transition: color 0.3s; }
        nav a:hover { color: #2563eb; }

        .container { 
            max-width: 800px; 
            margin: 0 auto; 
            padding: 30px 20px; 
        }

        .breadcrumb {
            color: #94a3b8;
            margin-bottom: 25px;
            font-size: 0.9rem;
        }

        .breadcrumb a {
            color: #60a5fa;
            text-decoration: none;
            transition: color 0.3s;
        }

        .breadcrumb a:hover {
            color: #3b82f6;
        }

        .notification-detail {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .notif-header {
            background: linear-gradient(135deg, var(--border-color) 0%, var(--border-color-light) 100%);
            padding: 30px;
            color: white;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notif-icon {
            font-size: 2.5rem;
            opacity: 0.95;
        }

        .notif-header-content h1 {
            margin: 0 0 8px 0;
            font-size: 1.5rem;
        }

        .notif-type {
            display: inline-block;
            background: rgba(255, 255, 255, 0.25);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .notif-body {
            padding: 40px;
            background: white;
        }

        .notif-message {
            font-size: 1.05rem;
            line-height: 1.8;
            color: #475569;
            margin-bottom: 30px;
            padding: 20px;
            background: var(--bg-color);
            border-left: 4px solid var(--border-color);
            border-radius: 8px;
        }

        .notif-metadata {
            display: flex;
            gap: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 0.95rem;
        }

        .metadata-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .metadata-item i {
            color: #3b82f6;
            width: 20px;
        }

        .notif-footer {
            padding: 20px 40px;
            background: #f8fafc;
            display: flex;
            gap: 12px;
            border-top: 1px solid #e2e8f0;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-back {
            background: #e2e8f0;
            color: #475569;
        }

        .btn-back:hover {
            background: #cbd5e1;
        }

        .btn-mark-read {
            background: #3b82f6;
            color: white;
        }

        .btn-mark-read:hover {
            background: #2563eb;
        }

        .read-badge {
            display: inline-block;
            background: #10b981;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .notif-header {
                flex-direction: column;
                text-align: center;
            }

            .notif-body, .notif-footer {
                padding: 20px;
            }

            .notif-metadata {
                flex-direction: column;
                gap: 15px;
            }

            .notif-footer {
                flex-direction: column;
            }

            .btn {
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<nav>
    <h1><i class="fas fa-bell"></i> Notification</h1>
    <div>
        <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="user_profile.php"><i class="fas fa-user"></i> Profile</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">
    <div class="breadcrumb">
        <a href="user_dashboard.php">Dashboard</a> / <a href="user_notifications.php">Notifications</a> / Details
    </div>

    <div class="notification-detail">
        <div class="notif-header" style="--border-color: <?php echo $style['color']; ?>; --border-color-light: <?php echo $style['color']; ?>88;">
            <i class="fas <?php echo $style['icon']; ?> notif-icon"></i>
            <div class="notif-header-content">
                <h1><?php echo htmlspecialchars($notification['type']); ?></h1>
                <span class="notif-type">
                    <i class="fas fa-tag"></i> 
                    <?php echo htmlspecialchars($notification['type']); ?>
                </span>
            </div>
        </div>

        <div class="notif-body">
            <div class="notif-message" style="--bg-color: <?php echo $style['bg']; ?>; --border-color: <?php echo $style['color']; ?>;">
                <?php echo nl2br(htmlspecialchars($notification['message'])); ?>
            </div>

            <div class="notif-metadata">
                <div class="metadata-item">
                    <i class="fas fa-calendar"></i>
                    <strong>Date:</strong>
                    <span><?php echo isset($notification['created_at']) && $notification['created_at'] ? date('F j, Y', strtotime($notification['created_at'])) : 'Recently'; ?></span>
                </div>
                <div class="metadata-item">
                    <i class="fas fa-clock"></i>
                    <strong>Time:</strong>
                    <span><?php echo isset($notification['created_at']) && $notification['created_at'] ? date('g:i A', strtotime($notification['created_at'])) : 'Not available'; ?></span>
                </div>
            </div>
        </div>

        <div class="notif-footer">
            <a href="user_notifications.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Notifications
            </a>
        </div>
    </div>
</div>

</body>
</html>
