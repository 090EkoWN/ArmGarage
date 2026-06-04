<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
// src/pages/auth/logout.php
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/public/index.php');
exit;
