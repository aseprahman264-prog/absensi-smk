<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- LOGIKA SANITASI INPUT ---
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
 * Mengambil skor nilai siswa berdasarkan jenisnya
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

// Nama File Excel
$nama_kelas_file = preg_replace('/[^a-zA-Z0-9_-]/', '_', $kelas['nama_kelas'] ?? 'Kelas');
$nama_mapel_file = preg_replace('/[^a-zA-Z0-9_-]/', '_', $mapel['nama_mapel'] ?? 'Mapel');
$filename = "Export_Nilai_" . $kat . "_" . $nama_kelas_file . "_" . $nama_mapel_file . ".xls";

// HEADER UNTUK FORCE DOWNLOAD EXCEL
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Export Nilai</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            border: 1px solid #000000;
            padding: 6px 10px;
            vertical-align: middle;
        }

        th {
            background-color: #3B82F6;
            color: #FFFFFF;
            font-weight: bold;
            text-align: center;
        }

        .header-title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }
    </style>
</head>

<body>
    <table>
        <tr>
            <td colspan="<?= count($current_config['kolom']) + 3; ?>" class="header-title">
                REKAPITULASI NILAI <?= strtoupper($current_config['judul']); ?>
            </td>
        </tr>
        <tr>
            <td colspan="<?= count($current_config['kolom']) + 3; ?>">
                <strong>Kelas:</strong> <?= htmlspecialchars($kelas['nama_kelas'] ?? '-'); ?> |
                <strong>Mata Pelajaran:</strong> <?= htmlspecialchars($mapel['nama_mapel'] ?? '-'); ?>
            </td>
        </tr>
        <tr><!-- Baris Kosong Pemisah --></tr>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NIS</th>
                <th width="35%">Nama Siswa</th>
                <?php foreach ($current_config['kolom'] as $k): ?>
                    <th>Skor <?= $k; ?></th>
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
                        <td class="text-center">'<?= htmlspecialchars($s['nis'] ?? '-'); ?></td>
                        <td class="text-left"><?= htmlspecialchars($s['nama']); ?></td>
                        <?php foreach ($current_config['kolom'] as $k):
                            $skor = getSkor($conn, $s['id'], $id_mapel, $k);
                        ?>
                            <td class="text-center"><?= ($skor !== '') ? $skor : '0'; ?></td>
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