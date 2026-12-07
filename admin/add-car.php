<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

$errors  = [];
$success = false;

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
    $isActive     = isset($_POST['is_active'])   ? 1 : 0;
    $isFeatured   = isset($_POST['is_featured'])  ? 1 : 0;

    if (empty($name))      $errors[] = 'Car name is required.';
    if ($price <= 0)       $errors[] = 'Valid price is required.';
    if ($year < 1990 || $year > date('Y') + 1) $errors[] = 'Valid year is required.';
    if (empty($condition)) $errors[] = 'Condition is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO cars
            (name, condition_type, body_type, engine, fuel, transmission,
             drive, mileage, price, year, description, is_active, is_featured)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $name, $condition, $bodyType, $engine, $fuel,
            $transmission, $drive, $mileage, $price, $year,
            $description, $isActive, $isFeatured
        ]);

        $carId     = $pdo->lastInsertId();
        $isPrimary = 1;

        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['error'] as $key => $error) {
                if ($error === UPLOAD_ERR_OK) {
                    $file = [
                        'name'     => $_FILES['images']['name'][$key],
                        'tmp_name' => $_FILES['images']['tmp_name'][$key],
                        'size'     => $_FILES['images']['size'][$key],
                        'type'     => $_FILES['images']['type'][$key],
                    ];
                    $result = uploadCarImage($file, $carId);
                    if ($result['success']) {
                        $pdo->prepare("
                            INSERT INTO car_images (car_id, image_path, is_primary)
                            VALUES (?, ?, ?)
                        ")->execute([$carId, $result['path'], $isPrimary]);
                        $isPrimary = 0;
                    } else {
                        $errors[] = $result['error'];
                    }
                }
            }
        }

        generateCarsJSON($pdo);
        setFlash('success', "✅ Car '{$name}' added successfully!");
        header('Location: cars.php');
        exit();
    }
}

$csrf        = generateCSRF();
$currentYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Car - Magari Center Admin</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin-dark.css">
</head>
<body>
<div class="admin-layout">
    <?php include 'partials/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-body">

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $e): ?>
                        <div> <?= htmlspecialchars($e) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="form-card">
                    <h3> Vehicle Information</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Car Name *</label>
                            <input type="text" name="name"
                                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                placeholder="e.g. Toyota Harrier" required>
                        </div>
                        <div class="form-group">
                            <label>Year *</label>
                            <input type="number" name="year"
                                value="<?= htmlspecialchars($_POST['year'] ?? '') ?>"
                                min="1990" max="<?= $currentYear + 1 ?>"
                                placeholder="e.g. 2020" required>
                        </div>
                        <div class="form-group">
                            <label>Price (Ksh) *</label>
                            <input type="number" name="price"
                                value="<?= htmlspecialchars($_POST['price'] ?? '') ?>"
                                placeholder="e.g. 3500000" required>
                        </div>
                        <div class="form-group">
                            <label>Condition *</label>
                            <select name="condition_type" required>
                                <option value="">-- Select --</option>
                                <option value="Foreign Used"
                                    <?= ($_POST['condition_type'] ?? '') === 'Foreign Used' ? 'selected' : '' ?>>
                                    Foreign Used
                                </option>
                                <option value="Locally Used"
                                    <?= ($_POST['condition_type'] ?? '') === 'Locally Used' ? 'selected' : '' ?>>
                                    Locally Used
                                </option>
                                <option value="Brand New"
                                    <?= ($_POST['condition_type'] ?? '') === 'Brand New' ? 'selected' : '' ?>>
                                    Brand New
                                </option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Body Type</label>
                            <select name="body_type">
                                <option value="">-- Select --</option>
                                <?php foreach (['SUV','Sedan','Pickup','Hatchback','Van','Coupe','Convertible'] as $opt): ?>
                                    <option value="<?= $opt ?>"
                                        <?= ($_POST['body_type'] ?? '') === $opt ? 'selected' : '' ?>>
                                        <?= $opt ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Engine</label>
                            <input type="text" name="engine"
                                value="<?= htmlspecialchars($_POST['engine'] ?? '') ?>"
                                placeholder="e.g. 2000cc">
                        </div>
                        <div class="form-group">
                            <label>Fuel Type</label>
                            <select name="fuel">
                                <option value="">-- Select --</option>
                                <?php foreach (['Petrol','Diesel','Hybrid','Electric'] as $opt): ?>
                                    <option value="<?= $opt ?>"
                                        <?= ($_POST['fuel'] ?? '') === $opt ? 'selected' : '' ?>>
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
                                        <?= ($_POST['transmission'] ?? '') === $opt ? 'selected' : '' ?>>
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
                                        <?= ($_POST['drive'] ?? '') === $opt ? 'selected' : '' ?>>
                                        <?= $opt ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Mileage</label>
                            <input type="text" name="mileage"
                                value="<?= htmlspecialchars($_POST['mileage'] ?? '') ?>"
                                placeholder="e.g. 45,000 km">
                        </div>
                        <div class="form-group full">
                            <label>Description</label>
                            <textarea name="description" rows="4"
                                placeholder="Describe the vehicle condition, features, history..."
                                ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        </div>

                        <!-- Status checkboxes -->
                        <div class="form-group">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="checkbox" name="is_active" value="1"
                                    <?= isset($_POST['is_active']) || !isset($_POST['name']) ? 'checked' : '' ?>>
                                 List as Active (visible on website)
                            </label>
                        </div>
                        <div class="form-group">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="checkbox" name="is_featured" value="1"
                                    <?= isset($_POST['is_featured']) ? 'checked' : '' ?>>
                                 Feature this car (show in Featured carousel on homepage)
                            </label>
                        </div>

                    </div>
                </div>

                <!-- Images -->
                <div class="form-card">
                    <h3>📸 Car Images</h3>
                    <p style="color:#777;font-size:13px;margin-bottom:16px;">
                        Upload multiple photos. First image becomes the main thumbnail.
                        Max 5MB per image. JPEG, PNG or WebP only.
                    </p>
                    <div class="image-upload-area"
                         onclick="document.getElementById('car-images').click()">
                        <div style="font-size:36px;">📷</div>
                        <p>Click to select images or drag and drop here</p>
                        <p style="font-size:12px;margin-top:4px;">
                            You can select multiple images at once
                        </p>
                    </div>
                    <input type="file" id="car-images" name="images[]"
                        multiple accept="image/jpeg,image/png,image/webp"
                        style="display:none" onchange="previewImages(this)">
                    <div class="image-preview-grid" id="preview-grid"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"> Save Car</button>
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