<?php
// lms/login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "../includes/config.php";

// Proteksi otomatis: Jika session login LMS aktif, alihkan langsung ke dashboard
if (isset($_SESSION['lms_login']) && $_SESSION['lms_login'] === true && !isset($_GET['status'])) {
    $role = isset($_SESSION['lms_role']) ? strtolower(trim($_SESSION['lms_role'])) : '';

    if ($role === 'siswa') {
        header("Location: siswa/dashboard.php");
        exit;
    }
}

// Ambil data sekolah dari database
$query = mysqli_query($conn, "SELECT nama_sekolah, logo_sekolah FROM setting_sekolah LIMIT 1");
$data  = $query ? mysqli_fetch_array($query) : null;

$nama_sekolah = !empty($data['nama_sekolah']) ? $data['nama_sekolah'] : "Smart School";
$logo_sekolah = !empty($data['logo_sekolah']) ? $data['logo_sekolah'] : "default-logo.png";

$logo_path = "../assets/img/" . $logo_sekolah;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login LMS - <?php echo htmlspecialchars($nama_sekolah); ?></title>
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($logo_path); ?>">

    <!-- Google Fonts & Material Design Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">

    <!-- SweetAlert2 & Canvas Confetti Plugin -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <style>
        :root {
            --primary: #00B894;
            --primary-hover: #00BEC9;
            --bg-body: #F4FBF9;
            --text-main: #2D3436;
            --text-sub: #636E72;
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

        .login-card-container {
            background: #FFFFFF;
            width: 100%;
            max-width: 440px;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 184, 148, 0.15);
            border: 1px solid var(--border-color);
            margin: auto;
            position: relative;
        }

        .login-card-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(135deg, #00B894 0%, #00BEC9 100%);
        }

        .login-form-side {
            padding: 40px 35px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .brand-header {
            display: flex;
            flex-direction: column;
            align-items: center;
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
        }

        .welcome-text {
            text-align: center;
            width: 100%;
            margin-bottom: 24px;
        }

        .welcome-text h2 {
            font-size: 21px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 4px;
        }

        .welcome-text p {
            font-size: 12.5px;
            color: var(--text-sub);
        }

        form {
            width: 100%;
        }

        .form-group {
            position: relative;
            margin-bottom: 16px;
            width: 100%;
        }

        .form-control {
            width: 100%;
            padding: 12.5px 16px 12.5px 46px;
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
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.12);
        }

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
            padding: 13.5px;
            background: linear-gradient(135deg, #00B894 0%, #00BEC9 100%);
            color: #FFFFFF;
            border: none;
            border-radius: 14px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0, 184, 148, 0.25);
            margin-top: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            outline: none !important;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(0, 184, 148, 0.35);
        }

        .login-footer-text {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: var(--text-sub);
            width: 100%;
        }

        .login-footer-text a {
            color: var(--primary);
            text-decoration: none !important;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="login-card-container">
        <div class="login-form-side">
            <!-- Logo & Nama Sekolah -->
            <div class="brand-header">
                <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="Logo Sekolah" class="brand-logo" onerror="this.style.display='none'">
                <span class="brand-title"><?php echo htmlspecialchars($nama_sekolah); ?></span>
            </div>

            <div class="welcome-text">
                <h2>Portal LMS Digital</h2>
                <p>Silakan masuk ke kelas digital Anda</p>
            </div>

            <!-- Form login mengarah ke lms_cek_login.php (atau dikelola via PHP lokal) -->
            <form action="lms_cek_login.php" method="POST" id="lmsForm">
                <div class="form-group">
                    <select name="role_input" class="form-control" required>
                        <option value="siswa" <?php echo (isset($_GET['role']) && $_GET['role'] === 'siswa') ? 'selected' : ''; ?>>Siswa / Peserta Didik</option>
                        <option value="guru" <?php echo (isset($_GET['role']) && $_GET['role'] === 'guru') ? 'selected' : ''; ?>>Guru / Pengajar</option>
                    </select>
                    <i class="mdi mdi-account-cog input-icon icon-role"></i>
                </div>

                <div class="form-group">
                    <input type="text" name="user_input" class="form-control" placeholder="NISN / Username / Email" required autocomplete="off">
                    <i class="mdi mdi-account input-icon icon-user"></i>
                </div>

                <div class="form-group">
                    <input type="password" name="password" id="password-input" class="form-control" placeholder="Password LMS" style="padding-right: 48px;" required>
                    <i class="mdi mdi-lock input-icon icon-pass"></i>
                    <i class="mdi mdi-eye-outline toggle-password" id="toggle-password"></i>
                </div>

                <button type="submit" name="login_lms" class="btn-login">
                    <span>Masuk Kelas Online</span>
                    <i class="mdi mdi-arrow-right"></i>
                </button>
            </form>

            <div class="login-footer-text">
                <a href="../lms-info.php"><i class="mdi mdi-arrow-left"></i> Kembali ke Portal Info LMS</a>
            </div>
        </div>
    </div>

    <script>
        // Toggle Password
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password-input');
            const togglePassword = document.getElementById('toggle-password');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    togglePassword.classList.toggle('mdi-eye-outline', !isPassword);
                    togglePassword.classList.toggle('mdi-eye-off-outline', isPassword);
                });
            }
        });

        // FUNGSI SPINNER POPUP DENGAN SWEETALERT2 DUAL RING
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
                            border: 4px solid rgba(0, 184, 148, 0.15);
                            border-top-color: #00B894;
                            border-right-color: #00BEC9;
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
                            border-left-color: #00B894;
                            border-radius: 50%;
                            animation: ringRotateReverse 0.7s linear infinite;
                        }
                        .ring-icon {
                            font-size: 22px;
                            color: #00B894;
                        }
                        @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                        @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                        .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                        .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                    </style>
                    <div class="dual-ring-wrapper">
                        <div class="ring-outer"></div>
                        <div class="ring-inner"></div>
                        <i class="mdi mdi-school ring-icon"></i>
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

        // BACA PARAMETER URL HASIL REDIRECT (status & role)
        const urlParams = new URLSearchParams(window.location.search);
        const status = urlParams.get('status');
        const role = urlParams.get('role');

        // LOGIKA SWEETALERT SUCCESS / ERROR LOGIN
        if (status === 'success_login') {
            showLoadingSpinner("Membuka Ruang Kelas", "Menyiapkan materi & tugas LMS...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 80,
                        spread: 70,
                        origin: {
                            y: 0.65
                        },
                        colors: ['#00B894', '#00BEC9', '#10B981']
                    });
                }

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Poppins', sans-serif !important; border-radius: 26px !important; padding: 24px 22px !important; width: 350px !important; }
                            .green-check-box { width: 66px; height: 66px; background: #ECFDF5; border: 2.5px solid #00B894; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 12px; }
                            .green-check-box i { font-size: 38px; color: #00B894 !important; }
                            .alert-green-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                            .btn-confirm-dash { width: 100%; background: linear-gradient(135deg, #00B894, #00BEC9) !important; color: #FFF !important; border-radius: 14px !important; padding: 12px !important; font-weight: 600 !important; font-size: 13.5px !important; border: none !important; cursor: pointer !important; }
                        </style>
                        <div class="green-check-box"><i class="mdi mdi-check-circle"></i></div>
                        <div class="alert-green-title">Login LMS Berhasil!</div>
                        <p style="font-size:12.5px; color:#64748B; margin-top:4px;">Selamat belajar di portal digital LMS.</p>
                    `,
                    confirmButtonText: 'Lanjutkan ke Dashboard',
                    customClass: {
                        confirmButton: 'btn-confirm-dash'
                    },
                    buttonsStyling: false,
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = (role === 'siswa') ? "siswa/dashboard.php" : "guru/dashboard.php";
                    }
                });
            });
        } else if (status === 'error') {
            showLoadingSpinner("Memverifikasi Akun", "Memeriksa kredensial LMS...", function() {
                Swal.fire({
                    icon: 'error',
                    title: '<span style="color:#EF4444; font-weight:700;">Akses Ditolak!</span>',
                    text: 'Username atau Password LMS yang Anda masukkan salah.',
                    confirmButtonText: 'Coba Lagi'
                }).then(() => {
                    window.history.replaceState({}, document.title, window.location.pathname);
                });
            });
        }
    </script>
</body>

</html>