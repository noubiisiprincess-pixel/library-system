<?php session_start();
include 'config.php';
if (isset($_GET['id'])) {
    $transaction_id = mysqli_real_escape_string($conn, $_GET['id']);
    $security_code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
    $sql = "UPDATE transactions SET borrow_code = '$security_code' WHERE transaction_id = '$transaction_id'";
    if ($conn->query($sql)) {
        header("Location: admin_dashboard.php?msg=approved");
        exit();
    }
} ?>