<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');

    $question = sanitize($_POST['security_question'] ?? '');
    $answer   = sanitize(strtolower(trim($_POST['security_answer'] ?? '')));

    if (!empty($question) && !empty($answer)) {
        $pdo->prepare("
            UPDATE admin_users
            SET security_question = ?, security_answer = ?
            WHERE id = ?
        ")->execute([$question, $answer, $_SESSION['admin_id']]);

        setFlash('success', '✅ Security question saved successfully!');
    } else {
        setFlash('error', 'Please fill in both fields.');
    }
}

header('Location: change-password.php');
exit();