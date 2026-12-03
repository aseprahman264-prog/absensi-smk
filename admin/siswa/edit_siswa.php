<?php
session_start();

// 1. KOREKSI JALUR PATH MENJADI NAIK 2 TINGKAT KE FOLDER INCLUDES
require_once '../../includes/config.php';
include '../../includes/header.php';
include '../../includes/sidebar.php';

/** @var mysqli $conn */

// Ambil ID dari URL dan proteksi
$id = mysqli_real_escape_string($conn, $_GET['id']);

/** LOGIKA PENANGKAPAN UID TERINTEGRASI */
$uid_input = isset($_GET['uid']) ? mysqli_real_escape_string($conn, $_GET['uid']) : (isset($_GET['uid_qr']) ? mysqli_real_escape_string($conn, $_GET['uid_qr']) : '');

$uid_rfid_scan = '';
$uid_qr_scan   = '';
$uid_face_scan = '';

if (!empty($uid_input)) {
    if (strpos($uid_input, 'SCH-') !== false || strpos($uid_input, 'SIS-') !== false || isset($_GET['uid_qr'])) {
        $uid_qr_scan = $uid_input;
    } elseif (strpos($uid_input, 'FACE-') !== false) {
        $uid_face_scan = $uid_input;
    } else {
        $uid_rfid_scan = $uid_input;
    }
}

$query = mysqli_query($conn, "SELECT siswa.*, jurusan.nama_jurusan 
                              FROM siswa 
                              LEFT JOIN kelas ON siswa.id_kelas = kelas.id_kelas 
                              LEFT JOIN jurusan ON kelas.id_jurusan = jurusan.id_jurusan 
                              WHERE siswa.id = '$id'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='data_siswa.php';</script>";
    exit();
}

$rfid_val = !empty($uid_rfid_scan) ? $uid_rfid_scan : $data['uid_rfid'];
$qr_val   = !empty($uid_qr_scan) ? $uid_qr_scan : $data['uid_qr'];
$face_val = !empty($uid_face_scan) ? $uid_face_scan : $data['uid_face'];
?>

<!-- CDN FLATICON UICONS & FONT POPPINS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        --accent: #4318FF;
        --text-main: #2B3674;
        --text-sub: #A3AED0;
        --bg-body: #F4F7FE;
    }

    body,
    html {
        background: var(--bg-body);
        font-family: 'Poppins', sans-serif !important;
        color: var(--text-main);
    }

    .main-content {
        padding: 20px;
        min-height: 100vh;
        font-family: 'Poppins', sans-serif !important;
    }

    .form-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 14px rgba(112, 144, 176, 0.04);
        border: none;
    }

    .form-label-custom {
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .form-control-custom {
        border-radius: 10px;
        height: 42px;
        font-size: 12px;
        font-weight: 500;
        border: 1.5px solid #E0E5F2;
        background: #F8FAFC;
        color: var(--text-main);
        transition: all 0.2s ease;
    }

    .form-control-custom:focus {
        background: #fff;
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(67, 24, 255, 0.08);
    }

    .input-group-text-custom {
        border: 1.5px solid #E0E5F2;
        border-right: none;
        background: #F4F7FE;
        border-radius: 10px 0 0 10px;
        padding: 0 10px;
        display: flex;
        align-items: center;
    }

    .custom-file {
        position: relative;
        display: block;
        width: 100%;
        height: 42px;
    }

    .custom-file-input {
        position: relative;
        z-index: 2;
        width: 100%;
        height: 42px;
        margin: 0;
        opacity: 0;
        cursor: pointer;
    }

    .custom-file-label {
        position: absolute;
        top: 0;
        right: 0;
        left: 0;
        z-index: 1;
        height: 42px;
        padding: 8px 12px;
        font-weight: 500;
        font-size: 12px;
        line-height: 24px;
        color: #64748B;
        background-color: #F8FAFC;
        border: 1.5px solid #E0E5F2;
        border-radius: 10px;
        display: flex;
        align-items: center;
        overflow: hidden;
    }

    .custom-file-label::after {
        position: absolute;
        top: -1.5px;
        right: -1.5px;
        bottom: -1.5px;
        z-index: 3;
        display: flex;
        align-items: center;
        padding: 0 18px;
        color: #FFFFFF;
        content: "Browse";
        background: linear-gradient(135deg, #4318FF 0%, #3D5AFE 100%);
        border-radius: 0 9px 9px 0;
        font-weight: 600;
        font-size: 11.5px;
        border: 1.5px solid #4318FF;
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

    .badge-grad-purple {
        background: linear-gradient(135deg, #7C3AED 0%, #4318FF 100%);
        color: white !important;
    }

    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 22px;
        height: 22px;
        border-radius: 6px;
        font-size: 10px;
    }

    .btn-icon-back {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        transition: all 0.2s ease;
        text-decoration: none !important;
        box-shadow: 0 4px 10px rgba(59, 130, 246, 0.2);
    }

    .btn-icon-back:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 14px rgba(59, 130, 246, 0.3);
    }

    .badge-gradient-pill {
        font-size: 10px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
        letter-spacing: 0.3px;
    }

    .btn-submit-custom {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
        border: none !important;
        border-radius: 10px;
        height: 44px;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.3px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25) !important;
        transition: all 0.2s ease;
        color: #FFFFFF !important;
    }

    .btn-submit-custom:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important;
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
    }

    .custom-control-input:checked~.custom-control-label::before {
        background-color: #10B981;
        border-color: #10B981;
    }

    .section-divider {
        font-size: 11px;
        font-weight: 600;
        color: #4318FF;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        margin: 15px 0 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .section-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #E0E5F2;
    }

    .side-card {
        border-radius: 16px;
        border: none;
        box-shadow: 0 4px 12px rgba(112, 144, 176, 0.04);
    }
</style>

<?php if (isset($_GET['status']) && $_GET['status'] == 'duplicate'): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: 'Salah satu kode identitas (RFID/QR/FACE) atau NIS sudah terdaftar!',
            confirmButtonColor: '#EF4444',
            borderRadius: '16px'
        });
    </script>
<?php endif; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 style="font-weight: 600; color: var(--text-main); margin: 0; font-size: 18px;" class="d-flex align-items-center">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-user-pen"></i></span> Edit Profil Siswa
            </h4>
            <p style="color: var(--text-sub); font-size: 11px;" class="mb-0 mt-1 font-weight-normal">
                Perbarui informasi siswa dan kelola integrasi Multi-UID
            </p>
        </div>

        <div>
            <a href="data_siswa.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 38px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="form-card">
                <form action="proses_siswa.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $data['id'] ?>">

                    <!-- SEKSI 1: INTEGRASI MULTI-UID -->
                    <div class="section-divider">
                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-fingerprint"></i></span> Integrasi Multi-UID Gateway
                    </div>

                    <div class="row mb-1">
                        <!-- RFID -->
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-credit-card"></i></span> UID RFID
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text-custom">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-credit-card"></i></span>
                                        </span>
                                    </div>
                                    <input type="text" name="uid_rfid" class="form-control form-control-custom" placeholder="Tap RFID..." style="border-radius: 0 10px 10px 0;" value="<?= $rfid_val ?>">
                                </div>
                            </div>
                        </div>
                        <!-- QR -->
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-green"><i class="fi fi-rr-qr-scan"></i></span> UID QR CODE
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text-custom">
                                            <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-qr-scan"></i></span>
                                        </span>
                                    </div>
                                    <input type="text" name="uid_qr" class="form-control form-control-custom" placeholder="Scan QR..." style="border-radius: 0 10px 10px 0;" value="<?= $qr_val ?>">
                                </div>
                            </div>
                        </div>
                        <!-- FACE -->
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-portrait"></i></span> UID FACE ID
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text-custom">
                                            <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-portrait"></i></span>
                                        </span>
                                    </div>
                                    <input type="text" name="uid_face" class="form-control form-control-custom" placeholder="Detect Face..." style="border-radius: 0 10px 10px 0;" value="<?= $face_val ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SEKSI 2: DATA AKADEMIK UTAMA -->
                    <div class="section-divider">
                        <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-id-badge"></i></span> Data Akademik & Utama
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-red"><i class="fi fi-rr-id-badge"></i></span> NIS
                                </label>
                                <input type="text" name="nis" class="form-control form-control-custom" value="<?= $data['nis'] ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-diploma"></i></span> NISN (OPSIONAL)
                                </label>
                                <input type="text" name="nisn" class="form-control form-control-custom" value="<?= $data['nisn'] ?? '' ?>" placeholder="0051234567">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-purple"><i class="fi fi-rr-lock"></i></span> PASSWORD (OPSIONAL)
                                </label>
                                <input type="password" name="password" class="form-control form-control-custom" placeholder="Kosongkan jika tidak diganti">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-user"></i></span> NAMA LENGKAP SISWA
                                </label>
                                <input type="text" name="nama" class="form-control form-control-custom" value="<?= $data['nama'] ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-purple"><i class="fi fi-rr-venus-mars"></i></span> JENIS KELAMIN
                                </label>
                                <select name="jenis_kelamin" class="form-control form-control-custom" required>
                                    <option value="L" <?= ($data['jenis_kelamin'] ?? 'L') == 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="P" <?= ($data['jenis_kelamin'] ?? '') == 'P' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- TAMBAHAN EDIT: TEMPAT LAHIR & TANGGAL LAHIR -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-marker"></i></span> TEMPAT LAHIR
                                </label>
                                <input type="text" name="tempat_lahir" class="form-control form-control-custom" value="<?= htmlspecialchars($data['tempat_lahir'] ?? '') ?>" placeholder="Contoh: Sukabumi">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-calendar"></i></span> TANGGAL LAHIR
                                </label>
                                <input type="date" name="tgl_lahir" class="form-control form-control-custom" value="<?= $data['tgl_lahir'] ?? '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-green"><i class="fi fi-rr-school"></i></span> KELAS & JURUSAN
                                </label>
                                <select name="id_kelas" class="form-control form-control-custom" required>
                                    <?php
                                    $query_kelas = mysqli_query($conn, "SELECT kelas.*, jurusan.nama_jurusan FROM kelas JOIN jurusan ON kelas.id_jurusan = jurusan.id_jurusan ORDER BY nama_kelas ASC");
                                    while ($k = mysqli_fetch_assoc($query_kelas)) {
                                        $selected = ($k['id_kelas'] == $data['id_kelas']) ? 'selected' : '';
                                        echo "<option value='" . $k['id_kelas'] . "' $selected>" . $k['nama_kelas'] . " - " . $k['nama_jurusan'] . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-red"><i class="fi fi-rr-trophy"></i></span> EKSKUL (BISA PILIH BANYAK)
                                </label>
                                <div class="bg-light p-2" style="border-radius: 10px; max-height: 120px; overflow-y: auto; border: 1.5px solid #E0E5F2;">
                                    <?php
                                    $query_ekskul = mysqli_query($conn, "SELECT * FROM ekskul ORDER BY nama_ekskul ASC");
                                    while ($e = mysqli_fetch_assoc($query_ekskul)) {
                                        $checked = "";
                                        $cek_relasi = mysqli_query($conn, "SELECT * FROM siswa_ekskul WHERE id_siswa='$id' AND id_ekskul='" . $e['id_ekskul'] . "'");
                                        if (mysqli_num_rows($cek_relasi) > 0) $checked = "checked";
                                    ?>
                                        <div class="custom-control custom-checkbox mb-1">
                                            <input type="checkbox" name="id_ekskul[]" value="<?= $e['id_ekskul'] ?>" class="custom-control-input" id="ex<?= $e['id_ekskul'] ?>" <?= $checked ?>>
                                            <label class="custom-control-label small font-weight-normal" for="ex<?= $e['id_ekskul'] ?>" style="color: var(--text-main); cursor: pointer; font-size: 11px;"><?= htmlspecialchars($e['nama_ekskul']) ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SEKSI 3: BIODATA ORANG TUA & KONTAK WA -->
                    <div class="section-divider">
                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-users"></i></span> Biodata Kontak & Orang Tua
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-user-star"></i></span> NAMA ORANG TUA / WALI
                                </label>
                                <input type="text" name="nama_ortu" class="form-control form-control-custom" value="<?= htmlspecialchars($data['nama_ortu'] ?? '') ?>" placeholder="Nama Ibu / Ayah Kandung">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-green"><i class="fi fi-rr-phone-call"></i></span> NO. WHATSAPP ORANG TUA
                                </label>
                                <input type="text" name="wa_ortu" class="form-control form-control-custom" value="<?= htmlspecialchars($data['wa_ortu'] ?? '') ?>" placeholder="Contoh: 081234567890">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-smartphone"></i></span> NO. WHATSAPP SISWA
                                </label>
                                <input type="text" name="wa_siswa" class="form-control form-control-custom" value="<?= htmlspecialchars($data['wa_siswa'] ?? '') ?>" placeholder="Contoh: 089876543210">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-envelope"></i></span> EMAIL SISWA
                                </label>
                                <input type="email" name="email" class="form-control form-control-custom" value="<?= htmlspecialchars($data['email'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label-custom">
                            <span class="icon-badge badge-grad-purple"><i class="fi fi-rr-marker"></i></span> ALAMAT LENGKAP SISWA
                        </label>
                        <textarea name="alamat" class="form-control form-control-custom" rows="2" style="height: auto;" placeholder="Masukkan alamat domisili lengkap..."><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>
                    </div>

                    <!-- STATUS AKTIVASI -->
                    <div class="form-group mb-3">
                        <label class="form-label-custom">
                            <span class="icon-badge badge-grad-green"><i class="fi fi-rr-power"></i></span> STATUS AKTIVASI
                        </label>
                        <div class="d-flex align-items-center justify-content-between p-2 px-3" style="background: #F4F7FE; border-radius: 10px; border: 1.5px solid #E0E5F2;">
                            <div class="d-flex align-items-center">
                                <span id="statusBadge" class="badge-gradient-pill <?= $data['status'] == 'aktif' ? 'badge-grad-green' : 'badge-grad-red' ?>">
                                    <i class="fi <?= $data['status'] == 'aktif' ? 'fi-rr-check-circle' : 'fi-rr-cross-circle' ?>"></i>
                                    <span id="statusText"><?= $data['status'] == 'aktif' ? 'AKTIF' : 'NON-AKTIF' ?></span>
                                </span>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="status" value="non-aktif">
                                <input type="checkbox" name="status" class="custom-control-input" id="statusSwitch" value="aktif" <?= $data['status'] == 'aktif' ? 'checked' : '' ?> onchange="updateStatusText(this)">
                                <label class="custom-control-label" for="statusSwitch" style="cursor: pointer;"></label>
                            </div>
                        </div>
                    </div>

                    <!-- FOTO PROFIL & PREVIEW -->
                    <div class="row align-items-center mb-4">
                        <div class="col-8">
                            <div class="form-group mb-0">
                                <label class="form-label-custom">
                                    <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-picture"></i></span> GANTI FOTO PROFIL
                                </label>
                                <div class="custom-file">
                                    <input type="file" name="foto" class="custom-file-input" id="siswaFile" accept="image/*" onchange="previewImage(this)">
                                    <label class="custom-file-label" for="siswaFile" id="fileLabel">Pilih foto baru...</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-4 text-center">
                            <div id="image-preview" class="mx-auto" style="width: 65px; height: 80px; background: #fff; border-radius: 10px; border: 2px dashed #FF9100; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                <?php if (!empty($data['foto']) && file_exists("../../assets/img/siswa/" . $data['foto'])): ?>
                                    <img src="../../assets/img/siswa/<?= $data['foto'] ?>" style="width:100%; height:100%; object-fit:cover;">
                                <?php else: ?>
                                    <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-camera"></i></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- TOMBOL SIMPAN -->
                    <button type="submit" name="update" class="btn btn-block btn-submit-custom text-white font-weight-bold d-flex align-items-center justify-content-center">
                        <i class="fi fi-rr-disk mr-2"></i> SIMPAN PERUBAHAN DATA
                    </button>

                </form>
            </div>
        </div>

        <!-- SIDEBAR INFO -->
        <div class="col-lg-4">
            <div class="card side-card mb-3" style="background: linear-gradient(135deg, #4318FF 0%, #7C83FD 100%); color: white;">
                <div class="card-body p-3 text-center">
                    <div class="icon-badge badge-grad-blue mx-auto mb-2" style="width: 50px; height: 50px; border-radius: 14px; font-size: 24px;">
                        <i class="fi fi-rr-shield-check"></i>
                    </div>
                    <h6 class="font-weight-bold mb-1" style="font-size: 14px;">Multi-Gate Gateway System</h6>
                    <p class="small mb-3" style="opacity: 0.9; font-size: 11px; font-weight: 300;">1 Akun Siswa dapat mengaktifkan 3 metode presensi otomatis secara independen.</p>

                    <div class="d-flex flex-wrap justify-content-center mb-3" style="gap: 6px;">
                        <span class="badge-gradient-pill badge-grad-blue"><i class="fi fi-rr-credit-card"></i> RFID KARTU</span>
                        <span class="badge-gradient-pill badge-grad-green"><i class="fi fi-rr-qr-scan"></i> QR BARCODE</span>
                        <span class="badge-gradient-pill badge-grad-orange"><i class="fi fi-rr-portrait"></i> FACE RECOGNITION</span>
                    </div>

                    <hr style="border-top: 1px solid rgba(255,255,255,0.2);" class="my-2">
                    <div class="text-left" style="font-size: 11px; font-weight: 400;">
                        <p class="mb-1 d-flex align-items-center"><span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-check"></i></span> Integrasi Mesin Absensi IoT</p>
                        <p class="mb-1 d-flex align-items-center"><span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-check"></i></span> Auto Gateway Sync</p>
                        <p class="mb-0 d-flex align-items-center"><span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-check"></i></span> NIS Unik Anti Bentrok</p>
                    </div>
                </div>
            </div>

            <div class="card side-card mb-3" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-2">
                        <span class="icon-badge icon-badge-sm bg-white text-success mr-2" style="font-size: 14px;"><i class="fi fi-rr-paper-plane"></i></span>
                        <h6 class="font-weight-bold m-0" style="font-size: 13px;">Notifikasi WA Otomatis</h6>
                    </div>
                    <p class="small mb-2" style="font-size: 11px; opacity: 0.95; line-height: 1.4; font-weight: 300;">
                        Perubahan data WhatsApp akan langsung terhubung ke layanan pengiriman notifikasi otomatis presensi siswa.
                    </p>
                    <div class="p-2 rounded" style="background: rgba(255,255,255,0.15); font-size: 10px; font-weight: 400;">
                        <i class="fi fi-rr-info mr-1"></i> Pastikan Email / No. HP valid untuk pengiriman notifikasi alpa/hadir real-time.
                    </div>
                </div>
            </div>

            <div class="card side-card bg-white">
                <div class="card-body p-3">
                    <h6 class="font-weight-bold d-flex align-items-center" style="color: var(--text-main); font-size: 13px;">
                        <span class="icon-badge badge-grad-orange mr-2"><i class="fi fi-rr-bulb"></i></span> Tips Perubahan Data
                    </h6>
                    <ul class="list-unstyled small mt-2 mb-0" style="color: var(--text-sub); font-size: 11px; font-weight: 400;">
                        <li class="mb-2 d-flex align-items-start">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2">1</span>
                            <div>
                                <strong style="color: var(--text-main); font-weight: 600;">Password:</strong> Kosongkan kolom password jika tidak ingin mengganti password siswa.
                            </div>
                        </li>
                        <li class="mb-2 d-flex align-items-start">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-2">2</span>
                            <div>
                                <strong style="color: var(--text-main); font-weight: 600;">Keunikan NIS:</strong> Pastikan NIS tetap unik dan tidak bentrok dengan siswa lain.
                            </div>
                        </li>
                        <li class="d-flex align-items-start">
                            <span class="icon-badge icon-badge-sm badge-grad-purple mr-2">3</span>
                            <div>
                                <strong style="color: var(--text-main); font-weight: 600;">Re-Scan UID:</strong> Perbarui identitas UID jika ada kartu baru/re-register Face & QR.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function previewImage(input) {
        const preview = document.getElementById('image-preview');
        const fileLabel = document.getElementById('fileLabel');

        if (input.files && input.files[0]) {
            const fileName = input.files[0].name;
            if (fileLabel) {
                fileLabel.innerText = fileName;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
                preview.style.border = "none";
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function updateStatusText(checkbox) {
        const badge = document.getElementById('statusBadge');
        const text = document.getElementById('statusText');

        if (checkbox.checked) {
            text.innerText = "AKTIF";
            badge.className = "badge-gradient-pill badge-grad-green";
            badge.querySelector('i').className = "fi fi-rr-check-circle";
        } else {
            text.innerText = "NON-AKTIF";
            badge.className = "badge-gradient-pill badge-grad-red";
            badge.querySelector('i').className = "fi fi-rr-cross-circle";
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>