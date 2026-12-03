<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

// Proteksi Khusus Admin / Proktor
if (!isset($_SESSION['login']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'guru')) {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page = basename($_SERVER['PHP_SELF']);

// --- FILTER PARAMS ---
$filter_ujian      = (int)($_GET['id_ujian'] ?? 0);
$filter_status_tes = $_GET['status_tes'] ?? 'all'; // Default: all
$search_q          = mysqli_real_escape_string($conn, $_GET['q'] ?? '');

// Fetch Master List Ujian (Kode Tes)
$q_ujian_list = mysqli_query($conn, "SELECT id_ujian, judul_ujian, kelas, mapel FROM ujian ORDER BY id_ujian DESC");

// Fetch Detail Ujian Terpilih
$ujian_detail = null;
if ($filter_ujian > 0) {
    $ujian_detail = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$filter_ujian'"));
}

// QUERY UTAMA MONITORING STATUS PESERTA (LOGIKA KELOMPOK TES + FILTER STATUS TES)
$q_peserta = null;
if ($filter_ujian > 0 && $ujian_detail) {

    $kelas_raw   = trim($ujian_detail['kelas'] ?? '');
    $kelas_clean = trim(preg_replace('/^kelas\s+/i', '', $kelas_raw));
    $kelas_esc   = mysqli_real_escape_string($conn, $kelas_clean);
    $kelas_raw_esc = mysqli_real_escape_string($conn, $kelas_raw);

    // Filter tambahan untuk Status Tes jika dipilih
    $where_status_tes = "";
    if ($filter_status_tes === 'sedang') {
        $where_status_tes = " AND n.status = 'Sedang Mengerjakan'";
    } elseif ($filter_status_tes === 'selesai') {
        $where_status_tes = " AND (n.status = 'Selesai' OR n.status = 'Test Selesai')";
    } elseif ($filter_status_tes === 'login' || $filter_status_tes === 'belum') {
        $where_status_tes = " AND (n.status IS NULL OR n.status = '' OR n.status = 'Belum Tes')";
    }

    $query_sql = "SELECT 
                    s.nis AS username_val,
                    s.nama AS nama_val,
                    COALESCE(n.status, 'Belum Tes') AS status_tes,
                    n.waktu_selesai,
                    n.waktu_mulai
                FROM siswa s 
                LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                LEFT JOIN nilai_ujian n ON n.nisn = s.nis AND n.id_ujian = '$filter_ujian'
                WHERE (LOWER(s.status) = 'aktif' OR s.status = '1')
                AND (
                    TRIM(k.nama_kelas) = '$kelas_esc' 
                    OR TRIM(k.nama_kelas) = '$kelas_raw_esc' 
                    OR TRIM(s.id_kelas) = '$kelas_esc' 
                    OR TRIM(s.id_kelas) = '$kelas_raw_esc' 
                    OR k.nama_kelas LIKE '%$kelas_esc%' 
                    OR s.id_kelas LIKE '%$kelas_esc%'
                    OR s.nis IN (SELECT nisn FROM akses_ujian_siswa WHERE id_ujian = '$filter_ujian')
                )
                $where_status_tes
                ORDER BY s.nama ASC";

    $q_peserta = mysqli_query($conn, $query_sql);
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

    /* TOMBOL APPLY LEBIH DENGAN JARAK & IKON PETIR MODERN */
    .btn-apply-anbk {
        background-color: #2563EB;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 10px;
        height: 38px;
        font-size: 12px;
        border: none;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
        margin-left: 6px;
    }

    .btn-apply-anbk:hover {
        background-color: #1D4ED8;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(37, 99, 235, 0.4);
    }

    .search-box-anbk {
        position: relative;
        width: 100%;
        max-width: 320px;
    }

    .search-input-field {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 10px;
        padding: 6px 14px 6px 36px;
        font-size: 12px;
        font-weight: 500;
        color: #1E293B;
        height: 38px;
        width: 100%;
        outline: none !important;
        transition: all 0.2s ease;
    }

    .search-input-field:focus {
        background: #FFFFFF;
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
    }

    .search-icon-inside {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94A3B8;
        font-size: 13px;
        pointer-events: none;
    }

    .table-luxury {
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .table-luxury tbody tr {
        background: #FFFFFF;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        border-radius: 10px;
        transition: transform 0.2s ease;
    }

    .table-luxury tbody tr:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
    }

    .table-luxury td {
        padding: 12px 14px;
        vertical-align: middle;
        border: none;
    }

    .table-luxury td:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }

    .table-luxury td:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    /* BADGE STATUS TES */
    .badge-status-jadwal {
        font-size: 10.5px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .st-berlangsung {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
    }

    .st-selesai {
        background: #F0F9FF;
        color: #0284C7;
        border: 1px solid #BAE6FD;
    }

    .st-belunset {
        background: #FEF2F2;
        color: #DC2626;
        border: 1px solid #FECACA;
    }

    /* TOMBOL AKSI RESET SOLID */
    .btn-icon-solid {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        transition: all 0.2s ease;
        border: none;
        cursor: pointer;
        color: #FFFFFF !important;
    }

    .btn-solid-reset {
        background: #EF4444;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
    }

    .btn-solid-reset:hover {
        background: #DC2626;
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(239, 68, 68, 0.4);
    }

    .empty-state-container {
        padding: 40px 0;
        text-align: center;
        color: #64748B;
    }

    /* --- SWEETALERT LUX STYLING (JARAK TOMBOL DIPERSEBAR & DIPERBALANG) --- */
    .swal2-popup-lux {
        width: 440px !important;
        max-width: 90vw !important;
        border-radius: 18px !important;
        padding: 28px 24px 22px 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08) !important;
    }

    .swal2-popup-lux .swal2-actions {
        gap: 12px !important;
        /* Jarak fleksibel antar tombol */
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

    .swal2-confirm-lux,
    .swal2-styled.swal2-confirm {
        background: #EF4444 !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 26px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
        margin: 0 6px !important;
        /* Margin tambahan agar tidak terhimpit */
    }

    .swal2-confirm-lux:focus,
    .swal2-styled.swal2-confirm:focus {
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.35) !important;
    }

    .swal2-cancel-lux,
    .swal2-styled.swal2-cancel {
        background: #94A3B8 !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 24px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
        margin: 0 6px !important;
        /* Margin tambahan agar tidak terhimpit */
    }

    .swal2-cancel-lux:focus,
    .swal2-styled.swal2-cancel:focus {
        outline: none !important;
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR DENGAN BREADCRUMB ABU-ABU NETRAL -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-users-alt mr-2 text-primary"></i> Status Peserta Ujian (CBT / ANBK)</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_status_peserta.php"><i class="fi fi-rr-user-check mr-1"></i> Status Peserta</a>
            </div>
        </div>
        <div>
            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-stats mr-1"></i> Monitoring Real-Time
            </span>
        </div>
    </div>

    <!-- MAIN PANEL STATUS PESERTA -->
    <div class="card-luxury">
        <h6 class="font-weight-bold text-dark mb-3" style="font-size: 13px;"><i class="fi fi-rr-filter mr-1 text-primary"></i> Filter Peserta</h6>

        <!-- FORM FILTER STATUS TEST -->
        <form action="cbt_status_peserta.php" method="GET" id="formFilterPeserta">
            <div class="d-flex flex-wrap align-items-end justify-content-between mb-4" style="gap: 16px;">

                <!-- SISI KIRI: KELOMPOK TES + BUTTON APPLY -->
                <div class="d-flex align-items-end flex-grow-1" style="max-width: 540px; gap: 12px;">
                    <div class="w-100">
                        <label class="small text-muted font-weight-500 d-block mb-1">Kelompok Tes (Kode Tes)</label>
                        <select name="id_ujian" class="form-control-luxury w-100" required>
                            <option value="">-- Pilih Kelompok Tes Ujian --</option>
                            <?php if ($q_ujian_list && mysqli_num_rows($q_ujian_list) > 0) : ?>
                                <?php while ($u = mysqli_fetch_assoc($q_ujian_list)) : ?>
                                    <option value="<?= $u['id_ujian'] ?>" <?= ($filter_ujian == $u['id_ujian']) ? 'selected' : '' ?>>
                                        [Kelas <?= htmlspecialchars($u['kelas']) ?>] <?= htmlspecialchars($u['judul_ujian']) ?> - <?= htmlspecialchars($u['mapel']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <!-- IKON PETIR / SUBMIT SEGAR -->
                        <button type="submit" class="btn-apply-anbk">
                            <i class="fi fi-rr-check mr-1"></i> Apply
                        </button>
                    </div>
                </div>

                <!-- SISI KANAN: STATUS TES DROPDOWN -->
                <div style="min-width: 240px;">
                    <label class="small text-muted font-weight-500 d-block mb-1">Status Test Peserta</label>
                    <select name="status_tes" class="form-control-luxury w-100" onchange="document.getElementById('formFilterPeserta').submit();">
                        <option value="all" <?= ($filter_status_tes === 'all') ? 'selected' : '' ?>>All (Semua Status)</option>
                        <option value="sedang" <?= ($filter_status_tes === 'sedang') ? 'selected' : '' ?>>Sedang Mengerjakan</option>
                        <option value="selesai" <?= ($filter_status_tes === 'selesai') ? 'selected' : '' ?>>Test Selesai</option>
                        <option value="login" <?= ($filter_status_tes === 'login' || $filter_status_tes === 'belum') ? 'selected' : '' ?>>Login / Belum Tes</option>
                    </select>
                </div>

            </div>
        </form>

        <!-- KONTROL PENCARIAN REAL-TIME & TABEL STATUS PESERTA -->
        <?php if ($filter_ujian > 0 && $ujian_detail) : ?>
            <div class="mb-3">
                <div class="search-box-anbk">
                    <i class="fi fi-rr-search search-icon-inside"></i>
                    <input type="text" id="liveSearchInput" placeholder="Cari NIS / Username atau Nama..." class="search-input-field" onkeyup="filterTableLive()">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-luxury align-middle mb-0" id="statusPesertaTable" style="font-size: 12px;">
                    <thead>
                        <tr class="text-muted" style="font-size: 11px;">
                            <th class="py-2 pl-3 text-center" style="width: 50px;"><i class="fi fi-rr-list mr-1"></i> No</th>
                            <th class="py-2"><i class="fi fi-rr-id-badge mr-1"></i> NIS / Username</th>
                            <th class="py-2"><i class="fi fi-rr-user mr-1"></i> Nama Peserta</th>
                            <th class="py-2 text-center"><i class="fi fi-rr-book-alt mr-1"></i> Sub Test Terakhir</th>
                            <th class="py-2 text-center"><i class="fi fi-rr-info mr-1"></i> Status Test</th>
                            <th class="py-2 text-center" style="width: 80px;"><i class="fi fi-rr-settings mr-1"></i> Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($q_peserta && mysqli_num_rows($q_peserta) > 0) :
                            $no = 1;
                            while ($p = mysqli_fetch_assoc($q_peserta)) :
                                $st_tes = $p['status_tes'] ?? 'Belum Tes';
                                $username_display = htmlspecialchars($p['username_val'] ?? '-');
                                $nama_display     = htmlspecialchars($p['nama_val'] ?? '-');
                        ?>
                                <tr class="row-siswa">
                                    <td class="pl-3 text-center font-weight-500 text-muted"><?= $no++ ?></td>
                                    <td class="font-weight-600 text-dark col-username">
                                        <i class="fi fi-rr-key text-primary mr-1"></i> <?= $username_display ?>
                                    </td>
                                    <td class="font-weight-600 text-dark col-nama"><?= $nama_display ?></td>
                                    <td class="text-center text-muted font-weight-500">
                                        <?= htmlspecialchars($ujian_detail['mapel']) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($st_tes === 'Selesai' || $st_tes === 'Test Selesai') : ?>
                                            <span class="badge-status-jadwal st-selesai"><i class="fi fi-rr-check-circle"></i> Test Selesai</span>
                                        <?php elseif ($st_tes === 'Sedang Mengerjakan') : ?>
                                            <span class="badge-status-jadwal st-berlangsung"><i class="fi fi-rr-time-fast"></i> Sedang Mengerjakan</span>
                                        <?php else : ?>
                                            <span class="badge-status-jadwal st-belunset"><i class="fi fi-rr-cross-circle"></i> Login / Belum Tes</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" onclick="resetPeserta('<?= $username_display ?>')" class="btn-icon-solid btn-solid-reset" title="Reset Pengerjaan Peserta">
                                            <i class="fi fi-rr-refresh"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php
                            endwhile;
                        else :
                            ?>
                            <tr>
                                <td colspan="6" class="border-0">
                                    <div class="empty-state-container">
                                        <i class="fi fi-rr-info text-muted d-block mb-2" style="font-size: 32px; opacity: 0.5;"></i>
                                        <div class="font-weight-bold small">Tidak ada data peserta ditemukan untuk filter ini</div>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="border rounded-12 p-4 text-center my-3 bg-white" style="border-radius: 12px; border: 1px dashed #CBD5E1;">
                <div class="empty-state-container">
                    <i class="fi fi-rr-document text-muted d-block mb-2" style="font-size: 36px; opacity: 0.4;"></i>
                    <div class="font-weight-bold small" style="color: #64748B;">Tidak ada data yang ditampilkan</div>
                    <small class="text-muted d-block mt-1">Pilih <b>Kelompok Tes</b> di atas lalu klik tombol <b>Apply</b></small>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    function filterTableLive() {
        var input = document.getElementById("liveSearchInput");
        var filter = input.value.toLowerCase().trim();
        var rows = document.querySelectorAll("#statusPesertaTable tbody tr.row-siswa");

        rows.forEach(function(row) {
            var namaCell = row.querySelector(".col-nama");
            var nisCell = row.querySelector(".col-username");

            var namaText = namaCell ? namaCell.textContent.toLowerCase() : "";
            var nisText = nisCell ? nisCell.textContent.toLowerCase() : "";

            if (namaText.indexOf(filter) > -1 || nisText.indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    function resetPeserta(username) {
        Swal.fire({
            title: 'Reset Ujian?',
            text: `Yakin ingin mereset pengerjaan ujian untuk peserta (${username})?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Reset!',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup-lux',
                confirmButton: 'swal2-confirm-lux',
                cancelButton: 'swal2-cancel-lux'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `cbt_kelompok_tes.php?id_ujian=<?= $filter_ujian ?>`;
            }
        });
    }
</script>

<?php include '../../includes/footer.php'; ?>