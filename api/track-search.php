<?php
require_once '../includes/db.php';
require_once '../includes/user-auth.php';

header('Content-Type: application/json');

if (!isUserLoggedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['saved' => false, 'reason' => 'not logged in or not POST']);
    exit();
}

$query   = substr(trim($_POST['query'] ?? ''), 0, 255);
$filters = $_POST['filters'] ?? '{}';
$results = intval($_POST['results'] ?? 0);

$decoded = json_decode($filters, true);
if (!is_array($decoded)) {
    $decoded = [];
}

// Drop empty filter values so only real filters are stored
$decoded = array_filter($decoded, fn($v) => $v !== '' && $v !== 0 && $v !== null);

// Don't save a completely empty search
if ($query === '' && empty($decoded)) {
    echo json_encode(['saved' => false, 'reason' => 'empty search']);
    exit();
}

try {
    $pdo->prepare("
        INSERT INTO search_history (user_id, query, filters, results_count)
        VALUES (?, ?, ?, ?)
    ")->execute([$_SESSION['user_id'], $query, json_encode($decoded), $results]);

    echo json_encode(['saved' => true]);
} catch (PDOException $e) {
    error_log('track-search error: ' . $e->getMessage());
    echo json_encode(['saved' => false, 'reason' => 'db error']);
}