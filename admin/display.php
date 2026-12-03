<?php
// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../includes/config.php';

/** @var mysqli $conn */
$conn = isset($koneksi) ? $koneksi : $conn;

// Set timezone agar sinkron
date_default_timezone_set('Asia/Jakarta');
$tgl_skrg      = date('Y-m-d');
$jam_skrg      = date('H:i:s');
$hari_ini_indo = strtoupper(['MINGGU', 'SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'][date('w')]);
$bulan_indo    = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tanggal_indo  = date('d') . ' ' . $bulan_indo[(int)date('n')] . ' ' . date('Y');

// 1. QUERY JADWAL HARI INI (AMAN DARI PERBEDAAN NAMA KOLOM RELASI)
$jadwal_list = [];
$sql_jadwal  = "SELECT j.*, m.nama_mapel, g.nama AS nama_guru, g.foto, r.nama_ruangan
                FROM jadwal j
                LEFT JOIN mapel m ON j.id_mapel = m.id_mapel
                LEFT JOIN guru g ON j.id_guru = g.id_guru
                LEFT JOIN ruangan r ON j.id_ruangan = r.id_ruangan
                WHERE UPPER(TRIM(j.hari)) = '$hari_ini_indo'
                ORDER BY j.jam_mulai ASC";
$query_jadwal = @mysqli_query($conn, $sql_jadwal);

// Fallback jika struktur tabel memakai kolom id standar (id, ruangan, dll.)
if (!$query_jadwal) {
    $sql_jadwal_alt = "SELECT j.*, m.nama_mapel, g.nama AS nama_guru, g.foto
                       FROM jadwal j
                       LEFT JOIN mapel m ON j.id_mapel = m.id
                       LEFT JOIN guru g ON m.id_guru = g.id
                       WHERE UPPER(TRIM(j.hari)) = '$hari_ini_indo'
                       ORDER BY j.jam_mulai ASC";
    $query_jadwal = @mysqli_query($conn, $sql_jadwal_alt);
}

if ($query_jadwal && mysqli_num_rows($query_jadwal) > 0) {
    while ($j = mysqli_fetch_assoc($query_jadwal)) {
        $jadwal_list[] = $j;
    }
}

// 2. QUERY ABSENSI & STATISTIK REAL-TIME
$total_siswa = 0;
$q_total_siswa = @mysqli_query($conn, "SELECT COUNT(*) AS total FROM siswa WHERE status IS NULL OR LOWER(TRIM(status)) != 'alumni'");
if ($q_total_siswa) {
    $row_siswa   = mysqli_fetch_assoc($q_total_siswa);
    $total_siswa = (int)($row_siswa['total'] ?? 0);
}

$total_hadir = 0;
$q_hadir = @mysqli_query($conn, "SELECT COUNT(*) AS jml FROM absensi_siswa WHERE tanggal = '$tgl_skrg' AND LOWER(TRIM(status)) IN ('masuk', 'hadir')");
if ($q_hadir) {
    $row_hadir   = mysqli_fetch_assoc($q_hadir);
    $total_hadir = (int)($row_hadir['jml'] ?? 0);
}

$persentase = ($total_siswa > 0) ? round(($total_hadir / $total_siswa) * 100, 1) : 0;

// 3. QUERY MEDIA UTAMA (SLIDESHOW)
$slides_utama = [];
$sql_utama    = @mysqli_query($conn, "SELECT * FROM info_utama WHERE is_active = 1 ORDER BY id DESC");
if ($sql_utama && mysqli_num_rows($sql_utama) > 0) {
    while ($sl = mysqli_fetch_assoc($sql_utama)) {
        $slides_utama[] = $sl;
    }
}

// 4. QUERY RUNNING TEXT
$sql_running  = @mysqli_query($conn, "SELECT pesan FROM running_text WHERE LOWER(TRIM(status)) = 'aktif' LIMIT 1");
$running      = $sql_running ? mysqli_fetch_assoc($sql_running) : null;
$teks_berjalan = !empty($running['pesan']) ? $running['pesan'] : 'Selamat Datang di Sistem Informasi Digital Terintegrasi — Disiplin, Berprestasi, dan Berakhlak Mulia.';

// 5. QUERY SIDEBAR WIDGET
$widgets_sidebar = [];
$sql_sidebar     = @mysqli_query($conn, "SELECT * FROM info_sidebar ORDER BY id DESC LIMIT 4");
if ($sql_sidebar && mysqli_num_rows($sql_sidebar) > 0) {
    while ($sd = mysqli_fetch_assoc($sql_sidebar)) {
        $widgets_sidebar[] = $sd;
    }
}

// 6. QUERY SETTING SEKOLAH
$sql_setting = @mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$set         = $sql_setting ? mysqli_fetch_assoc($sql_setting) : [];

$nama_skl  = !empty($set['nama_sekolah']) ? $set['nama_sekolah'] : 'SISTEM INFORMASI SEKOLAH';
$file_logo = $set['logo_sekolah'] ?? '';
$npsn_skl  = !empty($set['npsn']) ? $set['npsn'] : '-';
$ta_skl    = !empty($set['tahun_ajaran']) ? $set['tahun_ajaran'] : date('Y') . '/' . (date('Y') + 1);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DISPLAY INFORMASI | <?= htmlspecialchars($nama_skl) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css" rel="stylesheet">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <style>
        :root {
            --ui-navy: #0F172A;
            --ui-navy-mid: #1E293B;
            --ui-blue: #2563EB;
            --ui-cyan: #06B6D4;
            --ui-green: #10B981;
            --ui-gold: #F59E0B;
            --ui-gold-bright: #FBBF24;
            --ui-bg: #EEF2F9;
            --ui-white: #FFFFFF;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--ui-bg);
            font-family: 'Plus Jakarta Sans', sans-serif;
            height: 100vh;
            overflow: hidden;
            margin: 0;
            padding: 14px;
            color: #1E293B;
        }

        .main-wrapper {
            display: grid;
            grid-template-columns: 330px 1fr 330px;
            grid-template-rows: 84px 1fr 112px 52px;
            height: calc(100vh - 28px);
            gap: 16px;
        }

        /* HEADER */
        header {
            grid-column: span 3;
            background: var(--ui-white);
            border-radius: 18px;
            display: flex;
            align-items: stretch;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            border-bottom: 4px solid var(--ui-gold);
        }

        .h-logo {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            color: white;
            padding: 0 22px;
            display: flex;
            align-items: center;
            gap: 14px;
            width: 380px;
            flex-shrink: 0;
        }

        .logo-frame {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.1);
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .h-title {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 0 15px;
        }

        .h-meta {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            padding: 0 24px;
            display: flex;
            align-items: center;
            width: 340px;
            justify-content: flex-end;
            flex-shrink: 0;
        }

        /* SIDEBAR PANEL */
        .sidebar-panel {
            grid-row: 2 / 4;
            background: var(--ui-white);
            border-radius: 20px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
            border-top: 5px solid var(--ui-blue);
            overflow: hidden;
        }

        .sidebar-panel.right-panel {
            border-top-color: var(--ui-gold);
        }

        .panel-header {
            font-weight: 800;
            font-size: 0.82rem;
            color: var(--ui-navy);
            margin-bottom: 14px;
            border-bottom: 1.5px dashed #E2E8F0;
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            flex-shrink: 0;
        }

        .badge-icon-head {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 12px;
        }

        /* JADWAL AUTO-SCROLL AREA */
        .jadwal-scroll-wrap {
            flex: 1;
            overflow: hidden;
            position: relative;
        }

        .jadwal-item {
            background: #F8FAFC;
            border-radius: 14px;
            padding: 12px 14px;
            margin-bottom: 11px;
            border: 1px solid #E2E8F0;
            border-left: 5px solid #3B82F6;
            transition: all 0.3s ease;
        }

        .jadwal-item.active-now {
            background: #FFFBEB;
            border-color: #FDE68A;
            border-left: 5px solid #F59E0B;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.14);
        }

        .jadwal-item.done {
            opacity: 0.65;
            border-left-color: #94A3B8;
        }

        /* MEDIA CENTER */
        .video-box {
            grid-row: 2 / 3;
            border-radius: 22px;
            overflow: hidden;
            border: 3px solid #FFFFFF;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
            background: #0F172A;
            position: relative;
        }

        .text-slide-card {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 55%, #0284C7 100%);
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 45px 60px;
            position: relative;
        }

        .text-slide-card::before {
            content: '';
            position: absolute;
            width: 340px;
            height: 340px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            top: -90px;
            right: -90px;
        }

        .slide-caption-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.92) 0%, rgba(15, 23, 42, 0.55) 65%, transparent 100%);
            color: #FFFFFF;
            padding: 28px 26px 18px 26px;
        }

        /* WIDGET CARD KANAN */
        .widget-card {
            background: #F8FAFC;
            border-radius: 16px;
            padding: 13px 15px;
            display: flex;
            align-items: center;
            gap: 13px;
            border: 1px solid #E2E8F0;
            border-left: 5px solid #3B82F6;
            margin-bottom: 12px;
        }

        /* BOTTOM STATISTIC CARDS */
        .bottom-grid {
            grid-column: 2 / 3;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .stat-card-bottom {
            background: var(--ui-white);
            border-radius: 18px;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
            border: 1px solid #E2E8F0;
        }

        .stat-icon-box {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 22px;
            flex-shrink: 0;
        }

        /* FOOTER RUNNING TEXT */
        footer {
            grid-column: span 3;
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            border-radius: 14px;
            display: flex;
            align-items: center;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
        }

        .foot-label {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: #FFFFFF;
            padding: 0 22px;
            height: 100%;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 800;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            flex-shrink: 0;
        }

        #clock {
            font-size: 2.1rem;
            font-weight: 800;
            color: var(--ui-gold-bright);
            letter-spacing: 1px;
            line-height: 1;
        }

        .blink {
            animation: blinker 1.4s linear infinite;
        }

        @keyframes blinker {
            50% {
                opacity: 0.35;
            }
        }
    </style>
</head>

<body>
    <div class="main-wrapper">
        <!-- HEADER -->
        <header>
            <div class="h-logo">
                <?php
                $path1 = "../uploads/" . $file_logo;
                $path2 = "uploads/" . $file_logo;
                $path3 = "../assets/img/" . $file_logo;
                $avatar_fallback = "https://ui-avatars.com/api/?name=" . urlencode($nama_skl) . "&background=F59E0B&color=0F172A&bold=true&size=128";
                ?>
                <div class="logo-frame">
                    <?php if (!empty($file_logo)): ?>
                        <img src="<?= htmlspecialchars($path1) ?>"
                            style="max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px;"
                            onerror="this.onerror=null; this.src='<?= htmlspecialchars($path2) ?>'; this.onerror=function(){this.src='<?= htmlspecialchars($path3) ?>'; this.onerror=function(){this.src='<?= $avatar_fallback ?>';};};">
                    <?php else: ?>
                        <img src="<?= $avatar_fallback ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                    <?php endif; ?>
                </div>

                <div style="line-height: 1.25; overflow: hidden;">
                    <div style="font-size: 0.92rem; font-weight: 800; text-transform: uppercase; color: #FFFFFF; letter-spacing: 0.3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        <?= htmlspecialchars($nama_skl) ?>
                    </div>
                    <div style="font-size: 0.68rem; color: var(--ui-gold-bright); font-weight: 700; margin-top: 2px;">
                        NPSN: <?= htmlspecialchars($npsn_skl) ?> • TA <?= htmlspecialchars($ta_skl) ?>
                    </div>
                </div>
            </div>

            <div class="h-title">
                <span style="font-size: 0.68rem; font-weight: 800; color: #2563EB; letter-spacing: 1.5px; text-transform: uppercase;">
                    <i class="fi fi-rr-signal-alt-2"></i> LIVE INFORMATION BOARD
                </span>
                <div style="font-size: 1.05rem; font-weight: 800; color: #0F172A; letter-spacing: 0.3px;">
                    SISTEM INFORMASI DIGITAL SEKOLAH
                </div>
            </div>

            <div class="h-meta">
                <div id="clock">00:00:00</div>
                <div class="ms-3 text-end" style="border-left: 1.5px solid rgba(255,255,255,0.18); padding-left: 14px;">
                    <div style="font-size: 0.8rem; font-weight: 800; color: var(--ui-gold-bright);"><?= $hari_ini_indo ?></div>
                    <div style="font-size: 0.7rem; color: #E2E8F0; font-weight: 600;"><?= $tanggal_indo ?></div>
                </div>
            </div>
        </header>

        <!-- SIDEBAR KIRI: JADWAL PELAJARAN -->
        <aside class="sidebar-panel">
            <div class="panel-header">
                <span class="d-flex align-items-center gap-2">
                    <span class="badge-icon-head" style="background: linear-gradient(135deg, #3B82F6, #1D4ED8);"><i class="fi fi-rr-calendar-clock"></i></span>
                    Jadwal Hari Ini
                </span>
                <span class="badge rounded-pill" style="background: #EFF6FF; color: #2563EB; font-size: 0.65rem; font-weight: 800;">
                    <?= count($jadwal_list) ?> SESI
                </span>
            </div>

            <div class="jadwal-scroll-wrap" id="jadwalContainer">
                <div id="jadwalTrack">
                    <?php if (!empty($jadwal_list)): ?>
                        <?php foreach ($jadwal_list as $j):
                            $mulai   = $j['jam_mulai'] ?? '00:00:00';
                            $selesai = $j['jam_selesai'] ?? '00:00:00';
                            $is_now  = ($jam_skrg >= $mulai && $jam_skrg <= $selesai);
                            $is_done = ($jam_skrg > $selesai);

                            $status_cls   = $is_now ? 'active-now' : ($is_done ? 'done' : '');
                            $badge_bg     = $is_now ? 'background: linear-gradient(135deg, #10B981, #059669); color: #fff;' : ($is_done ? 'background: #E2E8F0; color: #64748B;' : 'background: #EFF6FF; color: #2563EB;');
                            $status_label = $is_now ? 'BERLANGSUNG' : ($is_done ? 'SELESAI' : 'AKAN DATANG');
                            $ruang_label  = $j['nama_ruangan'] ?? ($j['ruangan'] ?? '-');
                            $guru_nama    = $j['nama_guru'] ?? 'Guru Pengampu';
                            $guru_foto    = !empty($j['foto']) ? "../assets/img/guru/" . $j['foto'] : "";
                            $guru_avatar  = "https://ui-avatars.com/api/?name=" . urlencode($guru_nama) . "&background=3B82F6&color=ffffff&bold=true";
                        ?>
                            <div class="jadwal-item <?= $status_cls ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge rounded-pill <?= $is_now ? 'blink' : '' ?>" style="<?= $badge_bg ?> font-size: 0.6rem; font-weight: 800; padding: 4px 9px;">
                                        <?= $status_label ?>
                                    </span>
                                    <span class="fw-bold text-muted" style="font-size: 0.68rem;">
                                        <i class="fi fi-rr-door-open"></i> <?= htmlspecialchars($ruang_label) ?>
                                    </span>
                                </div>
                                <div class="fw-800 text-dark text-uppercase my-1" style="font-size: 0.84rem; line-height: 1.25;">
                                    <?= htmlspecialchars($j['nama_mapel'] ?? 'Mata Pelajaran') ?>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-2 pt-2" style="border-top: 1px solid #E2E8F0;">
                                    <div class="d-flex align-items-center gap-2" style="overflow: hidden;">
                                        <img src="<?= !empty($guru_foto) ? htmlspecialchars($guru_foto) : $guru_avatar ?>"
                                            style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover; flex-shrink: 0;"
                                            onerror="this.onerror=null; this.src='<?= $guru_avatar ?>';">
                                        <span class="fw-bold text-muted text-truncate" style="font-size: 0.68rem;">
                                            <?= htmlspecialchars($guru_nama) ?>
                                        </span>
                                    </div>
                                    <span class="fw-800" style="font-size: 0.7rem; color: #2563EB; flex-shrink: 0;">
                                        <i class="fi fi-rr-clock"></i> <?= substr($mulai, 0, 5) ?>-<?= substr($selesai, 0, 5) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fi fi-rr-calendar-lines" style="font-size: 2rem; opacity: 0.4;"></i>
                            <div class="fw-bold small mt-2">Tidak ada jadwal pelajaran untuk hari <?= $hari_ini_indo ?>.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <!-- TENGAH: SLIDESHOW MEDIA UTAMA -->
        <div class="video-box">
            <div class="swiper mySwiper" style="height: 100%;">
                <div class="swiper-wrapper">
                    <?php if (!empty($slides_utama)): ?>
                        <?php foreach ($slides_utama as $slide):
                            $tipe      = strtolower(trim($slide['tipe_media'] ?? 'teks'));
                            $durasi_ms = max(3, (int)($slide['durasi'] ?? 15)) * 1000;
                            $media_url = $slide['url_media'] ?? ($slide['file_media'] ?? '');
                        ?>
                            <div class="swiper-slide" data-swiper-autoplay="<?= $durasi_ms ?>">
                                <?php if ($tipe === 'video' && !empty($media_url)): ?>
                                    <video autoplay muted loop playsinline style="width:100%; height:100%; object-fit:cover;">
                                        <source src="../uploads/<?= htmlspecialchars($media_url) ?>" type="video/mp4">
                                    </video>
                                    <?php if (!empty($slide['judul'])): ?>
                                        <div class="slide-caption-overlay">
                                            <h4 class="fw-800 m-0" style="font-size: 1.25rem;"><?= htmlspecialchars($slide['judul']) ?></h4>
                                            <?php if (!empty($slide['isi'])): ?>
                                                <p class="m-0 mt-1 small" style="opacity: 0.85;"><?= htmlspecialchars($slide['isi']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                <?php elseif ($tipe === 'gambar' && !empty($media_url)): ?>
                                    <img src="../uploads/<?= htmlspecialchars($media_url) ?>" style="width:100%; height:100%; object-fit:cover;">
                                    <?php if (!empty($slide['judul'])): ?>
                                        <div class="slide-caption-overlay">
                                            <h4 class="fw-800 m-0" style="font-size: 1.25rem;"><?= htmlspecialchars($slide['judul']) ?></h4>
                                            <?php if (!empty($slide['isi'])): ?>
                                                <p class="m-0 mt-1 small" style="opacity: 0.85;"><?= htmlspecialchars($slide['isi']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                <?php else: ?>
                                    <!-- SLIDE TEKS PENGUMUMAN -->
                                    <div class="text-slide-card">
                                        <span class="badge rounded-pill mb-3 px-3 py-2" style="background: rgba(255,255,255,0.15); color: #FBBF24; font-size: 0.72rem; font-weight: 800; letter-spacing: 1px;">
                                            <i class="fi fi-rr-megaphone me-1"></i> PENGUMUMAN SEKOLAH
                                        </span>
                                        <h2 class="fw-800 mb-3" style="font-size: 2rem; line-height: 1.25; max-width: 780px;">
                                            <?= htmlspecialchars($slide['judul'] ?? 'Informasi Sekolah') ?>
                                        </h2>
                                        <p class="mb-0" style="font-size: 1.05rem; opacity: 0.9; line-height: 1.6; max-width: 720px;">
                                            <?= nl2br(htmlspecialchars($slide['isi'] ?? '')) ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="swiper-slide" data-swiper-autoplay="8000">
                            <div class="text-slide-card">
                                <span class="badge rounded-pill mb-3 px-3 py-2" style="background: rgba(255,255,255,0.15); color: #FBBF24; font-size: 0.72rem; font-weight: 800; letter-spacing: 1px;">
                                    PORTAL INFORMASI DIGITAL
                                </span>
                                <h2 class="fw-800 mb-2" style="font-size: 2rem;">Selamat Datang di <?= htmlspecialchars($nama_skl) ?></h2>
                                <p class="mb-0" style="font-size: 1rem; opacity: 0.88;">Tahun Ajaran <?= htmlspecialchars($ta_skl) ?> • Mewujudkan Generasi Unggul & Berkarakter</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="swiper-pagination"></div>
            </div>
        </div>

        <!-- SIDEBAR KANAN: INFO & AGENDA SEKOLAH -->
        <aside class="sidebar-panel right-panel">
            <div class="panel-header">
                <span class="d-flex align-items-center gap-2">
                    <span class="badge-icon-head" style="background: linear-gradient(135deg, #F59E0B, #D97706);"><i class="fi fi-rr-info"></i></span>
                    Info & Agenda Sekolah
                </span>
                <span class="badge rounded-pill" style="background: #FFFBEB; color: #D97706; font-size: 0.65rem; font-weight: 800;">
                    INFO
                </span>
            </div>

            <div style="flex: 1; overflow: hidden;">
                <?php if (!empty($widgets_sidebar)): ?>
                    <?php foreach ($widgets_sidebar as $side):
                        $bg_widget = !empty($side['warna_bg']) ? $side['warna_bg'] : '#3B82F6';
                        $ic_widget = !empty($side['icon']) ? $side['icon'] : 'mdi-star';
                    ?>
                        <div class="widget-card" style="border-left-color: <?= htmlspecialchars($bg_widget) ?>;">
                            <div style="width: 42px; height: 42px; border-radius: 12px; background: <?= htmlspecialchars($bg_widget) ?>; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;">
                                <i class="mdi <?= htmlspecialchars($ic_widget) ?>"></i>
                            </div>
                            <div style="overflow: hidden;">
                                <div class="fw-800 text-uppercase" style="font-size: 0.68rem; color: <?= htmlspecialchars($bg_widget) ?>; letter-spacing: 0.4px;">
                                    <?= htmlspecialchars($side['label']) ?>
                                </div>
                                <div class="fw-bold text-dark" style="font-size: 0.92rem; line-height: 1.3;">
                                    <?= htmlspecialchars($side['value']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fi fi-rr-bullhorn" style="font-size: 2rem; opacity: 0.4;"></i>
                        <div class="fw-bold small mt-2">Belum ada informasi tambahan.</div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mt-auto p-3 rounded-4 text-white d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #0F172A, #1E293B); border-right: 4px solid var(--ui-gold);">
                <div class="d-flex align-items-center gap-2">
                    <i class="fi fi-rr-shield-check" style="color: var(--ui-gold-bright); font-size: 16px;"></i>
                    <span style="font-size: 0.72rem; font-weight: 800; letter-spacing: 0.5px;">SYSTEM ONLINE</span>
                </div>
                <span class="badge rounded-pill" style="background: rgba(16, 185, 129, 0.2); color: #34D399; font-size: 0.62rem;">SYNCED</span>
            </div>
        </aside>

        <!-- STATISTIK PRESENSI BAWAH -->
        <div class="bottom-grid">
            <div class="stat-card-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box" style="background: linear-gradient(135deg, #3B82F6, #1D4ED8);">
                        <i class="fi fi-rr-users-alt"></i>
                    </div>
                    <div>
                        <div class="fw-800 text-uppercase" style="font-size: 0.68rem; color: #64748B; letter-spacing: 0.4px;">Kehadiran Siswa Hari Ini</div>
                        <div class="fw-800 text-dark" style="font-size: 1.35rem; line-height: 1.15;">
                            <?= number_format($total_hadir) ?> <span style="font-size: 0.9rem; color: #94A3B8; font-weight: 700;">/ <?= number_format($total_siswa) ?> Siswa</span>
                        </div>
                    </div>
                </div>
                <span class="badge rounded-pill" style="background: #EFF6FF; color: #2563EB; font-size: 0.65rem; font-weight: 800; padding: 5px 10px;">
                    REAL-TIME
                </span>
            </div>

            <div class="stat-card-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box" style="background: linear-gradient(135deg, #10B981, #059669);">
                        <i class="fi fi-rr-chart-pie-alt"></i>
                    </div>
                    <div>
                        <div class="fw-800 text-uppercase" style="font-size: 0.68rem; color: #64748B; letter-spacing: 0.4px;">Persentase Presensi</div>
                        <div class="fw-800 text-dark" style="font-size: 1.35rem; line-height: 1.15;">
                            <?= $persentase ?>%
                        </div>
                    </div>
                </div>
                <span class="badge rounded-pill blink" style="background: #ECFDF5; color: #059669; font-size: 0.65rem; font-weight: 800; padding: 5px 10px;">
                    ● LIVE
                </span>
            </div>
        </div>

        <!-- FOOTER RUNNING TEXT -->
        <footer>
            <div class="foot-label">
                <i class="fi fi-rr-megaphone"></i> INFO TERKINI
            </div>
            <marquee class="text-white fw-bold px-3" style="font-size: 0.92rem; letter-spacing: 0.3px;" scrollamount="6">
                <?= htmlspecialchars($teks_berjalan) ?>
            </marquee>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        // JAM REAL-TIME
        function updateClock() {
            const now = new Date();
            const h = now.getHours().toString().padStart(2, '0');
            const m = now.getMinutes().toString().padStart(2, '0');
            const s = now.getSeconds().toString().padStart(2, '0');
            document.getElementById('clock').innerText = h + ":" + m + ":" + s;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // SWIPER SLIDESHOW DENGAN DURASI DINAMIS PER SLIDE
        const swiper = new Swiper(".mySwiper", {
            loop: true,
            autoplay: {
                delay: 8000,
                disableOnInteraction: false
            },
            effect: "fade",
            fadeEffect: {
                crossFade: true
            },
            pagination: {
                el: ".swiper-pagination",
                clickable: true
            }
        });

        // AUTO-SCROLL JADWAL JIKA KONTEN MELEBIHI TINGGI PANEL
        document.addEventListener("DOMContentLoaded", () => {
            const container = document.getElementById('jadwalContainer');
            const track = document.getElementById('jadwalTrack');
            if (container && track && track.scrollHeight > container.clientHeight) {
                let pos = 0;
                let dir = 1;
                setInterval(() => {
                    const maxScroll = track.scrollHeight - container.clientHeight;
                    pos += dir * 0.6;
                    if (pos >= maxScroll) {
                        pos = maxScroll;
                        dir = -1;
                    } else if (pos <= 0) {
                        pos = 0;
                        dir = 1;
                    }
                    track.style.transform = `translateY(-${pos}px)`;
                }, 40);
            }
        });

        // AUTO REFRESH DATA SETIAP 5 MENIT
        setTimeout(() => {
            location.reload();
        }, 300000);
    </script>
</body>

</html>