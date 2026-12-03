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
$filter_ujian = (int)($_GET['id_ujian'] ?? 0);

// Fetch List Ujian / Kode Tes
$q_ujian_list = mysqli_query($conn, "SELECT id_ujian, judul_ujian, kelas, mapel FROM ujian ORDER BY id_ujian DESC");

// Fetch Detail Ujian Terpilih
$ujian_detail = null;
if ($filter_ujian > 0) {
    $ujian_detail = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$filter_ujian'"));
}

// Fetch Rekap Nilai Siswa
$q_nilai = null;
$tot_peserta_nilai = 0;
$rata_rata_nilai = 0;
$nilai_tertinggi = 0;
$nilai_terendah  = 0;

if ($filter_ujian > 0 && $ujian_detail) {

    // QUERY AKURAT: Na-eji COALESCE ka data niile pụta na tebụl na-enweghị nkwụsị
    $sql_nilai = "SELECT 
                    n.id_nilai,
                    n.id_ujian,
                    n.nisn AS nisn_val,
                    COALESCE(s.nama, CONCAT('Siswa (NIS: ', n.nisn, ')')) AS nama_siswa,
                    COALESCE(k.nama_kelas, 'Sesi Ujian') AS kelas_siswa,
                    COALESCE(n.jumlah_benar_pg, 0) AS jml_benar,
                    COALESCE(n.jumlah_salah_pg, 0) AS jml_salah,
                    COALESCE(n.total_nilai_pg, 0) AS nilai_pg,
                    COALESCE(n.total_nilai_essai, 0) AS nilai_essai,
                    n.nilai_akhir AS nilai,
                    n.status,
                    n.waktu_selesai
                  FROM nilai_ujian n
                  LEFT JOIN siswa s ON (n.nisn = s.nis OR n.nisn = CAST(s.id AS CHAR))
                  LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
                  WHERE n.id_ujian = '$filter_ujian'
                  ORDER BY n.id_nilai DESC";

    $q_nilai = mysqli_query($conn, $sql_nilai);
    $tot_peserta_nilai = $q_nilai ? mysqli_num_rows($q_nilai) : 0;

    // Hitung Ringkasan Statistik Nilai
    $q_stat = mysqli_query($conn, "SELECT 
                                    AVG(nilai_akhir) as rata_rata, 
                                    MAX(nilai_akhir) as tertinggi, 
                                    MIN(nilai_akhir) as terendah 
                                   FROM nilai_ujian WHERE id_ujian = '$filter_ujian'");
    if ($q_stat && $st = mysqli_fetch_assoc($q_stat)) {
        $rata_rata_nilai = round((float)($st['rata_rata'] ?? 0), 2);
        $nilai_tertinggi = round((float)($st['tertinggi'] ?? 0), 2);
        $nilai_terendah  = round((float)($st['terendah'] ?? 0), 2);
    }
}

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
    }

    .btn-print-anbk {
        background-color: #10B981;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 10px;
        height: 38px;
        font-size: 12px;
        border: none;
        padding: 0 18px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 3px 8px rgba(16, 185, 129, 0.3);
        transition: all 0.2s ease;
        text-decoration: none !important;
    }

    .btn-print-anbk:hover {
        background-color: #059669;
        transform: translateY(-1px);
        color: #FFFFFF !important;
    }

    .stat-card-mini {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 14px 18px;
        height: 100%;
    }

    .stat-card-title {
        font-size: 11px;
        font-weight: 600;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }

    .stat-card-value {
        font-size: 18px;
        font-weight: 700;
        color: #0F172A;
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

    .st-sedang {
        background: #FFF7ED;
        color: #C2410C;
        border: 1px solid #FFEDD5;
    }

    .badge-nilai-score {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
        font-size: 13px;
        font-weight: 700;
        padding: 4px 14px;
        border-radius: 8px;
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

    .empty-state-container {
        padding: 40px 0;
        text-align: center;
        color: #64748B;
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-stats mr-2 text-primary"></i> Rekapitulasi Nilai Ujian (CBT / ANBK)</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_nilai.php"><i class="fi fi-rr-stats mr-1"></i> Daftar Nilai</a>
            </div>
        </div>
        <div>
            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-user-check mr-1"></i> Total Peserta: <?= number_format($tot_peserta_nilai) ?>
            </span>
        </div>
    </div>

    <div class="card-luxury">
        <h6 class="font-weight-bold mb-3 d-flex align-items-center" style="color: #1E293B; font-size: 13px;">
            <i class="fi fi-rr-filter text-primary mr-2"></i> Filter Kode Tes / Ujian
        </h6>

        <!-- FORM FILTER UTAMA -->
        <form action="cbt_nilai.php" method="GET">
            <div class="row align-items-end mb-4">
                <div class="col-md-9 mb-2 mb-md-0">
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

                <div class="col-md-3">
                    <button type="submit" class="btn-apply-anbk btn-block">
                        <i class="fi fi-rr-check mr-1"></i> Tampilkan Nilai
                    </button>
                </div>
            </div>
        </form>

        <?php if ($filter_ujian > 0 && $ujian_detail) : ?>

            <!-- STATISTIK RINGKAS NILAI -->
            <div class="row mb-4">
                <div class="col-md-3 mb-2 mb-md-0">
                    <div class="stat-card-mini">
                        <div class="stat-card-title"><i class="fi fi-rr-users mr-1"></i> Total Peserta</div>
                        <div class="stat-card-value text-primary"><?= number_format($tot_peserta_nilai) ?></div>
                    </div>
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <div class="stat-card-mini">
                        <div class="stat-card-title"><i class="fi fi-rr-chart-histogram mr-1"></i> Rata-Rata Nilai</div>
                        <div class="stat-card-value text-info"><?= $rata_rata_nilai ?></div>
                    </div>
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <div class="stat-card-mini">
                        <div class="stat-card-title"><i class="fi fi-rr-arrow-trend-up mr-1 text-success"></i> Nilai Tertinggi</div>
                        <div class="stat-card-value text-success"><?= $nilai_tertinggi ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card-mini">
                        <div class="stat-card-title"><i class="fi fi-rr-arrow-trend-down mr-1 text-danger"></i> Nilai Terendah</div>
                        <div class="stat-card-value text-danger"><?= $nilai_terendah ?></div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 16px;">
                <!-- SEARCH INPUT REAL-TIME -->
                <div class="search-box-anbk">
                    <i class="fi fi-rr-search search-icon-inside"></i>
                    <input type="text" id="liveSearchInput" placeholder="Cari NISN / NIS atau Nama Peserta..." class="search-input-field" onkeyup="filterTableLive()">
                </div>

                <!-- TOMBOL CETAK NILAI -->
                <a href="cbt_cetak_nilai.php?id_ujian=<?= $filter_ujian ?>" target="_blank" class="btn-print-anbk">
                    <i class="fi fi-rr-print"></i> Cetak Rekap Nilai
                </a>
            </div>

            <!-- TABEL REKAP NILAI UJIAN -->
            <div class="table-responsive">
                <table class="table table-luxury align-middle mb-0" id="nilaiTable" style="font-size: 12px;">
                    <thead>
                        <tr class="text-muted" style="font-size: 11px;">
                            <th class="py-2 pl-3" style="width: 50px;">#</th>
                            <th class="py-2"><i class="fi fi-rr-id-badge mr-1"></i> NISN / NIS</th>
                            <th class="py-2"><i class="fi fi-rr-user mr-1"></i> Nama Peserta</th>
                            <th class="py-2"><i class="fi fi-rr-building mr-1"></i> Kelas</th>
                            <th class="py-2 text-center" style="width: 80px;"><i class="fi fi-rr-check text-success"></i> Benar</th>
                            <th class="py-2 text-center" style="width: 80px;"><i class="fi fi-rr-cross text-danger"></i> Salah</th>
                            <th class="py-2 text-center" style="width: 100px;"><i class="fi fi-rr-document mr-1"></i> Nilai PG</th>
                            <th class="py-2 text-center" style="width: 100px;"><i class="fi fi-rr-edit mr-1"></i> Nilai Essai</th>
                            <th class="py-2 text-center" style="width: 110px;"><i class="fi fi-rr-star mr-1"></i> Nilai Akhir</th>
                            <th class="py-2 text-center" style="width: 120px;"><i class="fi fi-rr-info mr-1"></i> Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($q_nilai && mysqli_num_rows($q_nilai) > 0) :
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($q_nilai)) :
                                $nisn_val   = htmlspecialchars($row['nisn_val'] ?: '-');
                                $nama_val   = htmlspecialchars($row['nama_siswa']);
                                $kelas_val  = htmlspecialchars($row['kelas_siswa']);
                                $score_val  = round((float)$row['nilai'], 2);
                                $pg_val     = round((float)$row['nilai_pg'], 2);
                                $essai_val  = round((float)$row['nilai_essai'], 2);
                                $st_text    = strtolower(trim($row['status'] ?? ''));

                                if ($st_text === 'selesai') {
                                    $badge_st = '<span class="badge-status-jadwal st-berlangsung"><i class="fi fi-rr-check-circle"></i> Selesai</span>';
                                } else {
                                    $badge_st = '<span class="badge-status-jadwal st-sedang"><i class="fi fi-rr-time-fast"></i> Pengerjaan</span>';
                                }
                        ?>
                                <tr class="row-nilai">
                                    <td class="pl-3 font-weight-600 text-muted"><?= $no++ ?></td>
                                    <td class="font-weight-600 text-dark">
                                        <i class="fi fi-rr-key text-primary mr-1"></i> <?= $nisn_val ?>
                                    </td>
                                    <td class="txt-bold-title">
                                        <?= $nama_val ?>
                                    </td>
                                    <td class="font-weight-500 text-muted">
                                        <?= $kelas_val ?>
                                    </td>
                                    <td class="text-center font-weight-700 text-success">
                                        <?= (int)$row['jml_benar'] ?>
                                    </td>
                                    <td class="text-center font-weight-700 text-danger">
                                        <?= (int)$row['jml_salah'] ?>
                                    </td>
                                    <td class="text-center font-weight-600 text-dark">
                                        <?= $pg_val ?>
                                    </td>
                                    <td class="text-center font-weight-600 text-dark">
                                        <?= $essai_val ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-nilai-score"><?= $score_val ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?= $badge_st ?>
                                    </td>
                                </tr>
                            <?php
                            endwhile;
                        else :
                            ?>
                            <tr>
                                <td colspan="10" class="border-0">
                                    <div class="empty-state-container">
                                        <i class="fi fi-rr-info text-muted d-block mb-2" style="font-size: 32px; opacity: 0.5;"></i>
                                        <div class="font-weight-bold small">Belum ada hasil pengerjaan nilai untuk ujian ini</div>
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
                    <i class="fi fi-rr-stats text-muted d-block mb-2" style="font-size: 36px; opacity: 0.4;"></i>
                    <div class="font-weight-bold small" style="color: #64748B;">Tidak ada data yang ditampilkan</div>
                    <small class="text-muted d-block mt-1">Pilih <b>Kode Tes / Ujian</b> di atas dan klik <b>Tampilkan Nilai</b> untuk memuat data rekapitulasi</small>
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
        var rows = document.querySelectorAll("#nilaiTable tbody tr.row-nilai");

        rows.forEach(function(row) {
            var rowText = row.textContent.toLowerCase();
            if (rowText.indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }
</script>

<?php include '../../includes/footer.php'; ?>