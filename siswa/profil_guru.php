<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$nip = isset($_GET['nip']) ? mysqli_real_escape_string($conn, $_GET['nip']) : '';

// Query data guru
$query = mysqli_query($conn, "SELECT g.*, m.nama_mapel, m.kode_mapel 
                              FROM guru g 
                              LEFT JOIN mapel m ON g.id = m.id_guru 
                              WHERE g.nip = '$nip'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "<script>alert('Data guru tidak ditemukan!'); window.location='mapel.php';</script>";
    exit;
}

$foto_db = (isset($data['foto']) && !empty($data['foto'])) ? $data['foto'] : '';
$foto_path = "../assets/img/guru/" . $foto_db;
$foto_src = (!empty($foto_db) && file_exists($foto_path))
    ? $foto_path
    : "https://ui-avatars.com/api/?name=" . urlencode($data['nama']) . "&background=2563EB&color=fff&size=200&bold=true";

include '../includes/sidebar_siswa.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Guru - <?= htmlspecialchars($data['nama']) ?> | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Outfit:wght@800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #3B82F6;
            --bg-body: #F8FAFD;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-body);
            color: #1E293B;
            margin: 0;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        /* 📱 HEADER MOBILE BANNER PPOB */
        .mobile-header-ppob {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 22px;
            padding: 20px 18px;
            color: white;
            margin-bottom: 18px;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.25);
            position: relative;
            overflow: hidden;
        }

        .mobile-header-ppob .wm-bg {
            position: absolute;
            right: -20px;
            bottom: -25px;
            font-size: 130px;
            color: rgba(255, 255, 255, 0.08);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .btn-back-icon-only {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* 📱 CONTAINER CARD PPOB STYLE */
        .ppob-container-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            border: 1px solid #E2E8F0;
            margin-bottom: 25px;
        }

        /* AVATAR STYLING */
        .guru-avatar-wrapper {
            width: 110px;
            height: 110px;
            position: relative;
            margin: 0 auto 15px auto;
        }

        .guru-avatar-wrapper img {
            width: 100%;
            height: 100%;
            border-radius: 24px;
            border: 4px solid white;
            object-fit: cover;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .status-dot-badge {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 20px;
            height: 20px;
            background: #10B981;
            border: 3px solid white;
            border-radius: 50%;
        }

        .stat-card-bento {
            background: #F8FAFC;
            border-radius: 16px;
            padding: 14px;
            text-align: center;
            border: 1px solid #E2E8F0;
        }

        .stat-card-bento h4 {
            font-family: 'Outfit', sans-serif;
            font-weight: 900;
            color: #2563EB;
            margin-bottom: 2px;
            font-size: 20px;
        }

        .stat-card-bento p {
            font-size: 10px;
            color: #64748B;
            font-weight: 700;
            margin-bottom: 0;
            text-transform: uppercase;
        }

        .contact-pill-item {
            display: inline-flex;
            align-items: center;
            background: #F8FAFC;
            padding: 10px 16px;
            border-radius: 14px;
            margin-right: 8px;
            margin-bottom: 8px;
            border: 1px solid #E2E8F0;
            color: #1E293B;
            font-weight: 700;
            font-size: 12px;
        }

        .contact-pill-item i {
            color: #2563EB;
            font-size: 14px;
            margin-right: 8px;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 80px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 14px !important;
            }

            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 65px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 20px 20px 0 0;
                box-shadow: 0 -5px 25px rgba(0, 0, 0, 0.08);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #A3AED0;
                font-size: 10px;
                font-weight: 700;
            }

            .nav-item-mobile i {
                font-size: 19px;
                margin-bottom: 3px;
            }

            .nav-item-mobile[data-nav="home"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #7A52F4;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #FF9100;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #1B2559 !important;
                font-weight: 800;
            }
        }

        @media (min-width: 993px) {

            .mobile-only-header,
            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- 📱 MOBILE BANNER HEADER MEWAH -->
        <div class="mobile-only-header mobile-header-ppob">
            <i class="fa-solid fa-chalkboard-user wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9px; padding: 4px 8px; border-radius: 6px;">
                    <?= (isset($data['kode_mapel']) && !empty($data['kode_mapel'])) ? htmlspecialchars($data['kode_mapel']) : 'PENGAJAR' ?>
                </span>
                <a href="mapel.php" class="btn-back-icon-only">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
            </div>
            <div class="d-flex align-items-center mt-2">
                <img src="<?= $foto_src ?>" class="rounded-circle mr-3" style="width: 48px; height: 48px; object-fit: cover; border: 2px solid white;">
                <div>
                    <h5 class="font-weight-bold mb-0 text-white" style="font-size: 16px; font-family:'Outfit';">
                        <?= htmlspecialchars($data['nama']) ?>
                    </h5>
                    <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                        <i class="fa-solid fa-id-badge mr-1 text-warning"></i> NIP: <?= htmlspecialchars($data['nip']) ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- 💻 DESKTOP HEADER -->
        <div class="d-none d-lg-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center">
                <a href="mapel.php" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:14px; background:white; box-shadow:0 4px 12px rgba(0,0,0,0.03);" title="Kembali">
                    <i class="fa-solid fa-arrow-left text-primary"></i>
                </a>
                <div>
                    <h3 class="font-weight-bold mb-0 text-dark" style="font-family:'Outfit'; font-size:24px;">Profil Guru Pengampu</h3>
                    <p class="text-muted small font-weight-bold mb-0">Informasi profil akademis dan kontak guru pengajar.</p>
                </div>
            </div>

            <a href="chat.php?nip=<?= $data['nip'] ?>" class="btn btn-primary font-weight-bold px-4 py-2" style="border-radius: 14px; font-size: 13px;">
                <i class="fa-solid fa-comments mr-1"></i> Kirim Pesan
            </a>
        </div>

        <!-- 📱 PPOB CONTAINER CARD -->
        <div class="ppob-container-card">
            <div class="row align-items-center">
                <div class="col-lg-3 text-center mb-3 mb-lg-0">
                    <div class="guru-avatar-wrapper">
                        <img src="<?= $foto_src ?>" alt="Guru">
                        <div class="status-dot-badge"></div>
                    </div>
                    <h6 class="font-weight-bold mb-1" style="font-size: 16px; color: #0F172A;"><?= htmlspecialchars($data['nama']) ?></h6>
                    <span class="badge badge-primary px-3 py-1 font-weight-bold" style="border-radius: 50px; font-size: 10px;">
                        <i class="fa-solid fa-book-bookmark mr-1"></i> <?= (isset($data['nama_mapel']) && !empty($data['nama_mapel'])) ? htmlspecialchars($data['nama_mapel']) : 'Pengampu Akademik' ?>
                    </span>
                </div>

                <div class="col-lg-9">
                    <div class="row">
                        <div class="col-4 mb-3">
                            <div class="stat-card-bento">
                                <h4>12+</h4>
                                <p>Pengalaman</p>
                            </div>
                        </div>
                        <div class="col-4 mb-3">
                            <div class="stat-card-bento">
                                <h4>A+</h4>
                                <p>Rating Siswa</p>
                            </div>
                        </div>
                        <div class="col-4 mb-3">
                            <div class="stat-card-bento">
                                <h4>1</h4>
                                <p>Mapel Aktif</p>
                            </div>
                        </div>
                    </div>

                    <h6 class="font-weight-bold mb-2 mt-2" style="font-size: 12px; letter-spacing: 0.5px; text-transform: uppercase; color: #0F172A;">
                        <i class="fa-solid fa-circle-info text-primary mr-1"></i> Tentang Pengampu
                    </h6>
                    <p class="text-muted small mb-3" style="line-height: 1.6; font-size: 12px;">
                        Halo! Saya <b><?= htmlspecialchars($data['nama']) ?></b>, pengampu mata pelajaran <b><?= (isset($data['nama_mapel']) && !empty($data['nama_mapel'])) ? htmlspecialchars($data['nama_mapel']) : 'Umum' ?></b>.
                        Saya berdedikasi untuk menciptakan suasana belajar yang interaktif dan menyenangkan bagi seluruh siswa.
                    </p>

                    <div class="d-flex flex-wrap align-items-center">
                        <div class="contact-pill-item">
                            <i class="fa-regular fa-envelope"></i> <?= (isset($data['email']) && !empty($data['email'])) ? htmlspecialchars($data['email']) : 'guru@smk.sch.id' ?>
                        </div>
                        <div class="contact-pill-item">
                            <i class="fa-solid fa-location-dot"></i> Ruang Guru Utama
                        </div>
                    </div>

                    <div class="mt-3 d-lg-none">
                        <a href="chat.php?nip=<?= $data['nip'] ?>" class="btn btn-primary btn-block font-weight-bold py-2.5" style="border-radius: 14px; font-size: 13px;">
                            <i class="fa-solid fa-comments mr-1"></i> Kirim Pesan
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- KEALIAN & SERTIFIKASI -->
        <div class="ppob-container-card">
            <h6 class="font-weight-bold mb-3" style="font-size: 12px; letter-spacing: 0.5px; text-transform: uppercase; color: #0F172A;">
                <i class="fa-solid fa-certificate text-warning mr-1"></i> Keahlian & Sertifikasi
            </h6>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge badge-light px-3 py-2 font-weight-bold" style="border-radius: 10px; font-size: 11px; background: #F1F5F9; color: #334155;">Pedagogik Modern</span>
                <span class="badge badge-light px-3 py-2 font-weight-bold" style="border-radius: 10px; font-size: 11px; background: #F1F5F9; color: #334155;">Manajemen Kelas</span>
                <span class="badge badge-light px-3 py-2 font-weight-bold" style="border-radius: 10px; font-size: 11px; background: #F1F5F9; color: #334155;">Kurikulum Merdeka</span>
                <span class="badge badge-light px-3 py-2 font-weight-bold" style="border-radius: 10px; font-size: 11px; background: #EFF6FF; color: #2563EB;"><?= (isset($data['nama_mapel']) && !empty($data['nama_mapel'])) ? htmlspecialchars($data['nama_mapel']) : 'Umum' ?> Specialist</span>
            </div>
        </div>

    </div>

    <!-- 📱 BOTTOM NAVIGATION BAR MOBILE SISWA -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="home">
            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Jadwal</span>
        </a>
        <a href="kehadiran.php" class="nav-item-mobile <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fa-solid fa-qrcode" style="font-size: 22px;"></i>
            <span>Presensi</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <i class="fa-solid fa-comments"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fa-solid fa-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>