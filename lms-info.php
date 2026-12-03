<?php
// lms-info.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Deteksi nama file halaman saat ini untuk menu aktif
$current_page = basename($_SERVER['PHP_SELF']);

// 2. Ambil data sekolah dari database
include "includes/config.php";
$query = mysqli_query($conn, "SELECT nama_sekolah, logo_sekolah FROM setting_sekolah LIMIT 1");
$data  = $query ? mysqli_fetch_array($query) : null;

$nama_sekolah = !empty($data['nama_sekolah']) ? $data['nama_sekolah'] : "Smart School";
$logo_sekolah = !empty($data['logo_sekolah']) ? $data['logo_sekolah'] : "default-logo.png";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal LMS Digital - <?php echo htmlspecialchars($nama_sekolah); ?></title>
    <link rel="icon" type="image/png" href="assets/img/<?php echo htmlspecialchars($logo_sekolah); ?>">

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons Unicons -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">

    <!-- AOS (Animate On Scroll) Library -->
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />

    <style>
        :root {
            --green-main: #00B894;
            --green-dark: #009473;
            --green-deep: #053B2E;
            --green-gradient: linear-gradient(135deg, #00B894 0%, #00BEC9 100%);
            --green-bg-hero: linear-gradient(135deg, #054A3B 0%, #00B894 50%, #00C9A7 100%);
            --bg-light: #F4FBF9;
            --text-dark: #2D3436;
            --text-muted: #636E72;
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

        /* Hilangkan underline di semua link & elemen clickable */
        a,
        a:hover,
        a:focus,
        a:visited,
        summary {
            text-decoration: none !important;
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
            padding: 14px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand img {
            height: 40px;
            width: auto;
        }

        .brand-text-group {
            display: flex;
            flex-direction: column;
        }

        .brand-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--green-main);
            line-height: 1.1;
        }

        .brand-subtitle {
            font-size: 11px;
            color: var(--text-muted);
        }

        .nav-center {
            display: flex;
            align-items: center;
            gap: 12px;
            list-style: none;
        }

        .nav-center a {
            color: var(--text-dark);
            font-weight: 500;
            font-size: 13.5px;
            padding: 8px 16px;
            border-radius: 30px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .nav-center a:hover,
        .nav-center a.active {
            background: rgba(0, 184, 148, 0.12);
            color: var(--green-main);
            font-weight: 600;
        }

        /* DROPDOWN LOGIN */
        .dropdown-login-wrapper {
            position: relative;
        }

        .btn-login-dropdown {
            background: var(--green-gradient);
            color: var(--white);
            border: none;
            padding: 10px 22px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
            transition: all 0.3s ease;
        }

        .btn-login-dropdown:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(0, 184, 148, 0.4);
        }

        .dropdown-login-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 280px;
            background: var(--white);
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
            border: 1px solid var(--border-color);
            padding: 10px;
            display: none;
            z-index: 1100;
        }

        .dropdown-login-wrapper:hover .dropdown-login-menu,
        .dropdown-login-menu.show {
            display: block;
        }

        .login-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 12px;
            transition: background 0.2s ease;
        }

        .login-item:hover {
            background: var(--bg-light);
        }

        .login-item-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(0, 184, 148, 0.12);
            color: var(--green-main);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .login-item-text strong {
            display: block;
            font-size: 13.5px;
            color: var(--text-dark);
        }

        .login-item-text span {
            font-size: 11px;
            color: var(--text-muted);
        }

        /* --- 1. HERO SECTION (HIJAU) --- */
        .hero-lms {
            background: var(--green-bg-hero);
            color: var(--white);
            padding: 60px 6% 80px;
        }

        .badge-hero {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 6px 16px;
            border-radius: 30px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 40px;
            align-items: center;
        }

        .hero-left h1 {
            font-size: 38px;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 16px;
        }

        .hero-left p {
            font-size: 14.5px;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 25px;
        }

        .hero-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-chip {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 600;
        }

        .hero-card-right {
            background: var(--white);
            border-radius: 24px;
            padding: 20px;
            color: var(--text-dark);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            text-align: center;
        }

        .hero-card-right img {
            width: 100%;
            border-radius: 16px;
            margin-bottom: 15px;
        }

        /* --- 2. FITUR SECTION --- */
        .section-padding {
            padding: 70px 6%;
        }

        .section-header {
            text-align: center;
            max-width: 600px;
            margin: 0 auto 40px;
        }

        .section-header h2 {
            font-size: 26px;
            font-weight: 700;
        }

        .fitur-grid-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            align-items: center;
        }

        .fitur-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .fitur-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            background: var(--bg-light);
            padding: 16px;
            border-radius: 14px;
            border: 1px solid var(--border-color);
        }

        .fitur-item i {
            font-size: 22px;
            color: var(--green-main);
        }

        /* --- 3. KATEGORI KELAS HORIZONTAL --- */
        .bg-light-sec {
            background: var(--bg-light);
        }

        .grid-jurusan {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 16px;
        }

        .card-jurusan {
            background: var(--white);
            border-radius: 16px;
            padding: 20px 14px;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: transform 0.2s ease;
        }

        .card-jurusan:hover {
            transform: translateY(-4px);
            border-color: var(--green-main);
        }

        .card-jurusan i {
            font-size: 28px;
            color: var(--green-main);
            margin-bottom: 10px;
        }

        /* --- 4. STATISTIK CARDS GRID --- */
        .stat-summary-bar {
            background: var(--green-gradient);
            color: #fff;
            border-radius: 16px;
            padding: 20px;
            display: flex;
            justify-content: space-around;
            text-align: center;
            margin-bottom: 30px;
        }

        .grid-prodi-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .card-prodi-stat {
            background: var(--white);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
        }

        .card-prodi-stat i {
            font-size: 26px;
            color: var(--green-main);
            margin-bottom: 8px;
        }

        /* --- 5. FAQ SECTION --- */
        .faq-grid {
            display: grid;
            grid-template-columns: 1fr 1.3fr;
            gap: 40px;
            align-items: flex-start;
        }

        .faq-accordion {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .faq-card {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 16px 20px;
            background: var(--white);
            cursor: pointer;
        }

        .faq-card summary {
            font-weight: 600;
            font-size: 14.5px;
            outline: none;
            cursor: pointer;
            list-style: none;
            /* Hilangkan panah default jika perlu */
        }

        .faq-card p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 10px;
        }

        /* --- 6. FOOTER --- */
        footer {
            background: var(--green-deep);
            color: var(--white);
            padding: 50px 6% 25px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
        }

        @media (max-width: 992px) {

            .hero-grid,
            .fitur-grid-box,
            .faq-grid {
                grid-template-columns: 1fr;
            }

            .nav-center {
                display: none;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <a href="index.php" class="brand">
            <img src="assets/img/<?php echo htmlspecialchars($logo_sekolah); ?>" alt="Logo" onerror="this.style.display='none'">
            <div class="brand-text-group">
                <span class="brand-title">LMS Portal</span>
                <span class="brand-subtitle"><?php echo htmlspecialchars($nama_sekolah); ?></span>
            </div>
        </a>

        <ul class="nav-center">
            <li><a href="index.php"><i class="uil uil-estate"></i> Utama</a></li>
            <li><a href="lms-info.php" class="active"><i class="uil uil-info-circle"></i> Tentang</a></li>
            <li><a href="panduan.php"><i class="uil uil-book-open"></i> Panduan</a></li>
        </ul>

        <div class="dropdown-login-wrapper">
            <button class="btn-login-dropdown" id="loginBtn">
                <i class="uil uil-sign-in-alt"></i> Login <i class="uil uil-angle-down"></i>
            </button>
            <div class="dropdown-login-menu" id="loginMenu">
                <a href="lms/login.php?role=siswa" class="login-item">
                    <div class="login-item-icon"><i class="uil uil-graduation-cap"></i></div>
                    <div class="login-item-text">
                        <strong>Masuk sebagai Siswa</strong>
                        <span>Akses pembelajaran & tugas</span>
                    </div>
                </a>
                <a href="lms/login.php?role=guru" class="login-item">
                    <div class="login-item-icon" style="background: rgba(255,159,67,0.12); color:#FF9F43;"><i class="uil uil-user-check"></i></div>
                    <div class="login-item-text">
                        <strong>Masuk sebagai Guru</strong>
                        <span>Kelola materi & penilaian</span>
                    </div>
                </a>
            </div>
        </div>
    </nav>

    <!-- 1. HERO SECTION -->
    <section class="hero-lms">
        <div class="hero-grid">
            <div class="hero-left">
                <div class="badge-hero"><i class="uil uil-award"></i> Berintegritas Resilient Unggul</div>
                <h1>LMS Digital <?php echo htmlspecialchars($nama_sekolah); ?></h1>
                <p>Learning Management System terpadu untuk kegiatan belajar mengajar digital secara efektif, fleksibel, dan transparan.</p>

                <div class="hero-stats">
                    <div class="stat-chip"><strong>459+</strong> Modul</div>
                    <div class="stat-chip"><strong>3043+</strong> Siswa</div>
                    <div class="stat-chip"><strong>134+</strong> Guru</div>
                </div>
            </div>

            <div class="hero-card-right">
                <img src="assets/img/mockup-app.png" alt="Preview App" onerror="this.src='https://via.placeholder.com/350x200?text=Portal+LMS'">
                <a href="lms/login.php" class="btn-login-dropdown" style="width: 100%; justify-content: center;">Masuk Ke Ruang Kelas</a>
            </div>
        </div>
    </section>

    <!-- 2. SECTION FITUR -->
    <section class="section-padding">
        <div class="section-header">
            <h2>Fitur Unggulan LMS Portal</h2>
            <p>Mendukung proses pembelajaran digital terstruktur untuk Guru dan Siswa</p>
        </div>

        <div class="fitur-grid-box">
            <div class="fitur-list">
                <div class="fitur-item">
                    <i class="uil uil-presentation-play"></i>
                    <div>
                        <h4>Ruang Kelas Virtual</h4>
                        <p>Akses materi modul dan video pembelajaran interaktif secara teratur.</p>
                    </div>
                </div>
                <div class="fitur-item">
                    <i class="uil uil-file-edit-alt"></i>
                    <div>
                        <h4>Tugas & Penugasan Online</h4>
                        <p>Pengumpulan tugas mudah dengan batas waktu otomatis.</p>
                    </div>
                </div>
                <div class="fitur-item">
                    <i class="uil uil-award"></i>
                    <div>
                        <h4>Ujian & Kuis CBT</h4>
                        <p>Evaluasi belajar online dengan koreksi nilai otomatis dan transparan.</p>
                    </div>
                </div>
            </div>

            <div style="text-align: center;">
                <img src="assets/img/dashboard-preview.png" alt="Fitur LMS" style="max-width: 100%; height: auto;" onerror="this.src='https://via.placeholder.com/400x300?text=Fitur+LMS'">
            </div>
        </div>
    </section>

    <!-- 3. KATEGORI KELAS / JURUSAN -->
    <section class="section-padding bg-light-sec">
        <div class="section-header">
            <h2>Kategori & Tingkat Kelas</h2>
            <p>Pilihan pengelompokan ruang kelas digital yang tersedia</p>
        </div>

        <div class="grid-jurusan">
            <div class="card-jurusan"><i class="uil uil-calculator"></i>
                <h5>Matematika</h5>
            </div>
            <div class="card-jurusan"><i class="uil uil-flask"></i>
                <h5>IPA / Sains</h5>
            </div>
            <div class="card-jurusan"><i class="uil uil-english-to-chinese"></i>
                <h5>B. Inggris</h5>
            </div>
            <div class="card-jurusan"><i class="uil uil-laptop"></i>
                <h5>Informatika</h5>
            </div>
            <div class="card-jurusan"><i class="uil uil-history"></i>
                <h5>Sejarah</h5>
            </div>
        </div>
    </section>

    <!-- 4. STATISTIK PENGGUNA PER KELAS -->
    <section class="section-padding">
        <div class="section-header">
            <h2>Statistik Pengguna LMS</h2>
        </div>

        <div class="stat-summary-bar">
            <div>
                <h3>3040</h3>
                <p>Total Siswa</p>
            </div>
            <div>
                <h3>134</h3>
                <p>Total Guru</p>
            </div>
            <div>
                <h3>5418</h3>
                <p>Total Modul</p>
            </div>
        </div>

        <div class="grid-prodi-stats">
            <div class="card-prodi-stat"><i class="uil uil-user-circle"></i>
                <h4>Kelas X</h4>
                <p>120 Siswa | 24 Modul</p>
            </div>
            <div class="card-prodi-stat"><i class="uil uil-user-circle"></i>
                <h4>Kelas XI</h4>
                <p>115 Siswa | 30 Modul</p>
            </div>
            <div class="card-prodi-stat"><i class="uil uil-user-circle"></i>
                <h4>Kelas XII</h4>
                <p>108 Siswa | 42 Modul</p>
            </div>
        </div>
    </section>

    <!-- 5. FAQ SECTION -->
    <section class="section-padding bg-light-sec">
        <div class="faq-grid">
            <div>
                <h2 style="font-size: 26px; font-weight:700; margin-bottom:12px;">Punya Pertanyaan?<br>Silakan Cek FAQ LMS</h2>
                <p style="color: var(--text-muted); margin-bottom: 20px;">Temukan jawaban dari pertanyaan yang sering ditanyakan mengenai akun dan penggunaan portal LMS.</p>
                <a href="kontak.php" class="btn-login-dropdown">Hubungi Bantuan</a>
            </div>

            <div class="faq-accordion">
                <details class="faq-card" open>
                    <summary>Bagaimana cara login ke LMS?</summary>
                    <p>Klik tombol "Login" pada kanan atas navbar, lalu pilih masuk sebagai Siswa atau Guru menggunakan ID akun Anda.</p>
                </details>
                <details class="faq-card">
                    <summary>Bagaimana jika lupa password akun?</summary>
                    <p>Silakan hubungi Administrator IT sekolah atau wali kelas untuk permohonan reset password akun Anda.</p>
                </details>
                <details class="faq-card">
                    <summary>Apakah LMS bisa diakses dari HP?</summary>
                    <p>Ya, seluruh tampilan portal LMS dirancang responsif dan nyaman diakses dari smartphone, tablet, maupun laptop.</p>
                </details>
            </div>
        </div>
    </section>

    <!-- 6. FOOTER -->
    <footer>
        <div class="footer-grid">
            <div>
                <h3><?php echo htmlspecialchars($nama_sekolah); ?></h3>
                <p style="font-size:13px; opacity:0.8; margin-top:8px;">Portal Sistem Pembelajaran LMS Digital Terpadu.</p>
            </div>
            <div>
                <h4>Navigasi</h4>
                <p style="font-size:13px; margin-top:8px;"><a href="index.php" style="color:#fff;">Portal Absensi Utama</a></p>
            </div>
            <div>
                <h4>Kontak</h4>
                <p style="font-size:13px; opacity:0.8; margin-top:8px;">Email: admin@sekolah.sch.id</p>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nama_sekolah); ?>. All Rights Reserved.
        </div>
    </footer>

    <!-- AOS JS -->
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        AOS.init({
            once: true,
            duration: 800
        });

        const loginBtn = document.getElementById('loginBtn');
        const loginMenu = document.getElementById('loginMenu');
        if (loginBtn && loginMenu) {
            loginBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                loginMenu.classList.toggle('show');
            });
            document.addEventListener('click', () => loginMenu.classList.remove('show'));
        }
    </script>
</body>

</html>