<?php

/** @var mysqli $conn */
require_once 'config.php';
require_once 'global_data.php';

// Mendeteksi nama file aktif secara akurat
$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "http://localhost/absensi/";
$v = time();

// Cek kelompok CBT/ANBK
$cbt_pages = [
    'cbt_beranda.php',
    'cbt_status_peserta.php',
    'cbt_daftar_peserta.php',
    'cbt_status_tes.php',
    'cbt_jadwal.php',
    'cbt_ruangan.php',
    'cbt_reset_login.php',
    'cbt_daftar_login.php',
    'cbt_kelompok_tes.php',
    'cbt_nilai.php',
    'cbt_laporan.php',
    'cbt_admin.php'
];
$is_cbt_active = in_array($current_page, $cbt_pages);

// Cek kelompok LMS
$lms_pages = [
    'lms_materi.php',
    'lms_tugas.php',
    'lms_diskusi.php',
    'lms_nilai.php'
];
$is_lms_active = in_array($current_page, $lms_pages);

// Cek kelompok E-Rapor
$erapor_pages = [
    'erapor_dashboard.php',
    'erapor_tp.php',
    'erapor_input_nilai.php',
    'erapor_pendukung.php',
    'erapor_cetak.php',
    'erapor_pengaturan.php'
];
$is_erapor_active = in_array($current_page, $erapor_pages);

// Cek kelompok Koreksi LJK (BARU)
$ljk_pages = [
    'ljk_dashboard.php',
    'ljk_kunci.php',
    'ljk_scan.php',
    'ljk_rekap.php'
];
$is_ljk_active = in_array($current_page, $ljk_pages);
?>

<!-- CDN FLATICON UICONS & MATERIAL DESIGN ICONS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">

<style>
    /* --- 1. BASE SIDEBAR LAYOUT (LEBIH KECIL / RAMPING) --- */
    .sidebar {
        background: #ffffff;
        width: 240px;
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        box-shadow: 6px 0 25px rgba(0, 0, 0, 0.03);
        display: flex;
        flex-direction: column;
        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
        z-index: 1000;
        border-right: 1px solid #E9EDF7;
        transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* --- 2. BRAND SECTION --- */
    .brand-section {
        padding: 16px 14px 10px 14px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
    }

    .toggle-sidebar-btn {
        position: absolute;
        top: 12px;
        right: 12px;
        background: #F4F7FE;
        border: none;
        color: #4318FF;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }

    .toggle-sidebar-btn:hover {
        background: #4318FF;
        color: #ffffff;
    }

    .logo-wrapper {
        padding: 6px;
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 6px 15px rgba(67, 24, 255, 0.06);
        margin-bottom: 6px;
        border: 1px solid rgba(67, 24, 255, 0.03);
        transition: all 0.3s ease;
    }

    .brand-section img {
        width: 42px;
        height: 42px;
        object-fit: contain;
    }

    .brand-section h6 {
        font-weight: 800;
        color: #1B2559;
        font-size: 10.5px;
        letter-spacing: 0.4px;
        margin: 0;
        line-height: 1.2;
        text-transform: uppercase;
        max-width: 180px;
        transition: opacity 0.2s ease;
    }

    .brand-divider {
        width: 22px;
        height: 3px;
        background: linear-gradient(90deg, #4318FF, #00DBDE);
        margin: 6px auto 0;
        border-radius: 10px;
    }

    /* --- 3. USER PROFILE --- */
    .user-profile-sidebar {
        padding: 8px 12px;
        margin: 4px 12px 10px 12px;
        background: #F4F7FE;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .user-profile-sidebar:hover {
        background: #ffffff;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.04);
    }

    .user-profile-sidebar img {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        object-fit: cover;
    }

    .user-info-text h6 {
        margin: 0;
        font-weight: 700;
        color: #1B2559;
        font-size: 10.5px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 120px;
    }

    .role-text {
        font-size: 8.5px;
        font-weight: 700;
        color: #4318FF;
        text-transform: uppercase;
        display: block;
    }

    /* --- 4. NAVIGATION LINKS --- */
    .nav-container {
        flex: 1;
        padding: 0 10px 15px 10px;
        overflow-y: auto;
        overflow-x: hidden;
        scroll-behavior: smooth;
    }

    .nav-container::-webkit-scrollbar {
        width: 3px;
    }

    .nav-container::-webkit-scrollbar-thumb {
        background: #E9EDF7;
        border-radius: 10px;
    }

    .nav-link {
        display: flex;
        align-items: center;
        padding: 8px 12px;
        margin: 3px 0;
        border-radius: 10px;
        text-decoration: none !important;
        font-weight: 600;
        color: #5D6B98;
        transition: all 0.25s ease;
        font-size: 12px;
        cursor: pointer;
        white-space: nowrap;
    }

    .nav-link i {
        font-size: 16px;
        margin-right: 10px;
        min-width: 20px;
        text-align: center;
        transition: transform 0.2s ease;
    }

    .nav-link:hover i {
        transform: scale(1.15);
    }

    /* Menu Icons Color */
    .link-dash i {
        color: #4318FF;
    }

    .link-chat i {
        color: #10B981;
    }

    .link-master i {
        color: #FF3E81;
    }

    .link-disfo i {
        color: #00B5B8;
    }

    .link-lms i {
        color: #8B5CF6;
    }

    .link-akad i {
        color: #00DBDE;
    }

    .link-ujian i {
        color: #FFB800;
    }

    .link-lapor i {
        color: #01C38D;
    }

    .link-sys i {
        color: #F53844;
    }

    .link-erapor i {
        color: #0D9488;
    }

    .link-ljk i {
        color: #6366F1;
    }

    /* Active States */
    .nav-link.active {
        color: white !important;
        font-weight: 700;
    }

    .nav-link.active i {
        color: white !important;
    }

    .nav-link.active.link-dash {
        background: linear-gradient(135deg, #4318FF, #7852FF);
    }

    .nav-link.active.link-chat {
        background: linear-gradient(135deg, #10B981, #059669);
    }

    .nav-link.active.link-master {
        background: linear-gradient(135deg, #FF3E81, #FE94BA);
    }

    .nav-link.active.link-disfo {
        background: linear-gradient(135deg, #00B5B8, #48E5E8);
    }

    .nav-link.active.link-lms {
        background: linear-gradient(135deg, #8B5CF6, #B094FF);
    }

    .nav-link.active.link-akad {
        background: linear-gradient(135deg, #00DBDE, #00B5B8);
    }

    .nav-link.active.link-ujian {
        background: linear-gradient(135deg, #FFB800, #FFD056);
    }

    .nav-link.active.link-lapor {
        background: linear-gradient(135deg, #01C38D, #5EE7B6);
    }

    .nav-link.active.link-sys {
        background: linear-gradient(135deg, #F53844, #FF8080);
    }

    .nav-link.active.link-erapor {
        background: linear-gradient(135deg, #0D9488, #14B8A6);
    }

    .nav-link.active.link-ljk {
        background: linear-gradient(135deg, #6366F1, #818CF8);
    }

    /* --- 5. DROPDOWN & SUB-MENU --- */
    .menu-arrow {
        margin-left: auto;
        font-size: 10px !important;
        transition: transform 0.3s ease;
    }

    .dropdown-cbt.open .menu-arrow,
    .dropdown-lms.open .menu-arrow,
    .dropdown-erapor.open .menu-arrow,
    .dropdown-ljk.open .menu-arrow {
        transform: rotate(90deg);
    }

    .sub-menu-container {
        display: none;
        padding-left: 10px;
        margin-top: 2px;
        margin-bottom: 4px;
    }

    .sub-menu-container.show {
        display: block;
    }

    .sub-nav-link {
        display: flex;
        align-items: center;
        padding: 7px 10px;
        margin: 2px 0;
        border-radius: 8px;
        text-decoration: none !important;
        font-weight: 600;
        color: #64748B;
        font-size: 11.5px;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .sub-nav-link i {
        font-size: 13px;
        margin-right: 8px;
        min-width: 16px;
        text-align: center;
        transition: transform 0.2s ease;
    }

    .sub-nav-link:hover i {
        transform: scale(1.15);
    }

    /* Sub-Menu LMS Colors */
    .icon-lms-materi {
        color: #3B82F6;
    }

    .icon-lms-tugas {
        color: #EC4899;
    }

    .icon-lms-diskusi {
        color: #10B981;
    }

    .icon-lms-nilai {
        color: #F59E0B;
    }

    .sub-nav-link-lms:hover {
        background: #F3E8FF;
    }

    .sub-nav-link-lms.active {
        background: #EDE9FE;
        color: #7C3AED !important;
        font-weight: 700;
        border-left: 3px solid #8B5CF6;
    }

    /* Sub-Menu CBT Colors */
    .icon-cbt-beranda {
        color: #4318FF;
    }

    .icon-cbt-status {
        color: #0EA5E9;
    }

    .icon-cbt-daftar {
        color: #8B5CF6;
    }

    .icon-cbt-tes {
        color: #F59E0B;
    }

    .icon-cbt-jadwal {
        color: #10B981;
    }

    .icon-cbt-ruangan {
        color: #6366F1;
    }

    .icon-cbt-reset {
        color: #EF4444;
    }

    .icon-cbt-login {
        color: #06B6D4;
    }

    .icon-cbt-kelompok {
        color: #EC4899;
    }

    .icon-cbt-nilai {
        color: #EAB308;
    }

    .icon-cbt-laporan {
        color: #14B8A6;
    }

    .sub-nav-link-cbt:hover {
        background: #FFF8E6;
        color: #D97706 !important;
    }

    .sub-nav-link-cbt.active {
        background: #FEF3C7;
        color: #D97706 !important;
        font-weight: 700;
        border-left: 3px solid #FFB800;
    }

    /* Sub-Menu E-Rapor Styling */
    .sub-nav-link-erapor:hover {
        background: #E6FFFA;
    }

    .sub-nav-link-erapor.active {
        background: #CCFBF1;
        color: #0F766E !important;
        font-weight: 700;
        border-left: 3px solid #0D9488;
    }

    /* Sub-Menu LJK Styling */
    .sub-nav-link-ljk:hover {
        background: #EEF2FF;
    }

    .sub-nav-link-ljk.active {
        background: #E0E7FF;
        color: #4338CA !important;
        font-weight: 700;
        border-left: 3px solid #6366F1;
    }

    .nav-label {
        margin: 14px 0 6px 10px;
        font-size: 9px;
        font-weight: 800;
        color: #CBD5E0;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        transition: opacity 0.2s ease;
    }

    .badge-chat {
        background: #FF3E81;
        color: white;
        border-radius: 6px;
        padding: 1px 6px;
        font-size: 9px;
        margin-left: auto;
    }

    .btn-logout {
        color: #FF5B5B !important;
        margin-top: 10px;
    }

    /* --- 6. COLLAPSED SIDEBAR MODE --- */
    body.sidebar-collapsed .sidebar {
        width: 70px;
    }

    body.sidebar-collapsed .brand-section h6,
    body.sidebar-collapsed .brand-divider,
    body.sidebar-collapsed .user-info-text,
    body.sidebar-collapsed .nav-label,
    body.sidebar-collapsed .nav-link span,
    body.sidebar-collapsed .sub-nav-link span,
    body.sidebar-collapsed .menu-arrow,
    body.sidebar-collapsed .badge-chat {
        display: none !important;
    }

    body.sidebar-collapsed .brand-section {
        padding: 12px 5px;
    }

    body.sidebar-collapsed .toggle-sidebar-btn {
        position: static;
        margin-top: 4px;
    }

    body.sidebar-collapsed .user-profile-sidebar {
        justify-content: center;
        padding: 6px;
        margin: 4px 8px 10px 8px;
    }

    body.sidebar-collapsed .nav-link {
        justify-content: center;
        padding: 10px;
    }

    body.sidebar-collapsed .nav-link i {
        margin-right: 0;
        font-size: 18px;
    }

    body.sidebar-collapsed .sub-menu-container {
        padding-left: 0;
    }

    body.sidebar-collapsed .sub-nav-link {
        justify-content: center;
        padding: 8px;
    }

    body.sidebar-collapsed .sub-nav-link i {
        margin-right: 0;
        font-size: 15px;
    }

    body.sidebar-collapsed .main-content,
    body.sidebar-collapsed #content {
        margin-left: 70px !important;
        transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
</style>

<div class="sidebar" id="mainSidebar">
    <div class="brand-section">
        <button type="button" class="toggle-sidebar-btn" onclick="toggleSidebar()" title="Sembunyikan / Tampilkan Sidebar">
            <i class="fi fi-rr-menu-burger" id="toggleIcon"></i>
        </button>
        <div class="logo-wrapper">
            <img src="<?= $base_url ?>assets/img/<?= $logo_sekolah ?? 'default.png' ?>" alt="Logo">
        </div>
        <h6><?= htmlspecialchars($nama_sekolah ?? 'SMK') ?></h6>
        <div class="brand-divider"></div>
    </div>

    <div class="user-profile-sidebar" onclick="window.location='<?= $base_url ?>admin/settings.php'" title="<?= htmlspecialchars($nama_admin ?? 'Administrator') ?>">
        <img src="<?= $base_url ?>assets/img/users/<?= $foto_admin ?? 'default.png' ?>" alt="Profile">
        <div class="user-info-text">
            <h6><?= htmlspecialchars($nama_admin ?? 'Administrator') ?></h6>
            <span class="role-text"><i class="fi fi-rr-shield-check"></i> Verified <?= $role_admin ?? 'Admin' ?></span>
        </div>
    </div>

    <div class="nav-container" id="sidebarNav">
        <a href="<?= $base_url ?>admin/dashboard.php" class="nav-link link-dash <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>" title="Dashboard">
            <i class="fi fi-rr-apps"></i> <span>Dashboard</span>
        </a>

        <div class="nav-label">Master Data</div>
        <?php $jml_pesan = function_exists('hitungPesanBelumTerbaca') ? hitungPesanBelumTerbaca($_SESSION['id_user'] ?? 0, $_SESSION['role'] ?? '', $conn) : 0; ?>
        <a href="<?= $base_url ?>admin/chat.php" class="nav-link link-chat <?= ($current_page == 'chat.php') ? 'active' : '' ?>" title="Pesan Chat">
            <i class="fi fi-rr-comment"></i> <span>Pesan Chat</span>
            <?php if ($jml_pesan > 0): ?><span class="badge-chat"><?= $jml_pesan ?></span><?php endif; ?>
        </a>

        <a href="<?= $base_url ?>admin/siswa/data_siswa.php" class="nav-link link-master <?= ($current_page == 'data_siswa.php') ? 'active' : '' ?>" title="Siswa"><i class="fi fi-rr-users"></i> <span>Data Siswa</span></a>
        <a href="<?= $base_url ?>admin/guru/data_guru.php" class="nav-link link-master <?= ($current_page == 'data_guru.php') ? 'active' : '' ?>" title="Guru"><i class="fi fi-rr-graduation-cap"></i> <span>Data Guru</span></a>
        <a href="<?= $base_url ?>admin/kelas/data_kelas.php" class="nav-link link-master <?= ($current_page == 'data_kelas.php') ? 'active' : '' ?>" title="Kelas"><i class="fi fi-rr-building"></i> <span>Data Kelas & Rombel</span></a>
        <a href="<?= $base_url ?>admin/disfo.php" class="nav-link link-disfo <?= ($current_page == 'disfo.php') ? 'active' : '' ?>" title="Disfo"><i class="fi fi-rr-computer"></i> <span>Disfo</span></a>
        <a href="<?= $base_url ?>admin/pengumuman/pengumuman.php" class="nav-link link-master <?= ($current_page == 'pengumuman.php') ? 'active' : '' ?>" title="Pengumuman"><i class="fi fi-rr-megaphone"></i> <span>Pengumuman</span></a>
        <a href="<?= $base_url ?>admin/identifikasi.php" class="nav-link link-master <?= ($current_page == 'identifikasi.php') ? 'active' : '' ?>" title="Daftar UID"><i class="fi fi-rr-credit-card"></i> <span>Daftar UID</span></a>
        <a href="<?= $base_url ?>admin/absensi-siswa/absensi_siswa.php" class="nav-link link-master <?= ($current_page == 'absensi_siswa.php') ? 'active' : '' ?>" title="Absensi Siswa"><i class="fi fi-rr-checkbox"></i> <span>Absensi Siswa</span></a>
        <a href="<?= $base_url ?>admin/absensi-guru/absensi_guru.php" class="nav-link link-master <?= ($current_page == 'absensi_guru.php') ? 'active' : '' ?>" title="Absensi Guru"><i class="fi fi-rr-user-check"></i> <span>Absensi Guru</span></a>
        <a href="<?= $base_url ?>admin/absensi/absensi.php" class="nav-link link-master <?= ($current_page == 'absensi.php') ? 'active' : '' ?>" title="Absensi"><i class="fi fi-rr-calendar-check"></i> <span>Absensi</span></a>

        <!-- PARENT MENU LMS -->
        <div class="nav-label">E-Learning</div>
        <a href="javascript:void(0)" onclick="toggleLmsMenu()" class="nav-link link-lms dropdown-lms <?= $is_lms_active ? 'open' : '' ?>" title="LMS System">
            <i class="fi fi-rr-book-alt"></i> <span>LMS System</span>
            <i class="fi fi-rr-angle-right menu-arrow"></i>
        </a>

        <!-- SUB-MENU LMS -->
        <div class="sub-menu-container <?= $is_lms_active ? 'show' : '' ?>" id="subLmsMenu">
            <a href="<?= $base_url ?>admin/lms/lms_materi.php" class="sub-nav-link sub-nav-link-lms <?= ($current_page == 'lms_materi.php') ? 'active' : '' ?>" title="Materi Pembelajaran">
                <i class="fi fi-rr-document icon-lms-materi"></i> <span>Materi Pembelajaran</span>
            </a>
            <a href="<?= $base_url ?>admin/lms/lms_tugas.php" class="sub-nav-link sub-nav-link-lms <?= ($current_page == 'lms_tugas.php') ? 'active' : '' ?>" title="Tugas & Kuis">
                <i class="fi fi-rr-edit icon-lms-tugas"></i> <span>Tugas & Kuis</span>
            </a>
            <a href="<?= $base_url ?>admin/lms/lms_diskusi.php" class="sub-nav-link sub-nav-link-lms <?= ($current_page == 'lms_diskusi.php') ? 'active' : '' ?>" title="Forum Diskusi">
                <i class="fi fi-rr-comments icon-lms-diskusi"></i> <span>Forum Diskusi</span>
            </a>
            <a href="<?= $base_url ?>admin/lms/lms_nilai.php" class="sub-nav-link sub-nav-link-lms <?= ($current_page == 'lms_nilai.php') ? 'active' : '' ?>" title="Nilai LMS">
                <i class="fi fi-rr-stats icon-lms-nilai"></i> <span>Nilai LMS</span>
            </a>
        </div>

        <div class="nav-label">Akademik</div>
        <a href="<?= $base_url ?>admin/mapel/mapel.php" class="nav-link link-akad <?= ($current_page == 'mapel.php') ? 'active' : '' ?>" title="Mapel"><i class="fi fi-rr-book"></i> <span>Mapel</span></a>
        <a href="<?= $base_url ?>admin/jadwal/jadwal.php" class="nav-link link-akad <?= ($current_page == 'jadwal.php') ? 'active' : '' ?>" title="Jadwal"><i class="fi fi-rr-clock"></i> <span>Jadwal</span></a>
        <a href="<?= $base_url ?>admin/nilai/nilai.php" class="nav-link link-akad <?= ($current_page == 'nilai.php') ? 'active' : '' ?>" title="Input Nilai"><i class="fi fi-rr-star"></i> <span>Input Nilai</span></a>
        <a href="<?= $base_url ?>admin/ekskul/ekskul.php" class="nav-link link-akad <?= ($current_page == 'ekskul.php') ? 'active' : '' ?>" title="Ekstrakurikuler"><i class="fi fi-rr-shield"></i> <span>Ekstrakurikuler</span></a>

        <!-- PARENT MENU E-RAPOR -->
        <a href="javascript:void(0)" onclick="toggleEraporMenu()" class="nav-link link-erapor dropdown-erapor <?= $is_erapor_active ? 'open' : '' ?>" title="E-Rapor Merdeka">
            <i class="fi fi-rr-diploma"></i> <span>E-Rapor Merdeka</span>
            <i class="fi fi-rr-angle-right menu-arrow"></i>
        </a>

        <!-- SUB-MENU E-RAPOR -->
        <div class="sub-menu-container <?= $is_erapor_active ? 'show' : '' ?>" id="subEraporMenu">
            <a href="<?= $base_url ?>admin/erapor/erapor_dashboard.php" class="sub-nav-link sub-nav-link-erapor <?= ($current_page == 'erapor_dashboard.php') ? 'active' : '' ?>" title="Dashboard E-Rapor">
                <i class="fi fi-rr-chart-histogram" style="color:#0D9488;"></i> <span>Dashboard Rapor</span>
            </a>
            <a href="<?= $base_url ?>admin/erapor/erapor_tp.php" class="sub-nav-link sub-nav-link-erapor <?= ($current_page == 'erapor_tp.php') ? 'active' : '' ?>" title="Tujuan Pembelajaran">
                <i class="fi fi-rr-target" style="color:#3B82F6;"></i> <span>Tujuan Pembelajaran (TP)</span>
            </a>
            <a href="<?= $base_url ?>admin/erapor/erapor_input_nilai.php" class="sub-nav-link sub-nav-link-erapor <?= ($current_page == 'erapor_input_nilai.php') ? 'active' : '' ?>" title="Input Nilai & Deskripsi">
                <i class="fi fi-rr-edit" style="color:#EC4899;"></i> <span>Input Nilai & Deskripsi</span>
            </a>
            <a href="<?= $base_url ?>admin/erapor/erapor_pendukung.php" class="sub-nav-link sub-nav-link-erapor <?= ($current_page == 'erapor_pendukung.php') ? 'active' : '' ?>" title="Data Pendukung Wali">
                <i class="fi fi-rr-folder" style="color:#F59E0B;"></i> <span>Data Pendukung Wali</span>
            </a>
            <a href="<?= $base_url ?>admin/erapor/erapor_cetak.php" class="sub-nav-link sub-nav-link-erapor <?= ($current_page == 'erapor_cetak.php') ? 'active' : '' ?>" title="Cetak Rapor">
                <i class="fi fi-rr-print" style="color:#10B981;"></i> <span>Cetak Rapor</span>
            </a>
            <a href="<?= $base_url ?>admin/erapor/erapor_pengaturan.php" class="sub-nav-link sub-nav-link-erapor <?= ($current_page == 'erapor_pengaturan.php') ? 'active' : '' ?>" title="Pengaturan & Kop">
                <i class="fi fi-rr-settings" style="color:#6366F1;"></i> <span>Pengaturan & Kop</span>
            </a>
        </div>

        <!-- PARENT MENU CBT ONLINE -->
        <a href="javascript:void(0)" onclick="toggleCbtMenu()" class="nav-link link-ujian dropdown-cbt <?= $is_cbt_active ? 'open' : '' ?>" title="CBT Master">
            <i class="fi fi-rr-laptop"></i> <span>CBT Master</span>
            <i class="fi fi-rr-angle-right menu-arrow"></i>
        </a>

        <!-- SUB-MENU CBT -->
        <div class="sub-menu-container <?= $is_cbt_active ? 'show' : '' ?>" id="subCbtMenu">
            <a href="<?= $base_url ?>admin/cbt/cbt_beranda.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_beranda.php') ? 'active' : '' ?>" title="Beranda">
                <i class="fi fi-rr-home icon-cbt-beranda"></i> <span>Beranda</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_status_peserta.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_status_peserta.php') ? 'active' : '' ?>" title="Status Peserta">
                <i class="fi fi-rr-stats icon-cbt-status"></i> <span>Status Peserta</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_daftar_peserta.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_daftar_peserta.php') ? 'active' : '' ?>" title="Daftar Peserta">
                <i class="fi fi-rr-users-alt icon-cbt-daftar"></i> <span>Daftar Peserta</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_status_tes.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_status_tes.php' || $current_page == 'cbt_admin.php') ? 'active' : '' ?>" title="Status Tes">
                <i class="fi fi-rr-document-signed icon-cbt-tes"></i> <span>Status Tes</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_jadwal.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_jadwal.php') ? 'active' : '' ?>" title="Jadwal Tes">
                <i class="fi fi-rr-calendar icon-cbt-jadwal"></i> <span>Jadwal Tes</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_ruangan.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_ruangan.php') ? 'active' : '' ?>" title="Ruangan Ujian">
                <i class="fi fi-rr-building icon-cbt-ruangan"></i> <span>Ruangan Ujian</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_reset_login.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_reset_login.php') ? 'active' : '' ?>" title="Request Reset Login">
                <i class="fi fi-rr-key icon-cbt-reset"></i> <span>Request Reset Login</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_daftar_login.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_daftar_login.php') ? 'active' : '' ?>" title="Daftar Login">
                <i class="fi fi-rr-user-check icon-cbt-login"></i> <span>Daftar Login</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_kelompok_tes.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_kelompok_tes.php') ? 'active' : '' ?>" title="Kelompok Tes">
                <i class="fi fi-rr-users icon-cbt-kelompok"></i> <span>Kelompok Tes</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_nilai.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_nilai.php') ? 'active' : '' ?>" title="Rekap Nilai Ujian">
                <i class="fi fi-rr-star icon-cbt-nilai"></i> <span>Rekap Nilai Ujian</span>
            </a>
            <a href="<?= $base_url ?>admin/cbt/cbt_laporan.php" class="sub-nav-link sub-nav-link-cbt <?= ($current_page == 'cbt_laporan.php') ? 'active' : '' ?>" title="Laporan Pengolahan">
                <i class="fi fi-rr-print icon-cbt-laporan"></i> <span>Laporan Pengolahan</span>
            </a>
        </div>

        <!-- PARENT MENU KOREKSI LJK -->
        <a href="javascript:void(0)" onclick="toggleLjkMenu()" class="nav-link link-ljk dropdown-ljk <?= $is_ljk_active ? 'open' : '' ?>" title="Koreksi LJK">
            <i class="fi fi-rr-qr-scan"></i> <span>Koreksi LJK</span>
            <i class="fi fi-rr-angle-right menu-arrow"></i>
        </a>

        <!-- SUB-MENU KOREKSI LJK -->
        <div class="sub-menu-container <?= $is_ljk_active ? 'show' : '' ?>" id="subLjkMenu">
            <a href="<?= $base_url ?>admin/ljk/ljk_dashboard.php" class="sub-nav-link sub-nav-link-ljk <?= ($current_page == 'ljk_dashboard.php') ? 'active' : '' ?>" title="Dashboard LJK">
                <i class="fi fi-rr-apps" style="color:#6366F1;"></i> <span>Dashboard LJK</span>
            </a>
            <a href="<?= $base_url ?>admin/ljk/ljk_kunci.php" class="sub-nav-link sub-nav-link-ljk <?= ($current_page == 'ljk_kunci.php') ? 'active' : '' ?>" title="Kunci Jawaban">
                <i class="fi fi-rr-key" style="color:#F59E0B;"></i> <span>Kunci Jawaban</span>
            </a>
            <a href="<?= $base_url ?>admin/ljk/ljk_scan.php" class="sub-nav-link sub-nav-link-ljk <?= ($current_page == 'ljk_scan.php') ? 'active' : '' ?>" title="Scan / Import LJK">
                <i class="fi fi-rr-camera" style="color:#10B981;"></i> <span>Scan / Import LJK</span>
            </a>
            <a href="<?= $base_url ?>admin/ljk/ljk_rekap.php" class="sub-nav-link sub-nav-link-ljk <?= ($current_page == 'ljk_rekap.php') ? 'active' : '' ?>" title="Hasil & Rekap Nilai">
                <i class="fi fi-rr-stats" style="color:#EC4899;"></i> <span>Hasil & Rekap Nilai</span>
            </a>
        </div>

        <a href="<?= $base_url ?>admin/akademik/akademik.php" class="nav-link link-akad <?= ($current_page == 'akademik.php') ? 'active' : '' ?>" title="Data Akademik"><i class="fi fi-rr-graduation-cap"></i><span>Data Akademik</span></a>

        <div class="nav-label">Laporan</div>
        <a href="<?= $base_url ?>admin/rekap-absen/rekap_main.php" class="nav-link link-lapor <?= ($current_page == 'rekap_main.php') ? 'active' : '' ?>" title="Rekap Absen"><i class="fi fi-rr-stats"></i> <span>Rekap Absen</span></a>
        <a href="<?= $base_url ?>admin/rekap-nilai/rekap_nilai.php" class="nav-link link-lapor <?= ($current_page == 'rekap_nilai.php') ? 'active' : '' ?>" title="Rekap Nilai"><i class="fi fi-rr-print"></i> <span>Rekap Nilai</span></a>
        <a href="<?= $base_url ?>admin/rekap-guru/rekap_guru.php" class="nav-link link-lapor <?= ($current_page == 'rekap_guru.php') ? 'active' : '' ?>" title="Rekap Guru"><i class="fi fi-rr-document"></i> <span>Rekap Guru</span></a>

        <div class="nav-label">System</div>
        <a href="<?= $base_url ?>admin/jadwal-absensi/jadwal_absensi.php" class="nav-link link-sys <?= ($current_page == 'jadwal_absensi.php') ? 'active' : '' ?>" title="Jadwal Absensi"><i class="fi fi-rr-time-check"></i> <span>Jadwal Absensi</span></a>
        <a href="<?= $base_url ?>admin/maintenance.php" class="nav-link link-sys <?= ($current_page == 'maintenance.php') ? 'active' : '' ?>" title="Maintenance"><i class="fi fi-rr-settings"></i> <span>Maintenance</span></a>
        <a href="<?= $base_url ?>admin/settings/settings.php" class="nav-link link-sys <?= ($current_page == 'settings.php') ? 'active' : '' ?>" title="Settings"><i class="fi fi-rr-settings-sliders"></i> <span>Settings</span></a>
        <a href="<?= $base_url ?>admin/users.php" class="nav-link link-sys <?= ($current_page == 'users.php') ? 'active' : '' ?>" title="Users"><i class="fi fi-rr-key"></i> <span>Users</span></a>

        <a href="javascript:void(0)" onclick="confirmLogout()" class="nav-link btn-logout" title="Keluar"><i class="fi fi-rr-sign-out-alt"></i> <span>Keluar</span></a>
    </div>
</div>

<!-- SweetAlert2 & Canvas Confetti Plugin -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const sidebarNav = document.getElementById('sidebarNav');

        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            document.body.classList.add('sidebar-collapsed');
        }

        const savedScrollPos = localStorage.getItem('sidebarScrollPosition');
        if (savedScrollPos && sidebarNav) {
            sidebarNav.scrollTop = parseInt(savedScrollPos, 10);
        }

        if (sidebarNav) {
            sidebarNav.addEventListener('scroll', function() {
                localStorage.setItem('sidebarScrollPosition', sidebarNav.scrollTop);
            });
        }

        const links = sidebarNav.querySelectorAll('a');
        links.forEach(link => {
            link.addEventListener('click', function() {
                if (sidebarNav) {
                    localStorage.setItem('sidebarScrollPosition', sidebarNav.scrollTop);
                }
            });
        });
    });

    function toggleSidebar() {
        document.body.classList.toggle('sidebar-collapsed');
        const isCollapsed = document.body.classList.contains('sidebar-collapsed');
        localStorage.setItem('sidebarCollapsed', isCollapsed);
    }

    function toggleLmsMenu() {
        const subMenu = document.getElementById('subLmsMenu');
        const parentBtn = document.querySelector('.dropdown-lms');

        if (subMenu.classList.contains('show')) {
            subMenu.classList.remove('show');
            parentBtn.classList.remove('open');
        } else {
            subMenu.classList.add('show');
            parentBtn.classList.add('open');
        }
    }

    function toggleCbtMenu() {
        const subMenu = document.getElementById('subCbtMenu');
        const parentBtn = document.querySelector('.dropdown-cbt');

        if (subMenu.classList.contains('show')) {
            subMenu.classList.remove('show');
            parentBtn.classList.remove('open');
        } else {
            subMenu.classList.add('show');
            parentBtn.classList.add('open');
        }
    }

    function toggleEraporMenu() {
        const subMenu = document.getElementById('subEraporMenu');
        const parentBtn = document.querySelector('.dropdown-erapor');

        if (subMenu.classList.contains('show')) {
            subMenu.classList.remove('show');
            parentBtn.classList.remove('open');
        } else {
            subMenu.classList.add('show');
            parentBtn.classList.add('open');
        }
    }

    // FUNGSI DROPDOWN KOREKSI LJK
    function toggleLjkMenu() {
        const subMenu = document.getElementById('subLjkMenu');
        const parentBtn = document.querySelector('.dropdown-ljk');

        if (subMenu.classList.contains('show')) {
            subMenu.classList.remove('show');
            parentBtn.classList.remove('open');
        } else {
            subMenu.classList.add('show');
            parentBtn.classList.add('open');
        }
    }

    // KONFIRMASI LOGOUT DENGAN EFEK ANIMASI MODERN DUAL-RING SPINNER & CHECKMARK
    function confirmLogout() {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup {
                        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
                        border-radius: 24px !important;
                        padding: 22px 18px !important;
                        width: 320px !important;
                    }
                    .logout-icon-box {
                        width: 62px;
                        height: 62px;
                        background: #FEF2F2;
                        border: 2px solid #EF4444;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        margin: 2px auto 12px;
                        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18);
                    }
                    .logout-icon-box i {
                        font-size: 32px;
                        color: #EF4444 !important;
                    }
                    .logout-title {
                        font-size: 17px;
                        font-weight: 700;
                        color: #1E293B;
                        margin-bottom: 4px;
                    }
                    .logout-text {
                        font-size: 12.5px;
                        color: #64748B;
                        line-height: 1.5;
                        margin-bottom: 6px;
                    }
                    .btn-logout-confirm {
                        background: linear-gradient(135deg, #EF4444, #DC2626) !important;
                        color: #FFFFFF !important;
                        border-radius: 12px !important;
                        padding: 10.5px 22px !important;
                        font-weight: 600 !important;
                        font-size: 13px !important;
                        border: none !important;
                        box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important;
                        cursor: pointer !important;
                        margin-top: 10px !important;
                    }
                    .btn-logout-cancel {
                        background: #F1F5F9 !important;
                        color: #64748B !important;
                        border-radius: 12px !important;
                        padding: 10.5px 20px !important;
                        font-weight: 600 !important;
                        font-size: 13px !important;
                        border: none !important;
                        cursor: pointer !important;
                        margin-top: 10px !important;
                        margin-right: 8px !important;
                    }
                </style>
                <div class="logout-icon-box">
                    <i class="mdi mdi-logout-variant"></i>
                </div>
                <div class="logout-title">Konfirmasi Keluar</div>
                <p class="logout-text">Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem?</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-logout-confirm',
                cancelButton: 'btn-logout-cancel'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Stage 1: Dual-Ring Spinner (Merah ke Hijau)
                Swal.fire({
                    title: '',
                    html: `
                        <style>
                            .swal2-popup {
                                font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
                                border-radius: 24px !important;
                                padding: 22px 18px !important;
                                width: 310px !important;
                            }
                            .dual-ring-wrapper {
                                position: relative;
                                width: 60px;
                                height: 60px;
                                margin: 6px auto 14px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                            }
                            .ring-outer {
                                position: absolute;
                                width: 100%;
                                height: 100%;
                                border: 4px solid rgba(239, 68, 68, 0.15);
                                border-top-color: #EF4444;
                                border-right-color: #F59E0B;
                                border-bottom-color: #10B981;
                                border-radius: 50%;
                                animation: ringRotate 0.9s linear infinite;
                            }
                            .ring-inner {
                                position: absolute;
                                width: 68%;
                                height: 68%;
                                border: 3.5px solid rgba(16, 185, 129, 0.15);
                                border-top-color: #10B981;
                                border-left-color: #EF4444;
                                border-radius: 50%;
                                animation: ringRotateReverse 0.7s linear infinite;
                            }
                            .ring-icon {
                                font-size: 22px;
                                color: #EF4444;
                                animation: colorMorph 1.2s infinite alternate;
                            }
                            @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                            @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                            @keyframes colorMorph { 0% { color: #EF4444; } 50% { color: #F59E0B; } 100% { color: #10B981; } }
                            .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                            .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                        </style>
                        <div class="dual-ring-wrapper">
                            <div class="ring-outer"></div>
                            <div class="ring-inner"></div>
                            <i class="mdi mdi-logout ring-icon"></i>
                        </div>
                        <div class="spin-title">Menutup Sesi</div>
                        <div class="spin-sub">Membersihkan data login...</div>
                    `,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    timer: 1100
                }).then(() => {
                    // Confetti Burst
                    if (typeof confetti === 'function') {
                        confetti({
                            particleCount: 75,
                            spread: 65,
                            origin: {
                                y: 0.65
                            },
                            colors: ['#10B981', '#EF4444', '#F59E0B', '#536DFE']
                        });
                    }

                    // Stage 2: Checkmark Hijau Neon & Redirect Logout
                    Swal.fire({
                        html: `
                            <style>
                                .swal2-popup {
                                    font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
                                    border-radius: 24px !important;
                                    padding: 22px 18px !important;
                                    width: 310px !important;
                                }
                                .green-check-box {
                                    width: 62px;
                                    height: 62px;
                                    background: #ECFDF5;
                                    border: 2px solid #10B981;
                                    border-radius: 50%;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    margin: 4px auto 14px;
                                    animation: popCheck 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                                }
                                .green-check-box i {
                                    font-size: 36px;
                                    color: #10B981 !important;
                                    filter: drop-shadow(0 2px 4px rgba(16, 185, 129, 0.3));
                                }
                                @keyframes popCheck { 0% { transform: scale(0.4); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
                                .alert-green-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; }
                            </style>
                            <div class="green-check-box">
                                <i class="mdi mdi-check-circle"></i>
                            </div>
                            <div class="alert-green-title">Berhasil Keluar!</div>
                            <p class="succ-text">Sampai jumpa kembali!</p>
                        `,
                        showConfirmButton: false,
                        timer: 1200,
                        allowOutsideClick: false
                    }).then(() => {
                        localStorage.removeItem('sidebarScrollPosition');
                        window.location.href = '<?= $base_url ?>logout.php';
                    });
                });
            }
        });
    }
</script>