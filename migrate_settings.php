<?php
// Migration Script - Create settings table
include 'config.php';

header('Content-Type: text/plain; charset=utf-8');
echo "<h1>Database Migration - Settings Table</h1>";

// Check if settings table already exists
$check = $conn->query("SHOW TABLES LIKE 'settings'");

if ($check && $check->num_rows > 0) {
    echo "<p style='color: blue;'>✓ Settings table already exists. Nothing to do.</p>";
} else {
    echo "<p>Creating settings table...</p>";
    
    $sql = "CREATE TABLE settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value TEXT NOT NULL
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color: green;'><strong>✓ Settings table created successfully!</strong></p>";
        
        // Insert default values
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('library_name', 'Open Library System') ON DUPLICATE KEY UPDATE setting_value=setting_value");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('fine_rate_per_day', '500') ON DUPLICATE KEY UPDATE setting_value=setting_value");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('borrow_duration', '14') ON DUPLICATE KEY UPDATE setting_value=setting_value");
        
        echo "<p>✓ Default settings inserted.</p>";
    } else {
        echo "<p style='color: red;'><strong>✗ Error creating table: " . $conn->error . "</strong></p>";
    }
}
?>