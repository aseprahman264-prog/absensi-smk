<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = mysqli_query($conn, "DELETE FROM pelanggaran_siswa WHERE id = '$id'");

    if ($query) {
        $_SESSION['msg'] = 'hapus'; // Set pesan hapus
        header("Location: pelanggaran.php");
        exit;
    } else {
        echo "<script>alert('Gagal menghapus data: " . mysqli_error($conn) . "'); window.location='pelanggaran.php';</script>";
    }
} else {
    header("Location: pelanggaran.php");
}
