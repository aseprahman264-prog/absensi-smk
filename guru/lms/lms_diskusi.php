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

// 3. OTOMATIS CEK / BUAT TABEL DISKUSI & BALASAN DISKUSI
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS `lms_diskusi` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `id_guru` VARCHAR(50) DEFAULT NULL,
      `nama_pengirim` VARCHAR(250) NOT NULL,
      `role_pengirim` ENUM('guru', 'siswa') DEFAULT 'guru',
      `mapel` VARCHAR(100) DEFAULT NULL,
      `id_kelas` VARCHAR(50) DEFAULT NULL,
      `judul_diskusi` VARCHAR(255) NOT NULL,
      `isi_diskusi` TEXT NOT NULL,
      `file_lampiran` VARCHAR(255) DEFAULT NULL,
      `tanggal_post` DATETIME DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS `lms_diskusi_balasan` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `id_diskusi` INT(11) NOT NULL,
      `id_user` VARCHAR(50) DEFAULT NULL,
      `nama_pengirim` VARCHAR(250) NOT NULL,
      `role_pengirim` ENUM('guru', 'siswa') DEFAULT 'guru',
      `pesan` TEXT NOT NULL,
      `tanggal_balas` DATETIME DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// 4. LOGIKA PROSES SIMPAN TOPIK & BALASAN DISKUSI (POST-REDIRECT-GET PATTERN)

// A. TAMBAH TOPIK DISKUSI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_diskusi'])) {
    $judul       = mysqli_real_escape_string($conn, $_POST['judul_diskusi']);
    $id_kelas    = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $mapel       = mysqli_real_escape_string($conn, $_POST['mapel']);
    $isi_diskusi = mysqli_real_escape_string($conn, $_POST['isi_diskusi']);
    $tgl_post    = date('Y-m-d H:i:s');

    // Handle Upload File Lampiran
    $nama_file_db = '';
    if (isset($_FILES['file_lampiran']) && $_FILES['file_lampiran']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['file_lampiran']['tmp_name'];
        $file_name = $_FILES['file_lampiran']['name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'jpg', 'png'];
        if (in_array($file_ext, $allowed)) {
            $new_filename = 'DISKUSI_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
            $upload_dir   = '../../uploads/diskusi/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                $nama_file_db = $new_filename;
            }
        }
    }

    $sql_simpan = "INSERT INTO lms_diskusi (id_guru, nama_pengirim, role_pengirim, mapel, id_kelas, judul_diskusi, isi_diskusi, file_lampiran, tanggal_post) 
                   VALUES ('$id_guru_login', '$nama_guru_login', 'guru', '$mapel', '$id_kelas', '$judul', '$isi_diskusi', '$nama_file_db', '$tgl_post')";
    if (mysqli_query($conn, $sql_simpan)) {
        $_SESSION['swal_alert'] = [
            'type' => 'success',
            'title' => 'Berhasil!',
            'text' => 'Topik diskusi baru berhasil dibuat.'
        ];
    } else {
        $_SESSION['swal_alert'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'text' => 'Terjadi kesalahan sistem saat membuat diskusi.'
        ];
    }

    header("Location: " . $current_page);
    exit;
}

// B. KIRIM BALASAN DISKUSI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_balasan'])) {
    $id_diskusi = (int)$_POST['id_diskusi'];
    $pesan      = mysqli_real_escape_string($conn, $_POST['pesan_balasan']);
    $tgl_balas  = date('Y-m-d H:i:s');

    if (!empty($pesan) && $id_diskusi > 0) {
        $sql_balas = "INSERT INTO lms_diskusi_balasan (id_diskusi, id_user, nama_pengirim, role_pengirim, pesan, tanggal_balas) 
                      VALUES ('$id_diskusi', '$id_guru_login', '$nama_guru_login', 'guru', '$pesan', '$tgl_balas')";
        if (mysqli_query($conn, $sql_balas)) {
            $_SESSION['swal_alert'] = [
                'type' => 'success',
                'title' => 'Terkirim!',
                'text' => 'Tanggapan Anda berhasil ditambahkan.'
            ];
        }
    }

    header("Location: " . $current_page . "?detail=" . $id_diskusi);
    exit;
}

// C. PROSES HAPUS TOPIK DISKUSI
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $q_f = mysqli_query($conn, "SELECT file_lampiran FROM lms_diskusi WHERE id = '$id_hapus' AND id_guru = '$id_guru_login'");
    if ($q_f && mysqli_num_rows($q_f) > 0) {
        $df = mysqli_fetch_assoc($q_f);
        if (!empty($df['file_lampiran']) && file_exists('../../uploads/diskusi/' . $df['file_lampiran'])) {
            @unlink('../../uploads/diskusi/' . $df['file_lampiran']);
        }
        mysqli_query($conn, "DELETE FROM lms_diskusi WHERE id = '$id_hapus'");
        mysqli_query($conn, "DELETE FROM lms_diskusi_balasan WHERE id_diskusi = '$id_hapus'");
        $_SESSION['swal_alert'] = [
            'type' => 'success',
            'title' => 'Terhapus!',
            'text' => 'Topik diskusi berhasil dihapus.'
        ];
    }
    header("Location: " . $current_page);
    exit;
}

// 5. FILTER DAN PENCARIAN DISKUSI
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$detail_id      = isset($_GET['detail']) ? (int)$_GET['detail'] : 0;

// Ambil Daftar Kelas
$q_kelas_all = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = [];
if ($q_kelas_all) {
    while ($k = mysqli_fetch_assoc($q_kelas_all)) {
        $list_kelas[] = $k;
    }
}

// Query Utama Forum Diskusi
$sql_diskusi = "SELECT d.*, k.nama_kelas, 
                (SELECT COUNT(*) FROM lms_diskusi_balasan b WHERE b.id_diskusi = d.id) as total_balasan 
                FROM lms_diskusi d 
                LEFT JOIN kelas k ON d.id_kelas = k.id_kelas 
                WHERE 1=1";

if ($filter_kelas !== '') {
    $sql_diskusi .= " AND d.id_kelas = '$filter_kelas'";
}
if ($search_keyword !== '') {
    $sql_diskusi .= " AND (d.judul_diskusi LIKE '%$search_keyword%' OR d.isi_diskusi LIKE '%$search_keyword%' OR d.nama_pengirim LIKE '%$search_keyword%')";
}

$sql_diskusi .= " ORDER BY d.id DESC";
$q_diskusi = mysqli_query($conn, $sql_diskusi);

// Detail Diskusi Aktif jika diklik
$detail_diskusi = null;
$list_balasan   = [];
if ($detail_id > 0) {
    $q_dt = mysqli_query($conn, "SELECT d.*, k.nama_kelas FROM lms_diskusi d LEFT JOIN kelas k ON d.id_kelas = k.id_kelas WHERE d.id = '$detail_id'");
    if ($q_dt && mysqli_num_rows($q_dt) > 0) {
        $detail_diskusi = mysqli_fetch_assoc($q_dt);

        $q_bl = mysqli_query($conn, "SELECT * FROM lms_diskusi_balasan WHERE id_diskusi = '$detail_id' ORDER BY tanggal_balas ASC");
        if ($q_bl) {
            while ($b = mysqli_fetch_assoc($q_bl)) {
                $list_balasan[] = $b;
            }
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
    <title>Forum Diskusi | SMART SCHOOL</title>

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

        /* 📚 CARD ITEM DISKUSI */
        .diskusi-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #F1F5F9;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            padding: 18px;
            transition: all 0.25s ease;
            margin-bottom: 14px;
        }

        .diskusi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.08);
            border-color: #E2E8F0;
        }

        .avatar-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #EFF6FF;
            color: #2563EB;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
            flex-shrink: 0;
        }

        .avatar-box-siswa {
            background: #F0FDF4;
            color: #10B981;
        }

        /* 🎨 BADGE & BUTTON SOLID COLORS */
        .btn-solid-blue {
            background: #2563EB !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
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
            <i class="fi fi-rr-comments wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9.5px; padding: 4px 10px; border-radius: 6px;">
                    <i class="fi fi-rr-comment-alt mr-1"></i> CLASS FORUM
                </span>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <small style="font-size: 10.5px; opacity: 0.9;" class="mr-2"><i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y') ?></small>
                    <a href="<?= $base_url ?>dashboard.php" class="btn-back-mobile" title="Kembali ke Dashboard">
                        <i class="fi fi-rr-angle-right"></i>
                    </a>
                </div>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 16px;">
                <i class="fi fi-rr-comments mr-1"></i> Forum Diskusi Kelas
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 11px;">
                <i class="fi fi-rr-info mr-1"></i> Ruang diskusi interaktif & tanya jawab materi pembelajaran.
            </p>
        </div>

        <!-- 💻 HEADER DESKTOP (TOMBOL KEMBALI DI KANAN) -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h2 style="font-weight:800; font-size:23px; margin:0; color:#0F172A;" class="d-flex align-items-center">
                        <i class="fi fi-rr-comments text-primary mr-2" style="font-size: 26px;"></i>Forum Diskusi Kelas
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0" style="font-size: 12.5px;">
                        <i class="fi fi-rr-info mr-1"></i> Wadah komunikasi interaktif, pembahasan soal, dan kolaborasi siswa.
                    </p>
                </div>

                <div class="d-flex align-items-center" style="gap: 10px;">
                    <button type="button" class="btn btn-primary font-weight-bold px-3 py-2 btn-solid-blue" style="border-radius: 10px; font-size: 12.5px;" onclick="openModalTambah()">
                        <i class="fi fi-rr-plus mr-1"></i> Buat Topik Diskusi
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
                <i class="fi fi-rr-plus mr-1"></i> Buat Topik Diskusi
            </button>
        </div>

        <!-- 🔍 FILTER KELAS & SEARCH (FULL WIDTH 100%) -->
        <div class="mb-3">
            <form method="GET" action="" class="form-row align-items-center">
                <!-- Filter Kelas -->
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

                <!-- Input Pencarian -->
                <div class="col-6 col-md-6 mb-2 mb-md-0">
                    <div class="input-group-custom">
                        <span class="icon-prefix">
                            <i class="fi fi-rr-search"></i>
                        </span>
                        <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" class="form-control-custom" placeholder="Cari topik / pembahasan...">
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

        <!-- 📚 DAFTAR TOPIK DISKUSI -->
        <?php if ($q_diskusi && mysqli_num_rows($q_diskusi) > 0): ?>
            <?php while ($d = mysqli_fetch_assoc($q_diskusi)):
                $is_owner = ($d['id_guru'] == $id_guru_login);
                $initial  = strtoupper(substr($d['nama_pengirim'], 0, 1));
                $is_guru  = ($d['role_pengirim'] === 'guru');
            ?>
                <div class="diskusi-card">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div class="d-flex align-items-center" style="gap: 12px;">
                            <div class="avatar-box <?= $is_guru ? '' : 'avatar-box-siswa' ?>">
                                <?= $initial ?>
                            </div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 14.5px;">
                                    <?= htmlspecialchars($d['nama_pengirim']) ?>
                                    <?php if ($is_guru): ?>
                                        <span class="badge badge-primary font-weight-bold ml-1" style="font-size: 9.5px; padding: 2px 7px;">Guru</span>
                                    <?php endif; ?>
                                </h6>
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="fi fi-rr-clock mr-1"></i> <?= date('d M Y, H:i', strtotime($d['tanggal_post'])) ?>
                                </small>
                            </div>
                        </div>

                        <span class="badge px-2.5 py-1 font-weight-bold badge-solid-kelas">
                            <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($d['nama_kelas'] ?? 'Umum') ?>
                        </span>
                    </div>

                    <h5 class="font-weight-bold text-dark mb-1" style="font-size: 15px; line-height: 1.4;">
                        <a href="?detail=<?= $d['id'] ?>" class="text-dark">
                            <?= htmlspecialchars($d['judul_diskusi']) ?>
                        </a>
                    </h5>

                    <p class="text-muted font-weight-semibold mb-3" style="font-size: 12px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.5;">
                        <?= htmlspecialchars($d['isi_diskusi']) ?>
                    </p>

                    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                        <div class="d-flex align-items-center" style="gap: 12px; font-size: 11.5px;">
                            <span class="text-primary font-weight-bold">
                                <i class="fi fi-rr-book-alt mr-1"></i> <?= htmlspecialchars($d['mapel'] ?: $mapel_guru) ?>
                            </span>
                            <span class="text-muted font-weight-bold">
                                <i class="fi fi-rr-comment-alt mr-1"></i> <?= $d['total_balasan'] ?> Balasan
                            </span>
                        </div>

                        <div class="d-flex align-items-center" style="gap: 6px;">
                            <a href="?detail=<?= $d['id'] ?>" class="btn btn-sm btn-solid-blue px-3 py-1.5 font-weight-bold" style="border-radius: 8px; font-size: 11.5px;">
                                <i class="fi fi-rr-comments mr-1"></i> Balas / Diskusi
                            </a>
                            <?php if ($is_owner): ?>
                                <button type="button" class="btn btn-sm btn-solid-danger py-1.5 px-2" style="border-radius: 8px;" onclick="konfirmasiHapus(<?= $d['id'] ?>)" title="Hapus Topik">
                                    <i class="fi fi-rr-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="bg-white rounded-lg p-5 text-center shadow-sm border" style="border-radius: 18px !important;">
                <i class="fi fi-rr-comments text-muted mb-2" style="font-size: 40px; opacity: 0.3;"></i>
                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Belum Ada Topik Diskusi</h6>
                <p class="text-muted small mb-0" style="font-size: 11.5px;">Klik tombol "Buat Topik Diskusi" untuk memulai pembahasan baru.</p>
            </div>
        <?php endif; ?>

    </div>

    <!-- 🛠️ MODAL FORM TAMBAH TOPIK DISKUSI -->
    <div class="modal fade" id="modalDiskusi" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark" style="font-size: 16px;">
                        <i class="fi fi-rr-comments text-primary mr-1"></i> Buat Topik Diskusi Baru
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action_diskusi" value="tambah">

                        <div class="form-group mb-2">
                            <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-text mr-1"></i> Judul Topik Diskusi <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="judul_diskusi" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;" required placeholder="Contoh: Pembahasan Soal Latihan Bab 3">
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas Tujuan <span class="text-danger">*</span>
                                </label>
                                <select name="id_kelas" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;" required>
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
                                <input type="text" name="mapel" value="<?= htmlspecialchars($mapel_guru) ?>" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 13px;">
                            </div>
                        </div>

                        <div class="form-group mb-2">
                            <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-align-left mr-1"></i> Isi Pesan / Pertanyaan Pemantik <span class="text-danger">*</span>
                            </label>
                            <textarea name="isi_diskusi" rows="4" class="form-control font-weight-semibold" style="border-radius: 10px; font-size: 13px;" required placeholder="Tuliskan pertanyaan atau deskripsi materi yang ingin didiskusikan..."></textarea>
                        </div>

                        <div class="form-group mb-0">
                            <label class="font-weight-bold text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-file-upload mr-1"></i> Lampiran File (PDF, Image, DOC)
                            </label>
                            <input type="file" name="file_lampiran" class="form-control-file font-weight-semibold" style="font-size: 12px;">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light font-weight-bold" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">
                            <i class="fi fi-rr-cross-small mr-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary font-weight-bold btn-solid-blue" style="border-radius: 10px; font-size: 12px;">
                            <i class="fi fi-rr-paper-plane mr-1"></i> Terbitkan Diskusi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 💬 MODAL DETAIL & TANGGAPAN DISKUSI -->
    <?php if ($detail_diskusi): ?>
        <div class="modal fade" id="modalDetailDiskusi" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title font-weight-bold text-dark" style="font-size: 16px;">
                            <i class="fi fi-rr-comments text-primary mr-1"></i> Detail Pembahasan Diskusi
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <!-- TOPIK UTAMA -->
                        <div class="bg-light p-3 rounded-12 mb-3" style="border: 1px solid #E2E8F0; border-radius: 12px;">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="font-weight-bold text-primary" style="font-size: 13px;">
                                    <i class="fi fi-rr-user mr-1"></i> <?= htmlspecialchars($detail_diskusi['nama_pengirim']) ?>
                                </span>
                                <small class="text-muted" style="font-size: 10.5px;">
                                    <?= date('d M Y, H:i', strtotime($detail_diskusi['tanggal_post'])) ?>
                                </small>
                            </div>
                            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 15px;"><?= htmlspecialchars($detail_diskusi['judul_diskusi']) ?></h6>
                            <p class="text-dark mb-0" style="font-size: 12.5px; line-height: 1.5;"><?= nl2br(htmlspecialchars($detail_diskusi['isi_diskusi'])) ?></p>

                            <?php if (!empty($detail_diskusi['file_lampiran'])): ?>
                                <div class="mt-2 pt-2 border-top">
                                    <a href="../../uploads/diskusi/<?= $detail_diskusi['file_lampiran'] ?>" target="_blank" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 6px; font-size: 11px;">
                                        <i class="fi fi-rr-download mr-1"></i> Unduh File Lampiran
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- LIST BALASAN -->
                        <h6 class="font-weight-bold text-dark mb-2" style="font-size: 13.5px;">
                            <i class="fi fi-rr-comment-alt text-warning mr-1"></i> Tanggapan (<?= count($list_balasan) ?>)
                        </h6>

                        <div style="max-height: 250px; overflow-y: auto;" class="mb-3 pr-1">
                            <?php if (!empty($list_balasan)): ?>
                                <?php foreach ($list_balasan as $bl):
                                    $bg_bl = ($bl['role_pengirim'] === 'guru') ? 'background: #EFF6FF; border-left: 3px solid #2563EB;' : 'background: #F8FAFC; border-left: 3px solid #CBD5E1;';
                                ?>
                                    <div class="p-2.5 mb-2 rounded-lg" style="<?= $bg_bl ?> border-radius: 8px; padding: 10px;">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <span class="font-weight-bold text-dark" style="font-size: 12px;">
                                                <?= htmlspecialchars($bl['nama_pengirim']) ?>
                                                <?php if ($bl['role_pengirim'] === 'guru'): ?>
                                                    <span class="badge badge-primary font-weight-bold ml-1" style="font-size: 8.5px;">Guru</span>
                                                <?php endif; ?>
                                            </span>
                                            <small class="text-muted" style="font-size: 9.5px;"><?= date('d M Y, H:i', strtotime($bl['tanggal_balas'])) ?></small>
                                        </div>
                                        <p class="mb-0 text-dark" style="font-size: 12px;"><?= nl2br(htmlspecialchars($bl['pesan'])) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted small text-center my-3" style="font-size: 11.5px;">Belum ada tanggapan. Jadilah yang pertama membalas!</p>
                            <?php endif; ?>
                        </div>

                        <!-- FORM BALAS -->
                        <form method="POST" action="">
                            <input type="hidden" name="id_diskusi" value="<?= $detail_diskusi['id'] ?>">
                            <div class="form-group mb-0">
                                <textarea name="pesan_balasan" rows="2" class="form-control font-weight-semibold" style="border-radius: 10px; font-size: 12.5px;" placeholder="Tuliskan tanggapan atau penjelasan Anda..." required></textarea>
                            </div>
                            <div class="text-right mt-2">
                                <button type="submit" name="kirim_balasan" class="btn btn-primary font-weight-bold btn-solid-blue px-3" style="border-radius: 8px; font-size: 12px;">
                                    <i class="fi fi-rr-paper-plane mr-1"></i> Kirim Balasan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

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

        // Otomatis Buka Modal Detail Diskusi Jika Ada Parameter GET 'detail'
        <?php if ($detail_diskusi): ?>
            $(document).ready(function() {
                $('#modalDetailDiskusi').modal('show');
            });
        <?php endif; ?>

        function openModalTambah() {
            $('#modalDiskusi').modal('show');
        }

        function konfirmasiHapus(id) {
            Swal.fire({
                title: 'Hapus Topik Diskusi?',
                text: "Diskusi dan seluruh balasan didalamnya akan dihapus permanen.",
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