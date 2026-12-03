<?php
include '../../includes/config.php';

$uid = isset($_GET['uid']) ? mysqli_real_escape_string($conn, $_GET['uid']) : '';

if (empty($uid)) {
    echo json_encode(['status' => 'empty']);
    exit;
}

// Cek di tabel Siswa
$querySiswa = mysqli_query($conn, "SELECT id, nama FROM siswa WHERE uid_qr = '$uid' LIMIT 1");
if (mysqli_num_rows($querySiswa) > 0) {
    $data = mysqli_fetch_assoc($querySiswa);
    echo json_encode([
        'status' => 'owned',
        'nama'   => $data['nama'],
        'role'   => 'siswa',
        'uid_sistem' => $uid
    ]);
    exit;
}

// Cek di tabel Guru
$queryGuru = mysqli_query($conn, "SELECT id, nama FROM guru WHERE uid_qr = '$uid' LIMIT 1");
if (mysqli_num_rows($queryGuru) > 0) {
    $data = mysqli_fetch_assoc($queryGuru);
    echo json_encode([
        'status' => 'owned',
        'nama'   => $data['nama'],
        'role'   => 'guru',
        'uid_sistem' => $uid
    ]);
    exit;
}

echo json_encode(['status' => 'available']);
