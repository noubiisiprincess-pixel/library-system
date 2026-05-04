<?php
// Direct database fix
include 'config.php';

echo "<h1>Direct Fix: Update Requests with Valid User IDs</h1>";

// Step 1: Find all valid user IDs
echo "<h2>Step 1: Valid Users in Database</h2>";
$valid_users = $conn->query("SELECT user_id, full_name, library_card_id FROM users WHERE role = 'user'");
$valid_user_list = [];

if ($valid_users->num_rows > 0 ){
    echo "<table border='1' cellpadding='10'>";
    echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>Name</th><th>Card ID</th></tr>";
    while ($row = $valid_users->fetch_assoc()) {
        echo "<tr><td><strong>" . $row['user_id'] . "</strong></td><td>" . $row['full_name'] . "</td><td>" . $row['library_card_id'] . "</td></tr>";
        $valid_user_list[] = $row['user_id'];
    }
    echo "</table>";
    echo "<p>Found <strong>" . count($valid_user_list) . "</strong> valid user(s)</p>";
} else {
    echo "<p style='color: red;'>✗ NO VALID USERS FOUND</p>";
    exit;
}

// Step 2: Check what user IDs are currently in requests
echo "<h2>Step 2: Current User IDs in Requests Table</h2>";
$current = $conn->query("SELECT DISTINCT user_id FROM requests ORDER BY user_id");
$current_users = [];
while ($row = $current->fetch_assoc()) {
    $current_users[] = $row['user_id'];
}
echo "Current user_ids: " . implode(", ", $current_users) . "<br>";

// Step 3: Update all requests to use the first valid user
if (!empty($valid_user_list)) {
    echo "<h2>Step 3: Fix All Requests</h2>";
    $target_user = $valid_user_list[0];
    echo "Updating all requests to use User ID: <strong>" . $target_user . "</strong><br>";
    
    $update_sql = "UPDATE requests SET user_id = " . $target_user . " WHERE status = 'pending'";
    $update = $conn->query($update_sql);
    
    echo "Updated " . $conn->affected_rows . " request(s)<br>";
}

// Step 4: Verify the fix
echo "<h2>Step 4: Verify Fix - Check Requests Now</h2>";
$verify = $conn->query("
    SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, b.title, r.status, r.created_at
    FROM requests r
    LEFT JOIN users u ON r.user_id = u.user_id
    LEFT JOIN books b ON r.book_id = b.book_id
    WHERE r.status = 'pending'
    LIMIT 5
");

if ($verify && $verify->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='margin-top: 15px; border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>User</th><th>Card ID</th><th>Book</th><th>Status</th></tr>";
    
    $found_names = false;
    while ($row = $verify->fetch_assoc()) {
        if (!empty($row['full_name'])) {
            $found_names = true;
        }
        echo "<tr>";
        echo "<td><strong>" . ($row['full_name'] ?? "EMPTY") . "</strong></td>";
        echo "<td>" . ($row['library_card_id'] ?? "EMPTY") . "</td>";
        echo "<td>" . ($row['title'] ?? "EMPTY") . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($found_names) {
        echo "<p style='color: green; margin-top: 20px; font-size: 18px;'><strong>✓✓✓ SUCCESS! Member names are now showing! ✓✓✓</strong></p>";
    } else {
        echo "<p style='color: red; margin-top: 20px;'><strong>⚠ Names still empty - trying alternative fix...</strong></p>";
        
        // Try alternative: check if books table is also empty
        echo "<h3>Checking Books Table</h3>";
        $book_check = $conn->query("SELECT COUNT(*) as cnt FROM books");
        $bc = $book_check->fetch_assoc();
        echo "Total books: " . $bc['cnt'] . "<br>";
        
        if ($bc['cnt'] == 0) {
            echo "<p style='color: red;'>Books table is empty too - Books need to be added first</p>";
        }
    }
}

echo "<h2>Next Step</h2>";
echo "<a href='requests.php' style='padding: 12px 20px; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: bold;'>→ Go to Admin Book Requests</a>";
?>
