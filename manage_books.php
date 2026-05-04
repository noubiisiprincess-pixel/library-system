<?php
ob_start();
session_start();
include 'config.php';

// 1. Security Gatekeeper
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 2. Handle Deletion
if (isset($_GET['delete'])) {
    $book_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM books WHERE book_id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    header("Location: manage_books.php?status=deleted");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Inventory | Admin Suite</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --sidebar-bg: #111827;
            --accent: #4f46e5;
            --bg-main: #f8fafc;
            --white: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --danger: #ef4444;
            --success: #059669;
            --warning: #ea580c;
        }

        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-main); display: flex; color: var(--text-main); }

        /* --- Sidebar --- */
        .sidebar {
            width: 260px; background: var(--sidebar-bg); color: white;
            padding: 40px 24px; position: fixed; height: 100vh;
            display: flex; flex-direction: column; box-sizing: border-box;
        }
        .sidebar h2 { font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 50px; display: flex; align-items: center; gap: 10px; }
        
        .nav-link {
            text-decoration: none; color: #94a3b8; display: flex; align-items: center; gap: 12px; 
            padding: 14px 16px; border-radius: 12px; font-size: 0.9rem; margin-bottom: 8px; transition: 0.3s;
        }
        .nav-link:hover { color: #fff; background: rgba(255,255,255,0.05); }
        .nav-link.active { background: var(--accent); color: white; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3); }
        .nav-arrow { margin-left: auto; font-size: 0.7rem; opacity: 0.6; transition: 0.3s; }
        .nav-link:hover .nav-arrow, .nav-link.active .nav-arrow { opacity: 1; transform: translateX(3px); }

        /* --- Content Area --- */
        .main-content { flex: 1; padding: 50px; margin-left: 260px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .header-flex h1 { font-family: 'Playfair Display', serif; font-size: 2.2rem; margin: 0; }

        /* --- Table Styling --- */
        .data-card {
            background: var(--white); border-radius: 24px; padding: 35px;
            border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; border-bottom: 1px solid var(--border); letter-spacing: 1px; }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }

        /* --- UI Elements --- */
        .status-pill { padding: 6px 14px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
        .available { background: #ecfdf5; color: var(--success); }
        .borrowed { background: #fff7ed; color: var(--warning); }
        
        .isbn-text { font-family: 'Courier New', monospace; color: var(--text-muted); font-weight: 600; }
        .shelf-badge { font-size: 0.75rem; color: var(--accent); font-weight: 600; margin-top: 4px; display: block; }
        
        .action-btns { display: flex; gap: 15px; }
        .btn-edit, .btn-delete { transition: 0.2s; font-size: 1.1rem; cursor: pointer; text-decoration: none; border: none; background: none; color: var(--text-muted); }
        .btn-edit:hover { color: var(--accent); }
        .btn-delete:hover { color: var(--danger); }

        .btn-new {
            background: var(--sidebar-bg); color: white; padding: 12px 24px;
            border-radius: 12px; text-decoration: none; font-weight: 600;
            display: flex; align-items: center; gap: 8px; font-size: 0.85rem;
            transition: 0.3s;
        }
        .btn-new:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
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
                <i class="fas fa-book-bookmark"></i> Manage Books<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_users.php" class="nav-link">
                <i class="fas fa-user-group"></i> Manage Users<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="requests.php" class="nav-link">
                <i class="fas fa-envelope-open-text"></i> Borrow Requests<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="overdue_books.php" class="nav-link">
                <i class="fas fa-hourglass-half"></i> Overdue Books<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="manage_penalties.php" class="nav-link">
                <i class="fas fa-gavel"></i> Penalty Management<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="admin_report.php" class="nav-link">
                <i class="fas fa-file-alt"></i> Reports<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="settings.php" class="nav-link">
                <i class="fas fa-cog"></i> Settings<i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <a href="logout.php" class="nav-link" style="margin-top: auto; border-top: 1px solid #334155; padding-top: 20px;">
                <i class="fas fa-sign-out-alt"></i> Sign Out
            </a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="header-flex">
            <div>
                <h1>Library Inventory</h1>
                <p style="color: var(--text-muted); margin: 5px 0 0 0;">Track and organize your library assets.</p>
            </div>
            <a href="add_book.php" class="btn-new"><i class="fas fa-plus"></i> Add New Asset</a>
        </header>

        <section class="data-card">
            <div style="display:flex; justify-content:flex-end; margin-bottom:12px;">
                <input id="search-books" data-table-target="#books-table" type="search" placeholder="Search inventory..." style="padding:10px 12px; border:1px solid var(--border); border-radius:8px; width:260px;">
            </div>
            <table id="books-table">
                <thead>
                    <tr>
                        <th>Asset Details</th>
                        <th>Classification</th>
                        <th>ISBN & Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = $conn->query("SELECT * FROM books ORDER BY book_id DESC");
                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $status_val = strtolower($row['status']);
                            $status_class = ($status_val == 'available') ? 'available' : 'borrowed';
                            
                            echo "<tr>
                                    <td>
                                        <div style='font-weight:600; font-size: 1rem;'>".htmlspecialchars($row['title'])."</div>
                                        <div style='font-size:0.8rem; color:var(--text-muted)'>by ".htmlspecialchars($row['author'])."</div>
                                    </td>
                                    <td>".htmlspecialchars($row['category'])."</td>
                                    <td>
                                        <div class='isbn-text'>".htmlspecialchars($row['isbn'])."</div>
                                        <span class='shelf-badge'><i class='fas fa-location-dot'></i> Shelf: ".htmlspecialchars($row['shelf_location'])."</span>
                                    </td>
                                    <td><span class='status-pill $status_class'>".strtoupper($row['status'])."</span></td>
                                    <td>
                                        <div class='action-btns'>
                                            <a href='edit_book.php?id={$row['book_id']}' class='btn-edit' title='Edit Book'><i class='fas fa-pen-to-square'></i></a>
                                            <a href='manage_books.php?delete={$row['book_id']}' class='btn-delete' 
                                               onclick='return confirm(\"Permanently remove this book?\")' title='Delete Book'>
                                                <i class='fas fa-trash-can'></i>
                                            </a>
                                        </div>
                                    </td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align:center; padding:60px; color:var(--text-muted)'>Inventory is currently empty.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </section>
    </main>

        <script src="assets/table-search.js"></script>
    </body>
    </html>