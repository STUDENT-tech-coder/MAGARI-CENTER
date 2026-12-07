<?php
require_once '../includes/db.php';

header('Content-Type: application/json');

function fail($msg) {
    echo json_encode(['success' => false, 'error' => $msg]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request.');

// Honeypot: real people never fill this hidden field
if (!empty($_POST['website'])) fail('Invalid request.');

$name  = trim(strip_tags($_POST['name'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$notes = trim(strip_tags($_POST['notes'] ?? ''));
$carId = (int)($_POST['car_id'] ?? 0);
$date  = $_POST['date'] ?? '';
$time  = $_POST['time'] ?? '';

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) fail('Please enter your full name.');
if (!preg_match('/^\+?[0-9\s\-]{9,15}$/', $phone)) fail('Please enter a valid phone number.');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email address.');
$notes = mb_substr($notes, 0, 500);

// Date rules
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) fail('Please choose a valid date.');
$today = new DateTime('today');
$max   = (new DateTime('today'))->modify('+60 days');
if ($d < $today) fail('Please choose today or a future date.');
if ($d > $max)   fail('Bookings can be made up to 60 days ahead.');

$dow = (int)$d->format('N'); // 1=Mon ... 7=Sun
if ($dow === 7) fail('We are closed on Sundays. Please pick another day.');

// Time slots: Mon-Fri 08:00-17:00, Sat 08:00-15:00 (hourly, last slot starts 1 hour before closing)
$lastHour = ($dow === 6) ? 15 : 17;
$slots = [];
for ($h = 8; $h <= $lastHour; $h++) $slots[] = sprintf('%02d:00', $h);
if (!in_array($time, $slots, true)) fail('Please choose an available time slot.');

// Cannot book a time that has already passed today
if ($d == $today && strtotime($date . ' ' . $time) <= time()) fail('That time has already passed.');

// Car must exist (optional)
if ($carId > 0) {
    $q = $pdo->prepare("SELECT id FROM cars WHERE id = ? AND is_active = 1");
    $q->execute([$carId]);
    if (!$q->fetch()) fail('That vehicle is no longer available.');
} else {
    $carId = null;
}

// Limit abuse: max 3 open bookings per phone number
$q = $pdo->prepare("SELECT COUNT(*) FROM test_drives WHERE customer_phone = ? AND status IN ('pending','confirmed') AND preferred_date >= CURDATE()");
$q->execute([$phone]);
if ((int)$q->fetchColumn() >= 3) fail('You already have several upcoming bookings. Please call us to arrange more.');

// Max 2 bookings per slot
$q = $pdo->prepare("SELECT COUNT(*) FROM test_drives WHERE preferred_date = ? AND preferred_time = ? AND status IN ('pending','confirmed')");
$q->execute([$date, $time]);
if ((int)$q->fetchColumn() >= 2) fail('That slot is full. Please choose another time.');

try {
    $pdo->prepare("
        INSERT INTO test_drives (car_id, customer_name, customer_phone, customer_email, preferred_date, preferred_time, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ")->execute([$carId, $name, $phone, $email ?: null, $date, $time, $notes ?: null]);

    echo json_encode(['success' => true, 'ref' => (int)$pdo->lastInsertId()]);
} catch (PDOException $e) {
    error_log('Test drive booking error: ' . $e->getMessage());
    fail('Something went wrong. Please try again or call us.');
}