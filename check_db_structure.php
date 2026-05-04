<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "library_system";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check transactions table structure
echo "=== TRANSACTIONS TABLE STRUCTURE ===\n";
$result = $conn->query("DESCRIBE transactions");
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Key'] . "\n";
}

echo "\n=== ALL TABLES IN DATABASE ===\n";
$result = $conn->query("SHOW TABLES");
while($row = $result->fetch_row()) {
    echo $row[0] . "\n";
}

$conn->close();
?>
