<?php
/**
 * Quick Reference: Multi-User Book Borrowing
 * Print this page or keep it handy for daily operations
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
    <title>Quick Reference - Multi-User Borrowing</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, sans-serif;
            background: #f5f7fa;
            color: #333;
            padding: 20px;
            line-height: 1.6;
        }
        
        .container { max-width: 1200px; margin: 0 auto; }
        
        header {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        header h1 { color: #1e293b; font-size: 1.8rem; }
        .print-btn {
            padding: 10px 20px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }
        .print-btn:hover { background: #2563eb; }
        
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 30px; }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid #3b82f6;
        }
        
        .card h2 {
            font-size: 1.1rem;
            color: #1e293b;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card ul { list-style: none; padding: 0; }
        .card li {
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.9rem;
        }
        .card li:last-child { border-bottom: none; }
        
        .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            margin: 0 4px;
        }
        .status-green { background: #ecfdf5; color: #10b981; }
        .status-orange { background: #fff7ed; color: #ea580c; }
        .status-red { background: #fee2e2; color: #dc2626; }
        
        .code {
            background: #1e293b;
            color: #e2e8f0;
            padding: 8px 12px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.85rem;
        }
        
        .workflow {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .workflow h2 {
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.3rem;
        }
        
        .step {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        .step:last-child { border-bottom: none; }
        
        .step-num {
            background: #3b82f6;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .step-content h3 {
            color: #1e293b;
            margin-bottom: 5px;
            font-size: 1rem;
        }
        .step-content p { color: #64748b; font-size: 0.9rem; }
        
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid;
            font-size: 0.9rem;
        }
        .alert-info { 
            background: #e0f2fe; 
            border-left-color: #0284c7;
            color: #164e63;
        }
        .alert-warning { 
            background: #fef3c7; 
            border-left-color: #f59e0b;
            color: #92400e;
        }
        .alert-success { 
            background: #dcfce7; 
            border-left-color: #10b981;
            color: #166534;
        }
        
        .quick-actions {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .action-btn {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            margin: 8px 8px 8px 0;
            font-weight: 600;
            transition: 0.3s;
            border: none;
            cursor: pointer;
        }
        .action-btn:hover { background: #2563eb; transform: translateY(-2px); }
        .action-btn-secondary { background: #6b7280; }
        .action-btn-secondary:hover { background: #4b5563; }
        
        @media (max-width: 768px) {
            header { flex-direction: column; align-items: flex-start; }
            .grid { grid-template-columns: 1fr; }
        }
        
        @media print {
            .print-btn, .nav { display: none; }
            body { background: white; }
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <div>
            <h1><i class="fas fa-book"></i> Quick Reference Guide</h1>
            <p style="color: #64748b; margin: 5px 0 0 0;">Multi-User Book Borrowing System</p>
        </div>
        <button class="print-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
    </header>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h2 style="margin-bottom: 15px;"><i class="fas fa-flash"></i> Quick Actions</h2>
        <a href="add_book.php" class="action-btn"><i class="fas fa-plus"></i> Add Book</a>
        <a href="manage_books.php" class="action-btn"><i class="fas fa-list"></i> View Inventory</a>
        <a href="requests.php" class="action-btn"><i class="fas fa-inbox"></i> Borrow Requests</a>
        <a href="admin_borrow.php" class="action-btn"><i class="fas fa-check"></i> Approve Borrows</a>
        <a href="admin_dashboard.php" class="action-btn action-btn-secondary"><i class="fas fa-home"></i> Dashboard</a>
    </div>

    <!-- Copy Status Reference -->
    <div class="grid">
        <div class="card">
            <h2><i class="fas fa-check-circle" style="color: #10b981;"></i> All Available</h2>
            <ul>
                <li><span class="status status-green">5 / 5</span></li>
                <li>All copies are in stock</li>
                <li>Users can borrow freely</li>
                <li>No waiting needed</li>
            </ul>
        </div>

        <div class="card">
            <h2><i class="fas fa-exclamation-circle" style="color: #ea580c;"></i> Partially Available</h2>
            <ul>
                <li><span class="status status-orange">2 / 5</span></li>
                <li>Some copies are borrowed</li>
                <li>Some users waiting (maybe)</li>
                <li>Others can still borrow</li>
            </ul>
        </div>

        <div class="card">
            <h2><i class="fas fa-times-circle" style="color: #dc2626;"></i> None Available</h2>
            <ul>
                <li><span class="status status-red">0 / 3</span></li>
                <li>All copies are out</li>
                <li>Users must wait for return</li>
                <li>Cannot approve new borrows</li>
            </ul>
        </div>
    </div>

    <!-- Workflows -->
    <div class="workflow">
        <h2><i class="fas fa-stream"></i> Daily Workflows</h2>

        <div class="workflow">
            <h3>📚 Adding a New Book</h3>
            <div class="step">
                <div class="step-num">1</div>
                <div class="step-content">
                    <h3>Go to "Add New Asset"</h3>
                    <p>Click the Add New Book button or navigate to inventory</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <div class="step-content">
                    <h3>Fill in Details</h3>
                    <p>Title, Author, ISBN, Category, Location</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <div class="step-content">
                    <h3>Set Number of Copies</h3>
                    <p>Enter how many copies you have: 1, 3, 5, etc.</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">4</div>
                <div class="step-content">
                    <h3>Submit</h3>
                    <p>Book added with all copies available ✅</p>
                </div>
            </div>
        </div>

        <div class="workflow">
            <h3>📋 Processing Borrow Requests</h3>
            <div class="step">
                <div class="step-num">1</div>
                <div class="step-content">
                    <h3>Check Inventory</h3>
                    <p>Look at "Requests" or "Approve Requests" page</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <div class="step-content">
                    <h3>Check Availability</h3>
                    <p>Book must have available_copies > 0</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <div class="step-content">
                    <h3>Click Approve</h3>
                    <p>If available: copies decrease automatically</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">4</div>
                <div class="step-content">
                    <h3>User Gets Book</h3>
                    <p>Transaction created, copy marked as borrowed ✅</p>
                </div>
            </div>
        </div>

        <div class="workflow">
            <h3>📖 Processing Returns</h3>
            <div class="step">
                <div class="step-num">1</div>
                <div class="step-content">
                    <h3>Find Active Borrows</h3>
                    <p>Go to "Borrow Requests" or admin panel</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <div class="step-content">
                    <h3>Click Return Book</h3>
                    <p>Confirm return date</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <div class="step-content">
                    <h3>Apply Fines (if late)</h3>
                    <p>System auto-calculates overdue fines</p>
                </div>
            </div>
            <div class="step">
                <div class="step-num">4</div>
                <div class="step-content">
                    <h3>Copy Available Again</h3>
                    <p>available_copies increases automatically ✅</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Key Numbers -->
    <div class="grid">
        <div class="card">
            <h2><i class="fas fa-calculator"></i> Understanding Numbers</h2>
            <ul>
                <li><strong>5 / 5</strong> = 5 available out of 5 total</li>
                <li><strong>3 / 5</strong> = 3 available, 2 borrowed</li>
                <li><strong>0 / 5</strong> = 0 available, 5 borrowed</li>
                <li>Never decreases below 0</li>
                <li>Never exceeds total_copies</li>
            </ul>
        </div>

        <div class="card">
            <h2><i class="fas fa-clock"></i> Important Dates</h2>
            <ul>
                <li>Borrow period: 14 days (default)</li>
                <li>Due date: Calculated on approval</li>
                <li>Overdue starts: Day after due date</li>
                <li>Fine rate: 500 francs/day</li>
                <li>Calculate from return date</li>
            </ul>
        </div>

        <div class="card">
            <h2><i class="fas fa-ban"></i> Cannot Borrow If</h2>
            <ul>
                <li>available_copies = 0 (RED status)</li>
                <li>User already borrowed same book</li>
                <li>User has no library card</li>
                <li>Status is not 'available'</li>
                <li>There's already a request</li>
            </ul>
        </div>

        <div class="card">
            <h2><i class="fas fa-check"></i> Can Borrow If</h2>
            <ul>
                <li>available_copies > 0 (GREEN/ORANGE)</li>
                <li>Different copies of same book OK</li>
                <li>Different users same book OK</li>
                <li>Same user different books OK</li>
                <li>Book status = 'available'</li>
            </ul>
        </div>
    </div>

    <!-- Important Tips -->
    <div class="alert alert-warning">
        <strong>⚠️ Important Tips:</strong><br>
        • Always check copy count before approving borrows<br>
        • Update inventory when books are damaged/removed<br>
        • Return increases copies automatically<br>
        • Multiple users CAN borrow same book (different copies)<br>
        • Same user CANNOT borrow same book twice simultaneously
    </div>

    <div class="alert alert-info">
        <strong>💡 Pro Tip:</strong><br>
        Check the "Copies" column in Inventory. Green = all available, Orange = some borrowed, Red = all out
    </div>

    <div class="alert alert-success">
        <strong>✅ System Ready:</strong><br>
        Database migration applied. Multiple users can now borrow the same book from different copies!
    </div>

</div>

</body>
</html>
