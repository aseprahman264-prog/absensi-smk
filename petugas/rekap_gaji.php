<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

$bulan_pilih  = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_pilih  = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$current_page = basename($_SERVER['PHP_SELF']);

$nama_bulan = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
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

$rate_jp = 9000;

$sql = "SELECT 
            g.id as id_guru_asli, g.nip, g.nama, g.transport, g.tunjangan_jabatan, g.jabatan,
            pg.kurang_jp as saved_kurang,
            pg.ekskul as saved_ekskul,
            pg.potongan as saved_potongan,
            pg.total_terima as saved_total,
            
            (SELECT COALESCE(SUM(j.jumlah_jp), 0) 
             FROM absensi_guru a 
             JOIN jadwal j ON j.hari = (CASE DAYOFWEEK(a.tanggal)
                WHEN 1 THEN 'Minggu' WHEN 2 THEN 'Senin'
                WHEN 3 THEN 'Selasa' WHEN 4 THEN 'Rabu'
                WHEN 5 THEN 'Kamis' WHEN 6 THEN 'Jumat'
                WHEN 7 THEN 'Sabtu' END)
             JOIN mapel m ON j.id_mapel = m.id
             WHERE TRIM(a.nip) = TRIM(g.nip) 
             AND (m.id_guru = g.id OR m.id_guru = g.nip)
             AND MONTH(a.tanggal) = '$bulan_pilih' 
             AND YEAR(a.tanggal) = '$tahun_pilih') as jp_rfid,
             
            (SELECT COALESCE(SUM(ag.jp), 0) FROM agenda_guru ag 
             WHERE TRIM(ag.nip_guru) = TRIM(g.nip) 
             AND MONTH(ag.tanggal) = '$bulan_pilih' AND YEAR(ag.tanggal) = '$tahun_pilih') as jp_manual,
             
            (SELECT COUNT(DISTINCT tanggal) FROM (
                SELECT tanggal, nip FROM absensi_guru UNION ALL SELECT tanggal, nip_guru as nip FROM agenda_guru
            ) as t WHERE TRIM(t.nip) = TRIM(g.nip) 
              AND MONTH(t.tanggal) = '$bulan_pilih' AND YEAR(t.tanggal) = '$tahun_pilih') as hari_hadir
        FROM guru g 
        LEFT JOIN penggajian pg ON g.id = pg.id_guru 
             AND pg.bulan = '$bulan_pilih' 
             AND pg.tahun = '$tahun_pilih'
        ORDER BY g.nama ASC";

$result = mysqli_query($conn, $sql);

$hari_ini_nama = $hari_indo_map[date('l')];
$tgl_sekarang_fmt = $hari_ini_nama . ', ' . date('d M Y');

// Tampung data ke array agar bisa dirender pada Desktop & Mobile
$data_gaji = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $data_gaji[] = $row;
    }
}

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Penggajian Guru | Smart Attendance</title>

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

        .nama-guru {
            font-size: 12.5px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.2;
        }

        .jabatan-guru {
            font-size: 10px;
            color: #64748b;
            line-height: 1.3;
            margin-top: 2px;
        }

        .txt-nominal {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }

        .disp-total {
            font-size: 13.5px;
            font-weight: 800;
            color: #10b981;
        }

        .input-rekap {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 4px 6px;
            font-weight: 700;
            text-align: center;
            width: 70px;
            font-size: 11px;
            height: 34px;
            transition: 0.2s;
        }

        .input-rekap:focus {
            border-color: #6366f1;
            outline: none;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .input-kurang {
            background: #fff1f2;
            border-color: #fecdd3;
            color: #e11d48;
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
        <!-- HEADER UTAMA SISI KANAN PRESISI -->
        <div class="header-rekap">
            <div class="d-flex align-items-center">
                <div class="mr-2 mr-md-3 p-2 bg-light shadow-sm" style="width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 12px !important;">
                    <i class="fi fi-br-money-check-edit ic-blue" style="font-size: 18px;"></i>
                </div>
                <div>
                    <h2>Rekap <span class="ic-blue">Penggajian Guru</span></h2>
                    <div class="small text-muted font-weight-bold mt-1" style="font-size: 11px;">
                        <span>
                            <i class="fi fi-br-calendar ic-orange mr-1"></i>Periode:
                            <b><?= $nama_bulan[$bulan_pilih] ?> <?= $tahun_pilih ?></b>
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

        <!-- FILTER BULAN & TAHUN -->
        <div class="glass-card shadow-sm">
            <form method="GET">
                <div class="row align-items-end">
                    <div class="col-6 col-md-4 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted">
                            <i class="fi fi-br-calendar-clock ic-blue mr-1"></i> BULAN
                        </label>
                        <select name="bulan" class="form-control">
                            <?php foreach ($nama_bulan as $k => $v): ?>
                                <option value="<?= $k ?>" <?= $k == $bulan_pilih ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-4 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted">
                            <i class="fi fi-br-calendar-star ic-orange mr-1"></i> TAHUN
                        </label>
                        <input type="number" name="tahun" class="form-control" value="<?= $tahun_pilih ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <button type="submit" class="btn btn-colorful w-100">
                            <i class="fi fi-br-filter mr-1"></i> FILTER REKAP GAJI
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- FORM UTAMA SIMPAN & CETAK REKAP GAJI -->
        <form action="simpan_rekap.php" method="POST" id="formRekapMain">
            <input type="hidden" name="bulan" value="<?= $bulan_pilih ?>">
            <input type="hidden" name="tahun" value="<?= $tahun_pilih ?>">

            <!-- TOMBOL TOP ACTION (CETAK ALL) -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="font-weight-bold text-dark" style="font-size: 12.5px;">
                    <i class="fi fi-br-users-alt ic-purple mr-1"></i> Total Guru: <b><?= count($data_gaji) ?> Orang</b>
                </span>
                <button type="submit" formaction="cetak_gaji.php" formtarget="_blank" class="btn btn-info btn-print-compact shadow-sm">
                    <i class="fi fi-br-print mr-1"></i> CETAK REKAP GAJI
                </button>
            </div>

            <!-- TAMPILAN DESKTOP (TABEL INTERAKTIF) -->
            <div class="desktop-table glass-card p-0 overflow-hidden shadow-sm">
                <div class="table-responsive">
                    <table class="table m-0">
                        <thead>
                            <tr>
                                <th class="pl-4"><i class="fi fi-br-user ic-purple mr-2"></i> GURU & JABATAN</th>
                                <th class="text-center"><i class="fi fi-br-calendar-check ic-green mr-2"></i> HADIR</th>
                                <th class="text-center"><i class="fi fi-br-book-alt ic-blue mr-2"></i> JP</th>
                                <th class="text-center"><i class="fi fi-br-calculator-bill ic-red mr-2"></i> KURANG</th>
                                <th class="text-right"><i class="fi fi-br-coins ic-orange mr-2"></i> TUNJANGAN</th>
                                <th class="text-center"><i class="fi fi-br-ticket-alt ic-red mr-2"></i> POTONGAN</th>
                                <th class="text-right"><i class="fi fi-br-wallet ic-blue mr-2"></i> TOTAL</th>
                                <th class="text-center pr-4"><i class="fi fi-br-settings-sliders ic-green mr-2"></i> AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($data_gaji)): ?>
                                <?php foreach ($data_gaji as $row):
                                    $live_hadir         = (int)(isset($row['hari_hadir']) ? $row['hari_hadir'] : 0);
                                    $transport_per_hari = (int)(isset($row['transport']) ? $row['transport'] : 0);
                                    $tunj_jabatan       = (int)(isset($row['tunjangan_jabatan']) ? $row['tunjangan_jabatan'] : 0);
                                    $trans_tunj         = ($live_hadir * $transport_per_hari) + $tunj_jabatan;

                                    $jp_rfid            = (int)(isset($row['jp_rfid']) ? $row['jp_rfid'] : 0);
                                    $jp_manual          = (int)(isset($row['jp_manual']) ? $row['jp_manual'] : 0);
                                    $jp_final           = $jp_rfid + $jp_manual;

                                    $kurang_val         = (int)(isset($row['saved_kurang']) ? $row['saved_kurang'] : 0);
                                    $pot_val            = (int)(isset($row['saved_potongan']) ? $row['saved_potongan'] : 0);
                                    $eks_val            = (int)(isset($row['saved_ekskul']) ? $row['saved_ekskul'] : 0);

                                    $gapok              = ($jp_final - $kurang_val) * $rate_jp;
                                    $total_final        = $gapok + $trans_tunj + $eks_val - $pot_val;

                                    // OLAH JABATAN SAMA SEPERTI HALAMAN REKAP
                                    $raw_jabatan = !empty($row['jabatan']) ? $row['jabatan'] : 'GURU MAPEL';
                                    $arr_jabatan = preg_split('/[,;\.]\s*/', $raw_jabatan);
                                ?>
                                    <tr class="row-gaji">
                                        <td class="pl-4">
                                            <div class="d-flex align-items-start">
                                                <div class="mr-3 mt-1" style="width: 36px; height: 36px; background: #f1f5f9; border-radius: 10px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                                    <i class="fi fi-br-user ic-purple" style="font-size: 16px;"></i>
                                                </div>
                                                <div style="line-height: 1.3;">
                                                    <div class="nama-guru"><?= htmlspecialchars($row['nama']) ?></div>
                                                    <div class="jabatan-guru mb-1">NIP: <b><?= htmlspecialchars($row['nip']) ?></b></div>

                                                    <div class="jabatan-stack-container">
                                                        <?php foreach ($arr_jabatan as $j_item): if (trim($j_item) === '') continue; ?>
                                                            <span class="jabatan-item-badge">
                                                                <i class="fi fi-br-briefcase mr-1 ic-blue" style="font-size: 8px;"></i> <?= htmlspecialchars(trim($j_item)) ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <input type="hidden" name="id_guru[]" value="<?= $row['id_guru_asli'] ?>">
                                            <input type="hidden" name="total_jp[]" value="<?= $jp_final ?>">
                                            <input type="hidden" name="val_gapok[]" class="val-gapok" value="<?= $gapok ?>">
                                            <input type="hidden" name="val_trans[]" class="val-trans" value="<?= $trans_tunj ?>">
                                        </td>
                                        <td class="text-center">
                                            <div class="font-weight-bold text-success" style="font-size: 14px;"><?= $live_hadir ?></div>
                                            <div style="font-size: 9px; color: #94a3b8;">HARI</div>
                                        </td>
                                        <td class="text-center">
                                            <div class="font-weight-bold text-primary" style="font-size: 14px;"><?= $jp_final ?></div>
                                            <div style="font-size: 9px; color: #94a3b8;">JP</div>
                                        </td>
                                        <td class="text-center">
                                            <input type="number" name="kurang_jp[]" class="input-rekap input-kurang" value="<?= $kurang_val ?>" min="0">
                                        </td>
                                        <td class="text-right">
                                            <div class="txt-nominal">Rp <?= number_format($trans_tunj, 0, ',', '.') ?></div>
                                            <div style="font-size: 9px; color: #94a3b8;">Gapok: Rp <?= number_format($gapok, 0, ',', '.') ?></div>
                                            <input type="hidden" class="in-jp-awal" value="<?= $jp_final ?>" data-rate="<?= $rate_jp ?>">
                                        </td>
                                        <td class="text-center">
                                            <input type="number" name="potongan[]" class="input-rekap in-potongan" value="<?= $pot_val ?>" style="color: #ef4444;">
                                        </td>
                                        <td class="text-right">
                                            <div class="disp-total">
                                                Rp <?= number_format($total_final, 0, ',', '.') ?>
                                            </div>
                                            <div style="font-size: 9px; color: #94a3b8;">TOTAL TERIMA</div>
                                            <input type="hidden" name="total_terima[]" class="val-total" value="<?= $total_final ?>">
                                        </td>
                                        <td class="text-center pr-4">
                                            <div class="d-flex justify-content-center" style="gap: 4px;">
                                                <a href="detail_gaji.php?id=<?= $row['id_guru_asli'] ?>&bulan=<?= $bulan_pilih ?>&tahun=<?= $tahun_pilih ?>" class="btn btn-sm btn-light border p-1 px-2" title="Detail Gaji">
                                                    <i class="fi fi-br-info ic-blue" style="font-size: 11px;"></i>
                                                </a>
                                                <a href="cetak_slip.php?id=<?= $row['id_guru_asli'] ?>&bulan=<?= $bulan_pilih ?>&tahun=<?= $tahun_pilih ?>" target="_blank" class="btn btn-sm btn-light border p-1 px-2" title="Cetak Slip">
                                                    <i class="fi fi-br-print ic-green" style="font-size: 11px;"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        Tidak ada data guru/penggajian ditemukan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAMPILAN MOBILE (CARD VIEW INTERAKTIF) -->
            <div class="mobile-cards">
                <?php if (!empty($data_gaji)): ?>
                    <?php foreach ($data_gaji as $row):
                        $live_hadir         = (int)(isset($row['hari_hadir']) ? $row['hari_hadir'] : 0);
                        $transport_per_hari = (int)(isset($row['transport']) ? $row['transport'] : 0);
                        $tunj_jabatan       = (int)(isset($row['tunjangan_jabatan']) ? $row['tunjangan_jabatan'] : 0);
                        $trans_tunj         = ($live_hadir * $transport_per_hari) + $tunj_jabatan;

                        $jp_rfid            = (int)(isset($row['jp_rfid']) ? $row['jp_rfid'] : 0);
                        $jp_manual          = (int)(isset($row['jp_manual']) ? $row['jp_manual'] : 0);
                        $jp_final           = $jp_rfid + $jp_manual;

                        $kurang_val         = (int)(isset($row['saved_kurang']) ? $row['saved_kurang'] : 0);
                        $pot_val            = (int)(isset($row['saved_potongan']) ? $row['saved_potongan'] : 0);
                        $eks_val            = (int)(isset($row['saved_ekskul']) ? $row['saved_ekskul'] : 0);

                        $gapok              = ($jp_final - $kurang_val) * $rate_jp;
                        $total_final        = $gapok + $trans_tunj + $eks_val - $pot_val;

                        $raw_jabatan = !empty($row['jabatan']) ? $row['jabatan'] : 'GURU MAPEL';
                        $arr_jabatan = preg_split('/[,;\.]\s*/', $raw_jabatan);
                    ?>
                        <div class="glass-card mb-3 p-3 row-gaji">
                            <input type="hidden" name="id_guru[]" value="<?= $row['id_guru_asli'] ?>">
                            <input type="hidden" name="total_jp[]" value="<?= $jp_final ?>">
                            <input type="hidden" name="val_gapok[]" class="val-gapok" value="<?= $gapok ?>">
                            <input type="hidden" name="val_trans[]" class="val-trans" value="<?= $trans_tunj ?>">
                            <input type="hidden" class="in-jp-awal" value="<?= $jp_final ?>" data-rate="<?= $rate_jp ?>">

                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="font-weight-bold text-dark mb-0" style="font-size: 13.5px;"><?= htmlspecialchars($row['nama']) ?></h6>
                                    <small class="text-muted d-block" style="font-size: 10px;">NIP: <b><?= htmlspecialchars($row['nip']) ?></b></small>
                                </div>
                                <div class="text-right">
                                    <div class="disp-total" style="font-size: 14px;">Rp <?= number_format($total_final, 0, ',', '.') ?></div>
                                    <small class="text-muted font-weight-bold d-block" style="font-size: 8.5px;">TOTAL GAJI</small>
                                    <input type="hidden" name="total_terima[]" class="val-total" value="<?= $total_final ?>">
                                </div>
                            </div>

                            <!-- JABATAN STACK MOBILE -->
                            <div class="jabatan-stack-container mb-2">
                                <?php foreach ($arr_jabatan as $j_item): if (trim($j_item) === '') continue; ?>
                                    <span class="jabatan-item-badge">
                                        <i class="fi fi-br-briefcase mr-1 ic-blue" style="font-size: 8px;"></i> <?= htmlspecialchars(trim($j_item)) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>

                            <!-- CHIP HIGHLIGHT DATA -->
                            <div class="d-flex flex-wrap align-items-center my-2" style="gap: 5px;">
                                <div class="chip-petugas"><i class="fi fi-br-calendar-check ic-green"></i> <span>Hadir: <b><?= $live_hadir ?> Hari</b></span></div>
                                <div class="chip-petugas"><i class="fi fi-br-book-alt ic-blue"></i> <span>Total: <b><?= $jp_final ?> JP</b></span></div>
                                <div class="chip-petugas"><i class="fi fi-br-coins ic-orange"></i> <span>Tunjangan: <b>Rp <?= number_format($trans_tunj, 0, ',', '.') ?></b></span></div>
                            </div>

                            <!-- INPUT KHUSUS MOBILE (KURANG JP & POTONGAN) -->
                            <div class="p-2 my-2 rounded bg-light border d-flex align-items-center justify-content-between" style="gap: 10px;">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <small class="font-weight-bold text-danger" style="font-size: 10px;">Kurang JP:</small>
                                    <input type="number" name="kurang_jp[]" class="input-rekap input-kurang" value="<?= $kurang_val ?>" min="0">
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <small class="font-weight-bold text-danger" style="font-size: 10px;">Potongan (Rp):</small>
                                    <input type="number" name="potongan[]" class="input-rekap in-potongan" value="<?= $pot_val ?>" style="color: #ef4444; width: 80px;">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                                <small class="text-muted" style="font-size: 9.5px;">Gapok: <b>Rp <?= number_format($gapok, 0, ',', '.') ?></b></small>
                                <div class="d-flex" style="gap: 4px;">
                                    <a href="detail_gaji.php?id=<?= $row['id_guru_asli'] ?>&bulan=<?= $bulan_pilih ?>&tahun=<?= $tahun_pilih ?>" class="btn btn-sm btn-light border px-2 py-1" style="font-size: 10px;">
                                        <i class="fi fi-br-info ic-blue mr-1"></i> Detail
                                    </a>
                                    <a href="cetak_slip.php?id=<?= $row['id_guru_asli'] ?>&bulan=<?= $bulan_pilih ?>&tahun=<?= $tahun_pilih ?>" target="_blank" class="btn btn-sm btn-light border px-2 py-1" style="font-size: 10px;">
                                        <i class="fi fi-br-print ic-green mr-1"></i> Slip
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="glass-card text-center text-muted py-4">
                        Tidak ada data guru/penggajian ditemukan.
                    </div>
                <?php endif; ?>
            </div>

            <!-- TOMBOL SIMPAN SEMUA DATA -->
            <div class="glass-card p-3 mb-4 text-right shadow-sm">
                <button type="submit" name="simpan_rekap" class="btn btn-colorful px-4 shadow-sm w-100 w-md-auto">
                    <i class="fi fi-br-disk mr-2"></i> SIMPAN SEMUA DATA GAJI
                </button>
            </div>
        </form>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            // FUNGSI OTO-KALKULASI TOTAL GAJI REAL-TIME (KERJA DI DESKTOP & MOBILE)
            function calculateRow(row) {
                var jpAwal = parseFloat(row.find('.in-jp-awal').val()) || 0;
                var rate = parseFloat(row.find('.in-jp-awal').data('rate')) || 0;
                var kurangJp = parseFloat(row.find('.input-kurang').val()) || 0;
                var transTunj = parseFloat(row.find('.val-trans').val()) || 0;
                var potongan = parseFloat(row.find('.in-potongan').val()) || 0;

                var gapokBaru = (jpAwal - kurangJp) * rate;
                if (gapokBaru < 0) gapokBaru = 0;

                var total = gapokBaru + transTunj - potongan;
                if (total < 0) total = 0;

                row.find('.disp-total').text('Rp ' + Math.round(total).toLocaleString('id-ID'));
                row.find('.val-gapok').val(gapokBaru);
                row.find('.val-total').val(total);
            }

            $(document).on('input change', '.input-rekap', function() {
                calculateRow($(this).closest('.row-gaji'));
            });
        });
    </script>

    <?php if (isset($_SESSION['msg'])): ?>
        <script>
            Swal.fire({
                icon: '<?= $_SESSION['msg'] == 'simpan' ? 'success' : 'error' ?>',
                title: '<?= $_SESSION['msg'] == 'simpan' ? 'Data gaji berhasil disimpan!' : 'Terjadi kesalahan saat menyimpan.' ?>',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        </script>
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>
</body>

</html>