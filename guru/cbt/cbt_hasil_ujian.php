<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Jalur ke config (Sesuaikan kedalaman folder)
if (file_exists('../includes/config.php')) {
    require_once '../includes/config.php';
} elseif (file_exists('../../includes/config.php')) {
    require_once '../../includes/config.php';
} else {
    require_once '../../../includes/config.php';
}

// 2. Proteksi Halaman Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// Base URL Dinamis agar link kembali & bottom nav pas
$base_url = "http://" . $_SERVER['HTTP_HOST'] . "/absensi/guru/";

// Ambil Data Guru Login
$q_guru = mysqli_query($conn, "SELECT id, nama, mapel FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$d_guru = mysqli_fetch_assoc($q_guru);
$id_guru_login   = $d_guru['id'] ?? $id_user;
$nama_guru_login = $d_guru['nama'] ?? 'Guru';
$mapel_guru      = $d_guru['mapel'] ?? 'Umum';

// Hitung Unread Chat untuk Badge Navigasi Pesan (Bottom Nav)
$q_unread = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan WHERE id_penerima = '$id_guru_login' AND (status_pesan = '0' OR status_pesan = 'unread')");
$d_unread = mysqli_fetch_assoc($q_unread);
$unread_count = isset($d_unread['total']) ? (int)$d_unread['total'] : 0;

// 3. FILTER DAN PENCARIAN
$filter_ujian   = isset($_GET['id_ujian']) ? (int)$_GET['id_ujian'] : 0;
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Ambil Daftar Ujian CBT Milik Guru Ini dari Tabel `ujian`
$q_ujian_all = mysqli_query($conn, "SELECT u.*, k.nama_kelas 
                                   FROM ujian u 
                                   LEFT JOIN kelas k ON u.kelas = k.id_kelas 
                                   WHERE u.nama_guru = '$nama_guru_login' OR u.nama_guru = '$id_guru_login' 
                                   ORDER BY u.id_ujian DESC");
$list_ujian = [];
if ($q_ujian_all) {
    while ($u = mysqli_fetch_assoc($q_ujian_all)) {
        $list_ujian[] = $u;
    }
}

// Ambil Daftar Kelas
$q_kelas_all = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = [];
if ($q_kelas_all) {
    while ($k = mysqli_fetch_assoc($q_kelas_all)) {
        $list_kelas[] = $k;
    }
}

// Detail Ujian Aktif yang Dipilih
$detail_ujian = null;
if ($filter_ujian > 0) {
    $q_du = mysqli_query($conn, "SELECT u.*, k.nama_kelas FROM ujian u LEFT JOIN kelas k ON u.kelas = k.id_kelas WHERE u.id_ujian = '$filter_ujian'");
    if ($q_du && mysqli_num_rows($q_du) > 0) {
        $detail_ujian = mysqli_fetch_assoc($q_du);
    }
}

// 4. QUERY HASIL UJIAN SISWA (RELASI: nilai_ujian -> siswa -> kelas)
$list_hasil = [];
$stat = [
    'total_siswa' => 0,
    'rata_rata'   => 0,
    'tertinggi'   => 0,
    'terendah'    => 0,
    'tuntas'      => 0
];

if ($filter_ujian > 0) {
    $sql_hasil = "SELECT nu.*, s.nama AS nama_siswa, s.nis, s.id_kelas, k.nama_kelas 
                  FROM nilai_ujian nu 
                  JOIN siswa s ON (nu.nisn = s.nis OR nu.nisn = s.kode_peserta OR nu.nisn = s.email) 
                  LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                  WHERE nu.id_ujian = '$filter_ujian'";

    if ($filter_kelas !== '') {
        $sql_hasil .= " AND s.id_kelas = '$filter_kelas'";
    }
    if ($search_keyword !== '') {
        $sql_hasil .= " AND (s.nama LIKE '%$search_keyword%' OR nu.nisn LIKE '%$search_keyword%')";
    }

    $sql_hasil .= " ORDER BY nu.nilai_akhir DESC, s.nama ASC";
    $q_hasil = mysqli_query($conn, $sql_hasil);

    if ($q_hasil && mysqli_num_rows($q_hasil) > 0) {
        $total_nilai = 0;
        $max_val = -1;
        $min_val = 101;
        $kkm = 75; // Batas standar KKM

        while ($row = mysqli_fetch_assoc($q_hasil)) {
            $list_hasil[] = $row;
            $val = (float)$row['nilai_akhir'];
            $total_nilai += $val;

            if ($val > $max_val) $max_val = $val;
            if ($val < $min_val) $min_val = $val;
            if ($val >= $kkm) $stat['tuntas']++;
        }

        $count = count($list_hasil);
        $stat['total_siswa'] = $count;
        $stat['rata_rata']   = number_format($total_nilai / $count, 1);
        $stat['tertinggi']   = number_format($max_val, 1);
        $stat['terendah']    = number_format($min_val, 1);
    }
}

// Load Sidebar Guru
if (file_exists('../sidebar_guru.php')) {
    include '../sidebar_guru.php';
} else {
    include '../../includes/sidebar_guru.php';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Ujian CBT | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <!-- ALERT CUSTOM CSS DARI ASSETS -->
    <link rel="stylesheet" href="../../assets/css/alert-custom.css">

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 13.5px;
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

        /* 🔘 TOMBOL KEMBALI ICON-ONLY HEADER */
        .btn-back-header {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #FFFFFF;
            color: #1E293B;
            border: 1px solid #E2E8F0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .btn-back-header:hover {
            background: #2563EB;
            color: #FFFFFF;
            border-color: #2563EB;
            transform: translateX(3px);
        }

        .btn-back-mobile {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
            backdrop-filter: blur(8px);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        /* 🔍 INPUT FILTER TERANG */
        .input-group-custom {
            display: flex;
            align-items: center;
            width: 100%;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            overflow: hidden;
            height: 44px;
        }

        .input-group-custom .icon-prefix {
            padding: 0 14px;
            color: #2563EB;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .input-group-custom .form-control-custom {
            flex-grow: 1;
            width: 100%;
            border: none !important;
            outline: none !important;
            background: transparent;
            font-size: 13px;
            font-weight: 600;
            color: #1E293B;
            padding-right: 14px;
            height: 100%;
        }

        .glass-card {
            background: white;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            position: relative;
        }

        /* 🎨 CARD STATISTIK WARNA SOLID MEWAH (TEKS PUTIH KONTRAS) */
        .stat-card-solid {
            border-radius: 16px;
            padding: 18px 16px;
            position: relative;
            overflow: hidden;
            color: #FFFFFF !important;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.25s ease;
            border: none;
        }

        .stat-card-solid:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 26px rgba(0, 0, 0, 0.15);
        }

        /* WATERMARK IKON TRANS-PUTIH DI BELAKANG CARD */
        .stat-card-solid .wm-stat-icon {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 78px;
            opacity: 0.22;
            color: #FFFFFF;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        /* OPSI WARNA SOLID POPULER MEWAH */
        .card-solid-blue {
            background: #2563EB !important;
            /* Royal Blue */
        }

        .card-solid-purple {
            background: #7C3AED !important;
            /* Deep Purple */
        }

        .card-solid-emerald {
            background: #059669 !important;
            /* Emerald Green */
        }

        .card-solid-amber {
            background: #D97706 !important;
            /* Warm Amber/Orange */
        }

        .btn-solid-blue {
            background: #2563EB !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
        }

        .badge-solid-kelas {
            background: #0284C7 !important;
            color: #FFFFFF !important;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
        }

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
            font-size: 10px;
            font-weight: 800;
            min-width: 18px;
            height: 18px;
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

        .mobile-header-ppob {
            background: #2563EB;
            border-radius: 18px;
            padding: 18px 16px;
            color: white;
            margin-bottom: 14px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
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

            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 64px;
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
                font-size: 10px;
                font-weight: 600;
                text-decoration: none !important;
                transition: all 0.2s ease;
            }

            .nav-item-mobile i {
                font-size: 19px;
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
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- HEADER MOBILE -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-diploma wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9.5px; padding: 4px 10px; border-radius: 6px;">
                    <i class="fi fi-rr-chart-histogram mr-1"></i> EXAM RESULTS
                </span>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <small style="font-size: 10.5px; opacity: 0.9;" class="mr-2"><i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y') ?></small>
                    <a href="<?= $base_url ?>dashboard.php" class="btn-back-mobile" title="Kembali ke Dashboard">
                        <i class="fi fi-rr-angle-right"></i>
                    </a>
                </div>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 16px;">
                <i class="fi fi-rr-diploma mr-1"></i> Hasil Ujian CBT Siswa
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 11px;">
                <i class="fi fi-rr-info mr-1"></i> Rekap nilai PG + Essai, status ketuntasan, dan statistik jawaban.
            </p>
        </div>

        <!-- HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h2 style="font-weight:800; font-size:23px; margin:0; color:#0F172A;" class="d-flex align-items-center">
                        <i class="fi fi-rr-diploma text-primary mr-2" style="font-size: 26px;"></i>Hasil & Nilai Ujian CBT
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0" style="font-size: 12.5px;">
                        <i class="fi fi-rr-info mr-1"></i> Evaluasi otomatis pengerjaan ujian berbasis komputer (CBT) siswa.
                    </p>
                </div>

                <div class="d-flex align-items-center" style="gap: 10px;">
                    <?php if ($filter_ujian > 0 && !empty($list_hasil)): ?>
                        <a href="cbt_cetak_nilai.php?id_ujian=<?= $filter_ujian ?>&kelas=<?= $filter_kelas ?>" target="_blank" class="btn btn-primary font-weight-bold px-3 py-2 btn-solid-blue" style="border-radius: 10px; font-size: 12.5px;">
                            <i class="fi fi-rr-print mr-1"></i> Cetak Laporan
                        </a>
                    <?php endif; ?>
                    <a href="<?= $base_url ?>dashboard.php" class="btn-back-header" title="Kembali ke Dashboard">
                        <i class="fi fi-rr-angle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- FILTER UJIAN, KELAS & PENCARIAN -->
        <div class="mb-3">
            <form method="GET" action="" class="form-row align-items-center">
                <!-- Select Ujian CBT -->
                <div class="col-12 col-md-4 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-document"></i>
                        </span>
                        <select name="id_ujian" class="form-control-custom" onchange="this.form.submit()">
                            <option value="0">-- Pilih Ujian CBT --</option>
                            <?php foreach ($list_ujian as $u): ?>
                                <option value="<?= $u['id_ujian'] ?>" <?= ($filter_ujian == $u['id_ujian']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($u['judul_ujian']) ?> (Kelas <?= htmlspecialchars($u['nama_kelas'] ?? $u['kelas'] ?? 'Umum') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Select Filter Kelas -->
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-filter"></i>
                        </span>
                        <select name="kelas" class="form-control-custom" onchange="this.form.submit()">
                            <option value="">-- Semua Kelas --</option>
                            <?php foreach ($list_kelas as $k): ?>
                                <option value="<?= $k['id_kelas'] ?>" <?= ($filter_kelas == $k['id_kelas']) ? 'selected' : '' ?>>
                                    Kelas <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Input Cari Nama/NISN -->
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-search"></i>
                        </span>
                        <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" class="form-control-custom" placeholder="Cari nama / NISN...">
                    </div>
                </div>

                <!-- Tombol Submit Cari -->
                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-secondary btn-block font-weight-bold" style="border-radius: 10px; font-size: 12.5px; height:44px; background:#64748B; border:none;">
                        <i class="fi fi-rr-search mr-1"></i> Cari
                    </button>
                </div>
            </form>
        </div>

        <?php if ($detail_ujian): ?>
            <!-- 🎨 CARD STATISTIK WARNA SOLID MEWAH (ROYAL BLUE, PURPLE, EMERALD, AMBER) -->
            <div class="row mb-3">
                <!-- CARD 1: TOTAL PESERTA (ROYAL BLUE SOLID) -->
                <div class="col-6 col-md-3 mb-2">
                    <div class="stat-card-solid card-solid-blue">
                        <i class="fi fi-rr-users-alt wm-stat-icon"></i>
                        <small class="font-weight-bold d-block mb-1" style="font-size: 11px; text-transform: uppercase; opacity: 0.95;">
                            <i class="fi fi-rr-users-alt mr-1"></i> Total Peserta
                        </small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 22px; line-height: 1.2;">
                            <?= $stat['total_siswa'] ?> <small style="font-size: 12px; font-weight: 500; opacity: 0.9;">Siswa</small>
                        </h3>
                    </div>
                </div>

                <!-- CARD 2: RATA-RATA NILAI (PURPLE SOLID) -->
                <div class="col-6 col-md-3 mb-2">
                    <div class="stat-card-solid card-solid-purple">
                        <i class="fi fi-rr-chart-histogram wm-stat-icon"></i>
                        <small class="font-weight-bold d-block mb-1" style="font-size: 11px; text-transform: uppercase; opacity: 0.95;">
                            <i class="fi fi-rr-chart-histogram mr-1"></i> Rata-Rata Nilai
                        </small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 22px; line-height: 1.2;">
                            <?= $stat['rata_rata'] ?>
                        </h3>
                    </div>
                </div>

                <!-- CARD 3: NILAI TERTINGGI / TERENDAH (EMERALD GREEN SOLID) -->
                <div class="col-6 col-md-3 mb-2">
                    <div class="stat-card-solid card-solid-emerald">
                        <i class="fi fi-rr-trophy wm-stat-icon"></i>
                        <small class="font-weight-bold d-block mb-1" style="font-size: 11px; text-transform: uppercase; opacity: 0.95;">
                            <i class="fi fi-rr-trophy mr-1"></i> Tertinggi / Terendah
                        </small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 22px; line-height: 1.2;">
                            <?= $stat['tertinggi'] ?> <small style="font-size: 12.5px; font-weight: 500; opacity: 0.9;">/ <?= $stat['terendah'] ?></small>
                        </h3>
                    </div>
                </div>

                <!-- CARD 4: TUNTAS KKM (AMBER SOLID) -->
                <div class="col-6 col-md-3 mb-2">
                    <div class="stat-card-solid card-solid-amber">
                        <i class="fi fi-rr-star wm-stat-icon"></i>
                        <small class="font-weight-bold d-block mb-1" style="font-size: 11px; text-transform: uppercase; opacity: 0.95;">
                            <i class="fi fi-rr-star mr-1"></i> Tuntas KKM (≥75)
                        </small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 22px; line-height: 1.2;">
                            <?= $stat['tuntas'] ?> <small style="font-size: 12px; font-weight: 500; opacity: 0.9;">Siswa</small>
                        </h3>
                    </div>
                </div>
            </div>

            <!-- TABEL HASIL PENGERJAAN SISWA -->
            <div class="glass-card mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0" style="font-size: 15px;">
                            <i class="fi fi-rr-list text-primary mr-2"></i><?= htmlspecialchars($detail_ujian['judul_ujian']) ?>
                        </h6>
                        <small class="text-muted" style="font-size: 11px;">
                            <i class="fi fi-rr-book-alt mr-1"></i> Mapel: <?= htmlspecialchars($detail_ujian['mapel'] ?: $mapel_guru) ?> | <i class="fi fi-rr-clock mr-1"></i> Durasi: <strong><?= $detail_ujian['durasi'] ?? 60 ?> Menit</strong>
                        </small>
                    </div>
                    <span class="badge px-3 py-1.5 font-weight-bold badge-solid-kelas">
                        <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($detail_ujian['nama_kelas'] ?? $detail_ujian['kelas'] ?? 'Umum') ?>
                    </span>
                </div>

                <?php if (!empty($list_hasil)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="bg-light">
                                <tr class="text-muted">
                                    <th width="50" class="text-center"><i class="fi fi-rr-hashtag mr-1"></i>No</th>
                                    <th width="120"><i class="fi fi-rr-id-card mr-1"></i>NISN / NIS</th>
                                    <th><i class="fi fi-rr-user mr-1"></i>Nama Lengkap Siswa</th>
                                    <th class="text-center text-success" width="100"><i class="fi fi-rr-check mr-1"></i>Benar</th>
                                    <th class="text-center text-danger" width="100"><i class="fi fi-rr-cross mr-1"></i>Salah</th>
                                    <th class="text-center" width="120"><i class="fi fi-rr-file-edit mr-1"></i>Nilai PG</th>
                                    <th class="text-center" width="120"><i class="fi fi-rr-edit mr-1"></i>Nilai Essai</th>
                                    <th class="text-center text-primary" width="130"><i class="fi fi-rr-star mr-1"></i>Nilai Akhir</th>
                                    <th class="text-center" width="120"><i class="fi fi-rr-badge-check mr-1"></i>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1;
                                foreach ($list_hasil as $h):
                                    $nilai_val = (float)$h['nilai_akhir'];
                                    $is_tuntas = ($nilai_val >= 75);
                                ?>
                                    <tr>
                                        <td class="text-center font-weight-bold text-muted"><?= $no++ ?></td>
                                        <td class="font-weight-semibold text-muted"><?= htmlspecialchars($h['nisn'] ?: $h['nis']) ?></td>
                                        <td class="font-weight-bold text-dark"><?= htmlspecialchars($h['nama_siswa']) ?></td>

                                        <!-- KOLOM BENAR & SALAH DIPISAH -->
                                        <td class="text-center font-weight-bold text-success">
                                            <?= $h['jumlah_benar_pg'] ?? 0 ?>
                                        </td>
                                        <td class="text-center font-weight-bold text-danger">
                                            <?= $h['jumlah_salah_pg'] ?? 0 ?>
                                        </td>

                                        <td class="text-center font-weight-semibold text-muted">
                                            <?= number_format((float)($h['total_nilai_pg'] ?? 0), 1) ?>
                                        </td>
                                        <td class="text-center font-weight-semibold text-muted">
                                            <?= number_format((float)($h['total_nilai_essai'] ?? 0), 1) ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="font-weight-bold text-primary" style="font-size: 15px;">
                                                <?= number_format($nilai_val, 1) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($is_tuntas): ?>
                                                <span class="badge badge-success px-2.5 py-1 font-weight-bold" style="font-size: 10.5px; border-radius: 6px;">
                                                    <i class="fi fi-rr-check-circle mr-1"></i>TUNTAS
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-danger px-2.5 py-1 font-weight-bold" style="font-size: 10.5px; border-radius: 6px;">
                                                    <i class="fi fi-rr-cross-circle mr-1"></i>REMIDI
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fi fi-rr-document text-muted mb-2" style="font-size: 38px; opacity: 0.3;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Belum Ada Siswa Mengikuti Ujian</h6>
                        <p class="text-muted small mb-0" style="font-size: 11.5px;">Siswa belum menyelesaikan pengerjaan ujian CBT ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg p-5 text-center shadow-sm border mb-4" style="border-radius: 18px !important;">
                <i class="fi fi-rr-diploma text-muted mb-2" style="font-size: 44px; opacity: 0.3;"></i>
                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 15px;">Silakan Pilih Ujian CBT Terlebih Dahulu</h6>
                <p class="text-muted small mb-0" style="font-size: 12px;">Pilih salah satu ujian CBT dari dropdown di atas untuk menampilkan hasil dan statistik kelulusan siswa.</p>
            </div>
        <?php endif; ?>

    </div>

    <!-- BOTTOM NAV MOBILE -->
    <div class="bottom-nav">
        <a href="<?= $base_url ?>dashboard.php" class="nav-item-mobile" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="<?= $base_url ?>presensi.php" class="nav-item-mobile" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="<?= $base_url ?>jadwal.php" class="nav-item-mobile" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="<?= $base_url ?>chat.php" class="nav-item-mobile" data-nav="pesan">
            <div class="nav-icon-wrapper">
                <i class="fi fi-rr-comment-alt"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="badge-nav-notif"><?= $unread_count ?></span>
                <?php endif; ?>
            </div>
            <span>Pesan</span>
        </a>
        <a href="<?= $base_url ?>profil.php" class="nav-item-mobile" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>