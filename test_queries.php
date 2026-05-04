<?php
session_start();
include 'config.php';

$user_id = $_SESSION['user_id'] ?? 1;

echo "<h1>Database Error Diagnostic</h1>";

// Test each query individually
echo "<h2>1. Testing notification query</h2>";
$q = "SELECT notification_id, user_id, message, type FROM notifications WHERE user_id = $user_id";
echo "<pre>$q</pre>";
$r = $conn->query($q);
echo $r ? "✓ OK" : "✗ Error: " . $conn->error;

echo "<h2>2. Testing transactions query</h2>";
$q = "SELECT COUNT(*) as cnt FROM transactions WHERE user_id = $user_id AND status = 'active' AND due_date < NOW()";
echo "<pre>$q</pre>";
$r = $conn->query($q);
echo $r ? "✓ OK" : "✗ Error: " . $conn->error;

echo "<h2>3. Testing requests query</h2>";
$q = "SELECT COUNT(*) as cnt FROM requests WHERE user_id = $user_id AND status = 'pending'";
echo "<pre>$q</pre>";
$r = $conn->query($q);
echo $r ? "✓ OK" : "✗ Error: " . $conn->error;

echo "<h2>4. Testing available books query</h2>";
$q = "SELECT b.title FROM requests r JOIN books b ON r.book_id = b.book_id WHERE r.user_id = $user_id AND r.status = 'pending' AND b.book_id NOT IN (SELECT book_id FROM transactions WHERE status = 'active') LIMIT 3";
echo "<pre>$q</pre>";
$r = $conn->query($q);
echo $r ? "✓ OK" : "✗ Error: " . $conn->error;

echo "<h2>5. Show all columns in notifications table</h2>";
$r = $conn->query("DESCRIBE notifications");
if ($r && $r->num_rows > 0) {
    echo "<table border='1'>";
    while($row = $r->fetch_assoc()) {
        echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td></tr>";
    }
    echo "</table>";
}
?>
