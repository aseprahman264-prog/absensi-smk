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

// 3. OTOMATIS CEK / BUAT TABEL TUGAS
$cek_tabel_tugas = mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS `tugas` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `id_guru` VARCHAR(50) DEFAULT NULL,
      `nama_guru` VARCHAR(250) DEFAULT NULL,
      `mapel` VARCHAR(100) DEFAULT NULL,
      `id_kelas` VARCHAR(50) DEFAULT NULL,
      `judul_tugas` VARCHAR(255) NOT NULL,
      `tipe` ENUM('Tugas', 'Quiz', 'PR') DEFAULT 'Tugas',
      `deskripsi` TEXT DEFAULT NULL,
      `file_tugas` VARCHAR(255) DEFAULT NULL,
      `link_tugas` TEXT DEFAULT NULL,
      `deadline` DATETIME DEFAULT NULL,
      `tanggal_upload` DATETIME DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// 4. LOGIKA PROSES TAMBAH / EDIT / HAPUS TUGAS (PRG PATTERN REDIRECT)

// A. PROSES SIMPAN (TAMBAH & EDIT)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_tugas'])) {
    $action         = $_POST['action_tugas'];
    $id_tugas       = $_POST['id_tugas'] ?? '';
    $judul          = mysqli_real_escape_string($conn, $_POST['judul_tugas']);
    $tipe           = mysqli_real_escape_string($conn, $_POST['tipe']);
    $id_kelas       = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $mapel          = mysqli_real_escape_string($conn, $_POST['mapel']);
    $deskripsi      = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $link_tugas     = mysqli_real_escape_string($conn, $_POST['link_tugas']);
    $deadline       = mysqli_real_escape_string($conn, $_POST['deadline']);
    $tanggal_upload = date('Y-m-d H:i:s');

    // Handle Upload File
    $nama_file_db = $_POST['file_lama'] ?? '';
    if (isset($_FILES['file_tugas']) && $_FILES['file_tugas']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['file_tugas']['tmp_name'];
        $file_name = $_FILES['file_tugas']['name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'rar'];
        if (in_array($file_ext, $allowed)) {
            $new_filename = 'TUGAS_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
            $upload_dir   = '../../uploads/tugas/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                if (!empty($nama_file_db) && file_exists($upload_dir . $nama_file_db)) {
                    @unlink($upload_dir . $nama_file_db);
                }
                $nama_file_db = $new_filename;
            }
        }
    }

    if ($action === 'tambah') {
        $sql_simpan = "INSERT INTO tugas (id_guru, nama_guru, mapel, id_kelas, judul_tugas, tipe, deskripsi, file_tugas, link_tugas, deadline, tanggal_upload) 
                       VALUES ('$id_guru_login', '$nama_guru_login', '$mapel', '$id_kelas', '$judul', '$tipe', '$deskripsi', '$nama_file_db', '$link_tugas', '$deadline', '$tanggal_upload')";
        if (mysqli_query($conn, $sql_simpan)) {
            $_SESSION['swal_alert'] = [
                'type' => 'success',
                'title' => 'Berhasil!',
                'text' => 'Tugas / Quiz baru berhasil dipublikasikan.'
            ];
        } else {
            $_SESSION['swal_alert'] = [
                'type' => 'error',
                'title' => 'Gagal!',
                'text' => 'Terjadi kesalahan sistem saat menyimpan tugas.'
            ];
        }
    } elseif ($action === 'edit' && !empty($id_tugas)) {
        $sql_update = "UPDATE tugas SET 
                        judul_tugas = '$judul', 
                        tipe = '$tipe', 
                        id_kelas = '$id_kelas', 
                        mapel = '$mapel', 
                        deskripsi = '$deskripsi', 
                        file_tugas = '$nama_file_db', 
                        link_tugas = '$link_tugas', 
                        deadline = '$deadline' 
                       WHERE id = '$id_tugas' AND (id_guru = '$id_guru_login' OR nama_guru = '$nama_guru_login')";
        if (mysqli_query($conn, $sql_update)) {
            $_SESSION['swal_alert'] = [
                'type' => 'success',
                'title' => 'Berhasil!',
                'text' => 'Data tugas berhasil diperbarui.'
            ];
        } else {
            $_SESSION['swal_alert'] = [
                'type' => 'error',
                'title' => 'Gagal!',
                'text' => 'Gagal memperbarui data tugas.'
            ];
        }
    }

    header("Location: " . $current_page);
    exit;
}

// B. PROSES HAPUS TUGAS
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $q_f = mysqli_query($conn, "SELECT file_tugas FROM tugas WHERE id = '$id_hapus' AND (id_guru = '$id_guru_login' OR nama_guru = '$nama_guru_login')");
    if ($q_f && mysqli_num_rows($q_f) > 0) {
        $df = mysqli_fetch_assoc($q_f);
        if (!empty($df['file_tugas']) && file_exists('../../uploads/tugas/' . $df['file_tugas'])) {
            @unlink('../../uploads/tugas/' . $df['file_tugas']);
        }
        mysqli_query($conn, "DELETE FROM tugas WHERE id = '$id_hapus'");
        $_SESSION['swal_alert'] = [
            'type' => 'success',
            'title' => 'Terhapus!',
            'text' => 'Tugas / Quiz berhasil dihapus.'
        ];
    }
    header("Location: " . $current_page);
    exit;
}

// 5. FILTER DAN PENCARIAN TUGAS
$filter_kelas = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Ambil Daftar Kelas
$q_kelas_all = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = [];
if ($q_kelas_all) {
    while ($k = mysqli_fetch_assoc($q_kelas_all)) {
        $list_kelas[] = $k;
    }
}

// Query Utama Tugas Guru Login
$sql_tugas = "SELECT t.*, k.nama_kelas 
              FROM tugas t 
              LEFT JOIN kelas k ON t.id_kelas = k.id_kelas 
              WHERE (t.id_guru = '$id_guru_login' OR t.nama_guru = '$nama_guru_login')";

if ($filter_kelas !== '') {
    $sql_tugas .= " AND t.id_kelas = '$filter_kelas'";
}
if ($search_keyword !== '') {
    $sql_tugas .= " AND (t.judul_tugas LIKE '%$search_keyword%' OR t.deskripsi LIKE '%$search_keyword%')";
}

$sql_tugas .= " ORDER BY t.id DESC";
$query_tugas = mysqli_query($conn, $sql_tugas);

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
    <title>Tugas & Quiz | SMART SCHOOL</title>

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

        /* 📚 CARD ITEM TUGAS & QUIZ */
        .tugas-card {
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

        .tugas-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.08);
            border-color: #E2E8F0;
        }

        .badge-type {
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .type-tugas {
            background: #EDE9FE;
            color: #6D28D9;
        }

        .type-quiz {
            background: #FEF3C7;
            color: #B45309;
        }

        .type-pr {
            background: #E0E7FF;
            color: #3730A3;
        }

        /* 🎨 BADGE & BUTTON SOLID COLORS */
        .btn-solid-blue {
            background: #2563EB !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
        }

        .btn-solid-warning {
            background: #F59E0B !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.25);
        }

        .btn-solid-danger {
            background: #EF4444 !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25);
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

        /* 🔔 CUSTOM SWEETALERT MODEREN & TOMBOL SIMETRIS SAMA BESAR */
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

        .swal2-actions button.swal2-confirm,
        .swal2-actions button.swal2-cancel {
            flex: 1 !important;
            min-width: 0 !important;
            margin: 0 !important;
            border-radius: 10px !important;
            padding: 10px 0 !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            text-align: center !important;
            box-shadow: none !important;
        }

        .swal2-actions button.swal2-confirm {
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
        }

        .swal2-actions button.swal2-cancel {
            background-color: #94A3B8 !important;
            color: #FFFFFF !important;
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
            <i class="fi fi-rr-form wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9.5px; padding: 4px 10px; border-radius: 6px;">
                    <i class="fi fi-rr-edit mr-1"></i> ASSIGNMENTS & QUIZ
                </span>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <small style="font-size: 10.5px; opacity: 0.9;" class="mr-2"><i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y') ?></small>
                    <a href="<?= $base_url ?>dashboard.php" class="btn-back-mobile" title="Kembali ke Dashboard">
                        <i class="fi fi-rr-angle-right"></i>
                    </a>
                </div>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 16px;">
                <i class="fi fi-rr-form mr-1"></i> Tugas & Quiz Siswa
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 11px;">
                <i class="fi fi-rr-info mr-1"></i> Berikan tugas harian, PR, atau kuis evaluasi kelas.
            </p>
        </div>

        <!-- 💻 HEADER DESKTOP (TOMBOL KEMBALI DI KANAN) -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h2 style="font-weight:800; font-size:23px; margin:0; color:#0F172A;">
                        <i class="fi fi-rr-form text-primary mr-2"></i>Tugas / Quiz Guru
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0" style="font-size: 12.5px;">
                        <i class="fi fi-rr-info mr-1"></i> Kelola instruksi penugasan harian, latihan, dan batas waktu pengumpulan siswa.
                    </p>
                </div>

                <div class="d-flex align-items-center" style="gap: 10px;">
                    <button type="button" class="btn btn-primary font-weight-bold px-3 py-2 btn-solid-blue" style="border-radius: 10px; font-size: 12.5px;" onclick="openModalTambah()">
                        <i class="fi fi-rr-plus mr-1"></i> Buat Tugas Baru
                    </button>
                    <a href="<?= $base_url ?>dashboard.php" class="btn-back-header" title="Kembali ke Dashboard">
                        <i class="fi fi-rr-angle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- TOMBOL TAMBAH MOBILE -->
        <div class="mobile-only-view mb-3">
            <button type="button" class="btn btn-primary btn-block font-weight-bold py-2 btn-solid-blue" style="border-radius: 10px; font-size: 12.5px;" onclick="openModalTambah()">
                <i class="fi fi-rr-plus mr-1"></i> Buat Tugas Baru
            </button>
        </div>

        <!-- 🔍 FILTER KELAS & SEARCH (BERDAMPINGAN DENGAN INPUT MELEBAR FULL 100%) -->
        <div class="mb-3">
            <form method="GET" action="" class="form-row align-items-center">
                <!-- Filter Kelas (50% Mobile) -->
                <div class="col-6 col-md-4 mb-2 mb-md-0">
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

                <!-- Input Pencarian (50% Mobile) -->
                <div class="col-6 col-md-6 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-search"></i>
                        </span>
                        <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" class="form-control-custom" placeholder="Cari judul tugas...">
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

        <!-- 📚 GRID KARTU TUGAS & QUIZ -->
        <div class="row">
            <?php if ($query_tugas && mysqli_num_rows($query_tugas) > 0): ?>
                <?php while ($t = mysqli_fetch_assoc($query_tugas)):
                    $tipe = $t['tipe'] ?? 'Tugas';
                    $type_class = ($tipe == 'Quiz') ? 'type-quiz' : (($tipe == 'PR') ? 'type-pr' : 'type-tugas');
                    $type_icon  = ($tipe == 'Quiz') ? 'fi-rr-interrogation' : 'fi-rr-edit';

                    // Cek deadline
                    $deadline_ts = !empty($t['deadline']) ? strtotime($t['deadline']) : null;
                    $is_expired  = ($deadline_ts && $deadline_ts < time());
                    $dl_fmt      = $deadline_ts ? date('d M Y, H:i', $deadline_ts) : 'Tanpa Tenggat';
                ?>
                    <div class="col-12 col-md-6 col-lg-4 mb-3">
                        <div class="tugas-card">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge-type <?= $type_class ?>">
                                        <i class="fi <?= $type_icon ?>"></i> <?= htmlspecialchars($tipe) ?>
                                    </span>
                                    <span class="badge px-2 py-1 font-weight-bold badge-solid-kelas">
                                        <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($t['nama_kelas'] ?? 'Umum') ?>
                                    </span>
                                </div>

                                <h6 class="font-weight-bold text-dark mb-2" style="font-size: 14.5px; line-height: 1.35;">
                                    <?= htmlspecialchars($t['judul_tugas']) ?>
                                </h6>

                                <p class="text-muted font-weight-semibold mb-2" style="font-size: 11.5px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4;">
                                    <?= htmlspecialchars($t['deskripsi'] ?: 'Tidak ada instruksi khusus.') ?>
                                </p>
                            </div>

                            <div class="pt-2 border-top mt-2">
                                <!-- DEADLINE BADGE -->
                                <div class="d-flex align-items-center justify-content-between mb-2 text-muted" style="font-size: 11px;">
                                    <span><i class="fi fi-rr-book-alt mr-1 text-primary"></i> <?= htmlspecialchars($t['mapel'] ?: $mapel_guru) ?></span>
                                    <span class="font-weight-bold <?= $is_expired ? 'text-danger' : 'text-primary' ?>">
                                        <i class="fi fi-rr-clock mr-1"></i> <?= $dl_fmt ?>
                                    </span>
                                </div>

                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <?php if (!empty($t['file_tugas'])): ?>
                                        <a href="../../uploads/tugas/<?= $t['file_tugas'] ?>" target="_blank" class="btn btn-sm flex-fill font-weight-bold btn-solid-blue" style="border-radius:8px; font-size:11.5px; padding: 7px 10px;">
                                            <i class="fi fi-rr-download mr-1"></i> Unduh File
                                        </a>
                                    <?php elseif (!empty($t['link_tugas'])): ?>
                                        <a href="<?= $t['link_tugas'] ?>" target="_blank" class="btn btn-sm flex-fill font-weight-bold btn-solid-blue" style="border-radius:8px; font-size:11.5px; padding: 7px 10px;">
                                            <i class="fi fi-rr-link mr-1"></i> Buka Link
                                        </a>
                                    <?php else: ?>
                                        <button disabled class="btn btn-light btn-sm flex-fill font-weight-bold text-muted" style="border-radius:8px; font-size:11.5px;">
                                            <i class="fi fi-rr-text mr-1"></i> Teks Saja
                                        </button>
                                    <?php endif; ?>

                                    <!-- EDIT & HAPUS TOMBOL SOLID -->
                                    <button type="button" class="btn btn-sm btn-solid-warning" style="border-radius:8px; padding: 7px 11px;" onclick='openModalEdit(<?= json_encode($t) ?>)' title="Edit Tugas">
                                        <i class="fi fi-rr-edit"></i>
                                    </button>

                                    <button type="button" class="btn btn-sm btn-solid-danger" style="border-radius:8px; padding: 7px 11px;" onclick="konfirmasiHapus(<?= $t['id'] ?>)" title="Hapus Tugas">
                                        <i class="fi fi-rr-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="bg-white rounded-lg p-5 text-center shadow-sm border" style="border-radius: 18px !important;">
                        <i class="fi fi-rr-form text-muted mb-2" style="font-size: 40px; opacity: 0.3;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Belum Ada Tugas / Quiz</h6>
                        <p class="text-muted small mb-0" style="font-size: 11.5px;">Klik tombol "Buat Tugas Baru" untuk menambahkan penugasan siswa.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- 🛠️ MODAL FORM TAMBAH / EDIT TUGAS -->
    <div class="modal fade" id="modalTugas" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalTugasTitle" style="font-size: 16px;">
                        <i class="fi fi-rr-form text-primary mr-1"></i> Buat Tugas / Quiz Baru
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action_tugas" id="action_tugas" value="tambah">
                        <input type="hidden" name="id_tugas" id="id_tugas" value="">
                        <input type="hidden" name="file_lama" id="file_lama" value="">

                        <div class="row">
                            <div class="col-8 form-group mb-2">
                                <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-text mr-1"></i> Judul Penugasan <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="judul_tugas" id="judul_tugas" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;" required placeholder="Contoh: Latihan Soal Bab 1">
                            </div>
                            <div class="col-4 form-group mb-2">
                                <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-list mr-1"></i> Kategori
                                </label>
                                <select name="tipe" id="tipe" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;">
                                    <option value="Tugas">Tugas</option>
                                    <option value="Quiz">Quiz</option>
                                    <option value="PR">PR</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas Tujuan <span class="text-danger">*</span>
                                </label>
                                <select name="id_kelas" id="id_kelas" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;" required>
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($list_kelas as $k): ?>
                                        <option value="<?= $k['id_kelas'] ?>">Kelas <?= htmlspecialchars($k['nama_kelas']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-book-alt mr-1"></i> Mata Pelajaran
                                </label>
                                <input type="text" name="mapel" id="mapel" value="<?= htmlspecialchars($mapel_guru) ?>" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;">
                            </div>
                        </div>

                        <div class="form-group mb-2">
                            <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-clock mr-1"></i> Batas Waktu (Deadline Tanggal & Jam) <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local" name="deadline" id="deadline" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;" required>
                        </div>

                        <div class="form-group mb-2">
                            <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-align-left mr-1"></i> Instruksi / Catatan Pengerjaan
                            </label>
                            <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control font-weight-semibold" style="border-radius: 10px; font-size: 13px;" placeholder="Penjelasan mengenai cara pengerjaan tugas..."></textarea>
                        </div>

                        <div class="form-group mb-2">
                            <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-file-upload mr-1"></i> Upload File Lampiran (PDF, DOC, PPT, ZIP)
                            </label>
                            <input type="file" name="file_tugas" id="file_tugas" class="form-control-file font-weight-semibold" style="font-size: 12px;">
                            <small class="text-muted d-block mt-1" style="font-size: 10.5px;" id="info_file_lama"></small>
                        </div>

                        <div class="form-group mb-0">
                            <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-link mr-1"></i> Atau Link Google Form / Quizizz / Drive
                            </label>
                            <input type="url" name="link_tugas" id="link_tugas" class="form-control font-weight-semibold" style="border-radius: 10px; font-size: 13px;" placeholder="https://forms.google.com/...">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light font-weight-bold" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">
                            <i class="fi fi-rr-cross-small mr-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary font-weight-bold btn-solid-blue" style="border-radius: 10px; font-size: 12px;">
                            <i class="fi fi-rr-disk mr-1"></i> Simpan Tugas
                        </button>
                    </div>
                </form>
            </div>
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

        function openModalTambah() {
            $('#action_tugas').val('tambah');
            $('#id_tugas').val('');
            $('#file_lama').val('');
            $('#judul_tugas').val('');
            $('#tipe').val('Tugas');
            $('#id_kelas').val('');
            $('#deadline').val('');
            $('#deskripsi').val('');
            $('#link_tugas').val('');
            $('#info_file_lama').text('');
            $('#modalTugasTitle').html('<i class="fi fi-rr-form text-primary mr-1"></i> Buat Tugas / Quiz Baru');
            $('#modalTugas').modal('show');
        }

        function openModalEdit(data) {
            $('#action_tugas').val('edit');
            $('#id_tugas').val(data.id);
            $('#file_lama').val(data.file_tugas || '');
            $('#judul_tugas').val(data.judul_tugas);
            $('#tipe').val(data.tipe || 'Tugas');
            $('#id_kelas').val(data.id_kelas);
            $('#mapel').val(data.mapel || '');

            // Format datetime-local (YYYY-MM-DDTHH:MM)
            if (data.deadline) {
                var dt = new Date(data.deadline);
                dt.setMinutes(dt.getMinutes() - dt.getTimezoneOffset());
                var formattedDt = dt.toISOString().slice(0, 16);
                $('#deadline').val(formattedDt);
            } else {
                $('#deadline').val('');
            }

            $('#deskripsi').val(data.deskripsi || '');
            $('#link_tugas').val(data.link_tugas || '');

            if (data.file_tugas) {
                $('#info_file_lama').text('File saat ini: ' + data.file_tugas + ' (Biarkan kosong jika tidak diganti)');
            } else {
                $('#info_file_lama').text('');
            }

            $('#modalTugasTitle').html('<i class="fi fi-rr-edit text-warning mr-1"></i> Edit Data Tugas / Quiz');
            $('#modalTugas').modal('show');
        }

        function konfirmasiHapus(id) {
            Swal.fire({
                title: 'Hapus Tugas / Quiz?',
                text: "Penugasan beserta file lampiran akan dihapus secara permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal-compact-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '<?= $current_page ?>?hapus=' + id;
                }
            });
        }
    </script>
</body>

</html>