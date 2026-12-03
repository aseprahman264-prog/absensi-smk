<style>
    :root {
        --primary-blue: #4318FF;
        --text-dark: #1B2559;
        --text-muted: #A3AED0;
        --bg-sidebar: #FFFFFF;
    }

    .sidebar {
        width: 260px;
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        background: var(--bg-sidebar);
        border-right: 1px solid #F0F2F8;
        padding: 25px 15px;
        z-index: 1000;
        overflow-y: auto;
    }

    .brand-logo {
        padding: 0 12px 30px;
        font-size: 20px;
        font-weight: 800;
        color: var(--text-dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .brand-logo img {
        width: 30px;
        height: 30px;
    }

    .nav-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .nav-item {
        margin-bottom: 4px;
    }

    .nav-link {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        color: var(--text-muted);
        font-weight: 600;
        font-size: 13.5px;
        border-radius: 12px;
        transition: all 0.25s ease;
        text-decoration: none !important;
    }

    .nav-link img {
        width: 20px;
        height: 20px;
        margin-right: 12px;
        transition: all 0.3s;
    }

    .nav-link:hover {
        background: #F4F7FE;
        color: var(--primary-blue);
    }

    .nav-link:hover img {
        transform: scale(1.1);
    }

    /* KETIKA AKTIF */
    .nav-link.active {
        background: #F4F7FE !important;
        color: var(--primary-blue) !important;
    }

    .nav-link.active::after {
        content: "";
        position: absolute;
        right: 0;
        height: 20px;
        width: 4px;
        background: var(--primary-blue);
        border-radius: 4px 0 0 4px;
    }

    .nav-label {
        font-size: 10px;
        font-weight: 700;
        color: #CBD5E0;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 20px 15px 8px;
    }

    .badge-bell {
        background: #05CD99;
        color: white;
        font-size: 9px;
        padding: 1px 6px;
        border-radius: 5px;
        margin-left: auto;
    }

    .text-danger {
        color: #EE5D50 !important;
    }
</style>

<div class="sidebar">
    <div class="brand-logo">
        <img src="https://cdn-icons-png.flaticon.com/512/1048/1048953.png" alt="logo">
        <span>CORONA <span style="color: var(--primary-blue);">SMK</span></span>
    </div>

    <ul class="nav-list">
        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>

        <li class="nav-label">Main Menu</li>

        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>" href="dashboard.php">
                <img src="https://cdn-icons-png.flaticon.com/512/1828/1828765.png" alt="dashboard">
                <span>Dashboard</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'mapel.php') ? 'active' : '' ?>" href="mapel.php">
                <img src="https://cdn-icons-png.flaticon.com/512/3426/3426653.png" alt="mapel">
                <span>Jadwal Pelajaran</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'bell.php') ? 'active' : '' ?>" href="bell.php">
                <img src="https://cdn-icons-png.flaticon.com/512/3119/3119338.png" alt="bell">
                <span>Bell Sekolah</span>
                <span class="badge-bell">Auto</span>
            </a>
        </li>

        <?php if ($_SESSION['role'] == 'admin'): ?>
            <li class="nav-label">Administrator</li>
            <li class="nav-item">
                <a class="nav-link <?= ($current_page == 'users.php') ? 'active' : '' ?>" href="users.php">
                    <img src="https://cdn-icons-png.flaticon.com/512/912/912318.png" alt="users">
                    <span>Manajemen User</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($current_page == 'pengaturan.php') ? 'active' : '' ?>" href="pengaturan.php">
                    <img src="https://cdn-icons-png.flaticon.com/512/3953/3953226.png" alt="settings">
                    <span>Konfigurasi</span>
                </a>
            </li>
        <?php endif; ?>

        <li class="nav-label">Data Absensi</li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'agenda_piket.php') ? 'active' : '' ?>" href="agenda_piket.php">
                <img src="https://cdn-icons-png.flaticon.com/512/2666/2666505.png" alt="agenda">
                <span>Absensi Guru</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'pelanggaran.php') ? 'active' : '' ?>" href="pelanggaran.php">
                <img src="https://cdn-icons-png.flaticon.com/512/595/595067.png" alt="pelanggaran">
                <span>Pelanggaran Siswa</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'rekap.php') ? 'active' : '' ?>" href="rekap.php">
                <img src="https://cdn-icons-png.flaticon.com/512/1055/1055644.png" alt="rekap">
                <span>Rekap Laporan</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'rekap_gaji.php') ? 'active' : '' ?>" href="rekap_gaji.php">
                <img src="https://cdn-icons-png.flaticon.com/512/2454/2454282.png" alt="gaji">
                <span>Rekap Penggajian</span>
            </a>
        </li>

        <li class="nav-item" style="margin-top: 20px;">
            <a class="nav-link text-danger" href="javascript:void(0)" onclick="logoutPetugas()">
                <img src="https://cdn-icons-png.flaticon.com/512/1828/1828490.png" alt="logout">
                <span>Keluar</span>
            </a>
        </li>
    </ul>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function logoutPetugas() {
        // 1. Konfirmasi Awal
        Swal.fire({
            title: 'Selesai bertugas, Bang?',
            text: "Pastikan semua laporan operasional sudah aman.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EE5D50',
            cancelButtonColor: '#8F9BBA',
            confirmButtonText: 'Ya, Keluar!',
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

                // 2. Animasi Progress Bar
                let timerInterval;
                Swal.fire({
                    title: '',
                    html: `
                        <style>
                            .petugas-icon {
                                margin-top: 10px;
                                font-size: 60px;
                                color: #EE5D50;
                                display: inline-block;
                                animation: pulse-red 1.5s infinite;
                            }
                            @keyframes pulse-red {
                                0% { transform: scale(1); filter: drop-shadow(0 0 0 rgba(238, 93, 80, 0.4)); }
                                70% { transform: scale(1.05); filter: drop-shadow(0 0 15px rgba(238, 93, 80, 0)); }
                                100% { transform: scale(1); filter: drop-shadow(0 0 0 rgba(238, 93, 80, 0)); }
                            }
                            .percent-petugas {
                                font-weight: 800;
                                font-size: 38px;
                                background: linear-gradient(135deg, #EE5D50, #FF3131);
                                -webkit-background-clip: text;
                                -webkit-text-fill-color: transparent;
                                margin-top: 10px;
                            }
                            .bar-petugas-bg {
                                width: 100%;
                                background: #FFF5F5;
                                height: 14px;
                                border-radius: 50px;
                                border: 1px solid #FFE3E3;
                                overflow: hidden;
                                margin-top: 20px;
                            }
                            .bar-petugas-fill {
                                height: 100%;
                                width: 0%;
                                background: linear-gradient(90deg, #EE5D50, #FF8080, #EE5D50);
                                background-size: 200% 100%;
                                animation: move-bg 2s linear infinite;
                            }
                            @keyframes move-bg {
                                0% { background-position: 200% 0; }
                                100% { background-position: -200% 0; }
                            }
                        </style>
                        <div style="padding: 10px;">
                            <div class="petugas-icon"><i class="mdi mdi-key-chain"></i></div>
                            <div class="percent-petugas"><span id="out-val">0</span>%</div>
                            <div class="bar-petugas-bg"><div id="out-bar" class="bar-petugas-fill"></div></div>
                            <div style="font-size: 13px; color: #8F9BBA; font-weight: 600; margin-top: 15px;">
                                Mengunci akses dan menyerahkan tugas...
                            </div>
                        </div>
                    `,
                    timer: 2000,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    borderRadius: '30px',
                    didOpen: () => {
                        const bar = Swal.getHtmlContainer().querySelector('#out-bar');
                        const val = Swal.getHtmlContainer().querySelector('#out-val');
                        let progress = 0;
                        timerInterval = setInterval(() => {
                            progress += 2;
                            if (progress >= 100) {
                                progress = 100;
                                clearInterval(timerInterval);
                            }
                            bar.style.width = progress + '%';
                            val.innerText = Math.floor(progress);
                        }, 30);
                    },
                    willClose: () => {
                        clearInterval(timerInterval);
                    }
                }).then(() => {
                    // PINDAH HALAMAN DI SINI
                    window.location.href = '../logout.php';
                });
            }
        });
    }
</script>