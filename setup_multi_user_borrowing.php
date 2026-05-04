<?php
/**
 * SETUP GUIDE: Multiple User Book Borrowing System
 * 
 * This guide walks you through setting up your library system to support
 * multiple users borrowing the same book simultaneously.
 */

session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multi-User Borrowing Setup Guide</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, sans-serif;
            background: #f5f7fa;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        .nav { background: white; padding: 20px 30px; margin-bottom: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .nav a { color: #3b82f6; text-decoration: none; font-weight: 500; margin-right: 30px; }
        .nav a:hover { text-decoration: underline; }
        
        .container { max-width: 900px; margin: 0 auto; }
        h1 { color: #1e293b; border-bottom: 3px solid #3b82f6; padding-bottom: 15px; }
        h2 { color: #0f172a; margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0; }
        h3 { color: #475569; margin-top: 25px; }
        
        .step-box {
            background: white;
            border-left: 4px solid #3b82f6;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .step-number {
            display: inline-block;
            background: #3b82f6;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            text-align: center;
            line-height: 32px;
            font-weight: bold;
            margin-right: 12px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid;
        }
        .alert-info { 
            background: #e0f2fe; 
            border-left-color: #0284c7;
            color: #164e63;
        }
        .alert-success { 
            background: #dcfce7; 
            border-left-color: #10b981;
            color: #166534;
        }
        .alert-warning { 
            background: #fef3c7; 
            border-left-color: #f59e0b;
            color: #92400e;
        }
        
        .code-block {
            background: #1e293b;
            color: #e2e8f0;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            margin: 10px 0;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }
        .feature-list li {
            padding: 10px 0;
            padding-left: 28px;
            position: relative;
        }
        .feature-list li:before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #10b981;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .button-group {
            display: flex;
            gap: 12px;
            margin: 25px 0;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
            font-size: 1rem;
        }
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59,130,246,0.4);
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }
        .btn-secondary:hover {
            background: #cbd5e1;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th {
            background: #f1f5f9;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        tr:hover { background: #f9fafb; }
    </style>
</head>
<body>

<div class="nav">
    <a href="admin_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</div>

<div class="container">
    <h1><i class="fas fa-book"></i> Multi-User Book Borrowing Setup Guide</h1>

    <div class="alert alert-info">
        <strong>📌 What This System Does</strong><br>
        Your library system now supports multiple users borrowing the same book simultaneously. 
        Each book can have multiple copies, and you can track how many are available to borrow.
    </div>

    <!-- ========== STEP 1: RUN MIGRATION ========== -->
    <div class="step-box">
        <h2><span class="step-number">1</span> Run Database Migration</h2>
        <p>The first step is to update your database structure to add copy tracking.</p>
        
        <div class="alert alert-warning">
            <strong>⚠️ Important:</strong> This modifies your database. Back up your database first!
        </div>

        <div class="button-group">
            <a href="migrate_book_copies.php" class="btn btn-primary">
                <i class="fas fa-database"></i> Run Migration
            </a>
        </div>

        <p><strong>What happens:</strong></p>
        <ul class="feature-list">
            <li>Adds <code>total_copies</code> column - total copies in your library</li>
            <li>Adds <code>available_copies</code> column - how many are available right now</li>
            <li>Existing books automatically initialized (status 'available' = 1 available)</li>
        </ul>
    </div>

    <!-- ========== STEP 2: ADD BOOKS WITH COPIES ========== -->
    <div class="step-box">
        <h2><span class="step-number">2</span> Add Books with Multiple Copies</h2>
        <p>When adding new books, specify how many copies your library has.</p>

        <p><strong>Example:</strong> "The Great Gatsby"</p>
        <table>
            <tr>
                <th>Field</th>
                <th>Value</th>
                <th>Meaning</th>
            </tr>
            <tr>
                <td>Title</td>
                <td>The Great Gatsby</td>
                <td>Book name</td>
            </tr>
            <tr>
                <td>Author</td>
                <td>F. Scott Fitzgerald</td>
                <td>Author name</td>
            </tr>
            <tr>
                <td>Number of Copies</td>
                <td>5</td>
                <td>You have 5 copies in the library</td>
            </tr>
        </table>

        <p><strong>After adding:</strong></p>
        <ul class="feature-list">
            <li>total_copies: 5</li>
            <li>available_copies: 5 (all available initially)</li>
        </ul>

        <div class="button-group">
            <a href="add_book.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Book
            </a>
        </div>
    </div>

    <!-- ========== STEP 3: MANAGE INVENTORY ========== -->
    <div class="step-box">
        <h2><span class="step-number">3</span> Check Inventory Status</h2>
        <p>View your book inventory with real-time copy availability.</p>

        <p><strong>The Copies Column Shows:</strong></p>
        <pre class="code-block">2 / 5    ← 2 out of 5 copies available (3 are borrowed)
5 / 5    ← All 5 copies available (none borrowed)
0 / 3    ← All 3 copies are borrowed (waiting list)</pre>

        <p>Colors indicate status:</p>
        <table>
            <tr>
                <th>Color</th>
                <th>Meaning</th>
            </tr>
            <tr>
                <td><span style="color: #10b981; font-weight: bold;">Green</span></td>
                <td>All copies available</td>
            </tr>
            <tr>
                <td><span style="color: #ea580c; font-weight: bold;">Orange</span></td>
                <td>Some copies available</td>
            </tr>
            <tr>
                <td><span style="color: #dc2626; font-weight: bold;">Red</span></td>
                <td>No copies available</td>
            </tr>
        </table>

        <div class="button-group">
            <a href="manage_books.php" class="btn btn-primary">
                <i class="fas fa-book-bookmark"></i> View Inventory
            </a>
        </div>
    </div>

    <!-- ========== STEP 4: BORROWING WORKFLOW ========== -->
    <div class="step-box">
        <h2><span class="step-number">4</span> How Borrowing Works</h2>

        <h3>📖 User Perspective</h3>
        <ol>
            <li>User searches for a book</li>
            <li>If available_copies > 0, they can borrow it</li>
            <li>Multiple users can borrow different copies simultaneously</li>
            <li>When they return it, available_copies increases</li>
        </ol>

        <h3>🎯 Admin Perspective</h3>
        <ol>
            <li>User requests to borrow a book</li>
            <li>Admin checks if copies are available</li>
            <li>Admin approves request → available_copies decreases by 1</li>
            <li>User gets the book, system tracks return date</li>
            <li>When user returns → available_copies increases by 1</li>
        </ol>

        <div class="alert alert-info">
            <strong>🔑 Key Points:</strong><br>
            • Each user can only borrow 1 copy at a time (not multiple copies of same book)<br>
            • Multiple different users CAN borrow different copies of the same book<br>
            • System prevents same user from borrowing same book twice
        </div>
    </div>

    <!-- ========== STEP 5: EDITING COPIES ========== -->
    <div class="step-box">
        <h2><span class="step-number">5</span> Edit Book Copies</h2>
        <p>When you get more copies or need to remove damaged ones, update the copy count.</p>

        <h3>Scenario Examples:</h3>
        <p><strong>➕ You buy 2 more copies:</strong></p>
        <div class="code-block">
Old: total_copies = 3, available_copies = 1
New: total_copies = 5, available_copies = 3
→ Added 2 copies to inventory
        </div>

        <p><strong>➖ You remove a damaged copy:</strong></p>
        <div class="code-block">
Old: total_copies = 3, available_copies = 2
New: total_copies = 2, available_copies = 1
→ Removed 1 damaged copy from system
        </div>

        <div class="alert alert-warning">
            <strong>⚠️ Important:</strong> available_copies cannot exceed total_copies. 
            The system will prevent this.
        </div>
    </div>

    <!-- ========== SCENARIO ========== -->
    <div class="step-box">
        <h2><i class="fas fa-scroll"></i> Real-World Example</h2>

        <h3>Scenario: "Harry Potter and the Philosopher's Stone"</h3>

        <table>
            <tr>
                <th>Action</th>
                <th>Total Copies</th>
                <th>Available</th>
                <th>Borrowed</th>
            </tr>
            <tr>
                <td>📚 You add the book with 4 copies</td>
                <td>4</td>
                <td>4</td>
                <td>0</td>
            </tr>
            <tr>
                <td>👤 User1 borrows Copy #1 (Admin Approves)</td>
                <td>4</td>
                <td>3</td>
                <td>1</td>
            </tr>
            <tr>
                <td>👤 User2 borrows Copy #2 (Admin Approves)</td>
                <td>4</td>
                <td>2</td>
                <td>2</td>
            </tr>
            <tr>
                <td>👤 User3 borrows Copy #3 (Admin Approves)</td>
                <td>4</td>
                <td>1</td>
                <td>3</td>
            </tr>
            <tr>
                <td>👤 User4 requests the last copy</td>
                <td>4</td>
                <td>1</td>
                <td>3</td>
            </tr>
            <tr>
                <td>✅ Admin approves User4</td>
                <td>4</td>
                <td>0</td>
                <td>4</td>
            </tr>
            <tr>
                <td>👤 User5 requests but NO copies left</td>
                <td>4</td>
                <td>0</td>
                <td>4 (on waiting list)</td>
            </tr>
            <tr>
                <td>📖 User1 returns Copy #1</td>
                <td>4</td>
                <td>1</td>
                <td>3</td>
            </tr>
            <tr>
                <td>✅ Admin approves User5 with returned copy</td>
                <td>4</td>
                <td>0</td>
                <td>4</td>
            </tr>
        </table>
    </div>

    <!-- ========== CHECKLIST ========== -->
    <div class="step-box">
        <h2><i class="fas fa-check-double"></i> Setup Checklist</h2>
        
        <div style="margin: 20px 0;">
            <label style="display: block; margin: 10px 0; cursor: pointer;">
                <input type="checkbox"> ✓ Backed up my database
            </label>
            <label style="display: block; margin: 10px 0; cursor: pointer;">
                <input type="checkbox"> ✓ Ran the database migration
            </label>
            <label style="display: block; margin: 10px 0; cursor: pointer;">
                <input type="checkbox"> ✓ Added first book with copy count
            </label>
            <label style="display: block; margin: 10px 0; cursor: pointer;">
                <input type="checkbox"> ✓ Tested viewing inventory with copy counts
            </label>
            <label style="display: block; margin: 10px 0; cursor: pointer;">
                <input type="checkbox"> ✓ Tested user borrowing workflow
            </label>
            <label style="display: block; margin: 10px 0; cursor: pointer;">
                <input type="checkbox"> ✓ Tested book return workflow
            </label>
        </div>

        <div class="alert alert-success">
            <strong>🎉 You're all set!</strong> Your library system now supports multiple users borrowing the same book.
        </div>
    </div>

    <!-- ========== TROUBLESHOOTING ========== -->
    <div class="step-box">
        <h2><i class="fas fa-wrench"></i> Troubleshooting</h2>

        <h3>❓ Migration failed - columns already exist</h3>
        <p>Your database migration has already been applied. You can proceed with adding books.</p>

        <h3>❓ User can't borrow when copies are available</h3>
        <p>Check that:</p>
        <ul class="feature-list">
            <li>available_copies > 0</li>
            <li>User doesn't already have an active borrow of this book</li>
            <li>User has a valid library card</li>
        </ul>

        <h3>❓ Available copies showing wrong number</h3>
        <p>This might happen if you manually modified the database. Try returning all books and re-approving them to recalculate.</p>

        <h3>❓ Need to update existing books with copy counts?</h3>
        <p>Edit each book and set the total_copies to your actual inventory count.</p>

        <div class="button-group">
            <a href="manage_books.php" class="btn btn-secondary">
                <i class="fas fa-book-bookmark"></i> Manage Books
            </a>
        </div>
    </div>

</div>

</body>
</html>
