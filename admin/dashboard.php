<?php
session_start();
require_once '../includes/config.php';

/** @var mysqli $conn */

// --- 1. PROTEKSI ROLE ADMIN ---
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
date_default_timezone_set('Asia/Jakarta');

// --- 2. SETTING SEKOLAH & TANGGAL ---
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = $query_set ? mysqli_fetch_array($query_set) : null;
$nama_sekolah = !empty($s['nama_sekolah']) ? $s['nama_sekolah'] : 'SMKS PUTRA KABANDUNGAN';

$today = date('Y-m-d');
$hari_indo = array(
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
);
$hari_skrg = $hari_indo[date('l')];

// --- 3. FILTER STATUS SISWA AKTIF ---
$where_siswa_aktif = " WHERE 1=1 ";
$and_siswa_aktif   = "";
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM siswa LIKE 'status'");
if ($check_col && mysqli_num_rows($check_col) > 0) {
    $where_siswa_aktif = " WHERE status = 'aktif' ";
    $and_siswa_aktif   = " AND s.status = 'aktif' ";
} else {
    $check_col2 = mysqli_query($conn, "SHOW COLUMNS FROM siswa LIKE 'status_siswa'");
    if ($check_col2 && mysqli_num_rows($check_col2) > 0) {
        $where_siswa_aktif = " WHERE status_siswa = 'aktif' ";
        $and_siswa_aktif   = " AND s.status_siswa = 'aktif' ";
    }
}

// --- 4. METRIK PRESENSI SISWA AKTIF HARI INI ---
$q_ht = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE a.tanggal = '$today' AND (a.status = 'Hadir' OR a.status = 'H') $and_siswa_aktif");
$hadir_tepat = $q_ht ? (int)(mysqli_fetch_assoc($q_ht)['total'] ?? 0) : 0;

$q_tb = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE a.tanggal = '$today' AND a.status = 'Terlambat' $and_siswa_aktif");
$terlambat = $q_tb ? (int)(mysqli_fetch_assoc($q_tb)['total'] ?? 0) : 0;

$q_ap = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE a.tanggal = '$today' AND (a.status = 'Alpa' OR a.status = 'A' OR a.status = 'alpha') $and_siswa_aktif");
$alpa = $q_ap ? (int)(mysqli_fetch_assoc($q_ap)['total'] ?? 0) : 0;

// --- 5. MASTER DATA ---
$q_ts = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa $where_siswa_aktif");
$total_siswa = $q_ts ? (int)(mysqli_fetch_assoc($q_ts)['total'] ?? 0) : 0;

$q_tg = mysqli_query($conn, "SELECT COUNT(*) as total FROM guru");
$total_guru = $q_tg ? (int)(mysqli_fetch_assoc($q_tg)['total'] ?? 0) : 0;

$q_tk = mysqli_query($conn, "SELECT COUNT(*) as total FROM kelas");
$total_kelas = $q_tk ? (int)(mysqli_fetch_assoc($q_tk)['total'] ?? 0) : 0;

// --- 6. KEHADIRAN GURU TERJADWAL HARI INI ---
$q_jadwal_hari = mysqli_query($conn, "
    SELECT DISTINCT m.id_guru 
    FROM jadwal j
    JOIN mapel m ON j.id_mapel = m.id
    WHERE LOWER(TRIM(j.hari)) = LOWER(TRIM('$hari_skrg'))
      AND m.id_guru IS NOT NULL AND m.id_guru != '' AND m.id_guru != '0'
");

$guru_terjadwal_ids = array();
if ($q_jadwal_hari && mysqli_num_rows($q_jadwal_hari) > 0) {
    while ($r_g = mysqli_fetch_assoc($q_jadwal_hari)) {
        $guru_terjadwal_ids[] = mysqli_real_escape_string($conn, trim($r_g['id_guru']));
    }
} else {
    $q_mapel_hari = mysqli_query($conn, "
        SELECT DISTINCT m.id_guru 
        FROM mapel m
        WHERE LOWER(TRIM(m.hari)) = LOWER(TRIM('$hari_skrg'))
          AND m.id_guru IS NOT NULL AND m.id_guru != '' AND m.id_guru != '0'
    ");
    if ($q_mapel_hari && mysqli_num_rows($q_mapel_hari) > 0) {
        while ($r_g = mysqli_fetch_assoc($q_mapel_hari)) {
            $guru_terjadwal_ids[] = mysqli_real_escape_string($conn, trim($r_g['id_guru']));
        }
    }
}

$guru_terjadwal_ids = array_unique(array_filter($guru_terjadwal_ids));
$guru_terjadwal     = count($guru_terjadwal_ids);
$guru_hadir         = 0;
$in_ids             = "''";

if ($guru_terjadwal > 0) {
    $in_ids = "'" . implode("','", $guru_terjadwal_ids) . "'";
    $q_guru_hadir = mysqli_query($conn, "
        SELECT COUNT(DISTINCT g.id) AS total 
        FROM absensi_guru ag
        JOIN guru g ON (
            TRIM(ag.nip) = CAST(g.nip AS CHAR) 
            OR TRIM(ag.nip) = CAST(g.id AS CHAR)
            OR CAST(ag.nip AS CHAR) = CAST(g.nip AS CHAR)
        )
        WHERE ag.tanggal = '$today'
          AND (g.id IN ($in_ids) OR g.nip IN ($in_ids))
    ");

    if ($q_guru_hadir && ($row_h = mysqli_fetch_assoc($q_guru_hadir))) {
        $guru_hadir = (int)$row_h['total'];
    }
}

$pct_guru = ($guru_terjadwal > 0) ? round(($guru_hadir / $guru_terjadwal) * 100) : 0;

// --- 6.B KEHADIRAN STAFF / NON-GURU ---
$q_t_staff = mysqli_query($conn, "SELECT COUNT(*) as total FROM guru WHERE jabatan IS NOT NULL AND LOWER(jabatan) NOT LIKE '%guru%' AND LOWER(jabatan) NOT LIKE '%pengajar%' AND jabatan != ''");
$total_staff = $q_t_staff ? (int)(mysqli_fetch_assoc($q_t_staff)['total'] ?? 0) : 0;

$q_s_hadir = mysqli_query($conn, "
    SELECT COUNT(DISTINCT ag.nip) as total 
    FROM absensi_guru ag
    JOIN guru g ON (TRIM(ag.nip) = CAST(g.nip AS CHAR) OR TRIM(ag.nip) = CAST(g.id AS CHAR))
    WHERE ag.tanggal = '$today' 
      AND LOWER(g.jabatan) NOT LIKE '%guru%' 
      AND LOWER(g.jabatan) NOT LIKE '%pengajar%'
      AND g.jabatan IS NOT NULL AND g.jabatan != ''
");

$staff_hadir = $q_s_hadir ? (int)(mysqli_fetch_assoc($q_s_hadir)['total'] ?? 0) : 0;

if ($staff_hadir == 0) {
    $q_s_fallback = mysqli_query($conn, "
        SELECT COUNT(DISTINCT ag.nip) as total 
        FROM absensi_guru ag
        LEFT JOIN guru g ON (TRIM(ag.nip) = CAST(g.nip AS CHAR) OR TRIM(ag.nip) = CAST(g.id AS CHAR))
        WHERE ag.tanggal = '$today' 
          AND (g.id NOT IN ($in_ids) AND g.nip NOT IN ($in_ids))
    ");
    if ($q_s_fallback && ($row_sf = mysqli_fetch_assoc($q_s_fallback))) {
        $staff_hadir = (int)$row_sf['total'];
    }
}

$pct_staff = ($total_staff > 0) ? round(($staff_hadir / $total_staff) * 100) : ($staff_hadir > 0 ? 100 : 0);

// --- 7. PROGRES KELAS SPESIFIK ---
$target_kelas = array('X TKJ', 'XI TKJ', 'XII TKJ', 'X TKR', 'XI TKR', 'XII TKR');
$kelas_data = array();

foreach ($target_kelas as $k_nama) {
    $q_k = mysqli_query($conn, "SELECT id_kelas FROM kelas WHERE nama_kelas LIKE '%$k_nama%' LIMIT 1");
    $d_k = $q_k ? mysqli_fetch_assoc($q_k) : null;
    $id_k = $d_k['id_kelas'] ?? 0;

    $tot_s = 0;
    $pct_h = 0;
    if ($id_k > 0) {
        $q_st = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa s WHERE s.id_kelas = '$id_k' $and_siswa_aktif");
        $tot_s = $q_st ? (int)mysqli_fetch_assoc($q_st)['total'] : 0;

        $q_ht_k = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE s.id_kelas = '$id_k' AND a.tanggal = '$today' AND (a.status = 'Hadir' OR a.status = 'H') $and_siswa_aktif");
        $tot_ht = $q_ht_k ? (int)mysqli_fetch_assoc($q_ht_k)['total'] : 0;
        $pct_h = ($tot_s > 0) ? round(($tot_ht / $tot_s) * 100) : 0;
    }

    $kelas_data[$k_nama] = array('total' => $tot_s, 'hadir_pct' => $pct_h);
}

$pct_siswa = ($total_siswa > 0) ? round(($hadir_tepat / $total_siswa) * 100) : 0;

// Import Header & Sidebar
if (file_exists('../includes/header.php')) include '../includes/header.php';
if (file_exists('../includes/sidebar_admin.php')) include '../includes/sidebar_admin.php';
else if (file_exists('../includes/sidebar.php')) include '../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<style>
    :root {
        --bg-main: #F4F7FE;
        --card-bg: #FFFFFF;
        --text-dark: #1B2559;
        --text-sub: #A3AED0;
    }

    body {
        background-color: var(--bg-main) !important;
        font-family: 'Plus Jakarta Sans', sans-serif;
        color: var(--text-dark);
    }

    /* --- ANIMASI SLIDE DOWN SLOW-STAGGER (TANPA BLUR) --- */
    .main-content {
        padding: 20px 25px;
    }

    .anim-item {
        opacity: 0;
        animation: animSlideDown 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* DELAY BERJARAK AGAR MUNCULNYA LEBIH TERASA */
    .delay-1 {
        animation-delay: 0.10s;
    }

    .delay-2 {
        animation-delay: 0.22s;
    }

    .delay-3 {
        animation-delay: 0.34s;
    }

    .delay-4 {
        animation-delay: 0.46s;
    }

    .delay-5 {
        animation-delay: 0.58s;
    }

    .delay-6 {
        animation-delay: 0.70s;
    }

    .delay-7 {
        animation-delay: 0.82s;
    }

    .delay-8 {
        animation-delay: 0.94s;
    }

    @keyframes animSlideDown {
        0% {
            opacity: 0;
            transform: translateY(-40px);
        }

        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 320px;
        gap: 22px;
        align-items: start;
    }

    .left-section,
    .right-section {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
    }

    /* BADGES UICONS WARNA-WARNI */
    .badge-luxury {
        padding: 3px 9px;
        border-radius: 14px;
        font-size: 10px;
        font-weight: 500;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .badge-emerald {
        background: #E6F9F3;
        color: #00A37A;
        border: 1px solid #B2F0DD;
    }

    .badge-amber {
        background: #FFF8E6;
        color: #D97706;
        border: 1px solid #FDE68A;
    }

    .badge-crimson {
        background: #FFEFEF;
        color: #E11D48;
        border: 1px solid #FECDD3;
    }

    .badge-purple {
        background: #F3E8FF;
        color: #7C3AED;
        border: 1px solid #DDD6FE;
    }

    .badge-indigo {
        background: #E0E7FF;
        color: #4338CA;
        border: 1px solid #C7D2FE;
    }

    .badge-blue {
        background: #E0F2FE;
        color: #0284C7;
        border: 1px solid #BAE6FD;
    }

    /* CARDS HERO */
    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 20px;
        color: #FFFFFF;
        overflow: hidden;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card-hero:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px rgba(0, 0, 0, 0.09);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    }

    .card-hero-amber {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
    }

    .card-hero-red {
        background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%);
    }

    /* WATERMARK ICON FLATICON */
    .wm-icon {
        position: absolute;
        bottom: -12px;
        right: -12px;
        font-size: 85px;
        opacity: 0.14;
        color: #FFFFFF;
        pointer-events: none;
        transform: rotate(-8deg);
        transition: transform 0.4s ease, opacity 0.4s ease;
    }

    .card-hero:hover .wm-icon,
    .card-master-mini:hover .wm-icon,
    .card-folder-clean:hover .wm-icon,
    .widget-card:hover .wm-icon {
        transform: scale(1.12) rotate(0deg);
        opacity: 0.22;
    }

    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 13px;
        font-weight: 500;
        position: relative;
        z-index: 2;
    }

    .hero-icon-circle {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .hero-val {
        font-size: 26px;
        font-weight: 600;
        margin: 10px 0 2px 0;
        line-height: 1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 11px;
        opacity: 0.9;
        font-weight: 400;
        position: relative;
        z-index: 2;
    }

    /* CARDS MASTER */
    .card-master-mini {
        position: relative;
        background: #FFFFFF;
        border-radius: 18px;
        padding: 15px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
        border: 1px solid #E2E8F0;
        transition: all 0.3s ease;
    }

    .card-master-mini:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(67, 24, 255, 0.06);
        border-color: #CBD5E1;
    }

    .master-icon-box {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        color: white;
        flex-shrink: 0;
    }

    .bg-purple-icon {
        background: linear-gradient(135deg, #4318FF 0%, #6AD2FF 100%);
    }

    .bg-indigo-icon {
        background: linear-gradient(135deg, #868CFF 0%, #4318FF 100%);
    }

    .bg-orange-icon {
        background: linear-gradient(135deg, #FF9100 0%, #FFB800 100%);
    }

    .master-info h6 {
        margin: 0 0 2px 0;
        font-size: 13px;
        font-weight: 500;
        color: var(--text-dark);
    }

    .master-info small {
        font-size: 11px;
        color: var(--text-sub);
        font-weight: 400;
    }

    .card-master-mini .wm-icon {
        color: #1B2559;
        font-size: 60px;
        bottom: -8px;
        right: -8px;
        opacity: 0.04;
    }

    /* FOLDER KELAS */
    .card-folder-clean {
        position: relative;
        background: #FFFFFF;
        border-radius: 18px;
        padding: 16px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
        border: 1px solid #E2E8F0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 104px;
        transition: all 0.3s ease;
    }

    .card-folder-clean:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
    }

    .card-folder-clean.folder-purple {
        background: linear-gradient(135deg, #FFFFFF 0%, #F4F7FE 100%);
        border-color: #E2E8F0;
    }

    .card-folder-clean.folder-green {
        background: linear-gradient(135deg, #FFFFFF 0%, #ECFDF5 100%);
        border-color: #A7F3D0;
    }

    .card-folder-clean.folder-red {
        background: linear-gradient(135deg, #FFFFFF 0%, #FEF2F2 100%);
        border-color: #FECDD3;
    }

    .folder-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        z-index: 2;
    }

    .folder-head .icon-f {
        font-size: 18px;
    }

    .folder-purple .icon-f {
        color: #4318FF;
    }

    .folder-green .icon-f {
        color: #10B981;
    }

    .folder-red .icon-f {
        color: #EF4444;
    }

    .folder-body {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        width: 100%;
        position: relative;
        z-index: 2;
    }

    .folder-title-text {
        font-size: 14px;
        font-weight: 600;
        margin: 0;
    }

    .folder-purple .folder-title-text {
        color: #3311CC;
    }

    .folder-green .folder-title-text {
        color: #047857;
    }

    .folder-red .folder-title-text {
        color: #B91C1C;
    }

    .folder-meta {
        text-align: right;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
    }

    .folder-meta small {
        font-size: 10px;
        color: #64748B;
        font-weight: 400;
        margin-bottom: 3px;
    }

    .card-folder-clean .wm-icon {
        color: #1B2559;
        font-size: 65px;
        bottom: -8px;
        right: -8px;
        opacity: 0.04;
    }

    /* SIDEBAR WIDGETS */
    .widget-card {
        position: relative;
        background: #FFFFFF;
        border-radius: 20px;
        padding: 18px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
        border: 1px solid #E2E8F0;
        transition: all 0.3s ease;
    }

    .widget-card:hover {
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
    }

    .widget-title {
        font-size: 13px;
        font-weight: 500;
        color: var(--text-dark);
        margin: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        z-index: 2;
    }

    .donut-container {
        width: 110px;
        height: 110px;
        margin: 12px auto 8px;
        position: relative;
        z-index: 2;
    }

    .donut-svg {
        width: 100%;
        height: 100%;
    }

    .donut-center-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
    }

    .donut-center-text h4 {
        margin: 0;
        font-size: 20px;
        font-weight: 600;
        color: var(--text-dark);
    }

    .donut-center-text small {
        font-size: 9px;
        color: var(--text-sub);
        font-weight: 400;
        display: block;
    }

    .stat-box-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        background: #F8FAFC;
        padding: 10px;
        border-radius: 14px;
        margin-top: 8px;
        border: 1px solid #F1F5F9;
        position: relative;
        z-index: 2;
    }

    .stat-box-item {
        text-align: center;
    }

    .stat-box-item small {
        font-size: 9px;
        color: var(--text-sub);
        font-weight: 400;
        display: block;
    }

    .stat-box-item span {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-dark);
    }

    /* BANNER GURU */
    .banner-guru-green {
        position: relative;
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
        border-radius: 20px;
        padding: 18px;
        color: white;
        overflow: hidden;
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.15);
    }

    .banner-guru-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
        position: relative;
        z-index: 2;
    }

    .banner-guru-green .wm-icon {
        color: #FFFFFF;
        font-size: 100px;
        bottom: -15px;
        right: -15px;
        opacity: 0.14;
    }

    .widget-card .wm-icon {
        color: #4318FF;
        font-size: 80px;
        bottom: -12px;
        right: -12px;
        opacity: 0.04;
    }

    /* WIDGET STAFF STYLING DENGAN IKON */
    .staff-content-box {
        position: relative;
        z-index: 2;
        padding-top: 6px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .staff-icon-avatar {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: #F3E8FF;
        color: #7C3AED;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    @media (max-width: 1024px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {
        .grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="main-content">
    <div class="dashboard-grid">

        <!-- KONTEN UTAMA KIRI -->
        <div class="left-section">

            <!-- HERO CARDS FLATICON -->
            <div class="grid-3">
                <div class="card-hero card-hero-green anim-item delay-1">
                    <i class="fi fi-rr-checkbox wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Hadir Tepat Waktu</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-check-circle"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($hadir_tepat) ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Siswa aktif tepat waktu</span>
                        <span class="badge-luxury badge-emerald"><i class="fi fi-rr-shield-check"></i> Tepat</span>
                    </div>
                </div>

                <div class="card-hero card-hero-amber anim-item delay-2">
                    <i class="fi fi-rr-clock wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Terlambat Tap</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-alarm-clock"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($terlambat) ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Batas presensi lewat</span>
                        <span class="badge-luxury badge-amber"><i class="fi fi-rr-exclamation"></i> Telat</span>
                    </div>
                </div>

                <div class="card-hero card-hero-red anim-item delay-3">
                    <i class="fi fi-rr-cross-circle wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Belum Absen / Alpa</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-user-xmark"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($alpa) ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Siswa durasi alpa</span>
                        <span class="badge-luxury badge-crimson"><i class="fi fi-rr-info"></i> Alpa</span>
                    </div>
                </div>
            </div>

            <!-- MASTER DATA -->
            <div class="grid-3">
                <div class="card-master-mini anim-item delay-3">
                    <i class="fi fi-rr-users-alt wm-icon"></i>
                    <div class="master-icon-box bg-purple-icon"><i class="fi fi-rr-users"></i></div>
                    <div class="master-info">
                        <h6>Data Siswa Aktif</h6>
                        <small><?= number_format($total_siswa) ?> Profil Aktif</small>
                    </div>
                </div>

                <div class="card-master-mini anim-item delay-4">
                    <i class="fi fi-rr-portrait wm-icon"></i>
                    <div class="master-icon-box bg-indigo-icon"><i class="fi fi-rr-user-check"></i></div>
                    <div class="master-info">
                        <h6>Data Pengajar</h6>
                        <small><?= number_format($total_guru) ?> Guru Terdaftar</small>
                    </div>
                </div>

                <div class="card-master-mini anim-item delay-5">
                    <i class="fi fi-rr-school-bus wm-icon"></i>
                    <div class="master-icon-box bg-orange-icon"><i class="fi fi-rr-school"></i></div>
                    <div class="master-info">
                        <h6>Data Ruang Kelas</h6>
                        <small><?= number_format($total_kelas) ?> Rombel Aktif</small>
                    </div>
                </div>
            </div>

            <!-- BARIS 3: KELAS TKJ -->
            <div class="grid-3">
                <div class="card-folder-clean folder-purple anim-item delay-4">
                    <i class="fi fi-rr-computer wm-icon"></i>
                    <div class="folder-head">
                        <i class="fi fi-rr-folder icon-f"></i>
                        <span class="badge-luxury badge-purple"><i class="fi fi-rr-star"></i> TKJ</span>
                    </div>
                    <div class="folder-body">
                        <h6 class="folder-title-text">X TKJ</h6>
                        <div class="folder-meta">
                            <small><?= $kelas_data['X TKJ']['total'] ?> Siswa</small>
                            <span class="badge-luxury badge-indigo"><?= $kelas_data['X TKJ']['hadir_pct'] ?>% Hadir</span>
                        </div>
                    </div>
                </div>

                <div class="card-folder-clean folder-green anim-item delay-5">
                    <i class="fi fi-rr-laptop wm-icon"></i>
                    <div class="folder-head">
                        <i class="fi fi-rr-folder icon-f"></i>
                        <span class="badge-luxury badge-emerald"><i class="fi fi-rr-crown"></i> TKJ</span>
                    </div>
                    <div class="folder-body">
                        <h6 class="folder-title-text">XI TKJ</h6>
                        <div class="folder-meta">
                            <small><?= $kelas_data['XI TKJ']['total'] ?> Siswa</small>
                            <span class="badge-luxury badge-emerald"><?= $kelas_data['XI TKJ']['hadir_pct'] ?>% Hadir</span>
                        </div>
                    </div>
                </div>

                <div class="card-folder-clean folder-red anim-item delay-6">
                    <i class="fi fi-rr-site-alt wm-icon"></i>
                    <div class="folder-head">
                        <i class="fi fi-rr-folder icon-f"></i>
                        <span class="badge-luxury badge-crimson"><i class="fi fi-rr-gem"></i> TKJ</span>
                    </div>
                    <div class="folder-body">
                        <h6 class="folder-title-text">XII TKJ</h6>
                        <div class="folder-meta">
                            <small><?= $kelas_data['XII TKJ']['total'] ?> Siswa</small>
                            <span class="badge-luxury badge-crimson"><?= $kelas_data['XII TKJ']['hadir_pct'] ?>% Hadir</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BARIS 4: KELAS TKR -->
            <div class="grid-3">
                <div class="card-folder-clean folder-purple anim-item delay-5">
                    <i class="fi fi-rr-settings wm-icon"></i>
                    <div class="folder-head">
                        <i class="fi fi-rr-folder icon-f"></i>
                        <span class="badge-luxury badge-purple"><i class="fi fi-rr-wrench"></i> TKR</span>
                    </div>
                    <div class="folder-body">
                        <h6 class="folder-title-text">X TKR</h6>
                        <div class="folder-meta">
                            <small><?= $kelas_data['X TKR']['total'] ?> Siswa</small>
                            <span class="badge-luxury badge-indigo"><?= $kelas_data['X TKR']['hadir_pct'] ?>% Hadir</span>
                        </div>
                    </div>
                </div>

                <div class="card-folder-clean folder-green anim-item delay-6">
                    <i class="fi fi-rr-dashboard wm-icon"></i>
                    <div class="folder-head">
                        <i class="fi fi-rr-folder icon-f"></i>
                        <span class="badge-luxury badge-emerald"><i class="fi fi-rr-star"></i> TKR</span>
                    </div>
                    <div class="folder-body">
                        <h6 class="folder-title-text">XI TKR</h6>
                        <div class="folder-meta">
                            <small><?= $kelas_data['XI TKR']['total'] ?> Siswa</small>
                            <span class="badge-luxury badge-emerald"><?= $kelas_data['XI TKR']['hadir_pct'] ?>% Hadir</span>
                        </div>
                    </div>
                </div>

                <div class="card-folder-clean folder-red anim-item delay-7">
                    <i class="fi fi-rr-bolt wm-icon"></i>
                    <div class="folder-head">
                        <i class="fi fi-rr-folder icon-f"></i>
                        <span class="badge-luxury badge-crimson"><i class="fi fi-rr-flame"></i> TKR</span>
                    </div>
                    <div class="folder-body">
                        <h6 class="folder-title-text">XII TKR</h6>
                        <div class="folder-meta">
                            <small><?= $kelas_data['XII TKR']['total'] ?> Siswa</small>
                            <span class="badge-luxury badge-crimson"><?= $kelas_data['XII TKR']['hadir_pct'] ?>% Hadir</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- KONTEN KANAN WIDGETS -->
        <div class="right-section">

            <!-- WIDGET 1: SISWA -->
            <div class="widget-card anim-item delay-2">
                <i class="fi fi-rr-chart-pie-alt wm-icon"></i>
                <div class="widget-title">
                    <span>Kehadiran Siswa</span>
                    <span class="badge-luxury badge-blue"><i class="fi fi-rr-graduation-cap"></i> Siswa</span>
                </div>

                <div class="donut-container">
                    <svg viewBox="0 0 36 36" class="donut-svg">
                        <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#EEF2FF" stroke-width="3.5" />
                        <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#10B981" stroke-width="3.5" stroke-dasharray="<?= $pct_siswa ?>, 100" stroke-linecap="round" />
                    </svg>
                    <div class="donut-center-text">
                        <h4><?= $pct_siswa ?>%</h4>
                        <small>Total Masuk</small>
                    </div>
                </div>

                <div class="stat-box-row">
                    <div class="stat-box-item">
                        <small>Masuk</small>
                        <span class="text-success"><?= $hadir_tepat ?></span>
                    </div>
                    <div class="stat-box-item border-left">
                        <small>Alpa</small>
                        <span class="text-danger"><?= $alpa ?></span>
                    </div>
                </div>
            </div>

            <!-- WIDGET 2: GURU TERJADWAL MENGAJAR -->
            <div class="banner-guru-green anim-item delay-4">
                <i class="fi fi-rr-badge-check wm-icon"></i>
                <div class="banner-guru-top">
                    <span class="d-flex align-items-center" style="font-size: 13px; font-weight: 500; gap: 8px;">
                        <i class="fi fi-rr-portrait"></i> Kehadiran Guru
                    </span>
                    <span class="badge-luxury badge-emerald" style="background: rgba(255,255,255,0.22); color: #FFF; border: none; font-weight: 600;"><?= $pct_guru ?>%</span>
                </div>
                <p class="mb-3" style="font-size: 11px; line-height: 1.5; opacity: 0.95; font-weight: 400; position: relative; z-index: 2;">
                    <?= $guru_hadir ?> dari <?= $guru_terjadwal ?> Guru terjadwal mengajar terisi presensi hari ini.
                </p>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top" style="border-color: rgba(255,255,255,0.2) !important; font-size: 10px; opacity: 0.85; position: relative; z-index: 2;">
                    <span><i class="fi fi-rr-refresh mr-1"></i> Live Sync</span>
                    <span><?= date('d M Y') ?></span>
                </div>
            </div>

            <!-- WIDGET 3: KEHADIRAN STAFF -->
            <div class="widget-card anim-item delay-6">
                <i class="fi fi-rr-id-badge wm-icon"></i>
                <div class="d-flex align-items-center justify-content-between mb-2" style="position: relative; z-index: 2;">
                    <span style="font-size: 13px; font-weight: 500; color: var(--text-dark);">Kehadiran Staff</span>
                    <span class="badge-luxury badge-purple"><i class="fi fi-rr-briefcase"></i> <?= $pct_staff ?>%</span>
                </div>
                <div class="staff-content-box">
                    <div class="staff-icon-avatar">
                        <i class="fi fi-rr-user-time"></i>
                    </div>
                    <div>
                        <span style="font-size: 14px; font-weight: 600; color: #4318FF; display: block; line-height: 1.2;"><?= $staff_hadir ?> Staff Hadir</span>
                        <small style="font-size: 10px; color: var(--text-sub); font-weight: 400; display: block; margin-top: 2px;">Presensi Pegawai Hari Ini</small>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<?php if (file_exists('../includes/footer.php')) include '../includes/footer.php'; ?>