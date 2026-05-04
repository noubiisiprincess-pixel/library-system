<?php
ob_start();
session_start();
include 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'Member';
// 2. Fetch User's Library Card ID
$user_q = $conn->prepare("SELECT library_card_id FROM users WHERE user_id = ?");
$user_q->bind_param("i", $user_id);
$user_q->execute();
$user_data = $user_q->get_result()->fetch_assoc();

// We check this, but we NO LONGER hide the books based on it
$has_card = !empty($user_data['library_card_id']);

// search term for catalog filter
$search_term = '';
if (isset($_GET['search_books']) && trim($_GET['search_books']) !== '') {
    $search_term = $_GET['search_books'];
}

// Check for overdue books to block new requests
$overdue_check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = ? AND status = 'active' AND due_date < CURDATE()");
$overdue_check_stmt->bind_param("i", $user_id);
$overdue_check_stmt->execute();
$has_overdue_books = $overdue_check_stmt->get_result()->fetch_assoc()['count'] > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Open Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        :root { --bg: #f8fafc; --card: #ffffff; --primary: #6366f1; --accent: #10b981; --sidebar: #1e293b; --text-light: #64748b; --border: #e2e8f0; }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg); color: #334155; }
        
        /* Top Navigation Bar */
        .topnav {
            background: var(--card);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .topnav-left {
            display: flex;
            align-items: center;
            gap: 20px;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .topnav-right {
            display: flex;
            align-items: center;
            gap: 25px;
        }
        
        .nav-item {
            position: relative;
            cursor: pointer;
        }
        
        .nav-icon {
            font-size: 1.4rem;
            color: #475569;
            transition: color 0.2s;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .nav-icon:hover {
            color: var(--primary);
        }
        
        .profile-section {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 0 15px;
            border-left: 1px solid var(--border);
        }
        
        .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            object-fit: cover;
            border: 2px solid var(--primary);
            cursor: pointer;
        }
        
        .profile-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 70px;
            width: 260px;
            height: calc(100vh - 70px);
            background: var(--sidebar);
            padding: 30px 0;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin: 0;
        }
        
        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 25px;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .sidebar-link:hover {
            background: rgba(99, 102, 241, 0.1);
            color: white;
            padding-left: 30px;
        }
        
        .sidebar-link.active {
            background: var(--primary);
            color: white;
            border-right: 4px solid var(--accent);
        }
        
        .sidebar-icon {
            font-size: 1.2rem;
            min-width: 25px;
            text-align: center;
        }
        
        /* Main Content */
        .main-wrapper {
            margin-left: 260px;
            padding: 30px;
            min-height: calc(100vh - 70px);
        }
        
        .page-title {
            color: #1e293b;
            margin-bottom: 30px;
            font-size: 2rem;
            font-weight: 700;
        }
        
        /* Message Alerts */
        .alert { 
            padding: 15px 20px; 
            margin-bottom: 20px; 
            border-radius: 10px; 
            text-align: center; 
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        
        .id-card { 
            background: var(--card); 
            padding: 25px; 
            border-radius: 15px; 
            display: flex; 
            align-items: center; 
            gap: 20px; 
            margin-bottom: 30px; 
            border-left: 6px solid var(--primary);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .dashboard-grid { 
            display: grid; 
            grid-template-columns: 1fr 2.5fr; 
            gap: 30px; 
        }
        
        .panel { 
            background: var(--card); 
            border-radius: 15px; 
            padding: 25px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.05); 
            min-height: 200px;
        }
        
        .book-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-top: 15px; 
        }
        
        .book-item { 
            padding: 15px; 
            border: 1px solid var(--border); 
            border-radius: 12px; 
            background: #f8fafc; 
            text-align: center;
            transition: all 0.2s;
        }
        
        .book-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .btn-action { 
            display: block; 
            width: 100%; 
            padding: 10px; 
            background: var(--primary); 
            color: white; 
            text-decoration: none; 
            border-radius: 8px; 
            font-weight: 700; 
            margin-top: 10px; 
            cursor: pointer; 
            border: none; 
            transition: 0.2s; 
        }
        
        .btn-action:hover { 
            background: #4f46e5; 
            transform: translateY(-1px);
        }
        
        .btn-action:disabled { 
            background: #cbd5e1; 
            cursor: not-allowed; 
            opacity: 0.6; 
        }
        
        .activity-item { 
            padding: 12px; 
            border-bottom: 1px solid #eee; 
            font-size: 0.9rem; 
            display: flex; 
            justify-content: space-between;
            align-items: center;
        }
        
        h3 {
            color: #1e293b;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        h4 {
            color: #1e293b;
            margin: 15px 0 10px 0;
            font-size: 1rem;
        }
        
        hr {
            border: none;
            border-top: 1px solid var(--border);
            margin: 15px 0;
        }
        
        small {
            color: var(--text-light);
        }
        
        /* Scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 200px;
            }
            .main-wrapper {
                margin-left: 200px;
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .topnav {
                padding: 0 15px;
            }
            .topnav-right {
                gap: 15px;
            }
            .profile-section {
                padding: 0;
                border: none;
            }
            .profile-name {
                display: none;
            }
            .sidebar {
                width: 70px;
                padding: 20px 0;
            }
            .main-wrapper {
                margin-left: 70px;
                padding: 15px;
            }
            .sidebar-link {
                padding: 15px;
                justify-content: center;
            }
            .sidebar-link:hover {
                padding-left: 15px;
            }
            .sidebar-icon {
                font-size: 1.3rem;
            }
            .page-title {
                font-size: 1.5rem;
                margin-bottom: 20px;
            }
            .book-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
        }
    </style>
</head>
<body>

<!-- Top Navigation Bar -->
<div class="topnav">
    <div class="topnav-left">
        <i class="fas fa-book"></i> Open Library
    </div>
    
    <div class="topnav-right">
        <!-- Notifications -->
        <div class="nav-item">
            <a href="user_notifications.php" class="nav-icon" title="Notifications">
                <i class="fas fa-bell"></i>
            </a>
        </div>
        
        <!-- Profile Section -->
        <div class="profile-section">
            <?php
            // Fetch user profile picture
            $profile_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
            $profile_stmt->bind_param("i", $user_id);
            $profile_stmt->execute();
            $profile_result = $profile_stmt->get_result()->fetch_assoc();
            $profile_pic = $profile_result['profile_picture'] ?? null;
            ?>
            
            <img src="<?php echo $profile_pic ? htmlspecialchars($profile_pic) : 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22%23cbd5e1%22%3E%3Cpath d=%22M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z%22/%3E%3C/svg%3E'; ?>" 
                 alt="Profile" class="profile-pic" onclick="window.location.href='user_profile.php';">
            
            <div class="profile-name"><?php echo htmlspecialchars($full_name); ?></div>
            
            <!-- Logout Button -->
            <a href="logout.php" class="nav-icon" title="Logout" style="color: #ef4444; margin-left: 10px;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</div>

<!-- Sidebar Menu -->
<aside class="sidebar">
    <ul class="sidebar-menu">
        <li>
            <a href="catalog.php" class="sidebar-link">
                <span class="sidebar-icon">📚</span>
                <span>Browse Books</span>
            </a>
        </li>
        
        <li>
            <a href="user_dashboard.php" class="sidebar-link active">
                <span class="sidebar-icon">📖</span>
                <span>My Borrowed Books</span>
            </a>
        </li>
        
        <li>
            <a href="my_requests.php" class="sidebar-link">
                <span class="sidebar-icon">📝</span>
                <span>Borrow Requests</span>
            </a>
        </li>
        
        <li>
            <a href="user_fines.php" class="sidebar-link">
                <span class="sidebar-icon">💰</span>
                <span>Penalties</span>
            </a>
        </li>
        
        <li>
            <a href="user_profile.php" class="sidebar-link">
                <span class="sidebar-icon">👤</span>
                <span>Profile Settings</span>
            </a>
        </li>
    </ul>
</aside>

<!-- Main Content -->
<div class="main-wrapper">
    <h1 class="page-title"><i class="fas fa-chart-line"></i> Member Dashboard</h1>
    <p style="font-size:1.1rem; color:#475569; margin-top:10px;">Welcome, <strong><?php echo htmlspecialchars($full_name); ?></strong>!</p>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert <?php echo (in_array($_GET['msg'], ['request_sent', 'welcome'])) ? 'success' : 'error'; ?>">
            <?php 
                if($_GET['msg'] == 'welcome') {
                    echo "👋 Welcome back, <strong>" . htmlspecialchars($full_name) . "</strong>! We're glad to see you.";
                } elseif($_GET['msg'] == 'request_sent') {
                    echo "✓ Success! Your borrow request has been sent to the Admin for approval.";
                    echo "<br><small style='margin-top: 8px; display: block;'>When approved, you will be able to borrow the book for 14 days.</small>";
                } elseif($_GET['msg'] == 'already_requested') {
                    echo "⚠ You already have a pending request for this book.";
                } elseif($_GET['msg'] == 'invalid_book') {
                    echo "✗ Error: Book selection invalid.";
                } elseif($_GET['msg'] == 'no_card_id') {
                    echo "✗ You cannot borrow books without a Library Card ID. Please wait for admin approval.";
                } elseif($_GET['msg'] == 'request_error') {
                    echo "✗ Error processing your request. Please try again.";
                }
            ?>
        </div>
    <?php endif; ?>

    <div class="id-card">
        <i class="fas fa-id-card" style="font-size:2.5rem; color:var(--primary);"></i>
        <div>
            <small style="color:#64748b; font-weight:bold; letter-spacing: 1px;">LIBRARY MEMBERSHIP ID</small>
            <div style="font-size:1.4rem; font-weight:bold; color: <?php echo $has_card ? '#0f172a' : '#ef4444'; ?>;">
                <?php echo $has_card ? htmlspecialchars($user_data['library_card_id']) : "your account is pending activation please Wait for Admin to Assign your LIBRARY ID "; ?>
            </div>
        </div>
    </div>

    <?php
    // Fetch user's outstanding fines
    $fines_stmt = $conn->prepare("SELECT SUM(fine_amount) as total FROM fines WHERE user_id = ? AND status = 'pending'");
    $fines_stmt->bind_param("i", $user_id);
    $fines_stmt->execute();
    $fines_total = $fines_stmt->get_result()->fetch_assoc();
    $outstanding_fines = $fines_total['total'] ?? 0;
    $fines_stmt->close();
    
    if ($outstanding_fines > 0):
    ?>
        <div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <strong style="color: #991b1b;"><i class="fas fa-file-invoice-dollar"></i> Outstanding Fines</strong>
                <p style="margin: 8px 0 0 0; color: #7f1d1d;">You have <strong>XAF <?php echo number_format($outstanding_fines, 0); ?></strong> in pending penalties for overdue books.</p>
            </div>
            <a href="user_fines.php" style="background: #dc2626; color: white; padding: 10px 15px; border-radius: 6px; text-decoration: none; font-weight: 600; white-space: nowrap; margin-left: 15px;">
                <i class="fas fa-arrow-right"></i> View Details
            </a>
        </div>
    <?php endif; ?>

    <?php if ($has_overdue_books): ?>
        <div style="background: #fee2e2; border-left: 4px solid #dc2626; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <strong style="color: #991b1b;"><i class="fas fa-ban"></i> Borrowing Suspended</strong>
            <p style="margin: 8px 0 0 0; color: #7f1d1d;">You have overdue books. You cannot request or borrow new books until they are returned.</p>
        </div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <div class="panel">
            <h3><i class="fas fa-history"></i> My Borrowing Activity</h3>
            <?php
            // Fetch active borrowing transactions
            $my_books_stmt = $conn->prepare("
                SELECT t.transaction_id, t.book_id, b.title, b.author, t.borrow_date, t.due_date, t.status, t.borrow_code
                FROM transactions t 
                JOIN books b ON t.book_id = b.book_id 
                WHERE t.user_id = ? AND t.status IN ('active', 'pending_return')
                ORDER BY t.due_date ASC
            ");
            $my_books_stmt->bind_param("i", $user_id);
            $my_books_stmt->execute();
            $my_books = $my_books_stmt->get_result();

            $my_active_books_data = []; // Store active books for quick lookup later

            if($my_books && $my_books->num_rows > 0) { 
                while($t = $my_books->fetch_assoc()) { 
                    $my_active_books_data[$t['book_id']] = $t; // Add to array
                    $due = strtotime($t['due_date']);
                    $today = time();
                    $is_overdue = ($today > $due);
                    $days_left = ceil(($due - $today) / 86400);
                    ?>
                    <div class="activity-item" style="background: <?php echo $is_overdue ? '#fee2e2' : '#f0fdf4'; ?>; padding: 12px; border-radius: 6px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                        <div style="flex: 1;">
                            <strong><?php echo htmlspecialchars($t['title']); ?></strong><br>
                            <small style="color: #64748b;">
                                <i class="fas fa-calendar-check"></i> Borrowed: <?php echo date('M d, Y', strtotime($t['borrow_date'])); ?><br>
                                <i class="fas fa-calendar-times"></i> Due: <?php echo date('M d, Y', $due); ?>
                                <?php if($is_overdue): ?>
                                    <span style="color: #dc2626; font-weight: bold;"> ❌ OVERDUE by <?php echo abs($days_left); ?> day<?php echo abs($days_left) !== 1 ? 's' : ''; ?></span>
                                <?php elseif($days_left <= 3): ?>
                                    <span style="color: #f59e0b; font-weight: bold;"> ⚠ Due soon (<?php echo $days_left; ?> day<?php echo $days_left !== 1 ? 's' : ''; ?> left)</span>
                                <?php else: ?>
                                    <span style="color: #10b981;"> ✓ <?php echo $days_left; ?> day<?php echo $days_left !== 1 ? 's' : ''; ?> remaining</span>
                                <?php endif; ?>
                                <?php if(!empty($t['borrow_code'])): ?>
                                    <br><span style="display:inline-block; margin-top:5px; font-family:Courier New, monospace; background:#f0f4f8; padding:2px 6px; border-radius:4px; color:#3b82f6;">Code: <?php echo htmlspecialchars($t['borrow_code']); ?></span>
                                <?php endif; ?>
                            </small>
                        </div>
                        <a href="borrow_receipt.php?id=<?php echo $t['transaction_id']; ?>&amp;print=1" style="color: #6366f1; text-decoration: none; font-size: 0.85rem; font-weight: 600; white-space: nowrap; margin-left: 15px;"><i class="fas fa-receipt"></i> Receipt</a>
                    </div>
                <?php }
            } else { ?>
                <p style="color: #94a3b8; text-align: center;">You have no active borrowed books browse the catalog to request the book.</p>
            <?php } ?>

            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 15px 0;">

            <!-- Pending Requests -->
            <h4 style="margin-top: 15px; color: #1e293b;"><i class="fas fa-hourglass-half"></i> My Pending Requests</h4>
            <?php
            $pending_reqs_stmt = $conn->prepare("
                SELECT b.book_id, b.title, b.author, r.created_at, MAX(t.transaction_id) as transaction_id
                FROM requests r 
                LEFT JOIN books b ON r.book_id = b.book_id 
                LEFT JOIN transactions t ON b.book_id = t.book_id AND t.status = 'active'
                WHERE r.user_id = ? AND r.status = 'pending'
                GROUP BY r.user_id, r.book_id, r.created_at, b.title, b.author
                ORDER BY r.created_at DESC
            ");
            $pending_reqs_stmt->bind_param("i", $user_id);
            $pending_reqs_stmt->execute();
            $pending_reqs = $pending_reqs_stmt->get_result();

            $pending_book_ids = []; // Store IDs of books I've requested

            if($pending_reqs && $pending_reqs->num_rows > 0): 
                while($p = $pending_reqs->fetch_assoc()): 
                    $pending_book_ids[] = $p['book_id']; // Add to list
                    ?>
                    <div class="activity-item" style="background: #fef3c7; padding: 12px; border-radius: 6px; margin-bottom: 10px;">
                        <div>
                            <strong><?php echo htmlspecialchars($p['title']); ?></strong><br>
                            <small style="color: #92400e;">
                                <?php if($p['transaction_id']): ?>
                                    📖 Currently borrowed - Waiting your turn
                                <?php else: ?>
                                    ⏳ Awaiting admin approval
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                <?php endwhile;
            else: ?>
                <p style="color: #94a3b8; text-align: center;">No pending requests.</p>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h3><i class="fas fa-book-open"></i> Library Books Catalog</h3>
            
            <?php if(!$has_card): ?>
                <div style="background: #fee2e2; border-left: 4px solid #ef4444; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong style="color: #991b1b;"><i class="fas fa-exclamation-circle"></i> Account Activation Pending</strong>
                    <p style="margin: 8px 0 0 0; color: #7f1d1d;">Your Library Card ID is being assigned by an administrator. You can request books now, but approval requires an active card.</p>
                </div>
            <?php endif; ?>

            <!-- Borrowing Direction -->
            <p style="color: #475569; margin-bottom: 15px; font-size: 0.9rem; background: #f0f4f8; padding: 10px; border-radius: 8px;">
                <i class="fas fa-info-circle"></i> Browse the available books below. Click <strong>"Request to Borrow"</strong> to send a request to the librarian. You will be notified upon approval.
            </p>
             <!-- search box -->
            <form method="GET" style="margin-bottom: 20px; display:flex; gap:10px; align-items:center;">
                <input type="text" name="search_books" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search books by title, author or category" style="flex:1; padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px;">
                <button type="submit" class="btn-action" style="padding:8px 16px;">Search</button>
            </form>

            <div class="book-grid">
                <?php
                $sql = "SELECT DISTINCT b.book_id, b.title, b.author, b.category, b.status, b.cover_image FROM books b";
                $params = [];
                $types = "";

                if ($search_term !== '') {
                    $search_query = '%' . $search_term . '%';
                    $sql .= " WHERE (b.title LIKE ? OR b.author LIKE ? OR b.category LIKE ?)";
                    $params = [$search_query, $search_query, $search_query];
                    $types = "sss";
                }
                $sql .= " ORDER BY b.title ASC";

                $books_stmt = $conn->prepare($sql);
                if (!empty($types)) {
                    $books_stmt->bind_param($types, ...$params);
                }
                $books_stmt->execute();
                $books = $books_stmt->get_result();

                if ($books && $books->num_rows > 0):
                    while($b = $books->fetch_assoc()): 
                        // Check if book is currently borrowed BY ME
                        $is_borrowed_by_me = isset($my_active_books_data[$b['book_id']]);
                        
                        if ($is_borrowed_by_me) {
                            $due_date = $my_active_books_data[$b['book_id']]['due_date'];
                            $due_soon = (strtotime($due_date) - time()) < (3 * 86400);
                        }

                        $coverUrl = 'assets/default_cover.png';
                        if (!empty($b['cover_image']) && file_exists('uploads/covers/' . $b['cover_image'])) {
                            $coverUrl = 'uploads/covers/' . $b['cover_image'];
                        }
                        ?>
                        <div class="book-item" style="border: <?php echo $is_borrowed_by_me ? '2px solid #f59e0b' : '1px solid #e2e8f0'; ?>; background: <?php echo $is_borrowed_by_me ? '#fffbeb' : '#f8fafc'; ?>;">
                            <img src="<?php echo $coverUrl; ?>" alt="Cover" style="width: 100%; height: 180px; object-fit: cover; border-radius: 8px; margin-bottom: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                            <div style="font-weight:700;"><?php echo htmlspecialchars($b['title']); ?></div>
                            <div style="font-size:0.8rem; color:#64748b;">by <?php echo htmlspecialchars($b['author']); ?></div>
                            <div style="font-size:0.75rem; color:#94a3b8; margin-top: 4px;">
                                📂 <?php echo htmlspecialchars($b['category']); ?>
                            </div>
                            
                            <?php if($is_borrowed_by_me): ?>
                                <div style="font-size: 0.75rem; background: #fee2e2; color: #991b1b; padding: 6px; border-radius: 4px; margin-top: 8px; font-weight: 600;">
                                    📖 Currently Borrowed<br>
                                    Due: <?php echo date('M d, Y', strtotime($due_date)); ?>
                                    <?php if($due_soon): ?>
                                        <span style="color: #dc2626;"> (Returning Soon)</span>
                                    <?php endif; ?>
                                </div>
                            <?php elseif($has_overdue_books): ?>
                                <button class="btn-action" style="background: #ef4444; cursor: not-allowed; opacity: 0.8; margin-top: 8px;" disabled title="Return overdue books first">
                                    <i class="fas fa-ban"></i> Overdue Books
                                </button>
                            <?php elseif(in_array($b['book_id'], $pending_book_ids)): ?>
                                <button class="btn-action" style="background: #f59e0b; cursor: not-allowed; opacity: 0.8; margin-top: 8px;" disabled>
                                    <i class="fas fa-clock"></i> Request Pending
                                </button>
                            <?php else: ?>
                                <a href="borrow_book.php?book_id=<?php echo $b['book_id']; ?>" class="btn-action" style="margin-top: 8px;">
                                    <i class="fas fa-check-circle"></i> Request to Borrow
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; 
                else:
                    echo "<p style='color:gray;'>No books found in database.</p>";
                endif;
                ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>