<?php

require_once '../includes/db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit();
}

$page = isset($_POST['page']) ? trim($_POST['page']) : '';
$carId = isset($_POST['car_id']) && is_numeric($_POST['car_id']) ? (int)$_POST['car_id'] : null;

$allowedPages = ['home', 'inventory', 'car-detail', 'about', 'contact', 'finance'];
if (!in_array($page, $allowedPages, true)) {
    exit(); 
}

try {
    $stmt = $pdo->prepare("INSERT INTO page_views (page, car_id) VALUES (?, ?)");
    $stmt->execute([$page, $carId]);
} catch (PDOException $e) {
    
    error_log("track-visit error: " . $e->getMessage());
}

http_response_code(204); 