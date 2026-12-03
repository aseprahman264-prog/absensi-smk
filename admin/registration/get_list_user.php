<?php
include '../../includes/config.php';

$role     = isset($_GET['role']) ? $_GET['role'] : '';
$id_kelas = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';

if ($role == 'siswa') {
    // JOIN tabel siswa (s) dengan tabel kelas (k) melalui id_kelas
    $where_kelas = !empty($id_kelas) ? " AND s.id_kelas = '$id_kelas' " : "";

    $sql = "SELECT s.id, s.nama, k.nama_kelas 
            FROM siswa s
            LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
            WHERE (s.uid_rfid = '' OR s.uid_rfid IS NULL)
            AND (s.status != 'Alumni' AND s.status != 'alumni' OR s.status IS NULL)
            $where_kelas
            ORDER BY k.nama_kelas ASC, s.nama ASC";
} else if ($role == 'guru') {
    $sql = "SELECT id, nama FROM guru 
            WHERE (uid_rfid = '' OR uid_rfid IS NULL) 
            ORDER BY nama ASC";
} else {
    die('<option value="">Role tidak valid</option>');
}

$q = mysqli_query($conn, $sql);

if (!$q) {
    echo '<option value="">Error Database: ' . mysqli_error($conn) . '</option>';
} else {
    if (mysqli_num_rows($q) > 0) {
        echo '<option value="">-- Pilih Nama --</option>';
        while ($row = mysqli_fetch_assoc($q)) {
            if ($role == 'siswa') {
                $kelas = !empty($row['nama_kelas']) ? ' (' . htmlspecialchars($row['nama_kelas']) . ')' : '';
                echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['nama']) . $kelas . '</option>';
            } else {
                echo '<option value="' . $row['id'] . '">' . htmlspecialchars($row['nama']) . '</option>';
            }
        }
    } else {
        $info_kelas = !empty($id_kelas) ? " di kelas ini" : "";
        echo '<option value="">Data ' . htmlspecialchars($role) . $info_kelas . ' sudah ber-RFID semua</option>';
    }
}
