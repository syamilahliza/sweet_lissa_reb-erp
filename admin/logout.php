<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Logout admin only: customer cart and device identification are independent.
unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_customer_access_csrf'], $_SESSION['admin_access_code_flash']);
session_regenerate_id(true);

header('Location: login.php');
exit;
