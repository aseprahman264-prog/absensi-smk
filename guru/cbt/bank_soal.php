<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Jalur ke config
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
$base_url = "http://" . $_SERVER['HTTP_HOST'] . "/absensi/guru/";

// Ambil Data Guru Login
$q_guru = mysqli_query($conn, "SELECT id, nip, nama, mapel FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$d_guru = mysqli_fetch_assoc($q_guru);

$id_guru_login   = $d_guru['id'] ?? $id_user;
$nip_guru_login  = $d_guru['nip'] ?? '';
$nama_guru_login = $d_guru['nama'] ?? $_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Guru';
$mapel_guru_raw  = $d_guru['mapel'] ?? '';

// PARSING MAPEL GURU JADI ARRAY DROPDOWN TUNGGAL
$list_mapel_guru = [];
if (!empty($mapel_guru_raw)) {
    foreach (explode(',', $mapel_guru_raw) as $item_m) {
        $clean_m = trim($item_m);
        if (!empty($clean_m) && !in_array($clean_m, $list_mapel_guru)) {
            $list_mapel_guru[] = $clean_m;
        }
    }
}

// Hitung Unread Chat untuk Badge Navigasi
$q_unread = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan WHERE id_penerima = '$id_guru_login' AND (status_pesan = '0' OR status_pesan = 'unread')");
$d_unread = mysqli_fetch_assoc($q_unread);
$unread_count = isset($d_unread['total']) ? (int)$d_unread['total'] : 0;

// -----------------------------------------------------------------------------
// LOGIKA CRUD (CREATE, UPDATE, DELETE)
// -----------------------------------------------------------------------------

// A. CREATE PAKET MODUL UJIAN BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_buat_paket'])) {
    $judul_ujian   = trim($_POST['judul_ujian'] ?? '');
    $mapel         = trim($_POST['mapel'] ?? '');
    $kelas         = trim($_POST['kelas'] ?? '');
    $mode_ujian    = trim($_POST['mode_ujian'] ?? 'Pilihan Ganda');
    $durasi        = (int)($_POST['durasi'] ?? 90);
    $tanggal_ujian = trim($_POST['tanggal_ujian'] ?? date('Y-m-d'));

    if (!empty($judul_ujian) && !empty($mapel) && !empty($kelas)) {
        $q_ins = "INSERT INTO ujian (judul_ujian, mode_ujian, mapel, nama_guru, kelas, durasi, tanggal_ujian, status) 
                  VALUES ('$judul_ujian', '$mode_ujian', '$mapel', '$nama_guru_login', '$kelas', '$durasi', '$tanggal_ujian', 'Aktif')";
        if (mysqli_query($conn, $q_ins)) {
            $_SESSION['swal_alert'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Paket Modul Ujian Baru Berhasil Dibuat.'];
        } else {
            $_SESSION['swal_alert'] = ['type' => 'error', 'title' => 'Gagal!', 'text' => 'Gagal menyimpan ke database.'];
        }
    }
    header("Location: " . $current_page);
    exit;
}

// B. UPDATE PAKET MODUL UJIAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_update_paket'])) {
    $id_ujian_edit = (int)$_POST['id_ujian_edit'];
    $judul_ujian   = trim($_POST['judul_ujian'] ?? '');
    $mapel         = trim($_POST['mapel'] ?? '');
    $kelas         = trim($_POST['kelas'] ?? '');
    $mode_ujian    = trim($_POST['mode_ujian'] ?? 'Pilihan Ganda');
    $durasi        = (int)($_POST['durasi'] ?? 90);
    $tanggal_ujian = trim($_POST['tanggal_ujian'] ?? date('Y-m-d'));

    $q_upd = "UPDATE ujian SET 
              judul_ujian = '$judul_ujian', 
              mapel = '$mapel',
              kelas = '$kelas', 
              mode_ujian = '$mode_ujian', 
              durasi = '$durasi', 
              tanggal_ujian = '$tanggal_ujian' 
              WHERE id_ujian = '$id_ujian_edit'";

    if (mysqli_query($conn, $q_upd)) {
        $_SESSION['swal_alert'] = ['type' => 'success', 'title' => 'Berhasil!', 'text' => 'Paket Modul Ujian Berhasil Diperbarui.'];
    } else {
        $_SESSION['swal_alert'] = ['type' => 'error', 'title' => 'Gagal!', 'text' => 'Gagal memperbarui paket ujian.'];
    }
    header("Location: " . $current_page);
    exit;
}

// C. DELETE PAKET MODUL UJIAN BESERTA SOALNYA
if (isset($_GET['hapus_paket_id'])) {
    $id_paket_hapus = (int)$_GET['hapus_paket_id'];
    mysqli_query($conn, "DELETE FROM soal WHERE id_ujian = '$id_paket_hapus'");
    mysqli_query($conn, "DELETE FROM ujian WHERE id_ujian = '$id_paket_hapus'");

    $_SESSION['swal_alert'] = ['type' => 'success', 'title' => 'Terhapus!', 'text' => 'Paket Modul Ujian & Seluruh Soalnya Berhasil Dihapus.'];
    header("Location: " . $current_page);
    exit;
}

// D. DELETE SOAL INDIVIDUAL
if (isset($_GET['hapus_soal_id'])) {
    $id_hapus = (int)$_GET['hapus_soal_id'];
    $id_modul = (int)($_GET['id_modul'] ?? 0);
    $sql_del  = "DELETE FROM soal WHERE id_soal = '$id_hapus'";

    if (mysqli_query($conn, $sql_del)) {
        $_SESSION['swal_alert'] = ['type' => 'success', 'title' => 'Terhapus!', 'text' => 'Soal berhasil dihapus dari modul ujian.'];
    }
    header("Location: " . $current_page . ($id_modul > 0 ? "?view_modul=" . $id_modul : ""));
    exit;
}

// -----------------------------------------------------------------------------
// FILTER & QUERY DATA (READ)
// -----------------------------------------------------------------------------
$filter_mapel = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, trim($_GET['mapel'])) : '';
$search_q     = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';
$view_modul   = isset($_GET['view_modul']) ? (int)$_GET['view_modul'] : 0;

// List Mapel untuk Dropdown Filter
$list_mapel_filter = $list_mapel_guru;
$q_mapel_db = mysqli_query($conn, "SELECT DISTINCT mapel FROM ujian");
if ($q_mapel_db) {
    while ($m = mysqli_fetch_assoc($q_mapel_db)) {
        if (!empty($m['mapel'])) {
            foreach (explode(',', $m['mapel']) as $pdb) {
                $clean = trim($pdb);
                if (!empty($clean) && !in_array($clean, $list_mapel_filter)) $list_mapel_filter[] = $clean;
            }
        }
    }
}

// Query Utama Modul Ujian
$sql_modul = "SELECT u.*, 
              (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal,
              (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian AND s.jenis = 'Pilihan Ganda') as total_pg,
              (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian AND s.jenis = 'Essai') as total_essai
              FROM ujian u 
              WHERE 1=1";

if (!empty($nama_guru_login)) {
    $sql_modul .= " AND (u.nama_guru = '$nama_guru_login' OR u.mapel LIKE '%$mapel_guru_raw%')";
}
if ($filter_mapel !== '') {
    $sql_modul .= " AND u.mapel LIKE '%$filter_mapel%'";
}
if ($search_q !== '') {
    $sql_modul .= " AND (u.judul_ujian LIKE '%$search_q%' OR u.mapel LIKE '%$search_q%')";
}
$sql_modul .= " ORDER BY u.id_ujian DESC";
$q_modul = mysqli_query($conn, $sql_modul);

$list_modul = [];
$stat_kategori = [];

// SKEMA WARNA & ICON PER KATEGORI
$style_kategori = [
    'Ulangan Harian' => ['bg' => 'linear-gradient(135deg, #2563EB, #1D4ED8)', 'icon' => 'fi-rr-form', 'wm' => 'fi-rr-document'],
    'PAS / UAS'      => ['bg' => 'linear-gradient(135deg, #7C3AED, #6D28D9)', 'icon' => 'fi-rr-graduation-cap', 'wm' => 'fi-rr-award'],
    'PTS / UTS'      => ['bg' => 'linear-gradient(135deg, #059669, #047857)', 'icon' => 'fi-rr-bookmark', 'wm' => 'fi-rr-book-alt'],
    'Pilihan Ganda'  => ['bg' => 'linear-gradient(135deg, #0284C7, #0369A1)', 'icon' => 'fi-rr-list-check', 'wm' => 'fi-rr-checkbox'],
    'Essai'          => ['bg' => 'linear-gradient(135deg, #D97706, #B45309)', 'icon' => 'fi-rr-edit', 'wm' => 'fi-rr-feather'],
    'Campuran'       => ['bg' => 'linear-gradient(135deg, #EC4899, #BE185D)', 'icon' => 'fi-rr-layers', 'wm' => 'fi-rr-box'],
    'Umum'           => ['bg' => 'linear-gradient(135deg, #475569, #334155)', 'icon' => 'fi-rr-folder', 'wm' => 'fi-rr-folders']
];

if ($q_modul) {
    while ($row = mysqli_fetch_assoc($q_modul)) {
        $list_modul[] = $row;
        $judul = strtolower($row['judul_ujian']);
        $mode  = $row['mode_ujian'] ?? '';

        if (strpos($judul, 'harian') !== false || strpos($judul, 'uh') !== false || strpos($judul, 'tugas') !== false || strpos($judul, 'quiz') !== false || strpos($judul, 'kuis') !== false) {
            $kat = 'Ulangan Harian';
        } elseif (strpos($judul, 'pas') !== false || strpos($judul, 'uas') !== false || strpos($judul, 'akhir') !== false || strpos($judul, 'sumatif') !== false) {
            $kat = 'PAS / UAS';
        } elseif (strpos($judul, 'pts') !== false || strpos($judul, 'uts') !== false || strpos($judul, 'tengah') !== false) {
            $kat = 'PTS / UTS';
        } elseif (!empty($mode)) {
            $kat = $mode;
        } else {
            $kat = 'Umum';
        }

        if (!isset($stat_kategori[$kat])) {
            $stat_kategori[$kat] = ['total_modul' => 0, 'total_soal' => 0];
        }
        $stat_kategori[$kat]['total_modul'] += 1;
        $stat_kategori[$kat]['total_soal']  += (int)$row['total_soal'];
    }
}

// Detail Soal jika View Modul Aktif
$detail_modul = null;
$list_soal_detail = [];
if ($view_modul > 0) {
    $q_det_m = mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$view_modul'");
    $detail_modul = mysqli_fetch_assoc($q_det_m);

    if ($detail_modul) {
        $q_det_s = mysqli_query($conn, "SELECT * FROM soal WHERE id_ujian = '$view_modul' ORDER BY id_soal ASC");
        if ($q_det_s) {
            while ($s = mysqli_fetch_assoc($q_det_s)) {
                $list_soal_detail[] = $s;
            }
        }
    }
}

// Query Kelas untuk Dropdown Modal
$query_kelas_db = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_kelas_opt = [];
if ($query_kelas_db) {
    while ($k = mysqli_fetch_assoc($query_kelas_db)) {
        $list_kelas_opt[] = $k['nama_kelas'];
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
    <title>Bank Soal CBT | SMART SCHOOL</title>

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
            font-size: 13px;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 24px;
            width: calc(100% - 280px);
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .btn-back-header {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #FFFFFF;
            color: #1E293B;
            border: 1px solid #E2E8F0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
            transition: all 0.2s ease;
        }

        .btn-back-header:hover {
            background: #2563EB;
            color: #FFFFFF;
            border-color: #2563EB;
            transform: translateY(-2px);
        }

        .glass-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            border: 1px solid #F1F5F9;
        }

        .mobile-header-ppob {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 16px;
            padding: 16px 14px;
            color: white;
            margin-bottom: 14px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
            position: relative;
            overflow: hidden;
        }

        .cbt-card-mobile {
            background: white;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            border: 1px solid #F1F5F9;
        }

        .search-box-custom {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .search-box-custom i {
            position: absolute;
            left: 14px;
            color: #64748B;
            font-size: 14px;
            z-index: 5;
            pointer-events: none;
        }

        .search-box-custom .form-control {
            padding-left: 40px !important;
            border-radius: 12px;
            height: 42px;
            font-size: 12.5px;
            font-weight: 500;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            width: 100%;
        }

        .stat-card-luxury {
            border-radius: 14px;
            padding: 14px 16px;
            position: relative;
            overflow: hidden;
            color: #FFFFFF !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
            transition: all 0.2s ease;
            border: none;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-card-luxury:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.12);
        }

        .stat-card-luxury .wm-stat-icon {
            position: absolute;
            right: -10px;
            bottom: -12px;
            font-size: 68px;
            opacity: 0.18;
            color: #FFFFFF;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .stat-card-luxury .icon-box-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            position: relative;
            flex-shrink: 0;
        }

        .stat-card-luxury .badge-counter {
            position: absolute;
            top: -5px;
            right: -6px;
            background: #FFFFFF;
            color: #0F172A;
            font-size: 9.5px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 50px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .badge-solid-kelas {
            background: #0284C7 !important;
            color: #FFFFFF !important;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 600;
            padding: 4px 8px;
        }

        .badge-solid-mapel {
            background: #4338CA !important;
            color: #FFFFFF !important;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 600;
            padding: 4px 8px;
        }

        .badge-solid-soal {
            background: #059669 !important;
            color: #FFFFFF !important;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 600;
            padding: 4px 8px;
        }

        .badge-solid-tipe {
            background: #D97706 !important;
            color: #FFFFFF !important;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 600;
            padding: 4px 8px;
        }

        .badge-solid-kunci {
            background: #DB2777 !important;
            color: #FFFFFF !important;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 600;
            padding: 4px 8px;
        }

        .btn-solid-blue {
            background: #2563EB !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2);
        }

        .btn-solid-green {
            background: #059669 !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 2px 6px rgba(5, 150, 105, 0.2);
        }

        .btn-solid-warning {
            background: #F59E0B !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 2px 6px rgba(245, 158, 11, 0.2);
        }

        .btn-solid-danger {
            background: #EF4444 !important;
            color: #FFFFFF !important;
            border: none !important;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.2);
        }

        .btn-solid-secondary {
            background: #64748B !important;
            color: #FFFFFF !important;
            border: none !important;
        }

        /* TOMBOL AKSI RINGKAS & PAS */
        .btn-action-sm {
            padding: 4px 10px !important;
            border-radius: 7px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            transition: all 0.2s ease;
        }

        .btn-action-sm:hover {
            transform: translateY(-1px);
        }

        .table-custom-soal {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }

        .table-custom-soal thead th {
            background-color: #F8FAFC;
            color: #475569;
            font-weight: 700;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 12px 14px;
            border-bottom: 2px solid #E2E8F0;
        }

        .table-custom-soal tbody td {
            padding: 12px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #F1F5F9;
            font-size: 13px;
            color: #334155;
        }

        .table-custom-soal tbody tr:hover {
            background-color: #F8FAFC;
        }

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
            font-size: 16px !important;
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
                padding: 12px !important;
            }

            .desktop-only-table {
                display: none !important;
            }

            .mobile-only-list {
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
                font-size: 9.5px;
                font-weight: 600;
                text-decoration: none !important;
                transition: all 0.2s ease;
            }

            .nav-item-mobile i {
                font-size: 19px;
                margin-bottom: 2px;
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
                transform: translateY(-2px) scale(1.12);
            }
        }

        @media (min-width: 993px) {

            .mobile-only-header,
            .mobile-only-list,
            .bottom-nav {
                display: none !important;
            }

            .desktop-only-table {
                display: block !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- HEADER MOBILE -->
        <div class="mobile-only-header mobile-header-ppob">
            <i class="fi fi-rr-folder-tree" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; opacity: 0.15; color: #fff;"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">BANK SOAL PANEL</span>
                <small style="font-size: 9.5px; opacity: 0.85;"><i class="fi fi-rr-calendar mr-1"></i><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 16px;"><i class="fi fi-rr-folder-tree mr-1"></i> Kelola Bank Paket Soal</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Kelola daftar modul soal dan instrumen ujian.</p>
        </div>

        <!-- HEADER DESKTOP -->
        <div class="d-none d-lg-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 style="font-weight: 700; font-size: 21px; margin:0; color:#0F172A;" class="d-flex align-items-center">
                    <i class="fi fi-rr-folder-tree text-primary mr-2"></i>
                    <?= ($view_modul > 0 && $detail_modul) ? 'Daftar Soal: ' . htmlspecialchars($detail_modul['judul_ujian']) : 'Bank Paket & Modul Soal' ?>
                </h2>
                <p class="text-muted font-weight-normal small mb-0" style="font-size: 12px;">
                    <i class="fi fi-rr-info mr-1"></i>
                    <?= ($view_modul > 0 && $detail_modul) ? 'Mata Pelajaran: ' . htmlspecialchars($detail_modul['mapel']) . ' (Kelas ' . htmlspecialchars($detail_modul['kelas']) . ')' : 'Kelola paket soal ujian terstruktur berdasarkan modul pembelajaran.' ?>
                </p>
            </div>

            <div class="d-flex align-items-center" style="gap: 8px;">
                <?php if ($view_modul > 0): ?>
                    <a href="bank_soal.php" class="btn btn-solid-secondary px-3 py-2" style="border-radius: 10px; font-size: 12px;">
                        <i class="fi fi-rr-arrow-left mr-1"></i> Kembali ke Paket
                    </a>
                    <a href="input_soal.php?id=<?= $view_modul ?>" class="btn btn-solid-blue px-3 py-2" style="border-radius: 10px; font-size: 12px;">
                        <i class="fi fi-rr-plus mr-1"></i> Input Soal Paket Ini
                    </a>
                <?php else: ?>
                    <button type="button" class="btn btn-solid-green px-3 py-2" style="border-radius: 10px; font-size: 12px;" data-toggle="modal" data-target="#modalBuatPaketBaru">
                        <i class="fi fi-rr-add-document mr-1"></i> Buat Paket Ujian
                    </button>
                    <button type="button" class="btn btn-solid-blue px-3 py-2" style="border-radius: 10px; font-size: 12px;" onclick="openModalPilihModul()">
                        <i class="fi fi-rr-plus mr-1"></i> Input Soal Baru
                    </button>
                    <a href="cbt_guru.php" class="btn-back-header" title="Ke Modul Ujian CBT">
                        <i class="fi fi-rr-laptop"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- TOMBOL SELEKSI MOBILE -->
        <div class="mobile-only-list mb-3">
            <div class="d-flex" style="gap: 8px;">
                <button type="button" class="btn btn-solid-green btn-block py-2" style="border-radius: 10px; font-size: 12px;" data-toggle="modal" data-target="#modalBuatPaketBaru">
                    <i class="fi fi-rr-add-document mr-1"></i> Buat Paket Ujian
                </button>
                <button type="button" class="btn btn-solid-blue btn-block py-2 mt-0" style="border-radius: 10px; font-size: 12px;" onclick="openModalPilihModul()">
                    <i class="fi fi-rr-plus mr-1"></i> Input Soal Baru
                </button>
            </div>
        </div>

        <?php if ($view_modul == 0): ?>
            <!-- STATISTIK KATEGORI WARNA-WARNI + BADGE + WM ICON -->
            <?php if (!empty($stat_kategori)): ?>
                <div class="row mb-3">
                    <?php foreach ($stat_kategori as $kat_nama => $kat_val):
                        $cfg = $style_kategori[$kat_nama] ?? $style_kategori['Umum'];
                    ?>
                        <div class="col-6 col-md-3 mb-2">
                            <div class="stat-card-luxury" style="background: <?= $cfg['bg'] ?>;">
                                <i class="<?= $cfg['wm'] ?> wm-stat-icon"></i>
                                <div>
                                    <small class="d-block text-white-50 font-weight-medium" style="font-size: 9.5px; text-transform: uppercase; letter-spacing: 0.3px;">
                                        <?= htmlspecialchars($kat_nama) ?>
                                    </small>
                                    <h5 class="mb-0 font-weight-bold text-white" style="font-size: 17px; line-height: 1.2;">
                                        <?= $kat_val['total_modul'] ?> <small class="text-white-50 font-weight-normal" style="font-size: 11px;">Paket</small>
                                    </h5>
                                </div>
                                <div class="icon-box-badge">
                                    <i class="<?= $cfg['icon'] ?>"></i>
                                    <span class="badge-counter"><?= $kat_val['total_soal'] ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- FILTER DATA PAKET -->
            <div class="glass-card mb-3">
                <form method="GET" action="" class="row align-items-center">
                    <div class="col-12 col-md-5 mb-2 mb-md-0">
                        <div class="search-box-custom">
                            <i class="fi fi-rr-filter"></i>
                            <select name="mapel" class="form-control" onchange="this.form.submit()">
                                <option value="">-- Semua Mata Pelajaran --</option>
                                <?php foreach ($list_mapel_filter as $mp): ?>
                                    <option value="<?= htmlspecialchars($mp) ?>" <?= ($filter_mapel == $mp) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($mp) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-5 mb-2 mb-md-0">
                        <div class="search-box-custom">
                            <i class="fi fi-rr-search"></i>
                            <?php if ($filter_mapel !== ''): ?><input type="hidden" name="mapel" value="<?= htmlspecialchars($filter_mapel) ?>"><?php endif; ?>
                            <input type="text" name="q" value="<?= htmlspecialchars($search_q) ?>" class="form-control" placeholder="Cari judul paket / modul ujian...">
                        </div>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-solid-secondary btn-block" style="border-radius: 12px; height:42px; font-size:12px;">
                            <i class="fi fi-rr-search mr-1"></i> Cari
                        </button>
                    </div>
                </form>
            </div>

            <!-- TABEL DESKTOP DAFTAR PAKET UJIAN -->
            <div class="glass-card desktop-only-table mb-4">
                <?php if (!empty($list_modul)): ?>
                    <div class="table-responsive">
                        <table class="table table-custom-soal mb-0">
                            <thead>
                                <tr>
                                    <th width="40" class="text-center">No</th>
                                    <th>Judul Paket / Modul Ujian</th>
                                    <th>Mata Pelajaran</th>
                                    <th width="110" class="text-center">Kelas</th>
                                    <th width="180" class="text-center">Rincian Soal</th>
                                    <th width="140" class="text-center">Aksi Kelola</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1;
                                foreach ($list_modul as $m): ?>
                                    <tr>
                                        <td class="text-center font-weight-bold text-muted"><?= $no++ ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark" style="font-size: 13.5px; line-height: 1.3;">
                                                <i class="fi fi-rr-document-signed text-primary mr-1"></i> <?= htmlspecialchars($m['judul_ujian']) ?>
                                            </div>
                                            <div class="text-muted mt-1" style="font-size: 11.5px;">
                                                <span class="mr-2"><i class="fi fi-rr-clock text-warning mr-1"></i><b><?= (int)($m['durasi'] ?? 0) ?></b> Menit</span>
                                                <span><i class="fi fi-rr-calendar text-info mr-1"></i><?= date('d M Y', strtotime($m['tanggal_ujian'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-solid-mapel">
                                                <i class="fi fi-rr-book-alt mr-1"></i><?= htmlspecialchars($m['mapel']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-solid-kelas">
                                                <i class="fi fi-rr-graduation-cap mr-1"></i>Kls <?= htmlspecialchars($m['kelas']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-solid-soal">
                                                <i class="fi fi-rr-list-check mr-1"></i><b><?= $m['total_soal'] ?></b> Soal (<?= $m['total_pg'] ?> PG / <?= $m['total_essai'] ?> Essai)
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex align-items-center justify-content-center" style="gap: 4px;">
                                                <a href="bank_soal.php?view_modul=<?= $m['id_ujian'] ?>" class="btn btn-solid-blue btn-action-sm" title="Lihat Soal">
                                                    <i class="fi fi-rr-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-solid-warning btn-action-sm" title="Edit Paket" onclick='openModalEditPaket(<?= json_encode($m) ?>)'>
                                                    <i class="fi fi-rr-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-solid-danger btn-action-sm" title="Hapus Paket" onclick="konfirmasiHapusPaket(<?= $m['id_ujian'] ?>)">
                                                    <i class="fi fi-rr-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fi fi-rr-folder-search text-muted mb-2" style="font-size: 40px; opacity: 0.3;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">Tidak Ada Paket Modul Soal</h6>
                        <p class="text-muted small" style="font-size: 11.5px;">Klik tombol "Buat Paket Ujian" di atas untuk menambahkan paket modul baru.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TAMPILAN KARTU MOBILE DAFTAR PAKET UJIAN -->
            <div class="mobile-only-list mb-4">
                <?php if (!empty($list_modul)): ?>
                    <?php foreach ($list_modul as $m): ?>
                        <div class="cbt-card-mobile">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-solid-kelas">
                                    <i class="fi fi-rr-graduation-cap mr-1"></i>Kelas <?= htmlspecialchars($m['kelas']) ?>
                                </span>
                                <span class="badge badge-solid-mapel">
                                    <i class="fi fi-rr-book-alt mr-1"></i><?= htmlspecialchars($m['mapel']) ?>
                                </span>
                            </div>

                            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px; line-height: 1.3;">
                                <?= htmlspecialchars($m['judul_ujian']) ?>
                            </h6>

                            <div class="d-flex align-items-center justify-content-between my-2 p-2 bg-light rounded-lg" style="font-size: 11px;">
                                <span class="text-primary font-weight-medium"><i class="fi fi-rr-list-check mr-1"></i><b><?= $m['total_soal'] ?></b> Total Soal</span>
                                <span class="text-muted">&bull;</span>
                                <span class="text-dark font-weight-medium"><?= $m['total_pg'] ?> PG</span>
                                <span class="text-muted">&bull;</span>
                                <span class="text-dark font-weight-medium"><?= $m['total_essai'] ?> Essai</span>
                            </div>

                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="text-muted small" style="font-size: 11px;"><i class="fi fi-rr-clock text-warning mr-1"></i><?= (int)($m['durasi'] ?? 0) ?> Mnt</span>

                                <div class="d-flex align-items-center" style="gap: 4px;">
                                    <a href="bank_soal.php?view_modul=<?= $m['id_ujian'] ?>" class="btn btn-solid-blue btn-action-sm">
                                        <i class="fi fi-rr-eye"></i> Lihat Soal
                                    </a>
                                    <button type="button" class="btn btn-solid-warning btn-action-sm" onclick='openModalEditPaket(<?= json_encode($m) ?>)'>
                                        <i class="fi fi-rr-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-solid-danger btn-action-sm" onclick="konfirmasiHapusPaket(<?= $m['id_ujian'] ?>)">
                                        <i class="fi fi-rr-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card border-0 shadow-sm text-center py-4 px-3" style="border-radius: 16px; background: white;">
                        <i class="fi fi-rr-folder-search text-muted mb-2" style="font-size: 35px; opacity: 0.3;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13px;">Belum Ada Paket Soal</h6>
                        <p class="text-muted small mb-0" style="font-size: 11px;">Klik tombol di atas untuk membuat paket soal baru.</p>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- VIEW TABEL DETAIL SOAL DI DALAM PAKET YANG DIPILIH -->
            <div class="glass-card mb-4">
                <?php if (!empty($list_soal_detail)): ?>
                    <div class="table-responsive">
                        <table class="table table-custom-soal mb-0">
                            <thead>
                                <tr>
                                    <th width="40" class="text-center">No</th>
                                    <th width="130" class="text-center">Tipe Soal</th>
                                    <th>Pertanyaan & Opsi Jawaban</th>
                                    <th width="100" class="text-center">Kunci</th>
                                    <th width="100" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1;
                                foreach ($list_soal_detail as $s):
                                    $is_pg = ($s['jenis'] === 'Pilihan Ganda');
                                ?>
                                    <tr>
                                        <td class="text-center text-muted font-weight-bold"><?= $no++ ?></td>
                                        <td class="text-center">
                                            <?php if ($is_pg): ?>
                                                <span class="badge badge-solid-tipe">Pilihan Ganda</span>
                                            <?php else: ?>
                                                <span class="badge badge-solid-soal">Essai / Uraian</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="font-weight-medium text-dark mb-1" style="line-height: 1.45;">
                                                <?= nl2br(htmlspecialchars($s['soal'])) ?>
                                            </div>
                                            <?php if ($is_pg): ?>
                                                <div class="pl-2 pt-2 border-top mt-2 text-muted small" style="font-size: 11.5px;">
                                                    <div class="row">
                                                        <div class="col-6 mb-1"><strong class="text-primary font-weight-bold">A.</strong> <?= htmlspecialchars($s['pg_a'] ?? '') ?></div>
                                                        <div class="col-6 mb-1"><strong class="text-primary font-weight-bold">B.</strong> <?= htmlspecialchars($s['pg_b'] ?? '') ?></div>
                                                        <div class="col-6 mb-1"><strong class="text-primary font-weight-bold">C.</strong> <?= htmlspecialchars($s['pg_c'] ?? '') ?></div>
                                                        <div class="col-6 mb-1"><strong class="text-primary font-weight-bold">D.</strong> <?= htmlspecialchars($s['pg_d'] ?? '') ?></div>
                                                        <?php if (!empty($s['pg_e'])): ?>
                                                            <div class="col-6 mb-1"><strong class="text-primary font-weight-bold">E.</strong> <?= htmlspecialchars($s['pg_e']) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if (!empty($s['kunci'])): ?>
                                                <span class="badge badge-solid-kunci">
                                                    <?= htmlspecialchars(strtoupper($s['kunci'])) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted small font-italic">Manual</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex align-items-center justify-content-center" style="gap: 4px;">
                                                <a href="input_soal.php?id=<?= $view_modul ?>" class="btn btn-solid-warning btn-action-sm" title="Edit Soal">
                                                    <i class="fi fi-rr-edit"></i>
                                                </a>
                                                <button type="button" onclick="konfirmasiHapusSoal(<?= $s['id_soal'] ?>, <?= $view_modul ?>)" class="btn btn-solid-danger btn-action-sm" title="Hapus Soal">
                                                    <i class="fi fi-rr-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fi fi-rr-document-signed text-muted mb-2" style="font-size: 40px; opacity: 0.3;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">Belum Ada Soal di Modul Ini</h6>
                        <p class="text-muted small mb-3" style="font-size: 11.5px;">Modul paket ini masih kosong.</p>
                        <a href="input_soal.php?id=<?= $view_modul ?>" class="btn btn-solid-blue px-3 py-2" style="border-radius: 10px; font-size: 12px;">
                            <i class="fi fi-rr-plus mr-1"></i> Mulai Input Soal
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- MODAL 1: CREATE (BUAT PAKET UJIAN BARU) -->
    <div class="modal fade" id="modalBuatPaketBaru" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark" style="font-size: 16px;">
                        <i class="fi fi-rr-add-document text-success mr-1"></i> Buat Paket Ujian Baru
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="bank_soal.php" method="POST">
                    <div class="modal-body p-3">
                        <div class="form-group mb-2">
                            <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-text text-primary mr-1"></i> Judul Paket Ujian <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="judul_ujian" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" placeholder="Contoh: Sumatif Akhir Semester Bab 1" required>
                        </div>

                        <div class="form-group mb-2">
                            <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-book-alt text-indigo mr-1" style="color: #4338CA;"></i> Mata Pelajaran <span class="text-danger">*</span>
                            </label>
                            <select name="mapel" class="form-control font-weight-normal text-primary" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                <?php if (!empty($list_mapel_guru)): ?>
                                    <?php foreach ($list_mapel_guru as $mg): ?>
                                        <option value="<?= htmlspecialchars($mg) ?>"><?= htmlspecialchars($mg) ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="Umum">Umum</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-graduation-cap text-info mr-1"></i> Kelas <span class="text-danger">*</span>
                                </label>
                                <select name="kelas" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($list_kelas_opt as $k_opt): ?>
                                        <option value="<?= htmlspecialchars($k_opt) ?>">Kelas <?= htmlspecialchars($k_opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-layers text-warning mr-1"></i> Tipe Ujian
                                </label>
                                <select name="mode_ujian" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;">
                                    <option value="Pilihan Ganda">Pilihan Ganda</option>
                                    <option value="Essai">Essai</option>
                                    <option value="Campuran">Campuran</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-clock text-danger mr-1"></i> Durasi (Menit)
                                </label>
                                <input type="number" name="durasi" value="90" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                            </div>
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-calendar text-success mr-1"></i> Tanggal Ujian
                                </label>
                                <input type="date" name="tanggal_ujian" value="<?= date('Y-m-d') ?>" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light font-weight-medium" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">
                            <i class="fi fi-rr-cross-small mr-1"></i> Batal
                        </button>
                        <button type="submit" name="btn_buat_paket" class="btn btn-solid-green" style="border-radius: 10px; font-size: 12px;">
                            <i class="fi fi-rr-disk mr-1"></i> Simpan Paket Ujian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: UPDATE (EDIT PAKET UJIAN) -->
    <div class="modal fade" id="modalEditPaket" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark" style="font-size: 16px;">
                        <i class="fi fi-rr-edit text-warning mr-1"></i> Edit Paket Ujian
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="bank_soal.php" method="POST">
                    <input type="hidden" name="id_ujian_edit" id="edit_id_ujian">
                    <div class="modal-body p-3">
                        <div class="form-group mb-2">
                            <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-text text-primary mr-1"></i> Judul Paket Ujian
                            </label>
                            <input type="text" name="judul_ujian" id="edit_judul_ujian" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                        </div>

                        <div class="form-group mb-2">
                            <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                <i class="fi fi-rr-book-alt text-indigo mr-1" style="color: #4338CA;"></i> Mata Pelajaran
                            </label>
                            <select name="mapel" id="edit_mapel" class="form-control font-weight-normal text-primary" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                                <?php foreach ($list_mapel_guru as $mg): ?>
                                    <option value="<?= htmlspecialchars($mg) ?>"><?= htmlspecialchars($mg) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-graduation-cap text-info mr-1"></i> Kelas
                                </label>
                                <select name="kelas" id="edit_kelas" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                                    <?php foreach ($list_kelas_opt as $k_opt): ?>
                                        <option value="<?= htmlspecialchars($k_opt) ?>">Kelas <?= htmlspecialchars($k_opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-layers text-warning mr-1"></i> Tipe Ujian
                                </label>
                                <select name="mode_ujian" id="edit_mode_ujian" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;">
                                    <option value="Pilihan Ganda">Pilihan Ganda</option>
                                    <option value="Essai">Essai</option>
                                    <option value="Campuran">Campuran</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-clock text-danger mr-1"></i> Durasi (Menit)
                                </label>
                                <input type="number" name="durasi" id="edit_durasi" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                            </div>
                            <div class="col-6 form-group mb-2">
                                <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">
                                    <i class="fi fi-rr-calendar text-success mr-1"></i> Tanggal Ujian
                                </label>
                                <input type="date" name="tanggal_ujian" id="edit_tanggal_ujian" class="form-control font-weight-normal" style="border-radius: 10px; font-size: 13px; height: 40px;" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light font-weight-medium" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">
                            <i class="fi fi-rr-cross-small mr-1"></i> Batal
                        </button>
                        <button type="submit" name="btn_update_paket" class="btn btn-solid-blue" style="border-radius: 10px; font-size: 12px;">
                            <i class="fi fi-rr-disk mr-1"></i> Update Paket
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: INPUT SOAL TARGET -->
    <div class="modal fade" id="modalPilihModul" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark" style="font-size: 16px;">
                        <i class="fi fi-rr-edit text-primary mr-1"></i> Pilih Modul Ujian Target
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3" style="font-size: 12px;">Pilih modul ujian yang ingin Anda tambahkan soalnya. Anda akan langsung di-redirect ke halaman input soal.</p>

                    <div class="form-group mb-3">
                        <label class="font-weight-medium text-muted mb-1" style="font-size: 12px;">Modul Ujian Aktif</label>
                        <select id="select_modul_redirect" class="form-control font-weight-normal text-primary" style="border-radius: 10px; font-size: 13px; height: 42px;">
                            <?php if (!empty($list_modul)): ?>
                                <?php foreach ($list_modul as $m): ?>
                                    <option value="<?= $m['id_ujian'] ?>">
                                        <?= htmlspecialchars($m['judul_ujian']) ?> (Kelas <?= htmlspecialchars($m['kelas']) ?> - <?= htmlspecialchars($m['mapel']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="0">-- Belum Ada Modul Ujian --</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light font-weight-medium" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">
                        <i class="fi fi-rr-cross-small mr-1"></i> Batal
                    </button>
                    <button type="button" onclick="goToInputSoal()" class="btn btn-solid-blue" style="border-radius: 10px; font-size: 12px;">
                        <i class="fi fi-rr-arrow-right mr-1"></i> Lanjut ke Input Soal
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- BOTTOM NAV MOBILE WARNA-WARNI -->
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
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

        function openModalPilihModul() {
            $('#modalPilihModul').modal('show');
        }

        function openModalEditPaket(data) {
            $('#edit_id_ujian').val(data.id_ujian);
            $('#edit_judul_ujian').val(data.judul_ujian);
            $('#edit_mapel').val(data.mapel);
            $('#edit_kelas').val(data.kelas);
            $('#edit_mode_ujian').val(data.mode_ujian);
            $('#edit_durasi').val(data.durasi);
            $('#edit_tanggal_ujian').val(data.tanggal_ujian);
            $('#modalEditPaket').modal('show');
        }

        function goToInputSoal() {
            var idUjian = $('#select_modul_redirect').val();
            if (idUjian > 0) {
                window.location.href = 'input_soal.php?id=' + idUjian;
            }
        }

        function konfirmasiHapusPaket(idPaket) {
            Swal.fire({
                title: 'Hapus Paket Ujian?',
                text: "Paket ujian dan seluruh soal di dalamnya akan dihapus permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Hapus Paket',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal-compact-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'bank_soal.php?hapus_paket_id=' + idPaket;
                }
            });
        }

        function konfirmasiHapusSoal(idSoal, idModul) {
            Swal.fire({
                title: 'Hapus Soal Ini?',
                text: "Soal yang dihapus tidak dapat dikembalikan.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Hapus Soal',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal-compact-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'bank_soal.php?hapus_soal_id=' + idSoal + '&id_modul=' + idModul;
                }
            });
        }
    </script>
</body>

</html>