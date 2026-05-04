<?php
session_start();
include 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// 2. Get User Data
$user_stmt = $conn->prepare("SELECT library_card_id, full_name FROM users WHERE user_id = ?");
if (!$user_stmt) {
    die("Database error: " . $conn->error);
}
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();

// 3. Validate Book ID
if (!isset($_GET['book_id']) || !is_numeric($_GET['book_id'])) {
    header('Location: user_dashboard.php?msg=invalid_book');
    exit();
}

$book_id = (int)$_GET['book_id'];

// 4. Verify Book Exists and get Title
$stmt = $conn->prepare("SELECT title FROM books WHERE book_id = ?");
if (!$stmt) {
    die("Database error: " . $conn->error);
}
$stmt->bind_param("i", $book_id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();

if (!$book) {
    header('Location: user_dashboard.php?msg=book_not_found');
    exit();
}

$book_title = $book['title'];

// 5. Check if THIS USER already has THIS specific book borrowed (not if book is borrowed by others)
$active_borrow = $conn->prepare("SELECT transaction_id FROM transactions WHERE user_id = ? AND book_id = ? AND status IN ('active', 'pending_return')");
if (!$active_borrow) {
    die("Database error: " . $conn->error);
}
$active_borrow->bind_param("ii", $user_id, $book_id);
$active_borrow->execute();
if ($active_borrow->get_result()->num_rows > 0) {
    header('Location: user_dashboard.php?msg=already_borrowed');
    exit();
}

// 6. Check for duplicate pending requests
$chk = $conn->prepare("SELECT user_id FROM requests WHERE user_id = ? AND book_id = ? AND status = 'pending'");
if (!$chk) {
    die("Database error: " . $conn->error);
}
$chk->bind_param("ii", $user_id, $book_id);
if (!$chk->execute()) {
    die("Query error: " . $chk->error);
}
if ($chk->get_result()->num_rows > 0) {
    header('Location: user_dashboard.php?msg=already_requested');
    exit();
}

// 7. Process Request and Insert Notification
$status = 'pending';
$ins = $conn->prepare("INSERT INTO requests (user_id, book_id, status) VALUES (?, ?, ?)");
if (!$ins) {
    die("Database error: " . $conn->error);
}
$ins->bind_param("iis", $user_id, $book_id, $status);

if ($ins->execute()) {
    
    // --- NOTIFICATION FOR THE USER ---
    $user_msg = "Your request to borrow '$book_title' has been sent to the Admin for approval.";
    $type_user = 'Borrow Request';
    $notif_user = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
    if ($notif_user) {
        $notif_user->bind_param("iss", $user_id, $user_msg, $type_user);
        $notif_user->execute();
        $notif_user->close();
    }

    // --- NOTIFICATION FOR THE ADMIN ---
    $admin_msg = "New Borrow Request from " . $user_data['full_name'] . " for the book: " . $book_title;
    $res_admin = $conn->query("SELECT user_id FROM users WHERE role = 'admin'");
    while($admin_row = $res_admin->fetch_assoc()){
        $admin_id = $admin_row['user_id'];
        $type_admin = 'Borrow Request';
        $notif_admin = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
        if ($notif_admin) {
            $notif_admin->bind_param("iss", $admin_id, $admin_msg, $type_admin);
            $notif_admin->execute();
            $notif_admin->close();
        }
    }

    header('Location: user_dashboard.php?msg=request_sent');
    exit();
} else {
    die("Error: " . $ins->error);
}
?>