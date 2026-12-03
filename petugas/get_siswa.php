<?php
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_GET['nama'])) {
    $nama = mysqli_real_escape_string($conn, $_GET['nama']);

    // Query JOIN menggunakan kolom id_kelas sebagai penghubung
    $sql = "SELECT s.nis, k.nama_kelas 
            FROM siswa s 
            JOIN kelas k ON s.id_kelas = k.id_kelas 
            WHERE s.nama = '$nama' LIMIT 1";

    $query = mysqli_query($conn, $sql);

    if ($query && mysqli_num_rows($query) > 0) {
        $row = mysqli_fetch_assoc($query);
        echo json_encode([
            'status' => 'success',
            'nis'    => $row['nis'],
            'kelas'  => $row['nama_kelas']
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'nis'    => '',
            'kelas'  => 'Data tidak ditemukan'
        ]);
    }
    exit;
}
