<?php

session_start();
require 'config.php';

// 1. Security Gatekeeper
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 2. Fetch data for dashboard cards
$admin_id = (int)$_SESSION['user_id'];

// Total Active Members (Users with an ID)
$active_members = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND library_card_id IS NOT NULL AND library_card_id != ''")->fetch_assoc()['count'];

// Pending ID Assignments
$pending_ids = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user' AND (library_card_id IS NULL OR library_card_id = '')")->fetch_assoc()['count'];

// Pending Borrow Approvals
$pending_approvals = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'pending'")->fetch_assoc()['count'];

// Notifications for this admin (Note: This counts all notifications. An 'is_read' field would be needed for an unread count)
$notifications_stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ?");
$notifications_stmt->bind_param("i", $admin_id);
$notifications_stmt->execute();
$notifications = $notifications_stmt->get_result()->fetch_assoc()['count'];
$notifications_stmt->close();