<?php
session_start();
include '../includes/config.php';
include '../includes/header.php';
include '../includes/sidebar_guru.php';

$user_guru = $_SESSION['nama'];
$id_kelas = isset($_GET['id_kelas']) ? $_GET['id_kelas'] : null;
$id_mapel = isset($_GET['id_mapel']) ? $_GET['id_mapel'] : null;

// --- CORE LOGIC DATA ---
function getNilai($conn, $id_s, $id_m, $kat)
{
    $q = mysqli_query($conn, "SELECT AVG(skor) as rata FROM nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m' AND jenis_nilai LIKE '$kat%'");
    $d = mysqli_fetch_assoc($q);
    return ($d['rata']) ? round($d['rata']) : 0;
}

function getPredikat($nilai)
{
    if ($nilai >= 90) return ['SUPREME', 'linear-gradient(135deg, #05CD99, #10B981)', 'mdi-crown', '#05CD99'];
    if ($nilai >= 80) return ['EXCELLENT', 'linear-gradient(135deg, #4318FF, #5E3AFF)', 'mdi-star-face', '#4318FF'];
    if ($nilai >= 75) return ['GOOD', 'linear-gradient(135deg, #FFB800, #D69E2E)', 'mdi-medal', '#FFB800'];
    return ['BIMBINGAN', 'linear-gradient(135deg, #EE5D50, #C53030)', 'mdi-alert-decagram', '#EE5D50'];
}

// --- RENDERER CARD KELAS (GERBANG 1) ---
function renderKelasCard($k, $i, $colors, $col = 'col-md-4')
{ ?>
    <div class="<?= $col ?> mb-4 animate__animated animate__fadeInUp" style="animation-delay: <?= $i * 0.1 ?>s;">
        <a href="rekap_nilai.php?id_kelas=<?= $k['id_kelas'] ?>" class="text-decoration-none">
            <div class="lux-card" style="background: linear-gradient(135deg, <?= $colors[0] ?>, <?= $colors[1] ?>);">
                <i class="mdi mdi-office-building-outline wm-lux"></i>
                <div class="lux-icon shadow-lg"><i class="mdi mdi-shield-crown-outline"></i></div>
                <div class="lux-body">
                    <h3 class="lux-title text-white"><?= $k['nama_kelas'] ?></h3>
                    <div class="lux-sub">
                        <div class="lux-line"></div>
                        <span class="text-white font-weight-bold opacity-75">WALI: <?= strtoupper($k['wali_kelas']) ?></span>
                    </div>
                </div>
                <div class="lux-shine"></div>
            </div>
        </a>
    </div>
<?php } ?>

<style>
    :root {
        --p-blue: #4318FF;
        --p-dark: #1B2559;
        --p-gold: #FFD700;
    }

    body {
        background: #F4F7FE;
        font-family: 'Plus Jakarta Sans', sans-serif;
        color: var(--p-dark);
    }

    .main-content {
        padding: 40px;
        position: relative;
    }

    /* Global Elements */
    .bg-wm-global {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-15deg);
        font-size: 20vw;
        font-weight: 900;
        color: rgba(67, 24, 255, 0.02);
        z-index: -1;
        pointer-events: none;
    }

    .lux-shine {
        position: absolute;
        top: 0;
        left: -100%;
        width: 50%;
        height: 100%;
        background: linear-gradient(to right, transparent, rgba(255, 255, 255, 0.4), transparent);
        transform: skewX(-25deg);
        transition: 0.8s;
    }

    .lux-card:hover .lux-shine,
    .lux-card-horizontal:hover .lux-shine,
    .elite-box:hover .lux-shine {
        left: 170%;
    }

    /* Cards Styling */
    .lux-card {
        border-radius: 30px;
        padding: 30px;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        transition: 0.5s;
        height: 170px;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .lux-card:hover {
        transform: translateY(-12px) scale(1.02);
        box-shadow: 0 30px 60px rgba(67, 24, 255, 0.2) !important;
    }

    .wm-lux {
        position: absolute;
        right: -20px;
        bottom: -20px;
        font-size: 120px;
        color: white;
        opacity: 0.15;
        transform: rotate(-15deg);
        z-index: 1;
    }

    .lux-icon {
        width: 60px;
        height: 60px;
        background: rgba(255, 255, 255, 0.25);
        backdrop-filter: blur(15px);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        color: white;
        margin-right: 25px;
        z-index: 2;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .lux-title {
        font-weight: 800;
        margin: 0;
        letter-spacing: -1.5px;
        z-index: 2;
        font-size: 1.8rem;
    }

    .lux-sub {
        font-size: 10px;
        display: flex;
        align-items: center;
        margin-top: 8px;
        z-index: 2;
        letter-spacing: 1px;
    }

    .lux-line {
        width: 25px;
        height: 3px;
        background: var(--p-gold);
        margin-right: 10px;
        border-radius: 10px;
        box-shadow: 0 0 10px var(--p-gold);
    }

    /* Elite Box Podium */
    .elite-box {
        border-radius: 25px;
        padding: 25px;
        height: 180px;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: 0.4s;
    }

    .rank-tag {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(5px);
        padding: 4px 12px;
        border-radius: 10px;
        font-size: 9px;
        font-weight: 900;
        color: white;
        width: fit-content;
        letter-spacing: 1px;
    }

    /* Horizontal Cards (Gerbang 2) */
    .lux-card-horizontal {
        display: flex;
        align-items: center;
        background: white;
        border-radius: 25px;
        padding: 15px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
        transition: 0.4s;
        height: 115px;
        border: 1px solid #F1F5F9;
    }

    .lux-card-horizontal:hover {
        transform: translateX(15px);
        border-color: var(--p-blue);
    }

    .icon-side {
        width: 75px;
        height: 75px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 30px;
        position: relative;
    }

    .percent-side {
        border-left: 2px dashed #E2E8F0;
        padding-left: 20px;
        min-width: 90px;
    }

    /* Table & Badges */
    .glass-card {
        background: white;
        border-radius: 35px;
        padding: 35px;
        border: 1px solid #E2E8F0;
        position: relative;
        overflow: hidden;
    }

    .na-badge {
        background: linear-gradient(135deg, #4318FF, #120E72);
        color: white;
        padding: 10px 18px;
        border-radius: 15px;
        font-weight: 800;
        box-shadow: 0 10px 20px rgba(67, 24, 255, 0.2);
    }

    .btn-print-lux {
        background: linear-gradient(135deg, #1B2559, #4318FF);
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 15px;
        font-weight: 800;
        box-shadow: 0 10px 20px rgba(67, 24, 255, 0.2);
        transition: 0.3s;
    }
</style>

<div class="bg-wm-global">ACADEMIC</div>

<div class="main-content">

    <?php if ($id_kelas && $id_mapel): ?>
        <?php
        $m_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mapel WHERE id = '$id_mapel'"));
        $k_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'"));
        ?>
        <div class="mb-5 animate__animated animate__fadeIn">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <a href="rekap_nilai.php?id_kelas=<?= $id_kelas ?>" class="btn btn-white shadow-sm mb-4 px-4 py-2" style="border-radius:15px; font-weight:800; color: #4318FF; font-size: 11px; border: 1px solid #E0E7FF;">
                        <i class="mdi mdi-arrow-left mr-2"></i> BACK TO SUBJECTS
                    </a>

                    <h1 class="font-weight-bold" style="font-size: 3.5rem; letter-spacing: -4px; color: var(--p-dark); line-height: 0.8;">
                        Analytical
                        <span style="background: linear-gradient(to right, <?= $warna_jurusan ?>, #00D1FF); 
                 -webkit-background-clip: text; 
                 background-clip: text; 
                 -webkit-text-fill-color: transparent; 
                 color: transparent;">
                            Performance.
                        </span>
                    </h1>

                    <div class="d-flex align-items-center mt-3">
                        <div style="background: linear-gradient(135deg, #6366F1, #4318FF); color: white; padding: 7px 16px; border-radius: 12px; display: flex; align-items: center; box-shadow: 0 4px 12px rgba(67, 24, 255, 0.2);">
                            <i class="mdi mdi-identifier mr-2" style="font-size: 16px; opacity: 0.8;"></i>
                            <span style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px;"><?= strtoupper($k_info['nama_kelas']) ?></span>
                        </div>

                        <div class="ml-2" style="background: linear-gradient(135deg, #10B981, #059669); color: white; padding: 7px 16px; border-radius: 12px; display: flex; align-items: center; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);">
                            <i class="mdi mdi-book-open-variant mr-2" style="font-size: 16px; opacity: 0.8;"></i>
                            <span style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px;"><?= strtoupper($m_info['nama_mapel']) ?></span>
                        </div>

                        <div class="ml-2" style="background: linear-gradient(135deg, #F59E0B, #D97706); color: white; padding: 7px 14px; border-radius: 12px; display: flex; align-items: center; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2);">
                            <span style="font-size: 10px; font-weight: 900; letter-spacing: 1.5px;"><?= $m_info['kode_mapel'] ?></span>
                        </div>
                    </div>
                </div>

                <div class="text-right d-none d-md-block" style="border-right: 4px solid #4318FF; padding-right: 15px;">
                    <small class="text-muted d-block font-weight-bold" style="letter-spacing: 1px;">ACADEMIC YEAR</small>
                    <span class="font-weight-bold" style="color: #1B2559; font-size: 20px;">2025/2026</span>
                </div>
            </div>
        </div>

        <div class="glass-card animate__animated animate__fadeInUp" style="box-shadow: none; border: 1px solid #EDEDED;">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr style="border-bottom: 2px solid #F4F7FE;">
                            <th class="py-3 px-4" style="color: #A3AED0; font-size: 11px; font-weight: 700; border: none;">STUDENT IDENTITY</th>
                            <th class="py-3 text-center" style="color: #A3AED0; font-size: 11px; font-weight: 700; border: none;">FORMATIVE (40%)</th>
                            <th class="py-3 text-center" style="color: #A3AED0; font-size: 11px; font-weight: 700; border: none;">MID (30%)</th>
                            <th class="py-3 text-center" style="color: #A3AED0; font-size: 11px; font-weight: 700; border: none;">FINAL (30%)</th>
                            <th class="py-3 text-center" style="color: #1B2559; font-size: 11px; font-weight: 800; border: none;">FINAL SCORE</th>
                            <th class="py-3 text-center" style="color: #A3AED0; font-size: 11px; font-weight: 700; border: none;">ACHIEVEMENT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas='$id_kelas' ORDER BY nama ASC");
                        while ($s = mysqli_fetch_assoc($siswa)):
                            $uh = getNilai($conn, $s['id'], $id_mapel, 'UH');
                            $sts = getNilai($conn, $s['id'], $id_mapel, 'STS');
                            $sas = getNilai($conn, $s['id'], $id_mapel, 'SAS');
                            $na = round(($uh * 0.4) + ($sts * 0.3) + ($sas * 0.3));
                            $prd = getPredikat($na);
                        ?>
                            <tr>
                                <td class="py-4 px-4">
                                    <div class="d-flex align-items-center">
                                        <div class="mr-3 text-white d-flex align-items-center justify-content-center" style="width:45px; height:45px; border-radius:14px; background:<?= $prd[3] ?>; box-shadow: 0 8px 15px <?= $prd[3] ?>44; font-weight:900;"><?= substr($s['nama'], 0, 1) ?></div>
                                        <div>
                                            <div class="font-weight-bold mb-0" style="font-size:15px;"><?= $s['nama'] ?></div>
                                            <small class="text-muted">NIS: <?= $s['nis'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center font-weight-bold text-muted"><?= $uh ?></td>
                                <td class="text-center font-weight-bold text-muted"><?= $sts ?></td>
                                <td class="text-center font-weight-bold text-muted"><?= $sas ?></td>
                                <td class="text-center"><span class="na-badge"><?= $na ?></span></td>
                                <td class="text-center">
                                    <div style="background: <?= $prd[1] ?>; color: white; padding: 10px 20px; border-radius: 12px; font-size: 11px; display: inline-flex; align-items:center; font-weight:900; min-width:140px; justify-content:center;">
                                        <i class="mdi <?= $prd[2] ?> mr-2"></i> <?= $prd[0] ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($id_kelas): ?>
        <?php $k_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'")); ?>

        <div class="mb-5 animate__animated animate__fadeIn">
            <div class="d-flex align-items-center justify-content-between">
                <?php
                // 1. Ambil data kelas & jurusan
                $k_query = mysqli_query($conn, "
        SELECT k.*, j.nama_jurusan 
        FROM kelas k 
        LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan 
        WHERE k.id_kelas = '$id_kelas'
    ");
                $k_info = mysqli_fetch_assoc($k_query);

                // Perbaikan syntax agar tidak error di PHP versi lama
                $nama_kelas = isset($k_info['nama_kelas']) ? strtoupper($k_info['nama_kelas']) : 'N/A';
                $nama_jur = isset($k_info['nama_jurusan']) ? $k_info['nama_jurusan'] : 'GENERAL';

                // 2. Ambil tema dari config.php
                $tema = getTemaJurusan($nama_jur);
                $warna_utama = $tema['utama'];

                // Tentukan Ikon
                $icon_jurusan = 'mdi-school-outline';
                if (preg_match('/KOMPUTER|TKJ/i', $nama_jur)) {
                    $icon_jurusan = 'mdi-lan-connect';
                } elseif (preg_match('/TKR|OTOMOTIF/i', $nama_jur)) {
                    $icon_jurusan = 'mdi-engine';
                } elseif (preg_match('/RPL|PERANGKAT/i', $nama_jur)) {
                    $icon_jurusan = 'mdi-xml';
                }
                ?>

                <div>
                    <h1 class="font-weight-bold" style="font-size: 3.5rem; letter-spacing: -3px; color: var(--p-dark); line-height: 1;">
                        Course <span style="background: linear-gradient(to right, <?= $warna_utama ?>, #00D1FF); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Selection.</span>
                    </h1>

                    <div class="d-flex align-items-center mt-3">
                        <div style="background: #1B2559; color: white; padding: 7px 16px; border-radius: 12px; display: flex; align-items: center; box-shadow: 0 4px 15px rgba(27, 37, 89, 0.2);">
                            <i class="mdi mdi-layers-outline mr-2" style="font-size: 16px; opacity: 0.8;"></i>
                            <span style="font-size: 11px; font-weight: 800; letter-spacing: 1px;">UNIT: <?= $nama_kelas ?></span>
                        </div>

                        <div class="ml-2" style="background: <?= $warna_utama ?>; color: white; padding: 7px 16px; border-radius: 12px; display: flex; align-items: center; box-shadow: 0 4px 15px <?= $warna_utama ?>66;">
                            <i class="mdi <?= $icon_jurusan ?> mr-2" style="font-size: 16px; opacity: 0.9;"></i>
                            <span style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px;"><?= strtoupper($nama_jur) ?></span>
                        </div>
                    </div>
                </div>

                <a href="rekap_nilai.php" class="btn btn-white shadow-sm font-weight-bold px-4 py-2" style="border-radius:15px; border: 1px solid #E2E8F0; font-size: 13px; color: <?= $warna_utama ?>;">
                    <i class="mdi mdi-view-dashboard-outline mr-1"></i> DASHBOARD
                </a>
            </div>
        </div>

        <div class="row">
            <?php
            $q_m = mysqli_query($conn, "SELECT * FROM mapel ORDER BY nama_mapel ASC");
            $m_idx = 0;
            $m_colors = [['#4318FF', '#120E72'], ['#05CD99', '#065F46'], ['#FFB800', '#B45309'], ['#EE5D50', '#991B1B'], ['#8B5CF6', '#4C1D95']];
            $m_icons = ['mdi-book-open-page-variant', 'mdi-code-braces', 'mdi-database-outline', 'mdi-security', 'mdi-lan'];

            while ($m = mysqli_fetch_assoc($q_m)):
                $mid = $m['id'];

                // 1. Hitung total siswa di kelas ini
                $res_s = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_kelas'"));

                // 2. LOGIKA BARU: Hitung berapa banyak SISWA yang sudah punya nilai (DISTINCT agar tidak double)
                $res_n = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT id_siswa) as filled FROM nilai WHERE id_mapel = '$mid' AND id_siswa IN (SELECT id FROM siswa WHERE id_kelas = '$id_kelas')"));

                // 3. Hitung progres: (Siswa yang sudah dinilai / Total Siswa) * 100
                $prog = ($res_s['total'] > 0) ? round(($res_n['filled'] / $res_s['total']) * 100) : 0;

                // 4. Pastikan tidak lebih dari 100%
                if ($prog > 100) $prog = 100;

                $c = $m_colors[$m_idx % 5];
                $ic = $m_icons[$m_idx % 5];
            ?>
                <div class="col-md-6 mb-4">
                    <a href="rekap_nilai.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $m['id'] ?>" class="text-decoration-none">
                        <div class="lux-card-horizontal" style="border-left: 10px solid <?= $c[0] ?>;">
                            <div class="icon-side" style="background: linear-gradient(135deg, <?= $c[0] ?>, <?= $c[1] ?>);">
                                <i class="mdi <?= $ic ?>"></i>
                                <i class="mdi <?= $ic ?> wm-mini" style="position: absolute; right: -5px; bottom: -5px; font-size: 40px; opacity: 0.2; transform: rotate(-10deg);"></i>
                            </div>
                            <div class="flex-grow-1 px-4">
                                <h5 class="font-weight-bold mb-1" style="color:var(--p-dark); letter-spacing:-1px;"><?= $m['nama_mapel'] ?></h5>
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-light text-muted p-0 mr-3" style="font-size:10px; font-weight:800;">ID: <?= $m['kode_mapel'] ?></span>
                                    <span class="badge badge-light text-muted p-0" style="font-size:10px; font-weight:800;"><i class="mdi mdi-clock-outline"></i> <?= $m['jumlah_jp'] ?> JP</span>
                                </div>
                                <div class="progress" style="height:8px; border-radius:15px; background:#F4F7FE;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" style="width:<?= $prog ?>%; background:linear-gradient(to right, <?= $c[0] ?>, <?= $c[1] ?>);"></div>
                                </div>
                            </div>
                            <div class="percent-side text-center">
                                <span class="font-weight-bold d-block" style="color:<?= $c[0] ?>; font-size:24px; line-height:1;">
                                    <?= $prog ?>%
                                </span>
                                <small class="<?= ($prog < 100) ? 'text-warning' : 'text-success' ?> font-weight-bold" style="font-size:8px; letter-spacing:1px;">
                                    <?= ($prog < 100) ? 'PROGRESS' : 'COMPLETE' ?>
                                </small>
                            </div>
                            <div class="lux-shine"></div>
                        </div>
                    </a>
                </div>
            <?php $m_idx++;
            endwhile; ?>
        </div>

    <?php else: ?>
        <div class="mb-5 animate__animated animate__fadeIn">
            <h1 class="font-weight-bold" style="font-size: 4rem; letter-spacing: -5px;">
                Executive <span style="background: linear-gradient(to right, #4318FF, #FF0080); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">Report.</span>
            </h1>
            <p class="text-muted font-weight-bold" style="letter-spacing: 2px;">CENTRAL ACADEMIC GOVERNANCE</p>
        </div>

        <?php
        $q_all = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
        $k_wali = [];
        $k_lain = [];
        while ($k = mysqli_fetch_assoc($q_all)) {
            if ($k['wali_kelas'] == $user_guru) {
                $k_wali[] = $k;
            } else {
                $k_lain[] = $k;
            }
        }
        $dash_colors = [['#1B2559', '#4318FF'], ['#05CD99', '#064E3B'], ['#FFB800', '#B45309'], ['#F43F5E', '#881337']];
        ?>

        <?php if (!empty($k_wali)): ?>
            <div class="row mb-5">
                <div class="col-lg-4">
                    <h6 class="font-weight-bold text-muted mb-4">MY JURISDICTION</h6>
                    <?php foreach ($k_wali as $idx => $k) {
                        renderKelasCard($k, $idx, $dash_colors[0], 'col-12');
                    } ?>
                    <a href="pilih_cetak.php?id_kelas=<?= $k_wali[0]['id_kelas'] ?>" class="btn-print-lux btn-block text-center text-decoration-none mt-2">
                        <i class="mdi mdi-printer mr-1"></i> FULL ACADEMIC REPORT
                    </a>
                </div>
                <div class="col-lg-8">
                    <h6 class="font-weight-bold text-muted mb-4">ELITE PERFORMANCE WALL</h6>
                    <div class="row">
                        <?php
                        $id_w = $k_wali[0]['id_kelas'];
                        $q_top = mysqli_query($conn, "SELECT s.nama, AVG(n.skor) as rata FROM siswa s JOIN nilai n ON s.id = n.id_siswa WHERE s.id_kelas = '$id_w' GROUP BY s.id ORDER BY rata DESC LIMIT 3");
                        $r = 1;
                        $e_cfg = [
                            1 => ['linear-gradient(135deg, #FFD700, #B8860B)', 'SUPREME', 'mdi-crown'],
                            2 => ['linear-gradient(135deg, #BDC3C7, #2C3E50)', 'PRESTIGE', 'mdi-medal-outline'],
                            3 => ['linear-gradient(135deg, #CD7F32, #5D4037)', 'ELITE', 'mdi-trophy-outline']
                        ];
                        if (mysqli_num_rows($q_top) > 0):
                            while ($top = mysqli_fetch_assoc($q_top)): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="elite-box" style="background: <?= $e_cfg[$r][0] ?>;">
                                        <div style="position: absolute; right: 10px; top: -10px; font-size: 150px; font-weight: 900; color: rgba(255,255,255,0.15); z-index: 1; pointer-events: none; font-family: 'Arial Black', sans-serif;"><?= $r ?></div>

                                        <i class="mdi <?= $e_cfg[$r][2] ?> wm-lux" style="font-size: 70px; opacity: 0.2;"></i>
                                        <div class="rank-tag" style="position:relative; z-index:2;"><?= $e_cfg[$r][1] ?></div>
                                        <div class="mt-auto" style="position:relative; z-index:2;">
                                            <h6 class="text-white font-weight-bold mb-1" style="font-size:11px;"><?= strtoupper($top['nama']) ?></h6>
                                            <div class="text-white font-weight-bold" style="font-size:35px; letter-spacing:-2px;"><?= round($top['rata']) ?><span style="font-size: 14px; opacity: 0.7; margin-left:5px;">AVG</span></div>
                                        </div>
                                        <div class="lux-shine"></div>
                                    </div>
                                </div>
                            <?php $r++;
                            endwhile; ?>
                        <?php else: echo "<div class='col-12'><p class='text-muted'>No data available.</p></div>";
                        endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <h6 class="font-weight-bold text-muted mb-4">GLOBAL UNITS</h6>
        <div class="row">
            <?php $i = 0;
            foreach ($k_lain as $k) {
                renderKelasCard($k, $i, $dash_colors[($i + 1) % 4]);
                $i++;
            } ?>
        </div>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>