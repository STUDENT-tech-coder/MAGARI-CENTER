<?php

$pageTitles = [

];
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitles[$currentPage] ?? 'Admin Panel';

$adminName = $_SESSION['admin_name'] ?? 'Admin';
$nameParts = explode(' ', trim($adminName));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
?>
<div class="top-navbar">
    <h1><?= htmlspecialchars($pageTitle) ?></h1>
    <div class="admin-badge">
        <span><?= htmlspecialchars($adminName) ?></span>
        <div class="admin-avatar"><?= htmlspecialchars($initials) ?></div>
    </div>
</div>
<div class="top-navbar">

    <button class="top-navbar-hamburger" onclick="toggleAdminMenu()" aria-label="Menu">

    </button>

    <h1>
        <?php
        $titles = [
            'index.php'               => ' Dashboard',
            'cars.php'                => ' All Cars',
            'add-car.php'             => ' Add New Car',
            'edit-car.php'            => ' Edit Car',
            'inquiries.php'           => ' Inquiries',
            'change-password.php'     => ' Change Password',
            'set-security-question.php' => ' Security Question',
        ];
        echo $titles[basename($_SERVER['PHP_SELF'])] ?? 'Admin Panel';
        ?>
    </h1>

    <div class="admin-badge">
        <span>
            <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?>
        </span>
        <div class="admin-avatar">
            <?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 2)) ?>
        </div>
    </div>
</div>