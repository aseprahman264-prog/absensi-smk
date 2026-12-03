<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['status'])) {
    $status = $_POST['status']; // isinya 'aktif' atau 'nonaktif'

    // 1. Simpan ke Session PHP
    $_SESSION['mode_pulang_cepat'] = ($status === 'aktif');

    // 2. Update status di database
    $query = mysqli_query($conn, "UPDATE setting_absensi SET status_pulang_cepat = '$status' WHERE id = 1");

    if ($query) {
        echo json_encode(['status' => 'success', 'message' => 'Mode pulang cepat ' . $status]);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
}
