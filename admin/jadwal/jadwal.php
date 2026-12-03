<?php
session_start();

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

date_default_timezone_set('Asia/Jakarta');
$current_time = date('H:i:s');
$hari_ini_real = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
][date('l')];

$id_kelas   = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : null;
$hari_aktif = isset($_GET['hari']) ? mysqli_real_escape_string($conn, $_GET['hari']) : $hari_ini_real;

// Hitung jumlah master slot jam untuk badge tombol
$q_jml_slot = mysqli_query($conn, "SELECT COUNT(*) as total FROM jam_pelajaran");
$total_master_jam = ($q_jml_slot) ? (mysqli_fetch_assoc($q_jml_slot)['total'] ?? 0) : 0;

$nk = null;
$total = 0;
$total_jp_hari_ini = 0;

if ($id_kelas) {
    $sql_kelas = "SELECT k.*, g.nama AS nama_guru, g.nip AS nip_guru 
                  FROM kelas k 
                  LEFT JOIN guru g ON (
                      TRIM(k.wali_kelas) = CAST(g.id AS CHAR) OR 
                      TRIM(k.wali_kelas) = TRIM(CAST(g.nip AS CHAR))
                  ) 
                  WHERE k.id_kelas = '$id_kelas'";

    $res_kelas = mysqli_query($conn, $sql_kelas);
    $nk = mysqli_fetch_assoc($res_kelas);

    $q_total = mysqli_query($conn, "SELECT COUNT(*) as total, SUM(jumlah_jp) as total_jp FROM jadwal WHERE id_kelas = '$id_kelas' AND hari = '$hari_aktif' AND COALESCE(jenis, 'pelajaran') = 'pelajaran'");
    if ($q_total) {
        $row_stat = mysqli_fetch_assoc($q_total);
        $total = $row_stat['total'] ?? 0;
        $total_jp_hari_ini = $row_stat['total_jp'] ?? 0;
    }
}

// HITUNG STATISTIK 4 CARD HERO
$res_tk = mysqli_query($conn, "SELECT COUNT(*) as total FROM kelas");
$total_kelas = ($res_tk) ? (mysqli_fetch_assoc($res_tk)['total'] ?? 0) : 0;

$res_tj = mysqli_query($conn, "SELECT COUNT(*) as jml_sesi, SUM(jumlah_jp) as total_jp FROM jadwal WHERE COALESCE(jenis, 'pelajaran') = 'pelajaran'");
$row_tj = ($res_tj) ? mysqli_fetch_assoc($res_tj) : [];
$total_sesi   = $row_tj['jml_sesi'] ?? 0;
$total_global = $row_tj['total_jp'] ?? 0;

$res_avg = ($total_kelas > 0) ? round($total_global / $total_kelas, 1) : 0;

$res_kk = mysqli_query($conn, "SELECT COUNT(*) as total FROM kelas k WHERE NOT EXISTS (SELECT 1 FROM jadwal j WHERE j.id_kelas = k.id_kelas)");
$kelas_kosong = ($res_kk) ? (mysqli_fetch_assoc($res_kk)['total'] ?? 0) : 0;

// LOGIKA CEK KEHADIRAN SEMUA GURU PENGAMPU REAL-TIME
$list_absen_guru = [];
if ($id_kelas && $hari_aktif) {
    $q_cek_absen = mysqli_query($conn, "SELECT 
            g.id AS id_guru,
            g.nama, 
            g.nip, 
            a.jam_masuk, 
            a.status,
            GROUP_CONCAT(m.nama_mapel ORDER BY j.jam_mulai ASC SEPARATOR ', ') AS daftar_mapel,
            MIN(j.jam_mulai) AS jam_awal
        FROM jadwal j 
        JOIN mapel m ON j.id_mapel = m.id 
        LEFT JOIN guru g ON (m.id_guru = g.id OR TRIM(m.id_guru) = TRIM(g.nip))
        LEFT JOIN absensi_guru a ON (TRIM(a.nip) = TRIM(g.nip) AND a.tanggal = CURDATE())
        WHERE j.id_kelas = '$id_kelas' AND j.hari = '$hari_aktif' AND COALESCE(j.jenis, 'pelajaran') = 'pelajaran'
        GROUP BY COALESCE(g.id, m.id), g.nama, g.nip, a.jam_masuk, a.status
        ORDER BY jam_awal ASC");

    if ($q_cek_absen) {
        while ($row_abs = mysqli_fetch_assoc($q_cek_absen)) {
            $list_absen_guru[] = $row_abs;
        }
    }
}

$edited_id   = $_SESSION['edited_id'] ?? null;
$sess_sukses = $_SESSION['sukses'] ?? null;
$sess_error  = $_SESSION['error'] ?? null;

unset($_SESSION['edited_id']);
unset($_SESSION['sukses']);
unset($_SESSION['error']);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<link rel="stylesheet" href="../../assets/css/luxury-jadwal.css">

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

    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 20px;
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
        box-shadow: 0 16px 32px rgba(67, 24, 255, 0.18);
    }

    .card-hero-purple {
        background: linear-gradient(135deg, #4318FF 0%, #6AD2FF 100%);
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

    .wm-icon {
        position: absolute;
        bottom: -12px;
        right: -12px;
        font-size: 85px;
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
        font-size: 13px;
        font-weight: 500;
        position: relative;
        z-index: 2;
    }

    .hero-icon-circle {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .hero-val {
        font-size: 24px;
        font-weight: 700;
        margin: 10px 0 2px 0;
        line-height: 1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 11px;
        opacity: 0.9;
        font-weight: 400;
        position: relative;
        z-index: 2;
    }

    .badge-luxury-trans {
        padding: 3px 9px;
        border-radius: 14px;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF !important;
        border: none;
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

    .btn-back-pill {
        height: 36px;
        font-size: 11.5px;
        border: 1px solid #E0E5F2;
        background: white;
        color: #64748B;
        font-weight: 700;
        border-radius: 50px;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .btn-back-pill:hover {
        background: #E2E8F0;
        color: #1E293B;
    }

    .btn-master-jam {
        background: linear-gradient(135deg, #4318FF 0%, #3B82F6 100%) !important;
        border: none !important;
        height: 36px;
        font-size: 12px;
        box-shadow: 0 4px 12px rgba(67, 24, 255, 0.25);
        color: #FFFFFF !important;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-master-jam:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(67, 24, 255, 0.35);
        color: #FFFFFF !important;
    }

    .btn-action-solid-edit {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: #3B82F6;
        color: white !important;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(59, 130, 246, 0.3);
        transition: all 0.2s ease;
    }

    .btn-action-solid-edit:hover {
        background: #1D4ED8;
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(59, 130, 246, 0.45);
    }

    .btn-action-solid-delete {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: #EF4444;
        color: white !important;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(239, 68, 68, 0.3);
        transition: all 0.2s ease;
    }

    .btn-action-solid-delete:hover {
        background: #DC2626;
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(239, 68, 68, 0.45);
    }

    .btn-tambah-jadwal {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
        border: none !important;
        height: 36px;
        font-size: 12px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        color: #FFFFFF !important;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-tambah-jadwal:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
        color: #FFFFFF !important;
    }

    .badge-today-pill {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF;
        font-size: 8.5px;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 10px;
        margin-left: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
    }

    .dot-live-green {
        width: 5px;
        height: 5px;
        background-color: #FFFFFF;
        border-radius: 50%;
        display: inline-block;
        animation: pulseDot 1.2s infinite alternate;
    }

    @keyframes pulseDot {
        0% {
            opacity: 0.4;
            transform: scale(0.8);
        }

        100% {
            opacity: 1;
            transform: scale(1.2);
        }
    }

    .highlight-edited-card {
        box-shadow: 0 0 0 2.5px #10B981, 0 10px 25px rgba(16, 185, 129, 0.25) !important;
        position: relative;
    }

    .badge-baru-diperbarui {
        background: #10B981;
        color: #FFFFFF;
        font-size: 9px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-left: 6px;
    }

    /* STYLING KHUSUS CARD JAM ISTIRAHAT / ISHOMA (PUTIH BERSIH) */
    .card-istirahat-luxury {
        background: #FFFFFF !important;
        border: 1.5px solid #E2E8F0 !important;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04) !important;
        color: #1E293B !important;
    }

    .card-istirahat-luxury.ishoma-live {
        background: #FFFFFF !important;
        border: 2px solid #10B981 !important;
        box-shadow: 0 10px 28px rgba(16, 185, 129, 0.14) !important;
        color: #1E293B !important;
    }

    .card-istirahat-luxury .time-badge-luxury {
        background: #F8FAFC !important;
        border: 1px solid #E2E8F0 !important;
        color: #1E293B !important;
    }

    .card-istirahat-luxury.ishoma-live .time-badge-luxury {
        background: #ECFDF5 !important;
        border: 1px solid #A7F3D0 !important;
        color: #065F46 !important;
    }

    .card-istirahat-luxury h5 {
        color: #1E293B !important;
    }

    .card-istirahat-luxury .info-sub-break {
        color: #64748B !important;
    }

    .card-istirahat-luxury .wm-luxury {
        color: rgba(148, 163, 184, 0.14) !important;
    }
</style>

<div class="main-content page-animated">
    <i class="mdi mdi-layers-outline bg-deco"></i>

    <?php if (!$id_kelas): ?>
        <!-- HEADER DAFTAR KELAS -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px; gap: 8px;">
                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-calendar"></i></span>
                    Manajemen Jadwal Pelajaran
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Pilih rombongan belajar untuk mengelola alokasi waktu mata pelajaran & jam istirahat
                </p>
            </div>

            <div>
                <a href="master_jam.php" class="btn btn-master-jam rounded-pill px-3 font-weight-bold">
                    <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-time-fast"></i></span>
                    Atur Master Jam
                    <span class="badge badge-light text-primary ml-1" style="border-radius: 20px; font-size: 10px; font-weight: 800;"><?= $total_master_jam ?> Slot</span>
                </a>
            </div>
        </div>

        <!-- 4 CARDS HERO -->
        <div class="row mb-4">
            <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-1">
                <a href="jadwal.php" class="card-hero card-hero-purple">
                    <i class="fi fi-rr-building wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Total Kelas</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($total_kelas) ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Rombongan Belajar</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> TOTAL</span>
                    </div>
                </a>
            </div>

            <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-2">
                <a href="rekap_jam_guru.php" class="card-hero card-hero-green" title="Klik untuk melihat rincian JP per Guru">
                    <i class="fi fi-rr-clock wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Total Jam</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-clock"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($total_global) ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">JP Per Minggu • Rincian Guru</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-time-fast"></i> ALOKASI</span>
                    </div>
                </a>
            </div>

            <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-3">
                <a href="#" class="card-hero card-hero-amber">
                    <i class="fi fi-rr-chart-line-up wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Rata-Rata JP</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-chart-line-up"></i></div>
                    </div>
                    <div class="hero-val"><?= $res_avg ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">JP Per Kelas</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-ruler-combined"></i> RATA-RATA</span>
                    </div>
                </a>
            </div>

            <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-4">
                <a href="#" class="card-hero card-hero-red">
                    <i class="fi fi-rr-calendar-exclamation wm-icon"></i>
                    <div class="hero-top-row">
                        <span>Jadwal Kosong</span>
                        <div class="hero-icon-circle"><i class="fi fi-rr-calendar-exclamation"></i></div>
                    </div>
                    <div class="hero-val"><?= number_format($kelas_kosong) ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="hero-sub">Belum Diatur</span>
                        <span class="badge-luxury-trans"><i class="fi fi-rr-exclamation"></i> KOSONG</span>
                    </div>
                </a>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4 mt-2 pb-2" style="border-bottom: 1.5px dashed #CBD5E1;">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-building"></i></span>
                <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Daftar Rombongan Belajar & Jadwal Kelas</h6>
            </div>
            <span class="text-muted font-weight-bold" style="font-size: 11px;">
                Pilih kartu kelas untuk mengelola alokasi waktu belajar
            </span>
        </div>

        <div class="row">
            <?php
            $sql = "SELECT k.*, (SELECT SUM(jumlah_jp) FROM jadwal WHERE id_kelas = k.id_kelas AND COALESCE(jenis, 'pelajaran') = 'pelajaran') as total_jp FROM kelas k";
            $q_kelas = mysqli_query($conn, $sql);
            $i = 1;

            $gradients = [
                'linear-gradient(135deg, #2563EB 0%, #3B82F6 100%)',
                'linear-gradient(135deg, #059669 0%, #10B981 100%)',
                'linear-gradient(135deg, #0891B2 0%, #06B6D4 100%)',
                'linear-gradient(135deg, #D97706 0%, #F59E0B 100%)',
                'linear-gradient(135deg, #1E40AF 0%, #3B82F6 100%)',
                'linear-gradient(135deg, #0D9488 0%, #14B8A6 100%)'
            ];
            $wm_icons = ['mdi-school', 'mdi-book-open-page-variant', 'mdi-laptop', 'mdi-compass-outline', 'mdi-atom', 'mdi-trophy-outline'];
            $top_icons = ['fi-rr-building', 'fi-rr-book-alt', 'fi-rr-laptop', 'fi-rr-navigation', 'fi-rr-graduation-cap', 'fi-rr-badge'];

            while ($k = mysqli_fetch_assoc($q_kelas)):
                $idx            = ($i - 1);
                $current_grad   = $gradients[$idx % count($gradients)];
                $current_wm     = $wm_icons[$idx % count($wm_icons)];
                $current_top    = $top_icons[$idx % count($top_icons)];
                $total_jp_kelas = $k['total_jp'] ?? 0;
                $delay_card     = number_format(0.1 + ($idx * 0.08), 2);
            ?>
                <div class="col-lg-4 col-md-6 mb-4" style="animation: slideUpFade 0.5s ease <?= $delay_card ?>s both;">
                    <a href="?id_kelas=<?= $k['id_kelas'] ?>" class="card-full-color" style="background: <?= $current_grad ?>;">
                        <div class="wm-full-color"><i class="mdi <?= $current_wm ?>"></i></div>
                        <div class="card-body-luxury">
                            <div class="icon-top d-flex align-items-center mb-2">
                                <span class="icon-badge badge-grad-blue mr-2" style="width: 38px; height: 38px; font-size: 18px; border-radius: 12px; background: rgba(255,255,255,0.25); backdrop-filter: blur(4px);">
                                    <i class="fi <?= $current_top ?>"></i>
                                </span>
                            </div>
                            <div class="content-bottom">
                                <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                                    <span class="badge-premium d-inline-flex align-items-center" style="gap: 4px;">
                                        <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-star"></i></span> JADWAL KELAS
                                    </span>
                                    <span class="badge-jp-pill d-inline-flex align-items-center" style="gap: 4px;">
                                        <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-clock"></i></span> <?= $total_jp_kelas ?> JP
                                    </span>
                                </div>
                                <h2 class="class-title"><?= htmlspecialchars($k['nama_kelas']) ?></h2>
                                <div class="glass-footer">
                                    <span class="d-flex align-items-center" style="gap: 6px;">
                                        <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-settings-sliders"></i></span> KELOLA JADWAL KELAS
                                    </span>
                                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php $i++;
            endwhile; ?>
        </div>

    <?php else: ?>
        <!-- HEADER DETAIL JADWAL KELAS -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap: 10px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                    <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-building"></i></span>
                    Jadwal Kelas <?= htmlspecialchars($nk['nama_kelas'] ?? '') ?>
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Kelola alokasi waktu belajar, pengampu, serta jam istirahat kelas <?= htmlspecialchars($nk['nama_kelas'] ?? '') ?>
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <a href="master_jam.php" class="btn btn-master-jam rounded-pill px-3 font-weight-bold" title="Kelola Daftar Slot Jam">
                    <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-time-fast"></i></span>
                    Master Jam
                </a>

                <a href="tambah_jadwal.php?id_kelas=<?= $id_kelas ?>&hari=<?= $hari_aktif ?>" class="btn btn-tambah-jadwal rounded-pill px-3 font-weight-bold">
                    <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-add"></i></span> Tambah Jadwal / Istirahat
                </a>

                <a href="jadwal.php" class="btn-back-pill">
                    <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-arrow-left"></i></span> Kembali
                </a>
            </div>
        </div>

        <!-- NAVIGASI HARI -->
        <div class="day-nav">
            <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h):
                $is_today = ($h == $hari_ini_real);
            ?>
                <a href="?id_kelas=<?= $id_kelas ?>&hari=<?= $h ?>" class="day-item d-inline-flex align-items-center justify-content-center <?= ($hari_aktif == $h) ? 'active' : '' ?>" style="gap: 6px;">
                    <?php if ($hari_aktif == $h): ?>
                        <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-calendar"></i></span>
                    <?php endif; ?>
                    <?= $h ?>
                    <?php if ($is_today): ?>
                        <span class="badge-today-pill">
                            <span class="dot-live-green"></span> Hari Ini
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php
        // Ambil agenda murni dari database sesuai urutan jam_mulai
        $q_list = mysqli_query($conn, "SELECT j.*, m.nama_mapel, g.nama as nama_guru FROM jadwal j 
                  LEFT JOIN mapel m ON j.id_mapel=m.id LEFT JOIN guru g ON m.id_guru=g.id 
                  WHERE j.id_kelas='$id_kelas' AND j.hari='$hari_aktif' ORDER BY j.jam_mulai ASC");

        $agenda_items = [];
        $active_break_info = null;

        if ($q_list) {
            while ($row = mysqli_fetch_assoc($q_list)) {
                $agenda_items[] = $row;

                // Cek apakah saat ini sedang berlangsung agenda istirahat yang memang diinput user
                if (
                    ($row['jenis'] ?? 'pelajaran') === 'istirahat' &&
                    $hari_aktif == $hari_ini_real &&
                    $current_time >= $row['jam_mulai'] &&
                    $current_time <= $row['jam_selesai']
                ) {
                    $active_break_info = $row;
                }
            }
        }
        ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="timeline-container">
                    <div class="timeline-line"></div>
                    <?php
                    if (!empty($agenda_items)):
                        $jam_ke_counter = 1;
                        foreach ($agenda_items as $r):
                            $jam_mulai      = $r['jam_mulai'];
                            $jam_selesai    = $r['jam_selesai'];
                            $is_istirahat   = (($r['jenis'] ?? 'pelajaran') === 'istirahat');
                            $is_edited      = ($edited_id && $r['id_jadwal'] == $edited_id);

                            if ($is_istirahat):
                                $judul_istirahat = !empty($r['keterangan']) ? $r['keterangan'] : 'Jam Istirahat';
                                $is_ishoma_label = (stripos($judul_istirahat, 'ishoma') !== false || stripos($judul_istirahat, 'dzuhur') !== false);
                                $durasi_menit    = max(0, round((strtotime($jam_selesai) - strtotime($jam_mulai)) / 60));
                                $is_break_live   = ($hari_aktif == $hari_ini_real && $current_time >= $jam_mulai && $current_time <= $jam_selesai);
                                $is_break_done   = ($hari_aktif == $hari_ini_real && $current_time > $jam_selesai);
                    ?>
                                <!-- CARD AGENDA JAM ISTIRAHAT (PUTIH BERSIH) -->
                                <div class="card-jadwal-luxury card-istirahat-luxury <?= $is_break_live ? 'ishoma-live' : '' ?> <?= $is_edited ? 'highlight-edited-card' : '' ?> reveal">
                                    <div class="wm-luxury"><?= $is_ishoma_label ? 'ISHOMA' : 'BREAK' ?></div>
                                    <div class="time-badge-luxury">
                                        <h4><?= substr($jam_mulai, 0, 5) ?></h4>
                                        <div class="jam-separator">S/D</div>
                                        <h4><?= substr($jam_selesai, 0, 5) ?></h4>
                                        <span class="jam-ke-badge d-inline-flex align-items-center justify-content-center" style="gap: 4px; background: <?= $is_break_live ? '#10B981' : '#F1F5F9' ?>; color: <?= $is_break_live ? '#FFFFFF' : '#475569' ?>;">
                                            <i class="fi fi-rr-mug-hot-alt" style="font-size: 9px;"></i> ISTIRAHAT
                                        </span>
                                    </div>
                                    <div class="info-mapel">
                                        <span class="status-badge shadow-sm" style="background: <?= $is_break_live ? '#ECFDF5' : '#F1F5F9' ?>; color: <?= $is_break_live ? '#059669' : '#64748B' ?>; border: 1px solid <?= $is_break_live ? '#A7F3D0' : '#E2E8F0' ?>;">
                                            <?php if ($is_break_live): ?>
                                                <span class="dot-live" style="background: #10B981"></span> SEDANG ISTIRAHAT
                                            <?php elseif ($is_break_done): ?>
                                                SELESAI ISTIRAHAT
                                            <?php else: ?>
                                                WAKTU ISTIRAHAT
                                            <?php endif; ?>
                                        </span>
                                        <h5 class="d-flex align-items-center" style="gap: 8px; font-weight: 800;">
                                            <span class="icon-badge icon-badge-sm <?= $is_break_live ? 'badge-grad-green' : 'badge-grad-blue' ?>" style="width: 20px; height: 20px; font-size: 10px;"><i class="fi fi-rr-mug-hot-alt"></i></span>
                                            <?= htmlspecialchars($judul_istirahat) ?>
                                            <?php if ($is_edited): ?>
                                                <span class="badge-baru-diperbarui"><i class="fi fi-rr-check" style="font-size: 8px;"></i> Baru Diperbarui</span>
                                            <?php endif; ?>
                                        </h5>
                                        <div class="d-flex small font-weight-bold info-sub-break" style="gap: 15px;">
                                            <span class="d-inline-flex align-items-center" style="gap: 4px;">
                                                <i class="fi fi-rr-hourglass-end"></i> Durasi <?= $durasi_menit ?> Menit
                                            </span>
                                            <span class="d-inline-flex align-items-center" style="gap: 4px;">
                                                <i class="fi fi-rr-bell"></i> Jeda Kegiatan Belajar Mengajar
                                            </span>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center" style="gap: 10px; z-index: 2;">
                                        <i class="mdi <?= $is_ishoma_label ? 'mdi-mosque' : 'mdi-coffee-outline' ?>" style="font-size: 38px; opacity: 0.16; color: #64748B;"></i>
                                        <div class="d-flex flex-column" style="gap: 8px;">
                                            <a href="edit_jadwal.php?id=<?= $r['id_jadwal'] ?>" class="btn-action-solid-edit" title="Edit Jam Istirahat">
                                                <i class="fi fi-rr-edit" style="font-size: 13px;"></i>
                                            </a>
                                            <button onclick="confirmDelete(<?= $r['id_jadwal'] ?>, '<?= addslashes(htmlspecialchars($judul_istirahat)) ?>')" class="btn-action-solid-delete" title="Hapus Jam Istirahat">
                                                <i class="fi fi-rr-trash" style="font-size: 13px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php
                            else:
                                $status_text = "";
                                $status_css = "";
                                $wm_text = "STUDY";
                                $card_class = "";
                                $icon_main = "mdi-book-open-variant";
                                $custom_grad = "grad-" . ($jam_ke_counter % 5 + 1);

                                if ($hari_aktif == $hari_ini_real) {
                                    if ($current_time > $jam_selesai) {
                                        $status_text = "Selesai";
                                        $status_css = "background: rgba(0,0,0,0.2); color: #fff;";
                                        $wm_text = "DONE";
                                        $card_class = "card-selesai";
                                        $icon_main = "mdi-check-decagram";
                                    } elseif ($current_time >= $jam_mulai && $current_time <= $jam_selesai) {
                                        $status_text = "Sedang Berlangsung";
                                        $status_css = "background: #fff; color: #059669;";
                                        $wm_text = "LIVE";
                                        $card_class = "card-berlangsung";
                                        $icon_main = "mdi-play-circle-outline";
                                        $custom_grad = "";
                                        $style_override = "background: linear-gradient(135deg, #059669, #10B981);";
                                    } else {
                                        $status_text = "Coming Soon";
                                        $status_css = "background: #fff; color: #EA580C;";
                                        $wm_text = "SOON";
                                        $icon_main = "mdi-timer-sand";
                                        $custom_grad = "";
                                        $style_override = "background: linear-gradient(135deg, #EA580C, #F59E0B);";
                                    }
                                } else {
                                    $status_text = "Terjadwal";
                                    $status_css = "background: rgba(255,255,255,0.2);";
                                    $style_override = "";
                                }
                            ?>
                                <!-- CARD MATA PELAJARAN -->
                                <div class="card-jadwal-luxury <?= $custom_grad ?> <?= $card_class ?> <?= $is_edited ? 'highlight-edited-card' : '' ?> reveal" style="<?= isset($style_override) ? $style_override : '' ?>">
                                    <div class="wm-luxury"><?= $wm_text ?></div>
                                    <div class="time-badge-luxury">
                                        <h4><?= substr($jam_mulai, 0, 5) ?></h4>
                                        <div class="jam-separator">S/D</div>
                                        <h4><?= substr($jam_selesai, 0, 5) ?></h4>
                                        <span class="jam-ke-badge d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-time-fast"></i></span> Jam Ke-<?= $jam_ke_counter ?>
                                        </span>
                                    </div>
                                    <div class="info-mapel">
                                        <span class="status-badge shadow-sm" style="<?= $status_css ?>">
                                            <?php if ($status_text == "Sedang Berlangsung") echo '<span class="dot-live" style="background: #059669"></span>'; ?>
                                            <?= $status_text ?>
                                        </span>
                                        <h5 class="d-flex align-items-center" style="gap: 8px; font-weight: <?= $is_edited ? '800' : '700' ?>;">
                                            <span class="icon-badge icon-badge-sm badge-grad-cyan" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-book-alt"></i></span>
                                            <?= htmlspecialchars($r['nama_mapel'] ?? '-') ?>
                                            <?php if ($is_edited): ?>
                                                <span class="badge-baru-diperbarui"><i class="fi fi-rr-check" style="font-size: 8px;"></i> Baru Diperbarui</span>
                                            <?php endif; ?>
                                        </h5>
                                        <div class="d-flex small font-weight-bold opacity-80" style="gap: 15px;">
                                            <span class="d-inline-flex align-items-center" style="gap: 4px;"><span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-user"></i></span> <?= htmlspecialchars($r['nama_guru'] ?? 'Belum Diatur') ?></span>
                                            <span class="d-inline-flex align-items-center" style="gap: 4px;"><span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-door-open"></i></span> <?= htmlspecialchars($r['ruangan']) ?></span>
                                            <span class="d-inline-flex align-items-center" style="gap: 4px;"><span class="icon-badge icon-badge-sm badge-grad-green" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-clock"></i></span> <?= $r['jumlah_jp'] ?> JP</span>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center" style="gap: 10px; z-index: 2;">
                                        <i class="mdi <?= $icon_main ?>" style="font-size: 38px; opacity: 0.25;"></i>
                                        <div class="d-flex flex-column" style="gap: 8px;">
                                            <a href="edit_jadwal.php?id=<?= $r['id_jadwal'] ?>" class="btn-action-solid-edit" title="Edit Jadwal">
                                                <i class="fi fi-rr-edit" style="font-size: 13px;"></i>
                                            </a>
                                            <button onclick="confirmDelete(<?= $r['id_jadwal'] ?>, '<?= addslashes(htmlspecialchars($r['nama_mapel'] ?? 'Jadwal')) ?>')" class="btn-action-solid-delete" title="Hapus Agenda">
                                                <i class="fi fi-rr-trash" style="font-size: 13px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                        <?php
                                $jam_ke_counter++;
                                unset($style_override);
                            endif;
                        endforeach;
                    else:
                        ?>
                        <div class="empty-state-box">
                            <img src="https://cdn-icons-png.flaticon.com/512/6598/6598519.png" width="100" style="opacity: 0.2;" alt="Empty">
                            <h5 class="text-muted mt-3 font-weight-bold">Belum ada agenda di hari <?= $hari_aktif ?></h5>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PAPAN INFORMASI SISI KANAN -->
            <div class="col-lg-4">
                <div class="side-info-card border-0 shadow-sm">
                    <div class="side-info-header" style="background: linear-gradient(135deg, #4318FF 0%, #3B82F6 100%);">
                        <div style="position: relative; z-index: 2;">
                            <h5 class="font-weight-bold mb-1 d-flex align-items-center" style="letter-spacing: 1px; color: #ffffff; font-size: 15px; gap: 8px;">
                                <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-info"></i></span> PAPAN INFORMASI KELAS
                            </h5>
                            <p class="small mb-0" style="color: rgba(255,255,255,0.85); font-size: 11px;">Rincian pengampu & statistik jadwal hari <?= $hari_aktif ?></p>
                        </div>
                        <i class="mdi mdi-view-dashboard-outline position-absolute side-info-wm"></i>
                    </div>

                    <div class="card-body p-4 side-info-body">
                        <?php if ($active_break_info): ?>
                            <!-- BANNER SAAT JADWAL ISTIRAHAT TERJADWAL SEDANG BERLANGSUNG -->
                            <div class="mb-3 p-3" style="background: #FFFFFF; border: 1.5px solid #10B981; border-radius: 14px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.08);">
                                <div class="d-flex align-items-center" style="gap: 10px;">
                                    <span class="icon-badge badge-grad-green" style="width: 32px; height: 32px; font-size: 14px;">
                                        <i class="fi fi-rr-mug-hot-alt"></i>
                                    </span>
                                    <div>
                                        <div style="font-size: 12.5px; font-weight: 800; color: #1E293B;">
                                            <?= htmlspecialchars(!empty($active_break_info['keterangan']) ? $active_break_info['keterangan'] : 'Sedang Jam Istirahat') ?>
                                        </div>
                                        <div style="font-size: 10.5px; color: #64748B; font-weight: 600;">
                                            Pukul <?= substr($active_break_info['jam_mulai'], 0, 5) ?> – <?= substr($active_break_info['jam_selesai'], 0, 5) ?> WIB
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="small font-weight-bold text-muted mb-2 d-block text-uppercase" style="letter-spacing: 0.5px;">Wali Kelas Pengampu</label>
                            <div class="d-flex align-items-center p-3 wali-box">
                                <div style="position: relative;">
                                    <div class="wali-avatar" style="background: linear-gradient(135deg, #3B82F6, #1D4ED8); color: white;">
                                        <i class="mdi mdi-account-tie-outline" style="font-size: 24px;"></i>
                                    </div>
                                    <div class="wali-online-dot"></div>
                                </div>

                                <div class="ml-3 overflow-hidden">
                                    <?php
                                    $namaWali = !empty($nk['nama_guru']) ? $nk['nama_guru'] : (!empty($nk['wali_kelas']) ? $nk['wali_kelas'] : 'Belum Ditentukan');
                                    ?>
                                    <span class="d-block font-weight-bold text-truncate" style="color: #1E293B; font-size: 13.5px;">
                                        <?= htmlspecialchars($namaWali) ?>
                                    </span>
                                    <div class="d-flex align-items-center mt-1">
                                        <span class="badge badge-soft-primary d-inline-flex align-items-center wali-badge" style="gap: 4px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-shield-check"></i></span> WALI KELAS
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-6">
                                <div class="p-3 text-center stat-box-mapel">
                                    <div class="mb-1 stat-icon-blue">
                                        <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-book-alt"></i></span>
                                    </div>
                                    <h4 class="font-weight-bold mb-0" style="color: #1E293B; font-size: 18px;">
                                        <?= $total ?>
                                    </h4>
                                    <small class="text-muted font-weight-bold" style="font-size: 8.5px; letter-spacing: 0.4px;">MAPEL HARI INI</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 text-center stat-box-status" style="background: #FFFBEB; border-color: #FDE68A;">
                                    <div class="mb-1 stat-icon-green">
                                        <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-clock"></i></span>
                                    </div>
                                    <h4 class="font-weight-bold mb-0" style="color: #D97706; font-size: 18px;">
                                        <?= $total_jp_hari_ini ?> <small style="font-size: 10px;">JP</small>
                                    </h4>
                                    <small class="text-muted font-weight-bold" style="font-size: 8.5px; letter-spacing: 0.4px;">TOTAL JAM (JP)</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="small font-weight-bold text-muted mb-0 text-uppercase" style="letter-spacing: 0.5px;">
                                    Kehadiran Guru Pengampu (<?= count($list_absen_guru) ?>)
                                </label>
                                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9.5px; border: 1px solid #E0E5F2;">
                                    <?= $hari_aktif ?>
                                </span>
                            </div>

                            <?php if (!empty($list_absen_guru)): ?>
                                <div class="d-flex flex-column" style="gap: 8px; max-height: 260px; overflow-y: auto; padding-right: 2px;">
                                    <?php foreach ($list_absen_guru as $ag):
                                        $is_present = (!empty($ag['jam_masuk']) && $ag['jam_masuk'] !== '00:00:00');
                                        $nama_pengampu_absen = !empty($ag['nama']) ? $ag['nama'] : 'Guru Belum Diatur';
                                        $mapel_diampu = !empty($ag['daftar_mapel']) ? $ag['daftar_mapel'] : '-';
                                        $jam_tap_text = $is_present ? "Tap: " . date('H:i', strtotime($ag['jam_masuk'])) : "Belum Absen / Tap";
                                        $status_label = $is_present ? "Hadir" : "Belum Tap";
                                        $status_bg    = $is_present ? "#10B981" : "#F59E0B";
                                    ?>
                                        <div class="presence-box" style="background: <?= $is_present ? '#F0FDF4' : '#FFFBEB' ?>; border: 1.5px solid <?= $is_present ? '#BBF7D0' : '#FDE68A' ?>; border-radius: 14px; padding: 10px 12px;">
                                            <div class="d-flex align-items-center justify-content-between" style="gap: 8px;">
                                                <div class="d-flex align-items-center overflow-hidden" style="gap: 10px;">
                                                    <span class="icon-badge icon-badge-sm <?= $is_present ? 'badge-grad-green' : 'badge-grad-orange' ?>" style="width: 26px; height: 26px; font-size: 11px;">
                                                        <i class="fi <?= $is_present ? 'fi-rr-user-check' : 'fi-rr-clock' ?>"></i>
                                                    </span>
                                                    <div class="overflow-hidden">
                                                        <span class="d-block font-weight-bold text-truncate" style="font-size: 12px; color: #1E293B;" title="<?= htmlspecialchars($nama_pengampu_absen) ?>">
                                                            <?= htmlspecialchars($nama_pengampu_absen) ?>
                                                        </span>
                                                        <small class="d-block text-muted text-truncate" style="font-size: 10px;" title="<?= htmlspecialchars($mapel_diampu) ?>">
                                                            <?= htmlspecialchars($mapel_diampu) ?> • <b><?= $jam_tap_text ?></b>
                                                        </small>
                                                    </div>
                                                </div>
                                                <span class="badge px-2 py-1 flex-shrink-0" style="border-radius: 8px; font-size: 9.5px; background: <?= $status_bg ?>; color: #FFFFFF;">
                                                    <?= $status_label ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="presence-box" style="background: #F8FAFC; border: 1.5px dashed #CBD5E1; border-radius: 14px; padding: 12px;">
                                    <small class="text-muted d-block text-center" style="font-size: 11px;">
                                        Belum ada guru pengampu terjadwal di hari <?= $hari_aktif ?>.
                                    </small>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="p-3 sync-box" style="background: linear-gradient(135deg, #1E293B, #0F172A); border-radius: 14px;">
                            <div class="d-flex align-items-start position-relative" style="z-index: 2; gap: 8px;">
                                <div class="sync-icon-bg">
                                    <span class="icon-badge icon-badge-sm badge-grad-cyan" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-refresh"></i></span>
                                </div>
                                <div>
                                    <h6 class="font-weight-bold mb-1" style="color: #F8FAFC; font-size: 12px;">Sinkronisasi Real-time</h6>
                                    <p class="mb-0" style="color: #94A3B8; font-size: 10px; line-height: 1.4;">Memantau alokasi waktu dan kehadiran guru pengampu secara otomatis.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) window.location.reload();
    });

    document.querySelectorAll('.reveal').forEach((el, i) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(24px)';
        setTimeout(() => {
            el.style.transition = 'all 0.5s cubic-bezier(0.16, 1, 0.3, 1)';
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, i * 120);
    });

    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `.swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus { outline: none !important; box-shadow: none !important; }`;
    document.head.appendChild(styleNoOutline);

    function showActionSpinner(titleText, subText, callback) {
        Swal.fire({
            title: '',
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 320px !important; }
                    .dual-ring-wrapper { position: relative; width: 60px; height: 60px; margin: 6px auto 14px; display: flex; align-items: center; justify-content: center; }
                    .ring-outer { position: absolute; width: 100%; height: 100%; border: 4px solid rgba(67, 24, 255, 0.15); border-top-color: #4318FF; border-right-color: #FF9100; border-bottom-color: #10B981; border-radius: 50%; animation: ringRotate 0.9s linear infinite; }
                    .ring-inner { position: absolute; width: 68%; height: 68%; border: 3.5px solid rgba(16, 185, 129, 0.15); border-top-color: #10B981; border-left-color: #EF4444; border-radius: 50%; animation: ringRotateReverse 0.7s linear infinite; }
                    .ring-icon { font-size: 22px; color: #10B981; animation: colorMorph 1.2s infinite alternate; }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #4318FF; } 50% { color: #FF9100; } 100% { color: #10B981; } }
                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper"><div class="ring-outer"></div><div class="ring-inner"></div><i class="fi fi-rr-calendar ring-icon"></i></div>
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

    function confirmDelete(id, namaMapel) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 340px !important; }
                    .delete-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18); }
                    .delete-icon-box i { font-size: 30px; color: #EF4444 !important; line-height: 1; }
                    .delete-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .delete-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                    .btn-delete-confirm { background: linear-gradient(135deg, #EF4444, #DC2626) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important; cursor: pointer !important; outline: none !important; }
                    .btn-delete-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer !important; outline: none !important; }
                </style>
                <div class="delete-icon-box"><i class="fi fi-rr-trash"></i></div>
                <div class="delete-title">Hapus Agenda Jadwal?</div>
                <p class="delete-text">Agenda <b style="color: #1E293B;">${namaMapel}</b> akan terhapus dari sistem database.</p>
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
                window.location.href = "proses_jadwal.php?hapus=" + id + "&id_kelas=<?= $id_kelas ?>&hari=<?= $hari_aktif ?>";
            }
        });
    }

    $(document).ready(function() {
        <?php if ($sess_sukses): ?>
            showActionSpinner("Memproses Data", "Menyinkronkan ke database...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 75,
                        spread: 65,
                        origin: {
                            y: 0.65
                        },
                        colors: ['#10B981', '#3B82F6', '#F59E0B', '#EC4899']
                    });
                }
                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                            .green-check-perfect { width: 62px; height: 62px; background: #ECFDF5; border: 2.5px solid #10B981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.18); }
                            .green-check-perfect svg { width: 34px; height: 34px; stroke: #10B981; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; fill: none; }
                            .alert-green-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                            .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .succ-text b, .succ-text strong { color: #1E293B !important; font-weight: 700 !important; }
                            .btn-confirm-ok { width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important; cursor: pointer !important; outline: none !important; }
                        </style>
                        <div class="green-check-perfect"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
                        <div class="alert-green-title">Aksi Berhasil!</div>
                        <p class="succ-text"><?= $sess_sukses ?></p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-confirm-ok'
                    },
                    buttonsStyling: false
                });
            });
        <?php endif; ?>

        <?php if ($sess_error): ?>
            showActionSpinner("Memvalidasi Aksi", "Mengecek kendala sistem...", function() {
                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                            .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                            .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                            .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                            .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                            .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                            .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; }
                        </style>
                        <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                        <div class="alert-err-title">Terjadi Kesalahan!</div>
                        <p class="err-text"><?= $sess_error ?></p>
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