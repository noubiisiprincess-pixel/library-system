<?php
ob_start();
session_start();
include 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? 'Member';

// 2. Fetch User's Library Card ID
$user_q = $conn->prepare("SELECT library_card_id FROM users WHERE user_id = ?");
$user_q->bind_param("i", $user_id);
$user_q->execute();
$user_data = $user_q->get_result()->fetch_assoc();
$has_card = !empty($user_data['library_card_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard | Open Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --admin-bg: #1e293b; --card: #ffffff; --primary: #6366f1; --accent: #10b981; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--admin-bg); margin: 0; color: #334155; }
        nav { background: #0f172a; padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; color: white; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        /* Alert Message */
        .alert { padding: 15px; margin-bottom: 25px; border-radius: 12px; text-align: center; font-weight: 600; border: 1px solid currentColor; }
        
        .id-card { background: var(--card); padding: 20px; border-radius: 15px; display: flex; align-items: center; gap: 20px; margin-bottom: 30px; border-left: 8px solid var(--primary); }
        .dashboard-grid { display: grid; grid-template-columns: 1fr 2.5fr; gap: 30px; }
        .panel { background: var(--card); border-radius: 15px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        
        .book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .book-item { padding: 15px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; text-align: center; }
        
        .btn-action { display: block; width: 100%; padding: 10px; background: var(--primary); color: white; text-decoration: none; border-radius: 8px; font-weight: 700; margin-top: 10px; }
        .activity-item { padding: 10px 0; border-bottom: 1px solid #eee; font-size: 0.9rem; display: flex; justify-content: space-between; }
    </style>
</head>
<body>

<nav>
    <div style="font-weight:700;"><i class="fas fa-university"></i> OPEN LIBRARY</div>
    <div style="font-size: 0.9rem;">Welcome, <strong><?php echo htmlspecialchars($full_name); ?></strong> | <a href="logout.php" style="color:#f87171; text-decoration:none;">Logout</a></div>
</nav>

<div class="container">
    <h1 style="color:white;">User Dashboard</h1>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert" style="background: <?php echo ($_GET['msg'] == 'request_sent') ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo ($_GET['msg'] == 'request_sent') ? '#166534' : '#991b1b'; ?>;">
            <?php
                if($_GET['msg'] == 'request_sent') echo "Request Sent! Waiting for Admin approval.";
                if($_GET['msg'] == 'no_library_code') echo "Error: You need a Library Card ID to borrow.";
                if($_GET['msg'] == 'already_requested') echo "You already requested this book.";
            ?>
        </div>
    <?php endif; ?>

    <div class="id-card">
        <i class="fas fa-id-card" style="font-size:2rem; color:var(--primary);"></i>
        <div>
            <small style="color:#64748b; font-weight:bold;">MEMBER ID</small>
            <div style="font-size:1.2rem; font-weight:bold;"><?php echo $has_card ? htmlspecialchars($user_data['library_card_id']) : "NOT ASSIGNED"; ?></div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <h3>My Books</h3>
            <?php
            $loans = $conn->query("SELECT t.borrow_code, b.title FROM transactions t JOIN books b ON t.book_id = b.book_id WHERE t.user_id = '$user_id' AND t.status = 'borrowed'");
            $reqs = $conn->query("SELECT b.title FROM requests r JOIN books b ON r.book_id = b.book_id WHERE r.user_id = '$user_id' AND r.status = 'pending'");

            while($l = $loans->fetch_assoc()) echo "<div class='activity-item'><span>".$l['title']."</span><b style='color:var(--accent)'>".$l['borrow_code']."</b></div>";
            while($r = $reqs->fetch_assoc()) echo "<div class='activity-item'><span>".$r['title']."</span><i style='color:orange'>Pending</i></div>";
            
            if($loans->num_rows == 0 && $reqs->num_rows == 0) echo "<p style='color:gray'>No activity yet.</p>";
            ?>
        </div>

        <div class="panel">
            <h3>Available Books</h3>
            <div class="book-grid">
                <?php
                $books = $conn->query("SELECT * FROM books ORDER BY title ASC");
                while($b = $books->fetch_assoc()): ?>
                    <div class="book-item">
                        <div style="font-weight:bold;"><?php echo $b['title']; ?></div>
                        <div style="font-size:0.8rem; color:gray;">By <?php echo $b['author']; ?></div>
                        
                        <a href="borrow_book.php?book_id=<?php echo $b['book_id']; ?>" class="btn-action">
                            <?php echo ($b['status'] == 'available') ? 'Request Borrow' : 'Waitlist'; ?>
                        </a>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>