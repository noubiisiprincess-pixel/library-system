<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle Waive Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['waive_fine'])) {
    $fine_id = intval($_POST['fine_id']);
    $stmt = $conn->prepare("UPDATE fines SET status = 'waived' WHERE fine_id = ? AND status = 'pending'");
    $stmt->bind_param("i", $fine_id);
    if ($stmt->execute()) {
        header("Location: admin_fines.php?msg=waived");
        exit();
    }
}

// Fetch Fines
$query = "
    SELECT f.fine_id, f.fine_amount, f.days_overdue, f.status, f.created_at,
           u.full_name, u.library_card_id,
           b.title
    FROM fines f
    JOIN users u ON f.user_id = u.user_id
    JOIN books b ON f.book_id = b.book_id
    ORDER BY f.created_at DESC
";
$result = $conn->query($query);

// Calculate Stats
$stats_query = $conn->query("
    SELECT 
        COUNT(CASE WHEN status='pending' THEN 1 END) as pending_count,
        SUM(CASE WHEN status='pending' THEN fine_amount ELSE 0 END) as pending_amount,
        COUNT(CASE WHEN status='paid' THEN 1 END) as paid_count,
        SUM(CASE WHEN status='paid' THEN fine_amount ELSE 0 END) as paid_amount,
        COUNT(CASE WHEN status='waived' THEN 1 END) as waived_count,
        SUM(CASE WHEN status='waived' THEN fine_amount ELSE 0 END) as waived_amount
    FROM fines
");
$stats = $stats_query->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fines Management | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: system-ui, sans-serif; background: #f0f4f8; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; border-left: 4px solid; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .stat-label { color: #64748b; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; }
        .stat-value { font-size: 1.8rem; font-weight: 700; margin-top: 5px; }
        .stat-sub { font-size: 0.9rem; color: #64748b; }
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        th { background: #f8fafc; padding: 15px; text-align: left; font-weight: 600; color: #64748b; border-bottom: 2px solid #e2e8f0; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-paid { background: #dcfce7; color: #166534; }
        .status-waived { background: #f3e8ff; color: #6b21a8; }
        
        .btn-waive { background: #ef4444; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.8rem; }
        .btn-waive:hover { background: #dc2626; }
        
        .back-btn { color: #3b82f6; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1><i class="fas fa-gavel"></i> Fines Management</h1>
        <a href="admin_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card" style="border-color: #f59e0b;">
            <div class="stat-label">Pending Fines</div>
            <div class="stat-value" style="color: #d97706;">XAF <?php echo number_format($stats['pending_amount'], 0); ?></div>
            <div class="stat-sub"><?php echo $stats['pending_count']; ?> unpaid fines</div>
        </div>
        <div class="stat-card" style="border-color: #10b981;">
            <div class="stat-label">Collected</div>
            <div class="stat-value" style="color: #059669;">XAF <?php echo number_format($stats['paid_amount'], 0); ?></div>
            <div class="stat-sub"><?php echo $stats['paid_count']; ?> paid fines</div>
        </div>
        <div class="stat-card" style="border-color: #8b5cf6;">
            <div class="stat-label">Waived</div>
            <div class="stat-value" style="color: #7c3aed;">XAF <?php echo number_format($stats['waived_amount'], 0); ?></div>
            <div class="stat-sub"><?php echo $stats['waived_count']; ?> waived fines</div>
        </div>
    </div>

    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'waived'): ?>
        <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #10b981;">
            ✓ Fine waived successfully.
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Member</th>
                <th>Book Details</th>
                <th>Overdue</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($row['full_name']); ?></strong><br>
                        <small style="color: #64748b;"><?php echo htmlspecialchars($row['library_card_id']); ?></small>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($row['title']); ?>
                    </td>
                    <td>
                        <?php echo $row['days_overdue']; ?> days
                    </td>
                    <td>
                        <strong>XAF <?php echo number_format($row['fine_amount'], 0); ?></strong>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $row['status']; ?>">
                            <?php echo ucfirst($row['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                    </td>
                    <td>
                        <?php if($row['status'] == 'pending'): ?>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to waive this fine?');">
                                <input type="hidden" name="fine_id" value="<?php echo $row['fine_id']; ?>">
                                <button type="submit" name="waive_fine" class="btn-waive">
                                    <i class="fas fa-times-circle"></i> Waive
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="color: #cbd5e1;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align: center; padding: 40px; color: #64748b;">No fines found in the system.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>