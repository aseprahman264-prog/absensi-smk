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
$sesi_aktif   = isset($_GET['sesi']) && !empty($_GET['sesi']) ? mysqli_real_escape_string($conn, trim($_GET['sesi'])) : 'Sesi 1';

// --- AUTO CHECK STRUCTURAL DB ---
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `cbt_ruangan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_ruang` varchar(30) NOT NULL,
  `nama_ruang` varchar(100) NOT NULL,
  `kapasitas` int(11) NOT NULL DEFAULT 30,
  `lokasi` varchar(100) DEFAULT NULL,
  `ip_server` varchar(50) DEFAULT NULL,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_ruang` (`kode_ruang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `cbt_peserta_ruang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_ruangan` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `no_kursi` int(11) NOT NULL DEFAULT 1,
  `sesi` varchar(20) NOT NULL DEFAULT 'Sesi 1',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unik_siswa_sesi` (`id_siswa`, `sesi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// Deteksi otomatis nama primary key tabel kelas (id_kelas atau id)
$col_kelas_id = 'id_kelas';
$cek_k_cols = mysqli_query($conn, "SHOW COLUMNS FROM kelas");
if ($cek_k_cols) {
    $k_cols = [];
    while ($kc = mysqli_fetch_assoc($cek_k_cols)) $k_cols[] = $kc['Field'];
    if (!in_array('id_kelas', $k_cols) && in_array('id', $k_cols)) $col_kelas_id = 'id';
}

// --- PROSES POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. TAMBAH RUANGAN
    if ($action === 'tambah_ruangan') {
        $kode_ruang = strtoupper(trim(mysqli_real_escape_string($conn, $_POST['kode_ruang'] ?? '')));
        $nama_ruang = trim(mysqli_real_escape_string($conn, $_POST['nama_ruang'] ?? ''));
        $kapasitas  = (int)($_POST['kapasitas'] ?? 30);
        $lokasi     = trim(mysqli_real_escape_string($conn, $_POST['lokasi'] ?? ''));
        $status     = ($_POST['status'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';

        if (!empty($kode_ruang) && !empty($nama_ruang)) {
            $cek = mysqli_query($conn, "SELECT id FROM cbt_ruangan WHERE kode_ruang = '$kode_ruang'");
            if ($cek && mysqli_num_rows($cek) > 0) {
                $_SESSION['gagal'] = "Kode ruang $kode_ruang sudah terdaftar! Gunakan kode lain.";
            } else {
                $q_ins = "INSERT INTO cbt_ruangan (kode_ruang, nama_ruang, kapasitas, lokasi, status) 
                          VALUES ('$kode_ruang', '$nama_ruang', '$kapasitas', '$lokasi', '$status')";
                if (mysqli_query($conn, $q_ins)) {
                    $_SESSION['sukses'] = "Ruangan CBT $nama_ruang ($kode_ruang) berhasil ditambahkan!";
                } else {
                    $_SESSION['gagal'] = "Gagal menyimpan ruangan: " . mysqli_error($conn);
                }
            }
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_aktif));
        exit;
    }

    // 2. EDIT RUANGAN
    if ($action === 'edit_ruangan') {
        $id         = (int)($_POST['id'] ?? 0);
        $kode_ruang = strtoupper(trim(mysqli_real_escape_string($conn, $_POST['kode_ruang'] ?? '')));
        $nama_ruang = trim(mysqli_real_escape_string($conn, $_POST['nama_ruang'] ?? ''));
        $kapasitas  = (int)($_POST['kapasitas'] ?? 30);
        $lokasi     = trim(mysqli_real_escape_string($conn, $_POST['lokasi'] ?? ''));
        $status     = ($_POST['status'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';

        if ($id > 0 && !empty($kode_ruang) && !empty($nama_ruang)) {
            $cek = mysqli_query($conn, "SELECT id FROM cbt_ruangan WHERE kode_ruang = '$kode_ruang' AND id != '$id'");
            if ($cek && mysqli_num_rows($cek) > 0) {
                $_SESSION['gagal'] = "Kode ruang $kode_ruang sudah digunakan ruangan lain!";
            } else {
                $q_upd = "UPDATE cbt_ruangan SET 
                          kode_ruang = '$kode_ruang', 
                          nama_ruang = '$nama_ruang', 
                          kapasitas  = '$kapasitas', 
                          lokasi     = '$lokasi', 
                          status     = '$status' 
                          WHERE id = '$id'";
                if (mysqli_query($conn, $q_upd)) {
                    $_SESSION['sukses'] = "Data ruangan $nama_ruang berhasil diperbarui!";
                } else {
                    $_SESSION['gagal'] = "Gagal memperbarui ruangan: " . mysqli_error($conn);
                }
            }
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_aktif));
        exit;
    }

    // 3. HAPUS RUANGAN
    if ($action === 'hapus_ruangan') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            mysqli_query($conn, "DELETE FROM cbt_peserta_ruang WHERE id_ruangan = '$id'");
            if (mysqli_query($conn, "DELETE FROM cbt_ruangan WHERE id = '$id'")) {
                $_SESSION['sukses'] = "Ruangan CBT beserta data plotting di dalamnya berhasil dihapus!";
            } else {
                $_SESSION['gagal'] = "Gagal menghapus ruangan: " . mysqli_error($conn);
            }
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_aktif));
        exit;
    }

    // 4. PLOTTING ACAK OTOMATIS SISWA KE RUANGAN
    if ($action === 'plotting_acak') {
        $sesi_plot   = mysqli_real_escape_string($conn, trim($_POST['sesi_plot'] ?? 'Sesi 1'));
        $kelas_pilih = $_POST['kelas_pilih'] ?? [];
        $mode_plot   = $_POST['mode_plot'] ?? 'tambah_sisa';

        if (empty($kelas_pilih)) {
            $_SESSION['gagal'] = "Pilih minimal satu kelas/rombel untuk diacak ke ruangan!";
            header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
            exit;
        }

        if ($mode_plot === 'reset_semua') {
            mysqli_query($conn, "DELETE FROM cbt_peserta_ruang WHERE sesi = '$sesi_plot'");
        }

        $q_r_aktif = mysqli_query($conn, "SELECT id, nama_ruang, kapasitas FROM cbt_ruangan WHERE status = 'Aktif' ORDER BY kode_ruang ASC");
        $ruangan_list = [];
        $total_kapasitas_tersedia = 0;

        if ($q_r_aktif) {
            while ($ra = mysqli_fetch_assoc($q_r_aktif)) {
                $id_r = (int)$ra['id'];
                $q_cnt = mysqli_query($conn, "SELECT COUNT(*) as jml FROM cbt_peserta_ruang WHERE id_ruangan = '$id_r' AND sesi = '$sesi_plot'");
                $terisi = $q_cnt ? (int)(mysqli_fetch_assoc($q_cnt)['jml'] ?? 0) : 0;
                $sisa = max(0, (int)$ra['kapasitas'] - $terisi);
                $ra['terisi'] = $terisi;
                $ra['sisa']   = $sisa;
                $ruangan_list[] = $ra;
                $total_kapasitas_tersedia += $sisa;
            }
        }

        if (empty($ruangan_list) || $total_kapasitas_tersedia <= 0) {
            $_SESSION['gagal'] = "Semua ruangan Aktif sudah penuh pada $sesi_plot! Silakan pilih Sesi berikutnya atau tambah kapasitas ruangan.";
            header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
            exit;
        }

        $id_kelas_arr = array_map('intval', $kelas_pilih);
        $in_id_kelas  = implode(',', $id_kelas_arr);

        $sql_siswa = "SELECT s.id FROM siswa s 
                      WHERE s.id_kelas IN ($in_id_kelas) 
                      AND (s.status = 'Aktif' OR s.status = 'aktif' OR s.status IS NULL OR s.status = '')
                      AND s.id NOT IN (SELECT id_siswa FROM cbt_peserta_ruang)
                      ORDER BY RAND()";
        $q_siswa = mysqli_query($conn, $sql_siswa);

        $siswa_acak = [];
        if ($q_siswa) {
            while ($sw = mysqli_fetch_assoc($q_siswa)) {
                $siswa_acak[] = (int)$sw['id'];
            }
        }

        shuffle($siswa_acak);

        $berhasil_plot = 0;
        $tidak_muat    = 0;
        $idx_ruang     = 0;
        $jml_ruang     = count($ruangan_list);

        foreach ($siswa_acak as $id_siswa) {
            while ($idx_ruang < $jml_ruang && $ruangan_list[$idx_ruang]['sisa'] <= 0) {
                $idx_ruang++;
            }

            if ($idx_ruang >= $jml_ruang) {
                $tidak_muat++;
                continue;
            }

            $target_ruang_id = (int)$ruangan_list[$idx_ruang]['id'];
            $no_kursi        = $ruangan_list[$idx_ruang]['terisi'] + 1;

            $ins_plot = mysqli_query($conn, "INSERT INTO cbt_peserta_ruang (id_ruangan, id_siswa, no_kursi, sesi) 
                                             VALUES ('$target_ruang_id', '$id_siswa', '$no_kursi', '$sesi_plot')");
            if ($ins_plot) {
                @mysqli_query($conn, "UPDATE siswa SET sesi = '$sesi_plot' WHERE id = '$id_siswa'");
                $ruangan_list[$idx_ruang]['terisi']++;
                $ruangan_list[$idx_ruang]['sisa']--;
                $berhasil_plot++;
            }
        }

        if ($berhasil_plot === 0) {
            $_SESSION['gagal'] = "Tidak ada siswa tersisa pada kelas yang dipilih (semua siswa di kelas tersebut sudah mendapat ruangan).";
        } elseif ($tidak_muat > 0) {
            $_SESSION['sukses'] = "$berhasil_plot siswa berhasil diacak ke ruangan ($sesi_plot). Sisa $tidak_muat siswa belum dapat ruangan karena kapasitas penuh (plotkan ke Sesi berikutnya).";
        } else {
            $_SESSION['sukses'] = "Berhasil! $berhasil_plot siswa diacak & ditempatkan ke ruangan ($sesi_plot).";
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
        exit;
    }

    // 5. PLOTTING MANUAL (PILIH SATU-PERSATU CHECKBOX OLEH ADMIN)
    if ($action === 'plotting_manual') {
        $id_ruangan_tujuan = (int)($_POST['id_ruangan_tujuan'] ?? 0);
        $sesi_plot         = mysqli_real_escape_string($conn, trim($_POST['sesi_plot'] ?? 'Sesi 1'));
        $siswa_pilih       = $_POST['siswa_pilih'] ?? [];

        if ($id_ruangan_tujuan <= 0 || empty($siswa_pilih)) {
            $_SESSION['gagal'] = "Pilih ruangan tujuan dan centang minimal 1 siswa!";
            header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
            exit;
        }

        $q_ruang_cek = mysqli_query($conn, "SELECT nama_ruang, kapasitas FROM cbt_ruangan WHERE id = '$id_ruangan_tujuan'");
        $d_ruang     = mysqli_fetch_assoc($q_ruang_cek);
        $kap_maks    = (int)($d_ruang['kapasitas'] ?? 30);

        $q_terisi    = mysqli_query($conn, "SELECT COUNT(*) AS jml, COALESCE(MAX(no_kursi), 0) AS max_kursi FROM cbt_peserta_ruang WHERE id_ruangan = '$id_ruangan_tujuan' AND sesi = '$sesi_plot'");
        $d_terisi    = mysqli_fetch_assoc($q_terisi);
        $jml_terisi  = (int)($d_terisi['jml'] ?? 0);
        $next_kursi  = (int)($d_terisi['max_kursi'] ?? 0);
        $sisa_kursi  = max(0, $kap_maks - $jml_terisi);

        if ($sisa_kursi <= 0) {
            $_SESSION['gagal'] = "Ruangan {$d_ruang['nama_ruang']} sudah penuh pada $sesi_plot!";
            header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
            exit;
        }

        $berhasil = 0;
        $gagal_penuh = 0;
        foreach ($siswa_pilih as $id_s_raw) {
            $id_s = (int)$id_s_raw;
            if ($id_s <= 0) continue;

            if ($berhasil >= $sisa_kursi) {
                $gagal_penuh++;
                continue;
            }

            $next_kursi++;
            $ins = mysqli_query($conn, "INSERT IGNORE INTO cbt_peserta_ruang (id_ruangan, id_siswa, no_kursi, sesi) 
                                        VALUES ('$id_ruangan_tujuan', '$id_s', '$next_kursi', '$sesi_plot')");
            if ($ins && mysqli_affected_rows($conn) > 0) {
                @mysqli_query($conn, "UPDATE siswa SET sesi = '$sesi_plot' WHERE id = '$id_s'");
                $berhasil++;
            } else {
                $next_kursi--;
            }
        }

        if ($gagal_penuh > 0) {
            $_SESSION['sukses'] = "$berhasil siswa berhasil dimasukkan ke {$d_ruang['nama_ruang']}. $gagal_penuh siswa lainnya tidak muat karena kapasitas ruangan habis.";
        } else {
            $_SESSION['sukses'] = "$berhasil siswa pilihan Anda berhasil di-plot ke {$d_ruang['nama_ruang']} ($sesi_plot)!";
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
        exit;
    }

    // 6. PINDAHKAN SISWA KE RUANGAN LAIN SECARA MANUAL
    if ($action === 'pindah_siswa') {
        $id_plot       = (int)($_POST['id_plot'] ?? 0);
        $id_ruang_baru = (int)($_POST['id_ruang_baru'] ?? 0);
        $sesi_plot     = mysqli_real_escape_string($conn, trim($_POST['sesi_plot'] ?? 'Sesi 1'));

        if ($id_plot > 0 && $id_ruang_baru > 0) {
            $q_max = mysqli_query($conn, "SELECT COALESCE(MAX(no_kursi), 0) + 1 AS next_kursi FROM cbt_peserta_ruang WHERE id_ruangan = '$id_ruang_baru' AND sesi = '$sesi_plot'");
            $next_kursi = $q_max ? (int)(mysqli_fetch_assoc($q_max)['next_kursi'] ?? 1) : 1;

            mysqli_query($conn, "UPDATE cbt_peserta_ruang SET id_ruangan = '$id_ruang_baru', no_kursi = '$next_kursi' WHERE id = '$id_plot'");
            $_SESSION['sukses'] = "Siswa berhasil dipindahkan ke ruangan baru (No. Urut " . str_pad($next_kursi, 2, '0', STR_PAD_LEFT) . ")!";
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
        exit;
    }

    // 7. HAPUS 1 SISWA DARI RUANGAN
    if ($action === 'hapus_peserta_plot') {
        $id_plot   = (int)($_POST['id_plot'] ?? 0);
        $sesi_plot = mysqli_real_escape_string($conn, trim($_POST['sesi_plot'] ?? 'Sesi 1'));
        if ($id_plot > 0) {
            mysqli_query($conn, "DELETE FROM cbt_peserta_ruang WHERE id = '$id_plot'");
            $_SESSION['sukses'] = "Siswa dikeluarkan dari ruangan & kembali tersedia di daftar belum ter-plot.";
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
        exit;
    }

    // 8. KOSONGKAN SEMUA PESERTA DI 1 RUANGAN PADA SESI INI
    if ($action === 'kosongkan_ruangan') {
        $id_ruangan_kosong = (int)($_POST['id_ruangan'] ?? 0);
        $sesi_plot         = mysqli_real_escape_string($conn, trim($_POST['sesi_plot'] ?? 'Sesi 1'));
        if ($id_ruangan_kosong > 0) {
            mysqli_query($conn, "DELETE FROM cbt_peserta_ruang WHERE id_ruangan = '$id_ruangan_kosong' AND sesi = '$sesi_plot'");
            $_SESSION['sukses'] = "Seluruh peserta di ruangan tersebut ($sesi_plot) berhasil dikosongkan!";
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
        exit;
    }

    // 9. RESET PLOT GLOBAL (PER SESI ATAU SEMUA SESI)
    if ($action === 'reset_plot_global') {
        $target_reset = $_POST['target_reset'] ?? 'sesi_ini';
        $sesi_plot    = mysqli_real_escape_string($conn, trim($_POST['sesi_plot'] ?? 'Sesi 1'));

        if ($target_reset === 'semua_sesi') {
            mysqli_query($conn, "TRUNCATE TABLE cbt_peserta_ruang");
            $_SESSION['sukses'] = "Seluruh data plotting peserta di SEMUA SESI & SEMUA RUANGAN berhasil di-reset!";
        } else {
            mysqli_query($conn, "DELETE FROM cbt_peserta_ruang WHERE sesi = '$sesi_plot'");
            $_SESSION['sukses'] = "Seluruh data plotting peserta pada $sesi_plot berhasil di-reset!";
        }
        header("Location: cbt_ruangan.php?sesi=" . urlencode($sesi_plot));
        exit;
    }
}

// --- FILTER & DATA ---
$filter_lokasi  = isset($_GET['lokasi']) ? mysqli_real_escape_string($conn, trim($_GET['lokasi'])) : '';
$filter_status  = isset($_GET['status']) ? mysqli_real_escape_string($conn, trim($_GET['status'])) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';

$q_lokasi_list = mysqli_query($conn, "SELECT DISTINCT lokasi FROM cbt_ruangan WHERE lokasi IS NOT NULL AND lokasi != '' ORDER BY lokasi ASC");

// Ambil daftar kelas beserta TOTAL SISWA AKTIF dan SISA YANG BELUM TER-PLOT
$q_kelas_list = mysqli_query($conn, "SELECT k.$col_kelas_id AS id_kls, k.nama_kelas,
                                     COUNT(s.id) AS total_siswa,
                                     SUM(CASE WHEN s.id IS NOT NULL AND pr.id IS NULL THEN 1 ELSE 0 END) AS sisa_belum_plot
                                     FROM kelas k 
                                     LEFT JOIN siswa s ON s.id_kelas = k.$col_kelas_id AND (s.status = 'Aktif' OR s.status = 'aktif' OR s.status IS NULL OR s.status = '')
                                     LEFT JOIN cbt_peserta_ruang pr ON pr.id_siswa = s.id
                                     WHERE k.nama_kelas IS NOT NULL AND k.nama_kelas != '' 
                                     GROUP BY k.$col_kelas_id, k.nama_kelas 
                                     ORDER BY k.nama_kelas ASC");

$kelas_arr = [];
if ($q_kelas_list) {
    while ($row_k = mysqli_fetch_assoc($q_kelas_list)) {
        $kelas_arr[] = $row_k;
    }
}

// Ambil semua siswa yang BELUM ter-plot sama sekali
$siswa_belum_plot_arr = [];
$sql_belum_plot = "SELECT s.id, s.nama, s.id_kelas, s.kode_peserta,
                   COALESCE(NULLIF(s.nis, ''), NULLIF(s.nisn, ''), '-') AS nis_siswa,
                   COALESCE(k.nama_kelas, '-') AS nama_kelas
                   FROM siswa s
                   LEFT JOIN kelas k ON k.$col_kelas_id = s.id_kelas
                   WHERE (s.status = 'Aktif' OR s.status = 'aktif' OR s.status IS NULL OR s.status = '')
                   AND s.id NOT IN (SELECT id_siswa FROM cbt_peserta_ruang)
                   ORDER BY k.nama_kelas ASC, s.nama ASC";
$q_belum_plot = mysqli_query($conn, $sql_belum_plot);
if ($q_belum_plot) {
    while ($sb = mysqli_fetch_assoc($q_belum_plot)) {
        $siswa_belum_plot_arr[] = $sb;
    }
}

$where_conditions = array("1=1");
if (!empty($filter_lokasi)) $where_conditions[] = "r.lokasi = '$filter_lokasi'";
if (!empty($filter_status)) $where_conditions[] = "r.status = '$filter_status'";
if (!empty($search_keyword)) {
    $where_conditions[] = "(r.kode_ruang LIKE '%$search_keyword%' OR r.nama_ruang LIKE '%$search_keyword%' OR r.lokasi LIKE '%$search_keyword%')";
}
$where_clause = implode(" AND ", $where_conditions);

$sql_ruangan = "SELECT r.*, 
                (SELECT COUNT(*) FROM cbt_peserta_ruang pr WHERE pr.id_ruangan = r.id AND pr.sesi = '$sesi_aktif') AS jml_terisi
                FROM cbt_ruangan r 
                WHERE $where_clause 
                ORDER BY r.kode_ruang ASC, r.id DESC";
$q_ruangan = mysqli_query($conn, $sql_ruangan);

$tot_ruangan = $q_ruangan ? mysqli_num_rows($q_ruangan) : 0;
$q_tot_kap   = mysqli_query($conn, "SELECT SUM(kapasitas) AS total_kursi FROM cbt_ruangan WHERE status = 'Aktif'");
$tot_kursi   = $q_tot_kap ? (int)(mysqli_fetch_assoc($q_tot_kap)['total_kursi'] ?? 0) : 0;

$q_tot_plot  = mysqli_query($conn, "SELECT COUNT(*) AS total_plot FROM cbt_peserta_ruang WHERE sesi = '$sesi_aktif'");
$tot_plot    = $q_tot_plot ? (int)(mysqli_fetch_assoc($q_tot_plot)['total_plot'] ?? 0) : 0;

// Ambil semua ruangan aktif
$ruangan_aktif_arr = [];
$q_ra_all = mysqli_query($conn, "SELECT r.id, r.kode_ruang, r.nama_ruang, r.kapasitas,
                                 (SELECT COUNT(*) FROM cbt_peserta_ruang pr WHERE pr.id_ruangan = r.id AND pr.sesi = '$sesi_aktif') AS terisi
                                 FROM cbt_ruangan r WHERE r.status = 'Aktif' ORDER BY r.kode_ruang ASC");
if ($q_ra_all) {
    while ($row_ra = mysqli_fetch_assoc($q_ra_all)) $ruangan_aktif_arr[] = $row_ra;
}

// Ambil semua peserta ter-plot pada sesi aktif
$peserta_per_ruang = [];
$sql_all_peserta = "SELECT pr.id AS id_plot, pr.id_ruangan, pr.no_kursi, pr.sesi,
                    s.id AS id_siswa, s.nama AS nama_siswa, s.kode_peserta,
                    COALESCE(NULLIF(s.nis, ''), NULLIF(s.nisn, ''), '-') AS nis_siswa,
                    COALESCE(k.nama_kelas, '-') AS nama_kelas
                    FROM cbt_peserta_ruang pr
                    JOIN siswa s ON s.id = pr.id_siswa
                    LEFT JOIN kelas k ON k.$col_kelas_id = s.id_kelas
                    WHERE pr.sesi = '$sesi_aktif'
                    ORDER BY pr.no_kursi ASC";
$q_all_peserta = mysqli_query($conn, $sql_all_peserta);
if ($q_all_peserta) {
    while ($p = mysqli_fetch_assoc($q_all_peserta)) {
        $peserta_per_ruang[$p['id_ruangan']][] = $p;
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
        flex-wrap: wrap;
        gap: 12px;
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

    .st-belunset {
        background: #FEF2F2;
        color: #DC2626;
        border: 1px solid #FECACA;
    }

    .btn-icon-solid {
        width: 31px;
        height: 31px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        transition: all 0.2s ease;
        border: none;
        cursor: pointer;
        color: #FFFFFF !important;
        text-decoration: none !important;
    }

    .btn-solid-print {
        background: #0D9488;
        box-shadow: 0 3px 8px rgba(13, 148, 136, 0.3);
    }

    .btn-solid-print:hover {
        background: #0F766E;
        transform: translateY(-2px);
    }

    .btn-solid-users {
        background: #7C3AED;
        box-shadow: 0 3px 8px rgba(124, 58, 237, 0.3);
    }

    .btn-solid-users:hover {
        background: #6D28D9;
        transform: translateY(-2px);
    }

    .btn-solid-edit {
        background: #2563EB;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
    }

    .btn-solid-edit:hover {
        background: #1D4ED8;
        transform: translateY(-2px);
    }

    .btn-solid-reset {
        background: #EF4444;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
    }

    .btn-solid-reset:hover {
        background: #DC2626;
        transform: translateY(-2px);
    }

    .btn-cetak-jadwal {
        background: #10B981;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 7px 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 3px 8px rgba(16, 185, 129, 0.3);
        text-decoration: none !important;
    }

    .btn-cetak-jadwal:hover {
        background: #059669;
        transform: translateY(-1px);
        color: #FFFFFF !important;
    }

    .btn-plotting-acak {
        background: #7C3AED;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 7px 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 3px 8px rgba(124, 58, 237, 0.3);
    }

    .btn-plotting-acak:hover {
        background: #6D28D9;
        transform: translateY(-1px);
    }

    .btn-plotting-manual {
        background: #F59E0B;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 7px 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 3px 8px rgba(245, 158, 11, 0.3);
    }

    .btn-plotting-manual:hover {
        background: #D97706;
        transform: translateY(-1px);
    }

    .btn-reset-plot {
        background: #EF4444;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 7px 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
    }

    .btn-reset-plot:hover {
        background: #DC2626;
        transform: translateY(-1px);
    }

    /* CHECKBOX PILIH KELAS DI MODAL ACAK */
    .kelas-check-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        max-height: 195px;
        overflow-y: auto;
        padding: 10px;
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 10px;
    }

    .kelas-check-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #FFFFFF;
        padding: 7px 10px;
        border-radius: 8px;
        border: 1px solid #E2E8F0;
        font-size: 11px;
        font-weight: 600;
        color: #1E293B;
        cursor: pointer;
        margin: 0;
    }

    .kelas-check-item.habis {
        background: #F1F5F9;
        color: #94A3B8;
        cursor: not-allowed;
    }

    /* MODAL STYLING */
    .modal-dialog-slim {
        max-width: 490px !important;
    }

    .modal-dialog-wide {
        max-width: 820px !important;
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
    }

    .btn-modal-save {
        background: #2563EB;
        color: #FFFFFF;
        border: none;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 500;
        padding: 7px 18px;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.2);
    }

    /* SWEETALERT LUX */
    .swal2-popup-lux {
        width: 440px !important;
        max-width: 90vw !important;
        border-radius: 18px !important;
        padding: 28px 24px 22px 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08) !important;
    }

    .swal2-popup-lux .swal2-title {
        font-size: 17px !important;
        font-weight: 700 !important;
        color: #1E293B !important;
    }

    .swal2-popup-lux .swal2-html-container {
        font-size: 13px !important;
        color: #64748B !important;
    }

    .swal2-confirm-lux {
        background: #2563EB !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 32px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-building mr-2 text-primary"></i> Kelola Ruangan & Plotting Peserta CBT</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_ruangan.php"><i class="fi fi-rr-building mr-1"></i> Ruangan Ujian</a>
            </div>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 7px;">
            <!-- TOMBOL PLOTTING MANUAL PILIH CHECKBOX SATU-PERSATU -->
            <button type="button" class="btn-plotting-manual" data-toggle="modal" data-target="#modalPlottingManual">
                <i class="fi fi-rr-checkbox"></i> Plot Manual
            </button>

            <!-- TOMBOL PLOTTING ACAK OTOMATIS -->
            <button type="button" class="btn-plotting-acak" data-toggle="modal" data-target="#modalPlottingAcak">
                <i class="fi fi-rr-shuffle"></i> Plot Acak
            </button>

            <!-- TOMBOL RESET PLOT -->
            <button type="button" class="btn-reset-plot" onclick="konfirmasiResetPlot()">
                <i class="fi fi-rr-rotate-left"></i> Reset Plot
            </button>

            <!-- TOMBOL TAMBAH RUANGAN -->
            <button type="button" class="btn-cetak-jadwal" data-toggle="modal" data-target="#modalTambahRuangan">
                <i class="fi fi-rr-add"></i> Tambah Ruangan
            </button>

            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-users-alt mr-1"></i> Ter-plot (<?= htmlspecialchars($sesi_aktif) ?>): <?= number_format($tot_plot) ?> / <?= number_format($tot_kursi) ?> Kursi
            </span>
        </div>
    </div>

    <!-- MAIN PANEL RUANGAN -->
    <div class="card-luxury">
        <form action="cbt_ruangan.php" method="GET" class="row align-items-center mb-3">
            <!-- FILTER SESI UJIAN -->
            <div class="col-md-2 mb-2 mb-md-0">
                <select name="sesi" class="form-control-luxury w-100 font-weight-bold text-primary" onchange="this.form.submit()">
                    <option value="Sesi 1" <?= ($sesi_aktif === 'Sesi 1') ? 'selected' : '' ?>>Sesi 1</option>
                    <option value="Sesi 2" <?= ($sesi_aktif === 'Sesi 2') ? 'selected' : '' ?>>Sesi 2</option>
                    <option value="Sesi 3" <?= ($sesi_aktif === 'Sesi 3') ? 'selected' : '' ?>>Sesi 3</option>
                </select>
            </div>

            <div class="col-md-3 mb-2 mb-md-0">
                <select name="lokasi" class="form-control-luxury w-100" onchange="this.form.submit()">
                    <option value="">-- Semua Lokasi / Gedung --</option>
                    <?php if ($q_lokasi_list && mysqli_num_rows($q_lokasi_list) > 0) : ?>
                        <?php while ($lok = mysqli_fetch_assoc($q_lokasi_list)) :
                            $val_lok = htmlspecialchars($lok['lokasi']);
                        ?>
                            <option value="<?= $val_lok ?>" <?= ($filter_lokasi === $val_lok) ? 'selected' : '' ?>>
                                <?= $val_lok ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2 mb-md-0">
                <select name="status" class="form-control-luxury w-100" onchange="this.form.submit()">
                    <option value="">-- Semua Status --</option>
                    <option value="Aktif" <?= ($filter_status === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="Nonaktif" <?= ($filter_status === 'Nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>

            <div class="col-md-3 mb-2 mb-md-0">
                <input type="text" name="q" value="<?= htmlspecialchars($search_keyword) ?>" placeholder="Cari kode / nama ruangan..." class="form-control-luxury w-100">
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-block font-weight-500" style="height: 38px; font-size: 12px; border-radius: 10px; background: #2563EB; border: none;">
                    <i class="fi fi-rr-search mr-1"></i> Cari
                </button>
            </div>
        </form>

        <!-- TABEL RUANGAN CBT -->
        <div class="table-responsive">
            <table class="table table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="text-muted" style="font-size: 11px;">
                        <th class="py-2 pl-3" style="width: 45px;">No</th>
                        <th class="py-2"><i class="fi fi-rr-building mr-1"></i> Kode & Nama Ruangan</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-users-alt mr-1"></i> Kapasitas Terisi (<?= htmlspecialchars($sesi_aktif) ?>)</th>
                        <th class="py-2"><i class="fi fi-rr-marker mr-1"></i> Lokasi / Gedung</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-info mr-1"></i> Status</th>
                        <th class="py-2 text-center" style="width: 155px;"><i class="fi fi-rr-settings mr-1"></i> Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($q_ruangan && mysqli_num_rows($q_ruangan) > 0) :
                        $no = 1;
                        while ($r = mysqli_fetch_assoc($q_ruangan)) :
                            $is_aktif   = ($r['status'] === 'Aktif');
                            $kapasitas  = (int)$r['kapasitas'];
                            $terisi     = (int)$r['jml_terisi'];
                            $persen     = $kapasitas > 0 ? min(100, round(($terisi / $kapasitas) * 100)) : 0;

                            $st_badge = $is_aktif
                                ? '<span class="badge-status-jadwal st-berlangsung"><i class="fi fi-rr-check-circle"></i> Aktif</span>'
                                : '<span class="badge-status-jadwal st-belunset"><i class="fi fi-rr-cross-circle"></i> Nonaktif</span>';

                            $list_peserta_ruang = $peserta_per_ruang[$r['id']] ?? [];
                    ?>
                            <tr>
                                <td class="pl-3 font-weight-500 text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="txt-bold-title" style="line-height: 1.3;"><?= htmlspecialchars($r['nama_ruang']) ?></span>
                                        <small class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                            <i class="fi fi-rr-key mr-1 text-primary"></i>Kode: <b><?= htmlspecialchars($r['kode_ruang']) ?></b>
                                        </small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-kelas-solid" style="background: <?= $terisi >= $kapasitas ? '#059669' : '#2563EB' ?>;">
                                        <i class="fi fi-rr-users-alt"></i> <?= $terisi ?> / <?= $kapasitas ?> Siswa
                                    </span>
                                    <div class="progress mt-1 mx-auto" style="height: 4px; width: 95px; border-radius: 4px; background: #E2E8F0;">
                                        <div class="progress-bar" style="width: <?= $persen ?>%; background: <?= $terisi >= $kapasitas ? '#10B981' : '#2563EB' ?>;"></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="txt-bold-meta" style="font-size: 11.5px;">
                                        <i class="fi fi-rr-building text-primary mr-1"></i> <?= !empty($r['lokasi']) ? htmlspecialchars($r['lokasi']) : '-' ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?= $st_badge ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center" style="gap: 5px;">
                                        <!-- CETAK DAFTAR PESERTA RUANGAN -->
                                        <a href="cbt_cetak_ruangan.php?id_ruangan=<?= (int)$r['id'] ?>&sesi=<?= urlencode($sesi_aktif) ?>" target="_blank" class="btn-icon-solid btn-solid-print" title="Cetak Daftar Peserta Ruangan Ini">
                                            <i class="fi fi-rr-print"></i>
                                        </a>

                                        <!-- LIHAT & ATUR PESERTA -->
                                        <button type="button" class="btn-icon-solid btn-solid-users" title="Lihat & Atur Siswa di Ruangan Ini"
                                            onclick='openModalPesertaRuang(<?= (int)$r["id"] ?>, "<?= addslashes(htmlspecialchars($r["nama_ruang"])) ?>", <?= htmlspecialchars(json_encode($list_peserta_ruang), ENT_QUOTES, "UTF-8") ?>)'>
                                            <i class="fi fi-rr-users-alt"></i>
                                        </button>

                                        <!-- EDIT RUANGAN -->
                                        <button type="button" class="btn-icon-solid btn-solid-edit" title="Edit Ruangan"
                                            onclick='openModalEditRuangan(<?= htmlspecialchars(json_encode($r), ENT_QUOTES, "UTF-8") ?>)'>
                                            <i class="fi fi-rr-edit"></i>
                                        </button>

                                        <!-- HAPUS RUANGAN -->
                                        <button type="button" class="btn-icon-solid btn-solid-reset" title="Hapus Ruangan"
                                            onclick="hapusRuangan(<?= (int)$r['id'] ?>, '<?= addslashes(htmlspecialchars($r['nama_ruang'])) ?>')">
                                            <i class="fi fi-rr-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                    <?php
                        endwhile;
                    else :
                        echo "<tr><td colspan='6' class='text-center py-4 text-muted'><i class='fi fi-rr-info mr-1'></i> Tidak ada data ruangan ujian ditemukan</td></tr>";
                    endif;
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- 1. MODAL PLOTTING MANUAL (PILIH SISWA SATU-PERSATU CHECKBOX) -->
<div class="modal fade" id="modalPlottingManual" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-wide" role="document">
        <div class="modal-content modal-content-slim shadow-sm">
            <div class="modal-header modal-header-slim d-flex align-items-center justify-content-between">
                <h6 class="modal-title m-0"><i class="fi fi-rr-checkbox mr-2" style="color: #F59E0B;"></i> Plotting Manual (Pilih Siswa Satu-Persatu)</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 18px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST">
                <input type="hidden" name="action" value="plotting_manual">

                <div class="modal-body modal-body-slim">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label><i class="fi fi-rr-time-check mr-1"></i> Sesi Ujian</label>
                            <select name="sesi_plot" class="form-control-luxury w-100">
                                <option value="Sesi 1" <?= ($sesi_aktif === 'Sesi 1') ? 'selected' : '' ?>>Sesi 1</option>
                                <option value="Sesi 2" <?= ($sesi_aktif === 'Sesi 2') ? 'selected' : '' ?>>Sesi 2</option>
                                <option value="Sesi 3" <?= ($sesi_aktif === 'Sesi 3') ? 'selected' : '' ?>>Sesi 3</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label><i class="fi fi-rr-building mr-1"></i> Pilih Ruangan Tujuan</label>
                            <select name="id_ruangan_tujuan" class="form-control-luxury w-100" required>
                                <option value="">-- Pilih Ruangan Aktif --</option>
                                <?php foreach ($ruangan_aktif_arr as $ra) :
                                    $sisa_kursi = max(0, (int)$ra['kapasitas'] - (int)$ra['terisi']);
                                ?>
                                    <option value="<?= (int)$ra['id'] ?>" <?= $sisa_kursi <= 0 ? 'disabled' : '' ?>>
                                        <?= htmlspecialchars($ra['kode_ruang'] . ' - ' . $ra['nama_ruang']) ?> (Sisa: <?= $sisa_kursi ?> / <?= (int)$ra['kapasitas'] ?> Kursi)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- FILTER SISWA BELUM TER-PLOT -->
                    <div class="row mb-2">
                        <div class="col-md-5 mb-2 mb-md-0">
                            <select id="filter_kelas_manual" class="form-control-luxury w-100" onchange="filterTabelManual()">
                                <option value="">-- Filter Semua Kelas --</option>
                                <?php foreach ($kelas_arr as $kl) : ?>
                                    <option value="<?= (int)$kl['id_kls'] ?>">
                                        <?= htmlspecialchars($kl['nama_kelas']) ?> (Sisa <?= (int)$kl['sisa_belum_plot'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <input type="text" id="cari_nama_manual" onkeyup="filterTabelManual()" placeholder="Cari nama siswa atau NIS yang belum di-plot..." class="form-control-luxury w-100">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted">Menampilkan siswa yang <b>belum mendapat ruangan</b> (Total sisa: <b><?= count($siswa_belum_plot_arr) ?></b> siswa)</small>
                        <span class="badge badge-warning text-white px-2 py-1" style="font-size: 11px;">Dipilih: <span id="jumlah_tercentang">0</span> Siswa</span>
                    </div>

                    <div class="table-responsive" style="max-height: 270px; overflow-y: auto; border: 1px solid #E2E8F0; border-radius: 10px;">
                        <table class="table table-sm table-hover mb-0" style="font-size: 11.5px;">
                            <thead style="background: #F8FAFC; position: sticky; top: 0; z-index: 2;">
                                <tr>
                                    <th class="py-2 pl-3" style="width: 40px;">
                                        <input type="checkbox" id="chk_all_manual" onclick="toggleSemuaManual(this)">
                                    </th>
                                    <th class="py-2">NIS</th>
                                    <th class="py-2">Nama Siswa</th>
                                    <th class="py-2">Kelas</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_manual_siswa">
                                <?php if (!empty($siswa_belum_plot_arr)) : ?>
                                    <?php foreach ($siswa_belum_plot_arr as $sb) : ?>
                                        <tr class="row-siswa-manual" data-kelas="<?= (int)$sb['id_kelas'] ?>" data-search="<?= strtolower(htmlspecialchars($sb['nama'] . ' ' . $sb['nis_siswa'] . ' ' . $sb['nama_kelas'])) ?>">
                                            <td class="pl-3">
                                                <input type="checkbox" name="siswa_pilih[]" value="<?= (int)$sb['id'] ?>" class="chk-siswa-manual" onchange="hitungTercentang()">
                                            </td>
                                            <td><?= htmlspecialchars($sb['nis_siswa']) ?></td>
                                            <td class="font-weight-bold text-dark"><?= htmlspecialchars($sb['nama']) ?></td>
                                            <td><span class="badge badge-light border"><?= htmlspecialchars($sb['nama_kelas']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-success font-weight-bold">
                                            <i class="fi fi-rr-check-circle mr-1"></i> Semua siswa aktif sudah ter-plot ke ruangan!
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer modal-footer-slim">
                    <button type="button" class="btn-modal-cancel" data-dismiss="modal"><i class="fi fi-rr-cross mr-1"></i> Batal</button>
                    <button type="submit" class="btn-modal-save" style="background: #F59E0B;">
                        <i class="fi fi-rr-check mr-1"></i> Masukkan Siswa Terpilih ke Ruangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. MODAL PLOTTING ACAK OTOMATIS SISWA -->
<div class="modal fade" id="modalPlottingAcak" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-slim" role="document">
        <div class="modal-content modal-content-slim shadow-sm">
            <div class="modal-header modal-header-slim d-flex align-items-center justify-content-between">
                <h6 class="modal-title m-0"><i class="fi fi-rr-shuffle mr-2" style="color: #7C3AED;"></i> Plotting Acak Otomatis ke Ruangan</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 18px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST">
                <input type="hidden" name="action" value="plotting_acak">

                <div class="modal-body modal-body-slim">
                    <div class="row">
                        <div class="col-5">
                            <div class="form-group mb-3">
                                <label><i class="fi fi-rr-time-check mr-1"></i> Target Sesi</label>
                                <select name="sesi_plot" class="form-control-luxury w-100">
                                    <option value="Sesi 1" <?= ($sesi_aktif === 'Sesi 1') ? 'selected' : '' ?>>Sesi 1</option>
                                    <option value="Sesi 2" <?= ($sesi_aktif === 'Sesi 2') ? 'selected' : '' ?>>Sesi 2</option>
                                    <option value="Sesi 3" <?= ($sesi_aktif === 'Sesi 3') ? 'selected' : '' ?>>Sesi 3</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-7">
                            <div class="form-group mb-3">
                                <label><i class="fi fi-rr-settings-sliders mr-1"></i> Mode Pembagian</label>
                                <select name="mode_plot" class="form-control-luxury w-100">
                                    <option value="tambah_sisa">Acak Sisa Siswa (Isi Kursi Kosong)</option>
                                    <option value="reset_semua">Reset Sesi Ini & Acak Ulang Semua</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="m-0"><i class="fi fi-rr-users-alt mr-1"></i> Pilih Kelas (Sisa / Total Siswa):</label>
                            <a href="javascript:void(0)" onclick="toggleSemuaKelas()" style="font-size: 11px; font-weight: 600; color: #2563EB;">Pilih Semua</a>
                        </div>
                        <div class="kelas-check-grid">
                            <?php if (!empty($kelas_arr)) : ?>
                                <?php foreach ($kelas_arr as $kl) :
                                    $id_kl    = (int)$kl['id_kls'];
                                    $nm_kl    = htmlspecialchars($kl['nama_kelas']);
                                    $tot_sw   = (int)$kl['total_siswa'];
                                    $sisa_sw  = (int)$kl['sisa_belum_plot'];
                                    $is_habis = ($sisa_sw <= 0);
                                ?>
                                    <label class="kelas-check-item <?= $is_habis ? 'habis' : '' ?>">
                                        <span class="d-flex align-items-center" style="gap: 6px;">
                                            <input type="checkbox" name="kelas_pilih[]" value="<?= $id_kl ?>" class="chk-kelas-item" <?= $is_habis ? 'disabled' : '' ?>>
                                            <span><?= $nm_kl ?></span>
                                        </span>
                                        <span class="badge <?= $is_habis ? 'badge-success' : 'badge-primary' ?>" style="font-size: 9.5px; padding: 3px 6px;">
                                            <?= $is_habis ? 'Selesai (0)' : "Sisa $sisa_sw / $tot_sw" ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <small class="text-muted">Data kelas tidak ditemukan.</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <small class="text-muted d-block mt-2" style="font-size: 10.5px;">
                        <i class="fi fi-rr-info mr-1 text-primary"></i> Angka pada kotak kelas menampilkan <b>sisa siswa yang belum ter-plot</b>. Setelah di-plot, angka tersebut otomatis berkurang.
                    </small>
                </div>

                <div class="modal-footer modal-footer-slim">
                    <button type="button" class="btn-modal-cancel" data-dismiss="modal"><i class="fi fi-rr-cross mr-1"></i> Batal</button>
                    <button type="submit" class="btn-modal-save" style="background: #7C3AED;">
                        <i class="fi fi-rr-shuffle mr-1"></i> Acak & Plotkan Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. MODAL DAFTAR & PINDAH PESERTA PER RUANGAN -->
<div class="modal fade" id="modalPesertaRuang" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-wide" role="document">
        <div class="modal-content modal-content-slim shadow-sm">
            <div class="modal-header modal-header-slim d-flex align-items-center justify-content-between">
                <h6 class="modal-title m-0"><i class="fi fi-rr-users-alt mr-2 text-primary"></i> Daftar Peserta: <span id="judul_modal_peserta" class="text-primary"></span> (<?= htmlspecialchars($sesi_aktif) ?>)</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 18px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body modal-body-slim" style="max-height: 430px; overflow-y: auto;">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" style="font-size: 11.5px;">
                        <thead style="background: #F8FAFC; color: #64748B;">
                            <tr>
                                <th class="py-2 pl-2" style="width: 60px;">No Urut</th>
                                <th class="py-2">NIS / Kode</th>
                                <th class="py-2">Nama Siswa</th>
                                <th class="py-2">Kelas Asal</th>
                                <th class="py-2">Pindah Ruangan Manual</th>
                                <th class="py-2 text-center">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_peserta_ruang">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer modal-footer-slim">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a id="btn_cetak_dalam_modal" href="#" target="_blank" class="btn-cetak-jadwal">
                        <i class="fi fi-rr-print"></i> Cetak Daftar Peserta Ruangan Ini
                    </a>
                    <button type="button" id="btn_kosongkan_ruangan" class="btn btn-sm btn-outline-danger" style="border-radius: 8px; font-size: 11px; font-weight: 600;">
                        <i class="fi fi-rr-trash mr-1"></i> Kosongkan Ruangan
                    </button>
                </div>
                <button type="button" class="btn-modal-cancel" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- 4. MODAL TAMBAH RUANGAN UJIAN -->
<div class="modal fade" id="modalTambahRuangan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-slim" role="document">
        <div class="modal-content modal-content-slim shadow-sm">
            <div class="modal-header modal-header-slim d-flex align-items-center justify-content-between">
                <h6 class="modal-title m-0"><i class="fi fi-rr-building mr-2 text-primary"></i> Tambah Ruangan CBT</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 18px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST">
                <input type="hidden" name="action" value="tambah_ruangan">

                <div class="modal-body modal-body-slim">
                    <div class="row">
                        <div class="col-5">
                            <div class="form-group mb-3">
                                <label><i class="fi fi-rr-key mr-1"></i> Kode Ruang</label>
                                <input type="text" name="kode_ruang" placeholder="R-01" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                        <div class="col-7">
                            <div class="form-group mb-3">
                                <label><i class="fi fi-rr-building mr-1"></i> Nama Ruangan</label>
                                <input type="text" name="nama_ruang" placeholder="RUANG 01" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-4">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-users-alt mr-1"></i> Kapasitas</label>
                                <input type="number" name="kapasitas" value="30" min="1" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-marker mr-1"></i> Lokasi / Gedung</label>
                                <input type="text" name="lokasi" placeholder="Gedung A" class="form-control-luxury w-100">
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-info mr-1"></i> Status</label>
                                <select name="status" class="form-control-luxury w-100">
                                    <option value="Aktif">Aktif</option>
                                    <option value="Nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer modal-footer-slim">
                    <button type="button" class="btn-modal-cancel" data-dismiss="modal"><i class="fi fi-rr-cross mr-1"></i> Batal</button>
                    <button type="submit" class="btn-modal-save">
                        <i class="fi fi-rr-disk mr-1"></i> Simpan Ruangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 5. MODAL EDIT RUANGAN UJIAN -->
<div class="modal fade" id="modalEditRuangan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-slim" role="document">
        <div class="modal-content modal-content-slim shadow-sm">
            <div class="modal-header modal-header-slim d-flex align-items-center justify-content-between">
                <h6 class="modal-title m-0"><i class="fi fi-rr-edit mr-2 text-primary"></i> Edit Ruangan CBT</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 18px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST">
                <input type="hidden" name="action" value="edit_ruangan">
                <input type="hidden" name="id" id="edit_id_ruangan" value="">

                <div class="modal-body modal-body-slim">
                    <div class="row">
                        <div class="col-5">
                            <div class="form-group mb-3">
                                <label><i class="fi fi-rr-key mr-1"></i> Kode Ruang</label>
                                <input type="text" name="kode_ruang" id="edit_kode_ruang" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                        <div class="col-7">
                            <div class="form-group mb-3">
                                <label><i class="fi fi-rr-building mr-1"></i> Nama Ruangan</label>
                                <input type="text" name="nama_ruang" id="edit_nama_ruang" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-4">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-users-alt mr-1"></i> Kapasitas</label>
                                <input type="number" name="kapasitas" id="edit_kapasitas" min="1" class="form-control-luxury w-100" required>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-marker mr-1"></i> Lokasi / Gedung</label>
                                <input type="text" name="lokasi" id="edit_lokasi" class="form-control-luxury w-100">
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group mb-2">
                                <label><i class="fi fi-rr-info mr-1"></i> Status</label>
                                <select name="status" id="edit_status" class="form-control-luxury w-100">
                                    <option value="Aktif">Aktif</option>
                                    <option value="Nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer modal-footer-slim">
                    <button type="button" class="btn-modal-cancel" data-dismiss="modal"><i class="fi fi-rr-cross mr-1"></i> Batal</button>
                    <button type="submit" class="btn-modal-save">
                        <i class="fi fi-rr-disk mr-1"></i> Update Ruangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- FORM TERSEMBUNYI UNTUK HAPUS / KOSONGKAN / RESET -->
<form id="formHapusRuangan" action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST" class="d-none">
    <input type="hidden" name="action" value="hapus_ruangan">
    <input type="hidden" name="id" id="hapus_id_ruangan" value="">
</form>

<form id="formHapusPesertaPlot" action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST" class="d-none">
    <input type="hidden" name="action" value="hapus_peserta_plot">
    <input type="hidden" name="sesi_plot" value="<?= htmlspecialchars($sesi_aktif) ?>">
    <input type="hidden" name="id_plot" id="hapus_id_plot" value="">
</form>

<form id="formKosongkanRuangan" action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST" class="d-none">
    <input type="hidden" name="action" value="kosongkan_ruangan">
    <input type="hidden" name="sesi_plot" value="<?= htmlspecialchars($sesi_aktif) ?>">
    <input type="hidden" name="id_ruangan" id="kosongkan_id_ruangan" value="">
</form>

<form id="formResetPlotGlobal" action="cbt_ruangan.php?sesi=<?= urlencode($sesi_aktif) ?>" method="POST" class="d-none">
    <input type="hidden" name="action" value="reset_plot_global">
    <input type="hidden" name="sesi_plot" value="<?= htmlspecialchars($sesi_aktif) ?>">
    <input type="hidden" name="target_reset" id="target_reset_plot" value="sesi_ini">
</form>

<script>
    const daftarRuanganAktif = <?= json_encode($ruangan_aktif_arr) ?>;
    const sesiSaatIni = <?= json_encode($sesi_aktif) ?>;

    document.addEventListener("DOMContentLoaded", () => {
        <?php if (isset($_SESSION['sukses'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: '<?= addslashes($_SESSION['sukses']) ?>',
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
                text: '<?= addslashes($_SESSION['gagal']) ?>',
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

    function konfirmasiResetPlot() {
        Swal.fire({
            title: 'Reset Plotting Ruangan?',
            html: `Pilih cakupan data plotting peserta yang ingin di-reset:`,
            icon: 'warning',
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: `Reset ${sesiSaatIni} Saja`,
            denyButtonText: 'Reset Semua Sesi',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#F59E0B',
            denyButtonColor: '#EF4444',
            cancelButtonColor: '#94A3B8',
            customClass: {
                popup: 'swal2-popup-lux'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('target_reset_plot').value = 'sesi_ini';
                document.getElementById('formResetPlotGlobal').submit();
            } else if (result.isDenied) {
                document.getElementById('target_reset_plot').value = 'semua_sesi';
                document.getElementById('formResetPlotGlobal').submit();
            }
        });
    }

    function toggleSemuaKelas() {
        const items = document.querySelectorAll('.chk-kelas-item:not(:disabled)');
        const allChecked = Array.from(items).every(i => i.checked);
        items.forEach(i => i.checked = !allChecked);
    }

    function filterTabelManual() {
        const kls = document.getElementById('filter_kelas_manual').value;
        const q = document.getElementById('cari_nama_manual').value.toLowerCase().trim();
        const rows = document.querySelectorAll('.row-siswa-manual');

        rows.forEach(row => {
            const rKelas = row.getAttribute('data-kelas');
            const rSearch = row.getAttribute('data-search');
            const matchKelas = (kls === '' || rKelas === kls);
            const matchSearch = (q === '' || rSearch.includes(q));
            row.style.display = (matchKelas && matchSearch) ? '' : 'none';
        });
    }

    function toggleSemuaManual(master) {
        const rows = document.querySelectorAll('.row-siswa-manual');
        rows.forEach(row => {
            if (row.style.display !== 'none') {
                const chk = row.querySelector('.chk-siswa-manual');
                if (chk) chk.checked = master.checked;
            }
        });
        hitungTercentang();
    }

    function hitungTercentang() {
        const checked = document.querySelectorAll('.chk-siswa-manual:checked').length;
        document.getElementById('jumlah_tercentang').textContent = checked;
    }

    function openModalEditRuangan(data) {
        document.getElementById('edit_id_ruangan').value = data.id;
        document.getElementById('edit_kode_ruang').value = data.kode_ruang || '';
        document.getElementById('edit_nama_ruang').value = data.nama_ruang || '';
        document.getElementById('edit_kapasitas').value = data.kapasitas || 30;
        document.getElementById('edit_lokasi').value = data.lokasi || '';
        document.getElementById('edit_status').value = data.status || 'Aktif';
        $('#modalEditRuangan').modal('show');
    }

    function openModalPesertaRuang(idRuangan, namaRuangan, listPeserta) {
        document.getElementById('judul_modal_peserta').textContent = namaRuangan;
        document.getElementById('btn_cetak_dalam_modal').href = `cbt_cetak_ruangan.php?id_ruangan=${idRuangan}&sesi=${encodeURIComponent(sesiSaatIni)}`;

        const btnKosongkan = document.getElementById('btn_kosongkan_ruangan');
        btnKosongkan.onclick = () => {
            Swal.fire({
                title: 'Kosongkan Ruangan?',
                text: `Semua peserta di ${namaRuangan} (${sesiSaatIni}) akan dikeluarkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Kosongkan!',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal2-popup-lux'
                }
            }).then((res) => {
                if (res.isConfirmed) {
                    document.getElementById('kosongkan_id_ruangan').value = idRuangan;
                    document.getElementById('formKosongkanRuangan').submit();
                }
            });
        };

        const tbody = document.getElementById('tbody_peserta_ruang');
        tbody.innerHTML = '';

        if (!listPeserta || listPeserta.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada siswa yang di-plot ke ruangan ini pada ${sesiSaatIni}.</td></tr>`;
        } else {
            listPeserta.forEach(p => {
                let optionsHtml = '';
                daftarRuanganAktif.forEach(r => {
                    const selected = (parseInt(r.id) === parseInt(idRuangan)) ? 'selected' : '';
                    optionsHtml += `<option value="${r.id}" ${selected}>${r.kode_ruang} - ${r.nama_ruang}</option>`;
                });

                const infoKode = p.kode_peserta ? `<br><small class="text-primary font-weight-bold">${p.kode_peserta}</small>` : '';

                tbody.innerHTML += `
                    <tr>
                        <td class="pl-2 font-weight-bold text-primary">${String(p.no_kursi).padStart(2, '0')}</td>
                        <td>${p.nis_siswa}${infoKode}</td>
                        <td class="font-weight-bold text-dark">${p.nama_siswa}</td>
                        <td><span class="badge badge-light border">${p.nama_kelas}</span></td>
                        <td>
                            <form action="cbt_ruangan.php?sesi=${encodeURIComponent(sesiSaatIni)}" method="POST" class="d-flex align-items-center" style="gap: 4px;">
                                <input type="hidden" name="action" value="pindah_siswa">
                                <input type="hidden" name="id_plot" value="${p.id_plot}">
                                <input type="hidden" name="sesi_plot" value="${sesiSaatIni}">
                                <select name="id_ruang_baru" class="form-control form-control-sm" style="font-size: 11px; height: 28px; border-radius: 6px;">
                                    ${optionsHtml}
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary" style="height: 28px; font-size: 10.5px; border-radius: 6px;">Pindah</button>
                            </form>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger" style="height: 28px; font-size: 10.5px; border-radius: 6px;" onclick="hapusPesertaPlot(${p.id_plot})">
                                <i class="fi fi-rr-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
        }

        $('#modalPesertaRuang').modal('show');
    }

    function hapusPesertaPlot(idPlot) {
        document.getElementById('hapus_id_plot').value = idPlot;
        document.getElementById('formHapusPesertaPlot').submit();
    }

    function hapusRuangan(idRuangan, namaRuangan) {
        if (idRuangan) {
            Swal.fire({
                title: 'Hapus Ruangan CBT?',
                text: "Ruangan " + namaRuangan + " beserta plotting siswanya akan dihapus.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal2-popup-lux'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('hapus_id_ruangan').value = idRuangan;
                    document.getElementById('formHapusRuangan').submit();
                }
            });
        }
    }
</script>

<?php include '../../includes/footer.php'; ?>