<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. PATH CONFIG & KONEKSI
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Khusus Akses Login Siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$id_user_session = (int)($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);
$id_ujian        = (int)($_GET['id'] ?? $_POST['id_ujian'] ?? 0);

if ($id_ujian <= 0) {
    header("Location: cbt_ruang_ujian.php");
    exit;
}

// --- 2. AMBIL DATA SISWA ---
$sql_siswa = "SELECT s.*, k.nama_kelas 
              FROM siswa s 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              WHERE s.id = '$id_user_session' LIMIT 1";
$q_siswa = mysqli_query($conn, $sql_siswa);
$d_siswa = ($q_siswa && mysqli_num_rows($q_siswa) > 0) ? mysqli_fetch_assoc($q_siswa) : null;

$nis_siswa      = $d_siswa['nis'] ?? $_SESSION['nis'] ?? '-';
$nisn_siswa     = $d_siswa['nisn'] ?? $_SESSION['nisn'] ?? $nis_siswa;
$nama_siswa_fix = !empty($d_siswa['nama']) ? ucwords(strtolower(trim($d_siswa['nama']))) : ($_SESSION['nama'] ?? 'Peserta CBT');
$nama_kelas     = $d_siswa['nama_kelas'] ?? 'Kelas Siswa';

$nis_siswa_esc  = mysqli_real_escape_string($conn, $nis_siswa);
$nisn_siswa_esc = mysqli_real_escape_string($conn, $nisn_siswa);

// Deteksi kolom akses_ujian_siswa (nis / nisn)
$cols_akses = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM akses_ujian_siswa");
if ($q_cols) {
    while ($c = mysqli_fetch_assoc($q_cols)) {
        $cols_akses[] = $c['Field'];
    }
}
$cond_akses = [];
if (in_array('nis', $cols_akses)) {
    $cond_akses[] = "(aus.nis != '' AND (aus.nis = '$nis_siswa_esc' OR aus.nis = '$nisn_siswa_esc' OR aus.nis = '$id_user_session'))";
}
if (in_array('nisn', $cols_akses)) {
    $cond_akses[] = "(aus.nisn != '' AND (aus.nisn = '$nis_siswa_esc' OR aus.nisn = '$nisn_siswa_esc' OR aus.nisn = '$id_user_session'))";
}
$where_akses_sql = !empty($cond_akses) ? implode(' OR ', $cond_akses) : "aus.nis = '$nis_siswa_esc'";

// --- 3. AMBIL DATA UJIAN, CEK AKSES & CEK JADWAL ---
$q_uj = mysqli_query($conn, "SELECT u.*,
                             COALESCE((
                                 SELECT is_active 
                                 FROM akses_ujian_siswa aus 
                                 WHERE aus.id_ujian = u.id_ujian 
                                   AND ($where_akses_sql) 
                                 ORDER BY aus.id DESC LIMIT 1
                             ), 0) AS is_act
                             FROM ujian u WHERE u.id_ujian = '$id_ujian' LIMIT 1");
$uj   = ($q_uj && mysqli_num_rows($q_uj) > 0) ? mysqli_fetch_assoc($q_uj) : null;

if (!$uj) {
    $_SESSION['gagal'] = "Ujian tidak ditemukan!";
    header("Location: cbt_ruang_ujian.php");
    exit;
}

if ((int)$uj['is_act'] !== 1) {
    $_SESSION['gagal'] = "Akses ujian Anda dinonaktifkan oleh Proktor!";
    header("Location: cbt_ruang_ujian.php");
    exit;
}

// Proteksi Jadwal Ujian (Tanggal & Jam Mulai - Selesai)
$tgl_uj_db = trim($uj['tanggal_ujian'] ?? '');
$jam_m_db  = trim($uj['jam_mulai'] ?? '');
$jam_s_db  = trim($uj['jam_selesai'] ?? '');
$now_ts    = time();

if (!empty($tgl_uj_db) && !empty($jam_m_db)) {
    $ts_mulai_uj = strtotime("$tgl_uj_db $jam_m_db");
    if ($now_ts < $ts_mulai_uj && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['gagal'] = "Jadwal ujian belum dimulai!";
        header("Location: cbt_ruang_ujian.php");
        exit;
    }
}

if (!empty($tgl_uj_db) && !empty($jam_s_db)) {
    $ts_selesai_uj = strtotime("$tgl_uj_db $jam_s_db");
    if ($now_ts > ($ts_selesai_uj + 60)) {
        $_SESSION['gagal'] = "Waktu jadwal ujian telah berakhir!";
        header("Location: cbt_ruang_ujian.php");
        exit;
    }
}

$judul_ujian = $uj['judul_ujian'] ?? 'Pelaksanaan Ujian CBT';
$mapel_ujian = $uj['mapel'] ?? 'Mata Pelajaran';
$durasi_mnt  = (int)($uj['durasi'] ?? 60);

// --- 4. CEK / CATAT STATUS PENGERJAAN DI `nilai_ujian` ---
$where_peserta_nilai = "(
    nisn = '$nis_siswa_esc' 
    OR nisn = '$nisn_siswa_esc' 
    OR nisn = '$id_user_session'
    OR TRIM(LEADING '0' FROM nisn) = TRIM(LEADING '0' FROM '$nis_siswa_esc')
    OR TRIM(LEADING '0' FROM nisn) = TRIM(LEADING '0' FROM '$nisn_siswa_esc')
)";

$q_cek_nilai = mysqli_query($conn, "SELECT * FROM nilai_ujian 
                                    WHERE id_ujian = '$id_ujian' 
                                    AND $where_peserta_nilai 
                                    ORDER BY id_nilai DESC LIMIT 1");
$d_nilai = ($q_cek_nilai && mysqli_num_rows($q_cek_nilai) > 0) ? mysqli_fetch_assoc($q_cek_nilai) : null;

if ($d_nilai) {
    $status_siswa = strtolower(trim($d_nilai['status'] ?? ''));
    if (in_array($status_siswa, ['selesai', 'test selesai', 'sudah mengerjakan', 'finish', 'completed', '1'])) {
        $_SESSION['gagal'] = "Anda sudah menyelesaikan ujian ini!";
        header("Location: cbt_ruang_ujian.php");
        exit;
    }
    $waktu_mulai = !empty($d_nilai['waktu_mulai']) ? $d_nilai['waktu_mulai'] : date('Y-m-d H:i:s');
} else {
    $waktu_mulai = date('Y-m-d H:i:s');
    mysqli_query($conn, "INSERT INTO nilai_ujian (id_ujian, nisn, waktu_mulai, status) VALUES ('$id_ujian', '$nis_siswa_esc', '$waktu_mulai', 'Sedang Mengerjakan')");
}

// Hitung Sisa Waktu Ujian (dalam Detik, mempertimbangkan batas jam_selesai jadwal jika ada)
$waktu_selesai_target = strtotime($waktu_mulai) + ($durasi_mnt * 60);
if (!empty($tgl_uj_db) && !empty($jam_s_db)) {
    $ts_jadwal_end = strtotime("$tgl_uj_db $jam_s_db");
    if ($ts_jadwal_end > 0 && $ts_jadwal_end < $waktu_selesai_target) {
        $waktu_selesai_target = $ts_jadwal_end;
    }
}
$sisa_detik = $waktu_selesai_target - time();

if ($sisa_detik <= 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $waktu_now = date('Y-m-d H:i:s');
    mysqli_query($conn, "UPDATE nilai_ujian SET status = 'Selesai', waktu_selesai = '$waktu_now' 
                         WHERE id_ujian = '$id_ujian' AND $where_peserta_nilai");
    mysqli_query($conn, "UPDATE session_login_siswa SET status_session = 'logout' 
                         WHERE id_ujian = '$id_ujian' AND $where_peserta_nilai");
    $_SESSION['gagal'] = "Waktu ujian telah habis!";
    header("Location: cbt_ruang_ujian.php");
    exit;
}

// --- 5. AMBIL SOAL DARI TABEL `soal` ---
$q_soal = mysqli_query($conn, "SELECT * FROM soal WHERE id_ujian = '$id_ujian' ORDER BY id_soal ASC");
$list_soal = [];
if ($q_soal) {
    while ($r = mysqli_fetch_assoc($q_soal)) {
        $list_soal[] = $r;
    }
}
$total_soal = count($list_soal);

if ($total_soal == 0) {
    $_SESSION['gagal'] = "Belum ada soal untuk ujian ini!";
    header("Location: cbt_ruang_ujian.php");
    exit;
}

// --- FUNGSI PENILAIAN ESSAI CERDAS (STOPWORDS + COSINE SIMILARITY + KEYWORD RECALL) ---
function hitungSkorEssaiCerdas(string $jawaban_siswa, string $kunci_jawaban): float
{
    $jwb_raw   = trim($jawaban_siswa);
    $kunci_raw = trim($kunci_jawaban);

    if ($jwb_raw === '' || $kunci_raw === '') {
        return 0.0;
    }

    $clean_jwb   = strtolower(preg_replace('/[^a-z0-9\s]/i', ' ', $jwb_raw));
    $clean_kunci = strtolower(preg_replace('/[^a-z0-9\s]/i', ' ', $kunci_raw));

    $stopwords = [
        'yang',
        'dan',
        'di',
        'ke',
        'dari',
        'pada',
        'dalam',
        'untuk',
        'dengan',
        'adalah',
        'ialah',
        'yaitu',
        'yakni',
        'merupakan',
        'sebagai',
        'oleh',
        'karena',
        'sebab',
        'jika',
        'bila',
        'kalau',
        'maka',
        'atau',
        'serta',
        'tetapi',
        'tapi',
        'namun',
        'ini',
        'itu',
        'tersebut',
        'suatu',
        'sebuah',
        'para',
        'hal',
        'cara',
        'dapat',
        'bisa',
        'akan',
        'telah',
        'sudah',
        'sedang',
        'harus',
        'wajib',
        'lebih',
        'sangat',
        'ada',
        'tidak',
        'bukan',
        'juga',
        'lagi',
        'hanya',
        'saja',
        'secara',
        'antara'
    ];

    $tokenize = function (string $text) use ($stopwords): array {
        $words = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $filtered = [];
        foreach ($words as $w) {
            if (strlen($w) > 1 && !in_array($w, $stopwords, true)) {
                $filtered[] = $w;
            }
        }
        return $filtered;
    };

    $tokens_jwb   = $tokenize($clean_jwb);
    $tokens_kunci = $tokenize($clean_kunci);

    if (empty($tokens_kunci)) {
        $tokens_kunci = preg_split('/\s+/', trim($clean_kunci), -1, PREG_SPLIT_NO_EMPTY);
    }
    if (empty($tokens_jwb)) {
        return 0.0;
    }

    $tf_jwb   = array_count_values($tokens_jwb);
    $tf_kunci = array_count_values($tokens_kunci);
    $vocab    = array_unique(array_merge(array_keys($tf_jwb), array_keys($tf_kunci)));

    $dot_product = 0.0;
    $norm_jwb    = 0.0;
    $norm_kunci  = 0.0;

    foreach ($vocab as $term) {
        $v1 = $tf_jwb[$term] ?? 0;
        $v2 = $tf_kunci[$term] ?? 0;
        $dot_product += ($v1 * $v2);
        $norm_jwb    += ($v1 * $v1);
        $norm_kunci  += ($v2 * $v2);
    }

    $cosine = ($norm_jwb > 0 && $norm_kunci > 0)
        ? ($dot_product / (sqrt($norm_jwb) * sqrt($norm_kunci)))
        : 0.0;

    $unique_kunci = array_keys($tf_kunci);
    $matched_keys = 0;
    foreach ($unique_kunci as $kw) {
        if (isset($tf_jwb[$kw])) {
            $matched_keys++;
        } else {
            foreach (array_keys($tf_jwb) as $jw) {
                if (strlen($kw) >= 5 && levenshtein($kw, $jw) <= 1) {
                    $matched_keys += 0.85;
                    break;
                }
            }
        }
    }
    $keyword_recall = count($unique_kunci) > 0 ? ($matched_keys / count($unique_kunci)) : 0.0;

    $raw_score = (($keyword_recall * 0.60) + ($cosine * 0.40)) * 100;

    $ratio_panjang = count($tokens_jwb) / max(1, count($tokens_kunci));
    if ($ratio_panjang < 0.4) {
        $raw_score *= ($ratio_panjang / 0.4);
    }

    if ($raw_score < 25) {
        return 0.0;
    }
    if ($raw_score >= 88) {
        return 100.0;
    }

    return round(min(100, $raw_score), 2);
}

// --- 6. PROSES SUBMIT JAWABAN AKHIR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['btn_selesai_final']) || isset($_POST['is_auto_submit_violation']))) {
    $jawaban_pg    = $_POST['jawaban_pg'] ?? [];
    $jawaban_essai = $_POST['jawaban_essai'] ?? [];
    $is_violation  = (isset($_POST['is_auto_submit_violation']) && $_POST['is_auto_submit_violation'] === '1');

    $total_bobot_pg  = 0;
    $jumlah_soal_pg  = 0;
    $jumlah_benar    = 0;
    $jumlah_salah    = 0;

    $total_similarity_essai = 0;
    $jumlah_soal_essai      = 0;

    foreach ($list_soal as $soal_item) {
        $id_soal_curr  = (int)$soal_item['id_soal'];
        $jenis_soal    = strtolower(trim($soal_item['jenis'] ?? 'pg'));
        $kunci_jawaban = trim($soal_item['kunci'] ?? '');

        $is_essai = ($jenis_soal === 'essai' || $jenis_soal === 'essay' || $jenis_soal === 'uraian');

        if ($is_essai) {
            $input_jwb     = trim($jawaban_essai[$id_soal_curr] ?? '');
            $input_jwb_esc = mysqli_real_escape_string($conn, $input_jwb);
            $jumlah_soal_essai++;

            $similarity = hitungSkorEssaiCerdas($input_jwb, $kunci_jawaban);

            $total_similarity_essai += $similarity;
            $nilai_soal     = $is_violation ? 0 : $similarity;
            $status_koreksi = 'selesai';
        } else {
            $input_jwb      = strtoupper(trim($jawaban_pg[$id_soal_curr] ?? ''));
            $input_jwb_esc  = mysqli_real_escape_string($conn, $input_jwb);
            $kunci_pg       = strtoupper($kunci_jawaban);
            $jumlah_soal_pg++;

            if (!empty($input_jwb) && $input_jwb === $kunci_pg) {
                $nilai_soal = $is_violation ? 0 : 100;
                $total_bobot_pg += 100;
                $jumlah_benar++;
            } else {
                $nilai_soal = 0;
                $jumlah_salah++;
            }
            $status_koreksi = 'selesai';
            $similarity     = 0;
        }

        mysqli_query($conn, "DELETE FROM jawaban_siswa WHERE id_ujian = '$id_ujian' AND id_soal = '$id_soal_curr' AND $where_peserta_nilai");

        $sql_simpan_jwb = "INSERT INTO jawaban_siswa 
                          (id_ujian, id_soal, nisn, jawaban_siswa, similarity_score, nilai_soal, status_koreksi, created_at) 
                          VALUES 
                          ('$id_ujian', '$id_soal_curr', '$nis_siswa_esc', '$input_jwb_esc', '$similarity', '$nilai_soal', '$status_koreksi', NOW())";
        mysqli_query($conn, $sql_simpan_jwb);
    }

    if ($is_violation) {
        $jumlah_benar         = 0;
        $jumlah_salah         = $jumlah_soal_pg;
        $nilai_akhir_pg       = 0;
        $total_nilai_essai    = 0;
        $nilai_akhir_gabungan = 0;
    } else {
        $nilai_akhir_pg = ($jumlah_soal_pg > 0) ? round($total_bobot_pg / $jumlah_soal_pg, 2) : 0;
        $total_nilai_essai = ($jumlah_soal_essai > 0) ? round($total_similarity_essai / $jumlah_soal_essai, 2) : 0;

        if ($jumlah_soal_pg > 0 && $jumlah_soal_essai > 0) {
            $nilai_akhir_gabungan = round(($nilai_akhir_pg + $total_nilai_essai) / 2, 2);
        } elseif ($jumlah_soal_essai > 0) {
            $nilai_akhir_gabungan = $total_nilai_essai;
        } else {
            $nilai_akhir_gabungan = $nilai_akhir_pg;
        }
    }

    $waktu_selesai = date('Y-m-d H:i:s');

    $q_update_nilai = "UPDATE nilai_ujian 
                        SET status = 'Selesai', 
                            waktu_selesai = '$waktu_selesai',
                            jumlah_benar_pg = '$jumlah_benar',
                            jumlah_salah_pg = '$jumlah_salah',
                            total_nilai_pg = '$nilai_akhir_pg',
                            total_nilai_essai = '$total_nilai_essai',
                            nilai_akhir = '$nilai_akhir_gabungan' 
                        WHERE id_ujian = '$id_ujian' 
                        AND $where_peserta_nilai";
    mysqli_query($conn, $q_update_nilai);

    mysqli_query($conn, "UPDATE session_login_siswa SET status_session = 'logout' 
                         WHERE id_ujian = '$id_ujian' 
                         AND $where_peserta_nilai");

    if ($is_violation) {
        $_SESSION['gagal'] = "Anda didiskualifikasi karena melanggar aturan tes (Keluar/Pindah Tab > 5x). Nilai ujian Anda otomatis ditetapkan menjadi 0.";
    } else {
        $_SESSION['sukses'] = "Selamat! Jawaban ujian Anda berhasil tersimpan.";
    }
    header("Location: cbt_ruang_ujian.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lembar Ujian CBT | <?= htmlspecialchars($judul_ujian) ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
            user-select: none;
        }

        body {
            background: #F4F7FE;
            color: #1B2559;
            padding-bottom: 30px;
        }

        /* STYLING SWEETALERT2 LUX GLOBAL */
        .swal2-popup-lux-confirm {
            width: 390px !important;
            max-width: 90vw !important;
            border-radius: 18px !important;
            padding: 28px 24px 24px 24px !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12) !important;
        }

        .swal2-popup-lux-confirm .swal2-title {
            font-size: 16px !important;
            font-weight: 700 !important;
            color: #1E293B !important;
            margin-top: 12px !important;
            margin-bottom: 2px !important;
        }

        .swal2-popup-lux-confirm .swal2-html-container {
            font-size: 13.5px !important;
            color: #64748B !important;
            font-weight: 500 !important;
            margin: 8px 0 22px 0 !important;
            line-height: 1.45 !important;
        }

        .swal2-popup-lux-confirm .swal2-actions {
            display: flex !important;
            gap: 12px !important;
            width: 100% !important;
            margin-top: 10px !important;
            justify-content: center !important;
        }

        .swal2-confirm-lux-btn {
            background: #10B981 !important;
            color: #FFFFFF !important;
            border-radius: 10px !important;
            padding: 10px 20px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            border: none !important;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important;
            transition: all 0.2s ease !important;
            cursor: pointer;
            flex: 1;
        }

        .swal2-confirm-lux-btn:hover {
            background: #059669 !important;
            transform: translateY(-1px) !important;
        }

        .swal2-cancel-lux-btn {
            background: #F1F5F9 !important;
            color: #475569 !important;
            border-radius: 10px !important;
            padding: 10px 20px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            border: 1px solid #CBD5E1 !important;
            transition: all 0.2s ease !important;
            cursor: pointer;
            flex: 1;
        }

        .swal2-cancel-lux-btn:hover {
            background: #E2E8F0 !important;
            color: #1E293B !important;
        }

        .swal2-popup-lux-warning {
            width: 380px !important;
            max-width: 90vw !important;
            border-radius: 18px !important;
            padding: 28px 24px 24px 24px !important;
            box-shadow: 0 10px 30px rgba(245, 158, 11, 0.12) !important;
        }

        .swal2-popup-lux-warning .swal2-title {
            font-size: 16px !important;
            font-weight: 700 !important;
            color: #F59E0B !important;
            margin-top: 14px !important;
            margin-bottom: 2px !important;
        }

        .swal2-popup-lux-warning .swal2-html-container {
            font-size: 13.5px !important;
            color: #4B5563 !important;
            font-weight: 500 !important;
            margin: 8px 0 22px 0 !important;
            line-height: 1.45 !important;
        }

        .swal2-confirm-lux-warning {
            background: #F59E0B !important;
            color: #FFFFFF !important;
            border-radius: 10px !important;
            padding: 10px 36px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            border: none !important;
            box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35) !important;
            transition: all 0.2s ease !important;
            outline: none !important;
            cursor: pointer;
        }

        .swal2-popup-lux-loading {
            width: 350px !important;
            max-width: 90vw !important;
            border-radius: 20px !important;
            padding: 30px 24px 28px 24px !important;
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.15) !important;
            border: 1px solid #E2E8F0 !important;
        }

        .swal2-popup-lux-loading .swal2-title {
            font-size: 16px !important;
            font-weight: 700 !important;
            color: #1E293B !important;
            margin-top: 10px !important;
            margin-bottom: 4px !important;
        }

        .swal2-popup-lux-loading .swal2-html-container {
            font-size: 12.5px !important;
            color: #64748B !important;
            font-weight: 500 !important;
            margin: 4px 0 0 0 !important;
            line-height: 1.5 !important;
        }

        .swal2-popup-lux-loading .swal2-loader {
            border-color: #10B981 transparent #10B981 transparent !important;
            width: 2.6em !important;
            height: 2.6em !important;
            border-width: 0.28em !important;
        }

        .cbt-header-bar {
            background: #2563EB;
            color: white;
            padding: 16px 24px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .timer-box {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            padding: 6px 14px;
            font-weight: 800;
            font-size: 16px;
            letter-spacing: 1px;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .timer-box.timer-danger {
            background: #EF4444;
            border-color: #FCA5A5;
            animation: pulseTimer 1s infinite;
        }

        @keyframes pulseTimer {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.04);
            }
        }

        .card-soal-box {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            position: relative;
            min-height: 480px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .wm-card-soal-icon {
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 140px;
            color: rgba(37, 99, 235, 0.04);
            transform: rotate(-10deg);
            pointer-events: none;
            z-index: 0;
        }

        .soal-text-content {
            font-size: 15px;
            line-height: 1.7;
            color: #0F172A;
            font-weight: 500;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .option-item {
            border: 2px solid #E2E8F0;
            border-radius: 14px;
            padding: 12px 16px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            background: #F8FAFC;
            position: relative;
            z-index: 1;
        }

        .option-item:hover {
            border-color: #93C5FD;
            background: #EFF6FF;
        }

        .option-item.selected {
            border-color: #2563EB;
            background: #EFF6FF;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
        }

        .option-badge {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: white;
            border: 1px solid #CBD5E1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            color: #334155;
            flex-shrink: 0;
        }

        .option-item.selected .option-badge {
            background: #2563EB;
            color: white;
            border-color: #2563EB;
        }

        .textarea-essai {
            background: #F8FAFC;
            border: 2px solid #E2E8F0;
            border-radius: 16px;
            padding: 16px;
            font-size: 14px;
            color: #0F172A;
            width: 100%;
            min-height: 180px;
            transition: all 0.2s ease;
            position: relative;
            z-index: 1;
            user-select: text !important;
        }

        .textarea-essai:focus {
            background: white;
            border-color: #2563EB;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .card-nav-box {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
        }

        .grid-no-soal {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 6px !important;
            max-height: 320px;
            overflow-y: auto;
            padding-right: 4px;
        }

        .btn-no-soal {
            width: 32px !important;
            height: 32px !important;
            border-radius: 8px !important;
            border: 1px solid #CBD5E1 !important;
            background: #F8FAFC;
            color: #334155;
            font-weight: 700 !important;
            font-size: 11px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer;
            transition: all 0.2s ease !important;
            padding: 0 !important;
            flex-shrink: 0 !important;
        }

        .btn-no-soal:hover {
            background: #E2E8F0 !important;
        }

        .btn-no-soal.active {
            border-color: #2563EB !important;
            background: #2563EB !important;
            color: white !important;
            box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3) !important;
        }

        .btn-no-soal.answered {
            background: #10B981 !important;
            color: white !important;
            border-color: #10B981 !important;
        }

        .btn-no-soal.doubt {
            background: #F59E0B !important;
            color: white !important;
            border-color: #F59E0B !important;
        }

        .btn-nav-action {
            border-radius: 12px;
            font-weight: 700;
            font-size: 13px;
            padding: 10px 18px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-prev {
            background: #E2E8F0;
            color: #334155;
        }

        .btn-prev:hover {
            background: #CBD5E1;
        }

        .btn-next {
            background: #2563EB;
            color: white;
        }

        .btn-next:hover {
            background: #1D4ED8;
        }

        .btn-finish {
            background: #10B981;
            color: white;
        }

        .btn-finish:hover {
            background: #059669;
        }

        .box-ragu {
            background: #FEF3C7;
            border: 1px solid #FDE047;
            padding: 8px 14px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #92400E;
            cursor: pointer;
        }

        @media (max-width: 991px) {
            .cbt-header-bar {
                padding: 12px 16px;
            }

            .flex-mobile-reverse {
                display: flex;
                flex-direction: column-reverse;
            }

            .card-soal-box {
                padding: 16px;
                min-height: auto;
            }

            .grid-no-soal {
                gap: 6px !important;
                justify-content: flex-start !important;
            }

            .btn-no-soal {
                width: 30px !important;
                height: 30px !important;
                font-size: 10.5px !important;
            }
        }
    </style>
</head>

<body>

    <div class="cbt-header-bar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <div>
                <small class="text-white-50 font-weight-bold d-block" style="font-size: 10px; text-transform: uppercase;"><?= htmlspecialchars($mapel_ujian) ?></small>
                <h6 class="font-weight-bold mb-0 text-white" style="font-size: 15px;"><?= htmlspecialchars($judul_ujian) ?></h6>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="timer-box" id="timerBoxWrapper">
                <i class="fi fi-rr-clock"></i>
                <span id="timerDisplay">00:00:00</span>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4 px-md-4">
        <form id="formUjianCBT" action="cbt_lembar_ujian.php?id=<?= $id_ujian ?>" method="POST">
            <input type="hidden" name="id_ujian" value="<?= $id_ujian ?>">
            <input type="hidden" name="is_auto_submit_violation" id="inputAutoSubmitViolation" value="0" disabled>

            <div class="row flex-mobile-reverse">
                <div class="col-lg-8 mb-4">
                    <div class="card-soal-box">
                        <i class="fi fi-rr-document-signed wm-card-soal-icon"></i>

                        <div>
                            <div class="d-flex align-items-center justify-content-between pb-3 border-bottom mb-3" style="position: relative; z-index: 1;">
                                <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
                                    <span class="badge badge-primary px-3 py-2 font-weight-bold" style="border-radius: 50px; font-size: 12px;">
                                        SOAL NO. <span id="currentNoText">1</span> dari <?= $total_soal ?>
                                    </span>
                                    <span id="badgeJenisSoal" class="badge badge-secondary px-3 py-2 font-weight-bold" style="border-radius: 50px; font-size: 11px;">
                                        PILIHAN GANDA
                                    </span>
                                </div>

                                <label class="box-ragu mb-0">
                                    <input type="checkbox" id="checkRagu" onchange="toggleRaguRagu()">
                                    <span><i class="fi fi-rr-flag"></i> Ragu - Ragu</span>
                                </label>
                            </div>

                            <?php foreach ($list_soal as $index => $s):
                                $no = $index + 1;
                                $jenis = strtolower(trim($s['jenis'] ?? 'pg'));
                                $is_essai = ($jenis === 'essai' || $jenis === 'essay' || $jenis === 'uraian');
                            ?>
                                <div class="soal-item-wrapper" id="soalBox_<?= $no ?>" data-id-soal="<?= (int)$s['id_soal'] ?>" data-jenis="<?= $is_essai ? 'ESSAI' : 'PILIHAN GANDA' ?>" style="<?= $no === 1 ? '' : 'display: none;' ?>">
                                    <div class="soal-text-content">
                                        <?= $s['soal'] ?>
                                    </div>

                                    <?php if ($is_essai): ?>
                                        <div class="form-group mt-3 position-relative" style="z-index: 1;">
                                            <label class="font-weight-bold text-muted small mb-2"><i class="fi fi-rr-edit mr-1 text-primary"></i> Tuliskan Jawaban Uraian Anda:</label>
                                            <textarea name="jawaban_essai[<?= $s['id_soal'] ?>]" id="essaiInput_<?= $no ?>" class="textarea-essai" placeholder="Ketik jawaban lengkap Anda di sini..." oninput="handleEssaiInput(<?= $no ?>, this)"></textarea>
                                        </div>
                                    <?php else: ?>
                                        <div class="options-group">
                                            <?php
                                            $opsi_list = [
                                                'a' => $s['pg_a'] ?? '',
                                                'b' => $s['pg_b'] ?? '',
                                                'c' => $s['pg_c'] ?? '',
                                                'd' => $s['pg_d'] ?? '',
                                                'e' => $s['pg_e'] ?? ''
                                            ];
                                            foreach ($opsi_list as $key => $val):
                                                if (empty(trim($val))) continue;
                                                $key_upper = strtoupper($key);
                                            ?>
                                                <div class="option-item" data-opt="<?= $key_upper ?>" onclick="selectOption(<?= $no ?>, '<?= $key_upper ?>', this)">
                                                    <div class="option-badge"><?= $key_upper ?></div>
                                                    <div class="flex-grow-1 font-weight-normal text-dark" style="font-size: 13.5px;"><?= $val ?></div>
                                                    <input type="radio" name="jawaban_pg[<?= $s['id_soal'] ?>]" value="<?= $key_upper ?>" class="d-none radio-jawaban-<?= $no ?>">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-4" style="position: relative; z-index: 1;">
                            <button type="button" class="btn-nav-action btn-prev" id="btnPrev" onclick="navigateSoal(-1)" disabled>
                                <i class="fi fi-rr-angle-left"></i> Sebelum
                            </button>

                            <button type="button" class="btn-nav-action btn-next" id="btnNext" onclick="navigateSoal(1)">
                                Berikutnya <i class="fi fi-rr-angle-right"></i>
                            </button>

                            <button type="button" class="btn-nav-action btn-finish d-none" id="btnFinish" onclick="confirmSelesai()">
                                <i class="fi fi-rr-check-circle"></i> Selesai Ujian
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 mb-4">
                    <div class="card-nav-box mb-3">
                        <div class="d-flex align-items-center">
                            <div class="icon-box-blue mr-3" style="width: 44px; height: 44px; border-radius: 12px; background: #EFF6FF; color: #2563EB; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                <i class="fi fi-rr-user"></i>
                            </div>
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark" style="font-size: 14px;"><?= htmlspecialchars($nama_siswa_fix) ?></h6>
                                <small class="text-muted font-weight-bold" style="font-size: 11px;">NIS: <?= htmlspecialchars($nis_siswa) ?> | <?= htmlspecialchars($nama_kelas) ?></small>
                            </div>
                        </div>
                    </div>

                    <div class="card-nav-box">
                        <h6 class="font-weight-bold mb-3 text-dark d-flex align-items-center justify-content-between" style="font-size: 13px;">
                            <span><i class="fi fi-rr-apps mr-1 text-primary"></i> NAVIGASI SOAL</span>
                            <span class="badge badge-light border text-muted font-weight-normal"><?= $total_soal ?> Soal</span>
                        </h6>

                        <div class="grid-no-soal mb-3">
                            <?php for ($i = 1; $i <= $total_soal; $i++): ?>
                                <button type="button" class="btn-no-soal <?= $i === 1 ? 'active' : '' ?>" id="btnNav_<?= $i ?>" onclick="jumpToSoal(<?= $i ?>)">
                                    <?= $i ?>
                                </button>
                            <?php endfor; ?>
                        </div>

                        <div class="border-top pt-3" style="font-size: 10px;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span><span class="badge badge-success px-2 py-1 mr-1"> </span> Sudah Dijawab</span>
                                <span><span class="badge badge-warning text-white px-2 py-1 mr-1"> </span> Ragu-ragu</span>
                            </div>
                            <div class="d-flex align-items-center justify-content-between">
                                <span><span class="badge badge-primary px-2 py-1 mr-1"> </span> Posisi Aktif</span>
                                <span><span class="badge badge-secondary px-2 py-1 mr-1"> </span> Belum Dijawab</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" name="btn_selesai_final" id="btnSubmitFinal" class="d-none"></button>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        let totalSoal = <?= $total_soal ?>;
        let currentNo = 1;
        let sisaDetik = <?= max(0, $sisa_detik) ?>;
        let raguState = {};
        let answeredState = {};

        const STORAGE_KEY = 'cbt_autosave_u<?= $id_ujian ?>_s<?= $id_user_session ?>';

        function saveDraftToLocal() {
            try {
                let draft = {
                    pg: {},
                    essai: {},
                    ragu: raguState
                };
                for (let i = 1; i <= totalSoal; i++) {
                    let box = document.getElementById(`soalBox_${i}`);
                    if (!box) continue;
                    let checkedRadio = box.querySelector('input[type="radio"]:checked');
                    if (checkedRadio) draft.pg[i] = checkedRadio.value;
                    let txtArea = box.querySelector('textarea');
                    if (txtArea && txtArea.value.trim() !== '') draft.essai[i] = txtArea.value;
                }
                localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
            } catch (e) {}
        }

        function restoreDraftFromLocal() {
            try {
                let raw = localStorage.getItem(STORAGE_KEY);
                if (!raw) return;
                let draft = JSON.parse(raw);

                if (draft.pg) {
                    Object.keys(draft.pg).forEach(noStr => {
                        let no = parseInt(noStr, 10);
                        let val = draft.pg[noStr];
                        let box = document.getElementById(`soalBox_${no}`);
                        if (box) {
                            let optEl = box.querySelector(`.option-item[data-opt="${val}"]`);
                            if (optEl) selectOption(no, val, optEl, true);
                        }
                    });
                }

                if (draft.essai) {
                    Object.keys(draft.essai).forEach(noStr => {
                        let no = parseInt(noStr, 10);
                        let txt = document.getElementById(`essaiInput_${no}`);
                        if (txt) {
                            txt.value = draft.essai[noStr];
                            answeredState[no] = txt.value.trim().length > 0;
                        }
                    });
                }

                if (draft.ragu) {
                    raguState = draft.ragu;
                }
            } catch (e) {}
        }

        function clearDraftLocal() {
            try {
                localStorage.removeItem(STORAGE_KEY);
            } catch (e) {}
        }

        function submitWithSpinner(isDisqualified = false) {
            isSubmitting = true;
            clearDraftLocal();
            Swal.fire({
                title: isDisqualified ? 'Memproses Diskualifikasi...' : 'Mengumpulkan Jawaban...',
                html: isDisqualified ?
                    '<span>Menghentikan sesi ujian & menetapkan nilai 0...</span>' :
                    '<span>Menyimpan lembar jawaban & memproses skor ujian...</span>',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                customClass: {
                    popup: 'swal2-popup-lux-loading'
                },
                didOpen: () => {
                    Swal.showLoading();
                    setTimeout(() => {
                        document.getElementById('btnSubmitFinal').click();
                    }, 700);
                }
            });
        }

        let violationCount = 0;
        const maxViolation = 5;
        let isSubmitting = false;
        let lastViolationTime = 0;

        function recordViolation(reason) {
            if (isSubmitting) return;

            const now = Date.now();
            if (now - lastViolationTime < 1000) return;
            lastViolationTime = now;

            violationCount++;
            let remaining = maxViolation - violationCount;

            if (violationCount >= maxViolation) {
                isSubmitting = true;
                Swal.fire({
                    icon: 'error',
                    title: 'Pelanggaran Maksimal!',
                    text: 'Anda telah keluar/pindah tab sebanyak 5x. Sesi ujian dihentikan dan nilai Anda otomatis ditetapkan menjadi 0.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    confirmButtonText: 'OK',
                    customClass: {
                        popup: 'swal2-popup-lux-warning',
                        confirmButton: 'swal2-confirm-lux-warning'
                    },
                    buttonsStyling: false
                }).then(() => {
                    const inputViolation = document.getElementById('inputAutoSubmitViolation');
                    inputViolation.disabled = false;
                    inputViolation.value = "1";
                    submitWithSpinner(true);
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan Pelanggaran!',
                    text: `Dilarang ${reason}! Pelanggaran ke-${violationCount} dari ${maxViolation}x. Jika mencapai 5x, nilai otomatis 0! Sisa kesempatan: ${remaining}x.`,
                    confirmButtonText: 'Saya Mengerti',
                    customClass: {
                        popup: 'swal2-popup-lux-warning',
                        confirmButton: 'swal2-confirm-lux-warning'
                    },
                    buttonsStyling: false
                });
            }
        }

        document.addEventListener("visibilitychange", () => {
            if (document.hidden) {
                recordViolation("membuka tab baru atau meninggalkan halaman ujian");
            }
        });

        window.addEventListener("blur", () => {
            recordViolation("berpindah ke aplikasi lain");
        });

        function startTimer() {
            const timerBoxEl = document.getElementById('timerBoxWrapper');
            let timer = setInterval(() => {
                if (sisaDetik <= 0) {
                    clearInterval(timer);
                    isSubmitting = true;
                    Swal.fire({
                        icon: 'warning',
                        title: 'Waktu Habis!',
                        text: 'Waktu ujian telah berakhir. Jawaban Anda otomatis dikumpulkan.',
                        allowOutsideClick: false,
                        confirmButtonText: 'OK',
                        customClass: {
                            popup: 'swal2-popup-lux-warning',
                            confirmButton: 'swal2-confirm-lux-warning'
                        },
                        buttonsStyling: false
                    }).then(() => {
                        submitWithSpinner(false);
                    });
                    return;
                }

                if (sisaDetik <= 300 && timerBoxEl) {
                    timerBoxEl.classList.add('timer-danger');
                }

                let hours = Math.floor(sisaDetik / 3600);
                let minutes = Math.floor((sisaDetik % 3600) / 60);
                let seconds = sisaDetik % 60;

                let hStr = hours < 10 ? "0" + hours : hours;
                let mStr = minutes < 10 ? "0" + minutes : minutes;
                let sStr = seconds < 10 ? "0" + seconds : seconds;

                document.getElementById('timerDisplay').innerText = `${hStr}:${mStr}:${sStr}`;
                sisaDetik--;
            }, 1000);
        }

        function showSoal(no) {
            document.querySelectorAll('.soal-item-wrapper').forEach(el => el.style.display = 'none');

            let activeBox = document.getElementById(`soalBox_${no}`);
            activeBox.style.display = 'block';

            let jenisText = activeBox.getAttribute('data-jenis') || 'PILIHAN GANDA';
            document.getElementById('badgeJenisSoal').innerText = jenisText;
            document.getElementById('currentNoText').innerText = no;

            document.getElementById('checkRagu').checked = !!raguState[no];

            document.getElementById('btnPrev').disabled = (no === 1);
            if (no === totalSoal) {
                document.getElementById('btnNext').classList.add('d-none');
                document.getElementById('btnFinish').classList.remove('d-none');
            } else {
                document.getElementById('btnNext').classList.remove('d-none');
                document.getElementById('btnFinish').classList.add('d-none');
            }

            updateNavGrid(no);
            currentNo = no;
        }

        function navigateSoal(step) {
            let target = currentNo + step;
            if (target >= 1 && target <= totalSoal) {
                showSoal(target);
            }
        }

        function jumpToSoal(no) {
            showSoal(no);
        }

        function selectOption(noSoal, val, element, skipSave = false) {
            let parentWrapper = document.getElementById(`soalBox_${noSoal}`);
            parentWrapper.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));

            element.classList.add('selected');
            let radio = element.querySelector(`input[type="radio"]`);
            if (radio) {
                radio.checked = true;
            }

            answeredState[noSoal] = true;
            updateNavGrid(currentNo);
            if (!skipSave) saveDraftToLocal();
        }

        function handleEssaiInput(noSoal, textarea) {
            if (textarea.value.trim().length > 0) {
                answeredState[noSoal] = true;
            } else {
                answeredState[noSoal] = false;
            }
            updateNavGrid(currentNo);
            saveDraftToLocal();
        }

        function toggleRaguRagu() {
            let isChecked = document.getElementById('checkRagu').checked;
            raguState[currentNo] = isChecked;
            updateNavGrid(currentNo);
            saveDraftToLocal();
        }

        function updateNavGrid(activeNo) {
            for (let i = 1; i <= totalSoal; i++) {
                let btn = document.getElementById(`btnNav_${i}`);
                btn.className = 'btn-no-soal';

                if (raguState[i]) {
                    btn.classList.add('doubt');
                } else if (answeredState[i]) {
                    btn.classList.add('answered');
                }

                if (i === activeNo) {
                    btn.classList.add('active');
                }
            }
        }

        function confirmSelesai() {
            let countAnswered = Object.values(answeredState).filter(Boolean).length;
            let unAnswered = totalSoal - countAnswered;

            Swal.fire({
                title: 'Selesaikan Ujian?',
                text: unAnswered > 0 ? `Masih ada ${unAnswered} soal yang belum dijawab.` : 'Anda yakin ingin mengumpulkan jawaban sekarang?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Selesaikan!',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal2-popup-lux-confirm',
                    confirmButton: 'swal2-confirm-lux-btn',
                    cancelButton: 'swal2-cancel-lux-btn'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    submitWithSpinner(false);
                }
            });
        }

        document.addEventListener("DOMContentLoaded", () => {
            restoreDraftFromLocal();
            startTimer();
            showSoal(1);
        });
    </script>
</body>

</html>