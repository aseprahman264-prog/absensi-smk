<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

$bulan_ini = date('m');
$tahun_ini = date('Y');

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

// STATISTIK RINGKASAN UNTUK 4 HERO CARD
$q_siswa = mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE status = 'Aktif' OR status = 'aktif' OR status IS NULL");
$total_siswa = $q_siswa ? (int)(mysqli_fetch_assoc($q_siswa)['total'] ?? 0) : 0;

$q_kelas = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kelas");
$total_kelas = $q_kelas ? (int)(mysqli_fetch_assoc($q_kelas)['total'] ?? 0) : 0;

$q_guru = mysqli_query($conn, "SELECT COUNT(*) AS total FROM guru");
$total_guru = $q_guru ? (int)(mysqli_fetch_assoc($q_guru)['total'] ?? 0) : 0;

$q_log_siswa = mysqli_query($conn, "SELECT COUNT(DISTINCT nis, tanggal) AS total FROM v_absensi_siswa WHERE MONTH(tanggal) = '$bulan_ini' AND YEAR(tanggal) = '$tahun_ini' AND LOWER(COALESCE(status_auto, status)) REGEXP 'hadir|masuk|tepat|terlambat|ada'");
$log_hadir_siswa = $q_log_siswa ? (int)(mysqli_fetch_assoc($q_log_siswa)['total'] ?? 0) : 0;

$q_log_guru = mysqli_query($conn, "SELECT COUNT(DISTINCT nip, tanggal) AS total FROM v_absensi_guru WHERE MONTH(tanggal) = '$bulan_ini' AND YEAR(tanggal) = '$tahun_ini' AND LOWER(status_auto) REGEXP 'hadir|masuk|tepat|terlambat'");
$log_hadir_guru = $q_log_guru ? (int)(mysqli_fetch_assoc($q_log_guru)['total'] ?? 0) : 0;

// PANGGIL TAMPILAN
include '../../includes/header.php';
include '../../includes/sidebar.php';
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

    /* BAR KECIL RINGKASAN PERIODE */
    .summary-period-box {
        background: #FFFFFF;
        border-radius: 50px;
        padding: 7px 16px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #E0E5F2;
        display: inline-flex;
        align-items: center;
        gap: 10px;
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

    /* GATE CARD MEWAH (2 KARTU UTAMA HUB) */
    .gate-card {
        background: #FFFFFF;
        border-radius: 26px;
        padding: 38px 32px;
        text-align: center;
        transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        border: 1px solid #E0E5F2;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.08);
        cursor: pointer;
        position: relative;
        overflow: hidden;
        height: 100%;
        text-decoration: none !important;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
    }

    .gate-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        transition: height 0.3s ease;
    }

    .gate-siswa::before {
        background: linear-gradient(90deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .gate-guru::before {
        background: linear-gradient(90deg, #10B981 0%, #059669 100%);
    }

    .gate-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 22px 45px rgba(59, 130, 246, 0.14);
    }

    .gate-guru:hover {
        box-shadow: 0 22px 45px rgba(16, 185, 129, 0.14);
    }

    .gate-wm {
        position: absolute;
        right: -18px;
        bottom: -22px;
        font-size: 135px;
        opacity: 0.05;
        pointer-events: none;
        transform: rotate(-10deg);
        transition: all 0.4s ease;
    }

    .gate-siswa .gate-wm {
        color: #1D4ED8;
    }

    .gate-guru .gate-wm {
        color: #059669;
    }

    .gate-card:hover .gate-wm {
        transform: scale(1.1) rotate(0deg);
        opacity: 0.09;
    }

    .gate-icon {
        width: 82px;
        height: 82px;
        border-radius: 22px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        font-size: 34px;
        color: white;
        transition: transform 0.35s ease;
        position: relative;
        z-index: 2;
    }

    .gate-card:hover .gate-icon {
        transform: scale(1.07);
    }

    .gate-siswa .gate-icon {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        box-shadow: 0 12px 24px rgba(59, 130, 246, 0.28);
    }

    .gate-guru .gate-icon {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        box-shadow: 0 12px 24px rgba(16, 185, 129, 0.28);
    }

    .gate-pill-meta {
        font-size: 10.5px;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 50px;
        margin-bottom: 14px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        position: relative;
        z-index: 2;
    }

    .gate-siswa .gate-pill-meta {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }

    .gate-guru .gate-pill-meta {
        background: #ECFDF5;
        color: #059669;
        border: 1px solid #A7F3D0;
    }

    .gate-card h3 {
        color: #1B2559;
        font-weight: 800;
        font-size: 21px;
        margin-bottom: 10px;
        position: relative;
        z-index: 2;
    }

    .gate-card p {
        color: #64748B;
        font-weight: 500;
        font-size: 12.5px;
        line-height: 1.6;
        margin-bottom: 24px;
        max-width: 340px;
        position: relative;
        z-index: 2;
    }

    .btn-enter {
        padding: 10px 24px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
        position: relative;
        z-index: 2;
    }

    .gate-siswa .btn-enter {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #DBEAFE;
    }

    .gate-guru .btn-enter {
        background: #ECFDF5;
        color: #059669;
        border: 1px solid #D1FAE5;
    }

    .gate-siswa:hover .btn-enter {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: #FFFFFF;
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
    }

    .gate-guru:hover .btn-enter {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF;
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.3);
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER PAGE -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-stats"></i></span>
                Rekapitulasi Absensi & Kehadiran
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Pusat laporan evaluasi kedisiplinan siswa dan tenaga pendidik
            </p>
        </div>

        <div>
            <div class="summary-period-box">
                <span class="font-weight-bold text-dark">
                    <i class="fi fi-rr-calendar mr-1" style="color: #3B82F6;"></i> Periode Aktif: <?= $bulan_indo[$bulan_ini] . ' ' . $tahun_ini; ?>
                </span>
            </div>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK GLOBAL -->
    <div class="row mb-4">
        <!-- 1. TOTAL SISWA AKTIF -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="rekap_absensi_siswa.php" class="card-hero card-hero-blue">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Siswa Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_siswa); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tersebar di <?= $total_kelas; ?> Rombel</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-graduation-cap"></i> SISWA</span>
                </div>
            </a>
        </div>

        <!-- 2. LOG HADIR SISWA BULAN INI -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="rekap_absensi_siswa.php" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Log Hadir Siswa</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($log_hadir_siswa); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Bulan <?= $bulan_indo[$bulan_ini]; ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> PRESENSI</span>
                </div>
            </a>
        </div>

        <!-- 3. TOTAL TENAGA PENDIDIK -->
        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="rekap_absensi_guru.php" class="card-hero card-hero-green">
                <i class="fi fi-rr-chalkboard-user wm-icon"></i>
                <div class="hero-top-row">
                    <span>Tenaga Pendidik</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-chalkboard-user"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_guru); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Guru Terdaftar Aktif</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-briefcase"></i> GURU</span>
                </div>
            </a>
        </div>

        <!-- 4. LOG HADIR GURU BULAN INI -->
        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="rekap_absensi_guru.php" class="card-hero card-hero-amber">
                <i class="fi fi-rr-time-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Log Hadir Guru</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-time-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($log_hadir_guru); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Bulan <?= $bulan_indo[$bulan_ini]; ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-badge-check"></i> PRESENSI</span>
                </div>
            </a>
        </div>
    </div>

    <!-- PEMBATAS SECTION JUDUL HUB -->
    <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-apps"></i></span>
            <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Pilih Kategori Laporan Rekapitulasi</h6>
        </div>
        <span class="text-muted font-weight-bold" style="font-size: 11px;">
            Klik kartu untuk membuka detail laporan & export PDF
        </span>
    </div>

    <!-- MAIN HUB CONTAINER (2 GATE CARDS) -->
    <div class="row justify-content-center py-2">
        <div class="col-lg-5 col-md-6 mb-4 reveal">
            <a href="rekap_absensi_siswa.php" class="gate-card gate-siswa">
                <i class="fi fi-rr-users gate-wm"></i>
                <div>
                    <div class="gate-icon">
                        <i class="fi fi-rr-users"></i>
                    </div>
                    <span class="gate-pill-meta">
                        <i class="fi fi-rr-building"></i> <?= $total_kelas; ?> Rombel • <?= number_format($total_siswa); ?> Siswa
                    </span>
                    <h3>Rekap Siswa</h3>
                    <p>Pantau kehadiran siswa per rombongan belajar, grafik kedisiplinan bulanan, dan cetak laporan PDF resmi.</p>
                </div>
                <div class="btn-enter">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-document"></i></span>
                    <span>Buka Laporan Siswa</span>
                    <i class="fi fi-rr-arrow-right" style="font-size: 11px;"></i>
                </div>
            </a>
        </div>

        <div class="col-lg-5 col-md-6 mb-4 reveal">
            <a href="rekap_absensi_guru.php" class="gate-card gate-guru">
                <i class="fi fi-rr-user-time gate-wm"></i>
                <div>
                    <div class="gate-icon">
                        <i class="fi fi-rr-user-time"></i>
                    </div>
                    <span class="gate-pill-meta">
                        <i class="fi fi-rr-chalkboard-user"></i> <?= number_format($total_guru); ?> Tenaga Pendidik
                    </span>
                    <h3>Rekap Guru</h3>
                    <p>Kelola rekapitulasi absensi tenaga pengajar sesuai jadwal mengajar, skor kedisiplinan, dan export PDF.</p>
                </div>
                <div class="btn-enter">
                    <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-document"></i></span>
                    <span>Buka Laporan Guru</span>
                    <i class="fi fi-rr-arrow-right" style="font-size: 11px;"></i>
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
            }, i * 120);
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>