<?php
require 'src/includes/request_hist.inc.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request History | Library Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; background: #f0f4f8; margin: 0; padding: 20px; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { margin: 0; color: #1e293b; }
        
        .container { max-width: 1400px; margin: 0 auto; }
        
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); text-align: center; }
        .stat-card h3 { margin: 0; font-size: 0.85rem; color: #64748b; text-transform: uppercase; }
        .stat-card .number { font-size: 2.5rem; font-weight: 700; color: #1e293b; }
        .stat-pending { border-left: 4px solid #f59e0b; }
        .stat-approved { border-left: 4px solid #10b981; }
        .stat-rejected { border-left: 4px solid #ef4444; }
        
        .controls { display: flex; gap: 12px; margin-bottom: 20px; align-items: center; }
        .search-box { padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; flex: 1; max-width: 350px; }
        
        .filter-btn { padding: 8px 16px; border: 1px solid #e2e8f0; background: white; border-radius: 6px; cursor: pointer; transition: 0.2s; }
        .filter-btn.active { background: #3b82f6; color: white; border-color: #3b82f6; }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            background: white; 
            border-radius: 12px; 
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        thead { background: #f8fafc; border-bottom: 2px solid #e2e8f0; }
        th { padding: 15px; text-align: left; font-weight: 600; color: #64748b; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; color: #1e293b; }
        tbody tr:hover { background: #f8fafc; }
        
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #dcfce7; color: #166534; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        
        .lib-code { font-family: 'Courier New', monospace; background: #f0f4f8; padding: 4px 8px; border-radius: 4px; font-weight: bold; color: #3b82f6; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #64748b; }
        .empty-icon { font-size: 3rem; margin-bottom: 15px; opacity: 0.5; }
        
        .back-btn { color: #3b82f6; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1><i class="fas fa-history"></i> Request History</h1>
        <a href="admin_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
    
    <div class="stats">
        <div class="stat-card stat-pending">
            <h3>Pending</h3>
            <div class="number"><?php echo $status_counts['pending']; ?></div>
        </div>
        <div class="stat-card stat-approved">
            <h3>Approved</h3>
            <div class="number"><?php echo $status_counts['approved']; ?></div>
        </div>
        <div class="stat-card stat-rejected">
            <h3>Rejected</h3>
            <div class="number"><?php echo $status_counts['rejected']; ?></div>
        </div>
    </div>
    
    <div class="controls">
        <input id="search-history" type="search" class="search-box" placeholder="Search by member name, card ID, or book title...">
        <button class="filter-btn active" onclick="filterByStatus('all')">All</button>
        <button class="filter-btn" onclick="filterByStatus('pending')">Pending</button>
        <button class="filter-btn" onclick="filterByStatus('approved')">Approved</button>
        <button class="filter-btn" onclick="filterByStatus('rejected')">Rejected</button>
    </div>

    <?php if($result && $result->num_rows > 0): ?>
        <table id="history-table">
            <thead>
                <tr>
                    <th>Member Name</th>
                    <th>Library Card ID</th>
                    <th>Book Requested</th>
                    <th>Status</th>
                    <th>Request Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr data-status="<?php echo $row['status']; ?>">
                    <td><strong><?php echo htmlspecialchars($row['full_name'] ?? 'Unknown User'); ?></strong></td>
                    <td><span class="lib-code"><?php echo htmlspecialchars($row['library_card_id'] ?? 'N/A'); ?></span></td>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($row['title'] ?? 'Unknown Book'); ?></div>
                        <small style="color: #64748b;"><i class="fas fa-pen"></i> <?php echo htmlspecialchars($row['author'] ?? 'Unknown'); ?></small>
                    </td>
                    <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                    <td><?php echo date('M d, Y @ H:i', strtotime($row['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-inbox"></i></div>
            <h3>No Request History</h3>
            <p>No book requests have been made yet.</p>
        </div>
    <?php endif; ?>
</div>

<script>
function filterByStatus(status) {
    const table = document.getElementById('history-table');
    if (!table) return;
    
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        if (status === 'all' || row.getAttribute('data-status') === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
    
    // Update button states
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
}

// Simple search functionality
document.getElementById('search-history')?.addEventListener('keyup', function() {
    const query = this.value.toLowerCase();
    const rows = document.querySelectorAll('#history-table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
    });
});
</script>

</body>
</html>
