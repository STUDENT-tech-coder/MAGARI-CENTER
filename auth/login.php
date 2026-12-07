<?php
require_once '../includes/db.php';
require_once '../includes/user-auth.php';

if (isUserLoggedIn()) {
    header('Location: ../index.html');
    exit();
}

$error    = '';
$redirect = $_GET['redirect'] ?? '../index.html';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            loginUser($user);

            // Update last login
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                ->execute([$user['id']]);

            $redirect = $_POST['redirect'] ?? '../index.html';
            header('Location: ' . $redirect);
            exit();
        } else {
            $error = 'Invalid email or password.';
            sleep(1);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Magari Center</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body class="auth-page">

    <div class="auth-bg"></div>

    <div class="auth-card">
        <div class="auth-logo">
            <img src="../images/logo.jpeg" alt="Magari Center">
            <h1>MAGARI CENTER</h1>
        </div>

        <h2>Welcome Back</h2>
        <p class="auth-sub">Sign in to view your saved cars and recommendations</p>

        <?php if ($error): ?>
            <div class="auth-alert error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
            <div class="auth-alert success">✅ Account created! Please sign in.</div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

            <div class="auth-field">
                <label>Email Address</label>
                <input type="email" name="email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    placeholder="your@email.com" required autofocus>
            </div>
            <div class="auth-field">
                <label>Password</label>
                <input type="password" name="password"
                    placeholder="Enter your password" required>
            </div>

            <button type="submit" class="auth-btn">Sign In →</button>
        </form>

        <!-- Google Sign In -->
        <div class="auth-divider">
            <span></span><p>or continue with</p><span></span>
        </div>
        <a href="google-callback.php?action=login" class="google-btn">
            <img src="https://www.google.com/favicon.ico" alt="Google" width="18">
            Sign in with Google
        </a>

        <p class="auth-switch">
            Don't have an account? <a href="signup.php">Sign Up Free</a>
        </p>
        <p class="auth-switch">
            <a href="../index.html">← Back to Website</a>
        </p>
    </div>

</body>
</html>