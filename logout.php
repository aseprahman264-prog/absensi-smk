<?php
// logout.php
session_start();
session_unset();
session_destroy();

// Cek apakah ada parameter redirect khusus (misal: ?redirect=index.php)
$target = isset($_GET['redirect']) && !empty($_GET['redirect']) ? $_GET['redirect'] : 'index.php';

header("Location: " . $target . "?status=success_logout");
exit;
