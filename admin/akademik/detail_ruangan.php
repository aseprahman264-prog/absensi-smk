<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

$id_ruangan = isset($_GET['id']) ? mysqli_real_escape_string($conn, trim($_GET['id'])) : '';

$sql_ruangan = "SELECT ruangan.*, kelas.nama_kelas, kelas.wali_kelas, kelas.id_kelas 
                FROM ruangan 
                LEFT JOIN kelas ON ruangan.id_ruangan = kelas.id_ruangan 
                WHERE ruangan.id_ruangan = '$id_ruangan'";
$res_ruangan = mysqli_query($conn, $sql_ruangan);
$data = $res_ruangan ? mysqli_fetch_assoc($res_ruangan) : null;

if (!$data) {
    $_SESSION['error'] = "Data ruangan tidak ditemukan atau sudah dihapus dari sistem.";
    header("Location: data_ruangan.php");
    exit();
}

$id_kelas_aktif = $data['id_kelas'];
$list_siswa     = [];
$jumlah_siswa   = 0;
$jml_laki       = 0;
$jml_perempuan  = 0;

if (!empty($id_kelas_aktif)) {
    $sql_siswa = "SELECT nis, nama, jenis_kelamin 
                  FROM siswa 
                  WHERE id_kelas = '$id_kelas_aktif' 
                    AND (status IS NULL OR LOWER(TRIM(status)) != 'alumni')
                  ORDER BY nama ASC";
    $query_siswa = mysqli_query($conn, $sql_siswa);
    if ($query_siswa) {
        while ($row_s = mysqli_fetch_assoc($query_siswa)) {
            $list_siswa[] = $row_s;
            $jumlah_siswa++;
            $jk = strtoupper(trim($row_s['jenis_kelamin'] ?? ''));
            if ($jk === 'L' || $jk === 'LAKI-LAKI') {
                $jml_laki++;
            } elseif ($jk === 'P' || $jk === 'PEREMPUAN') {
                $jml_perempuan++;
            }
        }
    }
}

$kapasitas_total = (int)($data['kapasitas'] ?? 0);
$sisa_kursi      = max(0, $kapasitas_total - $jumlah_siswa);

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONTS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA LUXURY -->
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(24px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-animated {
        animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 24px 30px;
    }

    a,
    a:hover,
    a:focus {
        text-decoration: none !important;
    }

    /* SYSTEM ICON BADGES (TANPA WARNA UNGU) */
    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    /* BADGE GRADIENT COLORS */
    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: white !important;
    }

    .badge-grad-red {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    .btn-luxury-back {
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        color: #1B2559 !important;
        border-radius: 50px;
        height: 36px;
        padding: 0 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .btn-luxury-back:hover {
        background: #F8FAFC;
        transform: translateY(-2px);
        color: #1B2559 !important;
    }

    .btn-luxury-edit {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: #FFFFFF !important;
        border: none;
        border-radius: 50px;
        height: 36px;
        padding: 0 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(255, 145, 0, 0.3);
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .btn-luxury-edit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(255, 145, 0, 0.4);
        filter: brightness(1.05);
        color: #FFFFFF !important;
    }

    /* ANIMASI STAGGERED CARD HERO */
    .hero-card-anim-1 {
        animation: slideUpFade 0.5s ease 0.1s both;
    }

    .hero-card-anim-2 {
        animation: slideUpFade 0.5s ease 0.18s both;
    }

    .hero-card-anim-3 {
        animation: slideUpFade 0.5s ease 0.26s both;
    }

    .hero-card-anim-4 {
        animation: slideUpFade 0.5s ease 0.34s both;
    }

    /* STYLE 4 CARD HERO ATAS */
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
    }

    .card-hero:hover,
    .card-hero:focus,
    .card-hero:active,
    .card-hero * {
        color: #FFFFFF !important;
        text-decoration: none !important;
    }

    .card-hero:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 32px rgba(59, 130, 246, 0.18);
    }

    .card-hero-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .card-hero-cyan {
        background: linear-gradient(135deg, #0284C7 0%, #06B6D4 100%);
    }

    .card-hero-amber {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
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
        transition: transform 0.4s ease, opacity 0.4s ease;
    }

    .card-hero:hover .wm-icon {
        transform: scale(1.15) rotate(0deg);
        opacity: 0.28;
    }

    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12.5px;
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
        font-size: 21px;
        font-weight: 700;
        margin: 10px 0 4px 0;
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

    /* ELITE CARD */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    .info-item {
        padding: 15px 0;
        border-bottom: 1px dashed #E0E5F2;
    }

    .info-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .info-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748B;
        font-weight: 800;
        display: flex;
        align-items: center;
        margin-bottom: 5px;
    }

    .info-value {
        font-size: 14px;
        color: #1B2559;
        font-weight: 700;
    }

    /* TABLE MODERN UI */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
    }

    .table-modern thead th {
        border: none !important;
        color: #A3AED0 !important;
        font-size: 11px !important;
        letter-spacing: 0.5px;
        padding-bottom: 10px !important;
        text-transform: uppercase;
    }

    .table-modern tbody tr {
        background: #F9FAFD;
        transition: all 0.3s ease;
        border-radius: 14px;
    }

    .table-modern tbody tr:hover {
        transform: translateY(-2px);
        background: #FFFFFF;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
    }

    .table-modern td {
        border: none !important;
        padding: 14px 18px !important;
        color: #1B2559;
        vertical-align: middle;
    }

    .table-modern td:first-child {
        border-radius: 14px 0 0 14px;
    }

    .table-modern td:last-child {
        border-radius: 0 14px 14px 0;
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER DETAIL RUANGAN -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-eye"></i></span>
                Detail Ruangan <?= htmlspecialchars($data['nama_ruangan']) ?>
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Informasi kapasitas, alokasi kelas, dan daftar siswa penghuni ruangan
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <a href="edit_ruangan.php?id=<?= $data['id_ruangan'] ?>" class="btn-luxury-edit">
                <span class="icon-badge icon-badge-sm" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-edit"></i></span> Edit Ruangan
            </a>
            <a href="data_ruangan.php" class="btn-luxury-back">
                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Data Ruangan
            </a>
        </div>
    </div>

    <!-- 4 CARDS HERO STATISTIK DETAIL RUANGAN -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-1">
            <a href="#" class="card-hero card-hero-blue">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Kapasitas Ruang</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($kapasitas_total); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Daya Tampung Maksimal</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-building"></i> KAPASITAS</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 hero-card-anim-2">
            <a href="#" class="card-hero card-hero-cyan">
                <i class="fi fi-rr-graduation-cap wm-icon"></i>
                <div class="hero-top-row">
                    <span>Siswa Penghuni</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-graduation-cap"></i></div>
                </div>
                <div class="hero-val"><?= number_format($jumlah_siswa); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub"><?= !empty($data['nama_kelas']) ? 'Kelas ' . htmlspecialchars($data['nama_kelas']) : 'Belum Ada Rombel'; ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-user"></i> TERISI</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 mb-3 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-venus-mars wm-icon"></i>
                <div class="hero-top-row">
                    <span>Demografi L / P</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-venus-mars"></i></div>
                </div>
                <div class="hero-val"><?= $jml_laki; ?>/<?= $jml_perempuan; ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Komposisi Siswa Aktif</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> GENDER</span>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-green">
                <i class="fi fi-rr-check-circle wm-icon"></i>
                <div class="hero-top-row">
                    <span>Sisa Kursi</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-check-circle"></i></div>
                </div>
                <div class="hero-val"><?= number_format($sisa_kursi); ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Slot Tempat Duduk Kosong</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-flag"></i> TERSEDIA</span>
                </div>
            </a>
        </div>
    </div>

    <div class="row">
        <!-- PANEL INFORMASI RUANGAN -->
        <div class="col-lg-4 mb-4">
            <div class="elite-card reveal">
                <div class="d-flex align-items-center mb-4 pb-3" style="border-bottom: 1.5px dashed #E2E8F0;">
                    <span class="icon-badge badge-grad-blue mr-3" style="width: 46px; height: 46px; font-size: 20px; border-radius: 14px;">
                        <i class="fi fi-rr-building"></i>
                    </span>
                    <div>
                        <h5 class="font-weight-bold m-0" style="color: #1B2559; font-size: 16px;"><?= htmlspecialchars($data['nama_ruangan']) ?></h5>
                        <span style="background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%); color: white; padding: 3px 11px; border-radius: 50px; font-weight: 700; font-size: 10px; display: inline-block; margin-top: 4px;">
                            <?= htmlspecialchars($data['kode_ruangan']) ?>
                        </span>
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">
                        <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-door-open"></i></span> Pengguna Tetap
                    </span>
                    <span class="info-value">
                        <?= !empty($data['nama_kelas']) ? 'Kelas ' . htmlspecialchars($data['nama_kelas']) : 'Belum Ada Kelas' ?>
                    </span>
                </div>

                <div class="info-item">
                    <span class="info-label">
                        <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-user"></i></span> Wali Kelas
                    </span>
                    <span class="info-value">
                        <?= !empty($data['wali_kelas']) ? htmlspecialchars($data['wali_kelas']) : 'Tidak Terdaftar' ?>
                    </span>
                </div>

                <div class="info-item">
                    <span class="info-label">
                        <span class="icon-badge icon-badge-sm badge-grad-green mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-users"></i></span> Kapasitas Ruang
                    </span>
                    <span class="info-value">
                        <?= htmlspecialchars($data['kapasitas']) ?> Siswa
                    </span>
                </div>
            </div>
        </div>

        <!-- PANEL DAFTAR SISWA -->
        <div class="col-lg-8">
            <div class="elite-card reveal">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-3" style="border-bottom: 1.5px dashed #E2E8F0; flex-wrap: wrap; gap: 10px;">
                    <h5 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 15px;">
                        <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-users"></i></span>
                        Daftar Siswa Penghuni
                    </h5>
                    <span style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); color: white; padding: 5px 14px; border-radius: 50px; font-weight: 700; font-size: 11px; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="fi fi-rr-graduation-cap"></i> <?= $jumlah_siswa ?> SISWA TERDAFTAR
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="padding-left: 18px !important; width: 50px;">#</th>
                                <th>
                                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-key"></i></span> NIS
                                </th>
                                <th>
                                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Nama Siswa
                                </th>
                                <th class="text-center" style="padding-right: 18px !important;">
                                    <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-venus-mars"></i></span> Gender
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($list_siswa)): ?>
                                <?php $no = 1;
                                foreach ($list_siswa as $s):
                                    $jk_raw  = strtoupper(trim($s['jenis_kelamin'] ?? ''));
                                    $is_laki = ($jk_raw === 'L' || $jk_raw === 'LAKI-LAKI');
                                    $jk_text = $is_laki ? 'Laki-Laki' : 'Perempuan';
                                ?>
                                    <tr>
                                        <td style="padding-left: 18px !important;" class="font-weight-bold text-muted">
                                            <?= str_pad($no++, 2, "0", STR_PAD_LEFT) ?>
                                        </td>
                                        <td>
                                            <span class="font-weight-bold" style="color: #1B2559; font-size: 12px;"><?= htmlspecialchars($s['nis'] ?? '-') ?></span>
                                        </td>
                                        <td>
                                            <span class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?= htmlspecialchars($s['nama']) ?></span>
                                        </td>
                                        <td class="text-center" style="padding-right: 18px !important;">
                                            <span style="background: <?= $is_laki ? 'linear-gradient(135deg, #3B82F6, #1D4ED8)' : 'linear-gradient(135deg, #FF9100, #FF6D00)'; ?>; color: white; padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 11px; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fi <?= $is_laki ? 'fi-rr-man-head' : 'fi-rr-woman-head'; ?>"></i> <?= $jk_text ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted small">
                                        <span class="icon-badge badge-grad-cyan mb-2" style="width: 40px; height: 40px; font-size: 18px; border-radius: 12px;"><i class="fi fi-rr-door-open"></i></span>
                                        <div class="font-weight-bold mt-2">Tidak ada siswa yang terdaftar di ruangan/kelas ini.</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 100);
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>