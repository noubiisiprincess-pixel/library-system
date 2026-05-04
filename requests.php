<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Handle rejection
if (isset($_GET['reject_user']) && isset($_GET['reject_book']) && is_numeric($_GET['reject_user']) && is_numeric($_GET['reject_book'])) {
    $user_id = (int)$_GET['reject_user'];
    $book_id = (int)$_GET['reject_book'];
    $stmt = $conn->prepare("UPDATE requests SET status = 'rejected' WHERE user_id = ? AND book_id = ?");
    $stmt->bind_param("ii", $user_id, $book_id);
    if ($stmt->execute()) {
        header("Location: requests.php?msg=rejected");
        exit();
    }
}

// Get rejection message
$rejection_msg = isset($_GET['msg']) && $_GET['msg'] == 'rejected' ? true : false;

// Get all pending requests - Using LEFT JOIN to include requests even if books/users don't exist
$sql = "SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, b.author, r.status, r.created_at
        FROM requests r
        JOIN users u ON r.user_id = u.user_id
        JOIN books b ON r.book_id = b.book_id
        WHERE r.status = 'pending'
        ORDER BY r.created_at ASC";

$result = $conn->query($sql);
if (!$result) {
    die("Database error: " . $conn->error . "<br>");
}

// Count pending requests
$count = $result ? $result->num_rows : 0;

// Debug: Log the query (remove in production)
// error_log("Pending requests query returned: " . $count . " rows");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Requests | Library Admin</title>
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

        /* --- Sidebar --- */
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

        /* --- Content Area --- */
        .main-content { flex: 1; padding: 50px; margin-left: 260px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .header-flex h1 { font-family: 'Playfair Display', serif; font-size: 2.2rem; margin: 0; display: flex; align-items: center; gap: 12px; }
        .req-badge { background: #ef4444; color: white; border-radius: 20px; padding: 4px 12px; font-size: 0.8rem; font-weight: 700; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid; }
        .alert-success { background: #dcfce7; color: #166534; border-color: #10b981; }
        
        .controls { display: flex; justify-content: flex-end; margin-bottom: 20px; gap: 12px; }
        .search-box { padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; width: 100%; max-width: 350px; }
        
        table { 
            width: 100%; border-collapse: collapse; 
            background: var(--white); border-radius: 24px;
            border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }
        
        #requests-table {
            padding: 35px;
        }

        th { 
            padding: 15px; 
            text-align: left; 
            font-weight: 600; 
            color: var(--text-muted);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
        }
        
        td { 
            padding: 15px; 
            border-bottom: 1px solid #f1f5f9;
            color: var(--text-main);
        }
        
        tbody tr:hover { background: #f8fafc; }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #dcfce7; color: #166534; }
        .status-rejected { background: #fee2e2; color: var(--danger); }
        
        .lib-code { 
            font-family: 'Courier New', monospace; 
            background: #eef2ff; 
            padding: 4px 8px; 
            border-radius: 4px;
            font-weight: bold;
            color: var(--accent);
        }
        
        .days-badge {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        
        .btn {
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: 0.2s;
            font-size: 0.8rem;
        }
        
        .btn-approve {
            background: #10b981;
            color: white;
        }
        
        .btn-approve:hover {
            background: #059669;
        }
        
        .btn-reject {
            background: #ef4444;
            color: white;
        }
        
        .btn-reject:hover {
            background: #dc2626;
        }
        
        .action-cell { display: flex; gap: 8px; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #64748b;
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        @media (max-width: 900px) {
            .controls { flex-direction: column; }
            .search-box { max-width: 100%; }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2><i class="fas fa-shield-halved"></i> Admin</h2>
        <nav>
            <a href="admin_dashboard.php" class="nav-link">
                <i class="fas fa-chart-pie"></i> Dashboard Overview<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_books.php" class="nav-link">
                <i class="fas fa-book-bookmark"></i> Manage Books<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_users.php" class="nav-link">
                <i class="fas fa-user-group"></i> Manage Users<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="requests.php" class="nav-link active">
                <i class="fas fa-envelope-open-text"></i> Borrow Requests<i class="fas fa-chevron-right nav-arrow"></i>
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
        <h1><i class="fas fa-tasks"></i> Book Borrow Requests <span class="req-badge"><?php echo $count; ?></span></h1>
    </header>

    <?php if($rejection_msg): ?>
        <div class="alert alert-success">
            <strong>✓ Request Rejected</strong> - Member has been notified about the rejection.
        </div>
    <?php endif; ?>

    <div class="controls">
        <input id="search-requests" data-table-target="#requests-table" type="search" placeholder="Search by member name or book title..." class="search-box">
    </div>

    <section id="requests-table">
        <?php if($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Member Name</th>
                        <th>Library Card ID</th>
                        <th>Book Requested</th>
                        <th>Days Waiting</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): 
                        $days_waiting = ceil((time() - strtotime($row['created_at'])) / 86400);
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['full_name']); ?></strong></td>
                        <td><span class="lib-code"><?php echo htmlspecialchars($row['library_card_id']); ?></span></td>
                        <td>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($row['title']); ?></div>
                            <small style="color: #64748b;"><i class="fas fa-pen"></i> <?php echo htmlspecialchars($row['author']); ?></small>
                        </td>
                        <td><span class="days-badge"><?php echo $days_waiting; ?> day<?php echo $days_waiting !== 1 ? 's' : ''; ?></span></td>
                        <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <div class="action-cell">
                                <a href="admin_borrow.php?approve_user=<?php echo $row['user_id']; ?>&approve_book=<?php echo $row['book_id']; ?>" 
                                   class="btn btn-approve" 
                                   onclick="return confirm('Approve borrow request for <?php echo htmlspecialchars(str_replace("'", "\\'", $row['full_name'])); ?>?')">
                                    <i class="fas fa-check"></i> Approve
                                </a>
                                <a href="requests.php?reject_user=<?php echo $row['user_id']; ?>&reject_book=<?php echo $row['book_id']; ?>" 
                                   class="btn btn-reject"
                                   onclick="return confirm('Reject this request?')">
                                    <i class="fas fa-times"></i> Reject
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                <h3>No Pending Book Requests</h3>
                <p>There are no pending borrow requests at this moment. All requests have been processed or there are none waiting for approval.</p>
            </div>
        <?php endif; ?>
    </section>
</main>

    <script src="assets/table-search.js"></script>
</body>
</html>