<?php
session_start();

// 1. INCLUDE KONEKSI & HEADER / SIDEBAR
include '../../includes/config.php';
/** @var mysqli $conn */

// Ambil data setting sekolah
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = mysqli_fetch_array($query_set);

$logo_sekolah = $s['logo_sekolah'] ?? 'default.png';
$nama_sekolah = $s['nama_sekolah'] ?? 'SMK';

// --- LOGIKA FILTER & PENCARIAN DATABASE MONITORING ---
$filter_mapel  = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, $_GET['mapel']) : '';
$search_query  = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

$where_clause = " WHERE 1=1 ";
if ($filter_mapel != '') {
    $where_clause .= " AND mapel = '$filter_mapel' ";
}
if ($search_query != '') {
    $where_clause .= " AND (judul_materi LIKE '%$search_query%' OR nama_guru LIKE '%$search_query%' OR mapel LIKE '%$search_query%') ";
}

// QUERY STATISTIK MONITORING REAL DATABASE
$res_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM materi");
$total_materi = ($res_total) ? (mysqli_fetch_assoc($res_total)['total'] ?? 0) : 0;

$res_guru = mysqli_query($conn, "SELECT COUNT(DISTINCT nama_guru) as total FROM materi WHERE nama_guru IS NOT NULL AND nama_guru != ''");
$total_guru_aktif = ($res_guru) ? (mysqli_fetch_assoc($res_guru)['total'] ?? 0) : 0;

$res_mapel = mysqli_query($conn, "SELECT COUNT(DISTINCT mapel) as total FROM materi WHERE mapel IS NOT NULL AND mapel != ''");
$total_mapel_aktif = ($res_mapel) ? (mysqli_fetch_assoc($res_mapel)['total'] ?? 0) : 0;

$res_kelas = mysqli_query($conn, "SELECT COUNT(DISTINCT id_kelas) as total FROM materi WHERE id_kelas IS NOT NULL AND id_kelas != ''");
$total_kelas_aktif = ($res_kelas) ? (mysqli_fetch_assoc($res_kelas)['total'] ?? 0) : 0;

// AMBIL DAFTAR GURU UNIK YANG MEMILIKI MATERI
$query_guru_list = "
    SELECT DISTINCT nama_guru, id_guru 
    FROM materi 
    $where_clause
    ORDER BY nama_guru ASC
";
$data_guru = mysqli_query($conn, $query_guru_list);

// PANGGIL HEADER DAN SIDEBAR
include '../../includes/header.php';
include '../../includes/sidebar.php';

?>

<!-- CDN FLATICON UICONS & ANIMATE.CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA -->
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

    /* ANIMASI STAGGERED CARD HERO (PERSIS DATA GURU) */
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

    /* STYLE CARD HERO (PERSIS DATA_GURU.PHP) */
    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 20px;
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
        box-shadow: 0 16px 32px rgba(67, 24, 255, 0.18);
    }

    .card-hero-purple {
        background: linear-gradient(135deg, #4318FF 0%, #6AD2FF 100%);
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

    /* WATERMARK ICON FLATICON */
    .wm-icon {
        position: absolute;
        bottom: -12px;
        right: -12px;
        font-size: 85px;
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
        font-size: 13px;
        font-weight: 500;
        position: relative;
        z-index: 2;
    }

    .hero-icon-circle {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .hero-val {
        font-size: 24px;
        font-weight: 700;
        margin: 10px 0 2px 0;
        line-height: 1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 11px;
        opacity: 0.9;
        font-weight: 400;
        position: relative;
        z-index: 2;
    }

    .badge-luxury-trans {
        padding: 3px 9px;
        border-radius: 14px;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF !important;
        border: none;
    }

    /* CARD IDENTITAS GURU */
    .guru-card-luxury {
        background: #FFFFFF;
        border-radius: 20px;
        border: 1px solid #E0E5F2;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
        padding: 18px;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        position: relative;
        overflow: hidden;
    }

    .guru-card-luxury:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 28px rgba(67, 24, 255, 0.12);
        border-color: #4318FF;
    }

    /* BADGE SOFT TRANSLUCENT */
    .badge-translucent {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        border: 1px solid transparent;
    }

    .badge-trans-blue {
        background-color: rgba(59, 130, 246, 0.1);
        color: #1D4ED8;
        border-color: rgba(59, 130, 246, 0.2);
    }

    .badge-trans-green {
        background-color: rgba(16, 185, 129, 0.1);
        color: #047857;
        border-color: rgba(16, 185, 129, 0.2);
    }

    .badge-trans-purple {
        background-color: rgba(124, 58, 237, 0.1);
        color: #6D28D9;
        border-color: rgba(124, 58, 237, 0.2);
    }

    .avatar-guru-img {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        box-shadow: 0 3px 8px rgba(67, 24, 255, 0.2);
        border: 2px solid #FFFFFF;
        flex-shrink: 0;
    }

    .btn-view-materi {
        background: linear-gradient(135deg, #4318FF 0%, #6AD2FF 100%);
        color: #FFFFFF !important;
        border: none;
        border-radius: 12px;
        padding: 9px 14px;
        font-size: 11px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        box-shadow: 0 4px 12px rgba(67, 24, 255, 0.25);
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none !important;
    }

    .btn-view-materi:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(67, 24, 255, 0.38);
    }
</style>

<div class="main-content page-animated">

    <!-- HEADER MONITORING LMS -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-database"></i></span>
                Monitoring Materi Pembelajaran LMS
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Pilih Card Guru untuk melihat detail distribusi kelas & berkas materi yang di-upload
            </p>
        </div>
        <span class="badge badge-solid-green d-flex align-items-center px-3 py-2" style="font-size: 11px; border-radius: 10px; background: linear-gradient(135deg, #10B981, #059669); color: #FFF;">
            <i class="fi fi-rr-eye mr-2" style="font-size: 12px;"></i> MODE MONITORING ADMIN
        </span>
    </div>

    <!-- CARDS HERO DISAMAKAN PERSIS DENGAN DATA_GURU.PHP (4 COLUMNS HERO) -->
    <div class="row mb-3">
        <!-- TOTAL GURU -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-1">
            <a href="lms_materi.php" class="card-hero card-hero-purple">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Guru Kontributor</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_guru_aktif) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Guru Upload Materi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> KONTRIBUTOR</span>
                </div>
            </a>
        </div>

        <!-- TOTAL MATERI -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-2">
            <a href="lms_materi.php" class="card-hero card-hero-green">
                <i class="fi fi-rr-document wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Materi</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-document"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_materi) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Berkas Tersimpan</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> TOTAL</span>
                </div>
            </a>
        </div>

        <!-- MAPEL AKTIF -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-3">
            <a href="#" class="card-hero card-hero-amber">
                <i class="fi fi-rr-book-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Mata Pelajaran</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-book-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_mapel_aktif) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Mapel Terisi</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-time-fast"></i> MAPEL</span>
                </div>
            </a>
        </div>

        <!-- KELAS TARGET -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-building wm-icon"></i>
                <div class="hero-top-row">
                    <span>Kelas Target</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_kelas_aktif) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Rombel Terjangkau</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-boxes"></i> KELAS</span>
                </div>
            </a>
        </div>
    </div>

    <!-- FILTER BARIS -->
    <div class="filter-wrapper animate__animated animate__fadeIn mb-3">
        <form id="filterForm" action="" method="GET" class="row align-items-center form-row">
            <div class="col-md-6 my-1">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px; border-color: #E0E5F2;">
                            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-search"></i></span>
                        </span>
                    </div>
                    <input type="text" id="autoSearch" name="q" class="form-control search-input border-left-0" placeholder="Cari Nama Guru, Mapel..." value="<?= htmlspecialchars($search_query) ?>" autocomplete="off">
                </div>
            </div>
            <div class="col-md-4 my-1">
                <select name="mapel" class="form-control select-filter" onchange="this.form.submit()">
                    <option value="">-- Semua Mapel --</option>
                    <?php
                    $q_opt_mapel = mysqli_query($conn, "SELECT DISTINCT mapel FROM materi WHERE mapel IS NOT NULL AND mapel != '' ORDER BY mapel ASC");
                    if ($q_opt_mapel) {
                        while ($mp = mysqli_fetch_assoc($q_opt_mapel)) {
                            $sel = ($filter_mapel == $mp['mapel']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($mp['mapel']) . "' $sel>" . htmlspecialchars($mp['mapel']) . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-2 my-1 d-flex">
                <a href="lms_materi.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center w-100 justify-content-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                    <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-refresh"></i></span> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- MAIN GRID CARD IDENTITAS GURU -->
    <div class="row">
        <?php if ($data_guru && mysqli_num_rows($data_guru) > 0): ?>
            <?php
            while ($g = mysqli_fetch_assoc($data_guru)):
                $nama_guru_curr = $g['nama_guru'];
                $id_guru_curr   = $g['id_guru'];
                $nama_guru_esc  = mysqli_real_escape_string($conn, $nama_guru_curr);

                // CARI DATA GURU DARI DATABASE UNTUK AMBIL FOTO REAL & NIP
                $q_g_detail = mysqli_query($conn, "SELECT id, nip, foto, jenis_kelamin FROM guru WHERE id = '$id_guru_curr' OR nama = '$nama_guru_esc' OR nip = '$id_guru_curr' LIMIT 1");
                $d_g = ($q_g_detail) ? mysqli_fetch_assoc($q_g_detail) : null;
                $nip_guru  = $d_g['nip'] ?? '-';
                $foto_db   = $d_g['foto'] ?? '';
                $jk_guru   = $d_g['jenis_kelamin'] ?? 'L';

                // LOGIKA RETRIEVE FOTO REAL
                if (!empty($foto_db) && file_exists(__DIR__ . '/../../assets/img/guru/' . $foto_db)) {
                    $avatar_path = "../../assets/img/guru/" . $foto_db;
                } elseif (!empty($foto_db) && file_exists(__DIR__ . '/../../uploads/guru/' . $foto_db)) {
                    $avatar_path = "../../uploads/guru/" . $foto_db;
                } else {
                    $avatar_path = "https://ui-avatars.com/api/?name=" . urlencode($nama_guru_curr) . "&background=4318FF&color=fff&bold=true";
                }

                // KELAS TARGET & TOTAL MATERI
                $q_kelas_list = mysqli_query($conn, "SELECT DISTINCT id_kelas FROM materi WHERE nama_guru = '$nama_guru_esc' " . ($filter_mapel ? "AND mapel = '$filter_mapel'" : ""));
                $total_kelas_dijangkau = mysqli_num_rows($q_kelas_list);

                $q_total_materi_guru = mysqli_query($conn, "SELECT COUNT(*) as total FROM materi WHERE nama_guru = '$nama_guru_esc' " . ($filter_mapel ? "AND mapel = '$filter_mapel'" : ""));
                $total_mat_guru = ($q_total_materi_guru) ? (mysqli_fetch_assoc($q_total_materi_guru)['total'] ?? 0) : 0;

                if ($total_mat_guru == 0) continue;
            ?>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="guru-card-luxury">
                        <div>
                            <!-- PROFIL GURU & FOTO -->
                            <div class="d-flex align-items-center mb-3" style="gap: 12px;">
                                <img src="<?= $avatar_path ?>" class="avatar-guru-img" alt="Foto Guru">
                                <div style="overflow: hidden;">
                                    <h6 class="m-0 font-weight-bold text-truncate" style="font-size: 13px; color: #1B2559;" title="<?= htmlspecialchars($nama_guru_curr) ?>">
                                        <?= htmlspecialchars($nama_guru_curr) ?>
                                        <span class="badge badge-pill <?= $jk_guru == 'P' ? 'badge-light text-danger' : 'badge-light text-primary' ?>" style="font-size: 9px;">
                                            <?= $jk_guru == 'P' ? 'P' : 'L' ?>
                                        </span>
                                    </h6>
                                    <small class="text-muted d-flex align-items-center mt-1" style="font-size: 10px;">
                                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span>
                                        NIP: <?= htmlspecialchars($nip_guru) ?>
                                    </small>
                                </div>
                            </div>

                            <!-- RINGKASAN BADGES -->
                            <div class="d-flex flex-wrap mb-3" style="gap: 6px;">
                                <span class="badge-translucent badge-trans-blue">
                                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-building"></i></span>
                                    <?= $total_kelas_dijangkau ?> Kelas Target
                                </span>
                                <span class="badge-translucent badge-trans-purple">
                                    <span class="icon-badge icon-badge-sm badge-grad-purple" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-document"></i></span>
                                    <?= $total_mat_guru ?> Berkas
                                </span>
                            </div>
                        </div>

                        <!-- TOMBOL MENUJU HALAMAN DETAIL -->
                        <a href="lms_materi_detail.php?guru=<?= urlencode($nama_guru_curr) ?>" class="btn-view-materi">
                            <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-folder-open"></i></span>
                            Lihat Kelas & Berkas <i class="fi fi-rr-arrow-right ml-auto"></i>
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="bg-white p-5 rounded-lg border text-muted shadow-sm" style="border-radius: 20px !important;">
                    <i class="fi fi-rr-box-open d-block mb-3" style="font-size: 45px; color: #CBD5E1;"></i>
                    <h6 class="font-weight-bold" style="color: #1E293B;">Belum Ada Data Guru Kontributor</h6>
                    <p class="small mb-0">Tidak ditemukan materi pembelajaran di sistem.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        let timerSearch;
        $('#autoSearch').on('keyup input', function() {
            clearTimeout(timerSearch);
            timerSearch = setTimeout(function() {
                $('#filterForm').submit();
            }, 500);
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>