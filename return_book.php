<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = "";

// Handle Return Confirmation (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_return'])) {
    $t_id = intval($_POST['transaction_id']);
    $return_date = date('Y-m-d');
    
    // Validate transaction exists and is active
    $chk = $conn->prepare("SELECT * FROM transactions WHERE transaction_id = ? AND status = 'active'");
    $chk->bind_param("i", $t_id);
    $chk->execute();
    $trans = $chk->get_result()->fetch_assoc();
    
    if ($trans) {
        $conn->begin_transaction();
        try {
            // 1. Update Transaction Status
            $upd = $conn->prepare("UPDATE transactions SET status = 'returned', return_date = ? WHERE transaction_id = ?");
            $upd->bind_param("si", $return_date, $t_id);
            $upd->execute();
            
            // 2. Update Book Inventory
            $book_id = $trans['book_id'];
            
            // Increment available copies
            // Check if column exists or just update status based on your schema. 
            // Assuming 'available_copies' column exists based on your issue_books.php logic.
            $conn->query("UPDATE books SET available_copies = available_copies + 1 WHERE book_id = $book_id");
            
            // Mark book as available
            $conn->query("UPDATE books SET status = 'available' WHERE book_id = $book_id");
            
            // 3. Handle Fines (if overdue)
            $is_overdue = strtotime($return_date) > strtotime($trans['due_date']);
            if ($is_overdue) {
                createFineRecord($conn, $t_id, $trans['user_id'], $book_id, $trans['due_date'], $return_date);
            }
            
            $conn->commit();
            
            // Redirect with success message
            $msg = $is_overdue ? "returned_with_fine" : "returned_success";
            header("Location: admin_returns.php?msg=$msg");
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Database Error: " . $e->getMessage();
        }
    } else {
        $error = "Transaction is no longer active or has already been processed.";
    }
}

// Fetch Transaction Data for Display
$query = $conn->prepare("
    SELECT t.*, b.title, b.author, b.isbn, b.cover_image, 
           u.full_name, u.library_card_id, u.email
    FROM transactions t
    JOIN books b ON t.book_id = b.book_id
    JOIN users u ON t.user_id = u.user_id
    WHERE t.transaction_id = ?
");
$query->bind_param("i", $transaction_id);
$query->execute();
$data = $query->get_result()->fetch_assoc();

if (!$data) {
    // Redirect if ID is invalid
    header("Location: admin_returns.php");
    exit();
}

// Real-time Calculations
$due_date = $data['due_date'];
$today = date('Y-m-d');
$is_overdue = strtotime($today) > strtotime($due_date);
$days_overdue = $is_overdue ? getDaysOverdue($due_date, $today) : 0;
$fine_amount = $is_overdue ? calculateFine($due_date, $today) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Return | Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px; color: #1e293b; }
        .card { background: white; width: 100%; max-width: 600px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; }
        .header { background: #1e293b; padding: 25px; color: white; text-align: center; }
        .header h1 { margin: 0; font-family: 'Playfair Display', serif; font-size: 1.5rem; }
        .header p { margin: 5px 0 0; opacity: 0.8; font-size: 0.9rem; }
        .content { padding: 30px; }
        
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .info-item label { display: block; font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700; margin-bottom: 5px; }
        .info-item div { font-weight: 600; font-size: 1.1rem; }
        
        .status-box { padding: 20px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid; }
        .status-normal { background: #dcfce7; border-color: #22c55e; color: #166534; }
        .status-overdue { background: #fee2e2; border-color: #ef4444; color: #991b1b; }
        
        .fine-details { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; border-top: 1px solid rgba(0,0,0,0.1); padding-top: 10px; }
        .fine-amount { font-size: 1.5rem; font-weight: 800; }
        
        .btn-group { display: flex; gap: 15px; margin-top: 20px; }
        .btn { flex: 1; padding: 14px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; text-align: center; text-decoration: none; font-size: 1rem; transition: 0.2s; }
        .btn-confirm { background: #2563eb; color: white; }
        .btn-confirm:hover { background: #1d4ed8; }
        .btn-cancel { background: #e2e8f0; color: #475569; }
        .btn-cancel:hover { background: #cbd5e1; }
        
        .book-preview { display: flex; align-items: center; gap: 15px; background: #f8fafc; padding: 15px; border-radius: 12px; margin-bottom: 20px; }
        .book-icon { width: 50px; height: 70px; background: #cbd5e1; display: flex; align-items: center; justify-content: center; border-radius: 4px; color: white; font-size: 1.5rem; }
    </style>
</head>
<body>

    <div class="card">
        <div class="header">
            <h1><i class="fas fa-undo"></i> Return Processing</h1>
            <p>Transaction ID: #<?php echo str_pad($data['transaction_id'], 6, '0', STR_PAD_LEFT); ?></p>
        </div>

        <div class="content">
            <?php if($error): ?>
                <div style="background:#fee2e2; color:#b91c1c; padding:15px; border-radius:8px; margin-bottom:20px; text-align:center;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="book-preview">
                <div class="book-icon"><i class="fas fa-book"></i></div>
                <div>
                    <div style="font-weight:700; font-size:1.1rem;"><?php echo htmlspecialchars($data['title']); ?></div>
                    <div style="color:#64748b; font-size:0.9rem;">by <?php echo htmlspecialchars($data['author']); ?></div>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <label>Borrowed By</label>
                    <div><?php echo htmlspecialchars($data['full_name']); ?></div>
                    <small style="color:#64748b;"><?php echo htmlspecialchars($data['library_card_id']); ?></small>
                </div>
                <div class="info-item">
                    <label>Borrow Date</label>
                    <div><?php echo date('M d, Y', strtotime($data['borrow_date'])); ?></div>
                </div>
            </div>

            <?php if($is_overdue): ?>
                <div class="status-box status-overdue">
                    <div style="display:flex; align-items:center; gap:10px; font-weight:700; font-size:1.1rem;">
                        <i class="fas fa-exclamation-triangle"></i> OVERDUE
                    </div>
                    <div style="margin: 5px 0;">
                        This book was due on <strong><?php echo date('M d, Y', strtotime($due_date)); ?></strong>.
                    </div>
                    <div class="fine-details">
                        <div>
                            <div>Days Late: <strong><?php echo $days_overdue; ?></strong></div>
                            <div style="font-size:0.85rem;">(500 XAF / day)</div>
                        </div>
                        <div class="fine-amount">
                            XAF <?php echo number_format($fine_amount); ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="status-box status-normal">
                    <div style="display:flex; align-items:center; gap:10px; font-weight:700; font-size:1.1rem;">
                        <i class="fas fa-check-circle"></i> ON TIME
                    </div>
                    <div style="margin-top: 5px;">
                        Returning within the allowed period. No fine applied.
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="transaction_id" value="<?php echo $data['transaction_id']; ?>">
                
                <div class="btn-group">
                    <a href="admin_returns.php" class="btn btn-cancel">Cancel</a>
                    <button type="submit" name="confirm_return" class="btn btn-confirm">
                        <?php if($is_overdue): ?>
                            Confirm Return & Apply Fine
                        <?php else: ?>
                            Confirm Return
                        <?php endif; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>