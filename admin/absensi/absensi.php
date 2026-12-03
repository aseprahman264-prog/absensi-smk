<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU
require_once '../../includes/config.php';

/** @var mysqli $conn */

// AMBIL MODE TERMINAL AKTIF
$query  = @mysqli_query($conn, "SELECT config_value FROM attendance_config WHERE config_name = 'active_mode'");
$data   = $query ? mysqli_fetch_assoc($query) : null;
$active = isset($data['config_value']) ? strtolower(trim($data['config_value'])) : 'rfid';

// STATISTIK PRESENSI HARI INI
date_default_timezone_set('Asia/Jakarta');
$tgl_skrg = date('Y-m-d');

$stat_total_siswa = 0;
$q_siswa = @mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE status IS NULL OR LOWER(TRIM(status)) != 'alumni'");
if ($q_siswa) {
    $r_sw             = mysqli_fetch_assoc($q_siswa);
    $stat_total_siswa = (int)($r_sw['total'] ?? 0);
}

$stat_hadir = 0;
$q_hadir = @mysqli_query($conn, "SELECT COUNT(*) AS jml FROM absensi_siswa WHERE tanggal = '$tgl_skrg' AND LOWER(TRIM(status)) IN ('masuk', 'hadir')");
if ($q_hadir) {
    $r_hd       = mysqli_fetch_assoc($q_hadir);
    $stat_hadir = (int)($r_hd['jml'] ?? 0);
}

$stat_persen = ($stat_total_siswa > 0) ? round(($stat_hadir / $stat_total_siswa) * 100, 1) : 0;

$short_mode_map = [
    'rfid' => 'RFID TAP',
    'qr'   => 'QR SCANNER',
    'face' => 'FACE VISION'
];
$active_label = $short_mode_map[$active] ?? strtoupper($active);

// PANGGIL TAMPILAN
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS, MDI ICON & FONTS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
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
    a:focus,
    button,
    button:focus,
    button:active {
        text-decoration: none !important;
        outline: none !important;
    }

    /* HILANGKAN GARIS HITAM / OUTLINE PADA SWEETALERT2 */
    .swal2-styled,
    .swal2-styled:focus,
    .swal2-styled:active,
    .swal2-confirm,
    .swal2-confirm:focus,
    .swal2-confirm:active,
    .swal2-cancel,
    .swal2-cancel:focus,
    .swal2-cancel:active,
    .swal2-deny,
    .swal2-deny:focus,
    .swal2-close:focus {
        outline: none !important;
        box-shadow: none !important;
    }

    /* SYSTEM ICON BADGES (TANPA WARNA UNGU) */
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

    /* BADGE GRADIENT COLORS */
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

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    .btn-luxury-back {
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        color: #1B2559 !important;
        border-radius: 50px;
        height: 36px;
        padding: 0 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .btn-luxury-back:hover {
        background: #F8FAFC;
        transform: translateY(-2px);
        color: #1B2559 !important;
    }

    /* ANIMASI STAGGERED CARD HERO */
    .hero-card-anim-1 {
        animation: slideUpFade 0.5s ease 0.1s both;
    }

    .hero-card-anim-2 {
        animation: slideUpFade 0.5s ease 0.18s both;
    }

    .hero-card-anim-3 {
        animation: slideUpFade 0.5s ease 0.26s both;
    }

    .hero-card-anim-4 {
        animation: slideUpFade 0.5s ease 0.34s both;
    }

    /* STYLE 4 CARD HERO ATAS */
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

    .card-hero-cyan {
        background: linear-gradient(135deg, #0284C7 0%, #06B6D4 100%);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    }

    .card-hero-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .card-hero-amber {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
    }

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
        font-size: 21px;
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

    /* KARTU METODE ABSENSI (PALET BEBAS UNGU) */
    .card-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .method-card {
        width: 100%;
        border-radius: 22px;
        padding: 24px 28px;
        color: white;
        display: flex;
        align-items: center;
        gap: 22px;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
        transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1);
        position: relative;
        overflow: hidden;
    }

    .method-card.inactive {
        filter: grayscale(85%) brightness(0.95);
        opacity: 0.68;
    }

    .method-card.active {
        filter: grayscale(0%) brightness(1);
        opacity: 1;
        border: 2px solid rgba(255, 255, 255, 0.45);
        box-shadow: 0 16px 35px rgba(15, 23, 42, 0.14);
    }

    .method-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 18px 38px rgba(15, 23, 42, 0.16);
        opacity: 1;
        filter: grayscale(0%);
    }

    .card-wm {
        position: absolute;
        right: 18px;
        bottom: -24px;
        font-size: 130px;
        color: rgba(255, 255, 255, 0.14);
        pointer-events: none;
        transform: rotate(-8deg);
        transition: all 0.35s ease;
    }

    .method-card:hover .card-wm {
        transform: scale(1.08) rotate(0deg);
        color: rgba(255, 255, 255, 0.2);
    }

    /* GRADASI SESUAI STANDAR SISTEM (BIRU, HIJAU, MERAH) */
    .card-rfid {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .card-qr {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    }

    .card-face {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
    }

    .icon-box {
        font-size: 32px;
        flex-shrink: 0;
        z-index: 1;
        width: 58px;
        height: 58px;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.35);
    }

    .card-content {
        flex-grow: 1;
        z-index: 1;
    }

    .btn-action {
        border-radius: 50px;
        padding: 10px 22px;
        border: none;
        font-weight: 800;
        font-size: 11.5px;
        cursor: pointer;
        background: #FFFFFF;
        color: #1B2559;
        transition: all 0.25s ease;
        text-decoration: none !important;
        text-align: center;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        white-space: nowrap;
        outline: none !important;
    }

    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.18);
        background: #F8FAFC;
        color: #1B2559;
    }

    .btn-active {
        background: #0F172A !important;
        color: #FFFFFF !important;
        cursor: default;
    }

    .btn-open {
        background: rgba(15, 23, 42, 0.85) !important;
        color: #FFFFFF !important;
        border: 1px solid rgba(255, 255, 255, 0.35) !important;
    }

    .btn-open:hover {
        background: #0F172A !important;
        color: #FFFFFF !important;
    }

    /* LIVE PULSING DOT */
    .live-dot {
        width: 8px;
        height: 8px;
        background: #10B981;
        border-radius: 50%;
        display: inline-block;
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.75);
        }

        70% {
            transform: scale(1);
            box-shadow: 0 0 0 8px rgba(16, 185, 129, 0);
        }

        100% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
        }
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }

    @media (max-width: 768px) {
        .method-card {
            flex-direction: column;
            align-items: flex-start;
            padding: 20px;
        }
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER UTAMA -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-settings-sliders"></i></span>
                Hub Metode Absensi Presensi
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Pilih dan aktifkan mode terminal atau stasiun presensi yang sedang dioperasikan
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <span style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 0 16px; height: 36px; border-radius: 50px; font-weight: 700; font-size: 11.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);">
                <i class="fi fi-rr-signal-alt-2"></i> MODE AKTIF: <?= htmlspecialchars($active_label) ?>
            </span>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK PRESENSI -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-computer wm-icon"></i>
                <div class="hero-top-row">
                    <span>Terminal Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-computer"></i></div>
                </div>
                <div class="hero-val"><?= htmlspecialchars($active_label); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Mode Pemindaian Utama</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> ONLINE</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Siswa Hadir Hari Ini</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_hadir); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tercatat Masuk Sistem</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-calendar"></i> HARI INI</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Siswa Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_total_siswa); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Database Peserta Didik</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> TERDAFTAR</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-chart-pie-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Tingkat Kehadiran</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-chart-pie-alt"></i></div>
                </div>
                <div class="hero-val"><?= $stat_persen; ?>%</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Persentase Real-Time</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> LIVE</span>
                </div>
            </a>
        </div>
    </div>

    <!-- METODE CARD CONTAINER -->
    <div class="card-container">
        <?php
        $methods = [
            [
                'id'   => 'rfid',
                'name' => 'RFID TAP SENSOR',
                'desc' => 'Pemindaian cepat menggunakan kartu Proximity / RFID Tag pada mesin absensi.',
                'icon' => 'mdi-access-point',
                'card' => 'card-rfid',
                'url'  => 'absensi_rfid.php'
            ],
            [
                'id'   => 'qr',
                'name' => 'QR SCANNER BARCODE',
                'desc' => 'Pemindaian kode QR melalui kamera terminal dari kartu pelajar maupun smartphone.',
                'icon' => 'mdi-qrcode-scan',
                'card' => 'card-qr',
                'url'  => 'absensi_qr.php'
            ],
            [
                'id'   => 'face',
                'name' => 'FACE VISION RECOGNITION',
                'desc' => 'Deteksi biometrik wajah otomatis berbasis AI Vision tanpa sentuhan fisik.',
                'icon' => 'mdi-face-recognition',
                'card' => 'card-face',
                'url'  => 'absensi_face.php'
            ]
        ];

        foreach ($methods as $m):
            $isActive    = ($active === $m['id']);
            $statusClass = $isActive ? 'active' : 'inactive';
        ?>
            <div class="method-card <?= $m['card'] ?> <?= $statusClass ?> reveal">
                <i class="mdi <?= $m['icon'] ?> card-wm"></i>
                <div class="icon-box"><i class="mdi <?= $m['icon'] ?>"></i></div>

                <div class="card-content">
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h3 style="color:white; margin:0; font-weight:800; font-size: 17.5px; text-transform: uppercase; letter-spacing: 0.3px;">
                            <?= $m['name'] ?>
                        </h3>
                        <?php if ($isActive): ?>
                            <span style="background: rgba(255,255,255,0.22); color: #fff; padding: 3px 10px; border-radius: 50px; font-size: 9.5px; font-weight: 800; letter-spacing: 0.5px;">
                                TERMINAL AKTIF
                            </span>
                        <?php endif; ?>
                    </div>
                    <p style="margin:5px 0 0 0; opacity:0.92; font-weight:600; font-size: 11.5px;">
                        <?= $isActive ? 'Sistem aktif dan siap digunakan untuk pemindaian presensi real-time.' : $m['desc'] ?>
                    </p>
                </div>

                <div style="display: flex; gap: 10px; z-index: 1;" class="flex-column flex-sm-row">
                    <?php if ($isActive): ?>
                        <button type="button" class="btn-action btn-active" disabled>
                            <span class="live-dot"></span> Sedang Aktif
                        </button>
                        <a href="<?= $m['url'] ?>" class="btn-action btn-open btn-buka-station" data-station-name="<?= htmlspecialchars($m['name']) ?>">
                            <i class="mdi mdi-open-in-new"></i> Buka Station
                        </a>
                    <?php else: ?>
                        <form action="update_mode.php" method="POST" class="m-0 form-aktifkan-mode" data-mode-name="<?= htmlspecialchars($m['name']) ?>">
                            <input type="hidden" name="mode" value="<?= $m['id'] ?>">
                            <button type="button" class="btn-action btn-trigger-mode">
                                <i class="mdi mdi-power"></i> Aktifkan Mode
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- SweetAlert2 & Confetti Library -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    // DUAL-RING SPINNER MUTER STANDAR
    function showActionSpinner(titleText, subText, callback) {
        Swal.fire({
            title: '',
            html: `
                <style>
                    .swal2-popup { 
                        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; 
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
                        position: absolute;
                        width: 100%; height: 100%;
                        border: 4px solid rgba(59, 130, 246, 0.15);
                        border-top-color: #3B82F6;
                        border-right-color: #FF9100;
                        border-bottom-color: #10B981;
                        border-radius: 50%;
                        animation: ringRotate 0.9s linear infinite;
                    }
                    .ring-inner {
                        position: absolute;
                        width: 68%; height: 68%;
                        border: 3.5px solid rgba(16, 185, 129, 0.15);
                        border-top-color: #10B981;
                        border-left-color: #EF4444;
                        border-radius: 50%;
                        animation: ringRotateReverse 0.7s linear infinite;
                    }
                    .ring-icon {
                        font-size: 22px; color: #10B981;
                        animation: colorMorph 1.2s infinite alternate;
                    }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #3B82F6; } 50% { color: #FF9100; } 100% { color: #10B981; } }

                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-refresh ring-icon"></i>
                </div>
                <div class="spin-title">${titleText}</div>
                <div class="spin-sub">${subText}</div>
            `,
            showConfirmButton: false,
            allowOutsideClick: false,
            timer: 1050
        }).then(() => {
            if (typeof callback === 'function') callback();
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 110);
        });

        // SPINNER SINKRONISASI DATABASE SAAT KLIK BUKA STATION
        document.querySelectorAll('.btn-buka-station').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetUrl = this.getAttribute('href');
                const stationName = this.getAttribute('data-station-name');

                showActionSpinner(
                    "Menghubungkan Station",
                    `Menyinkronkan <b>${stationName}</b> dengan database...`,
                    function() {
                        window.location.href = targetUrl;
                    }
                );
            });
        });

        // KONFIRMASI + SPINNER MUTER SAAT KLIK AKTIFKAN MODE
        document.querySelectorAll('.btn-trigger-mode').forEach(btn => {
            btn.addEventListener('click', function() {
                const form = this.closest('.form-aktifkan-mode');
                const modeName = form.getAttribute('data-mode-name');

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 350px !important; }
                            .mode-icon-box { width: 62px; height: 62px; background: #EFF6FF; border: 2.5px solid #3B82F6; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(59, 130, 246, 0.18); }
                            .mode-icon-box i { font-size: 28px; color: #2563EB !important; line-height: 1; }
                            .mode-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                            .mode-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .mode-text b { color: #1D4ED8 !important; font-weight: 700 !important; }
                            .swal2-actions { display: flex !important; justify-content: center !important; gap: 12px !important; width: 100% !important; margin-top: 8px !important; }
                            .btn-mode-confirm { background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; outline: none !important; box-shadow: 0 6px 18px rgba(59, 130, 246, 0.3) !important; cursor: pointer !important; }
                            .btn-mode-confirm:focus { outline: none !important; box-shadow: 0 6px 18px rgba(59, 130, 246, 0.3) !important; }
                            .btn-mode-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; outline: none !important; box-shadow: none !important; cursor: pointer !important; }
                            .btn-mode-cancel:focus { outline: none !important; box-shadow: none !important; }
                        </style>
                        <div class="mode-icon-box"><i class="fi fi-rr-settings-sliders"></i></div>
                        <div class="mode-title">Aktifkan Mode Ini?</div>
                        <p class="mode-text">Apakah Anda yakin akan mengaktifkan terminal presensi <b>${modeName}</b> sebagai mode utama?</p>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Aktifkan',
                    cancelButtonText: 'Batal',
                    customClass: {
                        confirmButton: 'btn-mode-confirm',
                        cancelButton: 'btn-mode-cancel'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false,
                    didOpen: () => {
                        if (document.activeElement) {
                            document.activeElement.blur();
                        }
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        showActionSpinner("Mengaktifkan Terminal", "Mengalihkan mode presensi...", function() {
                            form.submit();
                        });
                    }
                });
            });
        });

        <?php
        $pesan_sukses = null;
        if (isset($_SESSION['sukses'])) {
            $pesan_sukses = $_SESSION['sukses'];
            unset($_SESSION['sukses']);
        }

        $pesan_error = null;
        if (isset($_SESSION['error'])) {
            $pesan_error = $_SESSION['error'];
            unset($_SESSION['error']);
        }
        ?>

        // ALERT SUKSES + CONFETTI SETELAH REDIRECT DARI update_mode.php
        <?php if ($pesan_sukses): ?>
            if (typeof confetti === 'function') {
                confetti({
                    particleCount: 70,
                    spread: 60,
                    origin: {
                        y: 0.65
                    },
                    colors: ['#10B981', '#3B82F6', '#F59E0B', '#06B6D4']
                });
            }

            Swal.fire({
                html: `
                    <style>
                        .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                        .green-check-perfect { width: 62px; height: 62px; background: #ECFDF5; border: 2.5px solid #10B981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.18); animation: popCheck 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
                        .green-check-perfect svg { width: 34px; height: 34px; stroke: #10B981; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; fill: none; }
                        @keyframes popCheck { 0% { transform: scale(0.4); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
                        .alert-green-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                        .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                        .succ-text b { color: #1E293B !important; font-weight: 700 !important; }
                        .btn-confirm-ok { width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; outline: none !important; cursor: pointer !important; }
                        .btn-confirm-ok:focus { outline: none !important; box-shadow: none !important; }
                    </style>
                    <div class="green-check-perfect">
                        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    </div>
                    <div class="alert-green-title">Mode Diperbarui!</div>
                    <p class="succ-text"><?= $pesan_sukses ?></p>
                `,
                confirmButtonText: 'Oke, Mengerti',
                customClass: {
                    confirmButton: 'btn-confirm-ok'
                },
                buttonsStyling: false,
                didOpen: () => {
                    if (document.activeElement) {
                        document.activeElement.blur();
                    }
                }
            });
        <?php endif; ?>

        // ALERT ERROR JIKA ADA
        <?php if ($pesan_error): ?>
            Swal.fire({
                html: `
                    <style>
                        .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                        .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                        .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                        .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                        .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                        .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; outline: none !important; cursor: pointer; }
                        .btn-retry:focus { outline: none !important; box-shadow: none !important; }
                    </style>
                    <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                    <div class="alert-err-title">Gagal Mengubah Mode!</div>
                    <p class="err-text"><?= $pesan_error ?></p>
                `,
                confirmButtonText: 'Tutup',
                customClass: {
                    confirmButton: 'btn-retry'
                },
                buttonsStyling: false,
                didOpen: () => {
                    if (document.activeElement) {
                        document.activeElement.blur();
                    }
                }
            });
        <?php endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>