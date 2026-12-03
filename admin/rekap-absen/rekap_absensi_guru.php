<?php

/** @var mysqli $conn */

session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

// 1. Logika Filter Waktu
$bulan_pilihan = isset($_GET['bulan']) ? mysqli_real_escape_string($conn, $_GET['bulan']) : date('m');
$tahun_pilihan = isset($_GET['tahun']) ? mysqli_real_escape_string($conn, $_GET['tahun']) : date('Y');

$bulan_indo = array(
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
);

// 2. QUERY REKAP PRESISI (Disesuaikan Kolom g.id & g.nip)
$query_rekap = "SELECT 
    g.id, g.nama, g.foto, g.nip, g.jabatan,
    
    -- 1. Hitung Berapa Hari Guru Ini Memiliki Jadwal Mengajar Rutin di Bulan Ini (Master Jadwal)
    (
        SELECT COUNT(DISTINCT DATE_ADD('$tahun_pilihan-$bulan_pilihan-01', INTERVAL seq.day DAY))
        FROM (
            SELECT a.N + b.N * 10 AS day
            FROM (SELECT 0 AS N UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
            CROSS JOIN (SELECT 0 AS N UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3) b
        ) seq
        JOIN mapel m_sub ON m_sub.id_guru = g.id
        JOIN jadwal j_sub ON j_sub.id_mapel = m_sub.id
        WHERE DATE_ADD('$tahun_pilihan-$bulan_pilihan-01', INTERVAL seq.day DAY) <= LAST_DAY('$tahun_pilihan-$bulan_pilihan-01')
          AND DAYNAME(DATE_ADD('$tahun_pilihan-$bulan_pilihan-01', INTERVAL seq.day DAY)) = 
              CASE j_sub.hari 
                  WHEN 'Senin' THEN 'Monday'
                  WHEN 'Selasa' THEN 'Tuesday'
                  WHEN 'Rabu' THEN 'Wednesday'
                  WHEN 'Kamis' THEN 'Thursday'
                  WHEN 'Jumat' THEN 'Friday'
                  WHEN 'Sabtu' THEN 'Saturday'
                  WHEN 'Minggu' THEN 'Sunday'
              END
    ) as total_hari_jadwal,
    
    -- 2. Hitung Status Presensi Unik dari View (Prioritas HADIR Mengunci ALPA)
    COUNT(DISTINCT CASE WHEN v.status_final = 'HADIR' THEN v.tanggal END) as jml_hadir,
    COUNT(DISTINCT CASE WHEN v.status_final = 'IZIN' THEN v.tanggal END) as jml_izin,
    COUNT(DISTINCT CASE WHEN v.status_final = 'ALPA' THEN v.tanggal END) as jml_alpa_db
    
    FROM guru g
    LEFT JOIN (
        -- Subquery: Kunci 1 NIP & 1 Tanggal Mengajar menjadi 1 Status Utama
        SELECT nip, tanggal, 
               CASE 
                   WHEN SUM(CASE WHEN LOWER(status_auto) REGEXP 'hadir|masuk|tepat|terlambat' THEN 1 ELSE 0 END) > 0 THEN 'HADIR'
                   WHEN SUM(CASE WHEN LOWER(status_auto) REGEXP 'izin|sakit|^i$|^s$' THEN 1 ELSE 0 END) > 0 THEN 'IZIN'
                   ELSE 'ALPA'
               END as status_final
        FROM v_absensi_guru
        WHERE MONTH(tanggal) = '$bulan_pilihan' AND YEAR(tanggal) = '$tahun_pilihan'
        GROUP BY nip, tanggal
    ) v ON TRIM(CAST(g.nip AS CHAR)) = TRIM(CAST(v.nip AS CHAR))
    GROUP BY g.id, g.nama, g.foto, g.nip, g.jabatan
    ORDER BY g.nama ASC";

$result_rekap = mysqli_query($conn, $query_rekap);
$total_guru = $result_rekap ? mysqli_num_rows($result_rekap) : 0;

// Array Penampung Data Bersih & Statistik Global
$data_rekap_guru = [];
$hadir_count = 0;
$izin_count  = 0;
$alpa_count  = 0;

if ($result_rekap && $total_guru > 0) {
    while ($row = mysqli_fetch_assoc($result_rekap)) {
        $h    = (int)($row['jml_hadir'] ?? 0);
        $i    = (int)($row['jml_izin'] ?? 0);
        $a_db = (int)($row['jml_alpa_db'] ?? 0);
        $t    = (int)($row['total_hari_jadwal'] ?? 0);

        if ($t > 0) {
            $alpa_sisa = $t - ($h + $i);
            if ($alpa_sisa < 0) $alpa_sisa = 0;

            // Kunci: Jika Hadir sudah memenuhi/melewati hari jadwal, Alpa PAKSA 0
            $alpa_final = ($h >= $t) ? 0 : (($a_db > 0) ? $a_db : $alpa_sisa);
            $persentase = round(($h / $t) * 100);
        } else {
            // Jika Guru memang tidak ada jadwal mengajar di tabel jadwal bulan ini
            $alpa_final = 0;
            $persentase = 100;
        }

        $row['h'] = $h;
        $row['i'] = $i;
        $row['a'] = $alpa_final;
        $row['p'] = $persentase;
        $row['t'] = $t;

        $data_rekap_guru[] = $row;

        $hadir_count += $h;
        $izin_count  += $i;
        $alpa_count  += $alpa_final;
    }
}

// 3. Efektivitas Kehadiran Global Guru
$total_jadwal_global = array_sum(array_column($data_rekap_guru, 't'));
$persentase_global   = ($total_jadwal_global > 0) ? round(($hadir_count / $total_jadwal_global) * 100) : 0;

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

    /* TABLE CARD & STYLING */
    .elite-card {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
        min-width: 800px;
    }

    .table-modern thead th {
        border: none !important;
        color: #64748B !important;
        font-size: 11px !important;
        letter-spacing: 0.5px;
        padding-bottom: 12px !important;
        text-transform: uppercase;
        white-space: nowrap;
        font-weight: 700;
    }

    .table-modern tbody tr {
        background: #F8FAFC;
        transition: all 0.3s ease;
        border-radius: 14px;
    }

    .table-modern tbody tr:hover {
        transform: translateY(-2px);
        background: #FFFFFF;
        box-shadow: 0 6px 18px rgba(59, 130, 246, 0.08);
    }

    .table-modern td {
        border: none !important;
        padding: 12px 18px !important;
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

    .form-control-minimal {
        width: auto !important;
        min-width: 125px;
        background: #FFFFFF !important;
        border: 1.5px solid #CBD5E1 !important;
        border-radius: 50px !important;
        padding: 5px 16px !important;
        height: 36px !important;
        font-size: 12px;
        font-weight: 700;
        color: #1B2559;
        outline: none;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
    }

    .form-control-minimal:focus {
        border-color: #3B82F6 !important;
    }

    .btn-luxury-action {
        height: 36px;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 700;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .btn-luxury-action:hover {
        transform: translateY(-2px);
    }

    .progress {
        height: 8px;
        border-radius: 50px;
        background: #E2E8F0;
        overflow: hidden;
    }

    .progress-bar {
        border-radius: 50px;
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER PAGE (1 BARIS RAPI) -->
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center mb-4" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-stats"></i></span>
                Rekapitulasi Presensi Guru
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Laporan evaluasi kedisiplinan dan kehadiran seluruh guru pengajar • Periode <?= $bulan_indo[$bulan_pilihan] . ' ' . $tahun_pilihan; ?>
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px; flex-shrink: 0;">
            <form method="GET" class="d-flex align-items-center m-0" style="gap: 8px;">
                <select name="bulan" class="form-control form-control-minimal">
                    <?php foreach ($bulan_indo as $m => $name): ?>
                        <option value="<?= $m; ?>" <?= ($m == $bulan_pilihan) ? 'selected' : ''; ?>><?= $name; ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="tahun" class="form-control form-control-minimal" style="min-width: 90px;">
                    <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                        <option value="<?= $y; ?>" <?= ($y == $tahun_pilihan) ? 'selected' : ''; ?>><?= $y; ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-luxury-action" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);">
                    <span class="icon-badge icon-badge-sm" style="width: 16px; height: 16px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-filter"></i></span> Terapkan
                </button>
            </form>

            <a href="export_rekap_absensi_guru_pdf.php?bulan=<?= $bulan_pilihan; ?>&tahun=<?= $tahun_pilihan; ?>" target="_blank" class="btn btn-light btn-luxury-action text-danger" style="background: #FFFFFF; border: 1px solid #FECACA; box-shadow: 0 2px 6px rgba(239, 68, 68, 0.08);">
                <span class="icon-badge icon-badge-sm badge-grad-red" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-file-pdf"></i></span> Export PDF
            </a>

            <a href="rekap_main.php" class="btn btn-light btn-luxury-action" style="background: #FFFFFF; color: #1B2559; border: 1px solid #CBD5E1; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);">
                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali
            </a>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK RINGKASAN -->
    <div class="row mb-4">
        <!-- 1. TOTAL HADIR GLOBAL -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Hadir Global</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($hadir_count); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Akumulasi Log Hadir</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> HADIR</span>
                </div>
            </a>
        </div>

        <!-- 2. TOTAL IZIN / SAKIT GLOBAL -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-document-signed wm-icon"></i>
                <div class="hero-top-row">
                    <span>Izin / Sakit Global</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-document-signed"></i></div>
                </div>
                <div class="hero-val"><?= number_format($izin_count); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Keterangan Resmi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-info"></i> IZIN/SAKIT</span>
                </div>
            </a>
        </div>

        <!-- 3. TOTAL ALPA GLOBAL -->
        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-cross-circle wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Alpa Global</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-cross-circle"></i></div>
                </div>
                <div class="hero-val"><?= number_format($alpa_count); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tanpa Keterangan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-exclamation"></i> ALPA</span>
                </div>
            </a>
        </div>

        <!-- 4. EFEKTIVITAS KEHADIRAN -->
        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi fi-rr-chart-histogram wm-icon"></i>
                <div class="hero-top-row">
                    <span>Efektivitas Hadir</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-chart-histogram"></i></div>
                </div>
                <div class="hero-val"><?= $persentase_global; ?>%</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Persentase Global</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-badge-check"></i> SKOR</span>
                </div>
            </a>
        </div>
    </div>

    <!-- PEMBATAS SECTION JUDUL TABEL -->
    <div class="d-flex justify-content-between align-items-center mb-3 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-list-check"></i></span>
            <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Detail Kehadiran Per Guru</h6>
        </div>
        <span class="text-muted font-weight-bold" style="font-size: 11px;">
            Periode: <?= $bulan_indo[$bulan_pilihan] . ' ' . $tahun_pilihan; ?>
        </span>
    </div>

    <!-- TABEL REKAPITULASI -->
    <div class="elite-card reveal">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-users-alt"></i></span>
                <div>
                    <h5 class="font-weight-bold m-0" style="color: #1B2559; font-size: 15px;">Laporan Presensi Tenaga Pendidik</h5>
                    <small class="text-muted" style="font-size: 11px;">Berdasarkan jadwal mengajar aktif di bulan terpilih</small>
                </div>
            </div>
            <span class="badge-status-grad badge-grad-blue" style="padding: 5px 14px; border-radius: 50px; font-weight: 700; font-size: 11px; display: inline-flex; align-items: center; gap: 5px;">
                <i class="fi fi-rr-user"></i> <?= $total_guru; ?> GURU TERDAFTAR
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
                <thead>
                    <tr>
                        <th style="padding-left: 18px !important;">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Tenaga Pendidik
                        </th>
                        <th class="text-center">Hadir</th>
                        <th class="text-center">Izin / Sakit</th>
                        <th class="text-center">Alpa</th>
                        <th class="text-right" style="padding-right: 18px !important; width: 200px;">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-shield-check"></i></span> Skor Disiplin
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data_rekap_guru) > 0): ?>
                        <?php foreach ($data_rekap_guru as $row):
                            $h    = $row['h'];
                            $i    = $row['i'];
                            $alpa = $row['a'];
                            $p    = $row['p'];
                            $t    = $row['t'];

                            if ($t == 0) {
                                $badge_grad = 'badge-grad-cyan';
                                $label = 'NO SCHEDULE';
                            } elseif ($p >= 90) {
                                $badge_grad = 'badge-grad-green';
                                $label = 'EXCELLENT';
                            } elseif ($p >= 75) {
                                $badge_grad = 'badge-grad-blue';
                                $label = 'STABLE';
                            } else {
                                $badge_grad = 'badge-grad-red';
                                $label = 'WARNING';
                            }
                        ?>
                            <tr>
                                <td style="padding-left: 18px !important;">
                                    <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($row['nama']); ?></div>
                                    <small class="text-muted d-flex align-items-center mt-1" style="font-size: 10px;">
                                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span> NIP: <?= htmlspecialchars($row['nip'] ?? '-'); ?>
                                    </small>
                                </td>
                                <td class="text-center font-weight-bold text-success"><?= $h; ?></td>
                                <td class="text-center font-weight-bold text-warning"><?= $i; ?></td>
                                <td class="text-center font-weight-bold text-danger"><?= $alpa; ?></td>
                                <td class="text-right" style="padding-right: 18px !important;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge-status-grad <?= $badge_grad; ?>" style="padding: 2px 8px; border-radius: 50px; font-weight: 800; font-size: 9px; display: inline-block;"><?= $label; ?></span>
                                        <span class="font-weight-bold small" style="color: #1B2559;"><?= $p; ?>%</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar <?= $badge_grad; ?>" style="width: <?= $p; ?>%;"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted small">
                                <span class="icon-badge badge-grad-blue mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                                <div class="font-weight-bold mt-2">Data rekapitulasi belum tersedia untuk periode ini.</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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

<?php include '../../includes/footer.php'; ?>