<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

$imgId = intval($_GET['img'] ?? 0);
$carId = intval($_GET['car'] ?? 0);

if ($imgId && $carId) {
    $pdo->prepare("UPDATE car_images SET is_primary = 0 WHERE car_id = ?")
        ->execute([$carId]);

    $pdo->prepare("UPDATE car_images SET is_primary = 1 WHERE id = ? AND car_id = ?")
        ->execute([$imgId, $carId]);

    generateCarsJSON($pdo);

    setFlash('success', '✅ Main photo updated successfully!');
}

header("Location: edit-car.php?id={$carId}");
exit();