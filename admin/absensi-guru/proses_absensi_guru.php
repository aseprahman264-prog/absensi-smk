<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

/** @var mysqli $koneksi */
require_once '../../includes/config.php';
if (!isset($conn)) {
    $conn = $koneksi;
}

date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status']) && is_array($_POST['status'])) {
    $tgl_today    = date('Y-m-d');
    $jam_sekarang = date('H:i:s');

    $hari_map = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu'
    ];
    $hari_ini = $hari_map[date('l')];

    // 1. CEK STATUS GLOBAL ABSENSI (BUKA / TUTUP)
    $q_setting = mysqli_query($conn, "SELECT status_absensi FROM setting_absensi WHERE id = 1 LIMIT 1");
    $d_setting = $q_setting ? mysqli_fetch_assoc($q_setting) : null;
    $status_absensi_db = $d_setting ? strtolower(trim($d_setting['status_absensi'])) : 'buka';

    if ($status_absensi_db === 'tutup') {
        $_SESSION['error'] = "Presensi ditolak! Sistem absensi sedang dalam status <b>TUTUP</b> oleh administrator.";
        header("Location: absensi_guru.php");
        exit();
    }

    // 2. CEK JADWAL JAM BUKA & BATAS JAM TERLAMBAT HARI INI
    $q_jadwal = mysqli_query($conn, "SELECT jam_buka, jam_terlambat, is_libur FROM jadwal_absensi WHERE LOWER(hari) = LOWER('$hari_ini') LIMIT 1");
    $d_jadwal = $q_jadwal ? mysqli_fetch_assoc($q_jadwal) : null;

    if (!$d_jadwal || (isset($d_jadwal['is_libur']) && $d_jadwal['is_libur'] == 1)) {
        $_SESSION['error'] = "Presensi ditolak! Tidak ada jadwal absensi aktif untuk hari <b>$hari_ini</b>.";
        header("Location: absensi_guru.php");
        exit();
    }

    $jam_buka      = !empty($d_jadwal['jam_buka']) ? $d_jadwal['jam_buka'] : '06:00:00';
    $jam_terlambat = !empty($d_jadwal['jam_terlambat']) ? $d_jadwal['jam_terlambat'] : '07:15:00';

    // TOLAK JIKA SEBELUM JAM BUKA
    if ($jam_sekarang < $jam_buka) {
        $_SESSION['error'] = "Presensi ditolak! Sesi absensi hari ini belum dibuka (Jam buka: <b>" . substr($jam_buka, 0, 5) . " WIB</b>, waktu saat ini: <b>" . substr($jam_sekarang, 0, 5) . " WIB</b>).";
        header("Location: absensi_guru.php");
        exit();
    }

    // TOLAK JIKA MELEWATI BATAS JAM TERLAMBAT
    if ($jam_sekarang > $jam_terlambat) {
        $_SESSION['error'] = "Presensi ditolak! Anda mengirim presensi di luar jam yang ditentukan (Batas maksimal: <b>" . substr($jam_terlambat, 0, 5) . " WIB</b>, waktu saat ini: <b>" . substr($jam_sekarang, 0, 5) . " WIB</b>).";
        header("Location: absensi_guru.php");
        exit();
    }

    // 3. PROSES SIMPAN DATA JIKA MASIH DALAM RENTANG JAM YANG DITENTUKAN
    $berhasil = 0;
    $gagal    = 0;

    foreach ($_POST['status'] as $key_identifier => $status_raw) {
        $key_identifier = mysqli_real_escape_string($conn, trim($key_identifier));
        $status         = mysqli_real_escape_string($conn, trim($status_raw));

        // Cari data guru (cocokkan NIP maupun ID agar kompatibel keduanya)
        $q_guru = mysqli_query($conn, "SELECT nip, nama FROM guru WHERE nip = '$key_identifier' OR id = '$key_identifier' LIMIT 1");

        if ($q_guru && $g = mysqli_fetch_assoc($q_guru)) {
            $nip = trim($g['nip']);

            // Set jam masuk hanya jika statusnya Hadir (jika Izin/Sakit/Alpa set 00:00:00)
            $jam_input = (strtolower($status) === 'hadir') ? $jam_sekarang : '00:00:00';

            // CEK: Apakah sudah ada data presensi hari ini
            $cek = mysqli_query($conn, "SELECT id_absensi, keterangan FROM absensi_guru WHERE nip = '$nip' AND tanggal = '$tgl_today' LIMIT 1");
            $data_exist = ($cek) ? mysqli_fetch_assoc($cek) : null;

            if (!$data_exist) {
                // INSERT BARU (Validasi Admin)
                $sql_ins = "INSERT INTO absensi_guru (nip, tanggal, jam_masuk, status, keterangan) 
                            VALUES ('$nip', '$tgl_today', '$jam_input', '$status', 'Validasi Admin')";
                if (mysqli_query($conn, $sql_ins)) {
                    $berhasil++;
                } else {
                    $gagal++;
                }
            } else {
                // UPDATE DATA YANG SUDAH ADA
                $ket_baru = "Divalidasi Admin";
                $sql_upd = "UPDATE absensi_guru SET 
                            status = '$status', 
                            keterangan = IF(keterangan IS NULL OR keterangan = '', '$ket_baru', CONCAT(keterangan, ' - $ket_baru'))
                            WHERE nip = '$nip' AND tanggal = '$tgl_today'";
                if (mysqli_query($conn, $sql_upd)) {
                    $berhasil++;
                } else {
                    $gagal++;
                }
            }
        }
    }

    if ($berhasil > 0) {
        $_SESSION['sukses'] = "Sebanyak <b>$berhasil data presensi guru</b> hari ini berhasil disimpan & dikunci!";
    } elseif ($gagal > 0) {
        $_SESSION['error'] = "Gagal menyimpan presensi ke database: " . mysqli_error($conn);
    } else {
        $_SESSION['error'] = "Tidak ada data presensi baru yang diperbarui.";
    }

    header("Location: absensi_guru.php");
    exit();
}

// REDIRECT JIKA AKSES LANGSUNG TANPA POST
header("Location: absensi_guru.php");
exit();
