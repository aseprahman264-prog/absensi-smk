<?php
session_start();
include '../includes/config.php';

if (isset($_POST['simpan'])) {
    $id_guru   = $_SESSION['id'] ?? $_SESSION['id_guru'] ?? 1;
    $id_jadwal = $_POST['id_jadwal'];
    $materi    = mysqli_real_escape_string($conn, $_POST['materi']);
    $metode    = $_POST['metode'];
    $tanggal   = date('Y-m-d');

    // Ambil id_kelas secara otomatis dari tabel jadwal
    $res = mysqli_query($conn, "SELECT id_kelas FROM jadwal WHERE id_jadwal = '$id_jadwal'");
    $data = mysqli_fetch_assoc($res);
    $id_kelas = $data['id_kelas'];

    // Query simpan ke tabel jurnal_guru
    $sql = "INSERT INTO jurnal_guru (id_guru, id_jadwal, id_kelas, tanggal, materi, metode, status_verifikasi) 
            VALUES ('$id_guru', '$id_jadwal', '$id_kelas', '$tanggal', '$materi', '$metode', 'Pending')";

    if (mysqli_query($conn, $sql)) {
        header("Location: jurnal.php?status=sukses");
    } else {
        // Jika gagal, tampilkan error database
        die("Gagal Simpan: " . mysqli_error($conn));
    }
} else {
    header("Location: jurnal.php");
}
