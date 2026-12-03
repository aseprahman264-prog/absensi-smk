<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL Global
$base_url = "http://localhost/absensi/";
$v = time();

/** @var mysqli $conn */
if (isset($conn)) {
    $query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
    $s = mysqli_fetch_array($query_set);
}

// Format Tanggal Indonesia untuk Topbar
$hari_map = ['Sunday' => 'Min', 'Monday' => 'Sen', 'Tuesday' => 'Sel', 'Wednesday' => 'Rab', 'Thursday' => 'Kam', 'Friday' => 'Jum', 'Saturday' => 'Sab'];
$bulan_map = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tanggal_str = $hari_map[date('l')] . ', ' . date('j') . ' ' . $bulan_map[(int)date('n')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <link rel="manifest" href="../manifest.json">
    <meta name="theme-color" content="#8B5CF6">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= isset($title) ? $title : 'Sistem Absensi' ?> | <?= isset($s['nama_sekolah']) ? htmlspecialchars($s['nama_sekolah']) : 'SMK' ?></title>

    <link rel="shortcut icon" href="data:image/x-icon;," type="image/x-icon">
    <?php if (isset($s['logo_sekolah'])): ?>
        <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/<?= $s['logo_sekolah'] ?>?v=<?= $v ?>">
    <?php endif; ?>

    <!-- CSS Framework & Material Design Icons Only -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">

    <style>
        /* IMPORT FONT POPPINS */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');

        :root {
            --bg-body: #F4F7FE;
            --sidebar-bg: #FFFFFF;
            --primary: #4318FF;
            --primary-soft: #7C83FD;
            --secondary: #A3AED0;
            --white: #FFFFFF;

            --purple-grad: linear-gradient(135deg, #7C83FD 0%, #94A3FF 100%);
            --green-grad: linear-gradient(135deg, #05CD99 0%, #00EBAC 100%);
            --orange-grad: linear-gradient(135deg, #FFB547 0%, #FFD085 100%);
            --red-grad: linear-gradient(135deg, #EE5D50 0%, #FF8C82 100%);

            --shadow-main: 0 10px 30px rgba(112, 144, 176, 0.12);
            --shadow-purple: 0 8px 20px rgba(124, 131, 253, 0.25);
            --shadow-green: 0 8px 20px rgba(5, 205, 153, 0.25);
            --shadow-orange: 0 8px 20px rgba(255, 181, 71, 0.25);
            --shadow-red: 0 8px 20px rgba(238, 93, 80, 0.25);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: var(--bg-body);
            font-family: 'Poppins', sans-serif !important;
            color: #1B2559;
            overflow-x: hidden;
        }

        /* ICON BADGE WITH GRADIENT SYSTEM */
        .icon-badge {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
            flex-shrink: 0;
        }

        .icon-badge-sm {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            font-size: 14px;
        }

        .icon-badge-lg {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            font-size: 20px;
        }

        /* GRADIENT VARIATIONS */
        .badge-grad-blue {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
            color: white !important;
        }

        .badge-grad-orange {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
            color: white !important;
        }

        .badge-grad-red {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: white !important;
        }

        .badge-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white !important;
        }

        .badge-grad-purple {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
            color: white !important;
        }

        .badge-grad-cyan {
            background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
            color: white !important;
        }

        /* WRAPPER UTAMA KANAN (DESK SEBELAH SIDEBAR) - DUA BARIS DI BAWAH SUDAH PERBAIKAN FIXED */
        .main-wrapper {
            margin-left: 240px !important;
            /* Disesuaikan persis dengan lebar sidebar 240px */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        /* PERUBAHAN RESPONSIF AUTOMATIS SAAT SIDEBAR MINI / TOGGLE DIKLIK */
        body.sidebar-collapsed .main-wrapper {
            margin-left: 70px !important;
            /* Bergeser otomatis ke 70px */
        }

        /* TOP NAVBAR SEAMLESS */
        .top-navbar {
            background: #ffffff;
            border-bottom: 1px solid #E9EDF7;
            padding: 16px 35px;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 4px 20px rgba(112, 144, 176, 0.05);
        }

        .header-icon-wrapper {
            width: 36px;
            height: 36px;
            border-radius: 10px;
        }

        .header-time-pill {
            background: #F4F7FE;
            border: 1px solid #E9EDF7;
            padding: 6px 14px;
            border-radius: 12px;
        }

        .badge-wib {
            background: #7C83FD;
            color: #ffffff;
            font-size: 9px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 5px;
        }

        .divider-dot {
            color: #A3AED0;
            font-size: 14px;
        }

        /* AREA CONTENT */
        .main-content {
            padding: 30px 35px;
            flex: 1;
        }

        /* DASHBOARD CARDS & BENTO STYLING */
        .dashboard-wrapper {
            background: #ffffff;
            border-radius: 20px;
            padding: 24px;
            box-shadow: var(--shadow-main);
        }

        .card-solid-green {
            background: #05CD99;
            color: #ffffff;
            border-radius: 18px;
            padding: 18px;
            box-shadow: var(--shadow-green);
        }

        .card-solid-orange {
            background: #FFB547;
            color: #ffffff;
            border-radius: 18px;
            padding: 18px;
            box-shadow: var(--shadow-orange);
        }

        .card-solid-red {
            background: #EE5D50;
            color: #ffffff;
            border-radius: 18px;
            padding: 18px;
            box-shadow: var(--shadow-red);
        }

        .card-soft-stat {
            border-radius: 18px;
            padding: 16px;
            border: 1px solid #F4F7FE;
        }

        .card-soft-blue {
            background: #F4F7FE;
        }

        .card-soft-purple {
            background: #FAF5FF;
        }

        .card-soft-amber {
            background: #FFFBEB;
        }

        .card-folder {
            border-radius: 18px;
            padding: 18px;
            border: 1px solid #F1F5F9;
        }

        .card-folder-purple {
            background: #FAF5FF;
        }

        .card-folder-mint {
            background: #F0FDF4;
        }

        .card-folder-pink {
            background: #FFF1F2;
        }

        .card-persen-guru {
            background: linear-gradient(135deg, #05CD99 0%, #00EBAC 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 22px;
            box-shadow: var(--shadow-green);
        }

        .progress-guru-bg {
            background: rgba(255, 255, 255, 0.3);
            height: 8px;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-guru-bar {
            background: #ffffff;
            height: 100%;
            border-radius: 10px;
        }

        @media (max-width: 991.98px) {
            .main-wrapper {
                margin-left: 0 !important;
            }
        }
    </style>
</head>

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('../service-worker.js')
                .then(reg => console.log('PWA Aktif Berhasil didaftarkan!', reg))
                .catch(err => console.log('PWA Gagal didaftarkan:', err));
        });
    }
</script>

<body>

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper">

        <!-- TOPBAR SEAMLESS -->
        <header class="top-navbar d-flex justify-content-between align-items-center">
            <!-- BRAND SEKOLAH -->
            <div class="d-flex align-items-center">
                <div class="icon-badge badge-grad-blue mr-2">
                    <i class="mdi mdi-school"></i>
                </div>
                <h6 class="font-weight-bold m-0" style="font-size: 14px; color: #1B2559;">
                    <?= isset($s['nama_sekolah']) ? htmlspecialchars($s['nama_sekolah']) : 'SMK Putra Kabandungan' ?>
                </h6>
            </div>

            <!-- JAM & TANGGAL REALTIME -->
            <div class="header-time-pill d-flex align-items-center">
                <div class="d-flex align-items-center mr-2">
                    <i class="mdi mdi-clock-outline text-primary mr-1" style="font-size: 16px;"></i>
                    <span id="live-clock" class="font-weight-bold" style="font-size: 13px; color: #1B2559; font-variant-numeric: tabular-nums;"><?= date('H:i:s') ?></span>
                    <span class="badge-wib ml-2">WIB</span>
                </div>
                <span class="divider-dot mx-2">&bull;</span>
                <div class="d-flex align-items-center" style="font-size: 12px; color: #A3AED0;">
                    <i class="mdi mdi-calendar-month-outline mr-1" style="font-size: 15px;"></i>
                    <span class="font-weight-semibold"><?= $tanggal_str ?></span>
                </div>
            </div>
        </header>