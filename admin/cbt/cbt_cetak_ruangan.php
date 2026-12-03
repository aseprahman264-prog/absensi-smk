<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['login']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'guru')) {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$id_ruangan = (int)($_GET['id_ruangan'] ?? 0);
$sesi       = isset($_GET['sesi']) && !empty($_GET['sesi']) ? mysqli_real_escape_string($conn, trim($_GET['sesi'])) : 'Sesi 1';

$q_ruang = mysqli_query($conn, "SELECT * FROM cbt_ruangan WHERE id = '$id_ruangan'");
$ruang   = $q_ruang ? mysqli_fetch_assoc($q_ruang) : null;

if (!$ruang) {
    die("Data ruangan tidak ditemukan.");
}

// Deteksi kolom primary key kelas
$col_kelas_id = 'id_kelas';
$cek_k_cols = mysqli_query($conn, "SHOW COLUMNS FROM kelas");
if ($cek_k_cols) {
    $k_cols = [];
    while ($kc = mysqli_fetch_assoc($cek_k_cols)) $k_cols[] = $kc['Field'];
    if (!in_array('id_kelas', $k_cols) && in_array('id', $k_cols)) $col_kelas_id = 'id';
}

$sql_peserta = "SELECT pr.no_kursi, pr.sesi,
                s.nama, s.kode_peserta,
                COALESCE(NULLIF(s.nis, ''), NULLIF(s.nisn, ''), '-') AS nis_siswa,
                COALESCE(k.nama_kelas, '-') AS nama_kelas
                FROM cbt_peserta_ruang pr
                JOIN siswa s ON s.id = pr.id_siswa
                LEFT JOIN kelas k ON k.$col_kelas_id = s.id_kelas
                WHERE pr.id_ruangan = '$id_ruangan' AND pr.sesi = '$sesi'
                ORDER BY pr.no_kursi ASC";
$q_peserta = mysqli_query($conn, $sql_peserta);
$tot_peserta = $q_peserta ? mysqli_num_rows($q_peserta) : 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Daftar Peserta <?= htmlspecialchars($ruang['nama_ruang']) ?> - <?= htmlspecialchars($sesi) ?></title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #111;
            margin: 20px;
        }

        .header-kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 16px;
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

        .info-table {
            width: 100%;
            margin-bottom: 14px;
            font-size: 12px;
        }

        .info-table td {
            padding: 3px 4px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000;
            padding: 7px 8px;
        }

        table.data-table th {
            background-color: #F1F5F9;
            text-align: center;
            font-weight: bold;
        }

        .ttd-box {
            width: 100%;
            margin-top: 20px;
        }

        .ttd-box td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }

        .no-print {
            margin-bottom: 15px;
            text-align: right;
        }

        .btn-print {
            background: #2563EB;
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak Daftar Peserta</button>
    </div>

    <div class="header-kop">
        <h3>DAFTAR PESERTA & DAFTAR HADIR UJIAN CBT</h3>
        <h4>SMKS PUTRA KABANDUNGAN</h4>
    </div>

    <table class="info-table">
        <tr>
            <td style="width: 16%;"><strong>Nama Ruangan</strong></td>
            <td style="width: 34%;">: <?= htmlspecialchars($ruang['nama_ruang']) ?> (<?= htmlspecialchars($ruang['kode_ruang']) ?>)</td>
            <td style="width: 16%;"><strong>Sesi Ujian</strong></td>
            <td style="width: 34%;">: <?= htmlspecialchars($sesi) ?></td>
        </tr>
        <tr>
            <td><strong>Lokasi / Gedung</strong></td>
            <td>: <?= !empty($ruang['lokasi']) ? htmlspecialchars($ruang['lokasi']) : '-' ?></td>
            <td><strong>Jumlah Peserta</strong></td>
            <td>: <?= $tot_peserta ?> / <?= (int)$ruang['kapasitas'] ?> Siswa</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 45px;">No</th>
                <th style="width: 130px;">Kode Peserta</th>
                <th style="width: 105px;">NIS</th>
                <th>Nama Peserta</th>
                <th style="width: 115px;">Kelas Asal</th>
                <th style="width: 145px;">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($tot_peserta > 0) : $no = 1; ?>
                <?php while ($p = mysqli_fetch_assoc($q_peserta)) : ?>
                    <tr>
                        <td style="text-align: center;"><?= $no++ ?></td>
                        <td style="text-align: center; font-weight: bold;"><?= !empty($p['kode_peserta']) ? htmlspecialchars($p['kode_peserta']) : '-' ?></td>
                        <td style="text-align: center;"><?= htmlspecialchars($p['nis_siswa']) ?></td>
                        <td><?= htmlspecialchars($p['nama']) ?></td>
                        <td style="text-align: center;"><?= htmlspecialchars($p['nama_kelas']) ?></td>
                        <td></td>
                    </tr>
                <?php endwhile; ?>
            <?php else : ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 20px;">Belum ada peserta yang di-plot pada ruangan dan sesi ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="ttd-box">
        <tr>
            <td>
                Mengetahui,<br>Proktor / Panitia CBT
                <br><br><br><br>
                ( ........................................ )
            </td>
            <td>
                Kabandungan, <?= date('d M Y') ?><br>Pengawas Ruang Ujian
                <br><br><br><br>
                ( ........................................ )
            </td>
        </tr>
    </table>

</body>

</html>