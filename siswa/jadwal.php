<?php
session_start();
require_once '../includes/config.php';

// Proteksi login
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);

// 1. AMBIL DATA USER SISWA + NAMA WALI KELAS
$id_user_session = $_SESSION['id_user'];
$stmt_siswa = mysqli_prepare($conn, "
    SELECT s.id, s.nis, s.nama, s.id_kelas, k.nama_kelas, k.wali_kelas, g.nama AS nama_wali
    FROM siswa s 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
    LEFT JOIN guru g ON (
        TRIM(k.wali_kelas) = CAST(g.id AS CHAR) OR 
        TRIM(k.wali_kelas) = TRIM(CAST(g.nip AS CHAR))
    )
    WHERE s.id = ?
");
mysqli_stmt_bind_param($stmt_siswa, "i", $id_user_session);
mysqli_stmt_execute($stmt_siswa);
$res_siswa = mysqli_stmt_get_result($stmt_siswa);
$d_siswa = mysqli_fetch_assoc($res_siswa);

if (!$d_siswa) {
    die("Data siswa tidak ditemukan.");
}

$id_kelas     = isset($d_siswa['id_kelas']) ? $d_siswa['id_kelas'] : 0;
$nama_lengkap = ucwords(strtolower(trim($d_siswa['nama'])));
$nama_kelas   = isset($d_siswa['nama_kelas']) ? $d_siswa['nama_kelas'] : '-';
$wali_kelas   = !empty($d_siswa['nama_wali'])
    ? $d_siswa['nama_wali']
    : (!empty($d_siswa['wali_kelas']) ? $d_siswa['wali_kelas'] : 'Belum Ditentukan');

// Hitung pesan unread untuk badge bottom nav
$q_unread_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan 
                                     WHERE id_penerima = '$id_user_session' 
                                       AND role_penerima = 'siswa' 
                                       AND status_pesan = 'unread'");
$row_unread_msg   = $q_unread_msg ? mysqli_fetch_assoc($q_unread_msg) : ['total' => 0];
$total_pesan_baru = (int)($row_unread_msg['total'] ?? 0);

// 2. LOGIKA WAKTU & HARI
date_default_timezone_set('Asia/Jakarta');
$daftar_hari   = array('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
$hari_ini_nama = date('l');
$hari_indo_map = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
];
$hari_ini_real = $hari_indo_map[$hari_ini_nama] ?? 'Senin';
$hari_aktif    = isset($_GET['hari']) ? $_GET['hari'] : $hari_ini_real;
if ($hari_aktif == 'Minggu') $hari_aktif = 'Senin';

// 3. AMBIL JADWAL MURNI DARI DATABASE (TERMASUK ISTIRAHAT INPUTAN ADMIN)
$stmt_jadwal = mysqli_prepare($conn, "
    SELECT j.*, m.nama_mapel, g.nama as nama_guru 
    FROM jadwal j 
    LEFT JOIN mapel m ON j.id_mapel = m.id 
    LEFT JOIN guru g ON m.id_guru = g.id 
    WHERE j.id_kelas = ? AND j.hari = ? 
    ORDER BY j.jam_mulai ASC
");
mysqli_stmt_bind_param($stmt_jadwal, "is", $id_kelas, $hari_aktif);
mysqli_stmt_execute($stmt_jadwal);
$res_jadwal = mysqli_stmt_get_result($stmt_jadwal);

$jadwal_list = array();
while ($row = mysqli_fetch_assoc($res_jadwal)) {
    $is_istirahat = (($row['jenis'] ?? 'pelajaran') === 'istirahat');
    $row['is_break'] = $is_istirahat;

    if ($is_istirahat) {
        $row['nama_mapel'] = !empty($row['keterangan']) ? $row['keterangan'] : 'Jam Istirahat';
        $row['nama_guru']  = 'Jeda Kegiatan Belajar';
        $row['ruangan']    = !empty($row['ruangan']) ? $row['ruangan'] : 'Area Sekolah';
    } else {
        $row['nama_mapel'] = $row['nama_mapel'] ?? '-';
        $row['nama_guru']  = $row['nama_guru'] ?? 'Belum Diatur';
        $row['ruangan']    = !empty($row['ruangan']) ? $row['ruangan'] : 'Ruang Kelas';
    }

    $jadwal_list[] = $row;
}

include '../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Pelajaran | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #3B82F6;
            --bg-body: #F4F7FE;
        }

        body,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        p,
        span,
        a,
        div,
        button,
        input,
        small {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-body);
            color: #1B2559;
            margin: 0;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        i[class^="fi-"],
        i[class*=" fi-"] {
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        /* HEADER BANNER PAKAI FOTO LOKAL */
        .header-photo-banner {
            background-color: #1E293B;
            background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.72) 0%, rgba(15, 23, 42, 0.42) 100%), url('../assets/img/atribut/header-jadwal.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            border-radius: 24px;
            padding: 26px 24px;
            color: white;
            margin-bottom: 22px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
            position: relative;
            overflow: hidden;
        }

        .btn-back-icon-only {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            border: 1px solid rgba(255, 255, 255, 0.28);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* TAB NAVIGASI HARI MEWAH */
        .day-nav-scroll {
            display: flex;
            gap: 8px;
            background: #fff;
            padding: 8px;
            border-radius: 20px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.03);
            border: 1px solid #E2E8F0;
            margin-bottom: 22px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .day-nav-scroll::-webkit-scrollbar {
            display: none;
        }

        .day-item-lux {
            padding: 10px 18px;
            border-radius: 14px;
            color: #64748B;
            font-weight: 700;
            font-size: 12px;
            text-align: center;
            white-space: nowrap;
            transition: all 0.25s ease;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .day-item-lux.active {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: #fff !important;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.3);
        }

        /* CARD JADWAL LUXURY GRADIENT */
        .card-jadwal-luxury {
            border: none;
            border-radius: 22px;
            padding: 20px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            color: white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        .grad-1 {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .grad-2 {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .grad-3 {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        .grad-4 {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        }

        .grad-5 {
            background: linear-gradient(135deg, #EC4899 0%, #BE185D 100%);
        }

        /* CARD JAM ISTIRAHAT / ISHOMA (PUTIH BERSIH) */
        .card-break {
            background: #FFFFFF !important;
            color: #1E293B !important;
            border: 1.5px solid #E2E8F0 !important;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04) !important;
        }

        .card-break.break-live {
            border: 2px solid #10B981 !important;
            box-shadow: 0 10px 28px rgba(16, 185, 129, 0.14) !important;
        }

        .wm-text-card {
            position: absolute;
            right: -10px;
            bottom: -20px;
            font-size: 85px;
            color: rgba(255, 255, 255, 0.15);
            font-weight: 900;
            transform: rotate(-10deg);
            pointer-events: none;
        }

        .card-break .wm-text-card {
            color: rgba(148, 163, 184, 0.14);
        }

        .time-badge-luxury {
            min-width: 85px;
            padding-right: 18px;
            border-right: 1px solid rgba(255, 255, 255, 0.25);
            text-align: center;
            font-weight: 800;
            z-index: 2;
        }

        .card-break .time-badge-luxury {
            border-right: 1px solid #E2E8F0;
            color: #1E293B;
        }

        .info-mapel {
            padding-left: 18px;
            flex-grow: 1;
            z-index: 2;
        }

        .info-mapel h5 {
            font-weight: 800;
            font-size: 16px;
            margin-bottom: 4px;
        }

        .card-break .info-mapel h5 {
            color: #1E293B;
        }

        .meta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            opacity: 0.92;
            font-size: 11px;
            font-weight: 600;
        }

        .card-break .meta-info {
            color: #64748B;
            opacity: 1;
        }

        /* BADGE NOTIFIKASI PESAN */
        .nav-badge-notif {
            position: absolute;
            top: -5px;
            right: -9px;
            background: #EF4444;
            color: #FFFFFF !important;
            font-size: 9px;
            font-weight: 800;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #FFFFFF;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.45);
            line-height: 1;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 992px) {
            body {
                padding-bottom: 80px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 15px !important;
            }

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
                border-radius: 20px 20px 0 0;
                box-shadow: 0 -5px 25px rgba(0, 0, 0, 0.08);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #A3AED0;
                font-size: 10px;
                font-weight: 600;
            }

            .nav-icon-wrap {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .nav-item-mobile i {
                font-size: 19px;
                margin-bottom: 3px;
            }

            .nav-item-mobile[data-nav="home"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #7A52F4;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #FF9100;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #1B2559 !important;
                font-weight: 700;
            }
        }

        @media (min-width: 993px) {
            .bottom-nav {
                display: none !important;
            }
        }

        @keyframes pulse-status {
            0% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.4);
                opacity: 0.5;
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- HEADER BANNER FOTO LOKAL (MOBILE & DESKTOP) -->
        <div class="header-photo-banner">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="badge px-2.5 py-1 font-weight-bold d-inline-flex align-items-center" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); color: #fff; font-size: 9.5px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.25); gap: 5px;">
                    <i class="fi fi-rr-calendar"></i> PORTAL JADWAL SISWA
                </span>

                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="dashboard.php" class="btn-back-icon-only" title="Kembali ke Beranda">
                        <i class="fi fi-rr-arrow-left"></i>
                    </a>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-end justify-content-between" style="gap: 10px;">
                <div>
                    <h4 class="font-weight-bold mb-1 text-white" style="font-size: 21px;">
                        Jadwal Pelajaran Kelas
                    </h4>
                    <p class="mb-0 text-white d-flex align-items-center flex-wrap" style="font-size: 11.5px; opacity: 0.9; gap: 5px;">
                        <i class="fi fi-rr-school"></i> Kelas: <b><?= htmlspecialchars($nama_kelas) ?></b> &bull; Wali Kelas: <b><?= htmlspecialchars($wali_kelas) ?></b>
                    </p>
                </div>

                <div class="d-inline-flex align-items-center text-white px-3 py-1" style="background: #10B981; border-radius: 10px; font-size: 11.5px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35); gap: 6px;">
                    <i class="fi fi-rr-calendar"></i>
                    <span>Hari Ini: <b><?= $hari_ini_real ?>, <?= date('d M Y') ?></b></span>
                </div>
            </div>
        </div>

        <!-- TAB NAVIGASI HARI (SENIN - SABTU) -->
        <div class="day-nav-scroll">
            <?php foreach ($daftar_hari as $h): if ($h == 'Minggu') continue; ?>
                <a href="?hari=<?= $h ?>" class="day-item-lux <?= ($hari_aktif == $h) ? 'active' : '' ?>">
                    <span><?= $h ?></span>
                    <?php if ($h == $hari_ini_real): ?>
                        <small style="font-size: 8px; opacity: 0.85; font-weight: 700; margin-top: 2px;">• HARI INI •</small>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="row">
            <!-- KOLOM UTAMA JADWAL -->
            <div class="col-lg-8">
                <?php if ($hari_aktif == $hari_ini_real): ?>
                    <div class="badge badge-success px-3 py-2 font-weight-bold mb-3 shadow-sm d-inline-flex align-items-center" style="border-radius: 10px; font-size: 11px; gap: 6px;">
                        <i class="fi fi-rr-clock"></i> AGENDA JADWAL HARI INI
                    </div>
                <?php endif; ?>

                <?php if (empty($jadwal_list)): ?>
                    <div class="bg-white p-5 text-center rounded-20 border text-muted small font-weight-bold shadow-sm mb-4">
                        <i class="fi fi-rr-calendar-xmark d-block mb-2 text-primary" style="font-size: 40px;"></i>
                        Tidak ada jadwal pelajaran untuk hari <?= $hari_aktif ?>. Selamat beristirahat!
                    </div>
                <?php else: ?>
                    <?php
                    $color_count  = 1;
                    $current_time = date('H:i:s');

                    foreach ($jadwal_list as $jl):
                        $jam_mulai   = $jl['jam_mulai'];
                        $jam_selesai = $jl['jam_selesai'];
                        $is_break    = !empty($jl['is_break']);

                        $status_text  = "";
                        $status_class = "";
                        $card_style   = "";
                        $is_active    = false;
                        $is_finished  = false;

                        if ($hari_aktif == $hari_ini_real) {
                            if ($current_time > $jam_selesai) {
                                $status_text  = $is_break ? "SELESAI ISTIRAHAT" : "SELESAI";
                                $status_class = $is_break
                                    ? "background: #F1F5F9; color: #64748B; border: 1px solid #E2E8F0;"
                                    : "background: rgba(0,0,0,0.15); color: #fff;";
                                $card_style   = $is_break ? "opacity: 0.75;" : "opacity: 0.65; filter: grayscale(0.6);";
                                $is_finished  = true;
                            } elseif ($current_time >= $jam_mulai && $current_time <= $jam_selesai) {
                                $status_text  = $is_break ? "SEDANG ISTIRAHAT" : "SEDANG BERLANGSUNG";
                                $status_class = $is_break
                                    ? "background: #ECFDF5; color: #059669; font-weight: 800; border: 1px solid #A7F3D0;"
                                    : "background: #fff; color: #10B981; font-weight: 800; box-shadow: 0 4px 10px rgba(0,0,0,0.1);";
                                $card_style   = $is_break ? "" : "transform: scale(1.01); box-shadow: 0 12px 25px rgba(0,0,0,0.15); border: 2px solid #fff;";
                                $is_active    = true;
                            } else {
                                $status_text  = $is_break ? "WAKTU ISTIRAHAT" : "AKAN DATANG";
                                $status_class = $is_break
                                    ? "background: #F1F5F9; color: #64748B; border: 1px solid #E2E8F0;"
                                    : "background: rgba(255,255,255,0.22); color: #fff;";
                            }
                        } else {
                            $status_text  = $is_break ? "WAKTU ISTIRAHAT" : "JADWAL";
                            $status_class = $is_break
                                ? "background: #F1F5F9; color: #64748B; border: 1px solid #E2E8F0;"
                                : "background: rgba(255,255,255,0.22); color: #fff;";
                        }

                        $class_color  = "grad-" . ($color_count > 5 ? ($color_count % 5 + 1) : $color_count);
                        $awal         = strtotime($jam_mulai);
                        $akhir        = strtotime($jam_selesai);
                        $durasi_menit = max(0, round(($akhir - $awal) / 60));
                        $jumlah_jp    = !empty($jl['jumlah_jp']) ? (int)$jl['jumlah_jp'] : max(1, round($durasi_menit / 45));

                        if ($is_break) {
                            $class_color = "card-break" . ($is_active ? " break-live" : "");
                            $is_ishoma_label = (stripos($jl['nama_mapel'], 'ishoma') !== false || stripos($jl['nama_mapel'], 'dzuhur') !== false);
                            $wm_label = $is_ishoma_label ? 'ISHOMA' : 'BREAK';
                            $pill_jp_style = "background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0;";
                        } else {
                            $color_count++;
                            $wm_label = $is_finished ? 'DONE' : ($is_active ? 'LIVE' : 'STUDY');
                            $pill_jp_style = "background: rgba(255,255,255,0.2); color: inherit; border: 1px solid rgba(255,255,255,0.3);";
                        }
                    ?>
                        <div class="card-jadwal-luxury <?= $class_color ?>" style="<?= $card_style ?>">
                            <div class="wm-text-card"><?= $wm_label ?></div>

                            <div class="time-badge-luxury">
                                <div style="font-size: 15px;"><?= substr($jam_mulai, 0, 5) ?></div>
                                <div style="font-size: 9px; opacity: 0.7; margin: 1px 0;">s/d</div>
                                <div style="font-size: 15px;"><?= substr($jam_selesai, 0, 5) ?></div>
                            </div>

                            <div class="info-mapel">
                                <div class="d-flex align-items-center mb-1 flex-wrap" style="gap: 8px;">
                                    <span class="badge badge-pill" style="<?= $status_class ?> font-size: 8.5px; padding: 4px 10px; letter-spacing: 0.5px; display: inline-flex; align-items: center;">
                                        <?php if ($is_active): ?>
                                            <span style="width: 6px; height: 6px; background: #10B981; border-radius: 50%; display: inline-block; margin-right: 5px; animation: pulse-status 1s infinite;"></span>
                                        <?php endif; ?>
                                        <?= $status_text ?>
                                    </span>

                                    <span class="badge badge-pill d-inline-flex align-items-center" style="<?= $pill_jp_style ?> font-size: 8.5px; gap: 4px;">
                                        <i class="fi fi-rr-clock"></i>
                                        <?= $is_break ? $durasi_menit . ' Menit' : $jumlah_jp . ' JP' ?>
                                    </span>
                                </div>

                                <h5 style="<?= ($is_finished && !$is_break) ? 'text-decoration: line-through; opacity: 0.8;' : '' ?>">
                                    <?= htmlspecialchars($jl['nama_mapel']) ?>
                                </h5>

                                <div class="meta-info mt-1">
                                    <span class="d-inline-flex align-items-center" style="gap: 5px;">
                                        <i class="fi <?= $is_break ? 'fi-rr-bell' : 'fi-rr-portrait' ?>"></i> <?= htmlspecialchars($jl['nama_guru']) ?>
                                    </span>
                                    <span class="d-inline-flex align-items-center" style="gap: 5px;">
                                        <i class="fi fi-rr-marker"></i> <?= htmlspecialchars($jl['ruangan']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="pr-2 d-none d-sm-block" style="z-index: 2;">
                                <?php if ($is_finished && !$is_break): ?>
                                    <i class="fi fi-rr-check-circle" style="font-size: 34px; opacity: 0.6;"></i>
                                <?php elseif ($is_break): ?>
                                    <i class="fi fi-rr-mug-hot-alt" style="font-size: 34px; color: #94A3B8; opacity: 0.5;"></i>
                                <?php else: ?>
                                    <i class="fi fi-rr-book-alt" style="font-size: 34px; opacity: 0.85;"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- BOTTOM NAVIGATION BAR MOBILE SISWA -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="home">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-home"></i>
            </div>
            <span>Beranda</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar"></i>
            </div>
            <span>Jadwal</span>
        </a>
        <a href="kehadiran.php" class="nav-item-mobile <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>" data-nav="presensi">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar-check" style="font-size: 22px;"></i>
            </div>
            <span>Presensi</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-comments"></i>
                <span id="badgeNavPesan" class="nav-badge-notif" style="<?= $total_pesan_baru > 0 ? '' : 'display:none;' ?>">
                    <?= $total_pesan_baru > 99 ? '99+' : $total_pesan_baru ?>
                </span>
            </div>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-user"></i>
            </div>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cekPesanMasuk() {
            fetch('chat.php?ajax_unread=1')
                .then(res => res.json())
                .then(data => {
                    const jml = parseInt(data.unread) || 0;
                    const el = document.getElementById('badgeNavPesan');
                    if (!el) return;
                    if (jml > 0) {
                        el.innerText = jml > 99 ? '99+' : jml;
                        el.style.display = 'inline-flex';
                    } else {
                        el.style.display = 'none';
                    }
                })
                .catch(() => {});
        }
        setInterval(cekPesanMasuk, 5000);
    </script>
</body>

</html>