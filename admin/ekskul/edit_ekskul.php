<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI UTAMA
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit;
}

// Ambil ID dari URL
$id_get = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : null;

if (!$id_get) {
    header("Location: ekskul.php");
    exit;
}

// DETEKSI PRIMARY KEY COLUMNS
$res_col = mysqli_query($conn, "SHOW COLUMNS FROM ekskul");
$col_data = mysqli_fetch_array($res_col);
$pk = $col_data['Field'] ?? 'id_ekskul';

// AMBIL DATA EKSKUL BERDASARKAN ID PRIMARY KEY
$query_data = mysqli_query($conn, "SELECT e.*, g.nama as nama_pembina FROM ekskul e LEFT JOIN guru g ON e.id_pembina = g.nip WHERE e.`$pk` = '$id_get'");
$row = mysqli_fetch_assoc($query_data);

// Jika data tidak ditemukan
if (!$row) {
    $_SESSION['error'] = "Data ekstrakurikuler tidak ditemukan!";
    header("Location: ekskul.php");
    exit;
}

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

    /* STYLE CARD HERO */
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

    /* CARD EDIT MEWAH */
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

    .btn-gradient-submit {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: #ffffff !important;
        border: none;
        height: 42px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 12px;
        box-shadow: 0 4px 14px rgba(59, 130, 246, 0.3);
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
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.4);
        color: #ffffff !important;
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
    }

    .btn-luxury-back:hover {
        background: #F8FAFC;
        transform: translateY(-2px);
        color: #1B2559 !important;
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER PAGE WITH BUTTON KEMBALI -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-edit"></i></span>
                Edit Ekstrakurikuler
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Perbarui informasi jadwal, pembina, dan detail kegiatan ekstrakurikuler
            </p>
        </div>
        <a href="ekskul.php" class="btn-luxury-back">
            <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Katalog
        </a>
    </div>

    <!-- CARDS HERO (INFORMASI EKSKUL TERPILIH) -->
    <div class="row mb-4">
        <!-- NAMA EKSKUL -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-purple">
                <i class="fi fi-rr-star wm-icon"></i>
                <div class="hero-top-row">
                    <span>Nama Ekstrakurikuler</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-star"></i></div>
                </div>
                <div class="hero-val"><?= htmlspecialchars($row['nama_ekskul'] ?? '-') ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Identitas Kegiatan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check"></i> EKSKUL</span>
                </div>
            </a>
        </div>

        <!-- GURU PEMBINA -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-user-check wm-icon"></i>
                <div class="hero-top-row">
                    <span>Guru Pembina</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-user-check"></i></div>
                </div>
                <div class="hero-val"><?= htmlspecialchars($row['nama_pembina'] ?? 'Belum Ditentukan') ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Pembimbing Resmi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-user"></i> PEMBINA</span>
                </div>
            </a>
        </div>

        <!-- KATEGORI BIDANG -->
        <div class="col-md-4 mb-2 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-apps wm-icon"></i>
                <div class="hero-top-row">
                    <span>Kategori Bidang</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-apps"></i></div>
                </div>
                <div class="hero-val"><?= htmlspecialchars($row['kategori'] ?? '-') ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Klasifikasi Minat</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-tag"></i> BIDANG</span>
                </div>
            </a>
        </div>
    </div>

    <!-- FORM CARD LUXURY EDIT -->
    <div class="settings-card-luxury">
        <div class="d-flex align-items-center mb-4" style="gap: 8px;">
            <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-edit"></i></span>
            <h5 class="m-0 font-weight-bold" style="color: #1B2559; font-size: 15px;">Formulir Perubahan Data Ekskul</h5>
        </div>

        <!-- NOVALIDATE DISINI AGAR VALIDASI BROWSER BAWAAN MATI DIGANTI SWEETALERT -->
        <form id="formEditEkskul" action="proses_ekskul.php?act=edit" method="POST" novalidate>
            <input type="hidden" name="id_database" value="<?php echo htmlspecialchars($row[$pk] ?? $row[0]); ?>">

            <div class="row">
                <div class="col-md-6 form-group mb-3">
                    <label class="label-luxury">
                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-star"></i></span> Nama Ekstrakurikuler
                    </label>
                    <input type="text" id="edit_nama" name="nama_ekskul" class="form-control-luxury w-100"
                        value="<?php echo htmlspecialchars($row['nama_ekskul'] ?? ''); ?>" placeholder="Masukkan nama ekstrakurikuler">
                </div>

                <div class="col-md-6 form-group mb-3">
                    <label class="label-luxury">
                        <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-user"></i></span> Pembina (Dari Data Guru)
                    </label>
                    <select name="id_pembina" id="edit_pembina" class="form-control-luxury w-100">
                        <option value="">-- Pilih Guru Pembina --</option>
                        <?php
                        $gurus = mysqli_query($conn, "SELECT nip, nama FROM guru ORDER BY nama ASC");
                        if ($gurus && mysqli_num_rows($gurus) > 0) {
                            while ($g = mysqli_fetch_array($gurus)) {
                                $selected = ($g['nip'] == ($row['id_pembina'] ?? '')) ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($g['nip']) . "' $selected>" . htmlspecialchars($g['nama']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-12 form-group mb-3">
                    <label class="label-luxury">
                        <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-apps"></i></span> Kategori Bidang
                    </label>
                    <select name="kategori" id="edit_kategori" class="form-control-luxury w-100">
                        <?php
                        $kats = ['Karakter & Disiplin', 'Olahraga', 'Seni & Budaya', 'Sains & IT', 'Keagamaan'];
                        foreach ($kats as $k) {
                            $selected = ($k == ($row['kategori'] ?? '')) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($k) . "' $selected>" . htmlspecialchars($k) . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-6 form-group mb-4">
                    <label class="label-luxury">
                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-calendar"></i></span> Hari Pelaksanaan
                    </label>
                    <input type="text" id="edit_hari" name="hari" class="form-control-luxury w-100"
                        value="<?php echo htmlspecialchars($row['hari'] ?? ''); ?>" placeholder="Contoh: Jumat">
                </div>

                <div class="col-md-6 form-group mb-4">
                    <label class="label-luxury">
                        <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-clock"></i></span> Jam Pelaksanaan
                    </label>
                    <input type="time" id="edit_jam" name="jam" class="form-control-luxury w-100"
                        value="<?php echo htmlspecialchars($row['jam'] ?? ''); ?>">
                </div>
            </div>

            <div class="text-right">
                <button type="submit" id="btnUpdateEkskul" class="btn-gradient-submit">
                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-disk"></i></span> Simpan Perubahan Ekskul
                </button>
            </div>
        </form>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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
        // VALIDASI SWEETALERT SUBMIT FORM EDIT EKSKUL
        $('#formEditEkskul').on('submit', function(e) {
            let fieldEmpty = '';
            let emptyInput = null;

            if (!$('#edit_nama').val() || $('#edit_nama').val().trim() === '') {
                fieldEmpty = 'Nama Ekstrakurikuler';
                emptyInput = $('#edit_nama');
            } else if (!$('#edit_hari').val() || $('#edit_hari').val().trim() === '') {
                fieldEmpty = 'Hari Pelaksanaan';
                emptyInput = $('#edit_hari');
            } else if (!$('#edit_jam').val() || $('#edit_jam').val().trim() === '') {
                fieldEmpty = 'Jam Pelaksanaan';
                emptyInput = $('#edit_jam');
            }

            if (fieldEmpty !== '') {
                e.preventDefault();
                showFieldWarning(fieldEmpty, emptyInput);
            } else {
                const btn = $('#btnUpdateEkskul');
                btn.html('<span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-refresh"></i></span> Menyimpan...');
                btn.css({
                    'opacity': '0.7',
                    'pointer-events': 'none'
                });
            }
        });
    });
</script>

<?php include_once '../../includes/footer.php'; ?>