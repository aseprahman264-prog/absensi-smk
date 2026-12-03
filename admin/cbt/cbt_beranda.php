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
$today = date('Y-m-d');
$current_page = basename($_SERVER['PHP_SELF']);

// --- DATA INFORMASI PROKTOR & SEKOLAH ---
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_set && mysqli_num_rows($query_set) > 0) ? mysqli_fetch_array($query_set) : null;
$nama_sekolah = !empty($s['nama_sekolah']) ? $s['nama_sekolah'] : 'SMKS PUTRA KABANDUNGAN';

// --- PEMANGGILAN PRESISI DARI TABEL `admin` ---
$sess_id_user  = (int)($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);
$sess_username = $_SESSION['username'] ?? '';

$admin_db = null;

if ($sess_id_user > 0) {
    $q_admin = mysqli_query($conn, "SELECT id_user, nama_lengkap, username, foto FROM admin WHERE id_user = '$sess_id_user' LIMIT 1");
    if ($q_admin && mysqli_num_rows($q_admin) > 0) {
        $admin_db = mysqli_fetch_assoc($q_admin);
    }
}

// Fallback pencarian via username jika session id_user belum terset
if (!$admin_db && !empty($sess_username)) {
    $sess_user_esc = mysqli_real_escape_string($conn, $sess_username);
    $q_admin = mysqli_query($conn, "SELECT id_user, nama_lengkap, username, foto FROM admin WHERE username = '$sess_user_esc' LIMIT 1");
    if ($q_admin && mysqli_num_rows($q_admin) > 0) {
        $admin_db = mysqli_fetch_assoc($q_admin);
    }
}

// Data Username & Nama Lengkap Proktor
$id_proktor   = !empty($admin_db['username']) ? $admin_db['username'] : ($sess_username ?: 'PROKTOR-CBT');
$nama_proktor = !empty($admin_db['nama_lengkap']) ? $admin_db['nama_lengkap'] : ($_SESSION['nama_lengkap'] ?? 'Proktor Utama');

// --- INTEGRASI FOTO USER ---
$foto_file = $admin_db['foto'] ?? 'default.png';
$foto_src  = '';

if (!empty($foto_file) && $foto_file !== 'default.png') {
    $target_path = '../../assets/img/users/' . $foto_file;
    if (file_exists($target_path)) {
        $foto_src = $target_path;
    }
}

if (empty($foto_src) && file_exists('../../assets/img/users/default.png')) {
    $foto_src = '../../assets/img/users/default.png';
}

$has_foto = !empty($foto_src);
$inisial_admin = !empty($nama_proktor) ? strtoupper(substr(trim($nama_proktor), 0, 1)) : 'A';

// --- INFO RUANGAN UJIAN & FILTER DASHBOARD ---
$q_ruangan_list = mysqli_query($conn, "SELECT id, kode_ruang, nama_ruang FROM cbt_ruangan ORDER BY kode_ruang ASC");
$total_ruangan  = ($q_ruangan_list) ? mysqli_num_rows($q_ruangan_list) : 0;

$filter_ruangan = isset($_GET['ruangan']) ? mysqli_real_escape_string($conn, trim($_GET['ruangan'])) : '';
$filter_sesi    = (int)($_GET['sesi'] ?? 0);

// --- AMBIL DAFTAR UJIAN / MAPEL YANG SEDANG AKTIF ---
$q_ujian_aktif = mysqli_query($conn, "
    SELECT DISTINCT u.id_ujian, u.judul_ujian, u.mapel, u.kelas 
    FROM ujian u 
    INNER JOIN akses_ujian_siswa aus ON u.id_ujian = aus.id_ujian 
    WHERE aus.is_active = 1 
    ORDER BY u.id_ujian DESC
");

// Fallback jika belum ada yang di-assign via akses_ujian_siswa, ambil ujian terbaru
if (!$q_ujian_aktif || mysqli_num_rows($q_ujian_aktif) == 0) {
    $q_ujian_aktif = mysqli_query($conn, "
        SELECT id_ujian, judul_ujian, mapel, kelas 
        FROM ujian 
        ORDER BY id_ujian DESC LIMIT 4
    ");
}

$data_mapel_chart = [];

if ($q_ujian_aktif && mysqli_num_rows($q_ujian_aktif) > 0) {
    // Kondisi status selesai di nilai_ujian (sama persis dengan cbt_daftar_login.php)
    $cond_selesai = "(nu.id_nilai IS NOT NULL AND (LOWER(COALESCE(nu.status, '')) IN ('selesai', 'test selesai') OR nu.status = '1' OR (nu.waktu_selesai IS NOT NULL AND nu.waktu_selesai != '' AND nu.waktu_selesai != '0000-00-00 00:00:00')))";
    $cond_sedang  = "(nu.id_nilai IS NOT NULL AND NOT $cond_selesai AND (LOWER(COALESCE(nu.status, '')) = 'sedang mengerjakan' OR (nu.waktu_mulai IS NOT NULL AND nu.waktu_mulai != '' AND nu.waktu_mulai != '0000-00-00 00:00:00')))";

    while ($uj = mysqli_fetch_assoc($q_ujian_aktif)) {
        $id_uj         = (int)$uj['id_ujian'];
        $kelas_raw     = trim($uj['kelas'] ?? '');
        $kelas_clean   = trim(preg_replace('/^kelas\s+/i', '', $kelas_raw));
        $kelas_esc     = mysqli_real_escape_string($conn, $kelas_clean);
        $kelas_raw_esc = mysqli_real_escape_string($conn, $kelas_raw);

        $where_siswa = [];
        $where_siswa[] = "(TRIM(k.nama_kelas) = '$kelas_esc' OR TRIM(k.nama_kelas) = '$kelas_raw_esc' OR TRIM(s.id_kelas) = '$kelas_esc' OR TRIM(s.id_kelas) = '$kelas_raw_esc' OR k.nama_kelas LIKE '%$kelas_esc%' OR s.id_kelas LIKE '%$kelas_esc%')";
        $where_siswa[] = "(LOWER(COALESCE(s.status, 'aktif')) = 'aktif' OR s.status = '1')";

        if (!empty($filter_ruangan)) {
            if ($filter_ruangan === 'belum') {
                $where_siswa[] = "pr.id_ruangan IS NULL";
            } else {
                $id_r_filter = (int)$filter_ruangan;
                $where_siswa[] = "pr.id_ruangan = '$id_r_filter'";
            }
        }

        if ($filter_sesi > 0) {
            $where_siswa[] = "(
                (pr.sesi IS NOT NULL AND pr.sesi != '' AND (pr.sesi = '$filter_sesi' OR pr.sesi = 'Sesi $filter_sesi' OR pr.sesi LIKE '%$filter_sesi%'))
                OR
                ((pr.sesi IS NULL OR pr.sesi = '') AND s.sesi = '$filter_sesi')
            )";
        }

        $where_siswa_sql = implode(' AND ', $where_siswa);

        // Hitung 4 status murni per siswa (Selesai -> Mengerjakan -> Sudah Login -> Belum Login)
        $q_stat_ujian = mysqli_query($conn, "
            SELECT 
                COUNT(s.id) AS total,
                SUM(CASE WHEN $cond_selesai THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN NOT $cond_selesai AND ($cond_sedang OR s_log.status_session = 'aktif') AND nu.id_nilai IS NOT NULL THEN 1 ELSE 0 END) AS sedang,
                SUM(CASE WHEN NOT $cond_selesai AND nu.id_nilai IS NULL AND s_log.status_session = 'aktif' THEN 1 ELSE 0 END) AS login,
                SUM(CASE WHEN NOT $cond_selesai AND nu.id_nilai IS NULL AND (s_log.status_session IS NULL OR s_log.status_session != 'aktif') THEN 1 ELSE 0 END) AS belum
            FROM siswa s
            LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
            LEFT JOIN cbt_peserta_ruang pr ON pr.id_siswa = s.id
            LEFT JOIN session_login_siswa s_log ON (
                (s.nis != '' AND s_log.nisn = s.nis) OR 
                (s.nisn != '' AND s_log.nisn = s.nisn) OR 
                s_log.nisn = CAST(s.id AS CHAR)
            ) AND s_log.id_ujian = '$id_uj' AND s_log.status_session = 'aktif'
            LEFT JOIN nilai_ujian nu ON nu.id_nilai = (
                SELECT MAX(nu2.id_nilai) FROM nilai_ujian nu2 
                WHERE nu2.id_ujian = '$id_uj' AND (
                    (s.nis != '' AND nu2.nisn = s.nis) OR 
                    (s.nisn != '' AND nu2.nisn = s.nisn) OR 
                    nu2.nisn = CAST(s.id AS CHAR)
                )
            )
            WHERE $where_siswa_sql
        ");

        if ($q_stat_ujian && ($st = mysqli_fetch_assoc($q_stat_ujian))) {
            $tot_siswa   = (int)$st['total'];
            $selesai_cnt = (int)$st['selesai'];
            $sedang_cnt  = (int)$st['sedang'];
            $login_cnt   = (int)$st['login'];
            $belum_cnt   = (int)$st['belum'];

            $data_mapel_chart[] = [
                'id_ujian'    => $id_uj,
                'judul_ujian' => $uj['judul_ujian'],
                'mapel'       => $uj['mapel'] ?? 'Mata Pelajaran',
                'kelas'       => $uj['kelas'] ?? 'Semua Kelas',
                'total'       => $tot_siswa,
                'belum'       => $belum_cnt,
                'sedang'      => $sedang_cnt,
                'login'       => $login_cnt,
                'selesai'     => $selesai_cnt
            ];
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS, CHART.JS & FONT POPPINS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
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
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 500;
        color: #1E293B;
        height: 36px;
    }

    .form-control-luxury:focus {
        background: #FFFFFF;
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .info-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748B;
        width: 140px;
        display: inline-block;
    }

    .info-val {
        font-size: 12.5px;
        font-weight: 600;
        color: #0F172A;
    }

    .chart-box-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
    }

    .chart-box-title h6 {
        margin: 0;
        font-size: 13.5px;
        font-weight: 700;
        color: #1E293B;
        letter-spacing: 0.3px;
    }

    .chart-box-title small {
        font-size: 11.5px;
        color: #64748B;
        font-weight: 500;
    }

    .badge-total-peserta {
        background: #E0F2FE;
        color: #0284C7;
        font-weight: 600;
        font-size: 11px;
        padding: 5px 14px;
        border-radius: 50px;
        border: 1px solid #BAE6FD;
        white-space: nowrap;
    }

    .chart-container-sq {
        position: relative;
        width: 100%;
        max-width: 280px;
        height: 270px;
        margin: 0 auto 15px;
    }

    .legend-anbk-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        font-size: 11.5px;
        font-weight: 500;
        color: #475569;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .legend-box {
        width: 12px;
        height: 12px;
        border-radius: 3px;
        flex-shrink: 0;
    }

    .lg-orange {
        background: #FF7A00;
    }

    .lg-green {
        background: #4ADE80;
    }

    .lg-cyan {
        background: #38BDF8;
    }

    .lg-blue {
        background: #2563EB;
    }

    .user-avatar-anbk {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #E2E8F0;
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
            <h5 class="anbk-title"><i class="fi fi-rr-dashboard mr-2 text-primary"></i> Computer Based Test (CBT)</h5>
            <div class="anbk-breadcrumb">
                <a href="cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <span>Dashboard Proktor</span>
            </div>
        </div>

        <!-- HEADER AKUN ADMIN -->
        <div class="d-flex align-items-center gap-3">
            <div class="text-right mr-3">
                <small class="d-block text-muted font-weight-600" style="font-size: 10.5px;">Proktor Active</small>
                <span class="font-weight-700 text-dark d-block" style="font-size: 12.5px; margin-top: -2px;"><?= htmlspecialchars($nama_proktor) ?></span>
            </div>

            <?php if ($has_foto) : ?>
                <img src="<?= $foto_src ?>" alt="Foto Admin" class="user-avatar-anbk">
            <?php else : ?>
                <div class="rounded-circle text-white font-weight-700 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 14px; background-color: #2563EB;">
                    <?= $inisial_admin ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CARD INFORMASI PROKTOR & SEKOLAH -->
    <div class="card-luxury mb-4">
        <div class="row align-items-center">
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="d-flex align-items-center mb-2">
                    <span class="info-label"><i class="fi fi-rr-check-circle mr-1 text-success"></i> Status Proktor</span>
                    <span class="badge badge-success px-3 py-1 font-weight-600" style="border-radius: 50px; font-size: 10.5px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">Active</span>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <span class="info-label"><i class="fi fi-rr-id-badge mr-1"></i> ID Proktor</span>
                    <span class="info-val"><?= htmlspecialchars($id_proktor) ?></span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="info-label"><i class="fi fi-rr-building mr-1"></i> Nama Sekolah</span>
                    <span class="info-val"><?= htmlspecialchars($nama_sekolah) ?></span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex align-items-center mb-2">
                    <span class="info-label"><i class="fi fi-rr-door-open mr-1 text-primary"></i> Ruangan Ujian</span>
                    <span class="info-val"><?= number_format($total_ruangan) ?> Ruangan Terdaftar</span>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <span class="info-label"><i class="fi fi-rr-calendar mr-1 text-primary"></i> Tanggal Server</span>
                    <span class="info-val"><?= date('d M Y') ?></span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="info-label"><i class="fi fi-rr-shield-check mr-1 text-success"></i> Mode Ujian</span>
                    <span class="info-val">Online / Semi-Online CBT</span>
                </div>
            </div>
        </div>
    </div>

    <!-- HEADER STATISTIK + FILTER RUANGAN & SESI -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 12px;">
        <h6 class="font-weight-bold mb-0 d-flex align-items-center" style="color: #1E293B; font-size: 13px;">
            <i class="fi fi-rr-chart-pie text-primary mr-2"></i> Statistik Peserta per Mata Pelajaran / Ujian Aktif
        </h6>

        <form action="cbt_beranda.php" method="GET" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <select name="ruangan" class="form-control-luxury" onchange="this.form.submit()">
                <option value="">-- Semua Ruangan --</option>
                <option value="belum" <?= ($filter_ruangan === 'belum') ? 'selected' : '' ?>>Belum Dapat Ruangan</option>
                <?php if ($q_ruangan_list && mysqli_num_rows($q_ruangan_list) > 0) : ?>
                    <?php mysqli_data_seek($q_ruangan_list, 0); ?>
                    <?php while ($rg = mysqli_fetch_assoc($q_ruangan_list)) : ?>
                        <option value="<?= (int)$rg['id'] ?>" <?= ($filter_ruangan == $rg['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($rg['kode_ruang'] . ' - ' . $rg['nama_ruang']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <select name="sesi" class="form-control-luxury" onchange="this.form.submit()">
                <option value="0">-- Semua Sesi --</option>
                <option value="1" <?= ($filter_sesi == 1) ? 'selected' : '' ?>>Sesi 1</option>
                <option value="2" <?= ($filter_sesi == 2) ? 'selected' : '' ?>>Sesi 2</option>
                <option value="3" <?= ($filter_sesi == 3) ? 'selected' : '' ?>>Sesi 3</option>
            </select>

            <button type="button" onclick="location.reload();" class="btn btn-sm btn-success px-3 font-weight-600" style="height: 36px; border-radius: 10px; font-size: 11.5px; background: #10B981; border: none;">
                <i class="fi fi-rr-refresh mr-1"></i> Refresh
            </button>
        </form>
    </div>

    <div class="row">

        <?php if (!empty($data_mapel_chart)) : ?>
            <?php foreach ($data_mapel_chart as $mChart) : ?>
                <!-- DIAGRAM PIE TERPISAH PER KODE TES / MAPEL -->
                <div class="col-lg-6 mb-4">
                    <div class="card-luxury h-100">
                        <div class="chart-box-header">
                            <div class="chart-box-title">
                                <h6><?= htmlspecialchars($mChart['judul_ujian']) ?></h6>
                                <small>Mapel: <b><?= htmlspecialchars($mChart['mapel']) ?></b> &nbsp;|&nbsp; Kelas: <b><?= htmlspecialchars($mChart['kelas']) ?></b></small>
                            </div>
                            <span class="badge-total-peserta">Total Peserta: <b><?= $mChart['total'] ?></b></span>
                        </div>

                        <div class="chart-container-sq">
                            <canvas id="chartUjian_<?= $mChart['id_ujian'] ?>"></canvas>
                        </div>

                        <div class="legend-anbk-grid pt-2">
                            <div class="legend-item">
                                <span class="legend-box lg-orange"></span>
                                <span>Belum Login (<b><?= $mChart['belum'] ?></b>)</span>
                            </div>
                            <div class="legend-item">
                                <span class="legend-box lg-green"></span>
                                <span>Mengerjakan Tes (<b><?= $mChart['sedang'] ?></b>)</span>
                            </div>
                            <div class="legend-item">
                                <span class="legend-box lg-cyan"></span>
                                <span>Sudah Login (<b><?= $mChart['login'] ?></b>)</span>
                            </div>
                            <div class="legend-item">
                                <span class="legend-box lg-blue"></span>
                                <span>Selesai Tes (<b><?= $mChart['selesai'] ?></b>)</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else : ?>
            <div class="col-12">
                <div class="border rounded-12 p-4 text-center my-2 bg-white" style="border-radius: 12px; border: 1px dashed #CBD5E1;">
                    <div class="empty-state-container">
                        <i class="fi fi-rr-chart-pie text-muted d-block mb-2" style="font-size: 36px; opacity: 0.4;"></i>
                        <div class="font-weight-bold small" style="color: #64748B;">Belum ada diagram statistik</div>
                        <small class="text-muted d-block mt-1">Aktifkan tes di menu <b>Kelompok Tes</b> untuk menampilkan diagram statistik peserta</small>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>

</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        if (typeof ChartDataLabels !== 'undefined') {
            Chart.register(ChartDataLabels);
        }

        const buildAnbkChartConfig = (dataValues) => ({
            type: 'pie',
            data: {
                labels: ['Belum Login', 'Mengerjakan Tes', 'Sudah Login', 'Selesai Tes'],
                datasets: [{
                    data: dataValues,
                    backgroundColor: ['#FF7A00', '#4ADE80', '#38BDF8', '#2563EB'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 25,
                        bottom: 25,
                        left: 30,
                        right: 30
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        enabled: true
                    },
                    datalabels: {
                        color: '#1E293B',
                        font: {
                            family: 'Poppins',
                            weight: '700',
                            size: 11.5
                        },
                        anchor: 'end',
                        align: 'end',
                        offset: 4,
                        formatter: (val) => val > 0 ? val : ''
                    }
                }
            }
        });

        // BUILD DIAGRAM PIE SETIAP UJIAN / MAPEL AKTIF
        <?php foreach ($data_mapel_chart as $mChart) : ?>
            new Chart(document.getElementById('chartUjian_<?= $mChart['id_ujian'] ?>').getContext('2d'),
                buildAnbkChartConfig([
                    <?= $mChart['belum'] ?>,
                    <?= $mChart['sedang'] ?>,
                    <?= $mChart['login'] ?>,
                    <?= $mChart['selesai'] ?>
                ])
            );
        <?php endforeach; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>