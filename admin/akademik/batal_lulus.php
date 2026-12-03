<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 1. MODE BATAL MASSAL (DARI CHECKBOX DI DATA ALUMNI)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siswa_dipilih = isset($_POST['siswa']) ? $_POST['siswa'] : [];

    if (empty($siswa_dipilih)) {
        $_SESSION['error'] = "Silakan centang minimal <b>satu alumni</b> terlebih dahulu untuk dibatalkan kelulusannya.";
        header("Location: data_alumni.php");
        exit();
    }

    $siswa_ids  = array_map('intval', $siswa_dipilih);
    $ids_string = implode(',', $siswa_ids);

    $update = mysqli_query($conn, "UPDATE siswa SET status = 'aktif' WHERE id IN ($ids_string)");

    if ($update) {
        $affected = mysqli_affected_rows($conn);
        $_SESSION['sukses'] = "Status kelulusan sebanyak <b>{$affected} siswa</b> berhasil dibatalkan dan dikembalikan ke <b>status aktif</b>.";
    } else {
        $_SESSION['error'] = "Gagal membatalkan kelulusan massal: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
    }

    header("Location: data_alumni.php");
    exit();
}

// 2. MODE BATAL SATUAN (DARI TOMBOL PER BARIS)[cite: 12]
if (isset($_GET['id'])) {
    $id_siswa = mysqli_real_escape_string($conn, $_GET['id']);

    // Ambil data nama siswa terlebih dahulu[cite: 12]
    $get_siswa  = mysqli_query($conn, "SELECT nama FROM siswa WHERE id = '$id_siswa'");
    $data_siswa = $get_siswa ? mysqli_fetch_assoc($get_siswa) : null;
    $nama_siswa = isset($data_siswa['nama']) ? htmlspecialchars($data_siswa['nama']) : 'Siswa';

    // Ubah status dari 'alumni' kembali menjadi 'aktif'[cite: 12]
    $update = mysqli_query($conn, "UPDATE siswa SET status = 'aktif' WHERE id = '$id_siswa'");

    if ($update) {
        $_SESSION['sukses'] = "Status kelulusan atas nama <b>{$nama_siswa}</b> berhasil dibatalkan dan dikembalikan ke <b>status aktif</b>.";
    } else {
        $_SESSION['error'] = "Gagal membatalkan kelulusan untuk <b>{$nama_siswa}</b>: " . htmlspecialchars(mysqli_error($conn));
    }

    header("Location: data_alumni.php");
    exit();
}

header("Location: data_alumni.php");
exit();
