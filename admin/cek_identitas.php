<?php
include '../includes/config.php';

/** @var mysqli $conn */

$uid = mysqli_real_escape_string($conn, $_POST['uid']);
$metode = mysqli_real_escape_string($conn, $_POST['metode']);

// 1. Cek di tabel Siswa
$cekSiswa = mysqli_query($conn, "SELECT id, nama, 'siswa' as role FROM siswa WHERE uid_kartu = '$uid'");

// 2. Cek di tabel Guru
$cekGuru = mysqli_query($conn, "SELECT id, nama, 'guru' as role FROM guru WHERE uid_kartu = '$uid'");

if (mysqli_num_rows($cekSiswa) > 0) {
    $data = mysqli_fetch_assoc($cekSiswa);
    prosesAbsen($conn, $data['id'], 'siswa', $data['nama']);
} elseif (mysqli_num_rows($cekGuru) > 0) {
    $data = mysqli_fetch_assoc($cekGuru);
    prosesAbsen($conn, $data['id'], 'guru', $data['nama']);
} else {
    // KONDISI: TIDAK DIKENAL (Register Mode)
    // Masukkan ke Hub pendaftaran agar admin bisa mendaftarkan sebagai Siswa atau Guru
    $query_hub = "INSERT INTO identifikasi_temp (uid_value, metode) VALUES ('$uid', '$metode') 
                  ON DUPLICATE KEY UPDATE waktu_scan = NOW()";
    mysqli_query($conn, $query_hub);

    echo json_encode(["status" => "unregistered", "uid" => $uid]);
}

function prosesAbsen($conn, $id, $role, $nama)
{
    // Logika simpan absen ke tabel kehadiran
    $sql = "INSERT INTO kehadiran (id_user, role, waktu) VALUES ('$id', '$role', NOW())";
    mysqli_query($conn, $sql);
    echo json_encode(["status" => "success", "nama" => $nama, "role" => $role]);
}
