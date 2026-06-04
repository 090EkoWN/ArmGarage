<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
// src/pages/auth/admin_logout.php
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/src/pages/auth/admin_login.php');
exit;
