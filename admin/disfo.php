<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU
require_once '../includes/config.php';

/** @var mysqli $conn */
$conn = isset($koneksi) ? $koneksi : $conn;

// AMBIL DATA STATISTIK & KONTEN
$slides_list = [];
$stat_total_slide = 0;
$stat_aktif_slide = 0;

$q = mysqli_query($conn, "SELECT * FROM info_utama ORDER BY id DESC");
if ($q && mysqli_num_rows($q) > 0) {
    while ($u = mysqli_fetch_assoc($q)) {
        $slides_list[] = $u;
        $stat_total_slide++;
        if (!empty($u['is_active'])) {
            $stat_aktif_slide++;
        }
    }
}

$widgets_list = [];
$stat_total_widget = 0;
$qs = mysqli_query($conn, "SELECT * FROM info_sidebar ORDER BY id DESC");
if ($qs && mysqli_num_rows($qs) > 0) {
    while ($s = mysqli_fetch_assoc($qs)) {
        $widgets_list[] = $s;
        $stat_total_widget++;
    }
}

$q_rn = mysqli_query($conn, "SELECT * FROM running_text LIMIT 1");
$rn   = $q_rn ? mysqli_fetch_assoc($q_rn) : null;
$rn_aktif = (isset($rn['status']) && strtolower(trim($rn['status'])) === 'aktif');

// PANGGIL TAMPILAN
include_once '../includes/header.php';
include_once '../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS, MDI & FONTS -->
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
        font-family: 'Plus Jakarta Sans', sans-serif;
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

    /* BUTTONS HEADER */
    .btn-luxury-primary {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF !important;
        border: none;
        border-radius: 50px;
        height: 36px;
        padding: 0 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        transition: all 0.2s ease;
        white-space: nowrap;
        cursor: pointer;
    }

    .btn-luxury-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        filter: brightness(1.05);
        color: #FFFFFF !important;
    }

    .btn-luxury-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: #FFFFFF !important;
        border: none;
        border-radius: 50px;
        height: 36px;
        padding: 0 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        transition: all 0.2s ease;
        white-space: nowrap;
        cursor: pointer;
    }

    .btn-luxury-blue:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.4);
        filter: brightness(1.05);
        color: #FFFFFF !important;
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

    .card-hero-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    }

    .card-hero-cyan {
        background: linear-gradient(135deg, #0284C7 0%, #06B6D4 100%);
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

    /* TAB MENU CLEAN */
    .nav-lux {
        background: #FFFFFF;
        padding: 6px;
        border-radius: 50px;
        box-shadow: 0 8px 24px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
        margin-bottom: 24px;
        display: inline-flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .nav-lux .nav-link {
        color: #64748B;
        font-weight: 700;
        font-size: 12px;
        border-radius: 50px;
        padding: 9px 20px;
        transition: all 0.25s ease;
        border: none !important;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .nav-lux .nav-link:hover {
        color: #1B2559;
        background: #F4F7FE;
    }

    .nav-lux .nav-link.active {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%) !important;
        color: #FFFFFF !important;
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.28);
    }

    /* LUXURY CARD */
    .elite-card {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .slide-card {
        background: #FFFFFF;
        border-radius: 22px;
        padding: 22px;
        box-shadow: 0 10px 28px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .slide-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 18px 36px rgba(59, 130, 246, 0.14);
        border-color: #CBD5E1;
    }

    /* INPUT & FORM */
    .form-control-minimal {
        background: #F4F7FE !important;
        border: 1px solid #E0E5F2 !important;
        border-radius: 12px !important;
        padding: 8px 16px !important;
        height: 46px !important;
        font-size: 13px;
        font-weight: 600;
        color: #1B2559;
        transition: all 0.3s ease;
        line-height: 1.5;
    }

    textarea.form-control-minimal {
        height: auto !important;
        padding-top: 12px !important;
        padding-bottom: 12px !important;
    }

    .form-control-minimal:focus {
        background: #ffffff !important;
        border-color: #3B82F6 !important;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }

    select.form-control-minimal {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
        padding-top: 6px !important;
        padding-bottom: 6px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23A3AED0' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 16px center;
        background-size: 14px;
    }

    .label-lux {
        font-size: 10.5px;
        font-weight: 800;
        color: #64748B;
        margin-bottom: 8px;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        display: flex;
        align-items: center;
    }

    /* TABLE MODERN UI */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
    }

    .table-modern thead th {
        border: none !important;
        color: #A3AED0 !important;
        font-size: 11px !important;
        letter-spacing: 0.5px;
        padding-bottom: 12px !important;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .table-modern tbody tr {
        background: #F9FAFD;
        transition: all 0.3s ease;
        border-radius: 14px;
    }

    .table-modern tbody tr:hover {
        transform: translateY(-2px);
        background: #FFFFFF;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
    }

    .table-modern td {
        border: none !important;
        padding: 13px 16px !important;
        color: #1B2559;
        vertical-align: middle;
    }

    .table-modern td:first-child {
        border-radius: 14px 0 0 14px;
    }

    .table-modern td:last-child {
        border-radius: 0 14px 14px 0;
    }

    .btn-action-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        border: none;
        transition: all 0.2s ease;
        text-decoration: none !important;
        flex-shrink: 0;
        cursor: pointer;
    }

    .btn-action-icon:hover {
        transform: translateY(-2px);
        filter: brightness(1.1);
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER DISPLAY STUDIO -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-screen"></i></span>
                Display Studio & Signage Sekolah
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kelola konten slideshow layar informasi, widget sidebar, dan pengumuman teks berjalan
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <a href="display.php" target="_blank" class="btn-luxury-blue">
                <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-play"></i></span> Preview Layar Display
            </a>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK DISPLAY -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#tab-utama" class="card-hero card-hero-blue">
                <i class="fi fi-rr-picture wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Slide Utama</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-picture"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_total_slide); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Konten Terdaftar</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> SLIDESHOW</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#tab-utama" class="card-hero card-hero-green">
                <i class="fi fi-rr-check-circle wm-icon"></i>
                <div class="hero-top-row">
                    <span>Slide Tayang</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-check-circle"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_aktif_slide); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tampil di Layar TV</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-eye"></i> ON AIR</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#tab-sidebar" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-layout-fluid wm-icon"></i>
                <div class="hero-top-row">
                    <span>Sidebar Widget</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-layout-fluid"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_total_widget); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Panel Informasi Samping</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-star"></i> PANEL</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#tab-running" class="card-hero card-hero-amber">
                <i class="fi fi-rr-megaphone wm-icon"></i>
                <div class="hero-top-row">
                    <span>Running Text</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-megaphone"></i></div>
                </div>
                <div class="hero-val"><?= $rn_aktif ? 'ON AIR' : 'OFF'; ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Teks Berjalan Bawah</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-bullhorn"></i> TICKER</span>
                </div>
            </a>
        </div>
    </div>

    <!-- TAB NAVIGASI -->
    <ul class="nav nav-pills nav-lux" id="luxTab">
        <li class="nav-item">
            <a class="nav-link active" data-toggle="pill" href="#tab-utama">
                <i class="fi fi-rr-picture"></i> Konten Utama
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-toggle="pill" href="#tab-sidebar">
                <i class="fi fi-rr-layout-fluid"></i> Sidebar Widget
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-toggle="pill" href="#tab-running">
                <i class="fi fi-rr-megaphone"></i> Running Text
            </a>
        </li>
    </ul>

    <div class="tab-content">

        <!-- TAB 1: KONTEN UTAMA -->
        <div class="tab-pane fade show active" id="tab-utama">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 10px;">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-picture"></i></span>
                    <h5 class="font-weight-bold m-0" style="color: #1B2559; font-size: 16px;">Daftar Slideshow Utama</h5>
                </div>
                <button type="button" class="btn-luxury-primary" data-toggle="modal" data-target="#modalAdd">
                    <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-plus"></i></span> Tambah Slide Baru
                </button>
            </div>

            <div class="row">
                <?php if (!empty($slides_list)): ?>
                    <?php foreach ($slides_list as $u):
                        $is_active = !empty($u['is_active']);
                        $tipe = strtolower(trim($u['tipe_media'] ?? 'teks'));
                        $media_icon = 'fi-rr-document';
                        $media_grad = 'badge-grad-blue';
                        if ($tipe === 'gambar') {
                            $media_icon = 'fi-rr-picture';
                            $media_grad = 'badge-grad-cyan';
                        } elseif ($tipe === 'video') {
                            $media_icon = 'fi-rr-play-alt';
                            $media_grad = 'badge-grad-orange';
                        }
                    ?>
                        <div class="col-lg-4 col-md-6 mb-4 reveal">
                            <div class="slide-card">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <span class="icon-badge <?= $media_grad ?>" style="width: 36px; height: 36px; font-size: 15px; border-radius: 11px;">
                                                <i class="fi <?= $media_icon ?>"></i>
                                            </span>
                                            <div>
                                                <span style="font-size: 10px; font-weight: 800; color: #94A3B8; text-transform: uppercase; display: block;">
                                                    <?= htmlspecialchars($u['tipe_media'] ?? 'Teks') ?> • <?= (int)($u['durasi'] ?? 15) ?> Detik
                                                </span>
                                            </div>
                                        </div>
                                        <span style="background: <?= $is_active ? 'linear-gradient(135deg, #10B981 0%, #059669 100%)' : '#F1F5F9' ?>; color: <?= $is_active ? '#FFFFFF' : '#64748B' ?>; padding: 4px 11px; border-radius: 50px; font-weight: 700; font-size: 10.5px; display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="fi <?= $is_active ? 'fi-rr-check-circle' : 'fi-rr-time-fast' ?>"></i> <?= $is_active ? 'AKTIF' : 'DRAFT' ?>
                                        </span>
                                    </div>

                                    <h6 class="font-weight-bold mb-2" style="color: #1B2559; font-size: 14.5px; line-height: 1.4;">
                                        <?= htmlspecialchars($u['judul']) ?>
                                    </h6>
                                    <p class="text-muted small mb-0" style="font-size: 12px; line-height: 1.5; height: 38px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                        <?= htmlspecialchars($u['isi'] ?? '-') ?>
                                    </p>
                                </div>

                                <div class="d-flex align-items-center mt-3 pt-3" style="border-top: 1.5px dashed #E2E8F0; gap: 8px;">
                                    <a href="proses_disfo.php?act=toggle_utama&id=<?= $u['id'] ?>"
                                        class="btn btn-sm flex-grow-1 font-weight-bold text-white d-flex align-items-center justify-content-center"
                                        style="background: <?= $is_active ? 'linear-gradient(135deg, #FF9100 0%, #FF6D00 100%)' : 'linear-gradient(135deg, #10B981 0%, #059669 100%)' ?>; border: none; border-radius: 50px; height: 32px; font-size: 11px; gap: 5px;">
                                        <i class="fi <?= $is_active ? 'fi-rr-pause' : 'fi-rr-play' ?>"></i>
                                        <?= $is_active ? 'Nonaktifkan' : 'Tayangkan' ?>
                                    </a>
                                    <button type="button"
                                        class="btn-action-icon badge-grad-red btn-hapus-display"
                                        data-href="proses_disfo.php?act=del_utama&id=<?= $u['id'] ?>"
                                        data-nama="<?= htmlspecialchars($u['judul']) ?>"
                                        title="Hapus Slide">
                                        <i class="fi fi-rr-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="elite-card text-center py-5 text-muted small">
                            <span class="icon-badge badge-grad-blue mb-2" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-picture"></i></span>
                            <div class="font-weight-bold mt-2">Belum ada slide konten utama yang ditambahkan.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB 2: SIDEBAR WIDGET -->
        <div class="tab-pane fade" id="tab-sidebar">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <div class="elite-card">
                        <div class="d-flex align-items-center mb-4 pb-2" style="border-bottom: 1.5px dashed #E2E8F0; gap: 8px;">
                            <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-plus"></i></span>
                            <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 13.5px;">Tambah Widget Sidebar</h6>
                        </div>

                        <form action="proses_disfo.php?act=add_sidebar" method="POST">
                            <div class="form-group mb-3">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-tag"></i></span> Label Judul <span class="text-danger ml-1">*</span>
                                </label>
                                <input type="text" name="label" class="form-control form-control-minimal" placeholder="Contoh: AGENDA HARI INI" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-edit"></i></span> Isi Informasi <span class="text-danger ml-1">*</span>
                                </label>
                                <input type="text" name="value" class="form-control form-control-minimal" placeholder="Contoh: Rapat Koordinasi Guru" required>
                            </div>
                            <div class="form-group mb-4">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-palette"></i></span> Warna Aksen Icon
                                </label>
                                <div class="d-flex align-items-center p-2" style="background: #F4F7FE; border-radius: 12px; border: 1px solid #E0E5F2; gap: 12px;">
                                    <input type="color" name="warna_bg" class="border-0 p-0" style="width: 38px; height: 34px; background: none; cursor: pointer; border-radius: 8px;" value="#3B82F6">
                                    <span class="text-muted small font-weight-bold" style="font-size: 11.5px;">Pilih warna kotak ikon widget</span>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success rounded-pill w-100 font-weight-bold d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); border: none; height: 42px; font-size: 13px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); gap: 8px;">
                                <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-disk"></i></span> Simpan Widget
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="elite-card">
                        <div class="d-flex align-items-center mb-3 pb-2" style="border-bottom: 1.5px dashed #E2E8F0; gap: 8px;">
                            <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-layout-fluid"></i></span>
                            <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 13.5px;">Daftar Widget Terpasang</h6>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-modern align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 70px;">Ikon</th>
                                        <th>Label Widget</th>
                                        <th>Isi / Konten</th>
                                        <th class="text-right" style="width: 80px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($widgets_list)): ?>
                                        <?php foreach ($widgets_list as $s): ?>
                                            <tr>
                                                <td>
                                                    <div style="width: 36px; height: 36px; border-radius: 10px; background: <?= htmlspecialchars($s['warna_bg'] ?? '#3B82F6') ?>; color: #FFFFFF; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                                        <i class="mdi <?= htmlspecialchars(!empty($s['icon']) ? $s['icon'] : 'mdi-star') ?>"></i>
                                                    </div>
                                                </td>
                                                <td class="font-weight-bold" style="color: #1B2559; font-size: 12.5px;"><?= htmlspecialchars($s['label']) ?></td>
                                                <td class="text-muted small font-weight-bold"><?= htmlspecialchars($s['value']) ?></td>
                                                <td class="text-right">
                                                    <button type="button"
                                                        class="btn-action-icon badge-grad-red btn-hapus-display"
                                                        data-href="proses_disfo.php?act=del_sidebar&id=<?= $s['id'] ?>"
                                                        data-nama="Widget <?= htmlspecialchars($s['label']) ?>"
                                                        title="Hapus Widget">
                                                        <i class="fi fi-rr-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted small">Belum ada widget sidebar yang ditambahkan.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: RUNNING TEXT -->
        <div class="tab-pane fade" id="tab-running">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="elite-card p-4 p-md-5 text-center">
                        <div class="icon-badge badge-grad-orange mx-auto mb-3" style="width: 60px; height: 60px; font-size: 26px; border-radius: 18px; box-shadow: 0 10px 22px rgba(255, 145, 0, 0.25);">
                            <i class="fi fi-rr-megaphone"></i>
                        </div>
                        <h5 class="font-weight-bold mb-1" style="color: #1B2559; font-size: 18px;">Pengaturan Running Text (Teks Berjalan)</h5>
                        <p class="text-muted small mb-4">Pesan pengumuman ini akan bergulir terus-menerus di bagian bawah layar informasi sekolah.</p>

                        <form action="proses_disfo.php?act=update_running" method="POST" class="mx-auto text-left" style="max-width: 600px;">
                            <div class="mb-3">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-edit"></i></span> Teks Pengumuman
                                </label>
                                <textarea name="pesan" class="form-control form-control-minimal" rows="3" placeholder="Ketik pesan teks berjalan di sini..."><?= htmlspecialchars(isset($rn['pesan']) ? $rn['pesan'] : ''); ?></textarea>
                            </div>

                            <div class="row align-items-end">
                                <div class="col-md-5 mb-3 mb-md-0">
                                    <label class="label-lux">
                                        <span class="icon-badge icon-badge-sm badge-grad-green mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-shield-check"></i></span> Status Tayang
                                    </label>
                                    <select name="status" class="form-control form-control-minimal">
                                        <option value="aktif" <?= (isset($rn['status']) && strtolower($rn['status']) == 'aktif') ? 'selected' : '' ?>>ON AIR (Aktif)</option>
                                        <option value="nonaktif" <?= (isset($rn['status']) && strtolower($rn['status']) == 'nonaktif') ? 'selected' : '' ?>>OFF (Non-Aktif)</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <button type="submit" class="btn btn-primary rounded-pill w-100 font-weight-bold d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 46px; font-size: 13px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); gap: 8px;">
                                        <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-paper-plane"></i></span> Publikasikan Running Text
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- MODAL TAMBAH SLIDE UTAMA -->
<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.15); overflow: hidden;">
            <div class="modal-header border-0 px-4 py-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);">
                <h6 class="modal-title text-white font-weight-bold d-flex align-items-center m-0" style="gap: 8px; font-size: 15px;">
                    <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-plus"></i></span>
                    Tambah Slide Konten Baru
                </h6>
                <button type="button" class="close text-white opacity-100" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="proses_disfo.php?act=add_utama" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-7">
                            <div class="mb-3">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-text"></i></span> Judul Slide <span class="text-danger ml-1">*</span>
                                </label>
                                <input type="text" name="judul" class="form-control form-control-minimal" placeholder="Contoh: Selamat Datang di Sekolah Kami" required>
                            </div>
                            <div class="mb-3 mb-md-0">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-document"></i></span> Deskripsi / Isi Pesan
                                </label>
                                <textarea name="isi" class="form-control form-control-minimal" rows="4" placeholder="Tuliskan detail informasi atau pengumuman..."></textarea>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="mb-3">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-picture"></i></span> Tipe Media
                                </label>
                                <select name="tipe_media" class="form-control form-control-minimal">
                                    <option value="teks">Teks Saja (Text Only)</option>
                                    <option value="gambar">Gambar (JPG / PNG)</option>
                                    <option value="video">Video (MP4)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-green mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-upload"></i></span> Upload File Media
                                </label>
                                <input type="file" name="file_media" class="form-control-file small p-2" style="background: #F4F7FE; border-radius: 12px; border: 1px dashed #CBD5E1; width: 100%;">
                            </div>
                            <div>
                                <label class="label-lux">
                                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-time-fast"></i></span> Durasi Tayang (Detik)
                                </label>
                                <input type="number" name="durasi" min="3" max="300" class="form-control form-control-minimal" value="15">
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 mt-4" style="border-top: 1.5px dashed #E2E8F0;">
                        <button type="submit" class="btn btn-success rounded-pill w-100 font-weight-bold d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); border: none; height: 42px; font-size: 13px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); gap: 8px;">
                            <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-disk"></i></span> Simpan & Kirim ke Display
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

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
                    <i class="fi fi-rr-screen ring-icon"></i>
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

    $(document).ready(function() {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 80);
        });

        // TAB HASH NAVIGATION
        $('#luxTab a').on('click', function(e) {
            e.preventDefault();
            $(this).tab('show');
        });
        let hash = window.location.hash;
        if (hash) {
            $('.nav-link[href="' + hash + '"]').tab('show');
        }
        $('.nav-link').on('click', function() {
            window.location.hash = $(this).attr('href');
        });

        // KONFIRMASI HAPUS SLIDE / WIDGET
        document.querySelectorAll('.btn-hapus-display').forEach(btn => {
            btn.addEventListener('click', function() {
                const href = this.getAttribute('data-href');
                const nama = this.getAttribute('data-nama') || 'konten ini';

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 340px !important; }
                            .delete-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18); }
                            .delete-icon-box i { font-size: 30px; color: #EF4444 !important; line-height: 1; }
                            .delete-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                            .delete-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                            .btn-delete-confirm { background: linear-gradient(135deg, #EF4444, #DC2626) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important; cursor: pointer !important; }
                            .btn-delete-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer !important; }
                        </style>
                        <div class="delete-icon-box"><i class="fi fi-rr-trash"></i></div>
                        <div class="delete-title">Hapus Konten Display?</div>
                        <p class="delete-text"><b style="color: #1E293B;">${nama}</b> akan dihapus permanen dari layar informasi.</p>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                    customClass: {
                        confirmButton: 'btn-delete-confirm',
                        cancelButton: 'btn-delete-cancel'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = href;
                    }
                });
            });
        });

        <?php
        $pesan_sukses = null;
        $pesan_error  = null;

        if (isset($_SESSION['sukses'])) {
            $pesan_sukses = $_SESSION['sukses'];
            unset($_SESSION['sukses']);
        } elseif (isset($_SESSION['error'])) {
            $pesan_error = $_SESSION['error'];
            unset($_SESSION['error']);
        } elseif (isset($_SESSION['swal_type'])) {
            if ($_SESSION['swal_type'] === 'success') {
                $pesan_sukses = $_SESSION['swal_msg'] ?? 'Konten display berhasil diperbarui.';
            } else {
                $pesan_error = $_SESSION['swal_msg'] ?? 'Terjadi kesalahan saat memproses konten display.';
            }
            unset($_SESSION['swal_type'], $_SESSION['swal_title'], $_SESSION['swal_msg']);
        }
        ?>

        // NOTIFIKASI SUKSES
        <?php if ($pesan_sukses): ?>
            showActionSpinner("Memperbarui Display", "Menyinkronkan konten ke layar...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 75,
                        spread: 65,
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
                            .succ-text b, .succ-text strong { color: #1E293B !important; font-weight: 700 !important; }
                            .btn-confirm-ok { width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important; cursor: pointer !important; }
                        </style>
                        <div class="green-check-perfect">
                            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </div>
                        <div class="alert-green-title">Berhasil Diterapkan!</div>
                        <p class="succ-text"><?= $pesan_sukses ?></p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-confirm-ok'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                });
            });
        <?php endif; ?>

        // NOTIFIKASI ERROR
        <?php if ($pesan_error): ?>
            showActionSpinner("Memvalidasi Aksi", "Mengecek kendala sistem...", function() {
                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                            .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                            .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                            .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                            .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                            .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                            .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3) !important; border: none !important; cursor: pointer; }
                        </style>
                        <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                        <div class="alert-err-title">Terjadi Kesalahan!</div>
                        <p class="err-text"><?= $pesan_error ?></p>
                    `,
                    confirmButtonText: 'Tutup',
                    customClass: {
                        confirmButton: 'btn-retry'
                    },
                    buttonsStyling: false
                });
            });
        <?php endif; ?>
    });
</script>

<?php include_once '../includes/footer.php'; ?>