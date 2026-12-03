<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['mode'])) {
    $mode = mysqli_real_escape_string($conn, $_POST['mode']);

    // Simpan mode ke session agar bisa diakses script lain
    $_SESSION['active_reg_mode'] = $mode;

    // Kamu juga bisa menyimpannya ke database tabel setting jika perlu:
    // mysqli_query($conn, "UPDATE setting SET reg_mode = '$mode' WHERE id = 1");

    echo "success";
} else {
    echo "error";
}
