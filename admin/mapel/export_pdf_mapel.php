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

$sql = "SELECT mapel.*, 
               guru.nama AS nama_guru,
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
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Data Mata Pelajaran</title>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            font-size: 11px;
            color: #1E3A8A;
            margin: 20px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #2563EB;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .header h2 {
            margin: 0;
            font-size: 18px;
            color: #1D4ED8;
            text-transform: uppercase;
        }

        .header p {
            margin: 4px 0 0 0;
            font-size: 11px;
            color: #3B82F6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background-color: #2563EB;
            color: white;
            border: 1px solid #1D4ED8;
            padding: 8px;
            font-size: 10px;
            text-transform: uppercase;
        }

        td {
            border: 1px solid #BFDBFE;
            padding: 7px 9px;
            vertical-align: middle;
        }

        tr:nth-child(even) {
            background-color: #EFF6FF;
        }

        .text-center {
            text-align: center;
        }

        .badge-guru {
            color: #059669;
            font-weight: bold;
        }

        .badge-kosong {
            color: #DC2626;
            font-style: italic;
        }

        .footer-print {
            margin-top: 25px;
            text-align: right;
            font-size: 10px;
            color: #3B82F6;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 15mm;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="header">
        <h2>Laporan Data Mata Pelajaran</h2>
        <p>Dicetak pada: <?= date('d F Y, H:i') ?> WIB</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="18%">Kode Mapel</th>
                <th width="38%">Nama Mata Pelajaran</th>
                <th width="15%">Beban Jam</th>
                <th width="23%">Guru Pengampu</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            if ($query && mysqli_num_rows($query) > 0):
                while ($row = mysqli_fetch_assoc($query)):
                    $has_guru  = !empty($row['nama_guru']);
                    $jp_jadwal = (int)$row['total_jp_jadwal'];
            ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="text-center" style="font-weight: 600;"><?= strtoupper(htmlspecialchars($row['kode_mapel'] ?: '-')) ?></td>
                        <td style="font-weight: 600;"><?= htmlspecialchars($row['nama_mapel']) ?></td>
                        <td class="text-center"><?= $jp_jadwal ?> JP / MINGGU</td>
                        <td>
                            <?php if ($has_guru): ?>
                                <span class="badge-guru"><?= htmlspecialchars($row['nama_guru']) ?></span>
                            <?php else: ?>
                                <span class="badge-kosong">Belum Ditentukan</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php
                endwhile;
            else:
                ?>
                <tr>
                    <td colspan="5" class="text-center" style="padding: 15px;">Tidak ada data mata pelajaran ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer-print">
        <p>Sistem Informasi Manajemen Sekolah &copy; <?= date('Y') ?></p>
    </div>

</body>

</html>