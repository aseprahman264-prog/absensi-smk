<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kelas = $_POST['id_kelas'];
    $id_mapel = $_POST['id_mapel'];
    $jenis_nilai = $_POST['jenis_nilai'];
    $tgl_input = date('Y-m-d H:i:s');

    // MODE EDIT SATUAN (MODAL)
    if (isset($_POST['nilai_single_mode'])) {
        $id_siswa = $_POST['id_siswa_single'];
        $skor = $_POST['skor_single'];
        $data_nilai = [$id_siswa => $skor];
    } else {
        // MODE UPDATE MASAL (FORM)
        $data_nilai = $_POST['nilai'];
    }

    foreach ($data_nilai as $id_siswa => $skor) {
        if ($skor === '') continue;

        $cek = mysqli_query($conn, "SELECT id_nilai FROM nilai 
                                    WHERE id_siswa = '$id_siswa' 
                                    AND id_mapel = '$id_mapel' 
                                    AND jenis_nilai = '$jenis_nilai'");

        if (mysqli_num_rows($cek) > 0) {
            $query = "UPDATE nilai SET skor = '$skor', tgl_input = '$tgl_input' 
                      WHERE id_siswa = '$id_siswa' AND id_mapel = '$id_mapel' AND jenis_nilai = '$jenis_nilai'";
        } else {
            $query = "INSERT INTO nilai (id_siswa, id_mapel, jenis_nilai, skor, tgl_input) 
                      VALUES ('$id_siswa', '$id_mapel', '$jenis_nilai', '$skor', '$tgl_input')";
        }
        mysqli_query($conn, $query);
    }

    header("Location: detail_nilai.php?id_kelas=$id_kelas&id_mapel=$id_mapel&jenis_nilai=$jenis_nilai");
    exit();
}
