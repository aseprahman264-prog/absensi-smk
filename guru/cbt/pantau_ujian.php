<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Login Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

// --- CEK PAGE AKTIF UNTUK BOTTOM NAV MOBILE ---
$current_page = basename($_SERVER['PHP_SELF']);
$id_user      = $_SESSION['id_user'] ?? '';

$id_ujian = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_ujian <= 0) {
    header("Location: cbt_guru.php");
    exit;
}

// 1. Fetch Detail Modul Ujian
$q_detail = mysqli_query($conn, "SELECT u.*, 
             (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal_ujian 
             FROM ujian u WHERE u.id_ujian = '$id_ujian'");
$ujian = mysqli_fetch_assoc($q_detail);

if (!$ujian) {
    echo "<script>alert('Modul Ujian tidak ditemukan!'); window.location='cbt_guru.php';</script>";
    exit;
}

$id_ujian_fix     = $ujian['id_ujian'];
$total_soal_modul = (int)($ujian['total_soal_ujian'] ?? 0);
$kelas_target     = mysqli_real_escape_string($conn, $ujian['kelas']);

// 2. Query Monitoring Siswa - Dual Identifier Match + Auto-Calculate Similarity Essai
$sql_monitor = "SELECT s.id, s.nis, s.nama, k.nama_kelas,
                n.status as status_pengerjaan,
                n.waktu_mulai, n.waktu_selesai,
                n.total_nilai_pg, n.total_nilai_essai, n.nilai_akhir,
                (SELECT COUNT(*) FROM jawaban_siswa j 
                 WHERE j.id_ujian = '$id_ujian_fix' 
                 AND (j.nisn = s.nis OR j.nisn = s.id) 
                 AND j.jawaban_siswa IS NOT NULL AND j.jawaban_siswa != '') as total_dijawab,
                (SELECT ROUND(AVG(j2.similarity_score), 2) FROM jawaban_siswa j2 
                 JOIN soal s2 ON j2.id_soal = s2.id_soal
                 WHERE j2.id_ujian = '$id_ujian_fix' 
                 AND (j2.nisn = s.nis OR j2.nisn = s.id) 
                 AND LOWER(TRIM(s2.jenis)) IN ('essai', 'essay', 'uraian')) as avg_similarity_live
                FROM siswa s
                LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
                LEFT JOIN nilai_ujian n ON ((n.nisn = s.nis OR n.nisn = s.id) AND n.id_ujian = '$id_ujian_fix')
                WHERE (k.nama_kelas = '$kelas_target' 
                    OR s.id_kelas = '$kelas_target' 
                    OR '$kelas_target' = 'Semua' 
                    OR n.id_ujian = '$id_ujian_fix')
                GROUP BY s.id
                ORDER BY s.nama ASC";

$q_monitor = mysqli_query($conn, $sql_monitor);

$tot_siswa_terdaftar = 0;
$tot_selesai = 0;
$tot_sedang   = 0;
$tot_belum    = 0;

$data_siswa_list = [];
if ($q_monitor) {
    while ($row_s = mysqli_fetch_assoc($q_monitor)) {
        $st = $row_s['status_pengerjaan'] ?? 'Belum Ujian';
        if ($st === 'Selesai') {
            $tot_selesai++;
        } elseif ($st === 'Sedang Mengerjakan') {
            $tot_sedang++;
        } else {
            $tot_belum++;
        }
        $tot_siswa_terdaftar++;
        $data_siswa_list[] = $row_s;
    }
}

// Sertakan Sidebar Guru Saja (Tanpa Header.php)
include '../../includes/sidebar_guru.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Jawaban Siswa | SMART SCHOOL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
            -webkit-font-smoothing: antialiased;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
        }

        .glass-card {
            background: #FFFFFF;
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 4px 18px rgba(112, 144, 176, 0.04);
            border: 1px solid #F1F5F9;
        }

        .summary-mini-card {
            border-radius: 16px;
            padding: 14px 16px;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
            margin-bottom: 16px;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .summary-mini-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px rgba(0, 0, 0, 0.12);
        }

        .card-grad-blue {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .card-grad-emerald {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .card-grad-amber {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .card-grad-rose {
            background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%);
        }

        .summary-mini-card .wm-bg-icon {
            position: absolute;
            right: -8px;
            bottom: -12px;
            font-size: 68px;
            opacity: 0.18;
            color: #FFFFFF;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .summary-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: #FFFFFF;
        }

        .progress-bar-custom {
            height: 7px;
            border-radius: 10px;
            background: #E2E8F0;
            overflow: hidden;
            width: 100%;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #2563EB, #1D4ED8);
            border-radius: 10px;
            transition: width 0.4s ease;
        }

        .badge-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 99px;
            font-size: 10.5px;
            font-weight: 600;
            text-decoration: none !important;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            outline: none !important;
            box-shadow: none !important;
            white-space: nowrap;
        }

        .badge-action-btn:hover {
            transform: translateY(-2px);
        }

        .bg-action-view {
            background-color: #EEF2FF;
            color: #4338CA !important;
            border: 1px solid #C7D2FE;
        }

        .bg-action-view:hover {
            background-color: #4338CA;
            color: #ffffff !important;
        }

        .bg-action-disabled {
            background-color: #F8FAFC;
            color: #94A3B8 !important;
            border: 1px solid #E2E8F0;
            cursor: not-allowed;
        }

        .table thead th {
            border: none;
            color: #475569;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 10px;
            background: #F8FAFC;
            font-weight: 700;
            vertical-align: middle;
        }

        .table tbody td {
            vertical-align: middle;
            border-top: 1px solid #F1F5F9;
            padding: 12px 10px;
            font-size: 12px;
            font-weight: 500;
        }

        .btn-back-icon-mobile {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: #FFFFFF !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.2s ease;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 14px !important;
            }

            .mobile-header-ppob {
                background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
                border-radius: 18px;
                padding: 16px 14px;
                color: white;
                margin-bottom: 14px;
                box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
                position: relative;
                overflow: hidden;
            }

            .monitor-card-mobile {
                background: white;
                border-radius: 16px;
                padding: 14px;
                margin-bottom: 12px;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
                border: 1px solid #F1F5F9;
            }

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 62px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 18px 18px 0 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #94A3B8;
                font-size: 9.5px;
                font-weight: 600;
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
            }

            .nav-item-mobile[data-nav="beranda"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #8B5CF6;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #F59E0B;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #0F172A !important;
                font-weight: 700;
            }
        }

        @media (min-width: 993px) {
            .mobile-only-view {
                display: none !important;
            }

            .desktop-only-view {
                display: block !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- A. HEADER MOBILE -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-chart-histogram" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; opacity: 0.15; color: #fff;"></i>

            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-stats text-primary mr-1"></i> MONITORING REAL-TIME
                </span>

                <a href="cbt_guru.php" class="btn-back-icon-mobile" title="Kembali ke Dashboard CBT">
                    <i class="fi fi-rr-angle-left"></i>
                </a>
            </div>

            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">
                <i class="fi fi-rr-laptop-code mr-1"></i> Monitoring Ujian
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 10px; line-height: 1.3;">
                <i class="fi fi-rr-document-signed mr-1"></i> <?= htmlspecialchars($ujian['judul_ujian']) ?> &bull; <i class="fi fi-rr-graduation-cap mr-1"></i> Kelas <?= htmlspecialchars($ujian['kelas']) ?>
            </p>
        </div>

        <!-- B. HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="cbt_guru.php" class="badge-action-btn bg-action-view mb-2" style="font-size: 11px; padding: 4px 12px;">
                        <i class="fi fi-rr-arrow-left"></i> Kembali ke Dashboard CBT
                    </a>
                    <h2 class="font-weight-bold mb-1" style="font-size: 18px; color: #0F172A;">
                        <i class="fi fi-rr-chart-histogram text-primary mr-2"></i>Monitoring & Rekap Jawaban Siswa
                    </h2>
                    <p class="text-muted mb-0" style="font-size: 11px;">
                        Modul: <b class="text-primary"><i class="fi fi-rr-document-signed mr-1"></i><?= htmlspecialchars($ujian['judul_ujian']) ?></b> &bull; Target: <b><i class="fi fi-rr-graduation-cap mr-1"></i>Kelas <?= htmlspecialchars($ujian['kelas']) ?></b>
                    </p>
                </div>
                <div>
                    <button onclick="window.location.reload()" class="btn btn-primary font-weight-semibold shadow-sm px-3 py-2" style="border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none; font-size: 11.5px;">
                        <i class="fi fi-rr-refresh mr-1"></i> Refresh Data
                    </button>
                </div>
            </div>
        </div>

        <!-- C. CARDS STATISTIK SUMMARY -->
        <div class="row mb-1">
            <div class="col-6 col-lg-3">
                <div class="summary-mini-card card-grad-blue">
                    <i class="fi fi-rr-users wm-bg-icon"></i>
                    <div>
                        <small class="text-white-50 d-block font-weight-semibold text-uppercase" style="font-size: 8.5px; letter-spacing: 0.5px;">
                            <i class="fi fi-rr-id-badge mr-1"></i>TOTAL SISWA
                        </small>
                        <span class="font-weight-bold text-white" style="font-size: 16px; line-height: 1.1;"><?= $tot_siswa_terdaftar ?> Siswa</span>
                    </div>
                    <div class="summary-icon-box"><i class="fi fi-rr-user"></i></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="summary-mini-card card-grad-emerald">
                    <i class="fi fi-sr-check-circle wm-bg-icon"></i>
                    <div>
                        <small class="text-white-50 d-block font-weight-semibold text-uppercase" style="font-size: 8.5px; letter-spacing: 0.5px;">
                            <i class="fi fi-rr-badge-check mr-1"></i>SELESAI
                        </small>
                        <span class="font-weight-bold text-white" style="font-size: 16px; line-height: 1.1;"><?= $tot_selesai ?> Siswa</span>
                    </div>
                    <div class="summary-icon-box"><i class="fi fi-sr-check-circle"></i></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="summary-mini-card card-grad-amber">
                    <i class="fi fi-sr-time-fast wm-bg-icon"></i>
                    <div>
                        <small class="text-white-50 d-block font-weight-semibold text-uppercase" style="font-size: 8.5px; letter-spacing: 0.5px;">
                            <i class="fi fi-rr-hourglass-end mr-1"></i>SEDANG UJIAN
                        </small>
                        <span class="font-weight-bold text-white" style="font-size: 16px; line-height: 1.1;"><?= $tot_sedang ?> Siswa</span>
                    </div>
                    <div class="summary-icon-box"><i class="fi fi-sr-time-fast"></i></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="summary-mini-card card-grad-rose">
                    <i class="fi fi-sr-cross-circle wm-bg-icon"></i>
                    <div>
                        <small class="text-white-50 d-block font-weight-semibold text-uppercase" style="font-size: 8.5px; letter-spacing: 0.5px;">
                            <i class="fi fi-rr-ban mr-1"></i>BELUM UJIAN
                        </small>
                        <span class="font-weight-bold text-white" style="font-size: 16px; line-height: 1.1;"><?= $tot_belum ?> Siswa</span>
                    </div>
                    <div class="summary-icon-box"><i class="fi fi-sr-cross-circle"></i></div>
                </div>
            </div>
        </div>

        <!-- D. VIEW DESKTOP -->
        <div class="glass-card desktop-only-view mb-4">
            <h6 class="font-weight-bold d-flex align-items-center mb-3" style="color: #0F172A; font-size: 13.5px;">
                <i class="fi fi-rr-list-check text-primary mr-2"></i> Daftar Hasil & Status Pengerjaan Siswa
            </h6>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="35" class="text-center">No</th>
                            <th>Nama Siswa</th>
                            <th class="text-center" width="100">NIS</th>
                            <th class="text-center" width="130">Status</th>
                            <th class="text-center" width="150">Progress</th>
                            <th class="text-center" width="80">Nilai PG</th>
                            <th class="text-center" width="100">Nilai Essai</th>
                            <th class="text-center" width="90">Nilai Akhir</th>
                            <th class="text-center" width="120">Aksi Jawaban</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if (!empty($data_siswa_list)) :
                            foreach ($data_siswa_list as $s) :
                                $dijawab = (int)($s['total_dijawab'] ?? 0);
                                $pct     = ($total_soal_modul > 0) ? round(($dijawab / $total_soal_modul) * 100) : 0;
                                $status  = $s['status_pengerjaan'] ?? 'Belum Ujian';
                                $identifier_siswa = !empty($s['nis']) ? $s['nis'] : $s['id'];

                                // AMBIL NILAI ESSAI DARI DB ATAU HASIL HITUNG LIVE SIMILARITY
                                $nilai_essai_val = $s['total_nilai_essai'];
                                if ($nilai_essai_val === null && $s['avg_similarity_live'] !== null) {
                                    $nilai_essai_val = $s['avg_similarity_live'];
                                }
                        ?>
                                <tr>
                                    <td class="text-muted font-weight-bold text-center"><?= $no++ ?></td>
                                    <td>
                                        <span class="font-weight-bold text-dark d-block" style="font-size: 12.5px;">
                                            <i class="fi fi-rr-user-check text-primary mr-1"></i><?= htmlspecialchars($s['nama']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center font-weight-semibold text-muted" style="font-size: 11px;"><?= htmlspecialchars($s['nis']) ?></td>
                                    <td class="text-center">
                                        <?php if ($status === 'Selesai') : ?>
                                            <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 9.5px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">
                                                <i class="fi fi-sr-check-circle mr-1"></i> SELESAI
                                            </span>
                                        <?php elseif ($status === 'Sedang Mengerjakan') : ?>
                                            <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 9.5px; background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;">
                                                <i class="fi fi-sr-time-fast mr-1"></i> SEDANG UJIAN
                                            </span>
                                        <?php else : ?>
                                            <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 9.5px; background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0;">
                                                <i class="fi fi-sr-cross-circle mr-1"></i> BELUM UJIAN
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 9.5px;">
                                            <span class="font-weight-semibold text-dark"><i class="fi fi-rr-edit-alt mr-1 text-primary"></i><?= $dijawab ?>/<?= $total_soal_modul ?> Soal</span>
                                            <span class="font-weight-bold text-primary"><?= $pct ?>%</span>
                                        </div>
                                        <div class="progress-bar-custom">
                                            <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
                                        </div>
                                    </td>
                                    <td class="text-center font-weight-semibold text-secondary">
                                        <?= ($s['total_nilai_pg'] !== null) ? (float)$s['total_nilai_pg'] : '-' ?>
                                    </td>
                                    <td class="text-center font-weight-bold text-info">
                                        <?= ($nilai_essai_val !== null) ? (float)$nilai_essai_val . '%' : '-' ?>
                                    </td>
                                    <td class="text-center font-weight-bold text-primary" style="font-size: 13px;">
                                        <?= ($s['nilai_akhir'] !== null) ? (float)$s['nilai_akhir'] : '-' ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($status !== 'Belum Ujian') : ?>
                                            <a href="detail_jawaban_siswa.php?id_ujian=<?= $id_ujian_fix ?>&nis=<?= $identifier_siswa ?>" class="badge-action-btn bg-action-view" title="Lihat Jawaban">
                                                <i class="fi fi-rr-eye"></i> View
                                            </a>
                                        <?php else : ?>
                                            <span class="badge-action-btn bg-action-disabled"><i class="fi fi-rr-cross-small"></i> Belum Ujian</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php
                            endforeach;
                        else :
                            ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted font-weight-medium" style="font-size: 12px;">
                                    <i class="fi fi-rr-user-cross d-block mb-1" style="font-size: 32px; opacity: 0.4;"></i>
                                    Tidak ada data siswa terdaftar di kelas ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- E. VIEW MOBILE -->
        <div class="mobile-only-view">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="font-weight-bold text-dark" style="font-size: 11.5px;"><i class="fi fi-rr-users mr-1 text-primary"></i> Daftar Siswa (<?= count($data_siswa_list) ?>)</span>
                <button onclick="window.location.reload()" class="btn btn-sm btn-light border py-1 px-2 font-weight-semibold" style="border-radius: 8px; font-size: 10px;">
                    <i class="fi fi-rr-refresh mr-1 text-primary"></i> Refresh
                </button>
            </div>

            <?php
            if (!empty($data_siswa_list)) :
                foreach ($data_siswa_list as $s) :
                    $dijawab = (int)($s['total_dijawab'] ?? 0);
                    $pct     = ($total_soal_modul > 0) ? round(($dijawab / $total_soal_modul) * 100) : 0;
                    $status  = $s['status_pengerjaan'] ?? 'Belum Ujian';
                    $identifier_siswa = !empty($s['nis']) ? $s['nis'] : $s['id'];

                    $nilai_essai_val = $s['total_nilai_essai'];
                    if ($nilai_essai_val === null && $s['avg_similarity_live'] !== null) {
                        $nilai_essai_val = $s['avg_similarity_live'];
                    }
            ?>
                    <div class="monitor-card-mobile">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 12.5px;">
                                    <i class="fi fi-rr-user-check text-primary mr-1"></i><?= htmlspecialchars($s['nama']) ?>
                                </h6>
                                <small class="text-muted font-weight-semibold"><i class="fi fi-rr-id-badge mr-1"></i>NIS: <?= htmlspecialchars($s['nis']) ?></small>
                            </div>
                            <div>
                                <?php if ($status === 'Selesai') : ?>
                                    <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 9px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">
                                        <i class="fi fi-sr-check-circle mr-1"></i> SELESAI
                                    </span>
                                <?php elseif ($status === 'Sedang Mengerjakan') : ?>
                                    <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 9px; background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;">
                                        <i class="fi fi-sr-time-fast mr-1"></i> UJIAN
                                    </span>
                                <?php else : ?>
                                    <span class="badge px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 9px; background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0;">
                                        BELUM
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="bg-light p-2 rounded-lg mb-2 border">
                            <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 9.5px;">
                                <span class="text-muted"><i class="fi fi-rr-form mr-1 text-primary"></i>Progress Dijawab</span>
                                <span class="font-weight-bold text-primary"><?= $dijawab ?>/<?= $total_soal_modul ?> Soal (<?= $pct ?>%)</span>
                            </div>
                            <div class="progress-bar-custom">
                                <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>

                        <div class="row text-center my-2 py-1 border-top border-bottom" style="font-size: 10px;">
                            <div class="col-4 border-right">
                                <span class="text-muted d-block" style="font-size: 8.5px;"><i class="fi fi-rr-checkbox mr-1"></i>Nilai PG</span>
                                <b class="text-secondary"><?= ($s['total_nilai_pg'] !== null) ? (float)$s['total_nilai_pg'] : '-' ?></b>
                            </div>
                            <div class="col-4 border-right">
                                <span class="text-muted d-block" style="font-size: 8.5px;"><i class="fi fi-rr-document mr-1"></i>Nilai Essai</span>
                                <b class="text-info"><?= ($nilai_essai_val !== null) ? (float)$nilai_essai_val . '%' : '-' ?></b>
                            </div>
                            <div class="col-4">
                                <span class="text-muted d-block" style="font-size: 8.5px;"><i class="fi fi-rr-trophy mr-1"></i>Nilai Akhir</span>
                                <b class="text-primary" style="font-size: 11.5px;"><?= ($s['nilai_akhir'] !== null) ? (float)$s['nilai_akhir'] : '-' ?></b>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end pt-1">
                            <?php if ($status !== 'Belum Ujian') : ?>
                                <a href="detail_jawaban_siswa.php?id_ujian=<?= $id_ujian_fix ?>&nis=<?= $identifier_siswa ?>" class="badge-action-btn bg-action-view" style="padding: 4px 10px; font-size: 9.5px;">
                                    <i class="fi fi-rr-eye"></i> View Jawaban
                                </a>
                            <?php else : ?>
                                <span class="badge-action-btn bg-action-disabled" style="padding: 4px 10px; font-size: 9px;"><i class="fi fi-rr-cross-small"></i> Belum Ujian</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php
                endforeach;
            else :
                ?>
                <div class="card border-0 shadow-sm text-center py-4 px-3" style="border-radius: 16px; background: white;">
                    <i class="fi fi-rr-user-cross text-muted mb-2" style="font-size: 32px; opacity: 0.3;"></i>
                    <h6 class="font-weight-bold text-dark mb-1" style="font-size: 12px;">Tidak Ada Data Siswa</h6>
                    <p class="text-muted small mb-0" style="font-size: 10px;">Belum ada siswa terdaftar di kelas target.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- F. BOTTOM NAV MOBILE -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="presensi.php" class="nav-item-mobile <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <i class="fi fi-rr-comment-alt"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>