<?php
include_once '../includes/config.php';
if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $isi = mysqli_real_escape_string($koneksi, $_POST['isi']);

    $query = "UPDATE info_display SET isi = '$isi' WHERE id = '$id'";

    if (mysqli_query($koneksi, $query)) {
        header("Location: disfo.php?update=success");
    } else {
        echo "Error: " . mysqli_error($koneksi);
    }
}
