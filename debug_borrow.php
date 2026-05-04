<?php
// Debug version of borrow_book.php to see what's happening
session_start();
include 'config.php';

echo "<h1>Debug: Borrow Book Process</h1>";

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>Error: Not logged in</p>";
    exit;
}

$user_id = (int)$_SESSION['user_id'];
echo "<p><strong>User ID:</strong> " . $user_id . "</p>";

// 2. Get user info
$user_stmt = $conn->prepare("SELECT library_card_id, full_name FROM users WHERE user_id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();

echo "<p><strong>User:</strong> " . $user_data['full_name'] . "</p>";
echo "<p><strong>Library Card ID:</strong> " . ($user_data['library_card_id'] ? $user_data['library_card_id'] : "NONE") . "</p>";

if (empty($user_data['library_card_id'])) {
    echo "<p style='color: red;'>✗ User does not have a Library Card ID. Cannot borrow.</p>";
    exit;
}

// 3. Validate Book ID
if (!isset($_GET['book_id']) || !is_numeric($_GET['book_id'])) {
    echo "<p style='color: red;'>✗ Invalid book ID</p>";
    exit;
}

$book_id = (int)$_GET['book_id'];
echo "<p><strong>Book ID:</strong> " . $book_id . "</p>";

// 4. Verify Book Exists
$stmt = $conn->prepare("SELECT title FROM books WHERE book_id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();

if (!$book) {
    echo "<p style='color: red;'>✗ Book not found</p>";
    exit;
}

$book_title = $book['title'];
echo "<p><strong>Book:</strong> " . $book_title . "</p>";

// 5. Check for duplicate pending requests
$chk = $conn->prepare("SELECT user_id FROM requests WHERE user_id = ? AND book_id = ? AND status = 'pending'");
$chk->bind_param("ii", $user_id, $book_id);
$chk->execute();
$existing = $chk->get_result();

if ($existing->num_rows > 0) {
    echo "<p style='color: orange;'>⚠ Already have a pending request for this book</p>";
    exit;
}

// 6. Show requests table structure
echo "<h2>Requests Table Structure</h2>";
$struct = $conn->query("DESC requests");
if ($struct && $struct->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Field</th><th>Type</th></tr>";
    $cols = [];
    while ($row = $struct->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td></tr>";
        $cols[] = $row['Field'];
    }
    echo "</table>";
    echo "<p><strong>Columns:</strong> " . implode(", ", $cols) . "</p>";
} else {
    echo "<p style='color: red;'>✗ Could not get table structure</p>";
}

// 7. Try to insert
echo "<h2>Inserting Request...</h2>";
echo "<p>INSERT INTO requests (user_id, book_id, status) VALUES ($user_id, $book_id, 'pending')</p>";

$status = 'pending';
$ins = $conn->prepare("INSERT INTO requests (user_id, book_id, status) VALUES (?, ?, ?)");

if (!$ins) {
    echo "<p style='color: red;'>✗ Prepare failed: " . $conn->error . "</p>";
    exit;
}

$ins->bind_param("iis", $user_id, $book_id, $status);

if ($ins->execute()) {
    echo "<p style='color: green;'><strong>✓ Request inserted successfully!</strong></p>";
    
    // Verify it was inserted
    $verify = $conn->query("SELECT * FROM requests WHERE user_id = $user_id AND book_id = $book_id AND status = 'pending'");
    if ($verify->num_rows > 0) {
        echo "<p style='color: green;'><strong>✓ Verified in database!</strong></p>";
        $row = $verify->fetch_assoc();
        print_r($row);
    } else {
        echo "<p style='color: orange;'>⚠ Inserted but cannot verify in database</p>";
    }
} else {
    echo "<p style='color: red;'><strong>✗ Insert failed: " . $ins->error . "</strong></p>";
    echo "<p>Error Code: " . $conn->errno . "</p>";
}

// 8. Show all requests
echo "<h2>All Pending Requests</h2>";
$all = $conn->query("SELECT r.*, u.full_name, b.title FROM requests r LEFT JOIN users u ON r.user_id = u.user_id LEFT JOIN books b ON r.book_id = b.book_id WHERE r.status = 'pending'");
if ($all && $all->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>User</th><th>Book</th><th>Status</th></tr>";
    while ($row = $all->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . $row['title'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No pending requests</p>";
}

echo "<h2>Navigation</h2>";
echo "<a href='user_dashboard.php'>Back to Dashboard</a> | ";
echo "<a href='requests.php'>View Admin Requests</a>";
?>
