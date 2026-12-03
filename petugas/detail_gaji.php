<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

$id_guru      = isset($_GET['id']) ? $_GET['id'] : '';
$bulan         = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun         = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$current_page  = basename($_SERVER['PHP_SELF']);

$nama_bulan = [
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

$hari_indo_map = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];

$rate_jp = 9000;

// 1. Ambil Data Dasar Guru
$sql_guru = "SELECT * FROM guru WHERE id = '$id_guru'";
$res_guru = mysqli_query($conn, $sql_guru);
$guru = mysqli_fetch_assoc($res_guru);

if (!$guru) {
    header("Location: rekap_gaji.php");
    exit;
}

$nip_guru = $guru['nip'];

// Cek foto guru
$foto_path = '';
if (!empty($guru['foto']) && file_exists('../assets/img/guru/' . $guru['foto'])) {
    $foto_path = '../assets/img/guru/' . $guru['foto'];
} elseif (!empty($guru['foto_guru']) && file_exists('../assets/img/guru/' . $guru['foto_guru'])) {
    $foto_path = '../assets/img/guru/' . $guru['foto_guru'];
}

// 2. Hitung JP RFID
$sql_rfid = "SELECT SUM(j.jumlah_jp) as total FROM absensi_guru a 
             JOIN jadwal j ON j.hari = (CASE DAYOFWEEK(a.tanggal)
                WHEN 1 THEN 'Minggu' WHEN 2 THEN 'Senin'
                WHEN 3 THEN 'Selasa' WHEN 4 THEN 'Rabu'
                WHEN 5 THEN 'Kamis' WHEN 6 THEN 'Jumat'
                WHEN 7 THEN 'Sabtu' END)
             JOIN mapel m ON j.id_mapel = m.id
             WHERE TRIM(a.nip) = TRIM('$nip_guru') AND (m.id_guru = '$id_guru' OR m.id_guru = '$nip_guru')
             AND MONTH(a.tanggal) = '$bulan' AND YEAR(a.tanggal) = '$tahun'";
$res_rfid = mysqli_query($conn, $sql_rfid);
$data_rfid = mysqli_fetch_assoc($res_rfid);
$jp_rfid = isset($data_rfid['total']) ? (int)$data_rfid['total'] : 0;

// 3. Hitung JP Manual/Agenda
$sql_manual = "SELECT SUM(jp) as total FROM agenda_guru 
                WHERE TRIM(nip_guru) = TRIM('$nip_guru') AND MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'";
$res_manual = mysqli_query($conn, $sql_manual);
$data_manual = mysqli_fetch_assoc($res_manual);
$jp_manual = isset($data_manual['total']) ? (int)$data_manual['total'] : 0;

// 4. AMBIL RIWAYAT PRESENSI (DENGAN LOGIKA DETEKSI JAM TERLAMBAT SEPERTI AGENDA PIKET)
$chk_pulang = mysqli_query($conn, "SHOW COLUMNS FROM absensi_guru LIKE 'jam_pulang'");
$chk_keluar = mysqli_query($conn, "SHOW COLUMNS FROM absensi_guru LIKE 'jam_keluar'");

if ($chk_pulang && mysqli_num_rows($chk_pulang) > 0) {
    $select_out = ", jam_pulang as jam_out";
} elseif ($chk_keluar && mysqli_num_rows($chk_keluar) > 0) {
    $select_out = ", jam_keluar as jam_out";
} else {
    $select_out = ", '' as jam_out";
}

// Query mengambil data absensi dengan membandingkan jam_masuk terhadap jam_terlambat dari tabel jadwal_absensi
$sql_absen = "SELECT 
                a.tanggal, 
                a.jam_masuk, 
                $select_out, 
                a.status as status_db,
                j.jam_terlambat,
                CASE 
                    WHEN a.jam_masuk IS NOT NULL AND a.jam_masuk != '00:00:00' AND a.jam_masuk > j.jam_terlambat THEN 'HADIR TERLAMBAT'
                    WHEN a.jam_masuk IS NOT NULL AND a.jam_masuk != '00:00:00' AND a.jam_masuk <= j.jam_terlambat THEN 'HADIR TEPAT WAKTU'
                    ELSE a.status
                END as status_auto
              FROM absensi_guru a
              LEFT JOIN jadwal_absensi j ON j.hari = DAYNAME(a.tanggal)
              WHERE TRIM(a.nip) = TRIM('$nip_guru') 
                AND MONTH(a.tanggal) = '$bulan' 
                AND YEAR(a.tanggal) = '$tahun' 
              ORDER BY a.tanggal DESC";

$res_absen = mysqli_query($conn, $sql_absen);
$jumlah_hadir = $res_absen ? mysqli_num_rows($res_absen) : 0;

// 5. Kalkulasi Penggajian
$sql_rekap = "SELECT * FROM penggajian WHERE id_guru = '$id_guru' AND bulan = '$bulan' AND tahun = '$tahun'";
$res_rekap = mysqli_query($conn, $sql_rekap);
$rekap = mysqli_fetch_assoc($res_rekap);

$kurang_jp = isset($rekap['kurang_jp']) ? (int)$rekap['kurang_jp'] : 0;
$bonus     = isset($rekap['ekskul']) ? (int)$rekap['ekskul'] : 0;
$potongan  = isset($rekap['potongan']) ? (int)$rekap['potongan'] : 0;

$rate_transport_harian = isset($guru['transport']) ? (int)$guru['transport'] : 0;
$total_transport       = $rate_transport_harian * $jumlah_hadir;
$tunjangan_jabatan     = isset($guru['tunjangan_jabatan']) ? (int)$guru['tunjangan_jabatan'] : 0;

$total_jp   = ($jp_rfid + $jp_manual) - $kurang_jp;
$gaji_pokok = $total_jp * $rate_jp;
$total_terima = ($gaji_pokok + $total_transport + $tunjangan_jabatan + $bonus) - $potongan;

$hari_ini_nama   = $hari_indo_map[date('l')];
$tgl_sekarang_fmt = $hari_ini_nama . ', ' . date('d M Y');

// OLAH JABATAN GURU
$raw_jabatan = !empty($guru['jabatan']) ? $guru['jabatan'] : 'GURU MAPEL';
$arr_jabatan = preg_split('/[,;]\s*/', $raw_jabatan);
$arr_jabatan_clean = array_filter(array_map('trim', $arr_jabatan));
$teks_jabatan_keterangan = implode(', ', $arr_jabatan_clean);

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Slip - <?= htmlspecialchars($guru['nama']) ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --info: #0284c7;
            --success: #059669;
            --warning: #d97706;
            --danger: #dc2626;
            --bg-body: #f8fafc;
        }

        body {
            background: var(--bg-body);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #334155;
            font-size: 13px;
        }

        .main-content {
            margin-left: 260px;
            padding: 25px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        /* HEADER REKAP */
        .header-rekap {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: #ffffff;
            padding: 16px 22px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }

        .header-rekap h2 {
            margin: 0;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #1e293b;
        }

        /* CARD FOTO GURU - WARNA SOLID BIRU */
        .hero-profile {
            background-color: #1d4ed8;
            border-radius: 20px;
            padding: 22px 24px;
            color: #ffffff;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            border: 1px solid #1e40af;
            box-shadow: 0 8px 20px rgba(29, 78, 216, 0.25);
        }

        .avatar-box {
            width: 72px;
            height: 72px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 800;
            border: 3px solid #ffffff;
            flex-shrink: 0;
            overflow: hidden;
            background-color: #0f172a;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .avatar-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .jabatan-stack-hero {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }

        .jabatan-hero-badge {
            background-color: #ffffff;
            color: #1e40af;
            border: 1px solid #93c5fd;
            padding: 3px 10px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* CARD DETAIL */
        .lux-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 22px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            margin-bottom: 20px;
        }

        .section-label {
            font-size: 11px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            display: block;
            margin-bottom: 14px;
        }

        .salary-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-radius: 12px;
            background: #f8fafc;
            margin-bottom: 8px;
            border: 1px solid #f1f5f9;
        }

        .item-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-weight: 700;
            color: #475569;
            font-size: 12px;
        }

        .item-value {
            font-weight: 800;
            color: #1e293b;
            font-size: 13px;
            text-align: right;
        }

        /* CARD TOTAL GAJI BERSIH (MEWAH GRADASI EMAS) */
        .total-container-lux {
            margin-top: 18px;
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%);
            padding: 20px 24px;
            border-radius: 18px;
            text-align: center;
            color: white;
            box-shadow: 0 10px 25px rgba(67, 56, 202, 0.35);
            position: relative;
            overflow: hidden;
        }

        .total-container-lux::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            pointer-events: none;
        }

        .total-price-gold {
            font-size: 28px;
            font-weight: 900;
            color: #fef08a;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            display: block;
            margin-top: 4px;
            letter-spacing: 0.5px;
        }

        /* STATISTIK */
        .stat-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card-lux {
            padding: 16px;
            border-radius: 16px;
            text-align: center;
            border: 1.5px solid;
        }

        .stat-blue {
            background-color: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
        }

        .stat-green {
            background-color: #ecfdf5;
            border-color: #a7f3d0;
            color: #047857;
        }

        .stat-num-bold {
            font-size: 26px;
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 4px;
        }

        .stat-label-bold {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* RIWAYAT PRESENSI */
        .attendance-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            max-height: 320px;
            overflow-y: auto;
            padding-right: 3px;
        }

        .attendance-card {
            padding: 12px 14px;
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
        }

        /* KELAS WARNA IKON BERWARNA-WARNI */
        .ic-blue {
            color: #2563eb !important;
        }

        .ic-orange {
            color: #ea580c !important;
        }

        .ic-yellow {
            color: #d97706 !important;
        }

        .ic-green {
            color: #10b981 !important;
        }

        .ic-red {
            color: #ef4444 !important;
        }

        .ic-purple {
            color: #8b5cf6 !important;
        }

        /* BOTTOM NAV MOBILE */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 65px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-around;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.06);
            z-index: 1000;
            padding: 0 5px;
        }

        .nav-item-mobile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none !important;
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
        }

        .nav-item-mobile i {
            font-size: 18px;
            margin-bottom: 2px;
        }

        .nav-item-mobile.active {
            font-weight: 800;
            color: #1e293b;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .header-rekap {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
                padding: 14px 16px !important;
            }

            .hero-profile {
                flex-direction: column !important;
                text-align: center !important;
            }

            .avatar-box {
                margin-right: 0 !important;
                margin-bottom: 12px !important;
            }

            .jabatan-stack-hero {
                justify-content: center !important;
            }

            .bottom-nav {
                display: flex !important;
            }
        }

        @media (min-width: 993px) {
            .bottom-nav {
                display: none !important;
            }
        }

        @media print {
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .header-rekap,
            .sidebar,
            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">
        <!-- HEADER UTAMA -->
        <div class="header-rekap">
            <div class="d-flex align-items-center">
                <div class="mr-2 mr-md-3 p-2 bg-light shadow-sm" style="width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 12px !important;">
                    <i class="fi fi-br-memo-circle-check ic-blue" style="font-size: 18px;"></i>
                </div>
                <div>
                    <h2>Slip Gaji <span class="ic-blue">Digital Guru</span></h2>
                    <div class="small text-muted font-weight-bold mt-1" style="font-size: 11px;">
                        <span>
                            <i class="fi fi-br-calendar ic-yellow mr-1"></i>Periode:
                            <b><?= $nama_bulan[$bulan] ?> <?= $tahun ?></b>
                        </span>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="rekap_gaji.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-light border font-weight-bold" style="border-radius: 10px; font-size: 11px; padding: 8px 14px;">
                    <i class="fi fi-br-arrow-small-left mr-1 ic-purple"></i> KEMBALI
                </a>
                <button onclick="window.print()" class="btn btn-dark font-weight-bold" style="border-radius: 10px; font-size: 11px; padding: 8px 14px;">
                    <i class="fi fi-br-print mr-1 ic-green"></i> CETAK
                </button>
            </div>
        </div>

        <!-- HERO PROFILE GURU (CARD WARNA BIRU SOLID) -->
        <div class="hero-profile">
            <div class="avatar-box mr-md-4 shadow-sm">
                <?php if (!empty($foto_path)): ?>
                    <img src="<?= $foto_path ?>" alt="<?= htmlspecialchars($guru['nama']) ?>">
                <?php else: ?>
                    <?= strtoupper(substr($guru['nama'], 0, 1)) ?>
                <?php endif; ?>
            </div>
            <div>
                <h5 class="m-0 font-weight-800" style="font-size: 18px; color: #ffffff;"><?= htmlspecialchars($guru['nama']) ?></h5>
                <div class="mt-1" style="font-size: 12px; color: #dbeafe;">
                    <span><i class="fi fi-br-id-badge ic-yellow mr-1"></i> NIP: <b style="color: #ffffff;"><?= htmlspecialchars($guru['nip']) ?></b></span>
                </div>
                <!-- JABATAN STACK HERO -->
                <div class="jabatan-stack-hero">
                    <?php foreach ($arr_jabatan_clean as $j_item): ?>
                        <span class="jabatan-hero-badge">
                            <i class="fi fi-br-briefcase ic-blue"></i> <?= htmlspecialchars($j_item) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- RINCIAN PENGHASILAN -->
            <div class="col-lg-7 col-12">
                <div class="lux-card">
                    <span class="section-label"><i class="fi fi-br-receipt mr-1 ic-blue"></i> Rincian Penghasilan</span>

                    <div class="salary-item">
                        <div class="item-label"><i class="fi fi-br-wallet ic-purple mt-1"></i> <span>Gaji Pokok (JP)</span></div>
                        <div class="item-value">Rp <?= number_format($gaji_pokok, 0, ',', '.') ?></div>
                    </div>

                    <!-- TUNJANGAN JABATAN -->
                    <div class="salary-item">
                        <div class="item-label">
                            <i class="fi fi-br-star ic-yellow mt-1"></i>
                            <div>
                                <span>Tunjangan Jabatan</span>
                                <small class="d-block text-muted" style="font-size: 9.5px; font-weight: 600; line-height: 1.2;">
                                    Jabatan: <b><?= htmlspecialchars($teks_jabatan_keterangan) ?></b>
                                </small>
                            </div>
                        </div>
                        <div class="item-value">Rp <?= number_format($tunjangan_jabatan, 0, ',', '.') ?></div>
                    </div>

                    <div class="salary-item">
                        <div class="item-label"><i class="fi fi-br-bus ic-blue mt-1"></i> <span>Transportasi (<?= $jumlah_hadir ?> Hari)</span></div>
                        <div class="item-value">Rp <?= number_format($total_transport, 0, ',', '.') ?></div>
                    </div>

                    <div class="salary-item">
                        <div class="item-label"><i class="fi fi-br-triangle-warning ic-red mt-1"></i> <span>Potongan Jam (<?= $kurang_jp ?> JP)</span></div>
                        <div class="item-value text-danger">- Rp <?= number_format($kurang_jp * $rate_jp, 0, ',', '.') ?></div>
                    </div>

                    <div class="salary-item" style="background:#fff1f2; border-color:#fee2e2">
                        <div class="item-label"><i class="fi fi-br-shield-exclamation ic-red mt-1"></i> <span>Potongan Lainnya</span></div>
                        <div class="item-value text-danger">- Rp <?= number_format($potongan, 0, ',', '.') ?></div>
                    </div>

                    <!-- CARD TOTAL GAJI BERSIH (MEWAH GRADASI EMAS) -->
                    <div class="total-container-lux">
                        <div class="d-flex align-items-center justify-content-center" style="gap: 6px;">
                            <i class="fi fi-br-coins text-warning" style="font-size: 16px;"></i>
                            <span class="font-weight-800" style="font-size: 11px; letter-spacing: 1.5px; text-transform: uppercase; opacity: 0.9;">TOTAL GAJI BERSIH</span>
                        </div>
                        <span class="total-price-gold">Rp <?= number_format($total_terima, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- STATISTIK & RIWAYAT PRESENSI -->
            <div class="col-lg-5 col-12">
                <div class="lux-card">
                    <span class="section-label"><i class="fi fi-br-stats mr-1 ic-green"></i> Statistik Kehadiran</span>

                    <!-- STATISTIK -->
                    <div class="stat-grid">
                        <div class="stat-card-lux stat-blue">
                            <i class="fi fi-br-book-alt ic-blue mb-1 d-block" style="font-size: 18px;"></i>
                            <div class="stat-num-bold"><?= $total_jp ?></div>
                            <div class="stat-label-bold">Total JP</div>
                        </div>
                        <div class="stat-card-lux stat-green">
                            <i class="fi fi-br-calendar-check ic-green mb-1 d-block" style="font-size: 18px;"></i>
                            <div class="stat-num-bold"><?= $jumlah_hadir ?></div>
                            <div class="stat-label-bold">Hari Hadir</div>
                        </div>
                    </div>

                    <span class="section-label" style="font-size: 10px; margin-top: 10px;"><i class="fi fi-br-clock-three mr-1 ic-yellow"></i> Riwayat Presensi Terbaru</span>

                    <!-- HEADER RIWAYAT WARNA-WARNI -->
                    <div class="row no-gutters px-2 mb-2 text-muted" style="font-size: 9.5px; font-weight: 800; text-transform: uppercase;">
                        <div class="col-4"><i class="fi fi-br-calendar ic-purple mr-1"></i>Tanggal</div>
                        <div class="col-4 text-center"><i class="fi fi-br-time-check ic-blue mr-1"></i>IN / OUT</div>
                        <div class="col-4 text-right"><i class="fi fi-br-shield-check ic-green mr-1"></i>Status</div>
                    </div>

                    <div class="attendance-list">
                        <?php if ($res_absen && $jumlah_hadir > 0):
                            mysqli_data_seek($res_absen, 0);
                            while ($a = mysqli_fetch_assoc($res_absen)):
                                // MENGGUNAKAN HASIL AUTO DETEKSI STATUS DARI SQL
                                $status_raw = strtoupper(trim($a['status_auto']));
                                $jam_masuk  = (!empty($a['jam_masuk']) && $a['jam_masuk'] != '00:00:00') ? date('H:i', strtotime($a['jam_masuk'])) : '--:--';
                                $jam_out    = (!empty($a['jam_out']) && $a['jam_out'] != '00:00:00') ? date('H:i', strtotime($a['jam_out'])) : '--:--';

                                // WARNA LENGKAP:
                                // Hadir Tepat Waktu -> HIJAU
                                // Hadir Terlambat   -> KUNING
                                // Izin              -> ORANYE
                                // Sakit             -> BIRU
                                // Alpa/Lainnya      -> MERAH
                                if ($status_raw == 'HADIR TEPAT WAKTU' || $status_raw == 'HADIR') {
                                    $bg     = '#ecfdf5';
                                    $color  = '#047857';
                                    $border = '#a7f3d0';
                                    $icon   = 'fi-br-check-circle ic-green';
                                    $label  = 'HADIR TEPAT WAKTU';
                                } elseif ($status_raw == 'HADIR TERLAMBAT' || $status_raw == 'TERLAMBAT') {
                                    $bg     = '#fefce8';
                                    $color  = '#a16207';
                                    $border = '#fef08a';
                                    $icon   = 'fi-br-clock ic-yellow';
                                    $label  = 'HADIR TERLAMBAT';
                                } elseif ($status_raw == 'IZIN') {
                                    $bg     = '#fff7ed';
                                    $color  = '#c2410c';
                                    $border = '#ffedd5';
                                    $icon   = 'fi-br-envelope ic-orange';
                                    $label  = 'IZIN';
                                } elseif ($status_raw == 'SAKIT') {
                                    $bg     = '#eff6ff';
                                    $color  = '#1d4ed8';
                                    $border = '#bfdbfe';
                                    $icon   = 'fi-br-hospital ic-blue';
                                    $label  = 'SAKIT';
                                } else {
                                    $bg     = '#fef2f2';
                                    $color  = '#b91c1c';
                                    $border = '#fecaca';
                                    $icon   = 'fi-br-cross-circle ic-red';
                                    $label  = 'ALPA';
                                }
                        ?>
                                <div class="attendance-card">
                                    <div class="row no-gutters w-100 align-items-center">
                                        <div class="col-4">
                                            <span style="font-weight: 800; color: #1e293b; font-size: 10.5px;">
                                                <?= date('d M Y', strtotime($a['tanggal'])) ?>
                                            </span>
                                        </div>
                                        <div class="col-4 text-center">
                                            <div style="font-weight: 700; color: #475569; font-size: 10px;">
                                                <span class="text-success font-weight-bold"><?= $jam_masuk ?></span> /
                                                <span class="text-danger font-weight-bold"><?= $jam_out ?></span>
                                            </div>
                                        </div>
                                        <div class="col-4 d-flex justify-content-end">
                                            <span style="background: <?= $bg ?>; color: <?= $color ?>; border: 1px solid <?= $border ?>; font-size: 9px; font-weight: 800; padding: 4px 7px; border-radius: 8px; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fi <?= $icon ?>"></i> <?= $label ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted font-weight-700" style="background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
                                <i class="fi fi-br-calendar-cross ic-yellow d-block mb-1" style="font-size: 22px;"></i>
                                Belum ada data presensi
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MOBILE BOTTOM NAV -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-home ic-blue"></i>
            <span>Beranda</span>
        </a>
        <a href="absensi_siswa.php" class="nav-item-mobile <?= ($current_page == 'absensi_siswa.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user-check ic-green"></i>
            <span>Siswa</span>
        </a>
        <a href="agenda_piket.php" class="nav-item-mobile <?= ($current_page == 'agenda_piket.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-clipboard-list ic-yellow"></i>
            <span>Agenda</span>
        </a>
        <a href="pelanggaran.php" class="nav-item-mobile <?= ($current_page == 'pelanggaran.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-shield-exclamation ic-red"></i>
            <span>Pelanggaran</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user ic-purple"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>