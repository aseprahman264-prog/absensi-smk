<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

$id_terpilih = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

// 1. Ambil info kelas
$cek_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_terpilih'");
$dk = mysqli_fetch_assoc($cek_kelas);

if (!$dk) {
    die("Akses Ditolak: Kelas tidak ditemukan.");
}

// 2. Ambil data siswa HANYA YANG AKTIF (Alumni tidak ikut)
$query_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas = '$id_terpilih' AND (status = 'Aktif' OR status IS NULL OR status != 'Alumni') ORDER BY nama ASC");
$jumlah_siswa = $query_siswa ? mysqli_num_rows($query_siswa) : 0;

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & SWEETALERT2 -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 30px;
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

    .badge-grad-purple {
        background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
        color: white !important;
    }

    /* STAT CARD LUXURY */
    .stat-card-lux {
        background: white;
        border-radius: 20px;
        padding: 16px 22px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* CONTAINER CARD TABLE */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
    }

    /* TABLE MODERN UI */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
    }

    .table-modern thead th {
        border: none !important;
        color: #A3AED0 !important;
        font-size: 11px !important;
        letter-spacing: 0.5px;
        padding-bottom: 10px !important;
        text-transform: uppercase;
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
        padding: 12px 18px !important;
        color: #1B2559;
    }

    .table-modern td:first-child {
        border-radius: 14px 0 0 14px;
    }

    .table-modern td:last-child {
        border-radius: 0 14px 14px 0;
    }

    /* AVATAR FOTO SISWA (BACKGROUND NETRAL UNTUK default.png) */
    .avatar-circle {
        width: 38px;
        height: 38px;
        background: #F1F5F9;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        flex-shrink: 0;
        overflow: hidden;
    }

    .avatar-circle img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* METODE ABSEN DOTS (DENGAN SVG) */
    .method-dot {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0 3px;
        transition: all 0.2s ease;
    }

    .method-dot svg {
        width: 16px;
        height: 16px;
        fill: currentColor;
    }

    .active-rfid {
        background: #DCFCE7;
        color: #166534;
        box-shadow: 0 2px 6px rgba(22, 101, 52, 0.15);
    }

    .active-qr {
        background: #DBEAFE;
        color: #1E40AF;
        box-shadow: 0 2px 6px rgba(30, 64, 175, 0.15);
    }

    .active-face {
        background: #FEF9C3;
        color: #854D0E;
        box-shadow: 0 2px 6px rgba(133, 77, 14, 0.15);
    }

    .inactive {
        background: #F1F5F9;
        color: #CBD5E1;
        opacity: 0.6;
    }

    .badge-status-grad {
        padding: 5px 14px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
    }

    /* TOMBOL AKSI HIJAU HIJAU AGAK KECIL (30px x 30px) */
    .btn-circle-action-sm {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: white !important;
        text-decoration: none !important;
        transition: all 0.2s ease;
        border: none;
        cursor: pointer;
        font-size: 11px;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.25);
    }

    .btn-circle-action-sm:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        filter: brightness(1.08);
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content">
    <!-- HEADER DAFTAR SISWA KELAS -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-green mr-2"><i class="fi fi-rr-building"></i></span>
                Detail Rombel Kelas <?= htmlspecialchars($dk['nama_kelas']) ?>
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-user font-weight-bold"></i></span>
                Wali Kelas: <strong class="ml-1" style="color: #1B2559; font-weight: 700;"><?= !empty($dk['wali_kelas']) ? htmlspecialchars($dk['wali_kelas']) : 'Belum Ditentukan' ?></strong>
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 12px;">
            <div class="stat-card-lux reveal p-2 px-3">
                <div class="mr-3">
                    <small class="text-muted font-weight-bold d-block" style="font-size: 9px; text-transform: uppercase;">Total Siswa Aktif</small>
                    <h5 class="font-weight-bold m-0" style="color: #1B2559; font-size: 16px;"><?= $jumlah_siswa ?> <small style="font-size: 10px; color: #A3AED0;">Siswa</small></h5>
                </div>
                <span class="icon-badge badge-grad-green" style="width: 34px; height: 34px; font-size: 14px; border-radius: 10px;">
                    <i class="fi fi-rr-user font-weight-bold"></i>
                </span>
            </div>

            <a href="data_kelas.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 38px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
            </a>
        </div>
    </div>

    <!-- TABEL ANGGOTA SISWA KELAS -->
    <div class="elite-card reveal">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 13px;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-list-check"></i></span>
                Daftar Anggota Siswa Aktif
            </h6>
            <span class="badge-status-grad badge-grad-green">
                <i class="fi fi-rr-check-circle mr-1"></i> STATUS KELAS: AKTIF
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 50px; padding-left: 18px !important;">No</th>
                        <th>
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Identitas Siswa
                        </th>
                        <th>
                            <span class="icon-badge icon-badge-sm badge-grad-purple mr-1"><i class="fi fi-rr-key"></i></span> NIS / NISN
                        </th>
                        <th class="text-center">
                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-settings"></i></span> Metode Absen
                        </th>
                        <th class="text-center">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-shield-check"></i></span> Status
                        </th>
                        <th class="text-center" style="padding-right: 18px !important;">
                            <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-settings-sliders"></i></span> Aksi
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($jumlah_siswa > 0):
                        $no = 1;
                        while ($s = mysqli_fetch_assoc($query_siswa)):
                            $status_siswa = !empty($s['status']) ? $s['status'] : 'Aktif';
                            $is_aktif = (strtolower($status_siswa) == 'aktif');
                            $id_siswa = isset($s['id_siswa']) ? $s['id_siswa'] : (isset($s['id']) ? $s['id'] : $s['nis']);

                            // LOGIKA CEK FOTO SISWA (FALLBACK KE default.png)
                            $foto_name = !empty($s['foto']) ? $s['foto'] : 'default.png';
                            $foto_path = '../../assets/img/siswa/' . $foto_name;
                            if (!file_exists($foto_path)) {
                                $foto_path = '../../assets/img/siswa/default.png';
                            }
                    ?>
                            <tr>
                                <td class="text-center font-weight-bold text-muted" style="padding-left: 18px !important;"><?= $no++ ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <!-- ELEMEN AVATAR FOTO SISWA -->
                                        <div class="avatar-circle">
                                            <img src="<?= $foto_path ?>" alt="<?= htmlspecialchars($s['nama']) ?>">
                                        </div>
                                        <div>
                                            <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($s['nama']) ?></div>
                                            <small class="text-muted d-flex align-items-center mt-1" style="font-size: 10px;">
                                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-envelope"></i></span>
                                                <?= !empty($s['email']) ? htmlspecialchars($s['email']) : 'siswa@sekolah.sch.id' ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-weight-bold d-inline-flex align-items-center" style="color: #1B2559; font-size: 12px;">
                                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span>
                                        <?= htmlspecialchars($s['nis']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <!-- RFID Kartu Tap -->
                                    <div class="method-dot <?= !empty($s['uid_rfid']) ? 'active-rfid' : 'inactive' ?>" title="<?= !empty($s['uid_rfid']) ? 'RFID Aktif' : 'RFID Tidak Aktif' ?>">
                                        <svg viewBox="0 0 24 24">
                                            <path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z" />
                                        </svg>
                                    </div>

                                    <!-- QR Code Scan -->
                                    <div class="method-dot <?= !empty($s['uid_qr']) ? 'active-qr' : 'inactive' ?>" title="<?= !empty($s['uid_qr']) ? 'QR Code Aktif' : 'QR Code Tidak Aktif' ?>">
                                        <svg viewBox="0 0 24 24">
                                            <path d="M3 11h8V3H3v8zm2-6h4v4H5V5zm8-2v8h8V3h-8zm6 6h-4V5h4v4zM3 21h8v-8H3v8zm2-6h4v4H5v-4zm13-2h-2v2h2v-2zm-3 2h-2v2h2v-2zm3 3h-2v2h2v-2zm2-2h2v2h-2v-2zm0 4h2v2h-2v-2zm-4 0h2v2h-2v-2z" />
                                        </svg>
                                    </div>

                                    <!-- Face Recognition AI -->
                                    <div class="method-dot <?= !empty($s['uid_face']) ? 'active-face' : 'inactive' ?>" title="<?= !empty($s['uid_face']) ? 'Face AI Aktif' : 'Face AI Tidak Aktif' ?>">
                                        <svg viewBox="0 0 24 24">
                                            <path d="M9 11.75c-.69 0-1.25.56-1.25 1.25s.56 1.25 1.25 1.25-.56 1.25-1.25-1.25zm6 0c-.69 0-1.25.56-1.25 1.25s.56 1.25 1.25 1.25-.56-1.25-1.25-1.25zM12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8 0-.29.02-.58.07-.86 1.07-.48 2.37-.74 3.93-.74 2.87 0 5.12.87 6.47 2.1 1.35-1.23 3.6-2.1 6.47-2.1 1.56 0 2.86.26 3.93.74.05.28.07.57.07.86 0 4.41-3.59 8-8 8z" />
                                        </svg>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-status-grad <?= $is_aktif ? 'badge-grad-green' : 'badge-grad-red'; ?>">
                                        <i class="fi <?= $is_aktif ? 'fi-rr-check-circle' : 'fi-rr-cross-circle'; ?> mr-1"></i>
                                        <?= strtoupper(htmlspecialchars($status_siswa)) ?>
                                    </span>
                                </td>
                                <!-- TOMBOL AKSI HIJAU AGAK KECIL DENGAN ANIMASI LOADING REDIRECT -->
                                <td class="text-center" style="padding-right: 18px !important;">
                                    <button onclick="goToProfil('../siswa/profil_siswa.php?id=<?= urlencode($id_siswa) ?>', '<?= addslashes($s['nama']) ?>')" class="btn-circle-action-sm badge-grad-green" title="Lihat Profil Siswa">
                                        <i class="fi fi-rr-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php
                        endwhile;
                    else:
                        ?>
                        <!-- DESAIN PESAN KOSONG -->
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <div class="d-inline-flex flex-column align-items-center justify-content-center p-3 px-4" style="background: #F9FAFD; border: 1.5px dashed #E0E5F2; border-radius: 16px; min-width: 260px;">
                                    <div class="icon-badge badge-grad-orange mb-2" style="width: 38px; height: 38px; font-size: 16px; border-radius: 12px;">
                                        <i class="fi fi-rr-info"></i>
                                    </div>
                                    <span class="text-muted font-weight-bold" style="font-size: 11px; letter-spacing: 0.2px;">
                                        Belum ada siswa aktif yang terdaftar di kelas ini.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // FUNGSI ANIMASI LOADING SEBELUM REDIRECT KE PROFIL SISWA
    function goToProfil(targetUrl, namaSiswa) {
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
                        width: 58px; height: 58px; margin: 6px auto 14px;
                        display: flex; align-items: center; justify-content: center;
                    }
                    .ring-outer {
                        position: absolute; width: 100%; height: 100%;
                        border: 4px solid rgba(16, 185, 129, 0.15);
                        border-top-color: #10B981; border-right-color: #3B82F6;
                        border-radius: 50%; animation: ringRotate 0.8s linear infinite;
                    }
                    .ring-inner {
                        position: absolute; width: 68%; height: 68%;
                        border: 3px solid rgba(59, 130, 246, 0.15);
                        border-top-color: #3B82F6; border-left-color: #7A52F4;
                        border-radius: 50%; animation: ringRotateReverse 0.6s linear infinite;
                    }
                    .ring-icon { font-size: 20px; color: #10B981; }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 11.5px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-user ring-icon"></i>
                </div>
                <div class="spin-title">Memuat Profil...</div>
                <div class="spin-sub">Membuka data <b>${namaSiswa}</b></div>
            `,
            showConfirmButton: false,
            allowOutsideClick: false,
            timer: 700
        }).then(() => {
            window.location.href = targetUrl;
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 120);
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>