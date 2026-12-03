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

// --- AUTO CHECK STRUCTURAL DB (MENGGUNAKAN TANGGAL_UJIAN, JAM_MULAI, JAM_SELESAI) ---
@mysqli_query($conn, "ALTER TABLE ujian ADD COLUMN IF NOT EXISTS tanggal_ujian DATE NULL AFTER durasi");
@mysqli_query($conn, "ALTER TABLE ujian ADD COLUMN IF NOT EXISTS jam_mulai TIME NULL AFTER tanggal_ujian");
@mysqli_query($conn, "ALTER TABLE ujian ADD COLUMN IF NOT EXISTS jam_selesai TIME NULL AFTER jam_mulai");

// --- PROSES SIMPAN / EDIT / RESET JADWAL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_jadwal') {
        $id_ujian      = (int)($_POST['id_ujian'] ?? 0);
        $tanggal_ujian = !empty($_POST['tanggal_ujian']) ? mysqli_real_escape_string($conn, $_POST['tanggal_ujian']) : NULL;
        $jam_mulai     = !empty($_POST['jam_mulai']) ? mysqli_real_escape_string($conn, $_POST['jam_mulai']) : NULL;
        $jam_selesai   = !empty($_POST['jam_selesai']) ? mysqli_real_escape_string($conn, $_POST['jam_selesai']) : NULL;

        if ($id_ujian > 0) {
            $tgl_val = $tanggal_ujian ? "'$tanggal_ujian'" : "NULL";
            $jm_val  = $jam_mulai ? "'$jam_mulai'" : "NULL";
            $js_val  = $jam_selesai ? "'$jam_selesai'" : "NULL";

            $u_sql = "UPDATE ujian SET tanggal_ujian = $tgl_val, jam_mulai = $jm_val, jam_selesai = $js_val WHERE id_ujian = '$id_ujian'";
            if (mysqli_query($conn, $u_sql)) {
                $_SESSION['sukses'] = "Alokasi tanggal & jam ujian berhasil diperbarui!";
            } else {
                $_SESSION['gagal'] = "Gagal memperbarui jadwal: " . mysqli_error($conn);
            }
        }
        header("Location: cbt_jadwal.php");
        exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'reset_jadwal') {
        $id_ujian = (int)($_POST['id_ujian'] ?? 0);
        if ($id_ujian > 0) {
            mysqli_query($conn, "UPDATE ujian SET tanggal_ujian = NULL, jam_mulai = NULL, jam_selesai = NULL WHERE id_ujian = '$id_ujian'");
            $_SESSION['sukses'] = "Jadwal ujian berhasil dikosongkan!";
        }
        header("Location: cbt_jadwal.php");
        exit;
    }
}

// --- FILTER & DATA ---
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, trim($_GET['kelas'])) : '';
$filter_mapel   = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, trim($_GET['mapel'])) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';

$q_kelas_list = mysqli_query($conn, "SELECT DISTINCT nama_kelas FROM kelas WHERE nama_kelas IS NOT NULL AND nama_kelas != '' ORDER BY nama_kelas ASC");
$q_mapel_list = mysqli_query($conn, "SELECT DISTINCT mapel FROM ujian WHERE mapel IS NOT NULL AND mapel != '' ORDER BY mapel ASC");

$where_conditions = array("1=1");

if (!empty($filter_kelas)) {
    $where_conditions[] = "(u.kelas = '$filter_kelas' OR u.kelas LIKE '%$filter_kelas%')";
}

if (!empty($filter_mapel)) {
    $where_conditions[] = "u.mapel = '$filter_mapel'";
}

if (!empty($search_keyword)) {
    $where_conditions[] = "(u.judul_ujian LIKE '%$search_keyword%' OR u.mapel LIKE '%$search_keyword%')";
}

$where_clause = implode(" AND ", $where_conditions);

$sql_ujian = "SELECT u.*, 
              (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal
              FROM ujian u 
              WHERE $where_clause 
              ORDER BY u.tanggal_ujian DESC, u.jam_mulai DESC, u.id_ujian DESC";
$q_ujian = mysqli_query($conn, $sql_ujian);

$now_ts = time();
$tot_ujian = $q_ujian ? mysqli_num_rows($q_ujian) : 0;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONT POPPINS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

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

    .txt-bold-meta {
        font-weight: 600 !important;
        color: #1E293B !important;
    }

    /* BADGE KELAS WARNA SOLID ELEGANT */
    .badge-kelas-solid {
        background: #2563EB;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 5px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
    }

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

    .st-upcoming {
        background: #F0F9FF;
        color: #0284C7;
        border: 1px solid #BAE6FD;
    }

    .st-selesai {
        background: #F1F5F9;
        color: #64748B;
        border: 1px solid #CBD5E1;
    }

    .st-belunset {
        background: #FEF2F2;
        color: #DC2626;
        border: 1px solid #FECACA;
    }

    /* TOMBOL AKSI BADGE WARNA SOLID */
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

    .btn-solid-edit {
        background: #2563EB;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
    }

    .btn-solid-edit:hover {
        background: #1D4ED8;
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(37, 99, 235, 0.4);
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

    /* TOMBOL CETAK JADWAL */
    .btn-cetak-jadwal {
        background: #10B981;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 7px 14px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        transition: all 0.2s ease;
        box-shadow: 0 3px 8px rgba(16, 185, 129, 0.3);
        text-decoration: none !important;
    }

    .btn-cetak-jadwal:hover {
        background: #059669;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(16, 185, 129, 0.4);
        color: #FFFFFF !important;
    }

    /* MODAL SLIM STYLING */
    .modal-dialog-slim {
        max-width: 440px !important;
    }

    .modal-content-slim {
        border-radius: 16px !important;
        border: 1px solid #E2E8F0;
        overflow: hidden;
    }

    .modal-header-slim {
        background: #FFFFFF;
        border-bottom: 1px solid #F1F5F9;
        padding: 16px 20px;
    }

    .modal-header-slim .modal-title {
        font-size: 14px;
        font-weight: 600;
        color: #1E293B;
    }

    .modal-body-slim {
        padding: 20px;
    }

    .modal-body-slim label {
        font-size: 11.5px;
        font-weight: 500;
        color: #475569;
        margin-bottom: 5px;
    }

    .modal-footer-slim {
        background: #F8FAFC;
        border-top: 1px solid #F1F5F9;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .btn-modal-cancel {
        background: #FFFFFF;
        color: #64748B;
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 500;
        padding: 7px 16px;
        transition: all 0.2s ease;
    }

    .btn-modal-cancel:hover {
        background: #F1F5F9;
        color: #334155;
    }

    .btn-modal-save {
        background: #2563EB;
        color: #FFFFFF;
        border: none;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 500;
        padding: 7px 18px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.2);
    }

    .btn-modal-save:hover {
        background: #1D4ED8;
        transform: translateY(-1px);
    }

    /* --- SWEETALERT LUX STYLING --- */
    .swal2-popup-lux {
        width: 440px !important;
        max-width: 90vw !important;
        border-radius: 18px !important;
        padding: 28px 24px 22px 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08) !important;
    }

    .swal2-popup-lux .swal2-icon {
        box-sizing: content-box !important;
        border-width: 4px !important;
    }

    .swal2-popup-lux .swal2-icon.swal2-success {
        border-color: #10B981 !important;
        color: #10B981 !important;
    }

    .swal2-popup-lux .swal2-icon.swal2-success .swal2-success-ring {
        border-color: rgba(16, 185, 129, 0.3) !important;
        box-sizing: content-box !important;
    }

    .swal2-popup-lux .swal2-icon.swal2-success [class^='swal2-success-line'] {
        background-color: #10B981 !important;
        box-sizing: content-box !important;
        height: 5px !important;
        border-radius: 3px !important;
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
        background: #2563EB !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 32px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }

    .swal2-confirm-lux:focus,
    .swal2-styled.swal2-confirm:focus {
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.35) !important;
    }

    .swal2-confirm-lux:hover,
    .swal2-styled.swal2-confirm:hover {
        background: #1D4ED8 !important;
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR DENGAN TOMBOL CETAK & BREADCRUMB ABU-ABU NETRAL -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-calendar-clock mr-2 text-primary"></i> Kelola Jadwal Tes Ujian (ANBK / CBT)</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_jadwal.php"><i class="fi fi-rr-time-check mr-1"></i> Jadwal Tes</a>
            </div>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <!-- TOMBOL CETAK JADWAL UJIAN -->
            <a href="cbt_cetak_jadwal.php?kelas=<?= urlencode($filter_kelas) ?>&mapel=<?= urlencode($filter_mapel) ?>&q=<?= urlencode($search_keyword) ?>" target="_blank" class="btn-cetak-jadwal">
                <i class="fi fi-rr-print"></i> Cetak Jadwal
            </a>

            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-document-signed mr-1"></i> Total: <?= number_format($tot_ujian) ?> Ujian
            </span>
        </div>
    </div>

    <!-- MAIN PANEL JADWAL -->
    <div class="card-luxury">
        <form action="cbt_jadwal.php" method="GET" class="row align-items-center mb-3">
            <div class="col-md-3 mb-2 mb-md-0">
                <select name="kelas" class="form-control-luxury w-100" onchange="this.form.submit()">
                    <option value="">-- Semua Kelas / Rombel --</option>
                    <?php if ($q_kelas_list && mysqli_num_rows($q_kelas_list) > 0) : ?>
                        <?php while ($k = mysqli_fetch_assoc($q_kelas_list)) :
                            $val_kls = htmlspecialchars($k['nama_kelas']);
                        ?>
                            <option value="<?= $val_kls ?>" <?= ($filter_kelas === $val_kls) ? 'selected' : '' ?>>
                                Kelas <?= $val_kls ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="col-md-3 mb-2 mb-md-0">
                <select name="mapel" class="form-control-luxury w-100" onchange="this.form.submit()">
                    <option value="">-- Semua Mata Pelajaran --</option>
                    <?php if ($q_mapel_list && mysqli_num_rows($q_mapel_list) > 0) : ?>
                        <?php while ($mp = mysqli_fetch_assoc($q_mapel_list)) :
                            $val_mp = htmlspecialchars($mp['mapel']);
                        ?>
                            <option value="<?= $val_mp ?>" <?= ($filter_mapel === $val_mp) ? 'selected' : '' ?>>
                                <?= $val_mp ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="col-md-4 mb-2 mb-md-0">
                <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" placeholder="Cari nama ujian atau mapel..." class="form-control-luxury w-100">
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-block font-weight-500" style="height: 38px; font-size: 12px; border-radius: 10px; background: #2563EB; border: none;">
                    <i class="fi fi-rr-search mr-1"></i> Cari
                </button>
            </div>
        </form>

        <!-- TABEL JADWAL TES ANBK/CBT -->
        <div class="table-responsive">
            <table class="table table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="text-muted" style="font-size: 11px;">
                        <th class="py-2 pl-3" style="width: 50px;">No</th>
                        <th class="py-2"><i class="fi fi-rr-document mr-1"></i> Nama Ujian & Mapel</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-users-alt mr-1"></i> Kelas</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-clock mr-1"></i> Durasi & Soal</th>
                        <th class="py-2"><i class="fi fi-rr-calendar mr-1"></i> Waktu Pelaksanaan</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-info mr-1"></i> Status</th>
                        <th class="py-2 text-center" style="width: 90px;"><i class="fi fi-rr-settings mr-1"></i> Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($q_ujian && mysqli_num_rows($q_ujian) > 0) :
                        $no = 1;
                        while ($u = mysqli_fetch_assoc($q_ujian)) :
                            $tgl_uj_raw = $u['tanggal_ujian'] ?? '';
                            $jam_m_raw  = $u['jam_mulai'] ?? '';
                            $jam_s_raw  = $u['jam_selesai'] ?? '';

                            $ts_mulai   = (!empty($tgl_uj_raw) && !empty($jam_m_raw)) ? strtotime("$tgl_uj_raw $jam_m_raw") : 0;
                            $ts_selesai = (!empty($tgl_uj_raw) && !empty($jam_s_raw)) ? strtotime("$tgl_uj_raw $jam_s_raw") : 0;

                            if ($ts_mulai == 0) {
                                $st_badge = '<span class="badge-status-jadwal st-belunset"><i class="fi fi-rr-cross-circle"></i> Belum Set</span>';
                            } elseif ($now_ts >= $ts_mulai && ($ts_selesai == 0 || $now_ts <= $ts_selesai)) {
                                $st_badge = '<span class="badge-status-jadwal st-berlangsung"><i class="fi fi-rr-play"></i> Berlangsung</span>';
                            } elseif ($now_ts < $ts_mulai) {
                                $st_badge = '<span class="badge-status-jadwal st-upcoming"><i class="fi fi-rr-clock"></i> Belum Dimulai</span>';
                            } else {
                                $st_badge = '<span class="badge-status-jadwal st-selesai"><i class="fi fi-rr-lock"></i> Selesai</span>';
                            }
                    ?>
                            <tr>
                                <td class="pl-3 font-weight-500 text-muted"><?= $no++ ?></td>
                                <td>
                                    <!-- NAMA UJIAN BOLD & SUB-TEKS SEJAJAR RAPI DENGAN FLEXBOX -->
                                    <div class="d-flex align-items-start" style="gap: 10px;">
                                        <div class="d-flex flex-column">
                                            <span class="txt-bold-title" style="line-height: 1.3;"><?= htmlspecialchars($u['judul_ujian']) ?></span>
                                            <small class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                                <i class="fi fi-rr-book-alt mr-1 text-primary"></i><?= htmlspecialchars($u['mapel'] ?? 'Umum') ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <!-- BADGE KELAS WARNA SOLID -->
                                    <span class="badge-kelas-solid">
                                        <i class="fi fi-rr-school"></i> <?= htmlspecialchars($u['kelas'] ?? 'Semua') ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <!-- DURASI FLEXBOX DENGAN IKON -->
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="txt-bold-meta d-inline-flex align-items-center" style="gap: 5px;">
                                            <i class="fi fi-rr-time-fast text-primary"></i> <?= (int)($u['durasi'] ?? 0) ?> Mnt
                                        </span>
                                        <small class="text-muted d-inline-flex align-items-center" style="gap: 4px; margin-top: 2px;">
                                            <i class="fi fi-rr-list-check"></i> <?= (int)($u['total_soal'] ?? 0) ?> Soal
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($ts_mulai > 0) : ?>
                                        <!-- TANGGAL BOLD -->
                                        <div class="txt-bold-meta" style="font-size: 11.5px;">
                                            <i class="fi fi-rr-calendar text-primary mr-1"></i> <?= date('d M Y', strtotime($tgl_uj_raw)) ?>
                                        </div>
                                        <div class="text-muted small" style="font-size: 11px;">
                                            <i class="fi fi-rr-clock text-primary mr-1"></i> <?= date('H:i', strtotime($jam_m_raw)) ?> - <?= !empty($jam_s_raw) ? date('H:i', strtotime($jam_s_raw)) : 'Selesai' ?> WIB
                                        </div>
                                    <?php else : ?>
                                        <span class="text-muted small font-italic"><i class="fi fi-rr-exclamation mr-1"></i> Belum di-set</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= $st_badge ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center" style="gap: 6px;">
                                        <!-- TOMBOL AKSI SOLID -->
                                        <button type="button" class="btn-icon-solid btn-solid-edit" title="Atur Tanggal & Jam" onclick="openModalJadwal(<?= htmlspecialchars(json_encode($u)) ?>)">
                                            <i class="fi fi-rr-edit"></i>
                                        </button>
                                        <?php if ($ts_mulai > 0): ?>
                                            <button type="button" class="btn-icon-solid btn-solid-reset" title="Kosongkan Jadwal" onclick="resetJadwalWaktu(<?= $u['id_ujian'] ?>)">
                                                <i class="fi fi-rr-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                    <?php
                        endwhile;
                    else :
                        echo "<tr><td colspan='7' class='text-center py-4 text-muted'><i class='fi fi-rr-info mr-1'></i> Tidak ada data jadwal ujian ditemukan</td></tr>";
                    endif;
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- MODAL SET JADWAL UJIAN -->
<div class="modal fade" id="modalJadwal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-slim" role="document">
        <div class="modal-content modal-content-slim shadow-sm">
            <div class="modal-header modal-header-slim d-flex align-items-center justify-content-between">
                <h6 class="modal-title m-0"><i class="fi fi-rr-calendar mr-2 text-primary"></i> Atur Waktu Ujian</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 18px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="cbt_jadwal.php" method="POST">
                <input type="hidden" name="action" value="save_jadwal">
                <input type="hidden" name="id_ujian" id="modal_id_ujian" value="">

                <div class="modal-body modal-body-slim">
                    <div class="form-group mb-3">
                        <label><i class="fi fi-rr-document mr-1"></i> Judul Ujian</label>
                        <input type="text" id="modal_judul_ujian" class="form-control-luxury w-100 bg-light font-weight-bold" style="color: #475569;" readonly>
                    </div>

                    <div class="form-group mb-3">
                        <label><i class="fi fi-rr-calendar mr-1"></i> Tanggal Pelaksanaan</label>
                        <input type="date" name="tanggal_ujian" id="modal_tanggal_ujian" class="form-control-luxury w-100" required>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-play mr-1"></i> Jam Mulai</label>
                                <input type="time" name="jam_mulai" id="modal_jam_mulai" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-stop mr-1"></i> Jam Selesai</label>
                                <input type="time" name="jam_selesai" id="modal_jam_selesai" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2" style="font-size: 10.5px;"><i class="fi fi-rr-info mr-1"></i> Siswa hanya dapat mengakses ujian pada kurun waktu di atas.</small>
                </div>

                <div class="modal-footer modal-footer-slim">
                    <button type="button" class="btn-modal-cancel" data-dismiss="modal"><i class="fi fi-rr-cross mr-1"></i> Batal</button>
                    <button type="submit" class="btn-modal-save">
                        <i class="fi fi-rr-disk mr-1"></i> Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- FORM TERSEMBUNYI UNTUK RESET WAKTU -->
<form id="formResetJadwal" action="cbt_jadwal.php" method="POST" class="d-none">
    <input type="hidden" name="action" value="reset_jadwal">
    <input type="hidden" name="id_ujian" id="reset_id_ujian" value="">
</form>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        <?php if (isset($_SESSION['sukses'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: '<?= $_SESSION['sukses'] ?>',
                confirmButtonText: 'OK',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-lux'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['sukses']);
        endif; ?>

        <?php if (isset($_SESSION['gagal'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '<?= $_SESSION['gagal'] ?>',
                confirmButtonText: 'OK',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-lux'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['gagal']);
        endif; ?>
    });

    function openModalJadwal(data) {
        document.getElementById('modal_id_ujian').value = data.id_ujian;
        document.getElementById('modal_judul_ujian').value = data.judul_ujian;

        document.getElementById('modal_tanggal_ujian').value = data.tanggal_ujian ? data.tanggal_ujian : '';
        document.getElementById('modal_jam_mulai').value = data.jam_mulai ? data.jam_mulai : '';
        document.getElementById('modal_jam_selesai').value = data.jam_selesai ? data.jam_selesai : '';

        $('#modalJadwal').modal('show');
    }

    function resetJadwalWaktu(idUjian) {
        if (idUjian) {
            Swal.fire({
                title: 'Kosongkan Jadwal?',
                text: "Waktu pelaksanaan ujian akan dihapus.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Kosongkan!',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal2-popup-lux'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('reset_id_ujian').value = idUjian;
                    document.getElementById('formResetJadwal').submit();
                }
            });
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>