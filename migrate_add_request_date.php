<?php
// One-time migration: add `request_date` DATETIME column to `requests` table if missing.
// Run this file once via browser or CLI. Make a DB backup first.

include 'config.php';

// Use plain-text output for CLI/browser
header('Content-Type: text/plain; charset=utf-8');

echo "Checking for 'request_date' column in table 'requests'...\n";

$table = 'requests';
$schemaCheckSql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = 'request_date'";

if ($stmt = $conn->prepare($schemaCheckSql)) {
    $stmt->bind_param('ss', $dbname, $table);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        echo "Column 'request_date' already exists. Nothing to do.\n";
        exit;
    }
    $stmt->close();
} else {
    echo "Failed to prepare schema check: " . $conn->error . "\n";
    exit;
}

$alterSql = "ALTER TABLE requests ADD COLUMN request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP";

if ($conn->query($alterSql) === TRUE) {
    echo "SUCCESS: 'request_date' column added to 'requests'.\n";
} else {
    echo "ERROR adding column: " . $conn->error . "\n";
}

echo "Done. Please remove or rename this file after running.\n";

?>
