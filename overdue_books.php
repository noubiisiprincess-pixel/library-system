<?php
session_start();
include 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// 2. AUTOMATIC LOGIC: Mark records as 'overdue'
// If the current date is greater than the due_date and the book is still 'active', mark it 'overdue'.
$current_date = date('Y-m-d');
$update_sql = "UPDATE transactions SET status = 'overdue' WHERE status = 'active' AND due_date < '$current_date'";
$conn->query($update_sql);

// 2.5 AUTOMATIC LOGIC: Create or Update fine records for all overdue items
$overdue_transactions_sql = "SELECT transaction_id, user_id, book_id, due_date FROM transactions WHERE status = 'overdue'";
$overdue_transactions_result = $conn->query($overdue_transactions_sql);

if ($overdue_transactions_result) {
    while ($trans = $overdue_transactions_result->fetch_assoc()) {
        $check_fine_stmt = $conn->prepare("SELECT fine_id FROM fines WHERE transaction_id = ?");
        $check_fine_stmt->bind_param("i", $trans['transaction_id']);
        $check_fine_stmt->execute();
        $fine_exists = $check_fine_stmt->get_result()->num_rows > 0;
        $check_fine_stmt->close();

        if (!$fine_exists) {
            // Create a new fine record if it doesn't exist
            createFineRecord($conn, $trans['transaction_id'], $trans['user_id'], $trans['book_id'], $trans['due_date']);
        } else {
            // Update existing fine record for each day it's overdue
            $days_overdue = getDaysOverdue($trans['due_date']);
            $fine_amount = calculateFine($trans['due_date']);
            $conn->query("UPDATE fines SET days_overdue = $days_overdue, fine_amount = $fine_amount WHERE transaction_id = {$trans['transaction_id']} AND status = 'pending'");
        }
    }
}

// 3. Fetch Overdue Books
$sql = "SELECT t.transaction_id, t.due_date, t.status,
               u.full_name, u.library_card_id, u.phone_number,
               b.title,
               f.days_overdue, f.fine_amount
        FROM transactions t
        JOIN users u ON t.user_id = u.user_id
        JOIN books b ON t.book_id = b.book_id
        LEFT JOIN fines f ON t.transaction_id = f.transaction_id AND f.status = 'pending'
        WHERE t.status = 'overdue'
        ORDER BY t.due_date ASC";

$result = $conn->query($sql);
$count = $result ? $result->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overdue Books | Library Admin</title>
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

        /* Sidebar */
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

        /* Content */
        .main-content { flex: 1; padding: 50px; margin-left: 260px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .header-flex h1 { font-family: 'Playfair Display', serif; font-size: 2.2rem; margin: 0; display: flex; align-items: center; gap: 12px; }
        .badge-count { background: var(--danger); color: white; border-radius: 20px; padding: 4px 12px; font-size: 0.8rem; font-weight: 700; }

        /* Table */
        .table-card { background: var(--white); border-radius: 24px; padding: 35px; border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; border-bottom: 1px solid var(--border); letter-spacing: 1px; }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        
        .days-late { color: var(--danger); font-weight: 700; }
        .penalty { background: #fee2e2; color: #991b1b; padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 0.85rem; }
        .lib-id { font-family: 'Courier New', monospace; background: #f1f5f9; padding: 4px; border-radius: 4px; font-size: 0.85rem; }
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
            <a href="requests.php" class="nav-link">
                <i class="fas fa-envelope-open-text"></i> Borrow Requests<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="overdue_books.php" class="nav-link active">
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
            <h1><i class="fas fa-exclamation-circle"></i> Overdue Books <span class="badge-count"><?php echo $count; ?></span></h1>
        </header>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Book Title</th>
                        <th>Due Date</th>
                        <th>Days Late</th>
                        <th>Days Remaining</th>
                        <th>Penalty (500 XAF/day)</th>
                        <th>Contact</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_penalty = 0;
                    if($count > 0): ?>
                        <?php while($row = $result->fetch_assoc()): 
                            // Calculate Days Late and Penalty
                            $days_late = $row['days_overdue'] ?? getDaysOverdue($row['due_date']);
                            $penalty = $row['fine_amount'] ?? ($days_late * FINE_RATE_PER_DAY);
                            $days_remaining = -$days_late;
                            $total_penalty += $penalty;
                            $due_date = new DateTime($row['due_date']);
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($row['full_name']); ?></strong><br>
                                <span class="lib-id"><?php echo htmlspecialchars($row['library_card_id']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo $due_date->format('M d, Y'); ?></td>
                            <td><span class="days-late"><?php echo $days_late; ?> days</span></td>
                            <td><span class="days-late"><?php echo $days_remaining; ?> days</span></td>
                            <td><span class="penalty"><?php echo number_format($penalty); ?> XAF</span></td>
                            <td><a href="https://wa.me/<?php echo str_replace(['+', ' '], '', $row['phone_number']); ?>" target="_blank" style="color:var(--accent); text-decoration:none;"><i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($row['phone_number']); ?></a></td>
                        </tr>
                        <?php endwhile; ?>
                        <tr style="background: #f8fafc; font-weight: bold; border-top: 2px solid #e2e8f0;">
                            <td colspan="5" style="text-align: right; color: var(--text-main);">TOTAL PENALTY (<?php echo $count; ?> Books):</td>
                            <td style="color: var(--danger); font-size: 1rem;"><?php echo number_format($total_penalty); ?> XAF</td>
                            <td></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--text-muted);">No overdue books found. Good job!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
