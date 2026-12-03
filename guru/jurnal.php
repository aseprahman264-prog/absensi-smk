<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// Proteksi Akses Session Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// Ambil data profil guru login
$q_me = mysqli_query($conn, "SELECT id, nip, nama FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$d_me = mysqli_fetch_assoc($q_me);

$nama_saya = $d_me['nama'] ?? 'Guru';
$id_guru   = $d_me['id'] ?? $id_user;

// Ambil data jurnal mengajar dengan relasi tabel
$sql_tabel = "SELECT jn.*, k.nama_kelas, m.nama_mapel 
              FROM jurnal_guru jn 
              LEFT JOIN jadwal jd ON jn.id_jadwal = jd.id_jadwal 
              LEFT JOIN kelas k ON jd.id_kelas = k.id_kelas 
              LEFT JOIN mapel m ON jd.id_mapel = m.id 
              WHERE jn.id_guru = '$id_guru' 
              ORDER BY jn.tanggal DESC, jn.id_jurnal DESC";

$query_jurnal = mysqli_query($conn, $sql_tabel);

// Hitung data untuk statistik
$total_jurnal = 0;
$total_verified = 0;
$total_pending = 0;

$jurnal_data = [];

if ($query_jurnal) {
    while ($row = mysqli_fetch_assoc($query_jurnal)) {
        $jurnal_data[] = $row;
        $total_jurnal++;
        if (isset($row['status_verifikasi']) && strtolower($row['status_verifikasi']) === 'verified') {
            $total_verified++;
        } else {
            $total_pending++;
        }
    }
}

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Mengajar | SMART SCHOOL</title>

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

        /* 📊 CARD STATISTIK LUXURY DESKTOP */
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
            color: #FFFFFF;
        }

        .bg-grad-blue {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .bg-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .bg-grad-orange {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        /* 💻 TABLE STYLING DESKTOP */
        .card-table {
            background: white;
            border-radius: 18px;
            border: 1px solid #F1F5F9;
            padding: 18px;
            box-shadow: 0px 4px 18px rgba(0, 0, 0, 0.02);
            margin-bottom: 16px;
        }

        .table thead th {
            background: #F8FAFC;
            color: #64748B;
            text-transform: uppercase;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #E2E8F0;
            padding: 12px 14px;
        }

        .table tbody td {
            padding: 14px;
            vertical-align: middle;
            font-weight: 600;
            color: #0F172A;
            border-bottom: 1px solid #F1F5F9;
            font-size: 12.5px;
        }

        .table tbody tr:hover {
            background-color: #F8FAFC;
        }

        /* BADGES */
        .badge-status {
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 9.5px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .bg-pending {
            background: #FFF7ED;
            color: #C2410C;
            border: 1px solid #FFEDD5;
        }

        .bg-verified {
            background: #DCFCE7;
            color: #15803D;
            border: 1px solid #BBF7D0;
        }

        /* BUTTON ADD */
        .btn-add {
            background: linear-gradient(135deg, #2563EB, #1D4ED8);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 8px 16px;
            font-weight: 700;
            font-size: 11.5px;
            box-shadow: 0px 4px 12px rgba(37, 99, 235, 0.2);
            transition: all 0.2s;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-add:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0px 8px 18px rgba(37, 99, 235, 0.3);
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

        .jurnal-card-mobile {
            background: white;
            border-radius: 16px;
            padding: 14px;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            transition: all 0.2s ease;
        }

        .jurnal-card-mobile:active {
            transform: scale(0.98);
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
        <div class="container-fluid p-0">

            <!-- 📱 HEADER BANNER MOBILE -->
            <div class="mobile-only-view mobile-header-ppob">
                <i class="fi fi-rr-notebook wm-bg"></i>
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                        <i class="fi fi-rr-book-alt mr-1"></i> JOURNAL PORTAL
                    </span>
                    <small style="font-size: 9.5px; opacity: 0.85;"><?= date('d M Y') ?></small>
                </div>
                <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Jurnal Mengajar Guru</h5>
                <p class="mb-0 text-white-50" style="font-size: 10px;">Laporan harian Kegiatan Belajar Mengajar (KBM).</p>
            </div>

            <!-- 💻 HEADER DESKTOP -->
            <div class="desktop-only-view mb-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                            <i class="fi fi-rr-notebook text-primary mr-2"></i>Jurnal Mengajar
                        </h2>
                        <p class="text-muted font-weight-semibold small mb-0">Kelola dan pantau laporan KBM harian Anda secara sistematis.</p>
                    </div>
                    <a href="tambah_jurnal.php" class="btn-add">
                        <i class="fi fi-rr-add"></i> Tambah Jurnal Baru
                    </a>
                </div>
            </div>

            <!-- 📊 CARDS STATISTIK -->
            <div class="row mb-1">
                <div class="col-6 col-lg-4">
                    <div class="stat-card-luxury bg-grad-blue">
                        <i class="fi fi-rr-book-alt wm-icon"></i>
                        <div>
                            <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TOTAL LAPORAN</small>
                            <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_jurnal ?></h3>
                        </div>
                        <div class="icon-box-circle">
                            <i class="fi fi-rr-notebook"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-4">
                    <div class="stat-card-luxury bg-grad-green">
                        <i class="fi fi-sr-check-circle wm-icon"></i>
                        <div>
                            <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">VERIFIED</small>
                            <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_verified ?></h3>
                        </div>
                        <div class="icon-box-circle">
                            <i class="fi fi-sr-check-circle"></i>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="stat-card-luxury bg-grad-orange">
                        <i class="fi fi-rr-clock wm-icon"></i>
                        <div>
                            <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">PENDING VERIFIKASI</small>
                            <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_pending ?></h3>
                        </div>
                        <div class="icon-box-circle">
                            <i class="fi fi-rr-time-fast"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 📱 BUTTON TAMBAH JURNAL DI MOBILE -->
            <div class="mobile-only-view mb-3">
                <a href="tambah_jurnal.php" class="btn btn-primary btn-block font-weight-bold py-2 shadow-sm d-flex align-items-center justify-content-center gap-2" style="border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none; font-size: 11.5px;">
                    <i class="fi fi-rr-add mr-1"></i> Buat Jurnal Baru
                </a>
            </div>

            <!-- 💻 TAMPILAN TABLE DESKTOP -->
            <div class="card-table desktop-only-view">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal & Waktu</th>
                                <th>Kelas & Mata Pelajaran</th>
                                <th>Materi Pembahasan</th>
                                <th>Status Verifikasi</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($jurnal_data)): ?>
                                <?php foreach ($jurnal_data as $row): ?>
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                            <small class="text-muted font-weight-semibold"><?= date('l', strtotime($row['tanggal'])) ?></small>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark">Kelas <?= htmlspecialchars($row['nama_kelas'] ?? 'Umum') ?></div>
                                            <div class="text-primary small font-weight-bold"><?= htmlspecialchars($row['nama_mapel'] ?? '-') ?></div>
                                        </td>
                                        <td style="max-width: 320px;">
                                            <span class="d-block text-truncate font-weight-bold text-dark"><?= htmlspecialchars($row['materi'] ?? '-') ?></span>
                                            <small class="text-muted">Metode: <b><?= htmlspecialchars($row['metode'] ?? 'Tatap Muka') ?></b></small>
                                        </td>
                                        <td>
                                            <?php if (isset($row['status_verifikasi']) && strtolower($row['status_verifikasi']) === 'verified'): ?>
                                                <span class="badge-status bg-verified"><i class="fi fi-sr-check-circle"></i> VERIFIED</span>
                                            <?php else: ?>
                                                <span class="badge-status bg-pending"><i class="fi fi-rr-clock"></i> PENDING</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="detail_jurnal.php?id=<?= $row['id_jurnal'] ?? '' ?>" class="btn btn-light btn-sm rounded-lg px-3 font-weight-bold text-primary border shadow-sm" style="font-size: 11px;">
                                                <i class="fi fi-rr-eye mr-1"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-secondary">
                                        <i class="fi fi-rr-folder-open mb-2" style="font-size: 36px; opacity: 0.3;"></i>
                                        <div class="font-weight-bold">Belum Ada Data Jurnal</div>
                                        <small>Silakan buat laporan KBM harian Anda dengan tombol di atas.</small>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 📱 TAMPILAN CARD LIST MOBILE -->
            <div class="mobile-only-view">
                <?php if (!empty($jurnal_data)): ?>
                    <?php foreach ($jurnal_data as $row): ?>
                        <div class="jurnal-card-mobile">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge px-2 py-1" style="background: #EFF6FF; color: #2563EB; border-radius: 6px; font-size: 9px; font-weight: 700;">
                                    <i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y', strtotime($row['tanggal'])) ?>
                                </span>
                                <?php if (isset($row['status_verifikasi']) && strtolower($row['status_verifikasi']) === 'verified'): ?>
                                    <span class="badge-status bg-verified"><i class="fi fi-sr-check-circle"></i> VERIFIED</span>
                                <?php else: ?>
                                    <span class="badge-status bg-pending"><i class="fi fi-rr-clock"></i> PENDING</span>
                                <?php endif; ?>
                            </div>

                            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13px;"><?= htmlspecialchars($row['nama_mapel'] ?? '-') ?></h6>
                            <p class="text-muted small mb-2 font-weight-semibold" style="font-size: 10.5px;">
                                <i class="fi fi-rr-graduation-cap text-primary mr-1"></i> Kelas <?= htmlspecialchars($row['nama_kelas'] ?? 'Umum') ?>
                            </p>

                            <div class="p-2 mb-2 bg-light rounded-lg" style="font-size: 11px; border: 1px dashed #E2E8F0;">
                                <div class="text-dark font-weight-bold text-truncate"><?= htmlspecialchars($row['materi'] ?? '-') ?></div>
                                <small class="text-secondary d-block mt-1">Metode: <b><?= htmlspecialchars($row['metode'] ?? 'Tatap Muka') ?></b></small>
                            </div>

                            <a href="detail_jurnal.php?id=<?= $row['id_jurnal'] ?? '' ?>" class="btn btn-sm btn-outline-primary btn-block font-weight-bold d-flex align-items-center justify-content-center gap-1" style="border-radius: 8px; font-size: 10.5px;">
                                <i class="fi fi-rr-eye mr-1"></i> Lihat Detail Jurnal
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- STATE KOSONG MOBILE -->
                    <div class="card border-0 shadow-sm text-center py-5 px-3" style="border-radius: 18px; background: white;">
                        <i class="fi fi-rr-notebook text-muted mb-2" style="font-size: 36px; opacity: 0.3;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Belum Ada Jurnal</h6>
                        <p class="text-muted small mb-0" style="font-size: 10.5px;">Klik tombol buat jurnal baru di atas untuk menambah laporan harian KBM.</p>
                    </div>
                <?php endif; ?>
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