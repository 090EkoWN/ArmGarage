<?php
// Entry point untuk XAMPP: http://localhost/Arm-Garage/
// Redirect ke public/index.php

// Deteksi base URL
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
header("Location: $base/public/index.php");
exit;
