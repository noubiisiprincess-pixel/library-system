<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get transaction ID from URL
$transaction_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$transaction_id) {
    header("Location: user_dashboard.php?msg=invalid_receipt");
    exit();
}

// Fetch transaction and fine details
$receipt_query = $conn->prepare("
    SELECT t.transaction_id, t.user_id, t.book_id, t.borrow_date, t.due_date, t.return_date,
           u.full_name, u.library_card_id, u.email,
           b.title, b.author, b.isbn
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    JOIN books b ON t.book_id = b.book_id
    WHERE t.transaction_id = ? AND t.user_id = ? AND t.status IN ('returned', 'pending_return')
");
$receipt_query->bind_param("ii", $transaction_id, $user_id);
$receipt_query->execute();
$receipt = $receipt_query->get_result()->fetch_assoc();
$receipt_query->close();

if (!$receipt) {
    header("Location: user_dashboard.php?msg=receipt_not_found");
    exit();
}

// Fetch fine information if exists
$fine_info = null;
if ($receipt['return_date']) {
    $fine_query = $conn->prepare("
        SELECT fine_id, fine_amount, days_overdue, status
        FROM fines
        WHERE transaction_id = ?
    ");
    $fine_query->bind_param("i", $transaction_id);
    $fine_query->execute();
    $fine_result = $fine_query->get_result();
    if ($fine_result->num_rows > 0) {
        $fine_info = $fine_result->fetch_assoc();
    }
    $fine_query->close();
}

// Calculate days borrowed
$borrow = new DateTime($receipt['borrow_date']);
$return = new DateTime($receipt['return_date']);
$days_borrowed = $return->diff($borrow)->days;

// Check if overdue
$due = new DateTime($receipt['due_date']);
$is_overdue = $return > $due;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Receipt | Open Library</title>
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
            color: #10b981;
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
            border-left: 4px solid #10b981;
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
        
        .status-box {
            background: #dcfce7;
            border: 2px solid #10b981;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0;
        }
        
        .status-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .status-text {
            font-size: 1.3rem;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 5px;
        }
        
        .status-subtext {
            color: #065f46;
            font-size: 0.9rem;
        }
        
        .fine-section {
            background: #fee2e2;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #dc2626;
            margin: 20px 0;
        }
        
        .fine-section.no-fine {
            background: #dcfce7;
            border-left-color: #10b981;
        }
        
        .fine-title {
            color: #991b1b;
            font-weight: 700;
            font-size: 0.95rem;
            margin-bottom: 10px;
        }
        
        .fine-section.no-fine .fine-title {
            color: #166534;
        }
        
        .fine-details {
            color: #7f1d1d;
            font-size: 0.9rem;
        }
        
        .fine-section.no-fine .fine-details {
            color: #065f46;
        }
        
        .fine-amount {
            font-size: 1.5rem;
            font-weight: 700;
            color: #dc2626;
            margin: 10px 0;
            text-align: center;
        }
        
        .fine-section.no-fine .fine-amount {
            color: #10b981;
        }
        
        .dates-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }
        
        .date-box {
            background: #f0f4f8;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
        }
        
        .date-label {
            color: #64748b;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .date-value {
            color: #0f172a;
            font-weight: 700;
            font-size: 0.95rem;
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
            background: #10b981;
            color: white;
        }
        
        .btn-print:hover {
            background: #059669;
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
            
            .dates-grid {
                grid-template-columns: 1fr;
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
            Receipt ID: RR-<?php echo str_pad($receipt['transaction_id'], 6, '0', STR_PAD_LEFT); ?>
        </div>
        
        <div class="header">
            <h1><i class="fas fa-receipt"></i> RETURN RECEIPT</h1>
            <p>Book Successfully Returned - Open Library</p>
        </div>
        
        <!-- Status -->
        <div class="status-box">
            <div class="status-icon">✅</div>
            <div class="status-text">RETURN CONFIRMED</div>
            <div class="status-subtext">Your book has been successfully returned to the library</div>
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
        </div>
        
        <!-- Book Information -->
        <div class="section">
            <div class="section-title">Returned Book</div>
            <div class="book-info">
                <div class="book-title"><?php echo htmlspecialchars($receipt['title']); ?></div>
                <div class="book-details">
                    <strong>Author:</strong> <?php echo htmlspecialchars($receipt['author']); ?><br>
                    <strong>ISBN:</strong> <?php echo htmlspecialchars($receipt['isbn'] ?? 'N/A'); ?><br>
                    <strong>Borrow Code:</strong> <?php echo str_pad($receipt['transaction_id'], 6, '0', STR_PAD_LEFT); ?>
                </div>
            </div>
        </div>
        
        <!-- Dates -->
        <div class="section">
            <div class="section-title">Borrow Timeline</div>
            <div class="dates-grid">
                <div class="date-box">
                    <div class="date-label">Borrowed</div>
                    <div class="date-value"><?php echo date('M j, Y', strtotime($receipt['borrow_date'])); ?></div>
                </div>
                <div class="date-box">
                    <div class="date-label">Due Date</div>
                    <div class="date-value"><?php echo date('M j, Y', strtotime($receipt['due_date'])); ?></div>
                </div>
                <div class="date-box">
                    <div class="date-label">Returned</div>
                    <div class="date-value"><?php echo date('M j, Y', strtotime($receipt['return_date'])); ?></div>
                </div>
                <div class="date-box">
                    <div class="date-label">Duration</div>
                    <div class="date-value"><?php echo $days_borrowed; ?> days</div>
                </div>
            </div>
        </div>
        
        <!-- Fine Information -->
        <?php if ($is_overdue && $fine_info): ?>
            <div class="fine-section">
                <div class="fine-title">⚠️ OVERDUE FINE APPLIED</div>
                <div class="fine-details">
                    This book was returned <strong><?php echo $fine_info['days_overdue']; ?> day<?php echo $fine_info['days_overdue'] !== 1 ? 's' : ''; ?></strong> after the due date.
                </div>
                <div class="fine-amount">XAF <?php echo number_format($fine_info['fine_amount'], 0); ?></div>
                <div class="fine-details">
                    Fine Status: <strong><?php echo ucfirst($fine_info['status']); ?></strong><br>
                    You can view and pay this fine from your dashboard or fines page.
                </div>
            </div>
        <?php else: ?>
            <div class="fine-section no-fine">
                <div class="fine-title">✅ NO FINE - ON TIME RETURN</div>
                <div class="fine-amount">XAF 0</div>
                <div class="fine-details">
                    Thank you for returning the book on time! No penalties have been applied.
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="footer">
            <p><strong>Thank you for using Open Library!</strong></p>
            <p>Receipt issued: <?php echo date('F j, Y \a\t g:i A'); ?></p>
            <p>Keep this receipt for your records</p>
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
