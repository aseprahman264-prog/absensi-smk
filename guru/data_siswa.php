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

// Cek status perwalian guru login
$q_cek_wali = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas WHERE wali_kelas = '$nama_guru'");
$is_wali = mysqli_num_rows($q_cek_wali) > 0;
$d_wali = ($is_wali) ? mysqli_fetch_assoc($q_cek_wali) : null;
$id_kelas_wali = $d_wali['id_kelas'] ?? '';

// 2. Logika Pencarian & Filter Kelas
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

if (isset($_GET['id_kelas']) && $_GET['id_kelas'] !== '') {
    $filter_id_kelas = $_GET['id_kelas'];
} elseif ($is_wali && !isset($_GET['search'])) {
    $filter_id_kelas = $id_kelas_wali;
} else {
    $filter_id_kelas = '';
}

// Ambil Nama Wali Kelas dari Kelas yang Sedang Difilter
$nama_wali_kelas_aktif = '';
$nama_kelas_aktif = '';

if ($filter_id_kelas) {
    $q_info_kelas = mysqli_query($conn, "SELECT k.nama_kelas, k.wali_kelas, g.nama as nama_guru_wali 
                                         FROM kelas k 
                                         LEFT JOIN guru g ON (
                                             TRIM(k.wali_kelas) = CAST(g.id AS CHAR) OR 
                                             TRIM(k.wali_kelas) = TRIM(CAST(g.nip AS CHAR)) OR 
                                             TRIM(k.wali_kelas) = TRIM(g.nama)
                                         ) 
                                         WHERE k.id_kelas = '$filter_id_kelas'");
    if ($d_info = mysqli_fetch_assoc($q_info_kelas)) {
        $nama_kelas_aktif = $d_info['nama_kelas'];
        $nama_wali_kelas_aktif = !empty($d_info['nama_guru_wali']) ? $d_info['nama_guru_wali'] : (!empty($d_info['wali_kelas']) ? $d_info['wali_kelas'] : 'Belum Ditentukan');
    }
}

// 3. Query Data Kelas untuk Dropdown Filter
$query_kelas_list = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");

// 4. Query Data Siswa (HANYA SISWA AKTIF)
$sql = "SELECT s.*, k.nama_kelas 
        FROM siswa s 
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
        WHERE (LOWER(s.status) = 'aktif' OR s.status IS NULL OR s.status = '') 
          AND (s.nama LIKE '%$search%' OR s.nis LIKE '%$search%')";

if ($filter_id_kelas) {
    $sql .= " AND s.id_kelas = '$filter_id_kelas'";
}

$sql .= " ORDER BY k.nama_kelas ASC, s.nama ASC";
$query_siswa = mysqli_query($conn, $sql);

// Simpan data & hitung statistik
$siswa_list = [];
$total_siswa = 0;
$total_l = 0;
$total_p = 0;

if ($query_siswa) {
    while ($row = mysqli_fetch_assoc($query_siswa)) {
        $siswa_list[] = $row;
        $total_siswa++;
        if (strtoupper($row['jenis_kelamin']) === 'L') {
            $total_l++;
        } elseif (strtoupper($row['jenis_kelamin']) === 'P') {
            $total_p++;
        }
    }
}

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Siswa | SMART SCHOOL</title>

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

        /* 📊 CARD STATISTIK LUXURY */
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

        .bg-grad-blue {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .bg-grad-cyan {
            background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
        }

        .bg-grad-pink {
            background: linear-gradient(135deg, #EC4899 0%, #BE185D 100%);
        }

        .bg-grad-purple {
            background: linear-gradient(135deg, #7C3AED 0%, #5B21B6 100%);
        }

        /* 💻 GLASS CARD DESKTOP */
        .glass-card {
            background: white;
            border-radius: 18px;
            padding: 18px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
        }

        .search-box {
            background: #F8FAFC;
            border-radius: 10px;
            padding: 8px 14px;
            border: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            height: 42px;
        }

        .search-box input {
            background: transparent;
            border: none;
            outline: none;
            margin-left: 8px;
            width: 100%;
            font-weight: 600;
            color: #0F172A;
            font-size: 12px;
        }

        .badge-kelas {
            background: #DCFCE7;
            color: #15803D;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 10px;
            display: inline-block;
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
            padding: 12px 16px;
            background: #F8FAFC;
            font-weight: 700;
        }

        .table tbody td {
            vertical-align: middle;
            border-top: 1px solid #F1F5F9;
            padding: 14px 16px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .gender-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .gender-l {
            background: #EFF6FF;
            color: #1D4ED8;
            border: 1px solid #BFDBFE;
        }

        .gender-p {
            background: #FDF2F8;
            color: #DB2777;
            border: 1px solid #FBCFE8;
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

        .siswa-card-mobile {
            background: white;
            border-radius: 16px;
            padding: 14px;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            transition: all 0.2s ease;
        }

        .siswa-card-mobile:active {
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
            <i class="fi fi-rr-users-alt wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-graduation-cap mr-1"></i> STUDENTS DATABASE
                </span>
                <small style="font-size: 9.5px; opacity: 0.85;"><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Database Siswa Aktif</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Cari data siswa & pantau rekap absensi.</p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                <i class="fi fi-rr-users-alt text-primary mr-2"></i>Data Siswa Aktif
            </h2>
            <p class="text-muted font-weight-semibold small mb-0">
                <?php if ($filter_id_kelas && $nama_wali_kelas_aktif): ?>
                    <span class="badge badge-success px-2 py-1 mr-1" style="border-radius: 6px; font-size: 10.5px;">
                        <i class="fi fi-rr-user-star mr-1"></i> Wali Kelas <?= htmlspecialchars($nama_kelas_aktif) ?>: <b><?= htmlspecialchars($nama_wali_kelas_aktif) ?></b>
                    </span>
                <?php endif; ?>
                Status siswa yang ditampilkan: <b class="text-primary">Aktif</b>
            </p>
        </div>

        <!-- 📊 CARDS STATISTIK SUMMARY SISWA -->
        <div class="row mb-1">
            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-blue">
                    <i class="fi fi-rr-graduation-cap wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">SISWA AKTIF</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_siswa ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-users-alt"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-cyan">
                    <i class="fi fi-rr-mars wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">LAKI-LAKI</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_l ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-user"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-pink">
                    <i class="fi fi-rr-venus wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">PEREMPUAN</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 20px; line-height: 1.1;"><?= $total_p ?></h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-user"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stat-card-luxury bg-grad-purple">
                    <i class="fi fi-rr-shield-check wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">WALI KELAS</small>
                        <h3 class="font-weight-bold mb-0 text-white text-truncate" style="font-size: 11.5px; line-height: 1.2; max-width: 120px;" title="<?= htmlspecialchars($nama_wali_kelas_aktif ?: 'Semua Kelas') ?>">
                            <?= htmlspecialchars($nama_wali_kelas_aktif ?: 'Pilih Kelas') ?>
                        </h3>
                    </div>
                    <div class="icon-box-circle">
                        <i class="fi fi-rr-user-star"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔍 FORM FILTER & PENCARIAN -->
        <div class="glass-card mb-3">
            <form method="GET" class="row align-items-center">
                <div class="col-12 col-md-5 mb-2 mb-md-0">
                    <div class="search-box">
                        <i class="fi fi-rr-search text-primary" style="font-size: 16px;"></i>
                        <input type="text" name="search" placeholder="Cari Nama atau NIS..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2 mb-md-0">
                    <select name="id_kelas" class="form-control" style="background:#F8FAFC; border-radius:10px; border:1px solid #E2E8F0; font-weight:600; height:42px; font-size: 12px; color: #0F172A;" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        <?php
                        mysqli_data_seek($query_kelas_list, 0);
                        while ($k = mysqli_fetch_assoc($query_kelas_list)):
                        ?>
                            <option value="<?= $k['id_kelas'] ?>" <?= $filter_id_kelas == $k['id_kelas'] ? 'selected' : '' ?>>
                                Kelas <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary btn-block shadow-sm" style="border-radius:10px; height:42px; font-weight:700; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none; font-size: 11.5px;">
                        <i class="fi fi-rr-filter mr-1"></i> Tampilkan Data
                    </button>
                </div>
            </form>
        </div>

        <!-- 💻 TAMPILAN TABEL DESKTOP -->
        <div class="glass-card desktop-only-view">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50">No</th>
                            <th>Foto & Nama Siswa</th>
                            <th>NIS</th>
                            <th>L/P</th>
                            <th>Kelas</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if (!empty($siswa_list)):
                            foreach ($siswa_list as $s):
                                $jk = $s['jenis_kelamin'];

                                // Penentuan File Foto dari DB
                                $foto_siswa = !empty($s['foto']) ? $s['foto'] : '';
                                $foto_url = (!empty($foto_siswa) && file_exists('../uploads/siswa/' . $foto_siswa))
                                    ? '../uploads/siswa/' . $foto_siswa
                                    : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'; // Avatar default
                        ?>
                                <tr>
                                    <td class="text-muted font-weight-bold"><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $foto_url ?>" alt="Foto <?= htmlspecialchars($s['nama']) ?>" class="avatar-siswa-box">
                                            <div>
                                                <div class="font-weight-bold text-dark" style="font-size: 13px; line-height: 1.2;"><?= htmlspecialchars($s['nama']) ?></div>
                                                <small class="text-muted font-weight-semibold">Status: <span class="text-success">Aktif</span></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-muted font-weight-bold"><?= htmlspecialchars($s['nis']) ?></td>
                                    <td>
                                        <?php if ($jk == 'L'): ?>
                                            <span class="gender-badge gender-l"><i class="fi fi-rr-mars"></i> Laki-Laki</span>
                                        <?php elseif ($jk == 'P'): ?>
                                            <span class="gender-badge gender-p"><i class="fi fi-rr-venus"></i> Perempuan</span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge-kelas">Kelas <?= htmlspecialchars($s['nama_kelas'] ?? 'Umum') ?></span></td>
                                    <td class="text-center">
                                        <a href="history_absen_siswa.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-light p-2 shadow-sm border" style="border-radius:8px;" title="Lihat Rekap Absensi">
                                            <i class="fi fi-rr-chart-histogram text-primary" style="font-size: 16px;"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach;
                        else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="fi fi-rr-search-alt text-muted" style="font-size: 36px; opacity: 0.3;"></i>
                                    <p class="text-muted font-weight-bold mt-2 mb-0">Tidak ada data siswa aktif yang ditemukan...</p>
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
            if (!empty($siswa_list)):
                foreach ($siswa_list as $s):
                    $jk = $s['jenis_kelamin'];

                    // Penentuan File Foto dari DB
                    $foto_siswa = !empty($s['foto']) ? $s['foto'] : '';
                    $foto_url = (!empty($foto_siswa) && file_exists('../assets/img/siswa/' . $foto_siswa))
                        ? '../assets/img/siswa/' . $foto_siswa
                        : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
            ?>
                    <div class="siswa-card-mobile">
                        <div class="d-flex align-items-center overflow-hidden" style="flex: 1;">
                            <img src="<?= $foto_url ?>" alt="Foto" class="avatar-siswa-box">

                            <div class="overflow-hidden">
                                <div class="font-weight-bold text-dark text-truncate" style="font-size: 12.5px; line-height: 1.2;">
                                    <?= htmlspecialchars($s['nama']) ?>
                                </div>
                                <div class="text-muted small font-weight-semibold mt-1" style="font-size: 10px;">
                                    NIS: <b><?= htmlspecialchars($s['nis']) ?></b>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="badge-kelas" style="font-size: 9px; padding: 2px 6px;">
                                        Kelas <?= htmlspecialchars($s['nama_kelas'] ?? 'Umum') ?>
                                    </span>
                                    <?php if ($jk == 'L'): ?>
                                        <span class="gender-badge gender-l" style="font-size: 9px; padding: 2px 6px;"><i class="fi fi-rr-mars"></i> L</span>
                                    <?php elseif ($jk == 'P'): ?>
                                        <span class="gender-badge gender-p" style="font-size: 9px; padding: 2px 6px;"><i class="fi fi-rr-venus"></i> P</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <a href="history_absen_siswa.php?id=<?= $s['id'] ?>" class="btn btn-light btn-sm rounded-circle shadow-sm border p-2 flex-shrink-0 ml-2" style="width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; color: #2563EB;">
                            <i class="fi fi-rr-chart-histogram" style="font-size: 16px;"></i>
                        </a>
                    </div>
                <?php endforeach;
            else: ?>
                <div class="card border-0 shadow-sm text-center py-5 px-3" style="border-radius: 18px; background: white;">
                    <i class="fi fi-rr-search-alt text-muted mb-2" style="font-size: 36px; opacity: 0.3;"></i>
                    <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">Data Siswa Aktif Tidak Ada</h6>
                    <p class="text-muted small mb-0" style="font-size: 10.5px;">Coba ubah kata kunci pencarian atau pilih kelas lain di atas.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- F. BOTTOM NAV MOBILE WARNA WARNI (BERANDA, PRESENSI, JADWAL, PESAN, PROFIL) -->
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