<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 1. Proteksi Halaman Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user      = $_SESSION['id_user'] ?? '';

// --- AMBIL DATA & MAPEL YANG DIAMPU GURU LOGIN ---
$nama_guru  = $_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? '';
$mapel_guru = '';

if (!empty($id_user)) {
    $stmt_guru = mysqli_prepare($conn, "SELECT id, nama, mapel FROM guru WHERE id = ? OR nip = ? OR id_guru = ? LIMIT 1");
    if ($stmt_guru) {
        mysqli_stmt_bind_param($stmt_guru, "sss", $id_user, $id_user, $id_user);
        mysqli_stmt_execute($stmt_guru);
        $res_guru = mysqli_stmt_get_result($stmt_guru);
        if ($data_guru = mysqli_fetch_assoc($res_guru)) {
            $nama_guru  = $data_guru['nama'] ?? $nama_guru;
            $mapel_guru = trim($data_guru['mapel'] ?? '');
        }
        mysqli_stmt_close($stmt_guru);
    }
}

if (empty($nama_guru)) {
    $nama_guru = 'Guru Pengampu';
}

// --- LOGIKA SIMPAN & TERBITKAN UJIAN (VALIDASI MAPEL GURU) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_ujian'])) {
    $judul_ujian   = trim($_POST['judul_ujian'] ?? '');
    // Paksa mapel menggunakan mapel yang diampu guru jika mapel guru tidak kosong
    $mapel         = !empty($mapel_guru) ? $mapel_guru : trim($_POST['mapel'] ?? '');
    $kelas         = trim($_POST['kelas'] ?? '');
    $mode_ujian    = trim($_POST['mode_ujian'] ?? 'Pilihan Ganda');
    $durasi        = (int)($_POST['durasi'] ?? 0);
    $tanggal_ujian = trim($_POST['tanggal_ujian'] ?? '');

    if (!empty($judul_ujian) && !empty($mapel) && !empty($kelas) && !empty($tanggal_ujian)) {
        $q_ins = "INSERT INTO ujian (judul_ujian, mode_ujian, mapel, nama_guru, kelas, durasi, tanggal_ujian, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'Aktif')";

        $stmt_ins = mysqli_prepare($conn, $q_ins);
        if ($stmt_ins) {
            mysqli_stmt_bind_param($stmt_ins, "sssssis", $judul_ujian, $mode_ujian, $mapel, $nama_guru, $kelas, $durasi, $tanggal_ujian);
            if (mysqli_stmt_execute($stmt_ins)) {
                $_SESSION['sukses'] = "Modul Ujian Baru Berhasil Diterbitkan!";
            } else {
                $_SESSION['gagal'] = "Gagal menyimpan ke database: " . mysqli_stmt_error($stmt_ins);
            }
            mysqli_stmt_close($stmt_ins);
        } else {
            $_SESSION['gagal'] = "Gagal mempersiapkan query: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['gagal'] = "Harap lengkapi semua isian formulir!";
    }

    header("Location: cbt_guru.php");
    exit;
}

// --- LOGIKA HAPUS UJIAN (DILOCK HANYA UJIAN MILIK GURU/MAPELNYA) ---
if (isset($_GET['hapus_ujian'])) {
    $id_hapus = (int)$_GET['hapus_ujian'];

    // Cek proteksi hapus hanya untuk ujian mapel/nama guru ini
    if (!empty($mapel_guru)) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM ujian WHERE id_ujian = ? AND (mapel = ? OR nama_guru = ?)");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "iss", $id_hapus, $mapel_guru, $nama_guru);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
            $_SESSION['sukses'] = "Modul Ujian Berhasil Dihapus!";
        }
    } else {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM ujian WHERE id_ujian = ? AND nama_guru = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "is", $id_hapus, $nama_guru);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
            $_SESSION['sukses'] = "Modul Ujian Berhasil Dihapus!";
        }
    }

    header("Location: cbt_guru.php");
    exit;
}

// 2. Filter & Pencarian Ujian
$search       = trim($_GET['search'] ?? '');
$filter_kelas = trim($_GET['kelas'] ?? '');

// --- QUERY UTAMA DILOCK KHUSUS MAPEL / GURU TERSEBUT ---
$sql_ujian = "SELECT u.*, 
              (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal,
              (SELECT COUNT(*) FROM nilai_ujian n WHERE n.id_ujian = u.id_ujian AND n.status = 'Selesai') as total_selesai,
              (SELECT COUNT(*) FROM nilai_ujian n WHERE n.id_ujian = u.id_ujian AND n.status = 'Sedang Mengerjakan') as total_sedang
              FROM ujian u 
              WHERE (u.judul_ujian LIKE ? OR u.mapel LIKE ?)";

// KUNCI UTAMA (LOCK): Filter hanya mapel atau nama guru login
if (!empty($mapel_guru)) {
    $sql_ujian .= " AND (u.mapel = '$mapel_guru' OR u.nama_guru = '$nama_guru')";
} else {
    $sql_ujian .= " AND u.nama_guru = '$nama_guru'";
}

if (!empty($filter_kelas)) {
    $sql_ujian .= " AND u.kelas = ?";
}
$sql_ujian .= " ORDER BY u.id_ujian DESC";

$stmt_list = mysqli_prepare($conn, $sql_ujian);
$search_param = "%$search%";

if ($stmt_list) {
    if (!empty($filter_kelas)) {
        mysqli_stmt_bind_param($stmt_list, "sss", $search_param, $search_param, $filter_kelas);
    } else {
        mysqli_stmt_bind_param($stmt_list, "ss", $search_param, $search_param);
    }

    mysqli_stmt_execute($stmt_list);
    $query_ujian = mysqli_stmt_get_result($stmt_list);
} else {
    $query_ujian = false;
}

// Hitung Statistik Top Card
$total_modul       = 0;
$total_soal_dibuat = 0;
$ujian_aktif       = 0;

$ujian_list = [];
if ($query_ujian) {
    while ($r = mysqli_fetch_assoc($query_ujian)) {
        $u_kelas = $r['kelas'];

        if ($u_kelas === 'Semua') {
            $stmt_tot = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM siswa");
        } else {
            $stmt_tot = mysqli_prepare($conn, "SELECT COUNT(s.nis) as total 
                                               FROM siswa s 
                                               JOIN kelas k ON s.id_kelas = k.id_kelas 
                                               WHERE k.nama_kelas = ? OR s.id_kelas = ?");
        }

        if ($stmt_tot) {
            if ($u_kelas !== 'Semua') {
                mysqli_stmt_bind_param($stmt_tot, "ss", $u_kelas, $u_kelas);
            }
            mysqli_stmt_execute($stmt_tot);
            $res_tot = mysqli_stmt_get_result($stmt_tot);
            $d_tot_siswa = mysqli_fetch_assoc($res_tot);
            $r['total_siswa_kelas'] = (int)($d_tot_siswa['total'] ?? 0);
            mysqli_stmt_close($stmt_tot);
        } else {
            $r['total_siswa_kelas'] = 0;
        }

        $ujian_list[] = $r;
        $total_modul++;
        $total_soal_dibuat += (int)($r['total_soal'] ?? 0);
        if (($r['status'] ?? '') === 'Aktif') {
            $ujian_aktif++;
        }
    }
}

// Query data kelas untuk dropdown filter & modal
$query_kelas_db = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");

include '../../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBT & Bank Soal Guru | Smart School</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #2563EB;
            --bg-light: #F8FAFC;
            --sidebar-width: 280px;
        }

        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: var(--bg-light);
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
            -webkit-font-smoothing: antialiased;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 28px;
            width: calc(100% - var(--sidebar-width));
            transition: all 0.3s ease;
        }

        .page-title {
            font-size: 20px;
            font-weight: 700;
            color: #0F172A;
            line-height: 1.2;
        }

        .page-subtitle {
            font-size: 11.5px;
            color: #64748B;
        }

        .stat-card-luxury {
            border: none;
            border-radius: 16px;
            padding: 16px 18px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .stat-card-luxury:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(0, 0, 0, 0.08);
        }

        .stat-card-luxury .wm-icon {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 75px;
            opacity: 0.15;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .stat-card-luxury .icon-box-circle {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .bg-grad-blue {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .bg-grad-emerald {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .bg-grad-amber {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .bg-grad-purple {
            background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        }

        .glass-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 6px 20px rgba(112, 144, 176, 0.04);
            border: 1px solid #F1F5F9;
        }

        .search-box {
            background: #F8FAFC;
            border-radius: 12px;
            padding: 8px 14px;
            border: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            height: 42px;
        }

        .search-box input {
            background: transparent;
            border: none;
            outline: none;
            margin-left: 8px;
            width: 100%;
            font-weight: 500;
            color: #0F172A;
            font-size: 12px;
        }

        .badge-kelas {
            background: #EFF6FF;
            color: #1D4ED8;
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 10.5px;
            display: inline-block;
            border: 1px solid #BFDBFE;
        }

        .badge-mode {
            background: #F0FDF4;
            color: #15803D;
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 10.5px;
            display: inline-block;
            border: 1px solid #BBF7D0;
        }

        .status-participant-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .status-pill-card {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 10px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        }

        .status-pill-icon {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            color: #ffffff;
            flex-shrink: 0;
        }

        .status-pill-count {
            font-size: 11.5px;
            font-weight: 700;
            line-height: 1;
        }

        .status-pill-label {
            font-size: 9.5px;
            font-weight: 500;
            color: #64748B;
            white-space: nowrap;
        }

        .action-badge-group {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .badge-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none !important;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            outline: none !important;
        }

        .badge-action-btn:hover {
            transform: translateY(-2px);
            text-decoration: none !important;
        }

        .bg-action-pantau {
            background-color: #ECFDF5;
            color: #047857 !important;
            border: 1px solid #A7F3D0;
        }

        .bg-action-pantau:hover {
            background-color: #10B981;
            color: #ffffff !important;
        }

        .bg-action-soal {
            background-color: #EEF2FF;
            color: #4338CA !important;
            border: 1px solid #C7D2FE;
        }

        .bg-action-soal:hover {
            background-color: #4338CA;
            color: #ffffff !important;
        }

        .bg-action-hapus {
            background-color: #FFF1F2;
            color: #BE123C !important;
            border: 1px solid #FECDD3;
        }

        .bg-action-hapus:hover {
            background-color: #E11D48;
            color: #ffffff !important;
        }

        .table thead th {
            border: none;
            color: #475569;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 14px;
            background: #F8FAFC;
            font-weight: 700;
        }

        .table tbody td {
            vertical-align: middle;
            border-top: 1px solid #F1F5F9;
            padding: 12px 14px;
            font-size: 12px;
            font-weight: 500;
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
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            border: 1px solid #F1F5F9;
        }

        .btn-add-mobile {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: white !important;
            border-radius: 12px;
            padding: 10px;
            font-weight: 600;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.25);
            text-decoration: none !important;
            margin-bottom: 14px;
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
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
            }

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
            <i class="fi fi-rr-laptop" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; opacity: 0.15; color: #fff;"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">CBT GURU PANEL</span>
                <small style="font-size: 9.5px; opacity: 0.85;"><i class="fi fi-rr-calendar mr-1"></i><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 16px;"><i class="fi fi-rr-document-signed mr-1"></i> Bank Soal & Modul Ujian</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Kelola materi instrumen ujian & bank soal online.</p>
        </div>

        <!-- HEADER DESKTOP -->
        <div class="d-none d-lg-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="page-title mb-1"><i class="fi fi-rr-laptop text-primary mr-2"></i>Bank Soal & Ujian CBT</h2>
                <p class="page-subtitle mb-0">
                    <i class="fi fi-rr-user-add text-secondary mr-1"></i>Pengampu: <b class="text-primary"><?= htmlspecialchars($nama_guru) ?></b>
                    <?php if (!empty($mapel_guru)): ?>
                        | Mapel: <b class="text-success"><?= htmlspecialchars($mapel_guru) ?></b>
                    <?php endif; ?>
                </p>
            </div>
            <button class="btn btn-primary px-3 py-2 font-weight-semibold shadow-sm d-flex align-items-center" style="border-radius: 12px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none; font-size: 12px;" data-toggle="modal" data-target="#modalTambahUjian">
                <i class="fi fi-rr-add mr-2" style="font-size: 14px;"></i> Buat Modul Ujian Baru
            </button>
        </div>

        <!-- TOMBOL MOBILE -->
        <div class="mobile-only-list">
            <a href="#" class="btn-add-mobile" data-toggle="modal" data-target="#modalTambahUjian">
                <i class="fi fi-rr-add"></i> Buat Modul Ujian Baru
            </a>
        </div>

        <!-- CARDS STATISTIK LEGA & MEWAH WARNA WARNI -->
        <div class="row mb-1">
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-blue">
                    <i class="fi fi-rr-folder-open wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;"><i class="fi fi-rr-folder mr-1"></i>TOTAL MODUL</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_modul ?></h3>
                    </div>
                    <div class="icon-box-circle"><i class="fi fi-rr-document"></i></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-emerald">
                    <i class="fi fi-rr-list-check wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;"><i class="fi fi-rr-form mr-1"></i>TOTAL SOAL</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_soal_dibuat ?></h3>
                    </div>
                    <div class="icon-box-circle"><i class="fi fi-rr-interrogation"></i></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-amber">
                    <i class="fi fi-rr-play-alt wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;"><i class="fi fi-rr-bolt mr-1"></i>UJIAN AKTIF</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $ujian_aktif ?></h3>
                    </div>
                    <div class="icon-box-circle"><i class="fi fi-rr-bulb"></i></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-purple">
                    <i class="fi fi-rr-key wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;"><i class="fi fi-rr-shield-check mr-1"></i>MAPEL TERLOCK</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 12px; line-height: 1.2;"><?= !empty($mapel_guru) ? htmlspecialchars($mapel_guru) : 'Semua Mapel' ?></h3>
                    </div>
                    <div class="icon-box-circle"><i class="fi fi-rr-lock"></i></div>
                </div>
            </div>
        </div>

        <!-- FORM FILTER KELAS -->
        <div class="glass-card mb-3">
            <form method="GET" class="row align-items-center">
                <div class="col-12 col-md-5 mb-2 mb-md-0">
                    <div class="search-box">
                        <i class="fi fi-rr-search text-primary" style="font-size: 15px;"></i>
                        <input type="text" name="search" placeholder="Cari Judul Ujian..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 mb-md-0">
                    <select name="kelas" class="form-control" style="background:#F8FAFC; border-radius:12px; border:1px solid #E2E8F0; font-weight:500; height:42px; font-size: 12px; color: #0F172A;" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        <?php
                        if ($query_kelas_db && mysqli_num_rows($query_kelas_db) > 0) {
                            mysqli_data_seek($query_kelas_db, 0);
                            while ($k = mysqli_fetch_assoc($query_kelas_db)) {
                                $val_kelas = htmlspecialchars($k['nama_kelas']);
                                $sel = ($filter_kelas === $k['nama_kelas']) ? 'selected' : '';
                                echo "<option value='$val_kelas' $sel>Kelas $val_kelas</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary btn-block shadow-sm d-flex align-items-center justify-content-center" style="border-radius:12px; height:42px; font-weight:600; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none; font-size: 12px;">
                        <i class="fi fi-rr-filter mr-1"></i> Filter Data
                    </button>
                </div>
            </form>
        </div>

        <!-- TABEL DESKTOP RINGKAS -->
        <div class="glass-card desktop-only-table">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="35">No</th>
                            <th>Judul Modul Ujian</th>
                            <th>Mata Pelajaran</th>
                            <th>Kelas</th>
                            <th class="text-center">Soal</th>
                            <th class="text-center" width="350">Status Peserta Ujian</th>
                            <th class="text-center">Durasi / Tgl</th>
                            <th class="text-center">Token</th>
                            <th class="text-center" width="220">Aksi Kelola</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if (!empty($ujian_list)):
                            foreach ($ujian_list as $u):
                                $id_target     = (int)$u['id_ujian'];
                                $c_selesai     = (int)($u['total_selesai'] ?? 0);
                                $c_sedang      = (int)($u['total_sedang'] ?? 0);
                                $c_tot_kelas   = (int)($u['total_siswa_kelas'] ?? 0);
                                $c_belum       = max(0, $c_tot_kelas - ($c_selesai + $c_sedang));
                        ?>
                                <tr>
                                    <td class="text-muted font-weight-bold"><?= $no++ ?></td>
                                    <td>
                                        <div class="font-weight-bold text-dark" style="font-size: 13px; line-height: 1.2;"><?= htmlspecialchars($u['judul_ujian']) ?></div>
                                        <div class="mt-1">
                                            <span class="badge-mode"><i class="fi fi-rr-book-alt mr-1"></i><?= htmlspecialchars($u['mode_ujian'] ?? 'Pilihan Ganda') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold text-dark"><i class="fi fi-rr-notebook mr-1 text-primary"></i><?= htmlspecialchars($u['mapel']) ?></span>
                                    </td>
                                    <td><span class="badge-kelas"><i class="fi fi-rr-graduation-cap mr-1"></i>Kelas <?= htmlspecialchars($u['kelas']) ?></span></td>
                                    <td class="text-center">
                                        <span class="badge badge-primary px-2 py-1 font-weight-semibold" style="border-radius: 8px; font-size: 10.5px; background: rgba(37, 99, 235, 0.1); color: #2563EB;">
                                            <i class="fi fi-rr-layers mr-1"></i> <?= (int)$u['total_soal'] ?> Soal
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <div class="status-participant-wrapper">
                                            <div class="status-pill-card">
                                                <div class="status-pill-icon" style="background: linear-gradient(135deg, #10B981, #059669);">
                                                    <i class="fi fi-sr-check-circle"></i>
                                                </div>
                                                <div class="d-flex flex-column text-left">
                                                    <span class="status-pill-count text-success"><?= $c_selesai ?></span>
                                                    <span class="status-pill-label">Selesai</span>
                                                </div>
                                            </div>

                                            <div class="status-pill-card">
                                                <div class="status-pill-icon" style="background: linear-gradient(135deg, #F59E0B, #D97706);">
                                                    <i class="fi fi-sr-time-fast"></i>
                                                </div>
                                                <div class="d-flex flex-column text-left">
                                                    <span class="status-pill-count text-warning"><?= $c_sedang ?></span>
                                                    <span class="status-pill-label">Sedang Ujian</span>
                                                </div>
                                            </div>

                                            <div class="status-pill-card">
                                                <div class="status-pill-icon" style="background: linear-gradient(135deg, #64748B, #475569);">
                                                    <i class="fi fi-sr-cross-circle"></i>
                                                </div>
                                                <div class="d-flex flex-column text-left">
                                                    <span class="status-pill-count text-secondary"><?= $c_belum ?></span>
                                                    <span class="status-pill-label">Belum Ujian</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="text-center">
                                        <small class="font-weight-semibold text-dark d-block">
                                            <i class="fi fi-rr-clock mr-1 text-primary"></i> <?= (int)($u['durasi'] ?? 0) ?> Mnt
                                        </small>
                                        <small class="text-muted" style="font-size: 10px;">
                                            <i class="fi fi-rr-calendar mr-1"></i> <?= !empty($u['tanggal_ujian']) ? date('d M Y', strtotime($u['tanggal_ujian'])) : '-' ?>
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!empty($u['token'])): ?>
                                            <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 8px; font-family: monospace; font-size: 11px; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid #A7F3D0;">
                                                <i class="fi fi-rr-key mr-1"></i><?= htmlspecialchars($u['token']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary px-2 py-1" style="border-radius: 6px; font-size: 9.5px;"><i class="fi fi-rr-time-check mr-1"></i>Waiting</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center">
                                        <div class="action-badge-group">
                                            <a href="pantau_ujian.php?id=<?= $id_target ?>" class="badge-action-btn bg-action-pantau" title="Pantau Ujian">
                                                <i class="fi fi-rr-chart-histogram"></i> Pantau
                                            </a>

                                            <a href="input_soal.php?id=<?= $id_target ?>" class="badge-action-btn bg-action-soal" title="Kelola Bank Soal">
                                                <i class="fi fi-rr-document-signed"></i> Soal
                                            </a>

                                            <button type="button" onclick="confirmHapus(<?= $id_target ?>)" class="badge-action-btn bg-action-hapus" title="Hapus Ujian">
                                                <i class="fi fi-rr-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach;
                        else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fi fi-rr-file-search text-muted" style="font-size: 38px; opacity: 0.4;"></i>
                                    <p class="text-muted font-weight-medium mt-2 mb-0" style="font-size: 12px;">Belum ada modul ujian untuk mata pelajaran Anda...</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- LIST MOBILE RINGKAS -->
        <div class="mobile-only-list">
            <?php
            if (!empty($ujian_list)):
                foreach ($ujian_list as $u):
                    $id_target   = (int)$u['id_ujian'];
                    $c_selesai   = (int)($u['total_selesai'] ?? 0);
                    $c_sedang    = (int)($u['total_sedang'] ?? 0);
                    $c_tot_kelas = (int)($u['total_siswa_kelas'] ?? 0);
                    $c_belum     = max(0, $c_tot_kelas - ($c_selesai + $c_sedang));
            ?>
                    <div class="cbt-card-mobile">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="badge-kelas"><i class="fi fi-rr-graduation-cap mr-1"></i>Kelas <?= htmlspecialchars($u['kelas']) ?></span>
                                <span class="badge-mode ml-1"><i class="fi fi-rr-book-alt mr-1"></i><?= htmlspecialchars($u['mode_ujian'] ?? 'PG') ?></span>
                            </div>
                            <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-family: monospace; font-size: 10px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">
                                <i class="fi fi-rr-key mr-1"></i><?= !empty($u['token']) ? htmlspecialchars($u['token']) : 'WAIT' ?>
                            </span>
                        </div>

                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13px; line-height: 1.2;">
                            <?= htmlspecialchars($u['judul_ujian']) ?>
                        </h6>
                        <small class="text-muted font-weight-medium d-block mb-2" style="font-size: 11px;">
                            Mapel: <b class="text-dark"><?= htmlspecialchars($u['mapel']) ?></b>
                        </small>

                        <div class="d-flex align-items-center justify-content-between my-2 p-2 bg-light rounded-lg" style="font-size: 10px;">
                            <span class="text-success font-weight-bold"><i class="fi fi-sr-check-circle mr-1"></i> <?= $c_selesai ?> Selesai</span>
                            <span class="text-warning font-weight-bold"><i class="fi fi-sr-time-fast mr-1"></i> <?= $c_sedang ?> Ujian</span>
                            <span class="text-secondary font-weight-bold"><i class="fi fi-sr-cross-circle mr-1"></i> <?= $c_belum ?> Belum</span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                            <div class="d-flex align-items-center gap-2" style="font-size: 10px; color: #64748B;">
                                <span class="font-weight-semibold text-primary"><i class="fi fi-rr-layers mr-1"></i> <?= (int)$u['total_soal'] ?> Soal</span>
                                <span>&bull;</span>
                                <span><i class="fi fi-rr-clock mr-1"></i> <?= (int)($u['durasi'] ?? 0) ?>m</span>
                            </div>

                            <div class="action-badge-group">
                                <a href="pantau_ujian.php?id=<?= $id_target ?>" class="badge-action-btn bg-action-pantau" style="padding: 4px 10px; font-size: 10px;">
                                    <i class="fi fi-rr-chart-histogram"></i> Pantau
                                </a>
                                <a href="input_soal.php?id=<?= $id_target ?>" class="badge-action-btn bg-action-soal" style="padding: 4px 10px; font-size: 10px;">
                                    <i class="fi fi-rr-document-signed"></i> Soal
                                </a>
                                <button type="button" onclick="confirmHapus(<?= $id_target ?>)" class="badge-action-btn bg-action-hapus" style="padding: 4px 8px; font-size: 10px;">
                                    <i class="fi fi-rr-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach;
            else: ?>
                <div class="card border-0 shadow-sm text-center py-4 px-3" style="border-radius: 16px; background: white;">
                    <i class="fi fi-rr-file-search text-muted mb-2" style="font-size: 35px; opacity: 0.3;"></i>
                    <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13px;">Modul Ujian Kosong</h6>
                    <p class="text-muted small mb-0" style="font-size: 11px;">Klik tombol di atas untuk membuat modul ujian baru.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- MODAL BUAT MODUL UJIAN BARU (MAPEL TER-LOCK SESUAI GURU) -->
    <div class="modal fade" id="modalTambahUjian" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title font-weight-bold" style="color: #0F172A; font-size: 16px;">
                        <i class="fi fi-rr-add-document text-primary mr-2"></i>Buat Modul Ujian Baru
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="cbt_guru.php" method="POST">
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold text-muted mb-1" style="font-size: 11px;"><i class="fi fi-rr-edit mr-1"></i>Judul Modul Ujian</label>
                            <input type="text" name="judul_ujian" class="form-control" style="border-radius: 10px; height: 42px; font-size: 12px;" placeholder="Contoh: Penilaian Akhir Semester" required>
                        </div>

                        <!-- INPUT MAPEL DILOCK (READONLY) SESUAI MAPEL GURU -->
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold text-muted mb-1" style="font-size: 11px;"><i class="fi fi-rr-notebook mr-1"></i>Mata Pelajaran (Terkunci)</label>
                            <?php if (!empty($mapel_guru)): ?>
                                <input type="text" name="mapel" class="form-control font-weight-bold text-primary" style="border-radius: 10px; height: 42px; font-size: 12px; background: #EFF6FF;" value="<?= htmlspecialchars($mapel_guru) ?>" readonly required>
                            <?php else: ?>
                                <input type="text" name="mapel" class="form-control" style="border-radius: 10px; height: 42px; font-size: 12px;" placeholder="Contoh: Pemrograman Web" required>
                            <?php endif; ?>
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-3">
                                <label class="font-weight-semibold text-muted mb-1" style="font-size: 11px;"><i class="fi fi-rr-graduation-cap mr-1"></i>Kelas Target</label>
                                <select name="kelas" class="form-control" style="border-radius: 10px; height: 42px; font-size: 12px;" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php
                                    if ($query_kelas_db && mysqli_num_rows($query_kelas_db) > 0) {
                                        mysqli_data_seek($query_kelas_db, 0);
                                        while ($k = mysqli_fetch_assoc($query_kelas_db)) {
                                            $n_kelas = htmlspecialchars($k['nama_kelas']);
                                            echo "<option value='$n_kelas'>Kelas $n_kelas</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-6 form-group mb-3">
                                <label class="font-weight-semibold text-muted mb-1" style="font-size: 11px;"><i class="fi fi-rr-settings-sliders mr-1"></i>Metode Ujian</label>
                                <select name="mode_ujian" class="form-control" style="border-radius: 10px; height: 42px; font-size: 12px;" required>
                                    <option value="Pilihan Ganda">Pilihan Ganda</option>
                                    <option value="Essai">Essai (Similarity)</option>
                                    <option value="Campuran">Campuran (PG + Essai)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 form-group mb-3">
                                <label class="font-weight-semibold text-muted mb-1" style="font-size: 11px;"><i class="fi fi-rr-clock mr-1"></i>Durasi (Menit)</label>
                                <input type="number" name="durasi" class="form-control" style="border-radius: 10px; height: 42px; font-size: 12px;" value="90" required>
                            </div>
                            <div class="col-6 form-group mb-3">
                                <label class="font-weight-semibold text-muted mb-1" style="font-size: 11px;"><i class="fi fi-rr-calendar mr-1"></i>Tanggal Ujian</label>
                                <input type="date" name="tanggal_ujian" class="form-control" style="border-radius: 10px; height: 42px; font-size: 12px;" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 px-4">
                        <button type="button" class="btn btn-light font-weight-semibold px-3 py-2" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">
                            <i class="fi fi-rr-cross mr-1"></i> Batal
                        </button>
                        <button type="submit" name="btn_simpan_ujian" class="btn btn-primary font-weight-semibold px-4 py-2" style="border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none; font-size: 12px;">
                            <i class="fi fi-rr-disk mr-1"></i> Simpan & Terbitkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- BOTTOM NAV MOBILE -->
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

    <script>
        function confirmHapus(id) {
            Swal.fire({
                title: 'Hapus Modul Ujian?',
                text: "Modul ujian dan bank soal di dalamnya akan dihapus permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'cbt_guru.php?hapus_ujian=' + id;
                }
            });
        }

        $(document).ready(function() {
            <?php if (isset($_SESSION['sukses'])): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: <?= json_encode($_SESSION['sukses']) ?>,
                    borderRadius: '16px',
                    confirmButtonColor: '#2563EB'
                });
            <?php unset($_SESSION['sukses']);
            endif; ?>

            <?php if (isset($_SESSION['gagal'])): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: <?= json_encode($_SESSION['gagal']) ?>,
                    borderRadius: '16px',
                    confirmButtonColor: '#E11D48'
                });
            <?php unset($_SESSION['gagal']);
            endif; ?>
        });
    </script>
</body>

</html>