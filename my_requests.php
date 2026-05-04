<?php
ob_start();
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle Cancel Request Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_request'])) {
    $book_to_cancel = intval($_POST['cancel_request']);
    
    $cancel_stmt = $conn->prepare("DELETE FROM requests WHERE user_id = ? AND book_id = ? AND status = 'pending'");
    if ($cancel_stmt) {
        $cancel_stmt->bind_param("ii", $user_id, $book_to_cancel);
        if ($cancel_stmt->execute()) {
            header("Location: my_requests.php?msg=cancelled");
            exit();
        }
    }
    // If anything fails, show an error
    header("Location: my_requests.php?msg=cancel_error");
    exit();
}

// Fetch pending requests for the user
$pending_stmt = $conn->prepare("
    SELECT 
        r.book_id, 
        b.title, 
        b.author,
        b.status as book_status,
        r.created_at,
        (SELECT COUNT(*) FROM requests WHERE book_id = b.book_id AND status = 'pending' AND created_at < r.created_at) as position_in_queue
    FROM requests r
    LEFT JOIN books b ON r.book_id = b.book_id
    WHERE r.user_id = ? AND r.status = 'pending'
    ORDER BY r.created_at ASC
");
if (!$pending_stmt) {
    die("Prepare error: " . $conn->error); // Fatal error if prepare fails
}
$pending_stmt->bind_param("i", $user_id); 
$pending_stmt->execute();
$pending_query = $pending_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Borrow Requests | Open Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-light); color: var(--text-gray); }
        nav { background: #0f172a; padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; color: white; }
        nav a { color: #f8fafc; text-decoration: none; font-weight: 600; }
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .page-title { color: white; margin-bottom: 30px; font-size: 2rem; display: flex; align-items: center; gap: 15px; }
        .panel { background: var(--card); border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .request-item { display: flex; gap: 20px; padding: 20px; border-bottom: 1px solid var(--border); align-items: flex-start; }
        .request-item:last-child { border-bottom: none; }
        .cover-img { width: 80px; height: 120px; object-fit: cover; border-radius: 8px; flex-shrink: 0; background-color: #f0f4f8; }
        .request-details { flex-grow: 1; }
        .request-details h3 { margin: 0 0 8px 0; color: #1e293b; font-size: 1.1rem; }
        .request-details p { margin: 4px 0; font-size: 0.9rem; color: var(--text-light); }
        .queue-status { margin-top: 10px; padding: 8px 12px; border-radius: 8px; font-weight: 600; font-size: 0.85rem; display: inline-block; }
        .queue-status.waiting { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .queue-status.approval { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
        .btn-cancel { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 6px 12px; border-radius: 6px; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-cancel:hover { background: #fecaca; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: 600; }
        .alert.success { background: #dcfce7; color: #166534; border-left: 4px solid #16a34a; }
        .alert.error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        .empty-state { text-align: center; padding: 60px 20px; color: #64748b; }
        .empty-state i { font-size: 3rem; color: #cbd5e1; margin-bottom: 15px; }
        .back-link { margin-top: 20px; display: inline-block; }
        .back-link a { color: var(--primary); text-decoration: none; font-weight: 600; }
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
        <i class="fas fa-hourglass-half"></i> My Borrow Requests
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] == 'cancelled'): ?>
            <div class="alert success">✓ Your borrow request has been successfully cancelled.</div>
        <?php elseif ($_GET['msg'] == 'cancel_error'): ?>
            <div class="alert error">✗ There was an error cancelling your request. Please try again.</div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="panel">
        <?php if ($pending_query && $pending_query->num_rows > 0): ?>
            <?php while($req = $pending_query->fetch_assoc()): 
                $cover_url = !empty($req['cover_image']) ? 'book_covers/' . htmlspecialchars($req['cover_image']) : 'assets/default_cover.png';
            ?>
                <div class="request-item">
                    <img src="<?php echo $cover_url; ?>" alt="Book Cover" class="cover-img" onerror="this.src='assets/default_cover.png';">
                    <div class="request-details" style="flex-grow: 1;">
                        <h3><?php echo htmlspecialchars($req['title']); ?></h3>
                        <p>by <?php echo htmlspecialchars($req['author']); ?></p>
                        <p>Requested on: <?php echo date('M d, Y', strtotime($req['created_at'])); ?></p>
                        
                        <?php if($req['book_status'] === 'borrowed'): ?>
                            <div class="queue-status waiting">
                                <i class="fas fa-users"></i> All copies are currently borrowed. You are #<?php echo ($req['position_in_queue'] + 1); ?> in the waiting list.
                            </div>
                        <?php else: ?>
                            <div class="queue-status approval">
                                <i class="fas fa-gavel"></i> A copy is available! Awaiting librarian approval.
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this request?');">
                            <input type="hidden" name="cancel_request" value="<?php echo $req['book_id']; ?>">
                            <button type="submit" class="btn-cancel"><i class="fas fa-times"></i> Cancel</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>No Pending Requests</h3>
                <p>You have no active borrow requests. You can request books from the catalog.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="back-link">
        <a href="user_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</div>

</body>
</html>