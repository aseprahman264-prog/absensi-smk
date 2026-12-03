<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// Proteksi Halaman
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// Menangkap filter bulan dan tahun
$bulan_pilih = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_pilih = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Array nama bulan Indonesia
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

// Query Akumulasi Bulanan (RFID & Manual)
$sql = "
    SELECT 
        res.nip, 
        res.nama, 
        res.jabatan,
        SUM(res.jp) as total_jp,
        SUM(CASE WHEN res.status = 'Hadir' THEN 1 ELSE 0 END) as jml_hadir,
        SUM(CASE WHEN res.status = 'Izin' THEN 1 ELSE 0 END) as jml_izin,
        SUM(CASE WHEN res.status = 'Sakit' THEN 1 ELSE 0 END) as jml_sakit,
        SUM(CASE WHEN res.status = 'Alpa' THEN 1 ELSE 0 END) as jml_alpa
    FROM (
        SELECT 
            a.nip, g.nama, g.jabatan, 'Hadir' as status,
            IFNULL((SELECT SUM(j.jumlah_jp) FROM jadwal j JOIN mapel m ON j.id_mapel = m.id 
                    WHERE m.id_guru = g.id AND j.hari = 
                    (CASE DAYNAME(a.tanggal)
                        WHEN 'Sunday' THEN 'Minggu' WHEN 'Monday' THEN 'Senin'
                        WHEN 'Tuesday' THEN 'Selasa' WHEN 'Wednesday' THEN 'Rabu'
                        WHEN 'Thursday' THEN 'Kamis' WHEN 'Friday' THEN 'Jumat'
                        WHEN 'Saturday' THEN 'Sabtu'
                    END)), 0) as jp
        FROM absensi_guru a 
        INNER JOIN guru g ON a.nip = g.nip 
        WHERE MONTH(a.tanggal) = '$bulan_pilih' AND YEAR(a.tanggal) = '$tahun_pilih'

        UNION ALL

        SELECT 
            ag.nip_guru as nip, g.nama, g.jabatan, ag.status, ag.jp
        FROM agenda_guru ag 
        INNER JOIN guru g ON ag.nip_guru = g.nip 
        WHERE MONTH(ag.tanggal) = '$bulan_pilih' AND YEAR(ag.tanggal) = '$tahun_pilih'
    ) AS res
    GROUP BY res.nip, res.nama, res.jabatan
    ORDER BY res.nama ASC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Bulanan - <?= $nama_bulan[$bulan_pilih] ?> <?= $tahun_pilih ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --luxury-grad: linear-gradient(135deg, #0F2027 0%, #203A43 50%, #2C5364 100%);
            --accent: #4318FF;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f0f2f5;
            color: #1B2559;
        }

        /* Layout Kertas */
        .paper {
            background: white;
            width: 210mm;
            min-height: 297mm;
            margin: 30px auto;
            padding: 20mm;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            position: relative;
        }

        /* Header / Kop Surat */
        .kop-surat {
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 4px double #1B2559;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .logo-box {
            width: 100px;
            padding-right: 20px;
        }

        .school-header {
            text-align: center;
            flex-grow: 1;
        }

        .school-header h4 {
            margin: 0;
            font-weight: 800;
            letter-spacing: 1px;
            color: #1B2559;
        }

        .school-header h2 {
            margin: 5px 0;
            font-weight: 800;
            color: var(--accent);
        }

        .school-header p {
            margin: 0;
            font-size: 0.85rem;
            color: #707EAE;
            font-weight: 600;
        }

        .report-subtitle {
            text-align: center;
            margin-bottom: 30px;
            text-transform: uppercase;
        }

        .report-subtitle h5 {
            font-weight: 800;
            border-bottom: 2px solid #EEE;
            display: inline-block;
            padding-bottom: 5px;
        }

        /* Tabel Styling */
        .table-luxury {
            border: 1px solid #E0E5F2;
            border-radius: 12px;
            overflow: hidden;
        }

        .table-luxury thead th {
            background: #F8FAFF;
            border: none;
            color: #A3AED0;
            font-size: 0.7rem;
            letter-spacing: 1.5px;
            padding: 15px;
            text-transform: uppercase;
        }

        .table-luxury tbody td {
            padding: 18px 12px;
            vertical-align: middle;
            border-bottom: 1px solid #F4F7FE;
            font-weight: 600;
        }

        .jp-badge {
            background: #EEF2FF;
            color: var(--accent);
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 1rem;
        }

        .hisa-item {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 800;
            margin: 0 2px;
        }

        /* Footer & TTD */
        .footer-info {
            margin-top: 50px;
            font-size: 0.75rem;
            color: #A3AED0;
            border-top: 1px solid #F4F7FE;
            padding-top: 15px;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .paper {
                box-shadow: none;
                margin: 0;
                width: 100%;
                padding: 10mm;
                border: none;
            }

            .no-print {
                display: none;
            }

            .table-luxury thead th {
                background: #F8FAFF !important;
                -webkit-print-color-adjust: exact;
            }

            .hisa-item {
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <div class="paper">
        <div class="kop-surat">
            <div class="logo-box">
                <img src="../assets/img/logo.png" width="90" alt="Logo">
            </div>
            <div class="school-header">
                <h4>PEMERINTAH PROVINSI JAWA BARAT</h4>
                <h4>DINAS PENDIDIKAN</h4>
                <h2>SMK PUTRA KABANDUNGAN</h2>
                <p>Jl. Raya Tugubandung No. 101, Sukabumi | Email: info@smkputkab.sch.id</p>
            </div>
        </div>

        <div class="report-subtitle">
            <h5>REKAPITULASI KEHADIRAN BULANAN GURU</h5>
            <p class="font-weight-bold">Periode: <?= strtoupper($nama_bulan[$bulan_pilih]) ?> <?= $tahun_pilih ?></p>
        </div>

        <table class="table table-luxury text-center">
            <thead>
                <tr>
                    <th width="5%">NO</th>
                    <th class="text-left">NAMA GURU / NIP</th>
                    <th>H</th>
                    <th>I</th>
                    <th>S</th>
                    <th>A</th>
                    <th>TOTAL JP</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                if (mysqli_num_rows($result) > 0):
                    while ($row = mysqli_fetch_assoc($result)):
                ?>
                        <tr>
                            <td class="text-muted"><?= $no++ ?></td>
                            <td class="text-left">
                                <div class="text-dark"><?= htmlspecialchars($row['nama']) ?></div>
                                <small class="text-muted" style="font-size: 0.7rem;">NIP. <?= $row['nip'] ?></small>
                            </td>
                            <td>
                                <div class="hisa-item" style="background:#E6FFFA; color:#05CD99;"><?= $row['jml_hadir'] ?></div>
                            </td>
                            <td>
                                <div class="hisa-item" style="background:#FFF9F0; color:#FFB547;"><?= $row['jml_izin'] ?></div>
                            </td>
                            <td>
                                <div class="hisa-item" style="background:#F0FFF4; color:#01B574;"><?= $row['jml_sakit'] ?></div>
                            </td>
                            <td>
                                <div class="hisa-item" style="background:#FFF5F5; color:#EE5D50;"><?= $row['jml_alpa'] ?></div>
                            </td>
                            <td>
                                <span class="jp-badge"><?= $row['total_jp'] ?></span>
                            </td>
                        </tr>
                    <?php endwhile;
                else: ?>
                    <tr>
                        <td colspan="7" class="py-5 text-muted">Data absensi bulan ini tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="row mt-5">
            <div class="col-8"></div>
            <div class="col-4 text-center">
                <p class="mb-5">Sukabumi, <?= date('d') ?> <?= $nama_bulan[date('m')] ?> <?= date('Y') ?><br>Kepala Sekolah,</p>
                <div style="height: 60px;"></div>
                <p class="font-weight-bold mb-0"><u>Dr. NAMA KEPALA SEKOLAH</u></p>
                <p class="small text-muted">NIP. 19800101XXXXXXXXXX</p>
            </div>
        </div>

        <div class="footer-info d-flex justify-content-between">
            <span><i class="mdi mdi-printer mr-1"></i> Dicetak pada: 27/04/2026 19:48</span>
            <span><i class="mdi mdi-account-circle mr-1"></i> Oleh Petugas: <?= $_SESSION['nama'] ?></span>
        </div>

        <div class="no-print text-center mt-5">
            <button onclick="window.print()" class="btn btn-dark btn-lg px-5 shadow-lg" style="border-radius: 12px;">
                <i class="mdi mdi-printer mr-2"></i> Cetak Sekarang
            </button>
            <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4 ml-2" style="border-radius: 12px;">Tutup</button>
        </div>
    </div>

</body>

</html>