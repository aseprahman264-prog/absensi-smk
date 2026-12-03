<?php
include '../../includes/config.php';

function generateRandomQR($length = 8)
{
    // Karakter yang digunakan (tanpa angka 0 atau huruf O untuk menghindari bingung)
    $characters = '123456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return 'QR' . $randomString;
}

$isUnique = false;
$newUID = '';

// Lakukan pengecekan agar kode benar-benar belum ada di database
while (!$isUnique) {
    $newUID = generateRandomQR(6); // Hasilnya misal: QR-A7B9K2P4

    // Cek di tabel guru
    $checkGuru = mysqli_query($conn, "SELECT id FROM guru WHERE uid_qr = '$newUID'");
    // Cek di tabel siswa
    $checkSiswa = mysqli_query($conn, "SELECT id FROM siswa WHERE uid_qr = '$newUID'");

    if (mysqli_num_rows($checkGuru) == 0 && mysqli_num_rows($checkSiswa) == 0) {
        $isUnique = true;
    }
}

echo $newUID;
