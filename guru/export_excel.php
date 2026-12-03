<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    exit('Akses ditolak');
}

// Ambil Parameter
$selected_month = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$selected_year = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$filter_id_kelas = isset($_GET['id_kelas']) ? $_GET['id_kelas'] : '';

// Ambil Nama Kelas untuk Nama File
$nama_kelas = "Semua_Kelas";
if ($filter_id_kelas) {
    $q_kls = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$filter_id_kelas'");
    $dk = mysqli_fetch_assoc($q_kls);
    $nama_kelas = str_replace(' ', '_', $dk['nama_kelas']);
}

// Perintah header untuk mendownload file excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Rekap_Presensi_" . $nama_kelas . "_" . $selected_month . "_" . $selected_year . ".xls");

// --- QUERY GABUNGAN (SIKLUS HIDUP DATA LENGKAP) ---
$sql = "SELECT s.nama, s.nis, k.nama_kelas,
        SUM(CASE WHEN gabung.status IN ('H', 'Hadir', 'Masuk Tepat Waktu', 'Masuk Terlambat') THEN 1 ELSE 0 END) as hadir,
        SUM(CASE WHEN gabung.status IN ('S', 'Sakit') THEN 1 ELSE 0 END) as sakit,
        SUM(CASE WHEN gabung.status IN ('I', 'Izin') THEN 1 ELSE 0 END) as izin,
        SUM(CASE WHEN gabung.status IN ('A', 'Alpa') THEN 1 ELSE 0 END) as alpa
        FROM siswa s
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        LEFT JOIN (
            -- Gabungkan Meja Kerja & Gudang
            SELECT nis, tanggal, status FROM absensi_siswa
            UNION ALL
            SELECT nis, tanggal, status FROM rekap_absensi_siswa
        ) gabung ON s.nis = gabung.nis 
            AND MONTH(gabung.tanggal) = '$selected_month' 
            AND YEAR(gabung.tanggal) = '$selected_year'
        WHERE 1=1";

if ($filter_id_kelas) {
    $sql .= " AND s.id_kelas = '$filter_id_kelas'";
}
$sql .= " GROUP BY s.id ORDER BY s.nama ASC";
$query = mysqli_query($conn, $sql);
?>

<table border="1">
    <thead>
        <tr>
            <th colspan="8" style="font-size: 16px; font-weight: bold; text-align: center;">REKAP PRESENSI SISWA - SMK NEGERI CORONA</th>
        </tr>
        <tr>
            <th colspan="8" style="text-align: center;">Periode: <?php echo $selected_month . "/" . $selected_year; ?> | Kelas: <?php echo str_replace('_', ' ', $nama_kelas); ?></th>
        </tr>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <th>No</th>
            <th>NIS</th>
            <th>Nama Siswa</th>
            <th>Hadir</th>
            <th>Sakit</th>
            <th>Izin</th>
            <th>Alpa</th>
            <th>Persentase (%)</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        while ($r = mysqli_fetch_assoc($query)):
            $total = $r['hadir'] + $r['sakit'] + $r['izin'] + $r['alpa'];
            $persen = ($total > 0) ? round(($r['hadir'] / $total) * 100) : 0;

            // Logika Warna Persentase
            $warna_persen = ($persen < 75) ? 'color: #ee5d50; font-weight: bold;' : 'color: #05cd99; font-weight: bold;';
        ?>
            <tr>
                <td align="center"><?php echo $no++; ?></td>
                <td align="left">'<?php echo $r['nis']; ?></td>
                <td><?php echo $r['nama']; ?></td>

                <td align="center" style="background-color: #E6F9F0; color: #05CD99; font-weight: bold;">
                    <?php echo $r['hadir']; ?>
                </td>

                <td align="center" style="background-color: #EEF0FF; color: #4318FF; font-weight: bold;">
                    <?php echo $r['sakit']; ?>
                </td>

                <td align="center" style="background-color: #FFF8ED; color: #FFB547; font-weight: bold;">
                    <?php echo $r['izin']; ?>
                </td>

                <td align="center" style="background-color: #FEEEEE; color: #EE5D50; font-weight: bold;">
                    <?php echo $r['alpa']; ?>
                </td>

                <td align="center" style="<?php echo $warna_persen; ?>">
                    <?php echo $persen; ?>%
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>