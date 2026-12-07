<?php
require_once '../includes/db.php';
require_once '../includes/user-auth.php';

header('Content-Type: application/json');

if (!isUserLoggedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['tracked' => false]);
    exit();
}

$carId    = intval($_POST['car_id'] ?? 0);
$duration = max(0, min(intval($_POST['duration'] ?? 0), 3600));
$userId   = $_SESSION['user_id'];

if ($carId <= 0) {
    echo json_encode(['tracked' => false]);
    exit();
}

// Make sure the car exists
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ? AND is_active = 1");
$stmt->execute([$carId]);
$car = $stmt->fetch();

if (!$car) {
    echo json_encode(['tracked' => false]);
    exit();
}

$pdo->prepare("INSERT INTO car_views (user_id, car_id, view_duration) VALUES (?, ?, ?)")
    ->execute([$userId, $carId, $duration]);

// Learn from this view
updateUserPreferences($pdo, $userId, $car);

echo json_encode(['tracked' => true]);