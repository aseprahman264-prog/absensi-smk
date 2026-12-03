<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// Proteksi Login Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$id_mapel = isset($_GET['id_mapel']) ? mysqli_real_escape_string($conn, $_GET['id_mapel']) : '';
$kat      = isset($_GET['kat']) ? mysqli_real_escape_string($conn, $_GET['kat']) : 'UH';

$kelas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'"));
$mapel = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mapel WHERE id = '$id_mapel'"));

$config = [
    'UH'            => ['judul' => 'Ulangan Harian',  'kolom' => ['UH1', 'UH2', 'UH3', 'UH4'], 'color_grad' => 'color-1', 'icon' => 'fi fi-rr-edit'],
    'STS_GANJIL'    => ['judul' => 'STS Ganjil',      'kolom' => ['STS_GANJIL'],              'color_grad' => 'color-2', 'icon' => 'fi fi-rr-document-signed'],
    'SAS'           => ['judul' => 'Sumatif Akhir',   'kolom' => ['SAS'],                     'color_grad' => 'color-3', 'icon' => 'fi fi-rr-trophy'],
    'STS_GENAP'     => ['judul' => 'STS Genap',       'kolom' => ['STS_GENAP'],               'color_grad' => 'color-4', 'icon' => 'fi fi-rr-clipboard'],
    'AKHIR_JENJANG' => ['judul' => 'Akhir Jenjang',  'kolom' => ['AKHIR_JENJANG'],           'color_grad' => 'color-5', 'icon' => 'fi fi-rr-graduation-cap'],
    'TP'            => ['judul' => 'Tugas & Proyek',  'kolom' => ['TP'],                      'color_grad' => 'color-6', 'icon' => 'fi fi-rr-list-check'],
];

if (!isset($config[$kat])) {
    $kat = 'UH';
}
$current_config = $config[$kat];

function getSkor($conn, $id_s, $id_m, $jenis)
{
    $q = mysqli_query($conn, "SELECT skor FROM nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m' AND jenis_nilai='$jenis'");
    $d = mysqli_fetch_assoc($q);
    return ($d) ? $d['skor'] : '';
}

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entri Nilai <?= htmlspecialchars($current_config['judul']) ?> | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
            -webkit-font-smoothing: antialiased;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 28px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* 📱 HEADER BANNER MOBILE */
        .mobile-header-ppob {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 18px;
            padding: 16px 14px;
            color: white;
            margin-bottom: 14px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
            position: relative;
            overflow: hidden;
        }

        .mobile-header-ppob .wm-bg {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 85px;
            opacity: 0.15;
            color: #fff;
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .btn-back-icon-only {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:active {
            transform: scale(0.92);
            background: rgba(255, 255, 255, 0.35);
        }

        /* 🏷️ FILTER PILL KATEGORI */
        .kat-pills-scroll {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding-bottom: 6px;
            margin-bottom: 14px;
            scrollbar-width: none;
        }

        .kat-pills-scroll::-webkit-scrollbar {
            display: none;
        }

        .kat-pill-item {
            padding: 7px 12px;
            border-radius: 10px;
            background: white;
            color: #64748B;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #E2E8F0;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .kat-pill-item.active {
            background: #2563EB;
            color: white;
            border-color: #2563EB;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
        }

        /* ⚡ QUICK ACTION BAR */
        .quick-action-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }

        .btn-quick-action {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 9px 6px;
            font-size: 11px;
            font-weight: 700;
            color: #0F172A;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
            transition: all 0.2s;
        }

        .btn-quick-action:active {
            transform: scale(0.96);
        }

        /* 📋 BENTO TABLE CONTAINER */
        .bento-table-card {
            background: white;
            border-radius: 18px;
            padding: 14px;
            border: 1px solid #F1F5F9;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
            margin-bottom: 16px;
        }

        .input-nilai-ppob {
            width: 54px;
            height: 34px;
            border-radius: 8px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFD;
            text-align: center;
            font-weight: 700;
            font-size: 12.5px;
            color: #0F172A;
            outline: none;
            transition: all 0.2s;
        }

        .input-nilai-ppob:focus {
            border-color: #2563EB;
            background: white;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .score-danger {
            color: #EF4444 !important;
            border-color: #FCA5A5 !important;
            background: #FEF2F2 !important;
        }

        .score-excellent {
            color: #10B981 !important;
            border-color: #6EE7B7 !important;
            background: #ECFDF5 !important;
        }

        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* FLOATING SIMPAN BAR */
        .floating-save-bar {
            position: sticky;
            bottom: 75px;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 14px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            z-index: 100;
            margin-top: 16px;
        }

        .btn-simpan-ppob {
            background: linear-gradient(135deg, #10B981, #059669);
            color: white;
            font-weight: 700;
            font-size: 11.5px;
            padding: 8px 18px;
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.25);
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 14px !important;
            }

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            /* BOTTOM NAV MOBILE WARNA WARNI */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 62px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 18px 18px 0 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #94A3B8;
                font-size: 9.5px;
                font-weight: 600;
                text-decoration: none !important;
                transition: all 0.2s ease;
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
                transition: transform 0.2s ease;
            }

            /* WARNA WARNI IKON NAV MOBILE */
            .nav-item-mobile[data-nav="beranda"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #8B5CF6;
            }

            .nav-item-mobile[data-nav="rekap"] i {
                color: #F59E0B;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #0F172A !important;
                font-weight: 700;
            }

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .mobile-only-view {
                display: none !important;
            }

            .desktop-only-view {
                display: block !important;
            }

            .floating-save-bar {
                bottom: 20px;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- 📱 MOBILE BANNER HEADER PPOB STYLE PRESENSI -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="<?= $current_config['icon'] ?> wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-document-signed mr-1"></i> ENTRI NILAI SISWA
                </span>
                <a href="pilih_kategori.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>" class="btn-back-icon-only">
                    <i class="fi fi-rr-angle-left"></i>
                </a>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">
                <?= htmlspecialchars($current_config['judul']) ?>
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">
                <i class="fi fi-rr-notebook mr-1"></i> <?= htmlspecialchars($mapel['nama_mapel'] ?? 'Mapel') ?> • Kelas: <b><?= htmlspecialchars($kelas['nama_kelas'] ?? '-') ?></b>
            </p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <a href="pilih_kategori.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:12px; background:white; box-shadow:0 2px 8px rgba(0,0,0,0.02);" title="Kembali">
                        <i class="fi fi-rr-angle-left text-primary"></i>
                    </a>
                    <div>
                        <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                            Input Nilai <?= htmlspecialchars($current_config['judul']) ?>
                        </h2>
                        <p class="text-muted font-weight-semibold small mb-0">
                            Mapel: <b class="text-primary"><?= htmlspecialchars($mapel['nama_mapel'] ?? '-') ?></b> • Kelas: <b><?= htmlspecialchars($kelas['nama_kelas'] ?? '-') ?></b>
                        </p>
                    </div>
                </div>
                <span class="badge px-3 py-2 border font-weight-bold" style="background: white; color: #0F172A; border-radius: 10px; font-size: 11px;">
                    <i class="fi fi-rr-building text-primary mr-1"></i> SMART SCHOOL
                </span>
            </div>
        </div>

        <!-- 🏷️ FILTER TAB KATEGORI PPOB -->
        <div class="kat-pills-scroll">
            <?php foreach ($config as $k_key => $k_val): ?>
                <a href="detail_nilai.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $k_key ?>"
                    class="kat-pill-item <?= ($kat == $k_key) ? 'active' : '' ?>">
                    <i class="<?= $k_val['icon'] ?> mr-1"></i> <?= $k_val['judul'] ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- ⚡ QUICK ACTION BAR (EXCEL / PDF / IMPORT) -->
        <div class="quick-action-grid">
            <a href="export_excel.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $kat ?>" class="btn-quick-action text-success">
                <i class="fi fi-rr-file-excel"></i> Excel
            </a>
            <a href="export_pdf.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $kat ?>" class="btn-quick-action text-danger">
                <i class="fi fi-rr-file-pdf"></i> PDF
            </a>
            <button type="button" class="btn-quick-action text-primary" data-toggle="modal" data-target="#modalImport">
                <i class="fi fi-rr-cloud-upload"></i> Import
            </button>
        </div>

        <!-- 📋 FORM INPUT TABEL NILAI -->
        <form action="proses_simpan_nilai_v2.php" method="POST">
            <input type="hidden" name="id_kelas" value="<?= $id_kelas ?>">
            <input type="hidden" name="id_mapel" value="<?= $id_mapel ?>">
            <input type="hidden" name="kategori_asal" value="<?= $kat ?>">

            <div class="bento-table-card">
                <div class="table-responsive">
                    <table class="table table-borderless align-middle mb-0">
                        <thead>
                            <tr style="border-bottom: 2px solid #F1F5F9;">
                                <th style="font-size: 10px; font-weight:700; color:#64748B; text-transform:uppercase;">Data Siswa Aktif</th>
                                <?php foreach ($current_config['kolom'] as $k): ?>
                                    <th class="text-center" style="font-size: 10px; font-weight:700; color:#64748B; text-transform:uppercase; width:70px;"><?= $k ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = mysqli_query($conn, "SELECT id, nama, nis FROM siswa WHERE id_kelas = '$id_kelas' AND (LOWER(status) = 'aktif' OR status IS NULL OR status = '') ORDER BY nama ASC");
                            if ($res && mysqli_num_rows($res) > 0):
                                while ($s = mysqli_fetch_assoc($res)):
                            ?>
                                    <tr style="border-bottom: 1px solid #F8FAFC;">
                                        <td class="py-2">
                                            <div class="font-weight-bold text-dark mb-0" style="font-size: 12.5px;">
                                                <?= htmlspecialchars($s['nama']) ?>
                                            </div>
                                            <small class="text-muted font-weight-semibold" style="font-size: 9.5px;">
                                                NIS: <?= htmlspecialchars($s['nis']) ?>
                                            </small>
                                            <input type="hidden" name="id_siswa[]" value="<?= $s['id'] ?>">
                                        </td>
                                        <?php foreach ($current_config['kolom'] as $k): ?>
                                            <td class="text-center py-2 align-middle">
                                                <input type="number"
                                                    name="skor[<?= $s['id'] ?>][<?= $k ?>]"
                                                    class="input-nilai-ppob score-logic"
                                                    min="0" max="100" step="0.01"
                                                    value="<?= getSkor($conn, $s['id'], $id_mapel, $k) ?>"
                                                    oninput="applyColorLogic(this)"
                                                    placeholder="0">
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php
                                endwhile;
                            else:
                                ?>
                                <tr>
                                    <td colspan="<?= count($current_config['kolom']) + 1 ?>" class="text-center py-4 text-muted small font-weight-bold">
                                        Belum ada siswa aktif terdaftar di kelas ini.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 💾 FLOATING SAVE BAR -->
            <div class="floating-save-bar">
                <div>
                    <small class="d-block text-white-50 font-weight-bold" style="font-size: 8.5px; text-transform:uppercase;">Status Sinkronisasi</small>
                    <span class="font-weight-bold" style="font-size: 10.5px;"><i class="fi fi-rr-cloud-upload text-info mr-1"></i> Siap Disimpan</span>
                </div>
                <button type="submit" class="btn-simpan-ppob">
                    <i class="fi fi-rr-check mr-1"></i> SIMPAN NILAI
                </button>
            </div>
        </form>
    </div>

    <!-- 📤 MODAL IMPORT CSV EXCEL -->
    <div class="modal fade" id="modalImport" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 18px; border: none; overflow: hidden;">
                <div class="modal-header bg-dark text-white p-3">
                    <h6 class="modal-title font-weight-bold" style="font-size: 13.5px;">
                        <i class="fi fi-rr-file-import text-primary mr-2"></i> Import Nilai Excel CSV
                    </h6>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body p-3" style="background: #F8FAFD;">
                    <div class="p-3 mb-3 text-center bg-white rounded border">
                        <i class="fi fi-rr-document text-success mb-2" style="font-size: 22px;"></i>
                        <h6 class="font-weight-bold mb-1" style="font-size: 11.5px;">Unduh Format Template</h6>
                        <p class="text-muted mb-2" style="font-size: 9.5px;">Gunakan format resmi agar data tersimpan presisi.</p>
                        <a href="download_template.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&kat=<?= $kat ?>"
                            class="btn btn-sm btn-outline-success font-weight-bold" style="border-radius: 8px; font-size: 10.5px;">
                            <i class="fi fi-rr-download mr-1"></i> Download CSV Template
                        </a>
                    </div>

                    <form id="formImportSultan" enctype="multipart/form-data">
                        <input type="hidden" name="id_kelas" value="<?= $id_kelas ?>">
                        <input type="hidden" name="id_mapel" value="<?= $id_mapel ?>">
                        <input type="hidden" name="kat" value="<?= $kat ?>">

                        <label class="font-weight-bold small text-muted">UPLOAD FILE CSV:</label>
                        <div class="custom-file mb-3">
                            <input type="file" name="file_excel" class="custom-file-input" id="customFile" accept=".csv" required>
                            <label class="custom-file-label" for="customFile" style="border-radius: 10px; font-size: 11px;">Pilih file .csv ...</label>
                        </div>

                        <div id="progressContainer" style="display: none;" class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small font-weight-bold text-dark">Mengunggah...</span>
                                <span id="progressPercent" class="small font-weight-bold text-primary">0%</span>
                            </div>
                            <div class="progress" style="height: 8px; border-radius: 6px;">
                                <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                    role="progressbar" style="width: 0%;"></div>
                            </div>
                        </div>

                        <button type="submit" id="btnSubmitImport" class="btn btn-primary btn-block font-weight-bold py-2" style="border-radius: 10px; font-size: 11px;">
                            <i class="fi fi-rr-paper-plane mr-1"></i> MULAI IMPORT
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- F. BOTTOM NAV MOBILE WARNA WARNI (BERANDA, PRESENSI, JADWAL, REKAP, PROFIL) -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="presensi.php" class="nav-item-mobile <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="rekap_presensi.php" class="nav-item-mobile <?= ($current_page == 'rekap_presensi.php' || $current_page == 'nilai.php') ? 'active' : ''; ?>" data-nav="rekap">
            <i class="fi fi-rr-chart-pie"></i>
            <span>Rekap</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        $(document).ready(function() {
            // Handle Submit AJAX
            $('#formImportSultan').on('submit', function(e) {
                e.preventDefault();

                let formData = new FormData(this);

                $('#progressContainer').fadeIn();
                $('#btnSubmitImport').attr('disabled', true).html('<i class="fi fi-rr-spinner spinner mr-1"></i> Memproses...');

                $.ajax({
                    url: 'proses_import_nilai.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    xhr: function() {
                        var xhr = new window.XMLHttpRequest();
                        xhr.upload.addEventListener("progress", function(evt) {
                            if (evt.lengthComputable) {
                                var percentComplete = Math.round((evt.loaded / evt.total) * 100);
                                $('#progressBar').css('width', percentComplete + '%');
                                $('#progressPercent').html(percentComplete + '%');
                            }
                        }, false);
                        return xhr;
                    },
                    success: function(response) {
                        $('#modalImport').modal('hide');

                        Swal.fire({
                            title: 'Berhasil Import!',
                            text: response,
                            icon: 'success',
                            confirmButtonColor: '#2563EB',
                            timer: 2000
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function() {
                        $('#btnSubmitImport').attr('disabled', false).html('<i class="fi fi-rr-paper-plane mr-1"></i> MULAI IMPORT');
                        Swal.fire('Error', 'Gagal memproses import data!', 'error');
                    }
                });
            });
        });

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
            document.querySelectorAll('.score-logic').forEach(input => {
                applyColorLogic(input);
            });

            $('.custom-file-input').on('change', function() {
                let fileName = $(this).val().split('\\').pop();
                $(this).next('.custom-file-label').addClass("selected").html(fileName);
            });
        });
    </script>

</body>

</html>