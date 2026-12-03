<?php
session_start();
require_once '../includes/config.php';

// Proteksi Halaman
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);

// 1. Ambil Data Siswa berdasarkan Session ID
$id_user_session = $_SESSION['id_user'];
$q_siswa = mysqli_query($conn, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id = '$id_user_session'");
$d_siswa = mysqli_fetch_assoc($q_siswa);

$nis_siswa  = isset($d_siswa['nis']) ? $d_siswa['nis'] : '-';
$nama_siswa = isset($d_siswa['nama']) ? $d_siswa['nama'] : 'Siswa';
$nama_kelas = isset($d_siswa['nama_kelas']) ? $d_siswa['nama_kelas'] : '-';

// Hitung pesan unread untuk badge bottom nav
$q_unread_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan 
                                     WHERE id_penerima = '$id_user_session' 
                                       AND role_penerima = 'siswa' 
                                       AND status_pesan = 'unread'");
$row_unread_msg   = $q_unread_msg ? mysqli_fetch_assoc($q_unread_msg) : ['total' => 0];
$total_pesan_baru = (int)($row_unread_msg['total'] ?? 0);

// Array Nama Hari Bahasa Indonesia
$map_hari = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
];

// 2. Hitung Statistik Lengkap dari tabel 'absensi_siswa' berdasarkan NIS
$q_stats = mysqli_query($conn, "SELECT 
    COUNT(CASE WHEN status IN ('Hadir', 'H') THEN 1 END) as total_hadir,
    COUNT(CASE WHEN status IN ('Izin', 'I') THEN 1 END) as total_izin,
    COUNT(CASE WHEN status IN ('Sakit', 'S') THEN 1 END) as total_sakit,
    COUNT(CASE WHEN status IN ('Alpa', 'Alpha', 'A') THEN 1 END) as total_alpa
    FROM absensi_siswa WHERE nis = '$nis_siswa'");
$stats = mysqli_fetch_assoc($q_stats);

$tot_h = (int)($stats['total_hadir'] ?? 0);
$tot_i = (int)($stats['total_izin'] ?? 0);
$tot_s = (int)($stats['total_sakit'] ?? 0);
$tot_a = (int)($stats['total_alpa'] ?? 0);

$tot_semua    = $tot_h + $tot_i + $tot_s + $tot_a;
$persen_hadir = ($tot_semua > 0) ? round(($tot_h / $tot_semua) * 100) : 0;

// 3. Ambil Data Log dari tabel 'absensi_siswa' (Limit 30 hari terakhir)
$query_absensi = mysqli_query($conn, "SELECT * FROM absensi_siswa 
    WHERE nis = '$nis_siswa' 
    ORDER BY tanggal DESC LIMIT 30");

include '../includes/sidebar_siswa.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Kehadiran Saya | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #3B82F6;
            --bg-body: #F4F7FE;
        }

        body,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        p,
        span,
        a,
        div,
        button,
        input,
        small {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-body);
            color: #1B2559;
            margin: 0;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        i[class^="fi-"],
        i[class*=" fi-"] {
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        /* HEADER BANNER PAKAI FOTO LOKAL */
        .header-photo-banner {
            background-color: #1E293B;
            background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.72) 0%, rgba(15, 23, 42, 0.42) 100%), url('../assets/img/atribut/header-kehadiran.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            border-radius: 24px;
            padding: 26px 24px;
            color: white;
            margin-bottom: 22px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
            position: relative;
            overflow: hidden;
        }

        .btn-glass-header {
            height: 38px;
            padding: 0 14px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.28);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-glass-header:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .btn-back-icon-only {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            color: white !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            border: 1px solid rgba(255, 255, 255, 0.28);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* 4 CARD RINGKASAN STATISTIK MEWAH */
        .stat-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 22px;
        }

        .card-stat-lux {
            border-radius: 20px;
            padding: 16px 14px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.2);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 100px;
        }

        .card-stat-lux .wm-card-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 70px;
            color: rgba(255, 255, 255, 0.18);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .card-stat-lux .stat-badge-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            margin-bottom: 6px;
        }

        .card-stat-lux small {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.9;
        }

        .card-stat-lux h4 {
            font-size: 22px;
            font-weight: 900;
            margin: 0;
            line-height: 1;
        }

        .grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .grad-amber {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .grad-blue {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        }

        .grad-rose {
            background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%);
        }

        .btn-print-lux {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: white !important;
            border: none;
            border-radius: 14px;
            padding: 10px 18px;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-print-lux:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(37, 99, 235, 0.4);
            color: white !important;
        }

        /* ITEM LOG PRESENSI BERWARNA-WARNI WITH WATERMARK */
        .absen-item-card {
            border-radius: 20px;
            padding: 18px;
            margin-bottom: 14px;
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.03);
        }

        .absen-item-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.08);
        }

        .absen-item-card .wm-item-icon {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 95px;
            pointer-events: none;
            transform: rotate(-12deg);
        }

        .card-log-hadir {
            background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
            border: 1px solid #A7F3D0;
            color: #065F46;
        }

        .card-log-hadir .wm-item-icon {
            color: rgba(16, 185, 129, 0.15);
        }

        .card-log-izin {
            background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
            border: 1px solid #FDE68A;
            color: #92400E;
        }

        .card-log-izin .wm-item-icon {
            color: rgba(245, 158, 11, 0.18);
        }

        .card-log-sakit {
            background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
            border: 1px solid #BFDBFE;
            color: #1E40AF;
        }

        .card-log-sakit .wm-item-icon {
            color: rgba(37, 99, 235, 0.15);
        }

        .card-log-alpa {
            background: linear-gradient(135deg, #FFF1F2 0%, #FFE4E6 100%);
            border: 1px solid #FECDD3;
            color: #9F1239;
        }

        .card-log-alpa .wm-item-icon {
            color: rgba(244, 63, 94, 0.15);
        }

        .badge-status-mewah {
            font-size: 10px;
            font-weight: 800;
            padding: 6px 14px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .badge-status-mewah.st-hadir {
            background: #10B981;
            color: white;
        }

        .badge-status-mewah.st-izin {
            background: #F59E0B;
            color: white;
        }

        .badge-status-mewah.st-sakit {
            background: #3B82F6;
            color: white;
        }

        .badge-status-mewah.st-alpa {
            background: #F43F5E;
            color: white;
        }

        .time-badge-box {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 12px;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* BADGE NOTIFIKASI PESAN */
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

        @media (max-width: 992px) {
            body {
                padding-bottom: 80px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 15px !important;
            }

            .stat-grid-4 {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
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
                font-size: 10px;
                font-weight: 600;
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
        }

        @media (min-width: 993px) {
            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- HEADER BANNER FOTO LOKAL (MOBILE & DESKTOP) -->
        <div class="header-photo-banner">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="badge px-2.5 py-1 font-weight-bold d-inline-flex align-items-center" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); color: #fff; font-size: 9.5px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.25); gap: 5px;">
                    <i class="fi fi-rr-calendar-check"></i> PORTAL KEHADIRAN SISWA
                </span>

                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button onclick="window.print()" class="btn-glass-header d-none d-lg-inline-flex">
                        <i class="fi fi-rr-print"></i>
                        <span>Cetak Laporan</span>
                    </button>

                    <a href="dashboard.php" class="btn-back-icon-only" title="Kembali ke Beranda">
                        <i class="fi fi-rr-arrow-left"></i>
                    </a>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-end justify-content-between" style="gap: 10px;">
                <div>
                    <h4 class="font-weight-bold mb-1 text-white" style="font-size: 21px;">
                        Riwayat Presensi & Kehadiran
                    </h4>
                    <p class="mb-2 text-white d-flex align-items-center flex-wrap" style="font-size: 11.5px; opacity: 0.9; gap: 5px;">
                        <i class="fi fi-rr-user"></i> <b><?= htmlspecialchars($nama_siswa) ?></b> &bull; NIS: <?= htmlspecialchars($nis_siswa) ?> &bull; Kelas <?= htmlspecialchars($nama_kelas) ?>
                    </p>
                    <div class="d-inline-flex align-items-center text-white px-3 py-1" style="background: #10B981; border-radius: 10px; font-size: 11.5px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35); gap: 6px;">
                        <i class="fi fi-rr-chart-pie-alt"></i>
                        <span>Tingkat Kehadiran: <b><?= $persen_hadir ?>% Hadir</b></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 CARD STATISTIK DENGAN WATERMARK FLATICON -->
        <div class="stat-grid-4">
            <div class="card-stat-lux grad-green">
                <i class="fi fi-rr-user-check wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-check-circle"></i></div>
                <div>
                    <small>TOTAL HADIR</small>
                    <h4><?= $tot_h ?> <span style="font-size: 11px; font-weight: 600;">Hari</span></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-amber">
                <i class="fi fi-rr-envelope-open-text wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-document-signed"></i></div>
                <div>
                    <small>TOTAL IZIN</small>
                    <h4><?= $tot_i ?> <span style="font-size: 11px; font-weight: 600;">Hari</span></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-blue">
                <i class="fi fi-rr-stethoscope wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-doctor"></i></div>
                <div>
                    <small>TOTAL SAKIT</small>
                    <h4><?= $tot_s ?> <span style="font-size: 11px; font-weight: 600;">Hari</span></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-rose">
                <i class="fi fi-rr-user-slash wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-exclamation"></i></div>
                <div>
                    <small>ALPA / TANPA KET</small>
                    <h4><?= $tot_a ?> <span style="font-size: 11px; font-weight: 600;">Hari</span></h4>
                </div>
            </div>
        </div>

        <!-- DAFTAR LOG PRESENSI PERIODE -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="font-weight-bold text-dark d-inline-flex align-items-center" style="font-size: 12px; letter-spacing: 0.5px; text-transform: uppercase; gap: 6px;">
                <i class="fi fi-rr-list-check text-primary"></i> LOG RIWAYAT ABSENSI (30 HARI TERAKHIR)
            </span>
            <button onclick="window.print()" class="btn-print-lux d-lg-none" style="padding: 6px 12px; font-size: 10px;">
                <i class="fi fi-rr-print"></i> Cetak
            </button>
        </div>

        <?php if ($query_absensi && mysqli_num_rows($query_absensi) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($query_absensi)):
                $st_raw   = strtoupper(trim($row['status']));
                $j_masuk  = !empty($row['jam_masuk']) ? date('H:i', strtotime($row['jam_masuk'])) : '--:--';
                $j_pulang = !empty($row['jam_pulang']) ? date('H:i', strtotime($row['jam_pulang'])) : '--:--';

                if (in_array($st_raw, ['H', 'HADIR'])) {
                    $card_class  = 'card-log-hadir';
                    $wm_icon     = 'fi fi-rr-check-circle';
                    $badge_class = 'st-hadir';
                    $badge_text  = '<i class="fi fi-rr-check"></i> HADIR';
                } elseif (in_array($st_raw, ['I', 'IZIN'])) {
                    $card_class  = 'card-log-izin';
                    $wm_icon     = 'fi fi-rr-document-signed';
                    $badge_class = 'st-izin';
                    $badge_text  = '<i class="fi fi-rr-edit"></i> IZIN';
                } elseif (in_array($st_raw, ['S', 'SAKIT'])) {
                    $card_class  = 'card-log-sakit';
                    $wm_icon     = 'fi fi-rr-stethoscope';
                    $badge_class = 'st-sakit';
                    $badge_text  = '<i class="fi fi-rr-first-aid-kit"></i> SAKIT';
                } else {
                    $card_class  = 'card-log-alpa';
                    $wm_icon     = 'fi fi-rr-user-slash';
                    $badge_class = 'st-alpa';
                    $badge_text  = '<i class="fi fi-rr-cross-circle"></i> ALPA';
                }

                $hari_eng = date('l', strtotime($row['tanggal']));
                $hari_id  = $map_hari[$hari_eng] ?? $hari_eng;
                $tgl_indo = date('d M Y', strtotime($row['tanggal']));
            ?>
                <div class="absen-item-card <?= $card_class ?>">
                    <i class="<?= $wm_icon ?> wm-item-icon"></i>

                    <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                        <div>
                            <div class="font-weight-bold d-inline-flex align-items-center" style="font-size: 14px; line-height: 1.2; gap: 6px;">
                                <i class="fi fi-rr-calendar opacity-75"></i> <?= $hari_id ?>, <?= $tgl_indo ?>
                            </div>
                        </div>
                        <div>
                            <span class="badge-status-mewah <?= $badge_class ?>"><?= $badge_text ?></span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between pt-2 border-top position-relative" style="gap: 8px; border-color: rgba(0,0,0,0.06) !important; z-index: 2;">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <div class="time-badge-box">
                                <i class="fi fi-rr-enter text-success"></i>
                                Masuk: <b><?= $j_masuk ?></b>
                            </div>
                            <div class="time-badge-box">
                                <i class="fi fi-rr-exit text-danger"></i>
                                Pulang: <b><?= $j_pulang ?></b>
                            </div>
                        </div>

                        <small class="font-weight-bold opacity-75 d-inline-flex align-items-center" style="font-size: 10px; gap: 4px;">
                            <i class="fi fi-rr-info"></i> Ket: <?= htmlspecialchars($row['keterangan'] ?: '-') ?>
                        </small>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="bg-white p-4 text-center rounded-20 border text-muted small font-weight-bold shadow-sm">
                <i class="fi fi-rr-folder-open d-block mb-2 text-primary" style="font-size: 32px;"></i>
                Belum ada data presensi yang tercatat.
            </div>
        <?php endif; ?>

    </div>

    <!-- BOTTOM NAVIGATION BAR MOBILE SISWA -->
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
        function cekPesanMasuk() {
            fetch('chat.php?ajax_unread=1')
                .then(res => res.json())
                .then(data => {
                    const jml = parseInt(data.unread) || 0;
                    const el = document.getElementById('badgeNavPesan');
                    if (!el) return;
                    if (jml > 0) {
                        el.innerText = jml > 99 ? '99+' : jml;
                        el.style.display = 'inline-flex';
                    } else {
                        el.style.display = 'none';
                    }
                })
                .catch(() => {});
        }
        setInterval(cekPesanMasuk, 5000);
    </script>
</body>

</html>