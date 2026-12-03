<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../includes/config.php';

/** @var mysqli $conn */

// ==========================================
// VERIFIKASI AKSES PETUGAS
// ==========================================
$session_role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $session_role !== 'petugas') {
    header("Location: ../login.php?error=session_loss");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
date_default_timezone_set('Asia/Jakarta');

// KONFIGURASI BATAS WAKTU ABSENSI
$jam_masuk_standar = "07:30:00";
$jam_batas_alpa    = "08:00:00"; // Lewat jam ini -> Auto Lock ALPA jika belum tap

// Parameter Filter
$id_kelas_selected = isset($_GET['id_kelas']) ? (int)$_GET['id_kelas'] : 0;
$tanggal_selected  = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$pesan_sukses       = '';
$pesan_error        = '';

// Waktu Sekarang & Deteksi Hari Absensi
$jam_sekarang          = date('H:i:s');
$is_hari_ini           = ($tanggal_selected === date('Y-m-d'));
$is_terkunci_otomatis  = ($is_hari_ini && $jam_sekarang > $jam_batas_alpa);

function getHariIndo($date)
{
    $datetime = new DateTime($date);
    $dayList = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    return $dayList[$datetime->format('l')];
}
$hari_indo = getHariIndo($tanggal_selected);

// ==========================================
// PROSES SIMPAN / UPDATE ABSENSI SISWA
// ==========================================
if (isset($_POST['simpan_absensi'])) {
    $tgl_input    = $_POST['tanggal_input'];
    $kelas_input  = (int)$_POST['id_kelas_input'];
    $status_siswa = isset($_POST['status_siswa']) ? $_POST['status_siswa'] : [];

    if ($kelas_input > 0 && !empty($status_siswa)) {
        $berhasil = 0;
        foreach ($status_siswa as $nis => $status) {
            $nis    = mysqli_real_escape_string($conn, $nis);
            $status = mysqli_real_escape_string($conn, $status);

            // Cek data di database
            $q_cek = mysqli_query($conn, "SELECT id_absensi, jam_masuk, jam_pulang FROM absensi_siswa WHERE nis = '$nis' AND tanggal = '$tgl_input' LIMIT 1");

            if ($q_cek && mysqli_num_rows($q_cek) > 0) {
                mysqli_query($conn, "UPDATE absensi_siswa SET status = '$status' WHERE nis = '$nis' AND tanggal = '$tgl_input'");
            } else {
                $jam_m_val = ($status === 'Hadir') ? "'" . date('H:i:s') . "'" : "NULL";
                mysqli_query($conn, "INSERT INTO absensi_siswa (nis, tanggal, jam_masuk, status) VALUES ('$nis', '$tgl_input', $jam_m_val, '$status')");
            }
            $berhasil++;
        }
        $pesan_sukses = "Data absensi presisi berhasil diperbarui untuk total <strong>$berhasil siswa</strong>!";
    } else {
        $pesan_error = "Pilih kelas dan isi data absensi dengan benar!";
    }
}

// ==========================================
// AMBIL DATA SEMUA SISWA AKTIF DI KELAS
// ==========================================
$q_kelas_all = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");

$nama_kelas_terpilih = "";
$data_siswa_kelas = [];

if ($id_kelas_selected > 0) {
    // Ambil Nama Kelas
    $q_nk = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_selected' LIMIT 1");
    if ($q_nk && mysqli_num_rows($q_nk) > 0) {
        $dnk = mysqli_fetch_assoc($q_nk);
        $nama_kelas_terpilih = $dnk['nama_kelas'];
    }

    // QUERY TARIK HANYA SISWA AKTIF
    $q_siswa = mysqli_query($conn, "SELECT 
        s.id, 
        s.nis, 
        s.nama AS nama_siswa, 
        s.jenis_kelamin, 
        s.status AS status_siswa_db,
        a.status AS status_db, 
        a.jam_masuk, 
        a.jam_pulang 
        FROM siswa s 
        LEFT JOIN absensi_siswa a ON (TRIM(s.nis) = TRIM(a.nis) AND a.tanggal = '$tanggal_selected') 
        WHERE (s.id_kelas = '$id_kelas_selected' OR TRIM(s.id_kelas) = '$id_kelas_selected')
        AND LOWER(TRIM(s.status)) = 'aktif'
        ORDER BY s.nama ASC");

    if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
        while ($ds = mysqli_fetch_assoc($q_siswa)) {
            $jm    = $ds['jam_masuk'];
            $jp    = $ds['jam_pulang'];
            $st_db = strtolower(trim($ds['status_db'] ?? ''));

            $is_locked_item = false;

            // EVALUASI LOGIKA ABSENSI
            if ($st_db === 'izin') {
                $status_final = 'Izin';
            } elseif ($st_db === 'sakit') {
                $status_final = 'Sakit';
            } else {
                if (!empty($jm) && !empty($jp)) {
                    $status_final = 'Hadir';
                } elseif (!empty($jm)) {
                    $status_final = 'Hadir';
                } else {
                    $status_final = 'Alpa';

                    // KUNCI JIKA LEWAT JAM 08:00 DAN BELUM TAP
                    if ($is_terkunci_otomatis && empty($jm)) {
                        $is_locked_item = true;
                    }
                }
            }

            $ds['status_evaluasi'] = $status_final;
            $ds['is_locked']       = $is_locked_item;
            $data_siswa_kelas[]    = $ds;
        }
    }
}

// Hitung Statistik Kelas
$cnt_total = count($data_siswa_kelas);
$cnt_hadir = 0;
$cnt_sakit = 0;
$cnt_izin  = 0;
$cnt_alpa  = 0;

foreach ($data_siswa_kelas as $ds) {
    $st = $ds['status_evaluasi'];
    if ($st === 'Hadir') $cnt_hadir++;
    elseif ($st === 'Sakit') $cnt_sakit++;
    elseif ($st === 'Izin') $cnt_izin++;
    else $cnt_alpa++;
}

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Siswa Per Kelas | Smart Attendance</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-blue: #3b82f6;
            --bg-body: #f8fafc;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            background: var(--bg-body);
            color: #334155;
            font-size: 13px;
        }

        .main-content {
            margin-left: 260px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
            min-height: 100vh;
        }

        /* HEADER & GLASS CARDS */
        .header-piket {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: white;
            padding: 18px 22px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }

        .header-piket h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .glass-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        }

        /* PALET GRADASI STATISTIK */
        .badge-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .badge-grad-orange {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        }

        .badge-grad-cyan {
            background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
        }

        .badge-grad-red {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        }

        .stat-card-lux {
            border-radius: 16px;
            padding: 16px 18px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-card-lux h3 {
            font-size: 22px;
            font-weight: 800;
            margin: 2px 0 0 0;
            line-height: 1;
        }

        .stat-card-lux small {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            opacity: 0.9;
        }

        .stat-card-lux .icon-btn-lux {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
        }

        .stat-card-lux .wm-card-lux {
            position: absolute;
            right: -8px;
            bottom: -8px;
            font-size: 65px;
            color: rgba(255, 255, 255, 0.16);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        /* BADGES STATUS */
        .badge-pro {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 10.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .bg-hadir {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .bg-izin {
            background: #fff3e0;
            color: #ef6c00;
            border: 1px solid #ffe0b2;
        }

        .bg-sakit {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .bg-alpa {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .chip-petugas {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 10px;
            color: #64748b;
        }

        .btn-status-group .btn {
            font-size: 11px;
            font-weight: 700;
            border-radius: 8px !important;
            padding: 5px 10px;
        }

        .ic-purple {
            color: #8b5cf6;
        }

        .ic-blue {
            color: #3b82f6;
        }

        .ic-pink {
            color: #ec4899;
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

        /* 📱 BOTTOM NAV MOBILE (KONSISTEN DENGAN HALAMAN PELANGGARAN & DASHBOARD) */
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
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .header-piket {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
                padding: 14px 16px !important;
            }

            .header-piket .text-right {
                border-left: none !important;
                padding-left: 0 !important;
                text-align: right !important;
            }

            .desktop-table {
                display: none !important;
            }

            .mobile-cards {
                display: block !important;
            }

            .bottom-nav {
                display: flex !important;
            }
        }

        @media (min-width: 993px) {
            .mobile-cards {
                display: none !important;
            }

            .desktop-table {
                display: block !important;
            }

            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- 👑 1. HEADER UTAMA -->
        <div class="header-piket">
            <div class="d-flex align-items-center">
                <div class="mr-2 mr-md-3 p-2 bg-light rounded-lg text-primary shadow-sm">
                    <i class="fi fi-br-graduation-cap" style="font-size:18px;"></i>
                </div>
                <div>
                    <h2 style="font-size: 15px;">Presensi <span class="ic-blue">Siswa Per Kelas</span></h2>
                    <div class="d-none d-md-flex small text-muted mt-1">
                        <span class="mr-3"><i class="fi fi-br-clock ic-purple mr-1"></i>Batas Masuk: <b><?= substr($jam_masuk_standar, 0, 5) ?> WIB</b></span>
                        <span><i class="fi fi-br-lock ic-red mr-1"></i>Auto Lock: <b><?= substr($jam_batas_alpa, 0, 5) ?> WIB</b></span>
                    </div>
                </div>
            </div>

            <!-- TANGGAL DAN HARI RAPI MENYAMPING -->
            <div class="text-right">
                <div class="font-weight-bold ic-orange d-inline-block d-md-block mr-1 mr-md-0" style="font-size: 13px;">
                    <i class="fi fi-br-calendar-star mr-1"></i><?= $hari_indo ?>,
                </div>
                <div class="small text-muted font-weight-bold d-inline-block d-md-block" style="font-size: 12px;">
                    <?= date('d M Y', strtotime($tanggal_selected)) ?>
                </div>
            </div>
        </div>

        <!-- 🔍 2. FORM FILTER PILIH KELAS & TANGGAL -->
        <div class="glass-card p-3 mb-3">
            <form method="GET" action="absensi_siswa.php" class="row align-items-center">
                <div class="col-md-5 col-12 mb-2 mb-md-0">
                    <label class="font-weight-bold text-muted mb-1 small"><i class="fi fi-br-school ic-blue mr-1"></i> PILIH KELAS</label>
                    <select name="id_kelas" class="form-control font-weight-semibold" style="border-radius: 10px; font-size: 12.5px; height: 40px;" required onchange="this.form.submit()">
                        <option value="">-- Pilih Kelas --</option>
                        <?php if ($q_kelas_all && mysqli_num_rows($q_kelas_all) > 0): ?>
                            <?php while ($k = mysqli_fetch_assoc($q_kelas_all)): ?>
                                <option value="<?= $k['id_kelas'] ?>" <?= ($id_kelas_selected == $k['id_kelas']) ? 'selected' : '' ?>>
                                    Kelas <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-md-5 col-12 mb-2 mb-md-0">
                    <label class="font-weight-bold text-muted mb-1 small"><i class="fi fi-br-calendar-day ic-orange mr-1"></i> TANGGAL ABSENSI</label>
                    <input type="date" name="tanggal" class="form-control font-weight-semibold" style="border-radius: 10px; font-size: 12.5px; height: 40px;" value="<?= $tanggal_selected ?>" onchange="this.form.submit()">
                </div>

                <div class="col-md-2 col-12 mt-md-4">
                    <button type="submit" class="btn btn-primary btn-block font-weight-bold" style="border-radius: 10px; height: 40px; font-size: 12px;">
                        <i class="fi fi-br-filter mr-1"></i> FILTER
                    </button>
                </div>
            </form>
        </div>

        <?php if ($id_kelas_selected > 0): ?>

            <!-- 📊 3. CARD REKAP STATISTIK WARNA-WARNI -->
            <div class="row mb-3">
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="stat-card-lux badge-grad-green">
                        <i class="fi fi-br-check-circle wm-card-lux"></i>
                        <div>
                            <small>HADIR</small>
                            <h3><?= $cnt_hadir ?></h3>
                        </div>
                        <div class="icon-btn-lux">
                            <i class="fi fi-br-badge-check"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="stat-card-lux badge-grad-orange">
                        <i class="fi fi-br-document-signed wm-card-lux"></i>
                        <div>
                            <small>IZIN</small>
                            <h3><?= $cnt_izin ?></h3>
                        </div>
                        <div class="icon-btn-lux">
                            <i class="fi fi-br-info"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="stat-card-lux badge-grad-cyan">
                        <i class="fi fi-br-doctor wm-card-lux"></i>
                        <div>
                            <small>SAKIT</small>
                            <h3><?= $cnt_sakit ?></h3>
                        </div>
                        <div class="icon-btn-lux">
                            <i class="fi fi-br-hospital"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="stat-card-lux badge-grad-red">
                        <i class="fi fi-br-cross-circle wm-card-lux"></i>
                        <div>
                            <small>ALPA</small>
                            <h3><?= $cnt_alpa ?></h3>
                        </div>
                        <div class="icon-btn-lux">
                            <i class="fi fi-br-cross-circle"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 📋 4. DATA SISWA FORM -->
            <form id="formAbsensi" method="POST" action="">
                <input type="hidden" name="id_kelas_input" value="<?= $id_kelas_selected ?>">
                <input type="hidden" name="tanggal_input" value="<?= $tanggal_selected ?>">
                <input type="hidden" name="simpan_absensi" value="1">

                <div class="glass-card p-0 overflow-hidden mb-4">
                    <div class="p-3 bg-white border-bottom d-flex align-items-center justify-content-between">
                        <span class="font-weight-bold text-dark" style="font-size: 13px;">
                            <i class="fi fi-br-users-alt mr-1 ic-blue"></i> Kelas <?= htmlspecialchars($nama_kelas_terpilih) ?> (<?= $cnt_total ?> Siswa)
                        </span>

                        <div class="d-flex" style="gap: 6px;">
                            <button type="button" class="btn btn-xs btn-outline-success font-weight-bold px-2 py-1" onclick="setAllStatus('Hadir')" style="font-size: 10px; border-radius: 6px;">
                                <i class="fi fi-br-check-double mr-1"></i> Semua Hadir
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold px-2 py-1" onclick="setAllStatus('Alpa')" style="font-size: 10px; border-radius: 6px;">
                                <i class="fi fi-br-cross mr-1"></i> Semua Alpa
                            </button>
                        </div>
                    </div>

                    <!-- TAMPILAN DESKTOP (TABEL) -->
                    <div class="desktop-table">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle m-0">
                                <thead style="background: #f1f5f9; font-size: 10px; text-transform: uppercase; color: #475569;">
                                    <tr>
                                        <th class="text-center" width="4%">No</th>
                                        <th width="14%">NIS</th>
                                        <th width="32%">Nama Siswa</th>
                                        <th class="text-center" width="20%">Riwayat Jam</th>
                                        <th class="text-center" width="30%">Status Kehadiran</th>
                                    </tr>
                                </thead>
                                <tbody style="font-size: 12.5px;">
                                    <?php if (!empty($data_siswa_kelas)): ?>
                                        <?php $no = 1;
                                        foreach ($data_siswa_kelas as $s): ?>
                                            <?php
                                            $st_curr   = $s['status_evaluasi'];
                                            $is_locked = $s['is_locked'];
                                            ?>
                                            <tr class="<?= $is_locked ? 'bg-light' : '' ?>">
                                                <td class="text-center font-weight-medium text-muted"><?= $no++ ?></td>
                                                <td class="font-weight-bold text-primary"><?= htmlspecialchars($s['nis']) ?></td>
                                                <td class="font-weight-semibold text-dark">
                                                    <i class="fi fi-br-user text-muted mr-1" style="font-size: 11px;"></i>
                                                    <?= htmlspecialchars($s['nama_siswa']) ?>
                                                </td>

                                                <!-- RIWAYAT JAM IN & OUT -->
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-center" style="gap: 6px;">
                                                        <span class="chip-petugas">
                                                            <i class="fi fi-br-enter ic-green"></i> <b>IN: <?= !empty($s['jam_masuk']) ? date('H:i', strtotime($s['jam_masuk'])) : '-' ?></b>
                                                        </span>
                                                        <?php if (!empty($s['jam_pulang'])): ?>
                                                            <span class="chip-petugas">
                                                                <i class="fi fi-br-exit ic-red"></i> <b>OUT: <?= date('H:i', strtotime($s['jam_pulang'])) ?></b>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>

                                                <!-- STATUS KEHADIRAN -->
                                                <td class="text-center">
                                                    <?php if ($is_locked): ?>
                                                        <span class="badge-pro bg-alpa w-100 justify-content-center">
                                                            <i class="fi fi-br-lock mr-1"></i> AUTO-ALPA (TERKUNCI)
                                                        </span>
                                                        <input type="hidden" name="status_siswa[<?= $s['nis'] ?>]" value="Alpa">
                                                    <?php else: ?>
                                                        <div class="btn-group btn-group-toggle btn-status-group" data-toggle="buttons">
                                                            <label class="btn btn-outline-success <?= ($st_curr === 'Hadir') ? 'active' : '' ?>">
                                                                <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Hadir" <?= ($st_curr === 'Hadir') ? 'checked' : '' ?>> Hadir
                                                            </label>
                                                            <label class="btn btn-outline-warning <?= ($st_curr === 'Izin') ? 'active' : '' ?>">
                                                                <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Izin" <?= ($st_curr === 'Izin') ? 'checked' : '' ?>> Izin
                                                            </label>
                                                            <label class="btn btn-outline-info <?= ($st_curr === 'Sakit') ? 'active' : '' ?>">
                                                                <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Sakit" <?= ($st_curr === 'Sakit') ? 'checked' : '' ?>> Sakit
                                                            </label>
                                                            <label class="btn btn-outline-danger <?= ($st_curr === 'Alpa') ? 'active' : '' ?>">
                                                                <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Alpa" <?= ($st_curr === 'Alpa') ? 'checked' : '' ?>> Alpa
                                                            </label>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted small">
                                                Tidak ada data siswa ditemukan di kelas ini.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAMPILAN MOBILE (CARD VIEW) -->
                    <div class="mobile-cards p-3">
                        <?php if (!empty($data_siswa_kelas)): ?>
                            <?php foreach ($data_siswa_kelas as $s):
                                $st_curr   = $s['status_evaluasi'];
                                $is_locked = $s['is_locked'];

                                if ($st_curr == 'Hadir') {
                                    $badge_cl = 'bg-hadir';
                                    $icon_cl = 'fi-br-badge-check';
                                } elseif ($st_curr == 'Izin') {
                                    $badge_cl = 'bg-izin';
                                    $icon_cl = 'fi-br-info';
                                } elseif ($st_curr == 'Sakit') {
                                    $badge_cl = 'bg-sakit';
                                    $icon_cl = 'fi-br-doctor';
                                } else {
                                    $badge_cl = 'bg-alpa';
                                    $icon_cl = 'fi-br-cross-circle';
                                }
                            ?>
                                <div class="glass-card mb-3 p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="font-weight-bold text-dark mb-0" style="font-size: 13.5px;"><?= htmlspecialchars($s['nama_siswa']) ?></h6>
                                            <small class="text-primary font-weight-bold">NIS: <?= htmlspecialchars($s['nis']) ?></small>
                                        </div>
                                        <span class="badge-pro <?= $badge_cl ?>">
                                            <i class="fi <?= $icon_cl ?> mr-1"></i> <?= strtoupper($st_curr) ?>
                                        </span>
                                    </div>

                                    <!-- RIWAYAT JAM IN & OUT RINGKAS -->
                                    <div class="d-flex align-items-center my-2" style="gap: 6px;">
                                        <div class="chip-petugas"><i class="fi fi-br-enter ic-green"></i> <span>IN: <b><?= !empty($s['jam_masuk']) ? date('H:i', strtotime($s['jam_masuk'])) : '-' ?></b></span></div>
                                        <?php if (!empty($s['jam_pulang'])): ?>
                                            <div class="chip-petugas"><i class="fi fi-br-exit ic-red"></i> <span>OUT: <b><?= date('H:i', strtotime($s['jam_pulang'])) ?></b></span></div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- TOMBOL PILIHAN STATUS KEHADIRAN -->
                                    <div class="mt-3 pt-2 border-top">
                                        <?php if ($is_locked): ?>
                                            <span class="badge-pro bg-alpa w-100 justify-content-center">
                                                <i class="fi fi-br-lock mr-1"></i> AUTO-ALPA (TERKUNCI)
                                            </span>
                                            <input type="hidden" name="status_siswa[<?= $s['nis'] ?>]" value="Alpa">
                                        <?php else: ?>
                                            <div class="btn-group btn-group-toggle btn-status-group w-100" data-toggle="buttons">
                                                <label class="btn btn-outline-success btn-block m-0 <?= ($st_curr === 'Hadir') ? 'active' : '' ?>">
                                                    <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Hadir" <?= ($st_curr === 'Hadir') ? 'checked' : '' ?>> Hadir
                                                </label>
                                                <label class="btn btn-outline-warning btn-block m-0 <?= ($st_curr === 'Izin') ? 'active' : '' ?>">
                                                    <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Izin" <?= ($st_curr === 'Izin') ? 'checked' : '' ?>> Izin
                                                </label>
                                                <label class="btn btn-outline-info btn-block m-0 <?= ($st_curr === 'Sakit') ? 'active' : '' ?>">
                                                    <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Sakit" <?= ($st_curr === 'Sakit') ? 'checked' : '' ?>> Sakit
                                                </label>
                                                <label class="btn btn-outline-danger btn-block m-0 <?= ($st_curr === 'Alpa') ? 'active' : '' ?>">
                                                    <input type="radio" name="status_siswa[<?= $s['nis'] ?>]" value="Alpa" <?= ($st_curr === 'Alpa') ? 'checked' : '' ?>> Alpa
                                                </label>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">Tidak ada data siswa ditemukan di kelas ini.</div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($data_siswa_kelas)): ?>
                        <div class="p-3 bg-white border-top text-right">
                            <button type="button" class="btn btn-success font-weight-bold px-4" data-toggle="modal" data-target="#modalKonfirmasiSimpan" style="border-radius: 10px; font-size: 13px;">
                                <i class="fi fi-br-disk mr-1"></i> SIMPAN PRESENSI
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </form>

        <?php else: ?>
            <div class="glass-card p-5 text-center">
                <i class="fi fi-br-school-lock text-muted mb-3" style="font-size: 55px; opacity: 0.4;"></i>
                <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14px;">Silakan Pilih Kelas Terlebih Dahulu</h6>
                <p class="text-muted small" style="font-size: 12px;">Gunakan menu dropdown di atas untuk menampilkan daftar siswa kelas yang ingin di-absen.</p>
            </div>
        <?php endif; ?>

    </div>

    <!-- 📱 MOBILE BOTTOM NAV (SAMA PERSIS DENGAN HALAMAN PELANGGARAN & DASHBOARD) -->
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

    <!-- 🔒 MODAL KONFIRMASI SIMPAN -->
    <div class="modal fade" id="modalKonfirmasiSimpan" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content style='border-radius: 16px;' p-3 text-center">
                <div class="modal-body pt-3">
                    <div class="badge-grad-green mx-auto mb-3 d-flex align-items-center justify-content-center shadow-lg" style="width: 65px; height: 65px; border-radius: 20px;">
                        <i class="fi fi-br-shield-check text-white" style="font-size: 28px;"></i>
                    </div>

                    <h6 class="font-weight-bold text-dark mb-2" style="font-size: 15px;">Konfirmasi Simpan Absensi</h6>
                    <p class="text-muted small mb-3" style="font-size: 12px;">
                        Apakah Anda yakin ingin menyimpan perubahan data absensi untuk <strong>Kelas <?= htmlspecialchars($nama_kelas_terpilih) ?></strong> pada tanggal <strong><?= date('d M Y', strtotime($tanggal_selected)) ?></strong>?
                    </p>

                    <div class="d-flex justify-content-center mt-3" style="gap: 10px;">
                        <button type="button" class="btn btn-light font-weight-bold px-4" data-dismiss="modal" style="border-radius: 10px; font-size: 12px;">
                            Batal
                        </button>
                        <button type="button" class="btn btn-success font-weight-bold px-4" onclick="document.getElementById('formAbsensi').submit();" style="border-radius: 10px; font-size: 12px;">
                            <i class="fi fi-br-check mr-1"></i> Ya, Simpan Sekarang
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🎉 MODAL POP-UP NOTIFIKASI BERHASIL SIMPAN -->
    <?php if (!empty($pesan_sukses)): ?>
        <div class="modal fade" id="modalSuksesSimpan" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content style='border-radius: 16px;' p-3 text-center">
                    <div class="modal-body pt-3">
                        <div class="badge-grad-green mx-auto mb-3 d-flex align-items-center justify-content-center shadow-lg" style="width: 70px; height: 70px; border-radius: 22px;">
                            <i class="fi fi-br-check-circle text-white" style="font-size: 34px;"></i>
                        </div>

                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 16px;">Absensi Berhasil Disimpan!</h6>
                        <p class="text-muted small mb-4" style="font-size: 12px; line-height: 1.5;">
                            <?= $pesan_sukses ?>
                        </p>

                        <button type="button" class="btn btn-success font-weight-bold px-4 btn-block" data-dismiss="modal" style="border-radius: 10px; font-size: 13px; height: 42px;">
                            <i class="fi fi-br-check mr-1"></i> Selesai
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setAllStatus(statusTarget) {
            $('input[type="radio"]').each(function() {
                if ($(this).val() === statusTarget && !$(this).is(':disabled')) {
                    $(this).prop('checked', true);
                    $(this).closest('.btn-group').find('.btn').removeClass('active');
                    $(this).closest('label').addClass('active');
                }
            });
        }

        $(document).ready(function() {
            <?php if (!empty($pesan_sukses)): ?>
                $('#modalSuksesSimpan').modal('show');
            <?php endif; ?>
        });
    </script>
</body>

</html>