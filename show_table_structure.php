<?php
// Show exact table structure
include 'config.php';

echo "<h1>Requests Table Structure</h1>";

// Get table structure
$struct = $conn->query("DESC requests");
echo "<h2>Columns in Requests Table:</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";

$columns = [];
while ($row = $struct->fetch_assoc()) {
    $columns[] = $row['Field'];
    echo "<tr>";
    echo "<td><strong>" . $row['Field'] . "</strong></td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . ($row['Key'] ?: "−") . "</td>";
    echo "<td>" . ($row['Default'] ?: "−") . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Sample Raw Data (First 3 rows)</h2>";
$raw = $conn->query("SELECT * FROM requests LIMIT 3");
echo "<pre>";
while ($row = $raw->fetch_assoc()) {
    print_r($row);
}
echo "</pre>";

echo "<h2>All Users in Database</h2>";
$users = $conn->query("SELECT user_id, full_name, library_card_id FROM users");
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>User ID</th><th>Full Name</th><th>Library Card</th></tr>";
while ($row = $users->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['user_id'] . "</td>";
    echo "<td>" . $row['full_name'] . "</td>";
    echo "<td>" . $row['library_card_id'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>All Books in Database</h2>";
$books = $conn->query("SELECT book_id, title FROM books");
echo "<table border='1' cellpadding='10'>";
echo "<tr style='background: #f0f0f0;'><th>Book ID</th><th>Title</th></tr>";
while ($row = $books->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['book_id'] . "</td>";
    echo "<td>" . $row['title'] . "</td>";
    echo "</tr>";
}
echo "</table>";
?>
