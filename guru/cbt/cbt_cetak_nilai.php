<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Jalur ke config
if (file_exists('../includes/config.php')) {
    require_once '../includes/config.php';
} elseif (file_exists('../../includes/config.php')) {
    require_once '../../includes/config.php';
} else {
    require_once '../../../includes/config.php';
}

// 2. Proteksi Halaman Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// Ambil Data Guru Login
$q_guru = mysqli_query($conn, "SELECT id, nama, mapel FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$d_guru = mysqli_fetch_assoc($q_guru);
$id_guru_login   = $d_guru['id'] ?? $id_user;
$nama_guru_login = $d_guru['nama'] ?? 'Guru';

$id_ujian     = isset($_GET['id_ujian']) ? (int)$_GET['id_ujian'] : 0;
$filter_kelas = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';

if ($id_ujian <= 0) {
    echo "<script>alert('Pilih ujian terlebih dahulu.'); window.close();</script>";
    exit;
}

// Detail Ujian
$q_du = mysqli_query($conn, "SELECT u.*, k.nama_kelas FROM ujian u LEFT JOIN kelas k ON u.kelas = k.id_kelas WHERE u.id_ujian = '$id_ujian'");
$detail_ujian = mysqli_fetch_assoc($q_du);

if (!$detail_ujian) {
    echo "<script>alert('Data ujian tidak ditemukan.'); window.close();</script>";
    exit;
}

// Query Hasil Ujian
$sql_hasil = "SELECT nu.*, s.nama AS nama_siswa, s.nis, s.id_kelas, k.nama_kelas 
              FROM nilai_ujian nu 
              JOIN siswa s ON (nu.nisn = s.nis OR nu.nisn = s.kode_peserta OR nu.nisn = s.email) 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              WHERE nu.id_ujian = '$id_ujian'";

if ($filter_kelas !== '') {
    $sql_hasil .= " AND s.id_kelas = '$filter_kelas'";
}

$sql_hasil .= " ORDER BY nu.nilai_akhir DESC, s.nama ASC";
$q_hasil = mysqli_query($conn, $sql_hasil);

$list_hasil = [];
$total_nilai = 0;
$tuntas = 0;

if ($q_hasil) {
    while ($row = mysqli_fetch_assoc($q_hasil)) {
        $list_hasil[] = $row;
        $val = (float)$row['nilai_akhir'];
        $total_nilai += $val;
        if ($val >= 75) $tuntas++;
    }
}

$count = count($list_hasil);
$rata_rata = $count > 0 ? number_format($total_nilai / $count, 1) : 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Hasil Ujian - <?= htmlspecialchars($detail_ujian['judul_ujian']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body {
            background: #fff;
            color: #000;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            padding: 20px;
        }

        .kop-surat {
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
            text-align: center;
        }

        .kop-surat h4 {
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
        }

        .kop-surat p {
            margin: 0;
            font-size: 10pt;
        }

        .table-cetak {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .table-cetak th,
        .table-cetak td {
            border: 1px solid #000;
            padding: 6px 8px;
            font-size: 10.5pt;
        }

        .table-cetak th {
            background-color: #f2f2f2 !important;
            text-align: center;
            font-weight: bold;
        }

        .no-print-btn {
            position: fixed;
            top: 15px;
            right: 15px;
            z-index: 9999;
        }

        @media print {
            .no-print-btn {
                display: none !important;
            }

            body {
                padding: 0;
            }
        }
    </style>
</head>

<body>

    <!-- TOMBOL CETAK -->
    <div class="no-print-btn">
        <button onclick="window.print()" class="btn btn-primary font-weight-bold shadow-sm">
            🖨️ Cetak / Simpan PDF
        </button>
        <button onclick="window.close()" class="btn btn-secondary font-weight-bold shadow-sm ml-1">
            ❌ Tutup
        </button>
    </div>

    <!-- KOP SURAT LAPORAN -->
    <div class="kop-surat">
        <h4>SMART SCHOOL ACADEMY</h4>
        <p>Jl. Pendidikan No. 1, Kota Edukasi | Telp: (021) 555-0192 | Email: info@smartschool.sch.id</p>
        <p><strong>LAPORAN HASIL UJIAN COMPUTER BASED TEST (CBT)</strong></p>
    </div>

    <!-- INFORMASI DETAIL UJIAN -->
    <table class="w-100 mb-3" style="font-size: 11pt;">
        <tr>
            <td width="15%"><strong>Nama Ujian</strong></td>
            <td width="2%">:</td>
            <td width="33%"><?= htmlspecialchars($detail_ujian['judul_ujian']) ?></td>
            <td width="15%"><strong>Kelas</strong></td>
            <td width="2%">:</td>
            <td width="33%"><?= htmlspecialchars($detail_ujian['nama_kelas'] ?? $detail_ujian['kelas'] ?? 'Umum') ?></td>
        </tr>
        <tr>
            <td><strong>Mata Pelajaran</strong></td>
            <td>:</td>
            <td><?= htmlspecialchars($detail_ujian['mapel'] ?: $nama_guru_login) ?></td>
            <td><strong>Total Peserta</strong></td>
            <td>:</td>
            <td><?= $count ?> Siswa</td>
        </tr>
        <tr>
            <td><strong>Guru Pengampu</strong></td>
            <td>:</td>
            <td><?= htmlspecialchars($detail_ujian['nama_guru'] ?: $nama_guru_login) ?></td>
            <td><strong>Rata-Rata Kelas</strong></td>
            <td>:</td>
            <td><strong><?= $rata_rata ?></strong> (Tuntas: <?= $tuntas ?> Siswa)</td>
        </tr>
    </table>

    <!-- TABEL HASIL DENGAN BENAR & SALAH DIPISAH -->
    <table class="table-cetak">
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="15%">NISN / NIS</th>
                <th>Nama Lengkap Siswa</th>
                <th width="8%">Benar</th>
                <th width="8%">Salah</th>
                <th width="12%">Nilai PG</th>
                <th width="12%">Nilai Essai</th>
                <th width="13%">Nilai Akhir</th>
                <th width="11%">Ketuntasan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($list_hasil)): ?>
                <?php $no = 1;
                foreach ($list_hasil as $h):
                    $nilai_val = (float)$h['nilai_akhir'];
                    $is_tuntas = ($nilai_val >= 75);
                ?>
                    <tr>
                        <td align="center"><?= $no++ ?></td>
                        <td align="center"><?= htmlspecialchars($h['nisn'] ?: $h['nis']) ?></td>
                        <td><?= htmlspecialchars($h['nama_siswa']) ?></td>
                        <td align="center" style="color: green; font-weight: bold;"><?= $h['jumlah_benar_pg'] ?? 0 ?></td>
                        <td align="center" style="color: red; font-weight: bold;"><?= $h['jumlah_salah_pg'] ?? 0 ?></td>
                        <td align="center"><?= number_format((float)($h['total_nilai_pg'] ?? 0), 1) ?></td>
                        <td align="center"><?= number_format((float)($h['total_nilai_essai'] ?? 0), 1) ?></td>
                        <td align="center" style="font-weight: bold; font-size: 11pt;"><?= number_format($nilai_val, 1) ?></td>
                        <td align="center" style="font-weight: bold; color: <?= $is_tuntas ? 'green' : 'red' ?>;">
                            <?= $is_tuntas ? 'TUNTAS' : 'REMIDI' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" align="center">Belum ada data nilai ujian untuk kriteria ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="row mt-5" style="page-break-inside: avoid;">
        <div class="col-6"></div>
        <div class="col-6 text-center" style="font-size: 11pt;">
            <p class="mb-1"><?= date('d F Y') ?></p>
            <p>Guru Pengampu,</p>
            <br><br><br>
            <p class="font-weight-bold mb-0"><u><?= htmlspecialchars($detail_ujian['nama_guru'] ?: $nama_guru_login) ?></u></p>
            <p>NIP. -</p>
        </div>
    </div>

    <script>
        // OTOMATIS POP-UP DIALOG PRINT SAAT DIBUKA
        window.onload = function() {
            window.print();
        }
    </script>
</body>

</html>