<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

requireLogin();

$flash = getFlash();

$search = sanitize($_GET['search'] ?? '');
$filter = sanitize($_GET['filter'] ?? 'all');

$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND c.name LIKE ?";
    $params[] = "%$search%";
}
if ($filter === 'active') {
    $where .= " AND c.is_active = 1";
} elseif ($filter === 'hidden') {
    $where .= " AND c.is_active = 0";
}

$cars = $pdo->prepare("
    SELECT c.*, ci.image_path
    FROM cars c
    LEFT JOIN car_images ci ON c.id = ci.car_id AND ci.is_primary = 1
    $where
    ORDER BY c.created_at DESC
");
$cars->execute($params);
$cars = $cars->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin-dark.css">
</head>
<body>
<div class="admin-layout">
    <?php include 'partials/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-body">

            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <div class="table-card" style="padding:20px 24px;margin-bottom:20px;">
                <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Search cars..."
                        style="padding:9px 14px;border:1px solid #ddd;border-radius:8px;font-size:14px;outline:none;width:250px;">
                    <select name="filter"
                        style="padding:9px 14px;border:1px solid #ddd;border-radius:8px;font-size:14px;outline:none;">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Cars</option>
                        <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Active Only</option>
                        <option value="hidden" <?= $filter === 'hidden' ? 'selected' : '' ?>>Hidden Only</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="cars.php" class="btn btn-warning">Clear</a>
                    <a href="add-car.php" class="btn btn-success" style="margin-left:auto;">+ Add New Car</a>
                </form>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3>All Cars (<?= count($cars) ?>)</h3>
                </div>
                <?php if (empty($cars)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🚗</div>
                        <p>No cars found. <a href="add-car.php">Add your first car</a></p>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Year</th>
                            <th>Price</th>
                            <th>Condition</th>
                            <th>Status</th>
                            <th>Date Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cars as $car): ?>
                        <tr>
                            <td>
                                <?php if ($car['image_path']): ?>
                                    <img src="../<?= htmlspecialchars($car['image_path']) ?>"
                                         class="car-thumb" alt="">
                                <?php else: ?>
                                    <div style="width:60px;height:45px;background:#f0f0f0;border-radius:6px;display:flex;align-items:center;justify-content:center;">🚗</div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= htmlspecialchars($car['name']) ?></strong></td>
                            <td><?= $car['year'] ?></td>
                            <td><strong>Ksh <?= number_format($car['price'], 0) ?></strong></td>
                            <td><?= htmlspecialchars($car['condition_type']) ?></td>
                            <td>
                                <span class="badge <?= $car['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $car['is_active'] ? '✅ Active' : '🔒 Hidden' ?>
                                </span>
                            </td>
                            <td><?= date('d M Y', strtotime($car['created_at'])) ?></td>
                            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                <a href="edit-car.php?id=<?= $car['id'] ?>"
                                   class="btn btn-warning btn-sm">✏️ Edit</a>
                                <a href="delete-car.php?id=<?= $car['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this car? This cannot be undone.')">
                                   🗑️ Delete</a>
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