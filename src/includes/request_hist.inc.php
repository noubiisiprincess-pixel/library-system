<?php

session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Get all requests (including approved and rejected)
$sql = "SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, b.author, r.status, r.created_at
        FROM requests r
        LEFT JOIN users u ON r.user_id = u.user_id
        LEFT JOIN books b ON r.book_id = b.book_id
        ORDER BY r.created_at DESC";

$result = $conn->query($sql);
if (!$result) {
    die("Database error: " . $conn->error);
}

// Count by status
$status_counts = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0
];

$temp_result = $conn->query("
    SELECT status, COUNT(*) as cnt FROM requests GROUP BY status
");
if ($temp_result) {
    while ($row = $temp_result->fetch_assoc()) {
        if (isset($status_counts[$row['status']])) {
            $status_counts[$row['status']] = $row['cnt'];
        }
    }
}