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

// --- 2. AMBIL IDENTITAS SISWA LENGKAP ---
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
    $password_cbt   = !empty($d_siswa['password_cbt']) ? $d_siswa['password_cbt'] : '123456';
    $sesi_ujian     = $d_siswa['sesi'] ?? 1;
    $ruang_ujian    = $d_siswa['ruang'] ?? 'Lab CBT 01';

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
    $password_cbt   = '123456';
    $sesi_ujian     = 1;
    $ruang_ujian    = 'Lab CBT 01';
    $foto_siswa     = "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa_fix) . "&background=2563EB&color=fff";
}

// 3. PEMANGGILAN SIDEBAR SISWA
include_once '../../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Peserta CBT | <?= htmlspecialchars($nama_siswa_fix) ?></title>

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
            margin-bottom: 24px;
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

        /* STYLING KARTU PESERTA ANBK/CBT FISIK */
        .card-peserta-outer {
            background: white;
            border-radius: 24px;
            border: 2px solid #E2E8F0;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            max-width: 580px;
            margin: 0 auto 30px auto;
            position: relative;
            overflow: hidden;
        }

        .kop-kartu {
            border-bottom: 2px solid #2563EB;
            padding-bottom: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .kop-title {
            font-size: 13px;
            font-weight: 800;
            color: #1E293B;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .kop-sub {
            font-size: 10.5px;
            color: #64748B;
            font-weight: 600;
        }

        .foto-peserta-box {
            width: 105px;
            height: 135px;
            border-radius: 14px;
            border: 2px solid #CBD5E1;
            object-fit: cover;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            background: #F8FAFC;
        }

        .table-identitas-kartu {
            font-size: 12px;
            color: #1E293B;
            width: 100%;
        }

        .table-identitas-kartu td {
            padding: 5px 0;
            vertical-align: top;
        }

        .label-id {
            color: #64748B;
            font-weight: 600;
            width: 120px;
        }

        .val-id {
            font-weight: 700;
            color: #0F172A;
        }

        .badge-credential {
            background: #EFF6FF;
            border: 1px dashed #2563EB;
            border-radius: 10px;
            padding: 8px 12px;
            font-family: monospace !important;
            font-size: 13px;
            font-weight: 700;
            color: #1D4ED8;
            display: inline-block;
        }

        .btn-print-action {
            background: #2563EB;
            color: white !important;
            border-radius: 12px;
            font-weight: 700;
            font-size: 13px;
            padding: 12px 24px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.3);
            transition: all 0.2s ease;
        }

        .btn-print-action:hover {
            background: #1D4ED8;
            transform: translateY(-2px);
        }

        .reveal {
            opacity: 0;
            transform: translateY(12px);
        }

        /* MEDIA PRINT UNTUK CETAK KARTU KERTAS REKAS */
        @media print {
            body {
                background: white !important;
            }

            .sidebar,
            .main-content>.ppob-card-header,
            .btn-print-box,
            .bottom-nav {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .card-peserta-outer {
                border: 2px solid #000 !important;
                box-shadow: none !important;
                margin: 0 auto !important;
                width: 100% !important;
                max-width: 600px !important;
                page-break-inside: avoid;
            }
        }

        @media (max-width: 991px) {
            .main-content {
                margin-left: 0 !important;
                padding: 14px !important;
            }

            .card-peserta-outer {
                padding: 18px !important;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- HEADER BANNER -->
        <div class="ppob-card-header reveal">
            <i class="fi fi-rr-id-badge wm-bg-icon"></i>

            <div class="d-flex align-items-center justify-content-between position-relative" style="z-index: 2;">
                <div>
                    <small class="text-white-50 font-weight-bold" style="font-size: 10px; text-transform: uppercase;">KARTU UJIAN CBT SISWA</small>
                    <h6 class="font-weight-bold mb-0 text-white" style="font-size: 16px;">Kartu Peserta Resmi ANBK / CBT</h6>
                </div>

                <a href="cbt_ruang_ujian.php" class="btn-back-glass" title="Kembali ke Ruang Ujian">
                    <i class="fi fi-rr-arrow-left"></i>
                </a>
            </div>
        </div>

        <!-- CONTAINER KARTU PESERTA DENGAN TAMPILAN RESMI -->
        <div class="card-peserta-outer reveal">
            <div class="kop-kartu">
                <div class="d-flex align-items-center gap-2">
                    <i class="fi fi-rr-school text-primary mr-2" style="font-size: 26px;"></i>
                    <div>
                        <div class="kop-title">KARTU PESERTA UJIAN CBT</div>
                        <div class="kop-sub">Sistem Computer Based Test ANBK Online</div>
                    </div>
                </div>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=50x50&data=<?= urlencode($kode_peserta) ?>" alt="QR" style="width: 45px; height: 45px; border-radius: 6px;">
            </div>

            <div class="row align-items-center">
                <div class="col-md-4 text-center mb-3 mb-md-0">
                    <img src="<?= $foto_siswa ?>" class="foto-peserta-box" alt="Foto Siswa">
                </div>

                <div class="col-md-8">
                    <table class="table-identitas-kartu">
                        <tr>
                            <td class="label-id">Kode Peserta</td>
                            <td>:</td>
                            <td class="val-id text-primary"><?= htmlspecialchars($kode_peserta) ?></td>
                        </tr>
                        <tr>
                            <td class="label-id">Nama Peserta</td>
                            <td>:</td>
                            <td class="val-id"><?= htmlspecialchars($nama_siswa_fix) ?></td>
                        </tr>
                        <tr>
                            <td class="label-id">NIS / NISN</td>
                            <td>:</td>
                            <td class="val-id"><?= htmlspecialchars($nis_siswa) ?> / <?= htmlspecialchars($nisn_siswa) ?></td>
                        </tr>
                        <tr>
                            <td class="label-id">Kelas / Jurusan</td>
                            <td>:</td>
                            <td class="val-id"><?= htmlspecialchars($nama_kelas) ?> - <?= htmlspecialchars($nama_jurusan) ?></td>
                        </tr>
                        <tr>
                            <td class="label-id">Sesi / Ruangan</td>
                            <td>:</td>
                            <td class="val-id">Sesi <?= htmlspecialchars((string)$sesi_ujian) ?> (<?= htmlspecialchars($ruang_ujian) ?>)</td>
                        </tr>
                        <tr>
                            <td class="label-id">Password CBT</td>
                            <td>:</td>
                            <td>
                                <span class="badge-credential"><?= htmlspecialchars($password_cbt) ?></span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="border-top pt-3 mt-3 d-flex justify-content-between align-items-center text-muted" style="font-size: 10px;">
                <span><i class="fi fi-rr-info mr-1"></i> Harap membawa kartu ini saat pelaksanaan ujian.</span>
                <span class="font-weight-bold">STAMP: CBT-VERIFIED</span>
            </div>
        </div>

        <!-- TOMBOL CETAK KARTU -->
        <div class="text-center btn-print-box reveal mb-4">
            <button type="button" class="btn-print-action" onclick="window.print()">
                <i class="fi fi-rr-print"></i> Cetak Kartu Peserta
            </button>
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