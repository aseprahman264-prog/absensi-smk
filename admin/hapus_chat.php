<?php
session_start();
require_once 'includes/config.php'; // Pastikan path config benar

if (!isset($_SESSION['id_user'])) {
    die("Error: Session tidak ditemukan. Silakan login ulang.");
}

$my_id = $_SESSION['id_user'];
$my_role = $_SESSION['role'];

$target_id = $_GET['target_id'] ?? '';
$target_role = $_GET['target_role'] ?? '';

if (empty($target_id) || empty($target_role)) {
    die("Error: Parameter target (ID/Role) kosong di URL.");
}

$target_id = mysqli_real_escape_string($conn, $target_id);
$target_role = mysqli_real_escape_string($conn, $target_role);

$query = "DELETE FROM pesan WHERE 
          (id_pengirim = '$my_id' AND role_pengirim = '$my_role' AND id_penerima = '$target_id' AND role_penerima = '$target_role') 
          OR 
          (id_pengirim = '$target_id' AND role_pengirim = '$target_role' AND id_penerima = '$my_id' AND role_penerima = '$my_role')";

if (mysqli_query($conn, $query)) {
    echo "success";
} else {
    echo "Error SQL: " . mysqli_error($conn);
}
