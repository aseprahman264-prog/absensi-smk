<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// Header JSON agar bisa dibaca oleh AJAX
header('Content-Type: application/json');

if (isset($_GET['mode']) && $_SESSION['role'] === 'admin') {
    $mode = mysqli_real_escape_string($conn, $_GET['mode']);

    // Pastikan hanya menerima value 'on' atau 'off'
    if ($mode !== 'on' && $mode !== 'off') {
        echo json_encode(['status' => 'invalid_mode']);
        exit;
    }

    $update = mysqli_query($conn, "UPDATE settings SET value = '$mode' WHERE nama_setting = 'maintenance_mode'");

    if ($update) {
        echo json_encode(['status' => 'success', 'new_mode' => $mode]);
    } else {
        echo json_encode(['status' => 'error', 'msg' => mysqli_error($conn)]);
    }
} else {
    echo json_encode(['status' => 'unauthorized']);
}
