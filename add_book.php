<?php
ob_start();
session_start();
include 'config.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";

// 2. Handle the Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Use prepared statements to prevent SQL injection
    $title = $_POST['title'];
    $author = $_POST['author'];
    $category = $_POST['category'];
    $isbn = $_POST['isbn'];
    $location = $_POST['location'];
    
    // Check if ISBN already exists
    $check_stmt = $conn->prepare("SELECT book_id FROM books WHERE isbn = ?");
    $check_stmt->bind_param("s", $isbn);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result && $check_result->num_rows > 0) {
        $message = "<div class='alert error'>Error: A book with ISBN <strong>" . htmlspecialchars($isbn) . "</strong> already exists in the inventory.</div>";
    } else {
        // Handle Image Upload
        $cover_image_filename = null; // Use NULL for the database
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] == 0) {
            $target_dir = "uploads/covers/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $filename = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", basename($_FILES["cover"]["name"]));
            if (move_uploaded_file($_FILES["cover"]["tmp_name"], $target_dir . $filename)) {
                $cover_image_filename = $filename;
            }
        }

        // Default status for new books is 'available'
        $status = 'available';
        $sql = "INSERT INTO books (title, author, category, isbn, shelf_location, status, cover_image) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($sql);
        $insert_stmt->bind_param("sssssss", $title, $author, $category, $isbn, $location, $status, $cover_image_filename);

        if ($insert_stmt->execute()) {
            $message = "<div class='alert success'>✓ Asset successfully cataloged! <a href='manage_books.php'>View Inventory</a></div>";
        } else {
            $message = "<div class='alert error'>System Error: " . $insert_stmt->error . "</div>";
        }
        $insert_stmt->close();
    }
    $check_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New Asset | Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-bg: #111827; --accent: #4f46e5; --bg: #f8fafc; --white: #fff; --border: #e2e8f0; --text: #1e293b; --muted: #64748b; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg); display: flex; }

        .sidebar { width: 260px; background: var(--sidebar-bg); color: white; padding: 40px 24px; position: fixed; height: 100vh; box-sizing: border-box; }
        .sidebar h2 { font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 50px; display: flex; align-items: center; gap: 10px; }
        .nav-link { text-decoration: none; color: #94a3b8; display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; font-size: 0.9rem; margin-bottom: 8px; transition: 0.3s; }
        .nav-link.active { background: var(--accent); color: white; }
        .nav-arrow { margin-left: auto; font-size: 0.7rem; opacity: 0.6; transition: 0.3s; }
        .nav-link:hover .nav-arrow, .nav-link.active .nav-arrow { opacity: 1; transform: translateX(3px); }

        .main-content { flex: 1; padding: 50px; margin-left: 260px; display: flex; justify-content: center; }
        
        .form-card { width: 100%; max-width: 600px; background: var(--white); padding: 40px; border-radius: 24px; border: 1px solid var(--border); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); }
        .form-header { text-align: center; margin-bottom: 30px; }
        .form-header h1 { font-family: 'Playfair Display', serif; font-size: 1.8rem; margin: 0; }

        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 0.75rem; font-weight: 700; color: var(--muted); text-transform: uppercase; margin-bottom: 8px; letter-spacing: 0.5px; }
        input, select { width: 100%; padding: 12px 16px; border-radius: 10px; border: 1px solid var(--border); font-family: inherit; font-size: 0.95rem; box-sizing: border-box; }
        input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1); }

        .btn-submit { width: 100%; background: var(--sidebar-bg); color: white; padding: 14px; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; transition: 0.2s; margin-top: 10px; }
        .btn-submit:hover { background: #000; transform: translateY(-1px); }

        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; text-align: center; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .error { background: #fee2e2; color: #991b1b; }
        .alert a { color: inherit; font-weight: 700; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2><i class="fas fa-shield-halved"></i> Admin</h2>
        <nav>
            <a href="admin_dashboard.php" class="nav-link">
                <i class="fas fa-chart-pie"></i> Dashboard Overview<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_books.php" class="nav-link active">
                <i class="fas fa-book-bookmark"></i> Inventory<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_users.php" class="nav-link">
                <i class="fas fa-user-group"></i> Members<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="requests.php" class="nav-link">
                <i class="fas fa-envelope-open-text"></i> Requests<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="form-card">
            <div class="form-header">
                <h1>Add New Book</h1>
                <p style="color: var(--muted);">Register a new asset into the collection.</p>
            </div>

            <?php echo $message; ?>

            <form action="add_book.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Book Title</label>
                    <input type="text" name="title" placeholder="e.g. The Great Gatsby" required>
                </div>

                <div class="form-group">
                    <label>ISBN Number</label>
                    <input type="text" name="isbn" placeholder="13-digit code" required>
                </div>

                <div class="form-group">
                    <label>Shelf Location</label>
                    <input type="text" name="location" placeholder="e.g. A-101" required>
                </div>

                <div class="form-group">
                    <label>Author Name</label>
                    <input type="text" name="author" placeholder="Full name of the author" required>
                </div>

                <div class="form-group">
                    <label>Book Cover Image</label>
                    <input type="file" name="cover" accept="image/*">
                </div>

                <div class="form-group">
                    <label>Classification</label>
                    <select name="category">
                        <option value="Fiction">Fiction</option>
                        <option value="Technology">Technology</option>
                        <option value="Science">Science</option>
                        <option value="History">History</option>
                        <option value="Philosophy">Philosophy</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Add to manage book</button>
            </form>
        </div>
    </main>

</body>
</html>