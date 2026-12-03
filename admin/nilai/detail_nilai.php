<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$id_mapel = isset($_GET['id_mapel']) ? mysqli_real_escape_string($conn, $_GET['id_mapel']) : '';
$kat      = isset($_GET['kat']) ? mysqli_real_escape_string($conn, $_GET['kat']) : 'UH';

$res_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'");
$kelas = mysqli_fetch_assoc($res_kelas);

$res_mapel = mysqli_query($conn, "SELECT * FROM mapel WHERE id = '$id_mapel'");
$mapel = mysqli_fetch_assoc($res_mapel);

$config = [
    'UH'            => ['judul' => 'Ulangan Harian', 'kolom' => ['UH1', 'UH2', 'UH3', 'UH4']],
    'STS_GANJIL'    => ['judul' => 'STS Ganjil', 'kolom' => ['STS_GANJIL']],
    'SAS'           => ['judul' => 'Sumatif Akhir', 'kolom' => ['SAS']],
    'STS_GENAP'     => ['judul' => 'STS Genap', 'kolom' => ['STS_GENAP']],
    'AKHIR_JENJANG' => ['judul' => 'Akhir Jenjang', 'kolom' => ['AKHIR_JENJANG']],
    'TP'            => ['judul' => 'Tugas & Proyek', 'kolom' => ['TP']],
];

$current_config = isset($config[$kat]) ? $config[$kat] : $config['UH'];

/**
 * Mengambil skor nilai siswa berdasarkan jenisnya
 * 
 * @param mysqli $conn
 * @param int|string $id_s
 * @param int|string $id_m
 * @param string $jenis
 * @return string
 */
function getSkor(mysqli $conn, $id_s, $id_m, $jenis)
{
    $q = mysqli_query($conn, "SELECT skor FROM nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m' AND jenis_nilai='$jenis'");
    $d = mysqli_fetch_assoc($q);
    return ($d) ? $d['skor'] : '';
}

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
        min-width: 700px;
    }

    .table-modern thead th {
        border: none !important;
        color: #A3AED0 !important;
        font-size: 11px !important;
        letter-spacing: 0.5px;
        padding-bottom: 12px !important;
        text-transform: uppercase;
        white-space: nowrap;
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
        vertical-align: middle;
        white-space: nowrap;
    }

    .table-modern td:first-child {
        border-radius: 14px 0 0 14px;
    }

    .table-modern td:last-child {
        border-radius: 0 14px 14px 0;
    }

    /* INPUT SKOR */
    .input-skor-modern {
        width: 70px;
        height: 38px;
        border-radius: 10px;
        border: 1px solid #E0E5F2;
        background: #F4F7FE;
        text-align: center;
        font-weight: 700;
        font-size: 13px;
        color: #1B2559;
        transition: all 0.2s ease;
        outline: none;
    }

    .input-skor-modern:focus {
        background: white;
        border-color: #3B82F6;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
    }

    .score-danger {
        color: #EF4444 !important;
        border-color: #EF4444 !important;
        background: #FEF2F2 !important;
    }

    .score-excellent {
        color: #10B981 !important;
        border-color: #10B981 !important;
        background: #ECFDF5 !important;
    }

    input::-webkit-outer-spin-button,
    input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content">
    <!-- HEADER INPUT DETAIL NILAI -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-edit"></i></span>
                Input <?= htmlspecialchars($current_config['judul']) ?>
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Kelas <?= htmlspecialchars($kelas['nama_kelas'] ?? '-') ?> • Mata Pelajaran <?= htmlspecialchars($mapel['nama_mapel'] ?? '-') ?>
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <a href="pilih_kategori.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Kategori
            </a>
        </div>
    </div>

    <!-- ACTION BAR EXPORT & IMPORT -->
    <div class="d-flex align-items-center mb-4 flex-wrap" style="gap: 10px;">
        <a href="export_excel.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $kat ?>" class="btn btn-light rounded-pill px-3 font-weight-bold text-success d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
            <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-file-excel"></i></span> Export Excel
        </a>
        <a href="export_pdf.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $kat ?>" class="btn btn-light rounded-pill px-3 font-weight-bold text-danger d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
            <span class="icon-badge icon-badge-sm badge-grad-red mr-2"><i class="fi fi-rr-file-pdf"></i></span> Export PDF
        </a>
        <button type="button" class="btn btn-light rounded-pill px-3 font-weight-bold text-primary d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2;" data-toggle="modal" data-target="#modalImport">
            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-cloud-upload"></i></span> Import Nilai
        </button>
    </div>

    <!-- FORM INPUT NILAI SISWA -->
    <form action="proses_simpan_nilai_v2.php" method="POST">
        <input type="hidden" name="id_kelas" value="<?= $id_kelas ?>">
        <input type="hidden" name="id_mapel" value="<?= $id_mapel ?>">
        <input type="hidden" name="kategori_asal" value="<?= $kat ?>">

        <div class="elite-card reveal mb-4">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="padding-left: 18px !important;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Identitas Siswa
                            </th>
                            <?php foreach ($current_config['kolom'] as $k): ?>
                                <th class="text-center">
                                    <span class="icon-badge icon-badge-sm badge-grad-purple mr-1"><i class="fi fi-rr-star"></i></span> Skor <?= $k ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $res = mysqli_query($conn, "SELECT id, nama, nis FROM siswa WHERE id_kelas = '$id_kelas' ORDER BY nama ASC");
                        if ($res && mysqli_num_rows($res) > 0):
                            while ($s = mysqli_fetch_assoc($res)):
                        ?>
                                <tr>
                                    <td style="padding-left: 18px !important;">
                                        <div class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($s['nama']) ?></div>
                                        <small class="text-muted d-flex align-items-center" style="font-size: 10px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-key"></i></span> NIS: <?= htmlspecialchars($s['nis'] ?? '-'); ?>
                                        </small>
                                        <input type="hidden" name="id_siswa[]" value="<?= $s['id'] ?>">
                                    </td>
                                    <?php foreach ($current_config['kolom'] as $k): ?>
                                        <td class="text-center">
                                            <input type="number"
                                                name="skor[<?= $s['id'] ?>][<?= $k ?>]"
                                                class="input-skor-modern score-logic"
                                                min="0" max="100" step="0.01"
                                                value="<?= getSkor($conn, $s['id'], $id_mapel, $k) ?>"
                                                oninput="applyColorLogic(this)"
                                                placeholder="0">
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="<?= count($current_config['kolom']) + 1 ?>" class="text-center py-4 text-muted small">Belum ada siswa di kelas ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="pt-4 text-right">
                <button type="submit" class="btn btn-primary rounded-pill px-4 font-weight-bold d-inline-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 42px; font-size: 13px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);">
                    <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-disk"></i></span> Simpan Semua Nilai
                </button>
            </div>
        </div>
    </form>
</div>

<!-- MODAL IMPORT NILAI -->
<div class="modal fade" id="modalImport" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0" style="border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.1);">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title font-weight-bold d-flex align-items-center" style="color: #1B2559; font-size: 16px;">
                    <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-cloud-upload"></i></span> Import Nilai Excel
                </h5>
                <button type="button" class="close text-secondary" data-dismiss="modal" aria-label="Close" style="outline: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body p-4">
                <div class="p-3 mb-3 text-center" style="background: #F4F7FE; border-radius: 16px;">
                    <p class="text-muted small mb-2 font-weight-bold">Gunakan template resmi agar format data sesuai:</p>
                    <a href="download_template.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $kat ?>" class="btn btn-sm btn-success rounded-pill px-3 font-weight-bold d-inline-flex align-items-center" style="font-size: 11px;">
                        <span class="icon-badge icon-badge-sm badge-grad-green mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-download"></i></span> Download Template Excel
                    </a>
                </div>

                <form action="proses_import_nilai.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_kelas" value="<?= $id_kelas ?>">
                    <input type="hidden" name="id_mapel" value="<?= $id_mapel ?>">
                    <input type="hidden" name="kat" value="<?= $kat ?>">

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted uppercase">Upload File (.xlsx):</label>
                        <input type="file" name="file_excel" class="form-control-file" required>
                    </div>

                    <button type="submit" class="btn btn-primary rounded-pill w-100 font-weight-bold d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 42px; font-size: 13px;">
                        <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-disk"></i></span> Mulai Import Nilai
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function applyColorLogic(el) {
        const val = parseFloat(el.value);
        el.classList.remove('score-danger', 'score-excellent');
        if (val >= 90) {
            el.classList.add('score-excellent');
        } else if (val < 75 && val !== 0 && !isNaN(val)) {
            el.classList.add('score-danger');
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 120);
        });

        document.querySelectorAll('.score-logic').forEach(input => {
            applyColorLogic(input);
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>