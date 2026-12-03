<?php
include '../../includes/config.php';

/** @var mysqli $conn */

header('Content-Type: application/json');

if (isset($_POST['status'])) {
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // 1. Update status sistem di database
    $sql = "UPDATE setting_absensi SET status_absensi = '$status' WHERE id = 1";
    $query = mysqli_query($conn, $sql);

    if ($query) {
        // 2. LOGIC PEMBERSIHAN DATA (RESET KE 0)
        if ($status == 'buka') {
            mysqli_query($conn, "TRUNCATE TABLE tmprfid");
        }

        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'msg' => 'Gagal mengubah status absensi']);
    }
}
