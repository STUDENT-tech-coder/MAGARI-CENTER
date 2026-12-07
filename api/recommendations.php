<?php
require_once '../includes/db.php';
require_once '../includes/user-auth.php';

header('Content-Type: application/json');

if (!isUserLoggedIn()) {
    echo json_encode(['loggedIn' => false, 'cars' => []]);
    exit();
}

$userId = (int)$_SESSION['user_id'];
$debug  = isset($_GET['debug']);

const HALF_LIFE_DAYS = 21;
const MAX_RESULTS    = 8;
const MAX_PER_BRAND  = 3;

function decay($createdAt) {
    $days = max(0, (time() - strtotime($createdAt)) / 86400);
    return pow(0.5, $days / HALF_LIFE_DAYS);
}
function brandOf($name) {
    $parts = preg_split('/\s+/', strtolower(trim($name)));
    return $parts[0] ?? '';
}
function addTo(&$arr, $key, $val) {
    if ($key === null || $key === '') return;
    $arr[$key] = ($arr[$key] ?? 0) + $val;
}

/* ── Load all active cars ── */
$rows = $pdo->query("
    SELECT c.*, GROUP_CONCAT(ci.image_path ORDER BY ci.is_primary DESC, ci.id ASC) AS images
    FROM cars c
    LEFT JOIN car_images ci ON ci.car_id = c.id
    WHERE c.is_active = 1
    GROUP BY c.id
")->fetchAll();

$cars = [];
foreach ($rows as $r) $cars[(int)$r['id']] = $r;

/* ── Popularity (last 14 days) ── */
$popularity = [];
try {
    $pop = $pdo->query("
        SELECT car_id, COUNT(*) n FROM car_views
        WHERE created_at > DATE_SUB(NOW(), INTERVAL 14 DAY) GROUP BY car_id
    ")->fetchAll();
    foreach ($pop as $p) $popularity[(int)$p['car_id']] = (int)$p['n'];
} catch (PDOException $e) {}
$maxPop = $popularity ? max($popularity) : 1;

/* ── STAGE 1: interest per car ── */
$interest = [];

$q = $pdo->prepare("
    SELECT car_id, view_duration, created_at FROM car_views
    WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 90 DAY)
");
$q->execute([$userId]);
foreach ($q->fetchAll() as $v) {
    $w = 1 + min((int)$v['view_duration'], 180) / 60;
    addTo($interest, (int)$v['car_id'], $w * decay($v['created_at']));
}

$contactedIds = [];
try {
    $q = $pdo->prepare("SELECT car_id, event_type, created_at FROM contact_events WHERE user_id = ?");
    $q->execute([$userId]);
    foreach ($q->fetchAll() as $e) {
        $base = ['whatsapp' => 6, 'call' => 6, 'email' => 4, 'test_drive' => 8][$e['event_type']] ?? 4;
        addTo($interest, (int)$e['car_id'], $base * decay($e['created_at']));
        $contactedIds[(int)$e['car_id']] = true;
    }
} catch (PDOException $e) {}

try {
    $q = $pdo->prepare("SELECT car_id, created_at FROM saved_cars WHERE user_id = ?");
    $q->execute([$userId]);
    foreach ($q->fetchAll() as $s) {
        addTo($interest, (int)$s['car_id'], 4 * decay($s['created_at']));
    }
} catch (PDOException $e) {}

/* Searches */
$keywords = []; $filterBody = []; $filterFuel = []; $filterMax = [];
$q = $pdo->prepare("SELECT query, filters, created_at FROM search_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 25");
$q->execute([$userId]);
$searchRows = $q->fetchAll();
foreach ($searchRows as $s) {
    $d = decay($s['created_at']);
    foreach (preg_split('/\s+/', strtolower(trim($s['query'] ?? ''))) as $word) {
        if (strlen($word) >= 3) addTo($keywords, $word, $d);
    }
    $f = json_decode($s['filters'] ?? '{}', true) ?: [];
    if (!empty($f['body'])) addTo($filterBody, $f['body'], $d);
    if (!empty($f['fuel'])) addTo($filterFuel, $f['fuel'], $d);
    if (!empty($f['price'])) $filterMax[] = (float)$f['price'];
}

/* ── Cold start: no activity → trending cars ── */
if (empty($interest) && empty($searchRows)) {
    uasort($cars, fn($a, $b) => ($popularity[(int)$b['id']] ?? 0) <=> ($popularity[(int)$a['id']] ?? 0));
    $out = [];
    foreach (array_slice($cars, 0, MAX_RESULTS) as $c) {
        $out[] = formatCar($c, 'Popular right now');
    }
    echo json_encode(['loggedIn' => true, 'mode' => 'popular', 'cars' => $out]);
    exit();
}

/* ── STAGE 2: taste profile ── */
$brandW = []; $bodyW = []; $fuelW = []; $transW = [];
$priceSum = 0; $yearSum = 0; $totalW = 0;

foreach ($interest as $carId => $w) {
    if (!isset($cars[$carId])) continue;
    $c = $cars[$carId];
    addTo($brandW, brandOf($c['name']), $w);
    addTo($bodyW,  $c['body_type'], $w);
    addTo($fuelW,  $c['fuel'], $w);
    addTo($transW, $c['transmission'], $w);
    $priceSum += (float)$c['price'] * $w;
    $yearSum  += (int)$c['year'] * $w;
    $totalW   += $w;
}
$avgPrice = $totalW > 0 ? $priceSum / $totalW : 0;
$avgYear  = $totalW > 0 ? $yearSum / $totalW : 0;

$norm = function ($arr) {
    $m = $arr ? max($arr) : 0;
    return $m > 0 ? array_map(fn($v) => $v / $m, $arr) : [];
};
$brandW = $norm($brandW); $bodyW = $norm($bodyW);
$fuelW  = $norm($fuelW);  $transW = $norm($transW);
$kwN    = $norm($keywords);
$fbN    = $norm($filterBody);
$ffN    = $norm($filterFuel);

/* ── STAGE 4: collaborative filtering ── */
$collab = [];
try {
    $myIds = array_keys($interest);
    if ($myIds) {
        $in = implode(',', array_fill(0, count($myIds), '?'));
        $q = $pdo->prepare("
            SELECT user_id, COUNT(DISTINCT car_id) shared FROM car_views
            WHERE car_id IN ($in) AND user_id IS NOT NULL AND user_id <> ?
            GROUP BY user_id ORDER BY shared DESC LIMIT 30
        ");
        $q->execute(array_merge($myIds, [$userId]));
        $neighbors = [];
        foreach ($q->fetchAll() as $n) $neighbors[(int)$n['user_id']] = (int)$n['shared'];

        if ($neighbors) {
            $in2 = implode(',', array_fill(0, count($neighbors), '?'));
            $q = $pdo->prepare("SELECT DISTINCT user_id, car_id FROM car_views WHERE user_id IN ($in2)");
            $q->execute(array_keys($neighbors));
            foreach ($q->fetchAll() as $r) {
                addTo($collab, (int)$r['car_id'], $neighbors[(int)$r['user_id']]);
            }
            $collab = $norm($collab);
        }
    }
} catch (PDOException $e) {}

/* ── STAGES 3 + 5: score each car ── */
$scored = [];
foreach ($cars as $id => $c) {
    $score = 0; $reasons = [];

    $b = $brandW[brandOf($c['name'])] ?? 0;
    if ($b > 0) { $score += $b * 3; if ($b > 0.5) $reasons[] = 'You like ' . ucfirst(brandOf($c['name'])); }

    $bt = $bodyW[$c['body_type']] ?? 0;
    if ($bt > 0) { $score += $bt * 3; if ($bt > 0.5) $reasons[] = 'Because you viewed ' . $c['body_type'] . 's'; }

    $score += ($fuelW[$c['fuel']] ?? 0) * 2;
    $score += ($transW[$c['transmission']] ?? 0) * 1;

    if ($avgPrice > 0) {
        $z = ((float)$c['price'] - $avgPrice) / (0.3 * $avgPrice);
        $pc = exp(-0.5 * $z * $z);
        $score += $pc * 4;
        if ($pc > 0.6) $reasons[] = 'In your price range';
    }
    if ($avgYear > 0) {
        $dy = (int)$c['year'] - $avgYear;
        $score += exp(-($dy * $dy) / 18) * 2;
    }

    $name = strtolower($c['name']);
    foreach ($kwN as $word => $wt) {
        if (strpos($name, $word) !== false) { $score += 4 * $wt; $reasons[] = 'Matches your search "' . $word . '"'; }
    }
    $score += ($fbN[$c['body_type']] ?? 0) * 2;
    $score += ($ffN[$c['fuel']] ?? 0) * 2;
    foreach ($filterMax as $max) { if ((float)$c['price'] <= $max) { $score += 1; break; } }

    if (isset($collab[$id])) {
        $score += $collab[$id] * 3;
        if ($collab[$id] > 0.4) $reasons[] = 'Popular with similar buyers';
    }

    $score += log(1 + ($popularity[$id] ?? 0)) / log(1 + $maxPop) * 1.5;
    if (!empty($c['is_featured'])) $score += 0.5;

    if (isset($interest[$id]))     $score -= 2;
    if (isset($contactedIds[$id])) $score -= 3;

    if ($score > 0) {
        $scored[] = ['score' => $score, 'car' => $c, 'reason' => $reasons[0] ?? 'Recommended for you'];
    }
}

usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

/* ── STAGE 6: diversity ── */
$picked = []; $brandCount = [];
foreach ($scored as $s) {
    $br = brandOf($s['car']['name']);
    if (($brandCount[$br] ?? 0) >= MAX_PER_BRAND) continue;
    $picked[] = $s;
    $brandCount[$br] = ($brandCount[$br] ?? 0) + 1;
    if (count($picked) >= MAX_RESULTS) break;
}

function formatCar($c, $reason) {
    return [
        'id'        => (int)$c['id'],
        'name'      => $c['name'],
        'condition' => $c['condition_type'],
        'bodyType'  => $c['body_type'] ?? '',
        'engine'    => $c['engine'] ?? '',
        'fuel'      => $c['fuel'] ?? '',
        'price'     => number_format((float)$c['price'], 0, '.', ','),
        'year'      => (int)$c['year'],
        'images'    => $c['images'] ? explode(',', $c['images']) : ['images/magaricenter.jpeg'],
        'reason'    => $reason,
    ];
}

$out = array_map(fn($p) => formatCar($p['car'], $p['reason']), $picked);

$response = ['loggedIn' => true, 'mode' => 'personal', 'cars' => $out];
if ($debug) {
    $response['debug'] = [
        'avgPrice' => round($avgPrice), 'avgYear' => round($avgYear, 1),
        'brands' => $brandW, 'bodies' => $bodyW, 'keywords' => $kwN,
        'scores' => array_map(fn($s) => [$s['car']['name'], round($s['score'], 2), $s['reason']], $scored),
    ];
}
echo json_encode($response);