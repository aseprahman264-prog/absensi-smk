<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// DATA TAHUN AJARAN
$query_setting = mysqli_query($conn, "SELECT tahun_ajaran FROM setting_sekolah LIMIT 1");
$setting       = $query_setting ? mysqli_fetch_assoc($query_setting) : null;
$th_ajaran     = isset($setting['tahun_ajaran']) ? $setting['tahun_ajaran'] : date('Y') . '/' . (date('Y') + 1);

// --- LOGIKA HITUNG STATISTIK ALUMNI PER JURUSAN ---
$q_total_alumni = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE LOWER(TRIM(status)) = 'alumni'");
$total_alumni   = ($q_total_alumni) ? (int)(mysqli_fetch_assoc($q_total_alumni)['total'] ?? 0) : 0;

$q_tkj = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM siswa s 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE LOWER(TRIM(s.status)) = 'alumni' AND k.nama_kelas LIKE '%TKJ%'
");
$total_tkj = ($q_tkj) ? (int)(mysqli_fetch_assoc($q_tkj)['total'] ?? 0) : 0;

$q_tkr = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM siswa s 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
    WHERE LOWER(TRIM(s.status)) = 'alumni' AND (k.nama_kelas LIKE '%TKR%' OR k.nama_kelas LIKE '%TKRO%')
");
$total_tkr = ($q_tkr) ? (int)(mysqli_fetch_assoc($q_tkr)['total'] ?? 0) : 0;

$total_lainnya = $total_alumni - ($total_tkj + $total_tkr);
if ($total_lainnya < 0) $total_lainnya = 0;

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

    /* WIDGET RINGKASAN TAHUN AKADEMIK */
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

    .card-hero-cyan {
        background: linear-gradient(135deg, #0284C7 0%, #06B6D4 100%);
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

    /* CONTAINER CARD TABLE */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    /* TABLE MODERN UI */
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

    /* TOMBOL BATAL LULUS */
    .btn-batal {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
        border: none;
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        transition: all 0.3s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.25);
    }

    .btn-batal:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(239, 68, 68, 0.35);
        filter: brightness(1.05);
        color: white !important;
    }

    .action-bar-danger {
        background: #FEF2F2;
        padding: 15px 25px;
        border-radius: 18px;
        margin-top: 25px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border: 1px solid #FECACA;
        flex-wrap: wrap;
        gap: 12px;
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER DAFTAR ALUMNI -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-orange" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-user-star"></i></span>
                Data & Arsip Alumni Sekolah
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Daftar siswa yang telah menyelesaikan masa studi dan terverifikasi lulus
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <div class="demo-summary-pill">
                <span class="font-weight-bold text-dark">
                    <i class="fi fi-rr-calendar mr-1" style="color: #FF9100;"></i> TA: <?= htmlspecialchars($th_ajaran) ?>
                </span>
            </div>
            <a href="akademik.php" class="btn-luxury-back">
                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Akademik
            </a>
        </div>
    </div>

    <!-- 4 CARDS HERO RINGKASAN STATISTIK LULUS PER JURUSAN -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi fi-rr-graduation-cap wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Seluruh Alumni</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-graduation-cap"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_alumni); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Terverifikasi Lulus</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-users-alt"></i> ALUMNI</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-laptop wm-icon"></i>
                <div class="hero-top-row">
                    <span>Alumni Lulus TKJ</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-laptop"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_tkj); ?></div>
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
                    <span>Alumni Lulus TKR</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-settings"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_tkr); ?></div>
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
                <div class="hero-val"><?= number_format($total_lainnya); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Kompetensi Keahlian Lain</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> LAINNYA</span>
                </div>
            </a>
        </div>
    </div>

    <!-- TABEL DATA ALUMNI -->
    <div class="elite-card reveal">
        <form id="formBatalAlumni" action="batal_lulus.php" method="POST">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="padding-left: 18px !important; width: 40px;">
                                <input type="checkbox" id="checkAll" style="width:16px; height:16px; cursor:pointer;" title="Pilih Semua">
                            </th>
                            <th>
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Nama Alumni
                            </th>
                            <th>
                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-building"></i></span> Kelas Asal
                            </th>
                            <th>
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-calendar"></i></span> Tahun Lulus
                            </th>
                            <th class="text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-shield-check"></i></span> Status
                            </th>
                            <th class="text-right" style="padding-right: 18px !important;">
                                <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-settings"></i></span> Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $q = mysqli_query($conn, "
                            SELECT s.*, k.nama_kelas 
                            FROM siswa s 
                            LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                            WHERE LOWER(TRIM(s.status)) = 'alumni'
                            ORDER BY s.nama ASC
                        ");

                        if ($q && mysqli_num_rows($q) > 0):
                            while ($s = mysqli_fetch_assoc($q)):
                                $tahun_lulus = !empty($s['created_at']) ? date('Y', strtotime($s['created_at'])) : date('Y');
                                $nama_kelas  = !empty($s['nama_kelas']) ? $s['nama_kelas'] : '-';
                        ?>
                                <tr>
                                    <td style="padding-left: 18px !important;">
                                        <input type="checkbox" name="siswa[]" class="checkItem" value="<?= $s['id']; ?>" style="width:16px; height:16px; cursor:pointer;">
                                    </td>
                                    <td>
                                        <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($s['nama']); ?></div>
                                        <small class="text-muted d-flex align-items-center" style="font-size: 10px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-key"></i></span> NIS: <?= htmlspecialchars($s['nis'] ?? '-'); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold" style="font-size: 12px; color: #1B2559;"><?= htmlspecialchars($nama_kelas); ?></span>
                                    </td>
                                    <td>
                                        <span style="background: linear-gradient(135deg, #06B6D4, #0891B2); color: white; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; font-weight: 700; font-size: 11px;">
                                            <i class="fi fi-rr-calendar mr-1"></i> <?= $tahun_lulus; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span style="background: linear-gradient(135deg, #10B981, #059669); color: white; padding: 4px 12px; border-radius: 50px; display: inline-flex; align-items: center; font-weight: 700; font-size: 11px;">
                                            <i class="fi fi-rr-check-circle mr-1"></i> LULUS
                                        </span>
                                    </td>
                                    <td class="text-right" style="padding-right: 18px !important;">
                                        <button type="button"
                                            class="btn-batal"
                                            onclick="konfirmasiBatalLulus('<?= $s['id']; ?>', '<?= htmlspecialchars(addslashes($s['nama'])); ?>')">
                                            <span class="icon-badge icon-badge-sm" style="width: 15px; height: 15px; font-size: 8px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-undo"></i></span> Batalkan Lulus
                                        </button>
                                    </td>
                                </tr>
                        <?php
                            endwhile;
                        else:
                            echo '<tr>
                                    <td colspan="6" class="text-center py-5 text-muted small">
                                        <span class="icon-badge badge-grad-orange mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                                        <div class="font-weight-bold mt-2">Belum ada data alumni yang ditemukan.</div>
                                    </td>
                                  </tr>';
                        endif;
                        ?>
                    </tbody>
                </table>
            </div>

            <?php if ($q && mysqli_num_rows($q) > 0): ?>
                <div class="action-bar-danger">
                    <div class="d-flex align-items-center">
                        <span class="icon-badge badge-grad-red mr-3" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                            <i class="fi fi-rr-undo"></i>
                        </span>
                        <div>
                            <small class="text-danger d-block font-weight-bold" style="font-size: 10px;">ALUMNI DIPILIH UNTUK DIBATALKAN</small>
                            <h4 class="font-weight-bold m-0" style="color: #1B2559; font-size: 18px;"><span id="countCheck">0</span> <small style="font-size: 12px; color: #64748B;">Alumni dikembalikan ke status aktif</small></h4>
                        </div>
                    </div>
                    <button type="button" id="btnBatalMassal" class="btn btn-danger rounded-pill px-4 font-weight-bold d-flex align-items-center" style="background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); border: none; height: 38px; font-size: 12px; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3); gap: 8px;">
                        <span class="icon-badge icon-badge-sm" style="width: 16px; height: 16px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-undo"></i></span> BATALKAN TERPILIH
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- SweetAlert2 & Confetti Library -->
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
                    <i class="fi fi-rr-user-star ring-icon"></i>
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

        // KONFIRMASI BATAL MASSAL ALUMNI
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
                            <div class="alert-err-title">Belum Ada Alumni Dipilih</div>
                            <p class="err-text">Silakan centang minimal <b style="color:#EF4444;">satu alumni</b> terlebih dahulu untuk dibatalkan.</p>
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
                        <div class="delete-title">Batalkan ${jmlTerpilih} Alumni?</div>
                        <p class="delete-text">Sebanyak <b style="color: #1E293B;">${jmlTerpilih} alumni terpilih</b> akan dikembalikan ke status siswa aktif.</p>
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
                        document.getElementById('formBatalAlumni').submit();
                    }
                });
            });
        }

        <?php
        $pesan_sukses = null;
        if (isset($_SESSION['sukses'])) {
            $pesan_sukses = $_SESSION['sukses'];
            unset($_SESSION['sukses']);
        } elseif (isset($_SESSION['msg_success'])) {
            $pesan_sukses = $_SESSION['msg_success'];
            unset($_SESSION['msg_success']);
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

    // KONFIRMASI BATAL KELULUSAN SATUAN PER BARIS
    function konfirmasiBatalLulus(idSiswa, namaSiswa) {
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
                <div class="delete-title">Batalkan Kelulusan?</div>
                <p class="delete-text">Status kelulusan <b style="color: #1E293B;">${namaSiswa}</b> akan dibatalkan dan dikembalikan ke daftar siswa aktif.</p>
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
                window.location.href = 'batal_lulus.php?id=' + idSiswa;
            }
        });
    }
</script>

<?php include '../../includes/footer.php'; ?>