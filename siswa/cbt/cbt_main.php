<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../includes/config.php';

/** @var mysqli $conn */

// 1. Proteksi Login Siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page    = basename($_SERVER['PHP_SELF']);
$id_user_session = $_SESSION['id_user'] ?? $_SESSION['id'] ?? 0;

// 2. QUERY PRESISI SESUAI STRUKTUR TABEL SISWA, KELAS, DAN JURUSAN
$sql_siswa = "SELECT s.*, 
                     k.nama_kelas, 
                     j.nama_jurusan 
              FROM siswa s 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan 
              WHERE s.id = '$id_user_session' LIMIT 1";

$q_siswa = mysqli_query($conn, $sql_siswa);
$d_siswa = ($q_siswa && mysqli_num_rows($q_siswa) > 0) ? mysqli_fetch_assoc($q_siswa) : null;

if ($d_siswa) {
    $nama_siswa_fix = !empty($d_siswa['nama']) ? ucwords(strtolower(trim($d_siswa['nama']))) : 'Deva Junia';
    $nis_siswa      = !empty($d_siswa['nis']) ? $d_siswa['nis'] : '-';
    $nama_kelas     = !empty($d_siswa['nama_kelas']) ? $d_siswa['nama_kelas'] : 'Belum Ada Kelas';
    $nama_jurusan   = !empty($d_siswa['nama_jurusan']) ? $d_siswa['nama_jurusan'] : 'Teknik Komputer dan Jaringan';
    $kode_peserta   = !empty($d_siswa['kode_peserta']) ? $d_siswa['kode_peserta'] : ('P' . $nis_siswa);

    // Penanganan Foto Siswa
    $foto_db = trim($d_siswa['foto'] ?? '');
    if (!empty($foto_db) && $foto_db !== 'default.jpg' && file_exists("../../assets/img/siswa/" . $foto_db)) {
        $foto_siswa = "../../assets/img/siswa/" . $foto_db;
    } elseif (!empty($foto_db) && $foto_db !== 'default.jpg' && file_exists("../assets/img/siswa/" . $foto_db)) {
        $foto_siswa = "../assets/img/siswa/" . $foto_db;
    } elseif (file_exists("../../assets/img/siswa/default.jpg")) {
        $foto_siswa = "../../assets/img/siswa/default.jpg";
    } else {
        $foto_siswa = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=4318FF&color=fff";
    }
} else {
    // Fallback jika session id belum pas
    $nama_siswa_fix = $_SESSION['nama'] ?? 'Deva Junia';
    $nis_siswa      = $_SESSION['nis'] ?? '84443315';
    $nama_kelas     = $_SESSION['kelas'] ?? 'Kelas Siswa';
    $nama_jurusan   = 'Teknik Komputer dan Jaringan';
    $kode_peserta   = 'P' . $nis_siswa;
    $foto_siswa     = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=4318FF&color=fff";
}

// Include Sidebar untuk Desktop
include_once '../../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Ujian CBT (ANBK) | Siswa</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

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

        .mobile-toggle {
            display: none !important;
        }

        .main-content {
            margin-left: 270px;
            padding: 25px;
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* HEADER IDENTITAS SISWA GAYA PPOB */
        .ppob-card-header {
            background: linear-gradient(135deg, #EC4899 0%, #9333EA 100%);
            border-radius: 24px;
            padding: 22px;
            color: white;
            box-shadow: 0 10px 25px rgba(236, 72, 153, 0.25);
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        .card-wm-bg {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 100px;
            color: rgba(255, 255, 255, 0.12);
            transform: rotate(-15deg);
            pointer-events: none;
        }

        .img-avatar-lux {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .pill-glass-mini {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 600;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* TOMBOL KEMBALI BENING GLASSMORPHISM */
        .btn-back-glass {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.35);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .btn-back-glass:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: scale(1.05);
        }

        /* PPOB GRID MENU 4 KOLOM */
        .ppob-grid-menu {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px 8px;
            background: white;
            padding: 22px 10px;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            margin-bottom: 20px;
            border: 1px solid #E2E8F0;
        }

        .ppob-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none !important;
            color: #1B2559;
            transition: transform 0.2s ease;
        }

        .ppob-item:hover {
            transform: translateY(-3px);
        }

        .ppob-icon-btn {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            color: white !important;
        }

        .ppob-label {
            font-size: 10.5px;
            font-weight: 600;
            text-align: center;
            line-height: 1.2;
            color: #1B2559;
        }

        /* GRADIENT ICON BADGES */
        .badge-grad-pink {
            background: linear-gradient(135deg, #EC4899 0%, #DB2777 100%);
        }

        .badge-grad-cyan {
            background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        }

        .badge-grad-purple {
            background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        }

        .badge-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        /* BOTTOM NAVIGATION BAR MOBILE */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 65px;
            background: white;
            display: none;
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
            color: #DB2777;
        }

        .nav-item-mobile.active {
            color: #1B2559 !important;
            font-weight: 700;
        }

        .nav-item-mobile.active i {
            transform: translateY(-2px) scale(1.15);
        }

        @media (max-width: 991px) {
            body {
                padding-bottom: 75px;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .bottom-nav {
                display: flex !important;
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(12px);
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- HEADER PPOB IDENTITAS SISWA -->
        <div class="ppob-card-header reveal">
            <i class="fi fi-rr-computer card-wm-bg"></i>

            <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                <div class="d-flex align-items-center">
                    <img src="<?= $foto_siswa ?>" class="img-avatar-lux mr-3" alt="Foto Siswa">
                    <div>
                        <small class="text-white-50 font-weight-bold" style="font-size: 10px; text-transform: uppercase;">PORTAL ANBK SISWA</small>
                        <h6 class="font-weight-bold mb-1 text-white" style="font-size: 16px;"><?= $nama_siswa_fix ?></h6>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <span class="pill-glass-mini"><i class="fi fi-rr-key"></i> NIS: <?= $nis_siswa ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-rr-school"></i> <?= strtoupper((string)$nama_kelas) ?></span>
                        </div>
                    </div>
                </div>

                <!-- TOMBOL KEMBALI BENING BADGE -->
                <a href="../dashboard.php" class="btn-back-glass" title="Kembali ke Dashboard">
                    <i class="fi fi-rr-arrow-left"></i>
                </a>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-2 border-top position-relative" style="border-color: rgba(255,255,255,0.2) !important; z-index: 2;">
                <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-laptop mr-1"></i> <?= $nama_jurusan ?>
                </small>
                <small class="text-white font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-id-badge mr-1 text-warning"></i> KODE: <?= htmlspecialchars($kode_peserta) ?>
                </small>
            </div>
        </div>

        <!-- AMBANG MENU TITLE -->
        <div class="d-flex align-items-center justify-content-between mb-2 px-1 reveal">
            <h6 class="font-weight-bold m-0" style="font-size: 11px; color: #8F9BBA; text-transform: uppercase; letter-spacing: 0.5px;">
                <i class="fi fi-rr-apps mr-1"></i> Menu Utama Ujian CBT
            </h6>
        </div>

        <!-- GRID MENU 4 KOLOM PPOB UI -->
        <div class="ppob-grid-menu reveal">
            <!-- 1. RUANG TES & TOKEN -->
            <a href="cbt_ruang_ujian.php" class="ppob-item">
                <div class="ppob-icon-btn badge-grad-pink">
                    <i class="fi fi-rr-form"></i>
                </div>
                <span class="ppob-label">Ruang Tes & Token</span>
            </a>

            <!-- 2. JADWAL TES SAYA -->
            <a href="cbt_jadwal_siswa.php" class="ppob-item">
                <div class="ppob-icon-btn badge-grad-cyan">
                    <i class="fi fi-rr-calendar-clock"></i>
                </div>
                <span class="ppob-label">Jadwal Tes Saya</span>
            </a>

            <!-- 3. KARTU PESERTA ANBK -->
            <a href="cbt_kartu_peserta.php" class="ppob-item">
                <div class="ppob-icon-btn badge-grad-purple">
                    <i class="fi fi-rr-id-badge"></i>
                </div>
                <span class="ppob-label">Kartu ANBK</span>
            </a>

            <!-- 4. RIWAYAT & HASIL TES -->
            <a href="cbt_riwayat_ujian.php" class="ppob-item">
                <div class="ppob-icon-btn badge-grad-green">
                    <i class="fi fi-rr-time-past"></i>
                </div>
                <span class="ppob-label">Hasil Tes</span>
            </a>
        </div>

    </div>

    <!-- BOTTOM NAVIGATION BAR MOBILE -->
    <div class="bottom-nav">
        <a href="../dashboard.php" class="nav-item-mobile" data-nav="home">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="../jadwal.php" class="nav-item-mobile" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="../kehadiran.php" class="nav-item-mobile" data-nav="presensi">
            <i class="fi fi-rr-calendar-check" style="font-size: 22px;"></i>
            <span>Presensi</span>
        </a>
        <a href="../chat.php" class="nav-item-mobile" data-nav="pesan">
            <i class="fi fi-rr-comments"></i>
            <span>Pesan</span>
        </a>
        <a href="../profil.php" class="nav-item-mobile" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            document.querySelectorAll('.reveal').forEach((el, i) => {
                setTimeout(() => {
                    el.style.transition = 'all 0.5s cubic-bezier(0.2, 1, 0.3, 1)';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, i * 100);
            });
        });
    </script>
</body>

</html>