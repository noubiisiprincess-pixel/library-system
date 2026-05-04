<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch detailed activity
$sql = "SELECT u.full_name, u.library_card_id, 
        (SELECT COUNT(*) FROM transactions WHERE user_id = u.user_id AND status = 'active') as current_borrows,
        (SELECT COUNT(*) FROM notifications WHERE user_id = u.user_id) as total_notifications,
        (SELECT SUM(fine_amount) FROM fines WHERE user_id = u.user_id AND status = 'pending') as pending_fines,
        (SELECT SUM(fine_amount) FROM fines WHERE user_id = u.user_id AND status = 'paid') as paid_fines
        FROM users u 
        WHERE u.role = 'user'
        ORDER BY u.full_name ASC";
$report = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library Activity Report</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; color: #334155; }
        .report-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #2563eb; padding-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f1f5f9; padding: 12px; text-align: left; border: 1px solid #cbd5e1; }
        td { padding: 12px; border: 1px solid #cbd5e1; }
        .print-btn { background: #2563eb; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; margin-bottom: 20px; }
        
        /* Hide button when printing */
        @media print {
            .print-btn { display: none; }
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="report-header">
        <h1>OPEN LIBRARY SYSTEM</h1>
        <h2>Official Activity Report</h2>
        <p>Generated on: <?php echo date('F j, Y, g:i a'); ?></p>
    </div>

    <button class="print-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print PDF Report
    </button>
    <a href="admin_dashboard.php" class="no-print" style="margin-left: 15px; color: #64748b;">Back to Dashboard</a>

    <div style="display:flex; justify-content:flex-end; margin-bottom:12px;">
        <input id="search-report" data-table-target="#report-table" type="search" placeholder="Search members in report..." style="padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px; width:260px;">
    </div>

    <table id="report-table">
        <thead>
            <tr>
                <th>Member Full Name</th>
                <th>Library Card ID</th>
                <th>Active Borrows</th>
                <th>Notifications Sent</th>
                <th>Pending Fines</th>
                <th>Paid Fines</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php while($r = $report->fetch_assoc()): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($r['full_name']); ?></strong></td>
                <td><code><?php echo htmlspecialchars($r['library_card_id'] ?: 'NOT ASSIGNED'); ?></code></td>
                <td><?php echo $r['current_borrows']; ?></td>
                <td><?php echo $r['total_notifications']; ?></td>
                <td><?php echo $r['pending_fines'] ? '<span style="color: #dc2626; font-weight: bold;">XAF ' . number_format($r['pending_fines'], 0) . '</span>' : '—'; ?></td>
                <td><?php echo $r['paid_fines'] ? '<span style="color: #10b981; font-weight: bold;">XAF ' . number_format($r['paid_fines'], 0) . '</span>' : '—'; ?></td>
                <td><?php echo (!empty($r['library_card_id'])) ? "✅ Active" : "❌ Pending"; ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div style="margin-top: 50px; text-align: right;">
        <p>__________________________</p>
        <p>Authorized Librarian Signature</p>
    </div>

    <script src="assets/table-search.js"></script>

</body>
</html>