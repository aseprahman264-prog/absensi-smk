<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];

    // Update status di database
    $query = mysqli_query($conn, "UPDATE absensi_siswa SET status = '$status' WHERE id_absensi = '$id'");

    if ($query) {
        echo "<script>window.location='dashboard.php';</script>"; // Balik ke dashboard
    }
}
