<?php
session_start();

require_once '../../includes/config.php';

/** @var mysqli $conn */

$query_setting = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_setting) ? mysqli_fetch_array($query_setting) : [];

$id          = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$bulan_aktif = isset($_GET['bulan']) ? sprintf('%02d', (int)$_GET['bulan']) : date('m');
$tahun_aktif = isset($_GET['tahun']) ? (string)(int)$_GET['tahun'] : date('Y');

// 2. AMBIL DATA GURU
$sql_guru   = "SELECT * FROM guru WHERE id = '$id'";
$query_guru = mysqli_query($conn, $sql_guru);
$data       = ($query_guru) ? mysqli_fetch_array($query_guru) : null;

if (!$data) {
    header("Location: rekap_guru.php");
    exit();
}

$nip  = (int)$data['nip'];
$id_g = (int)$data['id'];

$bulan_indo = [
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

// Hitung jumlah masing-masing hari (Senin - Sabtu) dalam bulan & tahun aktif
$jumlah_hari_bulan = cal_days_in_month(CAL_GREGORIAN, (int)$bulan_aktif, (int)$tahun_aktif);
$hitung_hari_map = [
    'Senin'  => 0,
    'Selasa' => 0,
    'Rabu'   => 0,
    'Kamis'  => 0,
    'Jumat'  => 0,
    'Sabtu'  => 0
];
$day_num_to_indo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
for ($d = 1; $d <= $jumlah_hari_bulan; $d++) {
    $dow = (int)date('N', strtotime("$tahun_aktif-$bulan_aktif-" . sprintf('%02d', $d)));
    if (isset($day_num_to_indo[$dow])) {
        $hitung_hari_map[$day_num_to_indo[$dow]]++;
    }
}

$tarif_transport = isset($data['transport']) ? (int)$data['transport'] : 0;
$jabatan         = isset($data['tunjangan_jabatan']) ? (int)$data['tunjangan_jabatan'] : 0;

// =====================================================================
// 1. TARGET PENUH / ESTIMASI 1 BULAN SESUAI JADWAL MAPEL (100%)
// =====================================================================
$jp_target   = 0;
$hari_target = 0;

$q_jdw_guru = mysqli_query($conn, "SELECT j.hari, SUM(j.jumlah_jp) as jp_hari
    FROM jadwal j
    INNER JOIN mapel m ON j.id_mapel = m.id
    WHERE j.jenis = 'pelajaran'
      AND (m.id_guru = '$id_g' OR m.id_guru = '$nip')
    GROUP BY j.hari");

if ($q_jdw_guru && mysqli_num_rows($q_jdw_guru) > 0) {
    while ($rj = mysqli_fetch_assoc($q_jdw_guru)) {
        $h_nama     = trim($rj['hari']);
        $jml_hari_d = $hitung_hari_map[$h_nama] ?? 0;

        $jp_target   += ((int)$rj['jp_hari'] * $jml_hari_d);
        $hari_target += $jml_hari_d;
    }
}

$gaji_pokok_target = $jp_target * 9000;
$transport_target  = $hari_target * $tarif_transport;
$total_target      = $gaji_pokok_target + $transport_target + $jabatan;

// =====================================================================
// 2. REALISASI BERJALAN / REAL-TIME DARI LOG RFID (absensi_guru)
// =====================================================================
$q_hari = mysqli_query($conn, "SELECT COUNT(DISTINCT tanggal) as jml_hari 
               FROM absensi_guru 
               WHERE (nip = '$nip' OR nip = '$id_g')
                 AND LOWER(status) REGEXP 'hadir|masuk|tepat|terlambat' 
                 AND MONTH(tanggal) = '$bulan_aktif'
                 AND YEAR(tanggal) = '$tahun_aktif'");
$res_hari   = $q_hari ? mysqli_fetch_assoc($q_hari) : [];
$hari_hadir = (int)($res_hari['jml_hari'] ?? 0);

$q_aktual = mysqli_query($conn, "SELECT COALESCE(SUM(jdw.jp_harian), 0) as jp_real
    FROM (
        SELECT DISTINCT tanggal,
            CASE DAYNAME(tanggal)
                WHEN 'Monday' THEN 'Senin' WHEN 'Tuesday' THEN 'Selasa'
                WHEN 'Wednesday' THEN 'Rabu' WHEN 'Thursday' THEN 'Kamis'
                WHEN 'Friday' THEN 'Jumat' WHEN 'Saturday' THEN 'Sabtu'
            END as nama_hari
        FROM absensi_guru
        WHERE (nip = '$nip' OR nip = '$id_g')
          AND LOWER(status) REGEXP 'hadir|masuk|tepat|terlambat'
          AND MONTH(tanggal) = '$bulan_aktif'
          AND YEAR(tanggal) = '$tahun_aktif'
    ) a
    INNER JOIN (
        SELECT j.hari, SUM(j.jumlah_jp) as jp_harian
        FROM jadwal j
        INNER JOIN mapel m ON j.id_mapel = m.id
        WHERE j.jenis = 'pelajaran'
          AND (m.id_guru = '$id_g' OR m.id_guru = '$nip')
        GROUP BY j.hari
    ) jdw ON jdw.hari = a.nama_hari");
$res_jp   = $q_aktual ? mysqli_fetch_assoc($q_aktual) : [];
$total_jp = (int)($res_jp['jp_real'] ?? 0);

$gaji_pokok     = $total_jp * 9000;
$transport      = $hari_hadir * $tarif_transport;
$total_diterima = $gaji_pokok + $transport + $jabatan;

// Selisih / Minus dari target bulanan
$selisih_gaji      = $total_diterima - $total_target;
$selisih_jp        = $total_jp - $jp_target;
$selisih_hari      = $hari_hadir - $hari_target;
$potongan_jp       = max(0, $gaji_pokok_target - $gaji_pokok);
$potongan_trans    = max(0, $transport_target - $transport);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - <?= htmlspecialchars($data['nama']); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        body {
            background: #F4F7FE;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1B2559;
            min-height: 100vh;
            padding-bottom: 40px;
        }

        .icon-badge {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
            flex-shrink: 0;
        }

        .icon-badge-sm {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            font-size: 10px;
        }

        .badge-grad-blue {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
            color: white !important;
        }

        .badge-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white !important;
        }

        .badge-grad-red {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: white !important;
        }

        .slip-wrapper {
            max-width: 780px;
            margin: 40px auto;
            position: relative;
        }

        .slip-card {
            background: #fff;
            border-radius: 28px;
            padding: 42px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.03);
            position: relative;
            overflow: hidden;
            border: 1px solid #E0E5F2;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-size: 6.5rem;
            font-weight: 900;
            color: rgba(29, 78, 216, 0.03);
            z-index: 0;
            pointer-events: none;
            letter-spacing: -2px;
        }

        .slip-header {
            border-bottom: 2px dashed #E0E5F2;
            margin-bottom: 24px;
            padding-bottom: 18px;
        }

        .logo-img {
            width: 65px;
            height: auto;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        .school-name {
            font-weight: 800;
            color: #1B2559;
            letter-spacing: -0.5px;
            font-size: 20px;
        }

        .info-box {
            background: #F4F7FE;
            border-radius: 18px;
            padding: 18px 20px;
            margin-bottom: 22px;
            border-left: 5px solid #3B82F6;
        }

        .rincian-title {
            font-weight: 800;
            font-size: 12px;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }

        .line-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 4px 0;
        }

        .line-label {
            color: #64748B;
            font-size: 12.5px;
            font-weight: 600;
        }

        .line-value {
            font-weight: 700;
            color: #1B2559;
            font-size: 12.5px;
        }

        .total-banner {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
            border-radius: 20px;
            padding: 20px 26px;
            color: #fff;
            margin-top: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 10px 25px rgba(29, 78, 216, 0.3);
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background-color: white !important;
                padding: 0 !important;
            }

            .btn-print-area {
                display: none !important;
            }

            .slip-card {
                box-shadow: none !important;
                border: 1px solid #E0E5F2 !important;
                width: 100% !important;
                border-radius: 0 !important;
                padding: 28px !important;
            }
        }
    </style>
</head>

<body>

    <div class="container slip-wrapper">
        <div class="btn-print-area text-center mb-4 d-flex justify-content-center" style="gap: 10px;">
            <a href="rekap_guru.php?bulan=<?= $bulan_aktif ?>&tahun=<?= $tahun_aktif ?>" class="btn btn-light rounded-pill px-4 font-weight-bold text-secondary d-inline-flex align-items-center" style="height: 38px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
            </a>
            <a href="javascript:window.print()" class="btn btn-primary rounded-pill px-4 font-weight-bold d-inline-flex align-items-center" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; height: 38px; font-size: 12px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);">
                <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-print"></i></span> Cetak Slip Gaji
            </a>
        </div>

        <div class="slip-card">
            <div class="watermark"><?= strtoupper($bulan_indo[$bulan_aktif] ?? 'OFFICIAL'); ?></div>

            <div class="slip-header d-flex align-items-center">
                <img src="../../assets/img/<?= htmlspecialchars($s['logo_sekolah'] ?? ''); ?>" class="logo-img mr-3" alt="Logo">
                <div>
                    <h5 class="school-name mb-0"><?= htmlspecialchars($s['nama_sekolah'] ?? '-'); ?></h5>
                    <p class="mb-0 text-muted small" style="font-size: 11px;"><?= htmlspecialchars($s['alamat'] ?? '-'); ?></p>
                </div>
                <div class="ml-auto text-right">
                    <h4 class="font-weight-bold mb-1" style="color: #1B2559; letter-spacing: -0.5px;">SLIP GAJI</h4>
                    <span class="badge badge-success rounded-pill px-3 py-1" style="font-size: 10px; background: #10B981;">
                        <i class="fi fi-rr-check mr-1"></i> TERVERIFIKASI RFID
                    </span>
                </div>
            </div>

            <div class="info-box row no-gutters">
                <div class="col-md-6">
                    <small class="text-muted d-block font-weight-bold mb-1" style="font-size: 10px; letter-spacing: 0.5px;">NAMA PENERIMA</small>
                    <h5 class="font-weight-bold mb-0" style="color: #1B2559; font-size: 16px;"><?= htmlspecialchars($data['nama']); ?></h5>
                    <small class="text-muted" style="font-size: 11px;">NIP: <?= htmlspecialchars($data['nip']); ?></small>
                </div>
                <div class="col-md-6 text-md-right mt-2 mt-md-0">
                    <small class="text-muted d-block font-weight-bold mb-1" style="font-size: 10px; letter-spacing: 0.5px;">PERIODE PEMBAYARAN</small>
                    <h6 class="font-weight-bold mb-0" style="color: #3B82F6; font-size: 15px;"><?= ($bulan_indo[$bulan_aktif] ?? '') . ' ' . $tahun_aktif; ?></h6>
                    <small class="text-muted" style="font-size: 10.5px;">
                        Realisasi: <b><?= $total_jp ?> / <?= $jp_target ?> JP</b> • <b><?= $hari_hadir ?> / <?= $hari_target ?> Hari</b>
                    </small>
                </div>
            </div>

            <div class="row">
                <!-- KOLOM KIRI: REALISASI PENGHASILAN RFID -->
                <div class="col-md-6 border-right pr-md-4">
                    <p class="rincian-title text-primary d-flex align-items-center">
                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-add"></i></span> REALISASI PENGHASILAN (RFID)
                    </p>
                    <div class="line-item">
                        <span class="line-label">Gaji Pokok (<?= $total_jp; ?> JP)</span>
                        <span class="line-value">Rp <?= number_format($gaji_pokok, 0, ',', '.'); ?></span>
                    </div>
                    <div class="line-item">
                        <span class="line-label">Transport (<?= $hari_hadir; ?> Hari)</span>
                        <span class="line-value">Rp <?= number_format($transport, 0, ',', '.'); ?></span>
                    </div>
                    <div class="line-item">
                        <span class="line-label">Tunjangan Jabatan</span>
                        <span class="line-value">Rp <?= number_format($jabatan, 0, ',', '.'); ?></span>
                    </div>
                    <div class="line-item pt-2 mt-2" style="border-top: 1px dashed #E2E8F0;">
                        <span class="line-label font-weight-bold text-dark">Estimasi Penuh (100%)</span>
                        <span class="line-value text-primary">Rp <?= number_format($total_target, 0, ',', '.'); ?></span>
                    </div>
                </div>

                <!-- KOLOM KANAN: SELISIH / MINUS DARI TARGET JADWAL -->
                <div class="col-md-6 pl-md-4 mt-3 mt-md-0">
                    <p class="rincian-title text-danger d-flex align-items-center">
                        <span class="icon-badge icon-badge-sm badge-grad-red mr-2"><i class="fi fi-rr-cross"></i></span> SELISIH / MINUS KEHADIRAN
                    </p>
                    <div class="line-item">
                        <span class="line-label">Selisih JP (<?= ($selisih_jp < 0) ? $selisih_jp : 0; ?> JP)</span>
                        <span class="line-value <?= ($potongan_jp > 0) ? 'text-danger' : ''; ?>">
                            <?= ($potongan_jp > 0) ? '- Rp ' . number_format($potongan_jp, 0, ',', '.') : 'Rp 0'; ?>
                        </span>
                    </div>
                    <div class="line-item">
                        <span class="line-label">Selisih Transport (<?= ($selisih_hari < 0) ? $selisih_hari : 0; ?> Hari)</span>
                        <span class="line-value <?= ($potongan_trans > 0) ? 'text-danger' : ''; ?>">
                            <?= ($potongan_trans > 0) ? '- Rp ' . number_format($potongan_trans, 0, ',', '.') : 'Rp 0'; ?>
                        </span>
                    </div>
                    <div class="line-item pt-2 mt-2" style="border-top: 1px dashed #E2E8F0;">
                        <span class="line-label font-weight-bold text-dark">Total Minus Bulanan</span>
                        <span class="line-value <?= ($selisih_gaji < 0) ? 'text-danger' : 'text-success'; ?>">
                            <?= ($selisih_gaji < 0) ? '- Rp ' . number_format(abs($selisih_gaji), 0, ',', '.') : 'Rp 0 (100%)'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="total-banner">
                <div>
                    <small class="text-uppercase font-weight-bold" style="letter-spacing: 1.5px; opacity: 0.9; font-size: 10px;">TOTAL DITERIMA (GAJI BERJALAN RFID)</small>
                    <h2 class="mb-0 font-weight-bold" style="font-size: 26px;">Rp <?= number_format($total_diterima, 0, ',', '.'); ?></h2>
                </div>
                <div class="text-right d-none d-md-block">
                    <span class="icon-badge badge-grad-green" style="width: 36px; height: 36px; font-size: 16px; border-radius: 10px;"><i class="fi fi-rr-shield-check"></i></span>
                </div>
            </div>

            <div class="mt-5 row text-center" style="font-size: 12px; color: #1B2559;">
                <div class="col-4">
                    <p class="text-muted mb-4 font-weight-bold">Penerima,</p>
                    <br><br>
                    <p class="font-weight-bold mb-0"><u><?= htmlspecialchars($data['nama']); ?></u></p>
                    <small class="text-muted">NIP: <?= htmlspecialchars($data['nip']); ?></small>
                </div>
                <div class="col-4 d-flex align-items-center justify-content-center">
                    <div class="text-center">
                        <span class="icon-badge badge-grad-blue" style="width: 45px; height: 45px; font-size: 20px; border-radius: 12px;"><i class="fi fi-rr-document"></i></span>
                        <p class="small text-muted mt-2 mb-0 font-weight-bold">OFFICIAL SLIP</p>
                    </div>
                </div>
                <div class="col-4 text-center">
                    <p class="text-muted mb-4 font-weight-bold">Bendahara,</p>
                    <br><br>
                    <p class="font-weight-bold mb-0"><u>Bendahara Sekolah</u></p>
                    <small class="text-muted">Auth. Signature</small>
                </div>
            </div>

            <p class="text-center text-muted mt-5 small mb-0" style="font-style: italic; font-size: 11px;">
                "Terima kasih atas dedikasi Bapak/Ibu dalam mendidik putra-putri bangsa."
            </p>
        </div>
    </div>

</body>

</html>