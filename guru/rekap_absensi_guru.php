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

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// Ambil Data NIP Guru
$q_guru = mysqli_query($conn, "SELECT id, nama, nip, foto FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$d_guru = mysqli_fetch_assoc($q_guru);
$nip_guru  = $d_guru['nip'] ?? '';
$nama_guru = $d_guru['nama'] ?? 'Guru';

// Filter Bulan dan Tahun (Default: Bulan & Tahun Berjalan)
$selected_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$selected_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Array Nama Bulan Bahasa Indonesia
$nama_bulan_arr = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

// --- HITUNG RINGKASAN STATISTIK BULAN INI ---
// 1. Total Hadir Tepat Waktu (< 07:15)
$q_tepat = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_guru WHERE nip = '$nip_guru' AND (status = 'Hadir' OR jam_masuk IS NOT NULL) AND jam_masuk <= '07:15:00' AND MONTH(tanggal) = '$selected_bulan' AND YEAR(tanggal) = '$selected_tahun'");
$tot_tepat = (int)(mysqli_fetch_assoc($q_tepat)['total'] ?? 0);

// 2. Total Terlambat (> 07:15)
$q_terlambat = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_guru WHERE nip = '$nip_guru' AND (status = 'Hadir' OR jam_masuk IS NOT NULL) AND jam_masuk > '07:15:00' AND MONTH(tanggal) = '$selected_bulan' AND YEAR(tanggal) = '$selected_tahun'");
$tot_terlambat = (int)(mysqli_fetch_assoc($q_terlambat)['total'] ?? 0);

$tot_hadir = $tot_tepat + $tot_terlambat;

// 3. Total Izin / Sakit
$q_i = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_guru WHERE nip = '$nip_guru' AND (status = 'Izin' OR status = 'Sakit') AND MONTH(tanggal) = '$selected_bulan' AND YEAR(tanggal) = '$selected_tahun'");
$tot_izin = (int)(mysqli_fetch_assoc($q_i)['total'] ?? 0);

// 4. Total Alpa / Tanpa Keterangan
$q_a = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi_guru WHERE nip = '$nip_guru' AND status = 'Alpa' AND MONTH(tanggal) = '$selected_bulan' AND YEAR(tanggal) = '$selected_tahun'");
$tot_alpa = (int)(mysqli_fetch_assoc($q_a)['total'] ?? 0);

// --- HITUNG HARI KERJA EFEKTIF (SENIN - JUMAT) SAMPAI HARI INI ---
$tgl_batas = ($selected_bulan == date('m') && $selected_tahun == date('Y')) ? (int)date('j') : (int)date('t', strtotime("$selected_tahun-$selected_bulan-01"));
$hari_kerja_efektif = 0;

for ($d = 1; $d <= $tgl_batas; $d++) {
    $time_st = strtotime("$selected_tahun-$selected_bulan-" . sprintf("%02d", $d));
    $day_w = date('N', $time_st); // 1 = Senin, 5 = Jumat
    if ($day_w <= 5) {
        $hari_kerja_efektif++;
    }
}

// Persentase Riil Kehadiran
$persen_hadir = ($hari_kerja_efektif > 0) ? round(($tot_hadir / $hari_kerja_efektif) * 100) : 0;
$persen_hadir = min(100, $persen_hadir);

// --- AMBIL RIWAYAT DETAIL PRESENSI ---
$q_riwayat = mysqli_query($conn, "SELECT * FROM absensi_guru WHERE nip = '$nip_guru' AND MONTH(tanggal) = '$selected_bulan' AND YEAR(tanggal) = '$selected_tahun' ORDER BY tanggal DESC");

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Saya | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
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

        /* 📊 CARD STATISTIK GRADASI COLORFUL MEWAH */
        .stat-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 16px;
        }

        .card-stat-lux {
            border-radius: 16px;
            padding: 14px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 95px;
            transition: all 0.25s ease;
        }

        .card-stat-lux:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .card-stat-lux .wm-card-icon {
            position: absolute;
            right: -10px;
            bottom: -12px;
            font-size: 65px;
            color: rgba(255, 255, 255, 0.15);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .card-stat-lux .stat-badge-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            margin-bottom: 4px;
            color: white;
        }

        .card-stat-lux small {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.9;
        }

        .card-stat-lux h4 {
            font-size: 20px;
            font-weight: 800;
            margin: 0;
            line-height: 1;
        }

        .grad-blue {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .grad-amber {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .grad-rose {
            background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%);
        }

        /* 🎛️ FILTER FORM CARD MEWAH */
        .filter-card {
            background: white;
            border-radius: 18px;
            padding: 16px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            margin-bottom: 16px;
        }

        /* 🎨 TOMBOL CETAK MEWAH */
        .btn-print-lux {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: white !important;
            border: none;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 11.5px;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print-lux:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.3);
            color: white !important;
        }

        /* 📋 ITEM LIST LOG PRESENSI PERIODE */
        .absen-item-card {
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 10px;
            position: relative;
            overflow: hidden;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        }

        .absen-item-card:hover {
            transform: translateY(-2px);
        }

        .absen-item-card .wm-item-icon {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 80px;
            pointer-events: none;
            transform: rotate(-12deg);
        }

        .card-log-tepat {
            background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
            border: 1px solid #A7F3D0;
            color: #065F46;
        }

        .card-log-tepat .wm-item-icon {
            color: rgba(16, 185, 129, 0.15);
        }

        .card-log-terlambat {
            background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
            border: 1px solid #FDE68A;
            color: #92400E;
        }

        .card-log-terlambat .wm-item-icon {
            color: rgba(245, 158, 11, 0.18);
        }

        .card-log-izin {
            background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
            border: 1px solid #BFDBFE;
            color: #1E40AF;
        }

        .card-log-izin .wm-item-icon {
            color: rgba(37, 99, 235, 0.15);
        }

        .card-log-alpa {
            background: linear-gradient(135deg, #FFF1F2 0%, #FFE4E6 100%);
            border: 1px solid #FECDD3;
            color: #9F1239;
        }

        .card-log-alpa .wm-item-icon {
            color: rgba(239, 68, 68, 0.15);
        }

        .badge-status-mewah {
            font-size: 9.5px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-status-mewah.st-tepat {
            background: #10B981;
            color: white;
        }

        .badge-status-mewah.st-terlambat {
            background: #F59E0B;
            color: white;
        }

        .badge-status-mewah.st-izin {
            background: #2563EB;
            color: white;
        }

        .badge-status-mewah.st-alpa {
            background: #EF4444;
            color: white;
        }

        .time-badge-box {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            padding: 4px 10px;
            font-size: 10.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* 📱 MOBILE VIEW STYLING */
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

        .mobile-header-ppob .wm-bg {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 85px;
            opacity: 0.15;
            color: #fff;
            transform: rotate(-12deg);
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
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:active {
            transform: scale(0.92);
            background: rgba(255, 255, 255, 0.35);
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

            .stat-grid-4 {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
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

        <!-- 📱 MOBILE BANNER HEADER MEWAH -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-id-badge wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-fingerprint mr-1"></i> PORTAL PRESENSI GURU
                </span>
                <a href="dashboard.php" class="btn-back-icon-only">
                    <i class="fi fi-rr-angle-left"></i>
                </a>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Absensi Saya</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">
                <i class="fi fi-sr-check-circle mr-1 text-success"></i> <b><?= htmlspecialchars($nama_guru) ?></b> (NIP: <?= htmlspecialchars($nip_guru) ?>)
            </p>
        </div>

        <!-- 💻 DESKTOP HEADER -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <a href="dashboard.php" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:12px; background:white; box-shadow:0 2px 8px rgba(0,0,0,0.02);" title="Kembali">
                        <i class="fi fi-rr-angle-left text-primary"></i>
                    </a>
                    <div>
                        <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                            <i class="fi fi-rr-id-badge text-primary mr-2"></i>Rekap Absensi Pribadi Guru
                        </h2>
                        <p class="text-muted font-weight-semibold small mb-0">Pantau riwayat kehadiran, ketepatan jam masuk, dan log presensi harian Anda.</p>
                    </div>
                </div>
                <!-- TOMBOL CETAK DESKTOP -->
                <a href="cetak_rekap_guru.php?bulan=<?= $selected_bulan ?>&tahun=<?= $selected_tahun ?>" target="_blank" class="btn-print-lux">
                    <i class="fi fi-rr-file-pdf"></i> Export PDF / Cetak
                </a>
            </div>
        </div>

        <!-- 📊 4 CARD RINGKASAN STATISTIK -->
        <div class="stat-grid-4">
            <div class="card-stat-lux grad-blue">
                <i class="fi fi-rr-chart-histogram wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-stats"></i></div>
                <div>
                    <small>PERSENTASE HADIR</small>
                    <h4><?= $persen_hadir ?>%</h4>
                </div>
            </div>

            <div class="card-stat-lux grad-green">
                <i class="fi fi-sr-check-circle wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-calendar-check"></i></div>
                <div>
                    <small>HADIR TEPAT WAKTU</small>
                    <h4><?= $tot_tepat ?> <span style="font-size: 10px; font-weight: 600;">Hari</span></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-amber">
                <i class="fi fi-rr-clock wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-time-fast"></i></div>
                <div>
                    <small>HADIR TERLAMBAT</small>
                    <h4><?= $tot_terlambat ?> <span style="font-size: 10px; font-weight: 600;">Hari</span></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-rose">
                <i class="fi fi-sr-cross-circle wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-user-xmark"></i></div>
                <div>
                    <small>ALPA / TANPA KET</small>
                    <h4><?= $tot_alpa ?> <span style="font-size: 10px; font-weight: 600;">Hari</span></h4>
                </div>
            </div>
        </div>

        <!-- 🎛️ FILTER BULAN & TAHUN -->
        <div class="filter-card">
            <form method="GET" action="" class="row align-items-center">
                <div class="col-6 col-md-5 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1 d-none d-md-block">Pilih Bulan:</label>
                    <select name="bulan" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px; background:#F8FAFC; border:1px solid #E2E8F0; height:42px;">
                        <?php foreach ($nama_bulan_arr as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($selected_bulan == $k) ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1 d-none d-md-block">Pilih Tahun:</label>
                    <select name="tahun" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px; background:#F8FAFC; border:1px solid #E2E8F0; height:42px;">
                        <?php
                        $thn_now = date('Y');
                        for ($t = $thn_now; $t >= $thn_now - 2; $t--): ?>
                            <option value="<?= $t ?>" <?= ($selected_tahun == $t) ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="small font-weight-bold text-muted mb-1 d-none d-md-block">&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block font-weight-bold shadow-sm" style="border-radius: 10px; font-size: 11.5px; height:42px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none;">
                        <i class="fi fi-rr-filter mr-1"></i> Terapkan Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- 📋 DAFTAR RIWAYAT PRESENSI PERIODE -->
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="font-weight-bold text-dark" style="font-size: 11px; letter-spacing: 0.5px; text-transform: uppercase;">
                <i class="fi fi-rr-list-check text-primary mr-1"></i> LOG PRESENSI PERIODE <?= strtoupper($nama_bulan_arr[$selected_bulan]) ?> <?= $selected_tahun ?>
            </span>
            <!-- TOMBOL CETAK MOBILE -->
            <a href="cetak_rekap_guru.php?bulan=<?= $selected_bulan ?>&tahun=<?= $selected_tahun ?>" target="_blank" class="btn-print-lux mobile-only-view" style="padding: 4px 10px; font-size: 9.5px;">
                <i class="fi fi-rr-file-pdf"></i> Export PDF
            </a>
        </div>

        <?php if ($q_riwayat && mysqli_num_rows($q_riwayat) > 0): ?>
            <?php while ($r = mysqli_fetch_assoc($q_riwayat)):
                $st = strtolower($r['status'] ?? 'hadir');
                $j_masuk  = !empty($r['jam_masuk']) ? date('H:i', strtotime($r['jam_masuk'])) : '--:--';
                $j_pulang = !empty($r['jam_pulang']) ? date('H:i', strtotime($r['jam_pulang'])) : '--:--';

                // DYNAMIC CARD COLOR, WATERMARK & BADGE STATUS
                if ($st == 'izin' || $st == 'sakit') {
                    $card_class = 'card-log-izin';
                    $wm_icon    = 'fi fi-rr-document';
                    $badge_class = 'st-izin';
                    $badge_text  = '<i class="fi fi-rr-envelope-open"></i> ' . ucfirst($st);
                } elseif ($st == 'alpa') {
                    $card_class = 'card-log-alpa';
                    $wm_icon    = 'fi fi-sr-cross-circle';
                    $badge_class = 'st-alpa';
                    $badge_text  = '<i class="fi fi-sr-cross-circle"></i> Alpa';
                } else {
                    // Cek Terlambat vs Tepat Waktu (Batas Jam 07:15)
                    if (!empty($r['jam_masuk']) && strtotime($r['jam_masuk']) > strtotime('07:15:00')) {
                        $card_class = 'card-log-terlambat';
                        $wm_icon    = 'fi fi-rr-clock';
                        $badge_class = 'st-terlambat';
                        $badge_text  = '<i class="fi fi-rr-time-fast"></i> Hadir Terlambat';
                    } else {
                        $card_class = 'card-log-tepat';
                        $wm_icon    = 'fi fi-sr-check-circle';
                        $badge_class = 'st-tepat';
                        $badge_text  = '<i class="fi fi-sr-check-circle"></i> Hadir Tepat Waktu';
                    }
                }

                $tgl_indo = date('d F Y', strtotime($r['tanggal']));
                $hari_nama = date('l', strtotime($r['tanggal']));
                $map_hari = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
                $hari_indo = $map_hari[$hari_nama] ?? '';
            ?>
                <!-- CARD BERWARNA DENGAN WATERMARK DYNAMIC -->
                <div class="absen-item-card <?= $card_class ?>">
                    <i class="<?= $wm_icon ?> wm-item-icon"></i>

                    <div class="d-flex align-items-center justify-content-between mb-2 position-relative" style="z-index: 2;">
                        <div>
                            <div class="font-weight-bold" style="font-size: 13px; line-height: 1.2;">
                                <i class="fi fi-rr-calendar mr-1 opacity-75"></i> <?= $hari_indo ?>, <?= $tgl_indo ?>
                            </div>
                        </div>
                        <div>
                            <span class="badge-status-mewah <?= $badge_class ?>"><?= $badge_text ?></span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between pt-2 border-top position-relative" style="gap: 6px; border-color: rgba(0,0,0,0.06) !important; z-index: 2;">
                        <div class="d-flex align-items-center" style="gap: 6px;">
                            <div class="time-badge-box">
                                <i class="fi fi-rr-sign-in-alt text-success"></i>
                                Masuk: <b><?= $j_masuk ?></b>
                            </div>
                            <div class="time-badge-box">
                                <i class="fi fi-rr-sign-out-alt text-danger"></i>
                                Pulang: <b><?= $j_pulang ?></b>
                            </div>
                        </div>

                        <small class="font-weight-semibold opacity-75" style="font-size: 9px;">
                            <i class="fi fi-rr-fingerprint mr-1"></i> Device Smart Attendance
                        </small>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="bg-white p-4 text-center rounded-lg border text-muted small font-weight-semibold shadow-sm">
                <i class="fi fi-rr-folder-open d-block mb-2 text-primary" style="font-size: 32px; opacity:0.3;"></i>
                Belum ada data presensi yang tercatat pada periode <?= $nama_bulan_arr[$selected_bulan] ?> <?= $selected_tahun ?>.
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
</body>

</html>