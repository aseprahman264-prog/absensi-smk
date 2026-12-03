<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

$id_terpilih = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

// 1. Ambil data kelas yang akan diedit
$cek_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_terpilih'");
$dk = mysqli_fetch_assoc($cek_kelas);

if (!$dk) {
    die("Akses Ditolak: Data kelas tidak ditemukan.");
}

// 2. Ambil data jurusan, guru, dan ruangan untuk pilihan dropdown
$jurusan_query = mysqli_query($conn, "SELECT * FROM jurusan ORDER BY nama_jurusan ASC");
$guru_query    = mysqli_query($conn, "SELECT id, nama FROM guru ORDER BY nama ASC");
$ruangan_query = mysqli_query($conn, "SELECT * FROM ruangan ORDER BY nama_ruangan ASC");

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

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

    /* FORM CARD LUXURY */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
    }

    .input-fancy {
        width: 100%;
        border-radius: 14px;
        border: 1.5px solid #E0E5F2;
        padding: 10px 16px;
        font-weight: 600;
        transition: all 0.3s ease;
        font-size: 13px;
        color: #1B2559;
        background: #F9FAFD;
    }

    .input-fancy:focus {
        border-color: #10B981;
        outline: none;
        background: #FFFFFF;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
    }

    .label-fancy {
        font-weight: 700;
        font-size: 11px;
        color: #A3AED0;
        text-transform: uppercase;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        letter-spacing: 0.5px;
    }

    /* TOMBOL PERBARUI KELAS HIJAU NEON */
    .btn-save-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
        border: none;
        border-radius: 50px;
        padding: 10px 24px;
        font-weight: 700;
        font-size: 12px;
        letter-spacing: 0.3px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35);
        display: inline-flex;
        align-items: center;
        cursor: pointer;
    }

    .btn-save-green:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.45);
        filter: brightness(1.05);
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content">
    <!-- HEADER HALAMAN EDIT KELAS -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-green mr-2"><i class="fi fi-rr-edit"></i></span>
                Edit Data Kelas <?= htmlspecialchars($dk['nama_kelas']) ?>
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Perbarui informasi rombel kelas, ganti wali kelas, atau perbarui posisi ruangan
            </p>
        </div>
        <a href="data_kelas.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 38px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
        </a>
    </div>

    <!-- FORM CARD UTAMA (CENTERED HALAMAN) -->
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="elite-card reveal">
                <div class="d-flex align-items-center mb-4">
                    <span class="icon-badge badge-grad-green mr-2" style="width: 32px; height: 32px; font-size: 14px; border-radius: 10px;">
                        <i class="fi fi-rr-settings-sliders"></i>
                    </span>
                    <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 14px;">Form Perubahan Data Kelas</h6>
                </div>

                <form action="proses_edit_kelas.php" method="POST">
                    <!-- HIDDEN PRIMARY KEY -->
                    <input type="hidden" name="id_kelas" value="<?= htmlspecialchars($dk['id_kelas']) ?>">

                    <!-- NAMA KELAS -->
                    <div class="mb-4">
                        <label class="label-fancy">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-bookmark"></i></span>
                            Nama Kelas / Rombel
                        </label>
                        <input type="text" name="nama_kelas" class="input-fancy" value="<?= htmlspecialchars($dk['nama_kelas']) ?>" required>
                    </div>

                    <div class="row">
                        <!-- JURUSAN -->
                        <div class="col-md-6 mb-4">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-sm badge-grad-purple mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-briefcase"></i></span>
                                Jurusan / Program Keahlian
                            </label>
                            <select name="id_jurusan" class="input-fancy" required>
                                <option value="" disabled>Pilih Jurusan</option>
                                <?php if ($jurusan_query && mysqli_num_rows($jurusan_query) > 0): ?>
                                    <?php while ($j = mysqli_fetch_assoc($jurusan_query)): ?>
                                        <option value="<?= $j['id_jurusan'] ?>" <?= ($dk['id_jurusan'] == $j['id_jurusan']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($j['nama_jurusan']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <!-- WALI KELAS -->
                        <div class="col-md-6 mb-4">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-user font-weight-bold"></i></span>
                                Wali Kelas
                            </label>
                            <select name="wali_kelas" class="input-fancy" required>
                                <option value="" disabled>Pilih Guru Wali</option>
                                <?php if ($guru_query && mysqli_num_rows($guru_query) > 0): ?>
                                    <?php while ($g = mysqli_fetch_assoc($guru_query)): ?>
                                        <option value="<?= htmlspecialchars($g['nama']) ?>" <?= ($dk['wali_kelas'] == $g['nama']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($g['nama']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <!-- RUANGAN KELAS -->
                    <div class="mb-4">
                        <label class="label-fancy">
                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-door-open"></i></span>
                            Lokasi Ruangan Kelas
                        </label>
                        <select name="id_ruangan" class="input-fancy">
                            <option value="">-- Belum Ditentukan --</option>
                            <?php if ($ruangan_query && mysqli_num_rows($ruangan_query) > 0): ?>
                                <?php while ($r = mysqli_fetch_assoc($ruangan_query)): ?>
                                    <option value="<?= $r['id_ruangan'] ?>" <?= ($dk['id_ruangan'] == $r['id_ruangan']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r['nama_ruangan']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <hr style="border-top: 1px dashed #E0E5F2; margin: 10px 0 24px;">

                    <!-- AKSI FORM -->
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="data_kelas.php" class="btn btn-light rounded-pill px-4 font-weight-bold text-secondary d-inline-flex align-items-center" style="height: 38px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                            <span class="icon-badge icon-badge-sm badge-grad-red mr-2"><i class="fi fi-rr-cross"></i></span> Batal
                        </a>
                        <button type="submit" class="btn-save-green">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-2" style="background: rgba(255,255,255,0.25);"><i class="fi fi-rr-check"></i></span> Perbarui Data Kelas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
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