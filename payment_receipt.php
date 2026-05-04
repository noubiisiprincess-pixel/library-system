<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get fine ID from URL
$fine_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['fine_id']) ? intval($_POST['fine_id']) : 0);

if (!$fine_id) {
    header("Location: user_fines.php?msg=invalid_receipt");
    exit();
}

// Fetch fine and related information
$receipt_query = $conn->prepare("
    SELECT f.fine_id, f.fine_amount, f.days_overdue, f.status, f.paid_date, f.created_at,
           f.due_date, f.return_date, f.user_id,
           b.title, b.author,
           u.full_name, u.library_card_id, u.email
    FROM fines f
    JOIN books b ON f.book_id = b.book_id
    JOIN users u ON f.user_id = u.user_id
    WHERE f.fine_id = ? AND f.user_id = ?
");
$receipt_query->bind_param("ii", $fine_id, $user_id);
$receipt_query->execute();
$receipt = $receipt_query->get_result()->fetch_assoc();
$receipt_query->close();

if (!$receipt) {
    header("Location: user_fines.php?msg=receipt_not_found");
    exit();
}

// Generate payment reference number
$payment_ref = "PMT-" . strtoupper(substr(md5($fine_id . $user_id . date('YmdHi')), 0, 8));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt | Open Library</title>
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
        
        .status-box {
            background: #dcfce7;
            border: 2px solid #10b981;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0;
        }
        
        .status-icon {
            font-size: 3rem;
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
        
        .payment-box {
            background: #f0f4f8;
            border: 2px solid #6366f1;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .payment-label {
            color: #475569;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .payment-amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 15px;
        }
        
        .payment-details {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 15px;
            background: white;
            padding: 15px;
            border-radius: 6px;
        }
        
        .payment-detail-label {
            color: #64748b;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .payment-detail-value {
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
        
        .terms {
            background: #f1f5f9;
            padding: 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            color: #475569;
            line-height: 1.6;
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
            
            .payment-detail-label,
            .payment-detail-value {
                display: block;
                text-align: left;
            }
            
            .payment-detail-value {
                margin-top: 3px;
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
            Receipt Reference: <?php echo $payment_ref; ?>
        </div>
        
        <div class="header">
            <h1><i class="fas fa-receipt"></i> PAYMENT RECEIPT</h1>
            <p>Fine Payment Confirmation - Open Library</p>
        </div>
        
        <!-- Status -->
        <div class="status-box">
            <div class="status-icon">✅</div>
            <div class="status-text"><?php echo strtoupper($receipt['status']); ?></div>
            <div class="status-subtext">Your fine payment has been processed successfully</div>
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
        
        <!-- Payment Amount -->
        <div class="payment-box">
            <div class="payment-label">Amount Paid</div>
            <div class="payment-amount">XAF <?php echo number_format($receipt['fine_amount'], 0); ?></div>
            <div class="payment-details">
                <div class="payment-detail-label">Book:</div>
                <div class="payment-detail-value"><?php echo htmlspecialchars($receipt['title']); ?></div>
                
                <div class="payment-detail-label">Days Overdue:</div>
                <div class="payment-detail-value"><?php echo $receipt['days_overdue']; ?> day<?php echo $receipt['days_overdue'] !== 1 ? 's' : ''; ?></div>
                
                <div class="payment-detail-label">Fine Rate:</div>
                <div class="payment-detail-value">XAF 500 per day</div>
                
                <div class="payment-detail-label">Calculation:</div>
                <div class="payment-detail-value"><?php echo $receipt['days_overdue']; ?> × 500 = XAF <?php echo number_format($receipt['fine_amount'], 0); ?></div>
            </div>
        </div>
        
        <!-- Book Information -->
        <div class="section">
            <div class="section-title">Book Information</div>
            <div class="book-info">
                <div class="book-title"><?php echo htmlspecialchars($receipt['title']); ?></div>
                <div class="book-details">
                    <strong>Author:</strong> <?php echo htmlspecialchars($receipt['author']); ?><br>
                    <strong>Due Date:</strong> <?php echo date('F j, Y', strtotime($receipt['due_date'])); ?><br>
                    <strong>Returned:</strong> <?php echo date('F j, Y', strtotime($receipt['return_date'])); ?>
                </div>
            </div>
        </div>
        
        <!-- Payment Details -->
        <div class="section">
            <div class="section-title">Payment Details</div>
            <div class="info-row">
                <span class="info-label">Payment Status</span>
                <span class="info-value" style="color: #10b981;">✓ <?php echo strtoupper($receipt['status']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Payment Date & Time</span>
                <span class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($receipt['paid_date'] ?? date('Y-m-d H:i:s'))); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Reference Number</span>
                <span class="info-value"><?php echo $payment_ref; ?></span>
            </div>
        </div>
        
        <!-- Terms -->
        <div class="section">
            <div class="section-title">Important Information</div>
            <div class="terms">
                <ul style="margin: 0; padding-left: 20px;">
                    <li>This receipt confirms your fine payment to Open Library</li>
                    <li>Keep this receipt for your records and tax purposes if needed</li>
                    <li>Your account will reflect this payment within 24 hours</li>
                    <li>If you believe this charge was made in error, contact the library immediately</li>
                    <li>For future reference, please return borrowed books on time to avoid fines</li>
                </ul>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p><strong>Thank you for your prompt payment!</strong></p>
            <p>Receipt issued: <?php echo date('F j, Y \a\t g:i A'); ?></p>
            <p>Please keep this receipt for your records</p>
        </div>
        
        <!-- Action Buttons -->
        <div class="button-group">
            <button class="btn btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <a href="user_fines.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Fines
            </a>
        </div>
    </div>
</div>

</body>
</html>
