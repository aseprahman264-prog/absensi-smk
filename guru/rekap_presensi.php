<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// 1. Proteksi Halaman Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// --- LOGIKA OTOMATIS WALI KELAS ---
$q_guru = mysqli_query($conn, "SELECT nama FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$data_guru = mysqli_fetch_assoc($q_guru);
$nama_guru = $data_guru['nama'] ?? 'Guru';

// Cek apakah guru ini adalah Wali Kelas
$q_cek_wali = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas WHERE wali_kelas = '$nama_guru'");
$is_wali = mysqli_num_rows($q_cek_wali) > 0;
$d_wali = ($is_wali) ? mysqli_fetch_assoc($q_cek_wali) : null;
$id_kelas_wali = $d_wali['id_kelas'] ?? '';

// 2. Ambil data Kelas untuk Filter dropdown
$query_kelas_list = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");

// 3. Filter Bulan, Tahun & Kelas
$selected_month = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$selected_year = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// PRIORITAS FILTER: Manual Klik > Otomatis Wali Kelas > Kosong
if (isset($_GET['id_kelas']) && $_GET['id_kelas'] !== '') {
    $filter_id_kelas = $_GET['id_kelas'];
} elseif ($is_wali) {
    $filter_id_kelas = $id_kelas_wali;
} else {
    $filter_id_kelas = '';
}

// 4. Query Rekapitulasi Presensi Siswa (JOIN presensi / absensi_siswa)
$sql = "SELECT s.id, s.nama, s.nis, s.foto, k.nama_kelas,
        SUM(CASE WHEN gabung.status IN ('H', 'Hadir', 'Masuk Tepat Waktu', 'Masuk Terlambat') THEN 1 ELSE 0 END) as hadir,
        SUM(CASE WHEN gabung.status IN ('S', 'Sakit') THEN 1 ELSE 0 END) as sakit,
        SUM(CASE WHEN gabung.status IN ('I', 'Izin') THEN 1 ELSE 0 END) as izin,
        SUM(CASE WHEN gabung.status IN ('A', 'Alpa') THEN 1 ELSE 0 END) as alpa
        FROM siswa s
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        LEFT JOIN (
            SELECT id_siswa, nis, tanggal, status FROM presensi
            UNION ALL
            SELECT NULL as id_siswa, nis, tanggal, status FROM absensi_siswa
        ) gabung ON (s.id = gabung.id_siswa OR (s.nis IS NOT NULL AND s.nis != '' AND s.nis = gabung.nis)) 
            AND MONTH(gabung.tanggal) = '$selected_month' 
            AND YEAR(gabung.tanggal) = '$selected_year'
        WHERE (LOWER(s.status) = 'aktif' OR s.status IS NULL OR s.status = '')";

if ($filter_id_kelas) {
    $sql .= " AND s.id_kelas = '$filter_id_kelas'";
}

$sql .= " GROUP BY s.id ORDER BY k.nama_kelas ASC, s.nama ASC";
$query_rekap = mysqli_query($conn, $sql);

// Simpan hasil query & hitung akumulasi global
$rekap_list = [];
$total_h = 0;
$total_s = 0;
$total_i = 0;
$total_a = 0;

if ($query_rekap) {
    while ($row = mysqli_fetch_assoc($query_rekap)) {
        $rekap_list[] = $row;
        $total_h += (int)$row['hadir'];
        $total_s += (int)$row['sakit'];
        $total_i += (int)$row['izin'];
        $total_a += (int)$row['alpa'];
    }
}

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Presensi | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
            -webkit-font-smoothing: antialiased;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 28px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* 📊 CARD STATISTIK SUMMARY MEWAH */
        .stat-card-luxury {
            border: none;
            border-radius: 16px;
            padding: 14px 16px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .stat-card-luxury:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-card-luxury .wm-icon {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 70px;
            opacity: 0.15;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .stat-card-luxury .icon-box-circle {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: white;
        }

        .bg-grad-hadir {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .bg-grad-sakit {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .bg-grad-izin {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .bg-grad-alpa {
            background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%);
        }

        /* 💻 GLASS CARD DESKTOP */
        .glass-card {
            background: white;
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            position: relative;
        }

        .stat-badge-sm {
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 11px;
            display: inline-block;
            min-width: 28px;
            text-align: center;
        }

        .bg-h-soft {
            background: #DCFCE7;
            color: #15803D;
        }

        .bg-s-soft {
            background: #EFF6FF;
            color: #1D4ED8;
        }

        .bg-i-soft {
            background: #FEF3C7;
            color: #B45309;
        }

        .bg-a-soft {
            background: #FEE2E2;
            color: #B91C1C;
        }

        .avatar-siswa-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            object-fit: cover;
            border: 1.5px solid #E2E8F0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            flex-shrink: 0;
            margin-right: 12px;
            background-color: #F1F5F9;
        }

        .table thead th {
            border: none;
            color: #64748B;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 14px;
            background: #F8FAFC;
            font-weight: 700;
        }

        .table tbody td {
            vertical-align: middle;
            border-top: 1px solid #F1F5F9;
            padding: 14px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .action-export-btn {
            border-radius: 10px;
            height: 42px;
            font-size: 11.5px;
            font-weight: 700;
            transition: all 0.2s ease;
        }

        .action-export-btn:hover {
            transform: translateY(-2px);
        }

        /* 📱 MOBILE VIEW STYLING */
        .mobile-header-ppob {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 18px;
            padding: 16px 14px;
            color: white;
            margin-bottom: 14px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
            position: relative;
            overflow: hidden;
        }

        .mobile-header-ppob .wm-bg {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 85px;
            opacity: 0.15;
            color: #fff;
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .rekap-card-mobile {
            background: white;
            border-radius: 16px;
            padding: 14px;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            transition: all 0.2s ease;
        }

        .rekap-card-mobile:active {
            transform: scale(0.98);
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 14px !important;
            }

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            /* BOTTOM NAV MOBILE WARNA WARNI */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 62px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 18px 18px 0 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #94A3B8;
                font-size: 9.5px;
                font-weight: 600;
                text-decoration: none !important;
                transition: all 0.2s ease;
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
                transition: transform 0.2s ease;
            }

            /* WARNA WARNI IKON NAV MOBILE */
            .nav-item-mobile[data-nav="beranda"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #8B5CF6;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #F59E0B;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #0F172A !important;
                font-weight: 700;
            }

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .mobile-only-view {
                display: none !important;
            }

            .desktop-only-view {
                display: block !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- 📱 HEADER BANNER MOBILE -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-chart-pie wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-stats mr-1"></i> SUMMARY REPORT
                </span>
                <small style="font-size: 9.5px; opacity: 0.85;"><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Rekapitulasi Presensi</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Laporan akumulasi kehadiran siswa bulanan.</p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                <i class="fi fi-rr-document-signed text-primary mr-2"></i>Rekapitulasi Presensi Siswa
            </h2>
            <p class="text-muted font-weight-semibold small mb-0">
                <?= ($is_wali && $filter_id_kelas == $id_kelas_wali) ? "Menampilkan Kelas Perwalian Anda" : "Laporan kehadiran siswa periode bulanan sistem." ?>
            </p>
        </div>

        <!-- 📊 CARDS STATISTIK SUMMARY MEWAH BERGRADASI -->
        <div class="row mb-1">
            <!-- Total Hadir -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-hadir">
                    <i class="fi fi-sr-check-circle wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TOTAL HADIR</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_h ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-user-check"></i>
                    </div>
                </div>
            </div>

            <!-- Total Sakit -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-sakit">
                    <i class="fi fi-rr-hospital wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TOTAL SAKIT</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_s ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-headside-cough"></i>
                    </div>
                </div>
            </div>

            <!-- Total Izin -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-izin">
                    <i class="fi fi-rr-document wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TOTAL IZIN</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_i ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-envelope-open"></i>
                    </div>
                </div>
            </div>

            <!-- Total Alpa -->
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-alpa">
                    <i class="fi fi-sr-cross-circle wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TOTAL ALPA</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_a ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-user-xmark"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔍 BARIS FILTER BULAN, TAHUN, KELAS & TOMBOL CETAK -->
        <div class="glass-card mb-3">
            <form method="GET" class="row align-items-center">
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <select name="bulan" class="form-control font-weight-bold" style="background:#F8FAFC; border-radius:10px; border:1px solid #E2E8F0; height:42px; font-size:12px; color:#0F172A;" onchange="this.form.submit()">
                        <?php
                        $bulan_nama = [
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
                        foreach ($bulan_nama as $val => $nama) {
                            $sel = ($selected_month == $val) ? 'selected' : '';
                            echo "<option value='$val' $sel>$nama</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-6 col-md-2 mb-2 mb-md-0">
                    <select name="tahun" class="form-control font-weight-bold" style="background:#F8FAFC; border-radius:10px; border:1px solid #E2E8F0; height:42px; font-size:12px; color:#0F172A;" onchange="this.form.submit()">
                        <?php
                        $year_now = (int)date('Y');
                        for ($y = $year_now; $y >= $year_now - 3; $y--) {
                            $sel_y = ($selected_year == $y) ? 'selected' : '';
                            echo "<option value='$y' $sel_y>$y</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-12 col-md-3 mb-2 mb-md-0">
                    <select name="id_kelas" class="form-control font-weight-bold" style="background:#F8FAFC; border-radius:10px; border:1px solid #E2E8F0; height:42px; font-size:12px; color:#0F172A;" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        <?php
                        mysqli_data_seek($query_kelas_list, 0);
                        while ($k = mysqli_fetch_assoc($query_kelas_list)):
                        ?>
                            <option value="<?= $k['id_kelas'] ?>" <?= ($filter_id_kelas == $k['id_kelas']) ? 'selected' : '' ?>>
                                Kelas <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-12 col-md-4 d-flex align-items-center" style="gap: 10px;">
                    <a href="cetak_rekap.php?bulan=<?= $selected_month ?>&tahun=<?= $selected_year ?>&id_kelas=<?= $filter_id_kelas ?>" target="_blank" class="btn btn-danger flex-fill action-export-btn d-flex align-items-center justify-content-center" style="background:#EF4444; border:none; box-shadow:0 4px 12px rgba(239, 68, 68, 0.2);">
                        <i class="fi fi-rr-file-pdf mr-1"></i> Cetak PDF
                    </a>
                    <a href="export_excel.php?bulan=<?= $selected_month ?>&tahun=<?= $selected_year ?>&id_kelas=<?= $filter_id_kelas ?>" class="btn btn-success flex-fill action-export-btn d-flex align-items-center justify-content-center" style="background:#10B981; border:none; box-shadow:0 4px 12px rgba(16, 185, 129, 0.2);">
                        <i class="fi fi-rr-file-excel mr-1"></i> Export Excel
                    </a>
                </div>
            </form>
        </div>

        <!-- 💻 TAMPILAN TABEL DESKTOP -->
        <div class="glass-card desktop-only-view">
            <i class="fi fi-rr-file-edit position-absolute" style="right:15px; top:15px; font-size:100px; color:rgba(0,0,0,0.02); pointer-events:none;"></i>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50" class="text-center">NO</th>
                            <th>FOTO & NAMA SISWA</th>
                            <th class="text-center">H</th>
                            <th class="text-center">S</th>
                            <th class="text-center">I</th>
                            <th class="text-center">A</th>
                            <th class="text-center">PERSENTASE</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if (!empty($rekap_list)):
                            foreach ($rekap_list as $r):
                                $total_hari = $r['hadir'] + $r['sakit'] + $r['izin'] + $r['alpa'];
                                $persen = ($total_hari > 0) ? round(($r['hadir'] / $total_hari) * 100) : 0;

                                $foto_siswa = !empty($r['foto']) ? $r['foto'] : '';
                                $foto_url = (!empty($foto_siswa) && file_exists('../uploads/siswa/' . $foto_siswa))
                                    ? '../uploads/siswa/' . $foto_siswa
                                    : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
                        ?>
                                <tr>
                                    <td class="text-muted text-center font-weight-bold"><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $foto_url ?>" alt="Foto" class="avatar-siswa-box">
                                            <div>
                                                <div class="font-weight-bold text-dark" style="font-size: 13px; line-height: 1.2;"><?= htmlspecialchars($r['nama']) ?></div>
                                                <small class="text-muted font-weight-semibold">
                                                    Kelas <?= htmlspecialchars($r['nama_kelas'] ?? 'N/A') ?> • NIS: <?= htmlspecialchars($r['nis']) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center"><span class="stat-badge-sm bg-h-soft"><?= $r['hadir'] ?></span></td>
                                    <td class="text-center"><span class="stat-badge-sm bg-s-soft"><?= $r['sakit'] ?></span></td>
                                    <td class="text-center"><span class="stat-badge-sm bg-i-soft"><?= $r['izin'] ?></span></td>
                                    <td class="text-center"><span class="stat-badge-sm bg-a-soft"><?= $r['alpa'] ?></span></td>
                                    <td class="text-center" style="width: 130px;">
                                        <div class="font-weight-bold mb-1 <?= ($persen < 75) ? 'text-danger' : 'text-success' ?>" style="font-size: 12px;">
                                            <?= $persen ?>%
                                        </div>
                                        <div class="progress" style="height: 6px; border-radius: 8px; background: #E2E8F0;">
                                            <div class="progress-bar <?= ($persen < 75) ? 'bg-danger' : 'bg-success' ?>" style="width: <?= $persen ?>%; border-radius: 8px;"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach;
                        else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="fi fi-rr-document text-muted" style="font-size: 36px; opacity: 0.3;"></i>
                                    <p class="text-muted font-weight-bold mt-2 mb-0">Tidak ada data rekap presensi untuk periode ini.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 📱 TAMPILAN CARD LIST MOBILE -->
        <div class="mobile-only-view">
            <?php
            if (!empty($rekap_list)):
                foreach ($rekap_list as $r):
                    $total_hari = $r['hadir'] + $r['sakit'] + $r['izin'] + $r['alpa'];
                    $persen = ($total_hari > 0) ? round(($r['hadir'] / $total_hari) * 100) : 0;

                    $foto_siswa = !empty($r['foto']) ? $r['foto'] : '';
                    $foto_url = (!empty($foto_siswa) && file_exists('../uploads/siswa/' . $foto_siswa))
                        ? '../uploads/siswa/' . $foto_siswa
                        : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
            ?>
                    <div class="rekap-card-mobile">
                        <div class="d-flex align-items-center mb-2">
                            <img src="<?= $foto_url ?>" alt="Foto" class="avatar-siswa-box">
                            <div class="overflow-hidden" style="flex: 1;">
                                <div class="font-weight-bold text-dark text-truncate" style="font-size: 12.5px; line-height: 1.2;">
                                    <?= htmlspecialchars($r['nama']) ?>
                                </div>
                                <small class="text-muted font-weight-semibold d-block mt-1" style="font-size: 10px;">
                                    Kelas <?= htmlspecialchars($r['nama_kelas'] ?? 'N/A') ?> • NIS: <?= htmlspecialchars($r['nis']) ?>
                                </small>
                            </div>
                            <div class="text-right flex-shrink-0 ml-2">
                                <span class="font-weight-bold <?= ($persen < 75) ? 'text-danger' : 'text-success' ?>" style="font-size: 13px;">
                                    <?= $persen ?>%
                                </span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-around p-2 rounded-lg" style="background: #F8FAFC; border: 1px dashed #E2E8F0;">
                            <div class="text-center">
                                <small class="d-block text-muted font-weight-semibold" style="font-size: 8.5px;">HADIR</small>
                                <span class="font-weight-bold text-success" style="font-size: 12px;"><?= $r['hadir'] ?></span>
                            </div>
                            <div class="text-center">
                                <small class="d-block text-muted font-weight-semibold" style="font-size: 8.5px;">SAKIT</small>
                                <span class="font-weight-bold text-primary" style="font-size: 12px;"><?= $r['sakit'] ?></span>
                            </div>
                            <div class="text-center">
                                <small class="d-block text-muted font-weight-semibold" style="font-size: 8.5px;">IZIN</small>
                                <span class="font-weight-bold text-warning" style="font-size: 12px;"><?= $r['izin'] ?></span>
                            </div>
                            <div class="text-center">
                                <small class="d-block text-muted font-weight-semibold" style="font-size: 8.5px;">ALPA</small>
                                <span class="font-weight-bold text-danger" style="font-size: 12px;"><?= $r['alpa'] ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach;
            else: ?>
                <div class="card border-0 shadow-sm text-center py-5 px-3" style="border-radius: 18px; background: white;">
                    <i class="fi fi-rr-document text-muted mb-2" style="font-size: 36px; opacity: 0.3;"></i>
                    <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">Data Tidak Ditemukan</h6>
                    <p class="text-muted small mb-0" style="font-size: 10.5px;">Tidak ada rekapitulasi presensi pada filter bulan ini.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- F. BOTTOM NAV MOBILE WARNA WARNI (BERANDA, PRESENSI, JADWAL, REKAP, PROFIL) -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="presensi.php" class="nav-item-mobile <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <i class="fi fi-rr-comment-alt"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>