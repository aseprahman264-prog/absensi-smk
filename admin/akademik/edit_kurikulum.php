<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Ambil ID dari URL dan proteksi
$id_kurikulum = isset($_GET['id']) ? mysqli_real_escape_string($conn, trim($_GET['id'])) : '';

// Ambil data kurikulum lama
$query_data = mysqli_query($conn, "SELECT * FROM kurikulum WHERE id_kurikulum = '$id_kurikulum'");
$data = $query_data ? mysqli_fetch_assoc($query_data) : null;

// Jika data tidak ditemukan
if (!$data) {
    $_SESSION['error'] = "Data kurikulum tidak ditemukan atau sudah dihapus dari sistem.";
    header("Location: data_kurikulum.php");
    exit();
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

    /* FORM CARD & CONTROLS */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 30px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    .form-control-minimal {
        background: #F4F7FE !important;
        border: 1px solid #E0E5F2 !important;
        border-radius: 12px !important;
        padding: 8px 16px !important;
        height: 46px !important;
        font-size: 13px;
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
        border-color: #FF9100 !important;
        box-shadow: 0 4px 12px rgba(255, 145, 0, 0.15) !important;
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
        background-position: right 16px center;
        background-size: 14px;
    }

    .label-lux {
        font-size: 10.5px;
        font-weight: 800;
        color: #64748B;
        margin-bottom: 8px;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        display: flex;
        align-items: center;
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER FORM EDIT KURIKULUM -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-orange" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-edit"></i></span>
                Edit Data Kurikulum
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Perbarui konfigurasi dan struktur standar pendidikan sekolah
            </p>
        </div>
        <a href="data_kurikulum.php" class="btn-luxury-back">
            <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Data Kurikulum
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="elite-card reveal">
                <!-- JUDUL SEKSI FORM -->
                <div class="d-flex align-items-center justify-content-between mb-4 pb-2" style="border-bottom: 1.5px dashed #E2E8F0; flex-wrap: wrap; gap: 8px;">
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-document"></i></span>
                        <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 13.5px;">Perbarui Konfigurasi Kurikulum</h6>
                    </div>
                    <span style="background: #FFF7ED; color: #EA580C; border: 1px solid #FED7AA; padding: 3px 10px; border-radius: 50px; font-size: 10.5px; font-weight: 700;">
                        ID #<?= $data['id_kurikulum'] ?>
                    </span>
                </div>

                <form id="formEditKurikulum" action="proses_kurikulum.php" method="POST" novalidate>
                    <input type="hidden" name="aksi" value="edit">
                    <input type="hidden" name="id_kurikulum" value="<?= $data['id_kurikulum'] ?>">

                    <div class="mb-3">
                        <label class="label-lux">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-document"></i></span> Nama Kurikulum <span class="text-danger ml-1">*</span>
                        </label>
                        <input type="text" id="nama_kurikulum" name="nama_kurikulum" class="form-control form-control-minimal" value="<?= htmlspecialchars($data['nama_kurikulum']) ?>">
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="label-lux">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-calendar"></i></span> Tahun Versi <span class="text-danger ml-1">*</span>
                            </label>
                            <input type="number" id="tahun" name="tahun" min="2000" max="2099" class="form-control form-control-minimal" value="<?= htmlspecialchars($data['tahun'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="label-lux">
                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-time-fast"></i></span> Tahun Mulai <span class="text-danger ml-1">*</span>
                            </label>
                            <input type="number" id="tahun_mulai" name="tahun_mulai" min="2000" max="2099" class="form-control form-control-minimal" value="<?= htmlspecialchars($data['tahun_mulai'] ?? ($data['tahun'] ?? '')) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="label-lux">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-shield-check"></i></span> Status <span class="text-danger ml-1">*</span>
                            </label>
                            <select id="status" name="status" class="form-control form-control-minimal">
                                <option value="Aktif" <?= (isset($data['status']) && $data['status'] == 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                                <option value="Tidak Aktif" <?= (isset($data['status']) && $data['status'] == 'Tidak Aktif') ? 'selected' : '' ?>>Tidak Aktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="label-lux">
                            <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-edit"></i></span> Keterangan Singkat
                        </label>
                        <textarea id="keterangan" name="keterangan" class="form-control form-control-minimal" rows="3" placeholder="Tuliskan catatan tambahan mengenai skema kurikulum ini..."><?= htmlspecialchars($data['keterangan'] ?? '') ?></textarea>
                    </div>

                    <div class="pt-3" style="border-top: 1.5px dashed #E2E8F0;">
                        <button type="submit" class="btn btn-warning text-white rounded-pill w-100 font-weight-bold d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%); border: none; height: 42px; font-size: 13px; box-shadow: 0 4px 12px rgba(255, 145, 0, 0.3); gap: 8px;">
                            <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-disk"></i></span> Perbarui Data Kurikulum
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
                        font-size: 22px; color: #FF9100;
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
                    <i class="fi fi-rr-edit ring-icon"></i>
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

        // VALIDASI FIELD FORM EDIT KURIKULUM
        const form = document.getElementById('formEditKurikulum');
        const namaInput = document.getElementById('nama_kurikulum');
        const tahunInput = document.getElementById('tahun');
        const mulaiInput = document.getElementById('tahun_mulai');

        if (form) {
            form.addEventListener('submit', function(e) {
                const namaVal = namaInput.value.trim();
                const tahunVal = tahunInput.value.trim();
                const mulaiVal = mulaiInput.value.trim();

                if (!namaVal) {
                    e.preventDefault();
                    showFieldWarning('Nama Kurikulum Kosong', 'Kolom <b>Nama Kurikulum</b> wajib diisi terlebih dahulu.', namaInput);
                    return;
                }

                if (!tahunVal || tahunVal.length !== 4 || parseInt(tahunVal, 10) < 2000) {
                    e.preventDefault();
                    showFieldWarning('Tahun Versi Tidak Valid', 'Kolom <b>Tahun Versi</b> wajib diisi 4 digit tahun yang valid.', tahunInput);
                    return;
                }

                if (!mulaiVal || mulaiVal.length !== 4 || parseInt(mulaiVal, 10) < 2000) {
                    e.preventDefault();
                    showFieldWarning('Tahun Mulai Tidak Valid', 'Kolom <b>Tahun Mulai</b> wajib diisi 4 digit tahun yang valid.', mulaiInput);
                    return;
                }
            });
        }

        <?php
        $pesan_error = null;
        if (isset($_SESSION['error'])) {
            $pesan_error = $_SESSION['error'];
            unset($_SESSION['error']);
        } elseif (isset($_SESSION['notifikasi'])) {
            $pesan_error = $_SESSION['notifikasi'];
            unset($_SESSION['notifikasi']);
        }
        ?>

        // NOTIFIKASI ERROR SERVER
        <?php if ($pesan_error): ?>
            showActionSpinner("Memvalidasi Data", "Mengecek konfigurasi kurikulum...", function() {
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
                        <div class="alert-err-title">Gagal Memperbarui!</div>
                        <p class="err-text"><?= $pesan_error ?></p>
                    `,
                    confirmButtonText: 'Perbaiki Data',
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