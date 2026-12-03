<?php
include '../../includes/config.php';

$role = isset($_POST['role']) ? $_POST['role'] : '';
$id = isset($_POST['user_id']) ? $_POST['user_id'] : '';
$uid = isset($_POST['uid']) ? $_POST['uid'] : '';

if (empty($id) || empty($uid)) {
    die("error_missing_data");
}

if ($role == 'siswa') {
    $query = "UPDATE siswa SET uid_rfid = '$uid' WHERE id = '$id'";
} else {
    $query = "UPDATE guru SET uid_rfid = '$uid' WHERE id = '$id'";
}

if (mysqli_query($conn, $query)) {
    // Hapus log sementara di folder admin (naik 1 tingkat dari registration)
    mysqli_query($conn, "DELETE FROM tmprfid");
    echo "success";
} else {
    echo "error_db";
}
