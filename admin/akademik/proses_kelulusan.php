<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kelas       = isset($_POST['id_kelas']) ? mysqli_real_escape_string($conn, $_POST['id_kelas']) : '';
    $siswa_terpilih = isset($_POST['siswa']) ? $_POST['siswa'] : [];

    if (empty($siswa_terpilih)) {
        $_SESSION['error'] = "Silakan centang minimal <b>satu siswa</b> yang layak diluluskan terlebih dahulu.";
        $redirect = $id_kelas ? "kelulusan.php?id_kelas=$id_kelas" : "kelulusan.php";
        header("Location: $redirect");
        exit();
    }

    $siswa_ids  = array_map('intval', $siswa_terpilih);
    $ids_string = implode(',', $siswa_ids);

    // Update status siswa menjadi 'alumni'[cite: 13]
    $query_update = "UPDATE siswa SET status = 'alumni' WHERE id IN ($ids_string)";

    if (mysqli_query($conn, $query_update)) {
        $affected = mysqli_affected_rows($conn);
        $_SESSION['sukses'] = "Sebanyak <b>{$affected} siswa</b> resmi diluluskan dan dipindahkan ke <b>Data Alumni</b>.";
        $redirect = $id_kelas ? "kelulusan.php?id_kelas=$id_kelas" : "kelulusan.php";
        header("Location: $redirect");
        exit();
    } else {
        $_SESSION['error'] = "Gagal memperbarui data kelulusan: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
        $redirect = $id_kelas ? "kelulusan.php?id_kelas=$id_kelas" : "kelulusan.php";
        header("Location: $redirect");
        exit();
    }
} else {
    header("Location: kelulusan.php");
    exit();
}
