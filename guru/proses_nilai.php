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

if (isset($_SESSION['id_user'])) {
    $id_guru_login = $_SESSION['id_user'];
} elseif (isset($_SESSION['id_guru'])) {
    $id_guru_login = $_SESSION['id_guru'];
} else {
    $id_guru_login = '';
}

// Data Dasar Kelas
$res_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'");
$kelas = mysqli_fetch_assoc($res_kelas);
$q_total_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_kelas' AND (LOWER(status) = 'aktif' OR status IS NULL OR status = '')");
$row_siswa = mysqli_fetch_assoc($q_total_siswa);
$total_siswa_kelas = (int)($row_siswa['total'] ?? 0);

// Target 6 Kategori Nilai Utama
$target_total_kelas = $total_siswa_kelas * 6;

$sql_mapel = "SELECT mapel.*, guru.nama AS nama_guru 
              FROM mapel 
              LEFT JOIN guru ON mapel.id_guru = guru.id 
              ORDER BY (mapel.id_guru = '$id_guru_login') DESC, mapel.nama_mapel ASC";
$query_mapel = mysqli_query($conn, $sql_mapel);

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Mapel Digital | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

        /* 🛍️ GRID PPOB COMPACT */
        .ppob-grid-mapel {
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

        .ppob-mapel-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            background: #F8FAFD;
            padding: 12px 6px;
            border-radius: 14px;
            border: 1px solid #E2E8F0;
            position: relative;
            overflow: hidden;
            min-height: 115px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .ppob-mapel-card:active {
            transform: scale(0.95);
        }

        .ppob-mapel-icon {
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
            position: relative;
        }

        .ppob-mapel-label {
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            line-height: 1.2;
            color: #0F172A;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 4px;
        }

        .ppob-badge-progres {
            font-size: 8.5px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 6px;
            background: #EFF6FF;
            color: #2563EB;
            border: 1px solid #BFDBFE;
        }

        .mapel-locked {
            filter: grayscale(0.85);
            opacity: 0.65;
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

        /* GRADASI WARNA IKON PPOB PRESENSI */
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

            .ppob-grid-mapel {
                grid-template-columns: repeat(6, 1fr);
                gap: 14px;
                padding: 20px;
            }

            .ppob-mapel-card {
                min-height: 130px;
                padding: 14px 8px;
            }

            .ppob-mapel-icon {
                width: 48px;
                height: 48px;
                font-size: 20px;
            }

            .ppob-mapel-label {
                font-size: 11.5px;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- 📱 MOBILE BANNER HEADER PPOB STYLE PRESENSI -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-notebook wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-document-signed mr-1"></i> PORTAL PENILAIAN
                </span>
                <a href="nilai.php" class="btn-back-icon-only">
                    <i class="fi fi-rr-angle-left"></i>
                </a>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">
                Kelas: <?= htmlspecialchars($kelas['nama_kelas'] ?? 'Umum') ?>
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">
                <i class="fi fi-rr-users mr-1"></i> Total <b><?= $total_siswa_kelas ?></b> Siswa Aktif Terdaftar
            </p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <a href="nilai.php" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:12px; background:white; box-shadow:0 2px 8px rgba(0,0,0,0.02);" title="Kembali">
                        <i class="fi fi-rr-angle-left text-primary"></i>
                    </a>
                    <div>
                        <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                            Pilih Mata Pelajaran Penilaian
                        </h2>
                        <p class="text-muted font-weight-semibold small mb-0">
                            Kelas: <b class="text-primary"><?= htmlspecialchars($kelas['nama_kelas'] ?? '-') ?></b> • Total <b><?= $total_siswa_kelas ?></b> Siswa Aktif
                        </p>
                    </div>
                </div>
                <span class="badge px-3 py-2 border font-weight-bold" style="background: white; color: #0F172A; border-radius: 10px; font-size: 11px;">
                    <i class="fi fi-rr-building text-primary mr-1"></i> SMART SCHOOL
                </span>
            </div>
        </div>

        <!-- 🛍️ GRID PPOB KARTU KECIL MAPEL -->
        <div class="section-title-divider">
            <i class="fi fi-rr-apps text-primary"></i> Daftar Mata Pelajaran Terdaftar
        </div>

        <div class="ppob-grid-mapel">
            <?php
            $i = 0;
            $color_grads = ['color-1', 'color-2', 'color-3', 'color-4', 'color-5', 'color-6'];
            $fancy_icons = ['fi fi-rr-graduation-cap', 'fi fi-rr-laptop', 'fi fi-rr-settings-sliders', 'fi fi-rr-edit', 'fi fi-rr-notebook', 'fi fi-rr-flask'];

            if ($query_mapel && mysqli_num_rows($query_mapel) > 0):
                while ($m = mysqli_fetch_assoc($query_mapel)):
                    $id_m = $m['id'];
                    $nama_mapel_clean = htmlspecialchars($m['nama_mapel'], ENT_QUOTES);
                    $nama_pengampu_clean = htmlspecialchars($m['nama_guru'] ?? 'Belum Diatur', ENT_QUOTES);
                    $is_pengampu = ($m['id_guru'] == $id_guru_login);
                    $cur_grad = $color_grads[$i % count($color_grads)];
                    $cur_icon = $fancy_icons[$i % count($fancy_icons)];

                    // Hitung progres poin terisi
                    $sql_progres = "SELECT id_siswa, 
                                CASE 
                                    WHEN jenis_nilai LIKE 'UH%' THEN 'UH'
                                    WHEN jenis_nilai = 'STS_GANJIL' THEN 'STS_GANJIL'
                                    WHEN jenis_nilai = 'SAS' THEN 'SAS'
                                    WHEN jenis_nilai = 'STS_GENAP' THEN 'STS_GENAP'
                                    WHEN jenis_nilai = 'AKHIR_JENJANG' THEN 'AKHIR_JENJANG'
                                    WHEN jenis_nilai = 'TP' THEN 'TP'
                                END as kategori_group
                                FROM nilai 
                                WHERE id_mapel = '$id_m' 
                                AND id_siswa IN (SELECT id FROM siswa WHERE id_kelas = '$id_kelas' AND (LOWER(status) = 'aktif' OR status IS NULL OR status = ''))
                                GROUP BY id_siswa, kategori_group";

                    $res_progres = mysqli_query($conn, $sql_progres);
                    $poin_terisi = $res_progres ? mysqli_num_rows($res_progres) : 0;
                    $persen = ($target_total_kelas > 0) ? round(($poin_terisi / $target_total_kelas) * 100) : 0;
            ?>
                    <a href="<?= $is_pengampu ? 'pilih_kategori.php?id_kelas=' . $id_kelas . '&id_mapel=' . $id_m : 'javascript:void(0);'; ?>"
                        class="ppob-mapel-card <?= !$is_pengampu ? 'mapel-locked' : '' ?>"
                        <?= !$is_pengampu ? 'onclick="alertTerkunci(\'' . $nama_mapel_clean . '\', \'' . $nama_pengampu_clean . '\');"' : '' ?>>

                        <div class="ppob-mapel-icon <?= $cur_grad ?>">
                            <i class="<?= $cur_icon ?>"></i>
                            <?php if (!$is_pengampu): ?>
                                <i class="fi fi-sr-lock position-absolute" style="font-size: 10px; bottom: 2px; right: 2px; background: rgba(0,0,0,0.6); padding: 2px; border-radius: 50%;"></i>
                            <?php endif; ?>
                        </div>

                        <span class="ppob-mapel-label"><?= $m['nama_mapel'] ?></span>

                        <span class="ppob-badge-progres">
                            <i class="fi fi-rr-stats mr-1"></i><?= $persen ?>%
                        </span>
                    </a>
                <?php
                    $i++;
                endwhile;
            else:
                ?>
                <div class="col-12 text-center py-4 bg-white rounded border">
                    <p class="text-muted small font-weight-bold mb-0">Belum ada mata pelajaran terdaftar.</p>
                </div>
            <?php endif; ?>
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

    <!-- FUNCTION SWEETALERT MAPEL TERKUNCI -->
    <script>
        function alertTerkunci(namaMapel, pengampu) {
            Swal.fire({
                icon: 'warning',
                title: '<span style="font-size: 16px; font-weight: 700; color: #0F172A;">Akses Dibatasi</span>',
                html: '<div style="font-size: 12px; color: #475569; line-height: 1.5;">' +
                    'Anda tidak dapat menginput nilai untuk mata pelajaran <b>' + namaMapel + '</b>.<br><br>' +
                    '<span class="badge badge-light border px-2 py-1 text-dark" style="border-radius: 6px; font-size: 10.5px;">' +
                    '<i class="fi fi-rr-user-check text-primary mr-1"></i> Pengampu: <b>' + pengampu + '</b>' +
                    '</span></div>',
                confirmButtonText: 'OK, Mengerti',
                confirmButtonColor: '#EF4444',
                customClass: {
                    popup: 'swal2-rounded-popup'
                }
            });
        }
    </script>

    <style>
        /* Custom Styling SweetAlert2 */
        .swal2-rounded-popup {
            border-radius: 18px !important;
            padding: 18px !important;
            font-family: 'Poppins', sans-serif !important;
        }

        .swal2-styled.swal2-confirm {
            border-radius: 10px !important;
            font-weight: 700 !important;
            font-size: 11.5px !important;
            padding: 8px 20px !important;
        }
    </style>
</body>

</html>