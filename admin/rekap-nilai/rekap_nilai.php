<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : null;
$id_mapel = isset($_GET['id_mapel']) ? mysqli_real_escape_string($conn, $_GET['id_mapel']) : null;

// --- LOGIKA HELPER NILAI ---
function getNilai(mysqli $conn, $id_s, $id_m, string $kat): int
{
    $q = mysqli_query($conn, "SELECT AVG(skor) as rata FROM nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m' AND jenis_nilai LIKE '$kat%'");
    $d = $q ? mysqli_fetch_assoc($q) : [];
    return ($d && $d['rata']) ? (int)round($d['rata']) : 0;
}

function getPredikat($nilai): array
{
    $skor = (float)$nilai;
    if ($skor >= 90) return ['SANGAT BAIK', 'badge-grad-green', 'fi-rr-crown'];
    if ($skor >= 80) return ['BAIK', 'badge-grad-cyan', 'fi-rr-star'];
    if ($skor >= 75) return ['CUKUP', 'badge-grad-orange', 'fi-rr-check-circle'];
    return ['PERLU BIMBINGAN', 'badge-grad-red', 'fi-rr-exclamation'];
}

// PALET KARTU TANPA WARNA UNGU
function getCardGradients(int $index): array
{
    $palettes = [
        ['#3B82F6', '#1D4ED8', 'rgba(59, 130, 246, 0.25)'], // Biru
        ['#10B981', '#059669', 'rgba(16, 185, 129, 0.25)'], // Hijau
        ['#06B6D4', '#0891B2', 'rgba(6, 182, 212, 0.25)'],  // Cyan
        ['#FF9100', '#FF6D00', 'rgba(255, 145, 0, 0.25)'],  // Oranye
        ['#0284C7', '#0369A1', 'rgba(2, 132, 199, 0.25)'],  // Sky Blue
        ['#EF4444', '#DC2626', 'rgba(239, 68, 68, 0.25)']   // Merah
    ];
    return $palettes[$index % count($palettes)];
}

// --- INISIALISASI DATA & DEMOGRAFI ---
$kelas_aktif       = null;
$mapel_aktif       = null;
$jml_laki_kelas    = 0;
$jml_perempuan_kls = 0;
$jml_total_kelas   = 0;

if ($id_kelas) {
    $res_k       = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'");
    $kelas_aktif = $res_k ? mysqli_fetch_assoc($res_k) : null;

    // Hitung Demografi L / P / Total Siswa Aktif Kelas Terpilih
    $q_demo = mysqli_query($conn, "SELECT 
                SUM(CASE WHEN UPPER(TRIM(jenis_kelamin)) IN ('L', 'LAKI-LAKI') THEN 1 ELSE 0 END) AS jml_l,
                SUM(CASE WHEN UPPER(TRIM(jenis_kelamin)) IN ('P', 'PEREMPUAN') THEN 1 ELSE 0 END) AS jml_p,
                COUNT(*) AS total_kls
              FROM siswa 
              WHERE id_kelas = '$id_kelas' 
                AND (status = 'Aktif' OR status = 'aktif' OR status IS NULL)");
    if ($q_demo && $d_demo = mysqli_fetch_assoc($q_demo)) {
        $jml_laki_kelas    = (int)($d_demo['jml_l'] ?? 0);
        $jml_perempuan_kls = (int)($d_demo['jml_p'] ?? 0);
        $jml_total_kelas   = (int)($d_demo['total_kls'] ?? 0);
    }
}

if ($id_mapel) {
    $res_m       = mysqli_query($conn, "SELECT * FROM mapel WHERE id = '$id_mapel'");
    $mapel_aktif = $res_m ? mysqli_fetch_assoc($res_m) : null;
}

// --- LOGIKA DATA PER VIEW ---
$data_nilai_siswa   = [];
$rata_rata_kelas    = 0;
$siswa_tuntas       = 0;
$siswa_bimbingan    = 0;
$nilai_tertinggi    = 0;

$stat_total_kelas   = 0;
$stat_total_siswa   = 0;
$stat_total_mapel   = 0;
$stat_total_nilai   = 0;

if ($id_kelas && $id_mapel) {
    $q_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas='$id_kelas' AND (status = 'Aktif' OR status = 'aktif' OR status IS NULL) ORDER BY nama ASC");
    $total_na = 0;
    if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
        while ($s = mysqli_fetch_assoc($q_siswa)) {
            $uh  = getNilai($conn, $s['id'], $id_mapel, 'UH');
            $sts = getNilai($conn, $s['id'], $id_mapel, 'STS');
            $sas = getNilai($conn, $s['id'], $id_mapel, 'SAS');
            $na  = (int)round(($uh * 0.4) + ($sts * 0.3) + ($sas * 0.3));
            $prd = getPredikat($na);

            $s['uh']  = $uh;
            $s['sts'] = $sts;
            $s['sas'] = $sas;
            $s['na']  = $na;
            $s['prd'] = $prd;
            $data_nilai_siswa[] = $s;

            $total_na += $na;
            if ($na >= 75) {
                $siswa_tuntas++;
            } else {
                $siswa_bimbingan++;
            }
            if ($na > $nilai_tertinggi) {
                $nilai_tertinggi = $na;
            }
        }
        $rata_rata_kelas = round($total_na / count($data_nilai_siswa), 1);
    }
} elseif ($id_kelas) {
    $q_cm = mysqli_query($conn, "SELECT COUNT(*) AS total FROM mapel");
    $stat_total_mapel = $q_cm ? (int)(mysqli_fetch_assoc($q_cm)['total'] ?? 0) : 0;

    $q_cn = mysqli_query($conn, "SELECT COUNT(*) AS total FROM nilai n JOIN siswa s ON n.id_siswa = s.id WHERE s.id_kelas = '$id_kelas'");
    $stat_total_nilai = $q_cn ? (int)(mysqli_fetch_assoc($q_cn)['total'] ?? 0) : 0;
} else {
    $q_ck = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kelas");
    $stat_total_kelas = $q_ck ? (int)(mysqli_fetch_assoc($q_ck)['total'] ?? 0) : 0;

    $q_cs = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE status = 'Aktif' OR status = 'aktif' OR status IS NULL");
    $stat_total_siswa = $q_cs ? (int)(mysqli_fetch_assoc($q_cs)['total'] ?? 0) : 0;

    $q_cm = mysqli_query($conn, "SELECT COUNT(*) AS total FROM mapel");
    $stat_total_mapel = $q_cm ? (int)(mysqli_fetch_assoc($q_cm)['total'] ?? 0) : 0;

    $q_cn = mysqli_query($conn, "SELECT COUNT(*) AS total FROM nilai");
    $stat_total_nilai = $q_cn ? (int)(mysqli_fetch_assoc($q_cn)['total'] ?? 0) : 0;
}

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

    /* WIDGET RINGKASAN DEMOGRAFI KELAS (L / P / TOTAL) */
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
        height: 215px;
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

    /* CONTAINER CARD TABLE */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 24px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    /* TABLE MODERN UI */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
        min-width: 800px;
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
        padding: 13px 18px !important;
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

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }

    /* MODE CETAK (PRINT) */
    @media print {

        .no-print,
        .sidebar,
        .navbar,
        .btn-luxury-back {
            display: none !important;
        }

        .main-content {
            padding: 0 !important;
            background: #FFFFFF !important;
        }

        .elite-card {
            box-shadow: none !important;
            border: 1px solid #CBD5E1 !important;
        }
    }
</style>

<div class="main-content page-animated">

    <?php if ($id_kelas && $id_mapel): ?>
        <!-- ======================================================================= -->
        <!-- VIEW 3: TAMPILAN LAPORAN REKAP NILAI (KELAS + MAPEL TERPILIH) -->
        <!-- ======================================================================= -->
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4" style="gap: 12px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                    <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-stats"></i></span>
                    Laporan Rekapitulasi & Analisis Nilai
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Kelas <?= htmlspecialchars($kelas_aktif['nama_kelas'] ?? '-') ?> • Mata Pelajaran <?= htmlspecialchars($mapel_aktif['nama_mapel'] ?? '-') ?>
                </p>
            </div>

            <div class="d-flex align-items-center flex-wrap no-print" style="gap: 10px;">
                <!-- WIDGET DEMOGRAFI L / P / TOTAL -->
                <div class="demo-summary-pill">
                    <span class="font-weight-bold" style="color: #1B2559;">
                        <i class="fi fi-rr-graduation-cap mr-1" style="color: #3B82F6;"></i> <?= htmlspecialchars($kelas_aktif['nama_kelas'] ?? '-'); ?>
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

                <a href="rekap_nilai.php?id_kelas=<?= $id_kelas ?>" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-book-alt"></i></span> Ganti Mapel
                </a>

                <button onclick="window.print()" class="btn btn-primary rounded-pill px-3 font-weight-bold d-flex align-items-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 36px; font-size: 12px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); gap: 6px;">
                    <span class="icon-badge icon-badge-sm" style="width: 16px; height: 16px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-print"></i></span> Cetak Rekap
                </button>
            </div>
        </div>

        <!-- 4 CARDS HERO ANALISIS NILAI -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
                <a href="#" class="card-hero card-hero-blue">
                    <i class="fi fi-rr-calculator wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Rata-rata Kelas</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-calculator"></i></div>
                    </div>
                    <div class="hero-val"><?= $rata_rata_kelas; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Skor Nilai Akhir (NA)</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> RATA-RATA</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
                <a href="#" class="card-hero card-hero-green">
                    <i class="fi fi-rr-check-circle wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Siswa Tuntas</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-check-circle"></i></div>
                    </div>
                    <div class="hero-val"><?= $siswa_tuntas; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Nilai Akhir &ge; 75 (KKTP)</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-badge-check"></i> TUNTAS</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
                <a href="#" class="card-hero card-hero-red">
                    <i class="fi fi-rr-exclamation wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Perlu Bimbingan</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-exclamation"></i></div>
                    </div>
                    <div class="hero-val"><?= $siswa_bimbingan; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Nilai Akhir &lt; 75 (Remedial)</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-info"></i> BIMBINGAN</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 hero-card-anim-4">
                <a href="#" class="card-hero card-hero-amber">
                    <i class="fi fi-rr-crown wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Nilai Tertinggi</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-crown"></i></div>
                    </div>
                    <div class="hero-val"><?= $nilai_tertinggi; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Capaian Puncak Kelas</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-star"></i> TOP SKOR</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- PEMBATAS SECTION TABEL NILAI -->
        <div class="d-flex justify-content-between align-items-center mb-3 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-list-check"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Daftar Capaian Nilai Akhir Siswa</h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Bobot: UH (40%) • STS (30%) • SAS (30%)
            </span>
        </div>

        <!-- TABEL NILAI -->
        <div class="elite-card reveal">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="padding-left: 18px !important;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Identitas Siswa
                            </th>
                            <th class="text-center">UH (40%)</th>
                            <th class="text-center">STS (30%)</th>
                            <th class="text-center">SAS (30%)</th>
                            <th class="text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-calculator"></i></span> Nilai Akhir
                            </th>
                            <th class="text-center" style="padding-right: 18px !important;">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-shield-check"></i></span> Predikat & Status
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($data_nilai_siswa) > 0):
                            foreach ($data_nilai_siswa as $s):
                                $uh  = $s['uh'];
                                $sts = $s['sts'];
                                $sas = $s['sas'];
                                $na  = $s['na'];
                                $prd = $s['prd'];
                        ?>
                                <tr>
                                    <td style="padding-left: 18px !important;">
                                        <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($s['nama']) ?></div>
                                        <small class="text-muted d-flex align-items-center" style="font-size: 10px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-key"></i></span> NIS: <?= htmlspecialchars($s['nis'] ?? '-'); ?>
                                        </small>
                                    </td>
                                    <td class="text-center font-weight-bold" style="color: <?= ($uh < 75) ? '#EF4444' : '#1B2559' ?>;"><?= $uh ?></td>
                                    <td class="text-center font-weight-bold" style="color: <?= ($sts < 75) ? '#EF4444' : '#1B2559' ?>;"><?= $sts ?></td>
                                    <td class="text-center font-weight-bold" style="color: <?= ($sas < 75) ? '#EF4444' : '#1B2559' ?>;"><?= $sas ?></td>
                                    <td class="text-center">
                                        <span class="badge-status-grad badge-grad-blue" style="padding: 6px 16px; border-radius: 50px; font-weight: 800; font-size: 13px; display: inline-block;">
                                            <?= $na ?>
                                        </span>
                                    </td>
                                    <td class="text-center" style="padding-right: 18px !important;">
                                        <span class="badge-status-grad <?= $prd[1] ?>" style="padding: 5px 14px; border-radius: 50px; font-weight: 700; font-size: 11px; display: inline-block;">
                                            <i class="fi <?= $prd[2] ?> mr-1"></i> <?= $prd[0] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach;
                        else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted small">
                                    <span class="icon-badge badge-grad-blue mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                                    <div class="font-weight-bold mt-2">Belum ada siswa aktif di kelas ini.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($id_kelas): ?>
        <!-- ======================================================================= -->
        <!-- VIEW 2: PILIH MAPEL SESUAI KELAS -->
        <!-- ======================================================================= -->
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4" style="gap: 12px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                    <span class="icon-badge badge-grad-cyan" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-book-alt"></i></span>
                    Pilih Mata Pelajaran
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Kelas <?= htmlspecialchars($kelas_aktif['nama_kelas'] ?? '-') ?> • Pilih mata pelajaran untuk melihat analisis penilaian
                </p>
            </div>

            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <!-- WIDGET DEMOGRAFI L / P / TOTAL -->
                <div class="demo-summary-pill">
                    <span class="font-weight-bold" style="color: #1B2559;">
                        <i class="fi fi-rr-graduation-cap mr-1" style="color: #3B82F6;"></i> <?= htmlspecialchars($kelas_aktif['nama_kelas'] ?? '-'); ?>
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

                <a href="rekap_nilai.php" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Pilih Kelas Lain
                </a>
            </div>
        </div>

        <!-- 4 CARDS HERO RINGKASAN KELAS -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
                <a href="#" class="card-hero card-hero-blue">
                    <i class="fi fi-rr-users-alt wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Siswa Kelas</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                    </div>
                    <div class="hero-val"><?= $jml_total_kelas; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">L: <?= $jml_laki_kelas; ?> • P: <?= $jml_perempuan_kls; ?></span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-user"></i> ROMBEL</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
                <a href="#" class="card-hero card-hero-cyan">
                    <i class="fi fi-rr-book-open-cover wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Mata Pelajaran</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-book-open-cover"></i></div>
                    </div>
                    <div class="hero-val"><?= $stat_total_mapel; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Kurikulum Terdaftar</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> MAPEL</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
                <a href="#" class="card-hero card-hero-green">
                    <i class="fi fi-rr-document-signed wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Log Nilai Kelas</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-document-signed"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($stat_total_nilai); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Record UH / STS / SAS</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> TERINPUT</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 hero-card-anim-4">
                <a href="#" class="card-hero card-hero-amber">
                    <i class="fi fi-rr-shield-check wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Standar KKTP</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-shield-check"></i></div>
                    </div>
                    <div class="hero-val">75.0</div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Batas Ketuntasan Minimal</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-star"></i> KKTP</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- PEMBATAS SECTION JUDUL DAFTAR MAPEL -->
        <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-books"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Daftar Mata Pelajaran Kelas <?= htmlspecialchars($kelas_aktif['nama_kelas'] ?? '-') ?></h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Klik kartu mata pelajaran untuk melihat rekap nilai
            </span>
        </div>

        <!-- GRID KARTU MAPEL -->
        <div class="row">
            <?php
            $i = 0;
            $q_mapel = mysqli_query($conn, "SELECT * FROM mapel ORDER BY nama_mapel ASC");
            while ($m = mysqli_fetch_assoc($q_mapel)):
                $colors = getCardGradients($i);
            ?>
                <div class="col-lg-4 col-md-6">
                    <a href="rekap_nilai.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $m['id'] ?>" class="card-full-color reveal" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                        <div class="text-wm-card"><?= strtoupper(substr($m['nama_mapel'], 0, 10)) ?></div>
                        <i class="fi fi-rr-book-alt icon-bg-wm"></i>

                        <div style="z-index: 2; position: relative;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                    <i class="fi fi-rr-document"></i>
                                </span>
                                <span style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.3); padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 10.5px;">
                                    <?= htmlspecialchars($m['kode_mapel'] ?? 'MAPEL'); ?>
                                </span>
                            </div>

                            <h3 style="font-weight: 800; font-size: 20px; margin-top: 4px; margin-bottom: 4px; color: white;"><?= htmlspecialchars($m['nama_mapel']) ?></h3>
                            <p style="font-size: 11px; opacity: 0.9; margin: 0; color: white;">Klik untuk membuka laporan analisis nilai</p>
                        </div>

                        <div class="glass-footer" style="z-index: 2; position: relative;">
                            <span>LIHAT REKAPITULASI</span>
                            <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                        </div>
                    </a>
                </div>
            <?php $i++;
            endwhile; ?>
        </div>

    <?php else: ?>
        <!-- ======================================================================= -->
        <!-- VIEW 1: PILIH KELAS DASHBOARD UTAMA -->
        <!-- ======================================================================= -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                    <span class="icon-badge badge-grad-cyan" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-stats"></i></span>
                    Manajemen & Rekapitulasi Nilai Siswa
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Pilih rombongan belajar kelas untuk melihat analisis hasil evaluasi akademik
                </p>
            </div>
        </div>

        <!-- 4 CARDS HERO STATISTIK AKADEMIK GLOBAL -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
                <a href="#" class="card-hero card-hero-blue">
                    <i class="fi fi-rr-building wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Rombongan Belajar</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                    </div>
                    <div class="hero-val"><?= $stat_total_kelas; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Rombel Aktif Terdaftar</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-graduation-cap"></i> KELAS</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
                <a href="#" class="card-hero card-hero-cyan">
                    <i class="fi fi-rr-users-alt wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Siswa Aktif</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($stat_total_siswa); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Peserta Evaluasi Belajar</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-user"></i> AKTIF</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
                <a href="#" class="card-hero card-hero-amber">
                    <i class="fi fi-rr-book-open-cover wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Mata Pelajaran</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-book-open-cover"></i></div>
                    </div>
                    <div class="hero-val"><?= $stat_total_mapel; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Struktur Kurikulum</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> MAPEL</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 hero-card-anim-4">
                <a href="#" class="card-hero card-hero-green">
                    <i class="fi fi-rr-document-signed wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Total Record Nilai</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-document-signed"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($stat_total_nilai); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Akumulasi UH / STS / SAS</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> TERINPUT</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- PEMBATAS SECTION JUDUL DAFTAR ROMBONGAN BELAJAR -->
        <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-apps"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Daftar Rombongan Belajar</h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Pilih kelas untuk melihat mata pelajaran & rekap nilai
            </span>
        </div>

        <!-- GRID KARTU KELAS -->
        <div class="row">
            <?php
            $i = 0;
            $q_kelas = mysqli_query($conn, "
                SELECT k.*, 
                (SELECT nama FROM guru WHERE guru.id = k.wali_kelas OR guru.nama = k.wali_kelas LIMIT 1) AS nama_wali,
                (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas AND (s.status = 'Aktif' OR s.status = 'aktif' OR s.status IS NULL)) AS total_siswa
                FROM kelas k ORDER BY k.nama_kelas ASC
            ");

            while ($k = mysqli_fetch_assoc($q_kelas)):
                $colors = getCardGradients($i);
            ?>
                <div class="col-lg-4 col-md-6">
                    <a href="rekap_nilai.php?id_kelas=<?= $k['id_kelas'] ?>" class="card-full-color reveal" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                        <div class="text-wm-card"><?= strtoupper($k['nama_kelas']) ?></div>
                        <i class="fi fi-rr-building icon-bg-wm"></i>

                        <div style="z-index: 2; position: relative;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                    <i class="fi fi-rr-building"></i>
                                </span>
                                <span style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.3); padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 11px;">
                                    <i class="fi fi-rr-user mr-1"></i> <?= $k['total_siswa']; ?> SISWA
                                </span>
                            </div>

                            <h3 style="font-weight: 800; font-size: 22px; margin-top: 4px; margin-bottom: 4px; color: white;"><?= htmlspecialchars($k['nama_kelas']) ?></h3>
                            <p style="font-size: 11px; opacity: 0.9; margin: 0; color: white;" class="d-flex align-items-center">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-user"></i></span>
                                Wali: <?= !empty($k['nama_wali']) ? htmlspecialchars($k['nama_wali']) : 'Belum Ditentukan' ?>
                            </p>
                        </div>

                        <div class="glass-footer" style="z-index: 2; position: relative;">
                            <span>ANALISIS NILAI KELAS</span>
                            <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                        </div>
                    </a>
                </div>
            <?php $i++;
            endwhile; ?>
        </div>
    <?php endif; ?>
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

<?php include '../../includes/footer.php'; ?>