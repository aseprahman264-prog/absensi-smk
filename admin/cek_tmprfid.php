<?php
error_reporting(0);
include '../includes/config.php';

/** @var mysqli $conn */

header('Content-Type: application/json');

$q_tmp = mysqli_query($conn, "SELECT * FROM tmprfid ORDER BY id DESC LIMIT 1");

if ($row = mysqli_fetch_assoc($q_tmp)) {
    $uid = $row['no_kartu'];
    $role = $row['tipe'];

    // Cari Nama
    $nama = "User";
    if ($role == 'guru') {
        $u = mysqli_query($conn, "SELECT nama FROM guru WHERE uid_qr='$uid' OR uid_rfid='$uid'");
    } else {
        $u = mysqli_query($conn, "SELECT nama FROM siswa WHERE uid_qr='$uid' OR uid_rfid='$uid'");
    }

    if ($user = mysqli_fetch_assoc($u)) $nama = $user['nama'];

    // Hapus dari tmprfid agar tidak terbaca dua kali
    mysqli_query($conn, "DELETE FROM tmprfid");

    echo json_encode([
        'status' => 'success',
        'nama' => $nama,
        'role' => ucwords($role),
        'waktu' => date('H:i:s')
    ]);
} else {
    echo json_encode(['status' => 'empty']);
}
