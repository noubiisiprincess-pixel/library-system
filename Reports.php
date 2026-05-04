<?php
session_start();
include 'config.php';

// Security Check - Admin Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    die("Invalid request. Fine ID missing.");
}

$fine_id = (int)$_GET['id'];

// Fetch Fine Details
$stmt = $conn->prepare("
    SELECT f.*, u.full_name, u.library_card_id, b.title, b.author 
    FROM fines f
    JOIN users u ON f.user_id = u.user_id
    JOIN books b ON f.book_id = b.book_id
    WHERE f.fine_id = ?
");
$stmt->bind_param("i", $fine_id);
$stmt->execute();
$fine = $stmt->get_result()->fetch_assoc();

if (!$fine) {
    die("Receipt not found.");
}

// Generate a Reference Number
$ref_no = "RCT-" . date("Ymd", strtotime($fine['created_at'])) . "-" . str_pad($fine['fine_id'], 4, "0", STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo $ref_no; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #525659; padding: 40px; display: flex; justify-content: center; }
        .receipt { background: white; width: 100%; max-width: 600px; padding: 40px; border-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
        .header { text-align: center; border-bottom: 2px solid #eee; padding-bottom: 20px; margin-bottom: 30px; }
        .header h1 { margin: 0; color: #333; font-size: 24px; text-transform: uppercase; letter-spacing: 2px; }
        .header p { color: #666; margin: 5px 0 0; }
        
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        .label { font-size: 12px; color: #888; text-transform: uppercase; font-weight: bold; margin-bottom: 5px; }
        .value { font-size: 16px; color: #333; font-weight: 500; }
        
        .details-box { background: #f9fafb; border: 1px solid #eee; border-radius: 8px; padding: 20px; margin-bottom: 30px; }
        .detail-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px dashed #ddd; }
        .detail-row:last-child { border-bottom: none; }
        .detail-row span:last-child { font-weight: bold; }
        
        .total-row { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding-top: 15px; border-top: 2px solid #333; }
        .total-label { font-size: 18px; font-weight: bold; }
        .total-amount { font-size: 24px; font-weight: bold; color: #2563eb; }
        
        .stamp { text-align: center; margin-top: 40px; color: #10b981; border: 2px solid #10b981; display: inline-block; padding: 10px 20px; border-radius: 4px; font-weight: bold; transform: rotate(-5deg); opacity: 0.8; }
        
        .footer { text-align: center; margin-top: 50px; color: #999; font-size: 13px; }
        
        .btn-print { position: fixed; bottom: 30px; right: 30px; background: #2563eb; color: white; border: none; padding: 15px 30px; border-radius: 50px; font-weight: bold; cursor: pointer; box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3); transition: 0.2s; }
        .btn-print:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(37, 99, 235, 0.4); }
        
        @media print {
            body { background: white; padding: 0; }
            .receipt { box-shadow: none; max-width: 100%; padding: 20px; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="receipt">
        <div class="header">
            <h1><i class="fas fa-book-reader"></i> Open Library</h1>
            <p>Official Fine Payment Receipt</p>
        </div>

        <div class="info-grid">
            <div>
                <div class="label">Received From</div>
                <div class="value"><?php echo htmlspecialchars($fine['full_name']); ?></div>
                <div class="value" style="font-size: 14px; color: #666;"><?php echo htmlspecialchars($fine['library_card_id']); ?></div>
            </div>
            <div style="text-align: right;">
                <div class="label">Receipt Reference</div>
                <div class="value"><?php echo $ref_no; ?></div>
                <div class="label" style="margin-top: 10px;">Date</div>
                <div class="value"><?php echo date("F j, Y", strtotime($fine['paid_date'] ?? date('Y-m-d'))); ?></div>
            </div>
        </div>

        <div class="details-box">
            <div class="label" style="margin-bottom: 15px;">Payment Details</div>
            
            <div class="detail-row">
                <span>Late Return Penalty</span>
                <span>Book: <?php echo htmlspecialchars($fine['title']); ?></span>
            </div>
            <div class="detail-row">
                <span>Overdue Duration</span>
                <span><?php echo $fine['days_overdue']; ?> Days</span>
            </div>
            <div class="detail-row">
                <span>Fine Rate</span>
                <span>500 XAF / Day</span>
            </div>
            
            <div class="total-row">
                <span class="total-label">TOTAL PAID</span>
                <span class="total-amount"><?php echo number_format($fine['fine_amount']); ?> XAF</span>
            </div>
        </div>

        <div style="text-align: center;">
            <div class="stamp"><?php echo strtoupper($fine['status']); ?></div>
        </div>

        <div class="footer">
            <p>Thank you for clearing your balance.</p>
            <p>Generated by Open Library Admin System</p>
        </div>
    </div>

    <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print Receipt</button>

</body>
</html>