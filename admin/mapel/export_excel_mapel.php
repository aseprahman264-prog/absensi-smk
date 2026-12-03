<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Tangkap filter jika ada
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search_query  = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Clause SQL Filter
$where_clause = " WHERE 1=1 ";
if ($filter_status == 'dengan_guru') {
    $where_clause .= " AND (mapel.id_guru IS NOT NULL AND mapel.id_guru != '' AND mapel.id_guru != '0') ";
} elseif ($filter_status == 'tanpa_guru') {
    $where_clause .= " AND (mapel.id_guru IS NULL OR mapel.id_guru = '' OR mapel.id_guru = '0') ";
}

if ($search_query != '') {
    $where_clause .= " AND (mapel.nama_mapel LIKE '%$search_query%' OR mapel.kode_mapel LIKE '%$search_query%' OR guru.nama LIKE '%$search_query%') ";
}

// Set Header Download Excel
$filename = "Data_Mata_Pelajaran_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

$sql = "SELECT mapel.*, 
               guru.nama AS nama_guru, 
               guru.nip,
               COALESCE(jdw.total_jp_jadwal, 0) AS total_jp_jadwal
        FROM mapel 
        LEFT JOIN guru ON mapel.id_guru = guru.id OR mapel.id_guru = guru.nip 
        LEFT JOIN (
            SELECT id_mapel, SUM(jumlah_jp) AS total_jp_jadwal
            FROM jadwal
            WHERE COALESCE(jenis, 'pelajaran') = 'pelajaran'
            GROUP BY id_mapel
        ) jdw ON jdw.id_mapel = mapel.id
        $where_clause 
        ORDER BY mapel.nama_mapel ASC";

$query = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: sans-serif;
            font-size: 12px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th {
            background-color: #10B981;
            color: #ffffff;
            padding: 10px;
            border: 1px solid #059669;
            text-align: center;
            font-weight: bold;
        }

        td {
            padding: 8px;
            border: 1px solid #BFDBFE;
            vertical-align: middle;
            color: #1E3A8A;
        }

        .text-center {
            text-align: center;
        }

        .title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 15px;
            color: #1E3A8A;
        }
    </style>
</head>

<body>
    <div class="title">LAPORAN DATA MATA PELAJARAN</div>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">Kode Mapel</th>
                <th width="35%">Nama Mata Pelajaran</th>
                <th width="15%">Beban Jam (JP)</th>
                <th width="30%">Guru Pengampu</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            if ($query && mysqli_num_rows($query) > 0):
                while ($row = mysqli_fetch_assoc($query)):
                    $nama_guru = !empty($row['nama_guru']) ? $row['nama_guru'] : 'Belum Ditentukan';
                    $jp_jadwal = (int)$row['total_jp_jadwal'];
            ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="text-center"><?= strtoupper(htmlspecialchars($row['kode_mapel'] ?: '-')) ?></td>
                        <td><?= htmlspecialchars($row['nama_mapel']) ?></td>
                        <td class="text-center"><?= $jp_jadwal ?> JP</td>
                        <td><?= htmlspecialchars($nama_guru) ?></td>
                    </tr>
                <?php
                endwhile;
            else:
                ?>
                <tr>
                    <td colspan="5" class="text-center">Tidak ada data mata pelajaran ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>

</html>