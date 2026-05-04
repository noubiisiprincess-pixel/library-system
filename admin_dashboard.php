<?php

session_start();
require 'config.php';

// 1. Security Gatekeeper
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 2. Fetch data for dashboard cards
$admin_id = (int)$_SESSION['user_id'];

// Total Active Members (Users with an ID)
$active_members = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND library_card_id IS NOT NULL AND library_card_id != ''")->fetch_assoc()['count'];

// Pending ID Assignments
$pending_ids = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND (library_card_id IS NULL OR library_card_id = '')")->fetch_assoc()['count'];

// Pending Borrow Approvals
$pending_approvals = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'pending'")->fetch_assoc()['count'];

// Notifications for this admin (Note: This counts all notifications. An 'is_read' field would be needed for an unread count)
$notifications_stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ?");
$notifications_stmt->bind_param("i", $admin_id);
$notifications_stmt->execute();
$notifications = $notifications_stmt->get_result()->fetch_assoc()['count'];
$notifications_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Library Suite</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --sidebar-bg: #111827; 
            --accent: #4f46e5; 
            --bg-main: #f8fafc; 
            --white: #ffffff; 
            --text-main: #1e293b; 
            --text-muted: #64748b; 
            --border: #e2e8f0; 
            --danger: #ef4444; 
            --success: #059669; 
            --warning: #ea580c;
        }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-main); display: flex; color: var(--text-main); }
        /* Sidebar styles from other admin pages */
        .sidebar {
            width: 260px; background: var(--sidebar-bg); color: white;
            padding: 40px 24px; position: fixed; height: 100vh;
            display: flex; flex-direction: column; box-sizing: border-box;
        }
        .sidebar h2 { font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 50px; display: flex; align-items: center; gap: 10px; }
        .nav-link {
            text-decoration: none; color: #94a3b8; display: flex; align-items: center; gap: 12px; 
            padding: 14px 16px; border-radius: 12px; font-size: 0.9rem; margin-bottom: 8px; transition: 0.3s;
        }
        .nav-link:hover { color: #fff; background: rgba(255,255,255,0.05); }
        .nav-link.active { background: var(--accent); color: white; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3); }
        .nav-arrow { margin-left: auto; font-size: 0.7rem; opacity: 0.6; transition: 0.3s; }
        .nav-link:hover .nav-arrow, .nav-link.active .nav-arrow { opacity: 1; transform: translateX(3px); }
        
        /* Main content styles */
        .main-content { flex: 1; padding: 50px; margin-left: 260px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .header-flex h1 { font-family: 'Playfair Display', serif; font-size: 2.2rem; margin: 0; }
        
        /* Stat cards */
        .stat-card {
            background: var(--white);
            padding: 25px;
            border-radius: 16px;
            border: 1px solid var(--border);
            display: flex;
            align-items: flex-start;
            gap: 20px;
            text-decoration: none;
            color: var(--text-main);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.07);
        }
        .stat-icon {
            font-size: 1.8rem;
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .stat-info .value { font-size: 2.2rem; font-weight: 700; line-height: 1.1; }
        .stat-info .label { font-size: 0.9rem; color: var(--text-muted); margin-top: 5px; }

        .stat-icon.members { background: #e0f2fe; color: #0284c7; }
        .stat-icon.pending-id { background: #fef9c3; color: #ca8a04; }
        .stat-icon.assets { background: #dcfce7; color: #16a34a; }
        .stat-icon.approvals { background: #fef3c7; color: #d97706; }
        .stat-icon.notifications { background: #fee2e2; color: #dc2626; }
        .stat-icon.chat { background: #eef2ff; color: #4338ca; }
        .stat-icon.issue { background: #ccfbf1; color: #0d9488; }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <h2><i class="fas fa-shield-halved"></i> Admin</h2>
        <nav>
            <a href="admin_dashboard.php" class="nav-link active">
                <i class="fas fa-chart-pie"></i> Dashboard Overview<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_books.php" class="nav-link">
                <i class="fas fa-book-bookmark"></i> Manage Books<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_users.php" class="nav-link">
                <i class="fas fa-user-group"></i> Manage Users<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="requests.php" class="nav-link">
                <i class="fas fa-envelope-open-text"></i> Borrow Requests<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="admin_returns.php" class="nav-link">
                <i class="fas fa-undo"></i> Book Returns<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="overdue_books.php" class="nav-link">
                <i class="fas fa-hourglass-half"></i> Overdue Books<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_penalties.php" class="nav-link">
                <i class="fas fa-gavel"></i> Penalty Management<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="admin_report.php" class="nav-link">
                <i class="fas fa-file-alt"></i> Reports<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="settings.php" class="nav-link">
                <i class="fas fa-cog"></i> Settings<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="logout.php" class="nav-link" style="margin-top: auto; border-top: 1px solid #334155; padding-top: 20px;">
                <i class="fas fa-sign-out-alt"></i> Sign Out
            </a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="header-flex">
            <div>
                <h1>Welcome, <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Princesse'; ?></h1>
                <p style="color: var(--text-muted); margin: 5px 0 0 0;">An overview of your library's activities.</p>
            </div>
        </header>

        <section class="dashboard-grid">
            <!-- Active Members -->
            <div>
                <a href="manage_users.php" class="stat-card">
                    <div class="stat-icon members"><i class="fas fa-user-check"></i></div>
                    <div class="stat-info">
                        <div class="value"><?php echo $active_members; ?></div>
                        <div class="label">Active Members</div>
                    </div>
                </a>
            </div>
    
            <!-- Pending ID Assignment -->
            <div>
                <a href="manage_users.php" class="stat-card">
                    <div class="stat-icon pending-id"><i class="fas fa-id-card"></i></div>
                    <div class="stat-info">
                        <div class="value"><?php echo $pending_ids; ?></div>
                        <div class="label">Pending ID Assignment</div>
                    </div>
                </a>
            </div>

            <!-- Pending Approvals -->
            <div>
                <a href="requests.php" class="stat-card">
                    <div class="stat-icon approvals"><i class="fas fa-envelope-open-text"></i></div>
                    <div class="stat-info">
                        <div class="value"><?php echo $pending_approvals; ?></div>
                        <div class="label">Pending Approvals</div>
                    </div>
                </a>
            </div>

            <!-- Notifications -->
            <div>
                <a href="notifications.php" class="stat-card">
                    <div class="stat-icon notifications"><i class="fas fa-bell"></i></div>
                    <div class="stat-info">
                        <div class="value"><?php echo $notifications; ?></div>
                        <div class="label">Notifications</div>
                    </div>
                </a>
            </div>

            <!-- Issue New Book -->
            <div>
                <a href="issue_book.php" class="stat-card">
                    <div class="stat-icon issue"><i class="fas fa-handshake"></i></div>
                    <div class="stat-info">
                        <div class="value" style="font-size: 1.8rem; padding-top: 5px;">Manual</div>
                        <div class="label">Issue Book</div>
                    </div>
                </a>
            </div>
        </section>
    </main>
</body>
</html>