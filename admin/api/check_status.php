<?php

/** @var mysqli $conn */

include '../../includes/config.php';

// Ambil status absensi dari database
$query = mysqli_query($conn, "SELECT status_absensi FROM setting_absensi WHERE id = 1");
$data = mysqli_fetch_assoc($query);

// Kirimkan jawaban plain text ke ESP8266 (hanya kata 'buka' atau 'tutup')
if ($data) {
    echo $data['status_absensi'];
} else {
    echo "buka"; // Default jika data tidak ditemukan
}
