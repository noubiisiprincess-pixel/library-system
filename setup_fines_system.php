<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_fines_table'])) {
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
        $message = "✓ Fines table created successfully!";
        $message_type = "success";
    } else {
        $message = "✗ Error creating table: " . $conn->error;
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Fines System | Open Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, sans-serif; background: #1e293b; color: #334155; }
        nav { background: #0f172a; color: white; padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 600px; margin: 50px auto; padding: 0 20px; }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { color: #0f172a; margin-bottom: 20px; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; }
        .success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
        .error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        .btn { background: #6366f1; color: white; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; transition: 0.2s; }
        .btn:hover { background: #4f46e5; }
        .back-link { margin-top: 20px; text-align: center; }
        .back-link a { color: #6366f1; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<nav>
    <div style="font-weight:700; font-size: 1.2rem;"><i class="fas fa-university"></i> OPEN LIBRARY</div>
    <a href="admin_dashboard.php" style="color: white; text-decoration: none;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</nav>

<div class="container">
    <div class="card">
        <h1><i class="fas fa-exclamation-triangle"></i> Setup Fine System</h1>
        
        <?php if(isset($message)): ?>
            <div class="alert <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <p style="margin-bottom: 20px; color: #64748b;">
            This will create a new <strong>fines</strong> table to track penalties for overdue books.
        </p>

        <form method="POST">
            <button type="submit" name="create_fines_table" class="btn" style="width: 100%;">
                <i class="fas fa-plus"></i> Create Fines Table
            </button>
        </form>

        <div class="back-link">
            <a href="admin_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>
