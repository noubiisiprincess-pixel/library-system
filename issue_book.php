<?php
include 'config.php';
session_start();

// Security: Only Admins can issue books
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// For sidebar notification badge
$pending_query = $conn->query("SELECT COUNT(*) as total FROM requests WHERE status = 'pending'");
$pending_count = ($pending_query) ? $pending_query->fetch_assoc()['total'] : 0;

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $u_id = $_POST['user_id'];
    $b_id = $_POST['book_id']; // Matches your 'book_id' screenshot
    $due  = $_POST['due_date'];
    
    // Check for book availability
    $book_check_stmt = $conn->prepare("SELECT status, title FROM books WHERE book_id = ?");
    if ($book_check_stmt === false) {
        die("Prepare failed on book check: (" . $conn->errno . ") " . $conn->error);
    }
    $book_check_stmt->bind_param("i", $b_id);
    $book_check_stmt->execute();
    $book_check_res = $book_check_stmt->get_result()->fetch_assoc();
    $book_check_stmt->close();

    // Check if user has overdue books
    $check_overdue = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = ? AND status = 'active' AND due_date < CURDATE()");
    if ($check_overdue === false) {
        die("Prepare failed on overdue check: (" . $conn->errno . ") " . $conn->error);
    }
    $check_overdue->bind_param("i", $u_id);
    $check_overdue->execute();
    $overdue_res = $check_overdue->get_result()->fetch_assoc();
    $check_overdue->close();

    if ($book_check_res['status'] !== 'available') {
        $message = "<div class='alert error'>Action Denied: The book '".htmlspecialchars($book_check_res['title'])."' is currently borrowed or unavailable.</div>";
    }
    else if ($overdue_res['count'] > 0) {
        $message = "<div class='alert error'>Action Denied: This member has overdue books. They must return them before borrowing new ones.</div>";
    } else {
        // Generate the UNIQUE Code you requested
        $unique_borrow_code = "LIB" . date("Y") . "-" . strtoupper(substr(md5(uniqid()), 0, 4));
        
        // 1. Insert Transaction
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, book_id, borrow_code, borrow_date, due_date, status) VALUES (?, ?, ?, CURDATE(), ?, 'active')");
        $stmt->bind_param("iiss", $u_id, $b_id, $unique_borrow_code, $due);
        
        if ($stmt->execute()) {
            $trans_id = $stmt->insert_id;
            
            // 2. Update Book Status to Borrowed (Temporary Fix)
            $conn->query("UPDATE books SET status = 'borrowed' WHERE book_id = $b_id");

            $message = "<div class='alert success'>
                            <p>✓ Book Issued Successfully!</p>
                            <p>Unique Code: <strong>$unique_borrow_code</strong></p>
                            <a href='borrow_receipt.php?id=$trans_id&print=1' target='_blank' class='btn-print'><i class='fas fa-print'></i> Print Receipt</a>
                            <a href='issue_books.php' class='btn-next'>Issue Another</a>
                        </div>";
        } else {
            $message = "<div class='alert error'>Error: " . $conn->error . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Issue Book | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-bg: #1e293b; --accent: #3b82f6; --bg-main: #f0f4f8; --white: #ffffff; --text-main: #1e293b; --text-muted: #64748b; --border: #cbd5e1; --danger: #ef4444; --warning: #f59e0b; --success: #10b981; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Segoe UI', 'Inter', system-ui, sans-serif; background: var(--bg-main); display: flex; color: var(--text-main); }

        /* Sidebar */
        .sidebar { width: 270px; background: var(--sidebar-bg); color: white; padding: 30px 20px; position: fixed; height: 100vh; overflow-y: auto; display: flex; flex-direction: column; }
        .sidebar h2 { font-size: 1.3rem; margin: 0 0 40px 0; display: flex; align-items: center; gap: 10px; font-weight: 700; }
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-link { text-decoration: none; color: #cbd5e1; display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 8px; font-size: 0.9rem; transition: all 0.2s ease; margin-bottom: 6px; }
        .nav-link:hover { color: white; background: rgba(255,255,255,0.08); }
        .nav-link.active { background: var(--accent); color: white; font-weight: 600; }
        .nav-arrow { margin-left: auto; font-size: 0.7rem; opacity: 0.6; transition: 0.3s; }
        .nav-link:hover .nav-arrow, .nav-link.active .nav-arrow { opacity: 1; transform: translateX(3px); }
        .logout-section { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px; margin-top: auto; }
        .logout-btn { color: #fca5a5; text-decoration: none; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 10px; }

        /* Main Content */
        .main-content { flex: 1; padding: 40px; margin-left: 270px; }
        .card { background: white; max-width: 600px; margin: 0 auto; padding: 30px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .card h2 { margin-top: 0; }
        
        /* Form Styles */
        select, input { width: 100%; padding: 10px; margin: 10px 0; border-radius: 6px; border: 1px solid #ddd; display: block; }
        button { width: 100%; background: #2563eb; color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; font-weight: bold; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
        .btn-print { display: inline-block; background: #6366f1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; font-weight: bold; margin-top: 10px; }
        .btn-print:hover { background: #4f46e5; }
        .btn-next { display: inline-block; color: #64748b; margin-left: 15px; text-decoration: none; }
    </style>
</head>
<body>

<aside class="sidebar">
    <h2><i class="fas fa-shield-halved"></i> Admin Panel</h2>
    <ul class="nav-menu">
        <li><a href="admin_dashboard.php" class="nav-link"><i class="fas fa-chart-line"></i> Dashboard Overview<i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="manage_books.php" class="nav-link"><i class="fas fa-book"></i> Manage Books<i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="manage_users.php" class="nav-link"><i class="fas fa-users"></i> Manage Users<i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="issue_books.php" class="nav-link active"><i class="fas fa-hand-holding-heart"></i> Issue Book<i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="admin_returns.php" class="nav-link"><i class="fas fa-exclamation-circle"></i> Overdue Books<i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="requests.php" class="nav-link"><i class="fas fa-file-alt"></i> Borrow Requests
            <?php if($pending_count > 0): ?>
                <span style="background:var(--warning); color:black; padding:2px 6px; border-radius:50%; font-size:10px; margin-left:5px;"><?php echo $pending_count; ?></span>
            <?php endif; ?>
        <i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="admin_fines.php" class="nav-link"><i class="fas fa-file-invoice-dollar"></i> Penalty Management<i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="admin_report.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports<i class="fas fa-chevron-right nav-arrow"></i></a></li>
        <li><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> Settings<i class="fas fa-chevron-right nav-arrow"></i></a></li>
    </ul>
    <div class="logout-section">
        <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> Sign Out System</a>
    </div>
</aside>

<main class="main-content">
    <div class="card">
        <h2><i class="fas fa-hand-holding-heart"></i> Issue New Book</h2>
        <?php echo $message; ?>
        
        <?php if (empty($message) || strpos($message, 'Error') !== false): ?>
        <form method="POST">
            <label>Select Member</label>
            <select name="user_id" required>
                <?php
                $users = $conn->query("SELECT user_id, full_name FROM users WHERE role='user'");
                while($u = $users->fetch_assoc()) {
                    echo "<option value='".$u['user_id']."'>".$u['full_name']."</option>";
                }
                ?>
            </select>

            <label>Select Book</label>
            <select name="book_id" required>
                <?php
                // Show all books in the system, ordered by title
                $books = $conn->query("SELECT book_id, title FROM books ORDER BY title ASC");
                while($b = $books->fetch_assoc()) {
                    echo "<option value='".$b['book_id']."'>".$b['title']."</option>";
                }
                ?>
            </select>

            <label>Return Due Date</label>
            <input type="date" name="due_date" required min="<?php echo date('Y-m-d'); ?>">

            <button type="submit">Generate Code & Issue</button>
        </form>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
