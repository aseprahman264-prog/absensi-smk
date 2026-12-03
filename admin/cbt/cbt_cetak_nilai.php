<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

// Proteksi Khusus Admin / Proktor / Guru
if (!isset($_SESSION['login']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'guru')) {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$id_ujian = (int)($_GET['id_ujian'] ?? 0);

if ($id_ujian <= 0) {
    die("<h3 style='font-family:sans-serif;color:red;text-align:center;margin-top:50px;'>Error: ID Ujian tidak valid.</h3>");
}

// Fetch Detail Ujian
$ujian = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$id_ujian'"));
if (!$ujian) {
    die("<h3 style='font-family:sans-serif;color:red;text-align:center;margin-top:50px;'>Error: Data Ujian tidak ditemukan.</h3>");
}

// FETCH REKAP NILAI
$sql_nilai = "SELECT 
                n.id_nilai,
                n.nisn AS nisn_val,
                COALESCE(s.nama, CONCAT('Siswa (NIS: ', n.nisn, ')')) AS nama_siswa,
                COALESCE(k.nama_kelas, 'Sesi Ujian') AS kelas_siswa,
                COALESCE(n.jumlah_benar_pg, 0) AS jml_benar,
                COALESCE(n.jumlah_salah_pg, 0) AS jml_salah,
                COALESCE(n.total_nilai_pg, 0) AS nilai_pg,
                COALESCE(n.total_nilai_essai, 0) AS nilai_essai,
                n.nilai_akhir AS nilai,
                n.status
              FROM nilai_ujian n
              LEFT JOIN siswa s ON (n.nisn = s.nis OR n.nisn = CAST(s.id AS CHAR))
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
              WHERE n.id_ujian = '$id_ujian'
              ORDER BY n.nilai_akhir DESC, s.nama ASC";

$q_nilai = mysqli_query($conn, $sql_nilai);

// Hitung Ringkasan Statistik & KKM Ketuntasan
$q_stat = mysqli_query($conn, "SELECT 
                                AVG(nilai_akhir) as rata_rata, 
                                MAX(nilai_akhir) as tertinggi, 
                                MIN(nilai_akhir) as terendah,
                                COUNT(*) as total_peserta,
                                SUM(CASE WHEN nilai_akhir >= 75 THEN 1 ELSE 0 END) as total_tuntas,
                                SUM(CASE WHEN nilai_akhir < 75 THEN 1 ELSE 0 END) as total_remedial
                               FROM nilai_ujian WHERE id_ujian = '$id_ujian'");
$st = mysqli_fetch_assoc($q_stat);

$tot_peserta  = (int)($st['total_peserta'] ?? 0);
$tot_tuntas   = (int)($st['total_tuntas'] ?? 0);
$tot_remedial = (int)($st['total_remedial'] ?? 0);
$persen_tuntas = $tot_peserta > 0 ? round(($tot_tuntas / $tot_peserta) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Rekap Nilai Ujian - <?= htmlspecialchars($ujian['judul_ujian']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            font-size: 10.5pt;
            color: #000;
            background: #FFF;
            margin: 0;
            padding: 25px;
        }

        .header-kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .header-kop h2 {
            margin: 0;
            font-size: 16pt;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .header-kop h3 {
            margin: 3px 0 0 0;
            font-size: 12pt;
            font-weight: 600;
            color: #1E293B;
        }

        .header-kop p {
            margin: 3px 0 0 0;
            font-size: 9.5pt;
            color: #475569;
        }

        .info-table {
            width: 100%;
            margin-bottom: 18px;
            font-size: 9.5pt;
            line-height: 1.6;
        }

        .info-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .section-title {
            font-size: 10.5pt;
            font-weight: 700;
            margin: 20px 0 8px 0;
            color: #1E293B;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 9.5pt;
        }

        .table-data th,
        .table-data td {
            border: 1px solid #334155;
            padding: 7px 10px;
            vertical-align: middle;
        }

        .table-data th {
            background-color: #F1F5F9 !important;
            text-align: center;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 8.5pt;
            letter-spacing: 0.3px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: 700;
        }

        .badge-status {
            font-weight: 700;
            font-size: 8.5pt;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .st-tuntas {
            color: #15803D;
            background-color: #DCFCE7;
            border: 1px solid #86EFAC;
        }

        .st-remedial {
            color: #B91C1C;
            background-color: #FEE2E2;
            border: 1px solid #FCA5A5;
        }

        .ttd-container {
            margin-top: 40px;
            width: 100%;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }

        .ttd-box {
            text-align: center;
            width: 250px;
            font-size: 9.5pt;
        }

        .btn-print-floating {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #2563EB;
            color: #FFF;
            border: none;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
            transition: all 0.2s ease;
            z-index: 9999;
        }

        .btn-print-floating:hover {
            background: #1D4ED8;
            transform: translateY(-2px);
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 1.2cm;
            }

            body {
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .table-data th {
                background-color: #E2E8F0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .st-tuntas,
            .st-remedial {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <!-- TOMBOL CETAK MELAYANG (HILANG OTOMATIS SAAT PRINT) -->
    <button onclick="window.print()" class="btn-print-floating no-print">
        🖨️ Cetak / Simpan PDF
    </button>

    <!-- KOP LAPORAN -->
    <div class="header-kop">
        <h2>SMKS PUTRA KABANDUNGAN</h2>
        <h3>REKAPITULASI HASIL UJIAN & KETUNTASAN SISWA</h3>
        <p>Tahun Ajaran <?= date('Y') ?>/<?= date('Y') + 1 ?></p>
    </div>

    <!-- DETAIL UJIAN -->
    <table class="info-table">
        <tr>
            <td width="15%"><b>Judul Ujian</b></td>
            <td width="2%">:</td>
            <td width="40%"><?= htmlspecialchars($ujian['judul_ujian']) ?></td>
            <td width="16%"><b>Mata Pelajaran</b></td>
            <td width="2%">:</td>
            <td width="25%"><?= htmlspecialchars($ujian['mapel']) ?></td>
        </tr>
        <tr>
            <td><b>Kelas Target</b></td>
            <td>:</td>
            <td>Kelas <?= htmlspecialchars($ujian['kelas']) ?></td>
            <td><b>KKM Ujian</b></td>
            <td>:</td>
            <td><b>75.00</b></td>
        </tr>
    </table>

    <!-- TABEL 1: DAFTAR HASIL NILAI DETAIL SISWA -->
    <div class="section-title">I. DAFTAR HASIL NILAI SISWA</div>
    <table class="table-data">
        <thead>
            <tr>
                <th width="4%">#</th>
                <th width="14%">NISN / NIS</th>
                <th>Nama Peserta</th>
                <th width="12%">Kelas</th>
                <th width="7%">Benar</th>
                <th width="7%">Salah</th>
                <th width="9%">Nilai PG</th>
                <th width="9%">Nilai Essai</th>
                <th width="11%">Nilai Akhir</th>
                <th width="13%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($q_nilai && mysqli_num_rows($q_nilai) > 0) :
                $no = 1;
                while ($r = mysqli_fetch_assoc($q_nilai)) :
                    $nilai_akhir = round((float)$r['nilai'], 2);
                    $is_tuntas   = ($nilai_akhir >= 75);
            ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="text-center"><?= htmlspecialchars($r['nisn_val']) ?></td>
                        <td><b><?= htmlspecialchars($r['nama_siswa']) ?></b></td>
                        <td class="text-center"><?= htmlspecialchars($r['kelas_siswa']) ?></td>
                        <td class="text-center"><?= (int)$r['jml_benar'] ?></td>
                        <td class="text-center"><?= (int)$r['jml_salah'] ?></td>
                        <td class="text-center"><?= round((float)$r['nilai_pg'], 2) ?></td>
                        <td class="text-center"><?= round((float)$r['nilai_essai'], 2) ?></td>
                        <td class="text-center font-bold" style="background-color: #F8FAFC;"><?= $nilai_akhir ?></td>
                        <td class="text-center">
                            <?php if ($is_tuntas): ?>
                                <span class="badge-status st-tuntas">TUNTAS</span>
                            <?php else: ?>
                                <span class="badge-status st-remedial">REMEDIAL</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else : ?>
                <tr>
                    <td colspan="10" class="text-center" style="padding: 20px;">Belum ada data nilai peserta untuk ujian ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- TABEL 2: REKAPITULASI KETUNTASAN & REMEDIAL SISWA -->
    <div class="section-title">II. RINGKASAN REKAP KETUNTASAN & REMEDIAL</div>
    <table class="table-data" style="width: 100%;">
        <thead>
            <tr>
                <th width="20%">Total Peserta</th>
                <th width="20%">Jumlah Tuntas (≥ 75)</th>
                <th width="20%">Jumlah Remedial (< 75)</th>
                <th width="20%">Persentase Ketuntasan</th>
                <th width="20%">Rata-Rata Kelas</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center font-bold"><?= $tot_peserta ?> Siswa</td>
                <td class="text-center font-bold" style="color: #15803D;"><?= $tot_tuntas ?> Siswa</td>
                <td class="text-center font-bold" style="color: #B91C1C;"><?= $tot_remedial ?> Siswa</td>
                <td class="text-center font-bold"><?= $persen_tuntas ?>%</td>
                <td class="text-center font-bold" style="color: #1D4ED8;"><?= round((float)($st['rata_rata'] ?? 0), 2) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="ttd-container">
        <div class="ttd-box">
            <p>Kabandungan, <?= date('d F Y') ?><br>Proktor / Guru Mata Pelajaran,</p>
            <br><br><br>
            <p><b>_________________________</b><br>NIP/NIPY. -</p>
        </div>
    </div>

    <script>
        // Dialog cetak otomatis
        window.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                window.print();
            }, 500);
        });
    </script>
</body>

</html>