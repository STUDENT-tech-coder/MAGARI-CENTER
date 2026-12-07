<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

requireLogin();

/* ── Stats ── */
$totalCars       = (int)$pdo->query("SELECT COUNT(*) FROM cars WHERE is_active = 1")->fetchColumn();
$totalAll        = (int)$pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
$totalInquiries  = (int)$pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
$unreadInquiries = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE is_read = 0")->fetchColumn();

$totalUsers = 0; $totalViews = 0;
try {
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalViews = (int)$pdo->query("SELECT COUNT(*) FROM car_views")->fetchColumn();
} catch (PDOException $e) { /* user tables not created yet */ }

$handledPct = $totalInquiries > 0 ? round((($totalInquiries - $unreadInquiries) / $totalInquiries) * 100) : 100;
$livePct    = $totalAll > 0 ? round(($totalCars / $totalAll) * 100) : 0;

/* ── Inquiries per month (last 6 months) ── */
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-$i month"));
    $months[$key] = ['label' => date('M', strtotime("-$i month")), 'inq' => 0, 'cars' => 0];
}
$rows = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) n
    FROM inquiries WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY ym
")->fetchAll();
foreach ($rows as $r) if (isset($months[$r['ym']])) $months[$r['ym']]['inq'] = (int)$r['n'];
$rows = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) n
    FROM cars WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY ym
")->fetchAll();
foreach ($rows as $r) if (isset($months[$r['ym']])) $months[$r['ym']]['cars'] = (int)$r['n'];

/* ── Car views per day (last 7 days) ── */
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i day"))] = ['label' => date('D', strtotime("-$i day")), 'n' => 0];
}
try {
    $rows = $pdo->query("
        SELECT DATE(created_at) d, COUNT(*) n FROM car_views
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY d
    ")->fetchAll();
    foreach ($rows as $r) if (isset($days[$r['d']])) $days[$r['d']]['n'] = (int)$r['n'];
} catch (PDOException $e) {}

/* ── Most viewed cars ── */
$topCars = [];
try {
    $topCars = $pdo->query("
        SELECT c.id, c.name, c.year, c.price, c.is_active, ci.image_path,
               COUNT(v.id) AS views
        FROM cars c
        LEFT JOIN car_views v ON v.car_id = c.id
        LEFT JOIN car_images ci ON ci.car_id = c.id AND ci.is_primary = 1
        GROUP BY c.id
        ORDER BY views DESC, c.created_at DESC
        LIMIT 5
    ")->fetchAll();
} catch (PDOException $e) {
    $topCars = $pdo->query("
        SELECT c.id, c.name, c.year, c.price, c.is_active, ci.image_path, 0 AS views
        FROM cars c LEFT JOIN car_images ci ON ci.car_id = c.id AND ci.is_primary = 1
        ORDER BY c.created_at DESC LIMIT 5
    ")->fetchAll();
}
$maxViews = 1;
foreach ($topCars as $t) $maxViews = max($maxViews, (int)$t['views']);

/* ── Latest inquiries ── */
$recentInquiries = $pdo->query("
    SELECT i.*, c.name AS car_name
    FROM inquiries i LEFT JOIN cars c ON i.car_id = c.id
    ORDER BY i.created_at DESC LIMIT 5
")->fetchAll();

$flash = getFlash();
$adminName = $_SESSION['admin_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Magari Center Admin</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin-dark.css">
    <link rel="stylesheet" href="css/admin-vision.css">
</head>
<body>
<div class="admin-layout">

    <?php include 'partials/sidebar.php'; ?>

    <div class="main-content">
        

        <div class="page-body">

            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <!-- SVG gradient used by both gauges -->
            <svg width="0" height="0" style="position:absolute">
                <defs>
                    <linearGradient id="gaugeGrad" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0%" stop-color="#0075ff"/>
                        <stop offset="100%" stop-color="#21d4fd"/>
                    </linearGradient>
                </defs>
            </svg>

            <div class="v-grid">

                <!-- ROW 1: stat cards -->
                <div class="v-card v-stat">
                    <div><small>Active Listings</small><strong><?= $totalCars ?><em><?= $livePct ?>%</em></strong></div>
                    <div class="v-ico">🚗</div>
                </div>
                <div class="v-card v-stat">
                    <div><small>Registered Users</small><strong><?= $totalUsers ?></strong></div>
                    <div class="v-ico">👥</div>
                </div>
                <div class="v-card v-stat">
                    <div><small>Total Inquiries</small><strong><?= $totalInquiries ?></strong></div>
                    <div class="v-ico">✉️</div>
                </div>
                <div class="v-card v-stat">
                    <div>
                        <small>Unread Messages</small>
                        <strong><?= $unreadInquiries ?>
                            <?php if ($unreadInquiries > 0): ?><em class="down">needs reply</em><?php endif; ?>
                        </strong>
                    </div>
                    <div class="v-ico">🔔</div>
                </div>

                <!-- ROW 2: welcome + gauges -->
                <div class="v-card v-welcome">
                    <div>
                        <p>Welcome back,</p>
                        <h2><?= htmlspecialchars($adminName) ?></h2>
                        <p>You have <?= $unreadInquiries ?> unread message(s) and <?= $totalCars ?> live vehicle(s).<br>
                           Total car views so far: <?= $totalViews ?>.</p>
                    </div>
                    <a href="add-car.php">Add a new car →</a>
                </div>

                <div class="v-card v-gauge-card">
                    <h3>Inquiries Handled</h3>
                    <div class="v-sub">Share of messages already read</div>
                    <div class="v-gauge">
                        <svg viewBox="0 0 180 100">
                            <path class="bg" pathLength="100" d="M 15 92 A 75 75 0 0 1 165 92"/>
                            <path class="fg" pathLength="100" stroke-dasharray="<?= $handledPct ?> 100" d="M 15 92 A 75 75 0 0 1 165 92"/>
                        </svg>
                        <div class="v-gauge-value"><strong><?= $handledPct ?>%</strong><span>replied / read</span></div>
                    </div>
                    <div class="v-gauge-foot"><span>0%</span><span><?= $totalInquiries - $unreadInquiries ?> of <?= $totalInquiries ?></span><span>100%</span></div>
                </div>

                <div class="v-card v-gauge-card">
                    <h3>Stock Live</h3>
                    <div class="v-sub">Cars visible on the website</div>
                    <div class="v-gauge">
                        <svg viewBox="0 0 180 100">
                            <path class="bg" pathLength="100" d="M 15 92 A 75 75 0 0 1 165 92"/>
                            <path class="fg" pathLength="100" stroke-dasharray="<?= $livePct ?> 100" d="M 15 92 A 75 75 0 0 1 165 92"/>
                        </svg>
                        <div class="v-gauge-value"><strong><?= $livePct ?>%</strong><span>of inventory</span></div>
                    </div>
                    <div class="v-gauge-foot"><span>0%</span><span><?= $totalCars ?> of <?= $totalAll ?></span><span>100%</span></div>
                </div>

                <!-- ROW 3: charts -->
                <div class="v-card v-chart-main">
                    <h3>Inquiries Overview</h3>
                    <div class="v-sub">Messages vs. cars added, <b>last 6 months</b></div>
                    <div class="v-chart-box"><canvas id="areaChart"></canvas></div>
                </div>

                <div class="v-card v-chart-side">
                    <div class="v-chart-box side"><canvas id="barChart"></canvas></div>
                    <h3 style="margin-top:16px;">Car Views</h3>
                    <div class="v-sub">Logged-in visitors, <b>last 7 days</b></div>
                    <div class="v-mini-stats">
                        <div class="v-mini"><small><i>🚗</i>Cars</small><strong><?= $totalAll ?></strong><div class="bar"><span style="width:70%"></span></div></div>
                        <div class="v-mini"><small><i>👥</i>Users</small><strong><?= $totalUsers ?></strong><div class="bar"><span style="width:45%"></span></div></div>
                        <div class="v-mini"><small><i>👁</i>Views</small><strong><?= $totalViews ?></strong><div class="bar"><span style="width:60%"></span></div></div>
                        <div class="v-mini"><small><i>✉</i>Inquiries</small><strong><?= $totalInquiries ?></strong><div class="bar"><span style="width:35%"></span></div></div>
                    </div>
                </div>

                <!-- ROW 4: table + timeline -->
                <div class="v-card v-table-card">
                    <a class="v-link" href="cars.php">All cars →</a>
                    <h3>Most Viewed Cars</h3>
                    <div class="v-sub">Ranked by views from logged-in users</div>
                    <?php if (empty($topCars)): ?>
                        <p style="color:#a0aec0;font-size:13px;">No cars yet. <a href="add-car.php" style="color:#21d4fd;">Add your first car</a></p>
                    <?php else: ?>
                    <div style="overflow-x:auto;">
                    <table class="v-table">
                        <thead><tr><th>Car</th><th>Price</th><th>Status</th><th>Views</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($topCars as $car): $pct = round(((int)$car['views'] / $maxViews) * 100); ?>
                            <tr>
                                <td>
                                    <div class="cname">
                                        <?php if ($car['image_path']): ?>
                                            <img src="../<?= htmlspecialchars($car['image_path']) ?>" alt="">
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($car['name']) ?> <small style="color:#a0aec0;font-weight:normal;">· <?= (int)$car['year'] ?></small></span>
                                    </div>
                                </td>
                                <td>Ksh <?= number_format($car['price'], 0) ?></td>
                                <td><span class="badge <?= $car['is_active'] ? 'badge-active' : 'badge-inactive' ?>"><?= $car['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                                <td>
                                    <?= (int)$car['views'] ?>
                                    <div class="v-progress"><span style="width:<?= $pct ?>%"></span></div>
                                </td>
                                <td><a href="edit-car.php?id=<?= (int)$car['id'] ?>" class="btn btn-warning btn-sm">Edit</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="v-card v-timeline-card">
                    <a class="v-link" href="inquiries.php">View all →</a>
                    <h3>Latest Inquiries</h3>
                    <div class="v-sub"><b><?= $unreadInquiries ?> unread</b> messages</div>
                    <?php if (empty($recentInquiries)): ?>
                        <p style="color:#a0aec0;font-size:13px;">No inquiries yet.</p>
                    <?php else: ?>
                    <ul class="v-timeline">
                        <?php foreach ($recentInquiries as $inq): ?>
                        <li>
                            <span class="v-dot <?= $inq['is_read'] ? '' : 'new' ?>"></span>
                            <div>
                                <b><?= htmlspecialchars($inq['customer_name'] ?? 'Customer') ?> — <?= htmlspecialchars($inq['car_name'] ?? 'General inquiry') ?></b>
                                <small><?= date('d M Y, H:i', strtotime($inq['created_at'])) ?> · <?= htmlspecialchars(mb_strimwidth($inq['message'] ?? '', 0, 40, '…')) ?></small>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const months = <?= json_encode(array_values($months)) ?>;
    const days   = <?= json_encode(array_values($days)) ?>;

    Chart.defaults.color = '#a0aec0';
    Chart.defaults.font.family = 'Arial, sans-serif';

    // Area chart
    const ctx = document.getElementById('areaChart').getContext('2d');
    const g1 = ctx.createLinearGradient(0, 0, 0, 260);
    g1.addColorStop(0, 'rgba(0,117,255,0.55)'); g1.addColorStop(1, 'rgba(0,117,255,0.02)');
    const g2 = ctx.createLinearGradient(0, 0, 0, 260);
    g2.addColorStop(0, 'rgba(33,212,253,0.35)'); g2.addColorStop(1, 'rgba(33,212,253,0.01)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: months.map(m => m.label),
            datasets: [
                { label: 'Inquiries', data: months.map(m => m.inq), borderColor: '#0075ff', backgroundColor: g1, fill: true, tension: 0.4, borderWidth: 3, pointRadius: 0 },
                { label: 'Cars added', data: months.map(m => m.cars), borderColor: '#21d4fd', backgroundColor: g2, fill: true, tension: 0.4, borderWidth: 3, pointRadius: 0 }
            ]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { labels: { usePointStyle: true, boxWidth: 8 } } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(255,255,255,0.06)' } }
            }
        }
    });

    // Bar chart
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: days.map(d => d.label),
            datasets: [{ data: days.map(d => d.n), backgroundColor: '#ffffff', borderRadius: 8, barThickness: 10 }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(255,255,255,0.06)' } }
            }
        }
    });
</script>
</body>
</html>