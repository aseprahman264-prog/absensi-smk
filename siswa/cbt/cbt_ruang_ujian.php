<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. PENYESUAIAN PATH CONFIG
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Khusus Akses Login Siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page    = basename($_SERVER['PHP_SELF']);
$id_user_session = (int)($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);

// --- 2. AMBIL IDENTITAS SISWA, KELAS & HASIL PLOTTING RUANGAN ---
$sql_siswa = "SELECT s.*, 
                     k.nama_kelas, 
                     j.nama_jurusan,
                     pr.sesi AS sesi_plot,
                     r.nama_ruang
              FROM siswa s 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan 
              LEFT JOIN cbt_peserta_ruang pr ON pr.id_siswa = s.id
              LEFT JOIN cbt_ruangan r ON r.id = pr.id_ruangan
              WHERE s.id = '$id_user_session' LIMIT 1";

$q_siswa = mysqli_query($conn, $sql_siswa);
$d_siswa = ($q_siswa && mysqli_num_rows($q_siswa) > 0) ? mysqli_fetch_assoc($q_siswa) : null;

if ($d_siswa) {
    $nama_siswa_fix = !empty($d_siswa['nama']) ? ucwords(strtolower(trim($d_siswa['nama']))) : 'Peserta CBT';
    $nis_siswa      = !empty($d_siswa['nis']) ? $d_siswa['nis'] : '-';
    $nisn_siswa     = !empty($d_siswa['nisn']) ? $d_siswa['nisn'] : $nis_siswa;
    $nama_kelas     = !empty($d_siswa['nama_kelas']) ? trim($d_siswa['nama_kelas']) : 'Belum Ada Kelas';
    $id_kelas_siswa = $d_siswa['id_kelas'] ?? 0;
    $nama_jurusan   = !empty($d_siswa['nama_jurusan']) ? $d_siswa['nama_jurusan'] : 'Teknik Komputer dan Jaringan';
    $kode_peserta   = !empty($d_siswa['kode_peserta']) ? $d_siswa['kode_peserta'] : ('P' . $nis_siswa);
    $sesi_raw       = !empty($d_siswa['sesi_plot']) ? $d_siswa['sesi_plot'] : ($d_siswa['sesi'] ?? 1);
    $sesi_ujian     = preg_replace('/^sesi\s+/i', '', (string)$sesi_raw);
    $ruang_ujian    = !empty($d_siswa['nama_ruang']) ? $d_siswa['nama_ruang'] : 'Belum Di-plot';

    $foto_db = trim($d_siswa['foto'] ?? '');
    if (!empty($foto_db) && $foto_db !== 'default.jpg' && file_exists("../../assets/img/siswa/" . $foto_db)) {
        $foto_siswa = "../../assets/img/siswa/" . $foto_db;
    } elseif (!empty($foto_db) && $foto_db !== 'default.jpg' && file_exists("../assets/img/siswa/" . $foto_db)) {
        $foto_siswa = "../assets/img/siswa/" . $foto_db;
    } elseif (file_exists("../../assets/img/siswa/default.jpg")) {
        $foto_siswa = "../../assets/img/siswa/default.jpg";
    } else {
        $foto_siswa = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=2563EB&color=fff";
    }
} else {
    $nama_siswa_fix = $_SESSION['nama'] ?? 'Peserta CBT';
    $nis_siswa      = $_SESSION['nis'] ?? '-';
    $nisn_siswa     = $_SESSION['nisn'] ?? $nis_siswa;
    $nama_kelas     = $_SESSION['kelas'] ?? 'Kelas Siswa';
    $id_kelas_siswa = 0;
    $nama_jurusan   = 'Teknik Komputer dan Jaringan';
    $kode_peserta   = 'P' . $nis_siswa;
    $sesi_ujian     = 1;
    $ruang_ujian    = 'Belum Di-plot';
    $foto_siswa     = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=2563EB&color=fff";
}

$nama_kelas_esc  = mysqli_real_escape_string($conn, $nama_kelas);
$id_kelas_esc    = mysqli_real_escape_string($conn, (string)$id_kelas_siswa);
$nis_siswa_esc   = mysqli_real_escape_string($conn, $nis_siswa);
$nisn_siswa_esc  = mysqli_real_escape_string($conn, $nisn_siswa);

// Deteksi kolom akses_ujian_siswa (nis / nisn)
$cols_akses = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM akses_ujian_siswa");
if ($q_cols) {
    while ($c = mysqli_fetch_assoc($q_cols)) {
        $cols_akses[] = $c['Field'];
    }
}
$cond_akses = [];
if (in_array('nis', $cols_akses)) {
    $cond_akses[] = "(aus.nis != '' AND (aus.nis = '$nis_siswa_esc' OR aus.nis = '$nisn_siswa_esc' OR aus.nis = '$id_user_session'))";
}
if (in_array('nisn', $cols_akses)) {
    $cond_akses[] = "(aus.nisn != '' AND (aus.nisn = '$nis_siswa_esc' OR aus.nisn = '$nisn_siswa_esc' OR aus.nisn = '$id_user_session'))";
}
$where_akses_sql = !empty($cond_akses) ? implode(' OR ', $cond_akses) : "aus.nis = '$nis_siswa_esc'";

// FILTER MAPEL DARI DROPDOWN
$filter_mapel = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, $_GET['mapel']) : '';

// QUERY DAFTAR UJIAN & PENGECEKAN STATUS SELESAI PADA TABEL `nilai_ujian`
$sql_list_ujian = "SELECT u.*, 
                   COALESCE((
                       SELECT is_active 
                       FROM akses_ujian_siswa aus 
                       WHERE aus.id_ujian = u.id_ujian 
                         AND ($where_akses_sql) 
                       ORDER BY aus.id DESC LIMIT 1
                   ), 0) as status_akses_admin,
                   (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal,
                   (SELECT status FROM nilai_ujian n 
                    WHERE n.id_ujian = u.id_ujian 
                      AND (
                         n.nisn = '$nis_siswa_esc' 
                         OR n.nisn = '$nisn_siswa_esc' 
                         OR n.nisn = '$id_user_session'
                         OR TRIM(LEADING '0' FROM n.nisn) = TRIM(LEADING '0' FROM '$nis_siswa_esc')
                         OR TRIM(LEADING '0' FROM n.nisn) = TRIM(LEADING '0' FROM '$nisn_siswa_esc')
                      ) 
                    ORDER BY n.id_nilai DESC LIMIT 1) as status_siswa
                   FROM ujian u 
                   WHERE (
                       TRIM(LOWER(u.kelas)) = TRIM(LOWER('$nama_kelas_esc')) 
                       OR u.kelas = '$id_kelas_esc'
                       OR u.kelas LIKE '%$nama_kelas_esc%'
                       OR u.kelas = 'Semua Kelas' 
                       OR u.kelas = '0' 
                       OR u.kelas IS NULL 
                       OR u.kelas = ''
                   )";

if (!empty($filter_mapel)) {
    $sql_list_ujian .= " AND u.mapel = '$filter_mapel'";
}

$sql_list_ujian .= " ORDER BY u.id_ujian DESC";
$q_list_ujian = mysqli_query($conn, $sql_list_ujian);

$list_ujian  = [];
$tot_ujian   = 0;
$tot_belum   = 0;
$tot_selesai = 0;
$mapel_set   = [];

if ($q_list_ujian) {
    while ($row = mysqli_fetch_assoc($q_list_ujian)) {
        $list_ujian[] = $row;
        $tot_ujian++;

        $st_raw = strtolower(trim($row['status_siswa'] ?? ''));
        if (in_array($st_raw, ['selesai', 'test selesai', 'sudah mengerjakan', 'finish', 'completed', '1'])) {
            $tot_selesai++;
        } else {
            $tot_belum++;
        }

        if (!empty($row['mapel'])) {
            $mapel_set[$row['mapel']] = true;
        }
    }
}
$tot_mapel = count($mapel_set);
$now_ts    = time();

// 3. PEMANGGILAN SIDEBAR SISWA
include_once '../../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Tes & Token | CBT Siswa</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
            box-sizing: border-box;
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
            margin-left: 270px;
            padding: 28px;
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* --- STYLING SWEETALERT2 LUX --- */
        .swal2-popup-lux,
        .swal2-popup-lux-confirm {
            width: 420px !important;
            max-width: 90vw !important;
            border-radius: 20px !important;
            padding: 30px 24px 26px 24px !important;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12) !important;
        }

        .swal2-popup-lux .swal2-title,
        .swal2-popup-lux-confirm .swal2-title {
            font-size: 18px !important;
            font-weight: 700 !important;
            color: #1E293B !important;
            margin-top: 14px !important;
            margin-bottom: 6px !important;
        }

        .swal2-popup-lux .swal2-html-container,
        .swal2-popup-lux-confirm .swal2-html-container {
            font-size: 13.5px !important;
            color: #64748B !important;
            font-weight: 500 !important;
            margin: 8px 0 20px 0 !important;
            line-height: 1.5 !important;
        }

        .swal2-popup-lux .swal2-loader {
            border-color: #2563EB transparent #2563EB transparent !important;
            width: 2.6em !important;
            height: 2.6em !important;
            border-width: 0.28em !important;
        }

        .swal2-actions {
            display: flex !important;
            flex-direction: row !important;
            justify-content: center !important;
            align-items: center !important;
            gap: 12px !important;
            width: 100% !important;
            margin-top: 15px !important;
        }

        .swal2-confirm-lux,
        .swal2-confirm-lux-btn {
            background: #2563EB !important;
            color: #FFFFFF !important;
            border-radius: 10px !important;
            padding: 10px 22px !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            border: none !important;
            white-space: nowrap !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
            transition: all 0.2s ease !important;
            cursor: pointer !important;
            flex: 1 !important;
        }

        .swal2-confirm-lux:hover,
        .swal2-confirm-lux-btn:hover {
            background: #1D4ED8 !important;
            transform: translateY(-1px) !important;
        }

        .swal2-cancel-lux-btn {
            background: #F1F5F9 !important;
            color: #475569 !important;
            border-radius: 10px !important;
            padding: 10px 22px !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            border: 1px solid #CBD5E1 !important;
            white-space: nowrap !important;
            transition: all 0.2s ease !important;
            cursor: pointer !important;
            flex: 1 !important;
        }

        .swal2-cancel-lux-btn:hover {
            background: #E2E8F0 !important;
            color: #1E293B !important;
        }

        /* --- 1. HEADER SISWA --- */
        .ppob-card-header {
            background: linear-gradient(135deg, #2563EB, #1E40AF);
            border-radius: 22px;
            padding: 24px 28px;
            color: white;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.2);
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }

        .wm-bg-icon {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 120px;
            color: rgba(255, 255, 255, 0.08);
            transform: rotate(-15deg);
            pointer-events: none;
        }

        .img-avatar-lux {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .pill-glass-mini {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-back-glass {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.35);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s ease;
        }

        .btn-back-glass:hover {
            background: rgba(255, 255, 255, 0.35);
            transform: translateY(-2px);
        }

        /* --- 2. STATISTIK CARDS --- */
        .stat-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .card-stat-lux {
            border-radius: 18px;
            padding: 18px 20px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 110px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-stat-lux .wm-card-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 75px;
            color: rgba(255, 255, 255, 0.16);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .card-stat-lux .stat-badge-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            margin-bottom: 8px;
            color: white !important;
        }

        .card-stat-lux small {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            opacity: 0.95;
        }

        .card-stat-lux h4 {
            font-size: 22px;
            font-weight: 800;
            margin: 0;
            line-height: 1;
        }

        .grad-blue {
            background: linear-gradient(135deg, #2563EB, #3B82F6);
        }

        .grad-orange {
            background: linear-gradient(135deg, #FF7A00, #FF9900);
        }

        .grad-green {
            background: linear-gradient(135deg, #10B981, #059669);
        }

        .grad-purple {
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
        }

        /* --- 3. CONTROL BAR & DROPDOWN FILTER --- */
        .cbt-control-bar {
            background: white;
            border-radius: 16px;
            padding: 12px 18px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
            margin-bottom: 24px;
            position: relative;
            z-index: 999;
        }

        .btn-filter-toggle {
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            color: #1B2559;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 10px;
            padding: 8px 16px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .btn-filter-toggle:hover {
            background: #EFF6FF;
            border-color: #93C5FD;
            color: #2563EB;
        }

        .dropdown-menu {
            z-index: 9999 !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12) !important;
        }

        /* --- 4. CARD UJIAN --- */
        .card-ujian {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 22px 24px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            transition: all 0.25s ease;
            position: relative;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .card-ujian:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(37, 99, 235, 0.09);
            border-color: #93C5FD;
        }

        .badge-mapel-ppob {
            font-size: 11px !important;
            padding: 6px 14px !important;
            border-radius: 50px !important;
            background: #F1F5F9;
            color: #334155 !important;
            border: 1px solid #CBD5E1 !important;
            font-weight: 700 !important;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-status-cbt {
            font-size: 10.5px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .st-done {
            background: #F8FAFC;
            color: #64748B;
            border: 1px solid #E2E8F0;
        }

        .st-ongoing {
            background: #FFF7ED;
            color: #C2410C;
            border: 1px solid #FFEDD5;
        }

        .st-active {
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .st-locked {
            background: #F1F5F9;
            color: #475569;
            border: 1px solid #CBD5E1;
        }

        .st-expired {
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }

        .info-pill-box {
            background: #F8FAFC;
            border: 1px solid #F1F5F9;
            border-radius: 12px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #475569;
            font-weight: 600;
            margin-bottom: 16px;
        }

        .btn-mulai-cbt {
            background: #2563EB;
            color: white !important;
            border-radius: 12px;
            font-weight: 700;
            font-size: 12.5px;
            padding: 11px 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            width: 100%;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-mulai-cbt:hover {
            background: #1D4ED8;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.32);
        }

        .btn-selesai-lock {
            background: #10B981 !important;
            color: white !important;
            border-radius: 12px;
            font-weight: 700;
            font-size: 12px;
            padding: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: none;
            width: 100%;
            cursor: not-allowed !important;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.18);
        }

        .btn-akses-lock {
            background: #94A3B8 !important;
            color: white !important;
            border-radius: 12px;
            font-weight: 700;
            font-size: 12px;
            padding: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: none;
            width: 100%;
            cursor: not-allowed !important;
        }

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
            font-size: 10px;
            font-weight: 600;
        }

        .nav-item-mobile i {
            font-size: 19px;
            margin-bottom: 3px;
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

        .reveal {
            opacity: 0;
            transform: translateY(14px);
        }

        .view-switch-box,
        #btnViewGrid,
        #btnViewList,
        .mobile-toggle,
        .btn-toggle-sidebar,
        .sidebar-toggle,
        .hamburger-toggle {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }

        @media (max-width: 991px) {
            body {
                padding-bottom: 75px;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 14px !important;
            }

            .ppob-card-header {
                padding: 18px 20px !important;
                border-radius: 18px !important;
                margin-bottom: 18px !important;
            }

            .stat-grid-4 {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
                margin-bottom: 20px;
            }

            .card-ujian {
                padding: 16px 18px !important;
                border-radius: 16px !important;
            }

            .bottom-nav {
                display: flex !important;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- HEADER IDENTITAS SISWA -->
        <div class="ppob-card-header reveal">
            <i class="fi fi-rr-computer wm-bg-icon"></i>

            <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                <div class="d-flex align-items-center">
                    <img src="<?= $foto_siswa ?>" class="img-avatar-lux mr-3" alt="Foto Siswa">
                    <div>
                        <small class="text-white-50 font-weight-bold" style="font-size: 9.5px; letter-spacing: 0.8px; text-transform: uppercase;">RUANG TES & TOKEN CBT</small>
                        <h6 class="font-weight-bold mb-1 text-white" style="font-size: 16px;"><?= $nama_siswa_fix ?></h6>
                        <div class="d-flex flex-wrap mt-1" style="gap: 6px;">
                            <span class="pill-glass-mini"><i class="fi fi-rr-key"></i> NIS: <?= $nis_siswa ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-rr-school"></i> <?= strtoupper((string)$nama_kelas) ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-rr-building"></i> <?= htmlspecialchars($ruang_ujian) ?></span>
                        </div>
                    </div>
                </div>

                <a href="cbt_main.php" class="btn-back-glass" title="Kembali ke CBT Hub">
                    <i class="fi fi-rr-arrow-left"></i>
                </a>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top position-relative" style="border-color: rgba(255,255,255,0.2) !important; z-index: 2; gap: 8px;">
                <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-laptop mr-1 text-white"></i> <?= $nama_jurusan ?>
                </small>
                <small class="text-white font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-id-badge mr-1 text-warning"></i> KODE PESERTA: <?= htmlspecialchars($kode_peserta) ?> (SESI <?= htmlspecialchars((string)$sesi_ujian) ?>)
                </small>
            </div>
        </div>

        <!-- STATISTIK 4 CARD ATAS -->
        <div class="stat-grid-4 reveal">
            <div class="card-stat-lux grad-blue">
                <i class="fi fi-rr-computer wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-document"></i></div>
                <div><small>TOTAL UJIAN KELAS</small>
                    <h4><?= $tot_ujian ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-orange">
                <i class="fi fi-rr-clock wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-time-fast"></i></div>
                <div><small>BELUM TES</small>
                    <h4><?= $tot_belum ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-green">
                <i class="fi fi-rr-check-circle wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-checkbox"></i></div>
                <div><small>SELESAI</small>
                    <h4><?= $tot_selesai ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-purple">
                <i class="fi fi-rr-book-alt wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-apps"></i></div>
                <div><small>MAPEL AKTIF</small>
                    <h4><?= $tot_mapel ?></h4>
                </div>
            </div>
        </div>

        <!-- CONTROL BAR FILTER -->
        <div class="cbt-control-bar d-flex align-items-center justify-content-between reveal">
            <div class="dropdown">
                <button class="btn btn-filter-toggle dropdown-toggle" type="button" id="dropdownFilterMapel" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fi fi-rr-filter text-primary"></i>
                    <span><?= !empty($filter_mapel) ? htmlspecialchars($filter_mapel) : 'Semua Mata Pelajaran'; ?></span>
                </button>
                <div class="dropdown-menu shadow border-0" aria-labelledby="dropdownFilterMapel" style="border-radius: 14px; font-size: 12px;">
                    <a class="dropdown-item <?= empty($filter_mapel) ? 'active font-weight-bold' : '' ?>" href="cbt_ruang_ujian.php">
                        <i class="fi fi-rr-apps mr-2"></i> Semua Mata Pelajaran
                    </a>
                    <div class="dropdown-divider"></div>
                    <?php foreach (array_keys($mapel_set) as $mp): ?>
                        <a class="dropdown-item <?= ($filter_mapel == $mp) ? 'active font-weight-bold' : '' ?>" href="cbt_ruang_ujian.php?mapel=<?= urlencode($mp) ?>">
                            <i class="fi fi-rr-book-alt mr-2"></i> <?= htmlspecialchars($mp) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <small class="text-muted font-weight-bold d-none d-md-inline" style="font-size: 12px;">
                <i class="fi fi-rr-info text-primary mr-1"></i> Klik 'Masuk Ruang Tes' untuk memulai ujian
            </small>
        </div>

        <!-- DAFTAR KARTU UJIAN -->
        <div class="row reveal" id="cbtContainer">
            <?php if (!empty($list_ujian)): ?>
                <?php
                foreach ($list_ujian as $u):
                    $st_sis_d     = strtolower(trim($u['status_siswa'] ?? ''));
                    $is_done_d    = in_array($st_sis_d, ['selesai', 'test selesai', 'sudah mengerjakan', 'finish', 'completed', '1']);
                    $is_act_admin = ((int)($u['status_akses_admin'] ?? 0) === 1);
                    $judul_uj_esc = htmlspecialchars($u['judul_ujian'], ENT_QUOTES);

                    // Validasi Jadwal Ujian (Tanggal & Jam Mulai - Selesai)
                    $tgl_uj_raw   = trim($u['tanggal_ujian'] ?? '');
                    $jam_m_raw    = trim($u['jam_mulai'] ?? '');
                    $jam_s_raw    = trim($u['jam_selesai'] ?? '');
                    $ts_mulai     = (!empty($tgl_uj_raw) && !empty($jam_m_raw)) ? strtotime("$tgl_uj_raw $jam_m_raw") : 0;
                    $ts_selesai   = (!empty($tgl_uj_raw) && !empty($jam_s_raw)) ? strtotime("$tgl_uj_raw $jam_s_raw") : 0;

                    $is_not_started = ($ts_mulai > 0 && $now_ts < $ts_mulai);
                    $is_expired     = ($ts_selesai > 0 && $now_ts > $ts_selesai);

                    if ($is_done_d) {
                        $badge_status = '<span class="badge-status-cbt st-done"><i class="fi fi-rr-check-circle"></i> Selesai</span>';
                    } elseif ($is_expired) {
                        $badge_status = '<span class="badge-status-cbt st-expired"><i class="fi fi-rr-time-delete"></i> Jadwal Berakhir</span>';
                    } elseif ($is_not_started) {
                        $badge_status = '<span class="badge-status-cbt st-locked"><i class="fi fi-rr-calendar-clock"></i> Belum Mulai</span>';
                    } elseif ($st_sis_d === 'sedang mengerjakan') {
                        $badge_status = '<span class="badge-status-cbt st-ongoing"><i class="fi fi-rr-time-fast"></i> Sedang Mengerjakan</span>';
                    } elseif ($is_act_admin) {
                        $badge_status = '<span class="badge-status-cbt st-active"><i class="fi fi-rr-play"></i> Siap Ujian</span>';
                    } else {
                        $badge_status = '<span class="badge-status-cbt st-locked"><i class="fi fi-rr-lock"></i> Belum Aktif</span>';
                    }
                ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card-ujian">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-3" style="gap: 8px;">
                                    <span class="badge-mapel-ppob">
                                        <i class="fi fi-rr-book-alt text-primary"></i> <?= htmlspecialchars($u['mapel'] ?? 'Mata Ujian') ?>
                                    </span>
                                    <?= $badge_status ?>
                                </div>

                                <h6 class="font-weight-bold mb-2 text-dark" style="font-size: 15px; line-height: 1.4;"><?= htmlspecialchars($u['judul_ujian']) ?></h6>
                                <small class="text-muted d-block mb-3" style="font-size: 11.5px;"><i class="fi fi-rr-portrait mr-1 text-primary"></i> <?= htmlspecialchars($u['nama_guru'] ?? 'Pengawas Proktor') ?></small>

                                <div class="info-pill-box">
                                    <span><i class="fi fi-rr-clock mr-1 text-primary"></i> Durasi: <b><?= (int)($u['durasi'] ?? 0) ?></b> Menit</span>
                                    <span><i class="fi fi-rr-document mr-1 text-primary"></i> Soal: <b><?= (int)($u['total_soal'] ?? 0) ?></b> Butir</span>
                                </div>
                            </div>

                            <div class="pt-2 border-top mt-1">
                                <?php if ($is_done_d): ?>
                                    <button disabled class="btn-selesai-lock">
                                        <i class="fi fi-rr-check-circle"></i> Ujian Telah Selesai
                                    </button>
                                <?php elseif ($is_expired): ?>
                                    <button disabled class="btn-akses-lock" title="Batas waktu jadwal ujian telah berakhir">
                                        <i class="fi fi-rr-lock"></i> Jadwal Ujian Berakhir
                                    </button>
                                <?php elseif ($is_not_started): ?>
                                    <button disabled class="btn-akses-lock" title="Ujian baru bisa diakses sesuai jadwal mulai">
                                        <i class="fi fi-rr-clock"></i> Jadwal Belum Dimulai
                                    </button>
                                <?php elseif (!$is_act_admin): ?>
                                    <button disabled class="btn-akses-lock" title="Minta Proktor/Admin untuk Meng-assign akses ujian Anda">
                                        <i class="fi fi-rr-lock"></i> Akses Belum Diaktifkan
                                    </button>
                                <?php elseif ($st_sis_d === 'sedang mengerjakan'): ?>
                                    <button type="button" class="btn-mulai-cbt" onclick="konfirmasiMasukTes(<?= $u['id_ujian'] ?>, '<?= $judul_uj_esc ?>', true)">
                                        <i class="fi fi-rr-play"></i> Lanjutkan Tes
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn-mulai-cbt" onclick="konfirmasiMasukTes(<?= $u['id_ujian'] ?>, '<?= $judul_uj_esc ?>', false)">
                                        <i class="fi fi-rr-key"></i> Masuk Ruang Tes
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5 bg-white rounded-20 border shadow-sm p-4">
                    <i class="fi fi-rr-computer d-block text-muted mb-3" style="font-size: 48px; opacity: 0.3;"></i>
                    <h6 class="font-weight-bold text-dark mb-2">Belum Ada Ujian Untuk Kelas Anda (<?= htmlspecialchars($nama_kelas) ?>)</h6>
                    <small class="text-muted">Silakan hubungi Proktor atau Guru Pengampu jika jadwal ujian telah dimulai.</small>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- BOTTOM NAVIGATION MOBILE -->
    <div class="bottom-nav">
        <a href="../dashboard.php" class="nav-item-mobile" data-nav="home"><i class="fi fi-rr-home"></i><span>Beranda</span></a>
        <a href="../jadwal.php" class="nav-item-mobile" data-nav="jadwal"><i class="fi fi-rr-calendar"></i><span>Jadwal</span></a>
        <a href="../kehadiran.php" class="nav-item-mobile" data-nav="presensi"><i class="fi fi-rr-calendar-check" style="font-size: 22px;"></i><span>Presensi</span></a>
        <a href="../chat.php" class="nav-item-mobile" data-nav="pesan"><i class="fi fi-rr-comments"></i><span>Pesan</span></a>
        <a href="../profil.php" class="nav-item-mobile" data-nav="profil"><i class="fi fi-rr-user"></i><span>Profil</span></a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            document.querySelectorAll('.mobile-toggle, .btn-toggle-sidebar, .sidebar-toggle, .ppob-card-header button:not(.btn-back-glass)').forEach(el => el.remove());

            document.querySelectorAll('.reveal').forEach((el, i) => {
                setTimeout(() => {
                    el.style.transition = 'all 0.5s cubic-bezier(0.2, 1, 0.3, 1)';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, i * 100);
            });

            <?php if (isset($_SESSION['sukses'])): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: '<?= $_SESSION['sukses'] ?>',
                    confirmButtonText: 'Ok, got it!',
                    customClass: {
                        popup: 'swal2-popup-lux',
                        confirmButton: 'swal2-confirm-lux'
                    },
                    buttonsStyling: false
                });
            <?php unset($_SESSION['sukses']);
            endif; ?>

            <?php if (isset($_SESSION['gagal'])): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: '<?= $_SESSION['gagal'] ?>',
                    confirmButtonText: 'Coba Lagi',
                    customClass: {
                        popup: 'swal2-popup-lux',
                        confirmButton: 'swal2-confirm-lux'
                    },
                    buttonsStyling: false
                });
            <?php unset($_SESSION['gagal']);
            endif; ?>
        });

        // FUNGSI ALERT KONFIRMASI MASUK RUANG TES + SPINNER LOADING
        function konfirmasiMasukTes(idUjian, judulUjian, isLanjutkan) {
            let actionText = isLanjutkan ? "melanjutkan tes ini" : "masuk ke ruang tes ini";
            let btnText = isLanjutkan ? "Lanjutkan Tes" : "Ya, Masuk Tes!";

            Swal.fire({
                title: 'Konfirmasi Tes',
                text: `Apakah Anda yakin ingin ${actionText}?\n("${judulUjian}")`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: btnText,
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal2-popup-lux-confirm',
                    confirmButton: 'swal2-confirm-lux-btn',
                    cancelButton: 'swal2-cancel-lux-btn'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memuat Ruang Ujian...',
                        html: '<span id="loadingStepText" style="font-size:13px; color:#64748B;">Memverifikasi data peserta & jadwal tes...</span>',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        customClass: {
                            popup: 'swal2-popup-lux'
                        },
                        didOpen: () => {
                            Swal.showLoading();
                            setTimeout(() => {
                                const stepEl = document.getElementById('loadingStepText');
                                if (stepEl) stepEl.innerHTML = 'Menghubungkan ke server ruang ujian...';
                            }, 650);

                            setTimeout(() => {
                                window.location.href = `cbt_login.php?id_ujian=${idUjian}`;
                            }, 1350);
                        }
                    });
                }
            });
        }
    </script>
</body>

</html>