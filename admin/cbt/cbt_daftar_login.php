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

// --- STRUCTURAL DB AUTO-CHECK ---
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS session_login_siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nisn VARCHAR(50) NOT NULL,
    id_ujian INT NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    waktu_login DATETIME DEFAULT CURRENT_TIMESTAMP,
    status_session ENUM('aktif', 'logout') DEFAULT 'aktif',
    UNIQUE KEY (nisn, id_ujian)
)");

// --- 1. PROSES FORCE LOGOUT SISWA (Keluarkan Sesi) ---
if (isset($_GET['force_logout'])) {
    $nisn           = mysqli_real_escape_string($conn, $_GET['force_logout']);
    $id_ujian       = (int)($_GET['id_ujian'] ?? 0);
    $filter_ruangan = mysqli_real_escape_string($conn, $_GET['ruangan'] ?? '');

    $del_session = mysqli_query($conn, "DELETE FROM session_login_siswa WHERE (nisn = '$nisn' OR nisn = (SELECT nis FROM siswa WHERE nisn = '$nisn' LIMIT 1) OR nisn = (SELECT nisn FROM siswa WHERE nis = '$nisn' LIMIT 1))");

    if ($del_session) {
        $_SESSION['sukses'] = "Sesi login siswa (NIS/NISN: <b>$nisn</b>) berhasil dikeluarkan secara paksa!";
    } else {
        $_SESSION['gagal'] = "Gagal mengeluarkan sesi login siswa: " . mysqli_error($conn);
    }
    header("Location: cbt_daftar_login.php?id_ujian=$id_ujian&ruangan=" . urlencode($filter_ruangan));
    exit;
}

// --- FILTER & PENCARIAN ---
$filter_ujian   = (int)($_GET['id_ujian'] ?? 0);
$filter_ruangan = isset($_GET['ruangan']) ? mysqli_real_escape_string($conn, trim($_GET['ruangan'])) : '';
$filter_status  = $_GET['status_login'] ?? ''; // 'online', 'selesai', atau 'offline'
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// List Ujian Master
$q_ujian_list = mysqli_query($conn, "SELECT id_ujian, judul_ujian, kelas, mapel FROM ujian ORDER BY id_ujian DESC");

// List Ruangan Ujian dari cbt_ruangan
$q_ruangan_list = mysqli_query($conn, "SELECT id, kode_ruang, nama_ruang FROM cbt_ruangan ORDER BY kode_ruang ASC");

// Fetch Detail Ujian Terpilih
$ujian_detail = null;
if ($filter_ujian > 0) {
    $ujian_detail = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$filter_ujian'"));
}

// QUERY MONITORED SISWA (ONLINE, SELESAI, OFFLINE)
$q_daftar_login = null;
$total_login    = 0;
$total_selesai  = 0;
$total_offline  = 0;
$total_peserta  = 0;

if ($filter_ujian > 0 && $ujian_detail) {
    $kelas_raw     = trim($ujian_detail['kelas'] ?? '');
    $kelas_clean   = trim(preg_replace('/^kelas\s+/i', '', $kelas_raw));
    $kelas_esc     = mysqli_real_escape_string($conn, $kelas_clean);
    $kelas_raw_esc = mysqli_real_escape_string($conn, $kelas_raw);

    // Kondisi status selesai di tabel nilai_ujian
    $cond_selesai = "(LOWER(nu.status) = 'selesai' OR nu.status = '1' OR (nu.waktu_selesai IS NOT NULL AND nu.waktu_selesai != '' AND nu.waktu_selesai != '0000-00-00 00:00:00'))";

    $base_where = [];
    $base_where[] = "(TRIM(k.nama_kelas) = '$kelas_esc' OR TRIM(k.nama_kelas) = '$kelas_raw_esc' OR TRIM(s.id_kelas) = '$kelas_esc' OR TRIM(s.id_kelas) = '$kelas_raw_esc' OR k.nama_kelas LIKE '%$kelas_esc%' OR s.id_kelas LIKE '%$kelas_esc%')";

    if (!empty($filter_ruangan)) {
        if ($filter_ruangan === 'belum') {
            $base_where[] = "pr.id_ruangan IS NULL";
        } else {
            $id_r_filter = (int)$filter_ruangan;
            $base_where[] = "pr.id_ruangan = '$id_r_filter'";
        }
    }

    $where_cond = $base_where;

    if (!empty($search_keyword)) {
        $where_cond[] = "(s.nama LIKE '%$search_keyword%' OR s.nis LIKE '%$search_keyword%' OR s.nisn LIKE '%$search_keyword%' OR r.nama_ruang LIKE '%$search_keyword%')";
    }

    if ($filter_status === 'online') {
        $where_cond[] = "s_log.status_session = 'aktif'";
    } elseif ($filter_status === 'selesai') {
        $where_cond[] = "(s_log.status_session IS NULL OR s_log.status_session != 'aktif') AND $cond_selesai";
    } elseif ($filter_status === 'offline') {
        $where_cond[] = "(s_log.status_session IS NULL OR s_log.status_session != 'aktif') AND NOT $cond_selesai";
    }

    $where_sql      = implode(' AND ', $where_cond);
    $base_where_sql = implode(' AND ', $base_where);

    // Join ke session_login_siswa & nilai_ujian (mencocokkan nis / nisn / id siswa)
    $join_sql = "
        FROM siswa s
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        LEFT JOIN cbt_peserta_ruang pr ON pr.id_siswa = s.id
        LEFT JOIN cbt_ruangan r ON r.id = pr.id_ruangan
        LEFT JOIN session_login_siswa s_log ON (
            (s.nis != '' AND s_log.nisn = s.nis) OR 
            (s.nisn != '' AND s_log.nisn = s.nisn) OR 
            s_log.nisn = CAST(s.id AS CHAR)
        ) AND s_log.id_ujian = '$filter_ujian' AND s_log.status_session = 'aktif'
        LEFT JOIN nilai_ujian nu ON nu.id_nilai = (
            SELECT MAX(nu2.id_nilai) FROM nilai_ujian nu2 
            WHERE nu2.id_ujian = '$filter_ujian' AND (
                (s.nis != '' AND nu2.nisn = s.nis) OR 
                (s.nisn != '' AND nu2.nisn = s.nisn) OR 
                nu2.nisn = CAST(s.id AS CHAR)
            )
        )
    ";

    $q_daftar_login = mysqli_query($conn, "
        SELECT 
            s.id AS id_siswa,
            s.nis,
            s.nisn,
            s.nama AS nama_siswa,
            COALESCE(k.nama_kelas, s.id_kelas) AS nama_kelas,
            r.kode_ruang,
            r.nama_ruang,
            pr.sesi AS sesi_plot,
            s_log.id AS id_session,
            s_log.ip_address,
            s_log.waktu_login,
            s_log.status_session,
            nu.status AS status_ujian,
            nu.waktu_mulai AS ujian_mulai,
            nu.waktu_selesai AS ujian_selesai,
            nu.nilai_akhir,
            CASE 
                WHEN s_log.status_session = 'aktif' THEN 1
                WHEN $cond_selesai THEN 2
                ELSE 3
            END AS urutan_status
        $join_sql
        WHERE $where_sql
        ORDER BY urutan_status ASC, r.kode_ruang ASC, s.nama ASC
    ");

    // Hitung Ringkasan Statistik (Online, Selesai, Belum Login)
    $q_stat = mysqli_query($conn, "
        SELECT 
            COUNT(s.id) AS total,
            SUM(CASE WHEN s_log.status_session = 'aktif' THEN 1 ELSE 0 END) AS online,
            SUM(CASE WHEN (s_log.status_session IS NULL OR s_log.status_session != 'aktif') AND $cond_selesai THEN 1 ELSE 0 END) AS selesai,
            SUM(CASE WHEN (s_log.status_session IS NULL OR s_log.status_session != 'aktif') AND NOT $cond_selesai THEN 1 ELSE 0 END) AS offline
        $join_sql
        WHERE $base_where_sql
    ");
    if ($st = mysqli_fetch_assoc($q_stat)) {
        $total_peserta = (int)$st['total'];
        $total_login   = (int)$st['online'];
        $total_selesai = (int)$st['selesai'];
        $total_offline = (int)$st['offline'];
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
        flex-wrap: wrap;
        gap: 10px;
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

    .btn-refresh-luxury {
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
        cursor: pointer;
    }

    .btn-refresh-luxury:hover {
        background: #059669;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(16, 185, 129, 0.4);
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

    .st-selesai {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }

    .st-belunset {
        background: #FEF2F2;
        color: #DC2626;
        border: 1px solid #FECACA;
    }

    .badge-ip {
        background: #F1F5F9;
        color: #1E293B;
        font-family: 'Courier New', Courier, monospace;
        font-weight: 700;
        font-size: 11px;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px dashed #CBD5E1;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .btn-solid-reset-action {
        background: #EF4444;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 6px 14px;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-solid-reset-action:hover {
        background: #DC2626;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(239, 68, 68, 0.4);
    }

    .btn-solid-disabled {
        background: #F1F5F9;
        color: #94A3B8 !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 500;
        padding: 6px 14px;
        border: 1px solid #E2E8F0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: not-allowed;
    }

    .btn-solid-done {
        background: #EFF6FF;
        color: #2563EB !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 6px 14px;
        border: 1px solid #BFDBFE;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: default;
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
            <h5 class="anbk-title"><i class="fi fi-rr-user-check mr-2 text-primary"></i> Monitoring Status Login Siswa (CBT)</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_daftar_login.php"><i class="fi fi-rr-user-check mr-1"></i> Status Login</a>
            </div>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <span class="badge badge-success px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #10B981;">
                <i class="fi fi-rr-check-circle mr-1"></i> <?= number_format($total_login) ?> Online
            </span>
            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-badge-check mr-1"></i> <?= number_format($total_selesai) ?> Selesai
            </span>
            <span class="badge badge-danger px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #EF4444;">
                <i class="fi fi-rr-cross-circle mr-1"></i> <?= number_format($total_offline) ?> Belum Login
            </span>
            <button onclick="location.reload();" class="btn-refresh-luxury">
                <i class="fi fi-rr-refresh"></i> Refresh Realtime
            </button>
        </div>
    </div>

    <!-- MAIN PANEL DAFTAR LOGIN -->
    <div class="card-luxury">
        <form action="cbt_daftar_login.php" method="GET" class="row align-items-end mb-4">
            <div class="col-md-4 mb-2 mb-md-0">
                <label class="small text-muted font-weight-500 d-block mb-1">Kode Tes / Jadwal Ujian</label>
                <select name="id_ujian" class="form-control-luxury w-100" required onchange="this.form.submit()">
                    <option value="">-- Pilih Jadwal / Mata Pelajaran --</option>
                    <?php if ($q_ujian_list && mysqli_num_rows($q_ujian_list) > 0) : ?>
                        <?php while ($u = mysqli_fetch_assoc($q_ujian_list)) : ?>
                            <option value="<?= $u['id_ujian'] ?>" <?= ($filter_ujian == $u['id_ujian']) ? 'selected' : '' ?>>
                                [Kelas <?= htmlspecialchars($u['kelas']) ?>] <?= htmlspecialchars($u['judul_ujian']) ?> - <?= htmlspecialchars($u['mapel']) ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <!-- FILTER RUANGAN UJIAN -->
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small text-muted font-weight-500 d-block mb-1">Filter Ruangan Ujian</label>
                <select name="ruangan" class="form-control-luxury w-100" onchange="this.form.submit()">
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
                <label class="small text-muted font-weight-500 d-block mb-1">Status Ujian</label>
                <select name="status_login" class="form-control-luxury w-100" onchange="this.form.submit()">
                    <option value="">-- Semua --</option>
                    <option value="online" <?= ($filter_status === 'online') ? 'selected' : '' ?>>Online / Mengerjakan</option>
                    <option value="selesai" <?= ($filter_status === 'selesai') ? 'selected' : '' ?>>Selesai Ujian</option>
                    <option value="offline" <?= ($filter_status === 'offline') ? 'selected' : '' ?>>Belum Login</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="small text-muted font-weight-500 d-block mb-1">Cari Peserta</label>
                <div class="d-flex" style="gap: 8px;">
                    <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" placeholder="NIS / Nama..." class="form-control-luxury w-100">
                    <button type="submit" class="btn btn-primary font-weight-500 px-3" style="height: 38px; font-size: 12px; border-radius: 10px; background: #2563EB; border: none;">
                        <i class="fi fi-rr-search"></i>
                    </button>
                </div>
            </div>
        </form>

        <?php if ($filter_ujian > 0 && $ujian_detail) : ?>
            <!-- TABEL LOGIN AKTIF, SELESAI & BELUM LOGIN -->
            <div class="table-responsive">
                <table class="table table-luxury align-middle mb-0" style="font-size: 12px;">
                    <thead>
                        <tr class="text-muted" style="font-size: 11px;">
                            <th class="py-2 pl-3" style="width: 45px;"><i class="fi fi-rr-list mr-1"></i> No</th>
                            <th class="py-2"><i class="fi fi-rr-user mr-1"></i> Nama Peserta & NIS</th>
                            <th class="py-2 text-center"><i class="fi fi-rr-school mr-1"></i> Kelas Asal</th>
                            <th class="py-2 text-center"><i class="fi fi-rr-building mr-1"></i> Ruangan & Sesi</th>
                            <th class="py-2 text-center"><i class="fi fi-rr-info mr-1"></i> Status Peserta</th>
                            <th class="py-2 text-center"><i class="fi fi-rr-smartphone mr-1"></i> IP Perangkat</th>
                            <th class="py-2 text-center"><i class="fi fi-rr-clock mr-1"></i> Waktu</th>
                            <th class="py-2 text-center" style="width: 125px;"><i class="fi fi-rr-settings mr-1"></i> Aksi Proktor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($q_daftar_login && mysqli_num_rows($q_daftar_login) > 0) :
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($q_daftar_login)) :
                                $nama_s     = htmlspecialchars($row['nama_siswa']);
                                $nis_disp   = !empty($row['nis']) ? htmlspecialchars($row['nis']) : (!empty($row['nisn']) ? htmlspecialchars($row['nisn']) : '-');
                                $nis_force  = !empty($row['nis']) ? htmlspecialchars($row['nis']) : htmlspecialchars($row['nisn'] ?? $row['id_siswa']);

                                $is_online  = ($row['status_session'] === 'aktif');
                                $st_u_raw   = strtolower(trim($row['status_ujian'] ?? ''));
                                $w_selesai  = $row['ujian_selesai'] ?? '';
                                $is_selesai = ($st_u_raw === 'selesai' || $st_u_raw === '1' || (!empty($w_selesai) && $w_selesai !== '0000-00-00 00:00:00'));

                                $ip_s       = !empty($row['ip_address']) ? htmlspecialchars($row['ip_address']) : '-';
                                $sudah_plot = !empty($row['nama_ruang']);

                                if ($is_online) {
                                    $waktu_disp = !empty($row['waktu_login']) ? 'Login: ' . date('H:i', strtotime($row['waktu_login'])) . ' WIB' : '-';
                                } elseif ($is_selesai) {
                                    $waktu_disp = (!empty($w_selesai) && $w_selesai !== '0000-00-00 00:00:00')
                                        ? 'Selesai: ' . date('H:i', strtotime($w_selesai)) . ' WIB'
                                        : 'Sudah Selesai';
                                } else {
                                    $waktu_disp = '-';
                                }
                        ?>
                                <tr>
                                    <td class="pl-3 font-weight-500 text-muted"><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="txt-bold-title"><?= $nama_s ?></span>
                                            <small class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                                <i class="fi fi-rr-id-badge mr-1 text-primary"></i> NIS: <?= $nis_disp ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-kelas-solid">
                                            <i class="fi fi-rr-school"></i> <?= htmlspecialchars($row['nama_kelas']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($sudah_plot) : ?>
                                            <span class="badge-ruang-solid">
                                                <i class="fi fi-rr-building"></i> <?= htmlspecialchars($row['nama_ruang']) ?>
                                            </span>
                                            <small class="d-block text-muted mt-1" style="font-size: 10.5px; font-weight: 600;">
                                                <?= htmlspecialchars($row['sesi_plot'] ?? 'Sesi 1') ?>
                                            </small>
                                        <?php else : ?>
                                            <span class="badge-status-jadwal st-belunset">Belum Di-plot</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($is_online) : ?>
                                            <span class="badge-status-jadwal st-berlangsung"><i class="fi fi-rr-check-circle"></i> Online / Mengerjakan</span>
                                        <?php elseif ($is_selesai) : ?>
                                            <span class="badge-status-jadwal st-selesai"><i class="fi fi-rr-badge-check"></i> Selesai Ujian</span>
                                        <?php else : ?>
                                            <span class="badge-status-jadwal st-belunset"><i class="fi fi-rr-cross-circle"></i> Belum Login</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($is_online && $ip_s !== '-') : ?>
                                            <span class="badge-ip"><i class="fi fi-rr-smartphone text-primary"></i> <?= $ip_s ?></span>
                                        <?php else : ?>
                                            <span class="text-muted font-weight-500">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-muted font-weight-500" style="font-size: 11px;">
                                        <?php if ($is_online) : ?>
                                            <span class="text-success font-weight-600"><i class="fi fi-rr-time-fast mr-1"></i> <?= $waktu_disp ?></span>
                                        <?php elseif ($is_selesai) : ?>
                                            <span class="text-primary font-weight-600"><i class="fi fi-rr-check mr-1"></i> <?= $waktu_disp ?></span>
                                        <?php else : ?>
                                            <span>-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($is_online) : ?>
                                            <button type="button" onclick="confirmForceLogout('<?= $nis_force ?>', '<?= addslashes($nama_s) ?>', <?= $filter_ujian ?>, '<?= htmlspecialchars($filter_ruangan) ?>')" class="btn-solid-reset-action" title="Keluarkan Sesi Login Siswa">
                                                <i class="fi fi-rr-power"></i> Reset Sesi
                                            </button>
                                        <?php elseif ($is_selesai) : ?>
                                            <span class="btn-solid-done">
                                                <i class="fi fi-rr-badge-check"></i> Tuntas
                                            </span>
                                        <?php else : ?>
                                            <button disabled class="btn-solid-disabled">
                                                <i class="fi fi-rr-cross-small"></i> Offline
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php
                            endwhile;
                        else :
                            ?>
                            <tr>
                                <td colspan="8" class="border-0">
                                    <div class="empty-state-container">
                                        <i class="fi fi-rr-info text-muted d-block mb-2" style="font-size: 32px; opacity: 0.5;"></i>
                                        <div class="font-weight-bold small">Tidak ada data peserta ditemukan untuk ujian ini</div>
                                    </div>
                                </td>
                            </tr>
                        <?php
                        endif;
                        ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="border rounded-12 p-4 text-center my-3 bg-white" style="border-radius: 12px; border: 1px dashed #CBD5E1;">
                <div class="empty-state-container">
                    <i class="fi fi-rr-document text-muted d-block mb-2" style="font-size: 36px; opacity: 0.4;"></i>
                    <div class="font-weight-bold small" style="color: #64748B;">Tidak ada data yang ditampilkan</div>
                    <small class="text-muted d-block mt-1">Pilih <b>Kode Tes / Jadwal Ujian</b> di atas untuk menampilkan daftar pemantauan login</small>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    function confirmForceLogout(nisn, namaSiswa, idUjian, ruangan) {
        Swal.fire({
            title: 'Keluarkan Sesi Login?',
            html: `Sesi login siswa <b>${namaSiswa}</b> akan dikeluarkan secara paksa. Siswa harus login ulang dari HP-nya untuk masuk ke ruang ujian.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluarkan!',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup-lux',
                confirmButton: 'swal2-confirm-lux',
                cancelButton: 'swal2-cancel-lux'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `cbt_daftar_login.php?force_logout=${nisn}&id_ujian=${idUjian}&ruangan=${encodeURIComponent(ruangan)}`;
            }
        });
    }

    $(document).ready(function() {
        <?php if (isset($_SESSION['sukses'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                html: '<?= $_SESSION['sukses'] ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-blue'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['sukses']);
        endif; ?>

        <?php if (isset($_SESSION['gagal'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                html: '<?= $_SESSION['gagal'] ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-lux'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['gagal']);
        endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>