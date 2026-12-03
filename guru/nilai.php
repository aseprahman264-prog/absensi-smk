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

// --- CEK PAGE AKTIF UNTUK BOTTOM NAV MOBILE ---
$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'];

// Ambil data guru
$q_me = mysqli_query($conn, "SELECT id, nama FROM guru WHERE id = '$id_user'");
$d_me = mysqli_fetch_assoc($q_me);
$nama_saya = $d_me['nama'] ?? 'Guru';
$id_saya = $d_me['id'] ?? $id_user;

// Hitung total mata pelajaran yang ada di sistem
$q_tot_mapel = mysqli_query($conn, "SELECT COUNT(*) as total_mapel FROM mapel");
$r_tot_mapel = mysqli_fetch_assoc($q_tot_mapel);
$total_mapel = (int)($r_tot_mapel['total_mapel'] ?? 1);

// Ambil 6 Kelas Utama + Statistik Penilaian Riil
$q_summary_6 = mysqli_query($conn, "SELECT k.id_kelas, k.nama_kelas, 
    COUNT(DISTINCT CASE WHEN LOWER(s.status) = 'aktif' OR s.status IS NULL OR s.status = '' THEN s.id END) as total_siswa
    FROM kelas k 
    LEFT JOIN siswa s ON k.id_kelas = s.id_kelas 
    GROUP BY k.id_kelas 
    ORDER BY k.nama_kelas ASC LIMIT 6");

$data_pie_charts = [];
if ($q_summary_6 && mysqli_num_rows($q_summary_6) > 0) {
    while ($r6 = mysqli_fetch_assoc($q_summary_6)) {
        $tot_s = (int)$r6['total_siswa'];
        $id_k_temp = $r6['id_kelas'];

        // 1. Target total kombinasi pengisian nilai (Siswa x Mapel)
        $target_pengisian = $tot_s * $total_mapel;

        // 2. Hitung berapa kombinasi (Siswa & Mapel) yang SUDAH memiliki minimal 1 nilai
        $q_n = mysqli_query($conn, "SELECT COUNT(DISTINCT CONCAT(n.id_siswa, '-', n.id_mapel)) as total_terisi
                                    FROM nilai n 
                                    JOIN siswa s ON n.id_siswa = s.id 
                                    WHERE s.id_kelas = '$id_k_temp' 
                                    AND (LOWER(s.status) = 'aktif' OR s.status IS NULL OR s.status = '')");

        $tot_n = 0;
        if ($q_n && $r_n = mysqli_fetch_assoc($q_n)) {
            $tot_n = (int)$r_n['total_terisi'];
        }

        // 3. Perhitungan Persentase Riil
        if ($target_pengisian > 0) {
            $persen = round(($tot_n / $target_pengisian) * 100);
        } else {
            $persen = 0;
        }

        $persen = min(100, $persen);
        $tot_tn = max(0, $target_pengisian - $tot_n);

        $data_pie_charts[] = [
            'id_kelas' => $r6['id_kelas'],
            'nama_kelas' => $r6['nama_kelas'],
            'total_siswa' => $tot_s,
            'total_terisi' => $tot_n,
            'total_kosong' => $tot_tn,
            'persen' => $persen
        ];
    }
}

include '../includes/sidebar_guru.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian Akademik | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        /* PALET GRADASI WARNA CARD */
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

        .section-divider {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748B;
            margin: 18px 0 10px 0;
            font-size: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-divider::after {
            content: "";
            height: 1px;
            background: #E2E8F0;
            flex: 1;
        }

        /* 📊 6 CARD ATAS GRID COMPACT */
        .top-6-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }

        .top-card-fancy {
            border-radius: 14px;
            padding: 10px 6px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .top-card-fancy .wm-card-mini {
            position: absolute;
            right: -8px;
            bottom: -8px;
            font-size: 50px;
            color: rgba(255, 255, 255, 0.15);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .top-card-fancy .icon-badge-mini {
            width: 24px;
            height: 24px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            margin-bottom: 3px;
            backdrop-filter: blur(5px);
        }

        .top-card-fancy h6 {
            font-size: 10.5px;
            font-weight: 800;
            margin: 1px 0 0 0;
        }

        .top-card-fancy .num-badge {
            font-size: 14px;
            font-weight: 800;
            line-height: 1.1;
            margin-top: 2px;
        }

        /* 🥧 6 CARD DIAGRAM PIE PERSENTASE */
        .pie-6-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }

        .pie-card-item {
            background: white;
            border-radius: 14px;
            padding: 8px 6px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .wm-pie-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 45px;
            color: rgba(37, 99, 235, 0.08);
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .pie-card-item h6 {
            font-size: 9.5px;
            font-weight: 700;
            color: #0F172A;
            margin-bottom: 4px;
            position: relative;
            z-index: 2;
        }

        .pie-chart-wrapper {
            width: 46px;
            height: 46px;
            position: relative;
            z-index: 2;
        }

        .pie-card-item .persen-label {
            font-size: 9.5px;
            font-weight: 800;
            color: #10B981;
            margin-top: 3px;
            position: relative;
            z-index: 2;
        }

        /* 🛍️ GRID KELAS PPOB BAWAH */
        .ppob-grid-menu-kelas-large {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            background: white;
            padding: 14px;
            border-radius: 18px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
            margin-bottom: 16px;
            border: 1px solid #F1F5F9;
        }

        .ppob-kelas-item-large {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none !important;
            background: #F8FAFD;
            padding: 12px 6px;
            border-radius: 14px;
            border: 1px solid #E2E8F0;
            position: relative;
            transition: all 0.2s ease;
        }

        .ppob-kelas-item-large:hover {
            transform: translateY(-2px);
            border-color: #BFDBFE;
        }

        .ppob-kelas-icon-btn-large {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            margin-bottom: 6px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            color: white !important;
        }

        .ppob-kelas-label-large {
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            line-height: 1.2;
            color: #0F172A;
        }

        /* HEADER MOBILE PPOB BANNER */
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

            .ppob-grid-menu-kelas-large {
                grid-template-columns: repeat(6, 1fr);
            }

            .top-6-grid {
                grid-template-columns: repeat(6, 1fr);
            }

            .pie-6-grid {
                grid-template-columns: repeat(6, 1fr);
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- A. HEADER BANNER PPOB MOBILE -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-edit wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-document-signed mr-1"></i> PORTAL PENILAIAN
                </span>
                <small style="font-size: 9.5px; opacity: 0.8;"><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Sesi Penilaian Siswa</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Halo <b><?= htmlspecialchars($nama_saya) ?></b>, kelola entri & nilai siswa per kelas.</p>
        </div>

        <!-- B. HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                <i class="fi fi-rr-document-signed text-primary mr-2"></i>Academic Grade Center
            </h2>
            <p class="text-muted font-weight-semibold small mb-0">
                Halo, <b class="text-primary"><?php echo htmlspecialchars($nama_saya); ?></b>. Kelola dan input rekap nilai akademik siswa secara cepat dan terintegrasi.
            </p>
        </div>

        <!-- 📊 BAGIAN 1: 6 CARD RINGKASAN SISWA AKTIF -->
        <div class="section-divider mt-0 mb-2">
            <i class="fi fi-rr-users text-primary"></i> RINGKASAN SISWA AKTIF
        </div>
        <div class="top-6-grid">
            <?php
            $card_grads = ['color-1', 'color-2', 'color-3', 'color-4', 'color-5', 'color-6'];
            $card_icons = ['fi fi-rr-graduation-cap', 'fi fi-rr-users', 'fi fi-rr-trophy', 'fi fi-rr-laptop', 'fi fi-sr-crown', 'fi fi-rr-shield-check'];

            $c_i = 0;
            foreach ($data_pie_charts as $s6):
                $bg_cls = $card_grads[$c_i % count($card_grads)];
                $ic_cls = $card_icons[$c_i % count($card_icons)];
            ?>
                <div class="top-card-fancy <?= $bg_cls ?>">
                    <i class="<?= $ic_cls ?> wm-card-mini"></i>
                    <div class="icon-badge-mini"><i class="<?= $ic_cls ?>"></i></div>
                    <h6 class="text-truncate" style="max-width: 100%;"><?= htmlspecialchars($s6['nama_kelas']) ?></h6>
                    <div class="num-badge"><?= $s6['total_siswa'] ?> <span style="font-size: 8px; font-weight: 600;">Siswa</span></div>
                </div>
            <?php
                $c_i++;
            endforeach;
            ?>
        </div>

        <!-- 🥧 BAGIAN 2: 6 DIAGRAM PIE PERSENTASE PROGRES PENILAIAN -->
        <div class="section-divider mt-3 mb-2">
            <i class="fi fi-rr-stats text-success"></i> PERSENTASE PROGRES PENILAIAN KELAS
        </div>
        <div class="pie-6-grid">
            <?php foreach ($data_pie_charts as $idx_p => $p_data): ?>
                <div class="pie-card-item">
                    <i class="fi fi-rr-chart-pie wm-pie-icon"></i>
                    <h6 class="text-truncate" style="max-width: 100%;"><?= htmlspecialchars($p_data['nama_kelas']) ?></h6>
                    <div class="pie-chart-wrapper">
                        <canvas id="pieChart<?= $idx_p ?>"></canvas>
                    </div>
                    <div class="persen-label"><?= $p_data['persen'] ?>% Terisi</div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 🛍️ BAGIAN 3: GRID IKON MEWAH KELAS PPOB -->
        <div class="section-divider mt-3 mb-2">
            <i class="fi fi-rr-building text-warning"></i> PILIH KELAS UNTUK PENILAIAN
        </div>
        <div class="ppob-grid-menu-kelas-large">
            <?php
            $q_all_k = mysqli_query($conn, "SELECT k.*, g.nama as nama_wali FROM kelas k LEFT JOIN guru g ON k.wali_kelas = g.id OR k.wali_kelas = g.nama ORDER BY k.nama_kelas ASC LIMIT 6");

            $fancy_icons = ['fi fi-rr-graduation-cap', 'fi fi-rr-trophy', 'fi fi-rr-notebook', 'fi fi-rr-edit', 'fi fi-rr-flask', 'fi fi-rr-building'];
            $color_grads = ['color-1', 'color-2', 'color-3', 'color-4', 'color-5', 'color-6'];

            $k_idx = 0;
            if ($q_all_k && mysqli_num_rows($q_all_k) > 0):
                while ($ak = mysqli_fetch_assoc($q_all_k)):
                    $cur_icon = $fancy_icons[$k_idx % count($fancy_icons)];
                    $cur_grad = $color_grads[$k_idx % count($color_grads)];
            ?>
                    <a href="proses_nilai.php?id_kelas=<?= $ak['id_kelas'] ?>" class="ppob-kelas-item-large">
                        <div class="ppob-kelas-icon-btn-large <?= $cur_grad ?>">
                            <i class="<?= $cur_icon ?>"></i>
                        </div>
                        <span class="ppob-kelas-label-large"><?= htmlspecialchars($ak['nama_kelas']) ?></span>
                    </a>
            <?php
                    $k_idx++;
                endwhile;
            endif;
            ?>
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

    <!-- SCRIPT CHART PIE PERSENTASE ACCURATE -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const pieData = <?= json_encode($data_pie_charts) ?>;
            pieData.forEach((p, idx) => {
                const ctx = document.getElementById('pieChart' + idx);
                if (ctx) {
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Terisi', 'Belum Terisi'],
                            datasets: [{
                                data: [p.total_terisi, p.total_kosong],
                                backgroundColor: ['#10B981', '#E2E8F0'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '70%',
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    enabled: false
                                }
                            }
                        }
                    });
                }
            });
        });
    </script>
</body>

</html>