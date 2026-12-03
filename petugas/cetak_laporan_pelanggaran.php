<?php
include '../includes/config.php';

/** @var mysqli $conn */

$tgl_awal  = $_GET['tgl_awal'];
$tgl_akhir = $_GET['tgl_akhir'];

// Query ambil semua data sesuai filter tanggal
$sql = "SELECT p.*, k.nama_kelas 
        FROM pelanggaran_siswa p
        LEFT JOIN kelas k ON p.kelas = k.id_kelas OR p.kelas = k.nama_kelas
        WHERE p.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ORDER BY p.tanggal ASC";
$query = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <style>
        @page {
            size: landscape;
            margin: 1cm;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #fff;
            color: #333;
        }

        /* Header Laporan Modern */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 3px solid #1e3a8a;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .brand h2 {
            margin: 0;
            color: #1e3a8a;
            text-transform: uppercase;
            font-size: 24px;
        }

        .brand p {
            margin: 0;
            color: #666;
            font-size: 13px;
        }

        .meta {
            text-align: right;
        }

        .meta span {
            display: block;
            font-size: 12px;
            color: #444;
        }

        /* Tabel Modern */
        .styled-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        }

        .styled-table thead tr {
            background-color: #1e3a8a;
            color: #ffffff;
            text-align: left;
        }

        .styled-table th,
        .styled-table td {
            padding: 12px 15px;
            border: 1px solid #e5e7eb;
        }

        .styled-table tbody tr:nth-of-type(even) {
            background-color: #f3f4f6;
        }

        .styled-table tbody tr:last-of-type {
            border-bottom: 2px solid #1e3a8a;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
        }

        .badge-point {
            background: #fee2e2;
            color: #991b1b;
        }

        .summary {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }

        .summary-box {
            background: #1e3a8a;
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            text-align: right;
        }

        .summary-box small {
            display: block;
            font-size: 11px;
            opacity: 0.8;
        }

        .summary-box span {
            font-size: 20px;
            font-weight: bold;
        }

        .footer-sign {
            margin-top: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 50px;
            text-align: center;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="report-header">
        <div class="brand">
            <h2>Laporan Pelanggaran Siswa</h2>
            <p>SMK Putra Kabandungan - Divisi Kedisiplinan</p>
        </div>
        <div class="meta">
            <span>Periode: <strong><?= date('d/m/Y', strtotime($tgl_awal)) ?></strong> s/d <strong><?= date('d/m/Y', strtotime($tgl_akhir)) ?></strong></span>
            <span>Dicetak pada: <?= date('d/m/Y H:i') ?></span>
        </div>
    </div>

    <table class="styled-table">
        <thead>
            <tr>
                <th style="width: 30px;">NO</th>
                <th style="width: 90px;">TANGGAL</th>
                <th>IDENTITAS SISWA</th>
                <th>KELAS</th>
                <th>JENIS PELANGGARAN</th>
                <th style="text-align: center;">POIN</th>
                <th>TINDAKAN</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $total = 0;
            while ($row = mysqli_fetch_assoc($query)):
                $total += $row['poin'];
            ?>
                <tr>
                    <td style="text-align: center;"><?= $no++ ?></td>
                    <td style="text-align: center;"><?= date('d/m/y', strtotime($row['tanggal'])) ?></td>
                    <td>
                        <strong><?= strtoupper($row['nama_siswa']) ?></strong><br>
                        <small>NIS: <?= $row['nis'] ?></small>
                    </td>
                    <td style="text-align: center;"><?= $row['nama_kelas'] ?? $row['kelas'] ?></td>
                    <td><?= $row['jenis_pelanggaran'] ?></td>
                    <td style="text-align: center;">
                        <span class="badge badge-point">- <?= $row['poin'] ?></span>
                    </td>
                    <td><?= $row['tindakan'] ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="summary">
        <div class="summary-box">
            <small>Total Akumulasi Poin Pelanggaran</small>
            <span><?= $total ?> POIN</span>
        </div>
    </div>

    <div class="footer-sign">
        <div>
            <p>Mengetahui,</p>
            <p><strong>Kepala Sekolah</strong></p>
            <div style="height: 60px;"></div>
            <p>( ................................ )</p>
        </div>
        <div></div>
        <div>
            <p>Sukabumi, <?= date('d F Y') ?></p>
            <p><strong>Kepala Kesiswaan</strong></p>
            <div style="height: 60px;"></div>
            <p>( ................................ )</p>
        </div>
    </div>

</body>

</html>