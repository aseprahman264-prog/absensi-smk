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

// 1. QUERY DIURUTKAN BERDASARKAN ID_RUANGAN ASC + HITUNG JUMLAH SISWA AKTIF PER RUANGAN
$sql = "SELECT ruangan.*, 
               kelas.nama_kelas,
               COUNT(siswa.nis) AS jumlah_siswa
        FROM ruangan 
        LEFT JOIN kelas ON ruangan.id_ruangan = kelas.id_ruangan 
        LEFT JOIN siswa ON kelas.id_kelas = siswa.id_kelas 
            AND (siswa.status IS NULL OR LOWER(TRIM(siswa.status)) != 'alumni')
        GROUP BY ruangan.id_ruangan, kelas.id_kelas
        ORDER BY ruangan.id_ruangan ASC";
$q = mysqli_query($conn, $sql);

// HITUNG STATISTIK RUANGAN
$stat_total_ruang  = 0;
$stat_terpakai     = 0;
$stat_kosong       = 0;
$stat_kapasitas    = 0;
$data_ruangan_list = [];

if ($q && mysqli_num_rows($q) > 0) {
    while ($r = mysqli_fetch_assoc($q)) {
        $data_ruangan_list[] = $r;
        $stat_total_ruang++;
        $stat_kapasitas += (int)($r['kapasitas'] ?? 0);
        if (!empty($r['nama_kelas'])) {
            $stat_terpakai++;
        } else {
            $stat_kosong++;
        }
    }
}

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

    .btn-luxury-primary {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF !important;
        border: none;
        border-radius: 50px;
        height: 36px;
        padding: 0 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .btn-luxury-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        filter: brightness(1.05);
        color: #FFFFFF !important;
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
        min-width: 780px;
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
        padding: 14px 18px !important;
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

    /* ACTION BUTTONS ICON */
    .btn-action-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
    }

    .btn-action-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        border: none;
        transition: all 0.2s ease;
        text-decoration: none !important;
        flex-shrink: 0;
        cursor: pointer;
    }

    .btn-action-icon:hover {
        transform: translateY(-2px);
        filter: brightness(1.1);
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER DATA RUANGAN -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-door-open"></i></span>
                Manajemen Data Ruangan & Kelas
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Sistem inventarisasi, alokasi penggunaan, dan kapasitas fasilitas ruangan sekolah
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <a href="tambah_ruangan.php" class="btn-luxury-primary">
                <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-plus"></i></span> Tambah Ruangan
            </a>
            <a href="akademik.php" class="btn-luxury-back">
                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Akademik
            </a>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK RUANGAN -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi fi-rr-building wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Ruangan</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_total_ruang); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Terdaftar di Sistem</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> INVENTARIS</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-door-open wm-icon"></i>
                <div class="hero-top-row">
                    <span>Sudah Digunakan</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-door-open"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_terpakai); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Terpakai oleh Rombel</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> TERISI</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-time-fast wm-icon"></i>
                <div class="hero-top-row">
                    <span>Ruangan Kosong</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-time-fast"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_kosong); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Siap Dialokasikan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-flag"></i> TERSEDIA</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Kapasitas</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_kapasitas); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Daya Tampung Keseluruhan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-user"></i> KAPASITAS</span>
                </div>
            </a>
        </div>
    </div>

    <!-- TABEL DATA RUANGAN -->
    <div class="elite-card reveal">
        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
                <thead>
                    <tr>
                        <th style="padding-left: 18px !important; width: 80px;">ID</th>
                        <th style="width: 140px;">
                            <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-key"></i></span> Kode Ruang
                        </th>
                        <th>
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-building"></i></span> Nama Ruangan
                        </th>
                        <th style="width: 175px;">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-users"></i></span> Terisi / Kapasitas
                        </th>
                        <th>
                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-door-open"></i></span> Pengguna Saat Ini
                        </th>
                        <th class="text-right" style="padding-right: 18px !important; width: 130px;">
                            <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-settings"></i></span> Aksi
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data_ruangan_list)): ?>
                        <?php foreach ($data_ruangan_list as $row):
                            $terisi    = (int)($row['jumlah_siswa'] ?? 0);
                            $kapasitas = (int)($row['kapasitas'] ?? 0);

                            if ($terisi > $kapasitas) {
                                // Melebihi kapasitas -> MERAH
                                $badge_bg   = 'linear-gradient(135deg, #EF4444 0%, #DC2626 100%)';
                                $badge_icon = 'fi-rr-exclamation';
                                $badge_tip  = 'Melebihi kapasitas ruangan! (' . $terisi . ' dari ' . $kapasitas . ' kursi)';
                            } elseif ($kapasitas > 0 && $terisi === $kapasitas) {
                                // Pas penuh 100% -> ORANYE
                                $badge_bg   = 'linear-gradient(135deg, #FF9100 0%, #FF6D00 100%)';
                                $badge_icon = 'fi-rr-users';
                                $badge_tip  = 'Kapasitas ruangan penuh (' . $terisi . '/' . $kapasitas . ')';
                            } else {
                                // Aman / masih tersedia -> HIJAU
                                $badge_bg   = 'linear-gradient(135deg, #10B981 0%, #059669 100%)';
                                $badge_icon = 'fi-rr-user';
                                $badge_tip  = 'Terisi ' . $terisi . ' dari ' . $kapasitas . ' kursi';
                            }
                        ?>
                            <tr>
                                <td style="padding-left: 18px !important;" class="font-weight-bold text-muted">
                                    #<?= $row['id_ruangan'] ?>
                                </td>

                                <td>
                                    <span style="background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%); color: white; padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 11px; display: inline-block;">
                                        <?= htmlspecialchars($row['kode_ruangan'] ?? '-') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($row['nama_ruangan']) ?></span>
                                </td>

                                <td>
                                    <span title="<?= $badge_tip ?>" style="background: <?= $badge_bg ?>; color: white; padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 11px; display: inline-flex; align-items: center; gap: 5px; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                                        <i class="fi <?= $badge_icon ?>"></i> <?= $terisi ?>/<?= $kapasitas ?> Siswa
                                    </span>
                                </td>

                                <td>
                                    <?php if (!empty($row['nama_kelas'])): ?>
                                        <span style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); color: white; padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 11px; display: inline-flex; align-items: center;">
                                            <i class="fi fi-rr-check-circle mr-1"></i> Kelas <?= htmlspecialchars($row['nama_kelas']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="background: #F1F5F9; color: #64748B; padding: 4px 12px; border-radius: 50px; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center;">
                                            <i class="fi fi-rr-minus-small mr-1"></i> Belum Digunakan
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-right" style="padding-right: 18px !important;">
                                    <div class="btn-action-group justify-content-end">
                                        <a href="detail_ruangan.php?id=<?= $row['id_ruangan'] ?>" class="btn-action-icon badge-grad-blue" title="Lihat Detail">
                                            <i class="fi fi-rr-eye"></i>
                                        </a>
                                        <a href="edit_ruangan.php?id=<?= $row['id_ruangan'] ?>" class="btn-action-icon badge-grad-orange" title="Edit Data">
                                            <i class="fi fi-rr-edit"></i>
                                        </a>
                                        <button type="button"
                                            class="btn-action-icon badge-grad-red btn-hapus-ruangan"
                                            data-href="hapus_ruangan.php?id=<?= $row['id_ruangan'] ?>"
                                            data-nama="<?= htmlspecialchars($row['nama_ruangan']) ?>"
                                            title="Hapus Ruangan">
                                            <i class="fi fi-rr-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted small">
                                <span class="icon-badge badge-grad-blue mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                                <div class="font-weight-bold mt-2">Belum ada data ruangan yang tersedia.</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
                    <i class="fi fi-rr-door-open ring-icon"></i>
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

        // KONFIRMASI HAPUS RUANGAN
        document.querySelectorAll('.btn-hapus-ruangan').forEach(btn => {
            btn.addEventListener('click', function() {
                const href = this.getAttribute('data-href');
                const nama = this.getAttribute('data-nama') || 'ruangan ini';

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
                        <div class="delete-icon-box"><i class="fi fi-rr-trash"></i></div>
                        <div class="delete-title">Hapus Data Ruangan?</div>
                        <p class="delete-text">Data <b style="color: #1E293B;">${nama}</b> akan dihapus permanen dari sistem.</p>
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
        } elseif (isset($_SESSION['notifikasi'])) {
            $pesan_sukses = $_SESSION['notifikasi'];
            unset($_SESSION['notifikasi']);
        }

        $pesan_error = null;
        if (isset($_SESSION['error'])) {
            $pesan_error = $_SESSION['error'];
            unset($_SESSION['error']);
        }
        ?>

        // NOTIFIKASI SUKSES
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

        // NOTIFIKASI ERROR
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