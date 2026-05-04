<?php
session_start();
include 'config.php';

// Security: Only Admins can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Helper function to get/set settings
function update_setting($conn, $key, $value) {
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->bind_param("sss", $key, $value, $value);
    return $stmt->execute();
}

// Handle Library Settings Update
if (isset($_POST['update_library_settings'])) {
    $library_name = $_POST['library_name'];
    $borrow_duration = (int)$_POST['borrow_duration'];
    $fine_rate = (int)$_POST['fine_rate'];

    $s1 = update_setting($conn, 'library_name', $library_name);
    $s2 = update_setting($conn, 'borrow_duration', $borrow_duration);
    $s3 = update_setting($conn, 'fine_rate_per_day', $fine_rate);

    if ($s1 && $s2 && $s3) {
        $message = "Library settings updated successfully!";
    } else {
        $error = "Failed to update library settings.";
    }
}

// Handle Admin Profile Update
if (isset($_POST['update_admin_profile'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    // Check if email is unique (if changed)
    $email_check = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $email_check->bind_param("si", $email, $admin_id);
    $email_check->execute();
    if ($email_check->get_result()->num_rows > 0) {
        $error = "Email is already in use by another account.";
    } else {
        if (!empty($password)) {
            if ($password !== $password_confirm) {
                $error = "Passwords do not match.";
            } else {
                // Update with new password
                $hashed_pass = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, password = ? WHERE user_id = ?");
                $stmt->bind_param("sssi", $full_name, $email, $hashed_pass, $admin_id);
                if ($stmt->execute()) {
                    $message = "Admin profile and password updated!";
                    $_SESSION['user_name'] = $full_name; // Update session
                } else {
                    $error = "Failed to update profile with password.";
                }
            }
        } else {
            // Update without password
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $full_name, $email, $admin_id);
            if ($stmt->execute()) {
                $message = "Admin profile updated!";
                $_SESSION['user_name'] = $full_name; // Update session
            } else {
                $error = "Failed to update profile.";
            }
        }
    }
}

// Fetch current settings
$settings_query = $conn->query("SELECT * FROM settings");
$settings = [];
if ($settings_query) {
    while ($row = $settings_query->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Fetch admin data
$admin_query = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_data = $admin_query->get_result()->fetch_assoc();

// Set defaults if not in DB
$library_name = $settings['library_name'] ?? 'Open Library System';
$borrow_duration = (int)($settings['borrow_duration'] ?? 14);
$fine_rate = (int)($settings['fine_rate_per_day'] ?? 500);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Settings | Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-bg: #111827; --accent: #4f46e5; --bg-main: #f8fafc; --white: #ffffff; --text-main: #1e293b; --text-muted: #64748b; --border: #e2e8f0; --danger: #ef4444; --success: #059669; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-main); display: flex; color: var(--text-main); }
        .sidebar { width: 260px; background: var(--sidebar-bg); color: white; padding: 40px 24px; position: fixed; height: 100vh; display: flex; flex-direction: column; box-sizing: border-box; }
        .sidebar h2 { font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 50px; display: flex; align-items: center; gap: 10px; }
        .nav-link { text-decoration: none; color: #94a3b8; display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; font-size: 0.9rem; margin-bottom: 8px; transition: 0.3s; }
        .nav-link:hover { color: #fff; background: rgba(255,255,255,0.05); }
        .nav-link.active { background: var(--accent); color: white; }
        .nav-arrow { margin-left: auto; font-size: 0.7rem; opacity: 0.6; }
        .main-content { flex: 1; padding: 50px; margin-left: 260px; }
        .header-flex h1 { font-family: 'Playfair Display', serif; font-size: 2.2rem; margin: 0; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid; }
        .alert.success { background: #dcfce7; color: #166534; border-color: #10b981; }
        .alert.error { background: #fee2e2; color: #991b1b; border-color: #dc2626; }
        .settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .card { background: var(--white); border-radius: 16px; padding: 30px; border: 1px solid var(--border); }
        .card h3 { margin-top: 0; font-family: 'Playfair Display', serif; font-size: 1.4rem; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; }
        input { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; box-sizing: border-box; }
        .btn-save { background: var(--accent); color: white; border: none; padding: 12px; border-radius: 8px; cursor: pointer; font-weight: 600; width: 100%; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <h2><i class="fas fa-shield-halved"></i> Admin</h2>
        <nav>
            <a href="admin_dashboard.php" class="nav-link"><i class="fas fa-chart-pie"></i> Dashboard Overview<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="manage_books.php" class="nav-link"><i class="fas fa-book-bookmark"></i> Manage Books<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="manage_users.php" class="nav-link"><i class="fas fa-user-group"></i> Manage Users<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="requests.php" class="nav-link"><i class="fas fa-envelope-open-text"></i> Borrow Requests<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="overdue_books.php" class="nav-link"><i class="fas fa-hourglass-half"></i> Overdue Books<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="manage_penalties.php" class="nav-link"><i class="fas fa-gavel"></i> Penalty Management<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="admin_report.php" class="nav-link"><i class="fas fa-file-alt"></i> Reports<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="settings.php" class="nav-link active"><i class="fas fa-cog"></i> Settings<i class="fas fa-chevron-right nav-arrow"></i></a>
            <a href="logout.php" class="nav-link" style="margin-top: auto; border-top: 1px solid #334155; padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="header-flex"><h1><i class="fas fa-cog"></i> System Settings</h1></div>
        <?php if ($message) echo "<div class='alert success'>$message</div>"; ?>
        <?php if ($error) echo "<div class='alert error'>$error</div>"; ?>

        <div class="settings-grid">
            <div class="card">
                <h3><i class="fas fa-university"></i> Library Settings</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Library Name</label>
                        <input type="text" name="library_name" value="<?php echo htmlspecialchars($library_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Default Borrow Duration (Days)</label>
                        <input type="number" name="borrow_duration" value="<?php echo $borrow_duration; ?>" required min="1">
                    </div>
                    <div class="form-group">
                        <label>Penalty Rate (XAF per day)</label>
                        <input type="number" name="fine_rate" value="<?php echo $fine_rate; ?>" required min="0">
                    </div>
                    <button type="submit" name="update_library_settings" class="btn-save">Save Library Settings</button>
                </form>
            </div>

            <div class="card">
                <h3><i class="fas fa-user-shield"></i> Admin Profile</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($admin_data['full_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($admin_data['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>New Password (leave blank to keep current)</label>
                        <input type="password" name="password" placeholder="••••••••" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="password_confirm" placeholder="••••••••" autocomplete="new-password">
                    </div>
                    <button type="submit" name="update_admin_profile" class="btn-save">Update My Profile</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>