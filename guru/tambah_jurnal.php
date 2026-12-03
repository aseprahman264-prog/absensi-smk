<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// Proteksi Akses Session Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// Ambil profil guru login
$q_me = mysqli_query($conn, "SELECT id, nip, nama FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$d_me = mysqli_fetch_assoc($q_me);

$nama_saya = $d_me['nama'] ?? 'Guru';
$id_guru   = $d_me['id'] ?? $id_user;

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Jurnal Baru | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
            -webkit-font-smoothing: antialiased;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 28px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* 💻 CARD FORM DESKTOP */
        .card-form-luxury {
            background: white;
            border-radius: 18px;
            border: 1px solid #F1F5F9;
            padding: 24px;
            box-shadow: 0px 4px 18px rgba(0, 0, 0, 0.02);
            max-width: 720px;
        }

        .form-label-custom {
            font-weight: 700;
            font-size: 11.5px;
            color: #0F172A;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-control-custom,
        .form-select-custom {
            border-radius: 10px;
            padding: 10px 14px;
            border: 1px solid #E2E8F0;
            background-color: #F8FAFC;
            font-weight: 600;
            color: #0F172A;
            font-size: 12px;
            width: 100%;
            transition: all 0.2s ease;
        }

        .form-control-custom:focus,
        .form-select-custom:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
            background-color: white;
            outline: none;
        }

        .btn-simpan {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 20px;
            font-weight: 700;
            font-size: 12.5px;
            color: white;
            transition: all 0.2s;
            box-shadow: 0px 4px 12px rgba(37, 99, 235, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
        }

        .btn-simpan:hover {
            transform: translateY(-2px);
            box-shadow: 0px 8px 18px rgba(37, 99, 235, 0.3);
            color: white;
        }

        /* 📱 MOBILE VIEW STYLING */
        .mobile-header-ppob {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 18px;
            padding: 16px 14px;
            color: white;
            margin-bottom: 14px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
            position: relative;
            overflow: hidden;
        }

        .mobile-header-ppob .wm-bg {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 85px;
            opacity: 0.15;
            color: #fff;
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .btn-back-icon-only {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:active {
            transform: scale(0.92);
            background: rgba(255, 255, 255, 0.35);
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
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

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            .card-form-luxury {
                padding: 16px;
                border-radius: 16px;
                box-shadow: 0px 2px 8px rgba(0, 0, 0, 0.02);
            }

            /* BOTTOM NAV MOBILE WARNA WARNI */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 62px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 18px 18px 0 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #94A3B8;
                font-size: 9.5px;
                font-weight: 600;
                text-decoration: none !important;
                transition: all 0.2s ease;
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
                transition: transform 0.2s ease;
            }

            /* WARNA WARNI IKON NAV MOBILE */
            .nav-item-mobile[data-nav="beranda"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #8B5CF6;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #F59E0B;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #0F172A !important;
                font-weight: 700;
            }

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .mobile-only-view {
                display: none !important;
            }

            .desktop-only-view {
                display: block !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="container-fluid p-0">

            <!-- 📱 HEADER BANNER MOBILE -->
            <div class="mobile-only-view mobile-header-ppob">
                <i class="fi fi-rr-edit wm-bg"></i>
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                        <i class="fi fi-rr-document-signed mr-1"></i> FORM KBM
                    </span>
                    <a href="jurnal.php" class="btn-back-icon-only">
                        <i class="fi fi-rr-angle-left"></i>
                    </a>
                </div>
                <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Input Jurnal Baru</h5>
                <p class="mb-0 text-white-50" style="font-size: 10px;">Isi laporan pembelajaran kelas hari ini.</p>
            </div>

            <!-- 💻 HEADER DESKTOP -->
            <div class="desktop-only-view mb-3">
                <div class="d-flex align-items-center">
                    <a href="jurnal.php" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:12px; background:white; box-shadow:0 2px 8px rgba(0,0,0,0.02);" title="Kembali">
                        <i class="fi fi-rr-angle-left text-primary"></i>
                    </a>
                    <div>
                        <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                            Input Jurnal Mengajar
                        </h2>
                        <p class="text-muted font-weight-semibold small mb-0">Lengkapi rincian kegiatan pembelajaran yang berlangsung.</p>
                    </div>
                </div>
            </div>

            <!-- 📝 FORM CARD UTAMA -->
            <div class="card-form-luxury mx-auto">
                <form action="proses_jurnal.php" method="POST">

                    <!-- Pilih Jadwal Kelas & Mapel -->
                    <div class="form-group mb-3">
                        <label class="form-label-custom">
                            <i class="fi fi-rr-calendar-check text-primary"></i> Pilih Jadwal Mengajar
                        </label>
                        <select name="id_jadwal" class="form-select-custom" required>
                            <option value="" disabled selected>-- Pilih Kelas & Mata Pelajaran --</option>
                            <?php
                            // Query mengambil jadwal mengajar guru berdasarkan relasi mapel/jadwal
                            $q_jd = mysqli_query($conn, "
                                SELECT jd.id_jadwal, jd.hari, jd.jam_mulai, k.nama_kelas, m.nama_mapel 
                                FROM jadwal jd 
                                INNER JOIN kelas k ON jd.id_kelas = k.id_kelas 
                                INNER JOIN mapel m ON jd.id_mapel = m.id 
                                WHERE m.id_guru = '$id_guru' OR jd.id_guru = '$id_guru'
                                ORDER BY jd.hari ASC, jd.jam_mulai ASC
                            ");

                            if ($q_jd && mysqli_num_rows($q_jd) > 0) {
                                while ($d = mysqli_fetch_assoc($q_jd)) {
                                    echo "<option value='" . $d['id_jadwal'] . "'>" . $d['hari'] . " - Kelas " . $d['nama_kelas'] . " (" . $d['nama_mapel'] . ")</option>";
                                }
                            } else {
                                echo "<option value='' disabled>Belum ada jadwal mengajar yang terdaftar</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <!-- Materi Pembahasan -->
                    <div class="form-group mb-3">
                        <label class="form-label-custom">
                            <i class="fi fi-rr-book-alt text-primary"></i> Materi Pembahasan
                        </label>
                        <textarea name="materi" class="form-control-custom" rows="4" placeholder="Contoh: Pengenalan struktur HTML5 dan praktik membuat layout sederhana..." required></textarea>
                    </div>

                    <!-- Row 2 Kolom: Metode & Tanggal -->
                    <div class="row mb-3">
                        <div class="col-12 col-md-6 mb-3 mb-md-0">
                            <label class="form-label-custom">
                                <i class="fi fi-rr-presentation text-primary"></i> Metode Pembelajaran
                            </label>
                            <select name="metode" class="form-select-custom">
                                <option value="Ceramah">🗣️ Ceramah / Teori</option>
                                <option value="Diskusi">👥 Diskusi Kelompok</option>
                                <option value="Praktikum" selected>💻 Praktikum Mandiri</option>
                                <option value="Ujian">✍️ Ujian / Kuis</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label-custom">
                                <i class="fi fi-rr-calendar text-primary"></i> Tanggal Pelaksanaan
                            </label>
                            <input type="date" name="tanggal" class="form-control-custom" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <!-- Tombol Submit -->
                    <div class="mt-4">
                        <button type="submit" name="simpan" class="btn-simpan">
                            <i class="fi fi-rr-disk mr-1"></i> Simpan Laporan Jurnal
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>

    <!-- F. BOTTOM NAV MOBILE WARNA WARNI (BERANDA, PRESENSI, JADWAL, PESAN, PROFIL) -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="presensi.php" class="nav-item-mobile <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <i class="fi fi-rr-comment-alt"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>