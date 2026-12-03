<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

$bulan = isset($_POST['bulan']) ? $_POST['bulan'] : (isset($_GET['bulan']) ? $_GET['bulan'] : date('m'));
$tahun = isset($_POST['tahun']) ? $_POST['tahun'] : (isset($_GET['tahun']) ? $_GET['tahun'] : date('Y'));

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

$data_gaji = [];
if (isset($_POST['id_guru'])) {
    foreach ($_POST['id_guru'] as $key => $id_guru) {
        $q_guru = mysqli_query($conn, "SELECT nama, nip FROM guru WHERE id = '$id_guru'");
        $d_guru = mysqli_fetch_assoc($q_guru);
        $data_gaji[] = [
            'nama' => $d_guru['nama'],
            'nip'  => $d_guru['nip'],
            'total_jp' => $_POST['total_jp'][$key],
            'kurang_jp' => $_POST['kurang_jp'][$key],
            'gapok' => $_POST['val_gapok'][$key],
            'tunjangan' => $_POST['val_trans'][$key],
            'potongan' => $_POST['potongan'][$key],
            'total' => $_POST['total_terima'][$key]
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rekap Gaji Landscape - <?= $nama_bulan[$bulan] ?> <?= $tahun ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #e2e8f0;
            margin: 0;
            padding: 20px;
            color: #1e293b;
        }

        /* Pengaturan Kertas Landscape */
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .page {
            background: white;
            width: 277mm;
            /* Lebar A4 Landscape */
            min-height: 190mm;
            padding: 15mm;
            margin: 0 auto;
            border-radius: 4px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .no-print {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 100;
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .btn-print {
            background: #0f172a;
            color: white;
        }

        .btn-close {
            background: white;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        /* Header Modern */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .brand h1 {
            margin: 0;
            font-size: 20px;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .brand p {
            margin: 3px 0 0;
            font-size: 12px;
            color: #64748b;
        }

        .meta-report {
            text-align: right;
        }

        .meta-report h2 {
            margin: 0;
            font-size: 16px;
            color: #0f172a;
            text-transform: uppercase;
        }

        .badge-periode {
            display: inline-block;
            background: #f1f5f9;
            color: #0f172a;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            margin-top: 5px;
        }

        /* Table Design */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table thead th {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px;
            font-size: 11px;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.5px;
        }

        table tbody td {
            padding: 10px 12px;
            border: 1px solid #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
        }

        .guru-info {
            font-weight: 600;
            color: #0f172a;
        }

        .nip-info {
            font-size: 10px;
            color: #94a3b8;
            margin-top: 2px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .mono {
            font-family: 'JetBrains Mono', 'Courier New', monospace;
            font-size: 12px;
        }

        /* Stripes & Highlights */
        tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        .col-highlight {
            background-color: #f8fafc;
            font-weight: 600;
        }

        .negatif {
            color: #e11d48;
        }

        .positif {
            color: #059669;
            font-weight: 700;
        }

        /* Footer */
        .summary-container {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
        }

        .notes {
            font-size: 11px;
            color: #94a3b8;
            font-style: italic;
            max-width: 400px;
        }

        .grand-total-box {
            background: #0f172a;
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            text-align: right;
        }

        .grand-total-box span {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            opacity: 0.7;
        }

        .grand-total-box strong {
            font-size: 20px;
        }

        .ttd-section {
            margin-top: 40px;
            display: flex;
            justify-content: flex-end;
        }

        .ttd-box {
            text-align: center;
            width: 200px;
            font-size: 13px;
        }

        .ttd-line {
            margin-top: 60px;
            border-top: 1px solid #0f172a;
            font-weight: 700;
            padding-top: 5px;
            text-transform: uppercase;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .page {
                box-shadow: none;
                width: 100%;
                margin: 0;
                border: none;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="no-print">
        <a href="#" onclick="window.close()" class="btn btn-close">Batal</a>
        <a href="#" onclick="window.print()" class="btn btn-print">Cetak Laporan (PDF)</a>
    </div>

    <div class="page">
        <div class="header">
            <div class="brand">
                <h1>SMK PUTRA KABANDUNGAN</h1>
                <p>Sistem Administrasi Penggajian Guru & Staf Ver. 2.0</p>
            </div>
            <div class="meta-report">
                <h2>Rekapitulasi Gaji Bulanan</h2>
                <div class="badge-periode">
                    Periode: <?= $nama_bulan[$bulan] ?> <?= $tahun ?>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th width="3%">No</th>
                    <th width="20%">Nama Tenaga Pendidik</th>
                    <th width="8%" class="text-center">Total JP</th>
                    <th width="8%" class="text-center">Pot. JP</th>
                    <th width="12%" class="text-right">Gaji Pokok</th>
                    <th width="12%" class="text-right">Tunjangan</th>
                    <th width="12%" class="text-right">Potongan Lain</th>
                    <th width="15%" class="text-right col-highlight">Total Diterima (Netto)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $grand_total = 0;
                foreach ($data_gaji as $item):
                    $grand_total += $item['total'];
                ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td>
                            <div class="guru-info"><?= $item['nama'] ?></div>
                            <div class="nip-info">NIP: <?= $item['nip'] ?></div>
                        </td>
                        <td class="text-center mono"><?= $item['total_jp'] ?></td>
                        <td class="text-center mono negatif"><?= $item['kurang_jp'] ?></td>
                        <td class="text-right mono">Rp <?= number_format($item['gapok'], 0, ',', '.') ?></td>
                        <td class="text-right mono">Rp <?= number_format($item['tunjangan'], 0, ',', '.') ?></td>
                        <td class="text-right mono negatif">Rp <?= number_format($item['potongan'], 0, ',', '.') ?></td>
                        <td class="text-right mono col-highlight positif">
                            Rp <?= number_format($item['total'], 0, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary-container">
            <div class="notes">
                * Laporan ini dihasilkan secara otomatis oleh sistem.<br>
                * Gaji Pokok dihitung berdasarkan (Total JP - Potongan JP) x Rate Unit.<br>
                * Tunjangan meliputi Tunjangan Jabatan dan Transportasi Harian.
            </div>
            <div class="grand-total-box">
                <span>Total Dana Yang Dikeluarkan:</span>
                <strong>Rp <?= number_format($grand_total, 0, ',', '.') ?></strong>
            </div>
        </div>

        <div class="ttd-section">
            <div class="ttd-box">
                <p>Sukabumi, <?= date('d') ?> <?= $nama_bulan[date('m')] ?> <?= date('Y') ?><br>Kepala Program Keahlian,</p>
                <div class="ttd-line">Asep Rahman, S.Kom.</div>
                <div style="font-size: 11px; color: #64748b; margin-top: 4px;">NIP. 1122334455</div>
            </div>
        </div>
    </div>

</body>

</html>