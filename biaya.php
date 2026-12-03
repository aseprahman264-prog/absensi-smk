<?php
// biaya.php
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
    <title>Paket & Biaya - <?php echo htmlspecialchars($nama_sekolah); ?></title>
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

        /* --- HERO BIAYA --- */
        .biaya-hero-section {
            background: linear-gradient(180deg, #E6F4FF 0%, #FFFFFF 100%);
            padding: 60px 8% 40px;
            text-align: center;
        }

        .biaya-hero-section h1 {
            font-size: 36px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .biaya-hero-section p {
            color: var(--text-muted);
            font-size: 15px;
            max-width: 650px;
            margin: 0 auto;
            font-weight: 400;
        }

        /* --- PRICING CARDS SECTION --- */
        .pricing-section {
            padding: 50px 8% 90px;
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1150px;
            margin: 0 auto;
            align-items: center;
        }

        .pricing-card {
            background: var(--white);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 40px 30px;
            position: relative;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        }

        .pricing-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
        }

        /* Highlight Card Popular / Best Value */
        .pricing-card.popular {
            border: 2px solid var(--primary);
            box-shadow: 0 18px 45px rgba(0, 132, 255, 0.15);
            transform: scale(1.03);
        }

        .pricing-card.popular:hover {
            transform: scale(1.05) translateY(-8px);
        }

        .popular-badge {
            position: absolute;
            top: -16px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #FF9900, #FFB703);
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
            padding: 6px 18px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(255, 153, 0, 0.3);
        }

        .pricing-icon-header {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #FFFFFF;
            margin-bottom: 20px;
        }

        .ic-basic {
            background: linear-gradient(135deg, #0084FF, #00C6FF);
            box-shadow: 0 8px 18px rgba(0, 132, 255, 0.25);
        }

        .ic-pro {
            background: linear-gradient(135deg, #7F00FF, #E100FF);
            box-shadow: 0 8px 18px rgba(127, 0, 255, 0.25);
        }

        .ic-ent {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            box-shadow: 0 8px 18px rgba(17, 153, 142, 0.25);
        }

        .pricing-card h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .pricing-card .subtitle {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 24px;
        }

        .price-box {
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .price-box .price {
            font-size: 34px;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1;
        }

        .price-box .period {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 400;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0 0 32px 0;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .feature-list li {
            font-size: 13.5px;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .feature-list li i {
            font-size: 18px;
            flex-shrink: 0;
        }

        .feature-list li i.check {
            color: #00C897;
        }

        .feature-list li i.cross {
            color: #CBD5E0;
        }

        .btn-pricing {
            display: block;
            width: 100%;
            text-align: center;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-pricing-outline {
            border: 1.5px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-pricing-outline:hover {
            background: rgba(0, 132, 255, 0.08);
            transform: translateY(-2px);
        }

        .btn-pricing-solid {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: var(--white);
            box-shadow: 0 6px 18px rgba(0, 132, 255, 0.3);
        }

        .btn-pricing-solid:hover {
            box-shadow: 0 10px 25px rgba(0, 132, 255, 0.4);
            transform: translateY(-2px);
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

            .pricing-card.popular {
                transform: none;
            }

            .pricing-card.popular:hover {
                transform: translateY(-8px);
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
                    <li><a href="layanan-absensi.php"><i class="uil uil-mobile-android" style="color: #0084FF;"></i> Absensi Digital</a></li>
                    <li><a href="layanan-laporan.php"><i class="uil uil-chart-line" style="color: #00C897;"></i> Rekapitulasi Laporan</a></li>
                    <li><a href="layanan-integrasi.php"><i class="uil uil-setting" style="color: #FF8008;"></i> Integrasi Sistem</a></li>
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

    <!-- HERO BIAYA -->
    <section class="biaya-hero-section">
        <h1 data-aos="fade-up">Pilihan Paket Sesuai Kebutuhan Instansi</h1>
        <p data-aos="fade-up" data-aos-delay="100">Pilih paket langganan terbaik untuk kemudahan manajemen presensi digital sekolah Anda tanpa biaya tersembunyi.</p>
    </section>

    <!-- KARTU PAKET HARGA (PRICING CARDS) -->
    <section class="pricing-section">
        <div class="pricing-grid">

            <!-- PAKET STARTER -->
            <div class="pricing-card" data-aos="fade-up" data-aos-delay="100">
                <div class="pricing-icon-header ic-basic">
                    <i class="fi fi-rr-rocket-lunch"></i>
                </div>
                <h3>Starter</h3>
                <div class="subtitle">Cocok untuk sekolah dengan skala kecil atau pemula.</div>
                <div class="price-box">
                    <span class="price">Rp 150rb</span>
                    <span class="period">/ bulan</span>
                </div>
                <ul class="feature-list">
                    <li><i class="uil uil-check-circle check"></i> Kapasitas Hingga 300 Siswa</li>
                    <li><i class="uil uil-check-circle check"></i> Fitur Presensi Masuk & Pulang</li>
                    <li><i class="uil uil-check-circle check"></i> Rekapitulasi Laporan Excel</li>
                    <li><i class="uil uil-check-circle check"></i> Hak Akses Admin & Guru</li>
                    <li><i class="uil uil-times-circle cross"></i> Modul LMS System E-Learning</li>
                    <li><i class="uil uil-times-circle cross"></i> CBT Exam Master & ANBK</li>
                </ul>
                <a href="login.php" class="btn-pricing btn-pricing-outline">Pilih Paket Starter</a>
            </div>

            <!-- PAKET PROFESSIONAL (BEST SELLER) -->
            <div class="pricing-card popular" data-aos="fade-up" data-aos-delay="200">
                <div class="popular-badge">Paling Populer</div>
                <div class="pricing-icon-header ic-pro">
                    <i class="fi fi-rr-star"></i>
                </div>
                <h3>Professional</h3>
                <div class="subtitle">Solusi lengkap untuk sekolah menengah & menengah ke atas.</div>
                <div class="price-box">
                    <span class="price">Rp 350rb</span>
                    <span class="period">/ bulan</span>
                </div>
                <ul class="feature-list">
                    <li><i class="uil uil-check-circle check"></i> Kapasitas Hingga 1.500 Siswa</li>
                    <li><i class="uil uil-check-circle check"></i> Presensi RFID & Geotag GPS</li>
                    <li><i class="uil uil-check-circle check"></i> Rekapitulasi Laporan All-in-One</li>
                    <li><i class="uil uil-check-circle check"></i> Fitur Pesan Chat Interaktif</li>
                    <li><i class="uil uil-check-circle check"></i> Modul LMS System E-Learning</li>
                    <li><i class="uil uil-times-circle cross"></i> Server CBT ANBK Terpisah</li>
                </ul>
                <a href="login.php" class="btn-pricing btn-pricing-solid">Pilih Paket Pro</a>
            </div>

            <!-- PAKET ENTERPRISE -->
            <div class="pricing-card" data-aos="fade-up" data-aos-delay="300">
                <div class="pricing-icon-header ic-ent">
                    <i class="fi fi-rr-crown"></i>
                </div>
                <h3>Enterprise</h3>
                <div class="subtitle">Untuk yayasan besar dengan banyak kampus / cabang.</div>
                <div class="price-box">
                    <span class="price">Rp 750rb</span>
                    <span class="period">/ bulan</span>
                </div>
                <ul class="feature-list">
                    <li><i class="uil uil-check-circle check"></i> Tanpa Batasan Jumlah Siswa</li>
                    <li><i class="uil uil-check-circle check"></i> Fitur Absensi Complete Suite</li>
                    <li><i class="uil uil-check-circle check"></i> Multi Kampus & Multi Cabang</li>
                    <li><i class="uil uil-check-circle check"></i> Full LMS & CBT Master Unlimited</li>
                    <li><i class="uil uil-check-circle check"></i> Integrasi Custom API Sekolah</li>
                    <li><i class="uil uil-check-circle check"></i> Priority Support 24/7</li>
                </ul>
                <a href="login.php" class="btn-pricing btn-pricing-outline">Hubungi Tim Sales</a>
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