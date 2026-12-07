<?php
/**
 * User Authentication Functions
 * Separate from admin auth
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if a user is logged in
 */
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user data
 */
function getCurrentUser($pdo) {
    if (!isUserLoggedIn()) return null;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Require user to be logged in
 * Redirect to login if not
 */
function requireUserLogin($redirectBack = '') {
    if (!isUserLoggedIn()) {
        $redirect = $redirectBack ? '?redirect=' . urlencode($redirectBack) : '';
        header('Location: /PRACTICE/auth/login.php' . $redirect);
        exit();
    }
}

/**
 * Log in a user — set session
 */
function loginUser($user) {
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
}

/**
 * Log out user
 */
function logoutUser() {
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    unset($_SESSION['user_email']);
    session_destroy();
}

/**
 * Update user preferences based on car they viewed
 */
function updateUserPreferences($pdo, $userId, $car) {
    // Get existing preferences
    $stmt = $pdo->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
    $stmt->execute([$userId]);
    $prefs = $stmt->fetch();

    if (!$prefs) {
        // Create new preferences row
        $pdo->prepare("INSERT INTO user_preferences (user_id) VALUES (?)")
            ->execute([$userId]);
        $prefs = [
            'preferred_body_types'     => '[]',
            'preferred_fuel_types'     => '[]',
            'preferred_transmissions'  => '[]',
            'min_price'                => 0,
            'max_price'                => 0,
            'preferred_years'          => '[]',
        ];
    }

    // Update body types
    $bodyTypes = json_decode($prefs['preferred_body_types'] ?? '[]', true);
    if ($car['body_type'] && !in_array($car['body_type'], $bodyTypes)) {
        $bodyTypes[] = $car['body_type'];
    }

    // Update fuel types
    $fuelTypes = json_decode($prefs['preferred_fuel_types'] ?? '[]', true);
    if ($car['fuel'] && !in_array($car['fuel'], $fuelTypes)) {
        $fuelTypes[] = $car['fuel'];
    }

    // Update transmissions
    $transmissions = json_decode($prefs['preferred_transmissions'] ?? '[]', true);
    if ($car['transmission'] && !in_array($car['transmission'], $transmissions)) {
        $transmissions[] = $car['transmission'];
    }

    // Update price range
    $price    = (float)$car['price'];
    $minPrice = $prefs['min_price'] == 0 ? $price * 0.7 : min($prefs['min_price'], $price * 0.7);
    $maxPrice = max($prefs['max_price'], $price * 1.3);

    // Update years
    $years = json_decode($prefs['preferred_years'] ?? '[]', true);
    if ($car['year'] && !in_array($car['year'], $years)) {
        $years[] = (int)$car['year'];
    }

    $pdo->prepare("
        UPDATE user_preferences SET
            preferred_body_types = ?,
            preferred_fuel_types = ?,
            preferred_transmissions = ?,
            min_price = ?,
            max_price = ?,
            preferred_years = ?
        WHERE user_id = ?
    ")->execute([
        json_encode($bodyTypes),
        json_encode($fuelTypes),
        json_encode($transmissions),
        $minPrice,
        $maxPrice,
        json_encode($years),
        $userId
    ]);
}