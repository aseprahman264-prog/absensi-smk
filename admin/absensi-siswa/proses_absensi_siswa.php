<?php

/** @var mysqli $koneksi */

session_start();
include_once '../../includes/config.php';
if (!isset($conn)) {
    $conn = $koneksi;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['status'])) {
    // 1. Tangkap id_kelas yang dikirim dari input hidden Langkah 1
    $id_kelas = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $tgl_today = date('Y-m-d');
    $jam = date('H:i:s');

    // Looping data absen siswa
    foreach ($_POST['status'] as $nis_kunci => $status) {

        $nis = mysqli_real_escape_string($conn, $nis_kunci);
        $status = mysqli_real_escape_string($conn, $status);

        // 2. Cek apakah record absensi untuk NIS tersebut di tanggal hari ini sudah ada
        $cek = mysqli_query($conn, "SELECT id_absensi FROM absensi_siswa WHERE nis = '$nis' AND tanggal = '$tgl_today'");

        if (mysqli_num_rows($cek) > 0) {
            // JIKA SUDAH ADA (Data RFID/QR terdeteksi):
            // TIMPA statusnya dan pastikan id_kelas juga ikut terupdate/sinkron
            mysqli_query($conn, "UPDATE absensi_siswa 
                                 SET status = '$status', id_kelas = '$id_kelas' 
                                 WHERE nis = '$nis' AND tanggal = '$tgl_today'");
        } else {
            // JIKA BELUM ADA (Siswa tidak tap mesin RFID/QR):
            // Buat baris baru (INSERT) dan masukkan id_kelas agar TIDAK MENJADI 0
            mysqli_query($conn, "INSERT INTO absensi_siswa (nis, id_kelas, tanggal, jam_masuk, status) 
                                 VALUES ('$nis', '$id_kelas', '$tgl_today', '$jam', '$status')");
        }
    }

    // Redirect balik ke halaman absensi dengan parameter sukses dan id_kelas yang sesuai
    header("Location: absensi_siswa.php?id_kelas=$id_kelas&msg=success");
    exit;
} else {
    header("Location: absensi_siswa.php");
    exit;
}
