<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
    $id_jurusan = mysqli_real_escape_string($conn, $_POST['id_jurusan']);
    $wali_kelas = mysqli_real_escape_string($conn, $_POST['wali_kelas']);

    $query = "INSERT INTO kelas (nama_kelas, id_jurusan, wali_kelas) 
              VALUES ('$nama_kelas', '$id_jurusan', '$wali_kelas')";

    if (mysqli_query($conn, $query)) {
        $_SESSION['sukses'] = "Kelas <b>" . htmlspecialchars($nama_kelas) . "</b> telah berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambah kelas: " . mysqli_error($conn);
    }
}

header("Location: data_kelas.php");
exit();
