<?php

/** @var mysqli $conn */

include '../../includes/config.php';
date_default_timezone_set('Asia/Jakarta');

$hari = $_GET['hari'];
if ($hari == "today") {
    $hari = date('l');
}

$q = mysqli_query($conn, "SELECT * FROM jadwal_absensi WHERE hari = '$hari'");
$d = mysqli_fetch_assoc($q);

$hari_indo = [
    'Monday' => 'SENIN',
    'Tuesday' => 'SELASA',
    'Wednesday' => 'RABU',
    'Thursday' => 'KAMIS',
    'Friday' => 'JUMAT',
    'Saturday' => 'SABTU',
    'Sunday' => 'MINGGU'
];

if ($d) {
    echo json_encode([
        'status' => 'success',
        'jam_masuk' => $d['jam_masuk'],
        'jam_pulang' => $d['jam_pulang'],
        'hari_indo' => $hari_indo[$hari]
    ]);
}
