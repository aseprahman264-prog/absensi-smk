<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

$id_kelas = $_GET['id_kelas'];

// Ambil Info Kelas
$k_query = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'");
$k = mysqli_fetch_assoc($k_query);

// Ambil Semua Mapel untuk Header Tabel
$mapels = [];
$q_mapel = mysqli_query($conn, "SELECT * FROM mapel ORDER BY nama_mapel ASC");
while ($m = mysqli_fetch_assoc($q_mapel)) {
    $mapels[] = $m;
}

// Fungsi Hitung Nilai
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
        if ($n_uh == 0 && $n_sts == 0 && $n_sas == 0) return "-";
        return round(($n_uh * 0.4) + ($n_sts * 0.3) + ($n_sas * 0.3));
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>REKAP_NILAI_<?= $k['nama_kelas'] ?></title>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            @page {
                size: landscape;
                margin: 10mm;
            }

            body {
                background: #fff !important;
            }
        }

        body {
            background: #F4F7FE;
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            padding: 20px;
            color: #1B2559;
        }

        .page-landscape {
            background: #fff;
            width: 277mm;
            min-height: 190mm;
            margin: auto;
            padding: 15mm;
            position: relative;
            box-shadow: 0 0 50px rgba(0, 0, 0, 0.1);
            border-radius: 20px;
            overflow: hidden;
        }

        /* WM HALUS */
        .wm-rekap {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            font-size: 120px;
            font-weight: 900;
            color: rgba(67, 24, 255, 0.02);
            white-space: nowrap;
            pointer-events: none;
            z-index: 0;
        }

        /* HEADER */
        .header-rekap {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 5px solid #4318FF;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header-rekap h1 {
            margin: 0;
            font-size: 32px;
            letter-spacing: -2px;
            background: linear-gradient(to right, #1B2559, #4318FF, #B8860B);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        /* TABLE STYLING */
        table {
            width: 100%;
            border-collapse: collapse;
            position: relative;
            z-index: 1;
            font-size: 11px;
        }

        th {
            background: #1B2559;
            color: #fff;
            padding: 12px 5px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-transform: uppercase;
        }

        .th-mapel {
            background: #4318FF;
            font-size: 9px;
            min-width: 40px;
        }

        td {
            border: 1px solid #E2E8F0;
            padding: 10px 5px;
            text-align: center;
            font-weight: 600;
        }

        .nama-siswa {
            text-align: left;
            padding-left: 15px;
            background: #F8FAFF;
            color: #1B2559;
            font-weight: 800;
        }

        /* NILAI COLORING */
        .n-bold {
            color: #4318FF;
            font-weight: 800;
        }

        .n-red {
            color: #FF0080;
        }

        .btn-print {
            position: fixed;
            top: 30px;
            right: 30px;
            background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
            color: #000;
            padding: 12px 25px;
            border-radius: 12px;
            border: none;
            font-weight: 800;
            cursor: pointer;
            z-index: 999;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>

    <button class="btn-print no-print" onclick="window.print()">🖨️ PRINT MASTER DATA</button>

    <div class="page-landscape">
        <div class="wm-rekap">CONFIDENTIAL DATA</div>

        <div class="header-rekap">
            <div>
                <span style="color: #B8860B; font-weight: 800;">REKAPITULASI NILAI KOLEKTIF</span>
                <h1>Unit Class: <?= $k['nama_kelas'] ?></h1>
            </div>
            <div style="text-align: right;">
                <p style="margin:0; font-weight: 700;">Wali Kelas: <?= $k['wali_kelas'] ?></p>
                <p style="margin:0; opacity: 0.6; font-size: 12px;">Tahun Ajaran 2025/2026</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th rowspan="2" width="30">NO</th>
                    <th rowspan="2">NAMA LENGKAP SISWA</th>
                    <th colspan="<?= count($mapels) ?>" style="background: #B8860B;">MATA PELAJARAN</th>
                    <th rowspan="2" width="50" style="background: #000;">RATA</th>
                </tr>
                <tr>
                    <?php foreach ($mapels as $m): ?>
                        <th class="th-mapel"><?= substr($m['nama_mapel'], 0, 3) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas='$id_kelas' ORDER BY nama ASC");
                while ($s = mysqli_fetch_assoc($siswa)):
                    $total_nilai = 0;
                    $count_mapel = 0;
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td class="nama-siswa"><?= strtoupper($s['nama']) ?></td>

                        <?php foreach ($mapels as $m):
                            $na = hitungNilaiRaporIndividu($conn, $s['id'], $m['id']);
                            if (is_numeric($na)) {
                                $total_nilai += $na;
                                $count_mapel++;
                                $color_class = ($na < 75) ? 'n-red' : 'n-bold';
                            } else {
                                $color_class = '';
                            }
                        ?>
                            <td class="<?= $color_class ?>"><?= $na ?></td>
                        <?php endforeach; ?>

                        <td style="background: #F4F7FE; font-weight: 900;">
                            <?= ($count_mapel > 0) ? round($total_nilai / $count_mapel) : '-' ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div style="margin-top: 40px; display: flex; justify-content: flex-end;">
            <div style="text-align: center; width: 250px;">
                <p>Jakarta, <?= date('d F Y') ?></p>
                <p style="margin-top:-10px;">Wali Kelas,</p>
                <div style="height: 60px;"></div>
                <b style="border-bottom: 2px solid #1B2559;"><u><?= strtoupper($k['wali_kelas']) ?></u></b>
            </div>
        </div>
    </div>

</body>

</html>