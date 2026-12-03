<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 1 tingkat ke folder includes)
require_once '../includes/config.php';

/** @var mysqli $conn */

// HITUNG STATISTIK REGISTRASI IDENTITAS SISWA (AMAN DARI PERBEDAAN NAMA KOLOM)
$stat_total_siswa = 0;
$stat_rfid        = 0;
$stat_qr          = 0;
$stat_face        = 0;

$q_siswa = @mysqli_query($conn, "SELECT * FROM siswa WHERE status IS NULL OR LOWER(TRIM(status)) != 'alumni'");
if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
    while ($sw = mysqli_fetch_assoc($q_siswa)) {
        $stat_total_siswa++;

        // Cek kolom RFID (rfid / uid_rfid / no_rfid / kartu_rfid)
        $val_rfid = $sw['rfid'] ?? ($sw['uid_rfid'] ?? ($sw['no_rfid'] ?? ($sw['kartu_rfid'] ?? '')));
        if (!empty(trim((string)$val_rfid))) {
            $stat_rfid++;
        }

        // Cek kolom QR (qr_code / kode_qr / qr)
        $val_qr = $sw['qr_code'] ?? ($sw['kode_qr'] ?? ($sw['qr'] ?? ''));
        if (!empty(trim((string)$val_qr))) {
            $stat_qr++;
        }

        // Cek kolom Face Recognition (face_descriptor / face_data / foto_wajah / face_id)
        $val_face = $sw['face_descriptor'] ?? ($sw['face_data'] ?? ($sw['foto_wajah'] ?? ($sw['face_id'] ?? '')));
        if (!empty(trim((string)$val_face))) {
            $stat_face++;
        }
    }
}

// PANGGIL TAMPILAN (Naik 1 tingkat ke folder includes)
include_once '../includes/header.php';
include_once '../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS, MDI ICON & FONTS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA LUXURY -->
<link rel="stylesheet" href="../assets/css/luxury-table.css">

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

    .card-hero-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    }

    .card-hero-red {
        background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%);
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

    /* METHOD HUB CARD STYLING */
    .method-card-lux {
        background: white;
        border-radius: 24px;
        padding: 34px 25px;
        text-align: center;
        text-decoration: none !important;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        height: 100%;
        min-height: 285px;
        position: relative;
        overflow: hidden;
        transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    .method-card-lux:hover {
        transform: translateY(-8px);
        box-shadow: 0 22px 45px rgba(59, 130, 246, 0.14);
        border-color: #CBD5E1;
    }

    .card-wm-bg {
        position: absolute;
        bottom: -18px;
        right: -14px;
        font-size: 110px;
        opacity: 0.04;
        color: #1B2559;
        pointer-events: none;
        transform: rotate(-10deg);
        transition: all 0.35s ease;
    }

    .method-card-lux:hover .card-wm-bg {
        transform: scale(1.1) rotate(0deg);
        opacity: 0.07;
    }

    .icon-box-hub {
        width: 72px;
        height: 72px;
        border-radius: 22px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 34px;
        margin-bottom: 18px;
        transition: all 0.3s ease;
    }

    .c-rfid {
        background: rgba(59, 130, 246, 0.1);
        color: #3B82F6;
    }

    .method-card-lux:hover .c-rfid {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white;
        box-shadow: 0 10px 22px rgba(59, 130, 246, 0.32);
    }

    .c-qr {
        background: rgba(16, 185, 129, 0.1);
        color: #10B981;
    }

    .method-card-lux:hover .c-qr {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white;
        box-shadow: 0 10px 22px rgba(16, 185, 129, 0.32);
    }

    .c-face {
        background: rgba(239, 68, 68, 0.1);
        color: #EF4444;
    }

    .method-card-lux:hover .c-face {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white;
        box-shadow: 0 10px 22px rgba(239, 68, 68, 0.32);
    }

    .station-pill {
        padding: 3px 11px;
        border-radius: 50px;
        font-size: 9.5px;
        font-weight: 800;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        margin-bottom: 12px;
        display: inline-block;
    }

    .btn-enter-hub {
        border-radius: 50px;
        font-weight: 700;
        font-size: 12px;
        padding: 8px 22px;
        background: #F4F7FE;
        color: #1B2559;
        border: 1px solid #E0E5F2;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        position: relative;
        z-index: 2;
    }

    .method-card-lux:hover .btn-enter-hub {
        background: #1B2559;
        color: white;
        border-color: #1B2559;
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER PANEL -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-fingerprint"></i></span>
                Metode Registrasi Identitas
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Pilih metode stasiun pemindaian yang akan digunakan untuk pendaftaran identitas siswa
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK REGISTRASI IDENTITAS -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Siswa Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_total_siswa); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Database Peserta Didik</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> AKTIF</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="registration/scan_rfid.php" class="card-hero card-hero-blue">
                <i class="mdi mdi-access-point wm-icon"></i>
                <div class="hero-top-row">
                    <span>Terdaftar RFID</span>
                    <div class="hero-icon-circle"><i class="mdi mdi-access-point"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_rfid); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Proximity / RFID Tag</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-credit-card"></i> RFID</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="registration/scan_qr.php" class="card-hero card-hero-green">
                <i class="mdi mdi-qrcode-scan wm-icon"></i>
                <div class="hero-top-row">
                    <span>Terdaftar QR Code</span>
                    <div class="hero-icon-circle"><i class="mdi mdi-qrcode-scan"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_qr); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Kartu / Smartphone QR</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-qrcode"></i> QR CODE</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="registration/scan_face.php" class="card-hero card-hero-red">
                <i class="mdi mdi-face-recognition wm-icon"></i>
                <div class="hero-top-row">
                    <span>Face Vision AI</span>
                    <div class="hero-icon-circle"><i class="mdi mdi-face-recognition"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_face); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Biometric Face Data</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-camera"></i> BIOMETRIC</span>
                </div>
            </a>
        </div>
    </div>

    <!-- CARDS METODE REGISTRASI -->
    <div class="row justify-content-center">
        <!-- RFID TAP -->
        <div class="col-lg-4 col-md-6 mb-4">
            <a href="registration/scan_rfid.php" class="method-card-lux reveal">
                <i class="mdi mdi-access-point card-wm-bg"></i>
                <div class="d-flex flex-column align-items-center">
                    <span class="station-pill" style="background: #EFF6FF; color: #1D4ED8;">STATION 01 • CARD READER</span>
                    <div class="icon-box-hub c-rfid">
                        <i class="mdi mdi-access-point"></i>
                    </div>
                    <h5 class="font-weight-bold mb-2" style="color: #1B2559; font-size: 16px;">RFID TAP</h5>
                    <p class="text-muted small mb-0" style="font-size: 11.5px; line-height: 1.55;">
                        Registrasi cepat menggunakan kartu Proximity / RFID Tag pada mesin pembaca kartu
                    </p>
                </div>
                <div class="mt-4">
                    <span class="btn-enter-hub">
                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-play"></i></span> Open Station
                    </span>
                </div>
            </a>
        </div>

        <!-- QR SCANNER -->
        <div class="col-lg-4 col-md-6 mb-4">
            <a href="registration/scan_qr.php" class="method-card-lux reveal">
                <i class="mdi mdi-qrcode-scan card-wm-bg"></i>
                <div class="d-flex flex-column align-items-center">
                    <span class="station-pill" style="background: #ECFDF5; color: #059669;">STATION 02 • OPTICAL QR</span>
                    <div class="icon-box-hub c-qr">
                        <i class="mdi mdi-qrcode-scan"></i>
                    </div>
                    <h5 class="font-weight-bold mb-2" style="color: #1B2559; font-size: 16px;">QR SCANNER</h5>
                    <p class="text-muted small mb-0" style="font-size: 11.5px; line-height: 1.55;">
                        Registrasi menggunakan pemindaian kode QR dari Smartphone maupun kartu pelajar cetak
                    </p>
                </div>
                <div class="mt-4">
                    <span class="btn-enter-hub">
                        <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-play"></i></span> Open Station
                    </span>
                </div>
            </a>
        </div>

        <!-- FACE VISION -->
        <div class="col-lg-4 col-md-6 mb-4">
            <a href="registration/scan_face.php" class="method-card-lux reveal">
                <i class="mdi mdi-face-recognition card-wm-bg"></i>
                <div class="d-flex flex-column align-items-center">
                    <span class="station-pill" style="background: #FEF2F2; color: #DC2626;">STATION 03 • AI BIOMETRIC</span>
                    <div class="icon-box-hub c-face">
                        <i class="mdi mdi-face-recognition"></i>
                    </div>
                    <h5 class="font-weight-bold mb-2" style="color: #1B2559; font-size: 16px;">FACE VISION</h5>
                    <p class="text-muted small mb-0" style="font-size: 11.5px; line-height: 1.55;">
                        Registrasi biometrik wajah otomatis berbasis AI Vision tanpa kontak fisik
                    </p>
                </div>
                <div class="mt-4">
                    <span class="btn-enter-hub">
                        <span class="icon-badge icon-badge-sm badge-grad-red mr-2"><i class="fi fi-rr-play"></i></span> Open Station
                    </span>
                </div>
            </a>
        </div>
    </div>
</div>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 110);
        });
    });
</script>

<?php include '../includes/footer.php'; ?>