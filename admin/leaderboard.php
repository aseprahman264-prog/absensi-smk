<?php
session_start();
include '../includes/config.php';
include '../includes/header.php';
include '../includes/sidebar.php';

/** @var mysqli $conn */

// 1. DAFTAR KELAS TARGET (Sesuaikan Nama Kelas di Database Bos Asep)
$target_kelas = ['X TKJ', 'X TKR', 'XI TKJ', 'XI TKR', 'XII TKJ', 'XII TKR'];
$kelas_list_string = "'" . implode("','", $target_kelas) . "'";

// 2. QUERY DATA PER KELAS
$query_daftar_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas WHERE nama_kelas IN ($kelas_list_string) ORDER BY FIELD(nama_kelas, $kelas_list_string)");

$semua_data_kelas = [];
while ($kls = mysqli_fetch_assoc($query_daftar_kelas)) {
    $id_kls = $kls['id_kelas'];
    $q_juara = mysqli_query($conn, "SELECT siswa.nama, AVG(nilai.skor) as rata_rata FROM nilai JOIN siswa ON nilai.id_siswa = siswa.id WHERE siswa.id_kelas = '$id_kls' GROUP BY nilai.id_siswa ORDER BY rata_rata DESC LIMIT 5");
    $juara_kelas = [];
    while ($j = mysqli_fetch_assoc($q_juara)) {
        $juara_kelas[] = $j;
    }
    $semua_data_kelas[] = ['info' => $kls, 'juara' => $juara_kelas, 'tipe' => 'kelas'];
}

// 3. QUERY MVP GLOBAL (3 Terbaik se-Sekolah)
$q_mvp = mysqli_query($conn, "SELECT siswa.nama, kelas.nama_kelas, AVG(nilai.skor) as rata_rata FROM nilai JOIN siswa ON nilai.id_siswa = siswa.id JOIN kelas ON siswa.id_kelas = kelas.id_kelas GROUP BY nilai.id_siswa ORDER BY rata_rata DESC LIMIT 3");
$mvp_global = [];
while ($m = mysqli_fetch_assoc($q_mvp)) {
    $mvp_global[] = $m;
}
$semua_data_kelas[] = ['info' => ['nama_kelas' => 'GLOBAL CHAMPIONS'], 'juara' => $mvp_global, 'tipe' => 'global'];
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;800&family=Playfair+Display:wght@900&family=Orbitron:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
    :root {
        --gold-glow: 0 0 25px rgba(255, 215, 0, 0.7);
        --dark-bg: #02040a;
    }

    body {
        background-color: var(--dark-bg);
        overflow: hidden;
        margin: 0;
    }

    /* FULLSCREEN MASTER */
    .leaderboard-master {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        z-index: 99999;
        background: var(--dark-bg);
        color: white;
        display: none;
        overflow: hidden;
    }

    body.fullscreen-mode .leaderboard-master {
        display: block;
    }

    /* PARTICLES */
    #particles-js {
        position: absolute;
        width: 100%;
        height: 100%;
        z-index: 1;
        pointer-events: none;
    }

    /* PROGRESS TIMER BAR */
    .timer-bar {
        position: fixed;
        top: 0;
        left: 0;
        height: 8px;
        background: linear-gradient(90deg, #FFD700, #FFF, #FFD700);
        box-shadow: 0 0 15px #FFD700;
        z-index: 100001;
        width: 0%;
    }

    /* SLIDE SETTINGS */
    .slide-wrapper {
        position: relative;
        z-index: 10;
        width: 100%;
        height: 100%;
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .slide-wrapper.active {
        display: flex;
    }

    /* COLOR THEMES */
    .theme-tkj {
        background: radial-gradient(circle, #0f2027 0%, #203a43 50%, #02040a 100%);
    }

    .theme-tkr {
        background: radial-gradient(circle, #4b1212 0%, #8b0000 50%, #02040a 100%);
    }

    .theme-global {
        background: radial-gradient(circle, #2d1350 0%, #1a0831 50%, #02040a 100%);
    }

    /* PODIUM LUXURY */
    .podium-box {
        display: flex;
        align-items: flex-end;
        gap: 40px;
        height: 500px;
        margin-top: 30px;
    }

    .p-card {
        background: rgba(255, 255, 255, 0.07);
        backdrop-filter: blur(20px);
        border-radius: 50px;
        width: 320px;
        padding: 40px 20px;
        text-align: center;
        border: 1px solid rgba(255, 255, 255, 0.15);
        position: relative;
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6);
    }

    .p-1 {
        height: 100%;
        border: 5px solid #FFD700;
        box-shadow: 0 0 50px rgba(255, 215, 0, 0.3);
        transform: scale(1.1);
    }

    .p-avatar {
        width: 140px;
        height: 140px;
        border-radius: 50%;
        margin: 0 auto 20px;
        border: 5px solid white;
        overflow: hidden;
        background: #fff;
    }

    .p-score {
        font-family: 'Orbitron', sans-serif;
        font-size: 40px;
        font-weight: 900;
        color: #FFD700;
    }

    /* RUNNING TEXT */
    .marquee-box {
        position: fixed;
        bottom: 0;
        width: 100%;
        background: rgba(0, 0, 0, 0.9);
        padding: 20px 0;
        border-top: 3px solid #FFD700;
        z-index: 100000;
    }

    .marquee-text {
        font-weight: 800;
        font-size: 24px;
        color: #FFD700;
        white-space: nowrap;
        animation: marquee 25s linear infinite;
    }

    @keyframes marquee {
        0% {
            transform: translateX(100%);
        }

        100% {
            transform: translateX(-100%);
        }
    }

    /* TOMBOL BOSS ASEP */
    .btn-boss-asep {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        padding: 30px 60px;
        font-size: 35px;
        font-weight: 900;
        background: linear-gradient(135deg, #FFD700, #EF910E);
        border: none;
        border-radius: 20px;
        cursor: pointer;
        color: #000;
        box-shadow: 0 0 50px rgba(255, 215, 0, 0.6);
        z-index: 999;
        font-family: 'Orbitron', sans-serif;
    }

    body.fullscreen-mode .btn-boss-asep {
        display: none;
    }
</style>

<div class="main-content">
    <button class="btn-boss-asep animate__animated animate__pulse animate__infinite" onclick="toggleFullScreen()">
        🚀 AKTIFKAN TV JUARA (BOS ASEP)
    </button>

    <div class="leaderboard-master" id="leaderboardArea">
        <div class="timer-bar" id="progressBar"></div>
        <div id="particles-js"></div>

        <?php foreach ($semua_data_kelas as $index => $data):
            $tipe = $data['tipe'];
            $is_tkj = strpos($data['info']['nama_kelas'], 'TKJ') !== false;
            $theme = ($tipe == 'global') ? 'theme-global' : ($is_tkj ? 'theme-tkj' : 'theme-tkr');
        ?>
            <div class="slide-wrapper <?= $index === 0 ? 'active' : '' ?> <?= $theme ?>" id="slide-<?= $index ?>">
                <div style="text-align: center;">
                    <h1 style="font-family: 'Playfair Display', serif; font-size: 100px; margin: 0; text-shadow: var(--gold-glow);"><?= $data['info']['nama_kelas'] ?></h1>
                </div>

                <div class="podium-box">
                    <?php if (isset($data['juara'][1])): ?>
                        <div class="p-card p-2 animate__animated animate__fadeInLeft">
                            <div class="p-avatar"><img src="https://api.dicebear.com/7.x/avataaars/svg?seed=<?= urlencode($data['juara'][1]['nama']) ?>" width="100%"></div>
                            <h3 style="margin:0;"><?= $data['juara'][1]['nama'] ?></h3>
                            <div class="p-score"><?= number_format($data['juara'][1]['rata_rata'], 1) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($data['juara'][0])): ?>
                        <div class="p-card p-1 animate__animated animate__zoomIn">
                            <i class="fa-solid fa-crown fa-4x animate__animated animate__bounce animate__infinite" style="color:#FFD700; margin-bottom:15px;"></i>
                            <div class="p-avatar" style="width: 160px; height: 160px;"><img src="https://api.dicebear.com/7.x/avataaars/svg?seed=<?= urlencode($data['juara'][0]['nama']) ?>" width="100%"></div>
                            <h2 style="margin:0; font-size: 35px;"><?= $data['juara'][0]['nama'] ?></h2>
                            <div class="p-score" style="font-size: 60px;"><?= number_format($data['juara'][0]['rata_rata'], 1) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($data['juara'][2])): ?>
                        <div class="p-card p-3 animate__animated animate__fadeInRight">
                            <div class="p-avatar"><img src="https://api.dicebear.com/7.x/avataaars/svg?seed=<?= urlencode($data['juara'][2]['nama']) ?>" width="100%"></div>
                            <h3 style="margin:0;"><?= $data['juara'][2]['nama'] ?></h3>
                            <div class="p-score"><?= number_format($data['juara'][2]['rata_rata'], 1) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="marquee-box">
            <div class="marquee-text">
                🏆 HALL OF FAME - SULTAN ACADEMY 🏆 SELAMAT KEPADA PARA JUARA TERBAIK MINGGU INI! TETAPLAH BERPRESTASI DAN JADILAH KEBANGGAAN SEKOLAH 🔥 DISIPLIN ADALAH KUNCI KESUKSESAN 🔥
            </div>
        </div>
    </div>
</div>

<audio id="bgm-luxury" loop>
    <source src="../assets/sfx/background.mp3" type="audio/mpeg">
</audio>
<audio id="sfx-woosh">
    <source src="../assets/sfx/woosh.mp3" type="audio/mpeg">
</audio>
<audio id="sfx-victory">
    <source src="../assets/sfx/victory.mp3" type="audio/mpeg">
</audio>

<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
<script>
    let currentSlide = 0;
    const totalSlides = <?= count($semua_data_kelas) ?>;
    const delay = 10000;

    // Element Musik
    const bgm = document.getElementById('bgm-luxury');
    const woosh = document.getElementById('sfx-woosh');
    const victory = document.getElementById('sfx-victory');

    function unlockAudio() {
        // Pancing semua audio agar diizinkan browser
        [bgm, woosh, victory].forEach(track => {
            track.play().then(() => {
                track.pause();
                track.currentTime = 0;
            });
        });
    }

    function runTimer() {
        const bar = document.getElementById('progressBar');
        bar.style.transition = 'none';
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.transition = `width ${delay}ms linear`;
            bar.style.width = '100%';
        }, 50);
    }

    function nextSlide() {
        document.getElementById(`slide-${currentSlide}`).classList.remove('active');
        currentSlide = (currentSlide + 1) % totalSlides;
        document.getElementById(`slide-${currentSlide}`).classList.add('active');

        // Muter Suara sesuai Slide
        if (currentSlide === totalSlides - 1) {
            victory.play(); // Musik menang buat Global MVP
        } else {
            woosh.play(); // Suara ganti kelas
        }

        runTimer();
    }

    function toggleFullScreen() {
        unlockAudio();
        const doc = document.documentElement;
        if (doc.requestFullscreen) {
            doc.requestFullscreen().then(() => {
                document.body.classList.add('fullscreen-mode');

                // Putar BGM (Musik Latar)
                bgm.volume = 0.4;
                bgm.play();

                runTimer();
                setInterval(nextSlide, delay);
            });
        }
    }

    // Efek Partikel
    particlesJS("particles-js", {
        "particles": {
            "number": {
                "value": 100
            },
            "color": {
                "value": "#ffffff"
            },
            "opacity": {
                "value": 0.3,
                "random": true
            },
            "size": {
                "value": 3,
                "random": true
            },
            "move": {
                "enable": true,
                "speed": 1.5,
                "direction": "bottom"
            }
        }
    });
</script>