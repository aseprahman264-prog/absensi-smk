<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 1. PARAMETER SANITIZATION
$id_kelas_pilih = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : null;
$status_filter  = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'belum';

// 2. DATA TAHUN AJARAN
$query_setting = mysqli_query($conn, "SELECT tahun_ajaran FROM setting_sekolah LIMIT 1");
$setting       = $query_setting ? mysqli_fetch_assoc($query_setting) : null;
$th_ajaran     = isset($setting['tahun_ajaran']) ? $setting['tahun_ajaran'] : date('Y') . '/' . (date('Y') + 1);

// 3. HELPER STYLE NILAI RATA-RATA
function getRangeStyle($nilai): array
{
    if ($nilai >= 90) return ['linear-gradient(135deg, #10B981, #059669)', 'fi-rr-crown'];
    if ($nilai >= 80) return ['linear-gradient(135deg, #3B82F6, #1D4ED8)', 'fi-rr-star'];
    if ($nilai >= 75) return ['linear-gradient(135deg, #FF9100, #FF6D00)', 'fi-rr-check-circle'];
    return ['linear-gradient(135deg, #EF4444, #DC2626)', 'fi-rr-exclamation'];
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

$d_k               = null;
$nama_tujuan       = "";
$target_id_kelas   = null;
$jml_laki_kelas    = 0;
$jml_perempuan_kls = 0;
$jml_total_kelas   = 0;
$jml_belum_proses  = 0;
$jml_sudah_proses  = 0;

if ($id_kelas_pilih) {
    // Ambil data kelas asal
    $res_k = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_pilih'");
    $d_k   = $res_k ? mysqli_fetch_assoc($res_k) : null;

    // Hitung Demografi L / P / Total di Kelas Asal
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

    if ($d_k) {
        $nama_asal_clean = trim(preg_replace('/\s+/', ' ', $d_k['nama_kelas']));
        $parts           = explode(' ', $nama_asal_clean);
        $tingkat         = strtoupper($parts[0]);
        $jurusan         = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        $tingkat_tujuan = ($tingkat == 'X') ? 'XI' : 'XII';
        $nama_tujuan    = trim($tingkat_tujuan . ' ' . $jurusan);

        // Cari ID kelas tujuan berdasarkan nama kelas tujuan
        $res_t  = mysqli_query($conn, "SELECT id_kelas FROM kelas WHERE nama_kelas = '$nama_tujuan'");
        $data_t = $res_t ? mysqli_fetch_assoc($res_t) : null;
        if ($data_t) {
            $target_id_kelas = $data_t['id_kelas'];
        }
    }

    // Hitung jumlah belum diproses & sudah diproses
    $q_cnt_belum = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE id_kelas = '$id_kelas_pilih' AND (status_kenaikan = 0 OR status_kenaikan IS NULL)");
    $jml_belum_proses = $q_cnt_belum ? (int)(mysqli_fetch_assoc($q_cnt_belum)['total'] ?? 0) : 0;

    $id_q_sudah = $target_id_kelas ? $target_id_kelas : '0';
    $q_cnt_sudah = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE id_kelas = '$id_q_sudah' AND status_kenaikan = 1");
    $jml_sudah_proses = $q_cnt_sudah ? (int)(mysqli_fetch_assoc($q_cnt_sudah)['total'] ?? 0) : 0;
} else {
    // Statistik Global Kenaikan Kelas (Mode Pilih Kelas)
    $q_stat_kls = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kelas WHERE nama_kelas NOT LIKE '%XII%'");
    $stat_rombel_promosi = $q_stat_kls ? (int)(mysqli_fetch_assoc($q_stat_kls)['total'] ?? 0) : 0;

    $q_stat_sw = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa s JOIN kelas k ON s.id_kelas = k.id_kelas WHERE k.nama_kelas NOT LIKE '%XII%' AND (s.status IS NULL OR LOWER(TRIM(s.status)) != 'alumni')");
    $stat_siswa_promosi = $q_stat_sw ? (int)(mysqli_fetch_assoc($q_stat_sw)['total'] ?? 0) : 0;

    $q_stat_naik = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE status_kenaikan = 1 AND (status IS NULL OR LOWER(TRIM(status)) != 'alumni')");
    $stat_sudah_naik = $q_stat_naik ? (int)(mysqli_fetch_assoc($q_stat_naik)['total'] ?? 0) : 0;
}

// Hanya tampilkan kelas tingkat X dan XI pada menu awal
$query_kelas = mysqli_query($conn, "
    SELECT k.*, 
    (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas AND (s.status IS NULL OR LOWER(TRIM(s.status)) != 'alumni')) AS total_siswa 
    FROM kelas k 
    WHERE k.nama_kelas NOT LIKE '%XII%' 
    ORDER BY k.nama_kelas ASC
");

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

    .toggle-nav {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .toggle-btn {
        padding: 8px 18px;
        border-radius: 50px;
        text-decoration: none !important;
        font-weight: 700;
        font-size: 12px;
        transition: 0.3s;
        border: 1.5px solid #E0E5F2;
        color: #64748B;
        background: white;
        display: inline-flex;
        align-items: center;
    }

    .toggle-btn:hover {
        color: #1B2559;
        border-color: #CBD5E1;
    }

    .toggle-btn.active {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white;
        border-color: #3B82F6;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
    }

    .toggle-btn.active-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white;
        border-color: #10B981;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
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

    .action-bar-danger {
        background: #FEF2F2;
        border: 1px solid #FECACA;
    }

    .badge-pending {
        background: #FFFBEB;
        color: #D97706;
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border: 1px solid #FDE68A;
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
                    <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-arrow-trend-up"></i></span>
                    Kenaikan Kelas Siswa
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Pilih rombongan belajar tingkat X atau XI untuk memproses kenaikan kelas
                </p>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <div class="demo-summary-pill">
                    <span class="font-weight-bold text-dark">
                        <i class="fi fi-rr-calendar mr-1" style="color: #3B82F6;"></i> TA: <?= htmlspecialchars($th_ajaran) ?>
                    </span>
                </div>
                <a href="akademik.php" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Akademik
                </a>
            </div>
        </div>

        <!-- 4 CARDS HERO RINGKASAN KENAIKAN KELAS -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
                <a href="#" class="card-hero card-hero-blue">
                    <i class="fi fi-rr-building wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Rombel Tingkat X & XI</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                    </div>
                    <div class="hero-val"><?= $stat_rombel_promosi; ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Target Promosi Tingkat</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> ROMBEL</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
                <a href="#" class="card-hero card-hero-cyan">
                    <i class="fi fi-rr-users-alt wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Siswa Tingkat X & XI</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($stat_siswa_promosi); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Peserta Kenaikan Kelas</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-user"></i> PESERTA</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
                <a href="#" class="card-hero card-hero-green">
                    <i class="fi fi-rr-badge-check wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Sudah Diproses Naik</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-badge-check"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($stat_sudah_naik); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Berhasil Naik Tingkat</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> SELESAI</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 hero-card-anim-4">
                <a href="#" class="card-hero card-hero-amber">
                    <i class="fi fi-rr-calendar wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Tahun Akademik</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-calendar"></i></div>
                    </div>
                    <div class="hero-val"><?= htmlspecialchars($th_ajaran); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Periode Aktif Sekolah</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-school"></i> AKTIF</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- PEMBATAS SECTION JUDUL DAFTAR ROMBEL -->
        <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-apps"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Pilih Rombongan Belajar Asal (Tingkat X & XI)</h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Klik kartu kelas untuk memproses kenaikan tingkat
            </span>
        </div>

        <!-- GRID DAFTAR KELAS -->
        <div class="row">
            <?php
            $i = 0;
            if ($query_kelas && mysqli_num_rows($query_kelas) > 0):
                while ($k = mysqli_fetch_assoc($query_kelas)):
                    $colors = getCardGradients($i);
            ?>
                    <div class="col-lg-4 col-md-6">
                        <a href="?id_kelas=<?= $k['id_kelas']; ?>" class="card-full-color reveal" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                            <div class="text-wm-card"><?= strtoupper($k['nama_kelas']) ?></div>
                            <i class="fi fi-rr-building icon-bg-wm"></i>

                            <div style="z-index: 2; position: relative;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                        <i class="fi fi-rr-building"></i>
                                    </span>
                                    <span class="badge-gradient-kelas">
                                        <i class="fi fi-rr-user"></i> <?= $k['total_siswa']; ?> SISWA
                                    </span>
                                </div>

                                <h3 style="font-weight: 800; font-size: 22px; margin-top: 4px; margin-bottom: 4px; color: white;"><?= htmlspecialchars($k['nama_kelas']); ?></h3>
                                <p style="font-size: 11px; opacity: 0.9; margin: 0; color: white;">Klik untuk memproses kenaikan tingkat siswa</p>
                            </div>

                            <div class="glass-footer" style="z-index: 2; position: relative;">
                                <span>PROSES KENAIKAN</span>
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
                    <span class="icon-badge badge-grad-blue mb-2" style="width: 45px; height: 45px; font-size: 20px; border-radius: 14px;">
                        <i class="fi fi-rr-folder-open"></i>
                    </span>
                    <p class="text-muted font-weight-bold small mt-2">Tidak ada kelas tingkat X dan XI yang tersedia saat ini.</p>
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
                    <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-arrow-trend-up"></i></span>
                    <?= ($status_filter == 'sudah') ? 'Siswa Sudah Naik ke ' . htmlspecialchars($nama_tujuan) : 'Kenaikan Kelas ke ' . htmlspecialchars($nama_tujuan); ?>
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Kelas Asal: <b class="ml-1"><?= htmlspecialchars($d_k['nama_kelas'] ?? ''); ?></b>
                </p>
            </div>

            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <!-- WIDGET DEMOGRAFI L / P / TOTAL -->
                <div class="demo-summary-pill">
                    <span class="font-weight-bold" style="color: #1B2559;">
                        <i class="fi fi-rr-graduation-cap mr-1" style="color: #3B82F6;"></i> <?= htmlspecialchars($d_k['nama_kelas'] ?? '-'); ?>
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

                <a href="kenaikan_kelas.php" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Pilih Kelas Lain
                </a>
            </div>
        </div>

        <!-- 4 CARDS HERO PROGRESS KENAIKAN KELAS -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
                <a href="#" class="card-hero card-hero-blue">
                    <i class="fi fi-rr-school wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Kelas Asal</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-school"></i></div>
                    </div>
                    <div class="hero-val"><?= htmlspecialchars($d_k['nama_kelas'] ?? '-'); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">L: <?= $jml_laki_kelas; ?> • P: <?= $jml_perempuan_kls; ?></span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-building"></i> ASAL</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
                <a href="#" class="card-hero card-hero-cyan">
                    <i class="fi fi-rr-arrow-trend-up wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Kelas Tujuan</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-arrow-trend-up"></i></div>
                    </div>
                    <div class="hero-val"><?= htmlspecialchars($nama_tujuan); ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub"><?= $target_id_kelas ? 'Rombel Tujuan Siap' : 'Rombel Tujuan Belum Ada'; ?></span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-flag"></i> TUJUAN</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
                <a href="?id_kelas=<?= $id_kelas_pilih; ?>&status=belum" class="card-hero card-hero-amber">
                    <i class="fi fi-rr-time-fast wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Belum Diproses</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-time-fast"></i></div>
                    </div>
                    <div class="hero-val"><?= $jml_belum_proses; ?> Siswa</div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Menunggu Eksekusi Naik</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-hourglass"></i> PENDING</span>
                    </div>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 hero-card-anim-4">
                <a href="?id_kelas=<?= $id_kelas_pilih; ?>&status=sudah" class="card-hero card-hero-green">
                    <i class="fi fi-rr-check-circle wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Sudah Diproses</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-check-circle"></i></div>
                    </div>
                    <div class="hero-val"><?= $jml_sudah_proses; ?> Siswa</div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Sudah di <?= htmlspecialchars($nama_tujuan); ?></span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-badge-check"></i> SELESAI</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- FILTER NAVIGATION -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="toggle-nav">
                <a href="?id_kelas=<?= $id_kelas_pilih; ?>&status=belum" class="toggle-btn <?= ($status_filter == 'belum') ? 'active' : ''; ?>">
                    <span class="icon-badge icon-badge-sm <?= ($status_filter == 'belum') ? 'badge-grad-cyan' : 'badge-grad-orange'; ?> mr-2"><i class="fi fi-rr-time-fast"></i></span> BELUM DIPROSES (<?= $jml_belum_proses; ?>)
                </a>
                <a href="?id_kelas=<?= $id_kelas_pilih; ?>&status=sudah" class="toggle-btn <?= ($status_filter == 'sudah') ? 'active-green' : ''; ?>">
                    <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-check-circle"></i></span> SUDAH DIPROSES (<?= $jml_sudah_proses; ?>)
                </a>
            </div>
        </div>

        <!-- LIST DATA SISWA (FORM MENYESUAIKAN TAB BELUM / SUDAH) -->
        <div class="elite-card reveal">
            <form id="formKenaikan" action="<?= ($status_filter == 'sudah') ? 'batal_kenaikan.php' : 'proses_kenaikan.php'; ?>" method="POST">
                <input type="hidden" name="id_kelas_asal" value="<?= htmlspecialchars($id_kelas_pilih); ?>">
                <input type="hidden" name="id_kelas_tujuan" value="<?= htmlspecialchars($target_id_kelas ?? ''); ?>">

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
                                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-settings"></i></span> Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($status_filter == 'sudah') {
                                $id_query = $target_id_kelas ? $target_id_kelas : '0';
                                $q = mysqli_query($conn, "
                                    SELECT s.id, s.nis, s.nama, COALESCE(AVG(n.skor), 0) as avg_skor 
                                    FROM siswa s 
                                    LEFT JOIN nilai n ON s.id = n.id_siswa 
                                    WHERE s.id_kelas = '$id_query' AND s.status_kenaikan = 1
                                    GROUP BY s.id, s.nis, s.nama
                                    ORDER BY s.nama ASC
                                ");
                            } else {
                                $q = mysqli_query($conn, "
                                    SELECT s.id, s.nis, s.nama, COALESCE(AVG(n.skor), 0) as avg_skor 
                                    FROM siswa s 
                                    LEFT JOIN nilai n ON s.id = n.id_siswa 
                                    WHERE s.id_kelas = '$id_kelas_pilih' AND (s.status_kenaikan = 0 OR s.status_kenaikan IS NULL)
                                    GROUP BY s.id, s.nis, s.nama
                                    ORDER BY s.nama ASC
                                ");
                            }

                            if ($q && mysqli_num_rows($q) > 0):
                                while ($s = mysqli_fetch_assoc($q)):
                                    $rata  = round($s['avg_skor'], 2);
                                    $style = getRangeStyle($rata);
                            ?>
                                    <tr>
                                        <td style="padding-left: 18px !important;">
                                            <input type="checkbox" name="siswa[]" class="checkItem" value="<?= $s['id']; ?>" <?= ($status_filter == 'belum') ? 'checked' : ''; ?> style="width:16px; height:16px; cursor:pointer;">
                                        </td>
                                        <td>
                                            <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($s['nama']); ?></div>
                                            <small class="text-muted d-flex align-items-center" style="font-size: 10px;">
                                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-key"></i></span> NIS: <?= htmlspecialchars($s['nis'] ?? '-'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div style="background: <?= $style[0]; ?>; color: white; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; font-weight: 700; font-size: 11px;">
                                                <i class="fi <?= $style[1]; ?> mr-1"></i> <?= $rata; ?>
                                            </div>
                                        </td>
                                        <td class="text-right" style="padding-right: 18px !important;">
                                            <?php if ($status_filter == 'sudah'): ?>
                                                <a href="batal_kenaikan.php?id=<?= $s['id']; ?>&id_kelas=<?= $target_id_kelas; ?>" data-nama="<?= htmlspecialchars($s['nama']); ?>" class="btn btn-danger rounded-pill btn-sm btn-batal d-inline-flex align-items-center" style="padding: 6px 14px; font-weight: 700; font-size: 11px; background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); border: none; gap: 6px;">
                                                    <span class="icon-badge icon-badge-sm" style="width: 15px; height: 15px; font-size: 8px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-undo"></i></span> Batal
                                                </a>
                                            <?php else: ?>
                                                <span class="badge-pending">
                                                    <i class="fi fi-rr-time-fast"></i> PENDING
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php
                                endwhile;
                            else:
                                ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted small">
                                        <span class="icon-badge badge-grad-blue mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                                        <div class="font-weight-bold mt-2">Tidak ada data siswa untuk kategori ini.</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($q && mysqli_num_rows($q) > 0): ?>
                    <?php if ($status_filter == 'belum'): ?>
                        <!-- ACTION BAR PROSES KENAIKAN MASSAL -->
                        <div class="action-bar">
                            <div class="d-flex align-items-center">
                                <span class="icon-badge badge-grad-blue mr-3" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                    <i class="fi fi-rr-check-circle"></i>
                                </span>
                                <div>
                                    <small class="text-muted d-block font-weight-bold" style="font-size: 10px;">SISWA TERPILIH</small>
                                    <h4 class="font-weight-bold m-0" style="color: #1B2559; font-size: 18px;"><span id="countCheck">0</span> <small style="font-size: 12px; color: #64748B;">Siswa siap naik ke <?= htmlspecialchars($nama_tujuan); ?></small></h4>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary rounded-pill px-4 font-weight-bold d-flex align-items-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 38px; font-size: 12px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); gap: 8px;">
                                <span class="icon-badge icon-badge-sm" style="width: 16px; height: 16px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-arrow-right"></i></span> PROSES KENAIKAN
                            </button>
                        </div>
                    <?php else: ?>
                        <!-- ACTION BAR BATAL KENAIKAN MASSAL -->
                        <div class="action-bar action-bar-danger">
                            <div class="d-flex align-items-center">
                                <span class="icon-badge badge-grad-red mr-3" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                    <i class="fi fi-rr-undo"></i>
                                </span>
                                <div>
                                    <small class="text-danger d-block font-weight-bold" style="font-size: 10px;">SISWA DIPILIH UNTUK DIBATALKAN</small>
                                    <h4 class="font-weight-bold m-0" style="color: #1B2559; font-size: 18px;"><span id="countCheck">0</span> <small style="font-size: 12px; color: #64748B;">Siswa dikembalikan ke <?= htmlspecialchars($d_k['nama_kelas'] ?? ''); ?></small></h4>
                                </div>
                            </div>
                            <button type="button" id="btnBatalMassal" class="btn btn-danger rounded-pill px-4 font-weight-bold d-flex align-items-center" style="background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); border: none; height: 38px; font-size: 12px; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3); gap: 8px;">
                                <span class="icon-badge icon-badge-sm" style="width: 16px; height: 16px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-undo"></i></span> BATALKAN TERPILIH
                            </button>
                        </div>
                    <?php endif; ?>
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
                    <i class="fi fi-rr-database ring-icon"></i>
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
            const checkedCount = document.querySelectorAll('.checkItem:checked').length;
            if (countCheck) {
                countCheck.textContent = checkedCount;
            }
            if (checkAll && checkItems.length > 0) {
                checkAll.checked = (checkedCount === checkItems.length);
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

        // KONFIRMASI BATAL MASSAL (CHECKBOX TERPILIH)
        const btnBatalMassal = document.getElementById('btnBatalMassal');
        if (btnBatalMassal) {
            btnBatalMassal.addEventListener('click', function() {
                const jmlTerpilih = document.querySelectorAll('.checkItem:checked').length;
                if (jmlTerpilih === 0) {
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
                            <p class="err-text">Silakan centang minimal <b style="color:#EF4444;">satu siswa</b> terlebih dahulu untuk dibatalkan.</p>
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
                            .delete-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18); }
                            .delete-icon-box i { font-size: 30px; color: #EF4444 !important; line-height: 1; }
                            .delete-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                            .delete-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                            .btn-delete-confirm { background: linear-gradient(135deg, #EF4444, #DC2626) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important; cursor: pointer !important; }
                            .btn-delete-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer !important; }
                        </style>
                        <div class="delete-icon-box"><i class="fi fi-rr-undo"></i></div>
                        <div class="delete-title">Batalkan ${jmlTerpilih} Siswa?</div>
                        <p class="delete-text">Sebanyak <b style="color: #1E293B;">${jmlTerpilih} siswa terpilih</b> akan dikembalikan ke kelas asal.</p>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan',
                    cancelButtonText: 'Batal',
                    customClass: {
                        confirmButton: 'btn-delete-confirm',
                        cancelButton: 'btn-delete-cancel'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('formKenaikan').submit();
                    }
                });
            });
        }

        // KONFIRMASI BATAL SATUAN PER BARIS
        document.querySelectorAll('.btn-batal').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const href = this.getAttribute('href');
                const nama = this.getAttribute('data-nama') || 'siswa ini';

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
                        <div class="delete-icon-box"><i class="fi fi-rr-undo"></i></div>
                        <div class="delete-title">Batalkan Kenaikan Kelas?</div>
                        <p class="delete-text">Data <b style="color: #1E293B;">${nama}</b> akan dikembalikan ke kelas asal.</p>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan',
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

        // NOTIFIKASI SUKSES (PERSIS HALAMAN GURU & SISWA)
        <?php if ($pesan_sukses): ?>
            showActionSpinner("Memproses Data", "Menyinkronkan ke database...", function() {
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
                        <div class="alert-green-title">Aksi Berhasil!</div>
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
                });
            });
        <?php endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>