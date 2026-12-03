<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// 1. PROTEKSI LOGIN PETUGAS
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// Ambil list ID kelas untuk rotasi otomatis
$q_list = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
$list_id = [];
while ($row = mysqli_fetch_assoc($q_list)) {
    $list_id[] = [
        'id'   => $row['id_kelas'],
        'nama' => $row['nama_kelas']
    ];
}
$json_id_kelas = json_encode($list_id);
$current_page  = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enterprise Monitoring System | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-blue: #3b82f6;
            --bg-body: #F8FAFD;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-body);
            color: #1E293B;
            height: 100vh;
            margin: 0;
            overflow-x: hidden;
            font-size: 13px;
        }

        /* 🟢 MENCEGAH BACKGROUND MENJADI HITAM SAAT FULLSCREEN */
        :fullscreen,
        #fs-target:fullscreen,
        :-webkit-full-screen,
        #fs-target:-webkit-full-screen,
        :-moz-full-screen,
        #fs-target:-moz-full-screen {
            background-color: #F8FAFD !important;
            width: 100vw !important;
            height: 100vh !important;
            overflow-y: auto !important;
        }

        .main-wrapper {
            display: flex;
            width: 100%;
            height: 100vh;
            background-color: var(--bg-body);
        }

        /* HIDE SIDEBAR UNTUK FOKUS MONITORING */
        #sidebar-wrapper {
            display: none !important;
        }

        .main-content-monitor {
            flex-grow: 1;
            padding: 20px 25px;
            width: 100%;
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        /* TOP CONTROL BAR PUTIH BERSIH */
        .monitor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 16px 22px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            margin-bottom: 20px;
        }

        .monitor-title {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
            color: #1B2559;
        }

        /* TOMBOL CONTROL DENGAN GRADASI IKON MEWAH WARNA-WARNI */
        .ctrl-btn {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: none;
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: all 0.25s ease-in-out;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .ctrl-btn:hover {
            transform: translateY(-2px) scale(1.05);
            filter: brightness(1.1);
            color: white;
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

        /* PALET GRADASI MEWAH PPOB UNTUK IKON */
        .badge-grad-blue {
            background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        }

        .badge-grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .badge-grad-orange {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        }

        .badge-grad-purple {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        }

        .badge-grad-red {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        }

        #ajax-container {
            flex-grow: 1;
            transition: opacity 0.4s ease-in-out;
            min-height: 400px;
        }

        /* PROGRESS BAR TOP MEWAH */
        .progress-holder {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: #e2e8f0;
            z-index: 9999;
        }

        #bar-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #3b82f6, #10b981, #ff9100);
            transition: width 0.1s linear;
        }

        /* BADGE LIVE MONITORING */
        .badge-live {
            background: #fef2f2;
            color: #ef4444;
            border: 1px solid #fecaca;
            padding: 6px 12px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .dot-pulse {
            width: 8px;
            height: 8px;
            background-color: #ef4444;
            border-radius: 50%;
            display: inline-block;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }

            70% {
                transform: scale(1);
                box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
            }

            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }

        /* 📱 BOTTOM NAV MOBILE (KONSISTEN DENGAN HALAMAN PELANGGARAN) */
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

            .main-content-monitor {
                padding: 15px !important;
            }

            .monitor-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .monitor-header .ctrl-group {
                width: 100%;
                justify-content: space-between;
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

    <!-- BAR INDIKATOR WAKTU SLIDE -->
    <div class="progress-holder">
        <div id="bar-fill"></div>
    </div>

    <div class="main-wrapper" id="fs-target">
        <div class="main-content-monitor">

            <!-- HEADER KONTROL MONITORING (PUTIH & IKON WARNA-WARNI) -->
            <div class="monitor-header">
                <div class="d-flex align-items-center">
                    <div class="mr-3 p-2 bg-light rounded-lg text-primary shadow-sm" style="border-radius: 14px !important;">
                        <i class="fi fi-br-tv" style="font-size: 20px;"></i>
                    </div>
                    <div>
                        <h2 class="monitor-title">TV Display <span class="text-primary">Monitoring</span></h2>
                        <div class="small text-muted font-weight-bold mt-1" id="kelas-label">
                            Memuat data kelas...
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center ctrl-group" style="gap: 10px;">
                    <span class="badge-live mr-1">
                        <span class="dot-pulse"></span> LIVE ROTATION
                    </span>

                    <!-- TOMBOL KONTROL IKON DENGAN WARNA-WARNI MEWAH -->
                    <div class="d-flex" style="gap: 6px;">
                        <button class="ctrl-btn badge-grad-blue" onclick="prevSlide()" title="Kelas Sebelumnya">
                            <i class="fi fi-br-angle-left"></i>
                        </button>
                        <button class="ctrl-btn badge-grad-green" id="btn-play-pause" onclick="togglePause()" title="Jeda/Lanjutkan">
                            <i class="fi fi-br-pause" id="ic-play-pause"></i>
                        </button>
                        <button class="ctrl-btn badge-grad-orange" onclick="nextSlide()" title="Kelas Selanjutnya">
                            <i class="fi fi-br-angle-right"></i>
                        </button>
                        <button class="ctrl-btn badge-grad-purple" onclick="toggleFull()" title="Fullscreen TV">
                            <i class="fi fi-br-expand"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- CONTAINER AJAX DATA KELAS -->
            <main id="ajax-container"></main>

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

    <script>
        const kelasData = <?= $json_id_kelas ?>;
        let currentIdx = 0;
        const slideTime = 15000; // 15 Detik Rotasi
        let isPaused = false;
        let start = Date.now();
        let animationFrameId = null;

        function loadContent() {
            if (kelasData.length === 0) {
                $('#ajax-container').html('<div class="bg-white rounded-lg text-center p-5 border shadow-sm">Belum ada data kelas tersedia.</div>');
                return;
            }

            const activeKelas = kelasData[currentIdx];
            $('#kelas-label').html('<i class="fi fi-br-school mr-1 text-primary"></i> Kelas: <b class="text-dark">' + activeKelas.nama + '</b> (' + (currentIdx + 1) + '/' + kelasData.length + ')');

            $('#ajax-container').css('opacity', '0');

            setTimeout(() => {
                $('#ajax-container').load('ambil_data.php?id_kelas=' + activeKelas.id, function(response, status) {
                    if (status === "error") {
                        $('#ajax-container').html('<div class="alert alert-danger text-center">Gagal memuat data absensi kelas.</div>');
                    }
                    $('#ajax-container').css('opacity', '1');
                });
            }, 300);
        }

        function loop() {
            if (!isPaused) {
                let elapsed = Date.now() - start;
                let progressPercent = (elapsed / slideTime) * 100;
                $('#bar-fill').css('width', progressPercent + '%');

                if (elapsed >= slideTime) {
                    currentIdx = (currentIdx + 1) % kelasData.length;
                    start = Date.now();
                    loadContent();
                }
            }
            animationFrameId = requestAnimationFrame(loop);
        }

        function togglePause() {
            isPaused = !isPaused;
            if (isPaused) {
                $('#ic-play-pause').removeClass('fi-br-pause').addClass('fi-br-play');
                $('#btn-play-pause').attr('title', 'Lanjutkan');
            } else {
                start = Date.now() - (($('#bar-fill').width() / $('.progress-holder').width()) * slideTime);
                $('#ic-play-pause').removeClass('fi-br-play').addClass('fi-br-pause');
                $('#btn-play-pause').attr('title', 'Jeda');
            }
        }

        function nextSlide() {
            currentIdx = (currentIdx + 1) % kelasData.length;
            start = Date.now();
            loadContent();
        }

        function prevSlide() {
            currentIdx = (currentIdx - 1 + kelasData.length) % kelasData.length;
            start = Date.now();
            loadContent();
        }

        function toggleFull() {
            const el = document.getElementById("fs-target");
            if (!document.fullscreenElement) {
                if (el.requestFullscreen) el.requestFullscreen();
                else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
            } else {
                if (document.exitFullscreen) document.exitFullscreen();
            }
        }

        $(document).ready(() => {
            loadContent();
            loop();
        });
    </script>
</body>

</html>