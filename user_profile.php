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
$message = '';
$error = '';

// Fetch user details
$user_query = $conn->prepare("
    SELECT user_id, full_name, email, phone_number, library_card_id, profile_picture
    FROM users
    WHERE user_id = ?
");
if (!$user_query) {
    die("Prepare error: " . $conn->error);
}
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user = $user_query->get_result()->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone_number = mysqli_real_escape_string($conn, $_POST['phone_number']);
    
    // Check if email is already used by another user
    $email_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    if (!$email_check) {
        $error = "Database error: " . $conn->error;
    } else {
        $email_check->bind_param("si", $email, $user_id);
        $email_check->execute();
        
        if ($email_check->get_result()->num_rows > 0) {
        $error = "This email is already registered to another user.";
        } else {
            $update = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone_number = ? WHERE user_id = ?");
            if (!$update) {
                $error = "Database error: " . $conn->error;
            } else {
                $update->bind_param("sssi", $full_name, $email, $phone_number, $user_id);
                if ($update->execute()) {
                    // Update session data
                    $_SESSION['full_name'] = $full_name;
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                    $user['phone_number'] = $phone_number;
                    $message = "✓ Profile updated successfully!";
                } else {
                    $error = "Failed to update profile. Please try again.";
                }
            }
        }
    }
}

// Fetch borrowing statistics
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(CASE WHEN status = 'active' THEN 1 END) as active_borrows,
        COUNT(CASE WHEN status = 'returned' THEN 1 END) as returned_count,
        COUNT(CASE WHEN status = 'pending_return' THEN 1 END) as pending_return_count,
        COUNT(*) as total_transactions,
        COUNT(CASE WHEN status = 'active' AND due_date < NOW() THEN 1 END) as overdue_count,
        COUNT(DISTINCT book_id) as unique_books_borrowed,
        MAX(borrow_date) as last_borrow_date,
        MIN(borrow_date) as first_borrow_date
    FROM transactions
    WHERE user_id = ?
");
if ($stats_stmt) {
    $stats_stmt->bind_param("i", $user_id);
    $stats_stmt->execute();
    $stats = $stats_stmt->get_result()->fetch_assoc();
    $stats_stmt->close();
} else {
    $stats = array('active_borrows' => 0, 'returned_count' => 0, 'pending_return_count' => 0, 'total_transactions' => 0, 'overdue_count' => 0, 'unique_books_borrowed' => 0);
}

// Fetch borrowing history (last 10 transactions)
$history_stmt = $conn->prepare("
    SELECT t.transaction_id, b.title, b.author, t.borrow_date, t.due_date, t.return_date, t.borrow_code, t.status
    FROM transactions t
    JOIN books b ON t.book_id = b.book_id
    WHERE t.user_id = ?
    ORDER BY t.borrow_date DESC
    LIMIT 15
");
if ($history_stmt) {
    $history_stmt->bind_param("i", $user_id);
    $history_stmt->execute();
    $history_query = $history_stmt->get_result();
} else {
    $history_query = false;
}

// Fetch pending requests
$pending_stmt = $conn->prepare("
    SELECT r.request_id, b.title, r.created_at, r.status,
           (SELECT COUNT(*) FROM requests WHERE book_id = b.book_id AND status = 'pending' AND created_at < r.created_at) as position_in_queue
    FROM requests r
    JOIN books b ON r.book_id = b.book_id
    WHERE r.user_id = ? AND r.status = 'pending'
    ORDER BY r.created_at ASC
");
if ($pending_stmt) {
    $pending_stmt->bind_param("i", $user_id);
    $pending_stmt->execute();
    $pending_query = $pending_stmt->get_result();
} else {
    $pending_query = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Library System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: system-ui, sans-serif; 
            background: var(--bg-light);
            margin: 0;
            color: var(--text-gray);
        }

        nav {
            background: #0f172a;
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            border-bottom: 2px solid #3b82f6;
        }

        nav h1 { margin: 0; font-size: 1.3rem; }
        nav a { color: #3b82f6; text-decoration: none; font-weight: 600; margin-left: 25px; }
        nav a:hover { color: #2563eb; }

        .container { max-width: 1200px; margin: 0 auto; padding: 30px 20px; }

        .breadcrumb {
            color: white;
            margin-bottom: 25px;
            font-size: 0.9rem;
        }

        .breadcrumb a {
            color: #60a5fa;
            text-decoration: none;
            margin: 0 5px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border-color: #10b981;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-color: #dc2626;
        }

        .profile-header {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            overflow: hidden;
            position: relative;
            cursor: pointer;
            transition: 0.3s;
            border: 3px solid white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .profile-avatar:hover::after {
            content: 'Change Photo';
            position: absolute;
            background: rgba(0,0,0,0.7);
            color: white;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 50%;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-info h2 {
            margin: 0 0 10px 0;
            color: #1e293b;
            font-size: 1.8rem;
        }

        .profile-info p {
            margin: 5px 0;
            color: #64748b;
        }

        .profile-badge {
            display: inline-block;
            background: #dbeafe;
            color: #1e40af;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 10px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .card h3 {
            margin: 0 0 20px 0;
            color: #1e293b;
            font-size: 1.2rem;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 12px;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-item {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #3b82f6;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }

        .stat-item.danger {
            border-left-color: #ef4444;
        }

        .stat-item.danger .stat-value {
            color: #ef4444;
        }

        .stat-item.warning {
            border-left-color: #f59e0b;
        }

        .stat-item.warning .stat-value {
            color: #f59e0b;
        }

        .stat-item.success {
            border-left-color: #10b981;
        }

        .stat-item.success .stat-value {
            color: #10b981;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 8px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6, #1e40af);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .library-card-section {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .lib-card-title {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .lib-card-number {
            font-size: 1.4rem;
            font-weight: 700;
            font-family: 'Courier New', monospace;
            letter-spacing: 1px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }

        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: 0.2s;
        }

        input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .btn {
            background: #3b82f6;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn:hover {
            background: #2563eb;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }

        .btn-secondary:hover {
            background: #cbd5e1;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .history-table thead {
            background: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
        }

        .history-table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #64748b;
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        .history-table td {
            padding: 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        .history-table tbody tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .status-active {
            background: #dcfce7;
            color: #166534;
        }

        .status-returned {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-overdue {
            background: #fee2e2;
            color: #991b1b;
        }

        .request-item {
            background: #f8fafc;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 10px;
            border-left: 4px solid #f59e0b;
        }

        .request-title {
            font-weight: 600;
            color: #1e293b;
        }

        .request-info {
            font-size: 0.85rem;
            color: #64748b;
            margin-top: 4px;
        }

        .photo-upload-section {
            background: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: 0.2s;
            margin-bottom: 20px;
        }

        .photo-upload-section:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }

        .photo-upload-section input[type="file"] { display: none; }

        #camera-container {
            display: none;
            background: #000;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 15px;
        }

        video, canvas {
            width: 100%;
            display: block;
            border-radius: 10px;
        }

        .camera-controls {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            justify-content: center;
        }

        .camera-controls button {
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
    </style>
</head>
<body>

<nav>
    <h1><i class="fas fa-user-circle"></i> My Profile</h1>
    <div>
        <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="container">
    <div class="breadcrumb">
        <a href="user_dashboard.php">Dashboard</a> / My Profile
    </div>

    <?php if(!empty($message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if(!empty($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar" onclick="document.getElementById('file-upload').click()">
            <?php if(!empty($user['profile_picture'])): ?>
                <img src="profile_pictures/<?php echo htmlspecialchars($user['profile_picture']); ?>?t=<?php echo time(); ?>" alt="Profile">
            <?php else: ?>
                <i class="fas fa-user"></i>
            <?php endif; ?>
        </div>
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone_number'] ?? 'Not provided'); ?></p>
            <?php if(!empty($user['library_card_id'])): ?>
                <span class="profile-badge"><i class="fas fa-check-circle"></i> Active Member</span>
            <?php else: ?>
                <span class="profile-badge" style="background: #fee2e2; color: #991b1b;"><i class="fas fa-clock"></i> Pending Activation</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-2">
        <!-- Left Column: Personal Info & Library Card -->
        <div>
            <!-- Photo Upload Section -->
            <div class="card">
                <h3><i class="fas fa-camera"></i> Change Photo</h3>
                <div id="camera-container">
                    <video id="video-preview" autoplay playsinline></video>
                    <canvas id="canvas" style="display:none;"></canvas>
                </div>
                <div class="photo-upload-section" id="upload-section">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: #3b82f6; margin-bottom: 10px;"></i>
                    <p style="margin: 10px 0 0 0; color: #1e293b; font-weight: 600;">Click to upload photo or take one</p>
                    <small style="color: #64748b;">JPG, PNG, GIF, WebP (max 5MB)</small>
                    <input type="file" id="file-upload" accept="image/*">
                </div>
                <div class="camera-controls" id="camera-controls" style="display: none;">
                    <button id="btn-capture" style="background: #ef4444; color: white;"><i class="fas fa-camera"></i> Capture</button>
                    <button id="btn-cancel-camera" style="background: #cbd5e1; color: #1e293b;"><i class="fas fa-times"></i> Cancel</button>
                </div>
                <div style="margin-top: 10px;">
                    <button id="btn-camera" class="btn" style="width: 100%; background: #6366f1;"><i class="fas fa-camera"></i> Use Camera</button>
                </div>
            </div>
            <!-- Library Card -->
            <div class="card">
                <h3><i class="fas fa-id-card"></i> Library Card</h3>
                <div class="library-card-section">
                    <div class="lib-card-title">Card Number</div>
                    <div class="lib-card-number">
                        <?php echo !empty($user['library_card_id']) ? htmlspecialchars($user['library_card_id']) : "PENDING"; ?>
                    </div>
                </div>
                <?php if(empty($user['library_card_id'])): ?>
                    <p style="color: #991b1b; font-size: 0.85rem;">
                        <i class="fas fa-info-circle"></i> Your library card is pending admin assignment. Once assigned, you'll be able to borrow books.
                    </p>
                <?php else: ?>
                    <p style="color: #166534; font-size: 0.85rem;">
                        <i class="fas fa-check"></i> Your card is active. You can now borrow books from our library.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Borrowing Statistics -->
            <div class="card" style="margin-top: 25px;">
                <h3><i class="fas fa-chart-bar"></i> Borrowing Statistics</h3>
                
                <div class="stat-grid">
                    <div class="stat-item <?php echo $stats['active_borrows'] > 0 ? '' : ''; ?>">
                        <div class="stat-value"><?php echo $stats['active_borrows']; ?></div>
                        <div class="stat-label">Currently Borrowed</div>
                    </div>
                    <div class="stat-item success">
                        <div class="stat-value"><?php echo $stats['returned_count']; ?></div>
                        <div class="stat-label">Returned Books</div>
                    </div>
                    <div class="stat-item warning">
                        <div class="stat-value"><?php echo $stats['pending_return_count']; ?></div>
                        <div class="stat-label">Pending Return</div>
                    </div>
                </div>

                <!-- Secondary Stats -->
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 15px; border-left: 4px solid #6366f1;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div>
                            <div style="font-size: 1.4rem; font-weight: 700; color: #6366f1;"><?php echo $stats['total_transactions']; ?></div>
                            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Total Transactions</div>
                        </div>
                        <div>
                            <div style="font-size: 1.4rem; font-weight: 700; color: #6366f1;"><?php echo $stats['unique_books_borrowed']; ?></div>
                            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Unique Books</div>
                        </div>
                        <div>
                            <div style="font-size: 1.4rem; font-weight: 700; color: <?php echo $stats['overdue_count'] > 0 ? '#ef4444' : '#10b981'; ?>;"><i class="fas <?php echo $stats['overdue_count'] > 0 ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i> <?php echo $stats['overdue_count']; ?></div>
                            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Overdue Books</div>
                        </div>
                        <div>
                            <div style="font-size: 1.4rem; font-weight: 700; color: #3b82f6;">
                                <?php 
                                    $member_days = $stats['first_borrow_date'] ? ceil((time() - strtotime($stats['first_borrow_date'])) / 86400) : 0;
                                    echo $member_days . 'd';
                                ?>
                            </div>
                            <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Member Duration</div>
                        </div>
                    </div>
                </div>

                <!-- Borrowing Progress -->
                <div style="margin-top: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="font-size: 0.85rem; font-weight: 600; color: #1e293b;">Return Rate</span>
                        <span style="font-size: 0.85rem; color: #64748b;">
                            <?php 
                                $return_rate = $stats['total_transactions'] > 0 ? round(($stats['returned_count'] / $stats['total_transactions']) * 100) : 0;
                                echo $return_rate . '%';
                            ?>
                        </span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $return_rate; ?>%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Edit Profile & Pending Requests -->
        <div>
            <!-- Edit Profile -->
            <div class="card">
                <h3><i class="fas fa-edit"></i> Edit Profile</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>">
                    </div>

                    <button type="submit" name="update_profile" class="btn">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>

            <!-- Pending Requests -->
            <?php if($pending_query && $pending_query->num_rows > 0): ?>
            <div class="card" style="margin-top: 25px;">
                <h3><i class="fas fa-hourglass-half"></i> Pending Requests (<?php echo $pending_query->num_rows; ?>)</h3>
                <?php while($req = $pending_query->fetch_assoc()): ?>
                    <div class="request-item">
                        <div class="request-title"><?php echo htmlspecialchars($req['title']); ?></div>
                        <div class="request-info">
                            📅 Requested: <?php echo date('M d, Y', strtotime($req['created_at'])); ?>
                            <?php if($req['position_in_queue'] > 0): ?>
                                | Position in queue: #<?php echo ($req['position_in_queue'] + 1); ?>
                            <?php else: ?>
                                | <span style="color: #10b981;">Awaiting approval</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Advanced Statistics Dashboard -->
    <div style="margin-top: 30px;">
        <h2 style="margin-bottom: 20px; color: white;"><i class="fas fa-chart-pie"></i> Library Activity Analytics</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            
            <!-- Books This Month -->
            <div class="card">
                <div style="text-align: center; padding: 15px 0;">
                    <i class="fas fa-book" style="font-size: 2.5rem; color: #3b82f6; margin-bottom: 10px;"></i>
                    <div style="font-size: 2rem; font-weight: 700; color: #3b82f6; margin-bottom: 5px;">
                        <?php 
                            $this_month = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE user_id = $user_id AND MONTH(borrow_date) = MONTH(NOW()) AND YEAR(borrow_date) = YEAR(NOW())")->fetch_assoc();
                            echo $this_month['count'];
                        ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Books This Month</div>
                </div>
            </div>

            <!-- Average Borrow Time -->
            <div class="card">
                <div style="text-align: center; padding: 15px 0;">
                    <i class="fas fa-hourglass-end" style="font-size: 2.5rem; color: #10b981; margin-bottom: 10px;"></i>
                    <div style="font-size: 2rem; font-weight: 700; color: #10b981; margin-bottom: 5px;">
                        <?php 
                            $avg_days = $conn->query("SELECT AVG(DATEDIFF(COALESCE(return_date, NOW()), borrow_date)) as avg_days FROM transactions WHERE user_id = $user_id AND status = 'returned'")->fetch_assoc();
                            echo $avg_days['avg_days'] ? round($avg_days['avg_days']) . 'd' : 'N/A';
                        ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Avg Borrow Time</div>
                </div>
            </div>

            <!-- Favorite Category -->
            <div class="card">
                <div style="text-align: center; padding: 15px 0;">
                    <i class="fas fa-star" style="font-size: 2.5rem; color: #f59e0b; margin-bottom: 10px;"></i>
                    <div style="font-size: 1.2rem; font-weight: 700; color: #1e293b; margin-bottom: 5px;">
                        <?php 
                            $fav_cat = $conn->query("SELECT b.category, COUNT(*) as count FROM transactions t JOIN books b ON t.book_id = b.book_id WHERE t.user_id = $user_id GROUP BY b.category ORDER BY count DESC LIMIT 1")->fetch_assoc();
                            echo $fav_cat['category'] ?? 'None';
                        ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Most Borrowed</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Borrowing History -->
    <div class="card" style="margin-top: 30px;">
        <h3><i class="fas fa-history"></i> Borrowing History</h3>
        <?php if($history_query && $history_query->num_rows > 0): ?>
            <div style="display:flex; justify-content:flex-end; margin-bottom:10px;">
                <input id="search-history" data-table-target="#history-table" type="search" placeholder="Search your history..." style="padding:8px 10px; border:1px solid #e2e8f0; border-radius:8px; width:260px;">
            </div>
            <table id="history-table" class="history-table">
                <thead>
                    <tr>
                        <th>Book Title</th>
                        <th>Borrowed Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($record = $history_query->fetch_assoc()): 
                        $status_class = 'status-' . $record['status'];
                        if ($record['status'] == 'active' && strtotime($record['due_date']) < time()) {
                            $status_class = 'status-overdue';
                            $status_text = 'Overdue';
                        } else {
                            $status_text = ucfirst($record['status']);
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($record['title']); ?></strong><br>
                            <small style="color: #64748b;">by <?php echo htmlspecialchars($record['author']); ?></small>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($record['borrow_date'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($record['due_date'])); ?></td>
                        <td><?php echo $record['return_date'] ? date('M d, Y', strtotime($record['return_date'])) : '—'; ?></td>
                        <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #64748b; text-align: center; padding: 20px;">No borrowing history yet.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>

<script src="assets/table-search.js"></script>

<script>
let stream = null;

const fileUpload = document.getElementById('file-upload');
const uploadSection = document.getElementById('upload-section');
const cameraContainer = document.getElementById('camera-container');
const videoPreview = document.getElementById('video-preview');
const canvas = document.getElementById('canvas');
const cameraControls = document.getElementById('camera-controls');
const btnCamera = document.getElementById('btn-camera');
const btnCapture = document.getElementById('btn-capture');
const btnCancelCamera = document.getElementById('btn-cancel-camera');
const profileAvatar = document.querySelector('.profile-avatar');

// File upload handler
fileUpload.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('profile_image', file);

    fetch('handle_profile_picture.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert(d.message);
            location.reload();
        } else {
            alert('Error: ' + d.error);
        }
    })
    .catch(e => alert('Upload failed: ' + e));
});

// Camera button handler
btnCamera.addEventListener('click', async function(e) {
    e.preventDefault();
    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user' },
            audio: false
        });
        videoPreview.srcObject = stream;
        uploadSection.style.display = 'none';
        cameraContainer.style.display = 'block';
        cameraControls.style.display = 'flex';
        btnCamera.style.display = 'none';
    } catch (err) {
        alert('Camera access denied or not available: ' + err.message);
    }
});

// Capture button handler
btnCapture.addEventListener('click', function(e) {
    e.preventDefault();
    const ctx = canvas.getContext('2d');
    canvas.width = videoPreview.videoWidth;
    canvas.height = videoPreview.videoHeight;
    ctx.drawImage(videoPreview, 0, 0);
    
    canvas.toBlob(function(blob) {
        const formData = new FormData();
        formData.append('profile_image', blob, 'camera.jpg');
        
        fetch('handle_profile_picture.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                alert(d.message);
                location.reload();
            } else {
                alert('Error: ' + d.error);
            }
        })
        .catch(e => alert('Upload failed: ' + e));
    }, 'image/jpeg', 0.9);
});

// Cancel camera handler
btnCancelCamera.addEventListener('click', function(e) {
    e.preventDefault();
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
    }
    cameraContainer.style.display = 'none';
    cameraControls.style.display = 'none';
    uploadSection.style.display = 'block';
    btnCamera.style.display = 'block';
});
</script>
