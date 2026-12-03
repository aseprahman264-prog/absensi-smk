<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../includes/config.php';

/** @var mysqli $conn */

// ==========================================
// DETEKTOR JALUR BYPASS EMERGENSI PETUGAS
// ==========================================
if (isset($_GET['uid']) && isset($_GET['usr']) && isset($_GET['t']) && isset($_GET['tok'])) {
    $chk_uid   = $_GET['uid'];
    $chk_usr   = $_GET['usr'];
    $chk_time  = $_GET['t'];
    $chk_token = $_GET['tok'];

    $valid_token = md5($chk_uid . $chk_time . "SALTASEPRAHMAN2026");

    if ($chk_token === $valid_token && (time() - $chk_time) < 60) {
        $_SESSION['login']   = true;
        $_SESSION['id_user'] = $chk_uid;
        $_SESSION['nama']    = base64_decode($chk_usr);
        $_SESSION['role']    = 'petugas';
    }
}

// ==========================================
// VERIFIKASI AKSES PETUGAS
// ==========================================
$session_role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $session_role !== 'petugas') {
    header("Location: ../login.php?error=session_loss");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);

// 1. Timezone & Sapaan
date_default_timezone_set('Asia/Jakarta');
$jam = date('H');
if ($jam >= 5 && $jam < 11) {
    $ucapan = "Selamat Pagi";
} elseif ($jam >= 11 && $jam < 15) {
    $ucapan = "Selamat Siang";
} elseif ($jam >= 15 && $jam < 18) {
    $ucapan = "Selamat Sore";
} else {
    $ucapan = "Selamat Malam";
}

$hari_map = array('Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu');
$hari_indo = $hari_map[date('l')];

// 2. Data Petugas
$id_user_login = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : '';
$nama_lengkap  = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Petugas';
$email_user    = 'operator@school.id';
$foto_user     = 'default.png';
$role_user     = 'petugas';

if ($id_user_login !== '') {
    $query_user = mysqli_query($conn, "SELECT * FROM admin WHERE id_user = '$id_user_login' LIMIT 1");

    if ($query_user && mysqli_num_rows($query_user) === 1) {
        $u = mysqli_fetch_assoc($query_user);
        $nama_lengkap = $u['nama_lengkap'];
        $email_user   = !empty($u['email']) ? $u['email'] : 'operator@school.id';
        $foto_user    = $u['foto'];
        $role_user    = $u['role'];
    }
}

$img_tampil = (!empty($foto_user) && file_exists("../assets/img/users/" . $foto_user))
    ? "../assets/img/users/" . $foto_user
    : "https://ui-avatars.com/api/?name=" . urlencode($nama_lengkap) . "&background=3B82F6&color=fff";

$hari_ini = date('Y-m-d');

// ==========================================
// 3. STATISTIK AKURAT SISWA & GURU
// ==========================================

// A. SISWA
$q_tot_s = mysqli_query($conn, "SELECT COUNT(*) as t FROM siswa WHERE LOWER(status) = 'aktif' OR status = '1' OR status IS NULL");
$res_ts  = $q_tot_s ? mysqli_fetch_assoc($q_tot_s) : ['t' => 0];
$total_siswa_aktif = (int)$res_ts['t'];

$q_hadir_s = mysqli_query($conn, "SELECT COUNT(DISTINCT nis) as t FROM absensi_siswa WHERE tanggal = '$hari_ini' AND LOWER(status) = 'hadir'");
$res_hs    = $q_hadir_s ? mysqli_fetch_assoc($q_hadir_s) : ['t' => 0];
$hadir_siswa = (int)$res_hs['t'];

$q_alpa_s = mysqli_query($conn, "SELECT COUNT(DISTINCT nis) as t FROM absensi_siswa WHERE tanggal = '$hari_ini' AND LOWER(status) = 'alpa'");
$res_als   = $q_alpa_s ? mysqli_fetch_assoc($q_alpa_s) : ['t' => 0];
$alpa_db_siswa = (int)$res_als['t'];

$q_absen_s = mysqli_query($conn, "SELECT COUNT(DISTINCT nis) as t FROM absensi_siswa WHERE tanggal = '$hari_ini'");
$res_as    = $q_absen_s ? mysqli_fetch_assoc($q_absen_s) : ['t' => 0];
$sudah_absen_siswa = (int)$res_as['t'];

$alpa_siswa = $alpa_db_siswa + max(0, $total_siswa_aktif - $sudah_absen_siswa);

// B. GURU & STAF
$list_nip_jadwal = [];
$list_id_jadwal  = [];

$q_jadwal_today = mysqli_query($conn, "SELECT DISTINCT 
    g.nip, g.id AS id_guru_db
    FROM jadwal j 
    INNER JOIN mapel m ON j.id_mapel = m.id 
    INNER JOIN guru g ON (m.id_guru = g.id OR m.id_guru = g.nip) 
    WHERE LOWER(j.hari) = LOWER('$hari_indo')");

if ($q_jadwal_today && mysqli_num_rows($q_jadwal_today) > 0) {
    while ($rj = mysqli_fetch_assoc($q_jadwal_today)) {
        if (!empty($rj['nip'])) {
            $list_nip_jadwal[] = trim($rj['nip']);
        }
        if (!empty($rj['id_guru_db'])) {
            $list_id_jadwal[] = $rj['id_guru_db'];
        }
    }
}

$total_guru_jadwal     = count(array_unique($list_nip_jadwal));
$cnt_guru_jadwal_hadir = 0;

$data_card_guru_jadwal = [];
$data_card_staf        = [];
$data_card_luar_jadwal = [];

$q_all_pegawai = mysqli_query($conn, "SELECT * FROM guru ORDER BY nama ASC");

if ($q_all_pegawai && mysqli_num_rows($q_all_pegawai) > 0) {
    while ($peg = mysqli_fetch_assoc($q_all_pegawai)) {
        $nip_p  = trim($peg['nip']);
        $id_p   = $peg['id'];
        $nama_p = $peg['nama'];
        $role_p = isset($peg['role']) ? strtolower($peg['role']) : (isset($peg['jabatan']) ? strtolower($peg['jabatan']) : 'guru');

        $q_ab = mysqli_query($conn, "SELECT status, jam_masuk FROM absensi_guru 
            WHERE (
                (TRIM(nip) = '$nip_p' AND '$nip_p' != '') 
                OR (TRIM(nip) = '$id_p' AND '$id_p' != '')
            ) 
            AND tanggal = '$hari_ini' 
            LIMIT 1");

        $d_ab = ($q_ab && mysqli_num_rows($q_ab) > 0) ? mysqli_fetch_assoc($q_ab) : null;

        $is_hadir = false;
        if ($d_ab) {
            $st_db = strtolower(trim($d_ab['status']));
            if ($st_db === 'hadir' || $st_db === 'hadir terlambat' || !empty($d_ab['jam_masuk'])) {
                $is_hadir = true;
            }
        }

        $jam_m   = ($d_ab && !empty($d_ab['jam_masuk'])) ? date('H:i', strtotime($d_ab['jam_masuk'])) : '-';
        $st_text = $is_hadir ? 'HADIR' : ($d_ab ? strtoupper($d_ab['status']) : 'ALPA');

        $item_pegawai = [
            'nip'       => $nip_p,
            'nama'      => $nama_p,
            'is_hadir'  => $is_hadir,
            'jam_masuk' => $jam_m,
            'status'    => $st_text
        ];

        $is_non_guru = (strpos($role_p, 'staf') !== false || strpos($role_p, 'tu') !== false || strpos($role_p, 'satpam') !== false || strpos($role_p, 'keamanan') !== false || strpos($role_p, 'karyawan') !== false);

        if ($is_non_guru) {
            $data_card_staf[] = $item_pegawai;
        } elseif (in_array($nip_p, $list_nip_jadwal) || in_array($id_p, $list_id_jadwal)) {
            $data_card_guru_jadwal[] = $item_pegawai;
            if ($is_hadir) {
                $cnt_guru_jadwal_hadir++;
            }
        } else {
            if ($is_hadir) {
                $data_card_luar_jadwal[] = $item_pegawai;
            }
        }
    }
}

$hadir_guru = $cnt_guru_jadwal_hadir;
$alpa_guru  = max(0, $total_guru_jadwal - $cnt_guru_jadwal_hadir);

// ==========================================
// 4. OLAH DATA SEMUA KELAS UNTUK GRID COMPACT
// ==========================================
$q_all_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");

$icons_mewah = [
    'fi fi-br-graduation-cap',
    'fi fi-br-school',
    'fi fi-br-badge-check',
    'fi fi-br-shield-check',
    'fi fi-br-book-open-reader',
    'fi fi-br-star',
    'fi fi-br-user',
    'fi fi-br-clock'
];

$cards_per_kelas = [];
$icon_idx = 0;

if ($q_all_kelas && mysqli_num_rows($q_all_kelas) > 0) {
    while ($rk = mysqli_fetch_assoc($q_all_kelas)) {
        $id_k   = $rk['id_kelas'];
        $nama_k = $rk['nama_kelas'];

        $q_tot_sk = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_k' AND (LOWER(status) = 'aktif' OR status = '1' OR status IS NULL)");
        $tot_sk   = $q_tot_sk ? mysqli_fetch_assoc($q_tot_sk) : ['total' => 0];
        $total_siswa_kelas = (int)$tot_sk['total'];

        $q_sdh_k = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total FROM absensi_siswa a JOIN siswa s ON a.nis = s.nis WHERE s.id_kelas = '$id_k' AND a.tanggal = '$hari_ini'");
        $sdh_k   = $q_sdh_k ? mysqli_fetch_assoc($q_sdh_k) : ['total' => 0];
        $jumlah_sudah_absen = (int)$sdh_k['total'];

        $q_blm_k = mysqli_query($conn, "SELECT s.nis, s.nama FROM siswa s WHERE s.id_kelas = '$id_k' AND (LOWER(s.status) = 'aktif' OR s.status = '1' OR s.status IS NULL) AND s.nis NOT IN (SELECT nis FROM absensi_siswa WHERE tanggal = '$hari_ini' AND nis IS NOT NULL) ORDER BY s.nama ASC");

        $list_belum_absen = [];
        if ($q_blm_k && mysqli_num_rows($q_blm_k) > 0) {
            while ($sb = mysqli_fetch_assoc($q_blm_k)) {
                $list_belum_absen[] = $sb;
            }
        }

        if ($total_siswa_kelas > 0 && $jumlah_sudah_absen == $total_siswa_kelas) {
            $status_warna = 'status-green';
            $badge_status = 'LENGKAP';
            $badge_icon   = 'fi fi-br-check-circle';
            $bg_badge_cls = 'badge-light text-success';
        } elseif ($jumlah_sudah_absen > 0) {
            $status_warna = 'status-yellow';
            $badge_status = 'PROSES';
            $badge_icon   = 'fi fi-br-time-fast';
            $bg_badge_cls = 'badge-light text-dark';
        } else {
            $status_warna = 'status-red';
            $badge_status = 'BELUM';
            $badge_icon   = 'fi fi-br-cross-circle';
            $bg_badge_cls = 'badge-light text-danger';
        }

        $cards_per_kelas[] = [
            'id_kelas'    => $id_k,
            'nama_kelas'  => $nama_k,
            'total_siswa' => $total_siswa_kelas,
            'sudah_absen' => $jumlah_sudah_absen,
            'belum_absen' => count($list_belum_absen),
            'list_belum'  => $list_belum_absen,
            'warna'       => $status_warna,
            'badge'       => $badge_status,
            'badge_icon'  => $badge_icon,
            'bg_badge'    => $bg_badge_cls,
            'icon'        => $icons_mewah[$icon_idx % count($icons_mewah)]
        ];
        $icon_idx++;
    }
}

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petugas Dashboard | Smart Attendance</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-blue: #3B82F6;
            --bg-body: #F8FAFD;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-body);
            color: #1E293B;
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

        .img-avatar-lux {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .pill-glass-mini {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 700;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .pill-verified-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 9.5px;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* WARNA IKON FLATICON MEWAH */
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

        /* PALET GRADASI */
        .badge-grad-blue {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        }

        .badge-grad-orange {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        }

        .badge-grad-red {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        }

        .badge-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .badge-grad-purple {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        }

        .badge-grad-cyan {
            background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
        }

        .badge-grad-yellow {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        /* GRID MENU PPOB PETUGAS MOBILE */
        .ppob-grid-menu {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px 8px;
            background: white;
            padding: 20px 10px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            margin-bottom: 20px;
        }

        .ppob-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none !important;
            color: #1B2559;
        }

        .ppob-icon-btn {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            margin-bottom: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            color: white !important;
        }

        .ppob-label {
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            line-height: 1.2;
            color: #1B2559;
        }

        /* STATUS WARNA KARTU KELAS */
        .status-green {
            background: linear-gradient(135deg, #10B981 0%, #047857 100%) !important;
            color: white !important;
        }

        .status-yellow {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%) !important;
            color: white !important;
        }

        .status-red {
            background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%) !important;
            color: white !important;
        }

        .grid-kelas-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }

        .card-kelas-compact {
            border-radius: 16px;
            padding: 12px 6px;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.25s ease-in-out;
        }

        .card-kelas-compact:hover {
            transform: translateY(-3px);
            filter: brightness(1.05);
        }

        .card-kelas-compact .wm-mini {
            position: absolute;
            right: -8px;
            bottom: -8px;
            font-size: 45px;
            color: rgba(255, 255, 255, 0.18);
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .card-kelas-compact .top-icon-mewah {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 3px;
        }

        .card-kelas-compact h6 {
            font-size: 11px;
            font-weight: 800;
            margin: 0;
            line-height: 1.1;
            color: white;
        }

        .card-kelas-compact .num-info {
            font-size: 13.5px;
            font-weight: 800;
            margin-top: 3px;
            line-height: 1;
            color: white;
        }

        .card-kelas-compact small {
            font-size: 8px;
            font-weight: 700;
            opacity: 0.95;
            color: white;
        }

        .card-kelas-desktop-rounded {
            border-radius: 20px !important;
            padding: 18px 20px !important;
            position: relative;
            overflow: hidden;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card-kelas-desktop-rounded:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
            filter: brightness(1.03);
        }

        .card-pegawai-lux {
            border-radius: 20px !important;
            background: white;
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        }

        .card-pegawai-lux .bg-wm-icon {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 100px;
            color: rgba(0, 0, 0, 0.03);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        /* 📱 BOTTOM NAV MOBILE (PERSIS SEPERTI HALAMAN PELANGGARAN) */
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

            .desktop-only {
                display: none !important;
            }

            .mobile-only {
                display: block !important;
            }

            .ppob-card-header {
                background: linear-gradient(135deg, #6366f1 0%, #3b82f6 100%);
                border-radius: 20px;
                padding: 18px;
                color: white;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
                margin-bottom: 18px;
                position: relative;
                overflow: hidden;
            }

            .ppob-stat-grid-4 {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
                margin-top: 15px;
                position: relative;
                z-index: 2;
            }

            .stat-mini-card {
                backdrop-filter: blur(10px);
                border-radius: 12px;
                padding: 8px 4px;
                text-align: center;
                color: white;
            }

            .stat-bg-guru,
            .stat-bg-siswa,
            .stat-bg-alpa-guru,
            .stat-bg-alpa-siswa {
                background: rgba(255, 255, 255, 0.18);
                border: 1px solid rgba(255, 255, 255, 0.25);
            }

            .stat-mini-card small {
                font-size: 8px;
                font-weight: 800;
                display: block;
            }

            .stat-mini-card h6 {
                font-size: 14px;
                font-weight: 800;
                margin: 2px 0 0 0;
            }

            .bottom-nav {
                display: flex !important;
            }
        }

        @media (min-width: 993px) {
            .mobile-only {
                display: none !important;
            }

            .desktop-only {
                display: block !important;
            }

            .bottom-nav {
                display: none !important;
            }

            .banner-premium {
                background: linear-gradient(135deg, #6366f1 0%, #3b82f6 100%);
                border-radius: 20px;
                padding: 28px;
                color: white;
                position: relative;
                overflow: hidden;
            }

            .glass-badge {
                background: rgba(255, 255, 255, 0.2);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.3);
                padding: 6px 14px;
                border-radius: 50px;
                font-size: 11px;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            .card-stats-full {
                border-radius: 20px;
                padding: 18px 20px;
                color: white;
                position: relative;
                overflow: hidden;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- ======================================================= -->
        <!-- 📱 1. TAMPILAN KHUSUS MOBILE                            -->
        <!-- ======================================================= -->
        <div class="mobile-only">

            <!-- A. HEADER PPOB PETUGAS -->
            <div class="ppob-card-header">
                <i class="fi fi-br-user-shield" style="position:absolute; right:-15px; bottom:-15px; font-size:90px; color:rgba(255,255,255,0.12); transform:rotate(-15deg); pointer-events:none;"></i>

                <div class="d-flex align-items-center mb-3 position-relative" style="z-index: 2;">
                    <img src="<?= $img_tampil ?>" class="img-avatar-lux mr-3" alt="Foto Petugas">
                    <div>
                        <small class="text-white-50 font-weight-bold" style="font-size: 10px; text-transform: uppercase;"><?= $ucapan ?></small>
                        <h6 class="font-weight-bold mb-1 text-white" style="font-size: 15px;"><?= htmlspecialchars($nama_lengkap) ?></h6>
                        <div class="d-flex flex-wrap" style="gap: 5px;">
                            <span class="pill-glass-mini"><i class="fi fi-br-envelope"></i> <?= $email_user ?></span>
                            <span class="pill-glass-mini"><i class="fi fi-br-shield-interrogation text-warning"></i> <?= strtoupper($role_user) ?></span>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top position-relative" style="border-color: rgba(255,255,255,0.2) !important; z-index: 2;">
                    <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                        <i class="fi fi-br-clock mr-1"></i> <?= $hari_indo ?>, <?= date('d M Y') ?>
                    </small>
                    <span class="pill-verified-green">
                        <i class="fi fi-br-badge-check"></i> OPERATOR ACTIVE
                    </span>
                </div>

                <!-- 4 KOTAK STATISTIK HARI INI -->
                <div class="ppob-stat-grid-4">
                    <div class="stat-mini-card stat-bg-guru">
                        <small>GURU HADIR</small>
                        <h6><?= $hadir_guru ?></h6>
                    </div>
                    <div class="stat-mini-card stat-bg-siswa">
                        <small>SISWA HADIR</small>
                        <h6><?= $hadir_siswa ?></h6>
                    </div>
                    <div class="stat-mini-card stat-bg-alpa-guru">
                        <small>GURU ALPA</small>
                        <h6><?= $alpa_guru ?></h6>
                    </div>
                    <div class="stat-mini-card stat-bg-alpa-siswa">
                        <small>SISWA ALPA</small>
                        <h6><?= $alpa_siswa ?></h6>
                    </div>
                </div>
            </div>

            <!-- B. GRID MENU PPOB PETUGAS -->
            <div class="ppob-grid-menu">
                <a href="mapel.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-purple"><i class="fi fi-br-book-alt"></i></div>
                    <span class="ppob-label">Jadwal</span>
                </a>
                <a href="bell.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-yellow"><i class="fi fi-br-bell"></i></div>
                    <span class="ppob-label">Bell Sekolah</span>
                </a>
                <a href="agenda_piket.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-cyan"><i class="fi fi-br-clipboard-list"></i></div>
                    <span class="ppob-label">Agenda Guru</span>
                </a>
                <a href="pelanggaran.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-red"><i class="fi fi-br-exclamation"></i></div>
                    <span class="ppob-label">Pelanggaran</span>
                </a>
                <a href="rekap.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-orange"><i class="fi fi-br-stats"></i></div>
                    <span class="ppob-label">Rekap Laporan</span>
                </a>
                <a href="rekap_gaji.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-green"><i class="fi fi-br-usd-square"></i></div>
                    <span class="ppob-label">Penggajian</span>
                </a>
                <a href="absensi_siswa.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-blue"><i class="fi fi-br-user-check"></i></div>
                    <span class="ppob-label">Absen Siswa</span>
                </a>
                <a href="absensi_guru.php" class="ppob-item">
                    <div class="ppob-icon-btn badge-grad-green"><i class="fi fi-br-chalkboard-user"></i></div>
                    <span class="ppob-label">Absen Guru</span>
                </a>
            </div>

            <!-- C. GRID KELAS COMPACT 3 KOLOM PER BARIS -->
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="font-weight-bold m-0" style="font-size: 11px; color: #1B2559; text-transform: uppercase;">
                    <i class="fi fi-br-school text-primary mr-1"></i> STATUS ABSENSI PER KELAS
                </h6>
                <small class="text-muted font-weight-bold" style="font-size: 9px;"><i class="fi fi-br-cursor-finger mr-1"></i> Klik Buka Kelas</small>
            </div>

            <div class="grid-kelas-3">
                <?php if (!empty($cards_per_kelas)): ?>
                    <?php foreach ($cards_per_kelas as $ck): ?>
                        <a href="absensi_siswa.php?id_kelas=<?= $ck['id_kelas'] ?>" class="card-kelas-compact <?= $ck['warna'] ?>">
                            <i class="<?= $ck['icon'] ?> wm-mini"></i>
                            <i class="<?= $ck['icon'] ?> top-icon-mewah"></i>

                            <span class="badge <?= $ck['bg_badge'] ?> mb-1" style="font-size: 7.5px; font-weight:800; padding:2px 5px; border-radius:4px; display:inline-flex; align-items:center; gap:2px;">
                                <i class="<?= $ck['badge_icon'] ?>"></i> <?= $ck['badge'] ?>
                            </span>

                            <h6 class="text-truncate" style="max-width: 100%; color: white;"><?= htmlspecialchars($ck['nama_kelas']) ?></h6>
                            <div class="num-info" style="color: white;"><?= $ck['sudah_absen'] ?>/<?= $ck['total_siswa'] ?></div>
                            <small style="color: white;"><?= $ck['belum_absen'] ?> Belum</small>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- D. MONITORING KEHADIRAN GURU & STAF -->
            <div class="d-flex align-items-center justify-content-between mb-2 mt-3">
                <h6 class="font-weight-bold m-0" style="font-size: 11px; color: #1B2559; text-transform: uppercase;">
                    <i class="fi fi-br-crown text-warning mr-1"></i> KEHADIRAN GURU & STAF HARI INI
                </h6>
            </div>

            <div class="row">
                <!-- CARD 1: GURU SESUAI JADWAL HARI INI -->
                <div class="col-12 mb-3">
                    <div class="card card-pegawai-lux border-0 shadow-sm">
                        <i class="fi fi-br-crown bg-wm-icon"></i>
                        <div class="card-header bg-primary text-white border-0 p-3 position-relative" style="border-radius: 20px 20px 0 0; z-index: 2;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold" style="font-size: 12px;">
                                    <i class="fi fi-br-chalkboard-user text-warning mr-1"></i> Guru Sesuai Jadwal
                                </span>
                                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9px; padding: 4px 8px; border-radius: 6px;">
                                    <?= $cnt_guru_jadwal_hadir ?> / <?= $total_guru_jadwal ?> Hadir
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-2 position-relative" style="max-height: 220px; overflow-y: auto; z-index: 2;">
                            <?php if (!empty($data_card_guru_jadwal)): ?>
                                <?php foreach ($data_card_guru_jadwal as $gj): ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 mb-1" style="background: #F8FAFC; border-radius: 10px; border: 1px solid #EDF2F7;">
                                        <div class="text-truncate mr-2">
                                            <div class="font-weight-bold text-truncate" style="font-size: 11px; color: #1B2559;">
                                                <i class="fi fi-br-user text-muted mr-1" style="font-size: 10px;"></i><?= htmlspecialchars($gj['nama']) ?>
                                            </div>
                                            <small class="text-muted" style="font-size: 8.5px;"><?= $gj['is_hadir'] ? 'Jam Masuk: ' . $gj['jam_masuk'] : 'Belum Tap' ?></small>
                                        </div>
                                        <span class="badge <?= $gj['is_hadir'] ? 'badge-success' : 'badge-danger' ?>" style="font-size: 8.5px; padding: 4px 8px; border-radius: 6px; font-weight:800; display:inline-flex; align-items:center; gap:3px;">
                                            <i class="fi <?= $gj['is_hadir'] ? 'fi-br-badge-check' : 'fi-br-cross-circle' ?>"></i> <?= $gj['status'] ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-3 text-muted small" style="font-size: 10px;">Tidak ada jadwal guru mengajar hari ini.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- CARD 2: STAF & KEAMANAN -->
                <div class="col-12 mb-3">
                    <div class="card card-pegawai-lux border-0 shadow-sm">
                        <i class="fi fi-br-user-shield bg-wm-icon"></i>
                        <div class="card-header bg-info text-white border-0 p-3 position-relative" style="border-radius: 20px 20px 0 0; z-index: 2;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold" style="font-size: 12px;">
                                    <i class="fi fi-br-shield-check text-warning mr-1"></i> Staf & Keamanan
                                </span>
                                <span class="badge badge-light text-info font-weight-bold" style="font-size: 9px; padding: 4px 8px; border-radius: 6px;">
                                    <?= count(array_filter($data_card_staf, fn($x) => $x['is_hadir'])) ?> Hadir
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-2 position-relative" style="max-height: 220px; overflow-y: auto; z-index: 2;">
                            <?php if (!empty($data_card_staf)): ?>
                                <?php foreach ($data_card_staf as $st): ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 mb-1" style="background: #F8FAFC; border-radius: 10px; border: 1px solid #EDF2F7;">
                                        <div class="text-truncate mr-2">
                                            <div class="font-weight-bold text-truncate" style="font-size: 11px; color: #1B2559;">
                                                <i class="fi fi-br-user-shield text-info mr-1" style="font-size: 10px;"></i><?= htmlspecialchars($st['nama']) ?>
                                            </div>
                                            <small class="text-muted" style="font-size: 8.5px;"><?= $st['is_hadir'] ? 'Jam Masuk: ' . $st['jam_masuk'] : 'Belum Tap' ?></small>
                                        </div>
                                        <span class="badge <?= $st['is_hadir'] ? 'badge-success' : 'badge-danger' ?>" style="font-size: 8.5px; padding: 4px 8px; border-radius: 6px; font-weight:800; display:inline-flex; align-items:center; gap:3px;">
                                            <i class="fi <?= $st['is_hadir'] ? 'fi-br-badge-check' : 'fi-br-cross-circle' ?>"></i> <?= $st['status'] ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-3 text-muted small" style="font-size: 10px;">Belum ada data staf/keamanan.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- CARD 3: HADIR DILUAR JADWAL -->
                <div class="col-12 mb-3">
                    <div class="card card-pegawai-lux border-0 shadow-sm">
                        <i class="fi fi-br-time-fast bg-wm-icon"></i>
                        <div class="card-header bg-warning text-dark border-0 p-3 position-relative" style="border-radius: 20px 20px 0 0; z-index: 2;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold" style="font-size: 12px;">
                                    <i class="fi fi-br-clock-three mr-1"></i> Hadir Diluar Jadwal
                                </span>
                                <span class="badge badge-dark font-weight-bold" style="font-size: 9px; padding: 4px 8px; border-radius: 6px;">
                                    <?= count($data_card_luar_jadwal) ?> Orang
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-2 position-relative" style="max-height: 220px; overflow-y: auto; z-index: 2;">
                            <?php if (!empty($data_card_luar_jadwal)): ?>
                                <?php foreach ($data_card_luar_jadwal as $lj): ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 mb-1" style="background: #F8FAFC; border-radius: 10px; border: 1px solid #EDF2F7;">
                                        <div class="text-truncate mr-2">
                                            <div class="font-weight-bold text-truncate" style="font-size: 11px; color: #1B2559;">
                                                <i class="fi fi-br-star text-warning mr-1" style="font-size: 10px;"></i><?= htmlspecialchars($lj['nama']) ?>
                                            </div>
                                            <small class="text-muted" style="font-size: 8.5px;">Jam Masuk: <?= $lj['jam_masuk'] ?></small>
                                        </div>
                                        <span class="badge badge-success" style="font-size: 8.5px; padding: 4px 8px; border-radius: 6px; font-weight:800; display:inline-flex; align-items:center; gap:3px;">
                                            <i class="fi fi-br-badge-check"></i> HADIR
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-3 text-muted small" style="font-size: 10px;">
                                    <i class="fi fi-br-calendar-check d-block mb-1" style="font-size: 20px; opacity: 0.3;"></i>
                                    Nihil (Tidak ada pegawai tap diluar jadwal).
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ======================================================= -->
        <!-- 💻 2. TAMPILAN KHUSUS DESKTOP                            -->
        <!-- ======================================================= -->
        <div class="desktop-only">

            <!-- HERO BANNER PREMIUM DESKTOP -->
            <div class="banner-premium mb-4">
                <i class="fi fi-br-user-shield" style="position:absolute; right:-20px; top:-20px; font-size:160px; color:rgba(255,255,255,0.12); transform:rotate(-15deg); pointer-events:none;"></i>
                <div class="row align-items-center position-relative" style="z-index: 2;">
                    <div class="col-md-7">
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?= $img_tampil ?>" class="img-avatar-lux mr-3" style="width: 60px; height: 60px; border-radius: 18px;" alt="Foto Petugas">
                            <div>
                                <h5 class="mb-0 font-weight-bold text-white opacity-75" style="font-size: 0.8rem; text-transform: uppercase;">
                                    <?= $ucapan ?>,
                                </h5>
                                <h2 class="font-weight-bold mb-0 text-white" style="font-size: 1.8rem;"><?= htmlspecialchars($nama_lengkap) ?></h2>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <div class="glass-badge" style="background: #ffffff; color: #1B2559; border: none;"><i class="fi fi-br-envelope mr-1"></i> <?= $email_user ?></div>
                            <div class="glass-badge"><i class="fi fi-br-shield-interrogation text-warning mr-1"></i> OPERATOR CONTROL</div>
                        </div>
                    </div>
                    <div class="col-md-5 text-center text-md-right mt-4 mt-md-0">
                        <div class="p-3 shadow-lg" style="background: rgba(0,0,0,0.12); border-radius: 22px; display: inline-block; backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.15);">
                            <div style="font-size: 2.8rem; font-weight: 800; line-height: 1; color: white;" id="clock">00:00:00</div>
                            <div class="small font-weight-bold mt-2 text-uppercase" style="color: #FFFFFF; letter-spacing: 1px;">
                                <i class="fi fi-br-calendar-star mr-1"></i> <?= $hari_indo ?>, <?= date('d M Y') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STATISTIK 4 CARD REKAP HARI INI DESKTOP -->
            <div class="row mb-4">
                <!-- GURU HADIR -->
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-blue d-flex align-items-center justify-content-between position-relative overflow-hidden">
                        <i class="fi fi-br-chalkboard-user" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; color: rgba(255, 255, 255, 0.15); transform: rotate(-10deg); pointer-events: none;"></i>
                        <div style="z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">GURU HADIR</small>
                            <h2 class="font-weight-bold mb-0"><?= $hadir_guru ?></h2>
                        </div>
                        <span class="ppob-icon-btn" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:18px; margin-bottom:0; z-index: 2;">
                            <i class="fi fi-br-chalkboard-user"></i>
                        </span>
                    </div>
                </div>

                <!-- SISWA HADIR -->
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-green d-flex align-items-center justify-content-between position-relative overflow-hidden">
                        <i class="fi fi-br-graduation-cap" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; color: rgba(255, 255, 255, 0.15); transform: rotate(-10deg); pointer-events: none;"></i>
                        <div style="z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">SISWA HADIR</small>
                            <h2 class="font-weight-bold mb-0"><?= $hadir_siswa ?></h2>
                        </div>
                        <span class="ppob-icon-btn" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:18px; margin-bottom:0; z-index: 2;">
                            <i class="fi fi-br-graduation-cap"></i>
                        </span>
                    </div>
                </div>

                <!-- GURU ALPA -->
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-orange d-flex align-items-center justify-content-between position-relative overflow-hidden">
                        <i class="fi fi-br-time-fast" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; color: rgba(255, 255, 255, 0.15); transform: rotate(-10deg); pointer-events: none;"></i>
                        <div style="z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">GURU ALPA</small>
                            <h2 class="font-weight-bold mb-0"><?= $alpa_guru ?></h2>
                        </div>
                        <span class="ppob-icon-btn" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:18px; margin-bottom:0; z-index: 2;">
                            <i class="fi fi-br-time-fast"></i>
                        </span>
                    </div>
                </div>

                <!-- SISWA ALPA -->
                <div class="col-6 col-lg-3 mb-3">
                    <div class="card-stats-full badge-grad-red d-flex align-items-center justify-content-between position-relative overflow-hidden">
                        <i class="fi fi-br-user-xmark" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; color: rgba(255, 255, 255, 0.15); transform: rotate(-10deg); pointer-events: none;"></i>
                        <div style="z-index: 2;">
                            <small class="font-weight-bold opacity-75 d-block mb-1 text-uppercase" style="font-size: 10px;">SISWA ALPA</small>
                            <h2 class="font-weight-bold mb-0"><?= $alpa_siswa ?></h2>
                        </div>
                        <span class="ppob-icon-btn" style="background:rgba(255,255,255,0.2); width:42px; height:42px; font-size:18px; margin-bottom:0; z-index: 2;">
                            <i class="fi fi-br-user-xmark"></i>
                        </span>
                    </div>
                </div>
            </div>

            <!-- CARD STATUS PRESENSI PER KELAS DESKTOP -->
            <h6 class="font-weight-bold mb-3" style="font-size: 14px; color: #1B2559;">
                <i class="fi fi-br-school text-primary mr-1"></i> STATUS ABSENSI PER KELAS
            </h6>
            <div class="row">
                <?php if (!empty($cards_per_kelas)): ?>
                    <?php foreach ($cards_per_kelas as $ckd): ?>
                        <div class="col-md-4 col-12 mb-3">
                            <a href="absensi_siswa.php?id_kelas=<?= $ckd['id_kelas'] ?>" class="card-kelas-desktop-rounded text-white d-block text-decoration-none <?= $ckd['warna'] ?>">
                                <i class="<?= $ckd['icon'] ?>" style="position: absolute; right: -10px; bottom: -10px; font-size: 75px; color: rgba(255, 255, 255, 0.15); transform: rotate(-10deg); pointer-events: none;"></i>
                                <div class="d-flex align-items-center justify-content-between mb-2" style="position: relative; z-index: 2;">
                                    <h6 class="font-weight-bold m-0 text-white" style="font-size: 14px;">
                                        <i class="<?= $ckd['icon'] ?> mr-1" style="font-size: 12px;"></i> <?= htmlspecialchars($ckd['nama_kelas']) ?>
                                    </h6>
                                    <span class="badge <?= $ckd['bg_badge'] ?>" style="font-size: 9px; font-weight:800; padding:4px 8px; border-radius:6px; display:inline-flex; align-items:center; gap:4px;">
                                        <i class="<?= $ckd['badge_icon'] ?>"></i> <?= $ckd['badge'] ?>
                                    </span>
                                </div>
                                <div style="font-size: 12.5px; font-weight: 700; color: white; position: relative; z-index: 2;">
                                    Tercatat: <?= $ckd['sudah_absen'] ?> / <?= $ckd['total_siswa'] ?> Siswa
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- KEHADIRAN GURU & STAF DESKTOP -->
            <h6 class="font-weight-bold mb-3 mt-4" style="font-size: 14px; color: #1B2559;">
                <i class="fi fi-br-crown text-warning mr-1"></i> KEHADIRAN GURU & STAF HARI INI
            </h6>
            <div class="row">
                <!-- Card 1 Desktop -->
                <div class="col-md-4 mb-3">
                    <div class="card card-pegawai-lux border-0 shadow-sm">
                        <i class="fi fi-br-crown bg-wm-icon"></i>
                        <div class="card-header bg-primary text-white border-0 p-3 position-relative" style="border-radius: 20px 20px 0 0; z-index: 2;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold" style="font-size: 12.5px;"><i class="fi fi-br-chalkboard-user text-warning mr-1"></i> Guru Sesuai Jadwal</span>
                                <span class="badge badge-light text-primary font-weight-bold"><?= $cnt_guru_jadwal_hadir ?> / <?= $total_guru_jadwal ?> Hadir</span>
                            </div>
                        </div>
                        <div class="card-body p-3 position-relative" style="max-height: 250px; overflow-y: auto; z-index: 2;">
                            <?php if (!empty($data_card_guru_jadwal)): ?>
                                <?php foreach ($data_card_guru_jadwal as $gj_d): ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 mb-2" style="background: #F8FAFC; border-radius: 10px; border: 1px solid #EDF2F7;">
                                        <div>
                                            <div class="font-weight-bold" style="font-size: 11.5px; color: #1B2559;">
                                                <i class="fi fi-br-user text-muted mr-1" style="font-size: 11px;"></i><?= htmlspecialchars($gj_d['nama']) ?>
                                            </div>
                                            <small class="text-muted" style="font-size: 10px;"><?= $gj_d['is_hadir'] ? 'Jam Masuk: ' . $gj_d['jam_masuk'] : 'Belum Tap' ?></small>
                                        </div>
                                        <span class="badge <?= $gj_d['is_hadir'] ? 'badge-success' : 'badge-danger' ?>" style="font-size: 9px; padding: 4px 8px; border-radius: 6px; font-weight:800; display:inline-flex; align-items:center; gap:4px;">
                                            <i class="fi <?= $gj_d['is_hadir'] ? 'fi-br-badge-check' : 'fi-br-cross-circle' ?>"></i> <?= $gj_d['status'] ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted small">Tidak ada jadwal guru mengajar hari ini.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Card 2 Desktop -->
                <div class="col-md-4 mb-3">
                    <div class="card card-pegawai-lux border-0 shadow-sm">
                        <i class="fi fi-br-user-shield bg-wm-icon"></i>
                        <div class="card-header bg-info text-white border-0 p-3 position-relative" style="border-radius: 20px 20px 0 0; z-index: 2;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold" style="font-size: 12.5px;"><i class="fi fi-br-shield-check text-warning mr-1"></i> Staf & Keamanan</span>
                                <span class="badge badge-light text-info font-weight-bold"><?= count(array_filter($data_card_staf, fn($x) => $x['is_hadir'])) ?> Hadir</span>
                            </div>
                        </div>
                        <div class="card-body p-3 position-relative" style="max-height: 250px; overflow-y: auto; z-index: 2;">
                            <?php if (!empty($data_card_staf)): ?>
                                <?php foreach ($data_card_staf as $st_d): ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 mb-2" style="background: #F8FAFC; border-radius: 10px; border: 1px solid #EDF2F7;">
                                        <div>
                                            <div class="font-weight-bold" style="font-size: 11.5px; color: #1B2559;">
                                                <i class="fi fi-br-user-shield text-info mr-1" style="font-size: 11px;"></i><?= htmlspecialchars($st_d['nama']) ?>
                                            </div>
                                            <small class="text-muted" style="font-size: 10px;"><?= $st_d['is_hadir'] ? 'Jam Masuk: ' . $st_d['jam_masuk'] : 'Belum Tap' ?></small>
                                        </div>
                                        <span class="badge <?= $st_d['is_hadir'] ? 'badge-success' : 'badge-danger' ?>" style="font-size: 9px; padding: 4px 8px; border-radius: 6px; font-weight:800; display:inline-flex; align-items:center; gap:4px;">
                                            <i class="fi <?= $st_d['is_hadir'] ? 'fi-br-badge-check' : 'fi-br-cross-circle' ?>"></i> <?= $st_d['status'] ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted small">Belum ada data staf/keamanan.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Card 3 Desktop -->
                <div class="col-md-4 mb-3">
                    <div class="card card-pegawai-lux border-0 shadow-sm">
                        <i class="fi fi-br-time-fast bg-wm-icon"></i>
                        <div class="card-header bg-warning text-dark border-0 p-3 position-relative" style="border-radius: 20px 20px 0 0; z-index: 2;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold" style="font-size: 12.5px;"><i class="fi fi-br-clock-three mr-1"></i> Hadir Diluar Jadwal</span>
                                <span class="badge badge-dark font-weight-bold"><?= count($data_card_luar_jadwal) ?> Orang</span>
                            </div>
                        </div>
                        <div class="card-body p-3 position-relative" style="max-height: 250px; overflow-y: auto; z-index: 2;">
                            <?php if (!empty($data_card_luar_jadwal)): ?>
                                <?php foreach ($data_card_luar_jadwal as $lj_d): ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 mb-2" style="background: #F8FAFC; border-radius: 10px; border: 1px solid #EDF2F7;">
                                        <div>
                                            <div class="font-weight-bold" style="font-size: 11.5px; color: #1B2559;">
                                                <i class="fi fi-br-star text-warning mr-1" style="font-size: 11px;"></i><?= htmlspecialchars($lj_d['nama']) ?>
                                            </div>
                                            <small class="text-muted" style="font-size: 10px;">Jam Masuk: <?= $lj_d['jam_masuk'] ?></small>
                                        </div>
                                        <span class="badge badge-success" style="font-size: 9px; padding: 4px 8px; border-radius: 6px; font-weight:800; display:inline-flex; align-items:center; gap:4px;">
                                            <i class="fi fi-br-badge-check"></i> HADIR
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-3 text-muted small" style="font-size: 10px;">
                                    <i class="fi fi-br-calendar-check d-block mb-1" style="font-size: 20px; opacity: 0.3;"></i>
                                    Nihil (Tidak ada pegawai tap diluar jadwal).
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- 📱 MOBILE BOTTOM NAV (SAMA PERSIS DENGAN HALAMAN PELANGGARAN) -->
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
    <script>
        function updateClock() {
            const now = new Date();
            const el = document.getElementById('clock');
            if (el) {
                el.textContent = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                }).replace(/\./g, ':');
            }
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>

</html>