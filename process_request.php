<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$u_id = $_SESSION['user_id'];
$b_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;

if ($b_id > 0) {
    // Check if user is already in the queue for this book
    $check = $conn->prepare("SELECT * FROM reservations WHERE book_id = ? AND user_id = ?");
    $check->bind_param("ii", $b_id, $u_id);
    $check->execute();
    
    if ($check->get_result()->num_rows == 0) {
        // Find the current highest priority for this book
        $prio_query = $conn->prepare("SELECT MAX(priority) AS max_p FROM reservations WHERE book_id = ?");
        $prio_query->bind_param("i", $b_id);
        $prio_query->execute();
        $prio_res = $prio_query->get_result()->fetch_assoc();
        $new_priority = ($prio_res['max_p'] ?? 0) + 1;

        // Insert into reservations
        $ins = $conn->prepare("INSERT INTO reservations (book_id, user_id, priority) VALUES (?, ?, ?)");
        $ins->bind_param("iii", $b_id, $u_id, $new_priority);
        $ins->execute();
        
        header("Location: my_requests.php?msg=success");
    } else {
        header("Location: my_requests.php?msg=already_in_line");
    }
}
?>