<?php
include '../includes/config.php';

// Ambil parameter
$id_kelas = $_GET['id_kelas'];
$id_mapel = $_GET['id_mapel'];
$kat      = isset($_GET['kat']) ? $_GET['kat'] : 'UH';

// Ambil Nama Kelas & Mapel buat Nama File
$kelas_query = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas='$id_kelas'");
$kelas = mysqli_fetch_assoc($kelas_query);

$mapel_query = mysqli_query($conn, "SELECT nama_mapel FROM mapel WHERE id='$id_mapel'");
$mapel = mysqli_fetch_assoc($mapel_query);

// Konfigurasi Kolom sesuai Kategori
$config = [
    'UH'            => ['UH1', 'UH2', 'UH3', 'UH4'],
    'STS_GANJIL'    => ['STS_GANJIL'],
    'SAS'           => ['SAS'],
    'STS_GENAP'     => ['STS_GENAP'],
    'AKHIR_JENJANG' => ['AKHIR_JENJANG'],
    'TP'            => ['TP']
];

$kolom_nilai = $config[$kat];

// Nama File Sultan
$filename = "Template_Nilai_" . $kelas['nama_kelas'] . "_" . $kat . ".xls";

// Header HTTP supaya kedeteksi sebagai Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

?>
<table border="1">
    <thead>
        <tr style="background-color: #0F172A; color: white; font-weight: bold;">
            <th>NIS</th>
            <th>NAMA SISWA</th>
            <?php foreach ($kolom_nilai as $k): ?>
                <th><?php echo $k; ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php
        $res = mysqli_query($conn, "SELECT nis, nama FROM siswa WHERE id_kelas='$id_kelas' ORDER BY nama ASC");
        while ($s = mysqli_fetch_assoc($res)) {
            echo "<tr>";
            echo "<td>" . $s['nis'] . "</td>";
            echo "<td>" . $s['nama'] . "</td>";
            // Kosongkan kolom nilai biar diisi guru
            foreach ($kolom_nilai as $k) {
                echo "<td></td>";
            }
            echo "</tr>";
        }
        ?>
    </tbody>
</table>