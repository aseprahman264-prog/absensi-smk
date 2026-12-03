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

// --- AUTO CHECK STRUCTURAL DB ---
@mysqli_query($conn, "ALTER TABLE siswa ADD COLUMN IF NOT EXISTS kode_peserta VARCHAR(50) NULL");
@mysqli_query($conn, "ALTER TABLE siswa ADD COLUMN IF NOT EXISTS sesi VARCHAR(20) DEFAULT 'Sesi 1'");

// --- FILTER & PAGING ---
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, trim($_GET['kelas'])) : '';
$filter_ruangan = isset($_GET['ruangan']) ? mysqli_real_escape_string($conn, trim($_GET['ruangan'])) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';

// Query List Kelas Lengkap (Mengambil Semua Kelas dari Tabel Master Kelas + Data Siswa)
$q_kelas_list = mysqli_query($conn, "
    SELECT DISTINCT nama_kelas FROM (
        SELECT nama_kelas FROM kelas WHERE nama_kelas IS NOT NULL AND nama_kelas != ''
        UNION
        SELECT COALESCE(k.nama_kelas, s.id_kelas) AS nama_kelas 
        FROM siswa s 
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
        WHERE s.id_kelas IS NOT NULL AND s.id_kelas != ''
    ) AS master_kelas
    ORDER BY nama_kelas ASC
");

// Query List Ruangan dari cbt_ruangan
$q_ruangan_list = mysqli_query($conn, "SELECT id, kode_ruang, nama_ruang FROM cbt_ruangan ORDER BY kode_ruang ASC");

// Build Where Clause (Filter Siswa Aktif Only + Filter Kelas, Ruangan & Search)
$where_conditions = array("(LOWER(s.status) = 'aktif' OR s.status = '1')");

if (!empty($filter_kelas)) {
    $where_conditions[] = "(TRIM(k.nama_kelas) = '$filter_kelas' OR TRIM(s.id_kelas) = '$filter_kelas' OR k.nama_kelas LIKE '%$filter_kelas%')";
}

if (!empty($filter_ruangan)) {
    if ($filter_ruangan === 'belum') {
        $where_conditions[] = "pr.id_ruangan IS NULL";
    } else {
        $id_r_filter = (int)$filter_ruangan;
        $where_conditions[] = "pr.id_ruangan = '$id_r_filter'";
    }
}

if (!empty($search_keyword)) {
    $where_conditions[] = "(s.nama LIKE '%$search_keyword%' OR s.nis LIKE '%$search_keyword%' OR s.kode_peserta LIKE '%$search_keyword%' OR r.nama_ruang LIKE '%$search_keyword%')";
}

$where_clause = implode(" AND ", $where_conditions);

// Query Data Peserta + Relasi ke Ruangan Ujian
$q_peserta = mysqli_query($conn, "
    SELECT 
        s.*,
        COALESCE(k.nama_kelas, s.id_kelas) AS nama_kelas_display,
        r.kode_ruang,
        r.nama_ruang,
        pr.no_kursi,
        pr.sesi AS sesi_plot
    FROM siswa s 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
    LEFT JOIN cbt_peserta_ruang pr ON pr.id_siswa = s.id
    LEFT JOIN cbt_ruangan r ON r.id = pr.id_ruangan
    WHERE $where_clause 
    ORDER BY r.kode_ruang ASC, pr.no_kursi ASC, nama_kelas_display ASC, s.nama ASC
");

// Metrik Total Peserta Aktif & Total Sudah Ter-plot
$q_tot_peserta = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa s WHERE (LOWER(s.status) = 'aktif' OR s.status = '1')");
$tot_peserta = $q_tot_peserta ? (int)mysqli_fetch_assoc($q_tot_peserta)['total'] : 0;

$q_tot_terplot = mysqli_query($conn, "SELECT COUNT(*) as total FROM cbt_peserta_ruang");
$tot_terplot = $q_tot_terplot ? (int)mysqli_fetch_assoc($q_tot_terplot)['total'] : 0;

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

    /* BADGE RUANGAN UJIAN */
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

    /* BADGE KODE PESERTA MODERN */
    .badge-kode-peserta {
        background: #F1F5F9;
        color: #1E293B;
        font-family: 'Courier New', Courier, monospace;
        font-weight: 700;
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px dashed #CBD5E1;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* BADGE STATUS & SESI */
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

    /* TOMBOL CETAK DAFTAR PESERTA */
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
</style>

<div class="main-content">

    <!-- HEADER TOP BAR DENGAN BREADCRUMB ABU-ABU NETRAL -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-users-alt mr-2 text-primary"></i> Daftar Peserta Ujian CBT</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_daftar_peserta.php"><i class="fi fi-rr-id-badge mr-1"></i> Daftar Peserta</a>
            </div>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <!-- TOMBOL MENUJU ATUR RUANGAN -->
            <a href="cbt_ruangan.php" class="btn-cetak-jadwal" style="background: #7C3AED; box-shadow: 0 3px 8px rgba(124, 58, 237, 0.3);">
                <i class="fi fi-rr-building"></i> Plotting Ruangan
            </a>

            <!-- TOMBOL CETAK / EXPORT PESERTA MEMBUKA CETAK DALAM TAB BARU -->
            <a href="cbt_cetak_daftar_peserta.php?kelas=<?= urlencode($filter_kelas) ?>&ruangan=<?= urlencode($filter_ruangan) ?>&q=<?= urlencode($search_keyword) ?>" target="_blank" class="btn-cetak-jadwal">
                <i class="fi fi-rr-print"></i> Cetak Daftar
            </a>

            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-user-check mr-1"></i> Ter-plot: <?= number_format($tot_terplot) ?> / <?= number_format($tot_peserta) ?>
            </span>
        </div>
    </div>

    <!-- MAIN PANEL DAFTAR PESERTA -->
    <div class="card-luxury">
        <form action="cbt_daftar_peserta.php" method="GET" class="row align-items-center mb-3">
            <!-- FILTER KELAS -->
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

            <!-- FILTER RUANGAN UJIAN -->
            <div class="col-md-3 mb-2 mb-md-0">
                <select name="ruangan" class="form-control-luxury w-100" onchange="this.form.submit()">
                    <option value="">-- Semua Ruangan Ujian --</option>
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

            <!-- PENCARIAN -->
            <div class="col-md-4 mb-2 mb-md-0">
                <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" placeholder="Cari Kode Peserta, Nama, NIS, atau Ruang..." class="form-control-luxury w-100">
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-block font-weight-500" style="height: 38px; font-size: 12px; border-radius: 10px; background: #2563EB; border: none;">
                    <i class="fi fi-rr-search mr-1"></i> Cari
                </button>
            </div>
        </form>

        <!-- TABEL PESERTA CBT -->
        <div class="table-responsive">
            <table class="table table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="text-muted" style="font-size: 11px;">
                        <th class="py-2 pl-3" style="width: 50px;"><i class="fi fi-rr-list mr-1"></i> No</th>
                        <th class="py-2"><i class="fi fi-rr-id-badge mr-1"></i> Kode Peserta CBT</th>
                        <th class="py-2"><i class="fi fi-rr-user mr-1"></i> Nama Peserta & NIS</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-school mr-1"></i> Kelas Asal</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-building mr-1"></i> Ruangan Ujian</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-time-fast mr-1"></i> Sesi Ujian</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-info mr-1"></i> Status Siswa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($q_peserta && mysqli_num_rows($q_peserta) > 0) :
                        $no = 1;
                        while ($s = mysqli_fetch_assoc($q_peserta)) :
                            $kode_p = !empty($s['kode_peserta']) ? $s['kode_peserta'] : 'P' . sprintf('%04d', $s['id'] ?? $no);

                            // Format Sesi (ambil dari sesi_plot jika sudah di-plot, fallback ke kolom sesi siswa)
                            $sesi_raw = !empty($s['sesi_plot']) ? $s['sesi_plot'] : ($s['sesi'] ?? 'Sesi 1');
                            $sesi_label = is_numeric($sesi_raw) ? 'SESI ' . (int)$sesi_raw : strtoupper($sesi_raw);

                            $status_st = strtolower($s['status'] ?? '');
                            $status_aktif = ($status_st === 'aktif' || $status_st === '1');
                            $nama_display = htmlspecialchars($s['nama'] ?? '-');
                            $nis_display  = htmlspecialchars($s['nis'] ?? '-');
                            $kelas_display = htmlspecialchars($s['nama_kelas_display'] ?? '-');

                            $sudah_plot = !empty($s['nama_ruang']);
                            $ruang_display = $sudah_plot ? htmlspecialchars($s['nama_ruang']) : '';
                    ?>
                            <tr>
                                <td class="pl-3 font-weight-500 text-muted"><?= $no++ ?></td>
                                <td>
                                    <span class="badge-kode-peserta">
                                        <i class="fi fi-rr-key text-primary"></i> <?= htmlspecialchars($kode_p) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="txt-bold-title"><?= $nama_display ?></span>
                                        <small class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                            <i class="fi fi-rr-id-badge mr-1 text-primary"></i> NIS: <?= $nis_display ?>
                                        </small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-kelas-solid">
                                        <i class="fi fi-rr-school"></i> <?= $kelas_display ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($sudah_plot) : ?>
                                        <span class="badge-ruang-solid">
                                            <i class="fi fi-rr-building"></i> <?= $ruang_display ?>
                                        </span>
                                    <?php else : ?>
                                        <span class="badge-status-jadwal st-belunset">
                                            <i class="fi fi-rr-exclamation"></i> Belum Di-plot
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge-status-jadwal <?= (strpos($sesi_label, '1') !== false) ? 'st-selesai' : 'st-berlangsung' ?>">
                                        <i class="fi fi-rr-clock"></i> <?= htmlspecialchars($sesi_label) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($status_aktif) : ?>
                                        <span class="badge-status-jadwal st-berlangsung">
                                            <i class="fi fi-rr-check-circle"></i> AKTIF
                                        </span>
                                    <?php else : ?>
                                        <span class="badge-status-jadwal st-belunset">
                                            <i class="fi fi-rr-cross-circle"></i> NON-AKTIF
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                    <?php
                        endwhile;
                    else :
                        echo "<tr><td colspan='7' class='text-center py-4 text-muted'><i class='fi fi-rr-info mr-1'></i> Tidak ada data peserta ditemukan</td></tr>";
                    endif;
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include '../../includes/footer.php'; ?>