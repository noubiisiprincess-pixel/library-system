<?php
ob_start();
session_start();
include 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 2. Fetch User Data
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($id <= 0) {
        die("⚠ Invalid user ID provided.");
    }
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        die("Query error: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) { 
        die("⚠ User not found. (User ID: " . htmlspecialchars($id) . ")"); 
    }
} else {
    header("Location: manage_users.php");
    exit();
}

// 3. Handle Auto-Generate Library ID
if (isset($_POST['generate_card_id'])) {
    $new_card_id = generateUniqueLibraryCode($conn);
    $user['library_card_id'] = $new_card_id;
    // We don't save yet, just update the local variable for the form display
}

// 4. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['generate_card_id'])) {
    $library_card_id = mysqli_real_escape_string($conn, $_POST['library_card_id']);
    $update_id = (int)$_POST['user_id'];

    if (empty($library_card_id)) {
        $error = "⚠ Please assign a Library Card ID before saving.";
    } else {
        // Unique Check
        $check_unique = $conn->prepare("SELECT user_id FROM users WHERE library_card_id = ? AND user_id != ?");
        $check_unique->bind_param("si", $library_card_id, $update_id);
        $check_unique->execute();
        
        if ($check_unique->get_result()->num_rows > 0) {
            $error = "✗ This Library Card ID is already assigned!";
        } else {
            // SUCCESSFUL UPDATE - Only update library_card_id
            $update_stmt = $conn->prepare("UPDATE users SET library_card_id = ? WHERE user_id = ?");
            if (!$update_stmt) {
                $error = "Database error: " . $conn->error;
            } else {
                $update_stmt->bind_param("si", $library_card_id, $update_id);
                
                if ($update_stmt->execute()) {
                    // Create notification
                    $notif_msg = "Admin has issued your Library Book Card ID: " . $library_card_id . ". You can now borrow books!";
                    $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'Activation')");
                    if ($notif_stmt) {
                        $notif_stmt->bind_param("is", $update_id, $notif_msg);
                        $notif_stmt->execute();
                        $notif_stmt->close();
                    }
                    
                    header("Location: manage_users.php?status=updated");
                    exit();
                } else {
                    $error = "Update failed: " . $update_stmt->error;
                }
                $update_stmt->close();
            }
        }
        $check_unique->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Library Card | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ... Keep your existing CSS styles here ... */
        body { font-family: system-ui, sans-serif; background: #f1f5f9; display: flex; justify-content: center; padding: 50px; }
        .card { background: white; padding: 35px; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); width: 100%; max-width: 500px; }
        h2 { margin: 0 0 10px 0; color: #0f172a; font-size: 1.6rem; }
        .subtitle { color: #64748b; font-size: 0.9rem; margin-bottom: 25px; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        .alert-info { background: #dbeafe; color: #1e40af; border-left: 4px solid #3b82f6; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #1e293b; }
        input, select { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box; font-size: 1rem; }
        .id-section { background: #f5f3ff; padding: 20px; border-radius: 10px; border: 2px solid #6366f1; margin-bottom: 20px; }
        .id-field { border: 2px solid #6366f1 !important; background: white; font-weight: bold; color: #4338ca; font-size: 1.1rem; }
        .btn-group { display: flex; gap: 10px; }
        .btn-save { background: #10b981; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: bold; cursor: pointer; flex: 1; }
        .btn-generate { background: #6366f1; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>

<div class="card">
    <h2><i class="fas fa-id-card" style="color: #6366f1; margin-right: 10px;"></i> Assign Library Card</h2>
    <p class="subtitle">Assigning ID will notify the user immediately.</p>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">

        <div class="form-group">
            <label>Member Name</label>
            <input type="text" value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly style="background: #f8fafc;">
        </div>

        <div class="id-section">
            <label><i class="fas fa-key" style="color: #6366f1; margin-right: 8px;"></i> Unique Library Card ID</label>
            <div style="display: flex; gap: 10px;">
                <input type="text" name="library_card_id" class="id-field" 
                       value="<?php echo htmlspecialchars($user['library_card_id']); ?>" 
                       required>
                <button type="submit" name="generate_card_id" class="btn-generate">
                    <i class="fas fa-magic"></i> Generate
                </button>
            </div>
        </div>

        <div class="btn-group">
            <button type="submit" class="btn-save">
                <i class="fas fa-paper-plane"></i> Save & Notify User
            </button>
        </div>

        <a href="manage_users.php" style="display:block; text-align:center; margin-top:20px; color:#64748b; text-decoration:none; font-weight: 600;"><i class="fas fa-arrow-left"></i> Cancel & Return</a>
    </form>
</div>

</body>
</html>