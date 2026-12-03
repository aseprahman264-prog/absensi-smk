<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

$bulan_aktif = isset($_GET['bulan']) ? sprintf('%02d', (int)$_GET['bulan']) : date('m');
$tahun_aktif = isset($_GET['tahun']) ? (string)(int)$_GET['tahun'] : date('Y');
$cari        = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';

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

// PALET KARTU GURU TANPA WARNA UNGU
function getTeacherGradients(int $index): array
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

// Hitung jumlah masing-masing hari (Senin - Sabtu) dalam bulan & tahun aktif
$jumlah_hari_bulan = cal_days_in_month(CAL_GREGORIAN, (int)$bulan_aktif, (int)$tahun_aktif);
$hitung_hari_map = [
    'Senin'  => 0,
    'Selasa' => 0,
    'Rabu'   => 0,
    'Kamis'  => 0,
    'Jumat'  => 0,
    'Sabtu'  => 0
];
$day_num_to_indo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
for ($d = 1; $d <= $jumlah_hari_bulan; $d++) {
    $dow = (int)date('N', strtotime("$tahun_aktif-$bulan_aktif-" . sprintf('%02d', $d)));
    if (isset($day_num_to_indo[$dow])) {
        $hitung_hari_map[$day_num_to_indo[$dow]]++;
    }
}

// PROSES DATA & HITUNG RINGKASAN GLOBAL (TARGET JADWAL VS REALISASI RFID)
$where = !empty($cari) ? "WHERE g.nama LIKE '%$cari%' OR g.nip LIKE '%$cari%'" : "";
$sql = "SELECT g.* FROM guru g $where ORDER BY g.nama ASC";
$query_guru = mysqli_query($conn, $sql);

$data_payroll_guru        = [];
$total_anggaran_target    = 0;
$total_anggaran_realisasi = 0;
$total_jp_target_global   = 0;
$total_jp_aktual_global   = 0;
$total_hari_aktual_global = 0;
$guru_aktif_bulan         = 0;

if ($query_guru && mysqli_num_rows($query_guru) > 0) {
    while ($row = mysqli_fetch_array($query_guru)) {
        $nip  = (int)$row['nip'];
        $id_g = (int)$row['id'];

        $biaya_transport_per_hari = isset($row['transport']) ? (int)$row['transport'] : 0;
        $jabatan                  = isset($row['tunjangan_jabatan']) ? (int)$row['tunjangan_jabatan'] : 0;

        // =====================================================================
        // KONDISI 1: ESTIMASI PENUH / TARGET 1 BULAN SESUAI JADWAL MAPEL (100%)
        // =====================================================================
        $jp_target   = 0;
        $hari_target = 0;

        $q_jdw_guru = mysqli_query($conn, "SELECT j.hari, SUM(j.jumlah_jp) as jp_hari
            FROM jadwal j
            INNER JOIN mapel m ON j.id_mapel = m.id
            WHERE j.jenis = 'pelajaran'
              AND (m.id_guru = '$id_g' OR m.id_guru = '$nip')
            GROUP BY j.hari");

        if ($q_jdw_guru && mysqli_num_rows($q_jdw_guru) > 0) {
            while ($rj = mysqli_fetch_assoc($q_jdw_guru)) {
                $h_nama     = trim($rj['hari']);
                $jml_hari_d = $hitung_hari_map[$h_nama] ?? 0;

                $jp_target   += ((int)$rj['jp_hari'] * $jml_hari_d);
                $hari_target += $jml_hari_d; // 1 hari mengajar = 1x transport
            }
        }

        $gaji_pokok_target      = $jp_target * 9000;
        $total_transport_target = $hari_target * $biaya_transport_per_hari;
        $total_gaji_target      = $gaji_pokok_target + $total_transport_target + $jabatan;

        // =====================================================================
        // KONDISI 2: REALISASI BERJALAN / REAL-TIME DARI LOG RFID (absensi_guru)
        // =====================================================================
        // 2A. Jumlah hari guru tap RFID (status hadir/masuk/tepat/terlambat)
        $q_hari = mysqli_query($conn, "SELECT COUNT(DISTINCT tanggal) as jml_hari 
                                       FROM absensi_guru 
                                       WHERE (nip = '$nip' OR nip = '$id_g')
                                         AND LOWER(status) REGEXP 'hadir|masuk|tepat|terlambat' 
                                         AND MONTH(tanggal) = '$bulan_aktif'
                                         AND YEAR(tanggal) = '$tahun_aktif'");
        $data_hari   = $q_hari ? mysqli_fetch_assoc($q_hari) : [];
        $hari_aktual = (int)($data_hari['jml_hari'] ?? 0);

        // 2B. Jumlah JP yang benar-benar terlaksana pada hari guru tsb hadir RFID
        $q_aktual = mysqli_query($conn, "SELECT COALESCE(SUM(jdw.jp_harian), 0) as jp_real
            FROM (
                SELECT DISTINCT tanggal,
                    CASE DAYNAME(tanggal)
                        WHEN 'Monday' THEN 'Senin' WHEN 'Tuesday' THEN 'Selasa'
                        WHEN 'Wednesday' THEN 'Rabu' WHEN 'Thursday' THEN 'Kamis'
                        WHEN 'Friday' THEN 'Jumat' WHEN 'Saturday' THEN 'Sabtu'
                    END as nama_hari
                FROM absensi_guru
                WHERE (nip = '$nip' OR nip = '$id_g')
                  AND LOWER(status) REGEXP 'hadir|masuk|tepat|terlambat'
                  AND MONTH(tanggal) = '$bulan_aktif'
                  AND YEAR(tanggal) = '$tahun_aktif'
            ) a
            INNER JOIN (
                SELECT j.hari, SUM(j.jumlah_jp) as jp_harian
                FROM jadwal j
                INNER JOIN mapel m ON j.id_mapel = m.id
                WHERE j.jenis = 'pelajaran'
                  AND (m.id_guru = '$id_g' OR m.id_guru = '$nip')
                GROUP BY j.hari
            ) jdw ON jdw.hari = a.nama_hari");
        $data_jp   = $q_aktual ? mysqli_fetch_assoc($q_aktual) : [];
        $jp_aktual = (int)($data_jp['jp_real'] ?? 0);

        $gaji_pokok_aktual      = $jp_aktual * 9000;
        $total_transport_aktual = $hari_aktual * $biaya_transport_per_hari;
        $total_gaji_aktual      = $gaji_pokok_aktual + $total_transport_aktual + $jabatan;

        // =====================================================================
        // SELISIH / MINUS DARI TARGET BULANAN
        // =====================================================================
        $selisih_gaji = $total_gaji_aktual - $total_gaji_target; // Negatif (-) artinya minus / belum tercapai
        $selisih_jp   = $jp_aktual - $jp_target;

        $row['jp_target']              = $jp_target;
        $row['hari_target']            = $hari_target;
        $row['total_gaji_target']      = $total_gaji_target;

        $row['jp_aktual']              = $jp_aktual;
        $row['hari_aktual']            = $hari_aktual;
        $row['gaji_pokok_aktual']      = $gaji_pokok_aktual;
        $row['total_transport_aktual'] = $total_transport_aktual;
        $row['jabatan']                = $jabatan;
        $row['total_gaji_aktual']      = $total_gaji_aktual;

        $row['selisih_gaji']           = $selisih_gaji;
        $row['selisih_jp']             = $selisih_jp;

        $data_payroll_guru[] = $row;

        $total_anggaran_target    += $total_gaji_target;
        $total_anggaran_realisasi += $total_gaji_aktual;
        $total_jp_target_global   += $jp_target;
        $total_jp_aktual_global   += $jp_aktual;
        $total_hari_aktual_global += $hari_aktual;
        if ($hari_aktual > 0) {
            $guru_aktif_bulan++;
        }
    }
}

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

    .summary-period-pill {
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
        font-size: 20px;
        font-weight: 700;
        margin: 10px 0 4px 0;
        line-height: 1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 10.5px;
        opacity: 0.92;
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

    /* CARD GURU PAYROLL */
    .card-teacher-lux {
        background: linear-gradient(135deg, var(--c1) 0%, var(--c2) 100%);
        border-radius: 24px;
        padding: 22px;
        color: white !important;
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
        border: none;
        box-shadow: 0 10px 25px var(--glow);
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .card-teacher-lux:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 35px var(--glow);
        filter: brightness(1.04);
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

    .text-wm-status {
        position: absolute;
        left: -10px;
        bottom: -10px;
        font-size: 55px;
        font-weight: 900;
        color: #ffffff;
        opacity: 0.12;
        font-style: italic;
        z-index: 1;
        user-select: none;
        pointer-events: none;
        letter-spacing: -2px;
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

    .input-minimal {
        border: none;
        background: transparent;
        font-weight: 600;
        color: #1B2559;
        font-size: 12px;
        width: 100%;
        outline: none !important;
    }

    .glass-inner-box {
        background: rgba(255, 255, 255, 0.18);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.28);
        border-radius: 14px;
        padding: 11px 12px;
    }

    .badge-minus-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: rgba(15, 23, 42, 0.35);
        color: #FDE68A;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        border: 1px solid rgba(253, 230, 138, 0.35);
    }

    .badge-full-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: rgba(255, 255, 255, 0.24);
        color: #FFFFFF;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
    }

    .btn-slip-luxury {
        background: #FFFFFF !important;
        color: #1B2559 !important;
        height: 36px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 50px;
        border: none;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .btn-slip-luxury:hover {
        background: #F8FAFC !important;
        transform: translateY(-2px);
        color: #1D4ED8 !important;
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
                <span class="icon-badge badge-grad-green" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-user-time"></i></span>
                Payroll & Rekap Absensi Guru
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Perbandingan Estimasi Penuh (Jadwal) vs Realisasi Berjalan (RFID) • Periode <?= $bulan_indo[$bulan_aktif] . ' ' . $tahun_aktif; ?>
            </p>
        </div>

        <div>
            <div class="summary-period-pill">
                <span class="font-weight-bold text-dark">
                    <i class="fi fi-rr-calendar mr-1" style="color: #10B981;"></i> Periode: <?= $bulan_indo[$bulan_aktif] . ' ' . $tahun_aktif; ?>
                </span>
            </div>
        </div>
    </div>

    <!-- 4 CARDS HERO RINGKASAN PAYROLL -->
    <div class="row mb-4">
        <!-- 1. GAJI BERJALAN (REALISASI RFID) -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-wallet wm-icon"></i>
                <div class="hero-top-row">
                    <span>Gaji Berjalan (RFID)</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-wallet"></i></div>
                </div>
                <div class="hero-val">Rp <?= number_format($total_anggaran_realisasi, 0, ',', '.'); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Target Penuh: Rp <?= number_format($total_anggaran_target, 0, ',', '.'); ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> AKTUAL</span>
                </div>
            </a>
        </div>

        <!-- 2. SELISIH / MINUS ANGGARAN -->
        <?php $selisih_anggaran_global = $total_anggaran_realisasi - $total_anggaran_target; ?>
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-chart-line-down wm-icon"></i>
                <div class="hero-top-row">
                    <span>Selisih / Minus Bulanan</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-stats"></i></div>
                </div>
                <div class="hero-val">
                    <?= ($selisih_anggaran_global < 0) ? '- Rp ' . number_format(abs($selisih_anggaran_global), 0, ',', '.') : 'Rp 0'; ?>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Dari Total Estimasi Jadwal</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-calculator"></i> SELISIH</span>
                </div>
            </a>
        </div>

        <!-- 3. AKUMULASI JP AKTUAL VS TARGET -->
        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi fi-rr-book-open-cover wm-icon"></i>
                <div class="hero-top-row">
                    <span>JP Aktual / Target</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-book-open-cover"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_jp_aktual_global); ?> / <?= number_format($total_jp_target_global); ?> JP</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Hadir RFID vs Jadwal 1 Bulan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-time-fast"></i> JP</span>
                </div>
            </a>
        </div>

        <!-- 4. TOTAL HARI HADIR RFID & GURU AKTIF -->
        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Kehadiran RFID</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_hari_aktual_global); ?> Hari</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub"><?= $guru_aktif_bulan; ?> / <?= count($data_payroll_guru); ?> Guru Terdeteksi RFID</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-id-badge"></i> RFID</span>
                </div>
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="filter-wrapper mb-4 reveal">
        <form method="GET" class="row align-items-center form-row">
            <div class="col-lg-3 col-md-6 my-1">
                <div class="filter-box-luxury w-100">
                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-calendar"></i></span>
                    <select name="bulan" class="select-minimal w-100">
                        <?php foreach ($bulan_indo as $m => $name): ?>
                            <option value="<?= $m; ?>" <?= ($m == $bulan_aktif) ? 'selected' : ''; ?>><?= $name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 my-1">
                <div class="filter-box-luxury w-100">
                    <span class="icon-badge icon-badge-sm badge-grad-cyan mr-2"><i class="fi fi-rr-time-fast"></i></span>
                    <select name="tahun" class="select-minimal w-100">
                        <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                            <option value="<?= $y; ?>" <?= ($y == $tahun_aktif) ? 'selected' : ''; ?>><?= $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 my-1">
                <div class="filter-box-luxury w-100">
                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-2"><i class="fi fi-rr-search"></i></span>
                    <input type="text" name="cari" class="input-minimal" placeholder="Cari Nama Guru atau NIP..." value="<?= htmlspecialchars($cari); ?>" autocomplete="off">
                </div>
            </div>

            <div class="col-lg-3 col-md-6 my-1 d-flex" style="gap: 8px;">
                <button type="submit" class="btn btn-primary rounded-pill font-weight-bold flex-grow-1 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 36px; font-size: 12px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); gap: 6px;">
                    <span class="icon-badge icon-badge-sm" style="width: 15px; height: 15px; font-size: 8px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-filter"></i></span> Filter
                </button>

                <a href="cetak_rekap.php?bulan=<?= $bulan_aktif ?>&tahun=<?= $tahun_aktif ?>" target="_blank" class="btn btn-success rounded-pill font-weight-bold d-flex align-items-center justify-content-center text-decoration-none px-3" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); border: none; height: 36px; font-size: 12px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); gap: 6px; white-space: nowrap;">
                    <span class="icon-badge icon-badge-sm" style="width: 15px; height: 15px; font-size: 8px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-document"></i></span> Cetak Rekap
                </a>
            </div>
        </form>
    </div>

    <!-- PEMBATAS SECTION JUDUL DAFTAR PAYROLL GURU -->
    <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-money-check-edit"></i></span>
            <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Rincian Payroll: Target Jadwal vs Realisasi RFID</h6>
        </div>
        <span class="text-muted font-weight-bold" style="font-size: 11px;">
            Menampilkan <?= count($data_payroll_guru); ?> Tenaga Pendidik
        </span>
    </div>

    <!-- DAFTAR KARTU PAYROLL GURU -->
    <div class="row">
        <?php
        $idx = 0;
        if (count($data_payroll_guru) > 0) {
            foreach ($data_payroll_guru as $row) {
                $colors                 = getTeacherGradients($idx);
                $jp_target              = $row['jp_target'];
                $hari_target            = $row['hari_target'];
                $total_gaji_target      = $row['total_gaji_target'];

                $jp_aktual              = $row['jp_aktual'];
                $hari_aktual            = $row['hari_aktual'];
                $gaji_pokok_aktual      = $row['gaji_pokok_aktual'];
                $total_transport_aktual = $row['total_transport_aktual'];
                $jabatan                = $row['jabatan'];
                $total_gaji_aktual      = $row['total_gaji_aktual'];

                $selisih_gaji           = $row['selisih_gaji'];
                $selisih_jp             = $row['selisih_jp'];

                if ($hari_aktual == 0) {
                    $wm_status = "VACANT";
                } elseif ($selisih_gaji >= 0 && $jp_target > 0) {
                    $wm_status = "FULL 100%";
                } else {
                    $wm_status = "RUNNING";
                }

                $nama_foto = $row['foto'] ?? '';
                $path_foto = __DIR__ . "/../../assets/img/guru/" . $nama_foto;
                $url_foto  = "../../assets/img/guru/" . $nama_foto;

                if (!empty($nama_foto) && file_exists($path_foto)) {
                    $img_src = $url_foto;
                } else {
                    $img_src = "https://ui-avatars.com/api/?name=" . urlencode($row['nama']) . "&background=1D4ED8&color=fff&bold=true";
                }
        ?>
                <div class="col-xl-4 col-md-6 mb-4 reveal">
                    <div class="card-teacher-lux" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                        <div class="text-wm-status"><?= $wm_status ?></div>
                        <i class="fi fi-rr-user icon-bg-wm"></i>

                        <div style="position: relative; z-index: 2;" class="d-flex flex-column h-100">
                            <!-- PROFIL GURU -->
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?= $img_src ?>" class="rounded-circle mr-3" width="46" height="46" style="object-fit: cover; border: 2px solid rgba(255,255,255,0.85); box-shadow: 0 4px 10px rgba(0,0,0,0.15);">
                                <div class="overflow-hidden">
                                    <h5 class="mb-0 font-weight-bold text-white text-truncate" style="font-size: 15px;"><?= htmlspecialchars($row['nama']) ?></h5>
                                    <small style="color: rgba(255,255,255,0.85); font-size: 10px;">NIP: <?= htmlspecialchars($row['nip']) ?></small>
                                </div>
                            </div>

                            <!-- PERBANDINGAN JP & KEHADIRAN (AKTUAL RFID / TARGET JADWAL) -->
                            <div class="glass-inner-box d-flex justify-content-around mb-2">
                                <div class="text-center flex-grow-1 border-right" style="border-color: rgba(255,255,255,0.22) !important;">
                                    <small class="d-block font-weight-bold" style="font-size: 8.5px; color: rgba(255,255,255,0.85);">JP AKTUAL / TARGET</small>
                                    <span class="font-weight-bold text-white" style="font-size: 13px;"><?= number_format($jp_aktual) ?> / <?= number_format($jp_target) ?> JP</span>
                                </div>
                                <div class="text-center flex-grow-1">
                                    <small class="d-block font-weight-bold" style="font-size: 8.5px; color: rgba(255,255,255,0.85);">HADIR RFID / JADWAL</small>
                                    <span class="font-weight-bold text-white" style="font-size: 13px;"><?= $hari_aktual ?> / <?= $hari_target ?> Hari</span>
                                </div>
                            </div>

                            <!-- RINCIAN GAJI REALISASI BERJALAN -->
                            <div class="glass-inner-box mb-3" style="font-size: 11px;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span style="color: rgba(255,255,255,0.85);">Gaji Pokok (<?= $jp_aktual ?> JP)</span>
                                    <span class="font-weight-bold">Rp <?= number_format($gaji_pokok_aktual, 0, ',', '.') ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span style="color: rgba(255,255,255,0.85);">Transport (<?= $hari_aktual ?> Hari)</span>
                                    <span class="font-weight-bold">Rp <?= number_format($total_transport_aktual, 0, ',', '.') ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span style="color: rgba(255,255,255,0.85);">Tunjangan Jabatan</span>
                                    <span class="font-weight-bold">Rp <?= number_format($jabatan, 0, ',', '.') ?></span>
                                </div>
                                <div class="d-flex justify-content-between pt-1 mt-1" style="border-top: 1px dashed rgba(255,255,255,0.28);">
                                    <span style="color: rgba(255,255,255,0.9); font-weight: 600;">Estimasi Penuh (100%)</span>
                                    <span class="font-weight-bold">Rp <?= number_format($total_gaji_target, 0, ',', '.') ?></span>
                                </div>
                            </div>

                            <!-- TOTAL GAJI BERJALAN & STATUS MINUS -->
                            <div class="text-center mt-auto pt-1">
                                <p class="small mb-0 font-weight-bold" style="letter-spacing: 1.2px; font-size: 9px; color: rgba(255,255,255,0.88);">GAJI BERJALAN (REAL-TIME RFID)</p>
                                <h3 class="font-weight-bold mb-1 text-white" style="font-size: 1.55rem;">Rp <?= number_format($total_gaji_aktual, 0, ',', '.') ?></h3>

                                <?php if ($selisih_gaji < 0): ?>
                                    <div class="badge-minus-pill">
                                        <i class="fi fi-rr-arrow-trend-down"></i>
                                        <span>Minus: - Rp <?= number_format(abs($selisih_gaji), 0, ',', '.') ?> (<?= $selisih_jp ?> JP)</span>
                                    </div>
                                <?php elseif ($jp_target > 0): ?>
                                    <div class="badge-full-pill">
                                        <i class="fi fi-rr-check-circle"></i>
                                        <span>Target Bulanan Tercapai (100%)</span>
                                    </div>
                                <?php else: ?>
                                    <div class="badge-full-pill" style="opacity: 0.8;">
                                        <span>Belum Ada Jadwal Mengajar</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <a href="slip_gaji.php?id=<?= $row['id'] ?>&bulan=<?= $bulan_aktif ?>&tahun=<?= $tahun_aktif ?>" class="btn-slip-luxury mt-3">
                                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px;"><i class="fi fi-rr-eye"></i></span>
                                <span>Rincian Slip Gaji</span>
                            </a>
                        </div>
                    </div>
                </div>
        <?php
                $idx++;
            }
        } else {
            echo '<div class="col-12 text-center py-5 text-muted small">
                    <span class="icon-badge badge-grad-blue mb-2" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                    <div class="font-weight-bold mt-2">Belum ada data guru ditemukan.</div>
                  </div>';
        }
        ?>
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
            }, i * 80);
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>