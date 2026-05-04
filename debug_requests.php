<?php
include 'config.php';
session_start();

echo "<h2>Database Debug - Requests Table</h2>";

// Check if requests table exists
$tables = $conn->query("SHOW TABLES");
$table_exists = false;
while ($table = $tables->fetch_array()) {
    if ($table[0] == 'requests') {
        $table_exists = true;
        break;
    }
}

echo "<p><strong>Requests Table Exists:</strong> " . ($table_exists ? "✓ YES" : "✗ NO") . "</p>";

if ($table_exists) {
    // Show table structure
    echo "<h3>Table Structure:</h3>";
    $struct = $conn->query("DESC requests");
    echo "<table border='1' cellpadding='10'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $struct->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td><td>{$row['Default']}</td></tr>";
    }
    echo "</table>";
    
    // Count all requests
    echo "<h3>Request Records:</h3>";
    $count = $conn->query("SELECT COUNT(*) as total FROM requests");
    $count_row = $count->fetch_assoc();
    echo "<p><strong>Total Requests:</strong> " . $count_row['total'] . "</p>";
    
    // Show all requests
    $result = $conn->query("SELECT r.*, u.full_name, b.title FROM requests r LEFT JOIN users u ON r.user_id = u.user_id LEFT JOIN books b ON r.book_id = b.book_id ORDER BY r.created_at DESC");
    echo "<h3>All Requests:</h3>";
    echo "<table border='1' cellpadding='10'><tr><th>ID</th><th>User</th><th>Book</th><th>Status</th><th>Created At</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['request_id']}</td><td>{$row['full_name']}</td><td>{$row['title']}</td><td>{$row['status']}</td><td>{$row['created_at']}</td></tr>";
    }
    echo "</table>";
    
    // Count pending requests
    $pending = $conn->query("SELECT COUNT(*) as pending FROM requests WHERE status = 'pending'");
    $pending_row = $pending->fetch_assoc();
    echo "<p><strong>Pending Requests:</strong> " . $pending_row['pending'] . "</p>";
}

// Show users
echo "<h3>Users in Database:</h3>";
$users = $conn->query("SELECT user_id, full_name, role FROM users LIMIT 5");
echo "<table border='1' cellpadding='10'><tr><th>ID</th><th>Name</th><th>Role</th></tr>";
while ($row = $users->fetch_assoc()) {
    echo "<tr><td>{$row['user_id']}</td><td>{$row['full_name']}</td><td>{$row['role']}</td></tr>";
}
echo "</table>";

// Show books
echo "<h3>Books in Database:</h3>";
$books = $conn->query("SELECT book_id, title FROM books LIMIT 5");
echo "<table border='1' cellpadding='10'><tr><th>ID</th><th>Title</th></tr>";
while ($row = $books->fetch_assoc()) {
    echo "<tr><td>{$row['book_id']}</td><td>{$row['title']}</td></tr>";
}
echo "</table>";
?>
