<?php
include '../includes/config.php';

/** @var mysqli $conn */

// Menghapus seluruh isi tabel tmprfid
$query = mysqli_query($conn, "TRUNCATE TABLE tmprfid");

if ($query) {
    // Kembali ke halaman identifikasi dengan status sukses
    header("Location: identifikasi.php?status=cleared");
} else {
    echo "Gagal membersihkan log: " . mysqli_error($conn);
}
