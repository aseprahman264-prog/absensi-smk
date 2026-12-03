<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. PENYESUAIAN PATH CONFIG & KONEKSI
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Khusus Akses Login Siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page    = basename($_SERVER['PHP_SELF']);
$id_user_session = $_SESSION['id_user'] ?? $_SESSION['id'] ?? 0;

// --- 2. AMBIL IDENTITAS SISWA & NAMA KELAS SISWA ---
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
    $nama_siswa_fix = !empty($d_siswa['nama']) ? ucwords(strtolower(trim($d_siswa['nama']))) : 'Peserta CBT';
    $nis_siswa      = !empty($d_siswa['nis']) ? $d_siswa['nis'] : '-';
    $nisn_siswa     = !empty($d_siswa['nisn']) ? $d_siswa['nisn'] : $nis_siswa;
    $nama_kelas     = !empty($d_siswa['nama_kelas']) ? trim($d_siswa['nama_kelas']) : 'Belum Ada Kelas';
    $id_kelas_siswa = $d_siswa['id_kelas'] ?? 0;
    $nama_jurusan   = !empty($d_siswa['nama_jurusan']) ? $d_siswa['nama_jurusan'] : 'Teknik Komputer dan Jaringan';
    $kode_peserta   = !empty($d_siswa['kode_peserta']) ? $d_siswa['kode_peserta'] : ('P' . $nis_siswa);
    $sesi_ujian     = $d_siswa['sesi'] ?? 1;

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
    $foto_siswa     = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=2563EB&color=fff";
}

$nama_kelas_esc  = mysqli_real_escape_string($conn, $nama_kelas);
$id_kelas_esc    = mysqli_real_escape_string($conn, (string)$id_kelas_siswa);
$nis_siswa_esc   = mysqli_real_escape_string($conn, $nis_siswa);
$nisn_siswa_esc  = mysqli_real_escape_string($conn, $nisn_siswa);

// FILTER MAPEL ATAU TANGGAL
$filter_mapel = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, $_GET['mapel']) : '';

// QUERY JADWAL UJIAN DARI TABEL `ujian`
$sql_jadwal = "SELECT u.*, 
               (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal,
               (SELECT status FROM nilai_ujian n 
                WHERE n.id_ujian = u.id_ujian 
                  AND (
                     n.nisn = '$nis_siswa_esc' 
                     OR n.nisn = '$nisn_siswa_esc' 
                     OR n.nisn = '$id_user_session'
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
    $sql_jadwal .= " AND u.mapel = '$filter_mapel'";
}

$sql_jadwal .= " ORDER BY u.tanggal_ujian ASC, u.jam_mulai ASC, u.id_ujian DESC";
$q_jadwal = mysqli_query($conn, $sql_jadwal);

$list_jadwal   = [];
$tot_jadwal    = 0;
$tot_hari_ini  = 0;
$tot_mendatang = 0;
$mapel_set     = [];

$now_timestamp = time();
$today_date    = date('Y-m-d');

if ($q_jadwal) {
    while ($row = mysqli_fetch_assoc($q_jadwal)) {
        $list_jadwal[] = $row;
        $tot_jadwal++;

        $tgl_m = !empty($row['tanggal_ujian']) ? date('Y-m-d', strtotime($row['tanggal_ujian'])) : '';

        if ($tgl_m === $today_date) {
            $tot_hari_ini++;
        } elseif (!empty($tgl_m) && strtotime($tgl_m) > strtotime($today_date)) {
            $tot_mendatang++;
        }

        if (!empty($row['mapel'])) {
            $mapel_set[$row['mapel']] = true;
        }
    }
}
$tot_mapel = count($mapel_set);

// 3. PEMANGGILAN SIDEBAR SISWA
include_once '../../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Ujian CBT | Siswa</title>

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

        /* --- 2. STATISTIK CARDS (4 CARD ATAS) --- */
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

        .grad-purple {
            background: linear-gradient(135deg, #8B5CF6, #6D28D9);
        }

        .grad-green {
            background: linear-gradient(135deg, #10B981, #059669);
        }

        /* --- 3. KARTU JADWAL UJIAN --- */
        .card-jadwal-wrapper {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .card-jadwal {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 22px 24px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            transition: all 0.25s ease;
            position: relative;
        }

        .card-jadwal:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.08);
            border-color: #93C5FD;
        }

        /* BADGE STATUS UJIAN */
        .status-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.3px;
        }

        .status-berlangsung {
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .status-mendatang {
            background: #F0F9FF;
            color: #0284C7;
            border: 1px solid #BAE6FD;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.08);
        }

        .status-selesai {
            background: #F8FAFC;
            color: #64748B;
            border: 1px solid #E2E8F0;
        }

        .badge-mapel-sub {
            background: #F1F5F9;
            color: #334155;
            border: 1px solid #CBD5E1;
            font-weight: 700;
            font-size: 11px;
            padding: 5px 14px;
            border-radius: 50px;
        }

        .time-box-jadwal {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 12.5px;
            color: #334155;
            font-weight: 600;
        }

        .time-box-jadwal i {
            font-size: 20px;
            color: #2563EB;
        }

        .btn-ruang-tes {
            background: #2563EB;
            color: white !important;
            border-radius: 12px;
            font-weight: 700;
            font-size: 12.5px;
            padding: 11px 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
            border: none;
        }

        .btn-ruang-tes:hover {
            background: #1D4ED8;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
        }

        .btn-ruang-tes:disabled {
            background: #CBD5E1 !important;
            color: #64748B !important;
            box-shadow: none !important;
            transform: none !important;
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

        @media (min-width: 992px) {
            .action-time-flex {
                display: flex;
                align-items: center;
                gap: 16px;
            }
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

            .card-jadwal {
                padding: 16px 18px !important;
                border-radius: 16px !important;
            }

            .action-time-flex {
                display: flex;
                flex-direction: column;
                gap: 12px;
                width: 100%;
                margin-top: 14px;
            }

            .time-box-jadwal {
                width: 100%;
                padding: 10px 14px;
            }

            .btn-ruang-tes {
                width: 100%;
                padding: 11px;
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
            <i class="fi fi-rr-calendar wm-bg-icon"></i>

            <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                <div class="d-flex align-items-center">
                    <img src="<?= $foto_siswa ?>" class="img-avatar-lux mr-3" alt="Foto Siswa">
                    <div>
                        <small class="text-white-50 font-weight-bold" style="font-size: 9.5px; letter-spacing: 0.8px; text-transform: uppercase;">AGENDA & JADWAL UJIAN</small>
                        <h6 class="font-weight-bold mb-1 text-white" style="font-size: 16px;"><?= $nama_siswa_fix ?></h6>
                        <div class="d-flex flex-wrap mt-1" style="gap: 6px;">
                            <span class="pill-glass-mini"><i class="fi fi-rr-key"></i> NIS: <?= $nis_siswa ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-rr-school"></i> <?= strtoupper((string)$nama_kelas) ?></span>
                        </div>
                    </div>
                </div>

                <a href="cbt_ruang_ujian.php" class="btn-back-glass" title="Kembali ke Ruang Ujian">
                    <i class="fi fi-rr-arrow-left"></i>
                </a>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top position-relative" style="border-color: rgba(255,255,255,0.2) !important; z-index: 2; gap: 8px;">
                <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-laptop mr-1 text-white"></i> <?= $nama_jurusan ?>
                </small>
                <small class="text-white font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-id-badge mr-1 text-warning"></i> KODE PESERTA: <?= htmlspecialchars($kode_peserta) ?>
                </small>
            </div>
        </div>

        <!-- STATISTIK 4 CARD ATAS -->
        <div class="stat-grid-4 reveal">
            <div class="card-stat-lux grad-blue">
                <i class="fi fi-rr-calendar wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-document"></i></div>
                <div>
                    <small>TOTAL JADWAL</small>
                    <h4><?= $tot_jadwal ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-orange">
                <i class="fi fi-rr-clock wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-time-fast"></i></div>
                <div>
                    <small>UJIAN HARI INI</small>
                    <h4><?= $tot_hari_ini ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-purple">
                <i class="fi fi-rr-calendar-clock wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-apps"></i></div>
                <div>
                    <small>JADWAL MENDATANG</small>
                    <h4><?= $tot_mendatang ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-green">
                <i class="fi fi-rr-book-alt wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-checkbox"></i></div>
                <div>
                    <small>MAPEL AKTIF</small>
                    <h4><?= $tot_mapel ?></h4>
                </div>
            </div>
        </div>

        <!-- LIST JADWAL UJIAN -->
        <div class="reveal">
            <h6 class="font-weight-bold text-dark mb-3" style="font-size: 15px;">
                <i class="fi fi-rr-list-check mr-2 text-primary"></i> Daftar Alokasi Waktu Ujian CBT
            </h6>

            <?php if (!empty($list_jadwal)): ?>
                <div class="card-jadwal-wrapper">
                    <?php foreach ($list_jadwal as $j):
                        $tgl_uj_raw  = trim($j['tanggal_ujian'] ?? '');
                        $jam_m_raw   = trim($j['jam_mulai'] ?? '');
                        $jam_s_raw   = trim($j['jam_selesai'] ?? '');

                        $tgl_str     = !empty($tgl_uj_raw) ? date('d M Y', strtotime($tgl_uj_raw)) : 'Sesuai Jadwal';
                        $jam_m_str   = !empty($jam_m_raw) ? date('H:i', strtotime($jam_m_raw)) : '00:00';
                        $jam_s_str   = !empty($jam_s_raw) ? date('H:i', strtotime($jam_s_raw)) : 'Selesai';

                        // Timestamp untuk logika status
                        $ts_mulai    = (!empty($tgl_uj_raw) && !empty($jam_m_raw)) ? strtotime("$tgl_uj_raw $jam_m_raw") : 0;
                        $ts_selesai  = (!empty($tgl_uj_raw) && !empty($jam_s_raw)) ? strtotime("$tgl_uj_raw $jam_s_raw") : 0;

                        // Penentuan Status Ujian Siswa & Hak Masuk
                        $st_sis    = strtolower(trim($j['status_siswa'] ?? ''));
                        $is_done   = in_array($st_sis, ['selesai', 'test selesai', 'sudah mengerjakan', 'finish', 'completed', '1']);
                        $can_enter = false;

                        if ($is_done) {
                            $badge_class  = 'status-selesai';
                            $status_label = '<i class="fi fi-rr-check-circle"></i> Selesai Mengerjakan';
                        } elseif ($ts_mulai > 0 && $now_timestamp >= $ts_mulai && ($ts_selesai == 0 || $now_timestamp <= $ts_selesai)) {
                            $badge_class  = 'status-berlangsung';
                            $status_label = '<i class="fi fi-rr-play"></i> Sedang Berlangsung';
                            $can_enter    = true;
                        } elseif ($ts_mulai > 0 && $now_timestamp < $ts_mulai) {
                            $badge_class  = 'status-mendatang';
                            $status_label = '<i class="fi fi-rr-time-fast"></i> Belum Dimulai';
                        } elseif ($ts_mulai == 0 && $ts_selesai == 0) {
                            $badge_class  = 'status-berlangsung';
                            $status_label = '<i class="fi fi-rr-play"></i> Fleksibel';
                            $can_enter    = true;
                        } else {
                            $badge_class  = 'status-selesai';
                            $status_label = '<i class="fi fi-rr-lock"></i> Waktu Berakhir';
                        }
                    ?>
                        <div class="card-jadwal">
                            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
                                <div class="pr-lg-3">
                                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                                        <!-- TANDA BADGE STATUS -->
                                        <span class="status-pill <?= $badge_class ?>"><?= $status_label ?></span>
                                        <span class="badge-mapel-sub">
                                            <i class="fi fi-rr-book-alt mr-1 text-primary"></i> <?= htmlspecialchars($j['mapel'] ?? 'Mata Pelajaran') ?>
                                        </span>
                                    </div>
                                    <h6 class="font-weight-bold text-dark mb-2" style="font-size: 15px; line-height: 1.4;"><?= htmlspecialchars($j['judul_ujian']) ?></h6>
                                    <div class="d-flex flex-wrap align-items-center text-muted small" style="gap: 12px; font-size: 11.5px;">
                                        <span><i class="fi fi-rr-portrait mr-1 text-primary"></i> <?= htmlspecialchars($j['nama_guru'] ?? 'Pengawas Proktor') ?></span>
                                        <span>&bull;</span>
                                        <span><i class="fi fi-rr-clock mr-1 text-primary"></i> <b><?= (int)($j['durasi'] ?? 0) ?></b> Menit</span>
                                        <span>&bull;</span>
                                        <span><i class="fi fi-rr-document mr-1 text-primary"></i> <b><?= (int)($j['total_soal'] ?? 0) ?></b> Soal</span>
                                    </div>
                                </div>

                                <div class="action-time-flex">
                                    <div class="time-box-jadwal">
                                        <i class="fi fi-rr-calendar-clock"></i>
                                        <div>
                                            <div style="font-size: 9.5px; color: #64748B; text-transform: uppercase;" class="font-weight-bold">Waktu Pelaksanaan:</div>
                                            <span style="font-size: 12px; font-weight: 700; color: #0F172A;">
                                                <?= $tgl_str ?> (<?= $jam_m_str ?> - <?= $jam_s_str ?> WIB)
                                            </span>
                                        </div>
                                    </div>

                                    <div>
                                        <?php if ($can_enter): ?>
                                            <a href="cbt_ruang_ujian.php" class="btn-ruang-tes">
                                                <i class="fi fi-rr-enter"></i> Ruang Tes
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn-ruang-tes" disabled>
                                                <i class="fi fi-rr-lock"></i> <?= $is_done ? 'Selesai' : 'Terkunci' ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5 bg-white rounded-20 border shadow-sm p-4">
                    <i class="fi fi-rr-calendar-xmark d-block text-muted mb-3" style="font-size: 48px; opacity: 0.3;"></i>
                    <h6 class="font-weight-bold text-dark mb-2" style="font-size: 15px;">Belum Ada Jadwal Ujian Diterbitkan</h6>
                    <small class="text-muted d-block max-w-md mx-auto" style="font-size: 12.5px; line-height: 1.6;">
                        Jadwal ujian untuk kelas <b><?= htmlspecialchars($nama_kelas) ?></b> akan tampil di sini secara otomatis jika sudah diatur oleh Proktor/Admin.
                    </small>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- BOTTOM NAVIGATION MOBILE -->
    <div class="bottom-nav">
        <a href="../dashboard.php" class="nav-item-mobile" data-nav="home"><i class="fi fi-rr-home"></i><span>Beranda</span></a>
        <a href="../jadwal.php" class="nav-item-mobile active" data-nav="jadwal"><i class="fi fi-rr-calendar"></i><span>Jadwal</span></a>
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
        });
    </script>
</body>

</html>