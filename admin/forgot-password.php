<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

$step    = isset($_GET['step']) ? intval($_GET['step']) : 1;
$error   = '';
$success = '';

// Step 1 — Enter username
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    verifyCSRF($_POST['csrf_token'] ?? '');

    $username = sanitize($_POST['username'] ?? '');
    $stmt     = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && $user['security_question']) {
        // Store in session temporarily
        $_SESSION['reset_user_id'] = $user['id'];
        $_SESSION['reset_question'] = $user['security_question'];
        header('Location: forgot-password.php?step=2');
        exit();
    } else {
        $error = 'Username not found or no security question set.';
    }
}

// Step 2 — Answer security question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    verifyCSRF($_POST['csrf_token'] ?? '');

    $answer = sanitize(strtolower(trim($_POST['answer'] ?? '')));
    $userId = $_SESSION['reset_user_id'] ?? 0;

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user && strtolower(trim($user['security_answer'])) === $answer) {
        $_SESSION['reset_verified'] = true;
        header('Location: forgot-password.php?step=3');
        exit();
    } else {
        $error = 'Incorrect answer. Please try again.';
    }
}

// Step 3 — Set new password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 3) {
    verifyCSRF($_POST['csrf_token'] ?? '');

    if (!isset($_SESSION['reset_verified']) || !$_SESSION['reset_verified']) {
        header('Location: forgot-password.php');
        exit();
    }

    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $userId          = $_SESSION['reset_user_id'] ?? 0;

    if (strlen($newPassword) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);
        $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?")
            ->execute([$hash, $userId]);

        // Clear reset session data
        unset($_SESSION['reset_user_id']);
        unset($_SESSION['reset_question']);
        unset($_SESSION['reset_verified']);

        // Clear login attempts
        $pdo->query("DELETE FROM login_attempts");

        $success = 'Password reset successfully! You can now log in.';
        $step    = 4;
    }
}

$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Magari Center</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .forgot-page {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #1a1a2e;
            padding: 20px;
        }
        .forgot-card {
            background: white;
            border-radius: 16px;
            padding: 40px 36px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .forgot-card h2 {
            font-size: 22px;
            color: #1a1a2e;
            font-weight: bold;
            margin-bottom: 6px;
        }
        .forgot-card p {
            font-size: 13px;
            color: #999;
            margin-bottom: 24px;
        }
        .step-indicator {
            display: flex;
            gap: 8px;
            margin-bottom: 28px;
        }
        .step-dot {
            flex: 1;
            height: 4px;
            border-radius: 2px;
            background: #eee;
            transition: 0.3s;
        }
        .step-dot.active { background: #d90429; }
        .step-dot.done   { background: #25D366; }
        .forgot-back {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
        }
        .forgot-back a {
            color: #999;
            text-decoration: none;
            transition: 0.3s;
        }
        .forgot-back a:hover { color: #d90429; }
        .success-icon {
            text-align: center;
            font-size: 56px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body class="forgot-page">
<div class="forgot-card">

    <!-- Step indicators -->
    <div class="step-indicator">
        <div class="step-dot <?= $step >= 1 ? ($step > 1 ? 'done' : 'active') : '' ?>"></div>
        <div class="step-dot <?= $step >= 2 ? ($step > 2 ? 'done' : 'active') : '' ?>"></div>
        <div class="step-dot <?= $step >= 3 ? ($step > 3 ? 'done' : 'active') : '' ?>"></div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <h2>Forgot Password?</h2>
        <p>Enter your admin username to get started</p>
        <form method="POST" action="?step=1">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username"
                    placeholder="Enter your username" required autofocus>
            </div>
            <button type="submit" class="login-btn">Continue →</button>
        </form>

    <?php elseif ($step === 2): ?>
        <h2>Security Question</h2>
        <p>Answer your security question to verify your identity</p>
        <div style="background:#f8f8f8;border-radius:10px;padding:16px;margin-bottom:20px;">
            <p style="font-size:14px;font-weight:bold;color:#1a1a2e;">
                <?= htmlspecialchars($_SESSION['reset_question'] ?? '') ?>
            </p>
        </div>
        <form method="POST" action="?step=2">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="form-group">
                <label>Your Answer</label>
                <input type="text" name="answer"
                    placeholder="Enter your answer" required autofocus>
            </div>
            <button type="submit" class="login-btn">Verify →</button>
        </form>

    <?php elseif ($step === 3): ?>
        <h2>Set New Password</h2>
        <p>Choose a strong new password for your account</p>
        <form method="POST" action="?step=3">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password"
                    placeholder="Enter new password" required autofocus>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password"
                    placeholder="Confirm new password" required>
            </div>
            <div style="background:#fffbf0;border:1px solid #ffe0b2;border-radius:8px;
                        padding:12px;margin-bottom:16px;font-size:12px;color:#777;">
                Min 8 characters • Uppercase • Number • Special character
            </div>
            <button type="submit" class="login-btn">Reset Password →</button>
        </form>

    <?php elseif ($step === 4): ?>
        <div class="success-icon">✅</div>
        <h2 style="text-align:center;">Password Reset!</h2>
        <p style="text-align:center;">Your password has been updated successfully.</p>
        <a href="login.php" class="login-btn" style="display:block;text-align:center;
            text-decoration:none;margin-top:20px;">
            Go to Login →
        </a>
    <?php endif; ?>

    <?php if ($step !== 4): ?>
    <div class="forgot-back">
        <a href="login.php">← Back to Login</a>
    </div>
    <?php endif; ?>

</div>
</body>
</html>