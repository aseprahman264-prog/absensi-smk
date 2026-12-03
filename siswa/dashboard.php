<?php
session_start();
require_once '../includes/config.php';

/** @var mysqli $conn */

// --- LOGIKA SERVER-SIDE ---
$query_mt = mysqli_query($conn, "SELECT value FROM settings WHERE nama_setting = 'maintenance_mode'");
$data_mt = $query_mt ? mysqli_fetch_assoc($query_mt) : null;
if ($data_mt && $data_mt['value'] === 'on') {
    header("Location: ../maintenance_info.php");
    exit;
}

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

// --- CEK PAGE AKTIF UNTUK BOTTOM NAV MOBILE ---
$current_page = basename($_SERVER['PHP_SELF']);

// --- DATA USER SISWA ---
$id_user_session = $_SESSION['id_user'];
$q_siswa = mysqli_query($conn, "SELECT s.*, k.nama_kelas, k.wali_kelas 
                                FROM siswa s 
                                LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                WHERE s.id = '$id_user_session'");
$d_siswa = $q_siswa ? mysqli_fetch_assoc($q_siswa) : null;

$nama_db      = isset($d_siswa['nama']) ? $d_siswa['nama'] : 'Siswa';
$nama_lengkap = ucwords(strtolower(trim($nama_db)));
$id_kelas     = isset($d_siswa['id_kelas']) ? $d_siswa['id_kelas'] : '';
$nis_siswa    = isset($d_siswa['nis']) ? $d_siswa['nis'] : '';
$nama_kelas   = isset($d_siswa['nama_kelas']) ? $d_siswa['nama_kelas'] : '-';
$wali_kelas   = !empty($d_siswa['wali_kelas']) ? $d_siswa['wali_kelas'] : 'Belum Ditentukan';
$foto_siswa   = !empty($d_siswa['foto']) ? "../assets/img/siswa/" . $d_siswa['foto'] : "https://ui-avatars.com/api/?name=" . urlencode($nama_lengkap) . "&background=4318FF&color=fff";

// --- HITUNG PESAN UNREAD UNTUK BADGE NOTIFIKASI ---
$q_unread_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan 
                                     WHERE id_penerima = '$id_user_session' 
                                       AND role_penerima = 'siswa' 
                                       AND status_pesan = 'unread'");
$row_unread_msg   = $q_unread_msg ? mysqli_fetch_assoc($q_unread_msg) : ['total' => 0];
$total_pesan_baru = (int)($row_unread_msg['total'] ?? 0);

// Logika Jurusan & Warna Header Dinamis
$id_jur_ref = isset($d_siswa['id_jurusan']) ? $d_siswa['id_jurusan'] : 0;
$nama_jurusan = "Teknik Komputer dan Jaringan";
if ($id_jur_ref > 0) {
    $q_jrs = mysqli_query($conn, "SELECT nama_jurusan FROM jurusan WHERE id_jurusan = '$id_jur_ref' OR id = '$id_jur_ref' LIMIT 1");
    if ($q_jrs && mysqli_num_rows($q_jrs) > 0) {
        $row_jrs = mysqli_fetch_assoc($q_jrs);
        $nama_jurusan = $row_jrs['nama_jurusan'];
    }
}

// Cek warna header dinamis per jurusan
$is_tkr = (strpos(strtoupper($nama_jurusan), 'TKR') !== false || strpos(strtoupper($nama_jurusan), 'KENDARAAN') !== false || strpos(strtoupper($nama_kelas), 'TKR') !== false);
$header_gradient = $is_tkr ? 'linear-gradient(135deg, #FF9100 0%, #FF6D00 100%)' : 'linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%)';

$rfid_active = !empty($d_siswa['uid_rfid']);
$qr_active   = !empty($d_siswa['uid_qr']);
$face_active = !empty($d_siswa['uid_face']);

$rfid_status = $rfid_active ? 'ONLINE' : 'OFFLINE';
$qr_status   = $qr_active   ? 'ONLINE' : 'OFFLINE';
$face_status = $face_active ? 'ONLINE' : 'OFFLINE';

date_default_timezone_set('Asia/Jakarta');
$hari_indo = array('Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu');
$hari_skrg = $hari_indo[date('l')];

// Logika Sapaan
$jam_sekarang = date('H');
if ($jam_sekarang >= 5 && $jam_sekarang < 11) {
    $sapaan = "Selamat Pagi";
} elseif ($jam_sekarang >= 11 && $jam_sekarang < 15) {
    $sapaan = "Selamat Siang";
} elseif ($jam_sekarang >= 15 && $jam_sekarang < 18) {
    $sapaan = "Selamat Sore";
} else {
    $sapaan = "Selamat Malam";
}

$q_akad = mysqli_query($conn, "SELECT tahun_ajaran, semester FROM mengajar WHERE id_kelas = '$id_kelas' LIMIT 1");
$d_akad = $q_akad ? mysqli_fetch_assoc($q_akad) : null;
$thn_ajaran = isset($d_akad['tahun_ajaran']) ? $d_akad['tahun_ajaran'] : '-';
$semester   = isset($d_akad['semester']) ? $d_akad['semester'] : '-';

// Statistik Kehadiran
$stats = array('Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0);
if (!empty($nis_siswa)) {
    $q_stat = mysqli_query($conn, "SELECT status, COUNT(*) as total FROM absensi_siswa WHERE nis = '$nis_siswa' GROUP BY status");
    if ($q_stat) {
        while ($row_stat = mysqli_fetch_assoc($q_stat)) {
            $st_db = strtolower(trim($row_stat['status']));
            $jumlah = (int)$row_stat['total'];
            if ($st_db == 'hadir' || $st_db == 'h') $stats['Hadir'] += $jumlah;
            elseif ($st_db == 'izin' || $st_db == 'i') $stats['Izin'] += $jumlah;
            elseif ($st_db == 'sakit' || $st_db == 's') $stats['Sakit'] += $jumlah;
            elseif ($st_db == 'alpa' || $st_db == 'a' || $st_db == 'alpha') $stats['Alpa'] += $jumlah;
        }
    }
}
$total_presensi = array_sum($stats);
$persentase = ($total_presensi > 0) ? round(($stats['Hadir'] / $total_presensi) * 100) : 0;

// AMBIL JADWAL HARI INI & AUTO-INSERT ISTIRAHAT
$q_jadwal = mysqli_query($conn, "SELECT j.*, m.nama_mapel, g.nama as nama_guru FROM jadwal j LEFT JOIN mapel m ON j.id_mapel = m.id LEFT JOIN guru g ON m.id_guru = g.id WHERE j.id_kelas = '$id_kelas' AND j.hari = '$hari_skrg' ORDER BY j.jam_mulai ASC");

$jadwal_today_list = array();
if ($q_jadwal) {
    while ($row_j = mysqli_fetch_assoc($q_jadwal)) {
        $row_j['is_break'] = false;
        $jadwal_today_list[] = $row_j;
    }
}

// Sisipkan Istirahat jika Hari Full Day
$hari_full_day = array('Selasa', 'Rabu', 'Kamis');
if (in_array($hari_skrg, $hari_full_day)) {
    $jadwal_today_list[] = ['jam_mulai' => '10:10:00', 'jam_selesai' => '10:25:00', 'nama_mapel' => 'Istirahat Pertama', 'nama_guru' => 'Free Time', 'ruangan' => 'Area Sekolah', 'is_break' => true];
    $jadwal_today_list[] = ['jam_mulai' => '12:00:00', 'jam_selesai' => '12:45:00', 'nama_mapel' => 'Ishoma', 'nama_guru' => 'Religius Time', 'ruangan' => 'Masjid/Kantin', 'is_break' => true];
    usort($jadwal_today_list, function ($a, $b) {
        return strcmp($a['jam_mulai'], $b['jam_mulai']);
    });
}

$data_today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT jam_masuk, jam_pulang FROM absensi_siswa WHERE nis = '$nis_siswa' AND tanggal = '" . date('Y-m-d') . "' LIMIT 1"));
$jam_masuk   = !empty($data_today['jam_masuk']) ? $data_today['jam_masuk'] : '--:--';
$jam_pulang  = !empty($data_today['jam_pulang']) ? $data_today['jam_pulang'] : '--:--';

// AMBIL PENGUMUMAN
$q_pengumuman = mysqli_query($conn, "SELECT * FROM pengumuman ORDER BY created_at DESC LIMIT 3");
$data_pengumuman = [];
if ($q_pengumuman) {
    while ($p_row = mysqli_fetch_assoc($q_pengumuman)) {
        $data_pengumuman[] = $p_row;
    }
}

// Panggil sidebar untuk Desktop
include '../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siswa Dashboard | Smart Attendance</title>

    <!-- BOOTSTRAP & FLATICON UICONS CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">

    <!-- FONT POPPINS -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        :root {
            --primary-blue: #3B82F6;
            --bg-body: #F4F7FE;
        }

        body {
            background: var(--bg-body);
            color: #1B2559;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        /* BADGE NOTIFIKASI PESAN MASUK */
        .nav-badge-notif {
            position: absolute;
            top: -5px;
            right: -9px;
            background: #EF4444;
            color: #FFFFFF !important;
            font-size: 9px;
            font-weight: 800;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #FFFFFF;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.45);
            line-height: 1;
        }

        /* SYSTEM ICON BADGES DESKTOP & MOBILE */
        .icon-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            flex-shrink: 0;
            color: white !important;
        }

        .badge-grad-blue {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        }

        .badge-grad-orange {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        }

        .badge-grad-red {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        }

        .badge-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .badge-grad-purple {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        }

        .badge-grad-cyan {
            background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
        }

        /* FOTO PROFIL SISWA */
        .img-avatar-lux {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .pill-glass-mini {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 600;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .card-wm-bg {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 90px;
            color: rgba(255, 255, 255, 0.12);
            transform: rotate(-15deg);
            pointer-events: none;
            z-index: 1;
        }

        .card-wm-dark {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 80px;
            color: rgba(0, 0, 0, 0.03);
            transform: rotate(-10deg);
            pointer-events: none;
            z-index: 1;
        }

        /* CARD JADWAL LUXURY STYLE */
        .card-jadwal-luxury {
            border: none;
            border-radius: 20px;
            padding: 16px 18px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            color: white;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
        }

        .grad-1 {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .grad-2 {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .grad-3 {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .grad-4 {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        }

        .grad-5 {
            background: linear-gradient(135deg, #EC4899 0%, #BE185D 100%);
        }

        .card-break {
            background: #FFFFFF !important;
            color: #1E293B !important;
            border: 2px dashed #CBD5E1;
        }

        .wm-text-card {
            position: absolute;
            right: -10px;
            bottom: -20px;
            font-size: 80px;
            color: rgba(255, 255, 255, 0.15);
            font-weight: 800;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .card-break .wm-text-card {
            color: rgba(0, 0, 0, 0.04);
        }

        .time-badge-luxury {
            min-width: 80px;
            padding-right: 14px;
            border-right: 1px solid rgba(255, 255, 255, 0.25);
            text-align: center;
            font-weight: 700;
            z-index: 2;
        }

        .card-break .time-badge-luxury {
            border-right: 1px solid #E2E8F0;
        }

        .info-mapel {
            padding-left: 14px;
            flex-grow: 1;
            z-index: 2;
        }

        .info-mapel h6 {
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .meta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            opacity: 0.9;
            font-size: 10.5px;
            font-weight: 500;
        }

        @keyframes pulse-status {
            0% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.4);
                opacity: 0.5;
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .clickable-announce {
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .clickable-announce:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08) !important;
        }

        .modal-content-lux {
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .desktop-only {
                display: none !important;
            }

            .ppob-card-header {
                background: <?= $header_gradient ?>;
                border-radius: 24px;
                padding: 20px;
                color: white;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
                margin-bottom: 18px;
                position: relative;
                overflow: hidden;
            }

            .ppob-stat-grid-4 {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
                margin-top: 15px;
                position: relative;
                z-index: 2;
            }

            .stat-mini-card {
                backdrop-filter: blur(10px);
                border-radius: 14px;
                padding: 10px 4px;
                text-align: center;
                color: white;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
            }

            .stat-bg-presensi {
                background: linear-gradient(135deg, rgba(16, 185, 129, 0.35) 0%, rgba(5, 150, 105, 0.35) 100%);
                border: 1px solid rgba(52, 211, 153, 0.4);
            }

            .stat-bg-izin {
                background: linear-gradient(135deg, rgba(59, 130, 246, 0.35) 0%, rgba(29, 78, 216, 0.35) 100%);
                border: 1px solid rgba(147, 197, 253, 0.4);
            }

            .stat-bg-sakit {
                background: linear-gradient(135deg, rgba(255, 145, 0, 0.35) 0%, rgba(255, 109, 0, 0.35) 100%);
                border: 1px solid rgba(253, 186, 116, 0.4);
            }

            .stat-bg-alpa {
                background: linear-gradient(135deg, rgba(239, 68, 68, 0.35) 0%, rgba(220, 38, 38, 0.35) 100%);
                border: 1px solid rgba(252, 165, 165, 0.4);
            }

            .stat-mini-card small {
                font-size: 8px;
                font-weight: 700;
                text-transform: uppercase;
                display: block;
                opacity: 0.9;
                letter-spacing: 0.3px;
            }

            .stat-mini-card h6 {
                font-size: 15px;
                font-weight: 800;
                margin: 2px 0 0 0;
            }

            /* GRID MENU UTAMA MOBILE 8 IKON */
            .ppob-grid-menu {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 16px 8px;
                background: white;
                padding: 20px 10px;
                border-radius: 24px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
                margin-bottom: 15px;
            }

            /* GRID AKSES PEMBELAJARAN BARU */
            .ppob-grid-learning {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 12px 8px;
                background: linear-gradient(135deg, #FFFFFF 0%, #F8FAFC 100%);
                padding: 16px 10px;
                border-radius: 20px;
                border: 1px solid #E2E8F0;
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.02);
                margin-bottom: 20px;
            }

            .ppob-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-decoration: none !important;
                color: #1B2559;
            }

            .ppob-icon-btn {
                width: 48px;
                height: 48px;
                border-radius: 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                margin-bottom: 6px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                color: white !important;
                position: relative;
            }

            .ppob-label {
                font-size: 10px;
                font-weight: 600;
                text-align: center;
                line-height: 1.2;
                color: #1B2559;
            }

            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 65px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 20px 20px 0 0;
                box-shadow: 0 -5px 25px rgba(0, 0, 0, 0.08);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #A3AED0;
                text-decoration: none !important;
                font-size: 10px;
                font-weight: 600;
                transition: all 0.2s ease;
            }

            .nav-icon-wrap {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .nav-item-mobile i {
                font-size: 19px;
                margin-bottom: 3px;
                transition: all 0.2s ease;
            }

            .nav-item-mobile[data-nav="home"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #7A52F4;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #FF9100;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #1B2559 !important;
                font-weight: 700;
            }

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .mobile-only {
                display: none !important;
            }

            .bottom-nav {
                display: none !important;
            }

            .banner-premium {
                background: <?= $header_gradient ?>;
                border-radius: 28px;
                padding: 35px;
                color: white;
                position: relative;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            }

            .glass-badge {
                background: rgba(255, 255, 255, 0.2);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.3);
                padding: 6px 16px;
                border-radius: 50px;
                font-size: 11px;
                font-weight: 600;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            .card-stats-full {
                border-radius: 20px;
                border: none;
                padding: 20px;
                color: white;
                position: relative;
                overflow: hidden;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.04);
            }

            .header-flat {
                font-size: 12px;
                font-weight: 700;
                letter-spacing: 1px;
                color: #A3AED0;
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 18px;
                text-transform: uppercase;
            }

            .attendance-outer-card {
                background: #ffffff;
                border-radius: 24px;
                padding: 25px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
                border: none;
                position: relative;
                overflow: hidden;
            }

            .time-box {
                border-radius: 18px;
                padding: 18px 12px;
                color: white;
                text-align: center;
                position: relative;
                overflow: hidden;
            }

            .bento-card-luxury {
                background: white;
                border-radius: 24px;
                padding: 22px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
                position: relative;
                overflow: hidden;
            }

            .slim-vibrant-card {
                border-radius: 14px;
                padding: 10px 12px;
                cursor: pointer;
                transition: 0.2s ease;
                position: relative;
                overflow: hidden;
            }

            .slim-date-box {
                background: rgba(255, 255, 255, 0.25);
                min-width: 38px;
                height: 38px;
                border-radius: 10px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                color: white;
            }

            .led-indicator {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                display: inline-block;
            }

            .led-green {
                background-color: #10B981;
                box-shadow: 0 0 8px #10B981;
            }

            .led-red {
                background-color: #EF4444;
                box-shadow: 0 0 8px #EF4444;
            }

            .quick-access-card {
                background: white;
                border-radius: 20px;
                padding: 16px;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.03);
                display: flex;
                align-items: center;
                gap: 12px;
                transition: transform 0.2s ease;
            }

            .quick-access-card:hover {
                transform: translateY(-3px);
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(20px);
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- ======================================================= -->
        <!-- 📱 1. TAMPILAN ANDROID / MOBILE (PURE PPOB UI)          -->
        <!-- ======================================================= -->
        <div class="mobile-only">

            <!-- A. HEADER PPOB -->
            <div class="ppob-card-header reveal">
                <i class="fi fi-rr-graduation-cap card-wm-bg"></i>

                <div class="d-flex align-items-center mb-3 position-relative" style="z-index: 2;">
                    <img src="<?= $foto_siswa ?>" class="img-avatar-lux mr-3" alt="Foto Siswa">
                    <div>
                        <small class="text-white-50 font-weight-bold" style="font-size: 10px; text-transform: uppercase;"><?= $sapaan ?></small>
                        <h6 class="font-weight-bold mb-1 text-white" style="font-size: 16px;"><?= $nama_lengkap ?></h6>
                        <div class="d-flex flex-wrap" style="gap: 5px;">
                            <span class="pill-glass-mini"><i class="fi fi-rr-key"></i> NIS: <?= $nis_siswa ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-rr-school"></i> <?= $nama_kelas ?></span>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top position-relative" style="border-color: rgba(255,255,255,0.2) !important; z-index: 2;">
                    <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                        <i class="fi fi-rr-laptop mr-1"></i> <?= $nama_jurusan ?>
                    </small>
                    <small class="text-white font-weight-bold" style="font-size: 10px;">
                        <i class="fi fi-rr-user mr-1 text-warning"></i> Wali: <?= $wali_kelas ?>
                    </small>
                </div>

                <!-- 4 KOTAK STATISTIK -->
                <div class="ppob-stat-grid-4">
                    <div class="stat-mini-card stat-bg-presensi">
                        <small>PRESENSI</small>
                        <h6><?= $persentase ?>%</h6>
                    </div>
                    <div class="stat-mini-card stat-bg-izin">
                        <small>IZIN</small>
                        <h6><?= $stats['Izin'] ?></h6>
                    </div>
                    <div class="stat-mini-card stat-bg-sakit">
                        <small>SAKIT</small>
                        <h6><?= $stats['Sakit'] ?></h6>
                    </div>
                    <div class="stat-mini-card stat-bg-alpa">
                        <small>ALPA</small>
                        <h6><?= $stats['Alpa'] ?></h6>
                    </div>
                </div>
            </div>

            <!-- B. CARD PENGUMUMAN SEKOLAH MOBILE -->
            <div class="bg-white p-3 shadow-sm reveal mb-3" style="border-radius: 20px; position: relative; overflow: hidden;">
                <i class="fi fi-rr-bullhorn card-wm-dark"></i>
                <div class="d-flex align-items-center mb-2 position-relative" style="z-index: 2;">
                    <span class="icon-badge badge-grad-cyan mr-2" style="width: 28px; height: 28px; font-size: 12px;"><i class="fi fi-rr-bullhorn"></i></span>
                    <h6 class="font-weight-bold m-0" style="font-size: 12px; color: #1B2559;">Informasi Sekolah Terbaru</h6>
                </div>
                <?php if (!empty($data_pengumuman)):
                    $p_m = $data_pengumuman[0];
                    $modal_id_m = "modalAnnounce" . $p_m['id'];
                ?>
                    <div class="p-2.5 rounded-14 position-relative clickable-announce" onclick="$('#<?= $modal_id_m ?>').modal('show')" style="background: #F8FAFC; border-left: 4px solid #3B82F6; z-index: 2;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="badge badge-primary px-2 py-0.5 font-weight-bold" style="font-size: 8px; border-radius: 4px;"><?= strtoupper($p_m['type']) ?></span>
                            <small class="text-muted" style="font-size: 9px;"><i class="fi fi-rr-clock mr-1"></i><?= date('d M Y, H:i', strtotime($p_m['created_at'])) ?></small>
                        </div>
                        <p class="mb-0 font-weight-bold text-truncate" style="font-size: 11px; color: #1B2559;"><?= $p_m['isi'] ?></p>
                        <small class="text-primary font-weight-bold mt-1 d-block" style="font-size: 9px;"><i class="fi fi-rr-eye mr-1"></i> Klik untuk baca selengkapnya...</small>
                    </div>
                <?php else: ?>
                    <small class="text-muted d-block text-center py-1">Belum ada pengumuman baru.</small>
                <?php endif; ?>
            </div>

            <!-- C. GRID MENU UTAMA MOBILE 8 IKON -->
            <div class="ppob-grid-menu reveal">
                <a href="kehadiran.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-blue"><i class="fi fi-rr-calendar-check"></i></div>
                    <span class="ppob-label">Presensi</span>
                </a>
                <a href="jadwal.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-green"><i class="fi fi-rr-calendar"></i></div>
                    <span class="ppob-label">Jadwal</span>
                </a>
                <a href="mapel.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-orange"><i class="fi fi-rr-book-alt"></i></div>
                    <span class="ppob-label">Mapel</span>
                </a>
                <a href="chat.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-purple">
                        <i class="fi fi-rr-comments"></i>
                        <span id="badgeGridPesan" class="nav-badge-notif" style="top: -4px; right: -4px; <?= $total_pesan_baru > 0 ? '' : 'display:none;' ?>">
                            <?= $total_pesan_baru > 99 ? '99+' : $total_pesan_baru ?>
                        </span>
                    </div>
                    <span class="ppob-label">Pesan Chat</span>
                </a>
                <a href="nilai.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-red"><i class="fi fi-rr-star"></i></div>
                    <span class="ppob-label">Nilai</span>
                </a>
                <a href="kehadiran.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-cyan"><i class="fi fi-rr-stats"></i></div>
                    <span class="ppob-label">Kehadiranku</span>
                </a>
                <a href="profil.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-blue"><i class="fi fi-rr-id-badge"></i></div>
                    <span class="ppob-label">Profil Saya</span>
                </a>
                <a href="profil.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-purple"><i class="fi fi-rr-user-gear"></i></div>
                    <span class="ppob-label">Akun Siswa</span>
                </a>
            </div>

            <!-- D. MENU BARU: RUANG BELAJAR & UJIAN SISWA -->
            <div class="d-flex align-items-center justify-content-between mb-2 px-1 reveal">
                <h6 class="font-weight-bold m-0" style="font-size: 11px; color: #8F9BBA; text-transform: uppercase; letter-spacing: 0.5px;">
                    <i class="fi fi-rr-apps mr-1"></i> Ruang Belajar & Ujian
                </h6>
            </div>
            <div class="ppob-grid-learning reveal">
                <a href="materi.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-blue" style="width:42px; height:42px; font-size:17px;"><i class="fi fi-rr-document-signed"></i></div>
                    <span class="ppob-label">Materi</span>
                </a>
                <a href="tugas.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-orange" style="width:42px; height:42px; font-size:17px;"><i class="fi fi-rr-clip"></i></div>
                    <span class="ppob-label">Tugas/Kuis</span>
                </a>
                <a href="cbt/cbt_main.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-purple" style="width:42px; height:42px; font-size:17px;"><i class="fi fi-rr-computer"></i></div>
                    <span class="ppob-label">Ujian CBT</span>
                </a>
                <a href="catatan.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-cyan" style="width:42px; height:42px; font-size:17px;"><i class="fi fi-rr-notebook"></i></div>
                    <span class="ppob-label">Catatan</span>
                </a>
            </div>

            <!-- E. RINGKASAN JAM MASUK & JAM PULANG -->
            <div class="row reveal">
                <div class="col-6">
                    <div class="bg-white p-3 shadow-sm d-flex justify-content-between align-items-center mb-3" style="border-radius: 18px; position: relative; overflow: hidden;">
                        <i class="fi fi-rr-clock card-wm-dark"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="text-muted d-block font-weight-bold" style="font-size: 9px;">JAM MASUK</small>
                            <span class="font-weight-bold" style="font-size: 15px; color: #10B981;"><?= $jam_masuk ?></span>
                        </div>
                        <span class="icon-badge badge-grad-green" style="width:32px; height:32px; font-size:12px; position: relative; z-index: 2;"><i class="fi fi-rr-clock"></i></span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="bg-white p-3 shadow-sm d-flex justify-content-between align-items-center mb-3" style="border-radius: 18px; position: relative; overflow: hidden;">
                        <i class="fi fi-rr-sign-out-alt card-wm-dark"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="text-muted d-block font-weight-bold" style="font-size: 9px;">JAM PULANG</small>
                            <span class="font-weight-bold" style="font-size: 15px; color: #EF4444;"><?= $jam_pulang ?></span>
                        </div>
                        <span class="icon-badge badge-grad-red" style="width:32px; height:32px; font-size:12px; position: relative; z-index: 2;"><i class="fi fi-rr-sign-out-alt"></i></span>
                    </div>
                </div>
            </div>

            <!-- F. JADWAL PELAJARAN HARI INI DI MOBILE -->
            <div class="bg-white p-3 shadow-sm reveal mb-3" style="border-radius: 20px; position: relative; overflow: hidden;">
                <i class="fi fi-rr-calendar card-wm-dark"></i>
                <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                    <div class="d-flex align-items-center">
                        <span class="icon-badge badge-grad-purple mr-2" style="width:28px; height:28px; font-size:12px;"><i class="fi fi-rr-calendar"></i></span>
                        <h6 class="font-weight-bold m-0" style="font-size: 13px; color: #1B2559;">Jadwal Hari Ini (<?= $hari_skrg ?>)</h6>
                    </div>
                    <a href="jadwal.php" class="text-primary font-weight-bold" style="font-size: 10px;">Lihat Semua <i class="fi fi-rr-angle-right ml-1"></i></a>
                </div>

                <?php if (!empty($jadwal_today_list)):
                    $color_count_m = 1;
                    $now_t_m = date('H:i:s');

                    foreach ($jadwal_today_list as $jm):
                        $st_m = $jm['jam_mulai'];
                        $en_m = $jm['jam_selesai'];

                        $st_label_m  = "";
                        $st_cls_m    = "";
                        $card_style_m = "";
                        $is_active_m = false;
                        $is_done_m   = false;

                        if ($now_t_m > $en_m) {
                            $st_label_m  = "SELESAI";
                            $st_cls_m    = "background: rgba(0,0,0,0.15); color: #fff;";
                            $card_style_m = "opacity: 0.65; filter: grayscale(0.6);";
                            $is_done_m   = true;
                        } elseif ($now_t_m >= $st_m && $now_t_m <= $en_m) {
                            $st_label_m  = "SEDANG BERLANGSUNG";
                            $st_cls_m    = "background: #fff; color: #10B981; font-weight: 800;";
                            $card_style_m = "transform: scale(1.01); border: 2px solid #fff;";
                            $is_active_m = true;
                        } else {
                            $st_label_m  = "AKAN DATANG";
                            $st_cls_m    = "background: rgba(255,255,255,0.22); color: #fff;";
                        }

                        $class_col_m = "grad-" . ($color_count_m > 5 ? ($color_count_m % 5 + 1) : $color_count_m);
                        $diff_m = (strtotime($en_m) - strtotime($st_m)) / 60;
                        $jp_m   = round($diff_m / 45);

                        if ($jm['is_break']) {
                            $class_col_m = "card-break";
                        } else {
                            $color_count_m++;
                        }
                ?>
                        <div class="card-jadwal-luxury <?= $class_col_m ?>" style="<?= $card_style_m ?>">
                            <div class="wm-text-card"><?= $is_done_m ? 'DONE' : ($is_active_m ? 'LIVE' : 'STUDY') ?></div>

                            <div class="time-badge-luxury">
                                <div style="font-size: 13px;"><?= substr($st_m, 0, 5) ?></div>
                                <div style="font-size: 8px; opacity: 0.7;">s/d</div>
                                <div style="font-size: 13px;"><?= substr($en_m, 0, 5) ?></div>
                            </div>

                            <div class="info-mapel">
                                <div class="d-flex align-items-center mb-1" style="gap: 5px;">
                                    <span class="badge badge-pill" style="<?= $st_cls_m ?> font-size: 8px; padding: 3px 8px; display: inline-flex; align-items: center;">
                                        <?php if ($is_active_m): ?>
                                            <span style="width: 5px; height: 5px; background: #10B981; border-radius: 50%; display: inline-block; margin-right: 4px; animation: pulse-status 1s infinite;"></span>
                                        <?php endif; ?>
                                        <?= $st_label_m ?>
                                    </span>
                                    <span class="badge badge-pill" style="background: rgba(255,255,255,0.2); color: inherit; font-size: 8px;">
                                        <?= $jm['is_break'] ? 'FREE TIME' : $jp_m . ' JP' ?>
                                    </span>
                                </div>

                                <h6 style="<?= $is_done_m ? 'text-decoration: line-through; opacity: 0.8;' : '' ?>" class="mb-0">
                                    <?= htmlspecialchars($jm['nama_mapel']) ?>
                                </h6>

                                <div class="meta-info mt-1">
                                    <span><i class="fi fi-rr-portrait mr-1"></i> <?= htmlspecialchars($jm['nama_guru']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach;
                else: ?>
                    <div class="text-center py-3 text-muted small position-relative" style="z-index: 2;">
                        <i class="fi fi-rr-cross-circle d-block mb-1" style="font-size: 22px;"></i>
                        Tidak ada jadwal pelajaran hari ini.
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- ======================================================= -->
        <!-- 💻 2. TAMPILAN KHUSUS DESKTOP (BENTO GRID MEWAH)         -->
        <!-- ======================================================= -->
        <div class="desktop-only">

            <!-- HERO BANNER PREMIUM DESKTOP -->
            <div class="banner-premium mb-4 reveal">
                <i class="fi fi-rr-graduation-cap card-wm-bg" style="font-size: 160px; top:-20px; right:-20px;"></i>
                <div class="row align-items-center position-relative" style="z-index: 2;">
                    <div class="col-md-7">
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?= $foto_siswa ?>" class="img-avatar-lux mr-3" style="width: 60px; height: 60px; border-radius: 18px;" alt="Foto Siswa">
                            <div>
                                <h5 class="mb-0 font-weight-bold text-white opacity-75" style="font-size: 0.8rem; letter-spacing: 1px; text-transform: uppercase;">
                                    <?= $sapaan ?>,
                                </h5>
                                <h2 class="font-weight-bold mb-0 text-white" style="font-size: 1.8rem;"><?= $nama_lengkap ?></h2>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <div class="glass-badge" style="background: #ffffff; color: #1B2559; border: none;"><i class="fi fi-rr-key mr-1"></i> NIS: <?= $nis_siswa ?></div>
                            <div class="glass-badge"><i class="fi fi-rr-school mr-1"></i> <?= $nama_kelas ?></div>
                            <div class="glass-badge"><i class="fi fi-rr-laptop mr-1"></i> <?= $nama_jurusan ?></div>
                        </div>
                        <div class="mt-3 d-flex align-items-center text-white-50 small">
                            <span class="icon-badge badge-grad-orange mr-2" style="width:24px; height:24px; font-size:10px;"><i class="fi fi-rr-user"></i></span>
                            <span style="font-weight: 500;">Wali Kelas:</span>
                            <span class="ml-2 font-weight-bold text-white"><?= $wali_kelas ?></span>
                        </div>
                    </div>
                    <div class="col-md-5 text-center text-md-right mt-4 mt-md-0">
                        <div class="p-3 shadow-lg" style="background: rgba(0,0,0,0.12); border-radius: 22px; display: inline-block; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.15);">
                            <div style="font-size: 3rem; font-weight: 800; line-height: 1; color: white;" id="clock">00:00:00</div>
                            <div class="small font-weight-bold mt-2 text-uppercase" style="color: #FFFFFF; letter-spacing: 2px;">
                                <i class="fi fi-rr-calendar mr-1"></i> <?= $hari_skrg ?>, <?= date('d M Y') ?>
                            </div>
                            <div class="mt-2 d-flex justify-content-md-end" style="gap: 8px;">
                                <div style="background: rgba(255,255,255,0.15); padding: 3px 10px; border-radius: 8px; font-size: 10px; color: white;">
                                    TA: <b><?= $thn_ajaran ?></b>
                                </div>
                                <div style="background: rgba(255,255,255,0.15); padding: 3px 10px; border-radius: 8px; font-size: 10px; color: white;">
                                    SEM: <b><?= strtoupper($semester) ?></b>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BENTO CARD AKSES CEPAT PEMBELAJARAN (DESKTOP) -->
            <div class="row mb-4 reveal">
                <div class="col-md-3">
                    <a href="materi.php" class="quick-access-card">
                        <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-document-signed"></i></span>
                        <div>
                            <h6 class="mb-0 font-weight-bold" style="font-size:13px; color:#1B2559;">Materi Sekolah</h6>
                            <small class="text-muted" style="font-size:10px;">Unduh & Pelajari Modul</small>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="tugas.php" class="quick-access-card">
                        <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-clip"></i></span>
                        <div>
                            <h6 class="mb-0 font-weight-bold" style="font-size:13px; color:#1B2559;">Tugas & Kuis</h6>
                            <small class="text-muted" style="font-size:10px;">Kerjakan PR & Tugas</small>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="cbt/cbt_ruang_ujian.php" class="quick-access-card">
                        <span class="icon-badge badge-grad-purple"><i class="fi fi-rr-computer"></i></span>
                        <div>
                            <h6 class="mb-0 font-weight-bold" style="font-size:13px; color:#1B2559;">Ujian Online CBT</h6>
                            <small class="text-muted" style="font-size:10px;">Tes Ujian Sekolah</small>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="catatan.php" class="quick-access-card">
                        <span class="icon-badge badge-grad-cyan"><i class="fi fi-rr-notebook"></i></span>
                        <div>
                            <h6 class="mb-0 font-weight-bold" style="font-size:13px; color:#1B2559;">Catatan Pribadi</h6>
                            <small class="text-muted" style="font-size:10px;">Rangkuman & Catatan</small>
                        </div>
                    </a>
                </div>
            </div>

            <!-- BENTO CARD PENGUMUMAN DESKTOP -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="bento-card-luxury reveal">
                        <i class="fi fi-rr-bullhorn card-wm-dark"></i>
                        <div class="d-flex align-items-center mb-3 position-relative" style="z-index: 2;">
                            <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-bullhorn"></i></span>
                            <div>
                                <h6 class="mb-0 font-weight-bold" style="color: #1B2559; font-size: 14px;">Informasi & Pengumuman Sekolah</h6>
                            </div>
                        </div>
                        <div class="row position-relative" style="z-index: 2;">
                            <?php
                            if (!empty($data_pengumuman)):
                                foreach ($data_pengumuman as $p):
                                    $modalID = "modalAnnounce" . $p['id'];

                                    $type = strtolower($p['type']);
                                    if ($type == 'danger' || $type == 'penting') {
                                        $grad = 'linear-gradient(135deg, #EF4444, #DC2626)';
                                        $text_main = '#EF4444';
                                    } elseif ($type == 'warning' || $type == 'waspada') {
                                        $grad = 'linear-gradient(135deg, #FF9100, #FF6D00)';
                                        $text_main = '#FF9100';
                                    } else {
                                        $grad = 'linear-gradient(135deg, #3B82F6, #1D4ED8)';
                                        $text_main = '#3B82F6';
                                    }
                            ?>
                                    <div class="col-md-6 mb-2">
                                        <div class="slim-vibrant-card clickable-announce" onclick="$('#<?= $modalID ?>').modal('show')" style="background: <?= $grad ?>;">
                                            <i class="fi fi-rr-info card-wm-bg"></i>
                                            <div class="d-flex align-items-center position-relative" style="z-index: 2;">
                                                <div class="slim-date-box">
                                                    <span style="font-size: 13px; font-weight: 800;"><?= date('d', strtotime($p['created_at'])) ?></span>
                                                    <small style="font-size: 8px; text-transform: uppercase;"><?= date('M', strtotime($p['created_at'])) ?></small>
                                                </div>
                                                <div class="ml-3 flex-grow-1 overflow-hidden">
                                                    <div class="d-flex justify-content-between align-items-center mb-0">
                                                        <span class="badge badge-light" style="font-size: 8px; color: <?= $text_main ?>;"><?= strtoupper($p['type']) ?></span>
                                                        <small class="text-white-50" style="font-size: 8px;"><?= date('H:i', strtotime($p['created_at'])) ?></small>
                                                    </div>
                                                    <p class="text-truncate mb-0 text-white font-weight-bold" style="font-size: 11px;">
                                                        <?= $p['isi'] ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach;
                            else: ?>
                                <div class="col-12 text-center py-2 text-muted small">Belum ada pengumuman baru.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STATISTIK 4 CARD MEWAH DESKTOP -->
            <div class="row mb-4">
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-green reveal d-flex align-items-center justify-content-between">
                        <i class="fi fi-rr-check-circle card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">PRESENSI</small>
                            <h2 class="font-weight-bold mb-0"><?= $persentase ?>%</h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:20px; position: relative; z-index: 2;"><i class="fi fi-rr-check-circle"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-blue reveal d-flex align-items-center justify-content-between">
                        <i class="fi fi-rr-document card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">IZIN</small>
                            <h2 class="font-weight-bold mb-0"><?= $stats['Izin'] ?></h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:20px; position: relative; z-index: 2;"><i class="fi fi-rr-document"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-orange reveal d-flex align-items-center justify-content-between">
                        <i class="fi fi-rr-face-sad-sweat card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">SAKIT</small>
                            <h2 class="font-weight-bold mb-0"><?= $stats['Sakit'] ?></h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:20px; position: relative; z-index: 2;"><i class="fi fi-rr-face-sad-sweat"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-red reveal d-flex align-items-center justify-content-between">
                        <i class="fi fi-rr-exclamation card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">ALPA</small>
                            <h2 class="font-weight-bold mb-0"><?= $stats['Alpa'] ?></h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:20px; position: relative; z-index: 2;"><i class="fi fi-rr-exclamation"></i></span>
                    </div>
                </div>
            </div>

            <!-- JADWAL HARI INI & LOG ABSENSI REAL TIME -->
            <div class="row">
                <div class="col-lg-7 mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="header-flat mb-0"><i class="fi fi-rr-calendar-check mr-1"></i> Pelajaran Hari Ini (<?= $hari_skrg ?>)</div>
                        <a href="jadwal.php" class="text-primary font-weight-bold small">Lihat Semua <i class="fi fi-rr-arrow-right ml-1"></i></a>
                    </div>

                    <div class="attendance-outer-card reveal">
                        <i class="fi fi-rr-list-check card-wm-dark"></i>
                        <div style="position: relative; z-index: 2;">
                            <?php if (!empty($jadwal_today_list)):
                                $color_count_d = 1;
                                $now_t_d = date('H:i:s');

                                foreach ($jadwal_today_list as $j_d):
                                    $st_d = $j_d['jam_mulai'];
                                    $en_d = $j_d['jam_selesai'];

                                    $st_label_d  = "";
                                    $st_cls_d    = "";
                                    $card_style_d = "";
                                    $is_active_d = false;
                                    $is_done_d   = false;

                                    if ($now_t_d > $en_d) {
                                        $st_label_d  = "SELESAI";
                                        $st_cls_d    = "background: rgba(0,0,0,0.15); color: #fff;";
                                        $card_style_d = "opacity: 0.65; filter: grayscale(0.6);";
                                        $is_done_d   = true;
                                    } elseif ($now_t_d >= $st_d && $now_t_d <= $en_d) {
                                        $st_label_d  = "SEDANG BERLANGSUNG";
                                        $st_cls_d    = "background: #fff; color: #10B981; font-weight: 800;";
                                        $card_style_d = "transform: scale(1.02); box-shadow: 0 12px 25px rgba(0,0,0,0.15); border: 2px solid #fff;";
                                        $is_active_d = true;
                                    } else {
                                        $st_label_d  = "AKAN DATANG";
                                        $st_cls_d    = "background: rgba(255,255,255,0.22); color: #fff;";
                                    }

                                    $class_col_d = "grad-" . ($color_count_d > 5 ? ($color_count_d % 5 + 1) : $color_count_d);
                                    $diff_d = (strtotime($en_d) - strtotime($st_d)) / 60;
                                    $jp_d   = round($diff_d / 45);

                                    if ($j_d['is_break']) {
                                        $class_col_d = "card-break";
                                    } else {
                                        $color_count_d++;
                                    }
                            ?>
                                    <div class="card-jadwal-luxury <?= $class_col_d ?>" style="<?= $card_style_d ?>">
                                        <div class="wm-text-card"><?= $is_done_d ? 'DONE' : ($is_active_d ? 'LIVE' : 'STUDY') ?></div>

                                        <div class="time-badge-luxury">
                                            <div style="font-size: 15px;"><?= substr($st_d, 0, 5) ?></div>
                                            <div style="font-size: 9px; opacity: 0.7;">s/d</div>
                                            <div style="font-size: 15px;"><?= substr($en_d, 0, 5) ?></div>
                                        </div>

                                        <div class="info-mapel">
                                            <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                                                <span class="badge badge-pill" style="<?= $st_cls_d ?> font-size: 8.5px; padding: 4px 10px; display: inline-flex; align-items: center;">
                                                    <?php if ($is_active_d): ?>
                                                        <span style="width: 6px; height: 6px; background: #10B981; border-radius: 50%; display: inline-block; margin-right: 5px; animation: pulse-status 1s infinite;"></span>
                                                    <?php endif; ?>
                                                    <?= $st_label_d ?>
                                                </span>
                                                <span class="badge badge-pill" style="background: rgba(255,255,255,0.2); color: inherit; font-size: 8.5px;">
                                                    <i class="fi fi-rr-clock mr-1"></i>
                                                    <?= $j_d['is_break'] ? 'FREE TIME' : $jp_d . ' JP' ?>
                                                </span>
                                            </div>

                                            <h6 style="<?= $is_done_d ? 'text-decoration: line-through; opacity: 0.8;' : '' ?>" class="mb-0">
                                                <?= htmlspecialchars($j_d['nama_mapel']) ?>
                                            </h6>

                                            <div class="meta-info mt-1">
                                                <span><i class="fi fi-rr-portrait mr-1"></i> <?= htmlspecialchars($j_d['nama_guru']) ?></span>
                                                <span><i class="fi fi-rr-marker mr-1"></i> <?= htmlspecialchars($j_d['ruangan'] ?? 'Ruang Kelas') ?></span>
                                            </div>
                                        </div>

                                        <div class="pr-2 d-none d-sm-block" style="z-index: 2;">
                                            <?php if ($is_done_d): ?>
                                                <i class="fi fi-rr-check-circle" style="font-size: 32px; opacity: 0.6;"></i>
                                            <?php else: ?>
                                                <i class="<?= $j_d['is_break'] ? 'fi fi-rr-mug-hot' : 'fi fi-rr-book-alt' ?>" style="font-size: 32px; opacity: 0.8;"></i>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach;
                            else: ?>
                                <div class="text-center py-4 text-muted small">Tidak ada jadwal pelajaran hari ini.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5 mb-4">
                    <div class="header-flat"><i class="fi fi-rr-shield-check mr-1"></i> Log Absensi Real-Time</div>
                    <div class="attendance-outer-card reveal">
                        <i class="fi fi-rr-fingerprint card-wm-dark"></i>
                        <div style="position: relative; z-index: 2;">
                            <div class="row mb-4">
                                <div class="col-6">
                                    <div class="time-box badge-grad-green">
                                        <i class="fi fi-rr-clock card-wm-bg"></i>
                                        <small class="d-block font-weight-bold opacity-80 mb-1" style="font-size: 9px; position: relative; z-index: 2;">JAM MASUK</small>
                                        <h4 class="font-weight-bold mb-0" style="font-size: 18px; position: relative; z-index: 2;"><?= $jam_masuk ?></h4>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="time-box badge-grad-red">
                                        <i class="fi fi-rr-sign-out-alt card-wm-bg"></i>
                                        <small class="d-block font-weight-bold opacity-80 mb-1" style="font-size: 9px; position: relative; z-index: 2;">JAM PULANG</small>
                                        <h4 class="font-weight-bold mb-0" style="font-size: 18px; position: relative; z-index: 2;"><?= $jam_pulang ?></h4>
                                    </div>
                                </div>
                            </div>

                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center justify-content-center mb-1">
                                            <div class="led-indicator <?= $rfid_active ? 'led-green' : 'led-red' ?> mr-1"></div>
                                            <small class="font-weight-bold text-muted" style="font-size: 9px;">RFID</small>
                                        </div>
                                        <span class="icon-badge <?= $rfid_active ? 'badge-grad-green' : 'badge-grad-red' ?>" style="margin: 0 auto;">
                                            <i class="fi fi-rr-id-badge"></i>
                                        </span>
                                        <div style="font-size: 9px; font-weight: 800; margin-top: 5px; color: <?= $rfid_active ? '#10B981' : '#EF4444' ?>;"><?= $rfid_status ?></div>
                                    </div>
                                </div>
                                <div class="col-4 border-left border-right">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center justify-content-center mb-1">
                                            <div class="led-indicator <?= $qr_active ? 'led-green' : 'led-red' ?> mr-1"></div>
                                            <small class="font-weight-bold text-muted" style="font-size: 9px;">QR SCAN</small>
                                        </div>
                                        <span class="icon-badge <?= $qr_active ? 'badge-grad-green' : 'badge-grad-red' ?>" style="margin: 0 auto;">
                                            <i class="fi fi-rr-qr-code"></i>
                                        </span>
                                        <div style="font-size: 9px; font-weight: 800; margin-top: 5px; color: <?= $qr_active ? '#10B981' : '#EF4444' ?>;"><?= $qr_status ?></div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center justify-content-center mb-1">
                                            <div class="led-indicator <?= $face_active ? 'led-green' : 'led-red' ?> mr-1"></div>
                                            <small class="font-weight-bold text-muted" style="font-size: 9px;">FACE AI</small>
                                        </div>
                                        <span class="icon-badge <?= $face_active ? 'badge-grad-green' : 'badge-grad-red' ?>" style="margin: 0 auto;">
                                            <i class="fi fi-rr-user-gear"></i>
                                        </span>
                                        <div style="font-size: 9px; font-weight: 800; margin-top: 5px; color: <?= $face_active ? '#10B981' : '#EF4444' ?>;"><?= $face_status ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL POP-UP DETAIL PENGUMUMAN -->
    <?php if (!empty($data_pengumuman)):
        foreach ($data_pengumuman as $p_modal):
            $m_id = "modalAnnounce" . $p_modal['id'];
            $m_type = strtolower($p_modal['type']);
            if ($m_type == 'danger' || $m_type == 'penting') {
                $m_bg = 'linear-gradient(135deg, #EF4444, #DC2626)';
            } elseif ($m_type == 'warning' || $m_type == 'waspada') {
                $m_bg = 'linear-gradient(135deg, #FF9100, #FF6D00)';
            } else {
                $m_bg = 'linear-gradient(135deg, #3B82F6, #1D4ED8)';
            }
    ?>
            <div class="modal fade" id="<?= $m_id ?>" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content modal-content-lux border-0">
                        <div class="modal-header text-white p-4" style="background: <?= $m_bg ?>; border: none; position: relative;">
                            <i class="fi fi-rr-bullhorn" style="position: absolute; right: 15px; bottom: 10px; font-size: 70px; opacity: 0.15;"></i>
                            <div>
                                <span class="badge badge-light px-2.5 py-1 text-uppercase font-weight-bold mb-2" style="font-size: 9px; border-radius: 6px;"><?= htmlspecialchars($p_modal['type']) ?></span>
                                <h5 class="modal-title font-weight-bold text-white mb-0" style="font-size: 16px;">Pengumuman Sekolah</h5>
                                <small class="text-white-50" style="font-size: 10px;"><i class="fi fi-rr-clock mr-1"></i> Dipublikasikan: <?= date('d M Y, H:i', strtotime($p_modal['created_at'])) ?> WIB</small>
                            </div>
                            <button type="button" class="close text-white opacity-100" data-dismiss="modal" aria-label="Close" style="outline: none;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body p-4 bg-white">
                            <div class="p-3 rounded-16" style="background: #F8FAFC; border: 1px solid #E2E8F0; font-size: 13px; line-height: 1.6; color: #1B2559;">
                                <?= nl2br(htmlspecialchars($p_modal['isi'])) ?>
                            </div>
                        </div>
                        <div class="modal-footer border-0 bg-light p-3">
                            <button type="button" class="btn btn-secondary font-weight-bold px-4" data-dismiss="modal" style="border-radius: 12px; font-size: 12px;">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
    <?php endforeach;
    endif; ?>

    <!-- BOTTOM NAVIGATION BAR MOBILE -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="home">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-home"></i>
            </div>
            <span>Beranda</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar"></i>
            </div>
            <span>Jadwal</span>
        </a>
        <a href="kehadiran.php" class="nav-item-mobile <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>" data-nav="presensi">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar-check" style="font-size: 22px;"></i>
            </div>
            <span>Presensi</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-comments"></i>
                <span id="badgeNavPesan" class="nav-badge-notif" style="<?= $total_pesan_baru > 0 ? '' : 'display:none;' ?>">
                    <?= $total_pesan_baru > 99 ? '99+' : $total_pesan_baru ?>
                </span>
            </div>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-user"></i>
            </div>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            document.querySelectorAll('.reveal').forEach((el, i) => {
                setTimeout(() => {
                    el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, i * 120);
            });
        });

        function updateClock() {
            const now = new Date();
            const el = document.getElementById('clock');
            if (el) {
                el.textContent = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                }).replace(/\./g, ':');
            }
        }
        setInterval(updateClock, 1000);
        updateClock();

        // CEK NOTIFIKASI PESAN MASUK REAL-TIME
        function cekPesanMasuk() {
            fetch('chat.php?ajax_unread=1')
                .then(res => res.json())
                .then(data => {
                    const jml = parseInt(data.unread) || 0;
                    const textBadge = jml > 99 ? '99+' : jml;
                    ['badgeNavPesan', 'badgeGridPesan'].forEach(id => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        if (jml > 0) {
                            el.innerText = textBadge;
                            el.style.display = 'inline-flex';
                        } else {
                            el.style.display = 'none';
                        }
                    });
                })
                .catch(() => {});
        }
        setInterval(cekPesanMasuk, 5000);
    </script>
</body>

</html>