<?php
// Direct view of requests table
include 'config.php';

echo "<h1>Direct View of Requests Table</h1>";

echo "<h2>All Data in Requests Table</h2>";
$all = $conn->query("SELECT * FROM requests LIMIT 20");
if ($all && $all->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'>";
    
    // Print headers
    $first_row = $all->fetch_assoc();
    foreach ($first_row as $key => $val) {
        echo "<th>" . $key . "</th>";
    }
    echo "</tr>";
    
    // Reset result pointer
    $all = $conn->query("SELECT * FROM requests LIMIT 20");
    
    // Print rows
    while ($row = $all->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $val) {
            echo "<td>" . ($val === null ? "<em style='color:red;'>NULL</em>" : htmlspecialchars($val)) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No requests found</p>";
}

echo "<h2>Sample User IDs from Requests</h2>";
$sample = $conn->query("SELECT DISTINCT user_id FROM requests LIMIT 5");
echo "User IDs in requests table: ";
$user_ids = [];
while ($row = $sample->fetch_assoc()) {
    $user_ids[] = $row['user_id'];
    echo $row['user_id'] . ", ";
}
echo "<br>";

if (!empty($user_ids)) {
    echo "<h2>Check if These Users Exist</h2>";
    $uid_list = implode(",", $user_ids);
    $check = $conn->query("SELECT user_id, full_name, library_card_id FROM users WHERE user_id IN ($uid_list)");
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>User ID</th><th>Full Name</th><th>Card ID</th></tr>";
    
    if ($check->num_rows > 0) {
        while ($row = $check->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . $row['full_name'] . "</td>";
            echo "<td>" . $row['library_card_id'] . "</td>";
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='3' style='color: red;'><strong>✗ NONE OF THESE USERS EXIST IN THE USERS TABLE!</strong></td></tr>";
    }
    echo "</table>";
}

echo "<h2>All Users in Database</h2>";
$all_users = $conn->query("SELECT user_id, full_name, library_card_id, role FROM users");
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>Full Name</th><th>Card ID</th><th>Role</th></tr>";
if ($all_users->num_rows > 0) {
    while ($row = $all_users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . $row['library_card_id'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='4' style='color: red;'>NO USERS FOUND!</td></tr>";
}
echo "</table>";

echo "<h2>Test Manual JOIN</h2>";
$test = $conn->query("
    SELECT r.user_id, r.book_id, u.full_name, u.library_card_id, r.status
    FROM requests r
    LEFT JOIN users u ON r.user_id = u.user_id
    LIMIT 3
");
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>r.user_id</th><th>r.book_id</th><th>u.full_name</th><th>u.library_card_id</th><th>status</th></tr>";
while ($row = $test->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['user_id'] . "</td>";
    echo "<td>" . $row['book_id'] . "</td>";
    echo "<td>" . ($row['full_name'] ?? "NULL") . "</td>";
    echo "<td>" . ($row['library_card_id'] ?? "NULL") . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "</tr>";
}
echo "</table>";
?>
