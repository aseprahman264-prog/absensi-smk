<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// 1. Proteksi Akses Session Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// 1. Ambil ID Siswa dari URL
$id_siswa = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

if (!$id_siswa) {
    header("Location: siswa.php");
    exit;
}

// 2. Query Data Siswa & Kelas
$query_siswa = mysqli_query($conn, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id = '$id_siswa'");
$s = mysqli_fetch_assoc($query_siswa);

if (!$s) {
    header("Location: siswa.php");
    exit;
}

// 3. Hitung Statistik Absensi Siswa Ini
$st_hadir = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM presensi WHERE id_siswa = '$id_siswa' AND status = 'H'"))['total'] ?? 0;
$st_sakit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM presensi WHERE id_siswa = '$id_siswa' AND status = 'S'"))['total'] ?? 0;
$st_izin  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM presensi WHERE id_siswa = '$id_siswa' AND status = 'I'"))['total'] ?? 0;
$st_alpa  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM presensi WHERE id_siswa = '$id_siswa' AND status = 'A'"))['total'] ?? 0;

$total_pertemuan = $st_hadir + $st_sakit + $st_izin + $st_alpa;
$persen_kehadiran = ($total_pertemuan > 0) ? round(($st_hadir / $total_pertemuan) * 100) : 0;

// 4. Query Riwayat Absensi yang Diperbaiki
$sql_history = "
    SELECT p.*, 
           COALESCE(m.nama_mapel, 'Presensi Harian') as nama_mapel 
    FROM presensi p
    LEFT JOIN jadwal j ON p.id_jadwal = j.id_jadwal
    LEFT JOIN mapel m ON j.id_mapel = m.id
    WHERE p.id_siswa = '$id_siswa' 
    ORDER BY p.tanggal DESC, p.id_presensi DESC
";

$query_history = mysqli_query($conn, $sql_history);

// Penanganan Jika Query Error agar tidak crash
if (!$query_history) {
    $query_history = mysqli_query($conn, "SELECT *, 'Presensi Harian' as nama_mapel FROM presensi WHERE id_siswa = '$id_siswa' ORDER BY tanggal DESC");
}

// Penentuan Foto Siswa dari DB / Placeholder
$foto_siswa = !empty($s['foto']) ? $s['foto'] : '';
$foto_url = (!empty($foto_siswa) && file_exists('../uploads/siswa/' . $foto_siswa))
    ? '../uploads/siswa/' . $foto_siswa
    : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Kehadiran | <?= htmlspecialchars($s['nama']) ?></title>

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

        /* 📊 CARDS STATISTIK SUMMARY MEWAH */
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
            color: white;
        }

        .bg-grad-hadir {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .bg-grad-sakit {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .bg-grad-izin {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .bg-grad-alpa {
            background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%);
        }

        /* 💻 GLASS CARD CONTAINER DESKTOP */
        .glass-card {
            background: white;
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            position: relative;
        }

        .avatar-siswa-lg {
            width: 80px;
            height: 80px;
            border-radius: 18px;
            object-fit: cover;
            border: 2px solid #E2E8F0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        }

        /* TIMELINE HISTORI ABSENSI MEWAH */
        .timeline-box {
            border-left: 2px dashed #CBD5E1;
            margin-left: 12px;
            padding-left: 20px;
            position: relative;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 14px;
        }

        .timeline-dot {
            position: absolute;
            left: -28px;
            top: 10px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 2.5px solid white;
            box-shadow: 0 0 6px rgba(0, 0, 0, 0.1);
        }

        .timeline-content-card {
            background: white;
            border-radius: 14px;
            padding: 12px 16px;
            border: 1px solid #F1F5F9;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }

        .timeline-content-card:hover {
            border-color: #CBD5E1;
            transform: translateX(3px);
        }

        /* 📱 MOBILE VIEW STYLING */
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
            <i class="fi fi-rr-clock-three wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-time-past mr-1"></i> ABSENCE HISTORY
                </span>
                <a href="data_siswa.php" class="btn-back-icon-only">
                    <i class="fi fi-rr-angle-left"></i>
                </a>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Riwayat Kehadiran Siswa</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Pantau rekapitulasi histori kehadiran harian.</p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center">
                <a href="siswa.php" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:12px; background:white; box-shadow:0 2px 8px rgba(0,0,0,0.02);" title="Kembali">
                    <i class="fi fi-rr-angle-left text-primary"></i>
                </a>
                <div>
                    <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                        <i class="fi fi-rr-id-badge text-primary mr-2"></i>Riwayat Kehadiran Siswa
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0">Laporan rekapitulasi histori presensi siswa secara real-time.</p>
                </div>
            </div>
        </div>

        <!-- 📊 KARTU STATISTIK SUMMARY -->
        <div class="row mb-1">
            <!-- Hadir -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-hadir">
                    <i class="fi fi-sr-check-circle wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">HADIR</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $st_hadir ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-user-check"></i>
                    </div>
                </div>
            </div>

            <!-- Sakit -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-sakit">
                    <i class="fi fi-rr-hospital wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">SAKIT</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $st_sakit ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-headside-cough"></i>
                    </div>
                </div>
            </div>

            <!-- Izin -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-izin">
                    <i class="fi fi-rr-document wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">IZIN</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $st_izin ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-envelope-open"></i>
                    </div>
                </div>
            </div>

            <!-- Alpa -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-alpa">
                    <i class="fi fi-sr-cross-circle wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">ALPA / ABSEN</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $st_alpa ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-user-xmark"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- CONTENT GRID -->
        <div class="row">
            <!-- LEFT CARD: PROFIL SISWA & DOUGHNUT PROGRESS -->
            <div class="col-12 col-lg-4 mb-3">
                <div class="glass-card text-center position-relative overflow-hidden">
                    <i class="fi fi-rr-graduation-cap position-absolute" style="right: -15px; bottom: -20px; font-size: 100px; color: rgba(37, 99, 235, 0.04); transform: rotate(-10deg); pointer-events: none;"></i>

                    <img src="<?= $foto_url ?>" alt="Foto <?= htmlspecialchars($s['nama']) ?>" class="avatar-siswa-lg mb-2">

                    <h5 class="font-weight-bold mb-1 text-dark" style="font-size: 14.5px;"><?= htmlspecialchars($s['nama']) ?></h5>
                    <p class="text-muted small font-weight-bold mb-3" style="font-size: 11px;">
                        <i class="fi fi-rr-id-badge text-primary mr-1"></i> NIS: <b><?= htmlspecialchars($s['nis']) ?></b> • Kelas <b><?= htmlspecialchars($s['nama_kelas'] ?? 'Umum') ?></b>
                    </p>

                    <!-- PERSENTASE KEHADIRAN -->
                    <div class="p-3 mb-1 bg-light text-left" style="border: 1px dashed #CBD5E1; border-radius: 12px;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <small class="font-weight-bold text-muted" style="font-size: 10.5px;"><i class="fi fi-rr-stats text-success mr-1"></i> Tingkat Kehadiran</small>
                            <span class="font-weight-bold text-primary" style="font-size: 12px;"><?= $persen_kehadiran ?>%</span>
                        </div>
                        <div class="progress" style="height: 7px; border-radius: 8px; background: #E2E8F0;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $persen_kehadiran ?>%; border-radius: 8px;"></div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- RIGHT CARD: TIMELINE HISTORI ABSENSI -->
            <div class="col-12 col-lg-8">
                <div class="glass-card">
                    <i class="fi fi-rr-calendar-check position-absolute" style="right: 10px; top: 10px; font-size: 100px; color: rgba(0, 0, 0, 0.02); pointer-events: none;"></i>

                    <h5 class="font-weight-bold mb-3 text-dark d-flex align-items-center justify-content-between" style="font-size: 14.5px;">
                        <span><i class="fi fi-rr-list-check text-primary mr-2"></i> Aktivitas Absensi Terbaru</span>
                        <span class="badge px-2 py-1 font-weight-bold" style="background: #EFF6FF; color: #1D4ED8; font-size: 10px; border-radius: 6px; border: 1px solid #BFDBFE;">
                            <i class="fi fi-rr-time-past mr-1"></i> Total: <?= $total_pertemuan ?> Pertemuan
                        </span>
                    </h5>

                    <div class="timeline-box">
                        <?php if ($query_history && mysqli_num_rows($query_history) > 0): ?>
                            <?php while ($h = mysqli_fetch_assoc($query_history)):
                                $st = strtoupper($h['status']);
                                $bg = ($st == 'H') ? '#10B981' : (($st == 'S') ? '#2563EB' : (($st == 'I') ? '#F59E0B' : '#EF4444'));
                                $bg_soft = ($st == 'H') ? '#DCFCE7' : (($st == 'S') ? '#EFF6FF' : (($st == 'I') ? '#FEF3C7' : '#FEE2E2'));
                                $text_color = ($st == 'H') ? '#15803D' : (($st == 'S') ? '#1D4ED8' : (($st == 'I') ? '#B45309' : '#B91C1C'));
                                $status_long = ($st == 'H') ? 'Hadir di Kelas' : (($st == 'S') ? 'Sakit' : (($st == 'I') ? 'Izin' : 'Tanpa Keterangan (Alpa)'));
                                $icon_st = ($st == 'H') ? 'fi-sr-check-circle' : (($st == 'S') ? 'fi-rr-hospital' : (($st == 'I') ? 'fi-rr-document' : 'fi-sr-cross-circle'));
                            ?>
                                <div class="timeline-item">
                                    <div class="timeline-dot" style="background: <?= $bg ?>;"></div>
                                    <div class="timeline-content-card d-flex align-items-center justify-content-between">
                                        <div>
                                            <h6 class="font-weight-bold mb-1 text-dark" style="font-size: 12.5px;">
                                                <i class="fi <?= $icon_st ?> mr-1" style="color: <?= $bg ?>;"></i> <?= $status_long ?>
                                            </h6>
                                            <div class="d-flex align-items-center gap-2 small text-muted font-weight-semibold" style="font-size: 10px;">
                                                <span><i class="fi fi-rr-calendar mr-1 text-primary"></i> <?= date('d F Y', strtotime($h['tanggal'])) ?></span>
                                                • <span><i class="fi fi-rr-book-alt mr-1 text-info"></i> <?= htmlspecialchars($h['nama_mapel']) ?></span>
                                            </div>
                                        </div>
                                        <span class="badge px-2 py-1 font-weight-bold" style="background: <?= $bg_soft ?>; color: <?= $text_color ?>; border-radius: 6px; font-size: 10px;">
                                            STATUS: <?= $st ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fi fi-rr-document text-muted mb-2" style="font-size: 36px; opacity: 0.3;"></i>
                                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">Belum Ada Riwayat</h6>
                                <p class="text-muted small mb-0" style="font-size: 10.5px;">Siswa ini belum memiliki data riwayat absensi di sistem.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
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