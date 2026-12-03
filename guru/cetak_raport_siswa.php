<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

/** @var mysqli $conn */

$id_siswa = $_GET['id_siswa'];
// Update status cetak jadi hijau di dashboard
mysqli_query($conn, "UPDATE siswa SET status_cetak = 1 WHERE id = '$id_siswa'");

// Ambil Data Siswa & Kelas
$q = mysqli_query($conn, "SELECT s.*, k.nama_kelas, k.wali_kelas FROM siswa s JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id = '$id_siswa'");
$s = mysqli_fetch_assoc($q);

// Fungsi Hitung Nilai (Versi Aman Anti-Error)
if (!function_exists('hitungNilaiRaporIndividu')) {
    function hitungNilaiRaporIndividu($koneksi, $id_s, $id_m)
    {
        $query = mysqli_query($koneksi, "SELECT 
            AVG(CASE WHEN jenis_nilai LIKE 'UH%' THEN skor END) as uh, 
            AVG(CASE WHEN jenis_nilai LIKE 'STS%' THEN skor END) as sts, 
            AVG(CASE WHEN jenis_nilai LIKE 'SAS%' THEN skor END) as sas 
            FROM nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m'");
        $d = mysqli_fetch_assoc($query);
        // Perbaikan untuk PHP versi lama (sebelum 7.0)
        $n_uh  = isset($d['uh']) ? $d['uh'] : 0;
        $n_sts = isset($d['sts']) ? $d['sts'] : 0;
        $n_sas = isset($d['sas']) ? $d['sas'] : 0;
        if ($n_uh == 0 && $n_sts == 0 && $n_sas == 0) return null;
        return round(($n_uh * 0.4) + ($n_sts * 0.3) + ($n_sas * 0.3));
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>RAPOR_<?= $s['nama'] ?></title>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff !important;
            }

            .page-container {
                box-shadow: none !important;
                margin: 0 !important;
                width: 100% !important;
            }
        }

        body {
            background: #F4F7FE;
            font-family: 'Plus Jakarta Sans', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .page-container {
            background: #fff;
            width: 210mm;
            min-height: 297mm;
            margin: auto;
            padding: 20mm;
            position: relative;
            box-shadow: 0 0 50px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        /* WM MEWAH - POSISI TENGAH */
        .watermark-luxury {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            font-weight: 900;
            color: rgba(27, 37, 89, 0.03);
            white-space: nowrap;
            pointer-events: none;
            z-index: 0;
            letter-spacing: 10px;
            border: 10px solid rgba(27, 37, 89, 0.03);
            padding: 20px;
        }

        /* KOP SURAT */
        .kop {
            display: flex;
            align-items: center;
            border-bottom: 4px solid #1B2559;
            padding-bottom: 15px;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }

        .kop-text {
            flex: 1;
            text-align: center;
        }

        .kop-text h2 {
            margin: 0;
            color: #1B2559;
            font-size: 24px;
            text-transform: uppercase;
        }

        .kop-text p {
            margin: 5px 0 0;
            font-size: 11px;
            color: #666;
        }

        /* HEADER DATA SISWA */
        .student-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            background: linear-gradient(to right, #f8f9ff, #ffffff);
            padding: 20px;
            border-radius: 15px;
            border: 1px solid #eef0f7;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }

        .info-group b {
            color: #1B2559;
            display: block;
            font-size: 10px;
            text-transform: uppercase;
            opacity: 0.6;
        }

        .info-group span {
            font-size: 16px;
            font-weight: 800;
            color: #333;
        }

        /* TABEL NILAI FULL COLOR */
        table {
            width: 100%;
            border-collapse: collapse;
            position: relative;
            z-index: 1;
            border-radius: 10px;
            overflow: hidden;
        }

        th {
            background: #1B2559;
            color: #fff;
            padding: 15px;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #edf2f7;
            font-size: 13px;
        }

        tr:nth-child(even) {
            background: #fcfdfe;
        }

        .nilai-circle {
            width: 45px;
            height: 45px;
            background: #4318FF;
            color: #fff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
            margin: auto;
            box-shadow: 0 4px 10px rgba(67, 24, 255, 0.2);
        }

        .nilai-merah {
            background: #FF0080 !important;
            box-shadow: 0 4px 10px rgba(255, 0, 128, 0.2) !important;
        }

        /* SIGNATURE AREA */
        .footer-sign {
            display: flex;
            justify-content: space-between;
            margin-top: 60px;
            position: relative;
            z-index: 1;
        }

        .sign-box {
            text-align: center;
            width: 220px;
        }

        .sign-space {
            height: 80px;
            margin: 10px 0;
            position: relative;
        }

        .digital-stamp {
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0.05;
            width: 100px;
        }

        .btn-print-float {
            position: fixed;
            bottom: 40px;
            right: 40px;
            background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
            color: #000;
            padding: 15px 35px;
            border-radius: 50px;
            border: none;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(184, 134, 11, 0.4);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>

<body>

    <button class="btn-print-float no-print" onclick="window.print()">
        <span style="font-size: 20px;">🖨️</span> PRINT EXECUTIVE REPORT
    </button>

    <div class="page-container">
        <div class="watermark-luxury">ELITE ACADEMY</div>

        <div class="kop">
            <img src="../assets/img/logo_sekolah.png" width="80" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3534/3534033.png'">
            <div class="kop-text">
                <p style="margin:0; font-weight: 800; color: #B8860B; letter-spacing: 2px;">PEMERINTAH PROVINSI DKI JAKARTA</p>
                <h2>SMK NEGERI INDONESIA ELITE</h2>
                <p>Jl. Pendidikan No. 123, Jakarta Selatan | Telp: (021) 123456 | Website: www.smknelite.sch.id</p>
            </div>
            <div style="width: 80px;"></div>
        </div>

        <div class="student-info">
            <div class="info-group">
                <b>Student Name</b>
                <span><?= strtoupper($s['nama']) ?></span>
            </div>
            <div class="info-group">
                <b>Class / Unit</b>
                <span><?= $s['nama_kelas'] ?></span>
            </div>
            <div class="info-group">
                <b>Student ID (NISN)</b>
                <span><?= $s['nis'] ?></span>
            </div>
            <div class="info-group">
                <b>Semester / Year</b>
                <span>Ganjil / 2025-2026</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th style="text-align:left;">Mata Pelajaran</th>
                    <th>Nilai Akhir</th>
                    <th style="text-align:left;">Capaian Kompetensi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $q_mapel = mysqli_query($conn, "SELECT * FROM mapel ORDER BY nama_mapel ASC");
                while ($m = mysqli_fetch_assoc($q_mapel)) {
                    $na = hitungNilaiRaporIndividu($conn, $s['id'], $m['id']);
                    if ($na === null) continue;
                    $is_merah = ($na < 75) ? 'nilai-merah' : '';
                ?>
                    <tr>
                        <td align="center" style="color: #999;"><?= $no++ ?></td>
                        <td><b style="color: #1B2559;"><?= $m['nama_mapel'] ?></b></td>
                        <td align="center">
                            <div class="nilai-circle <?= $is_merah ?>"><?= $na ?></div>
                        </td>
                        <td style="font-size: 11px; color: #555; line-height: 1.5;">
                            <?php if ($na >= 75): ?>
                                <span style="color: #2ecc71; font-weight: 700;">● Excellent:</span> Sangat baik dalam menguasai seluruh materi dan kompetensi yang diajarkan.
                            <?php else: ?>
                                <span style="color: #FF0080; font-weight: 700;">● Need Support:</span> Perlu bimbingan tambahan dan pengayaan pada beberapa modul pelajaran.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <div class="footer-sign">
            <div class="sign-box">
                <p>Mengetahui,</p>
                <p style="margin-top:-10px;">Orang Tua / Wali</p>
                <div class="sign-space"></div>
                <b>( ..................................... )</b>
            </div>
            <div class="sign-box">
                <p>Jakarta, <?= date('d F Y') ?></p>
                <p style="margin-top:-10px;">Wali Kelas</p>
                <div class="sign-space">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/3/3a/Jon_Hancock_Signature.png" class="digital-stamp">
                </div>
                <b style="color: #1B2559; border-bottom: 2px solid #B8860B;"><u><?= strtoupper($s['wali_kelas']) ?></u></b>
                <br><small>NIP. 19870612 201001 1 003</small>
            </div>
        </div>
    </div>

</body>

</html>