<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

if (isset($_GET['id'])) {
    $id_kelas = (int)$_GET['id'];

    // Ambil nama kelas untuk pesan notifikasi
    $q_get = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = $id_kelas");
    $data_k = mysqli_fetch_assoc($q_get);
    $nama_k = $data_k ? $data_k['nama_kelas'] : 'Kelas';

    $query = "DELETE FROM kelas WHERE id_kelas = $id_kelas";

    if (mysqli_query($conn, $query)) {
        $_SESSION['sukses'] = "Data <b>" . htmlspecialchars($nama_k) . "</b> berhasil dihapus dari sistem!";
    } else {
        $_SESSION['error'] = "Gagal menghapus kelas. Pastikan data tidak terikat relasi lain.";
    }
}

header("Location: data_kelas.php");
exit();
