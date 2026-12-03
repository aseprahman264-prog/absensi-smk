<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// Proteksi agar hanya petugas yang bisa akses proses ini
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// Tambah Jadwal
if (isset($_POST['tambah_bell'])) {
    $waktu = $_POST['waktu'];
    $ket   = $_POST['keterangan'];
    $hari  = $_POST['hari'];

    // Perbaikan: Gunakan 'jadwal_bel' (Satu L)
    $query = "INSERT INTO jadwal_bel (waktu, keterangan, hari, audio) VALUES ('$waktu', '$ket', '$hari', 'masuk.mp3')";

    if (mysqli_query($conn, $query)) {
        header("Location: bell.php?status=success");
        exit;
    } else {
        echo "Error Database: " . mysqli_error($conn);
    }
}

// Hapus Jadwal
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);

    // Pastikan nama tabel konsisten: jadwal_bel
    $query_hapus = "DELETE FROM jadwal_bel WHERE id_bell='$id'";

    if (mysqli_query($conn, $query_hapus)) {
        header("Location: bell.php?status=deleted");
        exit;
    } else {
        echo "Gagal Menghapus: " . mysqli_error($conn);
    }
}
