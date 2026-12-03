<?php
session_start();
include 'includes/config.php';
date_default_timezone_set('Asia/Jakarta');

$query = mysqli_query($conn, "SELECT * FROM settings WHERE nama_setting = 'maintenance_mode'");
$row_status = mysqli_fetch_assoc($query);
$status_maintenance = isset($row_status['value']) ? $row_status['value'] : 'on';

if ($status_maintenance === 'off') {
    $path = (isset($_SESSION['role']) && $_SESSION['role'] === 'guru') ? 'guru/dashboard.php' : 'siswa/dashboard.php';
    if (!isset($_SESSION['role'])) $path = 'login.php';
    header("Location: $path");
    exit;
}

$nama_user = "Pengguna";
$sapaan_role = "User";
if (isset($_SESSION['id_user']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    $sapaan_role = ($role === 'guru') ? "Bapak/Ibu Guru" : "Siswa/i";
    $id = $_SESSION['id_user'];
    $tabel = ($role === 'guru') ? 'guru' : 'siswa';
    $q_nama = mysqli_query($conn, "SELECT nama FROM $tabel WHERE id = '$id'");
    if ($row = mysqli_fetch_assoc($q_nama)) {
        $nama_user = $row['nama'];
    }
}

$target_dashboard = (isset($_SESSION['role']) && $_SESSION['role'] === 'guru') ? 'guru/dashboard.php' : 'siswa/dashboard.php';
if (!isset($_SESSION['role'])) $target_dashboard = 'login.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Dalam Perbaikan | AbsenGo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700;800&family=JetBrains+Mono:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --hazard-yellow: #FFC107;
            --hazard-black: #212529;
            --main-bg: #F3F4F6;
        }

        body {
            background-color: var(--main-bg);
            background-image: repeating-linear-gradient(45deg, #e5e7eb 0, #e5e7eb 1px, transparent 0, transparent 50%);
            background-size: 20px 20px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        /* CARD INDUSTRIAL MAINTENANCE */
        .card-maintenance {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(15px);
            border-radius: 30px;
            text-align: center;
            max-width: 550px;
            width: 92%;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.1);
            border: 2px solid var(--hazard-black);
            position: relative;
            overflow: hidden;
            padding: 60px 40px 40px;
        }

        /* SAFETY STRIPES (GARIS KUNING HITAM) */
        .hazard-line {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 20px;
            background: repeating-linear-gradient(-45deg, var(--hazard-yellow), var(--hazard-yellow) 20px, var(--hazard-black) 20px, var(--hazard-black) 40px);
        }

        /* ICON GEAR BERPUTAR */
        .icon-work {
            font-size: 70px;
            color: var(--hazard-black);
            margin-bottom: 20px;
            display: inline-block;
            animation: rotate gear 4s linear infinite;
        }

        @keyframes gear {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        h2 {
            font-weight: 800;
            color: var(--hazard-black);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .user-info {
            color: #d97706;
            font-weight: 700;
            background: #fffbeb;
            padding: 2px 10px;
            border-radius: 8px;
        }

        /* TIMER BOX */
        #timer {
            font-family: 'JetBrains Mono', monospace;
            font-size: 45px;
            font-weight: 700;
            color: white;
            background: var(--hazard-black);
            padding: 10px 30px;
            border-radius: 15px;
            display: inline-block;
            margin: 25px 0;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        /* PROGRESS BAR */
        .progress-container {
            height: 12px;
            background: #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 10px;
            border: 1px solid #d1d5db;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--hazard-yellow), #f59e0b);
            width: 100%;
            transition: width 1s linear;
        }

        /* BUTTON LAUNCH */
        .btn-launch {
            display: none;
            background: var(--hazard-black);
            color: var(--hazard-yellow);
            border: none;
            padding: 18px;
            border-radius: 15px;
            font-weight: 800;
            width: 100%;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
            transition: 0.3s;
            cursor: pointer;
        }

        .btn-launch:hover {
            background: #000;
            color: #fff;
            transform: translateY(-3px);
        }

        .footer {
            margin-top: 30px;
            font-size: 11px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="card-maintenance">
        <div class="hazard-line"></div>

        <div class="icon-work">
            <i class="mdi mdi-cog-refresh"></i>
        </div>

        <h2>System Under Repair</h2>
        <p class="text-muted">
            Halo <span class="user-info"><?= $sapaan_role ?> (<?= htmlspecialchars($nama_user) ?>)</span>,<br>
            Tim teknis kami sedang melakukan pemeliharaan database rutin. Sistem akan segera kembali normal.
        </p>

        <div id="timer">01:00:00</div>

        <div id="status-area">
            <div class="progress-container">
                <div id="pb" class="progress-fill"></div>
            </div>
            <small style="color: #4b5563; font-weight: 700;">
                <i class="mdi mdi-wrench-clock mr-1"></i> OPTIMALISASI SEDANG BERLANGSUNG
            </small>
        </div>

        <button id="btn-login" class="btn-launch" onclick="window.location.href='<?= $target_dashboard ?>'">
            <i class="mdi mdi-flash mr-2"></i> Akses Sistem Sekarang
        </button>

        <div class="footer">
            SITUS DALAM PENGAWASAN TEKNIS<br>
            © 2026 Admin: Asep Rahman, S.Kom | UPT TIK
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            const DURASI = 3600;
            let start = localStorage.getItem('m_start');
            let now = Math.floor(Date.now() / 1000);
            if (!start) {
                start = now;
                localStorage.setItem('m_start', start);
            }
            let sLeft = DURASI - (now - start);

            function update(s) {
                if (s < 0) s = 0;
                let h = Math.floor(s / 3600),
                    m = Math.floor((s % 3600) / 60),
                    sc = s % 60;
                $('#timer').text((h < 10 ? '0' : '') + h + ":" + (m < 10 ? '0' : '') + m + ":" + (sc < 10 ? '0' : '') + sc);
                $('#pb').css('width', (s / DURASI * 100) + '%');
            }

            let countdown = setInterval(function() {
                if (sLeft > 0) {
                    sLeft--;
                    update(sLeft);
                    if (sLeft % 5 === 0) {
                        $.get('cek_status_maintenance.php', function(data) {
                            if (data.trim() === 'off') {
                                finish();
                            }
                        });
                    }
                } else {
                    finish();
                }
            }, 1000);

            function finish() {
                clearInterval(countdown);
                localStorage.removeItem('m_start');
                $('#timer').text("READY");
                $('#status-area').fadeOut(300, function() {
                    $('#btn-login').fadeIn().css('display', 'block');
                    $('h2').text('PERBAIKAN SELESAI').css('color', '#059669');
                });
            }
            update(sLeft);
        });
    </script>
</body>

</html>