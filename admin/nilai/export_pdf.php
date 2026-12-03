<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- HELPER FUNCTION UNTUK PATH DISERTAI TYPE HINTING ---
/**
 * Mengonversi path relatif menjadi path absolut
 * 
 * @param string $path
 * @return string
 */
function getAbsolutePath(string $path): string
{
    return __DIR__ . '/' . ltrim($path, '/');
}

// --- LOGIKA UTAMA EXPORT PDF ---
$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$id_mapel = isset($_GET['id_mapel']) ? mysqli_real_escape_string($conn, $_GET['id_mapel']) : '';
$kat      = isset($_GET['kat']) ? mysqli_real_escape_string($conn, $_GET['kat']) : 'UH';

// Fetch data kelas & mapel
$res_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'");
$kelas = mysqli_fetch_assoc($res_kelas);

$res_mapel = mysqli_query($conn, "SELECT * FROM mapel WHERE id = '$id_mapel'");
$mapel = mysqli_fetch_assoc($res_mapel);

$config = [
    'UH'            => ['judul' => 'Ulangan Harian', 'kolom' => ['UH1', 'UH2', 'UH3', 'UH4']],
    'STS_GANJIL'    => ['judul' => 'STS Ganjil', 'kolom' => ['STS_GANJIL']],
    'SAS'           => ['judul' => 'Sumatif Akhir', 'kolom' => ['SAS']],
    'STS_GENAP'     => ['judul' => 'STS Genap', 'kolom' => ['STS_GENAP']],
    'AKHIR_JENJANG' => ['judul' => 'Akhir Jenjang', 'kolom' => ['AKHIR_JENJANG']],
    'TP'            => ['judul' => 'Tugas & Proyek', 'kolom' => ['TP']],
];

$current_config = isset($config[$kat]) ? $config[$kat] : $config['UH'];

/**
 * Mengambil skor siswa berdasarkan jenis nilai
 * 
 * @param mysqli $conn
 * @param int|string $id_s
 * @param int|string $id_m
 * @param string $jenis
 * @return string
 */
function getSkor(mysqli $conn, $id_s, $id_m, string $jenis): string
{
    $q = mysqli_query($conn, "SELECT skor FROM nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m' AND jenis_nilai='$jenis'");
    $d = mysqli_fetch_assoc($q);
    return ($d) ? (string)$d['skor'] : '';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Nilai <?= htmlspecialchars($current_config['judul']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h2 {
            margin: 0;
            font-size: 16px;
            text-transform: uppercase;
        }

        .header p {
            margin: 4px 0 0 0;
            font-size: 11px;
            color: #666;
        }

        .info-table {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 4px 0;
            font-size: 11px;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .table-data th,
        .table-data td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: left;
        }

        .table-data th {
            background-color: #f4f7fe;
            text-align: center;
            font-size: 11px;
            text-transform: uppercase;
        }

        .text-center {
            text-align: center !important;
        }
    </style>
</head>

<body onload="window.print()">
    <div class="header">
        <h2>REKAPITULASI NILAI <?= htmlspecialchars(strtoupper($current_config['judul'])); ?></h2>
        <p>Laporan Penilaian Hasil Belajar Siswa</p>
    </div>

    <table class="info-table">
        <tr>
            <td width="15%"><strong>Kelas</strong></td>
            <td width="2%">:</td>
            <td width="33%"><?= htmlspecialchars($kelas['nama_kelas'] ?? '-'); ?></td>
            <td width="15%"><strong>Mata Pelajaran</strong></td>
            <td width="2%">:</td>
            <td width="33%"><?= htmlspecialchars($mapel['nama_mapel'] ?? '-'); ?></td>
        </tr>
    </table>

    <table class="table-data">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="15%" class="text-center">NIS</th>
                <th>Nama Siswa</th>
                <?php foreach ($current_config['kolom'] as $k): ?>
                    <th width="12%" class="text-center"><?= $k; ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $res = mysqli_query($conn, "SELECT id, nama, nis FROM siswa WHERE id_kelas = '$id_kelas' ORDER BY nama ASC");
            if ($res && mysqli_num_rows($res) > 0):
                while ($s = mysqli_fetch_assoc($res)):
            ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="text-center"><?= htmlspecialchars($s['nis'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($s['nama']); ?></td>
                        <?php foreach ($current_config['kolom'] as $k):
                            $skor = getSkor($conn, $s['id'], $id_mapel, $k);
                        ?>
                            <td class="text-center"><?= ($skor !== '') ? $skor : '-'; ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endwhile;
            else: ?>
                <tr>
                    <td colspan="<?= count($current_config['kolom']) + 3; ?>" class="text-center">Belum ada data siswa.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>

</html>