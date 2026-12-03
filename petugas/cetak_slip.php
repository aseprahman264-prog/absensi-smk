<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

// 1. Ambil Parameter URL
$id_guru = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';
$bulan   = isset($_GET['bulan']) ? mysqli_real_escape_string($conn, $_GET['bulan']) : date('m');
$tahun   = isset($_GET['tahun']) ? mysqli_real_escape_string($conn, $_GET['tahun']) : date('Y');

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

// 2. Query Ambil Data dari Tabel Guru & Hitung Kehadiran
$sql = "SELECT g.*, 
        -- Logika Tunjangan Jabatan Otomatis (Jika di DB 0, maka pakai CASE ini)
        CASE 
            WHEN g.tunjangan_jabatan > 0 THEN g.tunjangan_jabatan
            WHEN g.jabatan = 'Kepala Sekolah' THEN 500000
            WHEN g.jabatan = 'Wakil Kepala Sekolah' THEN 350000
            WHEN g.jabatan = 'Ketua Program' THEN 250000
            ELSE 150000 
        END as nominal_tunjangan,
        -- Hitung Kehadiran dari tabel absensi_guru
        (SELECT COUNT(*) FROM absensi_guru WHERE nip = g.nip AND MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun') as total_hadir
        FROM guru g WHERE g.id = '$id_guru'";

$query = mysqli_query($conn, $sql);
if (!$query) {
    die("Error: " . mysqli_error($conn));
}
$guru = mysqli_fetch_assoc($query);

// 3. Variabel Perhitungan
$rate_jp          = 9000;
$total_jp         = $guru['total_jp'] ?: 0;
$transport_harian = $guru['transport'] ?: 0;
$tunj_jabatan     = $guru['nominal_tunjangan'];

$total_transport  = $guru['total_hadir'] * $transport_harian;
$gaji_pokok_jp    = $total_jp * $rate_jp;
$take_home_pay    = $gaji_pokok_jp + $total_transport + $tunj_jabatan;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - <?= $guru['nama'] ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4318FF;
            --dark: #1B2559;
            --muted: #A3AED0;
            --bg: #F4F7FE;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--dark);
            margin: 0;
            padding: 40px 0;
        }

        .slip-card {
            background: #fff;
            max-width: 750px;
            margin: 0 auto;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.05);
            padding: 40px;
            position: relative;
        }

        .slip-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: linear-gradient(90deg, var(--primary), #868CFF);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #E9EDF7;
            padding-bottom: 25px;
            margin-bottom: 25px;
        }

        .brand h2 {
            margin: 0;
            color: var(--primary);
            font-weight: 800;
        }

        .period-badge {
            background: var(--bg);
            padding: 10px 20px;
            border-radius: 12px;
            text-align: right;
        }

        .employee-section {
            display: flex;
            gap: 25px;
            background: #F8F9FF;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            align-items: center;
        }

        .emp-photo {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
            border: 3px solid #fff;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            flex-grow: 1;
        }

        .info-item span {
            display: block;
            font-size: 10px;
            color: var(--muted);
            font-weight: 700;
            text-transform: uppercase;
        }

        .info-item p {
            margin: 0;
            font-weight: 700;
            font-size: 14px;
        }

        .table-salary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .table-salary th {
            text-align: left;
            font-size: 11px;
            color: var(--muted);
            text-transform: uppercase;
            padding: 10px;
            border-bottom: 1px solid #E9EDF7;
        }

        .table-salary td {
            padding: 15px 10px;
            border-bottom: 1px solid #E9EDF7;
            font-size: 14px;
            font-weight: 600;
        }

        .total-box {
            background: var(--primary);
            color: #fff;
            padding: 20px;
            border-radius: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .total-amount {
            font-size: 24px;
            font-weight: 800;
        }

        .footer-sig {
            margin-top: 50px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            text-align: center;
        }

        .sig-box {
            margin-top: 60px;
            font-weight: 700;
        }

        .sig-box span {
            display: block;
            border-top: 1px solid var(--dark);
            padding-top: 5px;
            width: 180px;
            margin: 0 auto;
        }

        .btn-print {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--primary);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 50px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 10px 20px rgba(67, 24, 255, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 999;
        }

        @media print {
            .btn-print {
                display: none;
            }

            body {
                padding: 0;
                background: white;
            }

            .slip-card {
                box-shadow: none;
                border: 1px solid #E9EDF7;
            }
        }
    </style>
</head>

<body>

    <button class="btn-print" onclick="window.print()">
        <i class="fa-solid fa-print"></i> CETAK SLIP GAJI
    </button>

    <div class="slip-card">
        <div class="header">
            <div class="brand">
                <h2>SMK PUTRA KABANDUNGAN</h2>
                <p style="margin:0; font-size:11px; color:var(--muted); font-weight:700;">SISTEM INFORMASI MANAJEMEN GAJI</p>
            </div>
            <div class="period-badge">
                <span style="font-size:10px; font-weight:700; color:var(--muted);">PERIODE</span><br>
                <strong><?= $nama_bulan[$bulan] ?> <?= $tahun ?></strong>
            </div>
        </div>

        <div class="employee-section">
            <img src="../assets/img/guru/<?= $guru['foto'] ?: 'default.png' ?>" class="emp-photo" alt="Foto Guru">
            <div class="info-grid">
                <div class="info-item">
                    <span>Nama Penerima</span>
                    <p><?= $guru['nama'] ?></p>
                </div>
                <div class="info-item">
                    <span>Jabatan</span>
                    <p><?= $guru['jabatan'] ?></p>
                </div>
                <div class="info-item">
                    <span>NIP / ID</span>
                    <p><?= $guru['nip'] ?></p>
                </div>
                <div class="info-item">
                    <span>Kehadiran</span>
                    <p><?= $guru['total_hadir'] ?> Hari Hadir</p>
                </div>
            </div>
        </div>

        <table class="table-salary">
            <thead>
                <tr>
                    <th>Deskripsi Pendapatan</th>
                    <th style="text-align:center;">Volume</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Gaji Pokok (Berdasarkan Jam Pelajaran)</td>
                    <td style="text-align:center;"><?= $total_jp ?> JP</td>
                    <td style="text-align:right;">Rp <?= number_format($gaji_pokok_jp, 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td>Tunjangan Transportasi Harian</td>
                    <td style="text-align:center;"><?= $guru['total_hadir'] ?> Hari</td>
                    <td style="text-align:right;">Rp <?= number_format($total_transport, 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td>Tunjangan Jabatan (<?= $guru['jabatan'] ?>)</td>
                    <td style="text-align:center;">1 Bln</td>
                    <td style="text-align:right;">Rp <?= number_format($tunj_jabatan, 0, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>

        <div class="total-box">
            <div style="font-weight:600;">TAKE HOME PAY (TOTAL DITERIMA)</div>
            <div class="total-amount">Rp <?= number_format($take_home_pay, 0, ',', '.') ?></div>
        </div>

        <div class="footer-sig">
            <div>
                <p style="font-size:11px; color:var(--muted);">Diterima Oleh,</p>
                <div class="sig-box"><span><?= $guru['nama'] ?></span></div>
            </div>
            <div>
                <p style="font-size:11px; color:var(--muted);">Bendahara Sekolah,</p>
                <div class="sig-box"><span>Admin SIM Gaji</span></div>
            </div>
        </div>

        <div style="margin-top:40px; text-align:center; color:var(--muted); font-size:9px; border-top:1px solid #E9EDF7; padding-top:15px;">
            <i class="fa-solid fa-shield-check" style="color:#05CD99;"></i> Dokumen ini sah dan diterbitkan secara otomatis oleh sistem penggajian SMK Putra Kabandungan.
        </div>
    </div>

</body>

</html>