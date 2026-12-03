<?php
session_start();
include 'includes/config.php';

if (isset($_GET['id'])) {
    $id_pesan = mysqli_real_escape_string($conn, $_GET['id']);
    $id_user = $_SESSION['id_user'];
    $role_user = $_SESSION['role'];

    // Keamanan: Pastikan yang hapus adalah pengirimnya sendiri
    $query = "DELETE FROM pesan WHERE id_pesan = '$id_pesan' AND id_pengirim = '$id_user' AND role_pengirim = '$role_user'";

    if (mysqli_query($conn, $query)) {
        echo "success";
    } else {
        echo "error";
    }
}
