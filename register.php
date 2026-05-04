<?php
session_start();
include 'config.php';
$register_message = "";
$show_login_link = false;

if (isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone_number']);
    $pass = $_POST['password'];

    // Validation
    if (empty($full_name) || empty($email) || empty($pass) || empty($phone)) {
        $register_message = "❌ All fields are required!";
    } elseif (strlen($pass) < 5) {
        $register_message = "❌ Password must be at least 5 characters!";
    } elseif (!preg_match('/^\d{9}$/', $phone)) {
        $register_message = "❌ Phone number must be 9 digits.";
    } else {
        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $register_message = "❌ Email already registered! Please login instead.";
            $show_login_link = true;
        } else {
            $hashed_pass = password_hash($pass, PASSWORD_BCRYPT);
            $full_phone_number = '+237' . $phone;
            $role = 'user';

            $insert_stmt = $conn->prepare("INSERT INTO users (full_name, email, phone_number, password, role) VALUES (?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("sssss", $full_name, $email, $full_phone_number, $hashed_pass, $role);

            if ($insert_stmt->execute()) {
                $new_user_id = $insert_stmt->insert_id;
                
                // Notify admin
                $admin_msg = "New Member Registered: $full_name ($email). Needs a Library Card ID.";
                $res_admin = $conn->query("SELECT user_id FROM users WHERE role = 'admin' LIMIT 1");
                if($adm = $res_admin->fetch_assoc()) {
                    $adm_id = $adm['user_id'];
                    $notif = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'New User')");
                    $notif->bind_param("is", $adm_id, $admin_msg);
                    $notif->execute();
                }

                // Auto-login the user
                session_regenerate_id(true);
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['role'] = 'user';
                
                // Redirect to dashboard
                header("Location: user_dashboard.php?msg=welcome");
                exit();
            } else {
                $register_message = "❌ Registration failed. Please try again.";
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&w=1200&q=80');
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            max-width: 420px;
            width: 100%;
            overflow: hidden;
            border: 1px solid #e5ecf1;
        }

        .auth-header {
            background: #2c5aa0;
            color: white;
            padding: 35px 25px;
            text-align: center;
            border-bottom: 3px solid #1e3a66;
        }

        .auth-header h1 {
            font-size: 1.6rem;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 600;
        }

        .auth-header h2 {
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
        }

        .auth-header p {
            opacity: 0.95;
            font-size: 0.9rem;
            letter-spacing: 0.3px;
            margin-top: 5px;
        }

        .auth-form {
            padding: 30px 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #1e293b;
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 0.2px;
        }

        .form-group input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fafbfc;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2c5aa0;
            background: white;
            box-shadow: 0 0 0 2px rgba(44, 90, 160, 0.08);
        }

        .message {
            padding: 11px 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 0.9rem;
            text-align: left;
            border-left: 4px solid transparent;
        }

        .message.success {
            background: #f0fdf4;
            color: #166534;
            border-left-color: #22c55e;
        }

        .message.error {
            background: #fef2f2;
            color: #991b1b;
            border-left-color: #ef4444;
        }

        button[type="submit"] {
            width: 100%;
            padding: 11px;
            background: #2c5aa0;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
            letter-spacing: 0.3px;
        }

        button[type="submit"]:hover {
            background: #1e3a66;
        }

        button[type="submit"]:active {
            transform: scale(0.99);
        }

        .form-footer {
            text-align: center;
            font-size: 0.8rem;
            color: #64748b;
            margin-top: 14px;
        }

        .form-footer a {
            color: #2c5aa0;
            text-decoration: none;
            font-weight: 600;
        }

        .form-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="auth-container">
    <div class="auth-header">
        <h1><i class="fas fa-university"></i> OPEN LIBRARY</h1>
        <p>Create Your Account</p>
    </div>

    <form method="post" action="register.php" class="auth-form">
        <?php if($register_message != ""): ?>
            <div class="message <?php echo strpos($register_message, '✅') !== false ? 'success' : 'error'; ?>">
                <?php echo $register_message; ?>
            </div>
            <?php if(strpos($register_message, '✅') !== false): ?>
                <a href="login.php" style="display: block; text-align: center; background: #2c5aa0; color: white; padding: 11px; border-radius: 6px; text-decoration: none; font-weight: 600; margin-bottom: 15px; transition: all 0.2s;">
                    <i class="fas fa-sign-in-alt"></i> Login Now
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if($show_login_link && strpos($register_message, '❌') !== false): ?>
            <div style="text-align: center; margin-bottom: 20px;">
                <a href="login.php" style="color: #2c5aa0; text-decoration: none; font-weight: 600;">← Back to Login</a>
            </div>
        <?php endif; ?>

        <?php if(strpos($register_message, '✅') === false): ?>

        <div class="form-group">
            <label><i class="fas fa-user"></i> Full Name</label>
            <input type="text" name="full_name" required>
        </div>

        <div class="form-group">
            <label><i class="fas fa-envelope"></i> Email Address</label>
            <input type="email" name="email" required placeholder="you@example.com">
        </div>

        <div class="form-group">
            <label><i class="fas fa-phone"></i> Phone Number</label>
            <input type="tel" name="phone_number" required placeholder="+237..." maxlength="9" pattern="\d{9}" title="Please enter a 9-digit phone number.">
            <small style="color: #64748b; font-size: 0.75rem; margin-top: 4px; display: block;">Enter 9 digits only.</small>
        </div>

        <div class="form-group">
            <label><i class="fas fa-lock"></i> Password</label>
            <input type="password" name="password" required placeholder="••••••••" minlength="5">
            <small style="color: #64748b; font-size: 0.75rem; margin-top: 4px; display: block;">Minimum 5 characters</small>
        </div>

        <button type="submit" name="register" value="1">
            <i class="fas fa-user-plus"></i> Create Account
        </button>

        <div class="form-footer">
            Already have an account? <a href="login.php">Login here</a>
        </div>

        <?php endif; ?>
    </form>
</div>

</body>
</html>