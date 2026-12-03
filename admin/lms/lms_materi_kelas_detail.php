<?php
session_start();

// 1. INCLUDE KONEKSI & HEADER / SIDEBAR
include '../../includes/config.php';

/** @var mysqli $conn */

// Ambil parameter guru dan kelas
$nama_guru_param = isset($_GET['guru']) ? trim($_GET['guru']) : '';
$id_kelas_param  = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';

if (empty($nama_guru_param) || empty($id_kelas_param)) {
    header("Location: lms_materi.php");
    exit();
}

$nama_guru_esc = mysqli_real_escape_string($conn, $nama_guru_param);
$id_kelas_esc  = mysqli_real_escape_string($conn, $id_kelas_param);

// AMBIL NAMA KELAS
$q_k_name = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_esc' LIMIT 1");
$dk_name  = ($q_k_name) ? mysqli_fetch_assoc($q_k_name) : null;
$nama_kelas_label = $dk_name['nama_kelas'] ?? ($id_kelas_param ?: 'Umum / Semua Kelas');

// HANDLER PROSES HAPUS MATERI
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id_hapus = (int)$_GET['id'];

    $q_file = mysqli_query($conn, "SELECT file_materi FROM materi WHERE id = '$id_hapus'");
    if ($dt = mysqli_fetch_assoc($q_file)) {
        if (!empty($dt['file_materi'])) {
            $path_file = __DIR__ . '/../../uploads/materi/' . $dt['file_materi'];
            if (file_exists($path_file)) {
                unlink($path_file);
            }
        }
    }

    $delete_query = mysqli_query($conn, "DELETE FROM materi WHERE id = '$id_hapus'");
    if ($delete_query) {
        $_SESSION['sukses'] = "Materi berhasil dihapus dari sistem!";
    } else {
        $_SESSION['error'] = "Gagal menghapus materi dari sistem!";
    }
    header("Location: lms_materi_kelas_detail.php?guru=" . urlencode($nama_guru_param) . "&kelas=" . urlencode($id_kelas_param));
    exit();
}

// AMBIL SEMUA MATERI PADA KELAS TERPILIH
$q_materi_list = mysqli_query($conn, "SELECT * FROM materi WHERE nama_guru = '$nama_guru_esc' AND id_kelas = '$id_kelas_esc' ORDER BY id DESC");
$total_materi = ($q_materi_list) ? mysqli_num_rows($q_materi_list) : 0;

// PANGGIL HEADER DAN SIDEBAR
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & ANIMATE.CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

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
        animation: slideUpFade 0.5s ease forwards;
    }

    .kelas-header-banner {
        background: linear-gradient(135deg, #1D4ED8 0%, #3B82F6 100%);
        border-radius: 20px;
        padding: 22px 24px;
        color: #FFFFFF;
        box-shadow: 0 8px 20px rgba(29, 78, 216, 0.2);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
    }

    .kelas-banner-wm {
        position: absolute;
        right: -10px;
        bottom: -10px;
        font-size: 100px;
        opacity: 0.15;
        color: #FFF;
        pointer-events: none;
    }

    .kelas-card-box {
        background: #FFFFFF;
        border-radius: 20px;
        border: 1px solid #E0E5F2;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
        overflow: hidden;
    }

    .materi-item-row {
        padding: 16px 24px;
        border-bottom: 1px solid #F1F5F9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: background 0.2s ease;
    }

    .materi-item-row:last-child {
        border-bottom: none;
    }

    .materi-item-row:hover {
        background: #FAFBFD;
    }

    .badge-translucent {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        border: 1px solid transparent;
    }

    .badge-trans-blue {
        background-color: rgba(59, 130, 246, 0.1);
        color: #1D4ED8;
        border-color: rgba(59, 130, 246, 0.2);
    }

    /* CUSTOM SWEETALERT ROUNDED STYLE (PERSIS HALAMAN GURU & SISWA) */
    .swal2-popup-custom {
        border-radius: 20px !important;
        font-family: inherit !important;
        padding: 1.5rem !important;
    }

    .swal2-title-custom {
        color: #1B2559 !important;
        font-weight: 700 !important;
        font-size: 18px !important;
    }

    .swal2-confirm-btn-custom {
        border-radius: 12px !important;
        padding: 10px 20px !important;
        font-weight: 700 !important;
        font-size: 12px !important;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3) !important;
    }

    .swal2-cancel-btn-custom {
        border-radius: 12px !important;
        padding: 10px 20px !important;
        font-weight: 700 !important;
        font-size: 12px !important;
    }
</style>

<div class="main-content page-animated">

    <!-- TOMBOL KEMBALI -->
    <div class="mb-3">
        <a href="lms_materi_detail.php?guru=<?= urlencode($nama_guru_param) ?>" class="btn btn-light rounded-pill px-4 font-weight-bold text-secondary d-inline-flex align-items-center" style="border: 1px solid #E0E5F2; font-size: 12px; text-decoration: none;">
            <i class="fi fi-rr-arrow-left mr-2"></i> Kembali ke Daftar Kelas Guru
        </a>
    </div>

    <!-- BANNER DETAIL KELAS -->
    <div class="kelas-header-banner">
        <i class="fi fi-rr-building kelas-banner-wm"></i>
        <div class="d-flex align-items-center justify-content-between" style="position: relative; z-index: 2;">
            <div>
                <span class="badge badge-light text-primary font-weight-bold px-3 py-1 mb-2" style="border-radius: 12px; font-size: 10px;">
                    <i class="fi fi-rr-user mr-1"></i> GURU: <?= htmlspecialchars($nama_guru_param) ?>
                </span>
                <h4 class="font-weight-bold m-0" style="font-size: 20px;"><?= htmlspecialchars($nama_kelas_label) ?></h4>
                <p class="m-0 mt-1 small" style="opacity: 0.9; font-size: 11px;">Daftar seluruh materi pembelajaran yang telah diunggah ke kelas ini</p>
            </div>
            <div class="text-right">
                <span class="badge badge-pill badge-light text-dark px-3 py-2 font-weight-bold" style="font-size: 12px;">
                    <?= $total_materi ?> Berkas Tersedia
                </span>
            </div>
        </div>
    </div>

    <!-- DAFTAR BERKAS MATERI -->
    <div class="kelas-card-box">
        <?php if ($total_materi > 0): ?>
            <?php while ($m = mysqli_fetch_assoc($q_materi_list)): ?>
                <div class="materi-item-row">
                    <div class="d-flex align-items-center" style="gap: 14px;">
                        <span class="icon-badge badge-grad-blue" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fi fi-rr-document-signed"></i>
                        </span>
                        <div>
                            <div class="font-weight-bold" style="color: #1B2559; font-size: 13.5px;">
                                <?= htmlspecialchars($m['judul_materi']) ?>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1" style="gap: 10px;">
                                <span class="badge-translucent badge-trans-blue" style="font-size: 9.5px;">
                                    <i class="fi fi-rr-book-alt mr-1"></i> <?= htmlspecialchars($m['mapel'] ?: 'Umum') ?>
                                </span>
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="fi fi-rr-clock mr-1"></i> Upload: <?= !empty($m['tanggal_upload']) ? date('d M Y', strtotime($m['tanggal_upload'])) : '-' ?>
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- ACTION DOWNLOAD & HAPUS -->
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <?php if (!empty($m['file_materi'])): ?>
                            <a href="../../uploads/materi/<?= $m['file_materi'] ?>" target="_blank" class="btn btn-sm btn-primary font-weight-bold px-3 py-1" style="border-radius: 8px; font-size: 11px; background: #1D4ED8; border: none;">
                                <i class="fi fi-rr-file-pdf mr-1"></i> Download PDF
                            </a>
                        <?php elseif (!empty($m['link_materi'])): ?>
                            <a href="<?= htmlspecialchars($m['link_materi']) ?>" target="_blank" class="btn btn-sm btn-danger font-weight-bold px-3 py-1" style="border-radius: 8px; font-size: 11px;">
                                <i class="fi fi-rr-play-alt mr-1"></i> Buka Link
                            </a>
                        <?php endif; ?>

                        <button onclick="hapusMateri('<?= $m['id'] ?>', '<?= addslashes($m['judul_materi']) ?>')" class="btn-circle-action badge-grad-red" title="Hapus Materi Admin">
                            <i class="fi fi-rr-trash"></i>
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="p-5 text-center text-muted">
                <i class="fi fi-rr-box-open d-block mb-2" style="font-size: 40px; color: #CBD5E1;"></i>
                Belum ada materi pembelajaran yang di-upload untuk kelas ini.
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // NOTIFIKASI ALERT SESSION (DISAMAKAN DENGAN HALAMAN GURU & SISWA)
    <?php if (isset($_SESSION['sukses'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: <?= json_encode($_SESSION['sukses']) ?>,
            timer: 2500,
            showConfirmButton: false,
            customClass: {
                popup: 'swal2-popup-custom',
                title: 'swal2-title-custom'
            }
        });
        <?php unset($_SESSION['sukses']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: <?= json_encode($_SESSION['error']) ?>,
            timer: 3000,
            showConfirmButton: false,
            customClass: {
                popup: 'swal2-popup-custom',
                title: 'swal2-title-custom'
            }
        });
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    // KONFIRMASI HAPUS MATERI (PERSIS TEMA HALAMAN GURU & SISWA)
    function hapusMateri(id, judul) {
        Swal.fire({
            title: 'Hapus Materi?',
            text: `Apakah Anda yakin ingin menghapus materi "${judul}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            cancelButtonColor: '#64748B',
            confirmButtonText: '<i class="fi fi-rr-trash mr-1"></i> Ya, Hapus',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup-custom',
                title: 'swal2-title-custom',
                confirmButton: 'swal2-confirm-btn-custom',
                cancelButton: 'swal2-cancel-btn-custom'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `lms_materi_kelas_detail.php?guru=<?= urlencode($nama_guru_param) ?>&kelas=<?= urlencode($id_kelas_param) ?>&action=hapus&id=${id}`;
            }
        });
    }
</script>

<?php include '../../includes/footer.php'; ?>