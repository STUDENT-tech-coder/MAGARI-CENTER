<?php
require_once '../includes/user-auth.php';
logoutUser();
header('Location: ../index.html');
exit();