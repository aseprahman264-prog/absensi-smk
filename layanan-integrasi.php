<?php
// layanan-integrasi.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Deteksi nama file untuk active state navbar
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil data sekolah dari database
include "includes/config.php";
$query = mysqli_query($conn, "SELECT nama_sekolah, logo_sekolah FROM setting_sekolah LIMIT 1");
$data  = $query ? mysqli_fetch_array($query) : null;

$nama_sekolah = !empty($data['nama_sekolah']) ? $data['nama_sekolah'] : "Smart Attendance";
$logo_sekolah = !empty($data['logo_sekolah']) ? $data['logo_sekolah'] : "default-logo.png";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan Integrasi Sistem - <?php echo htmlspecialchars($nama_sekolah); ?></title>
    <link rel="icon" type="image/png" href="assets/img/<?php echo htmlspecialchars($logo_sekolah); ?>">

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons (Unicons, Flaticon UIcons & Material Design Icons) -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">

    <!-- AOS (Animate On Scroll) Library -->
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />

    <style>
        :root {
            --primary: #0084FF;
            --primary-dark: #0056B3;
            --secondary: #0D1B2A;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --text-muted: #64748B;
            --white: #FFFFFF;
            --border-color: #E2E8F0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            scroll-behavior: smooth;
        }

        body {
            background-color: var(--white);
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* --- NAVBAR --- */
        .navbar {
            position: sticky;
            top: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(12px);
            z-index: 1000;
            border-bottom: 1px solid var(--border-color);
            padding: 12px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            flex-shrink: 0;
        }

        .brand img {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .brand-text {
            font-size: 15px;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
            max-width: 220px;
            letter-spacing: -0.2px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 22px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-links li {
            position: relative;
            display: flex;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 500;
            font-size: 13px;
            letter-spacing: 0.3px;
            white-space: nowrap;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 0;
        }

        .nav-links a:hover {
            color: var(--primary);
        }

        .nav-links li a.active {
            color: var(--primary) !important;
            font-weight: 700 !important;
            position: relative;
        }

        .nav-links li a.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 2.5px;
            background: var(--primary);
            border-radius: 10px;
        }

        .dropdown-toggle {
            cursor: pointer;
        }

        .dropdown-toggle i.arrow-icon {
            font-size: 16px;
            line-height: 1;
            display: inline-block;
            transition: transform 0.2s ease;
        }

        .dropdown:hover .dropdown-toggle i.arrow-icon {
            transform: rotate(180deg);
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: var(--white);
            min-width: 200px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            list-style: none;
            padding: 8px 0;
            display: none;
            z-index: 1000;
        }

        .dropdown-menu li a {
            padding: 10px 18px;
            width: 100%;
            font-size: 13px;
            color: var(--text-dark);
        }

        .dropdown-menu li a.active::after {
            display: none;
        }

        .dropdown-menu li a:hover {
            background: var(--bg-light);
            color: var(--primary);
        }

        .dropdown:hover .dropdown-menu {
            display: block;
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translate(-50%, 10px);
            }

            to {
                opacity: 1;
                transform: translate(-50%, 0);
            }
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .btn-nav-outline {
            text-decoration: none;
            padding: 8px 18px;
            border: 1.5px solid var(--primary);
            color: var(--primary);
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            white-space: nowrap;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-nav-outline:hover {
            background: rgba(0, 132, 255, 0.08);
        }

        .btn-nav-primary {
            text-decoration: none;
            padding: 8.5px 20px;
            background: var(--primary);
            color: var(--white);
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            white-space: nowrap;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(0, 132, 255, 0.2);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-nav-primary:hover {
            background: var(--primary-dark);
        }

        .mobile-only {
            display: none !important;
        }

        .mobile-toggle {
            display: none;
            font-size: 26px;
            color: var(--text-dark);
            cursor: pointer;
        }

        /* --- HERO LAYANAN INTEGRASI --- */
        .layanan-hero-section {
            background: linear-gradient(180deg, #E6F4FF 0%, #FFFFFF 100%);
            padding: 60px 8% 40px;
            text-align: center;
        }

        .layanan-hero-section h1 {
            font-size: 36px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .layanan-hero-section p {
            color: var(--text-muted);
            font-size: 15px;
            max-width: 650px;
            margin: 0 auto;
            font-weight: 400;
        }

        /* --- INTEGRATION GRID --- */
        .integration-section {
            padding: 50px 8% 80px;
        }

        .integration-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 35px 50px;
            max-width: 1150px;
            margin: 0 auto;
        }

        .integration-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 30px 26px;
            display: flex;
            align-items: flex-start;
            gap: 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.02);
            transition: all 0.3s ease;
        }

        .integration-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.07);
            border-color: rgba(255, 128, 8, 0.4);
        }

        .integration-icon {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #FFFFFF;
            flex-shrink: 0;
            transition: transform 0.3s ease;
        }

        .integration-card:hover .integration-icon {
            transform: scale(1.1) rotate(6deg);
        }

        .bg-hardware {
            background: linear-gradient(135deg, #FF8008, #FFC837);
            box-shadow: 0 8px 18px rgba(255, 128, 8, 0.25);
        }

        .bg-wa {
            background: linear-gradient(135deg, #10B981, #059669);
            box-shadow: 0 8px 18px rgba(16, 185, 129, 0.25);
        }

        .bg-api {
            background: linear-gradient(135deg, #0084FF, #00C6FF);
            box-shadow: 0 8px 18px rgba(0, 132, 255, 0.25);
        }

        .bg-cloud {
            background: linear-gradient(135deg, #8B5CF6, #B094FF);
            box-shadow: 0 8px 18px rgba(139, 92, 246, 0.25);
        }

        .integration-content {
            flex: 1;
        }

        .integration-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 6px;
        }

        .integration-content h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .badge-integration {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .badge-amber {
            background: #FEF3C7;
            color: #D97706;
        }

        .badge-emerald {
            background: #D1FAE5;
            color: #059669;
        }

        .badge-blue {
            background: #E0F2FE;
            color: #0284C7;
        }

        .badge-purple {
            background: #F3E8FF;
            color: #7C3AED;
        }

        .integration-content p {
            font-size: 13.5px;
            color: var(--text-muted);
            line-height: 1.5;
            margin: 0;
        }

        /* --- SYSTEM TECH CARDS --- */
        .tech-section {
            padding: 50px 8% 90px;
            background: var(--bg-light);
        }

        .tech-header {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 40px;
        }

        .tech-header h2 {
            font-size: 26px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .tech-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            max-width: 1100px;
            margin: 0 auto;
        }

        .tech-card {
            background: var(--white);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 28px 24px;
            text-align: center;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.02);
            transition: all 0.3s ease;
        }

        .tech-card:hover {
            transform: translateY(-6px);
            border-color: #FF8008;
        }

        .tech-card i {
            font-size: 36px;
            color: #FF8008;
            margin-bottom: 14px;
            display: inline-block;
        }

        .tech-card h4 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .tech-card p {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0;
        }

        /* --- FOOTER --- */
        footer {
            background: #004B99;
            color: var(--white);
            padding: 65px 8% 25px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1.5fr;
            gap: 40px;
            margin-bottom: 45px;
        }

        .footer-col h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #FFFFFF;
        }

        .footer-col p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 13px;
            margin-bottom: 10px;
            font-weight: 400;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links li a {
            color: #FFFFFF !important;
            font-size: 13px;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 400;
            transition: all 0.3s ease;
            opacity: 0.9;
        }

        .footer-links li a:hover {
            color: #6AD2FF !important;
            opacity: 1;
            transform: translateX(4px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 400;
        }

        /* MEDIA QUERIES RESPONSIVE */
        @media (max-width: 992px) {
            .mobile-toggle {
                display: block;
            }

            .mobile-only {
                display: block !important;
            }

            .nav-links {
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background: var(--white);
                flex-direction: column;
                align-items: flex-start;
                padding: 20px 6%;
                gap: 12px;
                border-bottom: 1px solid var(--border-color);
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.08);
                display: none;
            }

            .nav-links.active {
                display: flex;
            }

            .nav-links li {
                width: 100%;
            }

            .nav-links a {
                width: 100%;
                padding: 10px 0;
                font-size: 14px;
            }

            .mobile-login-btn {
                display: block !important;
                width: 100% !important;
                text-align: center !important;
                background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%) !important;
                color: #FFFFFF !important;
                padding: 12px 20px !important;
                border-radius: 50px !important;
                font-weight: 700 !important;
                font-size: 14px !important;
                margin-top: 10px !important;
                text-decoration: none !important;
            }

            .dropdown-menu {
                position: static;
                transform: none;
                box-shadow: none;
                border: none;
                padding-left: 15px;
                background: var(--bg-light);
            }

            .integration-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .nav-actions {
                display: none;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR RESPONSIVE IKON MEWAH -->
    <nav class="navbar">
        <a href="index.php" class="brand">
            <img src="assets/img/<?php echo htmlspecialchars($logo_sekolah); ?>" alt="Logo" onerror="this.style.display='none'">
            <span class="brand-text"><?php echo htmlspecialchars($nama_sekolah); ?></span>
        </a>

        <ul class="nav-links" id="navMenu">
            <li>
                <a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                    <i class="uil uil-estate" style="color: #0084FF;"></i> BERANDA
                </a>
            </li>
            <li>
                <a href="fitur.php" class="<?php echo ($current_page == 'fitur.php') ? 'active' : ''; ?>">
                    <i class="uil uil-star" style="color: #E100FF;"></i> FITUR
                </a>
            </li>
            <li>
                <a href="biaya.php" class="<?php echo ($current_page == 'biaya.php') ? 'active' : ''; ?>">
                    <i class="uil uil-tag-alt" style="color: #00C897;"></i> BIAYA
                </a>
            </li>
            <li>
                <a href="blog.php" class="<?php echo ($current_page == 'blog.php') ? 'active' : ''; ?>">
                    <i class="uil uil-newspaper" style="color: #FF8008;"></i> BLOG
                </a>
            </li>
            <li>
                <a href="panduan.php" class="<?php echo ($current_page == 'panduan.php') ? 'active' : ''; ?>">
                    <i class="uil uil-book-open" style="color: #FF416C;"></i> PANDUAN
                </a>
            </li>

            <li class="dropdown">
                <a href="#" class="dropdown-toggle <?php echo (strpos($current_page, 'layanan') !== false) ? 'active' : ''; ?>">
                    <i class="uil uil-apps" style="color: #00B4DB;"></i> LAYANAN <i class="uil uil-angle-down arrow-icon"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="layanan-absensi.php" class="<?php echo ($current_page == 'layanan-absensi.php') ? 'active' : ''; ?>"><i class="uil uil-mobile-android" style="color: #0084FF;"></i> Absensi Digital</a></li>
                    <li><a href="layanan-laporan.php" class="<?php echo ($current_page == 'layanan-laporan.php') ? 'active' : ''; ?>"><i class="uil uil-chart-line" style="color: #00C897;"></i> Rekapitulasi Laporan</a></li>
                    <li><a href="layanan-integrasi.php" class="<?php echo ($current_page == 'layanan-integrasi.php') ? 'active' : ''; ?>"><i class="uil uil-setting" style="color: #FF8008;"></i> Integrasi Sistem</a></li>
                </ul>
            </li>

            <li>
                <a href="kontak.php" class="<?php echo ($current_page == 'kontak.php') ? 'active' : ''; ?>" style="color: var(--primary); font-weight: 600;">
                    <i class="uil uil-phone-alt" style="color: #0084FF;"></i> HUBUNGI KAMI
                </a>
            </li>

            <li class="mobile-only" style="width: 100%;">
                <a href="login.php" class="mobile-login-btn">
                    <i class="uil uil-sign-in-alt"></i> MASUK SEKARANG
                </a>
            </li>
        </ul>

        <div class="nav-actions">
            <a href="login.php" class="btn-nav-outline"><i class="uil uil-bolt"></i> Coba Gratis</a>
            <a href="login.php" class="btn-nav-primary"><i class="uil uil-sign-in-alt"></i> Masuk</a>
        </div>

        <div class="mobile-toggle" id="mobileToggle">
            <i class="uil uil-bars"></i>
        </div>
    </nav>

    <!-- HERO SECTION LAYANAN INTEGRASI -->
    <section class="layanan-hero-section">
        <h1 data-aos="fade-up">Layanan Integrasi Perangkat & Sistem</h1>
        <p data-aos="fade-up" data-aos-delay="100">Koneksi tanpa batas antara mesin absensi RFID, WhatsApp Gateway, serta API database eksternal sekolah Anda.</p>
    </section>

    <!-- INTEGRATION MODULES GRID -->
    <section class="integration-section">
        <div class="integration-grid">

            <div class="integration-card" data-aos="fade-up" data-aos-delay="100">
                <div class="integration-icon bg-hardware">
                    <i class="fi fi-rr-settings"></i>
                </div>
                <div class="integration-content">
                    <div class="integration-header">
                        <h3>HARDWARE RFID READER</h3>
                        <span class="badge-integration badge-amber">IoT & Sensor</span>
                    </div>
                    <p>Mendukung berbagai mesin tap RFID/NFC dan pembaca sidik jari yang terhubung langsung ke database cloud server.</p>
                </div>
            </div>

            <div class="integration-card" data-aos="fade-up" data-aos-delay="200">
                <div class="integration-icon bg-wa">
                    <i class="fi fi-rr-comment"></i>
                </div>
                <div class="integration-content">
                    <div class="integration-header">
                        <h3>WHATSAPP GATEWAY</h3>
                        <span class="badge-integration badge-emerald">Notifikasi Otomatis</span>
                    </div>
                    <p>Kirim notifikasi pesan singkat secara otomatis ke nomor WhatsApp Orang Tua saat siswa melakukan tap jam masuk atau pulang.</p>
                </div>
            </div>

            <div class="integration-card" data-aos="fade-up" data-aos-delay="300">
                <div class="integration-icon bg-api">
                    <i class="fi fi-rr-code-compare"></i>
                </div>
                <div class="integration-content">
                    <div class="integration-header">
                        <h3>RESTFUL API ACCESS</h3>
                        <span class="badge-integration badge-blue">Koneksi API</span>
                    </div>
                    <p>Memudahkan pertukaran data siswa, guru, dan jadwal pelajaran dengan aplikasi SIAKAD atau DAPODIK sekolah.</p>
                </div>
            </div>

            <div class="integration-card" data-aos="fade-up" data-aos-delay="400">
                <div class="integration-icon bg-cloud">
                    <i class="fi fi-rr-cloud-upload"></i>
                </div>
                <div class="integration-content">
                    <div class="integration-header">
                        <h3>MULTI-DEVICE SYNC</h3>
                        <span class="badge-integration badge-purple">Sinkronisasi Cloud</span>
                    </div>
                    <p>Pembaruan data instan secara terus-menerus antara monitor Disfo, laptop Admin, dan aplikasi mobile pengguna.</p>
                </div>
            </div>

        </div>
    </section>

    <!-- SYSTEM TECH ARCHITECTURE -->
    <section class="tech-section">
        <div class="tech-header" data-aos="fade-up">
            <h2>Kelebihan Arsitektur Integrasi</h2>
            <p>Didesain ramah integrasi untuk mempercepat transformasi digital instansi.</p>
        </div>

        <div class="tech-grid">

            <div class="tech-card" data-aos="fade-up" data-aos-delay="100">
                <i class="fi fi-rr-bolt"></i>
                <h4>Respon Secepat Kilat</h4>
                <p>Proses pembacaan UID RFID dan sinkronisasi ke server hanya membutuhkan waktu kurang dari 1 detik.</p>
            </div>

            <div class="tech-card" data-aos="fade-up" data-aos-delay="200">
                <i class="fi fi-rr-lock"></i>
                <h4>Keamanan Terenkripsi</h4>
                <p>Transfer data antar mesin dan server dilindungi protokol enkripsi SSL 256-bit standar industri.</p>
            </div>

            <div class="tech-card" data-aos="fade-up" data-aos-delay="300">
                <i class="fi fi-rr-refresh"></i>
                <h4>Skalabilitas Tinggi</h4>
                <p>Dapat dengan mudah menambah lokasi titik gerbang atau jumlah perangkat pemindai tanpa kendala.</p>
            </div>

        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="footer-grid">
            <div>
                <h4><?php echo htmlspecialchars($nama_sekolah); ?></h4>
                <p>Sistem Informasi Manajemen Presensi Digital untuk kenyamanan dan keakuratan data kehadiran.</p>
            </div>
            <div>
                <h4>Dukungan</h4>
                <p><i class="uil uil-envelope" style="color: #6AD2FF;"></i> admin@sekolah.sch.id</p>
                <p><i class="uil uil-phone" style="color: #00C897;"></i> (021) 1234-5678</p>
            </div>
            <div>
                <h4>Navigasi</h4>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="uil uil-angle-right-b" style="color: #0084FF;"></i> Beranda</a></li>
                    <li><a href="fitur.php"><i class="uil uil-angle-right-b" style="color: #E100FF;"></i> Fitur Utama</a></li>
                    <li><a href="login.php"><i class="uil uil-angle-right-b" style="color: #00C897;"></i> Portal Login</a></li>
                </ul>
            </div>
            <div>
                <h4>Hak Akses</h4>
                <p>Portal Login dibuka untuk Administrator, Guru, Petugas, serta Siswa.</p>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nama_sekolah); ?>. All Rights Reserved.
        </div>
    </footer>

    <!-- AOS JS for Scroll Animations -->
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        AOS.init({
            once: true,
            duration: 800,
            offset: 100
        });

        // Toggle Menu Mobile
        const mobileToggle = document.getElementById('mobileToggle');
        const navMenu = document.getElementById('navMenu');

        if (mobileToggle && navMenu) {
            mobileToggle.addEventListener('click', () => {
                navMenu.classList.toggle('active');
            });
        }
    </script>
</body>

</html>