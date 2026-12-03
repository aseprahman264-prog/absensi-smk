<?php
include '../includes/config.php';

/** @var mysqli $conn */
$jam_sekarang = date("H:i:s");
$hari_ini = date("l"); // Mengambil nama hari (Monday, Tuesday, dst)

// Update jam pulang di tabel jadwal khusus untuk hari ini
$update = mysqli_query($conn, "UPDATE jadwal SET jam_pulang = '$jam_sekarang' WHERE hari = '$hari_ini'");

if ($update) echo "success";
