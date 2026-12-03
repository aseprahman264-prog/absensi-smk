<?php
session_start();

// 1. INCLUDE KONEKSI & HEADER / SIDEBAR
include '../../includes/config.php';

/** @var mysqli $conn */

// Ambil nama guru dari parameter URL
$nama_guru_param = isset($_GET['guru']) ? trim($_GET['guru']) : '';

if (empty($nama_guru_param)) {
    header("Location: lms_materi.php");
    exit();
}

$nama_guru_esc = mysqli_real_escape_string($conn, $nama_guru_param);

// Ambil detail data guru dari DB untuk NIP
$q_g_info = mysqli_query($conn, "SELECT nip FROM guru WHERE nama = '$nama_guru_esc' OR id = '$nama_guru_esc' LIMIT 1");
$d_g_info = ($q_g_info) ? mysqli_fetch_assoc($q_g_info) : null;
$nip_guru = $d_g_info['nip'] ?? '-';

// QUERY RINGKASAN STATISTIK BERKAS GURU INI
$q_total_mat = mysqli_query($conn, "SELECT COUNT(*) as total FROM materi WHERE nama_guru = '$nama_guru_esc'");
$total_materi_guru = ($q_total_mat) ? (mysqli_fetch_assoc($q_total_mat)['total'] ?? 0) : 0;

// HITUNG BERKAS TIAP TINGKAT: KELAS X, XI, DAN XII
$q_mat_x = mysqli_query($conn, "SELECT COUNT(m.id) as total FROM materi m LEFT JOIN kelas k ON m.id_kelas = k.id_kelas WHERE m.nama_guru = '$nama_guru_esc' AND (k.nama_kelas LIKE 'X %' OR k.nama_kelas LIKE '10 %' OR m.id_kelas LIKE 'X%')");
$total_materi_x = ($q_mat_x) ? (mysqli_fetch_assoc($q_mat_x)['total'] ?? 0) : 0;

$q_mat_xi = mysqli_query($conn, "SELECT COUNT(m.id) as total FROM materi m LEFT JOIN kelas k ON m.id_kelas = k.id_kelas WHERE m.nama_guru = '$nama_guru_esc' AND (k.nama_kelas LIKE 'XI %' OR k.nama_kelas LIKE '11 %' OR m.id_kelas LIKE 'XI%')");
$total_materi_xi = ($q_mat_xi) ? (mysqli_fetch_assoc($q_mat_xi)['total'] ?? 0) : 0;

$q_mat_xii = mysqli_query($conn, "SELECT COUNT(m.id) as total FROM materi m LEFT JOIN kelas k ON m.id_kelas = k.id_kelas WHERE m.nama_guru = '$nama_guru_esc' AND (k.nama_kelas LIKE 'XII %' OR k.nama_kelas LIKE '12 %' OR m.id_kelas LIKE 'XII%')");
$total_materi_xii = ($q_mat_xii) ? (mysqli_fetch_assoc($q_mat_xii)['total'] ?? 0) : 0;

// AMBIL DAFTAR KELAS-KELAS UNIK YANG DIAMPUNYA
$q_kelas_guru = mysqli_query($conn, "SELECT DISTINCT id_kelas FROM materi WHERE nama_guru = '$nama_guru_esc'");

// PALET WARNA CARD KELAS (BEBAS UNGU)
$kelas_gradients = [
    'linear-gradient(135deg, #1D4ED8 0%, #3B82F6 100%)', // Blue Ocean
    'linear-gradient(135deg, #059669 0%, #10B981 100%)', // Emerald Green
    'linear-gradient(135deg, #0284C7 0%, #06B6D4 100%)', // Cyan Teal
    'linear-gradient(135deg, #D97706 0%, #F59E0B 100%)', // Amber Orange
    'linear-gradient(135deg, #DC2626 0%, #EF4444 100%)', // Red Rose
];

// PANGGIL HEADER DAN SIDEBAR
include '../../includes/header.php';
include '../../includes/sidebar.php';

?>

<!-- CDN FLATICON UICONS & ANIMATE.CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-animated {
        animation: slideUpFade 0.5s ease forwards;
    }

    .hero-card-anim-1 {
        animation: slideUpFade 0.5s ease 0.1s both;
    }

    .hero-card-anim-2 {
        animation: slideUpFade 0.5s ease 0.2s both;
    }

    .hero-card-anim-3 {
        animation: slideUpFade 0.5s ease 0.3s both;
    }

    .hero-card-anim-4 {
        animation: slideUpFade 0.5s ease 0.4s both;
    }

    /* 4 CARD HERO ATAS */
    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 18px 20px;
        color: #FFFFFF !important;
        overflow: hidden;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        text-decoration: none !important;
        display: block;
        height: 100%;
    }

    .card-hero:hover {
        transform: translateY(-5px);
        box-shadow: 0 14px 28px rgba(0, 0, 0, 0.18);
    }

    .card-hero-blue {
        background: linear-gradient(135deg, #1D4ED8 0%, #3B82F6 100%);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    }

    .card-hero-amber {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
    }

    .card-hero-red {
        background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%);
    }

    .wm-icon {
        position: absolute;
        bottom: -12px;
        right: -12px;
        font-size: 80px;
        opacity: 0.16;
        color: #FFFFFF !important;
        pointer-events: none;
        transform: rotate(-8deg);
        transition: transform 0.4s ease;
    }

    .card-hero:hover .wm-icon {
        transform: scale(1.15) rotate(0deg);
        opacity: 0.28;
    }

    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        font-weight: 500;
        position: relative;
        z-index: 2;
    }

    .hero-icon-circle {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .hero-val {
        font-size: 24px;
        font-weight: 700;
        margin: 8px 0 2px 0;
        line-height: 1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 10.5px;
        opacity: 0.9;
        font-weight: 400;
        position: relative;
        z-index: 2;
    }

    .badge-luxury-trans {
        padding: 3px 8px;
        border-radius: 14px;
        font-size: 9.5px;
        font-weight: 600;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF !important;
        border: none;
    }

    /* CARD KELAS TARGET SOLID */
    .kelas-card-solid {
        border-radius: 20px;
        padding: 20px;
        color: #FFFFFF !important;
        box-shadow: 0 8px 22px rgba(0, 0, 0, 0.12);
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        position: relative;
        overflow: hidden;
    }

    .kelas-card-solid:hover {
        transform: translateY(-5px);
        box-shadow: 0 16px 30px rgba(0, 0, 0, 0.22);
    }

    .kelas-wm-bg {
        position: absolute;
        right: -12px;
        bottom: -12px;
        font-size: 90px;
        opacity: 0.15;
        color: #FFF;
        pointer-events: none;
        transform: rotate(-8deg);
        transition: transform 0.4s ease;
    }

    .kelas-card-solid:hover .kelas-wm-bg {
        transform: scale(1.1) rotate(0deg);
        opacity: 0.25;
    }

    .kelas-icon-circle {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .stat-glass-box {
        padding: 8px 12px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.18);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.25);
        margin-bottom: 14px;
        position: relative;
        z-index: 2;
    }

    /* BADGE SOLID HIJAU UNTUK TEKS JUMLAH BERKAS */
    .badge-solid-green-sm {
        background: #10B981 !important;
        color: #FFFFFF !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        padding: 3px 9px !important;
        border-radius: 8px !important;
        box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
        display: inline-flex;
        align-items: center;
        gap: 4px;
        letter-spacing: 0.2px;
    }

    .btn-action-solid {
        background: #FFFFFF;
        color: #1E293B !important;
        border: none;
        border-radius: 12px;
        padding: 10px 14px;
        font-size: 11.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none !important;
        position: relative;
        z-index: 2;
    }

    .btn-action-solid:hover {
        transform: translateY(-1.5px);
        background: #F8FAFC;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER TITLE & TOMBOL KEMBALI ELEGAN -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-folder-open"></i></span>
                Detail Distribusi Berkas LMS Guru
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11.5px;">
                Guru Pengampu: <strong class="text-dark ml-1"><?= htmlspecialchars($nama_guru_param) ?></strong> (NIP: <?= htmlspecialchars($nip_guru) ?>)
            </p>
        </div>

        <div>
            <a href="lms_materi.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-inline-flex align-items-center shadow-sm" style="border: 1px solid #E0E5F2; font-size: 12px; height: 36px; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2" style="width: 20px; height: 20px; font-size: 10px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali
            </a>
        </div>
    </div>

    <!-- 4 CARD HERO STATISTIK BERKAS -->
    <div class="row mb-4">
        <!-- CARD 1: TOTAL BERKAS (BLUE HERO) -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-1">
            <div class="card-hero card-hero-blue">
                <i class="fi fi-rr-document wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Berkas</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-document"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_materi_guru) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Semua Berkas Materi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-box"></i> TOTAL</span>
                </div>
            </div>
        </div>

        <!-- CARD 2: BERKAS KELAS X (GREEN HERO) -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-2">
            <div class="card-hero card-hero-green">
                <i class="fi fi-rr-folder wm-icon"></i>
                <div class="hero-top-row">
                    <span>Berkas Kelas X</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-folder"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_materi_x) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tingkat Kelas X</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> KELAS X</span>
                </div>
            </div>
        </div>

        <!-- CARD 3: BERKAS KELAS XI (AMBER HERO) -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-3">
            <div class="card-hero card-hero-amber">
                <i class="fi fi-rr-folder-download wm-icon"></i>
                <div class="hero-top-row">
                    <span>Berkas Kelas XI</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-folder-download"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_materi_xi) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tingkat Kelas XI</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> KELAS XI</span>
                </div>
            </div>
        </div>

        <!-- CARD 4: BERKAS KELAS XII (RED HERO) -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-4">
            <div class="card-hero card-hero-red">
                <i class="fi fi-rr-boxes wm-icon"></i>
                <div class="hero-top-row">
                    <span>Berkas Kelas XII</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-boxes"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_materi_xii) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Tingkat Kelas XII</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-time-fast"></i> KELAS XII</span>
                </div>
            </div>
        </div>
    </div>

    <!-- SEKSI DAFTAR KELAS TARGET GURU -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 16px;">
            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-building"></i></span> Card Daftar Kelas Target Pembelajaran Guru
        </h5>
    </div>

    <!-- MAIN GRID CARD PER KELAS TARGET -->
    <div class="row">
        <?php if ($q_kelas_guru && mysqli_num_rows($q_kelas_guru) > 0): ?>
            <?php
            $c_idx = 0;
            while ($kg = mysqli_fetch_assoc($q_kelas_guru)):
                $id_k_curr = mysqli_real_escape_string($conn, $kg['id_kelas']);
                $bg_solid  = $kelas_gradients[$c_idx % count($kelas_gradients)];
                $c_idx++;

                // AMBIL DETAIL KELAS
                $q_k_name = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_k_curr' LIMIT 1");
                $dk_name = ($q_k_name) ? mysqli_fetch_assoc($q_k_name) : null;
                $nama_kelas_label = $dk_name['nama_kelas'] ?? ($kg['id_kelas'] ?: 'Umum / Semua Kelas');

                // TOTAL MATERI DI KELAS INI
                $q_materi_list = mysqli_query($conn, "SELECT COUNT(*) as total FROM materi WHERE nama_guru = '$nama_guru_esc' AND id_kelas = '$id_k_curr'");
                $total_mat_in_k = ($q_materi_list) ? (mysqli_fetch_assoc($q_materi_list)['total'] ?? 0) : 0;
            ?>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="kelas-card-solid" style="background: <?= $bg_solid ?>;">
                        <i class="fi fi-rr-books kelas-wm-bg"></i>
                        <div>
                            <!-- KEPALA CARD -->
                            <div class="d-flex align-items-center justify-content-between mb-3" style="position: relative; z-index: 2;">
                                <div class="d-flex align-items-center" style="gap: 10px; overflow: hidden;">
                                    <div class="kelas-icon-circle">
                                        <i class="fi fi-rr-graduation-cap"></i>
                                    </div>
                                    <div style="overflow: hidden;">
                                        <h6 class="m-0 font-weight-bold text-truncate" style="font-size: 15px; color: #FFF;" title="<?= htmlspecialchars($nama_kelas_label) ?>">
                                            <?= htmlspecialchars($nama_kelas_label) ?>
                                        </h6>
                                        <small style="font-size: 10.5px; color: rgba(255,255,255,0.85);" class="d-flex align-items-center">
                                            <i class="fi fi-rr-target mr-1" style="font-size: 9px;"></i> Rombel Target Guru
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- STATISTIK BERKAS KECIL DENGAN BADGE SOLID HIJAU & TEKS 10px -->
                            <div class="stat-glass-box">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span style="font-size: 10px; font-weight: 700; color: rgba(255,255,255,0.9);" class="d-flex align-items-center">
                                        <i class="fi fi-rr-document mr-1"></i> JUMLAH MATERI
                                    </span>
                                    <span class="badge-solid-green-sm">
                                        <i class="fi fi-rr-file" style="font-size: 9px;"></i> <?= $total_mat_in_k ?> Berkas
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- TOMBOL MENUJU HALAMAN DETAIL BERKAS PER KELAS -->
                        <a href="lms_materi_kelas_detail.php?guru=<?= urlencode($nama_guru_param) ?>&kelas=<?= urlencode($id_k_curr) ?>" class="btn-action-solid">
                            <i class="fi fi-rr-folder-open" style="font-size: 13px;"></i> Lihat Berkas Kelas <i class="fi fi-rr-arrow-right ml-auto"></i>
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="bg-white p-5 rounded-lg border text-muted shadow-sm" style="border-radius: 20px !important;">
                    <i class="fi fi-rr-box-open d-block mb-2" style="font-size: 40px; color: #CBD5E1;"></i>
                    Guru ini belum membagikan materi ke kelas mana pun.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<?php include '../../includes/footer.php'; ?>