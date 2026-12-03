<?php

/** @var mysqli $conn */

session_start();
include '../../includes/config.php';

if (isset($_POST['status'])) {
    $status = $_POST['status']; // 'aktif' atau 'nonaktif'

    // Simpan ke Session agar dibaca instan oleh get_latest_attendance.php
    $_SESSION['mode_pulang_cepat'] = ($status === 'aktif');

    // Update status di database
    $query = mysqli_query($conn, "UPDATE setting_absensi SET status_pulang_cepat = '$status' WHERE id = 1");

    if ($query) {
        echo json_encode(['status' => 'success', 'message' => 'Mode pulang cepat ' . $status]);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
}
