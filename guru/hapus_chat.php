<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['id_user'])) {
    echo "error_session";
    exit;
}

if (isset($_GET['target_id']) && isset($_GET['target_role'])) {
    $my_id       = $_SESSION['id_user'];
    $my_role     = $_SESSION['role'];
    $target_id   = mysqli_real_escape_string($conn, $_GET['target_id']);
    $target_role = mysqli_real_escape_string($conn, $_GET['target_role']);

    // SQL ini menghapus dua arah: Pesan dari saya ke dia DAN dari dia ke saya
    $query = "DELETE FROM pesan WHERE 
              (id_pengirim = '$my_id' AND role_pengirim = '$my_role' AND id_penerima = '$target_id' AND role_penerima = '$target_role') 
              OR 
              (id_pengirim = '$target_id' AND role_pengirim = '$target_role' AND id_penerima = '$my_id' AND role_penerima = '$my_role')";

    if (mysqli_query($conn, $query)) {
        echo "success";
    } else {
        echo "error_db";
    }
}
