<?php
include_once 'includes/config.php';
include_once 'includes/global_data.php';
if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}

// Set timezone agar sinkron dengan jam sekolah
date_default_timezone_set('Asia/Jakarta');
$tgl_skrg = date('Y-m-d');
$jam_skrg = date('H:i:s');
$hari_ini = strtoupper(['MINGGU', 'SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'][date('w')]);

// 1. QUERY AGENDA - Ambil semua jadwal tanpa LIMIT
$sql_agenda = "SELECT j.*, m.nama_mapel, k.nama_kelas 
               FROM jadwal j
               LEFT JOIN mapel m ON j.id_mapel = m.id 
               LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
               WHERE j.hari = '$hari_ini' 
               ORDER BY j.jam_mulai ASC";
$query_agenda = mysqli_query($koneksi, $sql_agenda);

$list_agenda = [];
while ($row_agenda = mysqli_fetch_assoc($query_agenda)) {
    $list_agenda[] = $row_agenda;
}

// 2. QUERY GURU
$sql_guru = "SELECT * FROM guru WHERE status='Aktif' ORDER BY nama ASC";
$query_guru = mysqli_query($koneksi, $sql_guru);
$list_guru = [];
while ($row = mysqli_fetch_assoc($query_guru)) {
    $list_guru[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PREMIUM DISPLAY | <?= $nama_sekolah ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <style>
        :root {
            --ui-navy: #002147;
            --ui-gold: #ffcc00;
            --ui-bg: #f1f5f9;
            --ui-white: #ffffff;
            --ui-accent: #3b82f6;
        }

        body {
            background-color: var(--ui-bg);
            font-family: 'Plus Jakarta Sans', sans-serif;
            height: 100vh;
            overflow: hidden;
            margin: 0;
            padding: 15px;
        }

        .main-wrapper {
            display: grid;
            grid-template-columns: 320px 1fr 320px;
            grid-template-rows: 85px 1fr 140px 55px;
            height: calc(100vh - 30px);
            gap: 20px;
        }

        header {
            grid-column: span 3;
            background: var(--ui-white);
            border-radius: 12px;
            display: flex;
            align-items: stretch;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-bottom: 5px solid var(--ui-gold);
        }

        .h-logo {
            background: var(--ui-navy);
            color: white;
            padding: 0 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            width: 320px;
        }

        .h-title {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.2rem;
            color: var(--ui-navy);
            text-transform: uppercase;
            text-align: center;
        }

        .h-meta {
            background: var(--ui-navy);
            padding: 0 25px;
            display: flex;
            align-items: center;
            width: 320px;
            justify-content: flex-end;
            color: var(--ui-gold);
        }

        .sidebar-panel {
            grid-row: 2 / 4;
            background: var(--ui-white);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
            border-top: 6px solid var(--ui-navy);
            position: relative;
        }

        .panel-header {
            font-weight: 800;
            font-size: 0.8rem;
            color: var(--ui-navy);
            margin-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
        }

        .video-box {
            grid-row: 2 / 3;
            border-radius: 20px;
            overflow: hidden;
            border: 4px solid var(--ui-navy);
            background: #000;
        }

        /* GURU SLIDER */
        .swiper {
            width: 100%;
            height: 100%;
        }

        .teacher-card {
            text-align: center;
            width: 100%;
        }

        .teacher-img {
            width: 140px;
            height: 170px;
            border-radius: 15px;
            object-fit: cover;
            border: 5px solid var(--ui-gold);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            margin-bottom: 10px;
        }

        /* AGENDA MODERN DESIGN */
        .agenda-container {
            height: 420px;
            overflow: hidden;
            position: relative;
        }

        .agenda-slider {
            display: flex;
            flex-direction: column;
            animation: slideUp 25s linear infinite;
        }

        @keyframes slideUp {
            0% {
                transform: translateY(0);
            }

            100% {
                transform: translateY(-50%);
            }
        }

        .agenda-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%);
            border-radius: 16px;
            margin-bottom: 15px;
            padding: 16px;
            border: 1px solid rgba(0, 33, 71, 0.08);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            position: relative;
            overflow: hidden;
        }

        .agenda-card::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 6px;
            background: var(--ui-navy);
        }

        .agenda-card.active-now {
            background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
            border: 1px solid #bbf7d0;
            box-shadow: 0 10px 20px rgba(22, 101, 52, 0.08);
        }

        .agenda-card.active-now::before {
            background: #22c55e;
        }

        .mapel-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: #1e293b;
            line-height: 1.2;
            margin-bottom: 4px;
            display: block;
            text-transform: uppercase;
        }

        .kelas-name {
            font-size: 0.7rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .time-wrapper {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
            padding: 4px 10px;
            background: rgba(0, 33, 71, 0.05);
            border-radius: 8px;
            color: var(--ui-navy);
            font-weight: 800;
            font-size: 0.7rem;
        }

        /* BADGE STATUS */
        .badge-status {
            font-size: 0.55rem;
            padding: 2px 8px;
            border-radius: 50px;
            font-weight: 800;
        }

        .st-now {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .st-soon {
            background: #fef9c3;
            color: #854d0e;
            border: 1px solid #fef08a;
        }

        .st-done {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            opacity: 0.7;
        }

        .blink {
            animation: blinker 1.5s linear infinite;
        }

        @keyframes blinker {
            50% {
                opacity: 0.3;
            }
        }

        .bottom-grid {
            grid-column: 2 / 3;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .info-card {
            background: var(--ui-white);
            border-radius: 15px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 8px solid var(--ui-navy);
        }

        footer {
            grid-column: span 3;
            background: var(--ui-navy);
            border-radius: 12px;
            display: flex;
            align-items: center;
            overflow: hidden;
        }

        .foot-label {
            background: var(--ui-gold);
            color: var(--ui-navy);
            padding: 0 20px;
            height: 100%;
            display: flex;
            align-items: center;
            font-weight: 900;
        }

        #clock {
            font-size: 2.2rem;
            font-weight: 900;
            color: var(--ui-gold);
        }
    </style>
</head>

<body>
    <div class="main-wrapper">
        <header>
            <div class="h-logo">
                <img src="assets/img/ekko.png" height="35" onerror="this.src='https://via.placeholder.com/40'">
                <div style="line-height: 1;">
                    <div style="font-size: 0.85rem; font-weight: 800;">DISFO SCHOOL</div>
                    <div style="font-size: 0.6rem; color: var(--ui-gold); font-weight: 700;">PREMIUM SYSTEM</div>
                </div>
            </div>
            <div class="h-title">EDUCATION KNOWLEDGE KONTROL ONLINE DISPLAY INFORMATION</div>
            <div class="h-meta">
                <div id="clock">00:00:00</div>
                <div class="ms-3 text-end">
                    <div style="font-size: 0.7rem; font-weight: 800; color: var(--ui-gold);"><?= $hari_ini ?></div>
                    <div style="font-size: 0.65rem; font-weight: 700; color: #fff;"><?= date('d M Y') ?></div>
                </div>
            </div>
        </header>

        <aside class="sidebar-panel">
            <div class="panel-header"><i class="mdi mdi-clock-outline"></i> Agenda Hari Ini</div>
            <div class="agenda-container">
                <div class="agenda-slider">
                    <?php
                    if (count($list_agenda) > 0):
                        function cetak_jadwal($list, $jam_skrg)
                        {
                            foreach ($list as $agenda) {
                                $mulai = $agenda['jam_mulai'];
                                $selesai = $agenda['jam_selesai'];

                                $is_active = false;
                                if ($jam_skrg >= $mulai && $jam_skrg <= $selesai) {
                                    $st_label = "SEDANG BERLANGSUNG";
                                    $st_class = "st-now blink";
                                    $card_class = "active-now";
                                    $is_active = true;
                                } elseif ($jam_skrg < $mulai) {
                                    $st_label = "SOON";
                                    $st_class = "st-soon";
                                    $card_class = "";
                                } else {
                                    $st_label = "SELESAI";
                                    $st_class = "st-done";
                                    $card_class = "";
                                }

                                echo '
                                <div class="agenda-card ' . $card_class . '">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge-status ' . $st_class . '">' . $st_label . '</span>
                                        <span class="kelas-name">' . $agenda['nama_kelas'] . '</span>
                                    </div>
                                    <span class="mapel-title">' . $agenda['nama_mapel'] . '</span>
                                    <div class="time-wrapper">
                                        <i class="mdi mdi-clock-check-outline"></i> ' . substr($mulai, 0, 5) . ' - ' . substr($selesai, 0, 5) . '
                                    </div>
                                    ' . ($is_active ? '<div style="position:absolute; right: -5px; bottom: -10px; opacity: 0.08;"><i class="mdi mdi-book-open-page-variant" style="font-size: 60px; color: var(--ui-navy);"></i></div>' : '') . '
                                </div>';
                            }
                        }
                        cetak_jadwal($list_agenda, $jam_skrg);
                        cetak_jadwal($list_agenda, $jam_skrg); // Double untuk infinite scroll
                    else: ?>
                        <div class="p-4 text-center border rounded-3" style="border-style: dashed !important;">
                            <div class="text-muted small fw-bold">Belum ada jadwal hari ini</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-3 panel-header"><i class="mdi mdi-account-check"></i> Presensi</div>
            <div class="p-3 rounded-3 text-center" style="background: #fff1f2; border: 1px solid #ffe4e6;">
                <div class="text-danger fw-900" style="font-size: 2.5rem; line-height: 1;">0</div>
                <div class="small fw-800 text-danger">SISWA TERLAMBAT</div>
            </div>
        </aside>

        <div class="video-box">
            <video autoplay muted loop playsinline style="width:100%; height:100%; object-fit:cover;">
                <source src="assets/video/profil.mp4" type="video/mp4">
            </video>
        </div>

        <aside class="sidebar-panel">
            <div class="panel-header"><i class="mdi mdi-account-group text-warning"></i> Tenaga Pendidik</div>
            <div class="swiper mySwiper">
                <div class="swiper-wrapper">
                    <?php if (count($list_guru) > 0): ?>
                        <?php foreach ($list_guru as $guru): ?>
                            <div class="swiper-slide">
                                <div class="teacher-card">
                                    <img src="<?= (!empty($guru['foto'])) ? 'assets/img/guru/' . $guru['foto'] : 'https://via.placeholder.com/150x180' ?>" class="teacher-img">
                                    <div class="fw-800 text-navy" style="font-size: 0.9rem; color: var(--ui-navy);"><?= $guru['nama'] ?></div>
                                    <div class="badge bg-primary bg-opacity-10 text-primary border-0 rounded-pill mt-1 px-3" style="font-size: 0.65rem;"><?= $guru['jabatan'] ?></div>
                                    <div class="small text-muted fw-bold mt-1"><?= $guru['mapel'] ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="swiper-slide text-center p-4">
                            <div class="text-muted small">Data guru tidak ditemukan</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mt-auto">
                <div class="p-2 rounded-3 text-white text-center" style="background: var(--ui-navy); border-right: 4px solid var(--ui-gold); font-size: 0.75rem;">
                    <i class="mdi mdi-star text-warning"></i> PROFIL GURU & STAFF
                </div>
            </div>
        </aside>

        <div class="bottom-grid">
            <?php
            $sql_info = mysqli_query($koneksi, "SELECT * FROM info_display");
            while ($d = mysqli_fetch_assoc($sql_info)):
                $color = ($d['tipe'] == 'pengumuman') ? 'primary' : 'success';
            ?>
                <div class="info-card">
                    <div class="bg-<?= $color ?> bg-opacity-10 p-2 rounded text-<?= $color ?>">
                        <i class="mdi <?= $d['icon'] ?> fs-3"></i>
                    </div>
                    <div>
                        <div class="fw-900 text-<?= $color ?>" style="font-size: 0.7rem;"><?= $d['judul'] ?></div>
                        <div class="fw-bold text-dark" style="font-size: 0.8rem;"><?= $d['isi'] ?></div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <footer>
            <div class="foot-label">BREAKING NEWS</div>
            <marquee class="text-white fw-bold px-3">
                <?php
                $sql_teks = mysqli_query($koneksi, "SELECT isi_teks FROM running_text WHERE status='aktif' ORDER BY id DESC");
                if (mysqli_num_rows($sql_teks) > 0) {
                    while ($t = mysqli_fetch_assoc($sql_teks)) {
                        echo $t['isi_teks'] . " &nbsp;&nbsp; • &nbsp;&nbsp; ";
                    }
                } else {
                    echo "Selamat Datang di Portal Informasi Digital Sekolah.";
                }
                ?>
            </marquee>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        // Refresh tiap 5 menit buat update status SOON -> BERLANGSUNG
        setTimeout(function() {
            location.reload();
        }, 300000);

        document.addEventListener('DOMContentLoaded', function() {
            const swiper = new Swiper(".mySwiper", {
                loop: true,
                autoplay: {
                    delay: 4000,
                    disableOnInteraction: false
                },
                speed: 1000,
                effect: "fade"
            });
        });

        function updateClock() {
            const now = new Date();
            const time = now.getHours().toString().padStart(2, '0') + "." +
                now.getMinutes().toString().padStart(2, '0') + "." +
                now.getSeconds().toString().padStart(2, '0');
            document.getElementById('clock').innerText = time;
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>

</html>