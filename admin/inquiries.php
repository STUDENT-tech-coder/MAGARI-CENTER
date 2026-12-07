<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

requireLogin();

// Mark inquiry as read if viewing it
if (isset($_GET['read']) && intval($_GET['read']) > 0) {
    $pdo->prepare("UPDATE inquiries SET is_read = 1 WHERE id = ?")
        ->execute([intval($_GET['read'])]);
    header('Location: inquiries.php');
    exit();
}

// Delete inquiry
if (isset($_GET['delete']) && intval($_GET['delete']) > 0) {
    $pdo->prepare("DELETE FROM inquiries WHERE id = ?")
        ->execute([intval($_GET['delete'])]);
    setFlash('success', 'Inquiry deleted.');
    header('Location: inquiries.php');
    exit();
}

$filter = sanitize($_GET['filter'] ?? 'all');
$where = "WHERE 1=1";
if ($filter === 'unread') $where .= " AND i.is_read = 0";
if ($filter === 'read')   $where .= " AND i.is_read = 1";

$inquiries = $pdo->query("
    SELECT i.*, c.name as car_name
    FROM inquiries i
    LEFT JOIN cars c ON i.car_id = c.id
    $where
    ORDER BY i.created_at DESC
")->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inquiries - Magari Center Admin</title>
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

            <!-- Filter -->
            <div class="table-card" style="padding:16px 24px;margin-bottom:20px;">
                <div style="display:flex;gap:10px;">
                    <a href="inquiries.php"
                       class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-warning' ?> btn-sm">
                       All
                    </a>
                    <a href="inquiries.php?filter=unread"
                       class="btn <?= $filter === 'unread' ? 'btn-primary' : 'btn-warning' ?> btn-sm">
                       Unread
                    </a>
                    <a href="inquiries.php?filter=read"
                       class="btn <?= $filter === 'read' ? 'btn-primary' : 'btn-warning' ?> btn-sm">
                       Read
                    </a>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3>Customer Inquiries (<?= count($inquiries) ?>)</h3>
                </div>
                <?php if (empty($inquiries)): ?>
                    <div class="empty-state" style="padding:40px;text-align:center;color:#666;">
                        <p>No inquiries yet.</p>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Car Interested In</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inquiries as $inq): ?>
                        <tr style="<?= !$inq['is_read'] ? 'background:#fffbf0;' : '' ?>">
                            <td><strong><?= htmlspecialchars($inq['customer_name'] ?? '—') ?></strong></td>
                            <td>
                                <?php if ($inq['customer_phone']): ?>
                                    <a href="tel:<?= htmlspecialchars($inq['customer_phone']) ?>"
                                       style="color:#d90429;">
                                       <?= htmlspecialchars($inq['customer_phone']) ?>
                                    </a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($inq['customer_email'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($inq['car_name'] ?? 'General Inquiry') ?></td>
                            <td style="max-width:200px;">
                                <?= htmlspecialchars(substr($inq['message'] ?? '', 0, 80)) ?>
                                <?= strlen($inq['message'] ?? '') > 80 ? '...' : '' ?>
                            </td>
                            <td><?= date('d M Y H:i', strtotime($inq['created_at'])) ?></td>
                            <td>
                                <span class="badge <?= $inq['is_read'] ? 'badge-read' : 'badge-new' ?>">
                                    <?= $inq['is_read'] ? 'Read' : '🔔 New' ?>
                                </span>
                            </td>
                            <td style="display:flex;gap:6px;">
                                <?php if (!$inq['is_read']): ?>
                                    <a href="?read=<?= $inq['id'] ?>"
                                       class="btn btn-success btn-sm">✓ Mark Read</a>
                                <?php endif; ?>
                                <?php if ($inq['customer_phone']): ?>
                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $inq['customer_phone']) ?>"
                                       target="_blank"
                                       class="btn btn-success btn-sm"> WhatsApp</a>
                                <?php endif; ?>
                                <a href="?delete=<?= $inq['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete this inquiry?')">🗑️</a>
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