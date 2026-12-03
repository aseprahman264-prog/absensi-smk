<?php
session_start();

// PREVENT BROWSER CACHING (Cegah SweetAlert & State muncul ulang saat tekan Back/Forward)
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI & INCLUDE PATH (NAIK 2 TINGKAT)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. AMBIL DATA SETTING
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = mysqli_fetch_array($query_set);

$logo_sekolah = $s['logo_sekolah'] ?? 'default.png';
$nama_sekolah = $s['nama_sekolah'] ?? 'SMK';

// 3. LOGIKA FILTER & PAGINATION
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page > 1) ? ($page * $limit) - $limit : 0;

$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search_query  = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// WHERE CLAUSE (Filter Mata Pelajaran)
$where_clause = " WHERE 1=1 ";
if ($filter_status == 'dengan_guru') {
    $where_clause .= " AND (mapel.id_guru IS NOT NULL AND mapel.id_guru != '' AND mapel.id_guru != '0') ";
} elseif ($filter_status == 'tanpa_guru') {
    $where_clause .= " AND (mapel.id_guru IS NULL OR mapel.id_guru = '' OR mapel.id_guru = '0') ";
}

if ($search_query != '') {
    $where_clause .= " AND (mapel.nama_mapel LIKE '%$search_query%' OR mapel.kode_mapel LIKE '%$search_query%' OR guru.nama LIKE '%$search_query%') ";
}

// TOTAL DATA & PAGES
$total_res_query = "SELECT COUNT(*) as total FROM mapel LEFT JOIN guru ON mapel.id_guru = guru.id OR mapel.id_guru = guru.nip $where_clause";
$total_res  = mysqli_query($conn, $total_res_query);
$total_data = ($total_res) ? (mysqli_fetch_assoc($total_res)['total'] ?? 0) : 0;
$total_pages = ceil($total_data / $limit);

// 4. HITUNG STATISTIK HERO CARDS (TOTAL JP MENGIKUTI DATA DARI TABEL JADWAL)
$res_tm = mysqli_query($conn, "SELECT COUNT(*) as total FROM mapel");
$total_mapel = ($res_tm) ? (mysqli_fetch_assoc($res_tm)['total'] ?? 0) : 0;

$res_jp = mysqli_query($conn, "SELECT COALESCE(SUM(j.jumlah_jp), 0) as total 
                               FROM jadwal j 
                               INNER JOIN mapel m ON j.id_mapel = m.id 
                               WHERE COALESCE(j.jenis, 'pelajaran') = 'pelajaran'");
$total_jp = ($res_jp) ? (int)(mysqli_fetch_assoc($res_jp)['total'] ?? 0) : 0;

$avg_jp = ($total_mapel > 0) ? round($total_jp / $total_mapel, 1) : 0;

$res_tg = mysqli_query($conn, "SELECT COUNT(*) as total FROM mapel WHERE id_guru IS NULL OR id_guru = '' OR id_guru = '0'");
$tanpa_guru = ($res_tg) ? (mysqli_fetch_assoc($res_tg)['total'] ?? 0) : 0;

// Ringkasan Status Pengampu Mapel
$res_dengan_guru = mysqli_query($conn, "SELECT COUNT(*) as total FROM mapel WHERE id_guru IS NOT NULL AND id_guru != '' AND id_guru != '0'");
$count_dengan_guru = ($res_dengan_guru) ? (mysqli_fetch_assoc($res_dengan_guru)['total'] ?? 0) : 0;

// 5. TANGKAP FLASH SESSION & UNSET SEGERA (AMANKAN AGAR TIDAK MUNCUL BERULANG)
$edited_id   = $_SESSION['edited_id'] ?? null;
$sess_sukses = $_SESSION['sukses'] ?? null;
$sess_error  = $_SESSION['error'] ?? null;

unset($_SESSION['edited_id']);
unset($_SESSION['sukses']);
unset($_SESSION['error']);

// 6. PANGGIL TAMPILAN HEADER & SIDEBAR
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & ANIMATE.CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA -->
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    /* KEYFRAMES ANIMASI HALAMAN */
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
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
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
        box-shadow: 0 16px 32px rgba(29, 78, 216, 0.18);
    }

    .card-hero-blue {
        background: linear-gradient(135deg, #1D4ED8 0%, #38BDF8 100%);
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

    /* TOMBOL TAMBAH MAPEL HIJAU NEON */
    .btn-tambah-mapel {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
        border: none !important;
        height: 36px;
        font-size: 12px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        text-decoration: none !important;
        color: #FFFFFF !important;
        transition: all 0.2s ease;
    }

    .btn-tambah-mapel:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
    }

    /* BAR KECIL RINGKASAN STATUS PENGAMPU MAPEL */
    .gender-summary-box {
        background: #FFFFFF;
        border-radius: 14px;
        padding: 8px 16px;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.04);
        border: 1px solid #DBEAFE;
        display: inline-flex;
        align-items: center;
        gap: 15px;
        font-size: 11px;
    }

    /* BADGE SOFT TRANSLUCENT */
    .badge-translucent {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        border: 1px solid transparent;
    }

    .badge-trans-blue {
        background-color: rgba(59, 130, 246, 0.1);
        color: #1D4ED8;
        border-color: rgba(59, 130, 246, 0.2);
    }

    .badge-trans-green {
        background-color: rgba(16, 185, 129, 0.1);
        color: #047857;
        border-color: rgba(16, 185, 129, 0.2);
    }

    .badge-trans-cyan {
        background-color: rgba(6, 182, 212, 0.1);
        color: #0E7490;
        border-color: rgba(6, 182, 212, 0.25);
    }

    .badge-trans-amber {
        background-color: rgba(245, 158, 11, 0.12);
        color: #B45309;
        border-color: rgba(245, 158, 11, 0.25);
    }

    .badge-trans-red {
        background-color: rgba(239, 68, 68, 0.1);
        color: #B91C1C;
        border-color: rgba(239, 68, 68, 0.2);
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%) !important;
        color: #FFFFFF !important;
    }

    .badge-grad-amber {
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%) !important;
        color: #FFFFFF !important;
    }

    /* TOMBOL EXPORT SOFT */
    .btn-export-soft {
        height: 34px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 20px;
        padding: 0 16px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none !important;
        transition: all 0.2s ease;
    }

    .btn-export-excel-soft {
        background: rgba(16, 185, 129, 0.1);
        color: #047857 !important;
        border: 1px solid rgba(16, 185, 129, 0.25);
    }

    .btn-export-excel-soft:hover {
        background: rgba(16, 185, 129, 0.2);
        transform: translateY(-1px);
    }

    .btn-export-pdf-soft {
        background: rgba(239, 68, 68, 0.1);
        color: #B91C1C !important;
        border: 1px solid rgba(239, 68, 68, 0.25);
    }

    .btn-export-pdf-soft:hover {
        background: rgba(239, 68, 68, 0.2);
        transform: translateY(-1px);
    }

    /* STYLE KHUSUS BARIS BARU DI-EDIT */
    .tr-highlight-edited {
        background-color: #ECFDF5 !important;
        transition: background-color 0.5s ease;
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER WITH BADGE ICON & RINGKASAN WIDGET -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1E3A8A; font-size: 18px;">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-book-alt"></i></span>
                Manajemen Kurikulum & Mata Pelajaran
            </h4>
            <p class="m-0 small d-flex align-items-center mt-1" style="font-size: 11px; color: #3B82F6; font-weight: 600;">
                Kelola mata pelajaran, alokasi jam otomatis dari jadwal, dan data guru pengajar
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <!-- WIDGET RINGKASAN PENGAMPU -->
            <div class="gender-summary-box mr-2">
                <span class="font-weight-bold" style="color: #1E3A8A;"><i class="fi fi-rr-book-alt mr-1" style="color:#2563EB;"></i> Status Mapel:</span>
                <span style="color: #059669; font-weight: 600;"><i class="fi fi-rr-check-circle mr-1"></i> Ada Guru: <?= $count_dengan_guru ?></span>
                <span style="color: #DC2626; font-weight: 600;"><i class="fi fi-rr-cross-circle mr-1"></i> Kosong: <?= $tanpa_guru ?></span>
            </div>

            <!-- TOMBOL TAMBAH MAPEL HIJAU NEON -->
            <a href="tambah_mapel.php" class="btn btn-tambah-mapel rounded-pill px-3 font-weight-bold d-flex align-items-center">
                <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-add"></i></span> Tambah Mapel
            </a>
        </div>
    </div>

    <!-- CARDS HERO -->
    <div class="row mb-3">
        <!-- TOTAL MAPEL -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-1">
            <a href="mapel.php" class="card-hero card-hero-blue">
                <i class="fi fi-rr-books wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Mapel</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-books"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_mapel) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Mata Pelajaran</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> TOTAL</span>
                </div>
            </a>
        </div>

        <!-- TOTAL JP GLOBAL (DARI JADWAL) -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-2">
            <a href="../jadwal/jadwal.php" class="card-hero card-hero-green">
                <i class="fi fi-rr-clock wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Jam (Jadwal)</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-clock"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_jp) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">JP Terjadwal / Minggu</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-time-fast"></i> JADWAL</span>
                </div>
            </a>
        </div>

        <!-- RATA-RATA JP -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-3">
            <a href="../jadwal/rekap_jam_guru.php" class="card-hero card-hero-amber">
                <i class="fi fi-rr-chart-line-up wm-icon"></i>
                <div class="hero-top-row">
                    <span>Rata-Rata JP</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-chart-line-up"></i></div>
                </div>
                <div class="hero-val"><?= $avg_jp ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">JP Per Mapel</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-ruler-combined"></i> RATA-RATA</span>
                </div>
            </a>
        </div>

        <!-- TANPA GURU -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-4">
            <a href="mapel.php?status=tanpa_guru" class="card-hero card-hero-red">
                <i class="fi fi-rr-user-time wm-icon"></i>
                <div class="hero-top-row">
                    <span>Tanpa Guru</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-time"></i></div>
                </div>
                <div class="hero-val"><?= number_format($tanpa_guru) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Butuh Pengampu</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-exclamation"></i> KOSONG</span>
                </div>
            </a>
        </div>
    </div>

    <!-- FILTER BARIS -->
    <div class="filter-wrapper animate__animated animate__fadeIn">
        <form id="filterForm" action="" method="GET" class="row align-items-center form-row">
            <div class="col-md-5 my-1">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px; border-color: #DBEAFE;">
                            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-search"></i></span>
                        </span>
                    </div>
                    <input type="text" id="autoSearch" name="q" class="form-control search-input border-left-0" placeholder="Cari Nama Mapel, Kode, atau Guru..." value="<?= htmlspecialchars($search_query) ?>" autocomplete="off">
                </div>
            </div>
            <div class="col-md-3 my-1">
                <select name="status" class="form-control select-filter" onchange="this.form.submit()">
                    <option value="">-- Semua Status Guru --</option>
                    <option value="dengan_guru" <?= ($filter_status == 'dengan_guru') ? 'selected' : '' ?>>Dengan Guru Pengampu</option>
                    <option value="tanpa_guru" <?= ($filter_status == 'tanpa_guru') ? 'selected' : '' ?>>Belum Ada Guru (Kosong)</option>
                </select>
            </div>
            <div class="col-md-2 my-1">
                <select name="limit" class="form-control select-filter" onchange="this.form.submit()">
                    <option value="10" <?= ($limit == 10) ? 'selected' : '' ?>>10 Data</option>
                    <option value="20" <?= ($limit == 20) ? 'selected' : '' ?>>20 Data</option>
                    <option value="50" <?= ($limit == 50) ? 'selected' : '' ?>>50 Data</option>
                </select>
            </div>
            <div class="col-md-2 my-1 d-flex">
                <a href="mapel.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-primary d-flex align-items-center w-100 justify-content-center" style="height: 36px; font-size: 12px; border: 1px solid #DBEAFE; text-decoration: none;">
                    <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-refresh"></i></span> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- TOMBOL AKSI ATAS TABEL -->
    <div class="action-row animate__animated animate__fadeIn">
        <div class="d-flex" style="gap: 10px;">
            <a href="export_excel_mapel.php?status=<?= $filter_status ?>&q=<?= urlencode($search_query) ?>" class="btn-export-soft btn-export-excel-soft">
                <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-file-excel"></i></span> Excel
            </a>
            <a href="export_pdf_mapel.php?status=<?= $filter_status ?>&q=<?= urlencode($search_query) ?>" class="btn-export-soft btn-export-pdf-soft">
                <span class="icon-badge icon-badge-sm badge-grad-red" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-file-pdf"></i></span> PDF
            </a>
        </div>
        <button type="button" class="btn btn-sm rounded-pill px-3 font-weight-bold d-flex align-items-center" style="border: 1.5px solid #2563EB; color: #2563EB; height: 34px; background: white; font-size: 11px;" data-toggle="modal" data-target="#modalImportMapel">
            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-cloud-upload"></i></span> Import Mapel
        </button>
    </div>

    <!-- TABEL DATA MAPEL -->
    <div class="table-card animate__animated animate__fadeInUp">
        <div class="table-responsive">
            <table class="table table-hover table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="uppercase" style="background: #F8FAFC; color: #1E3A8A; letter-spacing: 0.5px; font-size: 11px;">
                        <th class="border-0 py-3 pl-3">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-book-alt"></i></span> Mata Pelajaran
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-key"></i></span> Kode Mapel
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-amber mr-1"><i class="fi fi-rr-clock"></i></span> Beban Jam (Jadwal)
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-user"></i></span> Guru Pengampu
                        </th>
                        <th class="border-0 py-3 text-center">
                            <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-settings-sliders"></i></span> Aksi
                        </th>
                    </tr>
                </thead>
                <tbody style="color: #1E3A8A;">
                    <?php
                    // Query mapel + otomatis hitung total JP & jumlah sesi dari tabel jadwal
                    $query_mapel_sql = "SELECT mapel.*, 
                                               guru.nama AS nama_guru, 
                                               guru.foto, 
                                               guru.nip,
                                               COALESCE(jdw.total_jp_jadwal, 0) AS total_jp_jadwal,
                                               COALESCE(jdw.total_sesi_jadwal, 0) AS total_sesi_jadwal
                                        FROM mapel 
                                        LEFT JOIN guru ON mapel.id_guru = guru.id OR mapel.id_guru = guru.nip 
                                        LEFT JOIN (
                                            SELECT id_mapel, 
                                                   SUM(jumlah_jp) AS total_jp_jadwal,
                                                   COUNT(id_jadwal) AS total_sesi_jadwal
                                            FROM jadwal
                                            WHERE COALESCE(jenis, 'pelajaran') = 'pelajaran'
                                            GROUP BY id_mapel
                                        ) jdw ON jdw.id_mapel = mapel.id
                                        $where_clause 
                                        ORDER BY mapel.id DESC LIMIT $start, $limit";
                    $ambildata = mysqli_query($conn, $query_mapel_sql);

                    if ($ambildata && mysqli_num_rows($ambildata) > 0) {
                        while ($row = mysqli_fetch_assoc($ambildata)) {
                            $has_guru    = !empty($row['nama_guru']);
                            $foto_db     = $row['foto'] ?? '';
                            $avatar_guru = $has_guru
                                ? ((!empty($foto_db)) ? "../../assets/img/guru/" . $foto_db : "https://ui-avatars.com/api/?name=" . urlencode($row['nama_guru']) . "&background=2563EB&color=fff&bold=true")
                                : "https://ui-avatars.com/api/?name=Belum+Ada&background=EF4444&color=fff&bold=true";

                            $jp_jadwal   = (int)$row['total_jp_jadwal'];
                            $sesi_jadwal = (int)$row['total_sesi_jadwal'];

                            // CEK APAKAH BARIS INI ADALAH BARIS YANG BARU DI-EDIT ATAU DITAMBAH
                            $is_edited = ($edited_id && $row['id'] == $edited_id);
                    ?>
                            <tr class="<?= $is_edited ? 'tr-highlight-edited' : '' ?>">
                                <td class="py-3 pl-3">
                                    <div class="d-flex align-items-center">
                                        <span class="icon-badge badge-grad-blue mr-3" style="width: 38px; height: 38px; font-size: 16px; border-radius: 12px;"><i class="fi fi-rr-document"></i></span>
                                        <div>
                                            <p class="m-0" style="font-size: 12px; color: <?= $is_edited ? '#059669' : '#1E3A8A' ?>; font-weight: <?= $is_edited ? '800' : '600' ?>;">
                                                <?= htmlspecialchars($row['nama_mapel']) ?>
                                                <?php if ($is_edited): ?>
                                                    <span class="badge badge-success ml-1" style="font-size: 9px; background: #10B981; border-radius: 10px; padding: 3px 7px;">Baru Diperbarui</span>
                                                <?php endif; ?>
                                            </p>
                                            <small class="d-flex align-items-center mt-1" style="font-size: 10px; color: #3B82F6;">
                                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span> ID Mapel: #<?= $row['id'] ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <span class="badge-translucent badge-trans-cyan" style="font-weight: <?= $is_edited ? '800' : '600' ?>;">
                                        <span class="icon-badge icon-badge-sm badge-grad-cyan" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-key"></i></span>
                                        <?= strtoupper(htmlspecialchars($row['kode_mapel'] ?: 'N/A')) ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <?php if ($jp_jadwal > 0): ?>
                                        <span class="badge-translucent badge-trans-blue" style="font-weight: 700;">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-clock"></i></span>
                                            <?= number_format($jp_jadwal) ?> JP / Minggu
                                        </span>
                                        <div class="mt-1">
                                            <small style="font-size: 10px; color: #059669; font-weight: 600;">
                                                <i class="fi fi-rr-calendar-check mr-1"></i>Tercatat di <?= $sesi_jadwal ?> sesi jadwal
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge-translucent badge-trans-amber">
                                            <span class="icon-badge icon-badge-sm badge-grad-amber" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-time-forward"></i></span>
                                            0 JP (Belum Terjadwal)
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $avatar_guru ?>" class="rounded-circle mr-2" width="32" height="32" style="box-shadow: 0 2px 6px rgba(37, 99, 235, 0.15); object-fit:cover;">
                                        <?php if ($has_guru): ?>
                                            <span class="badge-translucent badge-trans-green" style="font-weight: <?= $is_edited ? '800' : '600' ?>;">
                                                <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-user"></i></span>
                                                <?= htmlspecialchars($row['nama_guru']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-translucent badge-trans-red">
                                                <span class="icon-badge icon-badge-sm badge-grad-red" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-cross-circle"></i></span>
                                                Belum Ditentukan
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex justify-content-center" style="gap: 6px;">
                                        <a href="edit_mapel.php?id=<?= $row['id'] ?>" class="btn-circle-action badge-grad-blue" title="Edit"><i class="fi fi-rr-edit"></i></a>
                                        <button onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['nama_mapel'])) ?>')" class="btn-circle-action badge-grad-red" title="Hapus"><i class="fi fi-rr-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                    <?php
                        }
                    } else {
                        echo "<tr><td colspan='5' class='text-center py-4 small' style='color: #3B82F6;'>Tidak ada data mata pelajaran ditemukan</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PAGINASI -->
    <?php if ($total_pages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                        <a class="page-link shadow-sm" href="?page=<?= $i ?>&limit=<?= $limit ?>&status=<?= $filter_status ?>&q=<?= urlencode($search_query) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<!-- MODAL IMPORT MAPEL -->
<div class="modal fade" id="modalImportMapel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 10px 30px rgba(37, 99, 235, 0.15);">
            <form action="proses_import_mapel.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header border-0 p-3 pb-0">
                    <h6 class="modal-title font-weight-bold d-flex align-items-center" style="color: #1E3A8A; font-size: 14px;">
                        <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-cloud-upload"></i></span> Import Data Mapel
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-3">
                    <div class="text-center p-3 mb-3" style="background: #F8FAFC; border: 1.5px dashed #BFDBFE; border-radius: 12px;">
                        <div class="icon-badge badge-grad-green mx-auto mb-2" style="width: 40px; height: 40px; font-size: 20px; border-radius: 12px;">
                            <i class="fi fi-rr-file-excel"></i>
                        </div>
                        <p class="small mb-2 font-weight-bold" style="font-size: 11px; color: #1E3A8A;">Gunakan template resmi kami</p>
                        <a href="generate_template_mapel.php" class="btn btn-xs btn-success rounded-pill px-3 py-1 shadow-sm d-inline-flex align-items-center" style="font-size: 10px; background: #10B981; border:none; text-decoration: none;">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-download"></i></span> Unduh Template
                        </a>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small d-flex align-items-center mb-2" style="color: #1E3A8A; font-size: 11px;">
                            <span class="icon-badge icon-badge-sm badge-grad-amber mr-1"><i class="fi fi-rr-document"></i></span> Pilih File Excel
                        </label>
                        <input type="file" name="file_mapel" class="form-control-file small" style="font-size: 11px;" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 pt-0">
                    <button type="submit" name="import" class="btn btn-primary btn-block rounded-pill font-weight-bold d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); border: none; height: 36px; font-size: 12px; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);">
                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-play"></i></span> Mulai Proses Import
                    </button>
                </div>
            </form>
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

    // INJEKSI STYLE UNTUK MENGHILANGKAN GARIS FOKUS SWEETALERT2
    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    // SPINNER LOADING ANIMASI DUAL RING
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
                        border: 4px solid rgba(37, 99, 235, 0.15);
                        border-top-color: #2563EB;
                        border-right-color: #F59E0B;
                        border-bottom-color: #10B981;
                        border-radius: 50%;
                        animation: ringRotate 0.9s linear infinite;
                    }
                    .ring-inner {
                        position: absolute;
                        width: 68%; height: 68%;
                        border: 3.5px solid rgba(16, 185, 129, 0.15);
                        border-top-color: #10B981;
                        border-left-color: #06B6D4;
                        border-radius: 50%;
                        animation: ringRotateReverse 0.7s linear infinite;
                    }
                    .ring-icon {
                        font-size: 22px; color: #10B981;
                        animation: colorMorph 1.2s infinite alternate;
                    }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #2563EB; } 50% { color: #F59E0B; } 100% { color: #10B981; } }

                    .spin-title { font-size: 15px; font-weight: 700; color: #1E3A8A; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-book-alt ring-icon"></i>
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

    // KONFIRMASI HAPUS MAPEL
    function confirmDelete(id, nama) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup {
                        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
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
                    .delete-title { font-size: 17px; font-weight: 700; color: #1E3A8A; margin-bottom: 6px; }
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
                        background: #EFF6FF !important; color: #2563EB !important;
                        border-radius: 12px !important; padding: 10.5px 22px !important;
                        font-weight: 600 !important; font-size: 13px !important;
                        border: none !important; cursor: pointer !important; outline: none !important;
                    }
                </style>
                <div class="delete-icon-box">
                    <i class="fi fi-rr-trash"></i>
                </div>
                <div class="delete-title">Hapus Mata Pelajaran?</div>
                <p class="delete-text">Data mapel <b style="color: #1E3A8A;">${nama}</b> akan terhapus permanen dari sistem database.</p>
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
                window.location.href = "proses_mapel.php?id=" + id;
            }
        });
    }

    $(document).ready(function() {
        // LIVE SEARCH WITH DEBOUNCE
        let timerSearch;
        $('#autoSearch').on('keyup input', function() {
            clearTimeout(timerSearch);
            timerSearch = setTimeout(function() {
                $('#filterForm').submit();
            }, 500);
        });

        const searchInput = $('#autoSearch');
        if (searchInput.val().length > 0) {
            const val = searchInput.val();
            searchInput.val('').focus().val(val);
        }

        // EXECUTE SWEETALERT
        <?php if ($sess_sukses): ?>
            showActionSpinner("Memproses Data", "Menyinkronkan ke database...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 75,
                        spread: 65,
                        origin: {
                            y: 0.65
                        },
                        colors: ['#10B981', '#2563EB', '#F59E0B', '#06B6D4']
                    });
                }
                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                            .green-check-perfect { width: 62px; height: 62px; background: #ECFDF5; border: 2.5px solid #10B981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.18); }
                            .green-check-perfect svg { width: 34px; height: 34px; stroke: #10B981; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; fill: none; }
                            .alert-green-title { font-size: 18px; font-weight: 700; color: #1E3A8A; margin-bottom: 6px; }
                            .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .succ-text b, .succ-text strong { color: #1E3A8A !important; font-weight: 700 !important; }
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
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                            .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                            .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                            .alert-err-title { font-size: 17px; font-weight: 700; color: #1E3A8A; margin-bottom: 4px; }
                            .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                            .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                            .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3) !important; border: none !important; cursor: pointer; outline: none !important; }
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