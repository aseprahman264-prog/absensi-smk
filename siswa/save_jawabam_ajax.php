<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

/** @var mysqli $conn */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id_user  = $_SESSION['id_user'] ?? $_SESSION['id'] ?? '';
$nisn_sess = $_SESSION['nisn'] ?? $id_user;

$id_ujian = isset($_POST['id_ujian']) ? (int)$_POST['id_ujian'] : 0;
$id_soal  = isset($_POST['id_soal']) ? (int)$_POST['id_soal'] : 0;
$jawaban  = isset($_POST['jawaban']) ? mysqli_real_escape_string($conn, trim($_POST['jawaban'])) : '';

// Ambil NIS dan ID pasti dari siswa
$q_siswa = mysqli_query($conn, "SELECT id, nis FROM siswa WHERE nis = '$nisn_sess' OR id = '$id_user' OR email = '$id_user'");
if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
    $s = mysqli_fetch_assoc($q_siswa);
    $nis_fix = !empty($s['nis']) ? $s['nis'] : $s['id'];
} else {
    $nis_fix = $nisn_sess;
}

if ($id_ujian > 0 && $id_soal > 0 && !empty($nis_fix)) {
    // 1. Simpan/Update Jawaban Siswa
    $sql = "INSERT INTO jawaban_siswa (id_ujian, id_soal, nisn, jawaban_siswa) 
            VALUES ('$id_ujian', '$id_soal', '$nis_fix', '$jawaban')
            ON DUPLICATE KEY UPDATE jawaban_siswa = '$jawaban'";
    mysqli_query($conn, $sql);

    // 2. Pastikan Status di nilai_ujian berada pada 'Sedang Mengerjakan' jika belum ada
    $q_chk = mysqli_query($conn, "SELECT id_nilai FROM nilai_ujian WHERE id_ujian = '$id_ujian' AND nisn = '$nis_fix'");
    if ($q_chk && mysqli_num_rows($q_chk) == 0) {
        $waktu_mulai = date('Y-m-d H:i:s');
        mysqli_query($conn, "INSERT INTO nilai_ujian (id_ujian, nisn, waktu_mulai, status) VALUES ('$id_ujian', '$nis_fix', '$waktu_mulai', 'Sedang Mengerjakan')");
    }

    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error']);
exit;
