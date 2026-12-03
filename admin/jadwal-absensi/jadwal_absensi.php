<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

// Set Waktu Real-Time Hari Ini
date_default_timezone_set('Asia/Jakarta');
$hari_ini_real = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
][date('l')];

// 1. HITUNG STATISTIK HERO CARDS & WIDGET SUMMARY
$q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM jadwal_absensi");
$total_hari = ($q_total) ? (mysqli_fetch_assoc($q_total)['total'] ?? 0) : 0;

$q_kerja = mysqli_query($conn, "SELECT COUNT(*) as total FROM jadwal_absensi WHERE is_libur = 0");
$hari_kerja = ($q_kerja) ? (mysqli_fetch_assoc($q_kerja)['total'] ?? 0) : $total_hari;

$q_libur = mysqli_query($conn, "SELECT COUNT(*) as total FROM jadwal_absensi WHERE is_libur = 1");
$hari_libur = ($q_libur) ? (mysqli_fetch_assoc($q_libur)['total'] ?? 0) : 0;

// Menghitung persentase hari aktif kerja
$persen_kerja = ($total_hari > 0) ? round(($hari_kerja / $total_hari) * 100, 1) : 0;

// TANGKAP FLASH SESSION & UNSET SEGERA
$edited_id   = $_SESSION['edited_id'] ?? null;
$sess_sukses = $_SESSION['sukses'] ?? null;
$sess_error  = $_SESSION['error'] ?? null;

unset($_SESSION['edited_id']);
unset($_SESSION['sukses']);
unset($_SESSION['error']);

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

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    /* BAR KECIL RINGKASAN STATUS OPERASIONAL (PERSIS MAPEL.PHP) */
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

    /* WATERMARK ICON FLATICON */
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

    /* TOMBOL TAMBAH HIJAU NEON */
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
        border-radius: 50px;
        padding: 0 18px;
    }

    .btn-tambah-jadwal:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
        color: #FFFFFF !important;
    }

    /* TOMBOL AKSI SOLID (EDIT & HAPUS) */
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

    /* BADGE HARI INI MANIS DENGAN DOT LIVE */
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

    .row-highlight-edited {
        background-color: #F0FDF4 !important;
        box-shadow: inset 4px 0 0 #10B981 !important;
    }

    .badge-baru-diperbarui {
        background: #10B981;
        color: #FFFFFF;
        font-size: 8.5px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-left: 6px;
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER WITH WIDGET RINGKASAN STATUS OPERASIONAL & TOMBOL TAMBAH (TANPA TOMBOL KEMBALI) -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-time-check"></i></span>
                Aturan & Jadwal Jam Absensi
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kelola jam buka tap, batas toleransi keterlambatan, dan jam pulang guru & staf per hari
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <!-- WIDGET RINGKASAN STATUS OPERASIONAL (PERSIS WIDGET DI MAPEL.PHP) -->
            <div class="summary-status-box mr-2">
                <span class="font-weight-bold text-dark"><i class="fi fi-rr-time-check mr-1" style="color:#4318FF;"></i> Status Operasional:</span>
                <span style="color: #059669; font-weight: 600;"><i class="fi fi-rr-check-circle mr-1"></i> Kerja Aktif: <?= $hari_kerja ?></span>
                <span style="color: #DC2626; font-weight: 600;"><i class="fi fi-rr-cross-circle mr-1"></i> Libur: <?= $hari_libur ?></span>
            </div>

            <!-- TOMBOL TAMBAH HIJAU NEON -->
            <a href="tambah_jadwal_absensi.php" class="btn btn-tambah-jadwal font-weight-bold">
                <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-plus"></i></span> Tambah Hari Baru
            </a>
        </div>
    </div>

    <!-- CARDS HERO (STYLE PERSIS HALAMAN MAPEL.PHP) -->
    <div class="row mb-4">
        <!-- TOTAL HARI TERDAFTAR -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-1">
            <a href="jadwal_absensi.php" class="card-hero card-hero-purple">
                <i class="fi fi-rr-calendar wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Hari</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-calendar"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_hari) ?> Hari</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Aturan Terdaftar</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> TOTAL</span>
                </div>
            </a>
        </div>

        <!-- HARI KERJA AKTIF -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-briefcase wm-icon"></i>
                <div class="hero-top-row">
                    <span>Hari Kerja Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-briefcase"></i></div>
                </div>
                <div class="hero-val"><?= number_format($hari_kerja) ?> Hari</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Jam Masuk & Pulang</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check"></i> OPERASIONAL</span>
                </div>
            </a>
        </div>

        <!-- RATA-RATA % KERJA -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-chart-line-up wm-icon"></i>
                <div class="hero-top-row">
                    <span>Rasio Hari Kerja</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-chart-line-up"></i></div>
                </div>
                <div class="hero-val"><?= $persen_kerja ?>%</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Persentase Operasional</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-ruler-combined"></i> AKTIVITAS</span>
                </div>
            </a>
        </div>

        <!-- HARI LIBUR / OFF -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-coffee wm-icon"></i>
                <div class="hero-top-row">
                    <span>Hari Libur / Off</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-coffee"></i></div>
                </div>
                <div class="hero-val"><?= number_format($hari_libur) ?> Hari</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Mesin Tap Ditutup</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-cross-circle"></i> LIBUR</span>
                </div>
            </a>
        </div>
    </div>

    <!-- TABEL JADWAL ABSENSI MEWAH -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="text-muted uppercase" style="background: #F9FAFD; letter-spacing: 0.5px; font-size: 11px;">
                        <th class="border-0 py-3 pl-3">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-calendar"></i></span> Hari
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-play"></i></span> Jam Buka Tap
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-clock"></i></span> Jam Masuk
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-exclamation"></i></span> Batas Terlambat
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-sign-out-alt"></i></span> Jam Pulang
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-shield-check"></i></span> Status Hari
                        </th>
                        <th class="border-0 py-3 text-center">
                            <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-settings-sliders"></i></span> Aksi
                        </th>
                    </tr>
                </thead>
                <tbody style="color: #1B2559; font-weight: 500;">
                    <?php
                    $ambildata = mysqli_query($conn, "SELECT * FROM jadwal_absensi ORDER BY id ASC");

                    if ($ambildata && mysqli_num_rows($ambildata) > 0) {
                        while ($data = mysqli_fetch_assoc($ambildata)) {
                            $is_libur  = $data['is_libur'] ?? 0;
                            $is_today  = (strtolower($data['hari']) == strtolower($hari_ini_real));
                            $is_edited = ($edited_id && $data['id'] == $edited_id);
                    ?>
                            <tr class="<?= $is_edited ? 'row-highlight-edited' : '' ?>">
                                <td class="py-3 pl-3">
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <div class="icon-badge badge-grad-blue" style="width: 34px; height: 34px; font-size: 14px;">
                                            <i class="fi fi-rr-calendar"></i>
                                        </div>
                                        <div>
                                            <p class="m-0 font-weight-bold d-flex align-items-center" style="font-size: 13px; color: #1B2559;">
                                                <?= $is_edited ? '<b>' . htmlspecialchars($data['hari']) . '</b>' : htmlspecialchars($data['hari']) ?>

                                                <?php if ($is_today): ?>
                                                    <span class="badge-today-pill">
                                                        <span class="dot-live-green"></span> Hari Ini
                                                    </span>
                                                <?php endif; ?>

                                                <?php if ($is_edited): ?>
                                                    <span class="badge-baru-diperbarui"><i class="fi fi-rr-check" style="font-size: 8px;"></i> Baru Diperbarui</span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <span class="badge-gradient-kelas">
                                        <i class="fi fi-rr-time-fast mr-1"></i> <?= $data['jam_buka'] ?: '-' ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="badge-gradient-jurusan badge-grad-tkj">
                                        <i class="fi fi-rr-clock mr-1"></i> <?= $data['jam_masuk'] ?: '-' ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="badge-gradient-jurusan badge-grad-tkr">
                                        <i class="fi fi-rr-alarm-exclamation mr-1"></i> <?= $data['jam_terlambat'] ?: '-' ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="badge-status-grad badge-grad-green">
                                        <i class="fi fi-rr-home mr-1"></i> <?= $data['jam_pulang'] ?: '-' ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <?php if ($is_libur == 1): ?>
                                        <span class="badge-status-grad badge-grad-red">
                                            <i class="fi fi-rr-cross-circle mr-1"></i> LIBUR / OFF
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-status-grad badge-grad-green">
                                            <i class="fi fi-rr-check-circle mr-1"></i> KERJA AKTIF
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex justify-content-center" style="gap: 8px;">
                                        <a href="edit_jadwal_absensi.php?id=<?= $data['id'] ?>" class="btn-action-solid-edit" title="Edit Aturan Hari">
                                            <i class="fi fi-rr-edit" style="font-size: 13px;"></i>
                                        </a>
                                        <button onclick="confirmHapus(<?= $data['id'] ?>, '<?= addslashes(htmlspecialchars($data['hari'])) ?>')" class="btn-action-solid-delete" title="Hapus Aturan">
                                            <i class="fi fi-rr-trash" style="font-size: 13px;"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                    <?php
                        }
                    } else {
                        echo "<tr><td colspan='7' class='text-center py-4 text-muted small'>Data jadwal absensi belum dikonfigurasi</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    // PREVENT BROWSER BACK/FORWARD CACHE CLEANUP
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    // INJEKSI STYLE UNTUK MENGHILANGKAN GARIS HITAM SWEETALERT2
    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    // SPINNER LOADING ANIMASI DUAL RING PERSIS HALAMAN MAPEL/JADWAL
    function showActionSpinner(titleText, subText, callback) {
        Swal.fire({
            title: '',
            html: `
                <style>
                    .swal2-popup { 
                        font-family: 'Plus Jakarta Sans', sans-serif !important; 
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
                        position: absolute; width: 100%; height: 100%;
                        border: 4px solid rgba(67, 24, 255, 0.15);
                        border-top-color: #4318FF; border-right-color: #FF9100; border-bottom-color: #10B981;
                        border-radius: 50%; animation: ringRotate 0.9s linear infinite;
                    }
                    .ring-inner {
                        position: absolute; width: 68%; height: 68%;
                        border: 3.5px solid rgba(16, 185, 129, 0.15);
                        border-top-color: #10B981; border-left-color: #EF4444;
                        border-radius: 50%; animation: ringRotateReverse 0.7s linear infinite;
                    }
                    .ring-icon { font-size: 22px; color: #10B981; animation: colorMorph 1.2s infinite alternate; }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #4318FF; } 50% { color: #FF9100; } 100% { color: #10B981; } }

                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-time-check ring-icon"></i>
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

    // KONFIRMASI HAPUS ATURAN JAM
    function confirmHapus(id, hari) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup {
                        font-family: 'Plus Jakarta Sans', sans-serif !important;
                        border-radius: 24px !important;
                        padding: 24px 20px !important;
                        width: 340px !important;
                    }
                    .delete-icon-box {
                        width: 62px; height: 62px; background: #FEF2F2;
                        border: 2.5px solid #EF4444; border-radius: 50%;
                        display: flex; align-items: center; justify-content: center;
                        margin: 2px auto 14px;
                        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18);
                    }
                    .delete-icon-box i { font-size: 30px; color: #EF4444 !important; line-height: 1; }
                    .delete-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .delete-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                    .btn-delete-confirm {
                        background: linear-gradient(135deg, #EF4444, #DC2626) !important;
                        color: #FFFFFF !important; border-radius: 12px !important;
                        padding: 10.5px 22px !important; font-weight: 600 !important;
                        font-size: 13px !important; border: none !important;
                        box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important;
                        cursor: pointer !important; outline: none !important;
                    }
                    .btn-delete-cancel {
                        background: #F1F5F9 !important; color: #64748B !important;
                        border-radius: 12px !important; padding: 10.5px 22px !important;
                        font-weight: 600 !important; font-size: 13px !important;
                        border: none !important; cursor: pointer !important; outline: none !important;
                    }
                </style>
                <div class="delete-icon-box"><i class="fi fi-rr-trash"></i></div>
                <div class="delete-title">Hapus Aturan Jam?</div>
                <p class="delete-text">Jadwal absensi untuk hari <b style="color: #1E293B;">${hari}</b> akan terhapus dari sistem database.</p>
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
                window.location.href = "proses_jadwal_absensi.php?aksi=hapus&id=" + id;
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