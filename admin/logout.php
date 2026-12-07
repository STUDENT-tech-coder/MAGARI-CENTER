<?php
require_once '../includes/auth.php';

// Destroy session completely
$_SESSION = [];
session_destroy();

// Redirect to login
header('Location: login.php?reason=logout');
exit();