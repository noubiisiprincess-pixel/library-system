<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get transaction ID from URL or form
$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['transaction_id']) ? intval($_POST['transaction_id']) : 0);

if (!$transaction_id) {
    header("Location: user_dashboard.php?msg=invalid_receipt");
    exit();
}

// Fetch transaction details
$receipt_query = $conn->prepare("
    SELECT t.transaction_id, t.user_id, t.book_id, t.borrow_date, t.due_date,
           u.full_name, u.library_card_id, u.email,
           b.title, b.author, b.isbn
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    JOIN books b ON t.book_id = b.book_id
    WHERE t.transaction_id = ? AND t.user_id = ? AND t.status IN ('active', 'pending_return')
");
$receipt_query->bind_param("ii", $transaction_id, $user_id);
$receipt_query->execute();
$receipt = $receipt_query->get_result()->fetch_assoc();
$receipt_query->close();

if (!$receipt) {
    header("Location: user_dashboard.php?msg=receipt_not_found");
    exit();
}

// Calculate days remaining
$due_date = new DateTime($receipt['due_date']);
$today = new DateTime();
$days_remaining = $today->diff($due_date)->days;
$is_overdue = $today > $due_date;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Receipt | Open Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/site-theme.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        
        .container { max-width: 800px; margin: 0 auto; }
        
        .receipt {
            background: white;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            position: relative;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
        }
        
        .header h1 {
            color: #6366f1;
            font-size: 2rem;
            margin-bottom: 5px;
        }
        
        .header p {
            color: #64748b;
            font-size: 0.95rem;
        }
        
        .receipt-number {
            text-align: right;
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .section-title {
            color: #0f172a;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 1px;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #64748b;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .info-value {
            color: #0f172a;
            font-weight: 700;
            text-align: right;
        }
        
        .book-info {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #6366f1;
        }
        
        .book-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }
        
        .book-details {
            color: #475569;
            font-size: 0.9rem;
            line-height: 1.6;
        }
        
        .borrow-code {
            background: #f0f4f8;
            border: 2px solid #6366f1;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0;
        }
        
        .borrow-code-label {
            color: #64748b;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .borrow-code-value {
            font-size: 2rem;
            font-weight: 700;
            color: #6366f1;
            font-family: monospace;
            margin: 10px 0;
        }
        
        .due-date-section {
            background: #fef3c7;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #f59e0b;
        }
        
        .due-date-section.overdue {
            background: #fee2e2;
            border-left-color: #dc2626;
        }
        
        .due-date-label {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        
        .due-date-value {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .due-date-section.overdue .due-date-value {
            color: #dc2626;
        }
        
        .due-date-section:not(.overdue) .due-date-value {
            color: #b45309;
        }
        
        .days-remaining {
            color: #64748b;
            font-size: 0.9rem;
        }
        
        .days-remaining.warning {
            color: #b45309;
            font-weight: 600;
        }
        
        .days-remaining.danger {
            color: #dc2626;
            font-weight: 600;
        }
        
        .terms {
            background: #f1f5f9;
            padding: 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            color: #475569;
            line-height: 1.6;
        }
        
        .terms ul {
            margin: 10px 0 0 20px;
            padding: 0;
        }
        
        .terms li {
            margin: 5px 0;
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
            color: #64748b;
            font-size: 0.9rem;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            justify-content: center;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: 0.3s;
        }
        
        .btn-print {
            background: #6366f1;
            color: white;
        }
        
        .btn-print:hover {
            background: #4f46e5;
        }
        
        .btn-back {
            background: #e2e8f0;
            color: #0f172a;
        }
        
        .btn-back:hover {
            background: #cbd5e1;
        }
        
        @media (max-width: 600px) {
            .receipt {
                padding: 25px;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
            
            .info-row {
                flex-direction: column;
            }
            
            .info-value {
                text-align: left;
                margin-top: 5px;
            }
            
            .button-group {
                flex-direction: column;
            }
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .receipt {
                box-shadow: none;
                border: 1px solid #cbd5e1;
            }
            
            .button-group {
                display: none;
            }
            
            @page {
                margin: 1cm;
            }
        }
    </style>
</head>
<body>
<?php if (isset($_GET['print']) && $_GET['print'] === '1'): ?>
<script>
window.addEventListener('load', function(){
    setTimeout(function(){ window.print(); }, 250);
});
</script>
<?php endif; ?>

<div class="container">
    <div class="receipt">
        <div class="receipt-number">
            Receipt ID: BR-<?php echo str_pad($receipt['transaction_id'], 6, '0', STR_PAD_LEFT); ?>
        </div>
        
        <div class="header">
            <h1><i class="fas fa-receipt"></i> BORROW RECEIPT</h1>
            <p>Open Library Management System</p>
        </div>
        
        <!-- Member Information -->
        <div class="section">
            <div class="section-title">Member Information</div>
            <div class="info-row">
                <span class="info-label">Name</span>
                <span class="info-value"><?php echo htmlspecialchars($receipt['full_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Library Card ID</span>
                <span class="info-value"><?php echo htmlspecialchars($receipt['library_card_id']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Email</span>
                <span class="info-value"><?php echo htmlspecialchars($receipt['email']); ?></span>
            </div>
        </div>
        
        <!-- Book Information -->
        <div class="section">
            <div class="section-title">Book Details</div>
            <div class="book-info">
                <div class="book-title"><?php echo htmlspecialchars($receipt['title']); ?></div>
                <div class="book-details">
                    <strong>Author:</strong> <?php echo htmlspecialchars($receipt['author']); ?><br>
                    <strong>ISBN:</strong> <?php echo htmlspecialchars($receipt['isbn'] ?? 'N/A'); ?>
                </div>
            </div>
        </div>
        
        <!-- Borrow Code -->
        <div class="borrow-code">
            <div class="borrow-code-label">Your Borrow Code</div>
            <div class="borrow-code-value"><?php echo str_pad($receipt['transaction_id'], 6, '0', STR_PAD_LEFT); ?></div>
            <div class="borrow-code-label">Use this code when returning the book</div>
        </div>
        
        <!-- Dates -->
        <div class="section">
            <div class="section-title">Borrow Period</div>
            <div class="info-row">
                <span class="info-label">Borrowed On</span>
                <span class="info-value"><?php echo date('F j, Y', strtotime($receipt['borrow_date'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Borrow Duration</span>
                <span class="info-value">14 Days</span>
            </div>
        </div>
        
        <!-- Due Date with Status -->
        <div class="due-date-section <?php echo $is_overdue ? 'overdue' : ''; ?>">
            <div class="due-date-label">📅 DUE DATE</div>
            <div class="due-date-value"><?php echo date('F j, Y', strtotime($receipt['due_date'])); ?></div>
            <div class="days-remaining <?php echo $is_overdue ? 'danger' : ($days_remaining <= 3 ? 'warning' : ''); ?>">
                <?php
                if ($is_overdue) {
                    $days_overdue = abs($days_remaining);
                    echo '<strong>⚠️ OVERDUE by ' . $days_overdue . ' day' . ($days_overdue !== 1 ? 's' : '') . '</strong>';
                } else {
                    echo $days_remaining . ' day' . ($days_remaining !== 1 ? 's' : '') . ' remaining';
                }
                ?>
            </div>
        </div>
        
        <!-- Terms & Conditions -->
        <div class="section">
            <div class="section-title">Important Information</div>
            <div class="terms">
                <ul>
                    <li>Keep this receipt with the borrowed book for reference</li>
                    <li>Return the book on or before the due date to avoid fines</li>
                    <li>Fine: <strong>XAF 500</strong> per day for overdue books</li>
                    <li>In case of damage, please report to the library staff immediately</li>
                    <li>You can renew the book online if no one else has requested it</li>
                    <li>For questions, contact the library staff or visit your dashboard</li>
                </ul>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p><strong>Thank you for using Open Library!</strong></p>
            <p>Issued: <?php echo date('F j, Y \a\t g:i A'); ?></p>
        </div>
        
        <!-- Action Buttons -->
        <div class="button-group">
            <button class="btn btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <a href="user_dashboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

</body>
</html>
