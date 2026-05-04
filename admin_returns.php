<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';

// Handle return submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_transaction_id'])) {
    $transaction_id = intval($_POST['return_transaction_id']);
    $return_date = date('Y-m-d');
    
    // Get transaction details for fine calculation
    $trans_query = $conn->prepare("
        SELECT t.transaction_id, t.user_id, t.book_id, t.due_date
        FROM transactions t
        WHERE t.transaction_id = ? AND t.status = 'active'
    ");
    $trans_query->bind_param("i", $transaction_id);
    $trans_query->execute();
    $transaction = $trans_query->get_result()->fetch_assoc();
    $trans_query->close();
    
    if (!$transaction) {
        $message = "✗ Transaction not found.";
        $message_type = "error";
    } else {
        $conn->begin_transaction();
        
        try {
            // Update transaction to mark as returned
            $update_stmt = $conn->prepare("UPDATE transactions SET status = 'returned', return_date = ? WHERE transaction_id = ?");
            $update_stmt->bind_param("si", $return_date, $transaction_id);
            $update_stmt->execute();
            
            // Update book status to available
            $book_stmt = $conn->prepare("UPDATE books SET status = 'available' WHERE book_id = ?");
            $book_stmt->bind_param("i", $transaction['book_id']);
            $book_stmt->execute();
            
            // Check if fine is needed (only if overdue)
            $is_overdue = strtotime($return_date) > strtotime($transaction['due_date']);
            
            if ($is_overdue) {
                createFineRecord($conn, $transaction_id, $transaction['user_id'], $transaction['book_id'], $transaction['due_date'], $return_date);
            }
            
            $conn->commit();
            
            $message = "✓ Book returned successfully!";
            if ($is_overdue) {
                $days_late = getDaysOverdue($transaction['due_date'], $return_date);
                $fine_amount = calculateFine($transaction['due_date'], $return_date);
                $message .= " Fine of XAF " . number_format($fine_amount, 0) . " applied (" . $days_late . " day" . ($days_late !== 1 ? 's' : '') . " overdue).";
            }
            $message_type = "success";
            
        } catch (Exception $e) {
            $conn->rollback();
            $message = "✗ Error processing return: " . $e->getMessage();
            $message_type = "error";
        }
    }
}

// Handle Search
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where_clause = "WHERE t.status = 'active'";
if ($search) {
    $where_clause .= " AND (t.borrow_code LIKE '%$search%' OR u.full_name LIKE '%$search%' OR u.library_card_id LIKE '%$search%' OR b.title LIKE '%$search%')";
}

// Fetch active borrowings
$active_query = $conn->query("
    SELECT t.transaction_id, t.due_date, t.borrow_code, u.full_name, u.library_card_id, b.title, b.author
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    JOIN books b ON t.book_id = b.book_id
    $where_clause
    ORDER BY t.due_date ASC
");

$active_borrowed = [];
while ($row = $active_query->fetch_assoc()) {
    $active_borrowed[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Returns | Open Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg: #1e293b; --card: #ffffff; --primary: #6366f1; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg); color: #334155; }
        
        nav { background: #0f172a; padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; color: white; }
        
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        .page-title { color: white; margin-bottom: 30px; font-size: 2rem; display: flex; align-items: center; gap: 15px; }
        
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: 600; }
        .success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
        .error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        
        .panel { background: var(--card); border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .panel h2 { margin-bottom: 20px; color: #0f172a; }
        
        .borrow-item { background: #f8fafc; border-left: 4px solid; padding: 15px; border-radius: 8px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; }
        .borrow-item.overdue { border-left-color: #ef4444; background: #fee2e2; }
        .borrow-item.dueSoon { border-left-color: #f59e0b; background: #fffbeb; }
        .borrow-item.normal { border-left-color: #10b981; }
        
        .borrow-info h3 { margin: 0 0 5px 0; color: #0f172a; font-size: 1rem; }

        .borrow-info small { color: #64748b; display: block; margin: 2px 0; }
        
        .borrow-status { font-weight: 700; margin-top: 5px; }
        .status-overdue { color: #dc2626; }
        .status-dueSoon { color: #f59e0b; }
        .status-normal { color: #10b981; }

        
        .btn-return { background: #10b981; color: white; padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-return:hover { background: #059669; }
        .btn-return.overdue { background: #ef4444; }
        .btn-return.overdue:hover { background: #dc2626; }
        
        .empty-state { text-align: center; padding: 40px; color: #64748b; }
        .empty-state i { font-size: 3rem; color: #cbd5e1; margin-bottom: 15px; }
        
        .back-link { margin-top: 20px; }
        .back-link a { color: var(--primary); text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<nav>
    <div style="font-weight:700; font-size: 1.2rem;"><i class="fas fa-university"></i> OPEN LIBRARY</div>
    <a href="admin_dashboard.php" style="color: white; text-decoration: none;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</nav>

<div class="container">
    <div class="page-title">
        <i class="fas fa-undo"></i> Book Returns Management
    </div>

    <?php if($message): ?>
        <div class="alert <?php echo $message_type; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="panel">
        <h2><i class="fas fa-book"></i> Active Borrowings</h2>

        <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px;">
            <input type="text" name="search" placeholder="Scan Borrow Code, User ID, or Name..." value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
            <button type="submit" class="btn-return" style="background: #6366f1;">Search</button>
            <?php if($search): ?><a href="admin_returns.php" class="btn-return" style="background: #94a3b8; text-decoration:none; display:inline-flex; align-items:center;">Clear</a><?php endif; ?>
        </form>

        <?php if (count($active_borrowed) > 0): ?>
            <div>
                <?php foreach ($active_borrowed as $borrow): 
                    $due = strtotime($borrow['due_date']);
                    $today = time();
                    $is_overdue = $today > $due;
                    $days_left = ceil(($due - $today) / 86400);
                    $css_class = $is_overdue ? 'overdue' : ($days_left <= 3 ? 'dueSoon' : 'normal');
                ?>
                <div class="borrow-item <?php echo $css_class; ?>">
                    <div class="borrow-info">
                        <h3><?php echo htmlspecialchars($borrow['title']); ?></h3>
                        <div style="font-family: monospace; background: rgba(0,0,0,0.05); display: inline-block; padding: 2px 6px; border-radius: 4px; margin-bottom: 4px; font-weight: bold; color: #334155;"><?php echo htmlspecialchars($borrow['borrow_code']); ?></div>
                        <small><strong>Member:</strong> <?php echo htmlspecialchars($borrow['full_name']); ?> (<?php echo htmlspecialchars($borrow['library_card_id']); ?>)</small>
                        <small><strong>Author:</strong> <?php echo htmlspecialchars($borrow['author']); ?></small>
                        <small><strong>Due Date:</strong> <?php echo date('M d, Y', $due); ?></small>
                        
                        <?php if ($is_overdue): ?>
                            <div class="borrow-status status-overdue">❌ OVERDUE by <?php echo abs($days_left); ?> day<?php echo abs($days_left) !== 1 ? 's' : ''; ?></div>
                        <?php elseif ($days_left <= 3): ?>
                            <div class="borrow-status status-dueSoon">⚠ Due soon (<?php echo $days_left; ?> day<?php echo $days_left !== 1 ? 's' : ''; ?> left)</div>
                        <?php else: ?>
                            <div class="borrow-status status-normal">✓ <?php echo $days_left; ?> day<?php echo $days_left !== 1 ? 's' : ''; ?> remaining</div>
                        <?php endif; ?>
                    </div>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="return_transaction_id" value="<?php echo $borrow['transaction_id']; ?>">
                        <button type="submit" class="btn-return <?php echo $is_overdue ? 'overdue' : ''; ?>" onclick="return confirm('Mark this book as returned?');">
                            <i class="fas fa-check"></i> Mark Returned
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>No Active Borrowings</h3>
                <p>All books are returned!</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="back-link">
        <a href="admin_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</div>

</body>

</html>
