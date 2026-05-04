<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? 'Member';

// Handle fine payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_fine'])) {
    $fine_id = intval($_POST['fine_id']);
    
    // Verify the fine belongs to the user
    $verify = $conn->prepare("SELECT fine_id FROM fines WHERE fine_id = ? AND user_id = ?");
    $verify->bind_param("ii", $fine_id, $user_id);
    $verify->execute();
    
    if ($verify->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE fines SET status = 'paid', paid_date = NOW() WHERE fine_id = ?");
        $stmt->bind_param("i", $fine_id);
        
        if ($stmt->execute()) {
            // Redirect to payment receipt and open print dialog
            header("Location: payment_receipt.php?id=" . $fine_id . "&print=1");
            exit();
        } else {
            $message = "✗ Error processing payment. Please try again.";
            $message_type = "error";
        }
        $stmt->close();
    }
    $verify->close();
}

// Fetch user's fines
$fines_query = $conn->prepare("
    SELECT f.fine_id, f.due_date, f.days_overdue, f.fine_amount, f.status, f.paid_date,
           b.title, b.author
    FROM fines f
    JOIN books b ON f.book_id = b.book_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$fines_query->bind_param("i", $user_id);
$fines_query->execute();
$fines = $fines_query->get_result();

// Calculate totals
$total_pending = 0;
$total_paid = 0;
$fines_data = [];

while ($fine = $fines->fetch_assoc()) {
    $fines_data[] = $fine;
    if ($fine['status'] === 'pending') {
        $total_pending += $fine['fine_amount'];
    } else {
        $total_paid += $fine['fine_amount'];
    }
}

$fines_query->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Fines | Open Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        :root { --bg: #1e293b; --card: #ffffff; --primary: #6366f1; --accent: #10b981; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-light); color: var(--text-gray); }
        
        nav { background: #0f172a; padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; color: white; }
        nav a { color: #f8fafc; text-decoration: none; font-weight: 600; }
        nav a:hover { color: #f59e0b; }
        
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
        
        .page-title { color: white; margin-bottom: 30px; font-size: 2rem; display: flex; align-items: center; gap: 15px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        
        .stat-card { background: var(--card); padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-left: 4px solid; }
        .stat-card.pending { border-left-color: #ef4444; }
        .stat-card.paid { border-left-color: #10b981; }
        
        .stat-label { color: #64748b; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; margin-bottom: 8px; }
        .stat-value { font-size: 2rem; font-weight: 700; color: #0f172a; }
        
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: 600; }
        .success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
        .error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        .info { background: #dbeafe; color: #1e40af; border-left: 4px solid #3b82f6; }
        
        .panel { background: var(--card); border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        
        .panel h2 { margin-bottom: 20px; color: #0f172a; display: flex; align-items: center; gap: 10px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #f1f5f9; padding: 12px; text-align: left; border: 1px solid #cbd5e1; font-weight: 700; color: #475569; }
        td { padding: 12px; border: 1px solid #cbd5e1; }
        tr:hover { background: #f8fafc; }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .pending { background: #fef3c7; color: #b45309; }
        .paid { background: #dcfce7; color: #166534; }
        .waived { background: #e0e7ff; color: #4338ca; }
        
        .amount { font-weight: 700; color: #0f172a; }
        .amount.pending { color: #ef4444; }
        .amount.paid { color: #10b981; }
        
        .btn-pay { background: #6366f1; color: white; padding: 6px 12px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.9rem; transition: 0.2s; }
        .btn-pay:hover { background: #4f46e5; }
        
        .empty-state { text-align: center; padding: 40px; color: #64748b; }
        .empty-state i { font-size: 3rem; color: #cbd5e1; margin-bottom: 15px; }
        
        .back-link { margin-top: 20px; }
        .back-link a { color: #6366f1; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<nav>
    <div style="font-weight:700; font-size: 1.2rem;"><i class="fas fa-university"></i> OPEN LIBRARY</div>
    <div>
        <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="user_notifications.php" style="margin-left: 20px;"><i class="fas fa-bell"></i> Notifications</a>
        <a href="logout.php" style="margin-left: 20px; color: #f87171;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-title">
        <i class="fas fa-file-invoice-dollar"></i> My Fines & Penalties
    </div>

    <?php if(isset($message)): ?>
        <div class="alert <?php echo $message_type; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card pending">
            <div class="stat-label">Pending Fines</div>
            <div class="stat-value" style="color: #ef4444;"><?php echo count(array_filter($fines_data, fn($f) => $f['status'] === 'pending')); ?></div>
        </div>
        <div class="stat-card pending">
            <div class="stat-label">Total Pending Amount</div>
            <div class="stat-value" style="color: #ef4444;">XAF <?php echo number_format($total_pending, 0); ?></div>
        </div>
        <div class="stat-card paid">
            <div class="stat-label">Paid Fines</div>
            <div class="stat-value" style="color: #10b981;"><?php echo count(array_filter($fines_data, fn($f) => $f['status'] === 'paid')); ?></div>
        </div>
        <div class="stat-card paid">
            <div class="stat-label">Total Paid</div>
            <div class="stat-value" style="color: #10b981;">XAF <?php echo number_format($total_paid, 0); ?></div>
        </div>
    </div>

    <div class="panel">
        <h2><i class="fas fa-list"></i> Fine Details</h2>

        <?php if (count($fines_data) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Book Title</th>
                        <th>Due Date</th>
                        <th>Days Overdue</th>
                        <th>Fine Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fines_data as $fine): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($fine['title']); ?></strong><br><small style="color: #64748b;"><?php echo htmlspecialchars($fine['author']); ?></small></td>
                        <td><?php echo date('M d, Y', strtotime($fine['due_date'])); ?></td>
                        <td><?php echo $fine['days_overdue']; ?> day<?php echo $fine['days_overdue'] !== 1 ? 's' : ''; ?></td>
                        <td class="amount pending">XAF <?php echo number_format($fine['fine_amount'], 0); ?></td>
                        <td><span class="status-badge <?php echo htmlspecialchars($fine['status']); ?>"><?php echo ucfirst($fine['status']); ?></span></td>
                        <td>
                            <?php if ($fine['status'] === 'pending'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="fine_id" value="<?php echo $fine['fine_id']; ?>">
                                    <button type="submit" name="pay_fine" class="btn-pay"><i class="fas fa-check"></i> Mark Paid</button>
                                </form>
                            <?php elseif ($fine['status'] === 'paid'): ?>
                                <a href="payment_receipt.php?id=<?php echo $fine['fine_id']; ?>&print=1" style="color: #10b981; font-size: 0.9rem; text-decoration: none;"><i class="fas fa-receipt"></i> View Receipt</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-smile"></i>
                <h3>No Fines</h3>
                <p>Great! You have no outstanding fines.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="back-link">
        <a href="user_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</div>

</body>
</html>
