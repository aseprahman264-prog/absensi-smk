<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** @var mysqli $conn */
$current_page = basename($_SERVER['PHP_SELF']);

// --- DETEKSI POSISI FOLDER UNTUK NAVIGASI PATH PRESISI ---
$in_cbt_folder = (basename(dirname($_SERVER['PHP_SELF'])) === 'cbt');

// Jika di folder cbt/, naik 1 folder (../) untuk menu utama siswa
$base_main = $in_cbt_folder ? '../' : '';
// Jika di folder cbt/, link cbt langsung nama filenya. Jika di folder siswa/, tambah cbt/
$base_cbt  = $in_cbt_folder ? '' : 'cbt/';

$logo_sekolah = "ekko.png";
$nama_sekolah = "AbsenGo";

if (isset($conn)) {
    $q_sch = mysqli_query($conn, "SELECT logo_sekolah, nama_sekolah FROM setting_sekolah LIMIT 1");
    if ($q_sch && mysqli_num_rows($q_sch) > 0) {
        $sch = mysqli_fetch_assoc($q_sch);
        $logo_sekolah = isset($sch['logo_sekolah']) ? $sch['logo_sekolah'] : $logo_sekolah;
        $nama_sekolah = isset($sch['nama_sekolah']) ? $sch['nama_sekolah'] : $nama_sekolah;
    }
}

// Cek apakah halaman saat ini adalah bagian dari CBT Siswa
$is_cbt_page = (strpos($current_page, 'cbt_') !== false);
?>

<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<button class="mobile-toggle d-lg-none" onclick="toggleSidebar()">
    <i class="fi fi-rr-menu-burger" style="font-size: 20px;"></i>
</button>

<div class="sidebar-overlay" onclick="toggleSidebar()" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.3); z-index:1040;"></div>

<div class="sidebar">
    <div class="brand-section">
        <div class="logo-wrapper">
            <img src="<?= $base_main ?>../assets/img/<?= htmlspecialchars((string)$logo_sekolah) ?>" alt="Logo">
        </div>
        <div class="school-name-container">
            <h6><?= htmlspecialchars((string)$nama_sekolah) ?></h6>
            <div class="brand-divider"></div>
        </div>
    </div>

    <nav class="nav-menu">
        <a href="<?= $base_main ?>dashboard.php" class="nav-link-premium <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-color="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>

        <?php $jml_pesan = function_exists('hitungPesanBelumTerbaca') ? hitungPesanBelumTerbaca($_SESSION['id_user'], $_SESSION['role'], $conn) : 0; ?>
        <a href="<?= $base_main ?>chat.php" class="nav-link-premium <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-color="chat">
            <i class="fi fi-rr-comments"></i>
            <span style="flex: 1;">Pesan Chat</span>
            <?php if ($jml_pesan > 0): ?>
                <span class="badge" style="background: white; color: #10B981; border-radius: 50%; padding: 3px 6px; font-size: 9px; font-weight: 800;">
                    <?= $jml_pesan ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="<?= $base_main ?>jadwal.php" class="nav-link-premium <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-color="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal Pelajaran</span>
        </a>

        <a href="<?= $base_main ?>materi.php" class="nav-link-premium <?= ($current_page == 'materi.php') ? 'active' : ''; ?>" data-color="materi">
            <i class="fi fi-rr-document-signed"></i>
            <span>Materi Pembelajaran</span>
        </a>

        <a href="<?= $base_main ?>tugas.php" class="nav-link-premium <?= ($current_page == 'tugas.php') ? 'active' : ''; ?>" data-color="tugas">
            <i class="fi fi-rr-clip"></i>
            <span>Tugas & Kuis</span>
        </a>

        <!-- 🌟 MENU DROPDOWN CBT SISWA (SUB-FOLDER cbt/) 🌟 -->
        <div class="nav-item-dropdown">
            <a href="javascript:void(0)" class="nav-link-premium <?= $is_cbt_page ? 'active' : ''; ?>" data-color="cbt" onclick="toggleCbtMenu(event)">
                <i class="fi fi-rr-computer"></i>
                <span style="flex: 1;">Ujian CBT (ANBK)</span>
                <i class="fi fi-rr-angle-small-down arrow-cbt <?= $is_cbt_page ? 'rotate' : ''; ?>" id="arrowCbt" style="font-size: 15px; margin-right: 0;"></i>
            </a>
            <div class="cbt-submenu <?= $is_cbt_page ? 'show' : ''; ?>" id="cbtSubmenu">
                <a href="<?= $base_cbt ?>cbt_ruang_ujian.php" class="submenu-link <?= ($current_page == 'cbt_ruang_ujian.php' || $current_page == 'cbt_siswa.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-form"></i>
                    <span>Ruang Tes & Token</span>
                </a>
                <a href="<?= $base_cbt ?>cbt_jadwal_siswa.php" class="submenu-link <?= ($current_page == 'cbt_jadwal_siswa.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-calendar-clock"></i>
                    <span>Jadwal Tes Saya</span>
                </a>
                <a href="<?= $base_cbt ?>cbt_kartu_peserta.php" class="submenu-link <?= ($current_page == 'cbt_kartu_peserta.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-id-badge"></i>
                    <span>Kartu Peserta ANBK</span>
                </a>
                <a href="<?= $base_cbt ?>cbt_riwayat_ujian.php" class="submenu-link <?= ($current_page == 'cbt_riwayat_ujian.php') ? 'active' : ''; ?>">
                    <i class="fi fi-rr-time-past"></i>
                    <span>Riwayat & Hasil Tes</span>
                </a>
            </div>
        </div>

        <a href="<?= $base_main ?>catatan.php" class="nav-link-premium <?= ($current_page == 'catatan.php') ? 'active' : ''; ?>" data-color="catatan">
            <i class="fi fi-rr-notebook"></i>
            <span>Catatan Siswa</span>
        </a>

        <a href="<?= $base_main ?>kehadiran.php" class="nav-link-premium <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>" data-color="kehadiran">
            <i class="fi fi-rr-stats"></i>
            <span>Kehadiranku</span>
        </a>

        <a href="<?= $base_main ?>nilai.php" class="nav-link-premium <?= ($current_page == 'nilai.php') ? 'active' : ''; ?>" data-color="nilai">
            <i class="fi fi-rr-star"></i>
            <span>Nilai Akademik</span>
        </a>

        <a href="<?= $base_main ?>profil.php" class="nav-link-premium <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-color="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil Saya</span>
        </a>

        <div class="nav-divider"></div>

        <a href="javascript:void(0)" onclick="logoutSiswa()" class="nav-link-premium logout-btn" data-color="logout">
            <i class="fi fi-rr-sign-out-alt"></i>
            <span>Keluar</span>
        </a>
    </nav>
</div>

<style>
    .sidebar,
    .sidebar *,
    .mobile-toggle,
    .mobile-toggle * {
        font-family: 'Poppins', sans-serif !important;
    }

    :root {
        --text-muted: #64748B;
        --sidebar-width: 270px;
        --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        --color-beranda: linear-gradient(135deg, #4F46E5 0%, #9333EA 100%);
        --color-chat: linear-gradient(135deg, #10B981 0%, #059669 100%);
        --color-jadwal: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        --color-materi: linear-gradient(135deg, #3B82F6 0%, #1E40AF 100%);
        --color-tugas: linear-gradient(135deg, #F59E0B 0%, #B45309 100%);
        --color-cbt: linear-gradient(135deg, #EC4899 0%, #9333EA 100%);
        --color-catatan: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        --color-kehadiran: linear-gradient(135deg, #10B981 0%, #047857 100%);
        --color-nilai: linear-gradient(135deg, #6366F1 0%, #4338CA 100%);
        --color-profil: linear-gradient(135deg, #DB2777 0%, #BE185D 100%);
    }

    body {
        font-family: 'Poppins', sans-serif !important;
        background: #F4F7FE;
    }

    .sidebar {
        width: var(--sidebar-width);
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        background: #FFFFFF;
        padding: 20px 14px;
        border-right: 1px solid #F1F5F9;
        z-index: 1050;
        display: flex;
        flex-direction: column;
        overflow-y: auto;
        transition: var(--transition);
    }

    .brand-section {
        padding: 5px 10px 18px 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .logo-wrapper {
        width: 55px;
        height: 55px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .logo-wrapper img {
        width: 100%;
        height: auto;
        object-fit: contain;
    }

    .school-name-container h6 {
        font-weight: 800 !important;
        color: #1B2559;
        font-size: 12.5px;
        margin: 0;
        text-transform: uppercase;
        text-align: center;
    }

    .brand-divider {
        width: 30px;
        height: 3px;
        background: linear-gradient(to right, #4318FF, #00D1FF);
        margin: 5px auto 0;
        border-radius: 10px;
    }

    .nav-menu {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    /* NAV LINK STYLING */
    .nav-link-premium {
        display: flex;
        align-items: center;
        padding: 9px 13px;
        border-radius: 12px;
        color: #64748B;
        font-weight: 600 !important;
        text-decoration: none !important;
        transition: var(--transition);
        font-size: 12.5px;
        position: relative;
    }

    /* 🎨 UKURAN IKON DISESUAIKAN LEBIH KECIL (16px) */
    .nav-link-premium i {
        font-size: 16px !important;
        margin-right: 12px;
        display: inline-block;
        transition: var(--transition);
    }

    /* 🌈 PEWARNAAN WARNA-WARNI KHUSUS UNTUK SETIAP IKON MENU */
    .nav-link-premium[data-color="beranda"] i {
        color: #4F46E5 !important;
    }

    .nav-link-premium[data-color="chat"] i {
        color: #10B981 !important;
    }

    .nav-link-premium[data-color="jadwal"] i {
        color: #06B6D4 !important;
    }

    .nav-link-premium[data-color="materi"] i {
        color: #3B82F6 !important;
    }

    .nav-link-premium[data-color="tugas"] i {
        color: #F59E0B !important;
    }

    .nav-link-premium[data-color="cbt"] i {
        color: #EC4899 !important;
    }

    .nav-link-premium[data-color="catatan"] i {
        color: #8B5CF6 !important;
    }

    .nav-link-premium[data-color="kehadiran"] i {
        color: #10B981 !important;
    }

    .nav-link-premium[data-color="nilai"] i {
        color: #6366F1 !important;
    }

    .nav-link-premium[data-color="profil"] i {
        color: #DB2777 !important;
    }

    .nav-link-premium[data-color="logout"] i {
        color: #EF4444 !important;
    }

    /* STATE AKTIF (KETIKA DISERET / DIPILIH) */
    .nav-link-premium.active {
        color: #fff !important;
        font-weight: 700 !important;
    }

    .nav-link-premium.active i {
        color: #fff !important;
    }

    .nav-link-premium.active[data-color="beranda"] {
        background: var(--color-beranda);
        box-shadow: 0 6px 14px rgba(79, 70, 231, 0.22);
    }

    .nav-link-premium.active[data-color="chat"] {
        background: var(--color-chat);
        box-shadow: 0 6px 14px rgba(16, 185, 129, 0.22);
    }

    .nav-link-premium.active[data-color="jadwal"] {
        background: var(--color-jadwal);
        box-shadow: 0 6px 14px rgba(6, 182, 212, 0.22);
    }

    .nav-link-premium.active[data-color="materi"] {
        background: var(--color-materi);
        box-shadow: 0 6px 14px rgba(59, 130, 246, 0.22);
    }

    .nav-link-premium.active[data-color="tugas"] {
        background: var(--color-tugas);
        box-shadow: 0 6px 14px rgba(245, 158, 11, 0.22);
    }

    .nav-link-premium.active[data-color="cbt"] {
        background: var(--color-cbt);
        box-shadow: 0 6px 14px rgba(236, 72, 153, 0.22);
    }

    .nav-link-premium.active[data-color="catatan"] {
        background: var(--color-catatan);
        box-shadow: 0 6px 14px rgba(139, 92, 246, 0.22);
    }

    .nav-link-premium.active[data-color="kehadiran"] {
        background: var(--color-kehadiran);
        box-shadow: 0 6px 14px rgba(16, 185, 129, 0.22);
    }

    .nav-link-premium.active[data-color="nilai"] {
        background: var(--color-nilai);
        box-shadow: 0 6px 14px rgba(99, 102, 241, 0.22);
    }

    .nav-link-premium.active[data-color="profil"] {
        background: var(--color-profil);
        box-shadow: 0 6px 14px rgba(219, 39, 119, 0.22);
    }

    .nav-link-premium:hover:not(.active) {
        background: #F8FAFC;
        transform: translateX(3px);
        color: #1B2559;
    }

    /* DROPDOWN SUBMENU CBT SISWA */
    .arrow-cbt {
        transition: transform 0.3s ease;
    }

    .arrow-cbt.rotate {
        transform: rotate(180deg);
    }

    .cbt-submenu {
        display: none;
        flex-direction: column;
        gap: 2px;
        padding-left: 20px;
        margin-top: 4px;
        margin-bottom: 4px;
    }

    .cbt-submenu.show {
        display: flex;
    }

    .submenu-link {
        display: flex;
        align-items: center;
        padding: 8px 12px;
        border-radius: 10px;
        color: #64748B;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none !important;
        transition: var(--transition);
    }

    .submenu-link i {
        font-size: 13px !important;
        margin-right: 8px;
        color: #EC4899 !important;
    }

    .submenu-link:hover {
        background: #F8FAFC;
        color: #1E293B;
        transform: translateX(3px);
    }

    .submenu-link.active {
        background: #FCE7F3;
        color: #DB2777;
        font-weight: 700;
    }

    .nav-divider {
        height: 1px;
        background: #F1F5F9;
        margin: 8px 6px;
    }

    @media (max-width: 991px) {
        .mobile-toggle {
            display: flex !important;
            position: fixed !important;
            top: 18px !important;
            left: 18px !important;
            width: 44px !important;
            height: 44px !important;
            background-color: #3B82F6 !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 12px !important;
            z-index: 1000 !important;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(59, 130, 246, 0.3);
            cursor: pointer;
        }

        .sidebar {
            left: -300px !important;
            z-index: 1060 !important;
        }

        .sidebar.active {
            left: 0 !important;
        }

        .sidebar-overlay {
            z-index: 1055 !important;
        }

        .sidebar-overlay.active {
            display: block !important;
        }
    }

    @media (min-width: 992px) {
        .mobile-toggle {
            display: none !important;
        }
    }
</style>

<script>
    function toggleCbtMenu(e) {
        e.preventDefault();
        const submenu = document.getElementById('cbtSubmenu');
        const arrow = document.getElementById('arrowCbt');
        submenu.classList.toggle('show');
        arrow.classList.toggle('rotate');
    }

    function logoutSiswa() {
        const logoutUrl = '<?= $base_main ?>../logout.php';
        Swal.fire({
            title: 'Yakin mau keluar?',
            text: "Sesi belajarmu akan diakhiri, Bang.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EE5D50',
            cancelButtonColor: '#8F9BBA',
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
            borderRadius: '25px',
            reverseButtons: true,
            showClass: {
                popup: 'animate__animated animate__zoomIn animate__faster'
            },
            hideClass: {
                popup: 'animate__animated animate__zoomOut animate__faster'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                let timerInterval;
                Swal.fire({
                    title: '',
                    html: `
                        <style>
                            .door-icon-red { margin-top: 10px; font-size: 50px; color: #EE5D50; display: inline-block; animation: pulse-red 1.5s infinite; }
                            @keyframes pulse-red {
                                0% { transform: scale(1); filter: drop-shadow(0 0 0 rgba(238, 93, 80, 0.4)); }
                                70% { transform: scale(1.05); filter: drop-shadow(0 0 15px rgba(238, 93, 80, 0)); }
                                100% { transform: scale(1); filter: drop-shadow(0 0 0 rgba(238, 93, 80, 0)); }
                            }
                            .percent-siswa-red { font-weight: 800; font-size: 34px; background: linear-gradient(135deg, #EE5D50, #FF3131); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-top: 8px; }
                            .bar-siswa-bg-red { width: 100%; background: #FFF5F5; height: 12px; border-radius: 50px; border: 1px solid #FFE3E3; overflow: hidden; margin-top: 18px; }
                            .bar-siswa-fill-red { height: 100%; width: 0%; background: linear-gradient(90deg, #EE5D50, #FF8080, #EE5D50); background-size: 200% 100%; animation: move-bg 2s linear infinite; transition: none; }
                            @keyframes move-bg { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
                            .desc-siswa { font-size: 12px; color: #8F9BBA; font-weight: 600; margin-top: 12px; }
                        </style>

                        <div style="padding: 10px;">
                            <div class="door-icon-red"><i class="fi fi-rr-sign-out-alt"></i></div>
                            <div class="percent-siswa-red"><span id="out-val">0</span>%</div>
                            <div class="bar-siswa-bg-red"><div id="out-bar" class="bar-siswa-fill-red"></div></div>
                            <div class="desc-siswa">Menutup sesi belajar aman...</div>
                        </div>
                    `,
                    timer: 1800,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    borderRadius: '30px',
                    showClass: {
                        popup: 'animate__animated animate__fadeIn'
                    },
                    didOpen: () => {
                        const bar = Swal.getHtmlContainer().querySelector('#out-bar');
                        const val = Swal.getHtmlContainer().querySelector('#out-val');
                        let progress = 0;
                        timerInterval = setInterval(() => {
                            progress += 2.5;
                            if (progress >= 100) {
                                progress = 100;
                                clearInterval(timerInterval);
                            }
                            bar.style.width = progress + '%';
                            val.innerText = Math.floor(progress);
                        }, 35);
                    },
                    willClose: () => {
                        clearInterval(timerInterval);
                    }
                }).then(() => {
                    window.location.href = logoutUrl;
                });
            }
        });
    }

    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        sidebar.classList.toggle('active');
        if (sidebar.classList.contains('active')) {
            overlay.style.display = 'block';
        } else {
            overlay.style.display = 'none';
        }
    }

    document.querySelectorAll('.nav-link-premium:not([onclick="toggleCbtMenu(event)"])').forEach(item => {
        item.addEventListener('click', () => {
            if (window.innerWidth <= 991) {
                toggleSidebar();
            }
        });
    });
</script>