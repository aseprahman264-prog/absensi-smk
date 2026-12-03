<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kelas   = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
    $id_jurusan = mysqli_real_escape_string($conn, $_POST['id_jurusan']);
    $wali_kelas = mysqli_real_escape_string($conn, $_POST['wali_kelas']);

    $query = "UPDATE kelas SET 
              nama_kelas = '$nama_kelas', 
              id_jurusan = '$id_jurusan', 
              wali_kelas = '$wali_kelas' 
              WHERE id_kelas = '$id_kelas'";

    if (mysqli_query($conn, $query)) {
        $_SESSION['sukses'] = "Data kelas <b>" . htmlspecialchars($nama_kelas) . "</b> berhasil diperbarui!";
    } else {
        $_SESSION['error'] = "Gagal memperbarui kelas: " . mysqli_error($conn);
    }
}

header("Location: data_kelas.php");
exit();
