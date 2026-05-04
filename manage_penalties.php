<?php
session_start();
include 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = "";

// Check for messages from redirects
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'paid') {
        $message = "<div class='alert success'>Fine marked as paid and book returned to inventory.</div>";
    } elseif ($_GET['msg'] === 'pay_error') {
        $message = "<div class='alert error'>Error: Fine not found or already paid.</div>";
    }
}

// 3. Handle "Mark as Paid" action
if (isset($_GET['pay_fine_id']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $fine_id = (int)$_GET['pay_fine_id'];
    
    $conn->begin_transaction();
    try {
        $fine_stmt = $conn->prepare("SELECT transaction_id, book_id FROM fines WHERE fine_id = ? AND status = 'pending'");
        $fine_stmt->bind_param("i", $fine_id);
        $fine_stmt->execute();
        $res = $fine_stmt->get_result();
        $fine_result = $res->fetch_assoc();
        $fine_stmt->close();
        
        if ($fine_result) {
            $transaction_id = $fine_result['transaction_id'];
            $book_id = $fine_result['book_id'];

            $update_fine = $conn->prepare("UPDATE fines SET status = 'paid', paid_date = NOW() WHERE fine_id = ?");
            if (!$update_fine) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $update_fine->bind_param("i", $fine_id);
            $update_fine->execute();

            $return_date = date('Y-m-d H:i:s');
            $update_trans = $conn->prepare("UPDATE transactions SET status = 'returned', return_date = ? WHERE transaction_id = ?");
            $update_trans->bind_param("si", $return_date, $transaction_id);
            $update_trans->execute();

            $update_book = $conn->prepare("UPDATE books SET status = 'available' WHERE book_id = ?");
            $update_book->bind_param("i", $book_id);
            $update_book->execute();

            $conn->commit();
            header("Location: manage_penalties.php?msg=paid");
            exit();
        } else {
            throw new Exception("Fine not found or already paid.");
        }
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: manage_penalties.php?msg=pay_error");
        exit();
    }
}

// 4. Fetch all fines
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all'; // 'all', 'pending', 'paid'
$sql = "SELECT f.fine_id, f.fine_amount, f.days_overdue, f.status, f.due_date,
               u.full_name, u.library_card_id,
               b.title
        FROM fines f
        JOIN users u ON f.user_id = u.user_id
        JOIN books b ON f.book_id = b.book_id";

if ($filter == 'pending') {
    $sql .= " WHERE f.status = 'pending'";
} elseif ($filter == 'paid') {
    $sql .= " WHERE f.status = 'paid'";
}
$sql .= " ORDER BY f.status ASC, f.created_at DESC";

$fines_result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Penalty Management | Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-bg: #111827; --accent: #4f46e5; --bg-main: #f8fafc; --white: #ffffff; --text-main: #1e293b; --text-muted: #64748b; --border: #e2e8f0; --danger: #ef4444; --success: #059669; --warning: #ea580c; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-main); display: flex; color: var(--text-main); }
        .sidebar { width: 260px; background: var(--sidebar-bg); color: white; padding: 40px 24px; position: fixed; height: 100vh; display: flex; flex-direction: column; box-sizing: border-box; }
        .sidebar h2 { font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 50px; display: flex; align-items: center; gap: 10px; }
        .nav-link { text-decoration: none; color: #94a3b8; display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; font-size: 0.9rem; margin-bottom: 8px; transition: 0.3s; }
        .nav-link:hover { color: #fff; background: rgba(255,255,255,0.05); }
        .nav-link.active { background: var(--accent); color: white; }
        .nav-arrow { margin-left: auto; font-size: 0.7rem; opacity: 0.6; }
        .main-content { flex: 1; padding: 50px; margin-left: 260px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid; }
        .alert.success { background: #dcfce7; color: #166534; border-color: #10b981; }
        .alert.error { background: #fee2e2; color: #991b1b; border-color: #dc2626; }
        .top-grid { display: grid; grid-template-columns: 1fr 300px; gap: 25px; margin-bottom: 30px; }
        .table-card { background: var(--white); border-radius: 24px; padding: 35px; border: 1px solid var(--border); }
        .settings-card { background: var(--white); border-radius: 24px; padding: 25px; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; border-bottom: 2px solid var(--border); }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        .status-badge { padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; }
        .status-pending { background: #fef9c3; color: #92400e; }
        .status-paid { background: #dcfce7; color: #166534; }
        .btn-pay { background: var(--success); color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.8rem; }
        .btn-pay:hover { background: #047857; }
        .filter-nav a { text-decoration: none; color: var(--text-muted); font-weight: 600; padding: 8px 16px; border-radius: 8px; }
        .filter-nav a.active { background: var(--accent); color: white; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <h2><i class="fas fa-shield-halved"></i> Admin</h2>
        <nav>
            <a href="admin_dashboard.php" class="nav-link"><i class="fas fa-chart-pie"></i> Dashboard Overview<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="manage_books.php" class="nav-link"><i class="fas fa-book-bookmark"></i> Manage Books<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="manage_users.php" class="nav-link"><i class="fas fa-user-group"></i> Manage Users<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="requests.php" class="nav-link"><i class="fas fa-envelope-open-text"></i> Borrow Requests<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="overdue_books.php" class="nav-link"><i class="fas fa-hourglass-half"></i> Overdue Books<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="manage_penalties.php" class="nav-link active"><i class="fas fa-gavel"></i> Penalty Management<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="admin_report.php" class="nav-link"><i class="fas fa-file-alt"></i> Reports<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> Settings<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="logout.php" class="nav-link" style="margin-top: auto; border-top: 1px solid #334155; padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
        </nav>
    </aside>

    <main class="main-content">
        <h1 style="font-family: 'Playfair Display', serif; font-size: 2.2rem; margin-bottom: 40px;">Penalty Management</h1>

        <?php if ($message) echo $message; ?>

        <div class="table-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <h3 style="margin:0; font-size: 1.2rem;">Fine History</h3>
                    <nav class="filter-nav">
                        <a href="?filter=all" class="<?= $filter == 'all' ? 'active' : '' ?>">All</a>
                        <a href="?filter=pending" class="<?= $filter == 'pending' ? 'active' : '' ?>">Pending</a>
                        <a href="?filter=paid" class="<?= $filter == 'paid' ? 'active' : '' ?>">Paid</a>
                    </nav>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Book Title</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($fines_result && $fines_result->num_rows > 0): ?>
                            <?php while($row = $fines_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['full_name']); ?></strong><br>
                                    <small style="color:var(--text-muted);"><?php echo htmlspecialchars($row['library_card_id']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td>
                                    <strong><?php echo number_format($row['fine_amount']); ?> XAF</strong><br>
                                    <small style="color:var(--text-muted);"><?php echo $row['days_overdue']; ?> days late</small>
                                </td>
                                <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td>
                                    <?php if ($row['status'] == 'pending'): ?>
                                        <a href="?pay_fine_id=<?php echo $row['fine_id']; ?>" class="btn-pay" onclick="return confirm('Mark this fine as paid and return the book?')"><i class="fas fa-check"></i> Mark as Paid</a>
                                    <?php else: ?>
                                        <a href="Reports.php?id=<?php echo $row['fine_id']; ?>" target="_blank" class="btn-pay" style="background:#6366f1;"><i class="fas fa-print"></i> Receipt</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:40px; color:var(--text-muted);">No fines found for this filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
        </div>
    </main>
</body>
</html>
on 