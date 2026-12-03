<?php
session_start();
include_once '../includes/config.php';

/** @var mysqli $conn */

// 1. Cek apakah ada parameter ID yang dikirim melalui URL
if (isset($_GET['id']) && !empty($_GET['id'])) {

    // Amankan ID dari SQL Injection
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // 2. Lepaskan hubungan ruangan di tabel kelas
    // Kita set id_ruangan menjadi NULL pada kelas yang menggunakan ruangan ini
    $update_kelas = mysqli_query($conn, "UPDATE kelas SET id_ruangan = NULL WHERE id_ruangan = '$id'");

    if ($update_kelas) {
        // 3. Hapus data dari tabel ruangan
        $delete = mysqli_query($conn, "DELETE FROM ruangan WHERE id_ruangan = '$id'");

        if ($delete) {
            $_SESSION['notifikasi'] = "Sukses! Ruangan berhasil dihapus dari sistem.";
        } else {
            $_SESSION['notifikasi'] = "Gagal! Terjadi kesalahan saat menghapus data: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['notifikasi'] = "Gagal! Tidak dapat memutuskan relasi kelas.";
    }
} else {
    $_SESSION['notifikasi'] = "ID Ruangan tidak valid atau tidak ditemukan.";
}

// 4. Redirect kembali ke halaman data ruangan
header("Location: data_ruangan.php");
exit();
