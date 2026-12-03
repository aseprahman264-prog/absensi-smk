<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// Proteksi Login Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

// --- CEK PAGE AKTIF UNTUK BOTTOM NAV MOBILE ---
$current_page = basename($_SERVER['PHP_SELF']);

// ==========================================================
// 1. SCRIPT AUTO-ARCHIVE (Pindah ke Gudang Rekap Siswa)
// ==========================================================
$tgl_sekarang = date('Y-m-d');

// Ambil data yang tanggalnya sudah lewat (kemarin dst)
$cek_data_lama = mysqli_query($conn, "SELECT * FROM absensi_siswa WHERE tanggal < '$tgl_sekarang'");

if ($cek_data_lama && mysqli_num_rows($cek_data_lama) > 0) {
    while ($row = mysqli_fetch_assoc($cek_data_lama)) {
        $nis   = $row['nis'];
        $id_k  = $row['id_kelas'];
        $tgl   = $row['tanggal'];
        $jam_m = $row['jam_masuk'];
        $jam_p = (!empty($row['jam_pulang'])) ? $row['jam_pulang'] : '00:00:00';
        $stts  = $row['status'];
        $ket   = $row['keterangan'];

        mysqli_query($conn, "INSERT INTO rekap_absensi_siswa (nis, id_kelas, tanggal, jam_masuk, jam_pulang, status, keterangan) 
                            VALUES ('$nis', '$id_k', '$tgl', '$jam_m', '$jam_p', '$stts', '$ket')");
    }
    mysqli_query($conn, "DELETE FROM absensi_siswa WHERE tanggal < '$tgl_sekarang'");
}
// ==========================================================

$id_user = $_SESSION['id_user'];

// Ambil data guru
$q_me = mysqli_query($conn, "SELECT id, nama FROM guru WHERE id = '$id_user'");
$d_me = mysqli_fetch_assoc($q_me);
$nama_saya = $d_me['nama'];
$id_saya = $d_me['id'];

// CEK KELAS MANA SAJA YANG DI-WALI-I OLEH GURU INI
$q_my_wali = mysqli_query($conn, "SELECT id_kelas FROM kelas WHERE wali_kelas = '$id_saya' OR wali_kelas = '$nama_saya'");
$my_wali_class_ids = [];
while ($rw = mysqli_fetch_assoc($q_my_wali)) {
    $my_wali_class_ids[] = $rw['id_kelas'];
}
$is_wali_kelas = !empty($my_wali_class_ids);

$id_kelas_pilih = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : null;

// Ambil 6 Kelas Utama + Siswa Aktif & Statistik Hadir Hari Ini untuk Ringkasan Atas
$q_summary_6 = mysqli_query($conn, "SELECT k.id_kelas, k.nama_kelas, 
    COUNT(CASE WHEN LOWER(s.status) = 'aktif' THEN s.id END) as total_siswa,
    (SELECT COUNT(*) FROM absensi_siswa a JOIN siswa s2 ON a.nis = s2.nis WHERE s2.id_kelas = k.id_kelas AND a.tanggal = '$tgl_sekarang' AND a.status = 'Hadir' AND LOWER(s2.status) = 'aktif') as total_hadir
    FROM kelas k 
    LEFT JOIN siswa s ON k.id_kelas = s.id_kelas 
    GROUP BY k.id_kelas 
    ORDER BY k.nama_kelas ASC LIMIT 6");

$data_pie_charts = [];
if ($q_summary_6 && mysqli_num_rows($q_summary_6) > 0) {
    while ($r6 = mysqli_fetch_assoc($q_summary_6)) {
        $tot_s = (int)$r6['total_siswa'];
        $tot_h = (int)$r6['total_hadir'];
        $tot_th = max(0, $tot_s - $tot_h);
        $persen = ($tot_s > 0) ? round(($tot_h / $tot_s) * 100) : 0;

        $data_pie_charts[] = [
            'id_kelas' => $r6['id_kelas'],
            'nama_kelas' => $r6['nama_kelas'],
            'total_siswa' => $tot_s,
            'total_hadir' => $tot_h,
            'total_tidak_hadir' => $tot_th,
            'persen' => $persen
        ];
    }
}

include '../includes/sidebar_guru.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Portal | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        /* PALET GRADASI WARNA CARD */
        .color-1 {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .color-2 {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .color-3 {
            background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        }

        .color-4 {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .color-5 {
            background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        }

        .color-6 {
            background: linear-gradient(135deg, #EC4899 0%, #BE185D 100%);
        }

        .color-7 {
            background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%);
        }

        /* UI DESAIN CARD PRESENSI (DESKTOP) */
        .card-presensi {
            border-radius: 20px;
            padding: 22px;
            position: relative;
            overflow: hidden;
            border: none;
            color: white;
            transition: all 0.25s ease;
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            min-height: 260px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05);
        }

        .card-presensi:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .wm-icon {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 130px;
            color: rgba(255, 255, 255, 0.12);
            transform: rotate(-10deg);
            z-index: 1;
            pointer-events: none;
        }

        .icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 12px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            position: relative;
            z-index: 2;
        }

        .student-badge {
            position: absolute;
            top: 18px;
            right: 18px;
            background: rgba(255, 255, 255, 0.95);
            color: #0F172A;
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 9.5px;
            z-index: 2;
        }

        .class-name {
            font-size: 22px;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 4px;
            position: relative;
            z-index: 2;
        }

        .wali-pill {
            background: rgba(0, 0, 0, 0.2);
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 12px;
            position: relative;
            z-index: 2;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            width: fit-content;
        }

        /* BADGE KHUSUS "WALI KELAS SAYA" MEWAH */
        .badge-my-wali-card {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: #FFFFFF !important;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-bottom: 6px;
            position: relative;
            z-index: 2;
            width: fit-content;
        }

        .badge-my-wali-mini {
            position: absolute;
            top: -5px;
            right: -5px;
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: #FFFFFF;
            font-size: 8px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            z-index: 10;
        }

        .btn-action {
            background: #FFFFFF;
            color: #0F172A !important;
            border-radius: 12px;
            padding: 9px;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            transition: 0.25s;
            position: relative;
            z-index: 2;
            text-decoration: none !important;
            margin-top: auto;
        }

        .btn-action:hover {
            background: #F8FAFC;
            transform: translateY(-2px);
        }

        .section-divider {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748B;
            margin: 18px 0 10px 0;
            font-size: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-divider::after {
            content: "";
            height: 1px;
            background: #E2E8F0;
            flex: 1;
        }

        .rank-card-mewah {
            background: #fff;
            border-radius: 16px;
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            border: 1px solid #f1f5f9;
            margin-bottom: 10px;
        }

        .class-title-luxury {
            font-size: 26px;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 2px;
            color: #FFFFFF;
        }

        .session-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: #FFFFFF;
            padding: 3px 8px;
            border-radius: 50px;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .pulse-icon {
            width: 6px;
            height: 6px;
            background: #10B981;
            border-radius: 50%;
            animation: pulse-animation 2s infinite;
        }

        @keyframes pulse-animation {
            0% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }

            70% {
                box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        .elite-card {
            background: white;
            border-radius: 18px;
            padding: 20px;
            position: relative;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
            border: 1px solid #F1F5F9;
            overflow: hidden;
        }

        .wm-background {
            position: absolute;
            right: -30px;
            top: -30px;
            font-size: 160px;
            color: rgba(241, 245, 249, 0.6);
            z-index: 0;
            pointer-events: none;
        }

        /* FOTO SISWA DI TABEL PRESENSI */
        .avatar-box-siswa {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid #E2E8F0;
            background: #F1F5F9;
        }

        .avatar-box-fallback {
            width: 36px;
            height: 36px;
            background: #F1F5F9;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #2563EB;
            font-size: 13px;
            border: 1px solid #E2E8F0;
        }

        .status-group {
            display: inline-flex;
            background: #F8FAFD;
            padding: 4px;
            border-radius: 12px;
            gap: 4px;
            border: 1px solid #E2E8F0;
        }

        .status-item input {
            display: none;
        }

        .status-label {
            margin: 0;
            padding: 4px 10px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 9px;
            font-weight: 700;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 4px;
            color: #64748B;
        }

        .status-item input:checked+.label-hadir {
            background: #ECFDF5;
            color: #047857;
        }

        .status-item input:checked+.label-izin {
            background: #FFFBEB;
            color: #B45309;
        }

        .status-item input:checked+.label-sakit {
            background: #EFF6FF;
            color: #1D4ED8;
        }

        .status-item input:checked+.label-alpa {
            background: #FEF2F2;
            color: #B91C1C;
        }

        .row-locked {
            opacity: 0.6;
            pointer-events: none;
        }

        /* HEADER CARD LIVE ABSENSI MEWAH */
        .live-header-banner {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 18px;
            padding: 18px 16px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
            margin-bottom: 14px;
        }

        .live-header-banner .wm-header-icon {
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 130px;
            color: rgba(255, 255, 255, 0.08);
            transform: rotate(-15deg);
            pointer-events: none;
        }

        .btn-back-icon-only {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            text-decoration: none !important;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:active {
            transform: scale(0.92);
            background: rgba(255, 255, 255, 0.35);
        }

        /* 4 KARTU RINGKASAN STATUS DENGAN COLOR & WM MEWAH */
        .live-status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }

        .live-status-card-fancy {
            border-radius: 14px;
            padding: 10px 6px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .live-status-card-fancy .wm-status-mini {
            position: absolute;
            right: -8px;
            bottom: -8px;
            font-size: 50px;
            color: rgba(255, 255, 255, 0.18);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .live-status-card-fancy .st-icon-mini {
            width: 24px;
            height: 24px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            margin-bottom: 3px;
            backdrop-filter: blur(5px);
        }

        .live-status-card-fancy .st-val-fancy {
            font-size: 16px;
            font-weight: 800;
            line-height: 1;
            margin-top: 2px;
        }

        .live-status-card-fancy small {
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            opacity: 0.95;
            letter-spacing: 0.3px;
        }

        .card-st-hadir {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .card-st-izin {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .card-st-sakit {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .card-st-alpa {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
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
                width: 100% !important;
                padding: 14px !important;
            }

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            .mobile-header-ppob {
                background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
                border-radius: 18px;
                padding: 16px 14px;
                color: white;
                margin-bottom: 14px;
                box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
                position: relative;
                overflow: hidden;
            }

            .top-6-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
                margin-bottom: 14px;
            }

            .top-card-fancy {
                border-radius: 14px;
                padding: 10px 6px;
                text-align: center;
                color: white;
                position: relative;
                overflow: hidden;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
            }

            .top-card-fancy .wm-card-mini {
                position: absolute;
                right: -8px;
                bottom: -8px;
                font-size: 50px;
                color: rgba(255, 255, 255, 0.15);
                transform: rotate(-12deg);
                pointer-events: none;
            }

            .top-card-fancy .icon-badge-mini {
                width: 24px;
                height: 24px;
                border-radius: 8px;
                background: rgba(255, 255, 255, 0.2);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                margin-bottom: 3px;
                backdrop-filter: blur(5px);
            }

            .top-card-fancy small {
                font-size: 8px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                opacity: 0.9;
            }

            .top-card-fancy h6 {
                font-size: 10.5px;
                font-weight: 800;
                margin: 1px 0 0 0;
            }

            .top-card-fancy .num-badge {
                font-size: 14px;
                font-weight: 800;
                line-height: 1.1;
                margin-top: 2px;
            }

            .pie-6-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
                margin-bottom: 14px;
            }

            .pie-card-item {
                background: white;
                border-radius: 14px;
                padding: 8px 6px;
                text-align: center;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
                border: 1px solid #F1F5F9;
                display: flex;
                flex-direction: column;
                align-items: center;
                position: relative;
                overflow: hidden;
            }

            .wm-pie-icon {
                position: absolute;
                right: -10px;
                bottom: -10px;
                font-size: 45px;
                color: rgba(37, 99, 235, 0.08);
                transform: rotate(-10deg);
                pointer-events: none;
            }

            .pie-card-item h6 {
                font-size: 9.5px;
                font-weight: 700;
                color: #0F172A;
                margin-bottom: 4px;
                position: relative;
                z-index: 2;
            }

            .pie-chart-wrapper {
                width: 46px;
                height: 46px;
                position: relative;
                z-index: 2;
            }

            .pie-card-item .persen-label {
                font-size: 9.5px;
                font-weight: 800;
                color: #10B981;
                margin-top: 3px;
                position: relative;
                z-index: 2;
            }

            .ppob-grid-menu-kelas-large {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
                background: white;
                padding: 14px;
                border-radius: 18px;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
                margin-bottom: 16px;
                border: 1px solid #F1F5F9;
            }

            .ppob-kelas-item-large {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-decoration: none !important;
                background: #F8FAFD;
                padding: 12px 6px;
                border-radius: 14px;
                border: 1px solid #E2E8F0;
                position: relative;
            }

            .ppob-kelas-icon-btn-large {
                width: 44px;
                height: 44px;
                border-radius: 14px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 18px;
                margin-bottom: 6px;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
                color: white !important;
            }

            .ppob-kelas-label-large {
                font-size: 10px;
                font-weight: 700;
                text-align: center;
                line-height: 1.2;
                color: #0F172A;
            }

            .class-title-luxury {
                font-size: 20px;
            }

            .elite-card {
                padding: 14px;
                border-radius: 16px;
            }

            .status-group {
                display: flex;
                width: 100%;
                justify-content: space-between;
            }

            .status-label {
                padding: 4px 5px;
                font-size: 8px;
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

            /* WARNA WARNI IKON NAV MOBILE */
            .nav-item-mobile[data-nav="beranda"] i {
                color: #3B82F6;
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
        }
    </style>
</head>

<body>

    <div class="main-content">

        <?php if (!$id_kelas_pilih): ?>

            <!-- A. HEADER BANNER PPOB MOBILE (KHUSUS ANDROID) -->
            <div class="mobile-only-view mobile-header-ppob">
                <i class="fi fi-rr-calendar-check" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; opacity: 0.15; color: #fff;"></i>
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                        <i class="fi fi-rr-list-check mr-1"></i> PORTAL PRESENSI
                    </span>
                    <small style="font-size: 9.5px; opacity: 0.8;"><?= date('d M Y') ?></small>
                </div>
                <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Sesi Presensi Kelas</h5>
                <p class="mb-0 text-white-50" style="font-size: 10px;">Halo <b><?= htmlspecialchars($nama_saya) ?></b>, kelola absensi siswa per kelas secara riil.</p>
            </div>

            <!-- B. HEADER DESKTOP -->
            <div class="desktop-only-view mb-3">
                <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                    <i class="fi fi-rr-calendar-check text-primary mr-2"></i>Classroom Attendance Portal
                </h2>
                <p class="text-muted font-weight-semibold small mb-0">
                    Halo, <b class="text-primary"><?php echo htmlspecialchars($nama_saya); ?></b>. Pilih & kelola sesi kelas hari ini.
                </p>
            </div>

            <?php
            $list_id_saya = array();
            $res_id = mysqli_query($conn, "SELECT id_kelas FROM kelas WHERE wali_kelas = '$id_saya' OR wali_kelas = '$nama_saya' 
                                          UNION SELECT id_kelas FROM mengajar WHERE id_guru = '$id_saya'");
            while ($r = mysqli_fetch_assoc($res_id)) {
                $list_id_saya[] = $r['id_kelas'];
            }
            ?>

            <!-- ======================================================= -->
            <!-- 📱 1. DAFTAR KELAS STYLE PPOB ANDROID                   -->
            <!-- ======================================================= -->
            <div class="mobile-only-view">

                <!-- 📊 BAGIAN 1: 6 CARD RINGKASAN SISWA AKTIF -->
                <div class="section-divider mt-0 mb-2">📊 RINGKASAN SISWA AKTIF</div>
                <div class="top-6-grid">
                    <?php
                    $card_grads = ['color-1', 'color-2', 'color-3', 'color-4', 'color-5', 'color-6'];
                    $card_icons = ['fi fi-rr-graduation-cap', 'fi fi-rr-users', 'fi fi-rr-trophy', 'fi fi-rr-laptop', 'fi fi-rr-user-tie', 'fi fi-rr-shield-check'];

                    $c_i = 0;
                    foreach ($data_pie_charts as $s6):
                        $bg_cls = $card_grads[$c_i % count($card_grads)];
                        $ic_cls = $card_icons[$c_i % count($card_icons)];
                        $is_my_wali_s6 = in_array($s6['id_kelas'], $my_wali_class_ids);
                    ?>
                        <div class="top-card-fancy <?= $bg_cls ?>">
                            <?php if ($is_my_wali_s6): ?>
                                <span class="badge-my-wali-mini"><i class="fi fi-sr-crown"></i> WALI</span>
                            <?php endif; ?>
                            <i class="<?= $ic_cls ?> wm-card-mini"></i>
                            <div class="icon-badge-mini"><i class="<?= $ic_cls ?>"></i></div>
                            <h6 class="text-truncate" style="max-width: 100%;"><?= htmlspecialchars($s6['nama_kelas']) ?></h6>
                            <div class="num-badge"><?= $s6['total_siswa'] ?> <span style="font-size: 8px; font-weight: 600;">Siswa</span></div>
                        </div>
                    <?php
                        $c_i++;
                    endforeach;
                    ?>
                </div>

                <!-- 🥧 BAGIAN 2: 6 DIAGRAM PIE KEHADIRAN -->
                <div class="section-divider mt-3 mb-2">🥧 PERSENTASE KEHADIRAN HARI INI</div>
                <div class="pie-6-grid">
                    <?php foreach ($data_pie_charts as $idx_p => $p_data): ?>
                        <div class="pie-card-item">
                            <i class="fi fi-rr-stats wm-pie-icon"></i>
                            <h6 class="text-truncate" style="max-width: 100%;"><?= htmlspecialchars($p_data['nama_kelas']) ?></h6>
                            <div class="pie-chart-wrapper">
                                <canvas id="pieChart<?= $idx_p ?>"></canvas>
                            </div>
                            <div class="persen-label"><?= $p_data['persen'] ?>% Hadir</div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- 🛍️ BAGIAN 3: IKON MEWAH BESAR (3 DI ATAS, 3 DI BAWAH) -->
                <div class="section-divider mt-3 mb-2">🏫 AKSES PRESENSI (PILIH KELAS)</div>
                <div class="ppob-grid-menu-kelas-large">
                    <?php
                    $q_all_k = mysqli_query($conn, "SELECT k.*, g.nama as nama_wali FROM kelas k LEFT JOIN guru g ON k.wali_kelas = g.id OR k.wali_kelas = g.nama ORDER BY k.nama_kelas ASC LIMIT 6");

                    $fancy_icons = ['fi fi-rr-graduation-cap', 'fi fi-rr-laptop', 'fi fi-rr-settings-sliders', 'fi fi-rr-file-edit', 'fi fi-rr-notebook', 'fi fi-rr-building'];
                    $color_grads = ['color-1', 'color-2', 'color-3', 'color-4', 'color-5', 'color-6'];

                    $k_idx = 0;
                    if ($q_all_k && mysqli_num_rows($q_all_k) > 0):
                        while ($ak = mysqli_fetch_assoc($q_all_k)):
                            $cur_icon = $fancy_icons[$k_idx % count($fancy_icons)];
                            $cur_grad = $color_grads[$k_idx % count($color_grads)];
                            $is_my_wali_item = in_array($ak['id_kelas'], $my_wali_class_ids);
                    ?>
                            <a href="presensi.php?id_kelas=<?= $ak['id_kelas'] ?>" class="ppob-kelas-item-large">
                                <?php if ($is_my_wali_item): ?>
                                    <span class="badge-my-wali-mini"><i class="fi fi-sr-crown"></i> WALI</span>
                                <?php endif; ?>
                                <div class="ppob-kelas-icon-btn-large <?= $cur_grad ?>">
                                    <i class="<?= $cur_icon ?>"></i>
                                </div>
                                <span class="ppob-kelas-label-large"><?= htmlspecialchars($ak['nama_kelas']) ?></span>
                            </a>
                    <?php
                            $k_idx++;
                        endwhile;
                    endif;
                    ?>
                </div>

            </div>

            <!-- ======================================================= -->
            <!-- 💻 2. DAFTAR KELAS BENTO DESKTOP                       -->
            <!-- ======================================================= -->
            <div class="desktop-only-view">
                <div class="row">
                    <div class="<?php echo $is_wali_kelas ? 'col-lg-8' : 'col-lg-12'; ?>">
                        <?php if ($is_wali_kelas): ?>
                            <div class="section-divider">Kelas Binaan & Mengajar Saya</div>
                        <?php endif; ?>

                        <div class="row">
                            <?php
                            if (!empty($list_id_saya)) {
                                $ids_str = implode("','", $list_id_saya);
                                $q_main = mysqli_query($conn, "SELECT k.*, g.nama as nama_wali FROM kelas k LEFT JOIN guru g ON k.wali_kelas = g.id OR k.wali_kelas = g.nama WHERE k.id_kelas IN ('$ids_str')");
                                $idx = 1;
                                while ($vk = mysqli_fetch_assoc($q_main)):
                                    $clr = "color-" . (($idx % 7) + 1);
                                    $id_curr = $vk['id_kelas'];
                                    $s_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_curr' AND LOWER(status) = 'aktif'"));
                                    $is_my_wali_card = in_array($id_curr, $my_wali_class_ids);
                            ?>
                                    <div class="<?php echo $is_wali_kelas ? 'col-md-6' : 'col-md-4'; ?> col-12">
                                        <div class="card-presensi <?php echo $clr; ?>">
                                            <i class="fi fi-rr-graduation-cap wm-icon"></i>
                                            <div class="student-badge"><?php echo $s_count['total']; ?> SISWA AKTIF</div>
                                            <div class="icon-box"><i class="fi fi-rr-shield-check"></i></div>

                                            <?php if ($is_my_wali_card): ?>
                                                <div class="badge-my-wali-card">
                                                    <i class="fi fi-sr-crown mr-1"></i> Wali Kelas Saya
                                                </div>
                                            <?php endif; ?>

                                            <div class="class-name"><?php echo htmlspecialchars($vk['nama_kelas']); ?></div>
                                            <div class="wali-pill">
                                                <i class="fi fi-rr-user-tie mr-1"></i>
                                                Wali: <?php echo isset($vk['nama_wali']) ? htmlspecialchars($vk['nama_wali']) : 'Tidak ada'; ?>
                                            </div>
                                            <a href="presensi.php?id_kelas=<?php echo $vk['id_kelas']; ?>" class="btn-action">
                                                START SESSION <i class="fi fi-rr-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                            <?php $idx++;
                                endwhile;
                            } ?>
                        </div>
                    </div>

                    <?php if ($is_wali_kelas): ?>
                        <div class="col-lg-4">
                            <div class="section-divider">Top 3 Kehadiran Siswa</div>
                            <?php
                            $q_top = mysqli_query($conn, "SELECT s.nama, k.nama_kelas, COUNT(p.id) as total_hadir FROM presensi p JOIN siswa s ON p.id_siswa = s.id JOIN kelas k ON s.id_kelas = k.id_kelas WHERE p.status = 'Hadir' AND LOWER(s.status) = 'aktif' GROUP BY p.id_siswa ORDER BY total_hadir DESC LIMIT 3");
                            $rank_style = [['bg' => 'color-2', 'icon' => 'fi fi-sr-trophy'], ['bg' => 'color-1', 'icon' => 'fi fi-rr-trophy'], ['bg' => 'color-7', 'icon' => 'fi fi-rr-award']];
                            $r_idx = 0;
                            if ($q_top && mysqli_num_rows($q_top) > 0):
                                while ($top = mysqli_fetch_assoc($q_top)):
                                    $st = $rank_style[$r_idx];
                            ?>
                                    <div class="rank-card-mewah">
                                        <div style="width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #fff;" class="<?php echo $st['bg']; ?>">
                                            <i class="<?php echo $st['icon']; ?>"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <div style="font-weight: 700; color: #0F172A; font-size: 12.5px;"><?php echo htmlspecialchars($top['nama']); ?></div>
                                            <div style="font-size: 10px; color: #64748B;"><?php echo htmlspecialchars($top['nama_kelas']); ?> • <b><?php echo $top['total_hadir']; ?> Hadir</b></div>
                                        </div>
                                    </div>
                                <?php $r_idx++;
                                endwhile;
                            else: ?>
                                <small class="text-muted d-block text-center py-2">Belum ada rekap juara presensi.</small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="section-divider">Daftar Kelas Lainnya</div>
                <div class="row">
                    <?php
                    $not_in = !empty($list_id_saya) ? "WHERE k.id_kelas NOT IN ('" . implode("','", $list_id_saya) . "')" : "";
                    $q_other = mysqli_query($conn, "SELECT k.*, g.nama as nama_wali FROM kelas k LEFT JOIN guru g ON k.wali_kelas = g.id OR k.wali_kelas = g.nama $not_in ORDER BY k.nama_kelas ASC");
                    $ody = 4;
                    while ($ok = mysqli_fetch_assoc($q_other)):
                        $clr_other = "color-" . (($ody % 7) + 1);
                        $id_curr_o = $ok['id_kelas'];
                        $s_count_other = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_curr_o' AND LOWER(status) = 'aktif'"));
                        $is_my_wali_other = in_array($id_curr_o, $my_wali_class_ids);
                    ?>
                        <div class="col-md-4 col-12">
                            <div class="card-presensi <?php echo $clr_other; ?>">
                                <i class="fi fi-rr-building wm-icon"></i>
                                <div class="student-badge"><?php echo $s_count_other['total']; ?> SISWA AKTIF</div>
                                <div class="icon-box"><i class="fi fi-rr-door-open"></i></div>

                                <?php if ($is_my_wali_other): ?>
                                    <div class="badge-my-wali-card">
                                        <i class="fi fi-sr-crown mr-1"></i> Wali Kelas Saya
                                    </div>
                                <?php endif; ?>

                                <div class="class-name"><?php echo htmlspecialchars($ok['nama_kelas']); ?></div>
                                <div class="wali-pill">
                                    <i class="fi fi-rr-user-tie mr-1"></i>
                                    Wali: <?php echo isset($ok['nama_wali']) ? htmlspecialchars($ok['nama_wali']) : 'TBA'; ?>
                                </div>
                                <a href="presensi.php?id_kelas=<?php echo $ok['id_kelas']; ?>" class="btn-action">
                                    BUKA KELAS <i class="fi fi-rr-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php $ody++;
                    endwhile; ?>
                </div>
            </div>

        <?php else: ?>
            <?php
            $d_k = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_pilih'"));
            $tgl_today = date('Y-m-d');
            $is_my_wali_session = in_array($id_kelas_pilih, $my_wali_class_ids);

            // STATISTIK SISWA KELAS
            $q_tot_live = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_kelas_pilih' AND LOWER(status) = 'aktif'"));
            $tot_siswa_live = (int)$q_tot_live['total'];

            // RINGKASAN STATUS PRESENSI HARI INI
            $q_hdr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE s.id_kelas = '$id_kelas_pilih' AND a.tanggal = '$tgl_today' AND a.status = 'Hadir' AND LOWER(s.status) = 'aktif'"));
            $q_izn = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE s.id_kelas = '$id_kelas_pilih' AND a.tanggal = '$tgl_today' AND a.status = 'Izin' AND LOWER(s.status) = 'aktif'"));
            $q_skt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE s.id_kelas = '$id_kelas_pilih' AND a.tanggal = '$tgl_today' AND a.status = 'Sakit' AND LOWER(s.status) = 'aktif'"));
            $q_alp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE s.id_kelas = '$id_kelas_pilih' AND a.tanggal = '$tgl_today' AND a.status = 'Alpa' AND LOWER(s.status) = 'aktif'"));

            $cnt_hadir = (int)$q_hdr['total'];
            $cnt_izin  = (int)$q_izn['total'];
            $cnt_sakit = (int)$q_skt['total'];
            $cnt_alpa  = (int)$q_alp['total'];

            $tot_belum_absen = max(0, $tot_siswa_live - ($cnt_hadir + $cnt_izin + $cnt_sakit + $cnt_alpa));
            $persen_live = ($tot_siswa_live > 0) ? round(($cnt_hadir / $tot_siswa_live) * 100) : 0;
            ?>

            <!-- 1. HEADER CARD BANNER KELAS LIVE ABSENSI -->
            <div class="live-header-banner">
                <i class="fi fi-rr-shield-check wm-header-icon"></i>
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <div class="session-badge"><span class="pulse-icon"></span> LIVE SESSION</div>
                            <?php if ($is_my_wali_session): ?>
                                <span class="badge-my-wali-card" style="margin-bottom: 4px;"><i class="fi fi-sr-crown mr-1"></i> WALI KELAS SAYA</span>
                            <?php endif; ?>
                        </div>
                        <h2 class="class-title-luxury"><?php echo htmlspecialchars($d_k['nama_kelas']); ?></h2>
                        <div style="font-weight: 600; color: rgba(255,255,255,0.8); font-size: 10.5px;">
                            <i class="fi fi-rr-calendar-check mr-1"></i> <?php echo date('l, d F Y'); ?>
                        </div>
                    </div>
                    <!-- TOMBOL KEMBALI KANAN HEADER (IKON SAJA) -->
                    <a href="presensi.php" class="btn-back-icon-only" title="Kembali ke Daftar Kelas">
                        <i class="fi fi-rr-angle-left"></i>
                    </a>
                </div>
            </div>

            <!-- 2. 4 CARD RINGKASAN STATUS SISWA -->
            <div class="live-status-grid">
                <div class="live-status-card-fancy card-st-hadir">
                    <i class="fi fi-sr-check-circle wm-status-mini"></i>
                    <div class="st-icon-mini"><i class="fi fi-rr-user-check"></i></div>
                    <small>HADIR</small>
                    <div class="st-val-fancy"><?= $cnt_hadir ?></div>
                </div>
                <div class="live-status-card-fancy card-st-izin">
                    <i class="fi fi-sr-document wm-status-mini"></i>
                    <div class="st-icon-mini"><i class="fi fi-rr-document-signed"></i></div>
                    <small>IZIN</small>
                    <div class="st-val-fancy"><?= $cnt_izin ?></div>
                </div>
                <div class="live-status-card-fancy card-st-sakit">
                    <i class="fi fi-sr-time-fast wm-status-mini"></i>
                    <div class="st-icon-mini"><i class="fi fi-rr-cross-circle"></i></div>
                    <small>SAKIT</small>
                    <div class="st-val-fancy"><?= $cnt_sakit ?></div>
                </div>
                <div class="live-status-card-fancy card-st-alpa">
                    <i class="fi fi-sr-cross-circle wm-status-mini"></i>
                    <div class="st-icon-mini"><i class="fi fi-rr-ban"></i></div>
                    <small>ALPA</small>
                    <div class="st-val-fancy"><?= $cnt_alpa ?></div>
                </div>
            </div>

            <!-- 3. CARD PERSENTASE KEHADIRAN KELAS -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="card border-0 shadow-sm" style="border-radius: 18px; background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%); color: white; position: relative; overflow: hidden;">
                        <i class="fi fi-rr-trophy" style="position: absolute; right: -15px; bottom: -20px; font-size: 110px; color: rgba(255, 255, 255, 0.06); transform: rotate(-15deg); pointer-events: none;"></i>

                        <div class="card-body p-3 d-flex align-items-center justify-content-between" style="position: relative; z-index: 2;">
                            <div>
                                <small class="text-white-50 font-weight-bold d-block mb-1" style="font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px;">PERSENTASE KEHADIRAN SISWA</small>
                                <h3 class="font-weight-bold mb-1 text-warning" style="font-size: 22px;"><?= $persen_live ?>% <span style="font-size: 11px; font-weight: 700; color: #10B981;">Hadir</span></h3>
                                <small class="text-light" style="font-size: 10px;">
                                    <b><?= $cnt_hadir ?></b> Hadir dari total <b><?= $tot_siswa_live ?></b> Siswa Aktif
                                </small>
                            </div>
                            <div style="width: 54px; height: 54px;">
                                <canvas id="liveClassChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. TABEL INPUT KEHADIRAN SISWA -->
            <div class="elite-card">
                <i class="fi fi-rr-users wm-background"></i>
                <form action="proses_presensi.php" method="POST">
                    <input type="hidden" name="id_kelas" value="<?php echo $id_kelas_pilih; ?>">
                    <div class="table-responsive">
                        <table class="table table-borderless align-middle mb-0">
                            <thead>
                                <tr style="border-bottom: 2px solid #F1F5F9;">
                                    <th class="pb-2" style="color:#64748B; font-weight:700; font-size: 9px; width:50px;">FOTO</th>
                                    <th class="pb-2" style="color:#64748B; font-weight:700; font-size: 9px;">DATA SISWA AKTIF</th>
                                    <th class="pb-2 text-center" style="color:#64748B; font-weight:700; font-size: 9px;">KEHADIRAN HARI INI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $locked_all = true;
                                $q_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas = '$id_kelas_pilih' AND LOWER(status) = 'aktif' ORDER BY nama ASC");
                                while ($s = mysqli_fetch_assoc($q_siswa)):
                                    $id_s = $s['id'];

                                    // CEK DATA DI DATABASE (Hasil RFID/QR)
                                    $cek_p = mysqli_query($conn, "SELECT status, jam_masuk FROM absensi_siswa WHERE nis = '" . $s['nis'] . "' AND tanggal = '$tgl_today'");
                                    $d_p = mysqli_fetch_assoc($cek_p);

                                    $sudah_ada_data = (mysqli_num_rows($cek_p) > 0);

                                    if (!$sudah_ada_data) {
                                        $locked_all = false;
                                    }

                                    // PATH FOTO SISWA
                                    $foto_siswa = !empty($s['foto']) && file_exists('../assets/img/siswa/' . $s['foto'])
                                        ? '../assets/img/siswa/' . $s['foto']
                                        : null;
                                ?>
                                    <tr class="siswa-row <?php echo $sudah_ada_data ? 'row-locked' : ''; ?>">
                                        <td class="align-middle">
                                            <?php if ($foto_siswa): ?>
                                                <img src="<?= $foto_siswa ?>" class="avatar-box-siswa" alt="<?= htmlspecialchars($s['nama']) ?>">
                                            <?php else: ?>
                                                <div class="avatar-box-fallback">
                                                    <?php echo strtoupper(substr($s['nama'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <td class="align-middle">
                                            <div style="font-weight:700; color:#0F172A; font-size:12.5px;"><?php echo htmlspecialchars($s['nama']); ?></div>
                                            <?php if ($sudah_ada_data): ?>
                                                <div class="d-flex" style="gap: 5px; margin-top: 2px;">
                                                    <span class="badge" style="border-radius:6px; font-size:8.5px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; padding: 2px 6px;">
                                                        <i class="fi fi-sr-check-circle mr-1"></i> HADIR
                                                    </span>
                                                    <span class="badge" style="border-radius:6px; font-size:8.5px; background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; padding: 2px 6px;">
                                                        <i class="fi fi-rr-clock mr-1"></i> <?php echo $d_p['jam_masuk']; ?>
                                                    </span>
                                                </div>
                                            <?php else: ?>
                                                <div style="font-size:9.5px; color:#64748B; font-weight:600;">NIS: <?php echo htmlspecialchars($s['nis']); ?></div>
                                            <?php endif; ?>
                                        </td>

                                        <td class="align-middle text-center">
                                            <div class="status-group">
                                                <?php
                                                $opts = array('Hadir' => 'label-hadir', 'Izin' => 'label-izin', 'Sakit' => 'label-sakit', 'Alpa' => 'label-alpa');
                                                foreach ($opts as $val => $class):
                                                    $checked = ($sudah_ada_data && $val == 'Hadir') ? 'checked' : (!$sudah_ada_data && $val == 'Hadir' ? 'checked' : '');
                                                ?>
                                                    <div class="status-item">
                                                        <input type="radio" id="<?php echo $val . $id_s; ?>" name="status[<?php echo $id_s; ?>]" value="<?php echo $val; ?>" <?php echo $checked; ?> <?php echo $sudah_ada_data ? 'disabled' : ''; ?>>
                                                        <label for="<?php echo $val . $id_s; ?>" class="status-label <?php echo $class; ?>">
                                                            <?php echo strtoupper($val); ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- FOOTER KONTROL SIMPAN -->
                    <div class="mt-3 p-3 flex-column flex-md-row" style="background:#F8FAFD; border-radius:14px; display:flex; align-items:center; justify-content:space-between; gap:12px; border: 1px solid #E2E8F0;">
                        <div class="d-flex align-items-center" style="gap:10px;">
                            <div style="width:34px; height:34px; background:#E2E8F0; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px; color:#64748B;"><i class="fi fi-rr-calendar-check"></i></div>
                            <div>
                                <div style="font-size:9px; font-weight:700; color:#64748B;">STATUS SESI</div>
                                <div style="font-weight:800; color:#0F172A; font-size:11.5px;"><?php echo $locked_all ? 'SESI TERKUNCI' : 'SIAP DISIMPAN'; ?></div>
                            </div>
                        </div>
                        <?php if ($locked_all): ?>
                            <div class="px-3 py-2" style="background:#E2E8F0; color:#475569; border-radius:10px; font-weight:700; width:100%; text-align:center; font-size:11px;">
                                <i class="fi fi-rr-lock mr-1"></i> DATA SUDAH TERLOCK
                            </div>
                        <?php else: ?>
                            <button type="submit" class="btn px-3 py-2 text-white font-weight-semibold" style="background: linear-gradient(135deg, #2563EB, #1D4ED8); border-radius:10px; border:none; width:100%; font-size:11.5px;">
                                SIMPAN PRESENSI <i class="fi fi-rr-arrow-right ml-1"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- F. BOTTOM NAV MOBILE WARNA WARNI (BERANDA, PRESENSI, JADWAL, PESAN, PROFIL) -->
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
            <i class="fi fi-rr-comment-alt"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SCRIPT CHART PIE PERSENTASE MOBILE & LIVE ABSENSI -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Render 6 Pie Chart Halaman Utama Mobile
            const pieData = <?= json_encode($data_pie_charts) ?>;
            pieData.forEach((p, idx) => {
                const ctx = document.getElementById('pieChart' + idx);
                if (ctx) {
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Hadir', 'Belum Hadir'],
                            datasets: [{
                                data: [p.total_hadir, p.total_tidak_hadir],
                                backgroundColor: ['#10B981', '#E2E8F0'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '70%',
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    enabled: false
                                }
                            }
                        }
                    });
                }
            });

            // Render Chart Persentase Live Absensi Kelas
            const ctxLive = document.getElementById('liveClassChart');
            if (ctxLive) {
                new Chart(ctxLive, {
                    type: 'doughnut',
                    data: {
                        labels: ['Hadir', 'Belum Hadir'],
                        datasets: [{
                            data: [<?= isset($cnt_hadir) ? $cnt_hadir : 0 ?>, <?= isset($tot_belum_absen) ? $tot_belum_absen : 0 ?>],
                            backgroundColor: ['#10B981', '#334155'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '75%',
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                enabled: false
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>