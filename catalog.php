<?php
// Public catalog page showing available books. Clicking a book redirects to registration.
session_start();
include 'config.php';

// search term for catalog filter
$search_term = '';
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search_term = $_GET['search'];
}

// Query books, optionally filtering by search term
$sql = "SELECT book_id, title, author, category, status, cover_image FROM books";

$params = [];
$types = "";

if ($search_term !== '') {
    $search_query = '%' . $search_term . '%';
    $sql .= " WHERE (title LIKE ? OR author LIKE ? OR category LIKE ?)";
    $params = [$search_query, $search_query, $search_query];
    $types = "sss";
}

$sql .= " ORDER BY title ASC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error . ". Please run the database migration scripts.");
}
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Catalog | Open Library</title>
    <link rel="stylesheet" href="assets/site-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: system-ui, sans-serif; background: var(--bg-light); margin:0; color:var(--text-gray); }
        .container { max-width:1100px; margin:40px auto; padding: 0 20px; }
        nav { display:flex; justify-content:space-between; align-items:center; padding:20px 0; }
        .logo { font-weight:700; color:var(--primary); text-decoration:none; }
        .grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap:18px; margin-top:20px; }
        .card { background: white; border-radius: 12px; padding:14px; box-shadow: 0 6px 18px rgba(2,6,23,0.06); cursor:pointer; display:flex; flex-direction:column; gap:8px; text-decoration:none; color:inherit; }
        .card:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(2,6,23,0.1); }
        .cover { height:160px; border-radius:8px; overflow:hidden; background:#f3f4f6; display:flex; align-items:center; justify-content:center; }
        .cover img{ width:100%; height:100%; object-fit:cover; }
        .title { font-weight:700; color:var(--dark); }
        .meta { font-size:0.9rem; color:var(--text-gray); }
        .availability { font-size: 0.8rem; font-weight: 700; padding: 4px 10px; border-radius: 20px; margin-top: auto; text-align: center; }
        .available { background: #ecfdf5; color: #059669; }
        .unavailable { background: #fef2f2; color: #dc2626; }
        .empty { text-align:center; padding:60px 20px; background:white; border-radius:12px; }
    </style>
</head>
<body>
    <div class="container">
        <nav>
            <a class="logo" href="index.php"><i class="fas fa-book-reader"></i> OpenLibrary</a>
            <div>
                <?php if ($is_logged_in): ?>
                    <a href="user_dashboard.php" style="margin-right:12px; text-decoration:none; color:var(--dark);">Dashboard</a>
                    <a href="logout.php" class="btn" style="background:transparent; color:#ef4444; padding:6px 12px; border-radius:8px; border:2px solid #ef4444;">Logout</a>
                <?php else: ?>
                    <a href="login.php" style="margin-right:12px; text-decoration:none; color:var(--dark);">Sign In</a>
                    <a href="register.php" class="btn" style="background:transparent; color:var(--primary); padding:6px 12px; border-radius:8px; border:2px solid var(--primary);">Join</a>
                <?php endif; ?>
            </div>
        </nav>

        <h1 style="margin-top:8px;">Browse Catalog</h1>
        <p style="color:var(--text-gray); margin-top:6px;">Explore books available now. Click any book to register and request access.</p>
        
        <!-- Search Form -->
        <form method="GET" style="margin: 25px 0; display:flex; gap:10px;">
            <input type="search" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search by title, author, or category..." style="flex:1; padding:12px; border:1px solid #e2e8f0; border-radius:8px;">
            <button type="submit" style="background:var(--primary); color:white; border:none; padding:0 25px; border-radius:8px; cursor:pointer; font-weight:600;">Search</button>
        </form>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="grid">
                <?php while($row = $result->fetch_assoc()):
                    $bookId = (int)$row['book_id'];
                    
                    $coverUrl = 'assets/default_cover.png';
                    if (!empty($row['cover_image']) && file_exists('uploads/covers/' . $row['cover_image'])) {
                        $coverUrl = 'uploads/covers/' . $row['cover_image'];
                    }

                    $is_available = $row['status'] === 'available';
                    
                    // Link to borrow if logged in, otherwise register
                    $link = $is_logged_in ? "borrow_book.php?book_id=" . $bookId : "register.php?book_id=" . $bookId;
                ?>
                <a class="card" href="<?php echo $link; ?>">
                    <div class="cover"><img src="<?php echo $coverUrl; ?>" alt="<?php echo htmlspecialchars($row['title']); ?>" onerror="this.src='assets/default_cover.png';"></div>
                    <div class="title"><?php echo htmlspecialchars($row['title']); ?></div>
                    <div class="meta">by <?php echo htmlspecialchars($row['author'] ?? 'Unknown'); ?></div>
                    <div class="meta">Category: <?php echo htmlspecialchars($row['category'] ?? 'General'); ?></div>
                    <?php if ($is_available): ?>
                        <div class="availability available"><i class="fas fa-check-circle"></i> Available</div>
                    <?php else: ?>
                        <div class="availability unavailable"><i class="fas fa-times-circle"></i> Not Available</div>
                    <?php endif; ?>
                </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty">
                <h3>No books are currently available.</h3>
                <p style="color:var(--text-gray);">Please check back later or <a href="register.php">join the library</a> to get notified.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
