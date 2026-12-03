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
$id_user = $_SESSION['id_user']; // Mengambil ID dari session login

// Ambil data guru yang sedang login
$q_me = mysqli_query($conn, "SELECT id, nip, nama FROM guru WHERE id = '$id_user' OR TRIM(nip) = TRIM('$id_user')");
$d_me = mysqli_fetch_assoc($q_me);

$nama_saya = $d_me['nama'] ?? 'Guru';
$id_saya   = $d_me['id'] ?? $id_user;
$nip_saya  = $d_me['nip'] ?? '';

// Map nama hari bahasa Indonesia
date_default_timezone_set('Asia/Jakarta');
$hari_indo = [
    'Sunday'    => 'Minggu',
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu'
];
$hari_ini = $hari_indo[date('l')];

// Parameter GET
$mode        = isset($_GET['mode']) ? $_GET['mode'] : 'semua';
$hari_pilih  = isset($_GET['hari']) ? mysqli_real_escape_string($conn, $_GET['hari']) : $hari_ini;
$kelas_pilih = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : 'semua';

if (!in_array($hari_pilih, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'])) {
    $hari_pilih = 'Senin';
}

// WHERE CLAUSE DENGAN RELASI HARI
$where_clause = "WHERE LOWER(TRIM(j.hari)) = LOWER(TRIM('$hari_pilih'))";

// Jika pilih mode "Jadwal Mengajar Saya", hanya tampilkan pelajaran milik guru yang login (bukan istirahat)
if ($mode === 'saya') {
    $where_clause .= " AND COALESCE(j.jenis, 'pelajaran') = 'pelajaran' AND (m.id_guru = '$id_saya' OR (TRIM(m.id_guru) = TRIM('$nip_saya') AND '$nip_saya' != ''))";
} else {
    if ($kelas_pilih !== 'semua') {
        $where_clause .= " AND j.id_kelas = '$kelas_pilih'";
    }
}

// QUERY UTAMA JADWAL (MENDUKUNG PELAJARAN & ISTIRAHAT INPUTAN ADMIN)
$sql_jadwal = "
    SELECT j.*, 
           COALESCE(m.nama_mapel, 'Mapel Tidak Ditemukan') as nama_mapel, 
           COALESCE(k.nama_kelas, 'Kelas Tidak Ditemukan') as nama_kelas, 
           COALESCE(g.nama, 'Belum Ada Guru') as nama_guru 
    FROM jadwal j
    LEFT JOIN mapel m ON j.id_mapel = m.id
    LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
    LEFT JOIN guru g ON (m.id_guru = g.id OR TRIM(m.id_guru) = TRIM(g.nip))
    $where_clause
    GROUP BY j.id_jadwal
    ORDER BY j.jam_mulai ASC
";

$q_jadwal = mysqli_query($conn, $sql_jadwal);

// Simpan data jadwal ke array untuk kalkulasi statistik dan iterasi tampilan
$jadwal_list = [];
$stat_berlangsung = 0;
$stat_akan_datang = 0;
$stat_selesai     = 0;
$stat_total_jp    = 0;

$waktu_sekarang = date('H:i:s');

if ($q_jadwal) {
    while ($row = mysqli_fetch_assoc($q_jadwal)) {
        $is_istirahat = (($row['jenis'] ?? 'pelajaran') === 'istirahat');
        $row['is_break'] = $is_istirahat;
        $jadwal_list[] = $row;

        // Statistik hanya menghitung sesi mata pelajaran (bukan jam istirahat)
        if (!$is_istirahat) {
            $stat_total_jp += (int)$row['jumlah_jp'];

            if ($hari_pilih === $hari_ini) {
                if ($waktu_sekarang >= $row['jam_mulai'] && $waktu_sekarang <= $row['jam_selesai']) {
                    $stat_berlangsung++;
                } elseif ($waktu_sekarang < $row['jam_mulai']) {
                    $stat_akan_datang++;
                } else {
                    $stat_selesai++;
                }
            } else {
                $stat_akan_datang++;
            }
        }
    }
}

// Query Option Kelas
$q_list_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");

include '../includes/sidebar_guru.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Pelajaran | SMART SCHOOL</title>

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

        .card-jadwal-luxury:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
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
            background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        }

        .grad-5 {
            background: linear-gradient(135deg, #EC4899 0%, #BE185D 100%);
        }

        /* CARD JAM ISTIRAHAT / ISHOMA (PUTIH BERSIH) */
        .card-break {
            background: #FFFFFF !important;
            color: #1E293B !important;
            border: 1.5px solid #E2E8F0 !important;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04) !important;
        }

        .card-break.break-live {
            border: 2px solid #10B981 !important;
            box-shadow: 0 8px 22px rgba(16, 185, 129, 0.14) !important;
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

        .card-break .wm-text-card {
            color: rgba(148, 163, 184, 0.14);
        }

        .time-badge-luxury {
            min-width: 75px;
            padding-right: 12px;
            border-right: 1px solid rgba(255, 255, 255, 0.25);
            text-align: center;
            font-weight: 700;
            z-index: 2;
        }

        .card-break .time-badge-luxury {
            border-right: 1px solid #E2E8F0;
            color: #1E293B;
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

        .card-break .info-mapel h6 {
            color: #1E293B;
        }

        .meta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            opacity: 0.9;
            font-size: 10px;
            font-weight: 500;
        }

        .card-break .meta-info {
            color: #64748B;
            opacity: 1;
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

        /* CARD STATISTIK RINGKASAN MEWAH */
        .stat-card-luxury {
            border: none;
            border-radius: 16px;
            padding: 14px 16px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .stat-card-luxury:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-card-luxury .wm-icon {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 70px;
            opacity: 0.15;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .stat-card-luxury .icon-box-circle {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: #FFFFFF;
        }

        .bg-grad-live {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .bg-grad-soon {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .bg-grad-done {
            background: linear-gradient(135deg, #64748B 0%, #334155 100%);
        }

        .bg-grad-jp {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        /* TOGGLE MODE & HARI TABS */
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

        .mode-toggle-container {
            background: #E2E8F0;
            padding: 3px;
            border-radius: 12px;
            display: flex;
            gap: 4px;
            margin-bottom: 12px;
        }

        .btn-mode-toggle {
            flex: 1;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 10.5px;
            font-weight: 700;
            text-align: center;
            color: #64748B;
            text-decoration: none !important;
            transition: all 0.2s;
        }

        .btn-mode-toggle.active {
            background: white;
            color: #0F172A;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .hari-tabs-scroll {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding-bottom: 6px;
            margin-bottom: 14px;
        }

        .hari-tabs-scroll::-webkit-scrollbar {
            display: none;
        }

        .btn-hari-pill {
            flex: 0 0 auto;
            padding: 7px 14px;
            border-radius: 10px;
            background: white;
            color: #64748B;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #E2E8F0;
            text-decoration: none !important;
            transition: all 0.2s;
        }

        .btn-hari-pill.active {
            background: #2563EB;
            color: white;
            border-color: #2563EB;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
        }

        .btn-buka-presensi {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            text-decoration: none !important;
            flex-shrink: 0;
            z-index: 2;
            transition: all 0.2s ease;
        }

        .btn-buka-presensi:hover {
            background: white;
            color: #2563EB;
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

        <!-- 📱 HEADER BANNER MOBILE -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-calendar wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-calendar-clock mr-1"></i> SCHEDULE PORTAL
                </span>
                <small style="font-size: 9.5px; opacity: 0.85;"><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Jadwal Pelajaran Sekolah</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Pantau jadwal umum kelas & sesi mengajar harian.</p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                <i class="fi fi-rr-calendar text-primary mr-2"></i>Jadwal Pelajaran
            </h2>
            <p class="text-muted font-weight-semibold small mb-0">Lihat jadwal pelajaran umum sekolah atau jadwal mengajar pribadi Anda.</p>
        </div>

        <!-- 📊 CARDS STATISTIK MEWAH RINGKASAN JADWAL -->
        <div class="row mb-1">
            <!-- Card 1: Sedang Berlangsung -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-live">
                    <i class="fi fi-sr-time-fast wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">BERLANGSUNG</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $stat_berlangsung ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-sr-time-fast"></i>
                    </div>
                </div>
            </div>

            <!-- Card 2: Akan Datang -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-soon">
                    <i class="fi fi-rr-calendar-clock wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">AKAN DATANG</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $stat_akan_datang ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-calendar"></i>
                    </div>
                </div>
            </div>

            <!-- Card 3: Selesai -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-done">
                    <i class="fi fi-sr-check-circle wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">SELESAI</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $stat_selesai ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-sr-check-circle"></i>
                    </div>
                </div>
            </div>

            <!-- Card 4: Total Beban Kerja (JP) -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-jp">
                    <i class="fi fi-rr-clock wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TOTAL BEBAN</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $stat_total_jp ?> <small style="font-size: 11px; opacity: 0.85;">JP</small></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-clock"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔄 TOGGLE MODE TAB -->
        <div class="mode-toggle-container">
            <a href="jadwal.php?mode=semua&hari=<?= $hari_pilih ?>" class="btn-mode-toggle <?= ($mode === 'semua') ? 'active' : '' ?>">
                <i class="fi fi-rr-globe mr-1"></i> JADWAL UMUM SEKOLAH
            </a>
            <a href="jadwal.php?mode=saya&hari=<?= $hari_pilih ?>" class="btn-mode-toggle <?= ($mode === 'saya') ? 'active' : '' ?>">
                <i class="fi fi-rr-user-check mr-1"></i> JADWAL MENGAJAR SAYA
            </a>
        </div>

        <!-- 🔍 FILTER KELAS (JIKA MODE JADWAL UMUM) -->
        <?php if ($mode === 'semua'): ?>
            <div class="mb-3">
                <form action="jadwal.php" method="GET" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="mode" value="semua">
                    <input type="hidden" name="hari" value="<?= $hari_pilih ?>">
                    <select name="id_kelas" class="form-control font-weight-bold shadow-sm" style="border-radius: 10px; font-size: 11px; height: 36px; border: 1px solid #CBD5E1;" onchange="this.form.submit()">
                        <option value="semua" <?= ($kelas_pilih === 'semua') ? 'selected' : '' ?>>-- Semua Kelas --</option>
                        <?php while ($kls = mysqli_fetch_assoc($q_list_kelas)): ?>
                            <option value="<?= $kls['id_kelas'] ?>" <?= ($kelas_pilih == $kls['id_kelas']) ? 'selected' : '' ?>>
                                Kelas <?= htmlspecialchars($kls['nama_kelas']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </form>
            </div>
        <?php endif; ?>

        <!-- 🗓️ TABS NAVIGASI HARI -->
        <div class="hari-tabs-scroll">
            <?php
            $daftar_hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            foreach ($daftar_hari as $h):
                $active_cls = ($h == $hari_pilih) ? 'active' : '';
                $is_today_badge = ($h == $hari_ini) ? ' • Hari Ini' : '';
            ?>
                <a href="jadwal.php?mode=<?= $mode ?>&hari=<?= $h ?>&id_kelas=<?= $kelas_pilih ?>" class="btn-hari-pill <?= $active_cls ?>">
                    <?= $h . $is_today_badge ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- 📋 LIST ITEM JADWAL -->
        <div class="row">
            <div class="col-12">
                <?php
                if (!empty($jadwal_list)):
                    $color_count = 1;

                    foreach ($jadwal_list as $j):
                        $st       = $j['jam_mulai'];
                        $en       = $j['jam_selesai'];
                        $is_break = !empty($j['is_break']);

                        $st_label   = "";
                        $st_cls     = "";
                        $card_style = "";
                        $is_active  = false;
                        $is_done    = false;

                        if ($hari_pilih == $hari_ini) {
                            if ($waktu_sekarang > $en) {
                                $st_label   = $is_break ? "SELESAI ISTIRAHAT" : "SELESAI";
                                $st_cls     = $is_break
                                    ? "background: #F1F5F9; color: #64748B; border: 1px solid #E2E8F0;"
                                    : "background: rgba(0,0,0,0.15); color: #fff;";
                                $card_style = $is_break ? "opacity: 0.75;" : "opacity: 0.65; filter: grayscale(0.6);";
                                $is_done    = true;
                            } elseif ($waktu_sekarang >= $st && $waktu_sekarang <= $en) {
                                $st_label   = $is_break ? "SEDANG ISTIRAHAT" : "SEDANG BERLANGSUNG";
                                $st_cls     = $is_break
                                    ? "background: #ECFDF5; color: #059669; font-weight: 800; border: 1px solid #A7F3D0;"
                                    : "background: #fff; color: #10B981; font-weight: 800;";
                                $card_style = $is_break ? "" : "border: 2px solid #fff;";
                                $is_active  = true;
                            } else {
                                $st_label   = $is_break ? "WAKTU ISTIRAHAT" : "AKAN DATANG";
                                $st_cls     = $is_break
                                    ? "background: #F1F5F9; color: #64748B; border: 1px solid #E2E8F0;"
                                    : "background: rgba(255,255,255,0.22); color: #fff;";
                            }
                        } else {
                            $st_label   = $is_break ? "WAKTU ISTIRAHAT" : "TERJADWAL";
                            $st_cls     = $is_break
                                ? "background: #F1F5F9; color: #64748B; border: 1px solid #E2E8F0;"
                                : "background: rgba(255,255,255,0.22); color: #fff;";
                        }

                        if ($is_break):
                            $judul_istirahat = !empty($j['keterangan']) ? $j['keterangan'] : 'Jam Istirahat';
                            $is_ishoma_label = (stripos($judul_istirahat, 'ishoma') !== false || stripos($judul_istirahat, 'dzuhur') !== false);
                            $durasi_menit    = max(0, round((strtotime($en) - strtotime($st)) / 60));
                ?>
                            <!-- CARD JAM ISTIRAHAT / ISHOMA (PUTIH BERSIH) -->
                            <div class="card-jadwal-luxury card-break <?= $is_active ? 'break-live' : '' ?>" style="<?= $card_style ?>">
                                <div class="wm-text-card"><?= $is_ishoma_label ? 'ISHOMA' : 'BREAK' ?></div>

                                <div class="time-badge-luxury">
                                    <div style="font-size: 13px;"><?= substr($st, 0, 5) ?></div>
                                    <div style="font-size: 8px; opacity: 0.7;">s/d</div>
                                    <div style="font-size: 13px;"><?= substr($en, 0, 5) ?></div>
                                </div>

                                <div class="info-mapel">
                                    <div class="d-flex align-items-center mb-1 flex-wrap" style="gap: 5px;">
                                        <span class="badge badge-pill" style="<?= $st_cls ?> font-size: 8px; padding: 3px 8px;">
                                            <?= $st_label ?>
                                        </span>
                                        <span class="badge badge-pill" style="background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0; font-size: 8px;">
                                            <i class="fi fi-rr-clock mr-1"></i> <?= $durasi_menit ?> Menit
                                        </span>
                                    </div>

                                    <h6 class="mb-0"><?= htmlspecialchars($judul_istirahat) ?></h6>

                                    <div class="meta-info mt-1">
                                        <span><i class="fi fi-rr-bell mr-1"></i> Jeda Kegiatan Belajar</span>
                                        <span><i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($j['nama_kelas']) ?></span>
                                        <span><i class="fi fi-rr-marker mr-1"></i> <?= htmlspecialchars(!empty($j['ruangan']) ? $j['ruangan'] : 'Area Sekolah') ?></span>
                                    </div>
                                </div>

                                <div class="pr-1" style="z-index: 2;">
                                    <i class="fi fi-rr-mug-hot-alt" style="font-size: 26px; color: #94A3B8; opacity: 0.55;"></i>
                                </div>
                            </div>
                        <?php
                        else:
                            $class_col = "grad-" . ($color_count > 5 ? ($color_count % 5 + 1) : $color_count);
                            $color_count++;
                        ?>
                            <!-- CARD MATA PELAJARAN -->
                            <div class="card-jadwal-luxury <?= $class_col ?>" style="<?= $card_style ?>">
                                <div class="wm-text-card"><?= $is_done ? 'DONE' : ($is_active ? 'LIVE' : 'CLASS') ?></div>

                                <div class="time-badge-luxury">
                                    <div style="font-size: 13px;"><?= substr($st, 0, 5) ?></div>
                                    <div style="font-size: 8px; opacity: 0.7;">s/d</div>
                                    <div style="font-size: 13px;"><?= substr($en, 0, 5) ?></div>
                                </div>

                                <div class="info-mapel">
                                    <div class="d-flex align-items-center mb-1" style="gap: 5px;">
                                        <span class="badge badge-pill" style="<?= $st_cls ?> font-size: 8px; padding: 3px 8px;">
                                            <?= $st_label ?>
                                        </span>
                                        <span class="badge badge-pill" style="background: rgba(255,255,255,0.2); color: inherit; font-size: 8px;">
                                            <i class="fi fi-rr-clock mr-1"></i> <?= $j['jumlah_jp'] ?> JP
                                        </span>
                                    </div>

                                    <h6 style="<?= $is_done ? 'text-decoration: line-through; opacity: 0.8;' : '' ?>" class="mb-0">
                                        <?= htmlspecialchars($j['nama_mapel']) ?>
                                    </h6>

                                    <div class="meta-info mt-1">
                                        <span><i class="fi fi-rr-user-check mr-1"></i> <?= htmlspecialchars($j['nama_guru']) ?></span>
                                        <span><i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($j['nama_kelas']) ?></span>
                                        <span><i class="fi fi-rr-marker mr-1"></i> R. <?= htmlspecialchars($j['ruangan']) ?></span>
                                    </div>
                                </div>

                                <a href="presensi.php?id_kelas=<?= $j['id_kelas'] ?>" class="btn-buka-presensi" title="Buka Presensi Kelas">
                                    <i class="fi fi-rr-calendar-check"></i>
                                </a>
                            </div>
                    <?php
                        endif;
                    endforeach;
                else:
                    ?>
                    <!-- STATE KOSONG INTERAKTIF & ELEGANT -->
                    <div class="card border-0 shadow-sm overflow-hidden text-center py-5 px-4" style="border-radius: 20px; background: white; position: relative;">

                        <div class="mb-3 d-inline-flex align-items-center justify-content-center mx-auto shadow-sm" style="width: 70px; height: 70px; border-radius: 18px; background: #EFF6FF; color: #2563EB;">
                            <i class="fi fi-rr-calendar-cross" style="font-size: 32px;"></i>
                        </div>

                        <h5 class="font-weight-bold text-dark mb-1" style="font-size: 15px;">Tidak Ada Agenda Mengajar</h5>
                        <p class="text-muted small mb-4 mx-auto" style="max-width: 380px; font-size: 11px; line-height: 1.5;">
                            Tidak ada jadwal pelajaran yang ditemukan untuk hari <span class="badge badge-primary px-2 py-1" style="border-radius: 6px; font-size: 10.5px;"><?= $hari_pilih ?></span> pada mode <b><?= strtoupper($mode) ?></b>.
                        </p>

                        <div class="mx-auto w-100" style="max-width: 420px;">
                            <div class="p-3 mb-3 text-left d-flex align-items-center justify-content-between border rounded-lg" style="background: #F8FAFC;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-box d-flex align-items-center justify-content-center font-weight-bold text-white shadow-sm" style="width: 38px; height: 38px; border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); font-size: 14px;">
                                        <?= strtoupper(substr($nama_saya, 0, 1)) ?>
                                    </div>
                                    <div class="ml-2">
                                        <div class="text-dark font-weight-bold" style="font-size: 12.5px; line-height: 1.2;">
                                            <?= htmlspecialchars($nama_saya) ?>
                                        </div>
                                        <small class="text-muted" style="font-size: 10px;">
                                            <i class="fi fi-rr-id-badge text-primary mr-1"></i> ID Guru: <b><?= $id_saya ?></b>
                                        </small>
                                    </div>
                                </div>
                                <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 9px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">
                                    <i class="fi fi-sr-check-circle mr-1"></i> AKTIF
                                </span>
                            </div>

                            <div class="d-flex gap-2">
                                <?php if ($mode === 'saya'): ?>
                                    <a href="jadwal.php?mode=semua&hari=<?= $hari_pilih ?>" class="btn btn-sm btn-outline-primary btn-block font-weight-bold py-2 d-flex align-items-center justify-content-center gap-2" style="border-radius: 10px; font-size: 11px;">
                                        <i class="fi fi-rr-globe mr-1"></i> Lihat Semua Jadwal Kelas
                                    </a>
                                <?php else: ?>
                                    <a href="jadwal.php?mode=saya&hari=<?= $hari_pilih ?>" class="btn btn-sm btn-primary btn-block font-weight-bold py-2 d-flex align-items-center justify-content-center gap-2" style="border-radius: 10px; font-size: 11px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none;">
                                        <i class="fi fi-rr-user-check mr-1"></i> Kembali ke Jadwal Saya
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                <?php endif; ?>
            </div>
        </div>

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