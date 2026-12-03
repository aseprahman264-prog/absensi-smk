<?php
include 'config.php';

/** @var mysqli $conn */

date_default_timezone_set('Asia/Jakarta');

$rfid_uid = $_POST['rfid_uid'];
$hari_ini = date('l');
$jam_sekarang = date('H:i:s');
$tgl_sekarang = date('Y-m-d');
$u_time = time();

// 1. CEK JADWAL
$q_jadwal = mysqli_query($conn, "SELECT * FROM jadwal_absensi WHERE hari = '$hari_ini'");
$jadwal = mysqli_fetch_assoc($q_jadwal);

// 2. CEK USER (GURU/SISWA)
$user = null;
$role = '';
$cek_s = mysqli_query($conn, "SELECT * FROM siswa WHERE rfid_uid = '$rfid_uid'");
if (mysqli_num_rows($cek_s) > 0) {
    $user = mysqli_fetch_assoc($cek_s);
    $role = 'siswa';
    $id_user = $user['nis'];
    $kolom = 'nis';
} else {
    $cek_g = mysqli_query($conn, "SELECT * FROM guru WHERE rfid_uid = '$rfid_uid'");
    if (mysqli_num_rows($cek_g) > 0) {
        $user = mysqli_fetch_assoc($cek_g);
        $role = 'guru';
        $id_user = $user['nip'];
        $kolom = 'nip';
    }
}

if (!$user) {
    die(json_encode(['status' => 'error', 'msg' => 'KARTU TIDAK TERDAFTAR']));
}

// 3. LOGIKA FILTER JADWAL
$status_final = "";
$boleh_insert = false;

if ($jam_sekarang < $jadwal['jam_buka']) {
    $status_final = "DITOLAK: TERLALU PAGI";
} elseif ($jam_sekarang >= $jadwal['jam_buka'] && $jam_sekarang <= $jadwal['jam_terlambat']) {
    $status_final = "MASUK TEPAT WAKTU";
    $boleh_insert = true;
} elseif ($jam_sekarang > $jadwal['jam_terlambat'] && $jam_sekarang < $jadwal['jam_pulang']) {
    $status_final = "TERLAMBAT";
    $boleh_insert = true;
} elseif ($jam_sekarang >= $jadwal['jam_pulang']) {
    $status_final = "PULANG";
    $boleh_insert = true;
} else {
    $status_final = "DITOLAK: DILUAR JAM";
}

// 4. INSERT KE TABEL UTAMA (Hanya jika lolos jadwal)
if ($boleh_insert) {
    $tabel_absen = ($role == 'siswa') ? 'absensi_siswa' : 'absensi_guru';
    // Cek double scan di tanggal yang sama dengan status yang sama
    $cek_double = mysqli_query($conn, "SELECT * FROM $tabel_absen WHERE $kolom = '$id_user' AND tanggal = '$tgl_sekarang' AND status = '$status_final'");

    if (mysqli_num_rows($cek_double) == 0) {
        mysqli_query($conn, "INSERT INTO $tabel_absen ($kolom, tanggal, jam, status) VALUES ('$id_user', '$tgl_sekarang', '$jam_sekarang', '$status_final')");
    } else {
        $status_final = "SUDAH ABSEN: " . $status_final;
    }
}

// 5. KIRIM KE LOG MONITOR (Data inilah yang dibaca file get_latest_attendance.php)
mysqli_query($conn, "INSERT INTO log_monitor (nama, role, status, jam, foto, unix_time) 
                     VALUES ('" . $user['nama'] . "', '$role', '$status_final', '$jam_sekarang', '" . $user['foto'] . "', '$u_time')");

echo json_encode(['status' => 'success', 'msg' => $status_final]);
