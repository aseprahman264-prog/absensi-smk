<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- LOGIKA KEAMANAN & INPUT ---
$id_kelas    = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$tgl_pilihan = isset($_GET['tanggal']) ? mysqli_real_escape_string($conn, $_GET['tanggal']) : date('Y-m-d');

// 2. CEK JADWAL ABSENSI & KONDISI EXPIRED / TUTUP DARI DATABASE
$hari_map = [
    'Sunday'    => 'Minggu',
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu'
];
$hari_pilihan = $hari_map[date('l', strtotime($tgl_pilihan))];
$time_now     = date('H:i:s');

// Ambil jam_terlambat dari database
$q_jadwal = mysqli_query($conn, "SELECT jam_terlambat FROM jadwal_absensi WHERE LOWER(hari) = LOWER('$hari_pilihan')");
$d_jadwal = mysqli_fetch_assoc($q_jadwal);
$jam_terlambat = $d_jadwal ? $d_jadwal['jam_terlambat'] : '07:15:00';

// Ambil status absensi global dari database
$q_setting = mysqli_query($conn, "SELECT status_absensi FROM setting_absensi WHERE id = 1");
$d_setting = mysqli_fetch_assoc($q_setting);
$status_absensi_db = $d_setting ? $d_setting['status_absensi'] : 'buka';

// KONDISI AUTO LOCK / ALPA KETIKA MELEBIHI BATAS WAKTU (Jika mengecek tanggal hari ini)
$is_today = ($tgl_pilihan === date('Y-m-d'));
$is_expired_or_closed = $is_today && ($time_now > $jam_terlambat || $status_absensi_db === 'tutup');

// Format tanggal Indonesia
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

$tgl_split = explode('-', $tgl_pilihan);
$tgl_format_indo = (count($tgl_split) === 3) ? $tgl_split[2] . ' ' . $bulan_indo[$tgl_split[1]] . ' ' . $tgl_split[0] : $tgl_pilihan;

// --- LOGIKA HELPER KELAS ---
function getCardGradients(int $index): array
{
    $palettes = [
        ['#3B82F6', '#1D4ED8', 'rgba(59, 130, 246, 0.25)'],
        ['#10B981', '#059669', 'rgba(16, 185, 129, 0.25)'],
        ['#7A52F4', '#9E7BFF', 'rgba(122, 82, 244, 0.25)'],
        ['#FF9100', '#FF6D00', 'rgba(255, 145, 0, 0.25)'],
        ['#00C6FF', '#0072FF', 'rgba(0, 198, 255, 0.25)'],
        ['#EF4444', '#DC2626', 'rgba(239, 68, 68, 0.25)']
    ];
    return $palettes[$index % count($palettes)];
}

// --- QUERY UTAMA & STATISTIK BERDASARKAN KONDISI ---
$nama_kelas_aktif = '';
$query_tabel = null;
$query_kelas = null;

// Variabel Statistik Hero Card
$stat_total_siswa = 0;
$stat_hadir       = 0;
$stat_izin_sakit  = 0;
$stat_alpa_belum  = 0;

if (!empty($id_kelas)) {
    // 1. Ambil nama kelas untuk judul
    $res_kelas = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas'");
    $data_kelas = ($res_kelas) ? mysqli_fetch_array($res_kelas) : [];
    $nama_kelas_aktif = isset($data_kelas['nama_kelas']) ? $data_kelas['nama_kelas'] : 'Tidak Diketahui';

    // 2. QUERY DENGAN VIEW v_absensi_siswa UNTUK MEMBACA STATUS AUTO SINKRON DB
    $sql = "SELECT 
                s.id as id_siswa_db,
                s.nis, 
                s.nama, 
                s.foto,
                a.id_absensi,
                a.jam_masuk, 
                a.jam_pulang, 
                COALESCE(a.status_auto, a.status) AS status, 
                a.keterangan 
            FROM siswa s 
            LEFT JOIN v_absensi_siswa a ON TRIM(s.nis) = TRIM(a.nis) AND a.tanggal = '$tgl_pilihan'
            WHERE s.id_kelas = '$id_kelas' 
              AND (s.status = 'Aktif' OR s.status = 'aktif' OR s.status IS NULL)
            ORDER BY s.nama ASC";

    $query_tabel = mysqli_query($conn, $sql);

    // Hitung statistik khusus kelas terpilih
    $rows_siswa = [];
    if ($query_tabel && mysqli_num_rows($query_tabel) > 0) {
        while ($r = mysqli_fetch_assoc($query_tabel)) {
            $rows_siswa[] = $r;
            $stat_total_siswa++;
            $st = strtolower($r['status'] ?? '');
            if (!empty($r['id_absensi'])) {
                if (preg_match('/hadir|masuk|tepat|terlambat|pulang/i', $st)) {
                    $stat_hadir++;
                } elseif (preg_match('/izin|sakit|^i$|^s$/i', $st)) {
                    $stat_izin_sakit++;
                } else {
                    $stat_alpa_belum++;
                }
            } else {
                $stat_alpa_belum++;
            }
        }
    }
} else {
    // Tampilkan daftar kelas jika $id_kelas belum dipilih
    $query_kelas = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");

    // Statistik Global Hari Ini untuk Hero Card Awal
    $q_all_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE status = 'Aktif' OR status = 'aktif' OR status IS NULL");
    $stat_total_siswa = $q_all_siswa ? (mysqli_fetch_assoc($q_all_siswa)['total'] ?? 0) : 0;

    $q_all_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT nis) as total FROM v_absensi_siswa WHERE tanggal = '$tgl_pilihan' AND LOWER(COALESCE(status_auto, status)) REGEXP 'hadir|masuk|tepat|terlambat|pulang'");
    $stat_hadir = $q_all_hadir ? (mysqli_fetch_assoc($q_all_hadir)['total'] ?? 0) : 0;

    $q_all_is = mysqli_query($conn, "SELECT COUNT(DISTINCT nis) as total FROM v_absensi_siswa WHERE tanggal = '$tgl_pilihan' AND LOWER(COALESCE(status_auto, status)) REGEXP 'izin|sakit|^i$|^s$'");
    $stat_izin_sakit = $q_all_is ? (mysqli_fetch_assoc($q_all_is)['total'] ?? 0) : 0;

    $stat_alpa_belum = max(0, $stat_total_siswa - ($stat_hadir + $stat_izin_sakit));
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

    /* SYSTEM ICON BADGES */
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

    .badge-grad-purple {
        background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%) !important;
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    /* BAR KECIL RINGKASAN STATUS OPERASIONAL */
    .summary-status-box {
        background: #FFFFFF;
        border-radius: 14px;
        padding: 8px 16px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #E0E5F2;
        display: inline-flex;
        align-items: center;
        gap: 15px;
        font-size: 11px;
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

    .card-hero-purple {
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
        font-size: 10px;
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
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-time-check"></i></span>
                Monitoring Absensi Siswa
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                <?= empty($id_kelas) ? 'Pantau rekapitulasi kehadiran harian seluruh rombongan belajar' : 'Presensi Harian Kelas ' . htmlspecialchars($nama_kelas_aktif) . ' • ' . htmlspecialchars($tgl_format_indo); ?>
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <div class="summary-status-box mr-2">
                <span class="font-weight-bold text-dark"><i class="fi fi-rr-clock mr-1" style="color:#3B82F6;"></i> Batas Jam: <?= substr($jam_terlambat, 0, 5); ?> WIB</span>
                <span style="color: <?= $is_expired_or_closed ? '#EF4444' : '#10B981'; ?>; font-weight: 700;">
                    <i class="fi <?= $is_expired_or_closed ? 'fi-rr-lock' : 'fi-rr-unlock'; ?> mr-1"></i>
                    <?= $is_expired_or_closed ? 'Sesi Terkunci' : 'Sesi Terbuka'; ?>
                </span>
            </div>

            <?php if (!empty($id_kelas)): ?>
                <a href="absensi_siswa.php?tanggal=<?= htmlspecialchars($tgl_pilihan); ?>" class="btn-luxury-back">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Pilih Kelas Lain
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK (HADIR, IZIN/SAKIT, ALPHA, TOTAL SISWA AKTIF) -->
    <div class="row mb-4">
        <!-- 1. SISWA HADIR -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Siswa Hadir</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_hadir); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub"><?= htmlspecialchars($tgl_format_indo); ?></span>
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
                <div class="hero-val"><?= number_format($stat_izin_sakit); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Keterangan Resmi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-info"></i> IZIN/SAKIT</span>
                </div>
            </a>
        </div>

        <!-- 3. ALPHA / BELUM TAPPING -->
        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-time-fast wm-icon"></i>
                <div class="hero-top-row">
                    <span>Alpha / Belum Hadir</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-time-fast"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_alpa_belum); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tanpa Keterangan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-exclamation"></i> ALPHA</span>
                </div>
            </a>
        </div>

        <!-- 4. TOTAL SISWA AKTIF -->
        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-purple">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Siswa Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_total_siswa); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub"><?= empty($id_kelas) ? 'Seluruh Rombel' : 'Kelas ' . htmlspecialchars($nama_kelas_aktif); ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-graduation-cap"></i> AKTIF</span>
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
                Pilih kelas untuk melihat detail presensi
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
                        <a href="?id_kelas=<?= $idk; ?>&tanggal=<?= $tgl_pilihan; ?>" class="class-card-lux" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                            <div class="text-wm-kelas"><?= strtoupper($k['nama_kelas']) ?></div>
                            <i class="fi fi-rr-building icon-bg-wm"></i>

                            <div style="position: relative; z-index: 2;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                        <i class="fi fi-rr-building"></i>
                                    </span>
                                    <span class="badge-gradient-kelas">
                                        <span class="icon-badge icon-badge-sm badge-grad-purple mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-user"></i></span>
                                        <?= $count_row['total']; ?> SISWA
                                    </span>
                                </div>

                                <h3 class="font-weight-bold mb-2" style="color: white; font-size: 22px; text-shadow: 0 2px 4px rgba(0,0,0,0.1);"><?= htmlspecialchars($k['nama_kelas']); ?></h3>

                                <p class="small mb-4 d-flex align-items-center" style="font-size: 11px; color: rgba(255,255,255,0.9);">
                                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-shield-check"></i></span> Wali Kelas: <?= htmlspecialchars($walas); ?>
                                </p>

                                <div class="d-flex justify-content-between align-items-center mt-auto pt-3" style="border-top: 1px dashed rgba(255,255,255,0.3);">
                                    <span class="font-weight-bold" style="font-size: 11px; color: white;">Buka Presensi Kelas</span>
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
                    <span class="icon-badge badge-grad-purple mb-2" style="width: 45px; height: 45px; font-size: 20px; border-radius: 14px;">
                        <i class="fi fi-rr-cross-small"></i>
                    </span>
                    <p class="text-muted font-weight-bold small m-0 mt-2">Belum ada kelas yang terdaftar.</p>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- PEMBATAS SECTION JUDUL DETAIL PRESENSI KELAS -->
        <div class="d-flex justify-content-between align-items-center mb-3 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-list-check"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Daftar Presensi Siswa Kelas <?= htmlspecialchars($nama_kelas_aktif); ?></h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Filter tanggal untuk melihat riwayat presensi
            </span>
        </div>

        <!-- FILTER TANGGAL -->
        <div class="filter-wrapper mb-4 reveal">
            <form method="GET" class="row align-items-center form-row">
                <input type="hidden" name="id_kelas" value="<?= htmlspecialchars($id_kelas); ?>">

                <div class="col-md-9 my-1">
                    <div class="filter-box-luxury w-100">
                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-calendar"></i></span>
                        <input type="date" name="tanggal" value="<?= htmlspecialchars($tgl_pilihan); ?>" class="form-control border-0 bg-transparent font-weight-bold text-dark p-0 shadow-none" style="font-size: 12px; outline: none;">
                    </div>
                </div>

                <div class="col-md-3 my-1">
                    <button type="submit" class="btn btn-primary rounded-pill font-weight-bold w-100 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 38px; font-size: 12px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); gap: 6px;">
                        <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 14px; height: 14px; font-size: 8px; background: rgba(255,255,255,0.25);"><i class="fi fi-rr-search"></i></span> Tampilkan Data
                    </button>
                </div>
            </form>
        </div>

        <!-- TABEL DATA PRESENSI SISWA -->
        <div class="table-card reveal">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 12px;">
                    <thead>
                        <tr class="text-muted uppercase" style="background: #F9FAFD; letter-spacing: 0.5px; font-size: 11px;">
                            <th class="border-0 py-3 pl-3">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Profil Siswa
                            </th>
                            <th class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-time-fast"></i></span> Jam Masuk
                            </th>
                            <th class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-purple mr-1"><i class="fi fi-rr-time-check"></i></span> Jam Pulang
                            </th>
                            <th class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-stats"></i></span> Status Presensi
                            </th>
                            <th class="border-0 py-3 text-center pr-3">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-document"></i></span> Keterangan
                            </th>
                        </tr>
                    </thead>
                    <tbody style="color: #1B2559; font-weight: 500;">
                        <?php
                        if (!empty($rows_siswa)):
                            foreach ($rows_siswa as $row):
                                $has_data = !empty($row['id_absensi']);
                                $raw_status = !empty($row['status']) ? strtolower($row['status']) : '';

                                // PENENTUAN STATUS DENGAN KUNCIAN AUTO ALPA JIKA MELEBIHI WAKTU
                                if ($has_data) {
                                    $display_status = strtoupper($row['status']);
                                    if (strpos($raw_status, 'terlambat') !== false) {
                                        $badge_class = 'badge-grad-orange';
                                    } elseif (in_array($raw_status, ['hadir', 'masuk', 'tepat waktu', 'masuk tepat waktu', 'pulang', 'berhasil pulang', 'hadir tepat waktu'])) {
                                        $badge_class = 'badge-grad-green';
                                    } elseif (in_array($raw_status, ['izin', 'i'])) {
                                        $badge_class = 'badge-grad-cyan';
                                    } elseif (in_array($raw_status, ['sakit', 's'])) {
                                        $badge_class = 'badge-grad-orange';
                                    } else {
                                        $badge_class = 'badge-grad-red';
                                    }
                                } else {
                                    // BILA BELUM PRESENSI & MELEWATI BATAS WAKTU / SISTEM TUTUP -> OTOMATIS ALPA LOCKED
                                    if ($is_expired_or_closed) {
                                        $display_status = 'ALPA (AUTO LOCKED)';
                                        $badge_class = 'badge-grad-red';
                                    } else {
                                        $display_status = 'BELUM PRESENSI';
                                        $badge_class = 'badge-grad-purple';
                                    }
                                }

                                $nama_foto = $row['foto'] ?? '';
                                $path_foto = "../../assets/img/siswa/" . $nama_foto;
                                $img_src = (!empty($nama_foto) && file_exists($path_foto)) ? $path_foto : "https://ui-avatars.com/api/?name=" . urlencode($row['nama']) . "&background=3B82F6&color=fff&bold=true";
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
                                    <td class="py-3 text-center font-weight-bold" style="color: #10B981;">
                                        <?= (!empty($row['jam_masuk']) && $row['jam_masuk'] != '00:00:00') ? date('H:i', strtotime($row['jam_masuk'])) : '-'; ?>
                                    </td>
                                    <td class="py-3 text-center font-weight-bold" style="color: #7A52F4;">
                                        <?= (!empty($row['jam_pulang']) && $row['jam_pulang'] != '00:00:00') ? date('H:i', strtotime($row['jam_pulang'])) : '-'; ?>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge-status-grad <?= $badge_class; ?>">
                                            <?php if ($has_data || $is_expired_or_closed): ?>
                                                <i class="fi fi-rr-lock" style="font-size: 9px;"></i>
                                            <?php endif; ?>
                                            <?= $display_status; ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-center pr-3 text-muted" style="font-size: 11px;">
                                        <?= !empty($row['keterangan']) ? htmlspecialchars($row['keterangan']) : '-'; ?>
                                    </td>
                                </tr>
                            <?php
                            endforeach;
                        else:
                            ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted small">Belum ada data siswa untuk kelas ini.</td>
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