<?php
session_start();
// 1. KOREKSI JALUR PATH MENJADI NAIK 2 TINGKAT KE FOLDER INCLUDES
require_once '../../includes/config.php';
include '../../includes/header.php';
include '../../includes/sidebar.php';

/** @var mysqli $conn */

// 1. Ambil ID dan proteksi
$id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

// Simpan parameter state halaman sebelumnya (jika ada) untuk tombol Kembali & Edit
$back_params = array_filter([
    'page'  => $_GET['page'] ?? '',
    'limit' => $_GET['limit'] ?? '',
    'level' => $_GET['level'] ?? '',
    'q'     => $_GET['q'] ?? '',
    'kelas' => $_GET['kelas'] ?? ''
], fn($v) => $v !== '');
$back_query = http_build_query($back_params);
$back_url   = 'data_siswa.php' . ($back_query ? '?' . $back_query : '');
$edit_url   = 'edit_siswa.php?id=' . urlencode($id) . ($back_query ? '&' . $back_query : '');

// 2. Query data lengkap + Subquery Ekskul
$sql = "SELECT siswa.*, kelas.nama_kelas, jurusan.nama_jurusan,
        (SELECT GROUP_CONCAT(ekskul.nama_ekskul SEPARATOR ', ') 
         FROM siswa_ekskul 
         JOIN ekskul ON siswa_ekskul.id_ekskul = ekskul.id_ekskul 
         WHERE siswa_ekskul.id_siswa = siswa.id) as daftar_ekskul
        FROM siswa 
        LEFT JOIN kelas ON siswa.id_kelas = kelas.id_kelas 
        LEFT JOIN jurusan ON kelas.id_jurusan = jurusan.id_jurusan 
        WHERE siswa.id = '$id'";

$query = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='data_siswa.php';</script>";
    exit();
}
?>

<!-- CDN FLATICON UICONS & ANIMATE.CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- PANGGIL FILE CSS UTAMA AGAR BADGE IKON SAMA PERSIS -->
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    :root {
        --accent: #2563EB;
        --accent-cyan: #0891B2;
        --text-main: #1E3A8A;
        --text-sub: #3B82F6;
        --bg-body: #F4F7FE;
        --border-color: #DBEAFE;
    }

    body,
    html {
        background: var(--bg-body);
        font-family: 'Poppins', sans-serif !important;
        color: var(--text-main);
    }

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

    .main-content {
        padding: 20px;
        min-height: 100vh;
        font-family: 'Poppins', sans-serif !important;
        animation: slideUpFade 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* CARD SOLID PUTIH BERSIH */
    .profile-card {
        background: #ffffff !important;
        border-radius: 20px;
        border: 1px solid var(--border-color);
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.06);
        overflow: hidden;
    }

    .card-banner-header {
        height: 100px;
        background: linear-gradient(135deg, #1D4ED8 0%, #38BDF8 100%);
        position: relative;
        padding: 15px;
    }

    .avatar-wrapper {
        position: relative;
        display: inline-block;
        margin-top: -50px;
        margin-bottom: 8px;
    }

    .avatar-img {
        width: 95px;
        height: 95px;
        border-radius: 50%;
        border: 4px solid #ffffff;
        object-fit: cover;
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);
    }

    .online-indicator {
        position: absolute;
        bottom: 5px;
        right: 5px;
        width: 16px;
        height: 16px;
        background: #10B981;
        border: 2.5px solid #ffffff;
        border-radius: 50%;
    }

    /* STAT BOX CARD WARNA SOLID TERSENDIRI */
    .stat-box-solid {
        border-radius: 14px;
        padding: 14px 10px;
        transition: all 0.25s ease;
        border: 1px solid transparent;
    }

    .stat-box-solid:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.08);
    }

    .stat-card-blue {
        background: #EFF6FF !important;
        border-color: #BFDBFE !important;
        color: #1E40AF !important;
    }

    .stat-card-red {
        background: #FEF2F2 !important;
        border-color: #FECACA !important;
        color: #991B1B !important;
    }

    .stat-card-green {
        background: #ECFDF5 !important;
        border-color: #A7F3D0 !important;
        color: #065F46 !important;
    }

    .floating-btn {
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
        padding: 8px 14px;
        transition: all 0.2s ease;
        letter-spacing: 0.3px;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
    }

    .floating-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
    }

    /* WARNA CYAN UNTUK BADGE IKON (SELARAS DENGAN data_guru & data_siswa) */
    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%) !important;
        color: #FFFFFF !important;
    }

    /* BADGE KODE UID */
    .badge-uid-glow {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        color: #FFFFFF !important;
        padding: 4px 10px;
        border-radius: 8px;
        font-family: 'Courier New', monospace;
        font-size: 10.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .badge-gradient-pill {
        font-size: 10px;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        letter-spacing: 0.3px;
    }

    .uid-tag-card {
        background: #F8FAFC;
        border-radius: 12px;
        padding: 10px 12px;
        border: 1px solid var(--border-color);
        margin-bottom: 8px;
    }

    .section-title {
        font-size: 11px;
        font-weight: 700;
        color: #1E3A8A;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .val-highlight {
        font-weight: 600 !important;
        color: var(--text-main) !important;
    }
</style>

<div class="main-content">
    <!-- HEADER -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div class="mb-2 mb-md-0">
            <h4 style="font-weight: 700; color: var(--text-main); margin: 0; font-size: 18px;" class="d-flex align-items-center">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-user"></i></span> Detail Profil Siswa
            </h4>
            <p style="color: var(--text-sub); font-size: 11px; font-weight: 600;" class="mb-0 mt-1">
                Informasi ringkas identitas, status kredensial, biodata orang tua, dan aktivitas akademik siswa
            </p>
        </div>

        <div class="d-flex align-items-center" style="gap: 8px;">
            <a href="cetak_kartu_siswa.php?id=<?= $data['id'] ?>" target="_blank" class="btn btn-light floating-btn font-weight-bold" style="color: var(--text-main); border: 1px solid var(--border-color); background: white;">
                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-2"><i class="fi fi-rr-print"></i></span> Cetak Kartu
            </a>
            <a href="<?= $edit_url ?>" class="btn badge-grad-orange floating-btn font-weight-bold text-white" style="border: none;">
                <i class="fi fi-rr-edit mr-1"></i> Edit Profil
            </a>
            <a href="<?= $back_url ?>" class="btn btn-light rounded-pill px-3 font-weight-bold text-primary d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #DBEAFE; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
            </a>
        </div>
    </div>

    <div class="row">
        <!-- KARTU SEBELAH KIRI (FOTO PROFIL & MULTI-GATEWAY) -->
        <div class="col-lg-4 mb-3 mb-lg-0">
            <div class="profile-card">
                <div class="card-banner-header d-flex justify-content-between align-items-start">
                    <span class="badge-gradient-pill" style="font-size: 9px; background: rgba(255, 255, 255, 0.22); color: #FFFFFF; backdrop-filter: blur(6px);">
                        <i class="fi fi-rr-shield-check"></i> GATEWAY READY
                    </span>
                    <span class="icon-badge badge-grad-cyan" style="width: 30px; height: 30px; border-radius: 8px; font-size: 13px;">
                        <i class="fi fi-rr-id-badge"></i>
                    </span>
                </div>

                <div class="card-body text-center p-3">
                    <div class="avatar-wrapper">
                        <img src="<?= ($data['foto'] != "" && file_exists('../../assets/img/siswa/' . $data['foto'])) ? '../../assets/img/siswa/' . $data['foto'] : 'https://ui-avatars.com/api/?name=' . urlencode($data['nama']) . '&background=2563EB&color=fff&bold=true&size=128' ?>"
                            class="avatar-img">
                        <?php if ($data['status'] == 'aktif'): ?>
                            <div class="online-indicator"></div>
                        <?php endif; ?>
                    </div>

                    <h5 class="font-weight-bold mt-1 mb-0" style="color: var(--text-main); font-size: 15px;">
                        <?= htmlspecialchars($data['nama']) ?>
                        <span class="badge badge-pill <?= ($data['jenis_kelamin'] ?? 'L') == 'P' ? 'badge-light text-danger' : 'badge-light text-primary' ?> ml-1" style="font-size: 9px;">
                            <?= ($data['jenis_kelamin'] ?? 'L') == 'P' ? 'P' : 'L' ?>
                        </span>
                    </h5>

                    <p class="font-weight-normal mb-2 mt-1" style="font-size: 11px; color: #3B82F6;">
                        <i class="fi fi-rr-id-badge mr-1"></i> NIS: <strong style="color: #1E3A8A;"><?= htmlspecialchars($data['nis']) ?></strong>
                        <?= !empty($data['nisn']) ? ' &bull; NISN: <strong style="color: #0E7490;">' . htmlspecialchars($data['nisn']) . '</strong>' : '' ?>
                    </p>

                    <div class="mb-3">
                        <span class="badge-gradient-pill <?= ($data['status'] == 'aktif') ? 'badge-grad-green' : 'badge-grad-red' ?>">
                            <i class="fi <?= ($data['status'] == 'aktif') ? 'fi-rr-check-circle' : 'fi-rr-cross-circle' ?>"></i>
                            <strong><?= ($data['status'] == 'aktif') ? 'TERVERIFIKASI AKTIF' : 'NON-AKTIF' ?></strong>
                        </span>
                    </div>

                    <div class="text-left mt-3 pt-3" style="border-top: 1px dashed var(--border-color);">
                        <div class="section-title">
                            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-shield-interrogation"></i></span> Integrasi Multi-Gateway
                        </div>

                        <!-- RFID CHIP -->
                        <div class="uid-tag-card d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-credit-card"></i></span>
                                <span class="font-weight-bold" style="font-size: 11px; color: var(--text-main);">RFID Chip</span>
                            </div>
                            <?php if (!empty($data['uid_rfid'])): ?>
                                <span class="badge-uid-glow"><i class="fi fi-rr-bolt mr-1"></i><?= htmlspecialchars($data['uid_rfid']) ?></span>
                            <?php else: ?>
                                <small class="font-italic" style="font-size: 10px; color: #64748B;">Belum Ditap</small>
                            <?php endif; ?>
                        </div>

                        <!-- QR CODE -->
                        <div class="uid-tag-card d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-qr-scan"></i></span>
                                <span class="font-weight-bold" style="font-size: 11px; color: var(--text-main);">QR Code</span>
                            </div>
                            <?php if (!empty($data['uid_qr'])): ?>
                                <span class="badge-uid-glow" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%);"><i class="fi fi-rr-qr-scan mr-1"></i><?= htmlspecialchars($data['uid_qr']) ?></span>
                            <?php else: ?>
                                <small class="font-italic" style="font-size: 10px; color: #64748B;">Belum Discan</small>
                            <?php endif; ?>
                        </div>

                        <!-- FACE BIO -->
                        <div class="uid-tag-card d-flex justify-content-between align-items-center mb-0">
                            <div class="d-flex align-items-center">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-2"><i class="fi fi-rr-portrait"></i></span>
                                <span class="font-weight-bold" style="font-size: 11px; color: var(--text-main);">Face Bio</span>
                            </div>
                            <?php if (!empty($data['uid_face'])): ?>
                                <span class="badge-uid-glow" style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);"><i class="fi fi-rr-portrait mr-1"></i><?= htmlspecialchars($data['uid_face']) ?></span>
                            <?php else: ?>
                                <small class="font-italic" style="font-size: 10px; color: #64748B;">Belum Terdaftar</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KARTU SEBELAH KANAN -->
        <div class="col-lg-8">
            <div class="profile-card p-2 mb-3">
                <div class="card-body p-3">

                    <!-- SEKSI 1: AKADEMIK & KELAS -->
                    <div class="section-title mb-3">
                        <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-graduation-cap"></i></span> Informasi Akademik
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-school"></i></span> Kelas
                            </p>
                            <h6 class="val-highlight mb-0" style="font-size: 12.5px;"><?= htmlspecialchars($data['nama_kelas'] ?: '-') ?></h6>
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-briefcase"></i></span> Jurusan
                            </p>
                            <h6 class="val-highlight mb-0" style="color: #0E7490 !important; font-size: 11px; line-height: 1.4;"><?= htmlspecialchars($data['nama_jurusan'] ?: '-') ?></h6>
                        </div>
                        <div class="col-md-4">
                            <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-trophy"></i></span> Ekstrakurikuler
                            </p>
                            <h6 class="val-highlight mb-0" style="font-size: 11px;">
                                <?= $data['daftar_ekskul'] ? strtoupper(htmlspecialchars($data['daftar_ekskul'])) : '<span class="font-weight-normal font-italic" style="font-size: 10px; color: #64748B;">Tidak Mengikuti</span>' ?>
                            </h6>
                        </div>
                    </div>

                    <hr class="my-3" style="border-top: 1px dashed var(--border-color);">

                    <!-- SEKSI 2: KONTAK & BIODATA ORANG TUA -->
                    <div class="section-title mb-3">
                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-users"></i></span> Biodata Kontak & Orang Tua
                    </div>

                    <div class="row mb-3">
                        <!-- NAMA ORANG TUA / WALI -->
                        <div class="col-md-6 mb-2 mb-md-0">
                            <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Nama Orang Tua / Wali
                            </p>
                            <h6 class="val-highlight mb-0" style="font-size: 12px;">
                                <?= !empty($data['nama_ortu']) ? htmlspecialchars($data['nama_ortu']) : '<span class="text-muted font-weight-normal">-</span>' ?>
                            </h6>
                        </div>

                        <!-- WHATSAPP ORANG TUA -->
                        <div class="col-md-6">
                            <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-phone-call"></i></span> WhatsApp Orang Tua
                            </p>
                            <h6 class="val-highlight mb-0" style="font-size: 12px;">
                                <?= !empty($data['wa_ortu']) ? htmlspecialchars($data['wa_ortu']) : '<span class="text-muted font-weight-normal">-</span>' ?>
                            </h6>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-smartphone"></i></span> WhatsApp Siswa
                            </p>
                            <h6 class="val-highlight mb-0" style="font-size: 12px;">
                                <?= !empty($data['wa_siswa']) ? htmlspecialchars($data['wa_siswa']) : '<span class="text-muted font-weight-normal">-</span>' ?>
                            </h6>
                        </div>
                        <div class="col-md-6">
                            <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-envelope"></i></span> Email Siswa
                            </p>
                            <h6 class="val-highlight mb-0" style="font-size: 12px;">
                                <?= !empty($data['email']) ? htmlspecialchars($data['email']) : '<span class="text-muted font-weight-normal">-</span>' ?>
                            </h6>
                        </div>
                    </div>

                    <div class="mb-2">
                        <p class="font-weight-bold mb-1 text-uppercase d-flex align-items-center" style="font-size: 10px; color: #3B82F6;">
                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-marker"></i></span> Alamat Domisili
                        </p>
                        <p class="val-highlight mb-0" style="font-size: 11px; line-height: 1.5;">
                            <?= !empty($data['alamat']) ? nl2br(htmlspecialchars($data['alamat'])) : '<span class="text-muted font-weight-normal">-</span>' ?>
                        </p>
                    </div>

                    <hr class="my-3" style="border-top: 1px dashed var(--border-color);">

                    <!-- SEKSI 3: CARD STATISTIK DENGAN WARNA SOLID TERSENDIRI -->
                    <div class="row">
                        <!-- CARD PRESENSI (SOLID BLUE) -->
                        <div class="col-4">
                            <div class="stat-box-solid stat-card-blue text-center">
                                <span class="icon-badge badge-grad-blue mx-auto mb-2"><i class="fi fi-rr-clock"></i></span>
                                <p class="font-weight-bold mb-0" style="font-size: 9px; opacity: 0.9;">PRESENSI</p>
                                <h4 class="font-weight-bold mb-0" style="font-size: 16px;">95%</h4>
                            </div>
                        </div>

                        <!-- CARD PELANGGARAN (SOLID RED) -->
                        <div class="col-4">
                            <div class="stat-box-solid stat-card-red text-center">
                                <span class="icon-badge badge-grad-red mx-auto mb-2"><i class="fi fi-rr-exclamation"></i></span>
                                <p class="font-weight-bold mb-0" style="font-size: 9px; opacity: 0.9;">PELANGGARAN</p>
                                <h4 class="font-weight-bold mb-0" style="font-size: 16px;">0</h4>
                            </div>
                        </div>

                        <!-- CARD PRESTASI (SOLID GREEN) -->
                        <div class="col-4">
                            <div class="stat-box-solid stat-card-green text-center">
                                <span class="icon-badge badge-grad-green mx-auto mb-2"><i class="fi fi-rr-star"></i></span>
                                <p class="font-weight-bold mb-0" style="font-size: 9px; opacity: 0.9;">PRESTASI</p>
                                <h4 class="font-weight-bold mb-0" style="font-size: 16px;">-</h4>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="d-flex align-items-center justify-content-between p-2 px-3" style="background: #F8FAFC; border-radius: 12px; border: 1px solid var(--border-color);">
                            <div class="d-flex align-items-center">
                                <span class="icon-badge badge-grad-blue mr-3"><i class="fi fi-rr-time-past"></i></span>
                                <div>
                                    <p class="font-weight-bold mb-0 text-uppercase" style="font-size: 9px; color: #3B82F6;">Log Absensi Terakhir</p>
                                    <p class="font-weight-bold mb-0" style="color: var(--text-main); font-size: 11px;"><i class="fi fi-rr-calendar mr-1"></i> <?= date('d M Y - H:i') ?> WIB</p>
                                </div>
                            </div>
                            <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-angle-right"></i></span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>