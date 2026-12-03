<?php
session_start();

/** @var mysqli $conn */

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

include '../includes/config.php';
include '../includes/sidebar_petugas.php';

$hari_inggris = date('l');
$hari_indo = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];
$hari_sekarang = $hari_indo[$hari_inggris];

$is_libur = ($hari_sekarang == 'Minggu');
$badge_color = $is_libur ? 'badge-danger' : 'badge-success';
$status_text = $is_libur ? 'HARI LIBUR' : 'HARI AKTIF';
$status_icon = $is_libur ? 'mdi-calendar-remove' : 'mdi-calendar-check';

$query_bell = mysqli_query($conn, "SELECT * FROM jadwal_bel WHERE hari='$hari_sekarang' OR hari='Semua' ORDER BY waktu ASC");
$jam_sekarang = date('H:i:s');
$query_next = mysqli_query($conn, "SELECT * FROM jadwal_bel WHERE (hari='$hari_sekarang' OR hari='Semua') AND waktu > '$jam_sekarang' ORDER BY waktu ASC LIMIT 1");
$next_event = mysqli_fetch_assoc($query_next);
$jadwal_json = [];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Bell Otomatis | Multi-Color Icon Edition</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --glass: rgba(255, 255, 255, 0.75);
            --glass-border: rgba(255, 255, 255, 0.5);
            --primary-gradient: linear-gradient(135deg, #4f46e5 0%, #1e40af 100%);
            --bg-body: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            /* Icon Colors */
            --icon-time: #f59e0b;
            --icon-date: #3b82f6;
            --icon-task: #8b5cf6;
            --icon-delete: #ef4444;
        }

        body {
            background: var(--bg-body);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1e293b;
            min-height: 100vh;
        }

        .main-content {
            margin-left: 280px;
            padding: 35px;
        }

        .glass-card {
            background: var(--glass);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            padding: 25px;
            transition: 0.3s;
            position: relative;
            overflow: hidden;
        }

        .clock-wrapper {
            background: var(--primary-gradient);
            border-radius: 30px;
            padding: 40px 20px;
            color: white;
            text-align: center;
            box-shadow: 0 20px 40px -10px rgba(30, 64, 175, 0.4);
        }

        #time-display {
            font-size: 75px;
            font-weight: 800;
            letter-spacing: -3px;
            line-height: 1;
        }

        /* Ikon Berwarna di Form */
        .input-group-text i {
            font-size: 18px;
        }

        .text-time {
            color: var(--icon-time);
        }

        .text-date {
            color: var(--icon-date);
        }

        .text-task {
            color: var(--icon-task);
        }

        .icon-box-mewah {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .form-control-lux {
            border: 1px solid var(--glass-border);
            border-left: none;
            border-radius: 0 12px 12px 0;
            height: 45px;
            font-weight: 600;
            font-size: 13px;
        }

        .input-group-text {
            background: white;
            border: 1px solid var(--glass-border);
            border-right: none;
            border-radius: 12px 0 0 12px;
        }

        .table thead th {
            border: none;
            font-size: 9px;
            text-transform: uppercase;
            color: #94a3b8;
            letter-spacing: 1px;
        }

        .bell-active {
            background: rgba(79, 70, 229, 0.1) !important;
            border-left: 6px solid #4f46e5 !important;
        }

        .lux-badge {
            border-radius: 22px;
            padding: 25px 15px;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .lux-badge i.bg-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 60px;
            opacity: 0.2;
            transform: rotate(-15deg);
        }

        .wm-lux {
            position: fixed;
            bottom: 20px;
            right: 30px;
            background: white;
            padding: 8px 18px;
            border-radius: 50px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            font-size: 11px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="row">
            <div class="col-lg-5">
                <div class="clock-wrapper mb-4">
                    <div class="d-flex justify-content-center mb-3">
                        <button id="status-audio" class="btn btn-sm btn-light font-weight-bold px-3" onclick="initAudio()" style="border-radius: 50px; font-size: 10px;">
                            <i class="mdi mdi-volume-off mr-1 text-danger"></i> AKTIFKAN SUARA
                        </button>
                    </div>
                    <div id="time-display">00:00:00</div>
                    <div class="mt-2 font-weight-bold opacity-80 small">
                        <i class="mdi mdi-calendar-check mr-1 text-warning"></i> <?= $hari_sekarang; ?>, <?= date('d F Y'); ?>
                    </div>
                </div>

                <div class="glass-card mb-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="icon-box-mewah mr-3 text-task"><i class="mdi mdi-cog-play-outline"></i></div>
                        <h6 class="font-weight-bold mb-0 text-dark">Manajemen Bell</h6>
                    </div>
                    <form action="proses_bell.php" method="POST">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="font-weight-bold text-muted" style="font-size: 10px;">WAKTU</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text"><i class="mdi mdi-clock-time-four text-time"></i></span></div>
                                    <input type="time" name="waktu" class="form-control form-control-lux" required>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="font-weight-bold text-muted" style="font-size: 10px;">HARI</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text"><i class="mdi mdi-calendar-range text-date"></i></span></div>
                                    <select name="hari" class="form-control form-control-lux" required>
                                        <option value="Semua">Semua Hari</option>
                                        <option value="Senin">Senin</option>
                                        <option value="Selasa">Selasa</option>
                                        <option value="Rabu">Rabu</option>
                                        <option value="Kamis">Kamis</option>
                                        <option value="Jumat">Jumat</option>
                                        <option value="Sabtu">Sabtu</option>
                                        <option value="Minggu">Minggu</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-muted" style="font-size: 10px;">KEGIATAN</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><i class="mdi mdi-text-box-check text-task"></i></span></div>
                                <input type="text" name="keterangan" class="form-control form-control-lux" placeholder="Input nama kegiatan..." required>
                            </div>
                        </div>
                        <button type="submit" name="tambah_bell" class="btn btn-primary btn-block py-2 font-weight-bold" style="border-radius: 12px; background: #4f46e5; border:none; font-size: 13px;">
                            <i class="mdi mdi-content-save-all mr-1"></i> SIMPAN JADWAL
                        </button>
                    </form>
                </div>

                <div class="glass-card" style="padding: 18px;">
                    <i class="mdi mdi-clock-fast" style="position: absolute; right: -5px; bottom: -5px; font-size: 60px; opacity: 0.05; transform: rotate(-15deg);"></i>
                    <div class="d-flex align-items-center">
                        <div class="icon-box-mewah text-warning mr-3" style="background: #fff8e1; width: 35px; height: 35px;"><i class="mdi mdi-lightning-bolt"></i></div>
                        <div>
                            <p class="mb-0 font-weight-bold text-muted" style="font-size: 9px; text-transform: uppercase;">Next Schedule</p>
                            <h6 class="mb-0 font-weight-bold text-primary" style="font-size: 13px;">
                                <?php if ($next_event): ?>
                                    <i class="mdi mdi-play-circle text-success mr-1"></i><?= substr($next_event['waktu'], 0, 5); ?> • <?= $next_event['keterangan']; ?>
                                <?php else: ?>
                                    <i class="mdi mdi-check-decagram text-success mr-1"></i>Selesai Hari Ini
                                <?php endif; ?>
                            </h6>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="glass-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h6 class="font-weight-bold mb-0 text-dark">
                            <i class="mdi mdi-view-list mr-2 text-primary"></i>Live Monitor: <?= $hari_sekarang; ?>
                        </h6>
                        <span class="badge <?= $badge_color; ?> px-3 py-2" style="border-radius: 8px; font-size: 9px;">
                            <i class="mdi <?= $status_icon; ?> mr-1"></i><?= $status_text; ?>
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th><i class="mdi mdi-clock-outline text-time mr-1"></i>JAM</th>
                                    <th><i class="mdi mdi-note-text-outline text-task mr-1"></i>KEGIATAN</th>
                                    <th class="text-right"><i class="mdi mdi-gesture-tap text-date mr-1"></i>AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($query_bell) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($query_bell)): $jadwal_json[] = $row; ?>
                                        <tr id="row-<?= str_replace(':', '', $row['waktu']); ?>">
                                            <td class="align-middle font-weight-bold text-primary" style="font-size: 14px;"><?= substr($row['waktu'], 0, 5); ?></td>
                                            <td class="align-middle" style="font-size: 12px; font-weight: 600;"><?= $row['keterangan']; ?></td>
                                            <td class="text-right align-middle">
                                                <a href="proses_bell.php?hapus=<?= $row['id_bell']; ?>" class="btn btn-link text-danger p-0"><i class="mdi mdi-trash-can-outline" style="font-size: 18px;"></i></a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-5 text-muted small"><i class="mdi mdi-sleep d-block mb-2" style="font-size: 35px; opacity: 0.2;"></i>Tidak ada jadwal.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row no-gutters mt-4">
            <?php
            $data = [
                ['JAM 1', '07:00', '#7e22ce', 'numeric-1-circle'],
                ['JAM 2', '08:30', '#ef4444', 'numeric-2-circle'],
                ['BREAK', '10:00', '#f59e0b', 'coffee'],
                ['JAM 3', '10:30', '#0ea5e9', 'numeric-3-circle'],
                ['JAM 4', '12:00', '#10b981', 'numeric-4-circle'],
                ['JAM 5', '13:30', '#6366f1', 'flag-checkered']
            ];
            foreach ($data as $d): ?>
                <div class="col-md-2 px-2">
                    <div class="lux-badge shadow-sm" style="background: <?= $d[2]; ?>;">
                        <i class="mdi mdi-<?= $d[3]; ?> bg-icon"></i>
                        <p class="mb-1 font-weight-bold" style="font-size: 10px; opacity: 0.8;"><?= $d[0]; ?></p>
                        <h6 class="font-weight-bold mb-0" style="font-size: 16px;"><?= $d[1]; ?></h6>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <audio id="playerBell">
        <source src="../assets/audio/masuk.mp3" type="audio/mpeg">
    </audio>

    <script>
        const dataJadwal = <?= json_encode($jadwal_json); ?>;
        const player = document.getElementById('playerBell');

        function initAudio() {
            document.getElementById('status-audio').className = "btn btn-sm btn-success font-weight-bold px-3 text-white";
            document.getElementById('status-audio').innerHTML = '<i class="mdi mdi-volume-high mr-1"></i> SUARA AKTIF';
            player.play().then(() => player.pause());
        }

        function updateClock() {
            const timeNow = new Date().toTimeString().split(' ')[0];
            document.getElementById('time-display').innerText = timeNow;
            dataJadwal.forEach(j => {
                if (timeNow === j.waktu) playBell(j.audio, j.waktu);
            });
        }

        function playBell(file, timeId) {
            player.src = "../assets/audio/" + (file ? file : 'masuk.mp3');
            player.play();
            const el = document.getElementById("row-" + timeId.replace(/:/g, ''));
            if (el) el.classList.add('bell-active');
        }
        setInterval(updateClock, 1000);
    </script>
</body>

</html>