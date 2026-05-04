<?php
// One-time migration: add `cover_image` column to `books` table if missing.
// Run this file once via browser.

include 'config.php';

header('Content-Type: text/plain; charset=utf-8');

echo "Checking for 'cover_image' column in table 'books'...\n";

$table = 'books';
$schemaCheckSql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = 'cover_image'";

if ($stmt = $conn->prepare($schemaCheckSql)) {
    $stmt->bind_param('ss', $dbname, $table);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        echo "✓ Column 'cover_image' already exists. Nothing to do.\n";
        $stmt->close();
        exit;
    }
    $stmt->close();
} else {
    echo "× Failed to prepare schema check: " . $conn->error . "\n";
    exit;
}

// Add the column after 'shelf_location' for better organization
$alterSql = "ALTER TABLE books ADD COLUMN cover_image VARCHAR(255) NULL DEFAULT NULL AFTER shelf_location";

if ($conn->query($alterSql) === TRUE) {
    echo "✓ SUCCESS: 'cover_image' column added to 'books' table.\n";
} else {
    echo "× ERROR adding column: " . $conn->error . "\n";
    exit;
}

// Create book_covers directory if it doesn't exist
$dir = __DIR__ . '/book_covers';
if (!is_dir($dir)) {
    if (mkdir($dir, 0777, true)) {
        echo "✓ Created /book_covers directory.\n";
    } else {
        echo "× Could not create /book_covers directory. Please create it manually.\n";
    }
}

echo "\n✓ Done. You can now use book covers in the system. Please remove or rename this file after running.\n";

?>