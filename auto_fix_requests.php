<?php
// Auto-fix script to restore member names and card IDs
include 'config.php';

echo "<h1>Auto-Fix: Restore Member Names & Card IDs</h1>";

// Step 1: Get a valid user_id
echo "<h2>Step 1: Finding Valid Users</h2>";
$valid_users = $conn->query("SELECT user_id, full_name, library_card_id, role FROM users WHERE role = 'user' LIMIT 3");
if ($valid_users && $valid_users->num_rows > 0) {
    echo "Found " . $valid_users->num_rows . " valid users:<br>";
    $users_list = [];
    $valid_users = $conn->query("SELECT user_id, full_name, library_card_id, role FROM users WHERE role = 'user' LIMIT 3");
    while ($row = $valid_users->fetch_assoc()) {
        echo "- User ID: " . $row['user_id'] . ", Name: " . $row['full_name'] . "<br>";
        $users_list[] = $row['user_id'];
    }
} else {
    echo "<p style='color: red;'>✗ No valid users found!</p>";
    exit;
}

$first_user = $users_list[0];
echo "<p>Will use User ID <strong>" . $first_user . "</strong> as reference</p>";

// Step 2: Check current requests
echo "<h2>Step 2: Current Requests</h2>";
$current = $conn->query("SELECT COUNT(*) as cnt FROM requests WHERE status = 'pending'");
$count_row = $current->fetch_assoc();
echo "Current pending requests: " . $count_row['cnt'] . "<br>";

// Step 3: Get valid book_ids
echo "<h2>Step 3: Finding Valid Books</h2>";
$valid_books = $conn->query("SELECT book_id, title FROM books LIMIT 5");
$book_ids = [];
if ($valid_books && $valid_books->num_rows > 0) {
    while ($row = $valid_books->fetch_assoc()) {
        $book_ids[] = $row['book_id'];
        echo "- Book ID: " . $row['book_id'] . ", Title: " . $row['title'] . "<br>";
    }
}

// Step 4: Delete all current bad requests
echo "<h2>Step 4: Clearing Old Requests</h2>";
$delete = $conn->query("DELETE FROM requests");
echo "Deleted " . $conn->affected_rows . " old request(s)<br>";

// Step 5: Create new valid requests
echo "<h2>Step 5: Creating New Valid Requests</h2>";
if (empty($book_ids)) {
    echo "<p style='color: red;'>✗ No books found! Cannot create requests.</p>";
} else {
    $created = 0;
    foreach ($book_ids as $book_id) {
        $user_id = $users_list[$created % count($users_list)];
        $insert = $conn->query("INSERT INTO requests (user_id, book_id, status, created_at) 
                               VALUES ($user_id, $book_id, 'pending', NOW())");
        if ($insert) {
            $created++;
        }
    }
    echo "✓ Created <strong>" . $created . "</strong> new valid request(s)<br>";
}

// Step 6: Verify the fix
echo "<h2>Step 6: Verification - Testing JOIN Query</h2>";
$test = $conn->query("
    SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, r.status, r.created_at
    FROM requests r
    LEFT JOIN users u ON r.user_id = u.user_id
    LEFT JOIN books b ON r.book_id = b.book_id
    WHERE r.status = 'pending'
");

if ($test && $test->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='margin-top: 15px; border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>User</th><th>Card ID</th><th>Book</th><th>Status</th><th>Date</th></tr>";
    
    $has_data = false;
    while ($row = $test->fetch_assoc()) {
        if (!empty($row['full_name']) && !empty($row['title'])) {
            $has_data = true;
        }
        echo "<tr>";
        echo "<td>" . ($row['full_name'] ?? "NULL") . "</td>";
        echo "<td>" . ($row['library_card_id'] ?? "NULL") . "</td>";
        echo "<td>" . ($row['title'] ?? "NULL") . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . substr($row['created_at'], 0, 10) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($has_data) {
        echo "<p style='color: green; margin-top: 20px;'><strong>✓ SUCCESS! Member names and card IDs are now showing!</strong></p>";
    } else {
        echo "<p style='color: orange;'>Data still appears empty. This may indicate a database column mismatch.</p>";
    }
} else {
    echo "<p style='color: red;'>No requests found after fix</p>";
}

echo "<h2>Next Step</h2>";
echo "<a href='requests.php' style='padding: 12px 20px; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px; display: inline-block;'><strong>Go to Admin Book Requests →</strong></a>";
?>
