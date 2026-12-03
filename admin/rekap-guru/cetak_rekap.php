<?php
include_once '../../includes/config.php';

/** @var mysqli $conn */

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// 1. AMBIL DATA SETTING SEKOLAH
$query_setting = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_setting) ? mysqli_fetch_array($query_setting) : [];

// Ambil filter bulan & tahun aktif
$bulan_aktif = isset($_GET['bulan']) ? sprintf('%02d', (int)$_GET['bulan']) : date('m');
$tahun_aktif = isset($_GET['tahun']) ? (string)(int)$_GET['tahun'] : date('Y');

$bulan_indo = [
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

// Hitung jumlah masing-masing hari (Senin - Sabtu) dalam bulan & tahun aktif
$jumlah_hari_bulan = cal_days_in_month(CAL_GREGORIAN, (int)$bulan_aktif, (int)$tahun_aktif);
$hitung_hari_map = [
    'Senin'  => 0,
    'Selasa' => 0,
    'Rabu'   => 0,
    'Kamis'  => 0,
    'Jumat'  => 0,
    'Sabtu'  => 0
];
$day_num_to_indo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
for ($d = 1; $d <= $jumlah_hari_bulan; $d++) {
    $dow = (int)date('N', strtotime("$tahun_aktif-$bulan_aktif-" . sprintf('%02d', $d)));
    if (isset($day_num_to_indo[$dow])) {
        $hitung_hari_map[$day_num_to_indo[$dow]]++;
    }
}

// 2. AMBIL DATA GURU
$sql = "SELECT * FROM guru ORDER BY nama ASC";
$query_guru = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Payroll - <?php echo htmlspecialchars($s['nama_sekolah'] ?? 'Sekolah'); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.materialdesignicons.com/5.4.55/css/materialdesignicons.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            font-size: 10.5px;
            color: #1E293B;
        }

        .kop-header {
            border-bottom: 3px solid #1E3A8A;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .school-name {
            font-size: 21px;
            font-weight: 800;
            color: #1E3A8A;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .school-info {
            font-size: 11px;
            color: #475569;
            margin-bottom: 0;
        }

        .table-custom {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.04);
        }

        .table-custom thead {
            background: #1D4ED8;
            color: white;
            text-align: center;
        }

        .table-custom thead th {
            border: 1px solid #3B82F6;
            padding: 10px 6px;
            vertical-align: middle;
            font-size: 10px;
            letter-spacing: 0.3px;
        }

        .table-custom tbody td {
            vertical-align: middle;
            padding: 7px 6px;
        }

        .badge-jp {
            background: #EFF6FF;
            color: #1D4ED8;
            font-weight: 700;
            padding: 3px 7px;
            border-radius: 4px;
            white-space: nowrap;
        }

        @media print {
            @page {
                size: landscape;
                margin: 0.8cm;
            }

            .no-print {
                display: none !important;
            }

            .table-custom thead th {
                background-color: #1D4ED8 !important;
                color: white !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .table-custom tbody td.col-highlight {
                background-color: #F8FAFC !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="container-fluid mt-3">
        <div class="kop-header d-flex align-items-center">
            <div class="mr-4">
                <img src="../../assets/img/<?php echo htmlspecialchars($s['logo_sekolah'] ?? ''); ?>" alt="Logo" style="width: 80px; height: auto;">
            </div>
            <div class="text-center flex-grow-1">
                <h1 class="school-name"><?php echo htmlspecialchars($s['nama_sekolah'] ?? '-'); ?></h1>
                <p class="school-info">
                    NPSN: <?php echo htmlspecialchars($s['npsn'] ?? '-'); ?> | Telp: <?php echo htmlspecialchars($s['telp_sekolah'] ?? '-'); ?> | Email: <?php echo htmlspecialchars($s['email_sekolah'] ?? '-'); ?><br>
                    <?php echo htmlspecialchars($s['alamat'] ?? '-'); ?>, <?php echo htmlspecialchars($s['kabupaten_kota'] ?? '-'); ?>
                </p>
            </div>
        </div>

        <div class="text-center mb-3">
            <h4 class="font-weight-bold mb-1" style="color: #1E3A8A;">LAPORAN REKAPITULASI PENGGAJIAN GURU (RFID REAL-TIME)</h4>
            <span class="badge badge-primary px-3 py-1">TAHUN AJARAN: <?php echo htmlspecialchars($s['tahun_ajaran'] ?? '-'); ?></span>
            <p class="mt-2 mb-0 font-weight-bold text-uppercase" style="color: #475569;">
                Periode: <?php echo ($bulan_indo[$bulan_aktif] ?? '') . ' ' . $tahun_aktif; ?>
            </p>
        </div>

        <table class="table table-bordered table-custom table-sm">
            <thead>
                <tr>
                    <th width="35">NO</th>
                    <th class="text-left">NAMA LENGKAP</th>
                    <th>NIP</th>
                    <th>JP (AKTUAL/TARGET)</th>
                    <th>GAJI POKOK</th>
                    <th>TRANSPORT (RFID)</th>
                    <th>TUNJ. JABATAN</th>
                    <th>ESTIMASI PENUH (100%)</th>
                    <th>SELISIH / MINUS</th>
                    <th>GAJI BERJALAN (RFID)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $grand_target = 0;
                $grand_minus  = 0;
                $grand_total  = 0;

                while ($row = mysqli_fetch_array($query_guru)) :
                    $id_g = (int)$row['id'];
                    $nip  = (int)$row['nip'];

                    $tarif_transport = isset($row['transport']) ? (int)$row['transport'] : 0;
                    $t_jabat         = isset($row['tunjangan_jabatan']) ? (int)$row['tunjangan_jabatan'] : 0;

                    // 1. TARGET PENUH (JADWAL 1 BULAN)
                    $jp_target   = 0;
                    $hari_target = 0;
                    $q_jdw_guru = mysqli_query($conn, "SELECT j.hari, SUM(j.jumlah_jp) as jp_hari
                        FROM jadwal j
                        INNER JOIN mapel m ON j.id_mapel = m.id
                        WHERE j.jenis = 'pelajaran'
                          AND (m.id_guru = '$id_g' OR m.id_guru = '$nip')
                        GROUP BY j.hari");
                    if ($q_jdw_guru && mysqli_num_rows($q_jdw_guru) > 0) {
                        while ($rj = mysqli_fetch_assoc($q_jdw_guru)) {
                            $h_nama     = trim($rj['hari']);
                            $jml_hari_d = $hitung_hari_map[$h_nama] ?? 0;
                            $jp_target   += ((int)$rj['jp_hari'] * $jml_hari_d);
                            $hari_target += $jml_hari_d;
                        }
                    }
                    $total_target = ($jp_target * 9000) + ($hari_target * $tarif_transport) + $t_jabat;

                    // 2. REALISASI BERJALAN (LOG RFID)
                    $q_hari = mysqli_query($conn, "SELECT COUNT(DISTINCT tanggal) as jml_hari 
                                                   FROM absensi_guru 
                                                   WHERE (nip = '$nip' OR nip = '$id_g')
                                                     AND LOWER(status) REGEXP 'hadir|masuk|tepat|terlambat' 
                                                     AND MONTH(tanggal) = '$bulan_aktif'
                                                     AND YEAR(tanggal) = '$tahun_aktif'");
                    $res_hari   = $q_hari ? mysqli_fetch_assoc($q_hari) : [];
                    $hari_hadir = (int)($res_hari['jml_hari'] ?? 0);

                    $q_aktual = mysqli_query($conn, "SELECT COALESCE(SUM(jdw.jp_harian), 0) as jp_real
                        FROM (
                            SELECT DISTINCT tanggal,
                                CASE DAYNAME(tanggal)
                                    WHEN 'Monday' THEN 'Senin' WHEN 'Tuesday' THEN 'Selasa'
                                    WHEN 'Wednesday' THEN 'Rabu' WHEN 'Thursday' THEN 'Kamis'
                                    WHEN 'Friday' THEN 'Jumat' WHEN 'Saturday' THEN 'Sabtu'
                                END as nama_hari
                            FROM absensi_guru
                            WHERE (nip = '$nip' OR nip = '$id_g')
                              AND LOWER(status) REGEXP 'hadir|masuk|tepat|terlambat'
                              AND MONTH(tanggal) = '$bulan_aktif'
                              AND YEAR(tanggal) = '$tahun_aktif'
                        ) a
                        INNER JOIN (
                            SELECT j.hari, SUM(j.jumlah_jp) as jp_harian
                            FROM jadwal j
                            INNER JOIN mapel m ON j.id_mapel = m.id
                            WHERE j.jenis = 'pelajaran'
                              AND (m.id_guru = '$id_g' OR m.id_guru = '$nip')
                            GROUP BY j.hari
                        ) jdw ON jdw.hari = a.nama_hari");
                    $data_jp  = $q_aktual ? mysqli_fetch_assoc($q_aktual) : [];
                    $total_jp = (int)($data_jp['jp_real'] ?? 0);

                    $g_pokok = $total_jp * 9000;
                    $t_trans = $hari_hadir * $tarif_transport;
                    $total   = $g_pokok + $t_trans + $t_jabat;
                    $selisih = $total - $total_target;

                    $grand_target += $total_target;
                    if ($selisih < 0) {
                        $grand_minus += abs($selisih);
                    }
                    $grand_total += $total;
                ?>
                    <tr>
                        <td class="text-center"><?php echo $no++; ?></td>
                        <td class="font-weight-bold"><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td class="text-center"><?php echo $row['nip'] ? htmlspecialchars($row['nip']) : '-'; ?></td>
                        <td class="text-center"><span class="badge-jp"><?php echo $total_jp; ?> / <?php echo $jp_target; ?> JP</span></td>
                        <td class="text-right">Rp <?php echo number_format($g_pokok, 0, ',', '.'); ?></td>
                        <td class="text-right">Rp <?php echo number_format($t_trans, 0, ',', '.'); ?> <small class="text-muted">(<?= $hari_hadir ?>/<?= $hari_target ?>H)</small></td>
                        <td class="text-right">Rp <?php echo number_format($t_jabat, 0, ',', '.'); ?></td>
                        <td class="text-right text-muted">Rp <?php echo number_format($total_target, 0, ',', '.'); ?></td>
                        <td class="text-right font-weight-bold <?php echo ($selisih < 0) ? 'text-danger' : 'text-success'; ?>">
                            <?php echo ($selisih < 0) ? '- Rp ' . number_format(abs($selisih), 0, ',', '.') : 'Rp 0 (100%)'; ?>
                        </td>
                        <td class="text-right font-weight-bold col-highlight" style="background: #F8FAFC; color: #1E3A8A;">
                            Rp <?php echo number_format($total, 0, ',', '.'); ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot class="bg-light font-weight-bold">
                <tr>
                    <td colspan="7" class="text-center py-2">TOTAL ANGGARAN PAYROLL KESELURUHAN</td>
                    <td class="text-right text-muted">Rp <?php echo number_format($grand_target, 0, ',', '.'); ?></td>
                    <td class="text-right text-danger">- Rp <?php echo number_format($grand_minus, 0, ',', '.'); ?></td>
                    <td class="text-right text-primary" style="font-size: 12px;">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="row mt-4">
            <div class="col-4 text-center">
                <p class="mb-5">Mengetahui,<br>Kepala Sekolah</p>
                <br>
                <p class="mb-0 font-weight-bold"><u><?php echo htmlspecialchars($s['kepsek'] ?? 'Kepala Sekolah'); ?></u></p>
                <p>NIP. ...........................</p>
            </div>
            <div class="col-4"></div>
            <div class="col-4 text-center">
                <p class="mb-5"><?php echo htmlspecialchars($s['kabupaten_kota'] ?? 'Kota'); ?>, <?php echo date('d F Y'); ?><br>Bendahara,</p>
                <br>
                <p class="mb-0 font-weight-bold"><u>Bendahara Sekolah</u></p>
                <p>NIP. ...........................</p>
            </div>
        </div>
    </div>

    <div class="no-print text-center my-4">
        <button onclick="window.print()" class="btn btn-primary px-4 rounded-pill font-weight-bold">PRINT LAPORAN</button>
        <button onclick="window.close()" class="btn btn-secondary px-4 rounded-pill font-weight-bold">TUTUP</button>
    </div>

</body>

</html>