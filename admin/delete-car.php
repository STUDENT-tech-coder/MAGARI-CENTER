<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Get car name for message
    $car = $pdo->prepare("SELECT name FROM cars WHERE id = ?");
    $car->execute([$id]);
    $car = $car->fetch();

    if ($car) {
        // Get all images to delete from server
        $images = $pdo->prepare("SELECT image_path FROM car_images WHERE car_id = ?");
        $images->execute([$id]);
        foreach ($images->fetchAll() as $img) {
            deleteCarImage($img['image_path']);
        }

        // Delete car (images delete automatically via CASCADE)
        $pdo->prepare("DELETE FROM cars WHERE id = ?")->execute([$id]);

        // Regenerate frontend JSON
        generateCarsJSON($pdo);

        setFlash('success', "✅ Car '{$car['name']}' deleted successfully.");
    } else {
        setFlash('error', "Car not found.");
    }
} else {
    setFlash('error', "Invalid car ID.");
}

header('Location: cars.php');
exit();