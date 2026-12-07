<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');

    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];

        $attempts = $pdo->prepare("
            SELECT COUNT(*) FROM login_attempts
            WHERE ip_address = ?
            AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $attempts->execute([$ip]);
        $attemptCount = $attempts->fetchColumn();

        if ($attemptCount >= 5) {
            $error = 'Too many failed attempts. Please wait 15 minutes.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")
                    ->execute([$ip]);

                session_regenerate_id(true);
                $_SESSION['admin_id']      = $user['id'];
                $_SESSION['admin_name']    = $user['full_name'];
                $_SESSION['admin_user']    = $user['username'];
                $_SESSION['last_activity'] = time();

                $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?")
                    ->execute([$user['id']]);

                header('Location: index.php');
                exit();
            } else {
                $pdo->prepare("INSERT INTO login_attempts (ip_address) VALUES (?)")
                    ->execute([$ip]);
                $remaining = max(0, 5 - ($attemptCount + 1));
                $error = "Invalid username or password. {$remaining} attempts remaining.";
                sleep(1);
            }
        }
    }
}

$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Magari Center</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        /* ── LOGIN PAGE OVERRIDE ── */
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 40px 6%;
            position: relative;
            overflow: hidden;
        }

        .login-bg {
            position: fixed;
            inset: 0;
            background:
                linear-gradient(135deg,
                    rgba(26,26,46,0.85) 0%,
                    rgba(217,4,41,0.4) 100%),
                url('../images/magaricenter.jpeg') center/cover no-repeat;
            z-index: 0;
        }

        .login-brand {
            position: absolute;
            left: 6%;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
            color: white;
            max-width: 420px;
        }
        .login-brand-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: contain;
            margin-bottom: 20px;
            border: 3px solid #dbb407;
        }
        .login-brand h1 {
            font-size: 42px;
            font-weight: bold;
            color: #dbb407;
            letter-spacing: 3px;
            margin-bottom: 10px;
        }
        .login-brand p {
            font-size: 16px;
            color: rgba(255,255,255,0.8);
            line-height: 1.7;
        }
        .login-brand-tagline {
            display: inline-block;
            margin-top: 20px;
            background: #d90429;
            color: white;
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .login-card {
            position: relative;
            z-index: 2;
            background: rgba(255,255,255,0.97);
            border-radius: 24px 6px 24px 6px;
            padding: 48px 44px;
            width: 100%;
            max-width: 420px;
            box-shadow:
                0 30px 80px rgba(0,0,0,0.4),
                0 0 0 1px rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
        }
        .login-card-header {
            margin-bottom: 32px;
        }
        .login-card-header h2 {
            font-size: 22px;
            font-weight: bold;
            color: #1a1a2e;
            margin-bottom: 4px;
        }
        .login-card-header p {
            font-size: 13px;
            color: #999;
        }
        .login-card-header .card-logo {
            width: 48px;
            height: 48px;
            background: #1a1a2e;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            font-size: 22px;
        }

        .login-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 18px;
        }
        .login-field label {
            font-size: 12px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .login-field input {
            padding: 13px 16px;
            border: 1.5px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: 0.3s;
            background: #fafafa;
            color: #1a1a2e;
            font-family: Arial, sans-serif;
        }
        .login-field input:focus {
            border-color: #d90429;
            background: white;
            box-shadow: 0 0 0 3px rgba(217,4,41,0.08);
        }

        .login-submit {
            width: 100%;
            padding: 14px;
            background: #1a1a2e;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 6px;
            letter-spacing: 0.5px;
        }
        .login-submit:hover {
            background: #d90429;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(217,4,41,0.3);
        }

        /* Alert */
        .login-alert {
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .login-alert.error {
            background: #fff0f0;
            color: #d90429;
            border: 1px solid #ffcdd2;
        }
        .login-alert.warning {
            background: #fffbf0;
            color: #f57c00;
            border: 1px solid #ffe0b2;
        }

        .login-back-link {
            text-align: center;
            margin-top: 22px;
        }
        .login-back-link a {
            font-size: 13px;
            color: #aaa;
            text-decoration: none;
            transition: 0.3s;
        }
        .login-back-link a:hover { color: #d90429; }

        .login-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0;
        }
        .login-divider span {
            flex: 1;
            height: 1px;
            background: #eee;
        }
        .login-divider p {
            font-size: 12px;
            color: #ccc;
            white-space: nowrap;
        }

        @media (max-width: 900px) {
            .login-brand { display: none; }
            .login-page { justify-content: center; padding: 20px; }
        }
        @media (max-width: 480px) {
            .login-card {
                padding: 36px 28px;
                border-radius: 16px;
            }
        }
    </style>
</head>
<body class="login-page">


    <div class="login-bg"></div>

    <div class="login-brand">
        <img src="../images/logo.jpeg" alt="Magari Center Logo" class="login-brand-logo">
        <h1>MAGARI CENTER</h1>
        <p>Eldoret's most trusted vehicle dealership, quality cars, honest pricing, and outstanding service since day one.</p>
        <span class="login-brand-tagline">🔒 Secure Admin Panel</span>
    </div>

    <!-- Login Card (right side) -->
    <div class="login-card">
        <div class="login-card-header">
            <h2>Welcome Back</h2>
            <p>Sign in to manage your vehicles</p>
        </div>

        <?php if ($error): ?>
            <div class="login-alert error">
                 <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['reason']) && $_GET['reason'] === 'timeout'): ?>
            <div class="login-alert warning">
                 Session expired. Please log in again.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['reason']) && $_GET['reason'] === 'logout'): ?>
            <div class="login-alert warning">
                 You have been logged out successfully.
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

            <div class="login-field">
                <label>Username</label>
                <input type="text" name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    placeholder="Enter your username"
                    autocomplete="username"
                    required>
            </div>

            <div class="login-field">
                <label>Password</label>
                <input type="password" name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required>
            </div>
            <div class="login-field">

    <a href="forgot-password.php"
       style="font-size:12px;color:#d90429;text-decoration:none;
              text-align:right;display:block;margin-top:6px;">
        Forgot password?
    </a>
</div>

            <button type="submit" class="login-submit">
                Login &rarr;
            </button>
        </form>

        <div class="login-back-link">
            <a href="../index.html">← Back to Website</a>
        </div>
    </div>

</body>
</html>