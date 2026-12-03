<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

// 1. MODE BATAL MASSAL (DARI CHECKBOX TAB SUDAH DIPROSES)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kelas_asal     = mysqli_real_escape_string($conn, $_POST['id_kelas_asal'] ?? '');
    $id_kelas_sekarang = mysqli_real_escape_string($conn, $_POST['id_kelas_tujuan'] ?? '');
    $siswa_dipilih     = isset($_POST['siswa']) ? $_POST['siswa'] : [];

    if (empty($siswa_dipilih)) {
        $_SESSION['error'] = "Silakan centang minimal <b>satu siswa</b> terlebih dahulu untuk membatalkan kenaikan kelas.";
        header("Location: kenaikan_kelas.php?id_kelas=$id_kelas_asal&status=sudah");
        exit();
    }

    mysqli_begin_transaction($conn);

    try {
        // Ambil nama kelas asal untuk pesan notifikasi
        $res_asal  = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_asal'");
        $data_asal = $res_asal ? mysqli_fetch_assoc($res_asal) : null;

        if (!$data_asal) {
            throw new Exception("Kelas asal tidak ditemukan di database!");
        }
        $nama_kelas_asal = $data_asal['nama_kelas'];

        $jumlah_batal = 0;
        foreach ($siswa_dipilih as $id_siswa) {
            $id_siswa_clean = mysqli_real_escape_string($conn, $id_siswa);
            $update = mysqli_query($conn, "
                UPDATE siswa 
                SET id_kelas = '$id_kelas_asal', 
                    status_kenaikan = 0 
                WHERE id = '$id_siswa_clean'
            ");

            if (!$update) {
                throw new Exception("Gagal membatalkan kenaikan siswa ID: <b>$id_siswa_clean</b>");
            }
            $jumlah_batal++;
        }

        mysqli_commit($conn);

        $_SESSION['sukses'] = "Kenaikan kelas sebanyak <b>{$jumlah_batal} siswa</b> berhasil dibatalkan dan dikembalikan ke kelas <b>{$nama_kelas_asal}</b>.";
        header("Location: kenaikan_kelas.php?id_kelas=$id_kelas_asal&status=belum");
        exit();
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = $e->getMessage();
        header("Location: kenaikan_kelas.php?id_kelas=$id_kelas_asal&status=sudah");
        exit();
    }
}

// 2. MODE BATAL SATUAN (DARI TOMBOL PER BARIS)
if (isset($_GET['id']) && isset($_GET['id_kelas'])) {
    $id_siswa          = mysqli_real_escape_string($conn, $_GET['id']);
    $id_kelas_sekarang = mysqli_real_escape_string($conn, $_GET['id_kelas']);

    $res_sw     = mysqli_query($conn, "SELECT nama FROM siswa WHERE id = '$id_siswa'");
    $d_sw       = $res_sw ? mysqli_fetch_assoc($res_sw) : null;
    $nama_siswa = $d_sw ? htmlspecialchars($d_sw['nama']) : 'Siswa';

    $res  = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_sekarang'");
    $data = $res ? mysqli_fetch_assoc($res) : null;

    if ($data) {
        $nama_kelas_tujuan = trim(preg_replace('/\s+/', ' ', $data['nama_kelas']));
        $parts             = explode(' ', $nama_kelas_tujuan);
        $tingkat           = strtoupper($parts[0]);
        $jurusan           = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        $tingkat_asal    = ($tingkat == 'XII') ? 'XI' : 'X';
        $nama_kelas_asal = trim($tingkat_asal . ' ' . $jurusan);

        $res_asal  = mysqli_query($conn, "SELECT id_kelas FROM kelas WHERE nama_kelas = '$nama_kelas_asal'");
        $data_asal = $res_asal ? mysqli_fetch_assoc($res_asal) : null;

        if ($data_asal) {
            $id_kelas_asal = $data_asal['id_kelas'];

            $update = mysqli_query($conn, "
                UPDATE siswa 
                SET id_kelas = '$id_kelas_asal', 
                    status_kenaikan = 0 
                WHERE id = '$id_siswa'
            ");

            if ($update) {
                $_SESSION['sukses'] = "Kenaikan kelas <b>{$nama_siswa}</b> berhasil dibatalkan dan dikembalikan ke kelas <b>{$nama_kelas_asal}</b>.";
                header("Location: kenaikan_kelas.php?id_kelas=$id_kelas_asal&status=belum");
                exit();
            }
        }
    }
}

$_SESSION['error'] = "Gagal membatalkan kenaikan kelas siswa.";
header("Location: kenaikan_kelas.php");
exit();
