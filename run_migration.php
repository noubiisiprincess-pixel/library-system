<?php
include 'config.php';

try {
    // Check if available_copies already exists
    $check = $conn->query("SHOW COLUMNS FROM books LIKE 'available_copies'");
    
    if ($check && $check->num_rows > 0) {
        echo "Migration already applied - columns already exist!";
        exit;
    }
    
    // Add total_copies column
    if (!$conn->query('ALTER TABLE books ADD COLUMN total_copies INT NOT NULL DEFAULT 1 AFTER status')) {
        throw new Exception("Failed to add total_copies: " . $conn->error);
    }
    
    // Add available_copies column
    if (!$conn->query('ALTER TABLE books ADD COLUMN available_copies INT NOT NULL DEFAULT 1 AFTER total_copies')) {
        throw new Exception("Failed to add available_copies: " . $conn->error);
    }
    
    // Update existing books
    if (!$conn->query('UPDATE books SET available_copies = CASE WHEN status = "available" THEN 1 ELSE 0 END')) {
        throw new Exception("Failed to update books: " . $conn->error);
    }
    
    echo "✓ Migration completed! Columns added to books table.";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage();
}

$conn->close();
?>
