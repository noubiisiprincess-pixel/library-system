<?php
require '../../src/includes/auth/login_process.inc.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f7fa;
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

        .auth-header p {
            opacity: 0.95;
            font-size: 0.9rem;
            letter-spacing: 0.3px;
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
        <p>Member Portal</p>
    </div>

    <form method="post" action="login.php" class="auth-form">
        <?php if($login_message != ""): ?>
            <div class="message <?php echo strpos($login_message, '✅') !== false ? 'success' : 'error'; ?>">
                <?php echo $login_message; ?>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label><i class="fas fa-envelope"></i> Email Address</label>
            <input type="email" name="login_email" required placeholder="you@example.com">
        </div>

        <div class="form-group">
            <label><i class="fas fa-lock"></i> Password</label>
            <input type="password" name="login_password" required placeholder="••••••••" minlength="5">
        </div>

        <button type="submit" name="login" value="1">
            <i class="fas fa-sign-in-alt"></i> Login
        </button>

        <div class="form-footer">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </form>
</div>

</body>
</html>
