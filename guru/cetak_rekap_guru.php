<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    exit("Akses ditolak.");
}

$id_user = $_SESSION['id_user'];
$q_guru = mysqli_query($conn, "SELECT nama, nip FROM guru WHERE id = '$id_user'");
$d_guru = mysqli_fetch_assoc($q_guru);
$nip_guru  = $d_guru['nip'] ?? '-';
$nama_guru = $d_guru['nama'] ?? 'Guru';

$selected_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$selected_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$nama_bulan_arr = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

$nama_bulan_dipilih = $nama_bulan_arr[$selected_bulan] ?? date('F');

$q_riwayat = mysqli_query($conn, "SELECT * FROM absensi_guru WHERE nip = '$nip_guru' AND MONTH(tanggal) = '$selected_bulan' AND YEAR(tanggal) = '$selected_tahun' ORDER BY tanggal ASC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Rekap Presensi - <?= htmlspecialchars($nama_guru) ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 20px;
        }

        /* HEADER & LOGO */
        .header-container {
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 2px solid #333;
            padding-bottom: 12px;
            margin-bottom: 20px;
            position: relative;
        }

        .header-logo {
            position: absolute;
            left: 10px;
            top: 0;
            width: 65px;
            height: auto;
        }

        .header-text {
            text-align: center;
        }

        .header-text h2 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-text p {
            margin: 3px 0;
            font-size: 11px;
            color: #555;
        }

        /* INFO TABLE */
        .info-table {
            width: 100%;
            margin-bottom: 18px;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 5px 0;
            vertical-align: middle;
        }

        /* DATA TABLE */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 6px;
            text-align: center;
            font-size: 11px;
        }

        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #1e293b;
            text-transform: uppercase;
            font-size: 10.5px;
        }

        /* BADGES & PEWARNAAN TEXT */
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }

        .badge-success {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .badge-warning {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .badge-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        .badge-info {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }

        .text-success {
            color: #16a34a;
            font-weight: bold;
        }

        .text-warning {
            color: #d97706;
            font-weight: bold;
        }

        .text-danger {
            color: #dc2626;
            font-weight: bold;
        }

        .text-info {
            color: #0284c7;
            font-weight: bold;
        }

        .text-muted {
            color: #94a3b8;
        }

        .footer {
            margin-top: 35px;
            text-align: right;
        }

        .ttd-box {
            display: inline-block;
            text-align: center;
            width: 220px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 15mm;
            }

            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <!-- HEADER / KOP SURAT DENGAN LOGO -->
    <div class="header-container">
        <!-- LOGO DITARIK DARI ASSETS -->
        <img src="../assets/img/logo.png" alt="Logo Sekolah" class="header-logo" onerror="this.src='../assets/img/default-logo.png';">
        <div class="header-text">
            <h2>SMK PUTRA KABANDUNGAN</h2>
            <p><strong>LAPORAN REKAP KEHADIRAN GURU / TENAGA PENDIDIK</strong></p>
            <p>Jl. Raya Kabandungan No. 12, Sukabumi, Jawa Barat</p>
        </div>
    </div>

    <!-- TABEL INFORMASI GURU & PERIODE -->
    <table class="info-table">
        <tr>
            <td width="14%"><strong>Nama Guru</strong></td>
            <td width="2%">:</td>
            <td width="34%"><strong><?= htmlspecialchars($nama_guru) ?></strong></td>
            <td width="14%"><strong>NIP</strong></td>
            <td width="2%">:</td>
            <td width="34%"><?= htmlspecialchars($nip_guru) ?></td>
        </tr>
        <tr>
            <td><strong>Jabatan</strong></td>
            <td>:</td>
            <td>Tenaga Pengajar / Guru</td>
            <td><strong>Periode</strong></td>
            <td>:</td>
            <td><strong class="text-info"><?= $nama_bulan_dipilih ?> <?= $selected_tahun ?></strong></td>
        </tr>
    </table>

    <!-- TABEL RIWAYAT LOG PRESENSI -->
    <table class="data-table">
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="24%">Hari & Tanggal</th>
                <th width="18%">Jam Masuk</th>
                <th width="18%">Jam Pulang</th>
                <th width="17%">Status</th>
                <th width="17%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($q_riwayat && mysqli_num_rows($q_riwayat) > 0):
                $no = 1;
                while ($r = mysqli_fetch_assoc($q_riwayat)):
                    $tgl_indo = date('d/m/Y', strtotime($r['tanggal']));
                    $hari_nama = date('l', strtotime($r['tanggal']));
                    $map_hari = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
                    $hari = $map_hari[$hari_nama] ?? '';

                    $st_raw = strtolower($r['status'] ?? 'hadir');
                    $j_masuk_raw  = $r['jam_masuk'];
                    $j_pulang_raw = $r['jam_pulang'];

                    $j_masuk  = !empty($j_masuk_raw) ? date('H:i', strtotime($j_masuk_raw)) : '-';
                    $j_pulang = !empty($j_pulang_raw) ? date('H:i', strtotime($j_pulang_raw)) : '-';

                    // PENENTUAN KETERANGAN & WARNA TEKS
                    $is_terlambat = false;
                    if (!empty($j_masuk_raw) && strtotime($j_masuk_raw) > strtotime('07:15:00')) {
                        $is_terlambat = true;
                    }

                    // CLASS WARNA JAM MASUK & PULANG
                    if ($st_raw == 'alpa') {
                        $masuk_class  = "text-danger";
                        $pulang_class = "text-muted";
                    } elseif ($is_terlambat) {
                        $masuk_class  = "text-warning";
                        $pulang_class = !empty($j_pulang_raw) ? "text-info" : "text-muted";
                    } else {
                        $masuk_class  = "text-success";
                        $pulang_class = !empty($j_pulang_raw) ? "text-info" : "text-muted";
                    }

                    // CLASS WARNA BADGE STATUS & KETERANGAN
                    if ($st_raw == 'alpa') {
                        $badge_status = '<span class="badge badge-danger">Alpa</span>';
                        $badge_ket    = '<span class="text-danger">Tanpa Ket.</span>';
                    } elseif ($st_raw == 'izin' || $st_raw == 'sakit') {
                        $badge_status = '<span class="badge badge-warning">' . ucfirst($st_raw) . '</span>';
                        $badge_ket    = '<span class="text-warning">' . ucfirst($st_raw) . '</span>';
                    } else {
                        $badge_status = '<span class="badge badge-success">Hadir</span>';
                        if ($is_terlambat) {
                            $badge_ket = '<span class="badge badge-warning">Terlambat</span>';
                        } else {
                            $badge_ket = '<span class="badge badge-success">Tepat Waktu</span>';
                        }
                    }
            ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= $hari ?></strong>, <?= $tgl_indo ?></td>
                        <td class="<?= $masuk_class ?>"><?= $j_masuk ?></td>
                        <td class="<?= $pulang_class ?>"><?= $j_pulang ?></td>
                        <td><?= $badge_status ?></td>
                        <td><?= $badge_ket ?></td>
                    </tr>
                <?php
                endwhile;
            else:
                ?>
                <tr>
                    <td colspan="6" class="text-muted" style="padding: 20px;">Tidak ada record presensi pada periode ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- FOOTER TANDA TANGAN -->
    <div class="footer">
        <div class="ttd-box">
            <p>Kabandungan, <?= date('d') ?> <?= $nama_bulan_arr[date('m')] ?> <?= date('Y') ?></p>
            <p>Guru / Tenaga Pendidik,</p>
            <br><br><br>
            <p><strong><u><?= htmlspecialchars($nama_guru) ?></u></strong><br>NIP. <?= htmlspecialchars($nip_guru) ?></p>
        </div>
    </div>

</body>

</html>