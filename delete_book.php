<?php
session_start();
include 'config.php';

// 1. Security Check: ONLY Admins should be able to delete
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied: You do not have permission to delete books.");
}

// 2. Get the book_id to delete
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $book_id = (int)$_GET['id'];

    // 3. Delete the book from the 'books' table
    $stmt = $conn->prepare("DELETE FROM books WHERE book_id = ?");
    $stmt->bind_param("i", $book_id);

    if ($stmt->execute()) {
        // Redirect back to admin book list with success
        header("Location: admin_books.php?msg=deleted");
    } else {
        // Redirect with error
        header("Location: admin_books.php?msg=delete_error");
    }
} else {
    header("Location: admin_books.php");
}
exit();
?>