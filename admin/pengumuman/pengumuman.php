<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$self_page = basename($_SERVER['PHP_SELF']);

// --- FITUR HAPUS (PRG PATTERN) ---
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $delete   = mysqli_query($conn, "DELETE FROM pengumuman WHERE id = '$id_hapus'");
    if ($delete) {
        $_SESSION['sukses'] = "Data siaran pengumuman telah berhasil dihapus dari sistem.";
    } else {
        $_SESSION['error']  = "Gagal menghapus pengumuman: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
    }
    header("Location: $self_page");
    exit();
}

// --- FITUR TOGGLE STATUS (PRG PATTERN) ---
if (isset($_GET['toggle_id']) && isset($_GET['set_status'])) {
    $id_toggle   = (int)$_GET['toggle_id'];
    $status_baru = ($_GET['set_status'] === 'aktif') ? 'aktif' : 'nonaktif';

    if ($status_baru === 'aktif') {
        mysqli_query($conn, "UPDATE pengumuman SET status = 'nonaktif'");
    }

    $update_status = mysqli_query($conn, "UPDATE pengumuman SET status = '$status_baru' WHERE id = '$id_toggle'");
    if ($update_status) {
        $label_st = ($status_baru === 'aktif') ? '<b>AKTIF (Mengudara)</b>' : '<b>DRAFT (Non-Aktif)</b>';
        $_SESSION['sukses'] = "Status siaran pengumuman berhasil diubah menjadi $label_st.";
    } else {
        $_SESSION['error']  = "Gagal memperbarui status siaran: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
    }
    header("Location: $self_page");
    exit();
}

// --- LOGIKA SIMPAN (DENGAN EXPIRED DATE & PRG PATTERN) ---
if (isset($_POST['simpan'])) {
    $pesan_raw = isset($_POST['isi_pengumuman']) ? trim($_POST['isi_pengumuman']) : '';
    $pesan     = mysqli_real_escape_string($conn, $pesan_raw);
    $target    = mysqli_real_escape_string($conn, isset($_POST['target_user']) ? trim($_POST['target_user']) : 'semua');
    $type      = mysqli_real_escape_string($conn, isset($_POST['type']) ? trim($_POST['type']) : 'primary');
    $status    = mysqli_real_escape_string($conn, isset($_POST['status']) ? trim($_POST['status']) : 'aktif');
    $durasi    = (int)(isset($_POST['durasi_hari']) ? $_POST['durasi_hari'] : 0);

    if ($pesan_raw === '') {
        $_SESSION['error'] = "Kolom <b>Isi Pesan Siaran</b> wajib diisi terlebih dahulu sebelum dipublikasikan.";
        header("Location: $self_page");
        exit();
    }

    $berakhir_pada = "NULL";
    if ($durasi > 0) {
        $date_calc     = date('Y-m-d', strtotime("+$durasi days"));
        $berakhir_pada = "'$date_calc'";
    }

    if ($status === 'aktif') {
        mysqli_query($conn, "UPDATE pengumuman SET status = 'nonaktif' WHERE status = 'aktif'");
    }

    $query = "INSERT INTO pengumuman (isi, target, type, status, created_at, berakhir_pada) 
              VALUES ('$pesan', '$target', '$type', '$status', NOW(), $berakhir_pada)";
    $insert = mysqli_query($conn, $query);

    if ($insert) {
        $_SESSION['sukses'] = ($status === 'aktif')
            ? "Pengumuman baru berhasil diterbitkan dan sedang <b>mengudara</b> ke <b>" . strtoupper(htmlspecialchars($target)) . "</b>."
            : "Pesan pengumuman berhasil disimpan sebagai <b>DRAFT</b>.";
    } else {
        $_SESSION['error']  = "Gagal menyimpan pengumuman: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
    }
    header("Location: $self_page");
    exit();
}

// AMBIL DATA SIARAN AKTIF (Hanya yang aktif DAN belum kadaluarsa)
$query_aktif = mysqli_query($conn, "SELECT * FROM pengumuman 
    WHERE status = 'aktif' 
    AND (berakhir_pada IS NULL OR berakhir_pada >= CURDATE()) 
    ORDER BY id DESC LIMIT 1");
$data_aktif = $query_aktif ? mysqli_fetch_assoc($query_aktif) : null;

// AMBIL RIWAYAT & HITUNG STATISTIK
$histori_list   = [];
$stat_total     = 0;
$stat_aktif     = 0;
$stat_draft     = 0;
$stat_urgent    = 0;

$histori = mysqli_query($conn, "SELECT * FROM pengumuman ORDER BY id DESC");
if ($histori && mysqli_num_rows($histori) > 0) {
    while ($h = mysqli_fetch_assoc($histori)) {
        $histori_list[] = $h;
        $stat_total++;
        if (isset($h['status']) && $h['status'] === 'aktif') {
            $stat_aktif++;
        } else {
            $stat_draft++;
        }
        if (isset($h['type']) && $h['type'] === 'danger') {
            $stat_urgent++;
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

    /* CARD CONTAINER ELITE */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    .form-control-minimal {
        background: #F4F7FE !important;
        border: 1px solid #E0E5F2 !important;
        border-radius: 12px !important;
        padding: 8px 16px !important;
        height: 44px !important;
        font-size: 12.5px;
        font-weight: 600;
        color: #1B2559;
        transition: all 0.3s ease;
        line-height: 1.5;
    }

    textarea.form-control-minimal {
        height: auto !important;
        padding-top: 12px !important;
        padding-bottom: 12px !important;
    }

    .form-control-minimal:focus {
        background: #ffffff !important;
        border-color: #3B82F6 !important;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }

    select.form-control-minimal {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
        padding-top: 6px !important;
        padding-bottom: 6px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23A3AED0' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 14px;
    }

    .label-lux {
        font-size: 10px;
        font-weight: 800;
        color: #64748B;
        margin-bottom: 6px;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        display: flex;
        align-items: center;
    }

    .type-box {
        display: flex;
        gap: 10px;
    }

    .type-option {
        flex: 1;
        position: relative;
        margin: 0;
    }

    .type-option input {
        position: absolute;
        opacity: 0;
        width: 100%;
        height: 100%;
        cursor: pointer;
        z-index: 2;
    }

    .btn-type {
        border-radius: 14px;
        height: 66px;
        border: 1.5px solid #E0E5F2;
        text-align: center;
        font-weight: 800;
        font-size: 11px;
        color: #64748B;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        transition: all 0.25s ease;
        background: #F4F7FE;
    }

    .btn-type i {
        font-size: 16px;
    }

    .type-option input:checked+.btn-type.t-primary {
        border-color: #3B82F6;
        color: #1D4ED8;
        background: #EFF6FF;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.14);
    }

    .type-option input:checked+.btn-type.t-warning {
        border-color: #FF9100;
        color: #EA580C;
        background: #FFF7ED;
        box-shadow: 0 4px 12px rgba(255, 145, 0, 0.14);
    }

    .type-option input:checked+.btn-type.t-danger {
        border-color: #EF4444;
        color: #DC2626;
        background: #FEF2F2;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.14);
    }

    /* TABLE MODERN UI */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
        min-width: 720px;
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
        padding: 13px 18px !important;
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
    <!-- HEADER PANEL BROADCAST -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-bullhorn"></i></span>
                Broadcast Center & Pengumuman
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kelola siaran pesan dan instruksi pengumuman resmi ke seluruh pengguna sistem
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <span style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); color: white; padding: 0 16px; height: 36px; border-radius: 50px; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(6, 182, 212, 0.25);">
                <i class="fi fi-rr-clock"></i> <span id="clock">00:00:00</span> WIB
            </span>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK PENGUMUMAN -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi fi-rr-megaphone wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Siaran</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-megaphone"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_total); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Riwayat Pengumuman</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-apps"></i> ARSIP</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-signal-alt-2 wm-icon"></i>
                <div class="hero-top-row">
                    <span>Sedang Mengudara</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-signal-alt-2"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_aktif); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tampil di Dashboard User</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> ON AIR</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-folder wm-icon"></i>
                <div class="hero-top-row">
                    <span>Draft / Non-Aktif</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-folder"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_draft); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tersimpan Belum Tayang</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-time-fast"></i> DRAFT</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-exclamation wm-icon"></i>
                <div class="hero-top-row">
                    <span>Siaran Urgent</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-exclamation"></i></div>
                </div>
                <div class="hero-val"><?= number_format($stat_urgent); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Prioritas Tinggi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-bell"></i> PENTING</span>
                </div>
            </a>
        </div>
    </div>

    <!-- FORM BUAT PESAN & PREVIEW -->
    <div class="row mb-4">
        <!-- FORM INPUT -->
        <div class="col-lg-7 mb-4 mb-lg-0">
            <div class="elite-card reveal">
                <div class="d-flex align-items-center mb-4 pb-2" style="border-bottom: 1.5px dashed #E2E8F0; gap: 8px;">
                    <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-edit-alt"></i></span>
                    <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 13.5px;">Buat Pesan Siaran Baru</h6>
                </div>

                <form id="formBroadcast" action="" method="POST" novalidate>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="label-lux">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-users"></i></span> Target Audience
                            </label>
                            <select name="target_user" class="form-control form-control-minimal">
                                <option value="semua">Semua Pengguna</option>
                                <option value="guru">Khusus Guru</option>
                                <option value="siswa">Khusus Siswa</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="label-lux">
                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-calendar"></i></span> Masa Aktif
                            </label>
                            <select name="durasi_hari" class="form-control form-control-minimal">
                                <option value="0">Selamanya</option>
                                <option value="1">1 Hari</option>
                                <option value="3">3 Hari</option>
                                <option value="7">7 Hari</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="label-lux">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-shield-check"></i></span> Status Publikasi
                            </label>
                            <select name="status" class="form-control form-control-minimal">
                                <option value="aktif">Terbitkan Langsung</option>
                                <option value="nonaktif">Simpan Draft</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="label-lux mb-2">
                            <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-flag"></i></span> Level Urgensi Siaran
                        </label>
                        <div class="type-box">
                            <label class="type-option">
                                <input type="radio" name="type" value="primary" checked>
                                <div class="btn-type t-primary"><i class="fi fi-rr-info"></i><span>INFO</span></div>
                            </label>
                            <label class="type-option">
                                <input type="radio" name="type" value="warning">
                                <div class="btn-type t-warning"><i class="fi fi-rr-exclamation"></i><span>WARNING</span></div>
                            </label>
                            <label class="type-option">
                                <input type="radio" name="type" value="danger">
                                <div class="btn-type t-danger"><i class="fi fi-rr-bell"></i><span>URGENT</span></div>
                            </label>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="label-lux">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-document"></i></span> Isi Pesan Siaran <span class="text-danger ml-1">*</span>
                        </label>
                        <textarea id="isi_pengumuman" name="isi_pengumuman" class="form-control form-control-minimal" rows="4" placeholder="Tuliskan pesan atau instruksi pengumuman di sini..."></textarea>
                    </div>

                    <button type="submit" name="simpan" class="btn btn-primary rounded-pill w-100 font-weight-bold d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 42px; font-size: 13px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); gap: 8px;">
                        <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-paper-plane"></i></span> Publikasikan Pesan Siaran
                    </button>
                </form>
            </div>
        </div>

        <!-- LIVE PREVIEW CARD -->
        <div class="col-lg-5">
            <div class="elite-card reveal" style="background: #FFFFFF; height: 100%; display: flex; flex-direction: column;">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2" style="border-bottom: 1.5px dashed #E2E8F0;">
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-eye"></i></span>
                        <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 13.5px;">Live Broadcast Preview</h6>
                    </div>
                    <?php if ($data_aktif): ?>
                        <span style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 3px 10px; border-radius: 50px; font-weight: 700; font-size: 9.5px;">
                            ● ON AIR
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($data_aktif):
                    $border_col = '#3B82F6';
                    $bg_soft    = '#F8FAFC';
                    $type_label = 'INFO';
                    $type_grad  = 'badge-grad-blue';
                    if ($data_aktif['type'] === 'warning') {
                        $border_col = '#FF9100';
                        $bg_soft    = '#FFFBEB';
                        $type_label = 'WARNING';
                        $type_grad  = 'badge-grad-orange';
                    } elseif ($data_aktif['type'] === 'danger') {
                        $border_col = '#EF4444';
                        $bg_soft    = '#FEF2F2';
                        $type_label = 'URGENT';
                        $type_grad  = 'badge-grad-red';
                    }
                ?>
                    <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between" style="background: <?= $bg_soft ?>; border-radius: 18px; border: 1px solid #E2E8F0; border-left: 5px solid <?= $border_col ?>;">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 6px;">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <span class="<?= $type_grad ?>" style="padding: 3px 10px; border-radius: 50px; font-weight: 700; font-size: 10px;">
                                        <?= $type_label ?>
                                    </span>
                                    <span style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); color: white; padding: 3px 10px; border-radius: 50px; font-weight: 700; font-size: 10px;">
                                        TARGET: <?= strtoupper(htmlspecialchars($data_aktif['target'])); ?>
                                    </span>
                                </div>
                                <small class="text-muted font-weight-bold" style="font-size: 10.5px;">
                                    <i class="fi fi-rr-clock"></i> <?= date('d M Y, H:i', strtotime($data_aktif['created_at'])); ?> WIB
                                </small>
                            </div>
                            <p class="m-0 font-weight-bold" style="color: #1B2559; font-size: 13px; line-height: 1.65;">
                                <?= nl2br(htmlspecialchars($data_aktif['isi'])); ?>
                            </p>
                        </div>

                        <div class="mt-3 pt-2 d-flex align-items-center justify-content-between" style="border-top: 1px dashed #CBD5E1;">
                            <span class="text-muted font-weight-bold" style="font-size: 10.5px;">Masa Berlaku:</span>
                            <?php if (!empty($data_aktif['berakhir_pada'])): ?>
                                <span style="background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); color: white; padding: 3px 10px; border-radius: 50px; font-weight: 700; font-size: 10px;">
                                    Berakhir <?= date('d M Y', strtotime($data_aktif['berakhir_pada'])); ?>
                                </span>
                            <?php else: ?>
                                <span style="background: #E2E8F0; color: #475569; padding: 3px 10px; border-radius: 50px; font-weight: 700; font-size: 10px;">
                                    Selamanya
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 flex-grow-1 d-flex flex-column align-items-center justify-content-center text-muted" style="background: #F8FAFC; border-radius: 18px; border: 1px dashed #CBD5E1;">
                        <span class="icon-badge badge-grad-cyan mb-2" style="width: 44px; height: 44px; font-size: 18px; border-radius: 14px;">
                            <i class="fi fi-rr-megaphone"></i>
                        </span>
                        <p class="font-weight-bold small m-0 mt-2">Tidak ada siaran aktif yang sedang mengudara.</p>
                        <span style="font-size: 11px;">Terbitkan pesan baru atau aktifkan dari riwayat di bawah.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RIWAYAT SIARAN TABLE -->
    <div class="elite-card reveal">
        <div class="d-flex align-items-center mb-3 pb-2" style="border-bottom: 1.5px dashed #E2E8F0; gap: 8px;">
            <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-time-past"></i></span>
            <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 13.5px;">Riwayat Broadcast Pesan</h6>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
                <thead>
                    <tr>
                        <th style="padding-left: 18px !important;">Waktu Siaran</th>
                        <th>Isi Pesan</th>
                        <th>Target</th>
                        <th>Level</th>
                        <th>Exp Date</th>
                        <th class="text-center">Status</th>
                        <th class="text-right" style="padding-right: 18px !important; width: 90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($histori_list)): ?>
                        <?php foreach ($histori_list as $row):
                            $lvl_grad  = 'badge-grad-blue';
                            $lvl_label = 'INFO';
                            if (isset($row['type']) && $row['type'] === 'warning') {
                                $lvl_grad  = 'badge-grad-orange';
                                $lvl_label = 'WARNING';
                            } elseif (isset($row['type']) && $row['type'] === 'danger') {
                                $lvl_grad  = 'badge-grad-red';
                                $lvl_label = 'URGENT';
                            }
                        ?>
                            <tr>
                                <td style="padding-left: 18px !important;">
                                    <small class="font-weight-bold text-muted" style="font-size: 11px;">
                                        <?= date('d M Y, H:i', strtotime($row['created_at'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="font-weight-bold text-truncate" style="max-width: 280px; color: #1B2559; font-size: 12.5px;" title="<?= htmlspecialchars($row['isi']); ?>">
                                        <?= htmlspecialchars($row['isi']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); color: white; padding: 3px 11px; border-radius: 50px; font-weight: 700; font-size: 10px; display: inline-block;">
                                        <?= strtoupper(htmlspecialchars($row['target'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="<?= $lvl_grad ?>" style="padding: 3px 10px; border-radius: 50px; font-weight: 700; font-size: 10px; display: inline-block;">
                                        <?= $lvl_label ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted font-weight-bold" style="font-size: 11px;">
                                        <?= !empty($row['berakhir_pada']) ? date('d M Y', strtotime($row['berakhir_pada'])) : 'Selamanya'; ?>
                                    </small>
                                </td>
                                <td class="text-center">
                                    <?php if ($row['status'] === 'aktif'): ?>
                                        <a href="?toggle_id=<?= $row['id']; ?>&set_status=nonaktif"
                                            title="Klik untuk menonaktifkan siaran"
                                            style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 10px; display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="fi fi-rr-check-circle"></i> AKTIF
                                        </a>
                                    <?php else: ?>
                                        <a href="?toggle_id=<?= $row['id']; ?>&set_status=aktif"
                                            title="Klik untuk menerbitkan siaran"
                                            style="background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%); color: white; padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 10px; display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="fi fi-rr-time-fast"></i> DRAFT
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right" style="padding-right: 18px !important;">
                                    <button type="button"
                                        class="btn-action-icon badge-grad-red btn-hapus-broadcast"
                                        data-href="?hapus=<?= $row['id']; ?>"
                                        title="Hapus Siaran">
                                        <i class="fi fi-rr-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted small">
                                <span class="icon-badge badge-grad-blue mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-folder-open"></i></span>
                                <div class="font-weight-bold mt-2">Belum ada riwayat pengumuman yang tersimpan.</div>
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

    function updateClock() {
        const now = new Date();
        const h = now.getHours().toString().padStart(2, '0');
        const m = now.getMinutes().toString().padStart(2, '0');
        const s = now.getSeconds().toString().padStart(2, '0');
        document.getElementById('clock').textContent = h + ":" + m + ":" + s;
    }
    setInterval(updateClock, 1000);
    updateClock();

    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    function showFieldWarning(titleText, descHtml, targetEl) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 325px !important; }
                    .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; animation: shakeX 0.45s ease; }
                    .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                    @keyframes shakeX { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }
                    .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                    .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                    .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                    .btn-retry { width: 100% !important; background: linear-gradient(135deg, #EF4444, #DC2626) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3) !important; border: none !important; cursor: pointer; }
                </style>
                <div class="err-icon-box"><i class="fi fi-rr-exclamation"></i></div>
                <div class="alert-err-title">${titleText}</div>
                <p class="err-text">${descHtml}</p>
            `,
            confirmButtonText: 'Lengkapi Sekarang',
            customClass: {
                confirmButton: 'btn-retry'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then(() => {
            if (targetEl) {
                targetEl.focus();
                targetEl.style.borderColor = '#EF4444';
            }
        });
    }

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
                    <i class="fi fi-rr-bullhorn ring-icon"></i>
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

        // VALIDASI ISI PESAN SIARAN
        const formBroadcast = document.getElementById('formBroadcast');
        const isiInput = document.getElementById('isi_pengumuman');

        if (formBroadcast) {
            formBroadcast.addEventListener('submit', function(e) {
                if (!isiInput.value.trim()) {
                    e.preventDefault();
                    showFieldWarning('Pesan Siaran Kosong', 'Kolom <b>Isi Pesan Siaran</b> wajib diisi sebelum dipublikasikan.', isiInput);
                }
            });
        }

        // KONFIRMASI HAPUS SIARAN
        document.querySelectorAll('.btn-hapus-broadcast').forEach(btn => {
            btn.addEventListener('click', function() {
                const href = this.getAttribute('data-href');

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
                        <div class="delete-title">Hapus Siaran Ini?</div>
                        <p class="delete-text">Data pengumuman akan dihapus permanen dari riwayat sistem.</p>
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
        }

        $pesan_error = null;
        if (isset($_SESSION['error'])) {
            $pesan_error = $_SESSION['error'];
            unset($_SESSION['error']);
        }
        ?>

        // NOTIFIKASI SUKSES
        <?php if ($pesan_sukses): ?>
            showActionSpinner("Memproses Broadcast", "Menyinkronkan siaran ke sistem...", function() {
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
            showActionSpinner("Memvalidasi Siaran", "Mengecek kendala sistem...", function() {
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