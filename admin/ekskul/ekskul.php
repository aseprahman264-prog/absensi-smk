<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI UTAMA
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 1. LOGIKA PAGINATION
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page > 1) ? ($page * $limit) - $limit : 0;

// 2. DATA SETTING
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = $query_set ? mysqli_fetch_assoc($query_set) : null;

// 3. STATISTIK RINGKAS
$query_stat = mysqli_query($conn, "
    SELECT 
        (SELECT COUNT(*) FROM ekskul) as total_ekskul,
        (SELECT COUNT(DISTINCT id_pembina) FROM ekskul WHERE id_pembina IS NOT NULL AND id_pembina != '') as total_pembina,
        (SELECT COUNT(DISTINCT kategori) FROM ekskul) as total_kategori
");

if ($query_stat) {
    $stat_ekskul = mysqli_fetch_assoc($query_stat);
} else {
    $stat_ekskul = [
        'total_ekskul' => 0,
        'total_pembina' => 0,
        'total_kategori' => 0
    ];
}

$total_ekskul   = $stat_ekskul['total_ekskul'] ?? 0;
$total_pembina  = $stat_ekskul['total_pembina'] ?? 0;
$total_kategori = $stat_ekskul['total_kategori'] ?? 0;

// 4. TOTAL DATA UNTUK PAGINATION
$total_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM ekskul");
$total_data = $total_res ? mysqli_fetch_assoc($total_res)['total'] : 0;
$pages = ceil($total_data / $limit);

// TANGKAP FLASH SESSION & UNSET SEGERA
$sess_sukses = $_SESSION['sukses'] ?? null;
$sess_error  = $_SESSION['error'] ?? null;

unset($_SESSION['sukses']);
unset($_SESSION['error']);

// PANGGIL TAMPILAN HEADER & SIDEBAR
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

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    .badge-grad-purple {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important;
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

    /* STYLE CARD HERO PERSIS HALAMAN MAPEL.PHP & USER.PHP */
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
    .btn-tambah-ekskul {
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
        cursor: pointer;
    }

    .btn-tambah-ekskul:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
        color: #FFFFFF !important;
    }

    .custom-input {
        border-radius: 14px;
        border: 1.5px solid #E2E8F0;
        padding: 10px 16px;
        width: 100%;
        font-weight: 600;
        font-size: 12.5px;
        background: #FFFFFF;
        color: #1E293B;
        outline: none;
        transition: 0.3s;
    }

    .custom-input:focus {
        border-color: #3B82F6;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.12);
        background: white;
    }

    .label-luxury {
        font-weight: 700;
        color: #1B2559;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* CARD EKSKUL LUXURY DENGAN WATERMARK */
    .ekskul-card-lux {
        border-radius: 24px;
        padding: 24px;
        position: relative;
        overflow: hidden;
        height: 100%;
        min-height: 210px;
        transition: all 0.3s ease;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        color: white;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .ekskul-card-lux:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 32px rgba(0, 0, 0, 0.15);
        filter: brightness(1.03);
    }

    /* WATERMARK TEKS DEPAN-BELAKANG */
    .text-wm-ekskul {
        position: absolute;
        left: -10px;
        bottom: -15px;
        font-size: 50px;
        font-weight: 900;
        color: #ffffff;
        opacity: 0.12;
        font-style: italic;
        z-index: 1;
        user-select: none;
        pointer-events: none;
        letter-spacing: -1px;
        white-space: nowrap;
        text-transform: uppercase;
    }

    /* WATERMARK ICON BESAR */
    .icon-bg-wm {
        position: absolute;
        right: -15px;
        bottom: -15px;
        font-size: 110px;
        color: #ffffff;
        opacity: 0.14;
        z-index: 1;
        pointer-events: none;
    }

    .category-badge-lux {
        background: rgba(255, 255, 255, 0.25);
        backdrop-filter: blur(8px);
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        display: inline-block;
    }

    .pembina-box-lux {
        background: rgba(255, 255, 255, 0.18);
        backdrop-filter: blur(8px);
        border-radius: 16px;
        padding: 10px 14px;
        margin-top: 15px;
        border: 1px solid rgba(255, 255, 255, 0.25);
        position: relative;
        z-index: 2;
    }

    .btn-action-light {
        width: 32px;
        height: 32px;
        background: rgba(255, 255, 255, 0.25);
        color: white !important;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: 0.3s;
        border: none;
        font-size: 11px;
        text-decoration: none !important;
        cursor: pointer;
    }

    .btn-action-light:hover {
        background: white;
        color: #1B2559 !important;
        transform: translateY(-2px);
    }

    .btn-submit-modal {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%) !important;
        border: none !important;
        height: 42px;
        font-size: 12px;
        box-shadow: 0 4px 14px rgba(59, 130, 246, 0.35);
        color: #FFFFFF !important;
        border-radius: 50px;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .btn-submit-modal:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.45);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER WITH WIDGET RINGKASAN STATUS & TOMBOL TAMBAH (TANPA TOMBOL KEMBALI) -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-star"></i></span>
                Ekstrakurikuler & Eksplorasi Bakat
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Katalog resmi kegiatan pengembangan minat dan bakat siswa sekolah
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <!-- WIDGET RINGKASAN STATUS OPERASIONAL -->
            <div class="summary-status-box mr-2">
                <span class="font-weight-bold text-dark"><i class="fi fi-rr-star mr-1" style="color:#3B82F6;"></i> Status Ekskul:</span>
                <span style="color: #3B82F6; font-weight: 600;"><i class="fi fi-rr-check-circle mr-1"></i> Aktif: <?= $total_ekskul ?></span>
                <span style="color: #10B981; font-weight: 600;"><i class="fi fi-rr-user-check mr-1"></i> Pembina: <?= $total_pembina ?></span>
            </div>

            <!-- TOMBOL TAMBAH HIJAU NEON -->
            <button type="button" class="btn btn-tambah-ekskul font-weight-bold" data-toggle="modal" data-target="#modalTambah">
                <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-plus"></i></span> Buat Ekskul Baru
            </button>
        </div>
    </div>

    <!-- CARDS HERO (STYLE PERSIS HALAMAN MAPEL.PHP & USER.PHP) -->
    <div class="row mb-4">
        <!-- TOTAL EKSKUL TERDAFTAR -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-purple">
                <i class="fi fi-rr-star wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Ekstrakurikuler</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-star"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_ekskul) ?> Kegiatan</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Katalog Minat Siswa</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> AKTIF</span>
                </div>
            </a>
        </div>

        <!-- TOTAL PEMBINA EKSKUL -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Guru Pembina</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_pembina) ?> Guru</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Pembina Terdaftar</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check"></i> PEMBINA</span>
                </div>
            </a>
        </div>

        <!-- TOTAL KATEGORI EKSKUL -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-apps wm-icon"></i>
                <div class="hero-top-row">
                    <span>Kategori Kegiatan</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-apps"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_kategori) ?> Bidang</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Variasi Bidang Bakat</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-ruler-combined"></i> KATEGORI</span>
                </div>
            </a>
        </div>
    </div>

    <!-- FILTER & LIVE SEARCH -->
    <div class="row mb-4">
        <div class="col-md-8 mb-2 mb-md-0">
            <div class="position-relative">
                <input type="text" id="cariEkskul" class="custom-input" style="height: 42px; padding-left: 42px;" placeholder="Cari nama ekstrakurikuler...">
                <span class="icon-badge icon-badge-sm badge-grad-blue position-absolute" style="left: 12px; top: 11px;">
                    <i class="fi fi-rr-search"></i>
                </span>
            </div>
        </div>
        <div class="col-md-4">
            <select id="filterKategori" class="custom-input" style="height: 42px;">
                <option value="">Semua Kategori</option>
                <option>Karakter & Disiplin</option>
                <option>Olahraga</option>
                <option>Seni & Budaya</option>
                <option>Sains & IT</option>
                <option>Keagamaan</option>
            </select>
        </div>
    </div>

    <!-- LIST EKSKUL CARDS -->
    <div class="row" id="containerEkskul">
        <?php
        $gradients = [
            ['#3B82F6', '#1D4ED8', 'fi-rr-football'],
            ['#FF9100', '#FF6D00', 'fi-rr-palette'],
            ['#00C6FF', '#0072FF', 'fi-rr-laptop'],
            ['#10B981', '#059669', 'fi-rr-bookmark'],
            ['#7A52F4', '#9E7BFF', 'fi-rr-user-run']
        ];

        $sql = "SELECT e.*, g.nama as nama_pembina FROM ekskul e 
                LEFT JOIN guru g ON e.id_pembina = g.nip ORDER BY e.nama_ekskul ASC LIMIT $start, $limit";
        $query = mysqli_query($conn, $sql);

        if ($query && mysqli_num_rows($query) > 0):
            while ($row = mysqli_fetch_array($query)):
                $kat = $row['kategori'];
                if ($kat == 'Olahraga') {
                    $grad = $gradients[0];
                } elseif ($kat == 'Seni & Budaya') {
                    $grad = $gradients[1];
                } elseif ($kat == 'Sains & IT') {
                    $grad = $gradients[2];
                } elseif ($kat == 'Keagamaan') {
                    $grad = $gradients[3];
                } else {
                    $grad = $gradients[4];
                }
                $id_ekskul_item = $row['id_ekskul'] ?? $row[0];
        ?>
                <div class="col-lg-4 col-md-6 mb-4 card-item" data-nama="<?= strtolower($row['nama_ekskul']) ?>" data-kategori="<?= strtolower($kat) ?>">
                    <div class="ekskul-card-lux" style="background: linear-gradient(135deg, <?= $grad[0] ?> 0%, <?= $grad[1] ?> 100%);">
                        <!-- WATERMARK TEKS KELAS DI BELAKANG -->
                        <div class="text-wm-ekskul">
                            <?= htmlspecialchars($row['nama_ekskul']) ?>
                        </div>

                        <!-- WATERMARK ICON DI POJOK -->
                        <i class="fi <?= $grad[2] ?> icon-bg-wm"></i>

                        <!-- KONTEN CARD UTAMA -->
                        <div style="position: relative; z-index: 2;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="category-badge-lux"><?= htmlspecialchars($kat) ?></span>
                                <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.25); color: white;">
                                    <i class="fi <?= $grad[2] ?>"></i>
                                </span>
                            </div>

                            <h5 class="font-weight-bold mb-1" style="font-size: 18px; text-shadow: 0 2px 4px rgba(0,0,0,0.1); color: #FFFFFF;"><?= htmlspecialchars($row['nama_ekskul']) ?></h5>
                            <small class="d-flex align-items-center" style="opacity: 0.9; font-size: 11px; color: #FFFFFF;">
                                <i class="fi fi-rr-time-fast mr-1"></i> <?= htmlspecialchars($row['hari']) ?> • <?= htmlspecialchars($row['jam']) ?> WIB
                            </small>
                        </div>

                        <div style="position: relative; z-index: 2;">
                            <div class="pembina-box-lux d-flex align-items-center">
                                <span class="icon-badge icon-badge-sm mr-2" style="background: rgba(255,255,255,0.25); color: white;">
                                    <i class="fi fi-rr-user"></i>
                                </span>
                                <div style="overflow: hidden;">
                                    <small class="d-block text-uppercase font-weight-bold" style="opacity: 0.8; font-size: 8px; color: #FFFFFF;">PEMBINA EKSKUL</small>
                                    <div class="font-weight-bold text-truncate" style="font-size: 11px; color: #FFFFFF;">
                                        <?= !empty($row['nama_pembina']) ? htmlspecialchars($row['nama_pembina']) : 'Belum Ditentukan' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mt-3" style="gap: 8px;">
                                <a href="edit_ekskul.php?id=<?= $id_ekskul_item ?>" class="btn-action-light" title="Edit Data Ekskul">
                                    <i class="fi fi-rr-edit"></i>
                                </a>
                                <button type="button" onclick="confirmDelete(<?= $id_ekskul_item ?>, '<?= addslashes(htmlspecialchars($row['nama_ekskul'])) ?>')" class="btn-action-light" title="Hapus Data Ekskul">
                                    <i class="fi fi-rr-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php
            endwhile;
        else:
            ?>
            <div class="col-12 text-center py-5">
                <span class="icon-badge badge-grad-purple mb-2" style="width: 45px; height: 45px; font-size: 20px; border-radius: 14px;">
                    <i class="fi fi-rr-cross-small"></i>
                </span>
                <p class="text-muted font-weight-bold small m-0 mt-2">Belum ada data ekstrakurikuler yang terdaftar.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL TAMBAH EKSKUL -->
<div class="modal fade" id="modalTambah" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 24px; border: none; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);">
            <!-- NOVALIDATE DISINI AGAR VALIDASI BROWSER MATI DIGANTI SWEETALERT -->
            <form id="formTambahEkskul" action="proses_ekskul.php?act=tambah" method="POST" novalidate>
                <div class="modal-header border-0 p-4 pb-0">
                    <h6 class="modal-title font-weight-bold d-flex align-items-center" style="color: #1B2559; font-size: 16px; gap: 8px;">
                        <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-plus"></i></span> Tambah Ekstrakurikuler Baru
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="outline: none;"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-star"></i></span> Nama Ekstrakurikuler
                        </label>
                        <input type="text" id="add_nama" name="nama_ekskul" class="custom-input" placeholder="Masukkan nama ekskul..." data-name="Nama Ekstrakurikuler">
                    </div>

                    <div class="form-group mb-3">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-apps"></i></span> Kategori Bidang
                        </label>
                        <select name="kategori" id="add_kategori" class="custom-input">
                            <option value="Karakter & Disiplin">Karakter & Disiplin</option>
                            <option value="Olahraga">Olahraga</option>
                            <option value="Seni & Budaya">Seni & Budaya</option>
                            <option value="Sains & IT">Sains & IT</option>
                            <option value="Keagamaan">Keagamaan</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-calendar"></i></span> Hari Jadwal
                            </label>
                            <input type="text" id="add_hari" name="hari" class="custom-input" placeholder="Contoh: Jumat" data-name="Hari Jadwal">
                        </div>
                        <div class="col-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-clock"></i></span> Jam Jadwal
                            </label>
                            <input type="time" id="add_jam" name="jam" class="custom-input" data-name="Jam Jadwal">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" id="btnSubmitEkskul" class="btn btn-submit-modal btn-block d-flex align-items-center justify-content-center" style="gap: 8px;">
                        <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-disk"></i></span> Simpan ke Database
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    // INJEKSI STYLE MENGHILANGKAN GARIS HITAM OUTLINE SWEETALERT
    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    // Live Search & Filter Kategori
    const searchInput = document.getElementById('cariEkskul');
    const filterKategori = document.getElementById('filterKategori');
    const cards = document.querySelectorAll('.card-item');

    function filterData() {
        const query = searchInput.value.toLowerCase();
        const category = filterKategori.value.toLowerCase();

        cards.forEach(card => {
            const nama = card.getAttribute('data-nama');
            const kat = card.getAttribute('data-kategori');
            const matchesSearch = nama.includes(query);
            const matchesCategory = category === "" || kat === category;

            card.style.display = (matchesSearch && matchesCategory) ? "block" : "none";
        });
    }

    if (searchInput) searchInput.addEventListener('keyup', filterData);
    if (filterKategori) filterKategori.addEventListener('change', filterData);

    // SPINNER LOADING ANIMASI DUAL RING PERSIS MAPEL & USER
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
                        border: 4px solid rgba(59, 130, 246, 0.15);
                        border-top-color: #3B82F6; border-right-color: #FF9100; border-bottom-color: #10B981;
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
                    @keyframes colorMorph { 0% { color: #3B82F6; } 50% { color: #FF9100; } 100% { color: #10B981; } }

                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-star ring-icon"></i>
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

    // POP-UP VALIDASI KUNING JIKA ADA FIELD KOSONG
    function showFieldWarning(fieldName, emptyInput) {
        if (emptyInput) emptyInput.focus();

        Swal.fire({
            html: `
                <style>
                    .swal2-popup { 
                        font-family: 'Plus Jakarta Sans', sans-serif !important; 
                        border-radius: 24px !important; 
                        padding: 22px 18px !important; 
                        width: 330px !important; 
                    }
                    .warn-icon-box {
                        width: 62px; height: 62px; background: #FFFBEB;
                        border: 2.5px solid #F59E0B; border-radius: 50%;
                        display: flex; align-items: center; justify-content: center;
                        margin: 4px auto 14px;
                        box-shadow: 0 8px 20px rgba(245, 158, 11, 0.18);
                    }
                    .warn-icon-box i { font-size: 32px; color: #F59E0B !important; line-height: 1; }
                    .alert-warn-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                    .warn-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 14px; }
                    .warn-text b { color: #D97706 !important; font-weight: 700 !important; }
                    .btn-understood {
                        width: 100% !important; 
                        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%) !important; 
                        color: #FFFFFF !important;
                        border-radius: 12px !important; 
                        padding: 10px 24px !important;
                        font-weight: 600 !important; 
                        font-size: 13px !important; 
                        border: none !important; 
                        box-shadow: 0 6px 16px rgba(245, 158, 11, 0.3) !important;
                        cursor: pointer; outline: none !important;
                    }
                </style>
                <div class="warn-icon-box"><i class="fi fi-rr-exclamation"></i></div>
                <div class="alert-warn-title">Bidang Belum Diisi!</div>
                <p class="warn-text">Kolom <b>${fieldName}</b> wajib diisi terlebih dahulu ya.</p>
            `,
            confirmButtonText: 'Oke, Mengerti',
            customClass: {
                confirmButton: 'btn-understood'
            },
            buttonsStyling: false
        });
    }

    // KONFIRMASI HAPUS EKSKUL MEWAH
    function confirmDelete(id, nama) {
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
                <div class="delete-title">Hapus Ekstrakurikuler?</div>
                <p class="delete-text">Kegiatan <b style="color: #1E293B;">${nama}</b> akan terhapus secara permanen dari database.</p>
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
                window.location.href = 'proses_ekskul.php?act=hapus&id=' + id;
            }
        });
    }

    $(document).ready(function() {
        // VALIDASI SWEETALERT SUBMIT FORM EKSKUL
        $('#formTambahEkskul').on('submit', function(e) {
            let fieldEmpty = '';
            let emptyInput = null;

            if (!$('#add_nama').val() || $('#add_nama').val().trim() === '') {
                fieldEmpty = 'Nama Ekstrakurikuler';
                emptyInput = $('#add_nama');
            } else if (!$('#add_hari').val() || $('#add_hari').val().trim() === '') {
                fieldEmpty = 'Hari Jadwal';
                emptyInput = $('#add_hari');
            } else if (!$('#add_jam').val() || $('#add_jam').val().trim() === '') {
                fieldEmpty = 'Jam Jadwal';
                emptyInput = $('#add_jam');
            }

            if (fieldEmpty !== '') {
                e.preventDefault();
                showFieldWarning(fieldEmpty, emptyInput);
            } else {
                $('#modalTambah').modal('hide');
            }
        });

        // NOTIFIKASI HASIL PROSES BERHASIL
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

        // NOTIFIKASI HASIL PROSES GAGAL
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