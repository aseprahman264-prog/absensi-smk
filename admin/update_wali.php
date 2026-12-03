<?php
include '../includes/config.php';

/** @var mysqli $conn */

$id_kelas = isset($_GET['id_kelas']) ? $_GET['id_kelas'] : '';
$nama_guru = isset($_GET['nama_guru']) ? $_GET['nama_guru'] : '';
$level = isset($_GET['level']) ? $_GET['level'] : 'X';

if ($id_kelas != '' && $nama_guru != '') {
    $nama_guru_clean = mysqli_real_escape_string($conn, $nama_guru);
    $query = "UPDATE kelas SET wali_kelas = '$nama_guru_clean' WHERE id_kelas = '$id_kelas'";

    if (mysqli_query($conn, $query)) {
        header("Location: data_per_kelas.php?level=" . $level);
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
