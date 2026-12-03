<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. PENYESUAIAN PATH CONFIG & KONEKSI
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Khusus Akses Login Siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page    = basename($_SERVER['PHP_SELF']);
$id_user_session = $_SESSION['id_user'] ?? $_SESSION['id'] ?? 0;

// --- 2. AMBIL IDENTITAS SISWA ---
$sql_siswa = "SELECT s.*, 
                     k.nama_kelas, 
                     j.nama_jurusan 
              FROM siswa s 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan 
              WHERE s.id = '$id_user_session' LIMIT 1";

$q_siswa = mysqli_query($conn, $sql_siswa);
$d_siswa = ($q_siswa && mysqli_num_rows($q_siswa) > 0) ? mysqli_fetch_assoc($q_siswa) : null;

if ($d_siswa) {
    $nama_siswa_fix = !empty($d_siswa['nama']) ? ucwords(strtolower(trim($d_siswa['nama']))) : 'Peserta CBT';
    $nis_siswa      = !empty($d_siswa['nis']) ? $d_siswa['nis'] : '-';
    $nisn_siswa     = !empty($d_siswa['nisn']) ? $d_siswa['nisn'] : $nis_siswa;
    $nama_kelas     = !empty($d_siswa['nama_kelas']) ? trim($d_siswa['nama_kelas']) : 'Belum Ada Kelas';
    $nama_jurusan   = !empty($d_siswa['nama_jurusan']) ? $d_siswa['nama_jurusan'] : 'Teknik Komputer dan Jaringan';
    $kode_peserta   = !empty($d_siswa['kode_peserta']) ? $d_siswa['kode_peserta'] : ('P' . $nis_siswa);

    $foto_db = trim($d_siswa['foto'] ?? '');
    if (!empty($foto_db) && $foto_db !== 'default.jpg' && file_exists("../../assets/img/siswa/" . $foto_db)) {
        $foto_siswa = "../../assets/img/siswa/" . $foto_db;
    } elseif (!empty($foto_db) && $foto_db !== 'default.jpg' && file_exists("../assets/img/siswa/" . $foto_db)) {
        $foto_siswa = "../assets/img/siswa/" . $foto_db;
    } elseif (file_exists("../../assets/img/siswa/default.jpg")) {
        $foto_siswa = "../../assets/img/siswa/default.jpg";
    } else {
        $foto_siswa = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=2563EB&color=fff";
    }
} else {
    $nama_siswa_fix = $_SESSION['nama'] ?? 'Peserta CBT';
    $nis_siswa      = $_SESSION['nis'] ?? '-';
    $nisn_siswa     = $_SESSION['nisn'] ?? $nis_siswa;
    $nama_kelas     = $_SESSION['kelas'] ?? 'Kelas Siswa';
    $nama_jurusan   = 'Teknik Komputer dan Jaringan';
    $kode_peserta   = 'P' . $nis_siswa;
    $foto_siswa     = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=2563EB&color=fff";
}

$nis_siswa_esc  = mysqli_real_escape_string($conn, $nis_siswa);
$nisn_siswa_esc = mysqli_real_escape_string($conn, $nisn_siswa);

// --- 3. AMBIL DATA RIWAYAT UJIAN DARI TABEL `nilai_ujian` & `ujian` ---
$sql_riwayat = "SELECT n.*, u.judul_ujian, u.mapel, u.nama_guru, u.durasi,
                (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal
                FROM nilai_ujian n
                JOIN ujian u ON n.id_ujian = u.id_ujian
                WHERE (
                    n.nisn = '$nis_siswa_esc' 
                    OR n.nisn = '$nisn_siswa_esc' 
                    OR n.nisn = '$id_user_session'
                    OR TRIM(LEADING '0' FROM n.nisn) = TRIM(LEADING '0' FROM '$nis_siswa_esc')
                    OR TRIM(LEADING '0' FROM n.nisn) = TRIM(LEADING '0' FROM '$nisn_siswa_esc')
                )
                ORDER BY n.id_nilai DESC";

$q_riwayat = mysqli_query($conn, $sql_riwayat);

$list_riwayat   = [];
$tot_selesai    = 0;
$sum_nilai_akhir = 0;
$nilai_tertinggi = 0;

if ($q_riwayat) {
    while ($r = mysqli_fetch_assoc($q_riwayat)) {
        $list_riwayat[] = $r;
        $tot_selesai++;
        $n_ak = (float)($r['nilai_akhir'] ?? 0);
        $sum_nilai_akhir += $n_ak;
        if ($n_ak > $nilai_tertinggi) {
            $nilai_tertinggi = $n_ak;
        }
    }
}

$rata_rata_nilai = ($tot_selesai > 0) ? round($sum_nilai_akhir / $tot_selesai, 2) : 0;

// 4. PEMANGGILAN SIDEBAR SISWA
include_once '../../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat & Hasil Ujian CBT | ANBK Siswa</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background: #F4F7FE;
            color: #1B2559;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 270px;
            padding: 25px;
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* HEADER & BANNER UTAMA */
        .ppob-card-header {
            background: #2563EB;
            border-radius: 24px;
            padding: 22px;
            color: white;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.25);
            margin-bottom: 22px;
            position: relative;
            overflow: hidden;
        }

        .wm-bg-icon {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 110px;
            color: rgba(255, 255, 255, 0.12);
            transform: rotate(-15deg);
            pointer-events: none;
        }

        .img-avatar-lux {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .pill-glass-mini {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 600;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-back-glass {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.35);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .btn-back-glass:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: scale(1.05);
        }

        /* STATISTIK REKAP */
        .stat-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 22px;
        }

        .card-stat-lux {
            border-radius: 18px;
            padding: 16px 14px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 105px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-stat-lux .wm-card-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 70px;
            color: rgba(255, 255, 255, 0.18);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .card-stat-lux .stat-badge-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            margin-bottom: 6px;
            color: white !important;
        }

        .card-stat-lux small {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.95;
        }

        .card-stat-lux h4 {
            font-size: 20px;
            font-weight: 800;
            margin: 0;
            line-height: 1;
        }

        .grad-blue {
            background: #2563EB;
        }

        .grad-green {
            background: #10B981;
        }

        .grad-purple {
            background: #8B5CF6;
        }

        /* KARTU RIWAYAT */
        .card-riwayat {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
            margin-bottom: 16px;
        }

        .card-riwayat:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
            border-color: #2563EB;
        }

        .badge-status-selesai {
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
            font-size: 9.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .nilai-box-badge {
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            border-radius: 14px;
            padding: 10px 18px;
            text-align: center;
            min-width: 100px;
        }

        .nilai-title {
            font-size: 9.5px;
            font-weight: 700;
            color: #2563EB;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .nilai-angka {
            font-size: 20px;
            font-weight: 800;
            color: #1D4ED8;
            line-height: 1.1;
        }

        .reveal {
            opacity: 0;
            transform: translateY(12px);
        }

        @media (max-width: 991px) {
            .main-content {
                margin-left: 0 !important;
                padding: 14px !important;
            }

            .stat-grid-3 {
                grid-template-columns: repeat(1, 1fr);
                gap: 10px;
            }

            .card-riwayat {
                padding: 16px !important;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- HEADER IDENTITAS SISWA -->
        <div class="ppob-card-header reveal">
            <i class="fi fi-rr-time-past wm-bg-icon"></i>

            <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                <div class="d-flex align-items-center">
                    <img src="<?= $foto_siswa ?>" class="img-avatar-lux mr-3" alt="Foto Siswa">
                    <div>
                        <small class="text-white-50 font-weight-bold" style="font-size: 10px; text-transform: uppercase;">RIWAYAT & REKAP HASIL UJIAN</small>
                        <h6 class="font-weight-bold mb-1 text-white" style="font-size: 16px;"><?= $nama_siswa_fix ?></h6>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <span class="pill-glass-mini"><i class="fi fi-rr-key"></i> NIS: <?= $nis_siswa ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-rr-school"></i> <?= strtoupper((string)$nama_kelas) ?></span>
                        </div>
                    </div>
                </div>

                <a href="cbt_ruang_ujian.php" class="btn-back-glass" title="Kembali ke Ruang Ujian">
                    <i class="fi fi-rr-arrow-left"></i>
                </a>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-2 border-top position-relative" style="border-color: rgba(255,255,255,0.2) !important; z-index: 2;">
                <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-laptop mr-1"></i> <?= $nama_jurusan ?>
                </small>
                <small class="text-white font-weight-bold" style="font-size: 10px;">
                    <i class="fi fi-rr-id-badge mr-1 text-warning"></i> KODE PESERTA: <?= htmlspecialchars($kode_peserta) ?>
                </small>
            </div>
        </div>

        <!-- STATISTIK REKAP HASIL -->
        <div class="stat-grid-3 reveal">
            <div class="card-stat-lux grad-blue">
                <i class="fi fi-rr-checkbox wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-document"></i></div>
                <div><small>UJIAN DISELESAIKAN</small>
                    <h4><?= $tot_selesai ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-green">
                <i class="fi fi-rr-stats wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-chart-pie-alt"></i></div>
                <div><small>RATA-RATA NILAI</small>
                    <h4><?= $rata_rata_nilai ?></h4>
                </div>
            </div>
            <div class="card-stat-lux grad-purple">
                <i class="fi fi-rr-trophy wm-card-icon"></i>
                <div class="stat-badge-icon"><i class="fi fi-rr-award"></i></div>
                <div><small>NILAI TERTINGGI</small>
                    <h4><?= $nilai_tertinggi ?></h4>
                </div>
            </div>
        </div>

        <!-- DAFTAR RIWAYAT UJIAN -->
        <div class="reveal">
            <h6 class="font-weight-bold text-dark mb-3" style="font-size: 15px;">
                <i class="fi fi-rr-time-past mr-2 text-primary"></i> Daftar Riwayat & Transkrip Nilai Ujian
            </h6>

            <?php if (!empty($list_riwayat)): ?>
                <?php foreach ($list_riwayat as $rw):
                    $tgl_selesai_raw = $rw['waktu_selesai'] ?? $rw['waktu_mulai'] ?? '';
                    $tgl_formatted   = !empty($tgl_selesai_raw) ? date('d M Y, H:i', strtotime($tgl_selesai_raw)) : '-';
                    $nilai_pg        = ($rw['total_nilai_pg'] !== null) ? (float)$rw['total_nilai_pg'] : 0;
                    $nilai_essai     = ($rw['total_nilai_essai'] !== null) ? (float)$rw['total_nilai_essai'] : 0;
                    $nilai_akhir     = ($rw['nilai_akhir'] !== null) ? (float)$rw['nilai_akhir'] : 0;
                ?>
                    <div class="card-riwayat">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge-status-selesai"><i class="fi fi-sr-check-circle"></i> Selesai</span>
                                    <span class="badge badge-light border text-muted font-weight-bold" style="border-radius: 50px; font-size: 10px;">
                                        <?= htmlspecialchars($rw['mapel'] ?? 'Mata Pelajaran') ?>
                                    </span>
                                </div>
                                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 15px;"><?= htmlspecialchars($rw['judul_ujian']) ?></h6>
                                <small class="text-muted"><i class="fi fi-rr-portrait mr-1 text-primary"></i> <?= htmlspecialchars($rw['nama_guru'] ?? 'Pengawas Proktor') ?> &bull; Selesai: <b><?= $tgl_formatted ?> WIB</b></small>
                            </div>

                            <div class="d-flex align-items-center justify-content-between justify-content-md-end gap-3 mt-2 mt-md-0">
                                <div class="text-center px-2">
                                    <small class="text-muted d-block font-weight-bold" style="font-size: 9px; text-transform: uppercase;">Nilai PG</small>
                                    <span class="font-weight-bold text-dark" style="font-size: 14px;"><?= $nilai_pg ?></span>
                                </div>

                                <div class="text-center px-2 border-left border-right">
                                    <small class="text-muted d-block font-weight-bold" style="font-size: 9px; text-transform: uppercase;">Similarity Essai</small>
                                    <span class="font-weight-bold text-info" style="font-size: 14px;"><?= $nilai_essai ?>%</span>
                                </div>

                                <div class="nilai-box-badge ml-md-2">
                                    <div class="nilai-title">Nilai Akhir</div>
                                    <div class="nilai-angka"><?= $nilai_akhir ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5 bg-white rounded-18 border">
                    <i class="fi fi-rr-time-past d-block text-muted mb-3" style="font-size: 48px; opacity: 0.3;"></i>
                    <h6 class="font-weight-bold text-muted mb-1">Belum Ada Riwayat Ujian</h6>
                    <small class="text-muted">Hasil nilai ujian Anda akan langsung muncul di halaman ini setelah dikumpulkan.</small>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            document.querySelectorAll('.reveal').forEach((el, i) => {
                setTimeout(() => {
                    el.style.transition = 'all 0.5s cubic-bezier(0.2, 1, 0.3, 1)';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, i * 100);
            });
        });
    </script>
</body>

</html>