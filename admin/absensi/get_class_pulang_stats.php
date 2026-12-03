<?php

/** @var mysqli $conn */

include '../../includes/config.php';
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

$tgl = date('Y-m-d');
$q_kelas = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$response = array();

if ($q_kelas && mysqli_num_rows($q_kelas) > 0) {
    while ($k = mysqli_fetch_assoc($q_kelas)) {
        $id_kelas = $k['id_kelas'];

        // Hitung siswa aktif yang sudah ada jam pulang hari ini
        $q_pulang = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total 
                                     FROM absensi_siswa a 
                                     JOIN siswa s ON a.nis = s.nis 
                                     WHERE a.id_kelas = '$id_kelas' 
                                     AND a.tanggal = '$tgl' 
                                     AND (s.status = 'Aktif' OR s.status = 'aktif')
                                     AND a.jam_pulang IS NOT NULL AND a.jam_pulang != '00:00:00'");
        $d_pulang = mysqli_fetch_assoc($q_pulang);
        $total_pulang = (int)($d_pulang['total'] ?? 0);

        // Hitung total siswa aktif
        $q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_kelas' AND (status = 'Aktif' OR status = 'aktif')");
        $d_total = mysqli_fetch_assoc($q_total);
        $total_siswa = (int)($d_total['total'] ?? 0);

        $response[] = array(
            'nama_kelas' => $k['nama_kelas'],
            'pulang'     => $total_pulang,
            'total'      => $total_siswa
        );
    }
}

echo json_encode($response);
