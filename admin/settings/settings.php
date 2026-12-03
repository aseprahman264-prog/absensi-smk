<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

// Deteksi ID Admin (Gunakan ID 3 jika session kosong)
$id_user = (isset($_SESSION['id_user'])) ? $_SESSION['id_user'] : 3;

// --- 1. AMBIL DATA SEKOLAH ---
$res_school = mysqli_query($conn, "SELECT * FROM setting_sekolah WHERE id_setting = 1");
$s = mysqli_fetch_assoc($res_school);
if (!$s) {
    mysqli_query($conn, "INSERT INTO setting_sekolah (id_setting, nama_sekolah) VALUES (1, 'Nama Instansi')");
    $s = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM setting_sekolah WHERE id_setting = 1"));
}

// --- 2. AMBIL DATA ADMIN ---
$res_admin = mysqli_query($conn, "SELECT * FROM admin WHERE id_user = '$id_user'");
$data = mysqli_fetch_assoc($res_admin);

// TANGKAP FLASH SESSION & UNSET SEGERA
$sess_sukses = $_SESSION['sukses'] ?? null;
$sess_error  = $_SESSION['error'] ?? null;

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
<link rel="stylesheet" href="../assets/css/luxury-table.css">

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

    /* STYLE CARD HERO PERSIS HALAMAN MAPEL.PHP */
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
        font-size: 22px;
        font-weight: 700;
        margin: 10px 0 2px 0;
        line-height: 1.2;
        position: relative;
        z-index: 2;
        text-overflow: ellipsis;
        overflow: hidden;
        white-space: nowrap;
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

    /* CARD MEWAH SETTINGS FORM */
    .settings-card-luxury {
        background: #ffffff;
        border-radius: 24px;
        padding: 28px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
        margin-bottom: 24px;
    }

    .form-control-luxury {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        padding: 10px 16px;
        font-size: 12.5px;
        font-weight: 600;
        color: #1E293B;
        transition: all 0.25s ease;
    }

    .form-control-luxury:focus {
        background: #FFFFFF;
        border-color: #3B82F6;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.12);
        outline: none;
    }

    .label-luxury {
        font-weight: 700;
        color: #1B2559;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .img-preview-avatar {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid #FFFFFF;
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.25);
        transition: all 0.3s ease;
    }

    .img-preview-avatar:hover {
        transform: scale(1.05);
        box-shadow: 0 12px 25px rgba(59, 130, 246, 0.35);
    }

    .logo-box-luxury {
        width: 100%;
        height: 140px;
        background: #F8FAFC;
        border: 2px dashed #CBD5E1;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        overflow: hidden;
        padding: 10px;
    }

    .logo-box-luxury img {
        max-height: 100%;
        max-width: 100%;
        object-fit: contain;
    }

    /* TOMBOL SIMPAN ELEGAN */
    .btn-gradient-submit {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #ffffff !important;
        border: none;
        height: 42px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 12px;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none !important;
        padding: 0 24px;
        cursor: pointer;
        gap: 8px;
    }

    .btn-gradient-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
        color: #ffffff !important;
    }

    .btn-blue-submit {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        box-shadow: 0 4px 14px rgba(59, 130, 246, 0.3);
    }

    .btn-blue-submit:hover {
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.4);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER BAR WITH SUBTEXT (TANPA TOMBOL KEMBALI) -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-settings"></i></span>
                Pengaturan Sistem & Identitas Sekolah
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kelola akun administrator utama, logo, dan profil resmi instansi sekolah
            </p>
        </div>
    </div>

    <!-- CARDS HERO (STYLE PERSIS HALAMAN MAPEL.PHP) -->
    <div class="row mb-4">
        <!-- ADMINISTRATOR -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-purple">
                <i class="fi fi-rr-user-gear wm-icon"></i>
                <div class="hero-top-row">
                    <span>Administrator</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-gear"></i></div>
                </div>
                <div class="hero-val"><?= htmlspecialchars($data['username'] ?? 'Admin') ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Pengelola Utama Sistem</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-shield-check"></i> ADMIN</span>
                </div>
            </a>
        </div>

        <!-- INSTANSI SEKOLAH -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-building wm-icon"></i>
                <div class="hero-top-row">
                    <span>Instansi Sekolah</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                </div>
                <div class="hero-val"><?= htmlspecialchars($s['nama_sekolah'] ?? 'SMK') ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Identitas Resmi Aplikasi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check"></i> AKTIF</span>
                </div>
            </a>
        </div>

        <!-- TAHUN AJARAN -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-calendar wm-icon"></i>
                <div class="hero-top-row">
                    <span>Tahun Ajaran</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-calendar"></i></div>
                </div>
                <div class="hero-val"><?= htmlspecialchars($s['tahun_ajaran'] ?? '-') ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Periode Operasional</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-time-fast"></i> PERIODE</span>
                </div>
            </a>
        </div>
    </div>

    <div class="row">
        <!-- FORM PROFIL ADMIN -->
        <div class="col-lg-4 mb-4">
            <div class="settings-card-luxury h-100">
                <div class="d-flex align-items-center mb-4" style="gap: 8px;">
                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-shield-check"></i></span>
                    <h5 class="m-0 font-weight-bold" style="color: #1B2559; font-size: 15px;">Profil Administrator</h5>
                </div>

                <!-- NOVALIDATE DISINI AGAR VALIDASI HTML BAWAAN MATI DIGANTI SWEETALERT -->
                <form id="formAdminProfile" action="proses_settings.php" method="POST" enctype="multipart/form-data" novalidate>
                    <div class="text-center mb-4">
                        <div class="position-relative d-inline-block">
                            <img src="../../assets/img/users/<?php echo (isset($data['foto']) && !empty($data['foto']) ? $data['foto'] : 'default.png'); ?>" class="img-preview-avatar" id="adminPreview">
                        </div>
                        <div class="mt-3">
                            <label class="btn btn-xs rounded-pill px-3 py-1 font-weight-bold shadow-sm d-inline-flex align-items-center" style="background: #F8FAFC; border: 1px solid #CBD5E1; color: #1B2559; font-size: 10px; cursor: pointer; gap: 4px;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-camera"></i></span> Ganti Foto Admin
                                <input type="file" name="foto" class="d-none" onchange="document.getElementById('adminPreview').src = window.URL.createObjectURL(this.files[0])">
                            </label>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-user"></i></span> Nama Lengkap
                        </label>
                        <input type="text" id="admin_nama" name="nama_lengkap" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($data['nama_lengkap']) ? $data['nama_lengkap'] : ''); ?>" data-name="Nama Lengkap Admin">
                    </div>

                    <div class="form-group mb-3">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-id-badge"></i></span> Username Login
                        </label>
                        <input type="text" id="admin_user" name="username" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($data['username']) ? $data['username'] : ''); ?>" data-name="Username Login">
                    </div>

                    <div class="form-group mb-3">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-envelope"></i></span> Email Admin
                        </label>
                        <input type="email" id="admin_email" name="email" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($data['email']) ? $data['email'] : ''); ?>">
                    </div>

                    <div class="form-group mb-4">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-red"><i class="fi fi-rr-key"></i></span> Password Baru
                        </label>
                        <input type="password" name="password_baru" class="form-control-luxury w-100" placeholder="•••••••• (Kosongkan jika tak diubah)">
                    </div>

                    <button type="submit" name="btn_update_admin" id="btnAdminSubmit" class="btn-gradient-submit btn-blue-submit w-100">
                        <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-check"></i></span> Simpan Profil Admin
                    </button>
                </form>
            </div>
        </div>

        <!-- FORM IDENTITAS SEKOLAH -->
        <div class="col-lg-8 mb-4">
            <div class="settings-card-luxury h-100">
                <div class="d-flex align-items-center mb-4" style="gap: 8px;">
                    <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-building"></i></span>
                    <h5 class="m-0 font-weight-bold" style="color: #1B2559; font-size: 15px;">Identitas Resmi Sekolah</h5>
                </div>

                <!-- NOVALIDATE DISINI AGAR VALIDASI HTML BAWAAN MATI DIGANTI SWEETALERT -->
                <form id="formSchoolIdentity" action="proses_settings.php" method="POST" enctype="multipart/form-data" novalidate>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-picture"></i></span> Logo Sekolah
                            </label>
                            <div class="logo-box-luxury">
                                <img src="../../assets/img/<?php echo (isset($s['logo_sekolah']) && !empty($s['logo_sekolah']) ? $s['logo_sekolah'] : 'default_logo.png'); ?>" id="schoolPreview">
                            </div>
                            <label class="btn btn-xs rounded-pill px-3 py-1 font-weight-bold shadow-sm d-flex align-items-center justify-content-center w-100" style="background: #F8FAFC; border: 1px solid #CBD5E1; color: #1B2559; font-size: 10px; cursor: pointer; gap: 4px;">
                                <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-cloud-upload"></i></span> Unggah Logo Baru
                                <input type="file" name="logo_sekolah" class="d-none" onchange="document.getElementById('schoolPreview').src = window.URL.createObjectURL(this.files[0])">
                            </label>
                        </div>

                        <div class="col-md-8">
                            <div class="form-group mb-3">
                                <label class="label-luxury">
                                    <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-graduation-cap"></i></span> Nama Sekolah / Instansi
                                </label>
                                <input type="text" id="school_nama" name="nama_sekolah" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($s['nama_sekolah']) ? $s['nama_sekolah'] : ''); ?>" data-name="Nama Sekolah / Instansi">
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group mb-3">
                                    <label class="label-luxury">
                                        <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-document-signed"></i></span> NPSN Sekolah
                                    </label>
                                    <input type="text" id="school_npsn" name="npsn" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($s['npsn']) ? $s['npsn'] : ''); ?>" data-name="NPSN Sekolah">
                                </div>
                                <div class="col-md-6 form-group mb-3">
                                    <label class="label-luxury">
                                        <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-calendar"></i></span> Tahun Ajaran
                                    </label>
                                    <input type="text" id="school_ta" name="tahun_ajaran" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($s['tahun_ajaran']) ? $s['tahun_ajaran'] : ''); ?>" data-name="Tahun Ajaran">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-envelope"></i></span> Email Sekolah
                            </label>
                            <input type="email" name="email_sekolah" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($s['email_sekolah']) ? $s['email_sekolah'] : ''); ?>">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-phone-call"></i></span> No. Telepon
                            </label>
                            <input type="text" name="telp_sekolah" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($s['telp_sekolah']) ? $s['telp_sekolah'] : ''); ?>">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-user-tie"></i></span> Kepala Sekolah
                            </label>
                            <input type="text" name="kepsek" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($s['kepsek']) ? $s['kepsek'] : ''); ?>">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-marker"></i></span> Kota / Kabupaten
                            </label>
                            <input type="text" name="kabupaten_kota" class="form-control-luxury w-100" value="<?php echo htmlspecialchars(isset($s['kabupaten_kota']) ? $s['kabupaten_kota'] : ''); ?>">
                        </div>
                        <div class="col-md-12 form-group mb-4">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-home"></i></span> Alamat Lengkap
                            </label>
                            <textarea name="alamat" class="form-control-luxury w-100" rows="2"><?php echo htmlspecialchars(isset($s['alamat']) ? $s['alamat'] : ''); ?></textarea>
                        </div>
                    </div>

                    <div class="text-right">
                        <button type="submit" name="btn_save_school" id="btnSchoolSubmit" class="btn-gradient-submit">
                            <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-disk"></i></span> Simpan Perubahan Sekolah
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

    // SPINNER LOADING ANIMASI DUAL RING PERSIS MAPEL & JADWAL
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
                    <i class="fi fi-rr-settings ring-icon"></i>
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

    // FUNGI POP-UP VALIDASI KUNING JIKA ADA FIELD KOSONG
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

    $(document).ready(function() {
        // VALIDASI SWEETALERT FORM ADMIN PROFILE
        $('#formAdminProfile').on('submit', function(e) {
            let fieldEmpty = '';
            let emptyInput = null;

            const fieldsToCheck = [{
                    id: '#admin_nama',
                    name: 'Nama Lengkap Admin'
                },
                {
                    id: '#admin_user',
                    name: 'Username Login'
                }
            ];

            for (let f of fieldsToCheck) {
                const el = $(f.id);
                if (!el.val() || el.val().trim() === '') {
                    fieldEmpty = f.name;
                    emptyInput = el;
                    break;
                }
            }

            if (fieldEmpty !== '') {
                e.preventDefault();
                showFieldWarning(fieldEmpty, emptyInput);
            } else {
                const btn = $('#btnAdminSubmit');
                btn.html('<span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-refresh"></i></span> Menyimpan...');
                btn.css({
                    'opacity': '0.7',
                    'pointer-events': 'none'
                });
            }
        });

        // VALIDASI SWEETALERT FORM IDENTITAS SEKOLAH
        $('#formSchoolIdentity').on('submit', function(e) {
            let fieldEmpty = '';
            let emptyInput = null;

            const fieldsToCheck = [{
                    id: '#school_nama',
                    name: 'Nama Sekolah / Instansi'
                },
                {
                    id: '#school_npsn',
                    name: 'NPSN Sekolah'
                },
                {
                    id: '#school_ta',
                    name: 'Tahun Ajaran'
                }
            ];

            for (let f of fieldsToCheck) {
                const el = $(f.id);
                if (!el.val() || el.val().trim() === '') {
                    fieldEmpty = f.name;
                    emptyInput = el;
                    break;
                }
            }

            if (fieldEmpty !== '') {
                e.preventDefault();
                showFieldWarning(fieldEmpty, emptyInput);
            } else {
                const btn = $('#btnSchoolSubmit');
                btn.html('<span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-refresh"></i></span> Menyimpan...');
                btn.css({
                    'opacity': '0.7',
                    'pointer-events': 'none'
                });
            }
        });

        // NOTIFIKASI HASIL PROSES BERHASIL (GREEN POPUP + CONFETTI)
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

        // NOTIFIKASI HASIL PROSES GAGAL (RED POPUP)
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