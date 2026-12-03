<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

if (!isset($_GET['id'])) {
    header("Location: jadwal_absensi.php");
    exit();
}

$id = (int)$_GET['id'];
$query_old = mysqli_query($conn, "SELECT * FROM jadwal_absensi WHERE id = '$id'");
$data = mysqli_fetch_assoc($query_old);

if (!$data) {
    header("Location: jadwal_absensi.php");
    exit();
}

$sess_error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & ANIMATE.CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-animated {
        animation: slideUpFade 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 24px 30px;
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

    /* CARD MEWAH FORM PROPORSIOL (COL-LG-8) */
    .glass-card {
        background: white;
        border-radius: 20px;
        border: 1px solid rgba(224, 229, 242, 0.8);
        box-shadow: 0 10px 30px rgba(67, 24, 255, 0.04);
        overflow: hidden;
    }

    .card-header-custom {
        background: linear-gradient(135deg, #4318FF 0%, #3B82F6 100%);
        padding: 22px 28px;
        color: white;
    }

    /* LABEL FORM DENGAN SPASI LEGA */
    .form-group label {
        color: #1B2559;
        font-weight: 700;
        font-size: 11px;
        letter-spacing: 0.3px;
        margin-bottom: 8px;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-control-modern {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        padding: 10px 16px;
        height: 44px;
        font-size: 12.5px;
        font-weight: 600;
        color: #1E293B;
        transition: all 0.25s ease;
        width: 100%;
    }

    .form-control-modern:focus {
        background: #FFFFFF;
        border-color: #4318FF;
        box-shadow: 0 4px 12px rgba(67, 24, 255, 0.12);
        color: #1E293B;
        outline: none;
    }

    /* TOGGLE SWITCH IOS STYLE */
    .status-toggle-card {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 14px;
        padding: 14px 18px;
    }

    .custom-switch-ios {
        position: relative;
        display: inline-block;
        width: 48px;
        height: 26px;
        margin: 0;
    }

    .custom-switch-ios input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider-ios {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #10B981;
        transition: .3s;
        border-radius: 34px;
    }

    .slider-ios:before {
        position: absolute;
        content: "";
        height: 20px;
        width: 20px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .3s;
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
    }

    .custom-switch-ios input:checked+.slider-ios {
        background-color: #EF4444;
    }

    .custom-switch-ios input:checked+.slider-ios:before {
        transform: translateX(22px);
    }

    /* TOMBOL AKSI */
    .btn-save {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white;
        border: none;
        border-radius: 50px;
        padding: 9px 26px;
        font-weight: 700;
        font-size: 12px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.4);
        color: white;
    }

    .btn-cancel {
        background: #F1F5F9;
        color: #64748B;
        border: 1px solid #E2E8F0;
        border-radius: 50px;
        padding: 9px 22px;
        font-weight: 700;
        font-size: 12px;
        transition: all 0.2s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-cancel:hover {
        background: #E2E8F0;
        color: #1E293B;
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER WITH BADGE ICON -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px; gap: 8px;">
                <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-edit"></i></span>
                Edit Aturan Jam Absensi
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Perbarui konfigurasi jam absensi untuk hari: <b><?= htmlspecialchars($data['hari']) ?></b>
            </p>
        </div>
        <a href="jadwal_absensi.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 34px; font-size: 11px; border: 1px solid #E0E5F2; text-decoration: none; gap: 6px;">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-arrow-left"></i></span> Kembali
        </a>
    </div>

    <!-- CONTAINER PROPORSIOL (COL-LG-8 DI TENGAH) -->
    <div class="row justify-content-center mt-4">
        <div class="col-lg-8 col-md-10">
            <div class="glass-card">
                <!-- CARD HEADER BIRU ELEGAN -->
                <div class="card-header-custom d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="font-weight-bold mb-1 d-flex align-items-center" style="font-size: 15px; gap: 10px;">
                            <span class="icon-badge badge-grad-blue" style="width: 30px; height: 30px; font-size: 13px; background: rgba(255, 255, 255, 0.22); backdrop-filter: blur(4px);"><i class="fi fi-rr-time-check"></i></span>
                            Edit Aturan Hari - <?= htmlspecialchars($data['hari']) ?>
                        </h5>
                        <p class="mb-0 text-white-50 small" style="font-size: 11px;">Sesuaikan kembali batas jam tap, batas keterlambatan, atau status libur.</p>
                    </div>
                </div>

                <!-- CARD BODY FORM -->
                <div class="card-body p-4">
                    <form id="formEditJadwalAbsensi" action="proses_jadwal_absensi.php" method="POST" novalidate>
                        <input type="hidden" name="id" value="<?= $data['id'] ?>">
                        <input type="hidden" name="hari" value="<?= htmlspecialchars($data['hari']) ?>">

                        <div class="row">
                            <!-- NAMA HARI (READONLY DEKORATIF) -->
                            <div class="col-md-12 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-calendar"></i></span> NAMA HARI (FIXED)
                                    </label>
                                    <input type="text" class="form-control-modern" value="<?= htmlspecialchars($data['hari']) ?>" disabled style="background: #E2E8F0; color: #475569; font-weight: 700;">
                                </div>
                            </div>

                            <!-- JAM BUKA TAP -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-play"></i></span> JAM BUKA TAP ABSEN
                                    </label>
                                    <input type="time" step="1" id="jam_buka" name="jam_buka" value="<?= htmlspecialchars($data['jam_buka']) ?>" class="form-control-modern" data-name="Jam Buka Tap">
                                </div>
                            </div>

                            <!-- JAM MASUK -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-clock"></i></span> JAM MASUK (OFFICIAL)
                                    </label>
                                    <input type="time" step="1" id="jam_masuk" name="jam_masuk" value="<?= htmlspecialchars($data['jam_masuk']) ?>" class="form-control-modern" data-name="Jam Masuk">
                                </div>
                            </div>

                            <!-- BATAS TERLAMBAT -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-alarm-exclamation"></i></span> BATAS KETERLAMBATAN (TOLERANSI)
                                    </label>
                                    <input type="time" step="1" id="jam_terlambat" name="jam_terlambat" value="<?= htmlspecialchars($data['jam_terlambat']) ?>" class="form-control-modern" data-name="Batas Terlambat">
                                </div>
                            </div>

                            <!-- JAM PULANG -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-home"></i></span> JAM PULANG
                                    </label>
                                    <input type="time" step="1" id="jam_pulang" name="jam_pulang" value="<?= htmlspecialchars($data['jam_pulang']) ?>" class="form-control-modern" data-name="Jam Pulang">
                                </div>
                            </div>

                            <!-- TOGGLE STATUS HARI -->
                            <div class="col-md-12 mb-3">
                                <div class="status-toggle-card d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="font-weight-bold d-block" style="font-size: 12px; color: #1B2559;">Status Operasional Hari</span>
                                        <small id="edit_status_label" class="font-weight-bold <?= ($data['is_libur'] == 1) ? 'text-danger' : 'text-success' ?>" style="font-size: 10.5px;">
                                            <?= ($data['is_libur'] == 1) ? 'Hari Libur / OFF (Mesin Tap Ditutup)' : 'Hari Kerja Aktif (Sistem Tap Memproses Absensi)' ?>
                                        </small>
                                    </div>
                                    <label class="custom-switch-ios">
                                        <input type="checkbox" name="is_libur" id="edit_is_libur" value="1" <?= ($data['is_libur'] == 1) ? 'checked' : '' ?> onchange="updateToggleText('edit')">
                                        <span class="slider-ios"></span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <hr class="my-3" style="border-top: 1px dashed #E0E5F2;">

                        <!-- FOOTER AKSI -->
                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <a href="jadwal_absensi.php" class="btn btn-cancel">
                                <span class="icon-badge icon-badge-sm badge-grad-red" style="width: 16px; height: 16px; font-size: 8px;"><i class="fi fi-rr-cross"></i></span> Batal
                            </a>
                            <button type="submit" name="update_jadwal" id="btnUpdate" class="btn btn-save">
                                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-check"></i></span> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function updateToggleText(type) {
        const checkbox = $('#' + type + '_is_libur');
        const label = $('#' + type + '_status_label');

        if (checkbox.is(':checked')) {
            label.removeClass('text-success').addClass('text-danger').text('Hari Libur / OFF (Mesin Tap Ditutup)');
        } else {
            label.removeClass('text-danger').addClass('text-success').text('Hari Kerja Aktif (Sistem Tap Memproses Absensi)');
        }
    }

    $(document).ready(function() {
        const styleNoOutline = document.createElement('style');
        styleNoOutline.innerHTML = `
            .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, button:focus {
                outline: none !important;
                box-shadow: none !important;
            }
        `;
        document.head.appendChild(styleNoOutline);

        $('#formEditJadwalAbsensi').on('submit', function(e) {
            let fieldEmpty = '';
            let emptyInput = null;

            $(this).find('input[type="time"]').each(function() {
                if (!$(this).val() || $(this).val().trim() === '') {
                    fieldEmpty = $(this).data('name') || 'Bidang ini';
                    emptyInput = $(this);
                    return false;
                }
            });

            if (fieldEmpty !== '') {
                e.preventDefault();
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
                        <p class="warn-text">Kolom <b>${fieldEmpty}</b> wajib diisi terlebih dahulu ya.</p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-understood'
                    },
                    buttonsStyling: false
                });
            } else {
                const btn = $('#btnUpdate');
                btn.html('<span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-refresh"></i></span> Menyimpan...');
                btn.css({
                    'opacity': '0.7',
                    'pointer-events': 'none'
                });
            }
        });
    });

    <?php if ($sess_error): ?>
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                    .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                    .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                    .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                    .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                    .err-text b { color: #EF4444 !important; }
                    .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; }
                </style>
                <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                <div class="alert-err-title">Gagal Memperbarui!</div>
                <p class="err-text"><?= $sess_error ?></p>
            `,
            confirmButtonText: 'Tutup',
            customClass: {
                confirmButton: 'btn-retry'
            },
            buttonsStyling: false
        });
    <?php endif; ?>
</script>

<?php include '../../includes/footer.php'; ?>