<?php
// Automatic cleanup script - removes invalid requests
include 'config.php';

echo "<h1>Clean Up Invalid Requests</h1>";

echo "<h2>Step 1: Find Invalid Requests</h2>";

// Find requests with invalid user_ids
$invalid_users = $conn->query("
    SELECT r.* FROM requests r
    LEFT JOIN users u ON r.user_id = u.user_id
    WHERE u.user_id IS NULL
");
$invalid_user_count = $invalid_users->num_rows;
echo "<p>Requests with invalid users: <strong>" . $invalid_user_count . "</strong></p>";

// Find requests with invalid book_ids
$invalid_books = $conn->query("
    SELECT r.* FROM requests r
    LEFT JOIN books b ON r.book_id = b.book_id
    WHERE b.book_id IS NULL OR r.book_id = 0
");
$invalid_book_count = $invalid_books->num_rows;
echo "<p>Requests with invalid books: <strong>" . $invalid_book_count . "</strong></p>";

$total_invalid = $invalid_user_count + $invalid_book_count;

echo "<h2>Step 2: Delete Invalid Requests</h2>";

if ($total_invalid > 0) {
    // Delete requests with invalid users
    if ($invalid_user_count > 0) {
        $del1 = $conn->query("
            DELETE FROM requests
            WHERE user_id NOT IN (SELECT user_id FROM users)
        ");
        echo "<p style='color: green;'>✓ Deleted " . $conn->affected_rows . " request(s) with invalid users</p>";
    }
    
    // Delete requests with invalid books
    if ($invalid_book_count > 0) {
        $del2 = $conn->query("
            DELETE FROM requests
            WHERE book_id NOT IN (SELECT book_id FROM books) OR book_id = 0
        ");
        echo "<p style='color: green;'>✓ Deleted " . $conn->affected_rows . " request(s) with invalid books</p>";
    }
    
    echo "<h2 style='color: green;'>✓ Cleanup Complete!</h2>";
    echo "<p>Removed <strong>" . $total_invalid . "</strong> invalid request(s)</p>";
} else {
    echo "<p style='color: green;'><strong>✓ No invalid requests found!</strong></p>";
}

echo "<h2>Step 3: Verify Results</h2>";

$valid_requests = $conn->query("
    SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, r.status
    FROM requests r
    LEFT JOIN users u ON r.user_id = u.user_id
    LEFT JOIN books b ON r.book_id = b.book_id
    WHERE r.status = 'pending'
    ORDER BY r.created_at DESC
");

$valid_count = $valid_requests->num_rows;
echo "<p><strong>Valid pending requests remaining:</strong> " . $valid_count . "</p>";

if ($valid_count > 0) {
    echo "<table border='1' cellpadding='10' style='margin-top: 20px;'>";
    echo "<tr style='background: #f0f0f0;'><th>User</th><th>Card ID</th><th>Book</th><th>Status</th></tr>";
    while ($row = $valid_requests->fetch_assoc()) {
        $user = $row['full_name'] ?? "[Missing User " . $row['user_id'] . "]";
        $card = $row['library_card_id'] ?? "[No Card]";
        $book = $row['title'] ?? "[Missing Book " . $row['book_id'] . "]";
        
        echo "<tr>";
        echo "<td>" . $user . "</td>";
        echo "<td>" . $card . "</td>";
        echo "<td>" . $book . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li><a href='requests.php'><strong>Go to Admin Book Requests</strong></a> - You should now see member names and card IDs!</li>";
echo "<li>Approve/Reject requests as needed</li>";
echo "</ol>";
?>
