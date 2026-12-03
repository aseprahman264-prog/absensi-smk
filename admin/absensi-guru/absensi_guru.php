<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

date_default_timezone_set('Asia/Jakarta');

// 1. Logika Hari Indonesia & Waktu Sekarang
$hari_map = [
    'Sunday'    => 'Minggu',
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu'
];
$hari_ini    = $hari_map[date('l')];
$tgl_today   = date('Y-m-d');
$time_now    = date('H:i:s');

// 2. CEK JADWAL ABSENSI HARI INI & SETTING ABSENSI DARI DB
$q_jadwal = mysqli_query($conn, "SELECT jam_buka, jam_terlambat, is_libur FROM jadwal_absensi WHERE LOWER(hari) = LOWER('$hari_ini') LIMIT 1");
$d_jadwal = $q_jadwal ? mysqli_fetch_assoc($q_jadwal) : null;

$jam_buka      = ($d_jadwal && !empty($d_jadwal['jam_buka'])) ? $d_jadwal['jam_buka'] : '06:00:00';
$jam_terlambat = ($d_jadwal && !empty($d_jadwal['jam_terlambat'])) ? $d_jadwal['jam_terlambat'] : '07:15:00';
$is_libur      = ($d_jadwal && isset($d_jadwal['is_libur']) && $d_jadwal['is_libur'] == 1);

$q_setting = mysqli_query($conn, "SELECT status_absensi FROM setting_absensi WHERE id = 1 LIMIT 1");
$d_setting = $q_setting ? mysqli_fetch_assoc($q_setting) : null;
$status_absensi_db = $d_setting ? strtolower(trim($d_setting['status_absensi'])) : 'buka';

// KONDISI OTOMATIS KUNCI ABSEN (Di luar rentang jam buka - jam batas, libur, atau sistem tutup)
$is_before_open       = ($time_now < $jam_buka);
$is_after_close       = ($time_now > $jam_terlambat);
$is_expired_or_closed = (!$d_jadwal || $is_libur || $is_before_open || $is_after_close || $status_absensi_db === 'tutup');

// 3. QUERY MENGHUBUNGKAN JADWAL -> MAPEL -> GURU (Hari Ini)
$sql_guru = "SELECT DISTINCT g.* FROM jadwal j
             INNER JOIN mapel m ON j.id_mapel = m.id
             INNER JOIN guru g ON m.id_guru = g.id
             WHERE LOWER(j.hari) = LOWER('$hari_ini') 
             ORDER BY g.nama ASC";
$q_guru = mysqli_query($conn, $sql_guru);
$total_wajib_hadir = $q_guru ? mysqli_num_rows($q_guru) : 0;

// 4. STATISTIK TOTAL PRESENSI GURU HADIR HARI INI
$sql_real_hadir = "SELECT id_absensi FROM v_absensi_guru 
                   WHERE tanggal = '$tgl_today' 
                   AND LOWER(status_auto) REGEXP 'hadir|masuk|tepat|terlambat'";
$q_real_hadir = mysqli_query($conn, $sql_real_hadir);
$total_real_hadir = $q_real_hadir ? mysqli_num_rows($q_real_hadir) : 0;

// 5. STATISTIK TOTAL GURU IZIN / SAKIT HARI INI
$sql_izin_sakit = "SELECT id_absensi FROM v_absensi_guru 
                   WHERE tanggal = '$tgl_today' 
                   AND LOWER(status_auto) REGEXP 'izin|sakit'";
$q_izin_sakit = mysqli_query($conn, $sql_izin_sakit);
$total_izin_sakit = $q_izin_sakit ? mysqli_num_rows($q_izin_sakit) : 0;

// 6. SISA BELUM TAPPING / ALPA
$belum_hadir = max(0, $total_wajib_hadir - ($total_real_hadir + $total_izin_sakit));

// TANGKAP FLASH SESSION & UNSET SEGERA
$sess_sukses = $_SESSION['sukses'] ?? null;
$sess_error  = $_SESSION['error'] ?? null;

unset($_SESSION['sukses']);
unset($_SESSION['error']);

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONTS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA LUXURY -->
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(24px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-animated {
        animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 24px 30px;
    }

    a,
    a:hover,
    a:focus {
        text-decoration: none !important;
    }

    /* SYSTEM ICON BADGES */
    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: white !important;
    }

    .badge-grad-red {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
    }

    .badge-grad-purple {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important;
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    /* BAR KECIL RINGKASAN STATUS OPERASIONAL */
    .summary-status-box {
        background: #FFFFFF;
        border-radius: 14px;
        padding: 8px 16px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #E0E5F2;
        display: inline-flex;
        align-items: center;
        gap: 15px;
        font-size: 11px;
    }

    /* BANNER PERINGATAN DI LUAR JAM */
    .alert-out-of-hours {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #991B1B;
        border-radius: 16px;
        padding: 12px 18px;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 20px;
    }

    /* ANIMASI STAGGERED CARD HERO */
    .hero-card-anim-1 {
        animation: slideUpFade 0.5s ease 0.1s both;
    }

    .hero-card-anim-2 {
        animation: slideUpFade 0.5s ease 0.2s both;
    }

    .hero-card-anim-3 {
        animation: slideUpFade 0.5s ease 0.3s both;
    }

    .hero-card-anim-4 {
        animation: slideUpFade 0.5s ease 0.4s both;
    }

    /* STYLE CARD HERO */
    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 18px 20px;
        color: #FFFFFF !important;
        overflow: hidden;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        text-decoration: none !important;
        display: block;
    }

    .card-hero:hover,
    .card-hero:focus,
    .card-hero:active,
    .card-hero * {
        color: #FFFFFF !important;
        text-decoration: none !important;
    }

    .card-hero:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 32px rgba(59, 130, 246, 0.18);
    }

    .card-hero-purple {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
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
        font-size: 80px;
        opacity: 0.16;
        color: #FFFFFF !important;
        pointer-events: none;
        transform: rotate(-8deg);
        transition: transform 0.4s ease, opacity 0.4s ease;
    }

    .card-hero:hover .wm-icon {
        transform: scale(1.15) rotate(0deg);
        opacity: 0.28;
    }

    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12.5px;
        font-weight: 500;
        position: relative;
        z-index: 2;
    }

    .hero-icon-circle {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .hero-val {
        font-size: 22px;
        font-weight: 700;
        margin: 10px 0 4px 0;
        line-height: 1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 10.5px;
        opacity: 0.9;
        font-weight: 400;
        position: relative;
        z-index: 2;
    }

    .badge-luxury-trans {
        padding: 3px 8px;
        border-radius: 14px;
        font-size: 9.5px;
        font-weight: 600;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF !important;
        border: none;
    }

    /* TABLE CARD & STYLING */
    .elite-card {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
        min-width: 700px;
    }

    .table-modern thead th {
        border: none !important;
        color: #64748B !important;
        font-size: 11px !important;
        letter-spacing: 0.5px;
        padding-bottom: 12px !important;
        text-transform: uppercase;
        white-space: nowrap;
        font-weight: 700;
    }

    .table-modern tbody tr {
        background: #F8FAFC;
        transition: all 0.3s ease;
        border-radius: 14px;
    }

    .table-modern tbody tr:hover {
        transform: translateY(-2px);
        background: #FFFFFF;
        box-shadow: 0 6px 18px rgba(59, 130, 246, 0.08);
    }

    .table-modern td {
        border: none !important;
        padding: 12px 18px !important;
        color: #1B2559;
        vertical-align: middle;
        white-space: nowrap;
    }

    .table-modern td:first-child {
        border-radius: 14px 0 0 14px;
    }

    .table-modern td:last-child {
        border-radius: 0 14px 14px 0;
    }

    /* BADGE STATUS BELUM TAPPING RAPI & KECIL */
    .badge-unrecorded-pill {
        background: #FEF2F2;
        color: #DC2626;
        border: 1px solid #FECACA;
        padding: 3px 10px;
        border-radius: 50px;
        font-size: 10px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* RADIO PILL GROUP */
    .status-group {
        display: inline-flex;
        background: #FFFFFF;
        padding: 4px;
        border-radius: 50px;
        gap: 4px;
        border: 1.5px solid #E2E8F0;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
    }

    .status-item input {
        display: none;
    }

    .status-label {
        margin: 0;
        padding: 5px 14px;
        border-radius: 50px;
        cursor: pointer;
        font-size: 10px;
        font-weight: 800;
        color: #94A3B8;
        transition: all 0.2s ease;
    }

    .status-label:hover {
        color: #1E293B;
    }

    /* Style untuk radio button yang terkunci/disabled */
    .status-item input:disabled+.status-label {
        cursor: not-allowed;
        opacity: 0.65;
    }

    .status-item input:checked+.label-hadir {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
        box-shadow: 0 3px 8px rgba(16, 185, 129, 0.3);
    }

    .status-item input:checked+.label-izin {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: white !important;
        box-shadow: 0 3px 8px rgba(255, 145, 0, 0.3);
    }

    .status-item input:checked+.label-sakit {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
        box-shadow: 0 3px 8px rgba(59, 130, 246, 0.3);
    }

    .status-item input:checked+.label-alpa {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
    }

    /* TOMBOL SIMPAN & KUNCI PRESENSI */
    .btn-gradient-submit {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%) !important;
        color: #ffffff !important;
        border: none !important;
        height: 42px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 12px;
        box-shadow: 0 4px 14px rgba(59, 130, 246, 0.35);
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 24px;
        cursor: pointer;
        gap: 8px;
    }

    .btn-gradient-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.45);
        color: #ffffff !important;
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER WITH WIDGET RINGKASAN STATUS -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-time-check"></i></span>
                Presensi Guru Harian (<?= strtoupper($hari_ini); ?>)
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Validasi dan sinkronisasi presensi harian pengajar wajib hadir • Tanggal <?= date('d M Y'); ?>
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <div class="summary-status-box">
                <span class="font-weight-bold text-dark">
                    <i class="fi fi-rr-clock mr-1" style="color:#3B82F6;"></i>
                    Jam Absen: <?= substr($jam_buka, 0, 5); ?> - <?= substr($jam_terlambat, 0, 5); ?> WIB
                </span>
                <span style="color: <?= $is_expired_or_closed ? '#EF4444' : '#10B981'; ?>; font-weight: 700;">
                    <i class="fi <?= $is_expired_or_closed ? 'fi-rr-lock' : 'fi-rr-unlock'; ?> mr-1"></i>
                    <?= $is_expired_or_closed ? 'Sesi Terkunci' : 'Sesi Terbuka'; ?>
                </span>
            </div>
        </div>
    </div>

    <!-- BANNER INFO JIKA DI LUAR JAM YANG DITENTUKAN -->
    <?php if ($is_expired_or_closed): ?>
        <div class="alert-out-of-hours">
            <div class="d-flex align-items-center" style="gap: 10px;">
                <span class="icon-badge badge-grad-red"><i class="fi fi-rr-lock"></i></span>
                <span>
                    <?php if ($status_absensi_db === 'tutup'): ?>
                        Sesi presensi sedang <b>DITUTUP</b> oleh sistem. Input atau perubahan presensi tidak diizinkan.
                    <?php elseif (!$d_jadwal || $is_libur): ?>
                        Hari ini (<b><?= $hari_ini; ?></b>) tidak memiliki jadwal presensi aktif.
                    <?php elseif ($is_before_open): ?>
                        Presensi di luar jam yang ditentukan: sesi baru dibuka pukul <b><?= substr($jam_buka, 0, 5); ?> WIB</b>.
                    <?php else: ?>
                        Presensi di luar jam yang ditentukan: batas waktu pengisian (<b><?= substr($jam_terlambat, 0, 5); ?> WIB</b>) telah berakhir.
                    <?php endif; ?>
                </span>
            </div>
            <span class="badge badge-danger px-3 py-1" style="border-radius: 50px; font-size: 10px;">LOCKED</span>
        </div>
    <?php endif; ?>

    <!-- 4 CARDS HERO STATISTIK PRESENSI GURU HARI INI -->
    <div class="row mb-4">
        <!-- 1. TOTAL WAJIB HADIR -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-purple">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Wajib Hadir</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_wajib_hadir); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Jadwal <?= $hari_ini; ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-calendar"></i> JADWAL</span>
                </div>
            </a>
        </div>

        <!-- 2. REALISASI HADIR -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Sudah Hadir</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_real_hadir); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tapping / Valid</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> HADIR</span>
                </div>
            </a>
        </div>

        <!-- 3. IZIN / SAKIT -->
        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-document-signed wm-icon"></i>
                <div class="hero-top-row">
                    <span>Izin / Sakit</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-document-signed"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_izin_sakit); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Keterangan Resmi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-info"></i> IZIN/SAKIT</span>
                </div>
            </a>
        </div>

        <!-- 4. BELUM PRESENSI / ALPA -->
        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-time-fast wm-icon"></i>
                <div class="hero-top-row">
                    <span>Belum Tapping</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-time-fast"></i></div>
                </div>
                <div class="hero-val"><?= number_format($belum_hadir); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tanpa Keterangan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-exclamation"></i> ALPA</span>
                </div>
            </a>
        </div>
    </div>

    <!-- TABEL DATA PRESENSI GURU -->
    <div class="elite-card">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-list-check"></i></span>
                <h5 class="m-0 font-weight-bold" style="color: #1B2559; font-size: 15px;">Daftar Pengajar Wajib Hadir (<?= $hari_ini; ?>)</h5>
            </div>
            <span class="badge-status-grad badge-grad-cyan" style="padding: 5px 14px; border-radius: 50px; font-weight: 800; font-size: 11px;">
                <i class="fi fi-rr-check-circle mr-1"></i> HADIR: <?= $total_real_hadir; ?> / <?= $total_wajib_hadir; ?> GURU
            </span>
        </div>

        <form id="formAbsensiGuru" action="proses_absensi_guru.php" method="POST">
            <input type="hidden" name="simpan_absen" value="1">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="padding-left: 18px !important;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Nama Guru / Pengajar
                            </th>
                            <th>
                                <span class="icon-badge icon-badge-sm badge-grad-purple mr-1"><i class="fi fi-rr-clock"></i></span> Waktu Tapping
                            </th>
                            <th class="text-center" style="padding-right: 18px !important;">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-shield-check"></i></span> Status Kehadiran
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $any_unlocked = false;
                        if ($q_guru && mysqli_num_rows($q_guru) > 0):
                            while ($g = mysqli_fetch_assoc($q_guru)):
                                $nip  = trim($g['nip']);
                                $id_g = $g['id'];

                                // CEK DATA PRESENSI DARI VIEW DATABASE
                                $cek = mysqli_query($conn, "SELECT status_auto AS status, jam_masuk FROM v_absensi_guru WHERE nip = '$nip' AND tanggal = '$tgl_today'");
                                $has_data = ($cek && mysqli_num_rows($cek) > 0);
                                $data_abs = ($has_data) ? mysqli_fetch_assoc($cek) : null;

                                if ($has_data) {
                                    $jam_m = (!empty($data_abs['jam_masuk']) && $data_abs['jam_masuk'] != '00:00:00') ? date('H:i', strtotime($data_abs['jam_masuk'])) : '--:--';
                                    $status_db = $data_abs['status'];

                                    // Mapping Opsi Radio Button UI
                                    if (preg_match('/hadir|masuk|tepat|terlambat/i', $status_db)) {
                                        $status_radio = 'Hadir';
                                    } elseif (preg_match('/izin/i', $status_db)) {
                                        $status_radio = 'Izin';
                                    } elseif (preg_match('/sakit/i', $status_db)) {
                                        $status_radio = 'Sakit';
                                    } else {
                                        $status_radio = 'Alpa';
                                    }

                                    // Sudah ada data di DB = Terkunci
                                    $is_locked = true;
                                } else {
                                    // BILA BELUM TAP RFID: AUTO ALPA
                                    $status_db = 'Belum Tapping RFID';
                                    $status_radio = 'Alpa';

                                    // Jika waktu di luar rentang jam/absen tutup, PAKSA KUNCI radio button
                                    if ($is_expired_or_closed) {
                                        $is_locked = true;
                                    } else {
                                        $is_locked = false;
                                        $any_unlocked = true;
                                    }
                                }
                        ?>
                                <tr>
                                    <td style="padding-left: 18px !important;">
                                        <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($g['nama']); ?></div>
                                        <small class="text-muted d-flex align-items-center mt-1" style="font-size: 10px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span> NIP: <?= htmlspecialchars($nip); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($has_data): ?>
                                            <span class="badge-status-grad <?= (strpos(strtolower($status_db), 'terlambat') !== false) ? 'badge-grad-orange' : 'badge-grad-blue'; ?>" style="padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 10.5px; display: inline-flex; align-items: center; gap: 5px;">
                                                <i class="fi fi-rr-lock"></i> <?= $jam_m; ?> (<?= htmlspecialchars($status_db); ?>)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-unrecorded-pill">
                                                <i class="fi fi-rr-cross-circle" style="font-size: 9px;"></i> Belum Tapping <?= $is_expired_or_closed ? '(Terkunci Auto Alpa)' : '(Auto Alpa)'; ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center" style="padding-right: 18px !important;">
                                        <div class="status-group">
                                            <?php
                                            $opts = ['Hadir' => 'label-hadir', 'Izin' => 'label-izin', 'Sakit' => 'label-sakit', 'Alpa' => 'label-alpa'];
                                            foreach ($opts as $val => $cls):
                                                $isChecked = ($status_radio == $val);
                                            ?>
                                                <div class="status-item">
                                                    <input type="radio" id="<?= $val . '_' . $id_g; ?>" name="status[<?= $nip; ?>]" value="<?= $val; ?>" <?= $isChecked ? 'checked' : ''; ?> <?= $is_locked ? 'disabled' : ''; ?>>
                                                    <label for="<?= $val . '_' . $id_g; ?>" class="status-label <?= $cls; ?>"><?= strtoupper($val); ?></label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-5 text-muted small">
                                    <span class="icon-badge badge-grad-blue mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-calendar-xmark"></i></span>
                                    <div class="font-weight-bold mt-2">Tidak ada jadwal mengajar guru untuk hari <?= $hari_ini; ?>.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($any_unlocked && mysqli_num_rows($q_guru) > 0): ?>
                <div class="pt-4 text-right">
                    <button type="button" onclick="confirmSavePresensi()" id="btnSimpanAbsen" class="btn-gradient-submit">
                        <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-disk"></i></span> Simpan & Kunci Presensi
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    const isOutOfHours = <?= $is_expired_or_closed ? 'true' : 'false'; ?>;
    const jamBukaStr = "<?= substr($jam_buka, 0, 5); ?>";
    const jamBatasStr = "<?= substr($jam_terlambat, 0, 5); ?>";

    // INJEKSI STYLE MENGHILANGKAN GARIS HITAM OUTLINE SWEETALERT
    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    // SPINNER LOADING ANIMASI DUAL RING
    function showActionSpinner(titleText, subText, callback) {
        Swal.fire({
            title: '',
            html: `
                <style>
                    .swal2-popup { 
                        font-family: 'Plus Jakarta Sans', sans-serif !important; 
                        border-radius: 24px !important; 
                        padding: 24px 20px !important; 
                        width: 320px !important; 
                    }
                    .dual-ring-wrapper {
                        position: relative;
                        width: 60px; height: 60px; margin: 6px auto 14px;
                        display: flex; align-items: center; justify-content: center;
                    }
                    .ring-outer {
                        position: absolute; width: 100%; height: 100%;
                        border: 4px solid rgba(59, 130, 246, 0.15);
                        border-top-color: #3B82F6; border-right-color: #FF9100; border-bottom-color: #10B981;
                        border-radius: 50%; animation: ringRotate 0.9s linear infinite;
                    }
                    .ring-inner {
                        position: absolute; width: 68%; height: 68%;
                        border: 3.5px solid rgba(16, 185, 129, 0.15);
                        border-top-color: #10B981; border-left-color: #EF4444;
                        border-radius: 50%; animation: ringRotateReverse 0.7s linear infinite;
                    }
                    .ring-icon { font-size: 22px; color: #10B981; animation: colorMorph 1.2s infinite alternate; }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #3B82F6; } 50% { color: #FF9100; } 100% { color: #10B981; } }

                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-time-check ring-icon"></i>
                </div>
                <div class="spin-title">${titleText}</div>
                <div class="spin-sub">${subText}</div>
            `,
            showConfirmButton: false,
            allowOutsideClick: false,
            timer: 1000
        }).then(() => {
            if (typeof callback === 'function') callback();
        });
    }

    // POPUP ERROR PENOLAKAN (DIGUNAKAN OLEH SESSION ERROR & KLIK DI LUAR JAM)
    function showRejectedPopup(pesanHtml) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 340px !important; }
                    .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18); }
                    .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                    .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 14px; }
                    .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                    .btn-retry { width: 100% !important; background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important; }
                </style>
                <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                <div class="alert-err-title">Presensi Ditolak!</div>
                <p class="err-text">${pesanHtml}</p>
            `,
            confirmButtonText: 'Mengerti',
            customClass: {
                confirmButton: 'btn-retry'
            },
            buttonsStyling: false
        });
    }

    // POP-UP KONFIRMASI SIMPAN & KUNCI PRESENSI
    function confirmSavePresensi() {
        if (isOutOfHours) {
            showRejectedPopup(`Anda tidak dapat mengirim presensi di luar jam yang ditentukan (<b>${jamBukaStr} - ${jamBatasStr} WIB</b>).`);
            return;
        }

        Swal.fire({
            html: `
                <style>
                    .swal2-popup {
                        font-family: 'Plus Jakarta Sans', sans-serif !important;
                        border-radius: 24px !important;
                        padding: 24px 20px !important;
                        width: 340px !important;
                    }
                    .confirm-icon-box {
                        width: 62px; height: 62px; background: #EFF6FF;
                        border: 2.5px solid #3B82F6; border-radius: 50%;
                        display: flex; align-items: center; justify-content: center;
                        margin: 2px auto 14px;
                        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.18);
                    }
                    .confirm-icon-box i { font-size: 30px; color: #3B82F6 !important; line-height: 1; }
                    .confirm-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .confirm-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                    .btn-save-confirm {
                        background: linear-gradient(135deg, #3B82F6, #1D4ED8) !important;
                        color: #FFFFFF !important; border-radius: 12px !important;
                        padding: 10.5px 22px !important; font-weight: 600 !important;
                        font-size: 13px !important; border: none !important;
                        box-shadow: 0 6px 18px rgba(59, 130, 246, 0.35) !important;
                        cursor: pointer !important; outline: none !important;
                    }
                    .btn-save-cancel {
                        background: #F1F5F9 !important; color: #64748B !important;
                        border-radius: 12px !important; padding: 10.5px 22px !important;
                        font-weight: 600 !important; font-size: 13px !important;
                        border: none !important; cursor: pointer !important; outline: none !important;
                    }
                </style>
                <div class="confirm-icon-box"><i class="fi fi-rr-lock"></i></div>
                <div class="confirm-title">Simpan & Kunci Presensi?</div>
                <p class="confirm-text">Data kehadiran guru yang disimpan akan langsung <b>terkunci otomatis</b> untuk hari ini.</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-save-confirm',
                cancelButton: 'btn-save-cancel'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                const btn = $('#btnSimpanAbsen');
                btn.html('<span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-refresh"></i></span> Menyimpan...');
                btn.css({
                    'opacity': '0.7',
                    'pointer-events': 'none'
                });
                document.getElementById('formAbsensiGuru').submit();
            }
        });
    }

    function showSuccessPopup(pesanHtml) {
        showActionSpinner("Menyinkronkan Presensi", "Mengunci data ke database...", function() {
            if (typeof confetti === 'function') {
                confetti({
                    particleCount: 75,
                    spread: 65,
                    origin: {
                        y: 0.65
                    },
                    colors: ['#10B981', '#3B82F6', '#F59E0B', '#EC4899']
                });
            }
            Swal.fire({
                html: `
                    <style>
                        .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                        .green-check-perfect { width: 62px; height: 62px; background: #ECFDF5; border: 2.5px solid #10B981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.18); }
                        .green-check-perfect svg { width: 34px; height: 34px; stroke: #10B981; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; fill: none; }
                        .alert-green-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                        .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                        .succ-text b, .succ-text strong { color: #1E293B !important; font-weight: 700 !important; }
                        .btn-confirm-ok { width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important; cursor: pointer !important; outline: none !important; }
                    </style>
                    <div class="green-check-perfect"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
                    <div class="alert-green-title">Presensi Disimpan!</div>
                    <p class="succ-text">${pesanHtml}</p>
                `,
                confirmButtonText: 'Oke, Mengerti',
                customClass: {
                    confirmButton: 'btn-confirm-ok'
                },
                buttonsStyling: false
            });
        });
    }

    $(document).ready(function() {
        const urlParams = new URLSearchParams(window.location.search);

        // NOTIFIKASI VIA SESSION ATAU URL PARAMETER
        <?php if ($sess_sukses): ?>
            showSuccessPopup(`<?= $sess_sukses ?>`);
        <?php elseif ($sess_error): ?>
            showActionSpinner("Memvalidasi Waktu & Sesi", "Mengecek aturan jadwal presensi...", function() {
                showRejectedPopup(`<?= $sess_error ?>`);
            });
        <?php else: ?>
            if (urlParams.get('status') === 'success') {
                window.history.replaceState({}, document.title, window.location.pathname);
                showSuccessPopup("Data presensi guru hari ini berhasil <b>disimpan & dikunci</b> ke sistem.");
            }
        <?php endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>