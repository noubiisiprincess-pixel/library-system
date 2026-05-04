<?php
// One-time migration: add `profile_picture` column to `users` table if missing.
// Run this file once via browser: http://localhost/library_system/migrate_add_profile_picture.php

include 'config.php';

header('Content-Type: text/plain; charset=utf-8');

echo "Checking for 'profile_picture' column in table 'users'...\n";

$table = 'users';
$schemaCheckSql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = 'profile_picture'";

if ($stmt = $conn->prepare($schemaCheckSql)) {
    $stmt->bind_param('ss', $dbname, $table);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        echo "✓ Column 'profile_picture' already exists. Nothing to do.\n";
        $stmt->close();
        exit;
    }
    $stmt->close();
} else {
    echo "× Failed to prepare schema check: " . $conn->error . "\n";
    exit;
}

$alterSql = "ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL DEFAULT NULL";

if ($conn->query($alterSql) === TRUE) {
    echo "✓ SUCCESS: 'profile_picture' column added to 'users' table.\n";
} else {
    echo "× ERROR adding column: " . $conn->error . "\n";
    exit;
}

// Create profile_pictures directory if it doesn't exist
$dir = __DIR__ . '/profile_pictures';
if (!is_dir($dir)) {
    if (mkdir($dir, 0777, true)) {
        echo "✓ Created /profile_pictures directory.\n";
    } else {
        echo "× Could not create /profile_pictures directory. Please create it manually.\n";
    }
}

echo "\n✓ Done. Please remove or rename this file after running.\n";

?>
