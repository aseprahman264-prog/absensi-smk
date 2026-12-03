<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Tangkap Session Error Jika Ada
$sess_error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

// Ambil data guru untuk dropdown
$query_guru = mysqli_query($conn, "SELECT id, nip, nama FROM guru ORDER BY nama ASC");

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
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
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.14);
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
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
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

    /* CARD MEWAH FORM PROPORSIONAL */
    .glass-card {
        background: white;
        border-radius: 20px;
        border: 1px solid #DBEAFE;
        box-shadow: 0 10px 30px rgba(37, 99, 235, 0.05);
        overflow: hidden;
    }

    .card-header-custom {
        background: linear-gradient(135deg, #1D4ED8 0%, #0EA5E9 100%);
        padding: 22px 28px;
        color: white;
    }

    /* LABEL FORM DENGAN SPASI LEGA */
    .form-group label {
        color: #1E3A8A;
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
        border: 1.5px solid #BFDBFE;
        border-radius: 12px;
        padding: 10px 16px;
        height: 44px;
        font-size: 12.5px;
        font-weight: 600;
        color: #1E3A8A;
        transition: all 0.25s ease;
        width: 100%;
    }

    .form-control-modern:focus {
        background: #FFFFFF;
        border-color: #2563EB;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.14);
        color: #1E3A8A;
        outline: none;
    }

    .jp-auto-box {
        background: #EFF6FF;
        border: 1.5px dashed #93C5FD;
        border-radius: 12px;
        padding: 0 14px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        font-weight: 700;
        color: #1D4ED8;
    }

    .jp-auto-pill {
        background: linear-gradient(135deg, #0EA5E9 0%, #0284C7 100%);
        color: #FFFFFF;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* TOMBOL AKSI SIMPAN & BATAL */
    .btn-save {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white;
        border: none;
        border-radius: 50px;
        padding: 9px 26px;
        font-weight: 700;
        font-size: 12px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        color: white;
    }

    .btn-cancel {
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #BFDBFE;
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
        background: #DBEAFE;
        color: #1D4ED8;
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER WITH BADGE ICON -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1E3A8A; font-size: 18px; gap: 8px;">
                <span class="icon-badge badge-grad-green"><i class="fi fi-rr-add"></i></span>
                Tambah Mata Pelajaran
            </h4>
            <p class="m-0 small d-flex align-items-center mt-1" style="font-size: 11px; color: #3B82F6; font-weight: 600;">
                Tambahkan mata pelajaran baru ke dalam sistem kurikulum sekolah
            </p>
        </div>
        <a href="mapel.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-primary d-flex align-items-center" style="height: 34px; font-size: 11px; border: 1px solid #DBEAFE; text-decoration: none; gap: 6px;">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-arrow-left"></i></span> Kembali
        </a>
    </div>

    <!-- CONTAINER PROPORSIONAL -->
    <div class="row justify-content-center mt-4">
        <div class="col-lg-8 col-md-10">
            <div class="glass-card">
                <!-- CARD HEADER BIRU ELEGAN -->
                <div class="card-header-custom d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="font-weight-bold mb-1 d-flex align-items-center" style="font-size: 15px; gap: 10px;">
                            <span class="icon-badge badge-grad-blue" style="width: 30px; height: 30px; font-size: 13px; background: rgba(255, 255, 255, 0.22); backdrop-filter: blur(4px);"><i class="fi fi-rr-book-alt"></i></span>
                            Formulir Kurikulum Baru
                        </h5>
                        <p class="mb-0 text-white-50 small" style="font-size: 11px;">Lengkapi rincian kode, nama, dan guru pengampu mata pelajaran.</p>
                    </div>
                </div>

                <!-- CARD BODY FORM -->
                <div class="card-body p-4">
                    <form id="formTambahMapel" action="proses_mapel.php" method="POST" novalidate>
                        <input type="hidden" id="jumlah_jp" name="jumlah_jp" value="0">

                        <div class="row">
                            <!-- KODE MAPEL -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-key"></i></span> KODE MAPEL
                                    </label>
                                    <input type="text"
                                        id="kode_mapel"
                                        name="kode_mapel"
                                        class="form-control-modern"
                                        placeholder="Contoh: MP-BIN10"
                                        data-name="Kode Mapel"
                                        autocomplete="off">
                                </div>
                            </div>

                            <!-- NAMA MAPEL -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-document"></i></span> NAMA MATA PELAJARAN
                                    </label>
                                    <input type="text"
                                        id="nama_mapel"
                                        name="nama_mapel"
                                        class="form-control-modern"
                                        placeholder="Contoh: Bahasa Indonesia"
                                        data-name="Nama Mata Pelajaran"
                                        autocomplete="off">
                                </div>
                            </div>

                            <!-- GURU PENGAMPU -->
                            <div class="col-md-7 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-user"></i></span> GURU PENGAMPU
                                    </label>
                                    <select name="id_guru" class="form-control-modern">
                                        <option value="">-- Belum Ditentukan (Kosong) --</option>
                                        <?php while ($g = mysqli_fetch_assoc($query_guru)): ?>
                                            <option value="<?= $g['nip'] ?>"><?= htmlspecialchars($g['nama']) ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- BEBAN JAM / JP (OTOMATIS DARI JADWAL) -->
                            <div class="col-md-5 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-amber"><i class="fi fi-rr-clock"></i></span> BEBAN JAM (JP / MINGGU)
                                    </label>
                                    <div class="jp-auto-box">
                                        <span>0 JP (Default)</span>
                                        <span class="jp-auto-pill">
                                            <i class="fi fi-rr-calendar" style="font-size: 9px;"></i>
                                            Auto Jadwal
                                        </span>
                                    </div>
                                    <small class="d-block mt-1" style="font-size: 10px; color: #3B82F6; font-weight: 600;">
                                        <i class="fi fi-rr-info mr-1"></i>JP otomatis terisi saat mapel dijadwalkan
                                    </small>
                                </div>
                            </div>
                        </div>

                        <hr class="my-3" style="border-top: 1px dashed #DBEAFE;">

                        <!-- FOOTER AKSI -->
                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <a href="mapel.php" class="btn btn-cancel">
                                <span class="icon-badge icon-badge-sm badge-grad-red" style="width: 16px; height: 16px; font-size: 8px;"><i class="fi fi-rr-cross"></i></span> Batal
                            </a>
                            <button type="submit" name="simpan" class="btn btn-save">
                                <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-check"></i></span> Simpan Mapel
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
    $(document).ready(function() {
        const styleNoOutline = document.createElement('style');
        styleNoOutline.innerHTML = `
            .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, button:focus {
                outline: none !important;
                box-shadow: none !important;
            }
        `;
        document.head.appendChild(styleNoOutline);

        $('#formTambahMapel').on('submit', function(e) {
            const kode = $('#kode_mapel').val().trim();
            const nama = $('#nama_mapel').val().trim();

            let fieldEmpty = '';

            if (kode === '') {
                fieldEmpty = 'Kode Mapel';
                $('#kode_mapel').focus();
            } else if (nama === '') {
                fieldEmpty = 'Nama Mata Pelajaran';
                $('#nama_mapel').focus();
            }

            if (fieldEmpty !== '') {
                e.preventDefault();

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
                            .alert-warn-title { font-size: 17px; font-weight: 700; color: #1E3A8A; margin-bottom: 4px; }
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
                        <p class="warn-text">Kolom <b style="color:#D97706;">${fieldEmpty}</b> wajib diisi terlebih dahulu ya.</p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-understood'
                    },
                    buttonsStyling: false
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
                    .err-icon-box i { font-size: 32px; color: #EF4444 !important; }
                    .alert-err-title { font-size: 17px; font-weight: 700; color: #1E3A8A; margin-bottom: 4px; }
                    .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                    .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; }
                </style>
                <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                <div class="alert-err-title">Gagal Menambahkan!</div>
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