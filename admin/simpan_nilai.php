<?php
include '../includes/config.php';

/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_mapel = $_POST['id_mapel'];
    $jenis_nilai = $_POST['jenis_nilai'];
    $tgl_now = date('Y-m-d');

    foreach ($_POST['nilai'] as $id_siswa => $skor) {
        if ($skor !== "") {
            // Logika: Jika sudah ada nilainya (berdasarkan siswa, mapel, & jenis), maka UPDATE. Jika belum, maka INSERT.
            $sql = "INSERT INTO nilai (id_siswa, id_mapel, jenis_nilai, skor, tgl_input) 
                    VALUES ('$id_siswa', '$id_mapel', '$jenis_nilai', '$skor', '$tgl_now')
                    ON DUPLICATE KEY UPDATE skor = '$skor', tgl_input = '$tgl_now'";
            mysqli_query($conn, $sql);
        }
    }

    header("Location: nilai.php?status=sukses");
}
