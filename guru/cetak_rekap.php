<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    exit('Akses ditolak');
}

// Ambil Parameter
$selected_month = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$selected_year  = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$filter_id_kelas = isset($_GET['id_kelas']) ? $_GET['id_kelas'] : '';

$bulan_indo = array(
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
);

// --- LOGIKA AMBIL DATA KELAS ---
$query_kelas_str = "SELECT k.*, j.nama_jurusan 
                    FROM kelas k 
                    LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan";
if ($filter_id_kelas) {
    $query_kelas_str .= " WHERE k.id_kelas = '$filter_id_kelas'";
}
$list_kelas = mysqli_query($conn, $query_kelas_str);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rekap_Presensi_SMK_PUTRA_KABANDUNGAN</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 0;
            color: #000;
        }

        /* CSS KHUSUS CETAK PER HALAMAN */
        .page-wrapper {
            padding: 30px;
            page-break-after: always;
        }

        .page-wrapper:last-child {
            page-break-after: never;
        }

        .kop-surat {
            display: flex;
            align-items: center;
            border-bottom: 4px double #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .logo-sekolah {
            width: 70px;
            height: auto;
            margin-right: 20px;
        }

        .info-sekolah {
            flex: 1;
            text-align: center;
        }

        .info-sekolah h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
            font-weight: bold;
        }

        .info-sekolah p {
            margin: 4px 0 0 0;
            font-size: 12px;
        }

        .table-meta {
            width: 100%;
            margin-bottom: 15px;
        }

        .table-meta td {
            padding: 3px 0;
            font-size: 12px;
            border: none;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.data-table th {
            background: #f2f2f2 !important;
            border: 1px solid #000;
            padding: 8px;
            font-size: 10px;
            text-transform: uppercase;
        }

        table.data-table td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
            font-size: 11px;
        }

        .cell-h {
            background-color: #e6f9f0 !important;
            color: #05cd99 !important;
            font-weight: bold;
        }

        .cell-a {
            background-color: #feeeee !important;
            color: #ee5d50 !important;
            font-weight: bold;
        }

        .footer-sign {
            margin-top: 30px;
            float: right;
            width: 200px;
            text-align: center;
            page-break-inside: avoid;
        }

        @media print {
            .no-print {
                display: none;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <?php
    // LOOPING PER KELAS
    if ($list_kelas && mysqli_num_rows($list_kelas) > 0):
        while ($kls = mysqli_fetch_assoc($list_kelas)):
            $current_id_kelas = $kls['id_kelas'];
    ?>

            <div class="page-wrapper">
                <!-- KOP SURAT SMK PUTRA KABANDUNGAN -->
                <div class="kop-surat">
                    <img src="../assets/img/logo.png" class="logo-sekolah" onerror="this.style.display='none'">
                    <div class="info-sekolah">
                        <h1>SMK PUTRA KABANDUNGAN</h1>
                        <p>Laporan Rekapitulasi Presensi Siswa | Sukabumi, Jawa Barat</p>
                    </div>
                </div>

                <table class="table-meta">
                    <tr>
                        <td width="15%"><strong>Kelas</strong></td>
                        <td width="35%">: <?= htmlspecialchars($kls['nama_kelas']) ?></td>
                        <td width="15%"><strong>Bulan</strong></td>
                        <td width="35%">: <?= $bulan_indo[$selected_month] ?> <?= $selected_year ?></td>
                    </tr>
                    <tr>
                        <td><strong>Jurusan</strong></td>
                        <td>: <?= htmlspecialchars($kls['nama_jurusan'] ?? 'Umum') ?></td>
                        <td><strong>Wali Kelas</strong></td>
                        <td>: <?= htmlspecialchars($kls['wali_kelas'] ?? '____________________') ?></td>
                    </tr>
                </table>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="30">No</th>
                            <th width="80">NIS</th>
                            <th style="text-align: left; padding-left: 8px;">Nama Siswa</th>
                            <th width="30">H</th>
                            <th width="30">S</th>
                            <th width="30">I</th>
                            <th width="30">A</th>
                            <th width="50">Total</th>
                            <th width="50">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;

                        // 1. FILTER KHUSUS SISWA AKTIF SAJA DI KELAS INI
                        $q_siswa_kelas = mysqli_query($conn, "
                        SELECT id, nis, nama 
                        FROM siswa 
                        WHERE id_kelas = '$current_id_kelas' 
                          AND (LOWER(status) = 'aktif' OR status IS NULL OR status = '')
                        ORDER BY nama ASC
                    ");

                        if ($q_siswa_kelas && mysqli_num_rows($q_siswa_kelas) > 0):
                            while ($s_data = mysqli_fetch_assoc($q_siswa_kelas)):
                                $id_s  = $s_data['id'];
                                $nis_s = $s_data['nis'];

                                // 2. HITUNG PRESENSI UNTUK MASING-MASING SISWA AKTIF
                                $q_presensi = mysqli_query($conn, "
                                SELECT 
                                    SUM(CASE WHEN status IN ('H', 'Hadir', 'Masuk Tepat Waktu', 'Masuk Terlambat') THEN 1 ELSE 0 END) as hadir,
                                    SUM(CASE WHEN status IN ('S', 'Sakit') THEN 1 ELSE 0 END) as sakit,
                                    SUM(CASE WHEN status IN ('I', 'Izin') THEN 1 ELSE 0 END) as izin,
                                    SUM(CASE WHEN status IN ('A', 'Alpa') THEN 1 ELSE 0 END) as alpa
                                FROM presensi
                                WHERE (id_siswa = '$id_s' OR (nis IS NOT NULL AND nis != '' AND nis = '$nis_s'))
                                  AND MONTH(tanggal) = '$selected_month' 
                                  AND YEAR(tanggal) = '$selected_year'
                            ");

                                if ($q_presensi && $st_pres = mysqli_fetch_assoc($q_presensi)) {
                                    $hadir = (int)($st_pres['hadir'] ?? 0);
                                    $sakit = (int)($st_pres['sakit'] ?? 0);
                                    $izin  = (int)($st_pres['izin'] ?? 0);
                                    $alpa  = (int)($st_pres['alpa'] ?? 0);
                                } else {
                                    $hadir = 0;
                                    $sakit = 0;
                                    $izin = 0;
                                    $alpa = 0;
                                }

                                $total = $hadir + $sakit + $izin + $alpa;
                                $persen = ($total > 0) ? round(($hadir / $total) * 100) : 0;
                        ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($s_data['nis']) ?></td>
                                    <td style="text-align: left; padding-left: 8px;"><?= htmlspecialchars($s_data['nama']) ?></td>
                                    <td class="cell-h"><?= $hadir ?></td>
                                    <td><?= $sakit ?></td>
                                    <td><?= $izin ?></td>
                                    <td class="cell-a"><?= $alpa ?></td>
                                    <td><?= $total ?></td>
                                    <td><strong><?= $persen ?>%</strong></td>
                                </tr>
                            <?php
                            endwhile;
                        else:
                            ?>
                            <tr>
                                <td colspan="9" style="padding: 15px;">Tidak ada siswa aktif di kelas ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="footer-sign">
                    <p>Sukabumi, <?= date('d') ?> <?= $bulan_indo[date('m')] ?> <?= date('Y') ?></p>
                    <p style="margin-bottom: 60px;">Wali Kelas,</p>
                    <p><strong><?= htmlspecialchars($kls['wali_kelas'] ?? '____________________') ?></strong></p>
                </div>
                <div style="clear: both;"></div>
            </div>

    <?php
        endwhile;
    endif;
    ?>

</body>

</html>