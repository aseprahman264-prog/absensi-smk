<?php
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // Sesuaikan nama tabel ke 'tmprfid'
    $query = mysqli_query($conn, "DELETE FROM tmprfid WHERE id = '$id'");

    if (mysqli_affected_rows($conn) > 0) {
        echo "success";
    } else {
        echo "error_not_found";
    }
}
