<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

requireLogin();

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');

    $currentPassword = $_POST['current_password'] ?? '';
    $newUsername     = sanitize($_POST['new_username'] ?? '');
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Get current admin data
    $adminStmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $adminStmt->execute([$_SESSION['admin_id']]);
    $admin = $adminStmt->fetch();

    if (!$admin) {
        $errors[] = 'Admin account could not be found.';
    } else {

        if (!password_verify($currentPassword, $admin['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }

        if (empty($newUsername)) {
            $errors[] = 'Username cannot be empty.';
        } elseif ($newUsername !== $admin['username']) {

            $exists = $pdo->prepare("
                SELECT id 
                FROM admin_users 
                WHERE username = ? AND id != ?
            ");

            $exists->execute([
                $newUsername,
                $_SESSION['admin_id']
            ]);

            if ($exists->fetch()) {
                $errors[] = 'That username is already taken.';
            }
        }

        if (!empty($newPassword)) {

            if (strlen($newPassword) < 8) {
                $errors[] = 'New password must be at least 8 characters.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'New passwords do not match.';
            }
            if (!preg_match('/[A-Z]/', $newPassword)) {
                $errors[] = 'Password must contain at least one uppercase letter.';
            }
            if (!preg_match('/[0-9]/', $newPassword)) {
                $errors[] = 'Password must contain at least one number.';
            }
            if (!preg_match('/[\W]/', $newPassword)) {
                $errors[] = 'Password must contain at least one special character (!@#$%).';
            }
        }

        if (empty($errors)) {

            if (!empty($newPassword)) {

                $hash = password_hash(
                    $newPassword,
                    PASSWORD_BCRYPT,
                    ['cost' => 10]
                );
                $update = $pdo->prepare("
                    UPDATE admin_users
                    SET username = ?, password_hash = ?
                    WHERE id = ?
                ");
                $update->execute([
                    $newUsername,
                    $hash,
                    $_SESSION['admin_id']
                ]);
            } else {

                $update = $pdo->prepare("
                    UPDATE admin_users
                    SET username = ?
                    WHERE id = ?
                ");
                $update->execute([
                    $newUsername,
                    $_SESSION['admin_id']
                ]);
            }

            $_SESSION['admin_user'] = $newUsername;

            $success = true;
        }
    }
}

$adminStmt = $pdo->prepare("
    SELECT * 
    FROM admin_users 
    WHERE id = ?
");

$adminStmt->execute([
    $_SESSION['admin_id']
]);

$admin = $adminStmt->fetch();


$csrf = generateCSRF();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet"
          href="css/admin.css">
    <link rel="stylesheet" href="css/admin-dark.css">
</head>
<body>

<div class="admin-layout">

    <?php include 'partials/sidebar.php'; ?>

    <div class="main-content">


        <div class="page-body">


            <?php if ($success): ?>

                <div class="alert alert-success">

                    ✅ Credentials updated successfully!

                    <?php if (!empty($newPassword)): ?>

                        Please use your new password next time you log in.

                    <?php endif; ?>

                </div>

            <?php endif; ?>


            <?php if (!empty($errors)): ?>

                <div class="alert alert-error">

                    <?php foreach ($errors as $e): ?>

                        <div>
                            ⚠️ <?= htmlspecialchars($e) ?>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <div class="form-card"
                 style="max-width:560px;">

                <h3>
                    Change Username & Password
                </h3>


                <form method="POST"
                      action="change-password.php">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($csrf) ?>">



                    <div style="
                        background:#f8f8f8;
                        border-radius:10px;
                        padding:16px;
                        margin-bottom:24px;
                    ">

                        <p style="
                            font-size:13px;
                            color:#777;
                            margin-bottom:6px;
                        ">
                            Current username
                        </p>

                        <p style="
                            font-size:16px;
                            font-weight:bold;
                            color:#1a1a2e;
                        ">

                            <?= htmlspecialchars($admin['username']) ?>

                        </p>

                    </div>



                    <div class="form-group">

                        <label>
                            Current Password *
                        </label>

                        <input
                            type="password"
                            name="current_password"
                            placeholder="Enter your current password"
                            autocomplete="current-password"
                            required
                        >

                        <span style="
                            font-size:12px;
                            color:#999;
                        ">

                            Required to confirm your identity

                        </span>

                    </div>


                    <div class="form-group">

                        <label>
                            New Username *
                        </label>

                        <input
                            type="text"
                            name="new_username"
                            value="<?= htmlspecialchars(
                                $_POST['new_username']
                                ?? $admin['username']
                            ) ?>"
                            placeholder="Enter new username"
                            autocomplete="username"
                            required
                        >

                    </div>


                    <hr style="
                        border:none;
                        border-top:1px solid #eee;
                        margin:20px 0;
                    ">


                    <p style="
                        font-size:13px;
                        color:#999;
                        margin-bottom:16px;
                    ">

                        Leave password fields empty if you only
                        want to change the username.

                    </p>



                    <div class="form-group">

                        <label>
                            New Password
                        </label>

                        <input
                            type="password"
                            name="new_password"
                            placeholder="Enter new password (leave blank to keep current)"
                            autocomplete="new-password"
                        >

                    </div>



                    <div class="form-group">

                        <label>
                            Confirm New Password
                        </label>

                        <input
                            type="password"
                            name="confirm_password"
                            placeholder="Confirm new password"
                            autocomplete="new-password"
                        >

                    </div>



                    <div style="
                        background:#fffbf0;
                        border:1px solid #ffe0b2;
                        border-radius:8px;
                        padding:14px;
                        margin-bottom:20px;
                        font-size:13px;
                        color:#777;
                    ">

                        <strong style="color:#f57c00;">
                            Password requirements:
                        </strong>

                        <ul style="
                            margin-top:8px;
                            padding-left:18px;
                            line-height:2;
                        ">

                            <li>
                                Minimum 8 characters
                            </li>

                            <li>
                                At least one uppercase letter (A-Z)
                            </li>

                            <li>
                                At least one number (0-9)
                            </li>

                            <li>
                                At least one special character (!@#$%)
                            </li>

                        </ul>

                    </div>



                    <div class="form-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Save Changes

                        </button>

                        <a
                            href="index.php"
                            class="btn btn-danger"
                        >

                            Cancel

                        </a>

                    </div>

                </form>

            </div>




            <div class="form-card"
                 style="
                    max-width:560px;
                    margin-top:24px;
                 ">

                <h3>
                    Security Question
                </h3>


                <p style="
                    color:#777;
                    font-size:13px;
                    margin-bottom:20px;
                ">

                    This is used to recover your account if
                    you forget your password.

                </p>


                <form
                    method="POST"
                    action="set-security-question.php"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(generateCSRF()) ?>"
                    >



                    <div class="form-group">

                        <label>
                            Security Question
                        </label>

                        <select
                            name="security_question"
                            required
                        >

                            <option value="">
                                -- Choose a question --
                            </option>


                            <option value="What is the name of your first car?"
                                <?= ($admin['security_question'] ?? '') ===
                                    'What is the name of your first car?'
                                    ? 'selected'
                                    : '' ?>>

                                What is the name of your first car?

                            </option>


                            <option value="What is your mother's maiden name?"
                                <?= ($admin['security_question'] ?? '') ===
                                    "What is your mother's maiden name?"
                                    ? 'selected'
                                    : '' ?>>

                                What is your mother's maiden name?

                            </option>


                            <option value="What was the name of your first school?"
                                <?= ($admin['security_question'] ?? '') ===
                                    'What was the name of your first school?'
                                    ? 'selected'
                                    : '' ?>>

                                What was the name of your first school?

                            </option>


                            <option value="What is the name of your hometown?"
                                <?= ($admin['security_question'] ?? '') ===
                                    'What is the name of your hometown?'
                                    ? 'selected'
                                    : '' ?>>

                                What is the name of your hometown?

                            </option>


                            <option value="What was your childhood nickname?"
                                <?= ($admin['security_question'] ?? '') ===
                                    'What was your childhood nickname?'
                                    ? 'selected'
                                    : '' ?>>

                                What was your childhood nickname?

                            </option>

                        </select>

                    </div>




                    <div class="form-group">

                        <label>
                            Your Answer
                        </label>

                        <input
                            type="text"
                            name="security_answer"
                            placeholder="Enter your answer"
                            autocomplete="off"
                            required
                        >

                        <?php if (!empty($admin['security_question'])): ?>

                            <span style="
                                font-size:12px;
                                color:#999;
                            ">

                                A security question is already configured.
                                Enter a new answer to replace it.

                            </span>

                        <?php endif; ?>

                    </div>




                    <div class="form-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Save Security Question

                        </button>

                    </div>

                </form>

            </div>


        </div>

    </div>

</div>

</body>

</html>