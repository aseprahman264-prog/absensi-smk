<?php
include '../../includes/config.php';

$role = isset($_GET['role']) ? $_GET['role'] : '';

// Berikan opsi default agar dropdown tidak kosong di awal
echo '<option value="" selected disabled>-- Pilih Nama --</option>';

if ($role === 'siswa') {
    // Ambil siswa yang kolom uid_qr-nya masih kosong atau NULL
    $query = mysqli_query($conn, "SELECT id, nama FROM siswa WHERE uid_face IS NULL OR uid_face = '' ORDER BY nama ASC");

    if (mysqli_num_rows($query) > 0) {
        while ($row = mysqli_fetch_assoc($query)) {
            echo "<option value='{$row['id']}'>{$row['nama']}</option>";
        }
    } else {
        echo '<option value="" disabled>Semua siswa sudah punya QR</option>';
    }
} else if ($role === 'guru') {
    // Ambil guru yang kolom uid_qr-nya masih kosong atau NULL
    $query = mysqli_query($conn, "SELECT id, nama FROM guru WHERE uid_face IS NULL OR uid_face = '' ORDER BY nama ASC");

    if (mysqli_num_rows($query) > 0) {
        while ($row = mysqli_fetch_assoc($query)) {
            echo "<option value='{$row['id']}'>{$row['nama']}</option>";
        }
    } else {
        echo '<option value="" disabled>Semua guru sudah punya QR</option>';
    }
}
