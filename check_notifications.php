<?php
session_start();
include 'config.php';

// Security Check - Users only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

echo "<h2>Notification Debug Info</h2>";
echo "<p>User ID: " . $user_id . "</p>";

// Check table structure
echo "<h3>Notifications Table Structure:</h3>";
$result = $conn->query("DESCRIBE notifications");
if ($result) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}

// Check notifications for this user
echo "<h3>Notifications for User ID " . $user_id . ":</h3>";
$notif_result = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id ORDER BY notification_id DESC");
if ($notif_result) {
    echo "<p><strong>Total notifications: " . $notif_result->num_rows . "</strong></p>";
    if ($notif_result->num_rows > 0) {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>ID</th><th>User ID</th><th>Message</th><th>Type</th><th>Created At</th></tr>";
        while($row = $notif_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['notification_id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['message']) . "</td>";
            echo "<td>" . $row['type'] . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>No notifications found for this user!</p>";
    }
} else {
    echo "<p style='color: red;'>Query error: " . $conn->error . "</p>";
}

// Show raw count
echo "<h3>Raw Notification Counts:</h3>";
$all_count = $conn->query("SELECT COUNT(*) as total FROM notifications WHERE user_id = $user_id")->fetch_assoc()['total'];
echo "<p>Total for this user: " . $all_count . "</p>";

echo "<hr>";
echo "<a href='user_notifications.php'>Back to Notifications</a>";
?>
