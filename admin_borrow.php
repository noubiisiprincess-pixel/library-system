<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Process approval - Lend the book to the user
if ((isset($_GET['approve_user']) && isset($_GET['approve_book'])) && (is_numeric($_GET['approve_user']) && is_numeric($_GET['approve_book']))) {
    $user_id = (int)$_GET['approve_user'];
    $book_id = (int)$_GET['approve_book'];
    
    $conn->begin_transaction();
    
    try {
        // Get request details with user library card ID
        $request_query = $conn->prepare("
            SELECT r.user_id, r.book_id, u.library_card_id, u.full_name, b.title, b.status
            FROM requests r 
            JOIN users u ON r.user_id = u.user_id 
            JOIN books b ON r.book_id = b.book_id 
            WHERE r.user_id = ? AND r.book_id = ? AND r.status = 'pending'
        ");
        if (!$request_query) {
            throw new Exception("Database error: " . $conn->error);
        }
        $request_query->bind_param("ii", $user_id, $book_id);
        if (!$request_query->execute()) {
            throw new Exception("Query error: " . $request_query->error);
        }
        $request = $request_query->get_result()->fetch_assoc();

        if ($request) {
            // Check if copies are available
            if ($request['status'] !== 'available') {
                throw new Exception("Cannot approve: Book is currently " . $request['status']);
            }

            // Update book status to borrowed
            $update_book = $conn->prepare("UPDATE books SET status = 'borrowed' WHERE book_id = ?");
            $update_book->bind_param("i", $book_id);
            $update_book->execute();

            $borrow_code = 'BOR-' . strtoupper(substr(md5(uniqid()), 0, 8));
            
            // Calculate dates based on global setting
            $borrow_date = date('Y-m-d H:i:s');
            $due_date = date('Y-m-d', strtotime('+' . BORROW_DURATION . ' days'));
            
            // Create transaction record
            $insert_trans = $conn->prepare("
                INSERT INTO transactions (user_id, book_id, borrow_date, due_date, borrow_code, status) 
                VALUES (?, ?, ?, ?, ?, 'active')
            ");
            if (!$insert_trans) {
                throw new Exception("Database error: " . $conn->error);
            }
            $insert_trans->bind_param("iisss", $request['user_id'], $request['book_id'], $borrow_date, $due_date, $borrow_code);
            if (!$insert_trans->execute()) {
                throw new Exception("Failed to create transaction: " . $insert_trans->error);
            }
            
            // Update request status to 'approved'
            $update_req = $conn->prepare("UPDATE requests SET status = 'approved' WHERE user_id = ? AND book_id = ?");
            if (!$update_req) {
                throw new Exception("Database error: " . $conn->error);
            }
            $update_req->bind_param("ii", $user_id, $book_id);
            if (!$update_req->execute()) {
                throw new Exception("Failed to update request: " . $update_req->error);
            }
            
            // Create notification for user
            $user_notif_msg = "Your request for '" . $request['title'] . "' has been approved! Borrow code: " . $borrow_code . ". Due date: " . date('M d, Y', strtotime($due_date));
            $user_notif_type = 'Book Approved';
            $user_notif = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
            if ($user_notif) {
                $user_notif->bind_param("iss", $request['user_id'], $user_notif_msg, $user_notif_type);
                $user_notif->execute();
                $user_notif->close();
            }
            
            $conn->commit();
            
            // Redirect with success and borrow code
            header("Location: admin_borrow.php?msg=approved&user=" . urlencode($request['full_name']) . "&book=" . urlencode($request['title']) . "&code=$borrow_code&due=" . urlencode($due_date));
            exit();
        } else {
            throw new Exception("Request not found.");
        }
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: admin_borrow.php?msg=error&error=" . urlencode($e->getMessage()));
        exit();
    }
}

// Reject request
if ((isset($_GET['reject_user']) && isset($_GET['reject_book'])) && (is_numeric($_GET['reject_user']) && is_numeric($_GET['reject_book']))) {
    $user_id = (int)$_GET['reject_user'];
    $book_id = (int)$_GET['reject_book'];
    
    // Get book title for notification
    $book_query = $conn->prepare("SELECT title FROM books WHERE book_id = ?");
    if ($book_query) {
        $book_query->bind_param("i", $book_id);
        $book_query->execute();
        $book_result = $book_query->get_result()->fetch_assoc();
        $book_title = $book_result['title'] ?? 'Unknown Book';
    }
    
    // Update request status to rejected
    $stmt = $conn->prepare("UPDATE requests SET status = 'rejected' WHERE user_id = ? AND book_id = ?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("ii", $user_id, $book_id);
    if (!$stmt->execute()) {
        die("Query error: " . $stmt->error);
    }
    
    // Send notification to user
    $reject_msg = "Your request for '" . $book_title . "' has been rejected. Please contact the librarian for more information.";
    $reject_type = 'Request Rejected';
    $user_notif = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
    if ($user_notif) {
        $user_notif->bind_param("iss", $user_id, $reject_msg, $reject_type);
        $user_notif->execute();
        $user_notif->close();
    }
    
    header("Location: admin_borrow.php?msg=rejected");
    exit();
}

// Get pending requests
$pending_requests = $conn->query("
    SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, b.author, r.created_at,
           MAX(t.transaction_id) as current_transaction, MAX(t.due_date) as due_date
    FROM requests r 
    JOIN users u ON r.user_id = u.user_id 
    JOIN books b ON r.book_id = b.book_id 
    LEFT JOIN transactions t ON b.book_id = t.book_id AND t.status = 'active'
    WHERE r.status = 'pending' 
    GROUP BY r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, b.author, r.created_at
    ORDER BY r.created_at ASC
");
if (!$pending_requests) {
    die("Database error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Book Requests | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; background: #f0f4f8; margin: 0; padding: 20px; }
        
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .admin-header h1 { margin: 0; color: #1e293b; }
        
        .container { max-width: 1200px; margin: 0 auto; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #dcfce7; color: #166534; border-left: 4px solid #10b981; }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        
        .request-grid { display: grid; gap: 20px; }
        .request-card { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #3b82f6; }
        .request-card.has-borrower { border-left-color: #f59e0b; background: #fffbeb; }
        
        .card-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .card-title { margin: 0; font-size: 1.2rem; color: #1e293b; }
        .card-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 12px 0; padding: 12px 0; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
        .meta-item { font-size: 0.9rem; }
        .meta-label { color: #64748b; font-weight: 600; }
        .meta-value { color: #1e293b; font-weight: 700; margin-top: 4px; }
        
        .borrower-info { background: #fef3c7; padding: 12px; border-radius: 8px; margin: 12px 0; border-left: 4px solid #f59e0b; }
        .borrower-info strong { color: #92400e; }
        
        .lib-code { font-family: 'Courier New', monospace; background: #f0f4f8; padding: 4px 8px; border-radius: 4px; font-weight: bold; color: #3b82f6; }
        
        .action-buttons { display: flex; gap: 10px; margin-top: 15px; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; transition: 0.2s; }
        .btn-approve { background: #10b981; color: white; }
        .btn-approve:hover { background: #059669; }
        .btn-reject { background: #ef4444; color: white; }
        .btn-reject:hover { background: #dc2626; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #64748b; }
        .empty-icon { font-size: 3rem; margin-bottom: 15px; opacity: 0.5; }
        
        .back-btn { display: inline-block; margin-top: 30px; color: #3b82f6; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="container">
    <div class="admin-header">
        <h1><i class="fas fa-check-square"></i> Approve Book Borrowing Requests</h1>
        <a href="admin_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <?php if($_GET['msg'] == 'approved'): ?>
            <div class="alert alert-success">
                <strong>✓ Book Successfully Lent!</strong><br>
                <strong><?php echo htmlspecialchars($_GET['book']); ?></strong> given to <strong><?php echo htmlspecialchars($_GET['user']); ?></strong><br>
                <strong>📅 Borrow Date:</strong> <?php echo date('M d, Y - H:i'); ?><br>
                <strong>📅 Due Date:</strong> <?php echo date('M d, Y', strtotime($_GET['due'])); ?> (<?php echo BORROW_DURATION; ?> days from now)<br>
                <strong>Borrow Code:</strong> <span class="lib-code"><?php echo htmlspecialchars($_GET['code']); ?></span>
            </div>
        <?php elseif($_GET['msg'] == 'rejected'): ?>
            <div class="alert alert-success">
                ✓ Request has been rejected and member notified.
            </div>
        <?php elseif($_GET['msg'] == 'error'): ?>
            <div class="alert alert-error">
                ✗ Error: <?php echo htmlspecialchars($_GET['error'] ?? 'Unknown error'); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="request-grid">
        <?php if ($pending_requests && $pending_requests->num_rows > 0): ?>
            <?php while($request = $pending_requests->fetch_assoc()): ?>
                <div class="request-card <?php echo $request['current_transaction'] ? 'has-borrower' : ''; ?>">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-book"></i> <?php echo htmlspecialchars($request['title']); ?></h3>
                        <span style="font-size: 0.8rem; color: #64748b;">by <?php echo htmlspecialchars($request['author']); ?></span>
                    </div>

                    <div class="card-meta">
                        <div class="meta-item">
                            <div class="meta-label"><i class="fas fa-user"></i> Requested By</div>
                            <div class="meta-value"><?php echo htmlspecialchars($request['full_name']); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><i class="fas fa-id-card"></i> Library Card ID</div>
                            <div class="meta-value" style="font-family: monospace;"><?php echo htmlspecialchars($request['library_card_id']); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><i class="fas fa-calendar"></i> Request Date</div>
                            <div class="meta-value"><?php echo date('M d, Y @ H:i', strtotime($request['created_at'])); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><i class="fas fa-hourglass-end"></i> Days Waiting</div>
                            <div class="meta-value"><?php echo ceil((strtotime('now') - strtotime($request['created_at'])) / 86400); ?> days</div>
                        </div>
                    </div>


                    <div class="action-buttons">
                        <a href="admin_borrow.php?approve_user=<?php echo $request['user_id']; ?>&approve_book=<?php echo $request['book_id']; ?>" 
                           class="btn btn-approve"
                           onclick="return confirm('Approve borrowing for <?php echo htmlspecialchars($request['full_name']); ?>?')">
                            <i class="fas fa-check-circle"></i> Approve & Lend Book
                        </a>
                        
                        <a href="admin_borrow.php?reject_user=<?php echo $request['user_id']; ?>&reject_book=<?php echo $request['book_id']; ?>" 
                           class="btn btn-reject"
                           onclick="return confirm('Reject this request?')">
                            <i class="fas fa-times-circle"></i> Reject
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                <h3>All Caught Up! 📚</h3>
                <p>No pending borrow requests at this moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>