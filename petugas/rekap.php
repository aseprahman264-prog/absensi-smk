<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// 1. PROTEKSI LOGIN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// Logika Filter Tanggal
$tgl_awal  = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-d');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');

$current_page = basename($_SERVER['PHP_SELF']);

// 2. QUERY DATA DENGAN EVALUASI LOGIKA TERLAMBAT
$sql = "
    (SELECT 
        'rfid' as tipe, a.nip, a.tanggal, a.jam_masuk, a.jam_pulang, 
        CASE WHEN a.jam_masuk > '07:15:00' THEN 'Hadir Terlambat' ELSE 'Hadir Tepat Waktu' END as status, 
        g.nama, g.jabatan, 'PRESENSI RFID' as petugas, a.jam_masuk as waktu_sort
    FROM absensi_guru a
    INNER JOIN guru g ON a.nip = g.nip 
    WHERE a.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir')
    UNION ALL
    (SELECT 
        'manual' as tipe, ag.nip_guru as nip, ag.tanggal, '--:--' as jam_masuk, '--:--' as jam_pulang, 
        ag.status, g.nama, g.jabatan, adm.nama_lengkap as petugas, ag.created_at as waktu_sort
    FROM agenda_guru ag
    INNER JOIN guru g ON ag.nip_guru = g.nip 
    INNER JOIN admin adm ON ag.id_petugas = adm.id_user
    WHERE ag.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir')
    ORDER BY tanggal DESC, waktu_sort DESC";

$result = mysqli_query($conn, $sql);

// Array Hari & Bulan Indonesia
$bulan_indo = [
    1 => 'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember'
];
$hari_indo_map = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];

$m = (int)date('m', strtotime($tgl_awal));
$y = date('Y', strtotime($tgl_awal));
$nama_periode = $bulan_indo[$m] . ' ' . $y;

$hari_ini_nama = $hari_indo_map[date('l')];
$tgl_sekarang_fmt = $hari_ini_nama . ', ' . date('d M Y');

// Tampung data ke array
$data_rekap = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $data_rekap[] = $row;
    }
}

// FUNGSI PENENTUAN WARNA STATUS SESUAI REQUEST
function getStatusBadgeConfig($status_str)
{
    $st = strtolower(trim($status_str));
    if ($st === 'hadir tepat waktu' || $st === 'hadir') {
        return ['class' => 'bg-hadir', 'icon' => 'fi-br-badge-check']; // HIJAU
    } elseif ($st === 'hadir terlambat' || $st === 'terlambat') {
        return ['class' => 'bg-terlambat', 'icon' => 'fi-br-clock']; // KUNING
    } elseif ($st === 'sakit') {
        return ['class' => 'bg-sakit-orange', 'icon' => 'fi-br-doctor']; // ORANGE
    } elseif ($st === 'izin') {
        return ['class' => 'bg-izin-blue', 'icon' => 'fi-br-info']; // BIRU
    } elseif ($st === 'alpa') {
        return ['class' => 'bg-alpa-red', 'icon' => 'fi-br-cross-circle']; // MERAH
    }
    return ['class' => 'bg-hadir', 'icon' => 'fi-br-badge-check'];
}

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Presensi Guru | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-blue: #3b82f6;
            --bg-body: #f8fafc;
        }

        body {
            background: var(--bg-body);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            color: #334155;
        }

        .main-content {
            margin-left: 260px;
            padding: 25px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .header-rekap {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: white;
            padding: 16px 22px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }

        .header-rekap h2 {
            margin: 0;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #1B2559;
        }

        .glass-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        }

        .form-control {
            font-size: 12.5px;
            border-radius: 10px;
            height: 40px;
            border: 1px solid #cbd5e1;
        }

        .btn-colorful {
            background: #6366f1;
            color: white;
            border-radius: 10px;
            font-weight: 800;
            height: 40px;
            border: none;
            transition: all 0.25s ease;
            font-size: 11.5px;
            letter-spacing: 0.3px;
        }

        .btn-colorful:hover {
            background: #4f46e5;
            transform: translateY(-1px);
            color: white;
        }

        .btn-print-compact {
            font-size: 11px;
            font-weight: 800;
            border-radius: 10px;
            padding: 7px 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 40px;
            transition: all 0.2s ease;
        }

        .btn-print-compact:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        }

        .table thead th {
            background: #f1f5f9;
            color: #475569;
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 800;
            padding: 14px 15px;
            border: none;
            border-bottom: 1px solid #e2e8f0;
        }

        .table tbody td {
            vertical-align: middle;
            padding: 14px 15px;
            border-top: 1px solid #f1f5f9;
        }

        .txt-tanggal-kecil {
            font-size: 10.5px !important;
            font-weight: 700;
            color: #64748b;
        }

        .badge-pro {
            padding: 5px 10px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 10px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* 🎨 SKEMA WARNA STATUS CUSTOM */
        .bg-hadir {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .bg-terlambat {
            background: #fef9c3;
            color: #a16207;
            border: 1px solid #fef08a;
        }

        .bg-sakit-orange {
            background: #fff3e0;
            color: #ef6c00;
            border: 1px solid #ffe0b2;
        }

        .bg-izin-blue {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .bg-alpa-red {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .chip-petugas {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 10px;
            color: #64748b;
        }

        /* 🏷️ TAMPILAN JABATAN BERBARIS KE BAWAH */
        .jabatan-stack-container {
            display: flex;
            flex-direction: column;
            gap: 3px;
            margin-top: 4px;
        }

        .jabatan-item-badge {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            padding: 2px 7px;
            border-radius: 5px;
            font-size: 9.5px;
            font-weight: 700;
            width: fit-content;
            line-height: 1.2;
        }

        /* 🏷️ BADGE TIPE MINIMALIS/BIASA */
        .badge-tipe-rfid {
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 9.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-tipe-manual {
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 9.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .ic-blue {
            color: #3b82f6;
        }

        .ic-orange {
            color: #f59e0b;
        }

        .ic-green {
            color: #10b981;
        }

        .ic-red {
            color: #ef4444;
        }

        .ic-purple {
            color: #8b5cf6;
        }

        /* 📱 BOTTOM NAV MOBILE */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 65px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-around;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.06);
            z-index: 1000;
            padding: 0 5px;
        }

        .nav-item-mobile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none !important;
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            transition: all 0.2s ease;
        }

        .nav-item-mobile i {
            font-size: 18px;
            margin-bottom: 2px;
            transition: all 0.2s ease;
        }

        .nav-item-mobile.active {
            font-weight: 800;
            color: #1B2559;
        }

        .nav-item-mobile.active i {
            transform: translateY(-2px) scale(1.1);
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .header-rekap {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
                padding: 14px 16px !important;
            }

            .desktop-table {
                display: none !important;
            }

            .mobile-cards {
                display: block !important;
            }

            .bottom-nav {
                display: flex !important;
            }

            .action-btn-container {
                justify-content: center !important;
                margin-top: 10px;
                width: 100%;
            }
        }

        @media (min-width: 993px) {
            .mobile-cards {
                display: none !important;
            }

            .desktop-table {
                display: block !important;
            }

            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">
        <!-- HEADER UTAMA -->
        <div class="header-rekap">
            <div class="d-flex align-items-center">
                <div class="mr-2 mr-md-3 p-2 bg-light shadow-sm" style="width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 12px !important;">
                    <i class="fi fi-br-print ic-blue" style="font-size: 18px;"></i>
                </div>
                <div>
                    <h2>Rekap <span class="ic-blue">Presensi Guru</span></h2>
                    <div class="small text-muted font-weight-bold mt-1" style="font-size: 11px;">
                        <span>
                            <i class="fi fi-br-calendar ic-orange mr-1"></i>Periode:
                            <b><?= $nama_periode ?></b>
                        </span>
                    </div>
                </div>
            </div>

            <div class="text-right">
                <div class="font-weight-bold ic-orange d-inline-block d-md-block mr-1 mr-md-0" style="font-size: 13px;">
                    <i class="fi fi-br-calendar-star mr-1"></i><?= explode(',', $tgl_sekarang_fmt)[0] ?>,
                </div>
                <div class="small text-muted font-weight-bold d-inline-block d-md-block" style="font-size: 12px;">
                    <?= trim(explode(',', $tgl_sekarang_fmt)[1]) ?>
                </div>
            </div>
        </div>

        <!-- FILTER FORM & TOMBOL CETAK -->
        <div class="glass-card shadow-sm">
            <form method="GET">
                <div class="row align-items-end">
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted">
                            <i class="fi fi-br-calendar-arrow-down ic-blue mr-1"></i> DARI TANGGAL
                        </label>
                        <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>">
                    </div>
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted">
                            <i class="fi fi-br-calendar-arrow-up ic-orange mr-1"></i> SAMPAI TANGGAL
                        </label>
                        <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>">
                    </div>
                    <div class="col-12 col-md-3 mb-2 mb-md-0">
                        <button type="submit" class="btn btn-colorful w-100">
                            <i class="fi fi-br-filter mr-1"></i> FILTER REKAP
                        </button>
                    </div>
                    <div class="col-12 col-md-3 d-flex action-btn-container justify-content-md-end">
                        <a href="cetak_rekap.php?tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>" target="_blank" class="btn btn-info btn-print-compact w-100 shadow-sm justify-content-center">
                            <i class="fi fi-br-print"></i> CETAK REKAP
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- TAMPILAN DESKTOP (TABEL) -->
        <div class="desktop-table glass-card p-0 overflow-hidden shadow-sm">
            <div class="table-responsive">
                <table class="table m-0">
                    <thead>
                        <tr>
                            <th class="pl-4">
                                <i class="fi fi-br-user ic-purple mr-2"></i> GURU & JABATAN
                            </th>
                            <th class="text-center">
                                <i class="fi fi-br-calendar-day ic-orange mr-2"></i> TANGGAL
                            </th>
                            <th class="text-center">
                                <i class="fi fi-br-clock ic-green mr-2"></i> MASUK / PULANG
                            </th>
                            <th class="text-center">
                                <i class="fi fi-br-shield-check ic-red mr-2"></i> STATUS
                            </th>
                            <th class="pr-4">
                                <i class="fi fi-br-database ic-blue mr-2"></i> LOG DATA
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data_rekap)): ?>
                            <?php foreach ($data_rekap as $row):
                                $st_cfg = getStatusBadgeConfig($row['status']);
                                $is_rfid = (strtolower($row['tipe']) === 'rfid');

                                // OLAH JABATAN AGAR TAMPIL BERBARIS KE BAWAH
                                $raw_jabatan = !empty($row['jabatan']) ? $row['jabatan'] : 'GURU MAPEL';
                                $arr_jabatan = preg_split('/[,;\.]\s*/', $raw_jabatan);
                            ?>
                                <tr>
                                    <td class="pl-4">
                                        <div class="d-flex align-items-start">
                                            <div class="mr-3 mt-1" style="width: 36px; height: 36px; background: #f1f5f9; border-radius: 10px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                                <i class="fi fi-br-user ic-purple" style="font-size: 16px;"></i>
                                            </div>
                                            <div style="line-height: 1.3;">
                                                <div class="font-weight-bold text-dark" style="font-size: 13px;"><?= htmlspecialchars($row['nama']) ?></div>
                                                <div class="text-muted mb-1" style="font-size: 10px;">
                                                    NIP: <b><?= htmlspecialchars($row['nip']) ?></b>
                                                </div>

                                                <!-- LIST JABATAN KE BAWAH -->
                                                <div class="jabatan-stack-container">
                                                    <?php foreach ($arr_jabatan as $j_item): if (trim($j_item) === '') continue; ?>
                                                        <span class="jabatan-item-badge">
                                                            <i class="fi fi-br-briefcase mr-1 ic-blue" style="font-size: 8px;"></i> <?= htmlspecialchars(trim($j_item)) ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="txt-tanggal-kecil">
                                            <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center" style="gap: 5px;">
                                            <span class="badge-pro bg-light border"><i class="fi fi-br-clock ic-green mr-1"></i> <?= htmlspecialchars($row['jam_masuk']) ?></span>
                                            <span class="badge-pro bg-light border"><i class="fi fi-br-clock-three ic-red mr-1"></i> <?= htmlspecialchars($row['jam_pulang']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-pro <?= $st_cfg['class'] ?>"><i class="fi <?= $st_cfg['icon'] ?> mr-1"></i> <?= strtoupper($row['status']) ?></span>
                                    </td>
                                    <td class="pr-4">
                                        <div class="chip-petugas mb-1">
                                            <i class="fi fi-br-shield-check ic-blue"></i>
                                            <span>Oleh: <b><?= htmlspecialchars($row['petugas']) ?></b></span>
                                        </div>

                                        <!-- BADGE TIPE RFID / MANUAL IKON MEWAH -->
                                        <div>
                                            <?php if ($is_rfid): ?>
                                                <span class="badge-tipe-rfid">
                                                    <i class="fi fi-br-rfid" style="font-size: 11px;"></i> RFID TAP
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-tipe-manual">
                                                    <i class="fi fi-br-edit" style="font-size: 11px;"></i> MANUAL
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="fi fi-br-box-open ic-orange d-block mb-1" style="font-size: 22px; opacity: 0.7;"></i>
                                    Tidak ada data rekap presensi ditemukan pada rentang tanggal ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAMPILAN MOBILE (CARD VIEW) -->
        <div class="mobile-cards">
            <?php if (!empty($data_rekap)): ?>
                <?php foreach ($data_rekap as $row):
                    $st_cfg = getStatusBadgeConfig($row['status']);
                    $is_rfid = (strtolower($row['tipe']) === 'rfid');

                    // OLAH JABATAN MOBILE
                    $raw_jabatan = !empty($row['jabatan']) ? $row['jabatan'] : 'GURU MAPEL';
                    $arr_jabatan = preg_split('/[,;\.]\s*/', $raw_jabatan);
                ?>
                    <div class="glass-card mb-3 p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 13.5px;"><?= htmlspecialchars($row['nama']) ?></h6>
                                <small class="text-muted d-block" style="font-size: 10px;">
                                    NIP: <b><?= htmlspecialchars($row['nip']) ?></b>
                                </small>
                            </div>
                            <span class="badge-pro <?= $st_cfg['class'] ?>">
                                <i class="fi <?= $st_cfg['icon'] ?> mr-1"></i> <?= strtoupper($row['status']) ?>
                            </span>
                        </div>

                        <!-- LIST JABATAN MOBILE BERBARIS KE BAWAH -->
                        <div class="jabatan-stack-container mb-2">
                            <?php foreach ($arr_jabatan as $j_item): if (trim($j_item) === '') continue; ?>
                                <span class="jabatan-item-badge">
                                    <i class="fi fi-br-briefcase mr-1 ic-blue" style="font-size: 8px;"></i> <?= htmlspecialchars(trim($j_item)) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>

                        <!-- CHIP INFO JAM & TANGGAL -->
                        <div class="d-flex flex-wrap align-items-center my-2" style="gap: 5px;">
                            <div class="chip-petugas"><i class="fi fi-br-calendar-day ic-orange"></i> <span><b><?= date('d M Y', strtotime($row['tanggal'])) ?></b></span></div>
                            <div class="chip-petugas"><i class="fi fi-br-enter ic-green"></i> <span>IN: <b><?= htmlspecialchars($row['jam_masuk']) ?></b></span></div>
                            <div class="chip-petugas"><i class="fi fi-br-exit ic-red"></i> <span>OUT: <b><?= htmlspecialchars($row['jam_pulang']) ?></b></span></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                            <div class="chip-petugas">
                                <i class="fi fi-br-user-pen ic-blue"></i> <span>Petugas: <b><?= htmlspecialchars($row['petugas']) ?></b></span>
                            </div>

                            <!-- BADGE TIPE RFID / MANUAL MOBILE -->
                            <div>
                                <?php if ($is_rfid): ?>
                                    <span class="badge-tipe-rfid">
                                        <i class="fi fi-br-signal-alt ic-blue mr-1"></i> Presensi RFID
                                    </span>
                                <?php else: ?>
                                    <span class="badge-tipe-manual">
                                        <i class="fi fi-br-edit" style="font-size: 10px;"></i> Presensi MANUAL
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="glass-card text-center text-muted py-4">
                    <i class="fi fi-br-box-open ic-orange d-block mb-1" style="font-size: 22px; opacity: 0.7;"></i>
                    Tidak ada data rekap presensi ditemukan pada rentang tanggal ini.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 📱 MOBILE BOTTOM NAV -->
    <div class="bottom-nav">
        <!-- 1. BERANDA -->
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-home ic-blue"></i>
            <span>Beranda</span>
        </a>
        <!-- 2. ABSEN SISWA -->
        <a href="absensi_siswa.php" class="nav-item-mobile <?= ($current_page == 'absensi_siswa.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user-check ic-green"></i>
            <span>Siswa</span>
        </a>
        <!-- 3. AGENDA GURU -->
        <a href="agenda_piket.php" class="nav-item-mobile <?= ($current_page == 'agenda_piket.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-clipboard-list ic-orange"></i>
            <span>Agenda</span>
        </a>
        <!-- 4. PELANGGARAN -->
        <a href="pelanggaran.php" class="nav-item-mobile <?= ($current_page == 'pelanggaran.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-shield-exclamation ic-red"></i>
            <span>Pelanggaran</span>
        </a>
        <!-- 5. PROFIL -->
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user ic-purple"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>