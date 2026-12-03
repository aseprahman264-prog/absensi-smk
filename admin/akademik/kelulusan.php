<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 1. SANITASI PARAMETER INPUT
$id_kelas_pilih = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : null;

// 2. DATA TAHUN AJARAN
$query_setting = mysqli_query($conn, "SELECT tahun_ajaran FROM setting_sekolah LIMIT 1");
$setting       = $query_setting ? mysqli_fetch_assoc($query_setting) : null;
$th_ajaran     = isset($setting['tahun_ajaran']) ? $setting['tahun_ajaran'] : date('Y') . '/' . (date('Y') + 1);

// 3. QUERY KELAS XII (Hanya menghitung siswa yang BELUM alumni)
$query_kelas = mysqli_query($conn, "
    SELECT k.*, 
    (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas AND (s.status IS NULL OR LOWER(TRIM(s.status)) != 'alumni')) AS total_siswa 
    FROM kelas k 
    WHERE k.nama_kelas LIKE '%XII%' 
    ORDER BY k.nama_kelas ASC
");

$d_k               = null;
$jml_laki_kelas    = 0;
$jml_perempuan_kls = 0;
$jml_total_kelas   = 0;

if ($id_kelas_pilih) {
    $res_k = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_pilih'");
    $d_k   = $res_k ? mysqli_fetch_assoc($res_k) : null;

    // Hitung Demografi L / P / Total di Kelas XII Terpilih
    $q_demo = mysqli_query($conn, "SELECT 
                SUM(CASE WHEN UPPER(TRIM(jenis_kelamin)) IN ('L', 'LAKI-LAKI') THEN 1 ELSE 0 END) AS jml_l,
                SUM(CASE WHEN UPPER(TRIM(jenis_kelamin)) IN ('P', 'PEREMPUAN') THEN 1 ELSE 0 END) AS jml_p,
                COUNT(*) AS total_kls
              FROM siswa 
              WHERE id_kelas = '$id_kelas_pilih' 
                AND (status IS NULL OR LOWER(TRIM(status)) != 'alumni')");
    if ($q_demo && $d_demo = mysqli_fetch_assoc($q_demo)) {
        $jml_laki_kelas    = (int)($d_demo['jml_l'] ?? 0);
        $jml_perempuan_kls = (int)($d_demo['jml_p'] ?? 0);
        $jml_total_kelas   = (int)($d_demo['total_kls'] ?? 0);
    }
}

// --- LOGIKA HITUNG STATISTIK CALON ALUMNI KELAS XII ---
$q_total_xii = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM siswa s 
    JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE k.nama_kelas LIKE '%XII%' AND (s.status IS NULL OR LOWER(TRIM(s.status)) != 'alumni')
");
$total_xii = ($q_total_xii) ? (int)(mysqli_fetch_assoc($q_total_xii)['total'] ?? 0) : 0;

$q_tkj_xii = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM siswa s 
    JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE k.nama_kelas LIKE '%XII%' AND k.nama_kelas LIKE '%TKJ%' AND (s.status IS NULL OR LOWER(TRIM(s.status)) != 'alumni')
");
$total_tkj_xii = ($q_tkj_xii) ? (int)(mysqli_fetch_assoc($q_tkj_xii)['total'] ?? 0) : 0;

$q_tkr_xii = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM siswa s 
    JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE k.nama_kelas LIKE '%XII%' AND (k.nama_kelas LIKE '%TKR%' OR k.nama_kelas LIKE '%TKRO%') AND (s.status IS NULL OR LOWER(TRIM(s.status)) != 'alumni')
");
$total_tkr_xii = ($q_tkr_xii) ? (int)(mysqli_fetch_assoc($q_tkr_xii)['total'] ?? 0) : 0;

$total_lainnya_xii = $total_xii - ($total_tkj_xii + $total_tkr_xii);
if ($total_lainnya_xii < 0) $total_lainnya_xii = 0;

// PALET KARTU TANPA WARNA UNGU
function getCardGradients(int $index): array
{
    $palettes = [
        ['#06B6D4', '#0891B2', 'rgba(6, 182, 212, 0.25)'],  // Cyan
        ['#3B82F6', '#1D4ED8', 'rgba(59, 130, 246, 0.25)'], // Biru
        ['#10B981', '#059669', 'rgba(16, 185, 129, 0.25)'], // Hijau
        ['#0284C7', '#0369A1', 'rgba(2, 132, 199, 0.25)'],  // Sky Blue
        ['#FF9100', '#FF6D00', 'rgba(255, 145, 0, 0.25)'],  // Oranye
        ['#EF4444', '#DC2626', 'rgba(239, 68, 68, 0.25)']   // Merah
    ];
    return $palettes[$index % count($palettes)];
}

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONTS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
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

    /* WIDGET RINGKASAN DEMOGRAFI */
    .demo-summary-pill {
        background: #FFFFFF;
        border-radius: 50px;
        padding: 6px 16px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #E0E5F2;
        display: inline-flex;
        align-items: center;
        gap: 12px;
        font-size: 11px;
        height: 36px;
    }

    .demo-divider {
        width: 1px;
        height: 14px;
        background: #CBD5E1;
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
        box-shadow: 0 16px 32px rgba(6, 182, 212, 0.18);
    }

    .card-hero-cyan {
        background: linear-gradient(135deg, #0284C7 0%, #06B6D4 100%);
    }

    .card-hero-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .card-hero-amber {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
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

    /* CARD MEWAH FULL COLOR DENGAN WATERMARK */
    .card-full-color {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        height: 220px;
        border-radius: 24px;
        padding: 25px;
        color: #fff !important;
        text-decoration: none !important;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 10px 25px var(--glow);
        margin-bottom: 24px;
        border: none;
        background: linear-gradient(135deg, var(--c1) 0%, var(--c2) 100%);
    }

    .card-full-color:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 35px var(--glow);
        filter: brightness(1.05);
    }

    .icon-bg-wm {
        position: absolute;
        right: -15px;
        bottom: -15px;
        font-size: 110px;
        color: #ffffff;
        opacity: 0.12;
        z-index: 1;
        pointer-events: none;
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

    .badge-gradient-kelas {
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: white;
        padding: 4px 12px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 11px;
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

    /* ELITE CARD LIST TABLE */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    .action-bar {
        background: #F8FAFC;
        padding: 15px 25px;
        border-radius: 18px;
        margin-top: 25px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border: 1px solid #E2E8F0;
        flex-wrap: wrap;
        gap: 12px;
    }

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
        padding-bottom: 10px !important;
        text-transform: uppercase;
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
        padding: 14px 18px !important;
        color: #1B2559;
    }

    .table-modern td:first-child {
        border-radius: 14px 0 0 14px;
    }

    .table-modern td:last-child {
        border-radius: 0 14px 14px 0;
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <?php if (!$id_kelas_pilih): ?>
        <!-- ======================================================================= -->
        <!-- HEADER MODE PILIH KELAS -->
        <!-- ======================================================================= -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                    <span class="icon-badge badge-grad-cyan" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-graduation-cap"></i></span>
                    Manajemen Kelulusan Siswa
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Finalisasi kelulusan siswa tingkat akhir kelas XII untuk dialihkan ke Data Alumni
                </p>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <div class="demo-summary-pill">
                    <span class="font-weight-bold text-dark">
                        <i class="fi fi-rr-calendar mr-1" style="color: #06B6D4;"></i> TA: <?= htmlspecialchars($th_ajaran) ?>
                    </span>
                </div>
                <a href="akademik.php" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Akademik
                </a>
            </div>
        </div>

        <!-- 4 CARDS HERO STATISTIK CALON ALUMNI KELAS XII -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
                <a href="#" class="card-hero card-hero-cyan">
                    <i class="fi fi-rr-graduation-cap wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Total Siswa XII</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-graduation-cap"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($total_xii); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Calon Lulusan Aktif</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-users-alt"></i> TOTAL</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
                <a href="#" class="card-hero card-hero-blue">
                    <i class="fi fi-rr-laptop wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Siswa XII TKJ</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-laptop"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($total_tkj_xii); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Teknik Komputer & Jaringan</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-network"></i> TKJ</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
                <a href="#" class="card-hero card-hero-amber">
                    <i class="fi fi-rr-settings wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Siswa XII TKR</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-settings"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($total_tkr_xii); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Teknik Kendaraan Ringan</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-wrench"></i> TKR</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 hero-card-anim-4">
                <a href="#" class="card-hero card-hero-green">
                    <i class="fi fi-rr-briefcase wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Jurusan Lainnya</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-briefcase"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($total_lainnya_xii); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Kompetensi Keahlian Lain</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> LAINNYA</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- PEMBATAS SECTION JUDUL DAFTAR ROMBEL XII -->
        <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-diploma"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Pilih Rombongan Belajar Tingkat Akhir (Kelas XII)</h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Klik kartu kelas untuk finalisasi kelulusan
            </span>
        </div>

        <!-- GRID DAFTAR KELAS XII -->
        <div class="row">
            <?php
            $i = 0;
            if ($query_kelas && mysqli_num_rows($query_kelas) > 0):
                while ($k = mysqli_fetch_assoc($query_kelas)):
                    $colors = getCardGradients($i);
            ?>
                    <div class="col-lg-4 col-md-6">
                        <a href="?id_kelas=<?= $k['id_kelas'] ?>" class="card-full-color reveal" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                            <div class="text-wm-card"><?= strtoupper($k['nama_kelas']) ?></div>
                            <i class="fi fi-rr-diploma icon-bg-wm"></i>

                            <div style="z-index: 2; position: relative;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                        <i class="fi fi-rr-graduation-cap"></i>
                                    </span>
                                    <span class="badge-gradient-kelas">
                                        <i class="fi fi-rr-user"></i> <?= $k['total_siswa'] ?> SISWA
                                    </span>
                                </div>

                                <h3 style="font-weight: 800; font-size: 22px; margin-top: 4px; margin-bottom: 4px; color: white;"><?= htmlspecialchars($k['nama_kelas']) ?></h3>
                                <p style="font-size: 11px; opacity: 0.9; margin: 0; color: white;">Klik untuk memproses finalisasi kelulusan</p>
                            </div>

                            <div class="glass-footer" style="z-index: 2; position: relative;">
                                <span>PROSES KELULUSAN</span>
                                <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                            </div>
                        </a>
                    </div>
                <?php
                    $i++;
                endwhile;
            else:
                ?>
                <div class="col-12 text-center py-5">
                    <span class="icon-badge badge-grad-cyan mb-2" style="width: 45px; height: 45px; font-size: 20px; border-radius: 14px;">
                        <i class="fi fi-rr-folder-open"></i>
                    </span>
                    <p class="text-muted font-weight-bold small mt-2">Tidak ada kelas XII yang tersedia saat ini.</p>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- ======================================================================= -->
        <!-- HEADER MODE DAFTAR SISWA -->
        <!-- ======================================================================= -->
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4" style="gap: 12px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                    <span class="icon-badge badge-grad-cyan" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-diploma"></i></span>
                    Data Kelulusan Kelas <?= htmlspecialchars($d_k['nama_kelas'] ?? ''); ?>
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Pilih siswa yang memenuhi syarat untuk difinalisasi sebagai alumni
                </p>
            </div>

            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <!-- WIDGET DEMOGRAFI L / P / TOTAL -->
                <div class="demo-summary-pill">
                    <span class="font-weight-bold" style="color: #1B2559;">
                        <i class="fi fi-rr-graduation-cap mr-1" style="color: #06B6D4;"></i> <?= htmlspecialchars($d_k['nama_kelas'] ?? '-'); ?>
                    </span>
                    <span class="demo-divider"></span>
                    <span class="font-weight-bold" style="color: #0284C7;">
                        <i class="fi fi-rr-man-head mr-1"></i> L: <?= $jml_laki_kelas; ?>
                    </span>
                    <span class="demo-divider"></span>
                    <span class="font-weight-bold" style="color: #D97706;">
                        <i class="fi fi-rr-woman-head mr-1"></i> P: <?= $jml_perempuan_kls; ?>
                    </span>
                    <span class="demo-divider"></span>
                    <span class="font-weight-bold" style="color: #059669;">
                        <i class="fi fi-rr-users-alt mr-1"></i> Total: <?= $jml_total_kelas; ?>
                    </span>
                </div>

                <a href="kelulusan.php" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Pilih Kelas Lain
                </a>
            </div>
        </div>

        <!-- DAFTAR SISWA DALAM KELAS -->
        <div class="elite-card reveal">
            <form action="proses_kelulusan.php" method="POST" id="formKelulusan">
                <input type="hidden" name="id_kelas" value="<?= htmlspecialchars($id_kelas_pilih) ?>">

                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="padding-left: 18px !important; width: 40px;">
                                    <input type="checkbox" id="checkAll" style="width:16px; height:16px; cursor:pointer;" title="Pilih Semua">
                                </th>
                                <th>
                                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Nama Siswa
                                </th>
                                <th>
                                    <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-stats"></i></span> Rata-Rata Nilai
                                </th>
                                <th class="text-right" style="padding-right: 18px !important;">
                                    <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-shield-check"></i></span> Kelayakan
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q = mysqli_query($conn, "
                                SELECT s.id, s.nis, s.nama, COALESCE(AVG(n.skor), 0) as avg_skor 
                                FROM siswa s 
                                LEFT JOIN nilai n ON s.id = n.id_siswa 
                                WHERE s.id_kelas = '$id_kelas_pilih' 
                                  AND (s.status IS NULL OR LOWER(TRIM(s.status)) != 'alumni')
                                GROUP BY s.id, s.nama, s.nis
                                ORDER BY s.nama ASC
                            ");

                            if ($q && mysqli_num_rows($q) > 0):
                                while ($s = mysqli_fetch_assoc($q)):
                                    $rata  = round($s['avg_skor'], 2);
                                    $lulus = ($rata >= 75);
                            ?>
                                    <tr>
                                        <td style="padding-left: 18px !important;">
                                            <input type="checkbox" name="siswa[]" class="checkItem" value="<?= $s['id'] ?>" <?= !$lulus ? 'disabled' : 'checked' ?> style="width:16px; height:16px; cursor:pointer;">
                                        </td>
                                        <td>
                                            <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($s['nama']) ?></div>
                                            <small class="text-muted d-flex align-items-center" style="font-size: 10px;">
                                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-key"></i></span> NIS: <?= htmlspecialchars($s['nis'] ?? '-'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span style="background: <?= $lulus ? 'linear-gradient(135deg, #10B981, #059669)' : 'linear-gradient(135deg, #EF4444, #DC2626)'; ?>; color: white; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; font-weight: 700; font-size: 11px;">
                                                <i class="fi <?= $lulus ? 'fi-rr-check-circle' : 'fi-rr-exclamation'; ?> mr-1"></i> <?= $rata ?>
                                            </span>
                                        </td>
                                        <td class="text-right" style="padding-right: 18px !important;">
                                            <span style="background: <?= $lulus ? 'linear-gradient(135deg, #06B6D4, #0891B2)' : 'linear-gradient(135deg, #FF9100, #FF6D00)'; ?>; color: white; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; font-weight: 700; font-size: 11px;">
                                                <i class="fi <?= $lulus ? 'fi-rr-badge-check' : 'fi-rr-time-fast'; ?> mr-1"></i> <?= $lulus ? 'LAYAK LULUS' : 'BELUM LAYAK' ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php
                                endwhile;
                            else:
                                ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted small">
                                        <span class="icon-badge badge-grad-cyan mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-graduation-cap"></i></span>
                                        <div class="font-weight-bold mt-2">Semua siswa di kelas ini telah diproses dan dipindahkan ke Data Alumni.</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($q && mysqli_num_rows($q) > 0): ?>
                    <div class="action-bar">
                        <div class="d-flex align-items-center">
                            <span class="icon-badge badge-grad-cyan mr-3" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                <i class="fi fi-rr-check-circle"></i>
                            </span>
                            <div>
                                <small class="text-muted d-block font-weight-bold" style="font-size: 10px;">SISWA LULUS TERPILIH</small>
                                <h4 class="font-weight-bold m-0" style="color: #1B2559; font-size: 18px;"><span id="countCheck">0</span> <small style="font-size: 12px; color: #64748B;">Siswa siap dialihkan ke Data Alumni</small></h4>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 font-weight-bold d-flex align-items-center" style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); border: none; height: 38px; font-size: 12px; box-shadow: 0 4px 12px rgba(6, 182, 212, 0.3); gap: 8px;">
                            <span class="icon-badge icon-badge-sm" style="width: 16px; height: 16px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-check"></i></span> FINALISASI KELULUSAN
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>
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
                        border: 4px solid rgba(6, 182, 212, 0.15);
                        border-top-color: #06B6D4;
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
                        border-left-color: #3B82F6;
                        border-radius: 50%;
                        animation: ringRotateReverse 0.7s linear infinite;
                    }
                    .ring-icon {
                        font-size: 22px; color: #10B981;
                        animation: colorMorph 1.2s infinite alternate;
                    }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #06B6D4; } 50% { color: #FF9100; } 100% { color: #10B981; } }

                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-graduation-cap ring-icon"></i>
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

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 100);
        });

        const checkAll = document.getElementById('checkAll');
        const checkItems = document.querySelectorAll('.checkItem');
        const countCheck = document.getElementById('countCheck');

        function updateCount() {
            const enabledItems = Array.from(checkItems).filter(i => !i.disabled);
            const checkedCount = enabledItems.filter(i => i.checked).length;
            if (countCheck) {
                countCheck.textContent = checkedCount;
            }
            if (checkAll && enabledItems.length > 0) {
                checkAll.checked = (checkedCount === enabledItems.length);
            }
        }

        if (checkAll) {
            checkAll.addEventListener('change', function() {
                checkItems.forEach(item => {
                    if (!item.disabled) item.checked = this.checked;
                });
                updateCount();
            });
        }

        checkItems.forEach(item => item.addEventListener('change', updateCount));
        updateCount();

        // KONFIRMASI FINALISASI KELULUSAN
        const formKelulusan = document.getElementById('formKelulusan');
        if (formKelulusan) {
            formKelulusan.addEventListener('submit', function(e) {
                e.preventDefault();
                const totalSelected = document.querySelectorAll('.checkItem:checked').length;

                if (totalSelected === 0) {
                    Swal.fire({
                        html: `
                            <style>
                                .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                                .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                                .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                                .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                                .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3) !important; border: none !important; cursor: pointer; }
                            </style>
                            <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                            <div class="alert-err-title">Belum Ada Siswa Dipilih</div>
                            <p class="err-text">Silakan centang minimal <b style="color:#EF4444;">satu siswa</b> yang layak diluluskan.</p>
                        `,
                        confirmButtonText: 'Tutup',
                        customClass: {
                            confirmButton: 'btn-retry'
                        },
                        buttonsStyling: false
                    });
                    return;
                }

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 340px !important; }
                            .grad-icon-box { width: 62px; height: 62px; background: #ECFEFF; border: 2.5px solid #06B6D4; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(6, 182, 212, 0.18); }
                            .grad-icon-box i { font-size: 30px; color: #0891B2 !important; line-height: 1; }
                            .grad-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                            .grad-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                            .btn-grad-confirm { background: linear-gradient(135deg, #06B6D4, #0891B2) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(6, 182, 212, 0.35) !important; cursor: pointer !important; }
                            .btn-grad-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer !important; }
                        </style>
                        <div class="grad-icon-box"><i class="fi fi-rr-graduation-cap"></i></div>
                        <div class="grad-title">Finalisasi Kelulusan?</div>
                        <p class="grad-text">Sebanyak <b style="color: #1E293B;">${totalSelected} siswa terpilih</b> akan diluluskan dan dipindahkan ke Data Alumni.</p>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Luluskan',
                    cancelButtonText: 'Batal',
                    customClass: {
                        confirmButton: 'btn-grad-confirm',
                        cancelButton: 'btn-grad-cancel'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                }).then((res) => {
                    if (res.isConfirmed) {
                        formKelulusan.submit();
                    }
                });
            });
        }

        <?php
        $pesan_sukses = null;
        if (isset($_SESSION['sukses'])) {
            $pesan_sukses = $_SESSION['sukses'];
            unset($_SESSION['sukses']);
        } elseif (isset($_GET['status_aksi']) && $_GET['status_aksi'] === 'success') {
            $pesan_sukses = 'Proses kelulusan siswa berhasil disimpan dan dipindahkan ke <b>Data Alumni</b>.';
        }

        $pesan_error = null;
        if (isset($_SESSION['error'])) {
            $pesan_error = $_SESSION['error'];
            unset($_SESSION['error']);
        } elseif (isset($_GET['status_aksi']) && $_GET['status_aksi'] === 'error') {
            $pesan_error = isset($_GET['msg']) ? urldecode($_GET['msg']) : 'Terjadi kesalahan saat memproses data kelulusan.';
        }
        ?>

        // NOTIFIKASI SUKSES (PERSIS HALAMAN GURU & SISWA)
        <?php if ($pesan_sukses): ?>
            showActionSpinner("Memproses Kelulusan", "Menyinkronkan ke data alumni...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 85,
                        spread: 70,
                        origin: {
                            y: 0.65
                        },
                        colors: ['#10B981', '#06B6D4', '#F59E0B', '#3B82F6']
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
                        <div class="alert-green-title">Kelulusan Berhasil!</div>
                        <p class="succ-text"><?= $pesan_sukses ?></p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-confirm-ok'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                }).then(() => {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('status_aksi');
                    url.searchParams.delete('msg');
                    window.history.replaceState({}, document.title, url.toString());
                });
            });
        <?php endif; ?>

        // NOTIFIKASI ERROR (PERSIS HALAMAN GURU & SISWA)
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
                }).then(() => {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('status_aksi');
                    url.searchParams.delete('msg');
                    window.history.replaceState({}, document.title, url.toString());
                });
            });
        <?php endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>