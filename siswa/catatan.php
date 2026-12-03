<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

/** @var mysqli $conn */

// 1. Proteksi Khusus Login Siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$current_page    = basename($_SERVER['PHP_SELF']);
$id_user_session = $_SESSION['id_user'] ?? $_SESSION['id'] ?? '';
$nisn_session    = $_SESSION['nisn'] ?? $id_user_session;

// 2. AMBIL IDENTITAS KUAT SISWA (ID, NIS, EMAIL) DARI TABEL `siswa`
$sql_siswa = "SELECT s.*, k.nama_kelas, k.kelas AS tingkat_kelas 
              FROM siswa s 
              LEFT JOIN kelas k ON (s.id_kelas = k.id_kelas OR s.id_kelas = k.id) 
              WHERE s.nis = '$nisn_session' OR s.id = '$id_user_session' OR s.email = '$id_user_session'";

$q_siswa = mysqli_query($conn, $sql_siswa);

if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
    $siswa          = mysqli_fetch_assoc($q_siswa);
    $nama_siswa_fix = $siswa['nama'];
    $nisn_fix       = !empty($siswa['nis']) ? $siswa['nis'] : $nisn_session;
    $id_siswa_pk    = $siswa['id'];
    $kelas_fix      = !empty($siswa['nama_kelas']) ? $siswa['nama_kelas'] : (!empty($siswa['tingkat_kelas']) ? $siswa['tingkat_kelas'] : $siswa['id_kelas']);
} else {
    $nama_siswa_fix = $_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Siswa';
    $nisn_fix       = $nisn_session;
    $id_siswa_pk    = $id_user_session;
    $kelas_fix      = $_SESSION['kelas'] ?? $_SESSION['id_kelas'] ?? '-';
}

// 3. QUERY DATA PELANGGARAN SISWA DARI TABEL `pelanggaran_siswa`
$sql_pelanggaran = "SELECT p.*, p.tanggal AS tgl_pelanggaran 
                    FROM pelanggaran_siswa p 
                    WHERE (p.nis = '$nisn_fix' OR p.nis = '$nisn_session' OR p.nama_siswa LIKE '%$nama_siswa_fix%') 
                    ORDER BY p.tanggal DESC, p.id DESC";

$q_pelanggaran = mysqli_query($conn, $sql_pelanggaran);

$list_pelanggaran = [];
$total_poin       = 0;
$total_kasus      = 0;

if ($q_pelanggaran) {
    while ($row = mysqli_fetch_assoc($q_pelanggaran)) {
        $list_pelanggaran[] = $row;
        $total_poin  += (int)($row['poin'] ?? 0);
        $total_kasus++;
    }
}

// STATUS KEDISIPLINAN BERDASARKAN POIN
$status_kedisiplinan = "Sangat Baik";
$badge_status_class  = "badge-success";

if ($total_poin >= 100) {
    $status_kedisiplinan = "Sanksi Berat / DO";
    $badge_status_class  = "badge-danger";
} elseif ($total_poin >= 50) {
    $status_kedisiplinan = "Peringatan Tinggi";
    $badge_status_class  = "badge-danger";
} elseif ($total_poin >= 20) {
    $status_kedisiplinan = "Perhatian Khusus";
    $badge_status_class  = "badge-warning";
}

include_once '../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Pelanggaran Siswa | AbsenGo</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background: #F4F7FE;
            color: #1B2559;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .pelanggaran-banner {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            border-radius: 24px;
            padding: 30px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(239, 68, 68, 0.25);
            margin-bottom: 25px;
        }

        .wm-bg-icon {
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 140px;
            color: rgba(255, 255, 255, 0.12);
            transform: rotate(-15deg);
            pointer-events: none;
        }

        .stat-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 22px;
        }

        .card-stat-lux {
            border-radius: 20px;
            padding: 18px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 110px;
        }

        .card-stat-lux .wm-card-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 75px;
            color: rgba(255, 255, 255, 0.18);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .grad-red {
            background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%);
        }

        .grad-orange {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .grad-blue {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .card-pelanggaran {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.03);
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .card-pelanggaran:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
            border-color: #EF4444;
        }

        .badge-poin-danger {
            background: #FEF2F2;
            color: #EF4444;
            font-weight: 800;
            padding: 6px 14px;
            border-radius: 12px;
            font-size: 12px;
            border: 1px solid #FCA5A5;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px !important;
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

            .mobile-header-pelanggaran {
                background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
                border-radius: 20px;
                padding: 20px;
                color: white;
                position: relative;
                overflow: hidden;
                margin-bottom: 15px;
            }

            .stat-grid-3 {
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
                font-size: 10px;
                font-weight: 600;
            }

            .nav-item-mobile i {
                font-size: 19px;
                margin-bottom: 3px;
            }

            .nav-item-mobile.active {
                color: #1B2559 !important;
                font-weight: 700;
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

        <!-- 📱 1. MOBILE VIEW PPOB -->
        <div class="mobile-only">
            <div class="mobile-header-pelanggaran reveal">
                <i class="fi fi-rr-shield-exclamation wm-bg-icon" style="font-size: 100px;"></i>
                <div class="d-flex align-items-center justify-content-between mb-2 position-relative" style="z-index: 2;">
                    <span class="badge badge-light text-danger font-weight-bold px-2.5 py-1" style="font-size: 9px; border-radius: 6px;">
                        <i class="fi fi-rr-id-card mr-1"></i> NIS: <?= htmlspecialchars($nisn_fix) ?>
                    </span>
                    <a href="dashboard.php" class="text-white"><i class="fi fi-rr-arrow-left font-weight-bold" style="font-size: 18px;"></i></a>
                </div>
                <h5 class="font-weight-bold mb-1 text-white position-relative" style="z-index: 2;">Catatan Pelanggaran</h5>
                <p class="mb-0 text-white-50 position-relative" style="font-size: 11px; z-index: 2;">Rekapitulasi poin kedisiplinan <b><?= htmlspecialchars($nama_siswa_fix) ?></b></p>
            </div>

            <!-- STATISTIK MOBILE -->
            <div class="stat-grid-3 reveal">
                <div class="card-stat-lux grad-red">
                    <i class="fi fi-rr-shield-exclamation wm-card-icon"></i>
                    <small class="text-uppercase font-weight-bold opacity-75" style="font-size: 9px;">TOTAL POIN</small>
                    <h3 class="font-weight-bold mb-0"><?= $total_poin ?></h3>
                </div>
                <div class="card-stat-lux grad-orange">
                    <i class="fi fi-rr-list-check wm-card-icon"></i>
                    <small class="text-uppercase font-weight-bold opacity-75" style="font-size: 9px;">TOTAL KASUS</small>
                    <h3 class="font-weight-bold mb-0"><?= $total_kasus ?></h3>
                </div>
                <div class="card-stat-lux grad-blue" style="grid-column: span 2;">
                    <i class="fi fi-rr-diploma wm-card-icon"></i>
                    <small class="text-uppercase font-weight-bold opacity-75" style="font-size: 9px;">STATUS SISWA</small>
                    <h5 class="font-weight-bold mb-0 text-truncate"><?= $status_kedisiplinan ?></h5>
                </div>
            </div>

            <div class="reveal">
                <?php if (!empty($list_pelanggaran)): ?>
                    <?php foreach ($list_pelanggaran as $p): ?>
                        <div class="card-pelanggaran">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge badge-light border font-weight-bold text-muted" style="font-size: 9px; border-radius: 6px;">
                                    <i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y', strtotime($p['tgl_pelanggaran'])) ?>
                                </span>
                                <span class="badge-poin-danger">+<?= (int)$p['poin'] ?> Poin</span>
                            </div>
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 13.5px;"><?= htmlspecialchars($p['jenis_pelanggaran']) ?></h6>

                            <?php if (!empty($p['tindakan'])): ?>
                                <div class="p-2.5 rounded-12 bg-light mb-2" style="font-size: 11px;">
                                    <span class="font-weight-bold text-muted d-block" style="font-size: 9.5px;">TINDAKAN / SANKSI:</span>
                                    <span class="text-dark font-weight-bold"><?= htmlspecialchars($p['tindakan']) ?></span>
                                </div>
                            <?php endif; ?>

                            <small class="text-muted d-block" style="font-size: 9.5px;">
                                <i class="fi fi-rr-clock mr-1"></i> Dicatat: <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="bg-white p-4 rounded-20 text-center reveal shadow-sm">
                        <i class="fi fi-rr-checkbox d-block text-success mb-2" style="font-size: 40px;"></i>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">Tidak Ada Catatan Pelanggaran</h6>
                        <small class="text-muted">Pertahankan kedisiplinan dan tata tertib sekolah Anda!</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 💻 2. DESKTOP VIEW -->
        <div class="desktop-only">
            <div class="pelanggaran-banner reveal">
                <i class="fi fi-rr-shield-exclamation wm-bg-icon"></i>
                <div class="position-relative" style="z-index: 2;">
                    <span class="badge badge-light font-weight-bold text-danger px-3 py-1 mb-2" style="border-radius: 50px; font-size: 11px;">
                        <i class="fi fi-rr-school mr-1"></i> KELAS <?= strtoupper($kelas_fix) ?>
                    </span>
                    <h3 class="font-weight-bold text-white mb-1">Catatan Pelanggaran & Poin Kedisiplinan</h3>
                    <p class="text-white-50 mb-0" style="font-size: 13px;">Data transparansi pelanggaran dan tindakan tata tertib siswa <b><?= htmlspecialchars($nama_siswa_fix) ?></b>.</p>
                </div>
            </div>

            <!-- STATISTIK DESKTOP -->
            <div class="stat-grid-3 reveal">
                <div class="card-stat-lux grad-red">
                    <i class="fi fi-rr-shield-exclamation wm-card-icon"></i>
                    <small class="text-uppercase font-weight-bold opacity-75">AKUMULASI POIN</small>
                    <h2 class="font-weight-bold mb-0"><?= $total_poin ?> <small style="font-size: 14px;">Poin</small></h2>
                </div>
                <div class="card-stat-lux grad-orange">
                    <i class="fi fi-rr-list-check wm-card-icon"></i>
                    <small class="text-uppercase font-weight-bold opacity-75">TOTAL PELANGGARAN</small>
                    <h2 class="font-weight-bold mb-0"><?= $total_kasus ?> <small style="font-size: 14px;">Kasus</small></h2>
                </div>
                <div class="card-stat-lux grad-blue">
                    <i class="fi fi-rr-diploma wm-card-icon"></i>
                    <small class="text-uppercase font-weight-bold opacity-75">STATUS KEDISIPLINAN</small>
                    <h4 class="font-weight-bold mb-0"><?= $status_kedisiplinan ?></h4>
                </div>
            </div>

            <div class="card border-0 shadow-sm reveal" style="border-radius: 20px; overflow: hidden;">
                <div class="card-header bg-white p-4 border-0">
                    <h6 class="font-weight-bold text-dark mb-0 d-flex align-items-center">
                        <i class="fi fi-rr-list text-danger mr-2" style="font-size: 18px;"></i> Riwayat Pelanggaran Terdaftar
                    </h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr class="text-muted font-weight-bold" style="font-size: 11px; letter-spacing: 0.5px;">
                                    <th class="py-3 pl-4">NO</th>
                                    <th class="py-3">TANGGAL</th>
                                    <th class="py-3">JENIS PELANGGARAN</th>
                                    <th class="py-3">TINDAKAN / SANKSI</th>
                                    <th class="py-3 text-center">POIN</th>
                                    <th class="py-3 pr-4 text-right">WAKTU INPUT</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($list_pelanggaran)): ?>
                                    <?php foreach ($list_pelanggaran as $idx => $p): ?>
                                        <tr style="font-size: 13px;">
                                            <td class="py-3 pl-4 font-weight-bold text-muted"><?= $idx + 1 ?></td>
                                            <td class="py-3 font-weight-bold text-dark"><?= date('d M Y', strtotime($p['tgl_pelanggaran'])) ?></td>
                                            <td class="py-3 font-weight-bold text-danger"><?= htmlspecialchars($p['jenis_pelanggaran']) ?></td>
                                            <td class="py-3 text-muted"><?= !empty($p['tindakan']) ? htmlspecialchars($p['tindakan']) : '-' ?></td>
                                            <td class="py-3 text-center">
                                                <span class="badge-poin-danger">+<?= (int)$p['poin'] ?></span>
                                            </td>
                                            <td class="py-3 pr-4 text-right text-muted small"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted font-weight-bold">
                                            <i class="fi fi-rr-checkbox d-block text-success mb-2" style="font-size: 40px;"></i>
                                            Tidak ada data pelanggaran terdaftar. Pertahankan kedisiplinan Anda!
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- BOTTOM NAVIGATION BAR MOBILE -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fi fi-rr-home"></i><span>Beranda</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>">
            <i class="fi fi-rr-calendar"></i><span>Jadwal</span>
        </a>
        <a href="kehadiran.php" class="nav-item-mobile <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>">
            <i class="fi fi-rr-qr-code" style="font-size: 22px;"></i><span>Presensi</span>
        </a>
        <a href="pelanggaran_siswa.php" class="nav-item-mobile <?= ($current_page == 'pelanggaran_siswa.php') ? 'active' : ''; ?>">
            <i class="fi fi-rr-shield-exclamation"></i><span>Poin</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>">
            <i class="fi fi-rr-user"></i><span>Profil</span>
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
    </script>
</body>

</html>