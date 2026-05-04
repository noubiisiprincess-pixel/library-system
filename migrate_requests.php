<?php
// Migration Script - Create or verify requests table
include 'config.php';

echo "<h1>Database Migration - Requests Table</h1>";

// Check if requests table already exists
$check = $conn->query("SHOW TABLES LIKE 'requests'");

if ($check->num_rows > 0) {
    echo "<p style='color: blue;'>✓ Requests table already exists</p>";
    
    // Check if it has the required columns
    $columns = $conn->query("DESC requests");
    $col_names = [];
    while ($row = $columns->fetch_assoc()) {
        $col_names[] = strtolower($row['Field']);
    }
    
    // Check for all required columns
    $required = ['user_id', 'book_id', 'status', 'created_at'];
    $missing = [];
    foreach ($required as $col) {
        if (!in_array($col, $col_names)) {
            $missing[] = $col;
        }
    }
    
    if (empty($missing)) {
        echo "<p style='color: green;'><strong>✓ Table structure is correct!</strong></p>";
    } else {
        echo "<p style='color: orange;'><strong>⚠ Missing columns: " . implode(', ', $missing) . "</strong></p>";
    }
} else {
    echo "<p>Creating requests table...</p>";
    
    $sql = "CREATE TABLE requests (
        user_id INT NOT NULL,
        book_id INT NOT NULL,
        status VARCHAR(50) DEFAULT 'pending' COMMENT 'pending, approved, rejected',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, book_id, status),
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'><strong>✓ Requests table created successfully!</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>✗ Error creating table: " . $conn->error . "</strong></p>";
    }
}

// Show table structure
echo "<h2>Current Table Structure</h2>";
$struct = $conn->query("DESC requests");
if ($struct && $struct->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $struct->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Could not retrieve table structure</p>";
}

echo "<h2>Current Requests</h2>";
$all = $conn->query("SELECT COUNT(*) as cnt FROM requests");
$row = $all->fetch_assoc();
echo "<p>Total requests: <strong>" . $row['cnt'] . "</strong></p>";

$all = $conn->query("SELECT r.user_id, r.book_id, u.full_name, b.title, r.status, r.created_at FROM requests r LEFT JOIN users u ON r.user_id = u.user_id LEFT JOIN books b ON r.book_id = b.book_id ORDER BY r.created_at DESC LIMIT 10");
if ($all && $all->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>User</th><th>Book</th><th>Status</th><th>Date</th></tr>";
    while ($row = $all->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['full_name']}</td>";
        echo "<td>{$row['title']}</td>";
        echo "<td>{$row['status']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p><em>No requests yet. Users can create them by borrowing books.</em></p>";
}

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li><a href='requests.php'>View Pending Requests</a></li>";
echo "<li><a href='admin_dashboard.php'>Back to Admin Dashboard</a></li>";
echo "</ol>";
?>
