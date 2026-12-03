<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "includes/config.php";

// Proteksi otomatis: Jika session login aktif, alihkan langsung ke dashboard role masing-masing
if (isset($_SESSION['login']) && $_SESSION['login'] === true && !isset($_GET['status'])) {
    $role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

    $allowed_roles = ['admin', 'petugas', 'guru', 'siswa'];
    if (in_array($role, $allowed_roles)) {
        header("Location: " . $role . "/dashboard.php");
        exit;
    }
}

// Ambil data sekolah dari database
$query = mysqli_query($conn, "SELECT nama_sekolah, logo_sekolah FROM setting_sekolah LIMIT 1");
$data  = $query ? mysqli_fetch_array($query) : null;

$nama_sekolah = !empty($data['nama_sekolah']) ? $data['nama_sekolah'] : "SMKS PUTRA KABANDUNGAN";
$logo_sekolah = !empty($data['logo_sekolah']) ? $data['logo_sekolah'] : "default-logo.png";

// Path logo & banner utama dari direktori lokal
$logo_path   = "assets/img/" . $logo_sekolah;
$banner_path = "assets/img/hero-login.png";

// File gambar logo sponsor lokal
$supp_logo = "assets/img/sponsor.png";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($nama_sekolah); ?></title>
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($logo_path); ?>">

    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#536DFE">

    <!-- Google Fonts: Poppins & Material Design Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">

    <!-- SweetAlert2 & Canvas Confetti Plugin -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <style>
        :root {
            --primary: #536DFE;
            --primary-hover: #3D5AFE;
            --bg-body: #F4F6FC;
            --text-main: #1E293B;
            --text-sub: #64748B;
            --border-color: #E2E8F0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        html,
        body {
            min-height: 100vh;
            width: 100%;
            background-color: var(--bg-body);
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 14px;
        }

        /* Container Card Split-Screen */
        .login-card-container {
            background: #FFFFFF;
            width: 100%;
            max-width: 960px;
            border-radius: 28px;
            display: flex;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            margin: auto;
        }

        /* BANNER SISI KIRI */
        .login-banner {
            flex: 1.1;
            background: linear-gradient(135deg, #536DFE 0%, #3D5AFE 100%);
            padding: 40px 35px;
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            text-align: center;
            position: relative;
            border-radius: 24px;
            margin: 12px;
            overflow: hidden;
        }

        .banner-content {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .banner-content h1 {
            font-size: 25px;
            font-weight: 700;
            line-height: 1.35;
            margin-bottom: 10px;
            text-align: center;
        }

        .banner-content p {
            font-size: 13px;
            opacity: 0.9;
            font-weight: 300;
            line-height: 1.6;
            max-width: 330px;
            margin: 0 auto;
            text-align: center;
        }

        .banner-illustration {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 15px 0;
            flex: 1;
        }

        .banner-illustration img {
            max-width: 350px;
            max-height: 280px;
            width: 100%;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 20px 30px rgba(0, 0, 0, 0.2));
            animation: floatImage 3.5s ease-in-out infinite;
        }

        @keyframes floatImage {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        .banner-footer {
            font-size: 11.5px;
            opacity: 0.8;
            font-weight: 300;
            text-align: center;
        }

        /* FORM SISI KANAN */
        .login-form-side {
            flex: 1;
            padding: 35px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .brand-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 16px;
            text-align: center;
            width: 100%;
        }

        .brand-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }

        .brand-title {
            font-size: 17px;
            font-weight: 800;
            color: var(--text-main);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: center;
        }

        .welcome-text {
            text-align: center;
            width: 100%;
            margin-bottom: 20px;
        }

        .welcome-text h2 {
            font-size: 21px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 4px;
            text-align: center;
        }

        .welcome-text p {
            font-size: 12.5px;
            color: var(--text-sub);
            text-align: center;
        }

        form {
            width: 100%;
        }

        .form-group {
            position: relative;
            margin-bottom: 14px;
            width: 100%;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px 12px 46px;
            background: #F8FAFC;
            border: 1.5px solid var(--border-color);
            border-radius: 14px;
            font-size: 13px;
            color: var(--text-main);
            outline: none;
            transition: all 0.25s ease;
            appearance: none;
        }

        .form-control:focus {
            background: #FFFFFF;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(83, 109, 254, 0.12);
        }

        /* IKON INPUT WARNA-WARNI */
        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            pointer-events: none;
        }

        .icon-role {
            color: #8B5CF6 !important;
        }

        .icon-user {
            color: #06B6D4 !important;
        }

        .icon-pass {
            color: #F59E0B !important;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            color: #EC4899;
            cursor: pointer;
            transition: all 0.2s;
        }

        .toggle-password:hover {
            transform: translateY(-50%) scale(1.15);
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: var(--primary);
            color: #FFFFFF;
            border: none;
            border-radius: 14px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(83, 109, 254, 0.25);
            margin-top: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            outline: none !important;
        }

        .btn-login:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        /* FOOTER & DEVELOPER LINK INSTAGRAM */
        .login-footer-text {
            text-align: center;
            margin-top: 14px;
            font-size: 11px;
            color: var(--text-sub);
            line-height: 1.5;
            width: 100%;
        }

        .developer-link {
            text-decoration: none !important;
            color: var(--primary);
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            margin-top: 4px;
            font-size: 11px;
            transition: opacity 0.2s ease;
        }

        .developer-link:hover {
            opacity: 0.85;
        }

        .icon-instagram-colored {
            background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 15px !important;
        }

        /* SUPPORTED BY SECTION */
        .supported-by-section {
            margin-top: 14px;
            padding-top: 10px;
            border-top: 1px dashed var(--border-color);
            width: 100%;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .supported-title {
            font-size: 10px;
            font-weight: 600;
            color: #94A3B8;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 6px;
            display: block;
        }

        .supported-single-logo {
            max-height: 52px;
            max-width: 170px;
            width: auto;
            height: auto;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .supported-single-logo:hover {
            transform: scale(1.06);
        }

        /* RESPONSIVE UNTUK HP */
        @media (max-width: 850px) {
            body {
                padding: 16px 12px;
                align-items: flex-start;
            }

            .login-banner {
                display: none;
            }

            .login-card-container {
                max-width: 430px;
                width: 100%;
                border-radius: 24px;
                margin: auto;
                box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
            }

            .login-form-side {
                padding: 28px 22px;
            }

            .brand-logo {
                width: 48px;
                height: 48px;
            }

            .brand-title {
                font-size: 15.5px;
            }

            .welcome-text h2 {
                font-size: 20px;
            }

            .welcome-text p {
                font-size: 12.5px;
                margin-bottom: 18px;
            }

            .form-group {
                margin-bottom: 13px;
            }

            .form-control {
                padding: 12px 14px 12px 42px;
                font-size: 13px;
            }

            .btn-login {
                padding: 12.5px;
                font-size: 13.5px;
            }

            .login-footer-text {
                margin-top: 14px;
                font-size: 11px;
            }

            .supported-by-section {
                margin-top: 12px;
                padding-top: 8px;
            }

            .supported-single-logo {
                max-height: 48px;
                max-width: 150px;
            }
        }
    </style>
</head>

<body>

    <div class="login-card-container">
        <!-- BANNER KIRI -->
        <div class="login-banner">
            <div class="banner-content">
                <h1>Presensi Digital Praktis & Terintegrasi</h1>
                <p>Kelola pencatatan presensi harian siswa, guru, dan staf secara efisien, akurat, dan transparan.</p>
            </div>

            <div class="banner-illustration">
                <img src="<?php echo htmlspecialchars($banner_path); ?>" alt="Ilustrasi Presensi">
            </div>

            <div class="banner-footer">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nama_sekolah); ?>
            </div>
        </div>

        <!-- FORM KANAN -->
        <div class="login-form-side">
            <!-- Logo & Nama Sekolah -->
            <div class="brand-header">
                <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="Logo Sekolah" class="brand-logo">
                <span class="brand-title"><?php echo htmlspecialchars($nama_sekolah); ?></span>
            </div>

            <!-- Welcome Text -->
            <div class="welcome-text">
                <h2>Selamat Datang</h2>
                <p>Silakan masuk ke akun Anda untuk melanjutkan</p>
            </div>

            <!-- Form login -->
            <form action="cek_login.php" method="POST">
                <div class="form-group">
                    <select name="role_input" class="form-control" required>
                        <option value="" disabled selected>Pilih Hak Akses</option>
                        <option value="admin">Administrator</option>
                        <option value="petugas">Petugas</option>
                        <option value="guru">Guru</option>
                        <option value="siswa">Siswa</option>
                    </select>
                    <i class="mdi mdi-account-cog input-icon icon-role"></i>
                </div>

                <div class="form-group">
                    <input type="text" name="user_input" class="form-control" placeholder="NISN / Username / Email" required autocomplete="off">
                    <i class="mdi mdi-account input-icon icon-user"></i>
                </div>

                <div class="form-group">
                    <input type="password" name="password" id="password-input" class="form-control" placeholder="Password" style="padding-right: 48px;" required>
                    <i class="mdi mdi-lock input-icon icon-pass"></i>
                    <i class="mdi mdi-eye-outline toggle-password" id="toggle-password"></i>
                </div>

                <button type="submit" name="login" class="btn-login">
                    <span>Masuk Sekarang</span>
                    <i class="mdi mdi-arrow-right"></i>
                </button>
            </form>

            <!-- Footer Text & Link Instagram Developer -->
            <div class="login-footer-text">
                Smart Attendance System &bull; All Rights Reserved
                <br>
                <a href="https://instagram.com/aseprahman" target="_blank" class="developer-link">
                    <i class="mdi mdi-instagram icon-instagram-colored"></i>
                    <span>Developer: Asep Rahman, S.Kom</span>
                </a>
            </div>

            <!-- SUPPORTED BY SECTION -->
            <div class="supported-by-section">
                <span class="supported-title">Supported By</span>
                <img src="<?php echo htmlspecialchars($supp_logo); ?>" alt="Sponsor" class="supported-single-logo">
            </div>

        </div>
    </div>

    <script>
        // Toggle Show / Hide Password
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password-input');
            const togglePassword = document.getElementById('toggle-password');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

                    if (isPassword) {
                        togglePassword.classList.remove('mdi-eye-outline');
                        togglePassword.classList.add('mdi-eye-off-outline');
                    } else {
                        togglePassword.classList.remove('mdi-eye-off-outline');
                        togglePassword.classList.add('mdi-eye-outline');
                    }
                });
            }
        });

        // HILANGKAN OUTLINE / GARIS HITAM PINGGIR PADA SELURUH TOMBOL SWEETALERT2
        const styleNoOutline = document.createElement('style');
        styleNoOutline.innerHTML = `
            .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus {
                outline: none !important;
                box-shadow: none !important;
            }
        `;
        document.head.appendChild(styleNoOutline);

        // FUNGSI UMUM SPINNER VERIFIKASI SEOLAH-OLAH BACA DATABASE
        function showLoadingSpinner(titleText, subText, callback) {
            Swal.fire({
                title: '',
                html: `
                    <style>
                        .swal2-popup { 
                            font-family: 'Poppins', sans-serif !important; 
                            border-radius: 24px !important; 
                            padding: 24px 20px !important; 
                            width: 320px !important; 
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
                            color: #10B981;
                            animation: colorMorph 1.2s infinite alternate;
                        }

                        @keyframes ringRotate {
                            0% { transform: rotate(0deg); }
                            100% { transform: rotate(360deg); }
                        }

                        @keyframes ringRotateReverse {
                            0% { transform: rotate(0deg); }
                            100% { transform: rotate(-360deg); }
                        }

                        @keyframes colorMorph {
                            0% { color: #EF4444; }
                            50% { color: #F59E0B; }
                            100% { color: #10B981; }
                        }

                        .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                        .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                    </style>
                    <div class="dual-ring-wrapper">
                        <div class="ring-outer"></div>
                        <div class="ring-inner"></div>
                        <i class="mdi mdi-key-variant ring-icon"></i>
                    </div>
                    <div class="spin-title">${titleText}</div>
                    <div class="spin-sub">${subText}</div>
                `,
                showConfirmButton: false,
                allowOutsideClick: false,
                timer: 1100
            }).then(() => {
                if (typeof callback === 'function') callback();
            });
        }

        // AMBIL PARAMETER KONDISI URL LOGIKA LOGIN
        const urlParams = new URLSearchParams(window.location.search);
        const status = urlParams.get('status');
        const role = urlParams.get('role');

        // 1. KONDISI 1: SUCCESS LOGIN (SPINNER -> CONFETTI -> ALERT DETAILED)
        if (status === 'success_login') {
            showLoadingSpinner("Otentikasi Kredensial", "Menyiapkan hak akses user...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 80,
                        spread: 70,
                        origin: {
                            y: 0.65
                        },
                        colors: ['#10B981', '#EF4444', '#F59E0B', '#536DFE']
                    });
                }

                const formattedRole = role ? role.toUpperCase() : 'USER';
                const currentTime = new Date().toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit'
                });

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { 
                                font-family: 'Poppins', sans-serif !important; 
                                border-radius: 26px !important; 
                                padding: 24px 22px !important; 
                                width: 350px !important;
                            }
                            
                            .green-check-box {
                                width: 66px;
                                height: 66px;
                                background: #ECFDF5;
                                border: 2.5px solid #10B981;
                                border-radius: 50%;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                margin: 2px auto 12px;
                                animation: popCheck 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                                box-shadow: 0 8px 20px rgba(16, 185, 129, 0.2);
                            }
                            
                            .green-check-box i {
                                font-size: 38px;
                                color: #10B981 !important;
                                filter: drop-shadow(0 2px 4px rgba(16, 185, 129, 0.3));
                            }

                            @keyframes popCheck {
                                0% { transform: scale(0.3); opacity: 0; }
                                100% { transform: scale(1); opacity: 1; }
                            }

                            .alert-green-title {
                                font-size: 18px;
                                font-weight: 700;
                                color: #1E293B;
                                margin-bottom: 2px;
                            }

                            .succ-welcome-text {
                                font-size: 12.5px;
                                color: #64748B;
                                margin-bottom: 14px;
                            }

                            .session-info-card {
                                background: #F8FAFC;
                                border: 1px solid #E2E8F0;
                                border-radius: 16px;
                                padding: 12px 14px;
                                text-align: left;
                                margin-bottom: 16px;
                            }

                            .info-row {
                                display: flex;
                                justify-content: space-between;
                                align-items: center;
                                font-size: 12px;
                                margin-bottom: 6px;
                            }

                            .info-row:last-child { margin-bottom: 0; }

                            .info-label {
                                color: #64748B;
                                font-weight: 400;
                                display: flex;
                                align-items: center;
                                gap: 5px;
                            }

                            .role-badge {
                                background: rgba(16, 185, 129, 0.12);
                                color: #059669;
                                font-weight: 700;
                                padding: 3px 10px;
                                border-radius: 20px;
                                font-size: 11px;
                                border: 1px solid rgba(16, 185, 129, 0.25);
                            }

                            .status-badge {
                                color: #10B981;
                                font-weight: 600;
                                display: flex;
                                align-items: center;
                                gap: 4px;
                            }

                            .btn-confirm-dash {
                                width: 100%;
                                background: linear-gradient(135deg, #10B981, #059669) !important;
                                color: #FFFFFF !important;
                                border-radius: 14px !important;
                                padding: 12px !important;
                                font-weight: 600 !important;
                                font-size: 13.5px !important;
                                border: none !important;
                                box-shadow: 0 8px 20px rgba(16, 185, 129, 0.35) !important;
                                cursor: pointer !important;
                                transition: all 0.25s ease;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                gap: 8px;
                                outline: none !important;
                            }

                            .btn-confirm-dash:hover {
                                transform: translateY(-2px);
                                box-shadow: 0 12px 24px rgba(16, 185, 129, 0.45) !important;
                            }
                        </style>

                        <div class="green-check-box">
                            <i class="mdi mdi-check-circle"></i>
                        </div>
                        <div class="alert-green-title">Autentikasi Berhasil!</div>
                        <div class="succ-welcome-text">Selamat datang kembali di sistem presensi.</div>

                        <div class="session-info-card">
                            <div class="info-row">
                                <span class="info-label"><i class="mdi mdi-shield-account-outline" style="color:#536DFE;"></i> Hak Akses:</span>
                                <span class="role-badge">${formattedRole}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="mdi mdi-clock-outline" style="color:#F59E0B;"></i> Waktu Masuk:</span>
                                <span style="font-weight: 600; color: #334155;">${currentTime} WIB</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="mdi mdi-lock-check-outline" style="color:#10B981;"></i> Status Koneksi:</span>
                                <span class="status-badge"><i class="mdi mdi-shield-check" style="font-size:14px;"></i> Terenkripsi</span>
                            </div>
                        </div>
                    `,
                    confirmButtonText: '<span>Lanjutkan ke Dashboard</span> <i class="mdi mdi-arrow-right"></i>',
                    customClass: {
                        confirmButton: 'btn-confirm-dash'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        if (role === 'petugas') {
                            const uid = urlParams.get('uid') || '';
                            const usr = urlParams.get('usr') || '';
                            const t = urlParams.get('t') || '';
                            const tok = urlParams.get('tok') || '';
                            window.location.href = `petugas/dashboard.php?uid=${uid}&usr=${encodeURIComponent(usr)}&t=${t}&tok=${tok}`;
                        } else if (role) {
                            window.location.href = role + "/dashboard.php";
                        } else {
                            window.location.href = "login.php";
                        }
                    }
                });
            });

            // 2. KONDISI 2: AKUN NON-AKTIF (SPINNER -> ALERT INACTIVE)
        } else if (status === 'inactive') {
            showLoadingSpinner("Memeriksa Status Akun", "Mengakses data aktivasi...", function() {
                const namaUser = urlParams.get('nama') || 'Pengguna';
                const noWAAdmin = '6285881987904'; // Silakan sesuaikan dengan nomor WhatsApp Admin Sekolah
                const pesanWA = encodeURIComponent(`Halo Administrator, akun sistem presensi atas nama *${namaUser}* terdeteksi non-aktif. Mohon bantuannya untuk mengaktifkan kembali akun saya. Terima kasih.`);

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { 
                                font-family: 'Poppins', sans-serif !important; 
                                border-radius: 24px !important; 
                                width: 330px !important; 
                                padding: 22px 18px !important; 
                            }
                            .inactive-icon-box {
                                width: 64px;
                                height: 64px;
                                background: #FFFBEB;
                                border: 2.5px solid #F59E0B;
                                border-radius: 50%;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                margin: 4px auto 14px;
                                box-shadow: 0 8px 20px rgba(245, 158, 11, 0.2);
                            }
                            .inactive-icon-box i {
                                font-size: 36px;
                                color: #D97706 !important;
                            }
                            .inactive-title {
                                font-size: 17px;
                                font-weight: 700;
                                color: #1E293B;
                                margin-bottom: 4px;
                            }
                            .inactive-text {
                                font-size: 12px;
                                color: #64748B;
                                line-height: 1.5;
                                margin-bottom: 14px;
                            }
                            .btn-wa-admin {
                                width: 100%;
                                background: linear-gradient(135deg, #25D366 0%, #128C7E 100%) !important;
                                color: #FFFFFF !important;
                                border-radius: 12px !important;
                                padding: 10.5px 16px !important;
                                font-weight: 600 !important;
                                font-size: 12.5px !important;
                                border: none !important;
                                box-shadow: 0 6px 18px rgba(37, 211, 102, 0.35) !important;
                                cursor: pointer !important;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                gap: 8px;
                                text-decoration: none !important;
                                margin-bottom: 8px;
                                outline: none !important;
                            }
                            .btn-close-inactive {
                                background: #F1F5F9 !important;
                                color: #64748B !important;
                                border-radius: 12px !important;
                                padding: 8px 20px !important;
                                font-weight: 600 !important;
                                font-size: 12px !important;
                                border: none !important;
                                cursor: pointer !important;
                                width: 100%;
                                outline: none !important;
                            }
                        </style>
                        <div class="inactive-icon-box">
                            <i class="mdi mdi-account-lock-outline"></i>
                        </div>
                        <div class="inactive-title">Akun Anda Non-Aktif</div>
                        <p class="inactive-text">
                            Maaf, akun atas nama <b style="color: #1E293B;">${namaUser}</b> saat ini disuspend atau non-aktif.<br>Silakan hubungi Administrator untuk mengaktifkan kembali.
                        </p>
                        <a href="https://wa.me/${noWAAdmin}?text=${pesanWA}" target="_blank" class="btn-wa-admin">
                            <i class="mdi mdi-whatsapp" style="font-size: 18px;"></i>
                            <span>Hubungi Admin via WA</span>
                        </a>
                    `,
                    showConfirmButton: false,
                    showCancelButton: true,
                    cancelButtonText: 'Tutup',
                    customClass: {
                        cancelButton: 'btn-close-inactive'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                }).then(() => {
                    window.history.replaceState({}, document.title, window.location.pathname);
                });
            });

            // 3. KONDISI 3: ERROR / SALAH LOGIN (SPINNER -> ALERT ERROR)
        } else if (status === 'error') {
            showLoadingSpinner("Memvalidasi Kredensial", "Memverifikasi database...", function() {
                Swal.fire({
                    icon: 'error',
                    title: '<span style="color: #EF4444; font-weight:700; font-size:18px;">Akses Ditolak!</span>',
                    html: `
                    <style>
                        .swal2-popup { font-family: 'Poppins', sans-serif !important; border-radius: 22px !important; width: 310px !important; padding: 20px !important; }
                        .error-text { font-size: 12.5px; color: #64748B; margin-top: 6px; }
                        .btn-retry {
                            background: #EF4444 !important; color: #FFFFFF !important;
                            border-radius: 12px !important; padding: 10px 26px !important;
                            font-weight: 600 !important; font-size: 13px !important;
                            box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3) !important;
                            border: none !important; margin-top: 10px; cursor: pointer;
                            outline: none !important;
                        }
                    </style>
                    <p class="error-text">
                        Username / NIS / Password yang Anda masukkan <br>
                        <b style="color: #1E293B;">tidak terdaftar atau salah</b>.
                    </p>
                `,
                    confirmButtonText: 'Coba Lagi',
                    customClass: {
                        confirmButton: 'btn-retry'
                    },
                    buttonsStyling: false,
                }).then(() => {
                    window.history.replaceState({}, document.title, window.location.pathname);
                });
            });
        }
    </script>
</body>

</html>