<?php
require_once '../includes/db.php';
require_once '../includes/user-auth.php';

// Already logged in
if (isUserLoggedIn()) {
    header('Location: ../index.html');
    exit();
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = htmlspecialchars(strip_tags(trim($_POST['full_name'] ?? '')));
    $email    = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone    = htmlspecialchars(strip_tags(trim($_POST['phone'] ?? '')));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Validate
    if (empty($fullName))  $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    // Check email exists
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        $pdo->prepare("
            INSERT INTO users (full_name, email, phone, password_hash)
            VALUES (?, ?, ?, ?)
        ")->execute([$fullName, $email, $phone, $hash]);

        $userId = $pdo->lastInsertId();

        // Auto login after signup
        loginUser([
            'id'        => $userId,
            'full_name' => $fullName,
            'email'     => $email
        ]);

        header('Location: ../index.html');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — Magari Center</title>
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

        <h2>Create Account</h2>
        <p class="auth-sub">Join thousands of customers finding their dream car</p>

        <?php if (!empty($errors)): ?>
            <div class="auth-alert error">
                <?php foreach ($errors as $e): ?>
                    <div>⚠️ <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="auth-field">
                <label>Full Name *</label>
                <input type="text" name="full_name"
                    value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                    placeholder="Enter your full name" required>
            </div>
            <div class="auth-field">
                <label>Email Address *</label>
                <input type="email" name="email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    placeholder="your@email.com" required>
            </div>
            <div class="auth-field">
                <label>Phone Number</label>
                <input type="tel" name="phone"
                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                    placeholder="+254 700 000 000">
            </div>
            <div class="auth-field">
                <label>Password *</label>
                <input type="password" name="password"
                    placeholder="Minimum 8 characters" required>
            </div>
            <div class="auth-field">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password"
                    placeholder="Repeat your password" required>
            </div>

            <button type="submit" class="auth-btn">Create Account →</button>
        </form>

        <!-- Google Sign Up -->
        <div class="auth-divider">
            <span></span><p>or continue with</p><span></span>
        </div>
        <a href="google-callback.php?action=signup" class="google-btn">
            <img src="https://www.google.com/favicon.ico" alt="Google" width="18">
            Sign up with Google
        </a>

        <p class="auth-switch">
            Already have an account? <a href="login.php">Sign In</a>
        </p>
        <p class="auth-switch">
            <a href="../index.html">← Back to Website</a>
        </p>
    </div>

</body>
</html>