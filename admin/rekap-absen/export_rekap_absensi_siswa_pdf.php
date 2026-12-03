<?php
// 1. KONEKSI & SETTING DASAR
include "../../includes/config.php";

/** @var mysqli $conn */

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// 2. TANGKAP DATA DARI URL
$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$bulan_get = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_pilihan = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$bulan_pilihan = str_pad($bulan_get, 2, '0', STR_PAD_LEFT);

if (empty($id_kelas)) {
    die("Error: ID Kelas tidak ditemukan!");
}

// 3. AMBIL DATA DARI TABEL setting_sekolah
$query_setting = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$res_set = ($query_setting) ? mysqli_fetch_assoc($query_setting) : [];

$nama_sekolah   = isset($res_set['nama_sekolah']) ? $res_set['nama_sekolah'] : "SMK PUTRA KABANDUNGAN";
$logo_db        = isset($res_set['logo_sekolah']) ? $res_set['logo_sekolah'] : "";
$tahun_ajaran   = isset($res_set['tahun_ajaran']) ? $res_set['tahun_ajaran'] : "-";
$alamat_sekolah = isset($res_set['alamat']) ? $res_set['alamat'] : "";

// 4. AMBIL DATA KELAS & WALI KELAS
$query_kelas = mysqli_query($conn, "SELECT nama_kelas, wali_kelas FROM kelas WHERE id_kelas = '$id_kelas'");
$data_kelas = ($query_kelas) ? mysqli_fetch_assoc($query_kelas) : [];

$nama_kelas_aktif = isset($data_kelas['nama_kelas']) ? $data_kelas['nama_kelas'] : "Kelas Tidak Ditemukan";
$nama_wali        = isset($data_kelas['wali_kelas']) ? $data_kelas['wali_kelas'] : "..........................";

// 5. HITUNG HARI EFEKTIF
$query_hari = mysqli_query($conn, "SELECT COUNT(DISTINCT tanggal) as jml_hari FROM absensi_siswa 
              WHERE id_kelas = '$id_kelas' 
              AND MONTH(tanggal) = '$bulan_pilihan' 
              AND YEAR(tanggal) = '$tahun_pilihan'
              AND DAYOFWEEK(tanggal) != 1");

$data_hari = ($query_hari) ? mysqli_fetch_assoc($query_hari) : [];
$total_hari_efektif = (isset($data_hari['jml_hari']) && $data_hari['jml_hari'] > 0) ? $data_hari['jml_hari'] : 20;

// 6. QUERY UTAMA DATA REKAP SISWA (DIOPTIMALKAN & SINKRON RFID)
$sql = "SELECT 
            s.nama, 
            s.nis,
            COUNT(DISTINCT CASE WHEN LOWER(a.status) REGEXP 'hadir|masuk|tepat|terlambat|ada' THEN a.tanggal END) as total_hadir,
            COUNT(DISTINCT CASE WHEN LOWER(a.status) REGEXP 'izin|sakit|i|s' THEN a.tanggal END) as total_izin,
            COUNT(DISTINCT CASE WHEN LOWER(a.status) REGEXP 'alpa|a|tanpa' THEN a.tanggal END) as total_alpa
        FROM siswa s
        LEFT JOIN absensi_siswa a ON TRIM(s.nis) = TRIM(a.nis)
            AND MONTH(a.tanggal) = '$bulan_pilihan' 
            AND YEAR(a.tanggal) = '$tahun_pilihan'
        WHERE s.id_kelas = '$id_kelas'
          AND (s.status = 'Aktif' OR s.status = 'aktif' OR s.status IS NULL)
        GROUP BY s.nis, s.nama
        ORDER BY s.nama ASC";

$query_rekap = mysqli_query($conn, $sql);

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
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>REKAP_ABSENSI_<?php echo strtoupper($nama_kelas_aktif); ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            color: #333;
            margin: 0;
            padding: 30px;
            background: #fff;
        }

        .header-container {
            display: flex;
            align-items: center;
            border-bottom: 4px solid #4e73df;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .logo-img {
            width: 90px;
            height: 90px;
            object-fit: contain;
            margin-right: 25px;
            filter: drop-shadow(2px 4px 6px rgba(0, 0, 0, 0.1));
        }

        .logo-placeholder {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #4e73df, #224abe);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 25px;
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.4);
        }

        .header-text h1 {
            margin: 0;
            font-size: 24px;
            color: #2e59d9;
            letter-spacing: 1px;
        }

        .header-text h2 {
            margin: 0;
            font-size: 18px;
            color: #5a5c69;
            text-transform: uppercase;
        }

        .header-text p {
            margin: 5px 0 0 0;
            font-size: 12px;
            color: #858796;
            font-style: italic;
        }

        .info-grid {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }

        .info-box {
            flex: 1;
            padding: 15px;
            border-radius: 12px;
            color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .bg-primary {
            background: linear-gradient(135deg, #4e73df, #224abe);
        }

        .bg-success {
            background: linear-gradient(135deg, #1cc88a, #13855c);
        }

        .bg-info {
            background: linear-gradient(135deg, #36b9cc, #258391);
        }

        .info-box .label {
            font-size: 10px;
            text-transform: uppercase;
            opacity: 0.9;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .info-box .value {
            font-size: 15px;
            font-weight: 700;
        }

        .table-laporan {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
            border-radius: 10px;
            border: 1px solid #e3e6f0;
        }

        .table-laporan th {
            background-color: #4e73df;
            color: white;
            padding: 15px 10px;
            font-size: 11px;
            text-transform: uppercase;
            border: none;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .table-laporan td {
            padding: 12px 10px;
            border-bottom: 1px solid #e3e6f0;
            font-size: 13px;
            text-align: center;
        }

        .table-laporan tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .table-laporan tr:hover {
            background-color: #f1f4ff;
        }

        .text-left {
            text-align: left !important;
            padding-left: 20px !important;
            font-weight: 600;
            color: #2e59d9;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 11px;
            display: inline-block;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .low {
            background-color: #ffe5e5;
            color: #e74a3b;
        }

        .mid {
            background-color: #fff4e5;
            color: #f6c23e;
        }

        .high {
            background-color: #e5f9f0;
            color: #1cc88a;
        }

        .footer-ttd {
            margin-top: 50px;
            display: flex;
            justify-content: flex-end;
        }

        .ttd-box {
            text-align: center;
            width: 250px;
        }

        .ttd-line {
            margin-top: 70px;
            border-top: 2px solid #333;
            font-weight: 700;
            padding-top: 5px;
            text-transform: uppercase;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
                margin: 0;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .info-grid {
                display: flex !important;
                flex-direction: row !important;
            }

            .info-box {
                flex: 1 !important;
                margin: 5px !important;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="background:#4e73df; color:white; border:none; padding:10px 25px; border-radius:8px; cursor:pointer; font-weight:bold; box-shadow: 0 4px 10px rgba(78,115,223,0.3);">
            🖨️ CETAK LAPORAN
        </button>
    </div>

    <div class="header-container">
        <?php if (!empty($logo_db) && file_exists("../../assets/img/" . $logo_db)): ?>
            <img src="../../assets/img/<?php echo $logo_db; ?>" class="logo-img">
        <?php else: ?>
            <div class="logo-placeholder">SMK</div>
        <?php endif; ?>
        <div class="header-text">
            <h1>REKAPITULASI ABSENSI SISWA</h1>
            <h2><?php echo $nama_sekolah; ?></h2>
            <p><?php echo $alamat_sekolah; ?> • Tahun Ajaran: <?php echo $tahun_ajaran; ?></p>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-box bg-primary">
            <div class="label">Kelas / Rombel</div>
            <div class="value"><?php echo strtoupper($nama_kelas_aktif); ?></div>
        </div>
        <div class="info-box bg-info">
            <div class="label">Periode Laporan</div>
            <div class="value"><?php echo $bulan_indo[$bulan_pilihan]; ?> <?php echo $tahun_pilihan; ?></div>
        </div>
        <div class="info-box bg-success">
            <div class="label">Hari Kerja Efektif</div>
            <div class="value"><?php echo $total_hari_efektif; ?> Hari</div>
        </div>
    </div>

    <table class="table-laporan">
        <thead>
            <tr>
                <th width="40">NO</th>
                <th width="100">NIS</th>
                <th class="text-left">NAMA LENGKAP SISWA</th>
                <th width="50">H</th>
                <th width="50">I/S</th>
                <th width="50">A</th>
                <th width="100">SKOR (%)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            while ($row = mysqli_fetch_assoc($query_rekap)):
                $h = (int)$row['total_hadir'];
                $i = (int)$row['total_izin'];
                $a_manual = (int)$row['total_alpa'];

                $alpa = ($total_hari_efektif - ($h + $i));
                if ($alpa < 0) $alpa = 0;
                if ($a_manual > $alpa) $alpa = $a_manual;

                $hadir_izin = $h + $i;
                $pct = ($total_hari_efektif > 0) ? round(($hadir_izin / $total_hari_efektif) * 100) : 0;

                $status_class = "high";
                if ($pct < 75) $status_class = "low";
                elseif ($pct < 90) $status_class = "mid";
            ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td style="color: #858796; font-family: 'Courier New', monospace;"><?php echo $row['nis']; ?></td>
                    <td class="text-left"><?php echo strtoupper($row['nama']); ?></td>
                    <td style="color: #1cc88a; font-weight: 700;"><?php echo $h; ?></td>
                    <td style="color: #36b9cc; font-weight: 700;"><?php echo $i; ?></td>
                    <td style="color: #e74a3b; font-weight: 700;"><?php echo $alpa; ?></td>
                    <td><span class="badge <?php echo $status_class; ?>"><?php echo $pct; ?>%</span></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="footer-ttd">
        <div class="ttd-box">
            <div style="font-size: 13px; color: #5a5c69; margin-bottom: 10px;">
                Dicetak pada: <?php echo date('d') . ' ' . $bulan_indo[date('m')] . ' ' . date('Y'); ?>
            </div>
            <p style="margin:0;">Wali Kelas,</p>
            <div class="ttd-line"><?php echo $nama_wali; ?></div>
            <div style="font-size: 11px; color: #858796;">NIP. .............................</div>
        </div>
    </div>

</body>

</html>