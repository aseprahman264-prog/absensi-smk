<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI SAMA DENGAN STRUKTUR DATA SISWA
require_once '../includes/config.php';

/** @var mysqli $conn */

// Proteksi Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Ambil status maintenance saat ini dari database
$query = mysqli_query($conn, "SELECT value FROM settings WHERE nama_setting = 'maintenance_mode'");
$status_data = mysqli_fetch_assoc($query);
$status = isset($status_data['value']) ? $status_data['value'] : 'off';

// 2. PANGGIL TAMPILAN
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONTS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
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

    /* SYSTEM ICON BADGES PERSIS MAPEL & JADWAL */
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

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    /* ANIMASI STAGGERED CARD HERO PERSIS MAPEL.PHP */
    .hero-card-anim-1 {
        animation: slideUpFade 0.5s ease 0.1s both;
    }

    .hero-card-anim-2 {
        animation: slideUpFade 0.5s ease 0.2s both;
    }

    .hero-card-anim-3 {
        animation: slideUpFade 0.5s ease 0.3s both;
    }

    /* STYLE CARD HERO PERSIS HALAMAN MAPEL.PHP */
    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 20px;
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

    .card-hero-red {
        background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%);
    }

    /* WATERMARK ICON FLATICON */
    .wm-icon {
        position: absolute;
        bottom: -12px;
        right: -12px;
        font-size: 85px;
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
        font-size: 24px;
        font-weight: 700;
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

    .badge-luxury-trans {
        padding: 3px 9px;
        border-radius: 14px;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF !important;
        border: none;
    }

    /* STYLING CARD MAINTENANCE CONTAINER */
    .maintenance-card-wrapper {
        max-width: 580px;
        margin: 10px auto 0;
    }

    .card-maintenance-luxury {
        background: #ffffff;
        border-radius: 24px;
        padding: 40px 30px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.12);
        border: 1px solid #E0E5F2;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    /* BIG GLOWING ICON CONTAINER */
    .big-icon-container {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        font-size: 46px;
        transition: all 0.4s ease;
    }

    .big-icon-container.mode-on {
        background: #FEF2F2;
        color: #EF4444;
        border: 2.5px solid #EF4444;
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.2);
    }

    .big-icon-container.mode-off {
        background: #ECFDF5;
        color: #10B981;
        border: 2.5px solid #10B981;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.2);
    }

    /* CONTROL PANEL BOX */
    .control-switch-panel {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 18px;
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 20px;
    }

    /* DYNAMIC ALERT BOX */
    .luxury-alert-box {
        border-radius: 16px;
        padding: 14px 18px;
        font-size: 12px;
        text-align: left;
        margin-top: 20px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        line-height: 1.5;
        font-weight: 500;
    }

    .luxury-alert-box.mode-on {
        background: #FEF2F2;
        border: 1px solid #FCA5A5;
        color: #991B1B;
    }

    .luxury-alert-box.mode-off {
        background: #F0FDF4;
        border: 1px solid #BBF7D0;
        color: #166534;
    }

    /* TOGGLE SWITCH CUSTOM */
    .switch-luxury {
        position: relative;
        display: inline-block;
        width: 52px;
        height: 28px;
    }

    .switch-luxury input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider-luxury {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background-color: #10B981;
        transition: .3s;
        border-radius: 50px;
    }

    .slider-luxury:before {
        position: absolute;
        content: "";
        height: 22px;
        width: 22px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .3s;
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
    }

    .switch-luxury input:checked+.slider-luxury {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
    }

    .switch-luxury input:checked+.slider-luxury:before {
        transform: translateX(24px);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER BAR WITH SUBTEXT -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-settings-sliders"></i></span>
                System Maintenance Mode
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kendalikan hak akses seluruh pengguna sistem selama masa pemeliharaan aplikasi
            </p>
        </div>
    </div>

    <!-- CARDS HERO (STYLE PERSIS HALAMAN MAPEL.PHP) -->
    <div class="row mb-4">
        <!-- STATUS MAINTENANCE -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-1">
            <a href="#" class="card-hero <?= $status == 'on' ? 'card-hero-red' : 'card-hero-green' ?>" id="heroCardStatus">
                <i class="fi <?= $status == 'on' ? 'fi-rr-shield-exclamation' : 'fi-rr-shield-check' ?> wm-icon" id="heroWmStatus"></i>
                <div class="hero-top-row">
                    <span>Status Maintenance</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-shield-check"></i></div>
                </div>
                <div class="hero-val" id="statStatusText"><?= strtoupper($status) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub" id="statStatusSub"><?= $status == 'on' ? 'Mode Akses Terkunci' : 'Sistem Berjalan Normal' ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> SYSTEM</span>
                </div>
            </a>
        </div>

        <!-- HAK AKSES ADMIN -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-purple">
                <i class="fi fi-rr-user-lock wm-icon"></i>
                <div class="hero-top-row">
                    <span>Hak Akses Admin</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-lock"></i></div>
                </div>
                <div class="hero-val">FULL ACCESS</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Admin Bebas Akses</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check"></i> BYPASS</span>
                </div>
            </a>
        </div>

        <!-- AKSES SISWA & GURU -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero <?= $status == 'on' ? 'card-hero-red' : 'card-hero-green' ?>" id="heroCardUser">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Akses Siswa & Guru</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val" id="statUserAccess"><?= $status == 'on' ? 'RESTRICTED' : 'NORMAL' ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub" id="statUserSub"><?= $status == 'on' ? 'Hanya Halaman Maintenance' : 'Login & Fitur Aktif' ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-ruler-combined"></i> USERS</span>
                </div>
            </a>
        </div>
    </div>

    <!-- MAIN CENTER CARD CONTAINER -->
    <div class="maintenance-card-wrapper">
        <div class="card-maintenance-luxury">

            <!-- BIG DYNAMIC GLOW ICON -->
            <div id="bigIconBox" class="big-icon-container <?= $status == 'on' ? 'mode-on' : 'mode-off' ?>">
                <i id="bigIconFi" class="fi <?= $status == 'on' ? 'fi-rr-shield-exclamation' : 'fi-rr-shield-check' ?>"></i>
            </div>

            <h5 class="font-weight-bold" style="color: #1B2559; font-size: 18px;">Mode Pemeliharaan Sistem</h5>
            <p class="text-muted small px-3 mb-4" style="font-size: 12px; line-height: 1.6;">
                Jika diaktifkan, sesi login Guru dan Siswa akan dibatasi. Pengguna selain Admin hanya akan melihat halaman pemberitahuan <b>"Sedang Maintenance"</b>.
            </p>

            <!-- CONTROL SWITCH PANEL -->
            <div class="control-switch-panel">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <span id="badgeIconStatus" class="icon-badge icon-badge-sm <?= $status == 'on' ? 'badge-grad-red' : 'badge-grad-green' ?>">
                        <i id="iconStatusFi" class="fi <?= $status == 'on' ? 'fi-rr-cross-circle' : 'fi-rr-check-circle' ?>"></i>
                    </span>
                    <span id="statusLabelText" class="font-weight-bold" style="font-size: 13px; color: <?= $status == 'on' ? '#EF4444' : '#10B981' ?>;">
                        STATUS: <?= strtoupper($status) ?>
                    </span>
                </div>

                <label class="switch-luxury mb-0">
                    <input type="checkbox" id="mtToggle" <?= $status == 'on' ? 'checked' : '' ?> onchange="updateMaintenance(this)">
                    <span class="slider-luxury"></span>
                </label>
            </div>

            <!-- DYNAMIC ALERT MESSAGE BOX -->
            <div id="alertBox" class="luxury-alert-box <?= $status == 'on' ? 'mode-on' : 'mode-off' ?>">
                <span id="alertIconBadge" class="icon-badge icon-badge-sm <?= $status == 'on' ? 'badge-grad-red' : 'badge-grad-green' ?>" style="width: 20px; height: 20px; font-size: 10px;">
                    <i id="alertIconFi" class="fi <?= $status == 'on' ? 'fi-rr-lock' : 'fi-rr-check' ?>"></i>
                </span>
                <div id="alertText">
                    <?php if ($status == 'on'): ?>
                        <span><b>Sistem Terkunci:</b> Saat ini pengguna biasa hanya bisa melihat halaman pemberitahuan "Sedang Maintenance".</span>
                    <?php else: ?>
                        <span><b>Sistem Aktif Normal:</b> Seluruh pengguna (Guru & Siswa) dapat login dan menggunakan aplikasi seperti biasa.</span>
                    <?php endif; ?>
                </div>
            </div>

        </div>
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

    // INJEKSI STYLE AGAR SWEETALERT CLEAN TANPA OUTLINE HITAM
    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    // SPINNER LOADING ANIMASI DUAL RING PERSIS MAPEL & JADWAL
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
                    <i class="fi fi-rr-settings-sliders ring-icon"></i>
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

    function updateMaintenance(el) {
        let isChecked = el.checked;
        let mode = isChecked ? 'on' : 'off';
        let textTitle = isChecked ? 'Aktifkan Mode Maintenance?' : 'Matikan Mode Maintenance?';
        let textMsg = isChecked ? 'Akses seluruh Guru dan Siswa akan dibatasi dari sistem!' : 'Akses pengguna akan dikembalikan secara normal.';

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
                        width: 62px; height: 62px; background: ${isChecked ? '#FEF2F2' : '#ECFDF5'};
                        border: 2.5px solid ${isChecked ? '#EF4444' : '#10B981'}; border-radius: 50%;
                        display: flex; align-items: center; justify-content: center;
                        margin: 2px auto 14px;
                        box-shadow: 0 8px 20px ${isChecked ? 'rgba(239, 68, 68, 0.18)' : 'rgba(16, 185, 129, 0.18)'};
                    }
                    .confirm-icon-box i { font-size: 30px; color: ${isChecked ? '#EF4444' : '#10B981'} !important; line-height: 1; }
                    .confirm-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .confirm-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                    .btn-action-confirm {
                        background: ${isChecked ? 'linear-gradient(135deg, #EF4444, #DC2626)' : 'linear-gradient(135deg, #10B981, #059669)'} !important;
                        color: #FFFFFF !important; border-radius: 12px !important;
                        padding: 10.5px 22px !important; font-weight: 600 !important;
                        font-size: 13px !important; border: none !important;
                        box-shadow: 0 6px 18px ${isChecked ? 'rgba(239, 68, 68, 0.35)' : 'rgba(16, 185, 129, 0.35)'} !important;
                        cursor: pointer !important; outline: none !important;
                    }
                    .btn-action-cancel {
                        background: #F1F5F9 !important; color: #64748B !important;
                        border-radius: 12px !important; padding: 10.5px 22px !important;
                        font-weight: 600 !important; font-size: 13px !important;
                        border: none !important; cursor: pointer !important; outline: none !important;
                    }
                </style>
                <div class="confirm-icon-box">
                    <i class="fi ${isChecked ? 'fi-rr-shield-exclamation' : 'fi-rr-shield-check'}"></i>
                </div>
                <div class="confirm-title">${textTitle}</div>
                <p class="confirm-text">${textMsg}</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Eksekusi',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-action-confirm',
                cancelButton: 'btn-action-cancel'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('proses_maintenance.php?mode=' + mode)
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showActionSpinner("Memproses Data", "Menyinkronkan ke database...", function() {
                                applyUIState(mode);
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
                                            .succ-text b { color: #1E293B !important; font-weight: 700 !important; }
                                            .btn-confirm-ok { width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important; cursor: pointer !important; outline: none !important; }
                                        </style>
                                        <div class="green-check-perfect"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
                                        <div class="alert-green-title">Aksi Berhasil!</div>
                                        <p class="succ-text">Status maintenance sistem berhasil diubah menjadi <b>${mode.toUpperCase()}</b>.</p>
                                    `,
                                    confirmButtonText: 'Oke, Mengerti',
                                    customClass: {
                                        confirmButton: 'btn-confirm-ok'
                                    },
                                    buttonsStyling: false
                                });
                            });
                        } else {
                            showActionSpinner("Memvalidasi Aksi", "Mengecek kendala sistem...", function() {
                                Swal.fire({
                                    html: `
                                        <style>
                                            .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                                            .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                                            .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                                            .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                            .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                                            .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; }
                                        </style>
                                        <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                                        <div class="alert-err-title">Terjadi Kesalahan!</div>
                                        <p class="err-text">Gagal memperbarui status maintenance di database.</p>
                                    `,
                                    confirmButtonText: 'Tutup',
                                    customClass: {
                                        confirmButton: 'btn-retry'
                                    },
                                    buttonsStyling: false
                                });
                                el.checked = !isChecked;
                            });
                        }
                    })
                    .catch(() => {
                        showActionSpinner("Memvalidasi Aksi", "Mengecek kendala sistem...", function() {
                            Swal.fire({
                                html: `
                                    <style>
                                        .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                                        .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                                        .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                                        .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                        .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                                        .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; }
                                    </style>
                                    <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                                    <div class="alert-err-title">Koneksi Terputus!</div>
                                    <p class="err-text">Gagal terhubung ke server database.</p>
                                `,
                                confirmButtonText: 'Tutup',
                                customClass: {
                                    confirmButton: 'btn-retry'
                                },
                                buttonsStyling: false
                            });
                            el.checked = !isChecked;
                        });
                    });
            } else {
                el.checked = !isChecked;
            }
        });
    }

    function applyUIState(mode) {
        const bigIconBox = $('#bigIconBox');
        const bigIconFi = $('#bigIconFi');
        const badgeIconStatus = $('#badgeIconStatus');
        const iconStatusFi = $('#iconStatusFi');
        const statusLabelText = $('#statusLabelText');
        const alertBox = $('#alertBox');
        const alertIconBadge = $('#alertIconBadge');
        const alertIconFi = $('#alertIconFi');
        const alertText = $('#alertText');
        const statStatusText = $('#statStatusText');
        const statUserAccess = $('#statUserAccess');
        const heroCardStatus = $('#heroCardStatus');
        const heroCardUser = $('#heroCardUser');
        const heroWmStatus = $('#heroWmStatus');

        if (mode === 'on') {
            bigIconBox.removeClass('mode-off').addClass('mode-on');
            bigIconFi.removeClass('fi-rr-shield-check').addClass('fi-rr-shield-exclamation');
            badgeIconStatus.removeClass('badge-grad-green').addClass('badge-grad-red');
            iconStatusFi.removeClass('fi-rr-check-circle').addClass('fi-rr-cross-circle');
            statusLabelText.css('color', '#EF4444').text('STATUS: ON');

            heroCardStatus.removeClass('card-hero-green').addClass('card-hero-red');
            heroCardUser.removeClass('card-hero-green').addClass('card-hero-red');
            heroWmStatus.removeClass('fi-rr-shield-check').addClass('fi-rr-shield-exclamation');

            alertBox.removeClass('mode-off').addClass('mode-on');
            alertIconBadge.removeClass('badge-grad-green').addClass('badge-grad-red');
            alertIconFi.removeClass('fi-rr-check').addClass('fi-rr-lock');
            alertText.html('<span><b>Sistem Terkunci:</b> Saat ini pengguna biasa hanya bisa melihat halaman pemberitahuan "Sedang Maintenance".</span>');

            statStatusText.text('ON');
            $('#statStatusSub').text('Mode Akses Terkunci');
            statUserAccess.text('RESTRICTED');
            $('#statUserSub').text('Hanya Halaman Maintenance');
        } else {
            bigIconBox.removeClass('mode-on').addClass('mode-off');
            bigIconFi.removeClass('fi-rr-shield-exclamation').addClass('fi-rr-shield-check');
            badgeIconStatus.removeClass('badge-grad-red').addClass('badge-grad-green');
            iconStatusFi.removeClass('fi-rr-cross-circle').addClass('fi-rr-check-circle');
            statusLabelText.css('color', '#10B981').text('STATUS: OFF');

            heroCardStatus.removeClass('card-hero-red').addClass('card-hero-green');
            heroCardUser.removeClass('card-hero-red').addClass('card-hero-green');
            heroWmStatus.removeClass('fi-rr-shield-exclamation').addClass('fi-rr-shield-check');

            alertBox.removeClass('mode-on').addClass('mode-off');
            alertIconBadge.removeClass('badge-grad-red').addClass('badge-grad-green');
            alertIconFi.removeClass('fi-rr-lock').addClass('fi-rr-check');
            alertText.html('<span><b>Sistem Aktif Normal:</b> Seluruh pengguna (Guru & Siswa) dapat login dan menggunakan aplikasi seperti biasa.</span>');

            statStatusText.text('OFF');
            $('#statStatusSub').text('Sistem Berjalan Normal');
            statUserAccess.text('NORMAL');
            $('#statUserSub').text('Login & Fitur Aktif');
        }
    }
</script>

<?php include '../includes/footer.php'; ?>