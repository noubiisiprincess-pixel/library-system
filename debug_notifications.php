<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // For testing
}

$user_id = $_SESSION['user_id'];

echo "<h1>Notification Debug - User ID: $user_id</h1>";

// Step 1: Check if table exists
echo "<h2>Step 1: Check if notifications table exists</h2>";
$tables = $conn->query("SHOW TABLES LIKE 'notifications'");
if ($tables->num_rows > 0) {
    echo "<p style='color: green;'>✓ Table exists</p>";
} else {
    echo "<p style='color: red;'>✗ Table does NOT exist</p>";
    exit;
}

// Step 2: Show table structure
echo "<h2>Step 2: Table Structure</h2>";
$structure = $conn->query("DESCRIBE notifications");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
while($row = $structure->fetch_assoc()) {
    echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Null'] . "</td><td>" . $row['Key'] . "</td></tr>";
}
echo "</table>";

// Step 3: Count total notifications in database
echo "<h2>Step 3: Total Notifications in Database</h2>";
$total = $conn->query("SELECT COUNT(*) as cnt FROM notifications")->fetch_assoc()['cnt'];
echo "<p>Total: <strong>$total</strong></p>";

// Step 4: Count for this user
echo "<h2>Step 4: Notifications for User ID $user_id</h2>";
$user_count = $conn->query("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = $user_id")->fetch_assoc()['cnt'];
echo "<p>Count: <strong>$user_count</strong></p>";

// Step 5: Show actual data
echo "<h2>Step 5: Actual Data for User $user_id</h2>";
$result = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id LIMIT 5");
if ($result && $result->num_rows > 0) {
    echo "<p>Found " . $result->num_rows . " notifications</p>";
    echo "<table border='1' cellpadding='5'>";
    $row = $result->fetch_assoc();
    echo "<tr>";
    foreach(array_keys($row) as $col) {
        echo "<th>$col</th>";
    }
    echo "</tr>";
    
    $result = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id LIMIT 5");
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        foreach($row as $val) {
            echo "<td>" . htmlspecialchars(substr($val, 0, 50)) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ No notifications found for user $user_id</p>";
}

// Step 6: Try the exact query from user_notifications.php
echo "<h2>Step 6: Test User Notifications Query</h2>";
$test_query = $conn->query("
    SELECT *
    FROM notifications
    WHERE user_id = $user_id
    ORDER BY notification_id DESC
");

if ($test_query) {
    echo "<p style='color: green;'>✓ Query succeeded, found " . $test_query->num_rows . " rows</p>";
} else {
    echo "<p style='color: red;'>✗ Query failed: " . $conn->error . "</p>";
}

echo "<hr>";
echo "<a href='user_notifications.php'>Back to Notifications</a>";
?>
