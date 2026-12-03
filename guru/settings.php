<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$query_guru = mysqli_query($conn, "SELECT * FROM guru WHERE id = '$id_user'");
$g = mysqli_fetch_assoc($query_guru);

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Account Settings | CORONA SMK</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #4318FF;
            --navy: #1B2559;
            --gray: #A3AED0;
            --accent-purple: #B45BFF;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F4F7FE;
            background-image: radial-gradient(at 100% 100%, rgba(180, 91, 255, 0.05) 0, transparent 40%);
        }

        .main-content {
            margin-left: 280px;
            padding: 40px;
        }

        .settings-header {
            margin-bottom: 30px;
        }

        .settings-header h2 {
            font-weight: 800;
            color: var(--navy);
            letter-spacing: -1px;
        }

        .settings-header p {
            color: var(--gray);
            font-weight: 600;
        }

        .settings-card {
            background: white;
            border-radius: 30px;
            border: none;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(112, 144, 176, 0.1);
            height: 100%;
            transition: 0.3s;
        }

        .settings-card:hover {
            transform: translateY(-5px);
        }

        .icon-circle {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 26px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #E9EDF7;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: var(--primary);
        }

        input:checked+.slider:before {
            transform: translateX(24px);
        }

        .setting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #F4F7FE;
        }

        .setting-row:last-child {
            border-bottom: none;
        }

        .vivid-footer {
            text-align: center;
            margin-top: 50px;
            color: var(--gray);
            font-weight: 700;
            font-size: 13px;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="settings-header">
            <h2>Pengaturan Akun</h2>
            <p>Kelola preferensi sistem dan notifikasi Anda.</p>
        </div>

        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="settings-card">
                    <div class="icon-circle" style="background: rgba(67, 24, 255, 0.1); color: var(--primary);">
                        <i class="mdi mdi-bell-outline"></i>
                    </div>
                    <h5 class="font-weight-bold color-navy">Pusat Notifikasi</h5>
                    <p class="small text-muted mb-4">Atur bagaimana sistem memberi tahu Anda tentang aktivitas presensi.</p>

                    <div class="setting-row">
                        <div>
                            <div class="font-weight-bold small">Email Presensi</div>
                            <div class="text-muted" style="font-size: 11px;">Kirim rekap harian ke email Anda</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="setting-row">
                        <div>
                            <div class="font-weight-bold small">Alert Sistem</div>
                            <div class="text-muted" style="font-size: 11px;">Pemberitahuan jika ada error mesin RFID</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="settings-card">
                    <div class="icon-circle" style="background: rgba(180, 91, 255, 0.1); color: var(--accent-purple);">
                        <i class="mdi mdi-palette-outline"></i>
                    </div>
                    <h5 class="font-weight-bold color-navy">Tampilan & Mode</h5>
                    <p class="small text-muted mb-4">Personalisasi pengalaman visual dashboard Anda.</p>

                    <div class="setting-row">
                        <div>
                            <div class="font-weight-bold small">Dark Mode</div>
                            <div class="text-muted" style="font-size: 11px;">Gunakan tema gelap (segera hadir)</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" disabled>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="setting-row">
                        <div>
                            <div class="font-weight-bold small">Animasi Dashboard</div>
                            <div class="text-muted" style="font-size: 11px;">Aktifkan efek transisi halaman</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="col-lg-12">
                <div class="settings-card">
                    <div class="row align-items-center">
                        <div class="col-md-1 text-center">
                            <i class="mdi mdi-database-eye-outline" style="font-size: 40px; color: #05CD99;"></i>
                        </div>
                        <div class="col-md-8">
                            <h5 class="font-weight-bold mb-1">Privasi Profil Digital</h5>
                            <p class="small text-muted mb-0">Tentukan siapa yang dapat melihat status kehadiran dan profil publik Anda di lingkungan sekolah.</p>
                        </div>
                        <div class="col-md-3 text-right">
                            <button class="btn btn-outline-primary font-weight-bold" style="border-radius: 12px; border-width: 2px;">
                                Kelola Privasi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="vivid-footer">
            <span style="background: linear-gradient(to right, var(--primary), var(--accent-purple)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                CORONA SMK SYSTEM PREFERENCE v2.0
            </span>
        </div>
    </div>
    </div>

</body>

</html>