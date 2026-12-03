<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Security Center | CORONA SMK</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #4318FF;
            --navy: #1B2559;
            --danger: #FF5B5B;
            --success: #05CD99;
            --warning: #FF9F43;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F4F7FE;
        }

        .main-content {
            margin-left: 280px;
            padding: 40px;
        }

        .security-card {
            background: white;
            border-radius: 30px;
            border: none;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(112, 144, 176, 0.08);
            margin-bottom: 30px;
        }

        .header-title {
            font-weight: 800;
            color: var(--navy);
            letter-spacing: -1px;
        }

        .input-group-custom {
            margin-bottom: 20px;
        }

        .input-group-custom label {
            font-weight: 700;
            color: var(--navy);
            font-size: 14px;
            margin-bottom: 8px;
            display: block;
        }

        .input-group-custom input {
            border-radius: 15px;
            border: 2px solid #E9EDF7;
            padding: 12px 20px;
            font-weight: 600;
            transition: 0.3s;
            width: 100%;
        }

        .input-group-custom input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 10px 20px rgba(67, 24, 255, 0.05);
        }

        /* Password Strength Meter */
        .strength-meter {
            height: 6px;
            background: #E9EDF7;
            border-radius: 10px;
            margin-top: 10px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 30%;
            background: var(--danger);
            transition: 0.5s;
        }

        .shield-icon {
            width: 80px;
            height: 80px;
            background: rgba(5, 205, 153, 0.1);
            color: var(--success);
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin-bottom: 20px;
        }

        .btn-update-pwd {
            background: var(--navy);
            color: white;
            border: none;
            border-radius: 15px;
            padding: 15px;
            font-weight: 800;
            width: 100%;
            transition: 0.3s;
        }

        .btn-update-pwd:hover {
            background: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 24, 255, 0.2);
        }

        .log-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #F4F7FE;
        }

        .log-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="mb-4">
            <h2 class="header-title">Pusat Keamanan</h2>
            <p class="text-muted font-weight-bold">Lindungi akun dan data profesional Anda.</p>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="security-card">
                    <h5 class="font-weight-extrabold mb-4"><i class="mdi mdi-key-variant mr-2 text-primary"></i> Ganti Password</h5>
                    <form>
                        <div class="input-group-custom">
                            <label>Password Saat Ini</label>
                            <input type="password" placeholder="••••••••">
                        </div>
                        <div class="input-group-custom">
                            <label>Password Baru</label>
                            <input type="password" placeholder="Minimal 8 karakter" oninput="updateMeter(this)">
                            <div class="strength-meter">
                                <div id="meter" class="strength-bar"></div>
                            </div>
                            <small class="text-muted mt-1 d-block font-weight-bold" style="font-size: 10px;">Gunakan kombinasi huruf, angka, dan simbol.</small>
                        </div>
                        <div class="input-group-custom">
                            <label>Konfirmasi Password Baru</label>
                            <input type="password" placeholder="Ulangi password baru">
                        </div>
                        <button type="button" class="btn-update-pwd mt-3">Perbarui Password</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="security-card text-center">
                    <div class="shield-icon mx-auto">
                        <i class="mdi mdi-shield-check"></i>
                    </div>
                    <h5 class="font-weight-extrabold mb-1">Akun Terlindungi</h5>
                    <p class="small text-muted font-weight-bold">Status Keamanan: <span class="text-success">Sangat Baik</span></p>
                    <hr>
                    <div class="text-left mt-4">
                        <h6 class="font-weight-extrabold mb-3" style="font-size: 13px; color: var(--gray);">AKTIVITAS LOGIN TERAKHIR</h6>

                        <div class="log-item">
                            <div class="log-icon bg-light text-primary"><i class="mdi mdi-laptop"></i></div>
                            <div>
                                <div class="small font-weight-bold text-dark">Chrome on Windows</div>
                                <div class="text-muted" style="font-size: 10px;">Sukabumi, Indonesia • Baru saja</div>
                            </div>
                        </div>

                        <div class="log-item">
                            <div class="log-icon bg-light text-warning"><i class="mdi mdi-cellphone"></i></div>
                            <div>
                                <div class="small font-weight-bold text-dark">Mobile App Access</div>
                                <div class="text-muted" style="font-size: 10px;">Sukabumi, Indonesia • 2 jam yang lalu</div>
                            </div>
                        </div>

                        <div class="log-item border-0">
                            <div class="log-icon bg-light text-danger"><i class="mdi mdi-alert-circle-outline"></i></div>
                            <div>
                                <div class="small font-weight-bold text-dark">Gagal Login</div>
                                <div class="text-muted" style="font-size: 10px;">IP 182.1.xxx.xxx • Kemarin</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateMeter(input) {
            const meter = document.getElementById('meter');
            const val = input.value;
            if (val.length === 0) {
                meter.style.width = '0%';
            } else if (val.length < 6) {
                meter.style.width = '30%';
                meter.style.background = '#FF5B5B';
            } else if (val.length < 10) {
                meter.style.width = '60%';
                meter.style.background = '#FF9F43';
            } else {
                meter.style.width = '100%';
                meter.style.background = '#05CD99';
            }
        }
    </script>

</body>

</html>