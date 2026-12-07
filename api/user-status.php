<?php
require_once '../includes/user-auth.php';

header('Content-Type: application/json');

if (isUserLoggedIn()) {
    echo json_encode([
        'loggedIn' => true,
        'name'     => $_SESSION['user_name'] ?? 'User',
    ]);
} else {
    echo json_encode(['loggedIn' => false]);
}