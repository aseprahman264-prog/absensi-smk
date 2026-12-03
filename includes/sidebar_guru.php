<?php
// 1. Pastikan Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Ambil nama file untuk status active
$current_page = basename($_SERVER['PHP_SELF']);

// 3. Tentukan Base URL Aplikasi secara Dinamis (Agar tidak salah folder)
$base_url = "http://" . $_SERVER['HTTP_HOST'] . "/absensi/guru/";

// 4. Query Data Sekolah
$logo_sekolah = "ekko.png";
$nama_sekolah = "Smart School";

if (isset($conn)) {
    $q_sch = mysqli_query($conn, "SELECT logo_sekolah, nama_sekolah FROM setting_sekolah LIMIT 1");
    if ($q_sch && mysqli_num_rows($q_sch) > 0) {
        $sch = mysqli_fetch_assoc($q_sch);
        $logo_sekolah = !empty($sch['logo_sekolah']) ? $sch['logo_sekolah'] : $logo_sekolah;
        $nama_sekolah = !empty($sch['nama_sekolah']) ? $sch['nama_sekolah'] : $nama_sekolah;
    }
}

// Cek Status Active Dropdown
$is_lms_active = in_array($current_page, ['materi.php', 'tugas.php', 'koreksi_tugas.php', 'lms_materi.php', 'lms_tugas.php', 'lms_koreksi_tugas.php', 'lms_diskusi.php', 'lms_presensi.php', 'lms_rekap.php']);
$is_cbt_active = in_array($current_page, ['cbt_guru.php', 'cbt.php', 'jadwal_ujian.php', 'bank_soal.php', 'hasil_ujian.php', 'pengawasan.php']);
?>

<!-- FONT POPPINS & FLATICON UICONS -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div id="logout-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(10px); justify-content: center; align-items: center; z-index: 11000; flex-direction: column;">
    <div class="spinner-vivid"></div>
    <div id="countdown-number" style="font-size: 32px; font-weight: 800; color: #2563EB; margin-top: 15px; font-family: 'Poppins', sans-serif;">100</div>
    <div class="loading-text" style="margin-top: 5px; font-weight:700; font-size:12px; color:#64748B;">MENGUNCI SESI GURU...</div>
</div>

<div class="sidebar" id="mainSidebar">
    <div class="brand-section">
        <div class="logo-wrapper">
            <img src="<?= $base_url ?>../assets/img/<?= htmlspecialchars((string)$logo_sekolah) ?>" alt="Logo Sekolah">
        </div>
        <div class="school-name-container">
            <h6><?= htmlspecialchars((string)$nama_sekolah) ?></h6>
            <div class="brand-divider"></div>
        </div>
    </div>

    <nav class="nav-menu">
        <div class="menu-label">Main Menu</div>

        <!-- 1. Beranda -->
        <a href="<?= $base_url ?>dashboard.php" class="nav-link-premium <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-color="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>

        <!-- 2. Pesan Chat -->
        <?php
        $jml_pesan = 0;
        if (function_exists('hitungPesanBelumTerbaca') && isset($_SESSION['id_user']) && isset($_SESSION['role']) && isset($conn)) {
            $jml_pesan = hitungPesanBelumTerbaca($_SESSION['id_user'], $_SESSION['role'], $conn);
        }
        ?>
        <a href="<?= $base_url ?>chat.php" class="nav-link-premium <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-color="chat">
            <i class="fi fi-rr-comment-alt"></i>
            <span style="flex: 1;">Pesan Chat</span>
            <?php if ($jml_pesan > 0): ?>
                <span class="badge" style="background: #10B981; color: white; border-radius: 50px; padding: 3px 8px; font-size: 9.5px; font-weight: 700;">
                    <?= $jml_pesan ?>
                </span>
            <?php endif; ?>
        </a>

        <!-- 3. Presensi Siswa -->
        <a href="<?= $base_url ?>presensi.php" class="nav-link-premium <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-color="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi Siswa</span>
        </a>

        <!-- 4. Jadwal Mengajar -->
        <a href="<?= $base_url ?>jadwal.php" class="nav-link-premium <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-color="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal Mengajar</span>
        </a>

        <!-- 5. Input Nilai -->
        <a href="<?= $base_url ?>nilai.php" class="nav-link-premium <?= (in_array($current_page, ['nilai.php', 'proses_nilai.php', 'pilih_kategori.php', 'detail_nilai.php'])) ? 'active' : ''; ?>" data-color="nilai">
            <i class="fi fi-rr-edit"></i>
            <span>Input Nilai</span>
        </a>

        <!-- 6. Jurnal Guru -->
        <a href="<?= $base_url ?>jurnal.php" class="nav-link-premium <?= (in_array($current_page, ['jurnal.php', 'tambah_jurnal.php'])) ? 'active' : ''; ?>" data-color="jurnal">
            <i class="fi fi-rr-book-alt"></i>
            <span>Jurnal Guru</span>
        </a>

        <!-- 7. Data Siswa -->
        <a href="<?= $base_url ?>data_siswa.php" class="nav-link-premium <?= (in_array($current_page, ['siswa.php', 'data_siswa.php', 'history_absen_siswa.php'])) ? 'active' : ''; ?>" data-color="siswa">
            <i class="fi fi-rr-users-alt"></i>
            <span>Data Siswa</span>
        </a>

        <!-- 8. Catatan Siswa -->
        <a href="<?= $base_url ?>catatan_siswa.php" class="nav-link-premium <?= ($current_page == 'catatan_siswa.php') ? 'active' : ''; ?>" data-color="catatan">
            <i class="fi fi-rr-notebook"></i>
            <span>Catatan Siswa</span>
        </a>

        <!-- 9. Rekap Absen -->
        <a href="<?= $base_url ?>rekap_presensi.php" class="nav-link-premium <?= ($current_page == 'rekap_presensi.php') ? 'active' : ''; ?>" data-color="rekap">
            <i class="fi fi-rr-chart-pie"></i>
            <span>Rekap Absensi</span>
        </a>

        <!-- ======================================================= -->
        <!-- SUB-MENU DROPDOWN WARNA-WARNI: LMS & CBT               -->
        <!-- ======================================================= -->
        <div class="menu-label mt-3">Akademik & Ujian</div>

        <!-- DROPDOWN 1: RUANG LMS -->
        <div class="nav-dropdown <?= $is_lms_active ? 'open' : ''; ?>">
            <a href="javascript:void(0)" class="nav-link-premium dropdown-toggle-btn <?= $is_lms_active ? 'active-parent' : ''; ?>" data-color="lms">
                <i class="fi fi-rr-document"></i>
                <span style="flex: 1;">Ruang LMS</span>
                <i class="fi fi-rr-angle-small-down arrow-icon"></i>
            </a>
            <div class="sub-menu">
                <a href="<?= $base_url ?>lms/lms_materi.php" class="sub-link <?= ($current_page == 'lms_materi.php' || $current_page == 'materi.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-book-alt icon-sub-cyan"></i> Materi Ajar
                </a>
                <a href="<?= $base_url ?>lms/lms_tugas.php" class="sub-link <?= ($current_page == 'lms_tugas.php' || $current_page == 'tugas.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-form icon-sub-purple"></i> Tugas & Quiz
                </a>
                <a href="<?= $base_url ?>lms/lms_koreksi_tugas.php" class="sub-link <?= ($current_page == 'lms_koreksi_tugas.php' || $current_page == 'koreksi_tugas.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-check-circle icon-sub-green"></i> Koreksi Tugas
                </a>
                <a href="<?= $base_url ?>lms/lms_presensi.php" class="sub-link <?= ($current_page == 'lms_presensi.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-time-check icon-sub-orange"></i> Presensi Kelas LMS
                </a>
                <a href="<?= $base_url ?>lms/lms_diskusi.php" class="sub-link <?= ($current_page == 'lms_diskusi.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-comments icon-sub-pink"></i> Forum Diskusi
                </a>
                <a href="<?= $base_url ?>lms/lms_rekap.php" class="sub-link <?= ($current_page == 'lms_rekap.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-stats icon-sub-blue"></i> Progres Belajar
                </a>
            </div>
        </div>

        <!-- DROPDOWN 2: UJIAN CBT -->
        <div class="nav-dropdown <?= $is_cbt_active ? 'open' : ''; ?>">
            <a href="javascript:void(0)" class="nav-link-premium dropdown-toggle-btn <?= $is_cbt_active ? 'active-parent' : ''; ?>" data-color="cbt">
                <i class="fi fi-rr-computer"></i>
                <span style="flex: 1;">Ujian CBT</span>
                <i class="fi fi-rr-angle-small-down arrow-icon"></i>
            </a>
            <div class="sub-menu">
                <a href="<?= $base_url ?>cbt/cbt_guru.php" class="sub-link <?= ($current_page == 'cbt_guru.php' || $current_page == 'cbt.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-laptop icon-sub-red"></i> Kelola CBT
                </a>
                <a href="<?= $base_url ?>cbt/bank_soal.php" class="sub-link <?= ($current_page == 'bank_soal.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-file-edit icon-sub-orange"></i> Bank Soal
                </a>
                <a href="<?= $base_url ?>cbt/cbt_hasil_ujian.php" class="sub-link <?= ($current_page == 'hasil_ujian.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-diploma icon-sub-blue"></i> Hasil Ujian
                </a>
            </div>
        </div>

        <div class="menu-label mt-3">Account</div>

        <!-- Profil Saya -->
        <a href="<?= $base_url ?>profil.php" class="nav-link-premium <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-color="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil Saya</span>
        </a>

        <!-- Rekap Absensi Saya -->
        <a href="<?= $base_url ?>rekap_absensi_guru.php" class="nav-link-premium <?= ($current_page == 'rekap_absensi_guru.php') ? 'active' : ''; ?>" data-color="myabsen">
            <i class="fi fi-rr-id-badge"></i>
            <span>Absensi Saya</span>
        </a>

        <hr class="nav-divider">

        <a href="javascript:void(0)" id="logoutBtn" class="nav-link-premium logout-btn">
            <i class="fi fi-rr-sign-out-alt"></i>
            <span>Keluar</span>
        </a>
    </nav>
</div>

<style>
    :root {
        --text-muted: #94A3B8;
        --sidebar-width: 280px;
        --transition: all 0.25s ease;

        /* Palette Warna Kontras Parent Menu */
        --color-beranda: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        --color-chat: linear-gradient(135deg, #10B981 0%, #059669 100%);
        --color-presensi: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
        --color-jadwal: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        --color-nilai: linear-gradient(135deg, #6366F1 0%, #4338CA 100%);
        --color-jurnal: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        --color-lms: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        --color-cbt: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        --color-siswa: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        --color-catatan: linear-gradient(135deg, #D97706 0%, #B45309 100%);
        --color-rekap: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        --color-profil: linear-gradient(135deg, #EC4899 0%, #BE185D 100%);
        --color-myabsen: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
    }

    .sidebar * {
        font-family: 'Poppins', sans-serif !important;
    }

    .sidebar {
        width: var(--sidebar-width);
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        background: white;
        padding: 22px 18px;
        border-right: 1px solid #F1F5F9;
        z-index: 1050;
        overflow-y: auto;
    }

    .sidebar::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: #E2E8F0;
        border-radius: 10px;
    }

    .brand-section {
        padding: 6px 10px 18px 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }

    .logo-wrapper {
        width: 70px;
        height: 70px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .logo-wrapper img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .school-name-container h6 {
        font-weight: 800;
        color: #0F172A;
        font-size: 13.5px;
        margin: 0;
        text-transform: uppercase;
        text-align: center;
        letter-spacing: 0.5px;
    }

    .brand-divider {
        width: 36px;
        height: 3px;
        background: linear-gradient(to right, #2563EB, #06B6D4);
        margin: 6px auto 0;
        border-radius: 10px;
    }

    .menu-label {
        color: #94A3B8;
        letter-spacing: 0.8px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        margin: 14px 0 8px 8px;
    }

    .nav-link-premium {
        display: flex;
        align-items: center;
        padding: 10px 14px;
        margin-bottom: 4px;
        border-radius: 12px;
        color: #64748B;
        font-weight: 600;
        font-size: 12px;
        text-decoration: none !important;
        transition: var(--transition);
        cursor: pointer;
    }

    .nav-link-premium i {
        font-size: 16px;
        margin-right: 12px;
        display: inline-block;
        color: #64748B;
        transition: transform 0.2s ease;
    }

    .arrow-icon {
        margin-right: 0 !important;
        font-size: 14px !important;
        transition: transform 0.3s ease !important;
    }

    /* Assign Colors to Parent Icons */
    .nav-link-premium[data-color="beranda"] i {
        color: #2563EB;
    }

    .nav-link-premium[data-color="chat"] i {
        color: #10B981;
    }

    .nav-link-premium[data-color="presensi"] i {
        color: #0284C7;
    }

    .nav-link-premium[data-color="jadwal"] i {
        color: #8B5CF6;
    }

    .nav-link-premium[data-color="nilai"] i {
        color: #6366F1;
    }

    .nav-link-premium[data-color="jurnal"] i {
        color: #F59E0B;
    }

    .nav-link-premium[data-color="lms"] i {
        color: #06B6D4;
    }

    .nav-link-premium[data-color="cbt"] i {
        color: #EF4444;
    }

    .nav-link-premium[data-color="siswa"] i {
        color: #3B82F6;
    }

    .nav-link-premium[data-color="catatan"] i {
        color: #D97706;
    }

    .nav-link-premium[data-color="rekap"] i {
        color: #2563EB;
    }

    .nav-link-premium[data-color="profil"] i {
        color: #EC4899;
    }

    .nav-link-premium[data-color="myabsen"] i {
        color: #8B5CF6;
    }

    /* Active States Parent Menu */
    .nav-link-premium.active,
    .nav-link-premium.active-parent {
        color: white !important;
        font-weight: 700;
    }

    .nav-link-premium.active i,
    .nav-link-premium.active-parent i {
        color: white !important;
    }

    .nav-link-premium.active[data-color="beranda"] {
        background: var(--color-beranda);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .nav-link-premium.active[data-color="chat"] {
        background: var(--color-chat);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
    }

    .nav-link-premium.active[data-color="presensi"] {
        background: var(--color-presensi);
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);
    }

    .nav-link-premium.active[data-color="jadwal"] {
        background: var(--color-jadwal);
        box-shadow: 0 4px 12px rgba(139, 92, 246, 0.2);
    }

    .nav-link-premium.active[data-color="nilai"] {
        background: var(--color-nilai);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
    }

    .nav-link-premium.active[data-color="jurnal"] {
        background: var(--color-jurnal);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2);
    }

    .nav-link-premium.active-parent[data-color="lms"] {
        background: var(--color-lms);
        box-shadow: 0 4px 12px rgba(6, 182, 212, 0.2);
    }

    .nav-link-premium.active-parent[data-color="cbt"] {
        background: var(--color-cbt);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
    }

    .nav-link-premium.active[data-color="siswa"] {
        background: var(--color-siswa);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
    }

    .nav-link-premium.active[data-color="catatan"] {
        background: var(--color-catatan);
        box-shadow: 0 4px 12px rgba(217, 119, 6, 0.2);
    }

    .nav-link-premium.active[data-color="rekap"] {
        background: var(--color-rekap);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .nav-link-premium.active[data-color="profil"] {
        background: var(--color-profil);
        box-shadow: 0 4px 12px rgba(236, 72, 153, 0.2);
    }

    .nav-link-premium.active[data-color="myabsen"] {
        background: var(--color-myabsen);
        box-shadow: 0 4px 12px rgba(139, 92, 246, 0.2);
    }

    .nav-link-premium:hover:not(.active):not(.active-parent) {
        background: #F8FAFC;
        color: #0F172A;
        transform: translateX(3px);
    }

    /* DROPDOWN SUB MENU STYLING */
    .nav-dropdown .sub-menu {
        display: none;
        padding-left: 12px;
        margin-top: 2px;
        margin-bottom: 6px;
    }

    .nav-dropdown.open .sub-menu {
        display: block;
    }

    .nav-dropdown.open .arrow-icon {
        transform: rotate(180deg);
    }

    .sub-link {
        display: flex;
        align-items: center;
        padding: 8px 12px 8px 16px;
        border-left: 2px solid #E2E8F0;
        margin-left: 14px;
        font-size: 11.5px;
        font-weight: 600;
        color: #64748B;
        text-decoration: none !important;
        transition: all 0.2s ease;
        border-radius: 0 8px 8px 0;
    }

    .sub-link i {
        font-size: 14px;
        margin-right: 10px;
        transition: transform 0.2s ease;
    }

    /* WARNA-WARNI KHUSUS ICON SUB-MENU */
    .icon-sub-cyan {
        color: #06B6D4 !important;
    }

    .icon-sub-purple {
        color: #8B5CF6 !important;
    }

    .icon-sub-green {
        color: #10B981 !important;
    }

    .icon-sub-orange {
        color: #FF9100 !important;
    }

    .icon-sub-pink {
        color: #EC4899 !important;
    }

    .icon-sub-red {
        color: #EF4444 !important;
    }

    .icon-sub-blue {
        color: #2563EB !important;
    }

    .sub-link:hover {
        color: #0F172A;
        border-left-color: #2563EB;
        background: #F8FAFC;
        transform: translateX(4px);
    }

    .sub-link:hover i {
        transform: scale(1.15);
    }

    .sub-link.active {
        color: #2563EB;
        font-weight: 700;
        border-left-color: #2563EB;
        background: rgba(37, 99, 235, 0.08);
    }

    .nav-divider {
        border: 0;
        border-top: 1px solid #F1F5F9;
        margin: 18px 0;
    }

    .logout-btn {
        color: #EF4444 !important;
    }

    .logout-btn i {
        color: #EF4444 !important;
    }

    .spinner-vivid {
        width: 50px;
        height: 50px;
        border: 4px solid #E2E8F0;
        border-top: 4px solid #2563EB;
        border-radius: 50%;
        animation: spin 0.8s infinite linear;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Logika Accordion / Dropdown Submenu Sidebar
        const dropdownBtns = document.querySelectorAll('.dropdown-toggle-btn');
        dropdownBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const parent = this.parentElement;
                parent.classList.toggle('open');
            });
        });

        // Logika Logout SweetAlert
        const btnLogout = document.getElementById('logoutBtn');
        if (btnLogout) {
            btnLogout.addEventListener('click', function(e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Konfirmasi Keluar',
                    text: "Pastikan seluruh data jurnal & presensi hari ini telah disimpan.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#EF4444',
                    cancelButtonColor: '#94A3B8',
                    confirmButtonText: 'Ya, Keluar',
                    cancelButtonText: 'Batal',
                    borderRadius: '16px',
                    customClass: {
                        popup: 'animate__animated animate__zoomIn animate__faster'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        let timerInterval;
                        Swal.fire({
                            title: '',
                            html: `
                                <div style="padding: 10px; font-family: 'Poppins', sans-serif;">
                                    <div style="font-size: 45px; color: #EF4444; margin-bottom: 8px;">
                                        <i class="fi fi-rr-lock"></i>
                                    </div>
                                    <div style="font-weight: 800; font-size: 28px; color: #EF4444;">
                                        <span id="out-val">0</span>%
                                    </div>
                                    <div style="width: 100%; background: #FEE2E2; height: 10px; border-radius: 50px; overflow: hidden; margin-top: 14px;">
                                        <div id="out-bar" style="height: 100%; width: 0%; background: #EF4444; transition: none;"></div>
                                    </div>
                                    <div style="font-size: 11.5px; color: #64748B; font-weight: 600; margin-top: 12px;">
                                        Menutup jurnal dan mengunci sesi guru...
                                    </div>
                                </div>
                            `,
                            timer: 1800,
                            showConfirmButton: false,
                            allowOutsideClick: false,
                            borderRadius: '20px',
                            didOpen: () => {
                                const bar = Swal.getHtmlContainer().querySelector('#out-bar');
                                const val = Swal.getHtmlContainer().querySelector('#out-val');
                                let progress = 0;
                                timerInterval = setInterval(() => {
                                    progress += 3;
                                    if (progress >= 100) {
                                        progress = 100;
                                        clearInterval(timerInterval);
                                    }
                                    if (bar) bar.style.width = progress + '%';
                                    if (val) val.innerText = Math.floor(progress);
                                }, 30);
                            },
                            willClose: () => {
                                clearInterval(timerInterval);
                            }
                        }).then(() => {
                            window.location.href = '<?= $base_url ?>../logout.php';
                        });
                    }
                });
            });
        }
    });
</script>