<?php
// Test script to verify the borrow request system
include 'config.php';
session_start();

echo "<h1>Book Borrow System Test</h1>";
?>
<style>
    body { font-family: sans-serif; line-height: 1.6; }
    h1, h2 { border-bottom: 1px solid #ccc; padding-bottom: 5px; }
    .ok { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .warn { color: orange; font-weight: bold; }
    table { border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>
<?php

// 1. Check requests table structure
echo "<h2>1. Database Table Check</h2>";
$tables = $conn->query("SHOW TABLES LIKE 'requests'");
if ($tables->num_rows > 0) {
    echo "<p class='ok'>✓ 'requests' table exists.</p>";
    
    $struct = $conn->query("DESC requests");
    $columns = [];
    echo "<table><tr><th>Column</th><th>Type</th></tr>";
    while ($row = $struct->fetch_assoc()) {
        $columns[] = $row['Field'];
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td></tr>";
    }
    echo "</table>";

    $required_cols = ['user_id', 'book_id', 'status', 'created_at'];
    $missing_cols = array_diff($required_cols, $columns);
    if (empty($missing_cols)) {
        echo "<p class='ok'>✓ All required columns are present.</p>";
    } else {
        echo "<p class='error'>✗ Missing required columns: " . implode(', ', $missing_cols) . "</p>";
    }

} else {
    echo "<p class='error'>✗ 'requests' table DOES NOT exist. Please run the migration script.</p>";
    exit; // Stop the script if the table is missing
}

// 2. Check for users and books
echo "<h2>2. Data Check</h2>";
$user_count = $conn->query("SELECT COUNT(*) as cnt FROM users")->fetch_assoc();
$book_count = $conn->query("SELECT COUNT(*) as cnt FROM books")->fetch_assoc();

if ($user_count['cnt'] > 0) {
    echo "<p class='ok'>✓ Found " . $user_count['cnt'] . " users.</p>";
} else {
    echo "<p class='warn'>⚠ No users found in the database. You won't be able to test requests.</p>";
}

if ($book_count['cnt'] > 0) {
    echo "<p class='ok'>✓ Found " . $book_count['cnt'] . " books.</p>";
} else {
    echo "<p class='warn'>⚠ No books found in the database. You won't be able to test requests.</p>";
}

// 3. Check pending requests
echo "<h2>3. Pending Requests</h2>";
$pending = $conn->query("SELECT COUNT(*) as cnt FROM requests WHERE status = 'pending'")->fetch_assoc();
if ($pending['cnt'] > 0) {
    echo "<p class='ok'>✓ There are " . $pending['cnt'] . " pending requests.</p>";
} else {
    echo "<p class='warn'>ℹ No pending requests found.</p>";
}

// 4. Show all requests
echo "<h2>4. All Requests in Database</h2>";
$all_requests = $conn->query("SELECT r.*, u.full_name, b.title FROM requests r LEFT JOIN users u ON r.user_id = u.user_id LEFT JOIN books b ON r.book_id = b.book_id");
if ($all_requests && $all_requests->num_rows > 0) {
    echo "<table>";
    // Note: The `requests` table as per migrate_requests.php does not have a `request_id`.
    echo "<tr><th>User</th><th>Book</th><th>Status</th><th>Created</th></tr>";
    while ($row = $all_requests->fetch_assoc()) {
        echo "<tr><td>" . htmlspecialchars($row['full_name'] ?? 'N/A') . "</td><td>" . htmlspecialchars($row['title'] ?? 'N/A') . "</td><td>{$row['status']}</td><td>{$row['created_at']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warn'>No requests found in the database.</p>";
}

// 5. Test the query that requests.php uses
echo "<h2>5. Test requests.php Query</h2>";
// Note: `request_id` is removed from this query as it may not exist in the table.
$test_sql = "SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, b.author, r.status, r.created_at
        FROM requests r
        JOIN users u ON r.user_id = u.user_id
        JOIN books b ON r.book_id = b.book_id
        WHERE r.status = 'pending'
        ORDER BY r.created_at ASC";
        
$test_result = $conn->query(query: $test_sql);
if ($test_result) {
    echo "<p class='ok'>✓ Admin page query executed successfully.</p>";
    echo "<p>Results: " . $test_result->num_rows . " rows found.</p>";
    if ($test_result->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>User</th><th>Book</th><th>Created</th></tr>";
        while ($row = $test_result->fetch_assoc()) {
            echo "<tr><td>{$row['full_name']}</td><td>{$row['title']}</td><td>{$row['created_at']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warn'>The query works, but there are no pending requests for the admin page to display.</p>";
    }
} else {
    echo "<p class='error'>✗ Admin page query failed: " . $conn->error . "</p>";
}
?>
<hr>
<h2>Conclusion</h2>
<p>This test script helps verify that the core components of the request system are in place. If all checks are green, but `requests.php` is still not working, the problem is likely in the PHP/HTML rendering of that file, not the database query.</p>
<a href="requests.php">Go back to Requests Page</a>
