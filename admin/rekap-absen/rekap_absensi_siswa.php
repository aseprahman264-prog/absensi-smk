<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- INISIALISASI VARIABEL DENGAN NILAI DEFAULT UNTUK MENCEGAH UNDEFINED WARNING ---
$query_kelas       = null;
$hadir_kumulatif   = 0;
$izin_kumulatif    = 0;
$alpa_kumulatif    = 0;
$persentase_kelas  = 0;
$stat_total_siswa  = 0;
$jml_laki_kelas    = 0;
$jml_perempuan_kls = 0;
$jml_total_kelas   = 0;
$data_rekap_array  = [];
$nama_kelas_aktif  = '';

// --- LOGIKA KEAMANAN & INPUT ---
$id_kelas      = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$bulan_pilihan = isset($_GET['bulan']) ? mysqli_real_escape_string($conn, $_GET['bulan']) : date('m');
$tahun_pilihan = isset($_GET['tahun']) ? mysqli_real_escape_string($conn, $_GET['tahun']) : date('Y');

$bulan_indo = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

// --- LOGIKA DATABASE (REKAP BULANAN VERSI RFID/QR SINKRON DB) ---
if (!empty($id_kelas)) {
    // 1. Ambil nama kelas untuk judul laporan
    $res_kelas = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas'");
    $data_kelas = ($res_kelas) ? mysqli_fetch_array($res_kelas) : [];
    $nama_kelas_aktif = isset($data_kelas['nama_kelas']) ? $data_kelas['nama_kelas'] : 'Tidak Diketahui';

    // 1b. Hitung Demografi Laki-laki, Perempuan & Total Siswa Aktif di Kelas Terpilih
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

    // 2. HITUNG HARI EFEKTIF SEKOLAH PADA BULAN TERPILIH
    $query_hari_efektif = "SELECT COUNT(DISTINCT tanggal) as hari_aktif 
                           FROM absensi_siswa 
                           WHERE id_kelas = '$id_kelas' 
                             AND MONTH(tanggal) = '$bulan_pilihan' 
                             AND YEAR(tanggal) = '$tahun_pilihan'";
    $res_hari = mysqli_query($conn, $query_hari_efektif);
    $row_hari = ($res_hari) ? mysqli_fetch_array($res_hari) : [];
    $total_hari_sekolah = isset($row_hari['hari_aktif']) ? (int)$row_hari['hari_aktif'] : 0;

    // 3. QUERY REKAP BULANAN PER SISWA (SINKRON DENGAN ALPA DI VIEW v_absensi_siswa)
    $sql_rekap = "SELECT 
                s.nama, 
                s.nis,
                s.foto,
                COUNT(DISTINCT CASE WHEN LOWER(COALESCE(a.status_auto, a.status)) REGEXP 'hadir|masuk|tepat|terlambat|ada' THEN a.tanggal END) as total_hadir,
                COUNT(DISTINCT CASE WHEN LOWER(COALESCE(a.status_auto, a.status)) REGEXP 'izin|sakit|^i$|^s$' THEN a.tanggal END) as total_izin_sakit,
                COUNT(DISTINCT CASE WHEN LOWER(COALESCE(a.status_auto, a.status)) REGEXP 'alpa|a|tanpa keterangan' THEN a.tanggal END) as total_alpa_db
              FROM siswa s
              LEFT JOIN v_absensi_siswa a ON TRIM(s.nis) = TRIM(a.nis) 
                AND a.id_kelas = '$id_kelas' 
                AND MONTH(a.tanggal) = '$bulan_pilihan' 
                AND YEAR(a.tanggal) = '$tahun_pilihan'
              WHERE s.id_kelas = '$id_kelas'
                AND (s.status = 'Aktif' OR s.status = 'aktif' OR s.status IS NULL)
              GROUP BY s.nis, s.nama, s.foto
              ORDER BY s.nama ASC";

    $query_tabel = mysqli_query($conn, $sql_rekap);

    $total_skor_persen = 0;
    $jml_siswa = 0;

    if ($query_tabel) {
        while ($row = mysqli_fetch_array($query_tabel)) {
            $hadir_siswa      = isset($row['total_hadir']) ? (int)$row['total_hadir'] : 0;
            $izin_sakit_siswa = isset($row['total_izin_sakit']) ? (int)$row['total_izin_sakit'] : 0;
            $alpa_db          = isset($row['total_alpa_db']) ? (int)$row['total_alpa_db'] : 0;

            $total_masuk_aktif = $hadir_siswa + $izin_sakit_siswa;
            $alpa_sisa         = $total_hari_sekolah - $total_masuk_aktif;
            if ($alpa_sisa < 0) $alpa_sisa = 0;

            $alpa_siswa = max($alpa_db, $alpa_sisa);

            $row['total_hari']       = $total_hari_sekolah;
            $row['total_hadir']      = $hadir_siswa;
            $row['total_izin_sakit'] = $izin_sakit_siswa;
            $row['total_alpa']       = $alpa_siswa;

            $data_rekap_array[] = $row;

            $hadir_kumulatif += $hadir_siswa;
            $izin_kumulatif  += $izin_sakit_siswa;
            $alpa_kumulatif  += $alpa_siswa;

            $persen_siswa = ($total_hari_sekolah > 0) ? ($total_masuk_aktif / $total_hari_sekolah) * 100 : 0;
            $total_skor_persen += $persen_siswa;

            $jml_siswa++;
        }
    }

    $persentase_kelas = ($jml_siswa > 0) ? round($total_skor_persen / $jml_siswa) : 0;
} else {
    $query_kelas = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");

    // Statistik Global Bulan Ini untuk 4 Hero Card Awal
    $q_all_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE status = 'Aktif' OR status = 'aktif' OR status IS NULL");
    $stat_total_siswa = $q_all_siswa ? (mysqli_fetch_assoc($q_all_siswa)['total'] ?? 0) : 0;

    $q_g_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT nis, tanggal) as total FROM v_absensi_siswa WHERE MONTH(tanggal) = '$bulan_pilihan' AND YEAR(tanggal) = '$tahun_pilihan' AND LOWER(COALESCE(status_auto, status)) REGEXP 'hadir|masuk|tepat|terlambat|ada'");
    $hadir_kumulatif = $q_g_hadir ? (mysqli_fetch_assoc($q_g_hadir)['total'] ?? 0) : 0;

    $q_g_izin = mysqli_query($conn, "SELECT COUNT(DISTINCT nis, tanggal) as total FROM v_absensi_siswa WHERE MONTH(tanggal) = '$bulan_pilihan' AND YEAR(tanggal) = '$tahun_pilihan' AND LOWER(COALESCE(status_auto, status)) REGEXP 'izin|sakit|^i$|^s$'");
    $izin_kumulatif = $q_g_izin ? (mysqli_fetch_assoc($q_g_izin)['total'] ?? 0) : 0;

    $q_g_alpa = mysqli_query($conn, "SELECT COUNT(DISTINCT nis, tanggal) as total FROM v_absensi_siswa WHERE MONTH(tanggal) = '$bulan_pilihan' AND YEAR(tanggal) = '$tahun_pilihan' AND LOWER(COALESCE(status_auto, status)) REGEXP 'alpa|^a$|tanpa keterangan'");
    $alpa_kumulatif = $q_g_alpa ? (mysqli_fetch_assoc($q_g_alpa)['total'] ?? 0) : 0;
}

// PALET KARTU ROMBEL TANPA WARNA UNGU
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

    .card-hero-blue {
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

    /* CARD ROMBEL KELAS */
    .class-card-lux {
        background: linear-gradient(135deg, var(--c1) 0%, var(--c2) 100%);
        border-radius: 24px;
        padding: 26px;
        display: flex;
        flex-direction: column;
        color: white !important;
        text-decoration: none !important;
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
        border: none;
        box-shadow: 0 10px 25px var(--glow);
        height: 100%;
        min-height: 190px;
    }

    .class-card-lux:hover {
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

    .text-wm-kelas {
        position: absolute;
        left: -10px;
        bottom: -10px;
        font-size: 60px;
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
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: white;
        padding: 4px 12px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 11px;
    }

    .badge-status-grad {
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 10.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .filter-wrapper {
        background: white;
        border-radius: 20px;
        padding: 15px 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        border: 1px solid #E0E5F2;
    }

    .filter-box-luxury {
        background: #F8FAFC;
        border-radius: 14px;
        padding: 7px 16px;
        border: 1.5px solid #E2E8F0;
        display: flex;
        align-items: center;
    }

    .select-minimal {
        border: none;
        background: transparent;
        font-weight: 700;
        color: #1B2559;
        font-size: 12px;
        outline: none !important;
    }

    .table-card {
        background: white;
        border-radius: 24px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
        overflow: hidden;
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

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER PAGE -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-stats"></i></span>
                Rekapitulasi Absensi Siswa
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                <?= empty($id_kelas) ? 'Pilih rombongan belajar untuk melihat laporan rekapitulasi presensi • Periode ' . $bulan_indo[$bulan_pilihan] . ' ' . $tahun_pilihan : 'Laporan Kehadiran Bulanan Kelas ' . htmlspecialchars($nama_kelas_aktif) . ' • ' . $bulan_indo[$bulan_pilihan] . ' ' . $tahun_pilihan; ?>
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <?php if (!empty($id_kelas)): ?>
                <!-- WIDGET RINGKASAN LAKI-LAKI, PEREMPUAN & TOTAL SISWA -->
                <div class="demo-summary-pill">
                    <span class="font-weight-bold" style="color: #1B2559;">
                        <i class="fi fi-rr-graduation-cap mr-1" style="color: #3B82F6;"></i> <?= htmlspecialchars($nama_kelas_aktif); ?>
                    </span>
                    <span class="demo-divider"></span>
                    <span class="font-weight-bold" style="color: #0284C7;" title="Siswa Laki-laki">
                        <i class="fi fi-rr-man-head mr-1"></i> L: <?= $jml_laki_kelas; ?>
                    </span>
                    <span class="demo-divider"></span>
                    <span class="font-weight-bold" style="color: #D97706;" title="Siswa Perempuan">
                        <i class="fi fi-rr-woman-head mr-1"></i> P: <?= $jml_perempuan_kls; ?>
                    </span>
                    <span class="demo-divider"></span>
                    <span class="font-weight-bold" style="color: #059669;" title="Total Siswa Aktif">
                        <i class="fi fi-rr-users-alt mr-1"></i> Total: <?= $jml_total_kelas; ?>
                    </span>
                </div>

                <a href="rekap_absensi_siswa.php?bulan=<?= htmlspecialchars($bulan_pilihan); ?>&tahun=<?= htmlspecialchars($tahun_pilihan); ?>" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Pilih Kelas Lain
                </a>
            <?php else: ?>
                <a href="rekap_main.php" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK -->
    <div class="row mb-4">
        <!-- 1. PRESENSI HADIR -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Presensi Hadir</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($hadir_kumulatif); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Total Siswa / Hari</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> HADIR</span>
                </div>
            </a>
        </div>

        <!-- 2. IZIN / SAKIT -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-document-signed wm-icon"></i>
                <div class="hero-top-row">
                    <span>Izin / Sakit</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-document-signed"></i></div>
                </div>
                <div class="hero-val"><?= number_format($izin_kumulatif); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Keterangan Resmi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-info"></i> IZIN/SAKIT</span>
                </div>
            </a>
        </div>

        <!-- 3. TOTAL ALPA -->
        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-cross-circle wm-icon"></i>
                <div class="hero-top-row">
                    <span><?= empty($id_kelas) ? 'Total Alpa Global' : 'Total Alpa Kelas'; ?></span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-cross-circle"></i></div>
                </div>
                <div class="hero-val"><?= number_format($alpa_kumulatif); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tanpa Keterangan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-exclamation"></i> ALPA</span>
                </div>
            </a>
        </div>

        <!-- 4. EFEKTIVITAS BELAJAR / TOTAL SISWA AKTIF -->
        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi <?= empty($id_kelas) ? 'fi-rr-users-alt' : 'fi-rr-chart-histogram'; ?> wm-icon"></i>
                <div class="hero-top-row">
                    <span><?= empty($id_kelas) ? 'Total Siswa Aktif' : 'Efektivitas Belajar'; ?></span>
                    <div class="hero-icon-circle"><i class="fi <?= empty($id_kelas) ? 'fi-rr-users-alt' : 'fi-rr-chart-histogram'; ?>"></i></div>
                </div>
                <div class="hero-val"><?= empty($id_kelas) ? number_format($stat_total_siswa) . '' : $persentase_kelas . '%'; ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub"><?= empty($id_kelas) ? 'Seluruh Rombel' : 'Rata-rata Kehadiran'; ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-badge-check"></i> <?= empty($id_kelas) ? 'AKTIF' : 'SKOR'; ?></span>
                </div>
            </a>
        </div>
    </div>

    <?php if (empty($id_kelas)): ?>
        <!-- PEMBATAS SECTION JUDUL DAFTAR ROMBONGAN BELAJAR -->
        <div class="d-flex justify-content-between align-items-center mb-3 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-apps"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Daftar Rombongan Belajar</h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Pilih kelas untuk membuka laporan bulanan
            </span>
        </div>

        <!-- DAFTAR CARD ROMBEL KELAS -->
        <div class="row">
            <?php
            $idx = 0;
            if ($query_kelas && mysqli_num_rows($query_kelas) > 0):
                while ($k = mysqli_fetch_array($query_kelas)):
                    $idk = $k['id_kelas'];
                    $walas = !empty($k['wali_kelas']) ? $k['wali_kelas'] : 'Belum Ditentukan';
                    $colors = getCardGradients($idx);

                    $count_sql = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$idk' AND (status = 'Aktif' OR status = 'aktif' OR status IS NULL)");
                    $count_row = mysqli_fetch_array($count_sql);
            ?>
                    <div class="col-xl-4 col-lg-6 mb-4 reveal">
                        <a href="?id_kelas=<?= $idk; ?>&bulan=<?= htmlspecialchars($bulan_pilihan); ?>&tahun=<?= htmlspecialchars($tahun_pilihan); ?>" class="class-card-lux" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                            <div class="text-wm-kelas">
                                <?= strtoupper($k['nama_kelas']) ?>
                            </div>

                            <i class="fi fi-rr-building icon-bg-wm"></i>

                            <div style="position: relative; z-index: 2;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                        <i class="fi fi-rr-building"></i>
                                    </span>
                                    <span class="badge-gradient-kelas">
                                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-user"></i></span>
                                        <?= $count_row['total']; ?> SISWA
                                    </span>
                                </div>

                                <h3 class="font-weight-bold mb-2" style="color: white; font-size: 22px; text-shadow: 0 2px 4px rgba(0,0,0,0.1);"><?= htmlspecialchars($k['nama_kelas']); ?></h3>

                                <p class="small mb-4 d-flex align-items-center" style="font-size: 11px; color: rgba(255,255,255,0.9);">
                                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-shield-check"></i></span> Wali Kelas: <?= htmlspecialchars($walas); ?>
                                </p>

                                <div class="d-flex justify-content-between align-items-center mt-auto pt-3" style="border-top: 1px dashed rgba(255,255,255,0.3);">
                                    <span class="font-weight-bold" style="font-size: 11px; color: white;">Buka Laporan Presensi</span>
                                    <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php
                    $idx++;
                endwhile;
            else:
                ?>
                <div class="col-12 text-center py-5">
                    <span class="icon-badge badge-grad-blue mb-2" style="width: 45px; height: 45px; font-size: 20px; border-radius: 14px;">
                        <i class="fi fi-rr-cross-small"></i>
                    </span>
                    <p class="text-muted font-weight-bold small m-0 mt-2">Belum ada kelas yang terdaftar.</p>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- PEMBATAS SECTION JUDUL DETAIL REKAPITULASI -->
        <div class="d-flex justify-content-between align-items-center mb-3 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-list-check"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Detail Rekapitulasi Kelas <?= htmlspecialchars($nama_kelas_aktif); ?></h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Hari Efektif Tercatat: <?= $total_hari_sekolah; ?> Hari
            </span>
        </div>

        <!-- FILTER BULAN & TAHUN + EXPORT PDF -->
        <div class="filter-wrapper mb-4 reveal">
            <form method="GET" class="row align-items-center form-row">
                <input type="hidden" name="id_kelas" value="<?= htmlspecialchars($id_kelas); ?>">

                <div class="col-md-4 my-1">
                    <div class="filter-box-luxury w-100">
                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-calendar"></i></span>
                        <select name="bulan" class="select-minimal w-100">
                            <?php foreach ($bulan_indo as $m => $name): ?>
                                <option value="<?= $m; ?>" <?= ($m == $bulan_pilihan) ? 'selected' : ''; ?>><?= $name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="col-md-3 my-1">
                    <div class="filter-box-luxury w-100">
                        <span class="icon-badge icon-badge-sm badge-grad-cyan mr-2"><i class="fi fi-rr-time-fast"></i></span>
                        <select name="tahun" class="select-minimal w-100">
                            <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                <option value="<?= $y; ?>" <?= ($y == $tahun_pilihan) ? 'selected' : ''; ?>><?= $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div class="col-md-2 my-1">
                    <button type="submit" class="btn btn-primary rounded-pill font-weight-bold w-100 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 36px; font-size: 12px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); gap: 6px;">
                        <span class="icon-badge icon-badge-sm" style="width: 15px; height: 15px; font-size: 8px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-search"></i></span> Filter
                    </button>
                </div>

                <div class="col-md-3 my-1 d-flex">
                    <a href="export_rekap_absensi_siswa_pdf.php?id_kelas=<?= $id_kelas; ?>&bulan=<?= $bulan_pilihan; ?>&tahun=<?= $tahun_pilihan; ?>" target="_blank" class="btn btn-danger rounded-pill font-weight-bold w-100 d-flex align-items-center justify-content-center text-decoration-none" style="background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); border: none; height: 36px; font-size: 12px; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3); gap: 6px;">
                        <span class="icon-badge icon-badge-sm" style="width: 16px; height: 16px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-file-pdf"></i></span> Cetak Laporan PDF
                    </a>
                </div>
            </form>
        </div>

        <!-- TABEL REKAPITULASI SISWA -->
        <div class="table-card reveal">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 12px;">
                    <thead>
                        <tr class="text-muted uppercase" style="background: #F9FAFD; letter-spacing: 0.5px; font-size: 11px;">
                            <th class="border-0 py-3 pl-3">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Profil Siswa
                            </th>
                            <th class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-check-circle"></i></span> Hadir
                            </th>
                            <th class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-document"></i></span> Izin / Sakit
                            </th>
                            <th class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-cross-circle"></i></span> Alpa
                            </th>
                            <th class="border-0 py-3 text-center pr-3" style="width: 220px;">
                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-stats"></i></span> Skor Kehadiran
                            </th>
                        </tr>
                    </thead>
                    <tbody style="color: #1B2559; font-weight: 500;">
                        <?php if (count($data_rekap_array) > 0): foreach ($data_rekap_array as $row):
                                $total_masuk = $row['total_hadir'] + $row['total_izin_sakit'];
                                $pct = ($row['total_hari'] > 0) ? round(($total_masuk / $row['total_hari']) * 100) : 0;
                                $bar_color = ($pct >= 90) ? '#10B981' : (($pct >= 75) ? '#3B82F6' : '#EF4444');

                                $nama_foto = $row['foto'] ?? '';
                                $path_foto = "../../assets/img/siswa/" . $nama_foto;

                                if (!empty($nama_foto) && file_exists($path_foto)) {
                                    $img_src = $path_foto;
                                } else {
                                    $img_src = "https://ui-avatars.com/api/?name=" . urlencode($row['nama']) . "&background=3B82F6&color=fff&bold=true";
                                }
                        ?>
                                <tr>
                                    <td class="py-3 pl-3">
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $img_src ?>" class="rounded-circle mr-3" width="36" height="36" style="box-shadow: 0 2px 6px rgba(59, 130, 246, 0.2); object-fit: cover;">
                                            <div>
                                                <p class="m-0 font-weight-bold" style="font-size: 12px; color: #1B2559;"><?= htmlspecialchars($row['nama']) ?></p>
                                                <small class="text-muted d-flex align-items-center" style="font-size: 10px;">
                                                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span> NIS: <?= htmlspecialchars($row['nis']) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge-status-grad badge-grad-green"><?= $row['total_hadir'] ?> Hari</span>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge-status-grad badge-grad-orange"><?= $row['total_izin_sakit'] ?> Hari</span>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge-status-grad badge-grad-red"><?= $row['total_alpa'] ?> Hari</span>
                                    </td>
                                    <td class="py-3 text-center pr-3">
                                        <div class="d-flex align-items-center justify-content-end">
                                            <div style="flex-grow: 1; margin-right: 12px;">
                                                <div class="d-flex justify-content-between mb-1" style="font-size: 10px; font-weight: 800; color: <?= $bar_color; ?>;">
                                                    <span>PROGRES</span><span><?= $pct; ?>%</span>
                                                </div>
                                                <div class="progress shadow-sm" style="height: 6px; border-radius: 10px; background: #E0E5F2; overflow: hidden;">
                                                    <div class="progress-bar" style="width: <?= $pct; ?>%; background-color: <?= $bar_color; ?>; border-radius: 10px;"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach;
                        else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted small">
                                    <span class="icon-badge badge-grad-blue mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                                    <div class="font-weight-bold mt-2">Belum ada data absensi untuk kelas dan periode terpilih.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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