<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- STATISTIK RINGKASAN UNTUK 4 HERO CARD & BADGE KARTU ---
$q_aktif = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE status = 'Aktif' OR status = 'aktif' OR status IS NULL");
$total_siswa_aktif = $q_aktif ? (int)(mysqli_fetch_assoc($q_aktif)['total'] ?? 0) : 0;

$q_alumni = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE LOWER(TRIM(status)) = 'alumni'");
$total_alumni = $q_alumni ? (int)(mysqli_fetch_assoc($q_alumni)['total'] ?? 0) : 0;

$q_kelas = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kelas");
$total_kelas = $q_kelas ? (int)(mysqli_fetch_assoc($q_kelas)['total'] ?? 0) : 0;

$q_mapel = mysqli_query($conn, "SELECT COUNT(*) AS total FROM mapel");
$total_mapel = $q_mapel ? (int)(mysqli_fetch_assoc($q_mapel)['total'] ?? 0) : 0;

// PANGGIL TAMPILAN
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

    /* BAR PILL TAHUN AJARAN */
    .summary-academic-pill {
        background: #FFFFFF;
        border-radius: 50px;
        padding: 7px 16px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #E0E5F2;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        height: 36px;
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

    /* CARD MEWAH FULL COLOR DENGAN WATERMARK */
    .card-full-color {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        height: 225px;
        border-radius: 24px;
        padding: 25px;
        color: #fff !important;
        text-decoration: none !important;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 10px 25px var(--glow, rgba(59, 130, 246, 0.22));
        margin-bottom: 24px;
        border: none;
    }

    .card-full-color:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 35px var(--glow, rgba(59, 130, 246, 0.32));
        filter: brightness(1.04);
    }

    .icon-bg-wm {
        position: absolute;
        right: -15px;
        bottom: -15px;
        font-size: 110px;
        color: #ffffff;
        opacity: 0.13;
        z-index: 1;
        pointer-events: none;
        transition: transform 0.4s ease;
    }

    .card-full-color:hover .icon-bg-wm {
        transform: scale(1.08) rotate(-4deg);
    }

    .text-wm-card {
        position: absolute;
        left: -10px;
        bottom: -10px;
        font-size: 50px;
        font-weight: 900;
        color: #ffffff;
        opacity: 0.12;
        font-style: italic;
        z-index: 1;
        user-select: none;
        pointer-events: none;
        letter-spacing: -2px;
    }

    .card-top-pill {
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #FFFFFF;
        padding: 4px 12px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 10.5px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .glass-footer {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        border-radius: 50px;
        padding: 8px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 800;
        font-size: 11px;
        letter-spacing: 0.5px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: background 0.3s ease;
    }

    .card-full-color:hover .glass-footer {
        background: rgba(255, 255, 255, 0.35);
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER WITH BADGE ICON -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-graduation-cap"></i></span>
                Pusat Data & Layanan Akademik
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kelola modul tingkat siswa, kenaikan kelas, kelulusan, alumni, ruangan, dan kurikulum
            </p>
        </div>

        <div>
            <div class="summary-academic-pill">
                <span class="font-weight-bold text-dark">
                    <i class="fi fi-rr-school mr-1" style="color: #3B82F6;"></i> Tahun Akademik <?= date('Y') . '/' . (date('Y') + 1); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- 4 CARDS HERO RINGKASAN AKADEMIK -->
    <div class="row mb-4">
        <!-- 1. SISWA AKTIF -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="kenaikan_kelas.php" class="card-hero card-hero-blue">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Siswa Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_siswa_aktif); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Peserta Didik Terdaftar</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-user-check"></i> AKTIF</span>
                </div>
            </a>
        </div>

        <!-- 2. DATA ALUMNI -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="data_alumni.php" class="card-hero card-hero-amber">
                <i class="fi fi-rr-graduation-cap wm-icon"></i>
                <div class="hero-top-row">
                    <span>Arsip Alumni</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-graduation-cap"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_alumni); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Lulusan Tercatat Sistem</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-diploma"></i> LULUSAN</span>
                </div>
            </a>
        </div>

        <!-- 3. ROMBONGAN BELAJAR & RUANGAN -->
        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="data_ruangan.php" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-building wm-icon"></i>
                <div class="hero-top-row">
                    <span>Rombel & Ruangan</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_kelas); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Unit Ruang Belajar Aktif</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-door-open"></i> RUANGAN</span>
                </div>
            </a>
        </div>

        <!-- 4. KURIKULUM & MATA PELAJARAN -->
        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="data_kurikulum.php" class="card-hero card-hero-green">
                <i class="fi fi-rr-book-open-cover wm-icon"></i>
                <div class="hero-top-row">
                    <span>Mata Pelajaran</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-book-open-cover"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_mapel); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Struktur Kurikulum Sekolah</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> KURIKULUM</span>
                </div>
            </a>
        </div>
    </div>

    <!-- PEMBATAS SECTION JUDUL MODUL LAYANAN -->
    <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-apps"></i></span>
            <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Modul Layanan & Manajemen Akademik</h6>
        </div>
        <span class="text-muted font-weight-bold" style="font-size: 11px;">
            Pilih kartu modul untuk mengelola data akademik
        </span>
    </div>

    <!-- MODUL MENU ACADEMIC CARDS (BEBAS WARNA UNGU) -->
    <div class="row">
        <!-- 1. Kenaikan Kelas (Biru Royal) -->
        <div class="col-lg-4 col-md-6">
            <a href="kenaikan_kelas.php" class="card-full-color reveal" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); --glow: rgba(59, 130, 246, 0.28);">
                <div class="text-wm-card">PROMOSI</div>
                <i class="fi fi-rr-stats icon-bg-wm"></i>

                <div style="z-index: 2; position: relative;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="icon-badge" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px; background: rgba(255,255,255,0.25); color: white;">
                            <i class="fi fi-rr-arrow-trend-up"></i>
                        </span>
                        <span class="card-top-pill">
                            <i class="fi fi-rr-users"></i> <?= number_format($total_siswa_aktif); ?> SISWA
                        </span>
                    </div>
                    <h3 style="font-weight: 800; font-size: 20px; margin-top: 4px; margin-bottom: 4px; color: white;">Kenaikan Kelas</h3>
                    <p style="font-size: 12px; opacity: 0.9; margin: 0; color: white;">Kelola perpindahan & promosi tingkat siswa</p>
                </div>

                <div class="glass-footer" style="z-index: 2; position: relative;">
                    <span>PROSES KENAIKAN</span>
                    <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                </div>
            </a>
        </div>

        <!-- 2. Manajemen Kelulusan (Cyan) -->
        <div class="col-lg-4 col-md-6">
            <a href="kelulusan.php" class="card-full-color reveal" style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); --glow: rgba(6, 182, 212, 0.28);">
                <div class="text-wm-card">LULUS</div>
                <i class="fi fi-rr-graduation-cap icon-bg-wm"></i>

                <div style="z-index: 2; position: relative;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="icon-badge" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px; background: rgba(255,255,255,0.25); color: white;">
                            <i class="fi fi-rr-diploma"></i>
                        </span>
                        <span class="card-top-pill">
                            <i class="fi fi-rr-badge-check"></i> TINGKAT AKHIR
                        </span>
                    </div>
                    <h3 style="font-weight: 800; font-size: 20px; margin-top: 4px; margin-bottom: 4px; color: white;">Manajemen Kelulusan</h3>
                    <p style="font-size: 12px; opacity: 0.9; margin: 0; color: white;">Proses kelulusan siswa tingkat akhir</p>
                </div>

                <div class="glass-footer" style="z-index: 2; position: relative;">
                    <span>PROSES KELULUSAN</span>
                    <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                </div>
            </a>
        </div>

        <!-- 3. Data Alumni (Oranye) -->
        <div class="col-lg-4 col-md-6">
            <a href="data_alumni.php" class="card-full-color reveal" style="background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%); --glow: rgba(255, 145, 0, 0.28);">
                <div class="text-wm-card">ALUMNI</div>
                <i class="fi fi-rr-users icon-bg-wm"></i>

                <div style="z-index: 2; position: relative;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="icon-badge" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px; background: rgba(255,255,255,0.25); color: white;">
                            <i class="fi fi-rr-users"></i>
                        </span>
                        <span class="card-top-pill">
                            <i class="fi fi-rr-graduation-cap"></i> <?= number_format($total_alumni); ?> ALUMNI
                        </span>
                    </div>
                    <h3 style="font-weight: 800; font-size: 20px; margin-top: 4px; margin-bottom: 4px; color: white;">Data Alumni</h3>
                    <p style="font-size: 12px; opacity: 0.9; margin: 0; color: white;">Arsip database siswa & perikatan alumni</p>
                </div>

                <div class="glass-footer" style="z-index: 2; position: relative;">
                    <span>LIHAT ARSIP</span>
                    <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                </div>
            </a>
        </div>

        <!-- 4. Data Ruangan (Sky Blue) -->
        <div class="col-lg-4 col-md-6">
            <a href="data_ruangan.php" class="card-full-color reveal" style="background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%); --glow: rgba(2, 132, 199, 0.28);">
                <div class="text-wm-card">RUANGAN</div>
                <i class="fi fi-rr-building icon-bg-wm"></i>

                <div style="z-index: 2; position: relative;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="icon-badge" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px; background: rgba(255,255,255,0.25); color: white;">
                            <i class="fi fi-rr-door-open"></i>
                        </span>
                        <span class="card-top-pill">
                            <i class="fi fi-rr-building"></i> <?= number_format($total_kelas); ?> ROMBEL
                        </span>
                    </div>
                    <h3 style="font-weight: 800; font-size: 20px; margin-top: 4px; margin-bottom: 4px; color: white;">Data Ruangan</h3>
                    <p style="font-size: 12px; opacity: 0.9; margin: 0; color: white;">Manajemen daftar kelas & gedung laboratorium</p>
                </div>

                <div class="glass-footer" style="z-index: 2; position: relative;">
                    <span>KELOLA RUANGAN</span>
                    <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                </div>
            </a>
        </div>

        <!-- 5. Data Kurikulum (Hijau Emerald) -->
        <div class="col-lg-4 col-md-6">
            <a href="data_kurikulum.php" class="card-full-color reveal" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); --glow: rgba(16, 185, 129, 0.28);">
                <div class="text-wm-card">KURIKULUM</div>
                <i class="fi fi-rr-book-alt icon-bg-wm"></i>

                <div style="z-index: 2; position: relative;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="icon-badge" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px; background: rgba(255,255,255,0.25); color: white;">
                            <i class="fi fi-rr-document"></i>
                        </span>
                        <span class="card-top-pill">
                            <i class="fi fi-rr-book-open-cover"></i> <?= number_format($total_mapel); ?> MAPEL
                        </span>
                    </div>
                    <h3 style="font-weight: 800; font-size: 20px; margin-top: 4px; margin-bottom: 4px; color: white;">Data Kurikulum</h3>
                    <p style="font-size: 12px; opacity: 0.9; margin: 0; color: white;">Pengaturan skema & standar kurikulum sekolah</p>
                </div>

                <div class="glass-footer" style="z-index: 2; position: relative;">
                    <span>KELOLA KURIKULUM</span>
                    <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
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
            }, i * 100);
        });
    });
</script>

<?php include_once '../../includes/footer.php'; ?>