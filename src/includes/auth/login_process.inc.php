<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start(); 
include 'config.php';

$login_message = "";

// HANDLE LOGIN
if (isset($_POST['login']) && isset($_POST['login_email']) && isset($_POST['login_password'])) {
    $email = trim($_POST['login_email']);
    $pass  = $_POST['login_password'];

    $stmt = $conn->prepare("SELECT user_id, full_name, password, role FROM users WHERE email = ?");
    if (!$stmt) {
        $login_message = "❌ Database error: " . $conn->error;
    } else {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($pass, $user['password'])) {
                session_regenerate_id(true);
                
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role']; 

                if ($user['role'] == 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: user_dashboard.php?msg=welcome");
                }
                exit(); 
            } else {
                $login_message = "❌ Wrong password!";
            }
        } else {
            $login_message = "❌ Email not found! Please register first.";
        }
        $stmt->close();
    }
}