<?php
require_once '../includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$stmt = $pdo->query("
    SELECT
        c.id,
        c.name,
        c.condition_type,
        c.body_type,
        c.engine,
        c.fuel,
        c.transmission,
        c.drive,
        c.mileage,
        c.price,
        c.year,
        c.description,
        c.is_featured,
        GROUP_CONCAT(ci.image_path ORDER BY ci.is_primary DESC, ci.id ASC) as images
    FROM cars c
    LEFT JOIN car_images ci ON c.id = ci.car_id
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY c.created_at DESC
");

$cars = $stmt->fetchAll();

$formatted = array_map(function($car) {
    $images = $car['images']
        ? explode(',', $car['images'])
        : ['images/magaricenter.jpeg'];

    return [
        'id'          => (int)$car['id'],
        'name'        => $car['name'],
        'condition'   => $car['condition_type'],
        'bodyType'    => $car['body_type'] ?? 'SUV',
        'engine'      => $car['engine'] ?? '',
        'fuel'        => $car['fuel'] ?? '',
        'transmission'=> $car['transmission'] ?? '',
        'drive'       => $car['drive'] ?? '',
        'mileage'     => $car['mileage'] ?? '',
        'price'       => number_format((float)$car['price'], 0, '.', ','),
        'year'        => (int)$car['year'],
        'description' => $car['description'] ?? '',
        'is_featured' => (bool)$car['is_featured'],
        'images'      => $images
    ];
}, $cars);

echo json_encode($formatted);