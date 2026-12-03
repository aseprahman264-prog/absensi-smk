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

// 3. LOGIKA INPUT / UPDATE NILAI OLEH GURU (POST-REDIRECT-GET PATTERN)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_nilai'])) {
    $id_pengumpulan = (int)$_POST['id_pengumpulan'];
    $nilai          = mysqli_real_escape_string($conn, $_POST['nilai']);

    // Update Nilai & Status jadi 'Dinilai'
    $sql_update = "UPDATE pengumpulan_tugas SET nilai = '$nilai', status = 'Dinilai' WHERE id = '$id_pengumpulan'";
    if (mysqli_query($conn, $sql_update)) {
        $_SESSION['swal_alert'] = [
            'type' => 'success',
            'title' => 'Berhasil!',
            'text' => 'Nilai siswa berhasil disimpan.'
        ];
    } else {
        $_SESSION['swal_alert'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'text' => 'Terjadi kesalahan sistem saat menyimpan nilai.'
        ];
    }

    // Redirect setelah submit agar alert tidak terulang saat refresh
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}

// 4. FILTER DAN PENCARIAN
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$filter_tugas   = isset($_GET['id_tugas']) ? (int)$_GET['id_tugas'] : 0;
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Ambil Daftar Kelas
$q_kelas_all = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = [];
if ($q_kelas_all) {
    while ($k = mysqli_fetch_assoc($q_kelas_all)) {
        $list_kelas[] = $k;
    }
}

// Ambil Daftar Tugas Milik Guru ini untuk Filter Dropdown
$q_tugas_guru = mysqli_query($conn, "SELECT id, judul_tugas FROM tugas WHERE id_guru = '$id_guru_login' OR nama_guru = '$nama_guru_login' ORDER BY id DESC");
$list_tugas_guru = [];
if ($q_tugas_guru) {
    while ($tg = mysqli_fetch_assoc($q_tugas_guru)) {
        $list_tugas_guru[] = $tg;
    }
}

// 5. QUERY UTAMA DAFTAR PENGUMPULAN TUGAS SISWA
$sql_jawaban = "SELECT pt.*, s.nama AS nama_siswa, s.nis, t.judul_tugas, t.mapel, k.nama_kelas 
                FROM pengumpulan_tugas pt
                JOIN siswa s ON pt.id_siswa = s.id
                JOIN tugas t ON pt.id_tugas = t.id
                LEFT JOIN kelas k ON t.id_kelas = k.id_kelas
                WHERE (t.id_guru = '$id_guru_login' OR t.nama_guru = '$nama_guru_login')";

if ($filter_kelas !== '') {
    $sql_jawaban .= " AND t.id_kelas = '$filter_kelas'";
}
if ($filter_tugas > 0) {
    $sql_jawaban .= " AND pt.id_tugas = '$filter_tugas'";
}
if ($search_keyword !== '') {
    $sql_jawaban .= " AND (s.nama LIKE '%$search_keyword%' OR s.nis LIKE '%$search_keyword%' OR t.judul_tugas LIKE '%$search_keyword%')";
}

$sql_jawaban .= " ORDER BY pt.tanggal_dikirim DESC";
$q_jawaban = mysqli_query($conn, $sql_jawaban);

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
    <title>Koreksi Tugas Siswa | SMART SCHOOL</title>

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

        /* 📚 CARD ITEM KOREKSI TUGAS */
        .koreksi-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #F1F5F9;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            padding: 18px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }

        .koreksi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.08);
            border-color: #E2E8F0;
        }

        .badge-status-dinilai {
            background: #ECFDF5;
            color: #059669;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-status-pending {
            background: #EFF6FF;
            color: #2563EB;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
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
            <i class="fi fi-rr-document-signed wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9.5px; padding: 4px 10px; border-radius: 6px;">
                    <i class="fi fi-rr-edit mr-1"></i> EVALUATION & GRADING
                </span>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <small style="font-size: 10.5px; opacity: 0.9;" class="mr-2"><i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y') ?></small>
                    <a href="<?= $base_url ?>dashboard.php" class="btn-back-mobile" title="Kembali ke Dashboard">
                        <i class="fi fi-rr-angle-right"></i>
                    </a>
                </div>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 16px;">
                <i class="fi fi-rr-document-signed mr-1"></i> Koreksi & Nilai Tugas
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 11px;">
                <i class="fi fi-rr-info mr-1"></i> Periksa berkas jawaban siswa dan berikan penilaian angka secara transparan.
            </p>
        </div>

        <!-- 💻 HEADER DESKTOP (TOMBOL KEMBALI DI KANAN) -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h2 style="font-weight:800; font-size:23px; margin:0; color:#0F172A;" class="d-flex align-items-center">
                        <i class="fi fi-rr-document-signed text-primary mr-2" style="font-size: 26px;"></i>Koreksi & Penilaian Tugas Siswa
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0" style="font-size: 12.5px;">
                        <i class="fi fi-rr-info mr-1"></i> Periksa lembar jawaban, unduh berkas lampiran, dan input nilai tugas siswa.
                    </p>
                </div>

                <a href="<?= $base_url ?>dashboard.php" class="btn-back-header" title="Kembali ke Dashboard">
                    <i class="fi fi-rr-angle-right"></i>
                </a>
            </div>
        </div>

        <!-- 🔍 FILTER KELAS, TUGAS, & PENCARIAN (FULL WIDTH & RAPI) -->
        <div class="mb-3">
            <form method="GET" action="" class="form-row align-items-center">
                <!-- Filter Kelas -->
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

                <!-- Filter Tugas -->
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-list"></i>
                        </span>
                        <select name="id_tugas" class="form-control-custom" onchange="this.form.submit()">
                            <option value="0">-- Semua Tugas --</option>
                            <?php foreach ($list_tugas_guru as $tg): ?>
                                <option value="<?= $tg['id'] ?>" <?= ($filter_tugas == $tg['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tg['judul_tugas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Input Pencarian Nama/NIS -->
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

        <!-- 📚 GRID KARTU KOREKSI TUGAS -->
        <div class="row">
            <?php if ($q_jawaban && mysqli_num_rows($q_jawaban) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($q_jawaban)):
                    $is_graded = (isset($row['nilai']) && $row['nilai'] !== '' && $row['nilai'] !== null);
                    $file_url  = "../../uploads/jawaban_tugas/" . $row['file_jawaban'];
                ?>
                    <div class="col-12 col-md-6 col-lg-4 mb-3">
                        <div class="koreksi-card">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <?php if ($is_graded): ?>
                                        <span class="badge-status-dinilai">
                                            <i class="fi fi-rr-check-circle"></i> Sudah Dinilai
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-status-pending">
                                            <i class="fi fi-rr-time-fast"></i> Sedang Dikoreksi
                                        </span>
                                    <?php endif; ?>

                                    <span class="badge px-2 py-1 font-weight-bold badge-solid-kelas">
                                        <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($row['nama_kelas'] ?? 'Umum') ?>
                                    </span>
                                </div>

                                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14.5px; line-height: 1.35;">
                                    <?= htmlspecialchars($row['nama_siswa']) ?>
                                </h6>
                                <small class="text-muted font-weight-bold d-block mb-2" style="font-size: 11px;">
                                    <i class="fi fi-rr-id-card mr-1"></i> NIS: <?= htmlspecialchars($row['nis']) ?>
                                </small>

                                <div class="p-2.5 rounded-12 mb-2" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: 10px;">
                                    <small class="text-primary font-weight-bold d-block text-truncate" style="font-size: 12px;">
                                        <i class="fi fi-rr-document mr-1"></i> <?= htmlspecialchars($row['judul_tugas']) ?>
                                    </small>
                                    <small class="text-muted d-block mt-1" style="font-size: 10.5px;">
                                        <i class="fi fi-rr-clock mr-1"></i> Dikirim: <?= date('d M Y, H:i', strtotime($row['tanggal_dikirim'])) ?>
                                    </small>
                                </div>

                                <?php if (!empty($row['catatan_siswa'])): ?>
                                    <p class="text-muted font-weight-semibold mb-2" style="font-size: 11.5px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; background: #FFF7ED; padding: 8px 10px; border-radius: 8px; border: 1px solid #FFEDD5;">
                                        <i>"<?= htmlspecialchars($row['catatan_siswa']) ?>"</i>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="pt-2 border-top mt-2">
                                <!-- TOMBOL VIEW & UNDUH BERKAS -->
                                <div class="mb-3">
                                    <?php if (!empty($row['file_jawaban'])): ?>
                                        <div class="d-flex" style="gap: 6px;">
                                            <!-- TOMBOL VIEW / PREVIEW -->
                                            <a href="<?= $file_url ?>" target="_blank" class="btn btn-light flex-fill font-weight-bold" style="border-radius:8px; font-size:11.5px; background:#EFF6FF; color:#2563EB; border: 1px solid #BFDBFE;">
                                                <i class="fi fi-rr-eye mr-1"></i> Lihat Berkas
                                            </a>
                                            <!-- TOMBOL UNDUH / DOWNLOAD -->
                                            <a href="<?= $file_url ?>" download class="btn btn-light flex-fill font-weight-bold" style="border-radius:8px; font-size:11.5px; background:#F1F5F9; color:#0F172A; border: 1px solid #E2E8F0;">
                                                <i class="fi fi-rr-download mr-1"></i> Unduh
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <button disabled class="btn btn-light btn-block font-weight-bold text-muted" style="border-radius:8px; font-size:11.5px;">
                                            <i class="fi fi-rr-text mr-1"></i> Tanpa Berkas Lampiran
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <!-- FORM SIMPAN / INPUT NILAI GURU -->
                                <form action="" method="POST" class="d-flex align-items-center" style="gap: 8px;">
                                    <input type="hidden" name="id_pengumpulan" value="<?= $row['id'] ?>">
                                    <input type="number" min="0" max="100" name="nilai" class="form-control text-center font-weight-bold" style="border-radius: 10px; font-size: 13.5px; height: 42px; background: #F8FAFC; border: 1px solid #CBD5E1;" value="<?= htmlspecialchars($row['nilai'] ?? '') ?>" placeholder="0 - 100" required>

                                    <button type="submit" name="simpan_nilai" class="btn btn-primary font-weight-bold px-3 btn-solid-blue" style="border-radius: 10px; height: 42px; font-size: 12px; white-space: nowrap;">
                                        <i class="fi fi-rr-disk mr-1"></i> Simpan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="bg-white rounded-lg p-5 text-center shadow-sm border" style="border-radius: 18px !important;">
                        <i class="fi fi-rr-document-signed text-muted mb-2" style="font-size: 40px; opacity: 0.3;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Belum Ada Jawaban Tugas Siswa</h6>
                        <p class="text-muted small mb-0" style="font-size: 11.5px;">Siswa belum mengunggah lembar jawaban untuk filter kriteria ini.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- 📱 BOTTOM NAV MOBILE WARNA-WARNI DENGAN BADGES UNREAD CHAT -->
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