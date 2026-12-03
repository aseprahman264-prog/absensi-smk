<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

/** @var mysqli $conn */

// Proteksi Login Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

// --- CEK PAGE AKTIF UNTUK BOTTOM NAV MOBILE ---
$current_page = basename($_SERVER['PHP_SELF']);

// --- LOGIKA SERVER-SIDE ---
$query_mt = mysqli_query($conn, "SELECT value FROM settings WHERE nama_setting = 'maintenance_mode'");
$data_mt = mysqli_fetch_assoc($query_mt);
if ($data_mt && $data_mt['value'] === 'on') {
    header("Location: ../maintenance_info.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$hari_ini_tgl = date('Y-m-d');
$bulan_ini    = date('m');
$tahun_ini    = date('Y');
date_default_timezone_set('Asia/Jakarta');

$jam_now = date('H');
if ($jam_now >= 5 && $jam_now < 11) $sapaan = "Selamat Pagi";
elseif ($jam_now >= 11 && $jam_now < 15) $sapaan = "Selamat Siang";
elseif ($jam_now >= 15 && $jam_now < 18) $sapaan = "Selamat Sore";
else $sapaan = "Selamat Malam";

$hari_map = array('Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu');
$hari_indo = $hari_map[date('l')];

$q_guru = mysqli_query($conn, "SELECT nama, nip, jabatan, uid_rfid, uid_face, foto FROM guru WHERE id = '$id_user'");
$dg = mysqli_fetch_assoc($q_guru);

$nama_guru = isset($dg['nama']) ? $dg['nama'] : 'Guru';
$nip_guru  = isset($dg['nip']) ? $dg['nip'] : '-';
$jabatan_asli = isset($dg['jabatan']) ? $dg['jabatan'] : 'Tenaga Pengajar';
$uid_rfid  = isset($dg['uid_rfid']) ? $dg['uid_rfid'] : '';
$uid_face  = isset($dg['uid_face']) ? $dg['uid_face'] : '';
$foto_guru = (!empty($dg['foto'])) ? "../assets/img/guru/" . $dg['foto'] : "../assets/img/default-user.png";

$status_tampil = $jabatan_asli;
$q_wali = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE wali_kelas = '$id_user' LIMIT 1");
if ($q_wali && mysqli_num_rows($q_wali) > 0) {
    $is_wali = mysqli_fetch_assoc($q_wali);
    $status_tampil = "Wali Kelas " . $is_wali['nama_kelas'];
}

$nip_pembina = $nip_guru;
$q_ekskul = mysqli_query($conn, "SELECT nama_ekskul FROM ekskul WHERE id_pembina = '$nip_pembina' OR id_pembina = '$id_user'");
$list_ekskul = array();
while ($d_eks = mysqli_fetch_assoc($q_ekskul)) {
    $list_ekskul[] = $d_eks['nama_ekskul'];
}
$nama_ekskul_tampil = implode(" & ", $list_ekskul);

$check_presensi = mysqli_query($conn, "SELECT jam_masuk, jam_pulang FROM absensi_guru WHERE nip = '$nip_guru' AND tanggal = '$hari_ini_tgl'");
$presensi = mysqli_fetch_assoc($check_presensi);
$jam_masuk_guru  = isset($presensi['jam_masuk']) ? $presensi['jam_masuk'] : '--:--';
$jam_pulang_guru = isset($presensi['jam_pulang']) ? $presensi['jam_pulang'] : '--:--';

// --- CALCULATE PERSENTASE KEHADIRAN GURU BULAN INI ---
$q_hadir_guru = mysqli_query($conn, "SELECT COUNT(*) as jml FROM absensi_guru WHERE nip = '$nip_guru' AND (status = 'Hadir' OR jam_masuk IS NOT NULL) AND MONTH(tanggal) = '$bulan_ini' AND YEAR(tanggal) = '$tahun_ini'");
$d_hadir_guru = mysqli_fetch_assoc($q_hadir_guru);
$guru_hadir   = isset($d_hadir_guru['jml']) ? (int)$d_hadir_guru['jml'] : 0;

$q_izin_guru  = mysqli_query($conn, "SELECT COUNT(*) as jml FROM absensi_guru WHERE nip = '$nip_guru' AND (status = 'Izin' OR status = 'Sakit') AND MONTH(tanggal) = '$bulan_ini' AND YEAR(tanggal) = '$tahun_ini'");
$d_izin_guru  = mysqli_fetch_assoc($q_izin_guru);
$guru_izin    = isset($d_izin_guru['jml']) ? (int)$d_izin_guru['jml'] : 0;

$q_alpa_guru  = mysqli_query($conn, "SELECT COUNT(*) as jml FROM absensi_guru WHERE nip = '$nip_guru' AND status = 'Alpa' AND MONTH(tanggal) = '$bulan_ini' AND YEAR(tanggal) = '$tahun_ini'");
$d_alpa_guru  = mysqli_fetch_assoc($q_alpa_guru);
$guru_alpa    = isset($d_alpa_guru['jml']) ? (int)$d_alpa_guru['jml'] : 0;

$hari_kerja_efektif = 0;
$tgl_sekarang_d = date('j');
for ($d = 1; $d <= $tgl_sekarang_d; $d++) {
    $time_st = strtotime("$tahun_ini-$bulan_ini-" . sprintf("%02d", $d));
    $day_w = date('N', $time_st);
    if ($day_w <= 5) {
        $hari_kerja_efektif++;
    }
}

if ($hari_kerja_efektif > 0) {
    $persen_kehadiran = round(($guru_hadir / $hari_kerja_efektif) * 100);
} else {
    $persen_kehadiran = 0;
}
$persen_kehadiran = min(100, $persen_kehadiran);

// --- AMBIL JADWAL MENGAJAR HARI INI KE ARRAY ---
$q_jadwal = mysqli_query($conn, "SELECT j.*, m.nama_mapel, k.nama_kelas FROM jadwal j JOIN mapel m ON j.id_mapel = m.id JOIN kelas k ON j.id_kelas = k.id_kelas WHERE m.id_guru = '$id_user' AND j.hari = '$hari_indo' ORDER BY j.jam_mulai ASC");

$jadwal_today_list = array();
if ($q_jadwal) {
    while ($row_j = mysqli_fetch_assoc($q_jadwal)) {
        $jadwal_today_list[] = $row_j;
    }
}

// Ambil data pengumuman ke dalam Array secara global
$q_pengumuman = mysqli_query($conn, "SELECT * FROM pengumuman ORDER BY created_at DESC LIMIT 3");
$modals_data = [];
if ($q_pengumuman && mysqli_num_rows($q_pengumuman) > 0) {
    while ($row_p = mysqli_fetch_assoc($q_pengumuman)) {
        $modals_data[] = $row_p;
    }
}

// --- HITUNG JUMLAH PESAN UNREAD DARI TABEL PESAN ---
$q_unread = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan WHERE id_penerima = '$id_user' AND (status_pesan = '0' OR status_pesan = 'unread')");
$d_unread = mysqli_fetch_assoc($q_unread);
$unread_count = isset($d_unread['total']) ? (int)$d_unread['total'] : 0;

// Panggil sidebar untuk Desktop
include '../includes/sidebar_guru.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guru Dashboard | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS + FONTAWESOME -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
            -webkit-font-smoothing: antialiased;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 28px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* SYSTEM ICON BADGES - SOLID & COLORFUL */
        .icon-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            flex-shrink: 0;
            color: white !important;
        }

        /* PALET WARNA MENU MOBILE WARNA WARNI (SOLID) */
        .bg-solid-blue {
            background-color: #2563EB !important;
        }

        .bg-solid-green {
            background-color: #10B981 !important;
        }

        .bg-solid-purple {
            background-color: #8B5CF6 !important;
        }

        .bg-solid-orange {
            background-color: #F59E0B !important;
        }

        .bg-solid-cyan {
            background-color: #06B6D4 !important;
        }

        .bg-solid-pink {
            background-color: #EC4899 !important;
        }

        .bg-solid-red {
            background-color: #EF4444 !important;
        }

        .bg-solid-amber {
            background-color: #D97706 !important;
        }

        .bg-solid-teal {
            background-color: #0D9488 !important;
        }

        .bg-solid-indigo {
            background-color: #6366F1 !important;
        }

        /* BADGES FOR DESKTOP STATS */
        .badge-grad-blue {
            background: #2563EB;
        }

        .badge-grad-green {
            background: #10B981;
        }

        .badge-grad-orange {
            background: #F59E0B;
        }

        .badge-grad-red {
            background: #EF4444;
        }

        /* FOTO PROFIL GURU */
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

        .pill-verified-green {
            background: #10B981;
            color: white;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 9.5px;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            letter-spacing: 0.5px;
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
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
            color: white;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
        }

        .grad-1 {
            background: #2563EB;
        }

        .grad-2 {
            background: #10B981;
        }

        .grad-3 {
            background: #F59E0B;
        }

        .grad-4 {
            background: #8B5CF6;
        }

        .grad-5 {
            background: #EC4899;
        }

        .wm-text-card {
            position: absolute;
            right: -10px;
            bottom: -20px;
            font-size: 75px;
            color: rgba(255, 255, 255, 0.15);
            font-weight: 800;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .time-badge-luxury {
            min-width: 75px;
            padding-right: 12px;
            border-right: 1px solid rgba(255, 255, 255, 0.25);
            text-align: center;
            font-weight: 700;
            z-index: 2;
        }

        .info-mapel {
            padding-left: 12px;
            flex-grow: 1;
            z-index: 2;
        }

        .info-mapel h6 {
            font-weight: 700;
            font-size: 13.5px;
            margin-bottom: 2px;
        }

        .meta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            opacity: 0.9;
            font-size: 10px;
            font-weight: 500;
        }

        /* BANNER PENGUMUMAN APPS STYLE */
        .announce-app-banner {
            border-radius: 16px;
            padding: 12px 14px;
            background: #ffffff;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            cursor: pointer;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid #F1F5F9;
        }

        .announce-app-banner.theme-info {
            border-left: 4px solid #3B82F6;
        }

        .announce-app-banner.theme-warning {
            border-left: 4px solid #FF9100;
        }

        .announce-app-banner.theme-danger {
            border-left: 4px solid #EF4444;
        }

        /* JUDUL SECTION UNTUK PPOB */
        .ppob-section-title {
            font-size: 11px;
            font-weight: 800;
            color: #94A3B8;
            letter-spacing: 0.6px;
            margin-bottom: 8px;
            margin-left: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
        }

        .ppob-section-title i {
            font-size: 13px;
            color: #64748B;
        }

        /* BADGE NOTIFIKASI PESAN MASUK */
        .nav-icon-wrapper {
            position: relative;
            display: inline-block;
        }

        .badge-nav-notif {
            position: absolute;
            top: -5px;
            right: -8px;
            background: #EF4444;
            color: white;
            font-size: 9.5px;
            font-weight: 800;
            min-width: 17px;
            height: 17px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            border: 2px solid #FFFFFF;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
            animation: pulse-badge 1.8s infinite;
        }

        @keyframes pulse-badge {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.15);
            }

            100% {
                transform: scale(1);
            }
        }

        /* MOBILE & DESKTOP MEDIA QUERIES */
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
                width: 100% !important;
                padding: 14px !important;
            }

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            /* HEADER PROFIL MOBILE: BIRU SOLID TANPA GRADASI */
            .ppob-card-header {
                background-color: #2563EB;
                border-radius: 20px;
                padding: 18px 16px;
                color: white;
                box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
                margin-bottom: 14px;
                position: relative;
                overflow: hidden;
            }

            .ppob-stat-grid-4 {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
                margin-top: 14px;
                position: relative;
                z-index: 2;
            }

            .stat-mini-card {
                backdrop-filter: blur(10px);
                border-radius: 12px;
                padding: 8px 4px;
                text-align: center;
                color: white;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            }

            .stat-bg-siswa {
                background: rgba(255, 255, 255, 0.18);
                border: 1px solid rgba(255, 255, 255, 0.25);
            }

            .stat-bg-hadir {
                background: rgba(16, 185, 129, 0.35);
                border: 1px solid rgba(255, 255, 255, 0.25);
            }

            .stat-bg-izin {
                background: rgba(245, 158, 11, 0.35);
                border: 1px solid rgba(255, 255, 255, 0.25);
            }

            .stat-bg-alpa {
                background: rgba(239, 68, 68, 0.35);
                border: 1px solid rgba(255, 255, 255, 0.25);
            }

            .stat-mini-card small {
                font-size: 8px;
                font-weight: 700;
                text-transform: uppercase;
                display: block;
                opacity: 0.9;
            }

            .stat-mini-card h6 {
                font-size: 14px;
                font-weight: 800;
                margin: 2px 0 0 0;
            }

            /* GRID MENU KONTEN PPOB */
            .ppob-grid-menu {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 16px 8px;
                background: #FFFFFF;
                padding: 18px 12px;
                border-radius: 24px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
                border: 1px solid #F1F5F9;
            }

            .ppob-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-decoration: none !important;
                color: #1E293B;
                position: relative;
            }

            .ppob-icon-btn {
                width: 44px;
                height: 44px;
                border-radius: 14px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 18px;
                margin-bottom: 5px;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
                color: white !important;
                position: relative;
                transition: transform 0.2s ease;
            }

            .ppob-item:active .ppob-icon-btn {
                transform: scale(0.92);
            }

            .ppob-label {
                font-size: 9.5px;
                font-weight: 600;
                text-align: center;
                line-height: 1.2;
                color: #1E293B;
            }

            /* BOTTOM NAV MOBILE WARNA WARNI */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 62px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 18px 18px 0 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #94A3B8;
                font-size: 9.5px;
                font-weight: 600;
                text-decoration: none !important;
                transition: all 0.2s ease;
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
                transition: transform 0.2s ease;
            }

            .nav-item-mobile[data-nav="beranda"] i {
                color: #2563EB;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #8B5CF6;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #F59E0B;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #0F172A !important;
                font-weight: 700;
            }

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .mobile-only-view {
                display: none !important;
            }

            .desktop-only-view {
                display: block !important;
            }

            /* HEADER HERO DESKTOP: BIRU SOLID TANPA GRADASI */
            .banner-premium {
                background-color: #2563EB;
                border-radius: 24px;
                padding: 30px;
                color: white;
                position: relative;
                overflow: hidden;
                box-shadow: 0 8px 24px rgba(37, 99, 235, 0.2);
            }

            .glass-badge {
                background: rgba(255, 255, 255, 0.18);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.25);
                padding: 5px 14px;
                border-radius: 50px;
                font-size: 10.5px;
                font-weight: 600;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            .card-stats-full {
                border-radius: 18px;
                border: none;
                padding: 18px;
                color: white;
                position: relative;
                overflow: hidden;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
            }

            .header-flat {
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 0.5px;
                color: #64748B;
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 14px;
                text-transform: uppercase;
            }

            .attendance-outer-card {
                background: #ffffff;
                border-radius: 20px;
                padding: 22px;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
                border: 1px solid #F1F5F9;
                position: relative;
                overflow: hidden;
            }

            .time-box {
                border-radius: 14px;
                padding: 16px 10px;
                color: white;
                text-align: center;
                position: relative;
                overflow: hidden;
            }

            .bento-card-luxury {
                background: white;
                border-radius: 20px;
                padding: 20px;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
                border: 1px solid #F1F5F9;
                position: relative;
                overflow: hidden;
            }

            .slim-vibrant-card {
                border-radius: 12px;
                padding: 10px 12px;
                cursor: pointer;
                transition: 0.2s ease;
                position: relative;
                overflow: hidden;
            }

            .slim-date-box {
                background: rgba(255, 255, 255, 0.25);
                min-width: 36px;
                height: 36px;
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
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- ======================================================= -->
        <!-- 📱 1. TAMPILAN MOBILE / ANDROID                          -->
        <!-- ======================================================= -->
        <div class="mobile-only-view">

            <!-- A. HEADER PROFIL GURU (WARNA BIRU SOLID TANPA GRADASI) -->
            <div class="ppob-card-header">
                <i class="fi fi-rr-graduation-cap card-wm-bg"></i>

                <div class="d-flex align-items-center mb-3 position-relative" style="z-index: 2;">
                    <img src="<?= $foto_guru ?>" class="img-avatar-lux mr-3" alt="Foto Guru">
                    <div>
                        <small class="text-white-50 font-weight-semibold" style="font-size: 9.5px; text-transform: uppercase;"><?= $sapaan ?></small>
                        <h6 class="font-weight-bold mb-1 text-white" style="font-size: 15px;"><?= $nama_guru ?></h6>
                        <div class="d-flex flex-wrap" style="gap: 5px;">
                            <span class="pill-glass-mini"><i class="fi fi-rr-id-badge"></i> NIP: <?= $nip_guru ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-rr-user-tie text-warning"></i> <?= $status_tampil ?></span>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top position-relative" style="border-color: rgba(255,255,255,0.15) !important; z-index: 2;">
                    <small class="text-white-50 font-weight-semibold" style="font-size: 9.5px;">
                        <i class="fi fi-ts-troph-cap"></i> <?= !empty($nama_ekskul_tampil) ? 'Pembina ' . $nama_ekskul_tampil : 'Guru Pengajar' ?>
                    </small>
                    <span class="pill-verified-green">
                        <i class="fi fi-sr-check-circle"></i> VERIFIED
                    </span>
                </div>

                <!-- 4 KOTAK PERSENTASE KEHADIRAN GURU -->
                <div class="ppob-stat-grid-4">
                    <div class="stat-mini-card stat-bg-siswa">
                        <small>KEHADIRAN</small>
                        <h6><?= $persen_kehadiran ?>%</h6>
                    </div>
                    <div class="stat-mini-card stat-bg-hadir">
                        <small>HADIR</small>
                        <h6><?= $guru_hadir ?></h6>
                    </div>
                    <div class="stat-mini-card stat-bg-izin">
                        <small>IZIN</small>
                        <h6><?= $guru_izin ?></h6>
                    </div>
                    <div class="stat-mini-card stat-bg-alpa">
                        <small>ALPA</small>
                        <h6><?= $guru_alpa ?></h6>
                    </div>
                </div>
            </div>

            <!-- B. BANNER PENGUMUMAN SEKOLAH MOBILE -->
            <?php if (!empty($modals_data)):
                $p_m = $modals_data[0];
                $modalID_mob = "modalAnnounce" . $p_m['id'];
                $st_type = strtolower($p_m['type']);

                if ($st_type == 'danger' || $st_type == 'penting') {
                    $theme_cls = 'theme-danger';
                    $badge_bg = 'background: #EF4444; color: white;';
                    $badge_icon = 'fi fi-sr-exclamation';
                } elseif ($st_type == 'warning' || $st_type == 'waspada') {
                    $theme_cls = 'theme-warning';
                    $badge_bg = 'background: #FF9100; color: white;';
                    $badge_icon = 'fi fi-sr-exclamation';
                } else {
                    $theme_cls = 'theme-info';
                    $badge_bg = 'background: #2563EB; color: white;';
                    $badge_icon = 'fi fi-sr-info';
                }
            ?>
                <div class="announce-app-banner <?= $theme_cls ?> mb-3" data-toggle="modal" data-target="#<?= $modalID_mob ?>">
                    <span class="icon-badge" style="<?= $badge_bg ?> width: 32px; height: 32px; font-size: 13px; border-radius: 10px;">
                        <i class="<?= $badge_icon ?>"></i>
                    </span>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="d-flex justify-content-between align-items-center mb-0">
                            <span class="font-weight-bold" style="font-size: 9.5px; color: #1E293B; text-transform: uppercase;"><?= strtoupper($p_m['type']) ?></span>
                            <small class="text-muted" style="font-size: 8.5px;"><?= date('H:i', strtotime($p_m['created_at'])) ?></small>
                        </div>
                        <p class="mb-0 font-weight-bold text-truncate" style="font-size: 10.5px; color: #475569;"><?= $p_m['isi'] ?></p>
                    </div>
                    <i class="fi fi-rr-angle-right text-muted" style="font-size: 11px;"></i>
                </div>
            <?php endif; ?>

            <!-- ======================================================= -->
            <!-- C. 8 MENU UTAMA (WARNA-WARNI KONTRAST)                  -->
            <!-- ======================================================= -->
            <div class="ppob-section-title">
                <i class="fi fi-rr-apps"></i> MENU UTAMA
            </div>
            <div class="ppob-grid-menu mb-3">
                <!-- 1. Presensi -->
                <a href="presensi.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-blue"><i class="fi fi-rr-calendar-check"></i></div>
                    <span class="ppob-label">Presensi</span>
                </a>
                <!-- 2. Jadwal -->
                <a href="jadwal.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-green"><i class="fi fi-rr-calendar"></i></div>
                    <span class="ppob-label">Jadwal</span>
                </a>
                <!-- 3. Input Nilai -->
                <a href="nilai.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-purple"><i class="fi fi-rr-edit-alt"></i></div>
                    <span class="ppob-label">Input Nilai</span>
                </a>
                <!-- 4. Jurnal Guru -->
                <a href="jurnal.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-orange"><i class="fi fi-rr-notebook"></i></div>
                    <span class="ppob-label">Jurnal Guru</span>
                </a>

                <!-- 5. Data Siswa -->
                <a href="data_siswa.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-cyan"><i class="fi fi-rr-users"></i></div>
                    <span class="ppob-label">Data Siswa</span>
                </a>
                <!-- 6. Rekap Absen -->
                <a href="rekap_presensi.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-teal"><i class="fi fi-rr-document"></i></div>
                    <span class="ppob-label">Rekap Absen</span>
                </a>
                <!-- 7. Absensi Saya -->
                <a href="rekap_absensi_guru.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-indigo"><i class="fi fi-rr-id-badge"></i></div>
                    <span class="ppob-label">Absensi Saya</span>
                </a>
                <!-- 8. Catatan Siswa -->
                <a href="catatan_siswa.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-amber">
                        <i class="fi fi-rr-clipboard"></i>
                    </div>
                    <span class="ppob-label">Catatan Siswa</span>
                </a>
            </div>

            <!-- ======================================================= -->
            <!-- D. KELOMPOK TERPISAH (RUANG LMS & UJIAN CBT)             -->
            <!-- ======================================================= -->

            <!-- CARD 1: KHUSUS RUANG LMS (PEMBELAJARAN) -->
            <div class="ppob-section-title">
                <i class="fi fi-rr-document"></i> RUANG LMS (PEMBELAJARAN)
            </div>
            <div class="ppob-grid-menu mb-3">
                <a href="lms/lms_materi.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-cyan"><i class="fi fi-rr-book-alt"></i></div>
                    <span class="ppob-label">Materi Ajar</span>
                </a>
                <a href="lms/lms_tugas.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-purple"><i class="fi fi-rr-list-check"></i></div>
                    <span class="ppob-label">Tugas / Quiz</span>
                </a>
                <a href="lms/lms_koreksi_tugas.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-green"><i class="fi fi-rr-check-circle"></i></div>
                    <span class="ppob-label">Koreksi Tugas</span>
                </a>
                <a href="lms/lms_presensi.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-orange"><i class="fi fi-rr-time-check"></i></div>
                    <span class="ppob-label">Presensi LMS</span>
                </a>
                <a href="lms/lms_diskusi.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-pink"><i class="fi fi-rr-comments"></i></div>
                    <span class="ppob-label">Forum Diskusi</span>
                </a>
                <a href="lms/lms_rekap.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-blue"><i class="fi fi-rr-stats"></i></div>
                    <span class="ppob-label">Progres LMS</span>
                </a>
            </div>

            <!-- CARD 2: KHUSUS UJIAN CBT -->
            <div class="ppob-section-title">
                <i class="fi fi-rr-laptop"></i> UJIAN CBT (COMPUTER BASED TEST)
            </div>
            <div class="ppob-grid-menu mb-3">
                <a href="cbt/cbt_guru.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-red"><i class="fi fi-rr-laptop"></i></div>
                    <span class="ppob-label">Ujian CBT</span>
                </a>
                <a href="cbt/bank_soal.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-orange"><i class="fi fi-rr-file-edit"></i></div>
                    <span class="ppob-label">Bank Soal</span>
                </a>
                <a href="cbt/hasil_ujian.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-green"><i class="fi fi-rr-diploma"></i></div>
                    <span class="ppob-label">Hasil CBT</span>
                </a>
                <a href="cbt/pengawasan.php" class="ppob-item">
                    <div class="ppob-icon-btn bg-solid-teal"><i class="fi fi-rr-eye"></i></div>
                    <span class="ppob-label">Pengawasan</span>
                </a>
            </div>

            <!-- E. RINGKASAN JAM MASUK & JAM PULANG GURU -->
            <div class="row">
                <div class="col-6">
                    <div class="bg-white p-3 shadow-sm d-flex justify-content-between align-items-center mb-3 border" style="border-radius: 16px; position: relative; overflow: hidden;">
                        <i class="fi fi-rr-clock card-wm-dark"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="text-muted d-block font-weight-bold" style="font-size: 8.5px;">JAM MASUK</small>
                            <span class="font-weight-bold" style="font-size: 14px; color: #10B981;"><?= $jam_masuk_guru ?></span>
                        </div>
                        <span class="icon-badge bg-solid-green" style="width:30px; height:30px; font-size:11px; position: relative; z-index: 2;"><i class="fi fi-rr-clock"></i></span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="bg-white p-3 shadow-sm d-flex justify-content-between align-items-center mb-3 border" style="border-radius: 16px; position: relative; overflow: hidden;">
                        <i class="fi fi-rr-exit card-wm-dark"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="text-muted d-block font-weight-bold" style="font-size: 8.5px;">JAM PULANG</small>
                            <span class="font-weight-bold" style="font-size: 14px; color: #EF4444;"><?= $jam_pulang_guru ?></span>
                        </div>
                        <span class="icon-badge bg-solid-red" style="width:30px; height:30px; font-size:11px; position: relative; z-index: 2;"><i class="fi fi-rr-exit"></i></span>
                    </div>
                </div>
            </div>

            <!-- F. JADWAL MENGAJAR HARI INI DI MOBILE -->
            <div class="bg-white p-3 shadow-sm border mb-3" style="border-radius: 18px; position: relative; overflow: hidden;">
                <i class="fi fi-rr-calendar card-wm-dark"></i>
                <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                    <div class="d-flex align-items-center">
                        <span class="icon-badge bg-solid-purple mr-2" style="width:26px; height:26px; font-size:11px;"><i class="fi fi-rr-calendar"></i></span>
                        <h6 class="font-weight-bold m-0" style="font-size: 12.5px; color: #0F172A;">Jadwal Mengajar Hari Ini (<?= $hari_indo ?>)</h6>
                    </div>
                    <a href="jadwal.php" class="text-primary font-weight-bold" style="font-size: 9.5px;">Lihat Semua <i class="fi fi-rr-angle-right ml-1"></i></a>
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
                            $card_style_m = "border: 2px solid #fff;";
                            $is_active_m = true;
                        } else {
                            $st_label_m  = "AKAN DATANG";
                            $st_cls_m    = "background: rgba(255,255,255,0.22); color: #fff;";
                        }

                        $class_col_m = "grad-" . ($color_count_m > 5 ? ($color_count_m % 5 + 1) : $color_count_m);
                        $diff_m = (strtotime($en_m) - strtotime($st_m)) / 60;
                        $jp_m   = round($diff_m / 45);
                        $color_count_m++;
                ?>
                        <div class="card-jadwal-luxury <?= $class_col_m ?>" style="<?= $card_style_m ?>">
                            <div class="wm-text-card"><?= $is_done_m ? 'DONE' : ($is_active_m ? 'LIVE' : 'CLASS') ?></div>

                            <div class="time-badge-luxury">
                                <div style="font-size: 12px;"><?= substr($st_m, 0, 5) ?></div>
                                <div style="font-size: 8px; opacity: 0.7;">s/d</div>
                                <div style="font-size: 12px;"><?= substr($en_m, 0, 5) ?></div>
                            </div>

                            <div class="info-mapel">
                                <div class="d-flex align-items-center mb-1" style="gap: 5px;">
                                    <span class="badge badge-pill" style="<?= $st_cls_m ?> font-size: 8px; padding: 3px 7px;">
                                        <?= $st_label_m ?>
                                    </span>
                                    <span class="badge badge-pill" style="background: rgba(255,255,255,0.2); color: inherit; font-size: 8px;">
                                        <?= ($jp_m > 0 ? $jp_m : 1) . ' JP' ?>
                                    </span>
                                </div>

                                <h6 style="<?= $is_done_m ? 'text-decoration: line-through; opacity: 0.8;' : '' ?>" class="mb-0">
                                    <?= htmlspecialchars($jm['nama_mapel']) ?>
                                </h6>

                                <div class="meta-info mt-1">
                                    <span><i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($jm['nama_kelas']) ?></span>
                                    <span><i class="fi fi-rr-marker mr-1"></i> <?= htmlspecialchars($jm['ruangan'] ?? 'Ruang Kelas') ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach;
                else: ?>
                    <div class="text-center py-3 text-muted small position-relative" style="z-index: 2; font-size: 11px;">
                        <i class="fi fi-rr-calendar-cross d-block mb-1" style="font-size: 20px; opacity: 0.4;"></i>
                        Tidak ada jadwal mengajar hari ini.
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- ======================================================= -->
        <!-- 💻 2. TAMPILAN DESKTOP                                   -->
        <!-- ======================================================= -->
        <div class="desktop-only-view">

            <!-- HERO BANNER PREMIUM DESKTOP GURU (BIRU SOLID TANPA GRADASI) -->
            <div class="banner-premium mb-4">
                <i class="fi fi-rr-graduation-cap card-wm-bg" style="font-size: 150px; top:-20px; right:-20px;"></i>
                <div class="row align-items-center position-relative" style="z-index: 2;">
                    <div class="col-md-7">
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?= $foto_guru ?>" class="img-avatar-lux mr-3" style="width: 58px; height: 58px; border-radius: 16px;" alt="Foto Guru">
                            <div>
                                <h5 class="mb-0 font-weight-semibold text-white-50" style="font-size: 0.8rem; letter-spacing: 0.5px; text-transform: uppercase;">
                                    <?= $sapaan ?>,
                                </h5>
                                <h2 class="font-weight-bold mb-0 text-white" style="font-size: 1.6rem;"><?= $nama_guru ?></h2>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <div class="glass-badge" style="background: #ffffff; color: #0F172A; border: none;"><i class="fi fi-rr-id-badge mr-1"></i> NIP: <?= $nip_guru ?></div>
                            <div class="glass-badge"><i class="fi fi-rr-user-tie text-warning mr-1"></i> <?= $status_tampil ?></div>
                            <?php if (!empty($nama_ekskul_tampil)): ?>
                                <div class="glass-badge"><i class="fi fi-rr-star text-warning mr-1"></i> Pembina <?= $nama_ekskul_tampil ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-5 text-center text-md-right mt-4 mt-md-0">
                        <div class="p-3 shadow-lg" style="background: rgba(0,0,0,0.15); border-radius: 18px; display: inline-block; backdrop-filter: blur(6px); border: 1px solid rgba(255,255,255,0.15);">
                            <div style="font-size: 2.5rem; font-weight: 800; line-height: 1; color: white;" id="clock">00:00:00</div>
                            <div class="small font-weight-bold mt-2 text-uppercase" style="color: #FFFFFF; letter-spacing: 1.5px; font-size: 10px;">
                                <i class="fi fi-rr-calendar mr-1"></i> <?= $hari_indo ?>, <?= date('d M Y') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BENTO CARD PENGUMUMAN DESKTOP -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="bento-card-luxury">
                        <i class="fi fi-rr-bullhorn card-wm-dark"></i>
                        <div class="d-flex align-items-center mb-3 position-relative" style="z-index: 2;">
                            <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-bullhorn"></i></span>
                            <div>
                                <h6 class="mb-0 font-weight-bold" style="color: #0F172A; font-size: 13.5px;">Informasi & Pengumuman Sekolah</h6>
                            </div>
                        </div>
                        <div class="row position-relative" style="z-index: 2;">
                            <?php
                            if (!empty($modals_data)):
                                foreach ($modals_data as $p):
                                    $modalID = "modalAnnounce" . $p['id'];

                                    $type = strtolower($p['type']);
                                    if ($type == 'danger' || $type == 'penting') {
                                        $grad = '#EF4444';
                                        $text_main = '#EF4444';
                                    } elseif ($type == 'warning' || $type == 'waspada') {
                                        $grad = '#FF9100';
                                        $text_main = '#FF9100';
                                    } else {
                                        $grad = '#2563EB';
                                        $text_main = '#2563EB';
                                    }
                            ?>
                                    <div class="col-md-6 mb-2">
                                        <div class="slim-vibrant-card" data-toggle="modal" data-target="#<?= $modalID ?>" style="background: <?= $grad ?>; cursor: pointer;">
                                            <i class="fi fi-rr-info card-wm-bg"></i>
                                            <div class="d-flex align-items-center position-relative" style="z-index: 2;">
                                                <div class="slim-date-box">
                                                    <span style="font-size: 12px; font-weight: 800;"><?= date('d', strtotime($p['created_at'])) ?></span>
                                                    <small style="font-size: 8px; text-transform: uppercase;"><?= date('M', strtotime($p['created_at'])) ?></small>
                                                </div>
                                                <div class="ml-3 flex-grow-1 overflow-hidden">
                                                    <div class="d-flex justify-content-between align-items-center mb-0">
                                                        <span class="badge badge-light" style="font-size: 8px; color: <?= $text_main ?>;"><?= strtoupper($p['type']) ?></span>
                                                        <small class="text-white-50" style="font-size: 8px;"><?= date('H:i', strtotime($p['created_at'])) ?></small>
                                                    </div>
                                                    <p class="text-truncate mb-0 text-white font-weight-semibold" style="font-size: 11px;">
                                                        <?= $p['isi'] ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                            <?php endforeach;
                            endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STATISTIK 4 CARD PERSENTASE KEHADIRAN GURU DESKTOP -->
            <div class="row mb-4">
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-blue d-flex align-items-center justify-content-between">
                        <i class="fi fi-rr-stats card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-semibold opacity-75 d-block mb-1 text-uppercase" style="font-size: 9.5px;">KEHADIRAN BULAN INI</small>
                            <h2 class="font-weight-bold mb-0" style="font-size: 22px;"><?= $persen_kehadiran ?>%</h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:40px; height:40px; font-size:18px; position: relative; z-index: 2;"><i class="fi fi-rr-stats"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-green d-flex align-items-center justify-content-between">
                        <i class="fi fi-sr-check-circle card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-semibold opacity-75 d-block mb-1 text-uppercase" style="font-size: 9.5px;">HADIR (HARI)</small>
                            <h2 class="font-weight-bold mb-0" style="font-size: 22px;"><?= $guru_hadir ?></h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:40px; height:40px; font-size:18px; position: relative; z-index: 2;"><i class="fi fi-sr-check-circle"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-orange d-flex align-items-center justify-content-between">
                        <i class="fi fi-sr-time-fast card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-semibold opacity-75 d-block mb-1 text-uppercase" style="font-size: 9.5px;">IZIN / SAKIT</small>
                            <h2 class="font-weight-bold mb-0" style="font-size: 22px;"><?= $guru_izin ?></h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:40px; height:40px; font-size:18px; position: relative; z-index: 2;"><i class="fi fi-sr-time-fast"></i></span>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-red d-flex align-items-center justify-content-between">
                        <i class="fi fi-sr-cross-circle card-wm-bg"></i>
                        <div style="position: relative; z-index: 2;">
                            <small class="font-weight-semibold opacity-75 d-block mb-1 text-uppercase" style="font-size: 9.5px;">TANPA KET</small>
                            <h2 class="font-weight-bold mb-0" style="font-size: 22px;"><?= $guru_alpa ?></h2>
                        </div>
                        <span class="icon-badge" style="background:rgba(255,255,255,0.2); width:40px; height:40px; font-size:18px; position: relative; z-index: 2;"><i class="fi fi-sr-cross-circle"></i></span>
                    </div>
                </div>
            </div>

            <!-- JADWAL MENGAJAR HARI INI & LOG ABSENSI REAL TIME GURU -->
            <div class="row">
                <div class="col-lg-7 mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="header-flat mb-0"><i class="fi fi-rr-calendar mr-1"></i> Jadwal Mengajar Hari Ini (<?= $hari_indo ?>)</div>
                        <a href="jadwal.php" class="text-primary font-weight-semibold small">Lihat Semua <i class="fi fi-rr-angle-right ml-1"></i></a>
                    </div>

                    <div class="attendance-outer-card">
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
                                        $card_style_d = "border: 2px solid #fff;";
                                        $is_active_d = true;
                                    } else {
                                        $st_label_d  = "AKAN DATANG";
                                        $st_cls_d    = "background: rgba(255,255,255,0.22); color: #fff;";
                                    }

                                    $class_col_d = "grad-" . ($color_count_d > 5 ? ($color_count_d % 5 + 1) : $color_count_d);
                                    $diff_d = (strtotime($en_d) - strtotime($st_d)) / 60;
                                    $jp_d   = round($diff_d / 45);
                                    $color_count_d++;
                            ?>
                                    <div class="card-jadwal-luxury <?= $class_col_d ?>" style="<?= $card_style_d ?>">
                                        <div class="wm-text-card"><?= $is_done_d ? 'DONE' : ($is_active_d ? 'LIVE' : 'CLASS') ?></div>

                                        <div class="time-badge-luxury">
                                            <div style="font-size: 14px;"><?= substr($st_d, 0, 5) ?></div>
                                            <div style="font-size: 8.5px; opacity: 0.7;">s/d</div>
                                            <div style="font-size: 14px;"><?= substr($en_d, 0, 5) ?></div>
                                        </div>

                                        <div class="info-mapel">
                                            <div class="d-flex align-items-center mb-1" style="gap: 6px;">
                                                <span class="badge badge-pill" style="<?= $st_cls_d ?> font-size: 8px; padding: 3px 8px;">
                                                    <?= $st_label_d ?>
                                                </span>
                                                <span class="badge badge-pill" style="background: rgba(255,255,255,0.2); color: inherit; font-size: 8px;">
                                                    <i class="fi fi-rr-clock mr-1"></i>
                                                    <?= ($jp_d > 0 ? $jp_d : 1) . ' JP' ?>
                                                </span>
                                            </div>

                                            <h6 style="<?= $is_done_d ? 'text-decoration: line-through; opacity: 0.8;' : '' ?>" class="mb-0">
                                                <?= htmlspecialchars($j_d['nama_mapel']) ?>
                                            </h6>

                                            <div class="meta-info mt-1">
                                                <span><i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($j_d['nama_kelas']) ?></span>
                                                <span><i class="fi fi-rr-marker mr-1"></i> <?= htmlspecialchars($j_d['ruangan'] ?? 'Ruang Kelas') ?></span>
                                            </div>
                                        </div>

                                        <div class="pr-2 d-none d-sm-block" style="z-index: 2;">
                                            <?php if ($is_done_d): ?>
                                                <i class="fi fi-sr-check-circle" style="font-size: 28px; opacity: 0.7;"></i>
                                            <?php else: ?>
                                                <i class="fi fi-rr-laptop" style="font-size: 28px; opacity: 0.8;"></i>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach;
                            else: ?>
                                <div class="text-center py-4 text-muted small" style="font-size: 11px;">Tidak ada jadwal mengajar hari ini.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5 mb-4">
                    <div class="header-flat"><i class="fi fi-rr-fingerprint mr-1"></i> Presensi Guru Real-Time</div>
                    <div class="attendance-outer-card">
                        <i class="fi fi-rr-fingerprint card-wm-dark"></i>
                        <div style="position: relative; z-index: 2;">
                            <div class="row mb-4">
                                <div class="col-6">
                                    <div class="time-box badge-grad-green">
                                        <i class="fi fi-rr-clock card-wm-bg"></i>
                                        <small class="d-block font-weight-semibold opacity-80 mb-1" style="font-size: 8.5px; position: relative; z-index: 2;">JAM MASUK</small>
                                        <h4 class="font-weight-bold mb-0" style="font-size: 17px; position: relative; z-index: 2;"><?= $jam_masuk_guru ?></h4>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="time-box badge-grad-red">
                                        <i class="fi fi-rr-exit card-wm-bg"></i>
                                        <small class="d-block font-weight-semibold opacity-80 mb-1" style="font-size: 8.5px; position: relative; z-index: 2;">JAM PULANG</small>
                                        <h4 class="font-weight-bold mb-0" style="font-size: 17px; position: relative; z-index: 2;"><?= $jam_pulang_guru ?></h4>
                                    </div>
                                </div>
                            </div>

                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center justify-content-center mb-1">
                                            <div class="led-indicator <?= $uid_rfid ? 'led-green' : 'led-red' ?> mr-1"></div>
                                            <small class="font-weight-bold text-muted" style="font-size: 8.5px;">RFID</small>
                                        </div>
                                        <span class="icon-badge <?= $uid_rfid ? 'badge-grad-green' : 'badge-grad-red' ?>" style="margin: 0 auto; width: 34px; height: 34px; font-size: 14px;">
                                            <i class="fi fi-rr-id-badge"></i>
                                        </span>
                                        <div style="font-size: 8.5px; font-weight: 700; margin-top: 5px; color: <?= $uid_rfid ? '#10B981' : '#EF4444' ?>;"><?= $uid_rfid ? 'ONLINE' : 'OFFLINE' ?></div>
                                    </div>
                                </div>
                                <div class="col-4 border-left border-right">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center justify-content-center mb-1">
                                            <div class="led-indicator led-green mr-1"></div>
                                            <small class="font-weight-bold text-muted" style="font-size: 8.5px;">QR SCAN</small>
                                        </div>
                                        <span class="icon-badge badge-grad-green" style="margin: 0 auto; width: 34px; height: 34px; font-size: 14px;">
                                            <i class="fi fi-rr-qr-code"></i>
                                        </span>
                                        <div style="font-size: 8.5px; font-weight: 700; margin-top: 5px; color: #10B981;">ONLINE</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2">
                                        <div class="d-flex align-items-center justify-content-center mb-1">
                                            <div class="led-indicator <?= $uid_face ? 'led-green' : 'led-red' ?> mr-1"></div>
                                            <small class="font-weight-bold text-muted" style="font-size: 8.5px;">FACE AI</small>
                                        </div>
                                        <span class="icon-badge <?= $uid_face ? 'badge-grad-green' : 'badge-grad-red' ?>" style="margin: 0 auto; width: 34px; height: 34px; font-size: 14px;">
                                            <i class="fi fi-rr-user-gear"></i>
                                        </span>
                                        <div style="font-size: 8.5px; font-weight: 700; margin-top: 5px; color: <?= $uid_face ? '#10B981' : '#EF4444' ?>;"><?= $uid_face ? 'ONLINE' : 'OFFLINE' ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- G. BOTTOM NAV MOBILE WARNA WARNI + BADGE UNREAD CHAT -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="presensi.php" class="nav-item-mobile <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <div class="nav-icon-wrapper">
                <i class="fi fi-rr-comment-alt"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="badge-nav-notif"><?= $unread_count ?></span>
                <?php endif; ?>
            </div>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <!-- MODAL DETAIL PENGUMUMAN -->
    <?php if (!empty($modals_data)): ?>
        <?php foreach ($modals_data as $p):
            $modalID = "modalAnnounce" . $p['id'];

            $type = strtolower($p['type']);
            switch ($type) {
                case 'danger':
                case 'penting':
                    $btn_class = 'badge-danger';
                    $icon_color = '#EF4444';
                    $bg_light = 'rgba(239, 68, 68, 0.05)';
                    break;
                case 'warning':
                case 'waspada':
                    $btn_class = 'badge-warning';
                    $icon_color = '#FF9100';
                    $bg_light = 'rgba(255, 145, 0, 0.05)';
                    break;
                default:
                    $btn_class = 'badge-primary';
                    $icon_color = '#2563EB';
                    $bg_light = 'rgba(37, 99, 235, 0.05)';
                    break;
            }
        ?>
            <div class="modal fade" id="<?= $modalID ?>" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content" style="border-radius: 20px; border: none; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">

                        <div class="modal-header border-0" style="background: <?= $bg_light ?>; padding: 18px 20px;">
                            <h6 class="modal-title font-weight-bold" style="color: #0F172A; font-size: 14px;">
                                <i class="fi fi-rr-bullhorn mr-2" style="color: <?= $icon_color ?>;"></i> Detail Informasi Sekolah
                            </h6>
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        </div>

                        <div class="modal-body p-4" style="background: white;">
                            <div class="d-flex align-items-center mb-3">
                                <span class="badge <?= $btn_class ?> mr-2" style="border-radius: 6px; padding: 4px 10px; font-weight: 700; font-size: 10px;">
                                    <?= strtoupper($p['type']) ?>
                                </span>
                                <small class="text-muted" style="font-size: 11px;"><i class="fi fi-rr-clock mr-1"></i> <?= date('d F Y - H:i', strtotime($p['created_at'])) ?></small>
                            </div>

                            <div style="font-size: 12.5px; color: #334155; line-height: 1.7; white-space: pre-line; background: #F8FAFC; padding: 14px; border-radius: 12px; border-left: 4px solid <?= $icon_color ?>;">
                                <?= $p['isi'] ?>
                            </div>
                        </div>

                        <div class="modal-footer border-0 pt-0 pb-3 px-4">
                            <button type="button" class="btn btn-light btn-sm font-weight-semibold" data-dismiss="modal" style="border-radius: 10px; font-size: 11.5px; color: #64748B;">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
    </script>
</body>

</html>