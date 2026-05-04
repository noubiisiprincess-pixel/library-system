<?php
// 1. Database Credentials
$servername = "localhost"; // Usually localhost for XAMPP/WAMP
$username   = "root";      // Default username for local servers
$password   = "";          // Default password is empty for local servers
$dbname     = "library_system";

// 2. Create the Connection
$conn = new mysqli($servername, $username, $password, $dbname);

// 3. Check the Connection
if ($conn->connect_error) {
    // If something goes wrong, stop the script and show the error
    die("Connection failed: " . $conn->connect_error);
}

// If we reach this point, it means the connection was successful!
// Connection established without output.

// ===== GLOBAL SETTINGS =====
// Fetch all settings into a global array for easy access
$GLOBALS['settings'] = [];
$settings_query = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($settings_query) {
    while ($row = $settings_query->fetch_assoc()) {
        $GLOBALS['settings'][$row['setting_key']] = $row['setting_value'];
    }
}

// Define constants for easy access throughout the application
define('LIBRARY_NAME', $GLOBALS['settings']['library_name'] ?? 'Open Library System');
define('BORROW_DURATION', (int)($GLOBALS['settings']['borrow_duration'] ?? 14));

// ===== LIBRARY CODE GENERATION FUNCTION =====
function generateUniqueLibraryCode($conn) {
    // Generate a unique library code format: LIB-XXXX-XXXX
    $code = 'LIB-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    
    // Check if code already exists
    $check = $conn->prepare("SELECT user_id FROM users WHERE library_card_id = ?");
    if ($check) {
        $check->bind_param("s", $code);
        $check->execute();
        $result = $check->get_result();
        
        // If exists, generate a new one recursively
        if ($result->num_rows > 0) {
            $check->close();
            return generateUniqueLibraryCode($conn);
        }
        $check->close();
    }
    
    return $code;
}

// ===== FINE CALCULATION FUNCTION =====
define('FINE_RATE_PER_DAY', (int)($GLOBALS['settings']['fine_rate_per_day'] ?? 500));

function calculateFine($due_date, $return_date = null) {
    // If not returned yet, calculate from due_date to today
    $end_date = $return_date ? new DateTime($return_date) : new DateTime();
    $due = new DateTime($due_date);
    
    // Only charge if overdue
    if ($end_date <= $due) {
        return 0;
    }
    
    $days_overdue = $due->diff($end_date)->days;
    return $days_overdue * FINE_RATE_PER_DAY;
}

function getDaysOverdue($due_date, $return_date = null) {
    $end_date = $return_date ? new DateTime($return_date) : new DateTime();
    $due = new DateTime($due_date);
    
    if ($end_date <= $due) {
        return 0;
    }
    
    return $due->diff($end_date)->days;
}

function createFineRecord($conn, $transaction_id, $user_id, $book_id, $due_date, $return_date = null) {
    $days_overdue = getDaysOverdue($due_date, $return_date);
    
    if ($days_overdue <= 0) {
        return true; // No fine needed
    }
    
    $fine_amount = calculateFine($due_date, $return_date);
    
    $stmt = $conn->prepare("
        INSERT INTO fines (transaction_id, user_id, book_id, due_date, return_date, days_overdue, fine_amount, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param("iiiisid", $transaction_id, $user_id, $book_id, $due_date, $return_date, $days_overdue, $fine_amount);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

function getUserTotalFines($conn, $user_id) {
    $stmt = $conn->prepare("SELECT SUM(fine_amount) as total FROM fines WHERE user_id = ? AND status = 'pending'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return $result['total'] ?? 0;
}
?>
