<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// 1. Ambil ID Pelanggaran & Data Setting Sekolah
$id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

// Ambil Setting Sekolah
$res_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = mysqli_fetch_assoc($res_set);

// Ambil Data Pelanggaran
$res_p = mysqli_query($conn, "SELECT * FROM pelanggaran_siswa WHERE id = '$id'");
$d = mysqli_fetch_assoc($res_p);

if (!$d) {
    die("<h2 style='color:red; text-align:center;'>Data Tidak Ditemukan!</h2>");
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>SP - <?= $d['nama_siswa'] ?></title>
    <style>
        @page {
            size: A4;
            margin: 0;
        }

        body {
            font-family: 'Helvetica', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f4f4f4;
        }

        .sheet {
            background: white;
            width: 210mm;
            height: 297mm;
            margin: 0 auto;
            position: relative;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 20px;
            background: #b91c1c;
            border-right: 5px solid #1e3a8a;
        }

        .main {
            padding: 40px 50px 40px 70px;
        }

        /* Header Dinamis */
        .header {
            display: flex;
            align-items: center;
            border-bottom: 4px solid #1e3a8a;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }

        .logo img {
            width: 80px;
            height: 80px;
            object-fit: contain;
        }

        .sch-info {
            margin-left: 20px;
        }

        .sch-info h1 {
            margin: 0;
            font-size: 24px;
            color: #1e3a8a;
            text-transform: uppercase;
        }

        .sch-info p {
            margin: 0;
            font-size: 12px;
            color: #475569;
        }

        .title {
            text-align: center;
            margin: 30px 0;
        }

        .title h2 {
            font-size: 26px;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 0;
            color: #1e293b;
            border-bottom: 2px solid #b91c1c;
            display: inline-block;
            padding-bottom: 5px;
        }

        .no-surat {
            font-size: 14px;
            margin-top: 10px;
            font-weight: bold;
        }

        /* Card Data Siswa */
        .card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            border-left: 8px solid #1e3a8a;
            margin-bottom: 30px;
        }

        .card table {
            width: 100%;
        }

        .label {
            color: #64748b;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            width: 150px;
        }

        .val {
            font-size: 16px;
            font-weight: bold;
            color: #1e293b;
        }

        /* Violation Box */
        .v-box {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 25px;
            position: relative;
        }

        .point {
            position: absolute;
            top: -15px;
            right: 20px;
            background: #b91c1c;
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 900;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .footer {
            margin-top: 80px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 100px;
            text-align: center;
        }

        .sign {
            border-top: 2px solid #1e293b;
            padding-top: 10px;
            font-weight: bold;
            margin-top: 80px;
        }

        @media print {
            body {
                background: none;
            }

            .sheet {
                margin: 0;
                box-shadow: none;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="sheet">
        <div class="sidebar"></div>
        <div class="main">
            <div class="header">
                <div class="logo"><img src="../assets/img/<?= $s['logo_sekolah'] ?>" alt="Logo"></div>
                <div class="sch-info">
                    <h1><?= $s['nama_sekolah'] ?></h1>
                    <p>NPSN: <?= $s['npsn'] ?> | Email: <?= $s['email_sekolah'] ?></p>
                    <p><?= $s['alamat'] ?>, <?= $s['kabupaten_kota'] ?> | Telp: <?= $s['telp_sekolah'] ?></p>
                </div>
            </div>

            <div class="title">
                <h2>SURAT PERINGATAN</h2>
                <div class="no-surat">NOMOR: <?= $d['id'] ?>/SP/<?= $s['tahun_ajaran'] ?></div>
            </div>

            <div class="card">
                <table>
                    <tr>
                        <td class="label">Nama Lengkap</td>
                        <td class="val">: <?= strtoupper($d['nama_siswa']) ?></td>
                    </tr>
                    <tr>
                        <td class="label">NIS</td>
                        <td class="val">: <?= $d['nis'] ?></td>
                    </tr>
                    <tr>
                        <td class="label">Kelas</td>
                        <td class="val">: <?= $d['kelas'] ?></td>
                    </tr>
                </table>
            </div>

            <div class="v-box">
                <div class="point">- <?= $d['poin'] ?> POIN</div>
                <h4 style="margin:0 0 15px 0; color:#b91c1c;">RINCIAN PELANGGARAN :</h4>
                <p><strong>Jenis Pelanggaran:</strong><br><?= $d['jenis_pelanggaran'] ?></p>
                <p><strong>Tindakan/Sanksi Sekolah:</strong><br><?= $d['tindakan'] ?></p>
            </div>

            <p style="margin-top:40px; font-style:italic; font-size:13px; color:#64748b;">
                "Surat ini dikeluarkan sebagai bentuk pembinaan. Kami berharap kerja sama dari orang tua/wali murid demi kebaikan masa depan siswa."
            </p>

            <div class="footer">
                <div>
                    <p>Orang Tua / Wali Murid</p>
                    <div class="sign">( ____________________ )</div>
                </div>
                <div>
                    <p><?= $s['kabupaten_kota'] ?>, <?= date('d F Y') ?><br>Kepala Sekolah,</p>
                    <div class="sign"><?= $s['kepsek'] ?></div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>