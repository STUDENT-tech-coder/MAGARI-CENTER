<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

requireLogin();

// Update status / delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($id > 0) {
        if (in_array($action, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            $pdo->prepare("UPDATE test_drives SET status = ? WHERE id = ?")->execute([$action, $id]);
            setFlash('success', 'Booking marked as ' . $action . '.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM test_drives WHERE id = ?")->execute([$id]);
            setFlash('success', 'Booking deleted.');
        }
    }
    header('Location: test-drives.php' . (isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : ''));
    exit();
}

$filter = $_GET['filter'] ?? 'upcoming';
$where = "1=1";
if ($filter === 'upcoming')  $where = "t.preferred_date >= CURDATE() AND t.status IN ('pending','confirmed')";
if ($filter === 'pending')   $where = "t.status = 'pending'";
if ($filter === 'confirmed') $where = "t.status = 'confirmed'";
if ($filter === 'past')      $where = "t.preferred_date < CURDATE() OR t.status IN ('completed','cancelled')";

$rows = $pdo->query("
    SELECT t.*, c.name AS car_name, c.year AS car_year
    FROM test_drives t LEFT JOIN cars c ON c.id = t.car_id
    WHERE $where
    ORDER BY t.preferred_date ASC, t.preferred_time ASC
")->fetchAll();

$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM test_drives WHERE status='pending'")->fetchColumn();
$flash = getFlash();
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Drives - Magari Center Admin</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin-dark.css">
</head>
<body>
<div class="admin-layout">
    <?php include 'partials/sidebar.php'; ?>
    <div class="main-content">
        <?php include 'partials/navbar.php'; ?>
        <div class="page-body">

            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>

            <div class="table-card" style="padding:16px 24px;margin-bottom:20px;">
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <?php foreach (['upcoming' => 'Upcoming', 'pending' => 'Pending (' . $pendingCount . ')', 'confirmed' => 'Confirmed', 'past' => 'Past / Closed', 'all' => 'All'] as $k => $label): ?>
                        <a href="?filter=<?= $k ?>" class="btn <?= $filter === $k ? 'btn-primary' : 'btn-warning' ?> btn-sm"><?= $label ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header"><h3>Test Drive Bookings (<?= count($rows) ?>)</h3></div>

                <?php if (!$rows): ?>
                    <div class="empty-state"><p>No bookings here yet.</p></div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr><th>Customer</th><th>Vehicle</th><th>Date</th><th>Time</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r):
                        $badge = ['pending' => 'badge-new', 'confirmed' => 'badge-active', 'completed' => 'badge-read', 'cancelled' => 'badge-inactive'][$r['status']];
                        $waNumber = preg_replace('/\D/', '', $r['customer_phone']);
                        if (strpos($waNumber, '0') === 0) $waNumber = '254' . substr($waNumber, 1);
                        $waText = rawurlencode('Hello ' . $r['customer_name'] . ', this is Magari Center. Your test drive for the ' .
                            ($r['car_name'] ?? 'vehicle') . ' on ' . date('D d M', strtotime($r['preferred_date'])) .
                            ' at ' . $r['preferred_time'] . ' is confirmed. See you then!');
                    ?>
                        <tr>
                            <td data-label="Customer">
                                <strong><?= htmlspecialchars($r['customer_name']) ?></strong><br>
                                <a href="tel:<?= htmlspecialchars($r['customer_phone']) ?>"><?= htmlspecialchars($r['customer_phone']) ?></a>
                                <?php if ($r['notes']): ?><br><small><?= htmlspecialchars($r['notes']) ?></small><?php endif; ?>
                            </td>
                            <td data-label="Vehicle"><?= $r['car_name'] ? htmlspecialchars($r['car_year'] . ' ' . $r['car_name']) : '—' ?></td>
                            <td data-label="Date"><?= date('D, d M Y', strtotime($r['preferred_date'])) ?></td>
                            <td data-label="Time"><?= htmlspecialchars($r['preferred_time']) ?></td>
                            <td data-label="Status"><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
                            <td class="td-actions" style="display:flex;gap:6px;flex-wrap:wrap;">
                                <?php foreach (['confirmed' => 'Confirm', 'completed' => 'Done', 'cancelled' => 'Cancel'] as $act => $lab):
                                    if ($r['status'] === $act) continue; ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="action" value="<?= $act ?>">
                                        <button class="btn <?= $act === 'cancelled' ? 'btn-danger' : 'btn-success' ?> btn-sm"><?= $lab ?></button>
                                    </form>
                                <?php endforeach; ?>
                                <a class="btn btn-success btn-sm" target="_blank" rel="noopener"
                                   href="https://wa.me/<?= $waNumber ?>?text=<?= $waText ?>">WhatsApp</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this booking?')">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>