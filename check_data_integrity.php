<?php
// Diagnostic script to find missing users and books
include 'config.php';

echo "<h1>Data Integrity Check - Requests Table</h1>";

echo "<h2>1. Users in Database</h2>";
$users = $conn->query("SELECT user_id, full_name, role FROM users ORDER BY user_id");
$user_ids = [];
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>Name</th><th>Role</th></tr>";
while ($row = $users->fetch_assoc()) {
    echo "<tr><td>" . $row['user_id'] . "</td><td>" . $row['full_name'] . "</td><td>" . $row['role'] . "</td></tr>";
    $user_ids[] = $row['user_id'];
}
echo "</table>";
echo "<p><strong>Total Users:</strong> " . count($user_ids) . "</p>";
echo "<p><strong>Valid User IDs:</strong> " . implode(", ", $user_ids) . "</p>";

echo "<h2>2. Books in Database</h2>";
$books = $conn->query("SELECT book_id, title FROM books ORDER BY book_id");
$book_ids = [];
echo "<p>";
while ($row = $books->fetch_assoc()) {
    $book_ids[] = $row['book_id'];
}
echo "<strong>Total Books:</strong> " . count($book_ids) . "<br>";
echo "<strong>Valid Book IDs:</strong> " . implode(", ", $book_ids) . "</p>";

echo "<h2>3. User IDs in Requests Table</h2>";
$req_users = $conn->query("SELECT DISTINCT user_id FROM requests ORDER BY user_id");
$missing_users = [];
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>Status</th></tr>";
while ($row = $req_users->fetch_assoc()) {
    $uid = $row['user_id'];
    if (!in_array($uid, $user_ids)) {
        echo "<tr style='background: #fee2e2;'><td><strong>" . $uid . "</strong></td><td style='color: red;'>✗ MISSING FROM USERS TABLE</td></tr>";
        $missing_users[] = $uid;
    } else {
        echo "<tr style='background: #dcfce7;'><td>" . $uid . "</td><td style='color: green;'>✓ Valid</td></tr>";
    }
}
echo "</table>";

echo "<h2>4. Book IDs in Requests Table</h2>";
$req_books = $conn->query("SELECT DISTINCT book_id FROM requests ORDER BY book_id");
$missing_books = [];
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>Book ID</th><th>Status</th></tr>";
while ($row = $req_books->fetch_assoc()) {
    $bid = $row['book_id'];
    if ($bid == 0 || !in_array($bid, $book_ids)) {
        echo "<tr style='background: #fee2e2;'><td><strong>" . $bid . "</strong></td><td style='color: red;'>✗ MISSING FROM BOOKS TABLE</td></tr>";
        $missing_books[] = $bid;
    } else {
        echo "<tr style='background: #dcfce7;'><td>" . $bid . "</td><td style='color: green;'>✓ Valid</td></tr>";
    }
}
echo "</table>";

echo "<h2>5. Requests with Invalid Data</h2>";
$all_reqs = $conn->query("SELECT r.*, u.full_name, b.title FROM requests r LEFT JOIN users u ON r.user_id = u.user_id LEFT JOIN books b ON r.book_id = b.book_id ORDER BY r.created_at DESC");
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>User Name</th><th>Book ID</th><th>Book Title</th><th>Status</th><th>Issue?</th></tr>";
while ($row = $all_reqs->fetch_assoc()) {
    $issue = "";
    if (empty($row['full_name'])) $issue .= "Missing User | ";
    if (empty($row['title'])) $issue .= "Missing Book";
    
    $bg = empty($issue) ? "#dcfce7" : "#fee2e2";
    
    echo "<tr style='background: $bg;'>";
    echo "<td>" . $row['user_id'] . "</td>";
    echo "<td>" . ($row['full_name'] ?? "<span style='color:red;'>EMPTY</span>") . "</td>";
    echo "<td>" . $row['book_id'] . "</td>";
    echo "<td>" . ($row['title'] ?? "<span style='color:red;'>EMPTY</span>") . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "<td>" . ($issue ? "<span style='color:red;'>$issue</span>" : "✓") . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>6. Solution</h2>";

if (!empty($missing_users)) {
    echo "<h3>Option A: Delete Requests with Invalid Users</h3>";
    echo "<p>Delete " . count($missing_users) . " request(s) that reference non-existent users:</p>";
    echo "<code>DELETE FROM requests WHERE user_id IN (" . implode(", ", $missing_users) . ");</code>";
}

if (!empty($missing_books)) {
    echo "<h3>Option B: Delete Requests with Invalid Books</h3>";
    echo "<p>Delete " . count($missing_books) . " request(s) that reference non-existent books:</p>";
    echo "<code>DELETE FROM requests WHERE book_id IN (" . implode(", ", $missing_books) . ");</code>";
}

if (empty($missing_users) && empty($missing_books)) {
    echo "<p style='color: green;'><strong>✓ All data is valid!</strong> The issue might be something else.</p>";
}

echo "<h2>Quick Links</h2>";
echo "<a href='requests.php' style='padding: 10px; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px;'>Back to Requests</a>";
?>
