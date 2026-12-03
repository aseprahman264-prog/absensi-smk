<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI UTAMA
require_once '../includes/config.php';

/** @var mysqli $conn */

// Proteksi Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// 2. AMBIL DATA USER ADMIN & PETUGAS
$query = mysqli_query($conn, "SELECT * FROM admin ORDER BY id_user DESC");

// 3. HITUNG RINGKASAN STATISTIK USER
$count_admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM admin WHERE role = 'admin'"))['total'] ?? 0;
$count_petugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM admin WHERE role = 'petugas'"))['total'] ?? 0;
$total_users = $count_admin + $count_petugas;

// TANGKAP FLASH SESSION & UNSET SEGERA
$sess_sukses = $_SESSION['sukses'] ?? null;
$sess_error  = $_SESSION['error'] ?? null;

unset($_SESSION['sukses']);
unset($_SESSION['error']);

// 4. PANGGIL TAMPILAN HEADER & SIDEBAR
include '../includes/header.php';
include '../includes/sidebar.php';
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
    .btn-tambah-user {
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

    .btn-tambah-user:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
        color: #FFFFFF !important;
    }

    /* FOTO AVATAR & PREVIEW */
    .user-avatar-luxury {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        object-fit: cover;
        box-shadow: 0 2px 6px rgba(59, 130, 246, 0.25);
        border: 2px solid #FFFFFF;
    }

    .preview-img-luxury {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        object-fit: cover;
        margin-bottom: 12px;
        border: 4px solid #FFFFFF;
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.25);
        transition: all 0.3s ease;
    }

    .form-control-luxury {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        padding: 9px 14px;
        font-size: 12px;
        font-weight: 600;
        color: #1E293B;
        transition: all 0.3s ease;
    }

    .form-control-luxury:focus {
        background: #FFFFFF;
        border-color: #3B82F6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.12);
        outline: none;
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

    /* BADGE ROLE TABEL TERANG & KONTRAST */
    .badge-role-admin {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%) !important;
        color: #FFFFFF !important;
        font-weight: 700 !important;
        font-size: 10px !important;
        padding: 5px 12px !important;
        border-radius: 50px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        box-shadow: 0 3px 8px rgba(59, 130, 246, 0.25);
    }

    .badge-role-petugas {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
        color: #FFFFFF !important;
        font-weight: 700 !important;
        font-size: 10px !important;
        padding: 5px 12px !important;
        border-radius: 50px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        box-shadow: 0 3px 8px rgba(16, 185, 129, 0.25);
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
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-users-alt"></i></span>
                Manajemen User Sistem
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kelola hak akses akun Administrator dan Petugas Pengelola Sistem
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <!-- WIDGET RINGKASAN STATUS OPERASIONAL -->
            <div class="summary-status-box mr-2">
                <span class="font-weight-bold text-dark"><i class="fi fi-rr-shield-check mr-1" style="color:#3B82F6;"></i> Hak Akses:</span>
                <span style="color: #3B82F6; font-weight: 600;"><i class="fi fi-rr-shield-check mr-1"></i> Admin: <?= $count_admin ?></span>
                <span style="color: #10B981; font-weight: 600;"><i class="fi fi-rr-user-gear mr-1"></i> Petugas: <?= $count_petugas ?></span>
            </div>

            <!-- TOMBOL TAMBAH HIJAU NEON -->
            <button type="button" class="btn btn-tambah-user font-weight-bold" onclick="tambahUser()">
                <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-user-add"></i></span> Tambah User Baru
            </button>
        </div>
    </div>

    <!-- CARDS HERO (STYLE PERSIS HALAMAN MAPEL.PHP) -->
    <div class="row mb-4">
        <!-- TOTAL ADMIN -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-purple">
                <i class="fi fi-rr-shield-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Administrator</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-shield-check"></i></div>
                </div>
                <div class="hero-val"><?= number_format($count_admin) ?> User</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Akses Penuh Sistem</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-shield-check"></i> FULL ACCESS</span>
                </div>
            </a>
        </div>

        <!-- PETUGAS SISTEM -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-gear wm-icon"></i>
                <div class="hero-top-row">
                    <span>Petugas Sistem</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-gear"></i></div>
                </div>
                <div class="hero-val"><?= number_format($count_petugas) ?> User</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Akses Modul Terbatas</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check"></i> PETUGAS</span>
                </div>
            </a>
        </div>

        <!-- TOTAL PENGGUNA TERDAFTAR -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Pengguna</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_users) ?> Akun</div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Semua User Terdaftar</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> TERDAFTAR</span>
                </div>
            </a>
        </div>
    </div>

    <!-- TABEL DATA USER MEWAH -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="text-muted uppercase" style="background: #F9FAFD; letter-spacing: 0.5px; font-size: 11px;">
                        <th class="border-0 py-3 pl-3">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Profil User
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-purple mr-1"><i class="fi fi-rr-id-badge"></i></span> Username
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-shield-check"></i></span> Role Access
                        </th>
                        <th class="border-0 py-3">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-check-circle"></i></span> Status Akun
                        </th>
                        <th class="border-0 py-3 text-center">
                            <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-settings-sliders"></i></span> Aksi
                        </th>
                    </tr>
                </thead>
                <tbody style="color: #1B2559; font-weight: 500;">
                    <?php
                    if ($query && mysqli_num_rows($query) > 0) :
                        while ($row = mysqli_fetch_assoc($query)) :
                            $nama_tampil = $row['nama_lengkap'] ?? $row['username'];
                            $id_unik     = $row['id_user'];
                            $role_user   = strtolower($row['role'] ?? 'petugas');

                            // Logika Foto Profil User
                            $path_foto = "../assets/img/users/" . ($row['foto'] ?? '');
                            $foto_final = (!empty($row['foto']) && file_exists($path_foto))
                                ? $path_foto
                                : "https://ui-avatars.com/api/?name=" . urlencode($nama_tampil) . "&background=3B82F6&color=fff&bold=true";
                    ?>
                            <tr>
                                <td class="py-3 pl-3">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $foto_final ?>" class="user-avatar-luxury mr-3">
                                        <div>
                                            <p class="m-0 font-weight-bold" style="font-size: 12.5px; color: #1B2559;"><?= htmlspecialchars($nama_tampil) ?></p>
                                            <small class="text-muted d-flex align-items-center mt-1" style="font-size: 10px;">
                                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span> ID: #<?= $id_unik ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <span class="uid-badge-grad badge-grad-blue d-inline-flex align-items-center">
                                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-at"></i></span>
                                        <?= htmlspecialchars($row['username']) ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <?php if ($role_user === 'admin') : ?>
                                        <span class="badge-role-admin">
                                            <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.25); color:#fff; width: 14px; height: 14px; font-size: 8px; margin-right: 4px;"><i class="fi fi-rr-shield-check"></i></span> ADMIN (FULL)
                                        </span>
                                    <?php else : ?>
                                        <span class="badge-role-petugas">
                                            <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.25); color:#fff; width: 14px; height: 14px; font-size: 8px; margin-right: 4px;"><i class="fi fi-rr-user-gear"></i></span> PETUGAS
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <div class="badge-status-grad badge-grad-green">
                                        <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 8px;">
                                            <i class="fi fi-rr-check-circle"></i>
                                        </span>
                                        AKTIF
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex justify-content-center" style="gap: 8px;">
                                        <button type="button" onclick="editUser(<?= htmlspecialchars(json_encode($row)) ?>)" class="btn-action-solid-edit" title="Edit Profil User">
                                            <i class="fi fi-rr-edit" style="font-size: 13px;"></i>
                                        </button>
                                        <button type="button" onclick="confirmDelete('<?= $id_unik ?>', '<?= addslashes(htmlspecialchars($nama_tampil)) ?>')" class="btn-action-solid-delete" title="Hapus User">
                                            <i class="fi fi-rr-trash" style="font-size: 13px;"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                    <?php
                        endwhile;
                    else :
                        echo "<tr><td colspan='5' class='text-center py-4 text-muted small'>Belum ada data user terdaftar</td></tr>";
                    endif;
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- MODAL TAMBAH / EDIT USER -->
<div class="modal fade" id="modalUser" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 24px; border: none; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);">
            <!-- NOVALIDATE UNTUK MEMATIKAN VALIDASI HTML BROWSER BAWAAN -->
            <form id="formUserModal" action="proses_user.php" method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="id" id="user_id">
                <input type="hidden" name="aksi" id="form_aksi">

                <div class="modal-header border-0 p-4 pb-0">
                    <h6 class="modal-title font-weight-bold d-flex align-items-center" id="modalTitle" style="color: #1B2559; font-size: 16px; gap: 8px;">
                        <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-user-add"></i></span> Tambah User Baru
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="outline: none;"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body p-4">
                    <div class="text-center mb-4">
                        <img id="img_preview" src="https://ui-avatars.com/api/?name=User&background=F4F7FE&color=3B82F6&bold=true" class="preview-img-luxury">
                        <div>
                            <label class="btn btn-xs rounded-pill px-3 py-1 font-weight-bold shadow-sm d-inline-flex align-items-center" style="background: #F8FAFC; border: 1px solid #CBD5E1; color: #1B2559; font-size: 10px; cursor: pointer; gap: 4px;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-camera"></i></span> Pilih Foto Profil
                                <input type="file" name="foto" id="inputFoto" class="d-none" accept="image/*">
                            </label>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-user"></i></span> Nama Lengkap
                            </label>
                            <input type="text" name="nama" id="user_nama" class="form-control-luxury w-100" data-name="Nama Lengkap User">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="label-luxury">
                                <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-at"></i></span> Username
                            </label>
                            <input type="text" name="username" id="user_username" class="form-control-luxury w-100" data-name="Username Login">
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-red"><i class="fi fi-rr-key"></i></span> Password
                        </label>
                        <input type="password" name="password" id="user_password" class="form-control-luxury w-100" placeholder="••••••••" data-name="Password Akun">
                        <small class="text-muted mt-1 d-block" id="pass_hint" style="font-size: 10px;">Kosongkan jika tidak ingin mengganti password</small>
                    </div>

                    <div class="form-group mb-2">
                        <label class="label-luxury">
                            <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-shield-check"></i></span> Role Access
                        </label>
                        <select name="role" id="user_role" class="form-control-luxury w-100">
                            <option value="admin">Admin (Full Access)</option>
                            <option value="petugas">Petugas (Limited Access)</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" id="btnSubmitUser" class="btn btn-submit-modal btn-block d-flex align-items-center justify-content-center" style="gap: 8px;">
                        <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-disk"></i></span> Simpan Data User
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

    // PREVIEW FOTO UPLOAD
    $('#inputFoto').on('change', function() {
        const [file] = this.files;
        if (file) {
            $('#img_preview').attr('src', URL.createObjectURL(file));
        }
    });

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
                    <i class="fi fi-rr-users-alt ring-icon"></i>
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
                <p class="warn-text">Kolom <b>${fieldName}</b> wajib diisi terlebih dahulu ya mas.</p>
            `,
            confirmButtonText: 'Oke, Mengerti',
            customClass: {
                confirmButton: 'btn-understood'
            },
            buttonsStyling: false
        });
    }

    function tambahUser() {
        $('#modalTitle').html('<span class="icon-badge badge-grad-blue"><i class="fi fi-rr-user-add"></i></span> Tambah User Baru');
        $('#form_aksi').val('tambah');
        $('#user_id').val('');
        $('#user_nama').val('');
        $('#user_username').val('');
        $('#user_password').val('');
        $('#user_role').val('admin');
        $('#pass_hint').hide();
        $('#img_preview').attr('src', 'https://ui-avatars.com/api/?name=User&background=F4F7FE&color=3B82F6&bold=true');
        $('#modalUser').modal('show');
    }

    function editUser(data) {
        $('#modalTitle').html('<span class="icon-badge badge-grad-blue"><i class="fi fi-rr-edit"></i></span> Edit Profil User');
        $('#form_aksi').val('edit');
        $('#user_id').val(data.id_user);
        $('#user_nama').val(data.nama_lengkap);
        $('#user_username').val(data.username);
        $('#user_password').val('');
        $('#user_role').val(data.role);
        $('#pass_hint').show();

        if (data.foto) {
            $('#img_preview').attr('src', '../assets/img/users/' + data.foto);
        } else {
            $('#img_preview').attr('src', 'https://ui-avatars.com/api/?name=' + encodeURIComponent(data.nama_lengkap) + '&background=3B82F6&color=fff&bold=true');
        }

        $('#modalUser').modal('show');
    }

    // KONFIRMASI HAPUS USER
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
                <div class="delete-title">Hapus Akun User?</div>
                <p class="delete-text">Akun user <b style="color: #1E293B;">${nama}</b> akan terhapus secara permanen dari database.</p>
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
                window.location.href = `proses_user.php?aksi=hapus&id=${id}`;
            }
        });
    }

    $(document).ready(function() {
        // VALIDASI SWEETALERT SUBMIT MODAL FORM USER
        $('#formUserModal').on('submit', function(e) {
            let fieldEmpty = '';
            let emptyInput = null;
            const aksi = $('#form_aksi').val();

            if (!$('#user_nama').val() || $('#user_nama').val().trim() === '') {
                fieldEmpty = 'Nama Lengkap User';
                emptyInput = $('#user_nama');
            } else if (!$('#user_username').val() || $('#user_username').val().trim() === '') {
                fieldEmpty = 'Username Login';
                emptyInput = $('#user_username');
            } else if (aksi === 'tambah' && (!$('#user_password').val() || $('#user_password').val().trim() === '')) {
                fieldEmpty = 'Password Akun';
                emptyInput = $('#user_password');
            }

            if (fieldEmpty !== '') {
                e.preventDefault();
                showFieldWarning(fieldEmpty, emptyInput);
            } else {
                $('#modalUser').modal('hide');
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

<?php include '../includes/footer.php'; ?>