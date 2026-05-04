<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

ob_start();
session_start();
include 'config.php';

// 1. Security Gatekeeper
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 2. Handle User Deletion
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    // Prevent admin from deleting themselves
    if ($delete_id != $_SESSION['user_id']) {
        $delete_stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $delete_stmt->bind_param('i', $delete_id);
        $delete_stmt->execute();
        $delete_stmt->close();
        header("Location: manage_users.php?status=deleted");
        exit();
    }
}

// 3. Handle Search Query
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Members | Library Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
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

        /* Sidebar */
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
        .nav-link:hover { color: white; background: rgba(255,255,255,0.05); }
        .nav-link.active { background: var(--accent); color: white; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3); }
        .nav-arrow { margin-left: auto; font-size: 0.7rem; opacity: 0.6; transition: 0.3s; }
        .nav-link:hover .nav-arrow, .nav-link.active .nav-arrow { opacity: 1; transform: translateX(3px); }

        /* Main Content */
        .main-content { flex: 1; padding: 50px; margin-left: 260px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .header-flex h1 { font-family: 'Playfair Display', serif; font-size: 2.2rem; margin: 0; }
        
        .search-wrapper { 
            background: var(--white); padding: 20px; border-radius: 12px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 30px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .search-form { display: flex; gap: 10px; flex: 1; }
        .search-input { flex: 1; max-width: 400px; padding: 12px; border: 1px solid var(--border); border-radius: 8px; outline: none; }
        .search-input:focus { border-color: var(--accent); }
        .btn-search { background: var(--sidebar-bg); color: white; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer; font-weight: 600; }

        /* Table Styling */
        .table-card { background: var(--white); border-radius: 24px; padding: 35px; border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; border-bottom: 1px solid var(--border); letter-spacing: 1px; }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        
        /* Status Badges */
        .badge { padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 700; }
        .badge-admin { background: #fee2e2; color: #991b1b; }
        .badge-user { background: #dcfce7; color: #166534; }
        .no-id { color: var(--danger); font-style: italic; font-size: 0.8rem; }

        .btn-edit { 
            background: #eef2ff; color: var(--accent); padding: 6px 12px; border-radius: 6px; 
            text-decoration: none; font-weight: 600; font-size: 0.85rem; border: 1px solid #dbeafe;
        }
        .btn-edit:hover { background: var(--accent); color: white; }
        .btn-del { color: var(--text-muted); text-decoration: none; margin-left: 10px; font-size: 1.1rem; }
        .btn-del:hover { color: var(--danger); }
    </style>
</head>
<body>

<aside class="sidebar">
    <h2><i class="fas fa-shield-halved"></i> Admin</h2>
    <nav>
        <a href="admin_dashboard.php" class="nav-link">
            <i class="fas fa-chart-pie"></i> Dashboard Overview<i class="fas fa-chevron-right nav-arrow"></i>
        </a>
        <a href="manage_books.php" class="nav-link">
            <i class="fas fa-book-bookmark"></i> Manage Books<i class="fas fa-chevron-right nav-arrow"></i>
        </a>
        <a href="manage_users.php" class="nav-link active">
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
            <h1>Member Directory</h1>
            <p style="color: var(--text-muted); margin: 5px 0 0 0;">Assign Library IDs to activate member accounts.</p>
        </div>
    </header>

    <div class="search-wrapper">
        <form class="search-form" method="GET">
            <input type="text" name="search" class="search-input" placeholder="Search name or email..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn-search">Search</button>
            <?php if($search != ""): ?>
                <a href="manage_users.php" style="margin-left:10px; color:#64748b; text-decoration:none;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Library ID Status</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Fetch users
                $sql = "SELECT user_id, full_name, email, library_card_id, role FROM users";
                if ($search != "") {
                    $sql .= " WHERE full_name LIKE '%$search%' OR email LIKE '%$search%'";
                }
                $sql .= " ORDER BY (library_card_id IS NULL OR library_card_id = '') DESC, full_name ASC";
                
                $result = $conn->query($sql);

                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $uid = $row['user_id'];
                        $lib_id = $row['library_card_id'];
                        $role = $row['role'] ?? 'user';
                        
                        echo "<tr>";
                        echo "<td><strong>" . htmlspecialchars($row['full_name']) . "</strong></td>";
                        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                        
                        // Show ID or 'Needs ID' warning
                        echo "<td>";
                        if (empty($lib_id)) {
                            echo "<span class=" . "no-id" . "><i class=" . "fas fa-exclamation-triangle" . "></i> Needs ID (Inactive)</span>";
                        } else {
                            echo "<code style='color:var(--accent); font-weight:bold;'>" . htmlspecialchars($lib_id) . "</code>";
                        }
                        echo "</td>";

                        echo "<td><span class='badge " . ($role == 'admin' ? 'badge-admin' : 'badge-user') . "'>" . strtoupper($role) . "</span></td>";
                        
                        echo "<td>
                                <a href=\"edit_user.php?id=" . $uid . "\" class=\"btn-edit\"><i class=\"fas fa-id-card\"></i> Assign ID</a>
                                " . ($uid != $_SESSION['user_id'] ? "<a href=\"manage_users.php?delete=" . $uid . "\" class=\"btn-del\" onclick=\"return confirm('Permanently delete user?')\" title='Delete User'><i class=\"fas fa-trash-can\"></i></a>" : "") . "
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' style='text-align:center; padding:40px;'>No members found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>