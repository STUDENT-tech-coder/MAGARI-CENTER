<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: cars.php');
    exit();
}

$car = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$car->execute([$id]);
$car = $car->fetch();

if (!$car) {
    setFlash('error', 'Car not found.');
    header('Location: cars.php');
    exit();
}

$existingImages = $pdo->prepare("
    SELECT * FROM car_images WHERE car_id = ?
    ORDER BY is_primary DESC, id ASC
");
$existingImages->execute([$id]);
$existingImages = $existingImages->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');

    $name         = sanitize($_POST['name'] ?? '');
    $condition    = sanitize($_POST['condition_type'] ?? '');
    $bodyType     = sanitize($_POST['body_type'] ?? '');
    $engine       = sanitize($_POST['engine'] ?? '');
    $fuel         = sanitize($_POST['fuel'] ?? '');
    $transmission = sanitize($_POST['transmission'] ?? '');
    $drive        = sanitize($_POST['drive'] ?? '');
    $mileage      = sanitize($_POST['mileage'] ?? '');
    $price        = floatval($_POST['price'] ?? 0);
    $year         = intval($_POST['year'] ?? 0);
    $description  = sanitize($_POST['description'] ?? '');
    $isActive     = isset($_POST['is_active'])  ? 1 : 0;
    $isFeatured   = isset($_POST['is_featured']) ? 1 : 0;

    if (empty($name))  $errors[] = 'Car name is required.';
    if ($price <= 0)   $errors[] = 'Valid price is required.';
    if ($year < 1990)  $errors[] = 'Valid year is required.';

    // Handle deleted images
    if (!empty($_POST['delete_images'])) {
        foreach ($_POST['delete_images'] as $imgId) {
            $img = $pdo->prepare("
                SELECT image_path FROM car_images WHERE id = ? AND car_id = ?
            ");
            $img->execute([intval($imgId), $id]);
            $img = $img->fetch();
            if ($img) {
                deleteCarImage($img['image_path']);
                $pdo->prepare("DELETE FROM car_images WHERE id = ?")
                    ->execute([intval($imgId)]);
            }
        }
    }

    if (empty($errors)) {
        $pdo->prepare("
            UPDATE cars SET
                name=?, condition_type=?, body_type=?, engine=?, fuel=?,
                transmission=?, drive=?, mileage=?, price=?, year=?,
                description=?, is_active=?, is_featured=?
            WHERE id=?
        ")->execute([
            $name, $condition, $bodyType, $engine, $fuel,
            $transmission, $drive, $mileage, $price, $year,
            $description, $isActive, $isFeatured, $id
        ]);

        // Upload new images
        if (!empty($_FILES['images']['name'][0])) {
            $hasPrimary = $pdo->prepare("
                SELECT COUNT(*) FROM car_images WHERE car_id = ? AND is_primary = 1
            ");
            $hasPrimary->execute([$id]);
            $isPrimary = $hasPrimary->fetchColumn() == 0 ? 1 : 0;

            foreach ($_FILES['images']['error'] as $key => $error) {
                if ($error === UPLOAD_ERR_OK) {
                    $file = [
                        'name'     => $_FILES['images']['name'][$key],
                        'tmp_name' => $_FILES['images']['tmp_name'][$key],
                        'size'     => $_FILES['images']['size'][$key],
                        'type'     => $_FILES['images']['type'][$key],
                    ];
                    $result = uploadCarImage($file, $id);
                    if ($result['success']) {
                        $pdo->prepare("
                            INSERT INTO car_images (car_id, image_path, is_primary)
                            VALUES (?, ?, ?)
                        ")->execute([$id, $result['path'], $isPrimary]);
                        $isPrimary = 0;
                    }
                }
            }
        }

        generateCarsJSON($pdo);
        setFlash('success', "✅ Car '{$name}' updated successfully!");
        header('Location: cars.php');
        exit();
    }

    // Refresh existing images after deletions
    $existingImages = $pdo->prepare("
        SELECT * FROM car_images WHERE car_id = ?
        ORDER BY is_primary DESC, id ASC
    ");
    $existingImages->execute([$id]);
    $existingImages = $existingImages->fetchAll();
}

$csrf        = generateCSRF();
$currentYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Car - Magari Center Admin</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin-dark.css">
</head>
<body>
<div class="admin-layout">
    <?php include 'partials/sidebar.php'; ?>
    <div class="main-content">
        <?php include 'partials/navbar.php'; ?>
        <div class="page-body">

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $e): ?>
                        <div>⚠️ <?= htmlspecialchars($e) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="form-card">
                    <h3>🚗 Edit Vehicle — <?= htmlspecialchars($car['name']) ?></h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Car Name *</label>
                            <input type="text" name="name"
                                value="<?= htmlspecialchars($_POST['name'] ?? $car['name']) ?>"
                                required>
                        </div>
                        <div class="form-group">
                            <label>Year *</label>
                            <input type="number" name="year"
                                value="<?= htmlspecialchars($_POST['year'] ?? $car['year']) ?>"
                                min="1990" max="<?= $currentYear + 1 ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Price (Ksh) *</label>
                            <input type="number" name="price"
                                value="<?= htmlspecialchars($_POST['price'] ?? $car['price']) ?>"
                                required>
                        </div>
                        <div class="form-group">
                            <label>Condition *</label>
                            <select name="condition_type" required>
                                <option value="">-- Select --</option>
                                <?php foreach (['Foreign Used','Locally Used','Brand New'] as $opt): ?>
                                    <option value="<?= $opt ?>"
                                        <?= ($car['condition_type'] === $opt) ? 'selected' : '' ?>>
                                        <?= $opt ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Body Type</label>
                            <select name="body_type">
                                <option value="">-- Select --</option>
                                <?php foreach (['SUV','Sedan','Pickup','Hatchback','Van','Coupe','Convertible'] as $opt): ?>
                                    <option value="<?= $opt ?>"
                                        <?= ($car['body_type'] === $opt) ? 'selected' : '' ?>>
                                        <?= $opt ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Engine</label>
                            <input type="text" name="engine"
                                value="<?= htmlspecialchars($car['engine']) ?>"
                                placeholder="e.g. 2000cc">
                        </div>
                        <div class="form-group">
                            <label>Fuel Type</label>
                            <select name="fuel">
                                <option value="">-- Select --</option>
                                <?php foreach (['Petrol','Diesel','Hybrid','Electric'] as $opt): ?>
                                    <option value="<?= $opt ?>"
                                        <?= ($car['fuel'] === $opt) ? 'selected' : '' ?>>
                                        <?= $opt ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Transmission</label>
                            <select name="transmission">
                                <option value="">-- Select --</option>
                                <?php foreach (['Automatic','Manual'] as $opt): ?>
                                    <option value="<?= $opt ?>"
                                        <?= ($car['transmission'] === $opt) ? 'selected' : '' ?>>
                                        <?= $opt ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Drive Type</label>
                            <select name="drive">
                                <option value="">-- Select --</option>
                                <?php foreach (['Righthand Drive','Lefthand Drive','4WD','AWD'] as $opt): ?>
                                    <option value="<?= $opt ?>"
                                        <?= ($car['drive'] === $opt) ? 'selected' : '' ?>>
                                        <?= $opt ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Mileage</label>
                            <input type="text" name="mileage"
                                value="<?= htmlspecialchars($car['mileage']) ?>"
                                placeholder="e.g. 45,000 km">
                        </div>
                        <div class="form-group full">
                            <label>Description</label>
                            <textarea name="description" rows="4"
                                ><?= htmlspecialchars($car['description']) ?></textarea>
                        </div>

                        <!-- Status checkboxes -->
                        <div class="form-group">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="checkbox" name="is_active" value="1"
                                    <?= $car['is_active'] ? 'checked' : '' ?>>
                                ✅ List as Active (visible on website)
                            </label>
                        </div>
                        <div class="form-group">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="checkbox" name="is_featured" value="1"
                                    <?= $car['is_featured'] ? 'checked' : '' ?>>
                                ⭐ Feature this car (show in Featured carousel on homepage)
                            </label>
                        </div>

                    </div>
                </div>

                <!-- Existing Images -->
                <?php if (!empty($existingImages)): ?>
                <div class="form-card">
                    <h3>📸 Current Images</h3>
                    <p style="color:#777;font-size:13px;margin-bottom:16px;">
                        Click <strong>Set as Main</strong> to make that photo the
                        thumbnail. Green badge = current main photo.
                    </p>
                    <div class="image-preview-grid">
                        <?php foreach ($existingImages as $img): ?>
                        <div class="preview-img-wrapper">
                            <img src="../<?= htmlspecialchars($img['image_path']) ?>"
                                 alt="Car Image">
                            <?php if ($img['is_primary']): ?>
                                <div style="position:absolute;top:4px;left:4px;
                                    background:#25D366;color:white;font-size:10px;
                                    padding:2px 6px;border-radius:4px;">
                                    ✅ Main
                                </div>
                            <?php endif; ?>
                            <div style="display:flex;flex-direction:column;gap:4px;
                                        padding:6px;background:#f8f8f8;">
                                <?php if (!$img['is_primary']): ?>
                                <a href="set-primary.php?img=<?= $img['id'] ?>&car=<?= $id ?>"
                                   style="background:#1a1a2e;color:white;text-align:center;
                                          padding:4px;border-radius:4px;font-size:11px;
                                          text-decoration:none;font-weight:bold;">
                                    ⭐ Set as Main
                                </a>
                                <?php endif; ?>
                                <label style="display:flex;align-items:center;gap:4px;
                                              font-size:11px;cursor:pointer;color:#d90429;">
                                    <input type="checkbox" name="delete_images[]"
                                           value="<?= $img['id'] ?>">
                                    🗑️ Delete
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Add New Images -->
                <div class="form-card">
                    <h3>➕ Add More Images</h3>
                    <div class="image-upload-area"
                         onclick="document.getElementById('new-images').click()">
                        <div style="font-size:36px;">📷</div>
                        <p>Click to add more photos</p>
                    </div>
                    <input type="file" id="new-images" name="images[]"
                        multiple accept="image/jpeg,image/png,image/webp"
                        style="display:none" onchange="previewImages(this)">
                    <div class="image-preview-grid" id="preview-grid"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                    <a href="cars.php" class="btn btn-danger">Cancel</a>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
function previewImages(input) {
    const grid = document.getElementById('preview-grid');
    grid.innerHTML = '';
    Array.from(input.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const wrapper = document.createElement('div');
            wrapper.className = 'preview-img-wrapper';
            wrapper.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
            grid.appendChild(wrapper);
        };
        reader.readAsDataURL(file);
    });
}
</script>
</body>
</html>