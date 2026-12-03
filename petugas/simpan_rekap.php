<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

if (isset($_POST['simpan_rekap'])) {
    $bulan = $_POST['bulan'];
    $tahun = $_POST['tahun'];

    // Ambil array dari form
    $id_guru_arr = $_POST['id_guru'];
    $kurang_jp_arr = $_POST['kurang_jp'];
    $ekskul_arr = $_POST['ekskul'];
    $potongan_arr = $_POST['potongan'];
    $total_terima_arr = $_POST['total_terima'];

    $success = true;

    // Looping semua data guru yang dikirim
    foreach ($id_guru_arr as $i => $id_guru) {
        $kurang = mysqli_real_escape_string($conn, $kurang_jp_arr[$i]);
        $ekskul = mysqli_real_escape_string($conn, $ekskul_arr[$i]);
        $potongan = mysqli_real_escape_string($conn, $potongan_arr[$i]);
        $total = mysqli_real_escape_string($conn, $total_terima_arr[$i]);

        // Logika ON DUPLICATE KEY UPDATE: 
        // Jika kombinasi id_guru, bulan, tahun sudah ada, maka lakukan UPDATE.
        // Jika belum ada, maka lakukan INSERT.
        $sql = "INSERT INTO penggajian (id_guru, bulan, tahun, kurang_jp, ekskul, potongan, total_terima) 
                VALUES ('$id_guru', '$bulan', '$tahun', '$kurang', '$ekskul', '$potongan', '$total')
                ON DUPLICATE KEY UPDATE 
                kurang_jp = '$kurang', 
                ekskul = '$ekskul', 
                potongan = '$potongan', 
                total_terima = '$total'";

        if (!mysqli_query($conn, $sql)) {
            $success = false;
            break;
        }
    }

    if ($success) {
        $_SESSION['msg'] = 'simpan';
    } else {
        $_SESSION['msg'] = 'gagal';
    }

    // Kembalikan ke halaman rekap dengan parameter bulan dan tahun yang sama
    header("Location: rekap_gaji.php?bulan=$bulan&tahun=$tahun");
    exit;
} else {
    header("Location: rekap_gaji.php");
    exit;
}
