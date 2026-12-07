<?php
/**
 * Helper Functions - Magari Center
 */

function formatPrice($amount) {
    return 'Ksh ' . number_format($amount, 0, '.', ',');
}

function uploadCarImage($file, $carId) {
    $uploadDir = __DIR__ . '/../uploads/cars/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $maxSize = 5 * 1024 * 1024;

    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'error' => 'Only JPEG, PNG and WebP images are allowed.'];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'Image must be smaller than 5MB.'];
    }

    $extension   = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename    = 'car_' . $carId . '_' . uniqid() . '.' . strtolower($extension);
    $destination = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'path' => 'uploads/cars/' . $filename];
    }

    return ['success' => false, 'error' => 'Failed to upload image.'];
}

function deleteCarImage($imagePath) {
    $fullPath = __DIR__ . '/../' . $imagePath;
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }
}

function generateCarsJSON($pdo) {
    $stmt = $pdo->query("
        SELECT c.*, GROUP_CONCAT(ci.image_path ORDER BY ci.is_primary DESC, ci.id ASC) as images
        FROM cars c
        LEFT JOIN car_images ci ON c.id = ci.car_id
        WHERE c.is_active = 1
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");

    $cars = $stmt->fetchAll();

    $formatted = array_map(function($car) {
        $images = $car['images'] ? explode(',', $car['images']) : [];
        return [
            'id'          => (int)$car['id'],
            'name'        => $car['name'],
            'condition'   => $car['condition_type'],
            'bodyType'    => $car['body_type'],
            'engine'      => $car['engine'],
            'fuel'        => $car['fuel'],
            'transmission'=> $car['transmission'],
            'drive'       => $car['drive'],
            'mileage'     => $car['mileage'],
            'price'       => number_format((float)$car['price'], 0, '.', ','),
            'year'        => (int)$car['year'],
            'description' => $car['description'],
            'is_featured' => (bool)$car['is_featured'],
            'images'      => $images
        ];
    }, $cars);

    $jsonPath = __DIR__ . '/../api/cars.json';
    file_put_contents($jsonPath, json_encode($formatted, JSON_PRETTY_PRINT));

    return $formatted;
}