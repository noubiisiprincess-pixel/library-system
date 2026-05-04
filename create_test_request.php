<?php
// Test script to create sample book requests
include 'config.php';

echo "<h1>Create Sample Book Requests for Testing</h1>";

// Get a regular user (not admin)
$user_result = $conn->query("SELECT user_id, full_name FROM users WHERE role = 'user' LIMIT 1");
if ($user_result->num_rows == 0) {
    echo "<p style='color: red;'>✗ No regular users found! Create a user account first.</p>";
    exit;
}
$user = $user_result->fetch_assoc();

// Get an available book
$book_result = $conn->query("SELECT book_id, title FROM books WHERE status = 'available' LIMIT 1");
if ($book_result->num_rows == 0) {
    echo "<p style='color: red;'>✗ No available books found! Add some books to the library first.</p>";
    exit;
}
$book = $book_result->fetch_assoc();

echo "<h2>Creating Sample Request</h2>";
echo "<p><strong>User:</strong> " . htmlspecialchars($user['full_name']) . "</p>";
echo "<p><strong>Book:</strong> " . htmlspecialchars($book['title']) . "</p>";

// Check if request already exists
$check = $conn->query("SELECT * FROM requests WHERE user_id = " . $user['user_id'] . " AND book_id = " . $book['book_id']);

if ($check->num_rows > 0) {
    echo "<p style='color: orange;'>⚠ A request already exists for this user and book.</p>";
} else {
    // Insert sample request
    $sql = "INSERT INTO requests (user_id, book_id, status, created_at) 
            VALUES (" . $user['user_id'] . ", " . $book['book_id'] . ", 'pending', NOW())";
    
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'><strong>✓ Sample request created successfully!</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>✗ Error: " . $conn->error . "</strong></p>";
    }
}

// Show all pending requests
echo "<h2>All Pending Requests</h2>";
$requests = $conn->query("SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, b.author, r.status, r.created_at 
                         FROM requests r 
                         JOIN users u ON r.user_id = u.user_id 
                         JOIN books b ON r.book_id = b.book_id 
                         WHERE r.status = 'pending'
                         ORDER BY r.created_at DESC");

if ($requests && $requests->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; margin-top: 20px;'>";
    echo "<tr style='background: #f0f0f0;'><th>User</th><th>Library Card</th><th>Book</th><th>Status</th><th>Date</th></tr>";
    while ($req = $requests->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($req['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($req['library_card_id']) . "</td>";
        echo "<td>" . htmlspecialchars($req['title']) . "</td>";
        echo "<td><span style='background: #fef3c7; padding: 4px 8px; border-radius: 4px;'>" . ucfirst($req['status']) . "</span></td>";
        echo "<td>" . $req['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p><em>No pending requests</em></p>";
}

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li><a href='requests.php' target='_blank'><strong>View Requests Page</strong></a> - You should now see pending requests!</li>";
echo "<li><a href='admin_dashboard.php'><strong>Back to Dashboard</strong></a></li>";
echo "</ol>";
?>
