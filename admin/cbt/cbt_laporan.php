<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

// Proteksi Khusus Admin / Proktor / Guru
if (!isset($_SESSION['login']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'guru')) {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page = basename($_SERVER['PHP_SELF']);

// --- FILTER INPUT ---
$filter_ujian  = (int)($_GET['id_ujian'] ?? 0);
$tgl_awal      = $_GET['tgl_awal'] ?? date('Y-m-d');
$tgl_akhir     = $_GET['tgl_akhir'] ?? date('Y-m-d');

// Fetch List Kode Tes / Ujian
$q_ujian_list = mysqli_query($conn, "SELECT id_ujian, judul_ujian, kelas, mapel FROM ujian ORDER BY id_ujian DESC");

// Detail Ujian & Statistik Laporan
$ujian_detail = null;
$total_tercatat = 0;
$total_selesai = 0;

if ($filter_ujian > 0) {
    $ujian_detail = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$filter_ujian'"));

    if ($ujian_detail) {
        $kelas_raw   = trim($ujian_detail['kelas'] ?? '');
        $kelas_clean = trim(preg_replace('/^kelas\s+/i', '', $kelas_raw));
        $kelas_esc   = mysqli_real_escape_string($conn, $kelas_clean);
        $kelas_raw_esc = mysqli_real_escape_string($conn, $kelas_raw);

        // 1. Total Peserta Tercatat di Kelas
        $q_tercatat = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa s 
                                           LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                           WHERE TRIM(k.nama_kelas) = '$kelas_esc' 
                                              OR TRIM(k.nama_kelas) = '$kelas_raw_esc' 
                                              OR TRIM(s.id_kelas) = '$kelas_esc' 
                                              OR TRIM(s.id_kelas) = '$kelas_raw_esc'");
        $total_tercatat = $q_tercatat ? (int)mysqli_fetch_assoc($q_tercatat)['total'] : 0;

        // 2. Total Peserta yang Menyelesaikan
        $q_selesai = mysqli_query($conn, "SELECT COUNT(*) as total FROM nilai_ujian 
                                          WHERE id_ujian = '$filter_ujian' AND status = 'Selesai'");
        $total_selesai = $q_selesai ? (int)mysqli_fetch_assoc($q_selesai)['total'] : 0;
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONT POPPINS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    * {
        font-family: 'Poppins', sans-serif !important;
        box-sizing: border-box;
    }

    .anbk-header {
        background: #FFFFFF;
        padding: 18px 28px;
        border-bottom: 1px solid #E9EDF7;
        margin: -20px -25px 25px -25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .anbk-title {
        font-size: 15px;
        font-weight: 700;
        color: #1E293B;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        margin: 0;
    }

    /* BREADCRUMB DENGAN TEKS & IKON ABU-ABU NETRAL */
    .anbk-breadcrumb {
        font-size: 12px;
        color: #64748B;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .anbk-breadcrumb a,
    .anbk-breadcrumb a:hover,
    .anbk-breadcrumb a:focus {
        color: #64748B !important;
        text-decoration: none !important;
        font-weight: 500;
        transition: color 0.2s ease;
    }

    .anbk-breadcrumb a:hover {
        color: #475569 !important;
    }

    .anbk-breadcrumb span.sep {
        color: #CBD5E1;
    }

    .card-luxury {
        background: #FFFFFF;
        border-radius: 18px;
        padding: 22px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
    }

    .form-control-luxury {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 10px;
        padding: 7px 12px;
        font-size: 12px;
        font-weight: 500;
        color: #1E293B;
        height: 38px;
    }

    .form-control-luxury:focus {
        background: #FFFFFF;
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .btn-apply-anbk {
        background-color: #2563EB;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 10px;
        height: 38px;
        font-size: 12px;
        border: none;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-apply-anbk:hover {
        background-color: #1D4ED8;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(37, 99, 235, 0.4);
    }

    .btn-cetak-anbk {
        background-color: #2563EB;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 10px;
        height: 40px;
        font-size: 12px;
        border: none;
        padding: 0 32px;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-cetak-anbk:hover {
        background-color: #1D4ED8;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.4);
    }

    .info-box-lux {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 14px 16px;
        height: 100%;
    }

    .info-label {
        font-size: 11px;
        font-weight: 600;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }

    .info-val {
        font-size: 13.5px;
        font-weight: 700;
        color: #0F172A;
    }

    .empty-state-container {
        padding: 40px 0;
        text-align: center;
        color: #64748B;
    }

    /* --- SWEETALERT LUX STYLING --- */
    .swal2-popup-lux {
        width: 440px !important;
        max-width: 90vw !important;
        border-radius: 18px !important;
        padding: 28px 24px 22px 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08) !important;
    }

    .swal2-popup-lux .swal2-actions {
        gap: 12px !important;
        margin-top: 20px !important;
    }

    .swal2-popup-lux .swal2-icon {
        box-sizing: content-box !important;
        border-width: 4px !important;
    }

    .swal2-popup-lux .swal2-title {
        font-size: 17px !important;
        font-weight: 700 !important;
        color: #1E293B !important;
        margin: 12px 0 4px 0 !important;
        padding: 0 !important;
    }

    .swal2-popup-lux .swal2-html-container {
        font-size: 13px !important;
        color: #64748B !important;
        font-weight: 500 !important;
        margin: 6px 0 18px 0 !important;
        line-height: 1.45 !important;
    }

    .swal2-confirm-blue,
    .swal2-styled.swal2-confirm-blue {
        background: #2563EB !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 28px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR DENGAN BREADCRUMB ABU-ABU NETRAL -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-document-signed mr-2 text-primary"></i> Laporan Pengolahan Ujian (CBT / ANBK)</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_laporan.php"><i class="fi fi-rr-print mr-1"></i> Cetak Laporan</a>
            </div>
        </div>
    </div>

    <div class="card-luxury">
        <h6 class="font-weight-bold mb-3 d-flex align-items-center" style="color: #1E293B; font-size: 13px;">
            <i class="fi fi-rr-filter text-primary mr-2"></i> Filter Kode Tes & Periode Ujian
        </h6>

        <!-- FILTER FORM -->
        <form action="cbt_laporan.php" method="GET">
            <div class="row align-items-end mb-4">
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="small text-muted font-weight-500 d-block mb-1">Kode Tes / Ujian</label>
                    <select name="id_ujian" class="form-control-luxury w-100" required>
                        <option value="">-- Pilih Kode Tes / Ujian --</option>
                        <?php if ($q_ujian_list && mysqli_num_rows($q_ujian_list) > 0) : ?>
                            <?php while ($u = mysqli_fetch_assoc($q_ujian_list)) : ?>
                                <option value="<?= $u['id_ujian'] ?>" <?= ($filter_ujian == $u['id_ujian']) ? 'selected' : '' ?>>
                                    [Kelas <?= htmlspecialchars($u['kelas']) ?>] <?= htmlspecialchars($u['judul_ujian']) ?> - <?= htmlspecialchars($u['mapel']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="small text-muted font-weight-500 d-block mb-1">Tanggal Awal</label>
                    <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>" class="form-control-luxury w-100">
                </div>

                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="small text-muted font-weight-500 d-block mb-1">Tanggal Akhir</label>
                    <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>" class="form-control-luxury w-100">
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn-apply-anbk btn-block">
                        <i class="fi fi-rr-check mr-1"></i> Apply
                    </button>
                </div>
            </div>
        </form>

        <?php if ($filter_ujian > 0 && $ujian_detail) : ?>
            <div id="printArea">
                <hr class="my-4" style="border-top: 1px dashed #CBD5E1;">

                <!-- DETAIL METRIK LAPORAN -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="info-box-lux">
                            <div class="mb-3">
                                <div class="info-label"><i class="fi fi-rr-calendar mr-1"></i> Tanggal Ujian</div>
                                <div class="info-val"><?= date('d F Y', strtotime($ujian_detail['tanggal_ujian'] ?? date('Y-m-d'))) ?></div>
                            </div>
                            <div class="mb-3">
                                <div class="info-label"><i class="fi fi-rr-document mr-1"></i> Kode Tes</div>
                                <div class="info-val"><?= htmlspecialchars($ujian_detail['judul_ujian']) ?></div>
                            </div>
                            <div>
                                <div class="info-label"><i class="fi fi-rr-users mr-1"></i> Jumlah Peserta Tercatat</div>
                                <div class="info-val text-primary"><?= number_format($total_tercatat) ?> Peserta</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="info-box-lux">
                            <div class="mb-3">
                                <div class="info-label"><i class="fi fi-rr-computer mr-1"></i> Server Lokal ID</div>
                                <div class="info-val">K05060108-KB6K</div>
                            </div>
                            <div class="mb-3">
                                <div class="info-label"><i class="fi fi-rr-building mr-1"></i> Nama Sekolah</div>
                                <div class="info-val">SMKS PUTRA KABANDUNGAN - RUANG 1</div>
                            </div>
                            <div>
                                <div class="info-label"><i class="fi fi-rr-checkbox mr-1"></i> Jumlah Peserta Selesai</div>
                                <div class="info-val text-success"><?= number_format($total_selesai) ?> Peserta</div>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4" style="border-top: 1px dashed #CBD5E1;">

                <!-- FORM INPUT PROKTOR & PENGAWAS -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <label class="small font-weight-600 text-dark mb-1">Nama Proktor <span class="text-danger">*</span></label>
                        <input type="text" id="inputProktor" placeholder="Masukkan Nama Proktor..." class="form-control-luxury w-100">
                    </div>
                    <div class="col-md-6">
                        <label class="small font-weight-600 text-dark mb-1">Nama Pengawas <span class="text-danger">*</span></label>
                        <input type="text" id="inputPengawas" placeholder="Masukkan Nama Pengawas..." class="form-control-luxury w-100">
                    </div>
                </div>
            </div>

            <!-- TOMBOL CETAK -->
            <div class="text-right">
                <button type="button" onclick="cetakLaporan()" class="btn-cetak-anbk">
                    <i class="fi fi-rr-print"></i> Cetak Laporan
                </button>
            </div>
        <?php else : ?>
            <div class="border rounded-12 p-4 text-center my-3 bg-white" style="border-radius: 12px; border: 1px dashed #CBD5E1;">
                <div class="empty-state-container">
                    <i class="fi fi-rr-document-signed text-muted d-block mb-2" style="font-size: 36px; opacity: 0.4;"></i>
                    <div class="font-weight-bold small" style="color: #64748B;">Tidak ada data yang ditampilkan</div>
                    <small class="text-muted d-block mt-1">Pilih <b>Kode Tes / Ujian</b> di atas dan klik <b>Apply</b> untuk memuat laporan pengolahan</small>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    function cetakLaporan() {
        var proktor = encodeURIComponent(document.getElementById("inputProktor").value.trim());
        var pengawas = encodeURIComponent(document.getElementById("inputPengawas").value.trim());
        var idUjian = "<?= $filter_ujian ?>";

        if (proktor === "" || pengawas === "") {
            Swal.fire({
                icon: 'warning',
                title: 'Data Belum Lengkap!',
                text: 'Harap isi nama Proktor dan Pengawas terlebih dahulu.',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-blue'
                },
                buttonsStyling: false
            });
            return;
        }

        // Buka Halaman Cetak di Tab Baru
        window.open(`cbt_cetak_laporan.php?id_ujian=${idUjian}&proktor=${proktor}&pengawas=${pengawas}`, '_blank');
    }
</script>

<?php include '../../includes/footer.php'; ?>