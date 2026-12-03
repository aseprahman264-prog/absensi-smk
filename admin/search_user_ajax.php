<?php
require_once '../includes/config.php';

/** @var mysqli $conn */

$key = mysqli_real_escape_string($conn, $_GET['key']);

// Cari di tabel guru dan siswa
$q = mysqli_query($conn, "
    SELECT id, nama, 'guru' as role FROM guru WHERE nama LIKE '%$key%' 
    UNION 
    SELECT id, nama, 'siswa' as role FROM siswa WHERE nama LIKE '%$key%' 
    LIMIT 10
");

if (mysqli_num_rows($q) > 0) {
    while ($row = mysqli_fetch_assoc($q)) {
        echo "<a href='chat.php?kontak=" . $row['id'] . "' style='display:flex; align-items:center; gap:15px; padding:15px 25px; border-bottom:1px solid #f1f1f1; text-decoration:none; transition:0.2s;' onmouseover=\"this.style.background='#f8faff'\" onmouseout=\"this.style.background='white'\">
                <div style='width:35px; height:35px; background:#4318FF; border-radius:10px; color:white; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:12px;'>" . substr($row['nama'], 0, 1) . "</div>
                <div>
                    <div style='font-weight:800; font-size:14px; color:#1B2559;'>" . $row['nama'] . "</div>
                    <small style='color:#8F9BBA; text-transform:uppercase; font-size:10px; font-weight:700;'>" . $row['role'] . "</small>
                </div>
              </a>";
    }
} else {
    echo "<div class='p-4 text-center text-muted' style='font-size:13px;'>Nama tidak ditemukan...</div>";
}
