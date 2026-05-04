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
$setup_complete = false;

// Check if fines table already exists
$tables_query = $conn->query("SHOW TABLES LIKE 'fines'");
$table_exists = $tables_query && $tables_query->num_rows > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_fines_table'])) {
    if (!$table_exists) {
        // Create fines table
        $sql = "
        CREATE TABLE IF NOT EXISTS fines (
            fine_id INT PRIMARY KEY AUTO_INCREMENT,
            transaction_id INT NOT NULL,
            user_id INT NOT NULL,
            book_id INT NOT NULL,
            due_date DATE NOT NULL,
            return_date DATE,
            days_overdue INT DEFAULT 0,
            fine_amount DECIMAL(10,2) DEFAULT 0,
            status ENUM('pending', 'paid', 'waived') DEFAULT 'pending',
            paid_date DATETIME,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            FOREIGN KEY (transaction_id) REFERENCES transactions(transaction_id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE,
            
            INDEX idx_user_id (user_id),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if ($conn->query($sql) === TRUE) {
            $message = "✓ Fines system initialized successfully!";
            $message_type = "success";
            $setup_complete = true;
        } else {
            $message = "✗ Error creating fines table: " . $conn->error;
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fine System Setup | Open Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg: #1e293b; --card: #ffffff; --primary: #6366f1; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg, var(--bg) 0%, #0f172a 100%); color: #334155; min-height: 100vh; }
        
        .container { max-width: 600px; margin: 50px auto; padding: 0 20px; }
        
        .card { background: var(--card); border-radius: 15px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        
        h1 { color: #0f172a; margin-bottom: 10px; display: flex; align-items: center; gap: 12px; }
        .subtitle { color: #64748b; margin-bottom: 20px; }
        
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: 600; }
        .success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
        .error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        
        .feature-list { background: #f0fdf4; border-left: 4px solid #10b981; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .feature-list h3 { color: #166534; margin-bottom: 12px; margin-top: 0; }
        .feature-list ul { margin: 0; padding-left: 20px; }
        .feature-list li { margin: 8px 0; color: #065f46; }
        
        .btn { background: var(--primary); color: white; padding: 14px 28px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 1rem; transition: 0.3s; width: 100%; }
        .btn:hover { background: #4f46e5; }
        .btn:disabled { background: #cbd5e1; cursor: not-allowed; }
        
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 6px; font-weight: 600; margin-bottom: 20px; }
        .status-active { background: #dcfce7; color: #166534; }
        .status-inactive { background: #fee2e2; color: #991b1b; }
        
        .info-box { background: #dbeafe; border-left: 4px solid #3b82f6; padding: 15px; border-radius: 8px; margin-bottom: 20px; color: #1e40af; }
        
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: var(--primary); text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1><i class="fas fa-gavel"></i> Fine System Setup</h1>
        <p class="subtitle">Configure the penalty system for overdue books</p>

        <?php if ($table_exists): ?>
            <div class="status-badge status-active">
                <i class="fas fa-check-circle"></i> System Active
            </div>
        <?php else: ?>
            <div class="status-badge status-inactive">
                <i class="fas fa-exclamation-circle"></i> System Not Initialized
            </div>
        <?php endif; ?>

        <?php if($message): ?>
            <div class="alert <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if($table_exists && !$_POST): ?>
            <div class="info-box">
                <strong><i class="fas fa-check"></i> Good News!</strong> The fines system is already set up and ready to use. You can now access the fines management features from the admin dashboard.
            </div>
        <?php else: ?>
            <div class="feature-list">
                <h3><i class="fas fa-list"></i> What This System Includes</h3>
                <ul>
                    <li><strong>500 FRW per day</strong> fine for each overdue book</li>
                    <li><strong>User Fines Page</strong> - Members can view and pay their fines</li>
                    <li><strong>Admin Fines Management</strong> - Admins can view and waive fines</li>
                    <li><strong>Automatic Fine Creation</strong> - Fines calculated when books are returned late</li>
                    <li><strong>Fine Tracking</strong> - Complete history of pending, paid, and waived fines</li>
                    <li><strong>Integration</strong> - Fine alerts in user dashboard</li>
                </ul>
            </div>

            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <h4 style="margin-top: 0; color: #0f172a;">How It Works:</h4>
                <ol style="margin: 10px 0; padding-left: 20px; color: #475569;">
                    <li>User borrows a book for 14 days</li>
                    <li>If book is not returned by due date, a fine is calculated</li>
                    <li>Fine amount: <strong>500 FRW × number of overdue days</strong></li>
                    <li>User can view fines in "My Fines" or Dashboard alert</li>
                    <li>Admin can waive fines if needed</li>
                    <li>Fine status: Pending → Paid/Waived</li>
                </ol>
            </div>

            <?php if (!$table_exists): ?>
                <form method="POST">
                    <button type="submit" name="create_fines_table" class="btn">
                        <i class="fas fa-cog"></i> Initialize Fine System
                    </button>
                </form>
            <?php else: ?>
                <button class="btn" disabled>
                    <i class="fas fa-check"></i> System Already Initialized
                </button>
            <?php endif; ?>
        <?php endif; ?>

        <div class="back-link">
            <a href="admin_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>
