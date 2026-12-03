<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$id_ujian = (int)($_GET['id_ujian'] ?? 0);
$proktor  = htmlspecialchars($_GET['proktor'] ?? '-');
$pengawas = htmlspecialchars($_GET['pengawas'] ?? '-');

if ($id_ujian <= 0) {
    die("Kode Tes Ujian tidak valid.");
}

// Fetch Detail Ujian
$ujian = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$id_ujian'"));

if (!$ujian) {
    die("Data ujian tidak ditemukan.");
}

$kelas_raw   = trim($ujian['kelas'] ?? '');
$kelas_clean = trim(preg_replace('/^kelas\s+/i', '', $kelas_raw));
$kelas_esc   = mysqli_real_escape_string($conn, $kelas_clean);
$kelas_raw_esc = mysqli_real_escape_string($conn, $kelas_raw);

// Total Peserta Tercatat
$q_tercatat = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa s 
                                   LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                   WHERE TRIM(k.nama_kelas) = '$kelas_esc' 
                                      OR TRIM(k.nama_kelas) = '$kelas_raw_esc' 
                                      OR TRIM(s.id_kelas) = '$kelas_esc' 
                                      OR TRIM(s.id_kelas) = '$kelas_raw_esc'");
$total_tercatat = $q_tercatat ? (int)mysqli_fetch_assoc($q_tercatat)['total'] : 0;

// Total Peserta Selesai
$q_selesai = mysqli_query($conn, "SELECT COUNT(*) as total FROM nilai_ujian WHERE id_ujian = '$id_ujian' AND status = 'Selesai'");
$total_selesai = $q_selesai ? (int)mysqli_fetch_assoc($q_selesai)['total'] : 0;

// Fetch Daftar Siswa & Nilai untuk Lampiran Halaman Cetak
$q_siswa_detail = mysqli_query($conn, "SELECT 
                                            s.nis, 
                                            s.nama, 
                                            n.nilai_akhir, 
                                            n.status AS status_ujian 
                                        FROM siswa s 
                                        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                        LEFT JOIN nilai_ujian n ON s.nis = n.nisn AND n.id_ujian = '$id_ujian' 
                                        WHERE TRIM(k.nama_kelas) = '$kelas_esc' 
                                           OR TRIM(k.nama_kelas) = '$kelas_raw_esc'
                                           OR TRIM(s.id_kelas) = '$kelas_esc'
                                           OR TRIM(s.id_kelas) = '$kelas_raw_esc'
                                        ORDER BY s.nama ASC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Berita Acara & Laporan Pengolahan - <?= htmlspecialchars($ujian['judul_ujian']) ?></title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #1E293B;
            background: #F8FAFC;
            margin: 0;
            padding: 20px;
        }

        .paper-container {
            background: #FFFFFF;
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .header-kop {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 24px;
        }

        .header-kop h3 {
            margin: 0;
            font-size: 16px;
            text-transform: uppercase;
        }

        .header-kop h4 {
            margin: 4px 0 0 0;
            font-size: 14px;
            font-weight: normal;
        }

        .table-info {
            width: 100%;
            margin-bottom: 24px;
            border-collapse: collapse;
        }

        .table-info td {
            padding: 6px 4px;
            vertical-align: top;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .table-data th,
        .table-data td {
            border: 1px solid #94A3B8;
            padding: 8px 10px;
        }

        .table-data th {
            background-color: #F1F5F9;
            text-transform: uppercase;
            font-size: 11px;
        }

        .signature-section {
            margin-top: 40px;
            width: 100%;
        }

        .signature-section td {
            text-align: center;
            vertical-align: top;
            width: 50%;
        }

        .btn-print-floating {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background-color: #00A3FF;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 13px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 163, 255, 0.4);
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .paper-container {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            .btn-print-floating {
                display: none;
            }
        }
    </style>
</head>

<body>

    <button onclick="window.print()" class="btn-print-floating">
        🖨️ Cetak Dokumen / Simpan PDF
    </button>

    <div class="paper-container">

        <!-- KOP LAPORAN -->
        <div class="header-kop">
            <h3>BERITA ACARA PELAKSANAAN & LAPORAN PENGOLAHAN</h3>
            <h4>ASSESMENT NASIONAL BERBASIS KOMPUTER (ANBK / CBT)</h4>
        </div>

        <!-- METRIK / INFORMASI RINGKASAN -->
        <table class="table-info">
            <tr>
                <td style="width: 20%; font-weight: bold;">Hari / Tanggal</td>
                <td style="width: 30%;">: <?= date('d F Y', strtotime($ujian['tanggal_ujian'] ?? date('Y-m-d'))) ?></td>
                <td style="width: 22%; font-weight: bold;">Server Lokal ID</td>
                <td style="width: 28%;">: K05060108-KB6K</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Kode Tes / Ujian</td>
                <td>: <?= htmlspecialchars($ujian['judul_ujian']) ?></td>
                <td style="font-weight: bold;">Nama Sekolah</td>
                <td>: SMKS PUTRA KABANDUNGAN</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Mata Pelajaran</td>
                <td>: <?= htmlspecialchars($ujian['mapel']) ?> (Kelas <?= htmlspecialchars($ujian['kelas']) ?>)</td>
                <td style="font-weight: bold;">Peserta Tercatat</td>
                <td>: <?= $total_tercatat ?> Siswa</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Proktor</td>
                <td>: <?= $proktor ?></td>
                <td style="font-weight: bold;">Peserta Selesai</td>
                <td>: <?= $total_selesai ?> Siswa</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Pengawas</td>
                <td>: <?= $pengawas ?></td>
                <td style="font-weight: bold;">Tingkat Kelulusan</td>
                <td>: <?= $total_tercatat > 0 ? round(($total_selesai / $total_tercatat) * 100, 1) : 0 ?>%</td>
            </tr>
        </table>

        <!-- TABEL LAMPIRAN HASIL SISWA -->
        <h4 style="margin-bottom: 8px;">Daftar Peserta & Status Pengerjaan</h4>
        <table class="table-data">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No</th>
                    <th style="width: 20%;">NIS / Username</th>
                    <th>Nama Peserta</th>
                    <th style="width: 20%; text-align: center;">Status Ujian</th>
                    <th style="width: 15%; text-align: center;">Nilai Akhir</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($q_siswa_detail && mysqli_num_rows($q_siswa_detail) > 0) :
                    $no = 1;
                    while ($s = mysqli_fetch_assoc($q_siswa_detail)) :
                        $st = $s['status_ujian'] ?? 'Belum Ujian';
                ?>
                        <tr>
                            <td style="text-align: center;"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($s['nis']) ?></td>
                            <td><?= htmlspecialchars($s['nama']) ?></td>
                            <td style="text-align: center;">
                                <?= ($st === 'Selesai') ? '<b>SELESAI</b>' : strtoupper($st) ?>
                            </td>
                            <td style="text-align: center; font-weight: bold;">
                                <?= ($s['nilai_akhir'] !== null) ? (float)$s['nilai_akhir'] : '-' ?>
                            </td>
                        </tr>
                <?php
                    endwhile;
                else :
                    echo "<tr><td colspan='5' style='text-center: center;'>Tidak ada data peserta</td></tr>";
                endif;
                ?>
            </tbody>
        </table>

        <!-- TANDA TANGAN PROKTOR & PENGAWAS -->
        <table class="signature-section">
            <tr>
                <td>
                    <p>Pengawas Ujian,</p>
                    <br><br><br><br>
                    <p><b>( <?= $pengawas ?> )</b></p>
                </td>
                <td>
                    <p>Proktor Ujian,</p>
                    <br><br><br><br>
                    <p><b>( <?= $proktor ?> )</b></p>
                </td>
            </tr>
        </table>

    </div>

    <script>
        // Otomatis membuka dialog print begitu halaman dimuat
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>

</html>