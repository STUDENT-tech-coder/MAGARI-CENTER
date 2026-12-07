<?php
require_once '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$carId    = intval($_POST['car_id'] ?? 0) ?: null;
$name     = htmlspecialchars(strip_tags(trim($_POST['name'] ?? '')));
$phone    = htmlspecialchars(strip_tags(trim($_POST['phone'] ?? '')));
$email    = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$message  = htmlspecialchars(strip_tags(trim($_POST['message'] ?? '')));

if (empty($name) || empty($message)) {
    echo json_encode(['success' => false, 'error' => 'Name and message are required']);
    exit();
}

$stmt = $pdo->prepare("
    INSERT INTO inquiries (car_id, customer_name, customer_phone, customer_email, message)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$carId, $name, $phone, $email, $message]);

echo json_encode(['success' => true, 'message' => 'Inquiry saved successfully']);