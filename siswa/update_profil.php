<?php
session_start();
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_SESSION['id'])) {
        $id_user = $_SESSION['id'];
    } elseif (isset($_SESSION['id_user'])) {
        $id_user = $_SESSION['id_user'];
    } else {
        $id_user = '';
    }
    $email   = mysqli_real_escape_string($conn, $_POST['email']);

    // 1. Update Email
    mysqli_query($conn, "UPDATE siswa SET email = '$email' WHERE id = '$id_user'");

    // 2. Logika Foto
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $new_name = "siswa_" . $id_user . "_" . time() . "." . $ext;
        $folder = "../assets/img/siswa/";

        if (move_uploaded_file($_FILES['foto']['tmp_name'], $folder . $new_name)) {
            mysqli_query($conn, "UPDATE siswa SET foto = '$new_name' WHERE id = '$id_user'");
        }
    }

    // Lempar balik ke profil.php dengan status sukses
    header("Location: profil.php?status=success");
    exit;
}
