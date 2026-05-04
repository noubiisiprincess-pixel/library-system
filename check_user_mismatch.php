<?php
include 'config.php';

echo "<h1>USER ID MISMATCH INVESTIGATION</h1>";

echo "<h2>User IDs in Requests Table</h2>";
$req_users = $conn->query("SELECT DISTINCT user_id FROM requests ORDER BY user_id");
$req_user_ids = [];
while ($row = $req_users->fetch_assoc()) {
    $req_user_ids[] = $row['user_id'];
}
echo "User IDs: " . implode(", ", $req_user_ids) . "<br>";
echo "Count: " . count($req_user_ids);

echo "<h2>User IDs in Users Table</h2>";
$db_users = $conn->query("SELECT user_id FROM users ORDER BY user_id");
$db_user_ids = [];
while ($row = $db_users->fetch_assoc()) {
    $db_user_ids[] = $row['user_id'];
}
echo "User IDs: " . implode(", ", $db_user_ids) . "<br>";
echo "Count: " . count($db_user_ids);

echo "<h2>Comparison</h2>";
echo "User IDs in Requests: " . json_encode($req_user_ids) . "<br>";
echo "User IDs in Users: " . json_encode($db_user_ids) . "<br>";

$missing = array_diff($req_user_ids, $db_user_ids);
$extra = array_diff($db_user_ids, $req_user_ids);

echo "<h3>Missing (in requests but not in users):</h3>";
if (!empty($missing)) {
    echo implode(", ", $missing);
} else {
    echo "None";
}

echo "<h3>Extra (in users but not in requests):</h3>";
if (!empty($extra)) {
    echo implode(", ", $extra);
} else {
    echo "None";
}

echo "<h2>Sample Request Data</h2>";
$sample = $conn->query("SELECT * FROM requests LIMIT 1");
if ($row = $sample->fetch_assoc()) {
    echo "<pre>";
    print_r($row);
    echo "</pre>";
}

echo "<h2>Check if Books Exist</h2>";
$books = $conn->query("SELECT DISTINCT book_id FROM requests ORDER BY book_id");
$req_book_ids = [];
while ($row = $books->fetch_assoc()) {
    $req_book_ids[] = $row['book_id'];
}
echo "Book IDs in requests: " . implode(", ", $req_book_ids) . "<br>";

$db_books = $conn->query("SELECT book_id FROM books");
$db_book_ids = [];
while ($row = $db_books->fetch_assoc()) {
    $db_book_ids[] = $row['book_id'];
}
echo "Book IDs in database: " . implode(", ", array_slice($db_book_ids, 0, 10)) . "...<br>";

$book_missing = array_diff($req_book_ids, $db_book_ids);
if (!empty($book_missing)) {
    echo "<p style='color: red;'><strong>Missing books:</strong> " . implode(", ", $book_missing) . "</p>";
}
?>
