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
$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$id_mapel = isset($_GET['id_mapel']) ? mysqli_real_escape_string($conn, $_GET['id_mapel']) : '';

$kelas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'"));
$mapel = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mapel WHERE id = '$id_mapel'"));

// --- LOGIKA AMBIL 3 SISWA TERBAIK ---
$query_top = mysqli_query($conn, "SELECT s.nama, AVG(n.skor) as rata_rata 
                              FROM siswa s 
                              JOIN nilai n ON s.id = n.id_siswa 
                              WHERE s.id_kelas = '$id_kelas' AND n.id_mapel = '$id_mapel'
                              GROUP BY s.id 
                              ORDER BY rata_rata DESC 
                              LIMIT 3");

// KATEGORI PENILAIAN MEWAH
$kategori = [
    ['kode' => 'UH',            'nama' => 'Ulangan Harian', 'icon' => 'fi fi-rr-edit',           'color_grad' => 'color-1', 'desc' => 'Evaluasi Harian'],
    ['kode' => 'STS_GANJIL',   'nama' => 'STS Ganjil',     'icon' => 'fi fi-rr-document-signed', 'color_grad' => 'color-2', 'desc' => 'Sumatif Tengah 1'],
    ['kode' => 'SAS',          'nama' => 'Sumatif Akhir',  'icon' => 'fi fi-rr-trophy',          'color_grad' => 'color-3', 'desc' => 'Ujian Akhir Semester'],
    ['kode' => 'STS_GENAP',    'nama' => 'STS Genap',      'icon' => 'fi fi-rr-clipboard',       'color_grad' => 'color-4', 'desc' => 'Sumatif Tengah 2'],
    ['kode' => 'AKHIR_JENJANG', 'nama' => 'Akhir Jenjang', 'icon' => 'fi fi-rr-graduation-cap', 'color_grad' => 'color-5', 'desc' => 'Evaluasi Akhir'],
    ['kode' => 'TP',           'nama' => 'Tugas & Proyek', 'icon' => 'fi fi-rr-list-check',      'color_grad' => 'color-6', 'desc' => 'Nilai Portofolio'],
];

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kategori Nilai | SMART SCHOOL</title>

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

        /* 📱 HEADER BANNER MOBILE */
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

        .btn-back-icon-only {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:active {
            transform: scale(0.92);
            background: rgba(255, 255, 255, 0.35);
        }

        /* 🏆 COMPACT RANKING PODIUM */
        .rank-card-ppob {
            background: white;
            border-radius: 14px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            margin-bottom: 10px;
        }

        .rank-icon-box {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            color: white;
            flex-shrink: 0;
        }

        /* 🛍️ GRID PPOB COMPACT KATEGORI */
        .ppob-grid-kategori {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            background: white;
            padding: 14px;
            border-radius: 18px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
            border: 1px solid #F1F5F9;
            margin-bottom: 16px;
        }

        .ppob-kat-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #F8FAFD;
            padding: 12px 6px;
            border-radius: 14px;
            border: 1px solid #E2E8F0;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            min-height: 115px;
            text-align: center;
        }

        .ppob-kat-card:active {
            transform: scale(0.95);
        }

        .ppob-kat-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            margin-bottom: 6px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            color: white !important;
        }

        .ppob-kat-label {
            font-size: 10px;
            font-weight: 700;
            line-height: 1.2;
            color: #0F172A;
            margin-bottom: 2px;
        }

        .ppob-kat-desc {
            font-size: 8px;
            font-weight: 600;
            color: #64748B;
        }

        .section-title-divider {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748B;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #E2E8F0;
        }

        /* GRADASI WARNA IKON PPOB */
        .color-1 {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .color-2 {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .color-3 {
            background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        }

        .color-4 {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .color-5 {
            background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        }

        .color-6 {
            background: linear-gradient(135deg, #EC4899 0%, #BE185D 100%);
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

            .nav-item-mobile[data-nav="rekap"] i {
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

            .ppob-grid-kategori {
                grid-template-columns: repeat(6, 1fr);
                gap: 14px;
                padding: 20px;
            }

            .ppob-kat-card {
                min-height: 130px;
            }

            .ppob-kat-icon {
                width: 48px;
                height: 48px;
                font-size: 20px;
            }

            .ppob-kat-label {
                font-size: 11.5px;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- 📱 MOBILE BANNER HEADER PPOB STYLE PRESENSI -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-trophy wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-document-signed mr-1"></i> E-RAPORT DIGITAL
                </span>
                <a href="proses_nilai.php?id_kelas=<?= $id_kelas ?>" class="btn-back-icon-only">
                    <i class="fi fi-rr-angle-left"></i>
                </a>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">
                <?= htmlspecialchars($mapel['nama_mapel'] ?? 'Mapel') ?>
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">
                <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas: <b><?= htmlspecialchars($kelas['nama_kelas'] ?? '-') ?></b>
            </p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <a href="proses_nilai.php?id_kelas=<?= $id_kelas ?>" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:12px; background:white; box-shadow:0 2px 8px rgba(0,0,0,0.02);" title="Kembali">
                        <i class="fi fi-rr-angle-left text-primary"></i>
                    </a>
                    <div>
                        <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                            Kelola Kategori E-Raport
                        </h2>
                        <p class="text-muted font-weight-semibold small mb-0">
                            Mapel: <b class="text-primary"><?= htmlspecialchars($mapel['nama_mapel'] ?? '-') ?></b> • Kelas: <b><?= htmlspecialchars($kelas['nama_kelas'] ?? '-') ?></b>
                        </p>
                    </div>
                </div>
                <span class="badge px-3 py-2 border font-weight-bold" style="background: white; color: #0F172A; border-radius: 10px; font-size: 11px;">
                    <i class="fi fi-rr-building text-primary mr-1"></i> SMART SCHOOL
                </span>
            </div>
        </div>

        <!-- 🏆 PODIUM SISWA TERBAIK -->
        <?php if ($query_top && mysqli_num_rows($query_top) > 0): ?>
            <div class="section-title-divider">
                <i class="fi fi-sr-trophy text-warning"></i> Top 3 Nilai Tertinggi
            </div>
            <div class="row mb-2">
                <?php
                $rank_grads = ['color-1', 'color-2', 'color-4'];
                $rank_icons = ['fi fi-sr-crown', 'fi fi-sr-trophy', 'fi fi-rr-award'];
                $r_i = 0;
                while ($top = mysqli_fetch_assoc($query_top)):
                ?>
                    <div class="col-12 col-md-4">
                        <div class="rank-card-ppob">
                            <div class="rank-icon-box <?= $rank_grads[$r_i % 3] ?>">
                                <i class="<?= $rank_icons[$r_i % 3] ?>"></i>
                            </div>
                            <div class="overflow-hidden flex-fill">
                                <h6 class="font-weight-bold mb-0 text-dark text-truncate" style="font-size: 12px;">
                                    <?= htmlspecialchars($top['nama']) ?>
                                </h6>
                                <span class="text-muted" style="font-size: 9.5px; font-weight:600;">
                                    Rata-rata: <b class="text-primary"><?= number_format($top['rata_rata'], 1) ?></b>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php
                    $r_i++;
                endwhile;
                ?>
            </div>
        <?php endif; ?>

        <!-- 🛍️ GRID PPOB KARTU KECIL KATEGORI -->
        <div class="section-title-divider">
            <i class="fi fi-rr-list-check text-primary"></i> Kategori Penilaian
        </div>

        <div class="ppob-grid-kategori">
            <?php foreach ($kategori as $kat): ?>
                <a href="detail_nilai.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $kat['kode'] ?>" class="ppob-kat-card">
                    <div class="ppob-kat-icon <?= $kat['color_grad'] ?>">
                        <i class="<?= $kat['icon'] ?>"></i>
                    </div>
                    <span class="ppob-kat-label"><?= $kat['nama'] ?></span>
                    <span class="ppob-kat-desc"><?= $kat['desc'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>

    </div>

    <!-- F. BOTTOM NAV MOBILE WARNA WARNI (BERANDA, PRESENSI, JADWAL, REKAP, PROFIL) -->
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
        <a href="rekap_presensi.php" class="nav-item-mobile <?= ($current_page == 'rekap_presensi.php' || $current_page == 'nilai.php') ? 'active' : ''; ?>" data-nav="rekap">
            <i class="fi fi-rr-chart-pie"></i>
            <span>Rekap</span>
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