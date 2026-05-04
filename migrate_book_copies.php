<?php
/**
 * Migration: Add Book Copy Tracking
 * This script adds available_copies and total_copies columns to the books table
 * to support multiple users borrowing the same book.
 */

session_start();
include 'config.php';

// Security: Only admin can run this
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'run_migration') {
        try {
            // Check if columns already exist
            $check = $conn->query("SHOW COLUMNS FROM books LIKE 'available_copies'");
            
            if ($check->num_rows > 0) {
                $message = "Migration already applied - columns already exist!";
                $message_type = 'warning';
            } else {
                // Add columns if they don't exist
                $conn->begin_transaction();
                
                // Add total_copies column (default 1 for existing books)
                $conn->query("ALTER TABLE books ADD COLUMN total_copies INT NOT NULL DEFAULT 1 AFTER status");
                
                // Add available_copies column (initialize to total_copies, or 1 if status is available)
                $conn->query("ALTER TABLE books ADD COLUMN available_copies INT NOT NULL DEFAULT 1 AFTER total_copies");
                
                // Update existing books: if status is 'borrowed', set available_copies to 0
                // But keep total_copies as 1 (we're preserving existing data)
                $conn->query("UPDATE books SET available_copies = CASE WHEN status = 'available' THEN 1 ELSE 0 END");
                
                $conn->commit();
                
                $message = "✓ Migration successful! Added book copy tracking to your system.";
                $message_type = 'success';
            }
        } catch (Exception $e) {
            $conn->rollback();
            $message = "✗ Migration failed: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration | Open Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 20px;
        }
        .container { max-width: 700px; width: 100%; }
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .card-header h1 {
            margin: 0;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .card-body { padding: 40px; }
        
        .info-box {
            background: #f0f4f8;
            border-left: 4px solid #667eea;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            line-height: 1.6;
            color: #333;
        }
        .info-box h3 { margin-top: 0; color: #667eea; }
        .info-box ul { margin: 10px 0; padding-left: 20px; }
        .info-box li { margin: 8px 0; }
        
        .alert {
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background: #dcfce7; color: #166534; border-left: 4px solid #10b981; }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        .alert-warning { background: #fef3c7; color: #92400e; border-left: 4px solid #f59e0b; }
        
        .button-group { display: flex; gap: 12px; justify-content: space-between; margin-top: 30px; }
        .btn { padding: 14px 28px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 1rem; transition: 0.3s; text-decoration: none; display: inline-block; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; flex: 1; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102,126,234,0.4); }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        .btn-secondary:hover { background: #cbd5e1; }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="card-header">
            <h1><i class="fas fa-database"></i> Database Migration</h1>
        </div>
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo ($message_type === 'success') ? 'check-circle' : (($message_type === 'error') ? 'exclamation-circle' : 'info-circle'); ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> Enable Multi-Copy Borrowing</h3>
                <p>This one-time migration will update your database to allow tracking multiple copies of the same book, fixing the error on the "Issue Book" page.</p>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="run_migration">
                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-play"></i> Run Migration
                    </button>
                    <a href="admin_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>