<?php
include '../../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role    = $_POST['role'];
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $uid     = mysqli_real_escape_string($conn, $_POST['uid']);

    if ($role === 'siswa') {
        $sql = "UPDATE siswa SET uid_face = '$uid' WHERE id = '$user_id'";
    } else if ($role === 'guru') {
        $sql = "UPDATE guru SET uid_face = '$uid' WHERE id = '$user_id'";
    } else {
        echo 'invalid_role';
        exit;
    }

    if (mysqli_query($conn, $sql)) {
        echo 'success';
    } else {
        echo 'error_db';
    }
}
