<?php
require_once '../includes/db.php';
require_once '../includes/user-auth.php';

header('Content-Type: application/json');

if (!isUserLoggedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['tracked' => false]);
    exit();
}

$carId = intval($_POST['car_id'] ?? 0);
$type  = $_POST['type'] ?? 'whatsapp';
$allowed = ['whatsapp', 'call', 'email', 'test_drive'];

if ($carId > 0 && in_array($type, $allowed)) {
    $pdo->prepare("INSERT INTO contact_events (user_id, car_id, event_type) VALUES (?, ?, ?)")
        ->execute([$_SESSION['user_id'], $carId, $type]);
}

echo json_encode(['tracked' => true]);