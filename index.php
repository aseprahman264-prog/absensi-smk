<?php
// index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Deteksi nama file halaman saat ini untuk menu aktif
$current_page = basename($_SERVER['PHP_SELF']);

// 2. Otomatis alihkan jika user sudah login
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    $role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';
    $allowed_roles = ['admin', 'petugas', 'guru', 'siswa'];

    if (in_array($role, $allowed_roles)) {
        header("Location: " . $role . "/dashboard.php");
        exit;
    }
}

// 3. Ambil data sekolah dari database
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
    <title><?php echo htmlspecialchars($nama_sekolah); ?> - Sistem Absensi & LMS Digital</title>
    <link rel="icon" type="image/png" href="assets/img/<?php echo htmlspecialchars($logo_sekolah); ?>">

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons (Unicons & Material Design Icons) -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">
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
            --lms-color: #FF512F;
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
            padding: 12px 3%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            flex-shrink: 0;
        }

        .brand img {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .brand-text {
            font-size: 14px;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
            max-width: 200px;
            letter-spacing: -0.2px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 14px;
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
            font-size: 12.5px;
            letter-spacing: 0.2px;
            white-space: nowrap;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 0;
        }

        .nav-links a i {
            font-size: 15px;
        }

        .nav-links a:hover {
            color: var(--primary);
        }

        /* Styling Active State Menu */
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

        /* Dropdown Layanan */
        .dropdown-toggle {
            cursor: pointer;
        }

        .dropdown-toggle i.arrow-icon {
            font-size: 15px;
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
            min-width: 220px;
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

        /* Nav Actions (Buttons Desktop) */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .btn-nav-lms {
            text-decoration: none;
            padding: 8px 16px;
            background: linear-gradient(135deg, #FF512F 0%, #DD2476 100%);
            color: var(--white);
            border-radius: 8px;
            font-weight: 600;
            font-size: 12.5px;
            white-space: nowrap;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(255, 81, 47, 0.25);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-nav-lms:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(255, 81, 47, 0.35);
        }

        .btn-nav-primary {
            text-decoration: none;
            padding: 8px 18px;
            background: var(--primary);
            color: var(--white);
            border-radius: 8px;
            font-weight: 600;
            font-size: 12.5px;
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

        /* --- HERO SECTION --- */
        .hero-section {
            background: linear-gradient(180deg, #E6F4FF 0%, #FFFFFF 100%);
            padding: 70px 8% 90px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 50px;
            position: relative;
        }

        .hero-content {
            max-width: 520px;
        }

        .rating-stars {
            color: #FFC107;
            font-size: 14px;
            margin-bottom: 16px;
            display: flex;
            gap: 4px;
            align-items: center;
        }

        .hero-title {
            font-size: 40px;
            font-weight: 700;
            line-height: 1.3;
            color: var(--text-dark);
            margin-bottom: 18px;
            letter-spacing: -0.5px;
        }

        .hero-title span {
            color: var(--primary);
            position: relative;
            display: inline-block;
        }

        .hero-desc {
            color: var(--text-muted);
            font-size: 15px;
            margin-bottom: 32px;
            font-weight: 400;
        }

        .btn-cta-hero {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(90deg, #FF9900 0%, #FFB703 100%);
            color: var(--white);
            padding: 15px 36px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            font-size: 15px;
            box-shadow: 0 8px 25px rgba(255, 153, 0, 0.3);
            transition: all 0.3s ease;
        }

        .btn-cta-hero:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(255, 153, 0, 0.4);
        }

        .hero-mockup {
            flex: 1.2;
            text-align: right;
        }

        .hero-mockup-box {
            display: inline-block;
            position: relative;
            background: transparent;
            padding: 0;
            border: none;
            animation: float 4s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-15px);
            }
        }

        .hero-mockup-img {
            width: 100%;
            max-width: 520px;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0px 20px 35px rgba(0, 132, 255, 0.2));
            transition: transform 0.4s ease;
        }

        .hero-mockup-box:hover .hero-mockup-img {
            transform: scale(1.03);
        }

        /* --- SECTION TITLE --- */
        .section-header {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 50px;
        }

        .section-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-dark);
            letter-spacing: -0.3px;
        }

        .section-header p {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 8px;
            font-weight: 400;
        }

        /* --- GRID FITUR UNTUK INSTANSI --- */
        .features-grid-section {
            padding: 80px 8%;
            background: var(--white);
        }

        .grid-5-col {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 22px;
        }

        .card-mini-feature {
            background: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 28px 20px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .card-mini-feature:hover {
            transform: translateY(-8px);
            background: var(--white);
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.06);
            border-color: transparent;
        }

        .icon-circle {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin: 0 auto 18px;
            transition: all 0.3s ease;
        }

        .ic-1 {
            background: linear-gradient(135deg, #0084FF, #00C6FF);
            color: #fff;
            box-shadow: 0 8px 18px rgba(0, 132, 255, 0.25);
        }

        .ic-2 {
            background: linear-gradient(135deg, #7F00FF, #E100FF);
            color: #fff;
            box-shadow: 0 8px 18px rgba(127, 0, 255, 0.25);
        }

        .ic-3 {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: #fff;
            box-shadow: 0 8px 18px rgba(17, 153, 142, 0.25);
        }

        .ic-4 {
            background: linear-gradient(135deg, #FF8008, #FFC837);
            color: #fff;
            box-shadow: 0 8px 18px rgba(255, 128, 8, 0.25);
        }

        .ic-5 {
            background: linear-gradient(135deg, #FF416C, #FF4B2B);
            color: #fff;
            box-shadow: 0 8px 18px rgba(255, 65, 108, 0.25);
        }

        .card-mini-feature:hover .icon-circle {
            transform: scale(1.1) rotate(5deg);
        }

        .card-mini-feature h4 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .card-mini-feature p {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 400;
        }

        /* --- HIGHLIGHT FITUR --- */
        .feature-side-section {
            padding: 90px 8%;
            background: var(--bg-light);
            display: flex;
            align-items: center;
            gap: 60px;
        }

        .side-image-box {
            flex: 1.3;
            background: transparent;
            text-align: center;
        }

        .side-dashboard-img {
            width: 100%;
            max-width: 550px;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 20px 40px rgba(0, 0, 0, 0.08));
            transition: transform 0.4s ease;
        }

        .side-image-box:hover .side-dashboard-img {
            transform: scale(1.02);
        }

        .side-content {
            flex: 1;
        }

        .side-content h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
            letter-spacing: -0.3px;
        }

        .feature-item-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-top: 25px;
        }

        .feature-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            background: var(--white);
            padding: 16px 20px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .feature-item:hover {
            transform: translateX(6px);
            border-color: var(--primary);
        }

        .feature-item i {
            font-size: 22px;
            padding: 10px;
            border-radius: 12px;
            color: #fff;
            flex-shrink: 0;
        }

        .ic-item-1 {
            background: linear-gradient(135deg, #0084FF, #00C6FF);
            box-shadow: 0 6px 15px rgba(0, 132, 255, 0.2);
        }

        .ic-item-2 {
            background: linear-gradient(135deg, #00B4DB, #0083B0);
            box-shadow: 0 6px 15px rgba(0, 180, 219, 0.2);
        }

        .ic-item-3 {
            background: linear-gradient(135deg, #FF416C, #FF4B2B);
            box-shadow: 0 6px 15px rgba(255, 65, 108, 0.2);
        }

        .ic-item-4 {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            box-shadow: 0 6px 15px rgba(17, 153, 142, 0.2);
        }

        .feature-item h5 {
            font-size: 15px;
            font-weight: 600;
        }

        .feature-item p {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 400;
        }

        /* --- CARDS MENGAPA MEMILIH --- */
        .why-us-section {
            padding: 90px 8%;
        }

        .why-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 28px;
        }

        .why-card {
            background: var(--white);
            border-radius: 20px;
            padding: 35px 28px;
            border: 1px solid var(--border-color);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.03);
            text-align: center;
            transition: all 0.3s ease;
        }

        .why-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 18px 35px rgba(0, 0, 0, 0.07);
        }

        .why-icon {
            width: 62px;
            height: 62px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 20px;
            color: #fff;
            transition: transform 0.3s ease;
        }

        .why-1 {
            background: linear-gradient(135deg, #FF512F, #DD2476);
            box-shadow: 0 8px 20px rgba(255, 81, 47, 0.25);
        }

        .why-2 {
            background: linear-gradient(135deg, #4776E6, #8E54E9);
            box-shadow: 0 8px 20px rgba(71, 118, 230, 0.25);
        }

        .why-3 {
            background: linear-gradient(135deg, #1D976C, #93F9B9);
            box-shadow: 0 8px 20px rgba(29, 151, 108, 0.25);
        }

        .why-card:hover .why-icon {
            transform: scale(1.1) rotate(6deg);
        }

        .why-card h4 {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .why-card p {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 400;
        }

        /* --- TRUSTED --- */
        .trusted-section {
            padding: 65px 8%;
            background: var(--bg-light);
            text-align: center;
        }

        .trusted-logos {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 25px;
            margin-top: 30px;
        }

        .trusted-item {
            font-weight: 600;
            font-size: 15px;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: var(--white);
            border-radius: 50px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .trusted-item i {
            font-size: 22px;
        }

        .trusted-item:hover {
            transform: scale(1.04);
            border-color: var(--primary);
        }

        /* --- BANNER INFORMASI BAWAH --- */
        .bottom-banner-section {
            padding: 90px 8%;
            background: linear-gradient(180deg, #FFFFFF 0%, #E6F4FF 100%);
            display: flex;
            align-items: center;
            gap: 50px;
        }

        .bottom-banner-content {
            flex: 1;
        }

        .bottom-banner-content h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
            letter-spacing: -0.3px;
            color: var(--text-dark);
        }

        .bottom-banner-box {
            flex: 1.2;
            text-align: right;
        }

        .bottom-banner-img {
            width: 100%;
            max-width: 550px;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 20px 40px rgba(0, 132, 255, 0.18));
            transition: transform 0.4s ease;
        }

        .bottom-banner-box:hover .bottom-banner-img {
            transform: scale(1.03);
        }

        /* --- FAQ SECTION --- */
        .faq-section {
            padding: 85px 8%;
            background: var(--white);
        }

        .faq-wrapper {
            max-width: 780px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .faq-item {
            border: 1px solid var(--border-color);
            border-radius: 14px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .faq-question {
            padding: 18px 24px;
            background: var(--bg-light);
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faq-answer {
            padding: 18px 24px;
            background: var(--white);
            font-size: 14px;
            color: var(--text-muted);
            border-top: 1px solid var(--border-color);
            font-weight: 400;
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

        /* --- MEDIA QUERIES --- */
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

            .mobile-lms-btn {
                display: block !important;
                width: 100% !important;
                text-align: center !important;
                background: linear-gradient(135deg, #FF512F 0%, #DD2476 100%) !important;
                color: #FFFFFF !important;
                padding: 12px 20px !important;
                border-radius: 50px !important;
                font-weight: 700 !important;
                font-size: 14px !important;
                margin-top: 6px !important;
                text-decoration: none !important;
            }

            .dropdown-menu {
                position: static;
                transform: none;
                box-shadow: none;
                border: none;
                padding-left: 15px;
                background: var(--bg-light);
                margin-top: 5px;
            }

            .dropdown:hover .dropdown-menu {
                display: block;
            }

            .hero-section {
                flex-direction: column-reverse;
                text-align: center;
                padding: 40px 6% 60px;
            }

            .hero-content {
                max-width: 100%;
            }

            .rating-stars {
                justify-content: center;
            }

            .hero-title {
                font-size: 28px;
            }

            .hero-desc {
                font-size: 14px;
            }

            .hero-mockup {
                text-align: center;
                width: 100%;
            }

            .hero-mockup-img {
                max-width: 100%;
            }

            .feature-side-section {
                flex-direction: column;
                text-align: center;
                padding: 50px 6%;
            }

            .side-dashboard-img {
                max-width: 100%;
            }

            .bottom-banner-section {
                flex-direction: column-reverse;
                text-align: center;
                padding: 50px 6%;
            }

            .bottom-banner-box {
                text-align: center;
                width: 100%;
            }

            .bottom-banner-img {
                max-width: 100%;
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

        <!-- MENU NAVIGASI -->
        <ul class="nav-links" id="navMenu">
            <li>
                <a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                    <i class="uil uil-estate" style="color: #0084FF;"></i> BERANDA
                </a>
            </li>

            <li>
                <a href="lms-info.php" class="<?php echo ($current_page == 'lms-info.php') ? 'active' : ''; ?>">
                    <i class="uil uil-graduation-cap" style="color: #FF512F;"></i> PORTAL LMS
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

            <!-- DROPDOWN LAYANAN -->
            <li class="dropdown">
                <a href="#" class="dropdown-toggle <?php echo (strpos($current_page, 'layanan') !== false) ? 'active' : ''; ?>">
                    <i class="uil uil-apps" style="color: #00B4DB;"></i> LAYANAN <i class="uil uil-angle-down arrow-icon"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="layanan-absensi.php"><i class="uil uil-mobile-android" style="color: #0084FF;"></i> Absensi Digital</a></li>
                    <li><a href="lms-info.php"><i class="uil uil-book-reader" style="color: #FF512F;"></i> Pembelajaran LMS</a></li>
                    <li><a href="layanan-laporan.php"><i class="uil uil-chart-line" style="color: #00C897;"></i> Rekapitulasi Laporan</a></li>
                    <li><a href="layanan-integrasi.php"><i class="uil uil-setting" style="color: #FF8008;"></i> Integrasi Sistem</a></li>
                </ul>
            </li>

            <li>
                <a href="kontak.php" class="<?php echo ($current_page == 'kontak.php') ? 'active' : ''; ?>" style="color: var(--primary); font-weight: 600;">
                    <i class="uil uil-phone-alt" style="color: #0084FF;"></i> HUBUNGI KAMI
                </a>
            </li>

            <!-- TOMBOL MOBILE -->
            <li class="mobile-only" style="width: 100%;">
                <a href="lms/login.php" class="mobile-lms-btn">
                    <i class="uil uil-graduation-cap"></i> MASUK KELAS LMS
                </a>
            </li>
            <li class="mobile-only" style="width: 100%;">
                <a href="login.php" class="mobile-login-btn">
                    <i class="uil uil-sign-in-alt"></i> MASUK PRESENSI
                </a>
            </li>
        </ul>

        <!-- TOMBOL ACTION DESKTOP -->
        <div class="nav-actions">
            <a href="lms/login.php" class="btn-nav-lms">
                <i class="uil uil-graduation-cap"></i> Masuk LMS
            </a>
            <a href="login.php" class="btn-nav-primary"><i class="uil uil-sign-in-alt"></i> Masuk Presensi</a>
        </div>

        <!-- HAMBURGER ICON MOBILE -->
        <div class="mobile-toggle" id="mobileToggle">
            <i class="uil uil-bars"></i>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section class="hero-section" id="beranda">
        <div class="hero-content" data-aos="fade-right" data-aos-duration="1000">
            <div class="rating-stars">
                <i class="mdi mdi-star"></i>
                <i class="mdi mdi-star"></i>
                <i class="mdi mdi-star"></i>
                <i class="mdi mdi-star"></i>
                <i class="mdi mdi-star"></i>
                <span style="color: var(--text-dark); font-weight:500; margin-left:6px;">Sistem Absensi & LMS Digital #1</span>
            </div>
            <h1 class="hero-title">KONTROL ABSENSI & LMS <span>TANPA RIBET</span></h1>
            <p class="hero-desc">Pencatatan kehadiran harian siswa, guru, serta integrasi platform pembelajaran LMS interaktif secara otomatis dalam satu sistem.</p>
            <a href="login.php" class="btn-cta-hero">
                <span>PELAJARI SELENGKAPNYA</span>
                <i class="uil uil-arrow-right"></i>
            </a>
        </div>

        <div class="hero-mockup" data-aos="fade-left" data-aos-duration="1000">
            <div class="hero-mockup-box">
                <img src="assets/img/mockup-app.png" alt="Hero Mockup" class="hero-mockup-img">
            </div>
        </div>
    </section>

    <!-- GRID FITUR UNTUK INSTANSI -->
    <section class="features-grid-section" id="fitur">
        <div class="section-header" data-aos="fade-up">
            <h2>Sesuai untuk Semua Instansi & Sekolah</h2>
            <p>Dirancang fleksibel untuk kebutuhan presensi & pembelajaran digital terpadu</p>
        </div>

        <div class="grid-5-col">
            <div class="card-mini-feature" data-aos="fade-up" data-aos-delay="100">
                <div class="icon-circle ic-1"><i class="uil uil-laptop"></i></div>
                <h4>Pengawasan Real-Time</h4>
                <p>Pantau keterlambatan dan ketidakhadiran secara langsung.</p>
            </div>
            <div class="card-mini-feature" data-aos="fade-up" data-aos-delay="200">
                <div class="icon-circle ic-2"><i class="uil uil-building"></i></div>
                <h4>Multi Peran</h4>
                <p>Hak akses terpisah untuk Admin, Guru, Petugas, dan Siswa.</p>
            </div>
            <div class="card-mini-feature" data-aos="fade-up" data-aos-delay="300">
                <div class="icon-circle ic-3"><i class="uil uil-users-alt"></i></div>
                <h4>Manajemen Kelas</h4>
                <p>Pengelompokan data siswa per kelas secara rapi.</p>
            </div>
            <div class="card-mini-feature" data-aos="fade-up" data-aos-delay="400">
                <div class="icon-circle ic-4"><i class="uil uil-clock"></i></div>
                <h4>Jadwal Presensi</h4>
                <p>Atur jam masuk dan batas toleransi jam terlambat.</p>
            </div>
            <div class="card-mini-feature" data-aos="fade-up" data-aos-delay="500">
                <div class="icon-circle ic-5"><i class="uil uil-file-graph"></i></div>
                <h4>Export Laporan</h4>
                <p>Cetak laporan rekap absensi harian & bulanan.</p>
            </div>
        </div>
    </section>

    <!-- HIGHLIGHT FITUR SIDE BY SIDE -->
    <section class="feature-side-section">
        <div class="side-image-box" data-aos="zoom-in" data-aos-duration="800">
            <img src="assets/img/dashboard-preview.png" alt="Preview Dashboard" class="side-dashboard-img">
        </div>

        <div class="side-content" data-aos="fade-left" data-aos-duration="1000">
            <h2>Kelola Kehadiran & Pembelajaran dengan Fitur Canggih</h2>
            <p style="color: var(--text-muted); font-size: 15px;">Memudahkan proses rekapitulasi tanpa perlu pencatatan manual di kertas.</p>

            <div class="feature-item-list">
                <div class="feature-item">
                    <i class="uil uil-check-circle ic-item-1"></i>
                    <div>
                        <h5>Pencatatan Cepat & Akurat</h5>
                        <p>Mengurangi risiko manipulasi atau kesalahan data kehadiran.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="uil uil-chart-bar ic-item-2"></i>
                    <div>
                        <h5>Rekapitulasi Otomatis</h5>
                        <p>Perhitungan persentase kehadiran disusun langsung oleh sistem.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- MENGAPA MEMILIH -->
    <section class="why-us-section" id="keunggulan">
        <div class="section-header" data-aos="fade-up">
            <h2>Mengapa Memilih Portal Kami?</h2>
        </div>

        <div class="why-grid">
            <div class="why-card" data-aos="fade-up" data-aos-delay="100">
                <div class="why-icon why-1"><i class="uil uil-bolt"></i></div>
                <h4>Praktis</h4>
                <p>Akses cepat dari browser laptop maupun smartphone tanpa proses rumit.</p>
            </div>
            <div class="why-card" data-aos="fade-up" data-aos-delay="200">
                <div class="why-icon why-2"><i class="uil uil-shield-check"></i></div>
                <h4>Aman</h4>
                <p>Data tersimpan dalam basis data terenkripsi dan terproteksi dari akses luar.</p>
            </div>
            <div class="why-card" data-aos="fade-up" data-aos-delay="300">
                <div class="why-icon why-3"><i class="uil uil-smile"></i></div>
                <h4>Mudah Digunakan</h4>
                <p>Antarmuka ramah pengguna yang intuitif untuk semua tingkatan usia.</p>
            </div>
        </div>
    </section>

    <!-- TRUSTED -->
    <section class="trusted-section">
        <h3 style="font-size: 20px; font-weight: 600; color: var(--text-dark);" data-aos="fade-up">Terintegrasi & Dipercaya oleh Berbagai Instansi</h3>
        <div class="trusted-logos">
            <div class="trusted-item" data-aos="zoom-in" data-aos-delay="100"><i class="mdi mdi-school" style="color:#0084FF;"></i> Sekolah Dasar</div>
            <div class="trusted-item" data-aos="zoom-in" data-aos-delay="200"><i class="mdi mdi-school-outline" style="color:#E100FF;"></i> SMP / MTs</div>
            <div class="trusted-item" data-aos="zoom-in" data-aos-delay="300"><i class="mdi mdi-town-hall" style="color:#11998e;"></i> SMA / SMK</div>
            <div class="trusted-item" data-aos="zoom-in" data-aos-delay="400"><i class="mdi mdi-office-building" style="color:#FF8008;"></i> Instansi Pendidikan</div>
        </div>
    </section>

    <!-- BANNER INFORMASI BAWAH -->
    <section class="bottom-banner-section">
        <div class="bottom-banner-content" data-aos="fade-right" data-aos-duration="1000">
            <h2>Akses Kapan Saja & Di Mana Saja</h2>
            <p style="color: var(--text-muted); font-size: 15px; margin-bottom: 20px;">
                Platform kami memberikan fleksibilitas penuh untuk memantau serta mengelola kehadiran harian dari berbagai jenis perangkat secara lancar.
            </p>

            <div class="feature-item-list">
                <div class="feature-item">
                    <i class="uil uil-mobile-android ic-item-3"></i>
                    <div>
                        <h5>Desain Responsif Fleksibel</h5>
                        <p>Tampilan optimal pada perangkat Smartphone, Tablet, hingga Layar Komputer Desktop.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="uil uil-export ic-item-4"></i>
                    <div>
                        <h5>Kemudahan Ekspor Data</h5>
                        <p>Unduh laporan kehadiran secara cepat dalam format dokumen siap cetak kapan pun dibutuhkan.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bottom-banner-box" data-aos="fade-left" data-aos-duration="1000">
            <img src="assets/img/footer-preview.png" alt="Fitur Tambahan" class="bottom-banner-img">
        </div>
    </section>

    <!-- FAQ -->
    <section class="faq-section" id="faq">
        <div class="section-header" data-aos="fade-up">
            <h2>Frequently Asked Questions (FAQ)</h2>
        </div>

        <div class="faq-wrapper">
            <div class="faq-item" data-aos="fade-up" data-aos-delay="100">
                <div class="faq-question">Bagaimana cara login ke dalam sistem? <i class="uil uil-angle-down"></i></div>
                <div class="faq-answer">Klik tombol "Masuk Presensi" untuk absensi atau "Masuk LMS" untuk modul belajar, lalu masukkan ID/Username beserta password Anda.</div>
            </div>
            <div class="faq-item" data-aos="fade-up" data-aos-delay="200">
                <div class="faq-question">Apakah sistem absensi ini dapat diakses lewat HP? <i class="uil uil-angle-down"></i></div>
                <div class="faq-answer">Ya, tampilan sistem ini sepenuhnya responsif dan dapat diakses dengan nyaman dari smartphone, tablet, maupun PC.</div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="footer-grid">
            <div>
                <h4><?php echo htmlspecialchars($nama_sekolah); ?></h4>
                <p>Sistem Informasi Manajemen Presensi & Learning Management System (LMS) Digital.</p>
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
                    <li><a href="lms-info.php"><i class="uil uil-angle-right-b" style="color: #FF512F;"></i> Portal LMS</a></li>
                    <li><a href="fitur.php"><i class="uil uil-angle-right-b" style="color: #E100FF;"></i> Fitur Utama</a></li>
                    <li><a href="login.php"><i class="uil uil-angle-right-b" style="color: #00C897;"></i> Login Presensi</a></li>
                    <li><a href="lms/login.php"><i class="uil uil-angle-right-b" style="color: #FF512F;"></i> Login LMS</a></li>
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