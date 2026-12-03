<?php
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_GET['uid'])) {
    $uid = $_GET['uid'];
    $metode = $_GET['metode'];
    $q = mysqli_query($conn, "INSERT INTO tmprfid (nokartu, metode) VALUES ('$uid', '$metode') ON DUPLICATE KEY UPDATE timestamp = NOW(), metode = '$metode'");
    echo $q ? "Berhasil! Cek halaman Daftar UID." : "Gagal: " . mysqli_error($conn);
}
