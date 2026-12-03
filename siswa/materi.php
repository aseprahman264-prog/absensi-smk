<?php
session_start();
require_once '../includes/config.php';

/** @var mysqli $conn */

// --- CEK LOGIN & ROLE SISWA ---
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$current_page    = basename($_SERVER['PHP_SELF']);
$id_user_session = $_SESSION['id_user'];

// Path foto header lokal + anti-cache filemtime
$bg_banner  = "../assets/img/atribut/header-materi.jpg";
$ver_banner = file_exists($bg_banner) ? filemtime($bg_banner) : time();

// Hitung pesan unread untuk badge bottom nav
$q_unread_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan 
                                     WHERE id_penerima = '$id_user_session' 
                                       AND role_penerima = 'siswa' 
                                       AND status_pesan = 'unread'");
$row_unread_msg   = $q_unread_msg ? mysqli_fetch_assoc($q_unread_msg) : ['total' => 0];
$total_pesan_baru = (int)($row_unread_msg['total'] ?? 0);

// --- DATA USER SISWA ---
$q_siswa = mysqli_query($conn, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id = '$id_user_session'");
$d_siswa = $q_siswa ? mysqli_fetch_assoc($q_siswa) : null;

$id_kelas   = isset($d_siswa['id_kelas']) ? $d_siswa['id_kelas'] : '';
$nama_kelas = isset($d_siswa['nama_kelas']) ? $d_siswa['nama_kelas'] : '-';

// --- FILTER MAPEL ---
$filter_mapel = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, $_GET['mapel']) : '';

// --- QUERY STATISTIK MATERI KELAS ---
$q_stat = mysqli_query($conn, "SELECT 
    COUNT(*) as total_materi,
    COUNT(CASE WHEN file_materi IS NOT NULL AND file_materi != '' THEN 1 END) as total_file,
    COUNT(CASE WHEN link_materi IS NOT NULL AND link_materi != '' THEN 1 END) as total_link,
    COUNT(DISTINCT mapel) as total_mapel
    FROM materi WHERE id_kelas = '$id_kelas'");
$stat_data = $q_stat ? mysqli_fetch_assoc($q_stat) : [];

$tot_materi = (int)($stat_data['total_materi'] ?? 0);
$tot_file   = (int)($stat_data['total_file'] ?? 0);
$tot_link   = (int)($stat_data['total_link'] ?? 0);
$tot_mapel  = (int)($stat_data['total_mapel'] ?? 0);

// --- QUERY FILTER MAPEL DENGAN MATERI DI KELAS SISWA ---
$q_filter_mapel = mysqli_query($conn, "SELECT DISTINCT mapel FROM materi WHERE id_kelas = '$id_kelas' AND mapel IS NOT NULL AND mapel != ''");

// --- QUERY LIST MATERI BERDASARKAN KELAS SISWA ---
$sql_materi = "SELECT * FROM materi WHERE id_kelas = '$id_kelas'";

if (!empty($filter_mapel)) {
    $sql_materi .= " AND mapel = '$filter_mapel'";
}

$sql_materi .= " ORDER BY tanggal_upload DESC";
$q_materi = mysqli_query($conn, $sql_materi);

$list_materi = [];
if ($q_materi) {
    while ($row = mysqli_fetch_assoc($q_materi)) {
        $list_materi[] = $row;
    }
}

// Panggil sidebar untuk Desktop
include '../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Pembelajaran | Smart Attendance</title>

    <!-- BOOTSTRAP, FLATICON UICONS, & FONT POPPINS CDN -->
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
            background: var(--bg-body);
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

        .btn-back-icon-only {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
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

        /* 4 CARD RINGKASAN STATISTIK WARNA-WARNI MEWAH */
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
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 105px;
            border: 1px solid rgba(255, 255, 255, 0.2);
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
            width: 34px;
            height: 34px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-bottom: 6px;
            color: white !important;
        }

        .card-stat-lux small {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.9;
        }

        .card-stat-lux h4 {
            font-size: 22px;
            font-weight: 800;
            margin: 0;
            line-height: 1;
        }

        /* PALET GRADASI WARNA CARD */
        .grad-blue {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        }

        .grad-orange {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        }

        .grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .grad-purple {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        }

        .grad-rose {
            background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%);
        }

        .grad-cyan {
            background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        }

        /* CARD MATERI DESKTOP */
        .card-materi {
            background: white;
            border-radius: 20px;
            border: none;
            padding: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .card-materi:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
        }

        .icon-materi-box {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
            color: #3B82F6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .badge-mapel {
            background: rgba(255, 255, 255, 0.25);
            color: white;
            font-size: 9px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            backdrop-filter: blur(4px);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            gap: 4px;
        }

        .btn-download-materi {
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
            color: white !important;
            border-radius: 12px;
            font-weight: 600;
            font-size: 12px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-link-materi {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white !important;
            border-radius: 12px;
            font-weight: 600;
            font-size: 12px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-download-materi:hover,
        .btn-link-materi:hover {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }

        /* FILTER CHIPS FILTER MAPEL */
        .filter-scroll {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 8px;
            margin-bottom: 20px;
            scrollbar-width: none;
        }

        .filter-scroll::-webkit-scrollbar {
            display: none;
        }

        .btn-filter-chip {
            background: white;
            color: #8F9BBA;
            border: 1px solid #E2E8F0;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-filter-chip.active,
        .btn-filter-chip:hover {
            background: #3B82F6;
            color: white;
            border-color: #3B82F6;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
        }

        /* DESAIN PPOB GRID 2 KOLOM WARNA-WARNI UNTUK MOBILE */
        .mobile-ppob-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .card-ppob-materi {
            border-radius: 20px;
            padding: 14px;
            color: white;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 185px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.2s ease;
        }

        .card-ppob-materi:active {
            transform: scale(0.97);
        }

        .card-ppob-materi .wm-card-icon {
            position: absolute;
            right: -12px;
            bottom: -15px;
            font-size: 85px;
            color: rgba(255, 255, 255, 0.16);
            transform: rotate(-15deg);
            pointer-events: none;
        }

        .card-ppob-materi .btn-action-mobile {
            background: rgba(255, 255, 255, 0.95);
            color: #1E293B !important;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 700;
            padding: 8px 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            border: none;
            width: 100%;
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

        /* RESPONSIVE MOBILE PPOB */
        @media (max-width: 992px) {
            body {
                padding-bottom: 80px !important;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .desktop-only {
                display: none !important;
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
                text-decoration: none !important;
                font-size: 10px;
                font-weight: 600;
                transition: all 0.2s ease;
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
                transition: all 0.2s ease;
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

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .mobile-only {
                display: none !important;
            }

            .bottom-nav {
                display: none !important;
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(15px);
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- HEADER BANNER FOTO LOKAL + ANTI-CACHE -->
        <div class="header-photo-banner reveal" style="background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.72) 0%, rgba(15, 23, 42, 0.42) 100%), url('<?= $bg_banner ?>?v=<?= $ver_banner ?>');">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="badge px-2.5 py-1 font-weight-bold d-inline-flex align-items-center" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); color: #fff; font-size: 9.5px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.25); gap: 5px;">
                    <i class="fi fi-rr-document-signed"></i> PORTAL MATERI SISWA
                </span>

                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="dashboard.php" class="btn-back-icon-only" title="Kembali ke Beranda">
                        <i class="fi fi-rr-arrow-left"></i>
                    </a>
                </div>
            </div>

            <div>
                <h4 class="font-weight-bold mb-1 text-white" style="font-size: 21px;">
                    Modul Pembelajaran
                </h4>
                <p class="mb-2 text-white d-flex align-items-center flex-wrap" style="font-size: 11.5px; opacity: 0.9; gap: 5px;">
                    <i class="fi fi-rr-book-open-cover"></i> Akses modul presentasi, file, dan referensi belajar dari guru pengampu.
                </p>
                <div class="d-inline-flex align-items-center text-white px-3 py-1" style="background: #10B981; border-radius: 10px; font-size: 11.5px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35); gap: 6px;">
                    <i class="fi fi-rr-school"></i>
                    <span>Kelas: <b><?= htmlspecialchars(strtoupper($nama_kelas)) ?></b> &bull; <b><?= $tot_materi ?> Modul</b></span>
                </div>
            </div>
        </div>

        <!-- 4 CARD STATISTIK WARNA-WARNI (TAMPIL DI MOBILE & DESKTOP) -->
        <div class="stat-grid-4 reveal">
            <div class="card-stat-lux grad-blue">
                <i class="fi fi-rr-document-signed wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-folder"></i></div>
                <div>
                    <small>TOTAL MODUL</small>
                    <h4><?= $tot_materi ?></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-orange">
                <i class="fi fi-rr-file-pdf wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-download"></i></div>
                <div>
                    <small>BERKAS FILE</small>
                    <h4><?= $tot_file ?></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-green">
                <i class="fi fi-rr-link wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-globe"></i></div>
                <div>
                    <small>LINK BELAJAR</small>
                    <h4><?= $tot_link ?></h4>
                </div>
            </div>

            <div class="card-stat-lux grad-purple">
                <i class="fi fi-rr-book-alt wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-apps"></i></div>
                <div>
                    <small>MATA PELAJARAN</small>
                    <h4><?= $tot_mapel ?></h4>
                </div>
            </div>
        </div>

        <!-- FILTER CHIP MAPEL -->
        <div class="filter-scroll reveal">
            <a href="materi.php" class="btn-filter-chip <?= empty($filter_mapel) ? 'active' : '' ?>">
                <i class="fi fi-rr-apps"></i> Semua Mapel
            </a>
            <?php
            if ($q_filter_mapel && mysqli_num_rows($q_filter_mapel) > 0):
                while ($fm = mysqli_fetch_assoc($q_filter_mapel)):
                    $act = ($filter_mapel == $fm['mapel']) ? 'active' : '';
            ?>
                    <a href="materi.php?mapel=<?= urlencode($fm['mapel']) ?>" class="btn-filter-chip <?= $act ?>">
                        <i class="fi fi-rr-book-alt"></i> <?= htmlspecialchars($fm['mapel']) ?>
                    </a>
            <?php
                endwhile;
            endif;
            ?>
        </div>

        <!-- ======================================================= -->
        <!-- 1. TAMPILAN MOBILE PPOB (GRID KOTAK WARNA-WARNI)        -->
        <!-- ======================================================= -->
        <div class="mobile-only reveal">
            <?php if (!empty($list_materi)): ?>
                <div class="mobile-ppob-grid">
                    <?php
                    $color_classes = ['grad-blue', 'grad-orange', 'grad-purple', 'grad-green', 'grad-rose', 'grad-cyan'];
                    $idx = 0;
                    foreach ($list_materi as $m):
                        $bg_card = $color_classes[$idx % count($color_classes)];
                        $idx++;

                        $file_ext  = !empty($m['file_materi']) ? strtolower(pathinfo($m['file_materi'], PATHINFO_EXTENSION)) : '';
                        $icon_file = 'fi-rr-document-signed';
                        if (in_array($file_ext, ['pdf'])) $icon_file = 'fi-rr-file-pdf';
                        elseif (in_array($file_ext, ['doc', 'docx'])) $icon_file = 'fi-rr-document';
                        elseif (in_array($file_ext, ['ppt', 'pptx'])) $icon_file = 'fi-rr-presentation';
                        elseif (in_array($file_ext, ['zip', 'rar'])) $icon_file = 'fi-rr-box-alt';
                    ?>
                        <div class="card-ppob-materi <?= $bg_card ?>">
                            <i class="fi <?= $icon_file ?> wm-card-icon"></i>

                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2 position-relative" style="z-index: 2;">
                                    <span class="badge-mapel">
                                        <i class="fi fi-rr-book-alt"></i> <?= htmlspecialchars($m['mapel']) ?>
                                    </span>
                                </div>

                                <h6 class="font-weight-bold mb-1 text-white position-relative text-truncate" style="font-size: 12.5px; z-index: 2;" title="<?= htmlspecialchars($m['judul_materi']) ?>">
                                    <?= htmlspecialchars($m['judul_materi']) ?>
                                </h6>

                                <small class="text-white-50 d-flex align-items-center mb-1 position-relative text-truncate" style="font-size: 9.5px; z-index: 2; gap: 4px;">
                                    <i class="fi fi-rr-portrait text-warning"></i> <?= htmlspecialchars($m['nama_guru'] ?? 'Guru Pengampu') ?>
                                </small>

                                <small class="text-white-50 d-flex align-items-center mb-2 position-relative" style="font-size: 9px; z-index: 2; gap: 4px;">
                                    <i class="fi fi-rr-clock"></i> <?= date('d M Y', strtotime($m['tanggal_upload'])) ?>
                                </small>

                                <?php if (!empty($m['deskripsi'])): ?>
                                    <p class="text-white-50 mb-2 position-relative" style="font-size: 9.5px; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; z-index: 2;">
                                        <?= htmlspecialchars($m['deskripsi']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="position-relative pt-2" style="z-index: 2;">
                                <?php if (!empty($m['file_materi'])): ?>
                                    <a href="../uploads/materi/<?= $m['file_materi'] ?>" download class="btn-action-mobile">
                                        <i class="fi <?= $icon_file ?> text-primary"></i> Unduh <?= strtoupper($file_ext ?: 'FILE') ?>
                                    </a>
                                <?php elseif (!empty($m['link_materi'])): ?>
                                    <a href="<?= htmlspecialchars($m['link_materi']) ?>" target="_blank" class="btn-action-mobile">
                                        <i class="fi fi-rr-link text-success"></i> Buka Link
                                    </a>
                                <?php else: ?>
                                    <button disabled class="btn-action-mobile opacity-75">
                                        <i class="fi fi-rr-cross-circle"></i> No File
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white p-4 rounded-20 text-center shadow-sm">
                    <i class="fi fi-rr-document-signed d-block text-muted mb-2" style="font-size: 32px;"></i>
                    <small class="text-muted font-weight-bold d-block">Belum Ada Modul untuk Kelas <?= htmlspecialchars($nama_kelas) ?></small>
                </div>
            <?php endif; ?>
        </div>

        <!-- ======================================================= -->
        <!-- 2. TAMPILAN KHUSUS DESKTOP (BENTO GRID MEWAH)           -->
        <!-- ======================================================= -->
        <div class="desktop-only reveal">
            <div class="row">
                <?php if (!empty($list_materi)): ?>
                    <?php foreach ($list_materi as $m):
                        $file_ext  = !empty($m['file_materi']) ? strtolower(pathinfo($m['file_materi'], PATHINFO_EXTENSION)) : '';
                        $icon_file = 'fi-rr-document';
                        if (in_array($file_ext, ['pdf'])) $icon_file = 'fi-rr-file-pdf';
                        elseif (in_array($file_ext, ['doc', 'docx'])) $icon_file = 'fi-rr-document-signed';
                        elseif (in_array($file_ext, ['ppt', 'pptx'])) $icon_file = 'fi-rr-presentation';
                        elseif (in_array($file_ext, ['zip', 'rar'])) $icon_file = 'fi-rr-box-alt';
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="card-materi">
                                <i class="fi fi-rr-document-signed" style="position: absolute; right: -15px; bottom: -15px; font-size: 110px; opacity: 0.04; pointer-events: none;"></i>

                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                                        <div class="icon-materi-box">
                                            <i class="fi <?= $icon_file ?>"></i>
                                        </div>
                                        <span class="badge-mapel text-primary" style="background: #EEF2FF;">
                                            <i class="fi fi-rr-book-alt"></i> <?= htmlspecialchars($m['mapel']) ?>
                                        </span>
                                    </div>
                                    <h6 class="font-weight-bold mb-1 position-relative" style="font-size: 15px; color: #1B2559; line-height: 1.4; z-index: 2;"><?= htmlspecialchars($m['judul_materi']) ?></h6>
                                    <small class="text-muted d-flex align-items-center mb-3 position-relative" style="font-size: 11px; z-index: 2; gap: 5px;">
                                        <i class="fi fi-rr-portrait text-primary"></i> <?= htmlspecialchars($m['nama_guru'] ?? 'Guru Pengampu') ?>
                                    </small>

                                    <?php if (!empty($m['deskripsi'])): ?>
                                        <p class="text-muted mb-3 position-relative" style="font-size: 12px; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; z-index: 2;">
                                            <?= htmlspecialchars($m['deskripsi']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <div class="pt-3 border-top mt-2 position-relative" style="z-index: 2;">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <small class="text-muted font-weight-bold d-inline-flex align-items-center" style="font-size: 10px; gap: 4px;">
                                            <i class="fi fi-rr-clock"></i> <?= date('d M Y, H:i', strtotime($m['tanggal_upload'])) ?>
                                        </small>
                                        <small class="text-uppercase font-weight-bold text-primary" style="font-size: 10px;"><?= $file_ext ? strtoupper($file_ext) : 'LINK' ?></small>
                                    </div>

                                    <div class="d-flex flex-column" style="gap: 8px;">
                                        <?php if (!empty($m['file_materi'])): ?>
                                            <a href="../uploads/materi/<?= $m['file_materi'] ?>" download class="btn-download-materi w-100">
                                                <i class="fi <?= $icon_file ?>"></i> Unduh Berkas Materi
                                            </a>
                                        <?php endif; ?>

                                        <?php if (!empty($m['link_materi'])): ?>
                                            <a href="<?= htmlspecialchars($m['link_materi']) ?>" target="_blank" class="btn-link-materi w-100">
                                                <i class="fi fi-rr-link"></i> Buka Link Eksternal
                                            </a>
                                        <?php endif; ?>

                                        <?php if (empty($m['file_materi']) && empty($m['link_materi'])): ?>
                                            <button disabled class="btn btn-light btn-block text-muted font-weight-bold" style="border-radius: 12px; font-size: 12px;">
                                                <i class="fi fi-rr-cross-circle mr-1"></i> Tidak Ada Lampiran
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5 bg-white shadow-sm" style="border-radius: 24px;">
                        <i class="fi fi-rr-document-signed d-block text-muted mb-3" style="font-size: 48px;"></i>
                        <h6 class="font-weight-bold text-muted mb-1">Belum Ada Materi Pelajaran</h6>
                        <small class="text-muted">Guru pengampu belum mengunggah berkas materi untuk kelas ini.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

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
        document.addEventListener("DOMContentLoaded", () => {
            document.querySelectorAll('.reveal').forEach((el, i) => {
                setTimeout(() => {
                    el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, i * 120);
            });
        });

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