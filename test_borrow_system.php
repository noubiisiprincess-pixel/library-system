<?php
// Comprehensive test of the borrow request system
include 'config.php';

echo "<h1>Book Borrow System - Comprehensive Test</h1>";

echo "<h2>Step 1: Check Database Tables</h2>";

// Check requests table
$req_check = $conn->query("SHOW TABLES LIKE 'requests'");
echo "Requests table: " . ($req_check->num_rows > 0 ? "<span style='color:green;'>✓ EXISTS</span>" : "<span style='color:red;'>✗ MISSING</span>") . "<br>";

$struct = $conn->query("DESC requests");
echo "Requests columns: ";
$cols = [];
if ($struct) {
    while ($row = $struct->fetch_assoc()) {
        $cols[] = $row['Field'];
    }
    echo implode(", ", $cols) . "<br>";
}

echo "<h2>Step 2: Check Sample Data</h2>";

// Get a user
$users = $conn->query("SELECT user_id, full_name, library_card_id FROM users WHERE role = 'user' LIMIT 1");
if ($users && $users->num_rows > 0) {
    $user = $users->fetch_assoc();
    echo "<p>Sample User: " . $user['full_name'] . " (ID: " . $user['user_id'] . ")</p>";
    echo "<p>Library Card: " . ($user['library_card_id'] ? $user['library_card_id'] : "NOT ASSIGNED") . "</p>";
    
    if (!$user['library_card_id']) {
        echo "<p style='color: orange;'>⚠ User needs Library Card ID assigned</p>";
    }
} else {
    echo "<p style='color: red;'>No users found!</p>";
}

// Get a book
$books = $conn->query("SELECT book_id, title, status FROM books LIMIT 1");
if ($books && $books->num_rows > 0) {
    $book = $books->fetch_assoc();
    echo "<p>Sample Book: " . $book['title'] . " (ID: " . $book['book_id'] . ")</p>";
    echo "<p>Status: " . $book['status'] . "</p>";
} else {
    echo "<p style='color: red;'>No books found!</p>";
}

echo "<h2>Step 3: Test Request Creation</h2>";

if ($users && $users->num_rows > 0 && $books && $books->num_rows > 0) {
    $user = $users->fetch_assoc();
    $books = $conn->query("SELECT book_id, title FROM books LIMIT 1");
    $book = $books->fetch_assoc();
    
    // Check if request already exists
    $check = $conn->query("SELECT * FROM requests WHERE user_id = " . $user['user_id'] . " AND book_id = " . $book['book_id']);
    
    if ($check && $check->num_rows > 0) {
        echo "<p style='color: orange;'>Request already exists - skipping</p>";
        $existing = $check->fetch_assoc();
        echo "<pre>";
        print_r($existing);
        echo "</pre>";
    } else {
        echo "<p>Attempting to create request...</p>";
        $ins = $conn->query("INSERT INTO requests (user_id, book_id, status) VALUES (" . $user['user_id'] . ", " . $book['book_id'] . ", 'pending')");
        
        if ($ins) {
            echo "<p style='color: green;'><strong>✓ Request created!</strong></p>";
        } else {
            echo "<p style='color: red;'><strong>✗ Insert failed: " . $conn->error . "</strong></p>";
        }
    }
}

echo "<h2>Step 4: Show All Pending Requests</h2>";

$all_pending = $conn->query("
    SELECT r.user_id, r.book_id, r.status, r.created_at, u.full_name, b.title 
    FROM requests r 
    LEFT JOIN users u ON r.user_id = u.user_id 
    LEFT JOIN books b ON r.book_id = b.book_id 
    WHERE r.status = 'pending'
    ORDER BY r.created_at DESC
");

if ($all_pending && $all_pending->num_rows > 0) {
    echo "<table border='1' cellpadding='15' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>User Name</th><th>Book ID</th><th>Book Title</th><th>Status</th><th>Created</th></tr>";
    
    while ($row = $all_pending->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . $row['book_id'] . "</td>";
        echo "<td>" . $row['title'] . "</td>";
        echo "<td><span style='background: #fef3c7; padding: 4px 8px; border-radius: 4px;'>" . $row['status'] . "</span></td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p style='color: green;'><strong>Found " . $all_pending->num_rows . " pending request(s)</strong></p>";
} else {
    echo "<p style='color: orange;'><strong>No pending requests yet</strong></p>";
}

echo "<h2>Step 5: Test Admin Page Query</h2>";

$admin_test = $conn->query("
    SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, b.author, r.status, r.created_at
    FROM requests r
    JOIN users u ON r.user_id = u.user_id
    JOIN books b ON r.book_id = b.book_id
    WHERE r.status = 'pending'
    ORDER BY r.created_at ASC
");

if ($admin_test) {
    if ($admin_test->num_rows > 0) {
        echo "<p style='color: green;'><strong>✓ Admin query works! Found " . $admin_test->num_rows . " request(s)</strong></p>";
    } else {
        echo "<p style='color: orange;'>Admin query works but no results (expected if no pending requests)</p>";
    }
} else {
    echo "<p style='color: red;'><strong>✗ Admin query failed: " . $conn->error . "</strong></p>";
}

echo "<h2>Quick Links</h2>";
echo "<a href='user_dashboard.php' style='padding: 10px; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px; display: inline-block;'>User Dashboard</a> ";
echo "| <a href='requests.php' style='padding: 10px; background: #10b981; color: white; text-decoration: none; border-radius: 6px; display: inline-block;'>Admin Requests</a>";
?>
