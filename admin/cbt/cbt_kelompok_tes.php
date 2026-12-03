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

// --- AUTO CHECK DB ---
@mysqli_query($conn, "ALTER TABLE siswa ADD COLUMN IF NOT EXISTS sesi INT DEFAULT 1");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS akses_ujian_siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_ujian INT NOT NULL,
    nis VARCHAR(50) NOT NULL,
    is_active TINYINT(1) DEFAULT 0,
    UNIQUE KEY (id_ujian, nis)
)");

// --- FILTER PARAMS ---
$filter_status  = $_GET['status_akses'] ?? ''; // '1' = Aktif, '0' = Non-Aktif
$filter_ujian   = (int)($_GET['id_ujian'] ?? 0);
$filter_ruangan = isset($_GET['ruangan']) ? mysqli_real_escape_string($conn, trim($_GET['ruangan'])) : '';
$filter_sesi    = (int)($_GET['sesi'] ?? 0);
$search_q       = mysqli_real_escape_string($conn, $_GET['q'] ?? '');

$pesan_sukses_direct = '';
$pesan_gagal_direct  = '';

// --- BULK ACTION (ASSIGN / UNASSIGN / RESET) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_bulk_action'])) {
    $id_ujian_target = (int)$_POST['id_ujian_target'];
    $action_type     = $_POST['action_type'] ?? '';
    $selected_nis    = $_POST['nis_check'] ?? [];

    if ($id_ujian_target > 0 && !empty($selected_nis) && !empty($action_type)) {
        // Cek kolom yang tersedia di tabel akses_ujian_siswa (nis / nisn)
        $cols_akses = [];
        $q_cols = mysqli_query($conn, "SHOW COLUMNS FROM akses_ujian_siswa");
        if ($q_cols) {
            while ($c = mysqli_fetch_assoc($q_cols)) {
                $cols_akses[] = $c['Field'];
            }
        }
        $has_nis  = in_array('nis', $cols_akses);
        $has_nisn = in_array('nisn', $cols_akses);

        $count = count($selected_nis);

        foreach ($selected_nis as $nis) {
            $nis_esc = mysqli_real_escape_string($conn, trim($nis));
            if ($nis_esc === '') continue;

            // Ambil juga nisn siswa jika ada di tabel siswa
            $nisn_db = $nis_esc;
            $q_sw = mysqli_query($conn, "SELECT nis, nisn FROM siswa WHERE nis = '$nis_esc' OR nisn = '$nis_esc' LIMIT 1");
            if ($q_sw && mysqli_num_rows($q_sw) > 0) {
                $d_sw = mysqli_fetch_assoc($q_sw);
                if (!empty($d_sw['nisn'])) $nisn_db = mysqli_real_escape_string($conn, trim($d_sw['nisn']));
            }

            // Kondisi pencocokan di tabel akses_ujian_siswa
            $cond_match = [];
            if ($has_nis)  $cond_match[] = "nis IN ('$nis_esc', '$nisn_db')";
            if ($has_nisn) $cond_match[] = "nisn IN ('$nis_esc', '$nisn_db')";
            $where_match = implode(' OR ', $cond_match);

            if ($action_type === 'assign' || $action_type === 'unassign') {
                $val_aktif = ($action_type === 'assign') ? 1 : 0;

                // Bersihkan data duplikat/lama siswa ini di ujian tersebut dulu
                if (!empty($where_match)) {
                    mysqli_query($conn, "DELETE FROM akses_ujian_siswa WHERE id_ujian = '$id_ujian_target' AND ($where_match)");
                }

                // Insert status terbaru
                if ($has_nis && $has_nisn) {
                    mysqli_query($conn, "INSERT INTO akses_ujian_siswa (id_ujian, nis, nisn, is_active) VALUES ('$id_ujian_target', '$nis_esc', '$nisn_db', '$val_aktif')");
                } elseif ($has_nis) {
                    mysqli_query($conn, "INSERT INTO akses_ujian_siswa (id_ujian, nis, is_active) VALUES ('$id_ujian_target', '$nis_esc', '$val_aktif')");
                } elseif ($has_nisn) {
                    mysqli_query($conn, "INSERT INTO akses_ujian_siswa (id_ujian, nisn, is_active) VALUES ('$id_ujian_target', '$nisn_db', '$val_aktif')");
                }
            } elseif ($action_type === 'reset') {
                mysqli_query($conn, "DELETE FROM nilai_ujian WHERE (nisn IN ('$nis_esc', '$nisn_db') OR nis IN ('$nis_esc', '$nisn_db')) AND id_ujian = '$id_ujian_target'");
                mysqli_query($conn, "DELETE FROM jawaban_siswa WHERE (nisn IN ('$nis_esc', '$nisn_db') OR nis IN ('$nis_esc', '$nisn_db')) AND id_ujian = '$id_ujian_target'");
            }
        }

        $pesan_action = ($action_type === 'assign') ? "di-<b>ASSIGN</b> (Diaktifkan)" : (($action_type === 'unassign') ? "di-<b>UNASSIGN</b> (Dinonaktifkan)" : "di-<b>RESET</b> pengerjaannya");
        $pesan_sukses_direct = "Berhasil memproses $pesan_action untuk <b>$count</b> siswa terpilih!";
    } else {
        $pesan_gagal_direct = "Pilih minimal 1 siswa dan pastikan Kode Tes sudah dipilih!";
    }
}

// Fetch Master List Ujian & Ruangan
$q_ujian_list   = mysqli_query($conn, "SELECT id_ujian, judul_ujian, kelas, mapel FROM ujian ORDER BY id_ujian DESC");
$q_ruangan_list = mysqli_query($conn, "SELECT id, kode_ruang, nama_ruang FROM cbt_ruangan ORDER BY kode_ruang ASC");

// Fetch Detail Ujian Terpilih
$ujian_detail = null;
if ($filter_ujian > 0) {
    $ujian_detail = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$filter_ujian'"));
}

// Query Filter Siswa
$q_siswa = null;
$tot_siswa_filter = 0;

if ($filter_ujian > 0 && $ujian_detail) {
    $kelas_raw     = trim($ujian_detail['kelas'] ?? '');
    $kelas_clean   = trim(preg_replace('/^kelas\s+/i', '', $kelas_raw));
    $kelas_esc     = mysqli_real_escape_string($conn, $kelas_clean);
    $kelas_raw_esc = mysqli_real_escape_string($conn, $kelas_raw);

    // Deteksi kolom akses_ujian_siswa untuk sub-query
    $cols_akses_q = [];
    $q_cols_q = mysqli_query($conn, "SHOW COLUMNS FROM akses_ujian_siswa");
    if ($q_cols_q) {
        while ($cq = mysqli_fetch_assoc($q_cols_q)) $cols_akses_q[] = $cq['Field'];
    }
    $match_sub = [];
    if (in_array('nis', $cols_akses_q))  $match_sub[] = "(nis != '' AND (nis = s.nis OR nis = s.nisn))";
    if (in_array('nisn', $cols_akses_q)) $match_sub[] = "(nisn != '' AND (nisn = s.nis OR nisn = s.nisn))";
    $where_sub_akses = !empty($match_sub) ? implode(' OR ', $match_sub) : "nis = s.nis";

    $where_cond = [];
    $where_cond[] = "(TRIM(k.nama_kelas) = '$kelas_esc' OR TRIM(k.nama_kelas) = '$kelas_raw_esc' OR TRIM(s.id_kelas) = '$kelas_esc' OR TRIM(s.id_kelas) = '$kelas_raw_esc' OR k.nama_kelas LIKE '%$kelas_esc%' OR s.id_kelas LIKE '%$kelas_esc%')";

    // Sembunyikan siswa yang sudah menyelesaikan ujian ini di tabel nilai_ujian
    $where_cond[] = "NOT EXISTS (
        SELECT 1 FROM nilai_ujian nu 
        WHERE nu.id_ujian = '$filter_ujian' 
        AND (
            (s.nis != '' AND nu.nisn = s.nis) OR 
            (s.nisn != '' AND nu.nisn = s.nisn) OR 
            nu.nisn = CAST(s.id AS CHAR)
        )
        AND (
            LOWER(COALESCE(nu.status, '')) = 'selesai' 
            OR nu.status = '1' 
            OR (nu.waktu_selesai IS NOT NULL AND nu.waktu_selesai != '' AND nu.waktu_selesai != '0000-00-00 00:00:00')
        )
    )";

    // Filter Ruangan dari cbt_peserta_ruang
    if (!empty($filter_ruangan)) {
        if ($filter_ruangan === 'belum') {
            $where_cond[] = "pr.id_ruangan IS NULL";
        } else {
            $id_r_filter = (int)$filter_ruangan;
            $where_cond[] = "pr.id_ruangan = '$id_r_filter'";
        }
    }

    // Filter Sesi (cek sesi hasil plotting dulu, fallback ke kolom s.sesi)
    if ($filter_sesi > 0) {
        $where_cond[] = "(
            (pr.sesi IS NOT NULL AND pr.sesi != '' AND (pr.sesi = '$filter_sesi' OR pr.sesi = 'Sesi $filter_sesi' OR pr.sesi LIKE '%$filter_sesi%'))
            OR
            ((pr.sesi IS NULL OR pr.sesi = '') AND s.sesi = '$filter_sesi')
        )";
    }

    if ($filter_status !== '') {
        $st_val = (int)$filter_status;
        $where_cond[] = "COALESCE((SELECT is_active FROM akses_ujian_siswa WHERE ($where_sub_akses) AND id_ujian = '$filter_ujian' ORDER BY id DESC LIMIT 1), 0) = '$st_val'";
    }

    if (!empty($search_q)) {
        $where_cond[] = "(s.nama LIKE '%$search_q%' OR s.nis LIKE '%$search_q%' OR r.nama_ruang LIKE '%$search_q%')";
    }

    $where_sql = implode(' AND ', $where_cond);

    $q_siswa = mysqli_query($conn, "SELECT 
                                        s.id AS id_siswa,
                                        s.nis, 
                                        s.nama, 
                                        s.sesi AS sesi_siswa,
                                        pr.sesi AS sesi_plot,
                                        r.kode_ruang,
                                        r.nama_ruang,
                                        COALESCE(k.nama_kelas, s.id_kelas) AS nama_kelas, 
                                        COALESCE((SELECT is_active FROM akses_ujian_siswa WHERE ($where_sub_akses) AND id_ujian = '$filter_ujian' ORDER BY id DESC LIMIT 1), 0) AS status_akses 
                                    FROM siswa s 
                                    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                    LEFT JOIN cbt_peserta_ruang pr ON pr.id_siswa = s.id
                                    LEFT JOIN cbt_ruangan r ON r.id = pr.id_ruangan
                                    WHERE $where_sql
                                    ORDER BY r.kode_ruang ASC, s.nama ASC");

    $tot_siswa_filter = $q_siswa ? mysqli_num_rows($q_siswa) : 0;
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

    .search-box-anbk {
        position: relative;
        width: 100%;
        max-width: 380px;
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

    .btn-group-action {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .btn-assign {
        background-color: #2563EB;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 8px;
        font-size: 11.5px;
        border: none;
        height: 38px;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-assign:hover {
        background-color: #1D4ED8;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(37, 99, 235, 0.4);
    }

    .btn-unassign {
        background-color: #E0F2FE;
        color: #0284C7 !important;
        font-weight: 600;
        border-radius: 8px;
        font-size: 11.5px;
        border: 1px solid #BAE6FD;
        height: 38px;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-unassign:hover {
        background-color: #BAE6FD;
        color: #0369A1 !important;
    }

    .btn-reset-anbk {
        background-color: #EF4444;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 8px;
        font-size: 11.5px;
        border: none;
        height: 38px;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-reset-anbk:hover {
        background-color: #DC2626;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(239, 68, 68, 0.4);
    }

    .badge-ruang-solid {
        background: #7C3AED;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 5px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(124, 58, 237, 0.25);
        white-space: nowrap;
    }

    .badge-status-jadwal {
        font-size: 10.5px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap !important;
    }

    .st-berlangsung {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
    }

    .st-belunset {
        background: #FEF2F2;
        color: #DC2626;
        border: 1px solid #FECACA;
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

    .txt-bold-title {
        font-weight: 600 !important;
        color: #0F172A !important;
        font-size: 13px !important;
    }

    .custom-chk {
        width: 17px;
        height: 17px;
        cursor: pointer;
        accent-color: #2563EB;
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
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-users-alt mr-2 text-primary"></i> Kelompok Tes & Akses Ujian (CBT)</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_kelompok_tes.php"><i class="fi fi-rr-list mr-1"></i> Kelompok Tes</a>
            </div>
        </div>
        <div>
            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-user-check mr-1"></i> Belum Selesai: <?= number_format($tot_siswa_filter) ?>
            </span>
        </div>
    </div>

    <div class="card-luxury">
        <h6 class="font-weight-bold mb-3 d-flex align-items-center" style="color: #1E293B; font-size: 13px;">
            <i class="fi fi-rr-filter text-primary mr-2"></i> Filter Kelompok, Ruangan & Kode Tes
        </h6>

        <!-- FORM FILTER GET -->
        <form action="cbt_kelompok_tes.php" method="GET">
            <div class="row align-items-end mb-4">
                <div class="col-md-3 mb-2 mb-md-0">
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
                    <label class="small text-muted font-weight-500 d-block mb-1">Ruangan Ujian</label>
                    <select name="ruangan" class="form-control-luxury w-100">
                        <option value="">-- Semua Ruangan --</option>
                        <option value="belum" <?= ($filter_ruangan === 'belum') ? 'selected' : '' ?>>Belum Dapat Ruangan</option>
                        <?php if ($q_ruangan_list && mysqli_num_rows($q_ruangan_list) > 0) : ?>
                            <?php while ($rg = mysqli_fetch_assoc($q_ruangan_list)) : ?>
                                <option value="<?= (int)$rg['id'] ?>" <?= ($filter_ruangan == $rg['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($rg['kode_ruang'] . ' - ' . $rg['nama_ruang']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-md-2 mb-2 mb-md-0">
                    <label class="small text-muted font-weight-500 d-block mb-1">Kelompok (Sesi)</label>
                    <select name="sesi" class="form-control-luxury w-100">
                        <option value="0">-- Semua Sesi --</option>
                        <option value="1" <?= ($filter_sesi == 1) ? 'selected' : '' ?>>Sesi 1</option>
                        <option value="2" <?= ($filter_sesi == 2) ? 'selected' : '' ?>>Sesi 2</option>
                        <option value="3" <?= ($filter_sesi == 3) ? 'selected' : '' ?>>Sesi 3</option>
                    </select>
                </div>

                <div class="col-md-2 mb-2 mb-md-0">
                    <label class="small text-muted font-weight-500 d-block mb-1">Status Akses</label>
                    <select name="status_akses" class="form-control-luxury w-100">
                        <option value="">-- Semua --</option>
                        <option value="1" <?= ($filter_status === '1') ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= ($filter_status === '0') ? 'selected' : '' ?>>Non-Aktif</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn-apply-anbk btn-block">
                        <i class="fi fi-rr-check mr-1"></i> Apply
                    </button>
                </div>
            </div>
        </form>

        <?php if ($filter_ujian > 0 && $ujian_detail) : ?>
            <!-- FORM ACTION BULK (POST) -->
            <form action="cbt_kelompok_tes.php?id_ujian=<?= $filter_ujian ?>&ruangan=<?= urlencode($filter_ruangan) ?>&status_akses=<?= $filter_status ?>&sesi=<?= $filter_sesi ?>" method="POST" id="formBulkMain">
                <input type="hidden" name="id_ujian_target" value="<?= $filter_ujian ?>">
                <input type="hidden" name="action_type" id="action_type_val" value="assign">
                <input type="hidden" name="btn_bulk_action" value="1">

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 16px;">
                    <!-- SEARCH INPUT REAL-TIME -->
                    <div class="search-box-anbk">
                        <i class="fi fi-rr-search search-icon-inside"></i>
                        <input type="text" id="liveSearchInput" placeholder="Cari NIS, Nama Peserta, atau Ruangan..." class="search-input-field" onkeyup="filterTableLive()">
                    </div>

                    <div class="btn-group-action">
                        <button type="button" onclick="submitBulk('unassign')" class="btn-unassign">
                            <i class="fi fi-rr-cross-small"></i> Unassign
                        </button>
                        <button type="button" onclick="submitBulk('assign')" class="btn-assign">
                            <i class="fi fi-rr-check-circle"></i> Assign
                        </button>
                        <button type="button" onclick="submitBulk('reset')" class="btn-reset-anbk">
                            <i class="fi fi-rr-refresh"></i> Reset Pengerjaan
                        </button>
                    </div>
                </div>

                <!-- TABEL HASIL -->
                <div class="table-responsive">
                    <table class="table table-luxury align-middle mb-0" id="pesertaTable" style="font-size: 12px;">
                        <thead>
                            <tr class="text-muted" style="font-size: 11px;">
                                <th class="py-2 pl-3" style="width: 150px;">
                                    <div class="d-flex align-items-center" style="white-space: nowrap;">
                                        <input type="checkbox" id="checkAll" onclick="toggleSelectAll(this)" class="custom-chk mr-2">
                                        <span><i class="fi fi-rr-info mr-1"></i> Status</span>
                                    </div>
                                </th>
                                <th class="py-2"><i class="fi fi-rr-user mr-1"></i> Nama Peserta & NIS</th>
                                <th class="py-2"><i class="fi fi-rr-document mr-1"></i> Kode Tes</th>
                                <th class="py-2 text-center"><i class="fi fi-rr-building mr-1"></i> Ruangan Ujian</th>
                                <th class="py-2 text-center" style="width: 120px;"><i class="fi fi-rr-time-fast mr-1"></i> Kelompok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($q_siswa && mysqli_num_rows($q_siswa) > 0) :
                                while ($s = mysqli_fetch_assoc($q_siswa)) :
                                    $is_act  = ((int)$s['status_akses'] === 1);
                                    $nis_val = htmlspecialchars($s['nis']);
                                    $sudah_plot = !empty($s['nama_ruang']);

                                    // Prioritaskan sesi dari cbt_peserta_ruang, fallback ke siswa.sesi
                                    $sesi_raw = !empty($s['sesi_plot']) ? $s['sesi_plot'] : ('Sesi ' . (int)($s['sesi_siswa'] ?? 1));
                                    $sesi_disp = is_numeric($sesi_raw) ? 'SESI ' . (int)$sesi_raw : strtoupper($sesi_raw);
                            ?>
                                    <tr class="row-siswa">
                                        <td class="pl-3">
                                            <div class="d-flex align-items-center" style="white-space: nowrap;">
                                                <input type="checkbox" name="nis_check[]" value="<?= $nis_val ?>" class="chk-item custom-chk mr-2">
                                                <?php if ($is_act) : ?>
                                                    <span class="badge-status-jadwal st-berlangsung"><i class="fi fi-rr-check-circle"></i> Aktif</span>
                                                <?php else : ?>
                                                    <span class="badge-status-jadwal st-belunset"><i class="fi fi-rr-cross-circle"></i> Non-Aktif</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="col-peserta">
                                            <div class="d-flex flex-column">
                                                <span class="txt-bold-title"><?= htmlspecialchars($s['nama']) ?></span>
                                                <small class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                                    <i class="fi fi-rr-id-badge mr-1 text-primary"></i> NIS: <?= $nis_val ?> &bull; <?= htmlspecialchars($s['nama_kelas']) ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td class="font-weight-600 text-dark">
                                            <?= htmlspecialchars($ujian_detail['judul_ujian']) ?>
                                        </td>
                                        <td class="text-center col-ruangan">
                                            <?php if ($sudah_plot) : ?>
                                                <span class="badge-ruang-solid">
                                                    <i class="fi fi-rr-building"></i> <?= htmlspecialchars($s['nama_ruang']) ?>
                                                </span>
                                            <?php else : ?>
                                                <span class="badge-status-jadwal st-belunset">Belum Di-plot</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-status-jadwal st-berlangsung" style="border-radius: 8px;">
                                                <i class="fi fi-rr-clock"></i> <?= htmlspecialchars($sesi_disp) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php
                                endwhile;
                            else :
                                ?>
                                <tr>
                                    <td colspan="5" class="border-0">
                                        <div class="empty-state-container">
                                            <i class="fi fi-rr-badge-check text-success d-block mb-2" style="font-size: 32px; opacity: 0.7;"></i>
                                            <div class="font-weight-bold small">Semua peserta pada filter ini sudah selesai atau tidak ada data ditemukan</div>
                                        </div>
                                    </td>
                                </tr>
                            <?php
                            endif;
                            ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php else : ?>
            <div class="border rounded-12 p-4 text-center my-3 bg-white" style="border-radius: 12px; border: 1px dashed #CBD5E1;">
                <div class="empty-state-container">
                    <i class="fi fi-rr-document text-muted d-block mb-2" style="font-size: 36px; opacity: 0.4;"></i>
                    <div class="font-weight-bold small" style="color: #64748B;">Tidak ada data yang ditampilkan</div>
                    <small class="text-muted d-block mt-1">Pilih <b>Kode Tes / Ujian</b> di atas dan klik <b>Apply</b> untuk memuat daftar peserta</small>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    // LIVE SEARCH REAL-TIME
    function filterTableLive() {
        var input = document.getElementById("liveSearchInput");
        var filter = input.value.toLowerCase().trim();
        var rows = document.querySelectorAll("#pesertaTable tbody tr.row-siswa");

        rows.forEach(function(row) {
            var pesertaCell = row.querySelector(".col-peserta");
            var ruangCell = row.querySelector(".col-ruangan");

            var pesertaText = pesertaCell ? pesertaCell.textContent.toLowerCase() : "";
            var ruangText = ruangCell ? ruangCell.textContent.toLowerCase() : "";

            if (pesertaText.indexOf(filter) > -1 || ruangText.indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    function toggleSelectAll(master) {
        var checkboxes = document.querySelectorAll('.chk-item');
        for (var i = 0; i < checkboxes.length; i++) {
            var parentRow = checkboxes[i].closest('tr');
            if (parentRow && parentRow.style.display !== "none") {
                checkboxes[i].checked = master.checked;
            }
        }
    }

    function submitBulk(actionType) {
        var checkboxes = document.querySelectorAll('.chk-item:checked');
        if (checkboxes.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Siswa!',
                text: 'Centang minimal 1 siswa terlebih dahulu.',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-blue'
                },
                buttonsStyling: false
            });
            return;
        }

        document.getElementById('action_type_val').value = actionType;

        var confirmText = actionType === 'assign' ? 'mengaktifkan akses (Assign)' : (actionType === 'unassign' ? 'menonaktifkan akses (Unassign)' : 'mereset pengerjaan ujian');
        var isReset = (actionType === 'reset');

        Swal.fire({
            title: 'Konfirmasi Action',
            html: 'Apakah Anda yakin ingin ' + confirmText + ' untuk <b>' + checkboxes.length + '</b> siswa terpilih?',
            icon: isReset ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Terapkan!',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup-lux',
                confirmButton: isReset ? 'swal2-confirm-lux' : 'swal2-confirm-blue',
                cancelButton: 'swal2-cancel-lux'
            },
            buttonsStyling: false
        }).then(function(res) {
            if (res.isConfirmed) {
                document.getElementById('formBulkMain').submit();
            }
        });
    }

    // TRIGGER POPUP SWEETALERT2 SETELAH LOAD / RELOAD
    document.addEventListener("DOMContentLoaded", function() {
        <?php if (!empty($pesan_sukses_direct)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                html: '<?= $pesan_sukses_direct ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-blue'
                },
                buttonsStyling: false
            });
        <?php endif; ?>

        <?php if (!empty($pesan_gagal_direct)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                html: '<?= $pesan_gagal_direct ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-lux'
                },
                buttonsStyling: false
            });
        <?php endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>