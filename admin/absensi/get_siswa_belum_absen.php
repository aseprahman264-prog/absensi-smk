<?php

/** @var mysqli $conn */

include '../../includes/config.php';
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

$tgl_hari_ini = date('Y-m-d');

// Query mengambil seluruh siswa AKTIF yang BELUM ABSEN MASUK hari ini
$query = "SELECT s.nis, s.nama, k.nama_kelas 
          FROM siswa s 
          LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
          WHERE (s.status = 'Aktif' OR s.status = 'aktif')
          AND s.nis NOT IN (
              SELECT DISTINCT nis 
              FROM absensi_siswa 
              WHERE tanggal = '$tgl_hari_ini' AND jam_masuk IS NOT NULL AND jam_masuk != '00:00:00'
          )
          ORDER BY k.nama_kelas ASC, s.nama ASC";

$result = mysqli_query($conn, $query);

$data_belum_absen = array();

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $nama_kelas = !empty($row['nama_kelas']) ? $row['nama_kelas'] : 'Tanpa Kelas';

        if (!isset($data_belum_absen[$nama_kelas])) {
            $data_belum_absen[$nama_kelas] = array();
        }

        $data_belum_absen[$nama_kelas][] = array(
            'nis'  => $row['nis'],
            'nama' => $row['nama']
        );
    }
}

// Kembalikan data dalam format JSON
echo json_encode($data_belum_absen);
