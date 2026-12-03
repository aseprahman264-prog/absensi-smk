<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- 1. LOGIKA FILTER & PAGINATION ---
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page > 1) ? ($page * $limit) - $limit : 0;

$filter_jurusan = isset($_GET['jurusan']) ? mysqli_real_escape_string($conn, $_GET['jurusan']) : '';
$search_query   = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

$where_clause = " WHERE 1=1 ";
if ($filter_jurusan != '') {
    $where_clause .= " AND k.id_jurusan = '$filter_jurusan' ";
}
if ($search_query != '') {
    $where_clause .= " AND (k.nama_kelas LIKE '%$search_query%' OR k.wali_kelas LIKE '%$search_query%' OR r.nama_ruangan LIKE '%$search_query%') ";
}

// --- 2. QUERY UTAMA (RELASI KE JURUSAN, RUANGAN, GURU NIP & SISWA AKTIF ONLY) ---
$sql_tabel = "SELECT k.*, j.nama_jurusan, r.nama_ruangan, g.nip as nip_wali,
        (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas AND (s.status = 'Aktif' OR s.status IS NULL OR s.status != 'Alumni')) as jml_siswa 
        FROM kelas k 
        LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan 
        LEFT JOIN ruangan r ON k.id_ruangan = r.id_ruangan
        LEFT JOIN guru g ON k.wali_kelas = g.nama
        $where_clause 
        ORDER BY k.nama_kelas ASC 
        LIMIT $start, $limit";

$ambildata = mysqli_query($conn, $sql_tabel);

// --- 3. AMBIL DATA SETTING ---
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = mysqli_fetch_assoc($query_set);

// --- 4. STATISTIK (HANYA MENGHITUNG SISWA AKTIF GLOBAL) ---
$stat_query = mysqli_query($conn, "
    SELECT 
        (SELECT COUNT(*) FROM kelas) as total_kelas,
        (SELECT COUNT(*) FROM jurusan) as total_jurusan,
        (SELECT COUNT(*) FROM siswa WHERE status = 'Aktif' OR status IS NULL OR status != 'Alumni') as total_siswa
");
$stats = mysqli_fetch_assoc($stat_query);

$total_kelas = $stats['total_kelas'] ?: 0;
$total_jurusan = $stats['total_jurusan'] ?: 0;
$total_siswa_global = $stats['total_siswa'] ?: 0;
$total_kapasitas = $total_kelas * 36;

// Pagination Data
$total_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM kelas k LEFT JOIN ruangan r ON k.id_ruangan = r.id_ruangan $where_clause");
$total_data = mysqli_fetch_assoc($total_res)['total'] ?? 0;
$pages = ceil($total_data / $limit);

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & ANIMATE.CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA -->
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    /* KEYFRAMES ANIMASI HALAMAN BUKA ELEGAN */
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

    /* ANIMASI STAGGERED CARD HERO */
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

    /* STYLE CARD HERO LUXURY */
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

    /* TOMBOL TAMBAH KELAS HIJAU NEON */
    .btn-tambah-kelas {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
        border: none !important;
        height: 36px;
        font-size: 12px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        text-decoration: none !important;
        color: #FFFFFF !important;
        transition: all 0.2s ease;
    }

    .btn-tambah-kelas:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
    }

    /* BADGE NIP SOLID HIJAU NEON */
    .badge-solid-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF !important;
        border-radius: 50px;
        padding: 4px 11px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.3px;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER WITH BADGE ICON HIJAU NEON -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-building"></i></span>
                Database Kelas & Rombel
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Manajemen ruang kelas, wali kelas, program keahlian, dan lokasi ruangan
            </p>
        </div>
        <!-- TOMBOL TAMBAH KELAS HIJAU NEON -->
        <a href="tambah_kelas.php" class="btn btn-tambah-kelas rounded-pill px-3 font-weight-bold d-flex align-items-center">
            <span class="icon-badge icon-badge-sm badge-grad-green mr-2" style="background: rgba(255,255,255,0.2);"><i class="fi fi-rr-add"></i></span> Tambah Kelas
        </a>
    </div>

    <!-- CARDS HERO STAGGERED -->
    <div class="row mb-3">
        <!-- TOTAL KELAS -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-1">
            <a href="data_kelas.php" class="card-hero card-hero-purple">
                <i class="fi fi-rr-building wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Kelas</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-building"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_kelas) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Rombel Aktif</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> TOTAL</span>
                </div>
            </a>
        </div>

        <!-- PROGRAM KEAHLIAN -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-2">
            <a href="data_kelas.php" class="card-hero card-hero-green">
                <i class="fi fi-rr-diploma wm-icon"></i>
                <div class="hero-top-row">
                    <span>Program Keahlian</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-diploma"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_jurusan) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Jurusan Terdaftar</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-check-circle"></i> JURUSAN</span>
                </div>
            </a>
        </div>

        <!-- TOTAL SISWA AKTIF -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-3">
            <a href="data_kelas.php" class="card-hero card-hero-amber">
                <i class="fi fi-rr-users wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Siswa</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_siswa_global) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Siswa Aktif</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-user"></i> TERDAFTAR</span>
                </div>
            </a>
        </div>

        <!-- KAPASITAS -->
        <div class="col-md-3 mb-2 mb-md-0 hero-card-anim-4">
            <a href="#" class="card-hero card-hero-red">
                <i class="fi fi-rr-door-open wm-icon"></i>
                <div class="hero-top-row">
                    <span>Kapasitas</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-door-open"></i></div>
                </div>
                <div class="hero-val">± <?= number_format($total_kapasitas) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Daya Tampung Ruang</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-box"></i> MAKSIMAL</span>
                </div>
            </a>
        </div>
    </div>

    <!-- FILTER BARIS -->
    <div class="filter-wrapper animate__animated animate__fadeIn">
        <form id="filterForm" action="" method="GET" class="row align-items-center form-row">
            <div class="col-md-5 my-1">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px; border-color: #E0E5F2;">
                            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-search"></i></span>
                        </span>
                    </div>
                    <input type="text" id="autoSearch" name="q" class="form-control search-input border-left-0" placeholder="Cari Nama Kelas, Wali Kelas, Ruangan..." value="<?= htmlspecialchars($search_query) ?>" autocomplete="off">
                </div>
            </div>

            <div class="col-md-3 my-1">
                <select name="jurusan" class="form-control select-filter" onchange="this.form.submit()">
                    <option value="">-- Semua Jurusan --</option>
                    <?php
                    $q_jur = mysqli_query($conn, "SELECT * FROM jurusan ORDER BY nama_jurusan ASC");
                    while ($j = mysqli_fetch_assoc($q_jur)) {
                        $sel = ($filter_jurusan == $j['id_jurusan']) ? 'selected' : '';
                        echo "<option value='{$j['id_jurusan']}' $sel>{$j['nama_jurusan']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-2 my-1">
                <select name="limit" class="form-control select-filter" onchange="this.form.submit()">
                    <option value="10" <?= ($limit == 10) ? 'selected' : '' ?>>10 Data</option>
                    <option value="20" <?= ($limit == 20) ? 'selected' : '' ?>>20 Data</option>
                    <option value="50" <?= ($limit == 50) ? 'selected' : '' ?>>50 Data</option>
                </select>
            </div>

            <div class="col-md-2 my-1 d-flex">
                <a href="data_kelas.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center w-100 justify-content-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                    <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-refresh"></i></span> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- TABEL DATA KELAS -->
    <div class="table-card animate__animated animate__fadeInUp">
        <div class="table-responsive">
            <table class="table table-hover table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="text-muted uppercase" style="background: #F9FAFD; letter-spacing: 0.5px; font-size: 11px;">
                        <th class="border-0 py-3 pl-3" style="width: 22%;">
                            <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-building"></i></span> Nama Kelas & Ruangan
                        </th>
                        <th class="border-0 py-3" style="width: 24%;">
                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-diploma"></i></span> Jurusan / Program
                        </th>
                        <th class="border-0 py-3" style="width: 27%;">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-user font-weight-bold"></i></span> Wali Kelas
                        </th>
                        <th class="border-0 py-3" style="width: 15%;">
                            <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-users"></i></span> Jumlah Siswa
                        </th>
                        <th class="border-0 py-3 text-center" style="width: 12%;">
                            <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-settings-sliders"></i></span> Aksi
                        </th>
                    </tr>
                </thead>
                <tbody style="color: #1B2559; font-weight: 500;">
                    <?php if ($ambildata && mysqli_num_rows($ambildata) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($ambildata)): ?>
                            <tr>
                                <td class="py-3 pl-3">
                                    <?php
                                    $namaKelas = !empty($row['nama_kelas']) ? strtoupper($row['nama_kelas']) : 'N/A';
                                    if (strpos($namaKelas, 'TKJ') !== false) {
                                        $badge_grad = 'badge-grad-blue';
                                        $icon_kelas = 'fi-rr-network';
                                    } elseif (strpos($namaKelas, 'TKR') !== false) {
                                        $badge_grad = 'badge-grad-red';
                                        $icon_kelas = 'fi-rr-settings';
                                    } else {
                                        $badge_grad = 'badge-grad-purple';
                                        $icon_kelas = 'fi-rr-graduation-cap';
                                    }
                                    ?>
                                    <div class="d-flex flex-column">
                                        <div>
                                            <span class="badge-kelas <?= $badge_grad ?>" style="color: white !important;">
                                                <span class="icon-badge icon-badge-sm <?= $badge_grad ?>" style="width: 16px; height: 16px; font-size: 8px;">
                                                    <i class="fi <?= $icon_kelas ?>"></i>
                                                </span>
                                                <?= htmlspecialchars($namaKelas) ?>
                                            </span>
                                        </div>
                                        <!-- MENAMPILKAN LOKASI RUANGAN KELAS -->
                                        <small class="text-muted d-flex align-items-center mt-1" style="font-size: 10px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 13px; height: 13px; font-size: 7px;"><i class="fi fi-rr-door-open"></i></span>
                                            <?= !empty($row['nama_ruangan']) ? htmlspecialchars($row['nama_ruangan']) : 'Ruangan Belum Diatur' ?>
                                        </small>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <?php
                                    $raw_jurusan = isset($row['nama_jurusan']) ? $row['nama_jurusan'] : '';
                                    $jurusan = strtoupper($raw_jurusan);

                                    if (strpos($jurusan, 'TKJ') !== false || strpos($jurusan, 'KOMPUTER') !== false) {
                                        $jur_grad = 'badge-grad-blue';
                                        $jur_icon = 'fi-rr-network';
                                        $label = "Teknik Komputer dan Jaringan";
                                    } elseif (strpos($jurusan, 'TKR') !== false || strpos($jurusan, 'KENDARAAN') !== false) {
                                        $jur_grad = 'badge-grad-orange';
                                        $jur_icon = 'fi-rr-settings';
                                        $label = "Teknik Kendaraan Ringan";
                                    } else {
                                        $jur_grad = 'badge-grad-purple';
                                        $jur_icon = 'fi-rr-book-alt';
                                        $label = !empty($raw_jurusan) ? $raw_jurusan : 'UMUM';
                                    }
                                    ?>
                                    <span class="badge-jurusan-custom <?= $jur_grad ?>">
                                        <span class="icon-badge icon-badge-sm <?= $jur_grad ?>" style="width: 14px; height: 14px; font-size: 8px;">
                                            <i class="fi <?= $jur_icon ?>"></i>
                                        </span>
                                        <?= htmlspecialchars($label) ?>
                                    </span>
                                </td>

                                <!-- KOLOM WALI KELAS & NIP (BADGE SOLID HIJAU NEON) -->
                                <td class="py-3">
                                    <?php if (!empty($row['wali_kelas'])): ?>
                                        <div class="d-flex flex-column">
                                            <!-- NAMA GURU -->
                                            <span class="font-weight-bold" style="font-size: 12.5px; color: #1B2559;">
                                                <?= htmlspecialchars($row['wali_kelas']) ?>
                                            </span>

                                            <!-- BADGE SOLID HIJAU NEON FOR NIP -->
                                            <span class="badge badge-solid-green mt-1 d-inline-flex align-items-center" style="width: fit-content; gap: 4px;">
                                                <i class="fi fi-rr-id-badge" style="font-size: 9px;"></i>
                                                NIP. <?= !empty($row['nip_wali']) ? htmlspecialchars($row['nip_wali']) : (isset($row['nip']) ? htmlspecialchars($row['nip']) : '-') ?>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex align-items-center">
                                            <span class="badge badge-grad-red d-inline-flex align-items-center" style="font-size: 10px; padding: 4px 10px; border-radius: 50px; font-weight: 700; gap: 4px;">
                                                <i class="fi fi-rr-info" style="font-size: 9px;"></i>
                                                Belum Ditentukan
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="py-3">
                                    <div class="d-flex align-items-center" style="font-size: 12px;">
                                        <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-users"></i></span>
                                        <span class="font-weight-bold"><?= $row['jml_siswa'] ?></span>
                                        <span class="text-muted ml-1" style="font-size: 11px;">/ 36 Kapasitas</span>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <div class="d-flex justify-content-center" style="gap: 6px;">
                                        <a href="detail_kelas.php?id=<?= $row['id_kelas'] ?>" class="btn-circle-action badge-grad-green" title="Lihat Siswa"><i class="fi fi-rr-eye"></i></a>
                                        <a href="edit_kelas.php?id=<?= $row['id_kelas'] ?>" class="btn-circle-action badge-grad-blue" title="Edit"><i class="fi fi-rr-edit"></i></a>
                                        <button onclick="hapusKelas('<?= $row['id_kelas'] ?>', '<?= addslashes($row['nama_kelas']) ?>')" class="btn-circle-action badge-grad-red" title="Hapus"><i class="fi fi-rr-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted small">Belum ada data kelas atau tidak ditemukan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PAGINASI -->
    <?php if ($pages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center mb-0">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                        <a class="page-link shadow-sm" href="?page=<?= $i ?>&limit=<?= $limit ?>&jurusan=<?= urlencode($filter_jurusan) ?>&q=<?= urlencode($search_query) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    // INJEKSI STYLE MENGHILANGKAN GARIS HITAM SWEETALERT2
    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    // FUNGSI DUAL-RING SPINNER LOADING
    function showActionSpinner(titleText, subText, callback) {
        Swal.fire({
            title: '',
            html: `
                <style>
                    .swal2-popup { 
                        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; 
                        border-radius: 24px !important; 
                        padding: 24px 20px !important; 
                        width: 320px !important; 
                    }
                    .dual-ring-wrapper {
                        position: relative;
                        width: 60px; height: 60px; margin: 6px auto 14px;
                        display: flex; align-items: center; justify-content: center;
                    }
                    .ring-outer {
                        position: absolute; width: 100%; height: 100%;
                        border: 4px solid rgba(16, 185, 129, 0.15);
                        border-top-color: #10B981; border-right-color: #3B82F6;
                        border-bottom-color: #7A52F4; border-radius: 50%;
                        animation: ringRotate 0.9s linear infinite;
                    }
                    .ring-inner {
                        position: absolute; width: 68%; height: 68%;
                        border: 3.5px solid rgba(59, 130, 246, 0.15);
                        border-top-color: #3B82F6; border-left-color: #EF4444;
                        border-radius: 50%; animation: ringRotateReverse 0.7s linear infinite;
                    }
                    .ring-icon { font-size: 22px; color: #10B981; }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-building ring-icon"></i>
                </div>
                <div class="spin-title">${titleText}</div>
                <div class="spin-sub">${subText}</div>
            `,
            showConfirmButton: false,
            allowOutsideClick: false,
            timer: 1000
        }).then(() => {
            if (typeof callback === 'function') callback();
        });
    }

    // KONFIRMASI HAPUS KELAS
    function hapusKelas(id, nama) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup {
                        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
                        border-radius: 24px !important;
                        padding: 24px 20px !important;
                        width: 340px !important;
                    }
                    .delete-icon-box {
                        width: 62px; height: 62px; background: #FEF2F2;
                        border: 2.5px solid #EF4444; border-radius: 50%;
                        display: flex; align-items: center; justify-content: center;
                        margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18);
                    }
                    .delete-icon-box i { font-size: 30px; color: #EF4444 !important; line-height: 1; }
                    .delete-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .delete-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                    .btn-delete-confirm {
                        background: linear-gradient(135deg, #EF4444, #DC2626) !important;
                        color: #FFFFFF !important; border-radius: 12px !important;
                        padding: 10.5px 22px !important; font-weight: 600 !important;
                        font-size: 13px !important; border: none !important;
                        box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important;
                        cursor: pointer !important; outline: none !important;
                    }
                    .btn-delete-cancel {
                        background: #F1F5F9 !important; color: #64748B !important;
                        border-radius: 12px !important; padding: 10.5px 22px !important;
                        font-weight: 600 !important; font-size: 13px !important;
                        border: none !important; cursor: pointer !important; outline: none !important;
                    }
                </style>
                <div class="delete-icon-box">
                    <i class="fi fi-rr-trash"></i>
                </div>
                <div class="delete-title">Hapus Kelas?</div>
                <p class="delete-text">Data kelas <b style="color: #1E293B;">${nama}</b> dan relasinya akan terhapus permanen dari sistem.</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-delete-confirm',
                cancelButton: 'btn-delete-cancel'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = "proses_hapus_kelas.php?id=" + id;
            }
        });
    }

    $(document).ready(function() {
        let timerSearch;
        $('#autoSearch').on('keyup input', function() {
            clearTimeout(timerSearch);
            timerSearch = setTimeout(function() {
                $('#filterForm').submit();
            }, 500);
        });

        const searchInput = $('#autoSearch');
        if (searchInput.val().length > 0) {
            const val = searchInput.val();
            searchInput.val('').focus().val(val);
        }

        // NOTIFIKASI SUKSES DENGAN SPINNER & CONFETTI
        <?php if (isset($_SESSION['sukses'])): ?>
            showActionSpinner("Memproses Data", "Menyinkronkan ke database...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 75,
                        spread: 65,
                        origin: {
                            y: 0.65
                        },
                        colors: ['#10B981', '#536DFE', '#F59E0B', '#EC4899']
                    });
                }

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                            .green-check-perfect {
                                width: 62px; height: 62px; background: #ECFDF5;
                                border: 2.5px solid #10B981; border-radius: 50%;
                                display: flex; align-items: center; justify-content: center;
                                margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.18);
                                animation: popCheck 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                            }
                            .green-check-perfect svg { width: 34px; height: 34px; stroke: #10B981; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; fill: none; }
                            @keyframes popCheck { 0% { transform: scale(0.4); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
                            .alert-green-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                            .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .succ-text b, .succ-text strong { color: #1E293B !important; font-weight: 700 !important; }
                            .btn-confirm-ok {
                                width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
                                color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important;
                                font-weight: 600 !important; font-size: 13px !important; border: none !important;
                                box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important; cursor: pointer !important; outline: none !important;
                            }
                        </style>
                        <div class="green-check-perfect"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
                        <div class="alert-green-title">Aksi Berhasil!</div>
                        <p class="succ-text"><?= $_SESSION['sukses'] ?></p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-confirm-ok'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                });
            });
        <?php unset($_SESSION['sukses']);
        endif; ?>

        // NOTIFIKASI ERROR
        <?php if (isset($_SESSION['error'])): ?>
            showActionSpinner("Memvalidasi Aksi", "Mengecek kendala sistem...", function() {
                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                            .err-icon-box {
                                width: 62px; height: 62px; background: #FEF2F2;
                                border: 2.5px solid #EF4444; border-radius: 50%;
                                display: flex; align-items: center; justify-content: center; margin: 4px auto 14px;
                            }
                            .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                            .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                            .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                            .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                            .btn-retry {
                                width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important;
                                border-radius: 12px !important; padding: 10px 24px !important;
                                font-weight: 600 !important; font-size: 13px !important;
                                box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3) !important; border: none !important; cursor: pointer; outline: none !important;
                            }
                        </style>
                        <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                        <div class="alert-err-title">Terjadi Kesalahan!</div>
                        <p class="err-text"><?= $_SESSION['error'] ?></p>
                    `,
                    confirmButtonText: 'Tutup',
                    customClass: {
                        confirmButton: 'btn-retry'
                    },
                    buttonsStyling: false
                });
            });
        <?php unset($_SESSION['error']);
        endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>