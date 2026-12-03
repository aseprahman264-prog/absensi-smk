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

// 3. LOGIKA PROSES SIMPAN ABSENSI SISWA (POST-REDIRECT-GET PATTERN)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_presensi'])) {
    $tanggal_absen = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $id_kelas_post = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $presensi_data = $_POST['status_absen'] ?? []; // Array [id_siswa => 'Hadir'/'Izin'/'Sakit'/'Alpa']

    if (!empty($presensi_data) && !empty($tanggal_absen) && !empty($id_kelas_post)) {
        $berhasil = true;
        foreach ($presensi_data as $id_siswa => $status) {
            $id_siswa = (int)$id_siswa;
            $status   = mysqli_real_escape_string($conn, $status);

            // Cek apakah data absen sudah ada untuk tanggal & siswa ini
            $cek = mysqli_query($conn, "SELECT id FROM presensi_siswa WHERE id_siswa = '$id_siswa' AND tanggal = '$tanggal_absen'");
            if (mysqli_num_rows($cek) > 0) {
                // Update
                $sql = "UPDATE presensi_siswa SET status = '$status', id_guru = '$id_guru_login' WHERE id_siswa = '$id_siswa' AND tanggal = '$tanggal_absen'";
            } else {
                // Insert
                $sql = "INSERT INTO presensi_siswa (id_siswa, id_kelas, id_guru, tanggal, status) 
                        VALUES ('$id_siswa', '$id_kelas_post', '$id_guru_login', '$tanggal_absen', '$status')";
            }
            if (!mysqli_query($conn, $sql)) {
                $berhasil = false;
            }
        }

        if ($berhasil) {
            $_SESSION['swal_alert'] = [
                'type' => 'success',
                'title' => 'Berhasil!',
                'text' => 'Data presensi siswa berhasil disimpan.'
            ];
        } else {
            $_SESSION['swal_alert'] = [
                'type' => 'error',
                'title' => 'Gagal!',
                'text' => 'Terjadi kesalahan sistem saat menyimpan presensi.'
            ];
        }
    }

    // Redirect kembali ke halaman dengan parameter filter agar tidak double submit saat di-refresh
    header("Location: " . $current_page . "?kelas=" . $id_kelas_post . "&tanggal=" . $tanggal_absen);
    exit;
}

// 4. FILTER DAN DATA SISWA
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$filter_tanggal = isset($_GET['tanggal']) ? mysqli_real_escape_string($conn, $_GET['tanggal']) : date('Y-m-d');
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Ambil Daftar Kelas
$q_kelas_all = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = [];
if ($q_kelas_all) {
    while ($k = mysqli_fetch_assoc($q_kelas_all)) {
        $list_kelas[] = $k;
    }
}

// Ambil Data Siswa Sesuai Filter Kelas
$list_siswa_absen = [];
if ($filter_kelas !== '') {
    $sql_siswa = "SELECT s.id, s.nama, s.nis, s.id_kelas, k.nama_kelas, ps.status AS status_absen 
                  FROM siswa s 
                  LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                  LEFT JOIN presensi_siswa ps ON (s.id = ps.id_siswa AND ps.tanggal = '$filter_tanggal')
                  WHERE s.id_kelas = '$filter_kelas'";

    if ($search_keyword !== '') {
        $sql_siswa .= " AND (s.nama LIKE '%$search_keyword%' OR s.nis LIKE '%$search_keyword%')";
    }

    $sql_siswa .= " ORDER BY s.nama ASC";
    $q_siswa = mysqli_query($conn, $sql_siswa);
    if ($q_siswa) {
        while ($row = mysqli_fetch_assoc($q_siswa)) {
            $list_siswa_absen[] = $row;
        }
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
    <title>Presensi Siswa | SMART SCHOOL</title>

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

        /* 🔤 UKURAN FONT UTAMA DITINGKATKAN (13.5px) */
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

        /* 🔘 TOMBOL KEMBALI ICON-ONLY HEADER (DI KANAN) */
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

        /* 🔍 INPUT FILTER TERANG DAN LEBIH BESAR (13px) */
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
            color: #94A3B8;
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

        .input-group-custom .form-control-custom:focus {
            box-shadow: none !important;
        }

        /* 📚 CARD & CONTAINER TABEL */
        .glass-card {
            background: white;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            position: relative;
        }

        /* RADIO BUTTON STATUS ABSEN */
        .btn-radio-absen {
            font-size: 12px;
            font-weight: 700;
            border-radius: 8px;
            padding: 6px 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            margin: 0 2px;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
            color: #64748B;
        }

        .radio-hadir:checked+label {
            background: #10B981 !important;
            color: #FFFFFF !important;
            border-color: #10B981 !important;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.25);
        }

        .radio-izin:checked+label {
            background: #3B82F6 !important;
            color: #FFFFFF !important;
            border-color: #3B82F6 !important;
            box-shadow: 0 4px 10px rgba(59, 130, 246, 0.25);
        }

        .radio-sakit:checked+label {
            background: #F59E0B !important;
            color: #FFFFFF !important;
            border-color: #F59E0B !important;
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.25);
        }

        .radio-alpa:checked+label {
            background: #EF4444 !important;
            color: #FFFFFF !important;
            border-color: #EF4444 !important;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25);
        }

        /* 🎨 BADGE & BUTTON SOLID COLORS */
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

        /* 💬 BADGE NOTIFIKASI UNREAD BOTTOM NAV */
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

        /* 📱 MOBILE VIEW STYLING */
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

        /* 🔔 CUSTOM SWEETALERT MODEREN & PRESISI */
        .swal-compact-popup {
            width: 400px !important;
            max-width: 90vw !important;
            border-radius: 20px !important;
            padding: 26px 22px !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12) !important;
        }

        .swal2-icon.swal2-success {
            border-color: #10B981 !important;
            color: #10B981 !important;
        }

        .swal2-icon.swal2-success [class^='swal2-success-line'] {
            background-color: #10B981 !important;
        }

        .swal2-icon.swal2-success .swal2-success-ring {
            border: 4px solid rgba(16, 185, 129, 0.3) !important;
        }

        .swal2-title {
            font-size: 17px !important;
            font-weight: 700 !important;
            color: #0F172A !important;
            margin-top: 10px !important;
        }

        .swal2-html-container {
            font-size: 13px !important;
            color: #64748B !important;
            margin-top: 6px !important;
        }

        .swal2-actions {
            display: flex !important;
            gap: 10px !important;
            width: 100% !important;
            margin-top: 22px !important;
            justify-content: center !important;
        }

        .swal2-actions button.swal2-confirm {
            flex: 1 !important;
            min-width: 0 !important;
            margin: 0 !important;
            border-radius: 10px !important;
            padding: 10px 0 !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            text-align: center !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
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

        <!-- 📱 HEADER MOBILE (TOMBOL KEMBALI DI KANAN) -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-calendar-check wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9.5px; padding: 4px 10px; border-radius: 6px;">
                    <i class="fi fi-rr-check-circle mr-1"></i> STUDENT ATTENDANCE
                </span>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <small style="font-size: 10.5px; opacity: 0.9;" class="mr-2"><i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y', strtotime($filter_tanggal)) ?></small>
                    <a href="<?= $base_url ?>dashboard.php" class="btn-back-mobile" title="Kembali ke Dashboard">
                        <i class="fi fi-rr-angle-right"></i>
                    </a>
                </div>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 16px;">
                <i class="fi fi-rr-calendar-check mr-1"></i> Presensi Harian Siswa
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 11px;">
                <i class="fi fi-rr-info mr-1"></i> Catat dan rekap kehadiran siswa kelas Anda secara real-time.
            </p>
        </div>

        <!-- 💻 HEADER DESKTOP (TOMBOL KEMBALI DI KANAN) -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h2 style="font-weight:800; font-size:23px; margin:0; color:#0F172A;" class="d-flex align-items-center">
                        <i class="fi fi-rr-calendar-check text-primary mr-2" style="font-size: 26px;"></i>Presensi Harian Siswa
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0" style="font-size: 12.5px;">
                        <i class="fi fi-rr-info mr-1"></i> Kelola data kehadiran harian siswa, status Sakit, Izin, maupun Alpa.
                    </p>
                </div>

                <a href="<?= $base_url ?>dashboard.php" class="btn-back-header" title="Kembali ke Dashboard">
                    <i class="fi fi-rr-angle-right"></i>
                </a>
            </div>
        </div>

        <!-- 🔍 FILTER KELAS, TANGGAL & PENCARIAN (FULL WIDTH & RAPI) -->
        <div class="mb-3">
            <form method="GET" action="" class="form-row align-items-center">
                <!-- Select Kelas -->
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-graduation-cap"></i>
                        </span>
                        <select name="kelas" class="form-control-custom" onchange="this.form.submit()">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($list_kelas as $k): ?>
                                <option value="<?= $k['id_kelas'] ?>" <?= ($filter_kelas == $k['id_kelas']) ? 'selected' : '' ?>>
                                    Kelas <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Input Tanggal Absen -->
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-calendar"></i>
                        </span>
                        <input type="date" name="tanggal" value="<?= htmlspecialchars($filter_tanggal) ?>" class="form-control-custom" onchange="this.form.submit()">
                    </div>
                </div>

                <!-- Input Cari Nama/NIS -->
                <div class="col-12 col-md-4 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-search"></i>
                        </span>
                        <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" class="form-control-custom" placeholder="Cari nama siswa / NIS...">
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

        <!-- 📋 FORM DAFTAR & INPUT PRESENSI SISWA -->
        <?php if ($filter_kelas !== ''): ?>
            <form action="" method="POST">
                <input type="hidden" name="id_kelas" value="<?= htmlspecialchars($filter_kelas) ?>">
                <input type="hidden" name="tanggal" value="<?= htmlspecialchars($filter_tanggal) ?>">

                <div class="glass-card mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                        <h6 class="font-weight-bold text-dark mb-0" style="font-size: 15px;">
                            <i class="fi fi-rr-list text-primary mr-2"></i>Daftar Siswa Kelas <?= htmlspecialchars($list_siswa_absen[0]['nama_kelas'] ?? '') ?>
                        </h6>
                        <span class="badge px-3 py-1.5 font-weight-bold badge-solid-kelas">
                            <i class="fi fi-rr-calendar mr-1"></i> <?= date('d F Y', strtotime($filter_tanggal)) ?>
                        </span>
                    </div>

                    <?php if (!empty($list_siswa_absen)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                                <thead class="bg-light">
                                    <tr class="text-muted">
                                        <th width="60" class="text-center">No</th>
                                        <th width="120">NIS</th>
                                        <th>Nama Lengkap Siswa</th>
                                        <th class="text-center" width="360">Status Kehadiran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1;
                                    foreach ($list_siswa_absen as $s):
                                        $st = $s['status_absen'] ?? 'Hadir'; // Default Hadir jika belum diisi
                                    ?>
                                        <tr>
                                            <td class="text-center font-weight-bold text-muted"><?= $no++ ?></td>
                                            <td class="font-weight-semibold text-muted"><?= htmlspecialchars($s['nis']) ?></td>
                                            <td class="font-weight-bold text-dark"><?= htmlspecialchars($s['nama']) ?></td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center align-items-center">
                                                    <!-- HADIR -->
                                                    <input type="radio" id="h_<?= $s['id'] ?>" name="status_absen[<?= $s['id'] ?>]" value="Hadir" class="d-none radio-hadir" <?= ($st === 'Hadir') ? 'checked' : '' ?>>
                                                    <label for="h_<?= $s['id'] ?>" class="btn-radio-absen">Hadir</label>

                                                    <!-- IZIN -->
                                                    <input type="radio" id="i_<?= $s['id'] ?>" name="status_absen[<?= $s['id'] ?>]" value="Izin" class="d-none radio-izin" <?= ($st === 'Izin') ? 'checked' : '' ?>>
                                                    <label for="i_<?= $s['id'] ?>" class="btn-radio-absen">Izin</label>

                                                    <!-- SAKIT -->
                                                    <input type="radio" id="s_<?= $s['id'] ?>" name="status_absen[<?= $s['id'] ?>]" value="Sakit" class="d-none radio-sakit" <?= ($st === 'Sakit') ? 'checked' : '' ?>>
                                                    <label for="s_<?= $s['id'] ?>" class="btn-radio-absen">Sakit</label>

                                                    <!-- ALPA -->
                                                    <input type="radio" id="a_<?= $s['id'] ?>" name="status_absen[<?= $s['id'] ?>]" value="Alpa" class="d-none radio-alpa" <?= ($st === 'Alpa') ? 'checked' : '' ?>>
                                                    <label for="a_<?= $s['id'] ?>" class="btn-radio-absen">Alpa</label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="pt-3 mt-3 border-top d-flex justify-content-end">
                            <button type="submit" name="simpan_presensi" class="btn btn-primary font-weight-bold px-4 py-2 btn-solid-blue" style="border-radius: 10px; font-size: 13px;">
                                <i class="fi fi-rr-disk mr-1"></i> Simpan Data Presensi
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fi fi-rr-user-x text-muted mb-2" style="font-size: 38px; opacity: 0.3;"></i>
                            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Tidak Ada Data Siswa</h6>
                            <p class="text-muted small mb-0" style="font-size: 11.5px;">Siswa tidak ditemukan untuk kriteria pencarian ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        <?php else: ?>
            <div class="bg-white rounded-lg p-5 text-center shadow-sm border mb-4" style="border-radius: 18px !important;">
                <i class="fi fi-rr-graduation-cap text-muted mb-2" style="font-size: 44px; opacity: 0.3;"></i>
                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 15px;">Silakan Pilih Kelas Terlebih Dahulu</h6>
                <p class="text-muted small mb-0" style="font-size: 12px;">Pilih salah satu kelas di atas untuk menampilkan dan mengisi daftar presensi siswa.</p>
            </div>
        <?php endif; ?>

    </div>

    <!-- 📱 BOTTOM NAV MOBILE WARNA-WARNI DENGAN BADGES UNREAD CHAT -->
    <div class="bottom-nav">
        <a href="<?= $base_url ?>dashboard.php" class="nav-item-mobile" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="<?= $base_url ?>presensi.php" class="nav-item-mobile active" data-nav="presensi">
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // TRIGGER ALERT MODEREN & PRESISI (CUMA MUNCUL 1 KALI SETELAH ACTION)
        <?php if (isset($_SESSION['swal_alert'])): ?>
            Swal.fire({
                title: '<?= $_SESSION['swal_alert']['title'] ?>',
                text: '<?= $_SESSION['swal_alert']['text'] ?>',
                icon: '<?= $_SESSION['swal_alert']['type'] ?>',
                confirmButtonColor: '#2563EB',
                confirmButtonText: 'OK',
                customClass: {
                    popup: 'swal-compact-popup'
                }
            });
            <?php unset($_SESSION['swal_alert']); ?>
        <?php endif; ?>
    </script>
</body>

</html>