<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// 1. PROTEKSI LOGIN PETUGAS
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// 2. LOGIKA PERIODE 1 BULAN PENUH DINAMIS
$bulan_pilihan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
$tahun_pilihan = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

// Penentuan Tanggal Awal & Tanggal Akhir Bulan (1 Bulan Penuh)
$tgl_awal  = sprintf('%04d-%02d-01', $tahun_pilihan, $bulan_pilihan);
$tgl_akhir = date('Y-m-t', strtotime($tgl_awal));

$bulan_indo = [
    1 => 'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember'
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

$hari_ini_nama = $hari_indo_map[date('l')];
$tgl_sekarang_fmt = $hari_ini_nama . ', ' . date('d M Y');
$nama_periode = $bulan_indo[$bulan_pilihan] . ' ' . $tahun_pilihan;

// =========================================================================
// 3. A. AMBIL DATA PELANGGARAN MANUAL DARI DATABASE
// =========================================================================
$list_pelanggaran = [];

$sql_manual = "SELECT 
            p.id,
            p.nis,
            p.tanggal,
            p.jenis_pelanggaran,
            p.tindakan,
            p.poin,
            s.nama as nama_asli_siswa, 
            k.nama_kelas, 
            adm.nama_lengkap as nama_petugas,
            'manual' as tipe_data
        FROM pelanggaran_siswa p
        INNER JOIN siswa s ON p.nis = s.nis
        INNER JOIN admin adm ON p.id_petugas = adm.id_user
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        WHERE p.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ORDER BY p.tanggal DESC, p.id DESC";

$res_manual = mysqli_query($conn, $sql_manual);
if ($res_manual) {
    while ($row = mysqli_fetch_assoc($res_manual)) {
        $list_pelanggaran[] = $row;
    }
}

// =========================================================================
// 3. B. AUTO-DETECT SISWA ALPA > 2 HARI DALAM 1 BULAN TERSEBUT
// =========================================================================
$sql_auto_alpa = "SELECT 
                    s.nis, 
                    s.nama as nama_asli_siswa, 
                    k.nama_kelas,
                    COUNT(a.id) as total_alpa,
                    MAX(a.tanggal) as tgl_terakhir
                  FROM siswa s
                  LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
                  INNER JOIN absensi_siswa a ON s.nis = a.nis
                  WHERE a.tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'
                    AND (LOWER(a.status) = 'alpa' OR LOWER(a.status) = 'tanpa keterangan')
                    AND (LOWER(s.status) = 'aktif' OR s.status = '1' OR s.status IS NULL)
                  GROUP BY s.nis
                  HAVING total_alpa > 2
                  ORDER BY total_alpa DESC";

$res_auto = mysqli_query($conn, $sql_auto_alpa);
if ($res_auto) {
    while ($ra = mysqli_fetch_assoc($res_auto)) {
        $jumlah_alpa = (int)$ra['total_alpa'];
        $poin_hitung = $jumlah_alpa * 5;

        $list_pelanggaran[] = [
            'id'                => 'AUTO_' . $ra['nis'],
            'nis'               => $ra['nis'],
            'nama_asli_siswa'   => $ra['nama_asli_siswa'],
            'nama_kelas'        => $ra['nama_kelas'] ?? '-',
            'tanggal'           => $ra['tgl_terakhir'],
            'jenis_pelanggaran' => 'Alpa / Tidak Tap Card (' . $jumlah_alpa . ' Hari Dalam 1 Bulan)',
            'tindakan'          => 'Peringatan Otomatis System (Alpa > 2x / Bulan)',
            'poin'              => $poin_hitung,
            'nama_petugas'      => 'SYSTEM AUTO DETECT',
            'tipe_data'         => 'auto'
        ];
    }
}

// Urutkan ulang berdasarkan tanggal terbaru
usort($list_pelanggaran, function ($a, $b) {
    return strtotime($b['tanggal']) - strtotime($a['tanggal']);
});

$current_page = basename($_SERVER['PHP_SELF']);
include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Pelanggaran Siswa | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-blue: #3b82f6;
            --bg-body: #F8FAFD;
        }

        body {
            background: var(--bg-body);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            color: #1E293B;
        }

        .main-content {
            margin-left: 260px;
            padding: 25px;
            min-height: 100vh;
        }

        /* HEADER REKAP PUTIH BERSIH GAYA AGENDA PIKET */
        .header-rekap {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: white;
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
            color: #1B2559;
        }

        .glass-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }

        /* FORM SELECT & CONTROL COMPACT */
        .form-control,
        .custom-select {
            font-size: 12px;
            border-radius: 10px;
            height: 38px;
            border: 1px solid #cbd5e1;
            transition: all 0.25s ease;
        }

        .form-control:focus,
        .custom-select:focus {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }

        .btn-action-compact {
            font-size: 11px;
            font-weight: 700;
            border-radius: 10px;
            padding: 7px 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            letter-spacing: 0.3px;
            transition: all 0.2s ease-in-out;
            height: 38px;
        }

        .btn-action-compact:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        }

        .btn-filter-compact {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: white;
            border-radius: 10px;
            font-weight: 800;
            height: 38px;
            border: none;
            font-size: 11px;
            transition: all 0.25s ease;
            letter-spacing: 0.3px;
            box-shadow: 0 3px 8px rgba(239, 68, 68, 0.25);
        }

        .btn-filter-compact:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(239, 68, 68, 0.35);
            color: white;
        }

        .table thead th {
            background: #F8FAFC;
            color: #475569;
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 800;
            padding: 14px 15px;
            border: none;
            border-bottom: 1px solid #e2e8f0;
        }

        .table tbody td {
            vertical-align: middle;
            padding: 14px 15px;
            border-top: 1px solid #f1f5f9;
        }

        .badge-poin {
            padding: 5px 10px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 10.5px;
            background: #fef2f2;
            color: #ef4444;
            border: 1px solid #fecaca;
        }

        .chip-petugas {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            color: #475569;
            font-weight: 700;
        }

        .chip-system {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
        }

        .ic-blue {
            color: #3b82f6;
        }

        .ic-orange {
            color: #f59e0b;
        }

        .ic-green {
            color: #10b981;
        }

        .ic-red {
            color: #ef4444;
        }

        .ic-purple {
            color: #8b5cf6;
        }

        /* 📱 BOTTOM NAV MOBILE (KONSISTEN DENGAN TEKS & IKON WARNA-WARNI) */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 65px;
            background: white;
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
            transition: all 0.2s ease;
        }

        .nav-item-mobile i {
            font-size: 18px;
            margin-bottom: 2px;
            transition: all 0.2s ease;
        }

        .nav-item-mobile.active {
            font-weight: 800;
            color: #1B2559;
        }

        .nav-item-mobile.active i {
            transform: translateY(-2px) scale(1.1);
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

            .action-btn-container {
                justify-content: center !important;
                margin-top: 10px;
                width: 100%;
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
    </style>
</head>

<body>

    <div class="main-content">
        <!-- HEADER UTAMA (SISI KANAN PRESISI SEPERTI AGENDA PIKET) -->
        <div class="header-rekap">
            <div class="d-flex align-items-center">
                <div class="mr-2 mr-md-3 p-2 bg-light shadow-sm" style="width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 12px !important;">
                    <i class="fi fi-br-shield-exclamation ic-red" style="font-size: 18px;"></i>
                </div>
                <div>
                    <h2>Log <span class="ic-red">Pelanggaran Siswa</span></h2>
                    <div class="small text-muted font-weight-bold mt-1" style="font-size: 11px;">
                        <span>
                            <i class="fi fi-br-calendar-clock ic-orange mr-1"></i>Periode Bulan:
                            <b><?= $nama_periode ?></b>
                        </span>
                    </div>
                </div>
            </div>

            <!-- TANGGAL SISI KANAN PRESISI DENGAN AGENDA PIKET -->
            <div class="text-right">
                <div class="font-weight-bold ic-orange d-inline-block d-md-block mr-1 mr-md-0" style="font-size: 13px;">
                    <i class="fi fi-br-calendar-star mr-1"></i><?= explode(',', $tgl_sekarang_fmt)[0] ?>,
                </div>
                <div class="small text-muted font-weight-bold d-inline-block d-md-block" style="font-size: 12px;">
                    <?= trim(explode(',', $tgl_sekarang_fmt)[1]) ?>
                </div>
            </div>
        </div>

        <!-- FILTER BULANAN DAN TOMBOL AKSI (VERSI MOBILE DIBUAT CENTER) -->
        <div class="glass-card">
            <form method="GET">
                <div class="row align-items-end">
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 text-muted" style="font-size: 11px;">
                            <i class="fi fi-br-calendar ic-blue mr-1"></i> PILIH BULAN
                        </label>
                        <select name="bulan" class="custom-select">
                            <?php foreach ($bulan_indo as $num => $nama_b): ?>
                                <option value="<?= $num ?>" <?= ($num == $bulan_pilihan) ? 'selected' : '' ?>><?= $nama_b ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 text-muted" style="font-size: 11px;">
                            <i class="fi fi-br-time-fast ic-orange mr-1"></i> TAHUN
                        </label>
                        <select name="tahun" class="custom-select">
                            <?php
                            $thn_sekarang = (int)date('Y');
                            for ($t = $thn_sekarang; $t >= $thn_sekarang - 3; $t--): ?>
                                <option value="<?= $t ?>" <?= ($t == $tahun_pilihan) ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 mb-3 mb-md-0">
                        <button type="submit" class="btn btn-filter-compact w-100">
                            <i class="fi fi-br-search mr-1"></i> FILTER
                        </button>
                    </div>
                    <!-- TOMBOL TAMBAH DATA & CETAK LAPORAN (CENTER DI MOBILE) -->
                    <div class="col-12 col-md-5 d-flex action-btn-container justify-content-md-end" style="gap: 8px;">
                        <a href="tambah_pelanggaran.php" class="btn btn-danger btn-action-compact shadow-sm">
                            <i class="fi fi-br-add"></i> TAMBAH DATA
                        </a>
                        <a href="cetak_laporan_pelanggaran.php?tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>"
                            target="_blank"
                            class="btn btn-info btn-action-compact shadow-sm">
                            <i class="fi fi-br-print"></i> CETAK LAPORAN
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- TABEL REKAP PELANGGARAN -->
        <div class="glass-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table m-0">
                    <thead>
                        <tr>
                            <th class="pl-4"><i class="fi fi-br-users-alt ic-purple mr-2"></i> SISWA & KELAS</th>
                            <th class="text-center"><i class="fi fi-br-calendar-day ic-orange mr-2"></i> TANGGAL</th>
                            <th><i class="fi fi-br-exclamation ic-red mr-2"></i> PELANGGARAN</th>
                            <th class="text-center"><i class="fi fi-br-hundred-points ic-red mr-2"></i> POIN</th>
                            <th><i class="fi fi-br-user-check ic-blue mr-2"></i> PETUGAS</th>
                            <th class="text-center pr-4"><i class="fi fi-br-settings ic-blue mr-2"></i> AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($list_pelanggaran)): ?>
                            <?php foreach ($list_pelanggaran as $row): ?>
                                <tr>
                                    <td class="pl-4">
                                        <div class="d-flex align-items-center">
                                            <div class="mr-3" style="width: 36px; height: 36px; background: #f1f5f9; border-radius: 10px; display:flex; align-items:center; justify-content:center;">
                                                <i class="fi fi-br-portrait ic-purple" style="font-size: 15px;"></i>
                                            </div>
                                            <div style="line-height: 1.3;">
                                                <div class="font-weight-bold text-dark" style="font-size: 12.5px;"><?= htmlspecialchars($row['nama_asli_siswa']) ?></div>
                                                <div class="text-muted" style="font-size: 10.5px;">
                                                    Kelas: <b><?= htmlspecialchars($row['nama_kelas'] ?? '-') ?></b> • <span class="badge badge-light border" style="font-size: 9px;"><?= htmlspecialchars($row['nis']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="font-weight-bold" style="font-size: 11px; color: #475569;">
                                            <?= date('d M Y', strtotime($row['tanggal'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-danger" style="font-size: 12px;">
                                            <?= htmlspecialchars($row['jenis_pelanggaran']) ?>
                                            <?php if ($row['tipe_data'] === 'auto'): ?>
                                                <span class="badge badge-warning text-dark ml-1" style="font-size: 8.5px; padding: 2px 5px;">AUTO SYSTEM</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 10px; font-style: italic;">
                                            Tindakan: <?= htmlspecialchars($row['tindakan']) ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-poin">
                                            -<?= (int)$row['poin'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="chip-petugas <?= $row['tipe_data'] === 'auto' ? 'chip-system' : '' ?> shadow-sm">
                                            <i class="fi <?= $row['tipe_data'] === 'auto' ? 'fi-br-bolt' : 'fi-br-check-circle' ?> ic-blue"></i>
                                            <span><?= htmlspecialchars($row['nama_petugas']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center pr-4">
                                        <div class="d-flex justify-content-center" style="gap: 5px;">

                                            <!-- Tombol cetak surat -->
                                            <a href="cetak_sp.php?nis=<?= $row['nis'] ?>"
                                                target="_blank"
                                                class="btn btn-sm btn-light border shadow-sm"
                                                style="border-radius: 8px; color: #10b981; padding: 4px 8px;"
                                                title="Cetak Surat Peringatan">
                                                <i class="fi fi-br-envelope" style="font-size: 12px;"></i>
                                            </a>

                                            <?php if ($row['tipe_data'] === 'manual'): ?>
                                                <!-- Tombol Edit -->
                                                <a href="edit_pelanggaran.php?id=<?= $row['id'] ?>"
                                                    class="btn btn-sm btn-light border shadow-sm"
                                                    style="border-radius: 8px; color: #f59e0b; padding: 4px 8px;"
                                                    title="Edit Data">
                                                    <i class="fi fi-br-edit" style="font-size: 12px;"></i>
                                                </a>

                                                <!-- Tombol Hapus -->
                                                <button type="button"
                                                    onclick="konfirmasiHapus(<?= $row['id'] ?>)"
                                                    class="btn btn-sm btn-light border shadow-sm"
                                                    style="border-radius: 8px; color: #ef4444; padding: 4px 8px;"
                                                    title="Hapus Data">
                                                    <i class="fi fi-br-trash" style="font-size: 12px;"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="badge badge-light border text-muted" style="font-size: 9px; padding: 5px 7px;">Auto System</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- PESAN KOSONG COMPACT & RINGKAS -->
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fi fi-br-box-open ic-orange d-block mb-1" style="font-size: 22px; opacity: 0.7;"></i>
                                    <span class="text-muted font-weight-bold" style="font-size: 11px;">
                                        Tidak ada data pelanggaran ditemukan di periode bulan ini.
                                    </span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 📱 MOBILE BOTTOM NAV (MENU LENGKAP & IKON WARNA-WARNI KONSISTEN) -->
    <div class="bottom-nav">
        <!-- 1. BERANDA -->
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-home ic-blue"></i>
            <span>Beranda</span>
        </a>
        <!-- 2. ABSEN SISWA -->
        <a href="absensi_siswa.php" class="nav-item-mobile <?= ($current_page == 'absensi_siswa.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user-check ic-green"></i>
            <span>Siswa</span>
        </a>
        <!-- 3. AGENDA GURU -->
        <a href="agenda_piket.php" class="nav-item-mobile <?= ($current_page == 'agenda_piket.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-clipboard-list ic-orange"></i>
            <span>Agenda</span>
        </a>
        <!-- 4. PELANGGARAN -->
        <a href="pelanggaran.php" class="nav-item-mobile <?= ($current_page == 'pelanggaran.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-shield-exclamation ic-red"></i>
            <span>Pelanggaran</span>
        </a>
        <!-- 5. PROFIL -->
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user ic-purple"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        function konfirmasiHapus(idPelanggaran) {
            Swal.fire({
                title: 'Yakin mau hapus?',
                text: "Data ini akan hilang permanen dari database!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'hapus_pelanggaran.php?id=' + idPelanggaran;
                }
            });
        }
    </script>
</body>

</html>