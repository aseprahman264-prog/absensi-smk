<?php
session_start();
require_once '../includes/config.php';

// 1. Cek Session
if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);

// 2. Ambil ID
$id_user = isset($_SESSION['id']) ? $_SESSION['id'] : (isset($_SESSION['id_user']) ? $_SESSION['id_user'] : '');

// 3. Ambil data siswa
$query_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id = '$id_user'");
$user = mysqli_fetch_assoc($query_siswa);

if (!$user) {
    die("Data siswa dengan ID ($id_user) tidak ditemukan!");
}

// 4. Ambil nama kelas
$id_k = $user['id_kelas'];
$query_k = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_k'");
if (!$query_k) {
    $query_k = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id = '$id_k'");
}
$data_k = mysqli_fetch_assoc($query_k);

// 5. Variabel Tampilan
$nama_siswa = $user['nama'];
$nis        = $user['nis'];
$gender     = ($user['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan';
$kelas_nama = isset($data_k['nama_kelas']) ? $data_k['nama_kelas'] : "Belum Ada Kelas";
$email_user = $user['email'];
$foto_db    = $user['foto'];

$img_path = "../assets/img/siswa/" . $foto_db;
$img_url = (!empty($foto_db) && file_exists($img_path))
    ? $img_path
    : "https://ui-avatars.com/api/?name=" . urlencode($nama_siswa) . "&background=2563EB&color=fff&size=200&bold=true";

include '../includes/sidebar_siswa.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Outfit:wght@800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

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

        /* 📱 CARD CONTAINER PPOB */
        .ppob-container-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            border: 1px solid #E2E8F0;
            margin-bottom: 25px;
        }

        /* AVATAR STYLING */
        .avatar-wrapper {
            width: 120px;
            height: 120px;
            position: relative;
            margin: 0 auto 15px auto;
        }

        .avatar-wrapper img {
            width: 100%;
            height: 100%;
            border-radius: 24px;
            border: 4px solid white;
            object-fit: cover;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .btn-change-photo {
            position: absolute;
            bottom: -4px;
            right: -4px;
            background: #2563EB;
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid white;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        }

        .btn-change-photo:hover {
            transform: scale(1.08);
        }

        /* INPUT STYLING */
        .form-control-lux {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 12px 16px;
            font-weight: 700;
            font-size: 13px;
            color: #0F172A;
            transition: all 0.2s ease;
        }

        .form-control-lux:focus {
            background: white;
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .form-control-lux[readonly] {
            background: #F1F5F9;
            color: #64748B;
            cursor: not-allowed;
        }

        /* DIGITAL ID CARD VISUAL */
        .id-card-modern {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 24px;
            padding: 22px;
            color: white;
            position: relative;
            overflow: hidden;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 12px 30px rgba(37, 99, 235, 0.2);
        }

        .id-card-modern::after {
            content: '';
            position: absolute;
            top: -20%;
            right: -10%;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            pointer-events: none;
        }

        .btn-update {
            background: linear-gradient(135deg, #2563EB, #1D4ED8);
            color: white;
            border-radius: 14px;
            padding: 12px 28px;
            font-weight: 800;
            font-size: 13px;
            border: none;
            transition: all 0.2s ease;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.25);
        }

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(37, 99, 235, 0.35);
            color: white;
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
            <i class="fa-solid fa-id-card wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9px; padding: 4px 8px; border-radius: 6px;">PORTAL SISWA</span>
                <a href="dashboard.php" class="btn-back-icon-only">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
            </div>
            <div class="d-flex align-items-center mt-2">
                <img src="<?= $img_url ?>" class="rounded-circle mr-3" style="width: 48px; height: 48px; object-fit: cover; border: 2px solid white;">
                <div>
                    <h5 class="font-weight-bold mb-0 text-white" style="font-size: 16px; font-family:'Outfit';">
                        <?= htmlspecialchars($nama_siswa) ?>
                    </h5>
                    <small class="text-white-50 font-weight-bold" style="font-size: 10px;">
                        <i class="fa-solid fa-school mr-1 text-warning"></i> <?= $kelas_nama ?> | NIS: <?= $nis ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- 💻 DESKTOP HEADER -->
        <div class="d-none d-lg-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center">
                <a href="dashboard.php" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:14px; background:white; box-shadow:0 4px 12px rgba(0,0,0,0.03);" title="Kembali">
                    <i class="fa-solid fa-arrow-left text-primary"></i>
                </a>
                <div>
                    <h3 class="font-weight-bold mb-0 text-dark" style="font-family:'Outfit'; font-size:24px;">Pengaturan Profil Siswa</h3>
                    <p class="text-muted small font-weight-bold mb-0">Kelola informasi data diri dan pasfoto akun kamu.</p>
                </div>
            </div>
        </div>

        <!-- 📱 PPOB CONTAINER CARD -->
        <div class="ppob-container-card">
            <form action="update_profil.php" method="POST" enctype="multipart/form-data">

                <div class="text-center mb-4">
                    <div class="avatar-wrapper">
                        <img src="<?= $img_url ?>" id="imgPreview" alt="Profil">
                        <label for="fotoInput" class="btn-change-photo" title="Ubah Foto">
                            <i class="fa-solid fa-camera"></i>
                        </label>
                        <input type="file" name="foto" id="fotoInput" hidden accept="image/*" onchange="previewImage(this)">
                    </div>
                    <h6 class="font-weight-bold mb-1" style="font-size: 16px; color: #0F172A;"><?= htmlspecialchars($nama_siswa) ?></h6>
                    <div class="d-flex justify-content-center gap-2">
                        <span class="badge badge-light px-2.5 py-1 font-weight-bold" style="border-radius: 6px; font-size: 10px; color: #2563EB; background: #EFF6FF;">
                            <i class="fa-solid fa-graduation-cap mr-1"></i> <?= $kelas_nama ?>
                        </span>
                        <span class="badge badge-light px-2.5 py-1 font-weight-bold" style="border-radius: 6px; font-size: 10px; color: #64748B; background: #F1F5F9;">
                            <i class="fa-solid fa-venus-mars mr-1"></i> <?= $gender ?>
                        </span>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-7">
                        <h6 class="font-weight-bold mb-3" style="font-size: 13px; letter-spacing: 0.5px; text-transform: uppercase; color: #0F172A;">
                            <i class="fa-solid fa-user-pen text-primary mr-1"></i> Informasi Personal
                        </h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="small font-weight-bold text-muted">NAMA LENGKAP</label>
                                <input type="text" class="form-control form-control-lux" value="<?= htmlspecialchars($nama_siswa) ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small font-weight-bold text-muted">NOMOR INDUK SISWA (NIS)</label>
                                <input type="text" class="form-control form-control-lux" value="<?= htmlspecialchars($nis) ?>" readonly>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="small font-weight-bold text-muted">ALAMAT EMAIL AKTIF</label>
                                <input type="email" name="email" class="form-control form-control-lux" value="<?= htmlspecialchars($email_user) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small font-weight-bold text-muted">RFID TAG ID</label>
                                <input type="text" class="form-control form-control-lux" value="<?= isset($user['uid_rfid']) && !empty($user['uid_rfid']) ? $user['uid_rfid'] : 'Belum Terdaftar'; ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small font-weight-bold text-muted">JENIS KELAMIN</label>
                                <input type="text" class="form-control form-control-lux" value="<?= $gender ?>" readonly>
                            </div>
                        </div>

                        <div class="mt-3 mb-4 mb-lg-0 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-update">
                                <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Perubahan
                            </button>
                            <a href="cetak_kartu.php?id=<?= $id_user; ?>" target="_blank" class="btn btn-outline-primary font-weight-bold px-3 py-2" style="border-radius: 14px; font-size: 13px;">
                                <i class="fa-solid fa-print mr-1"></i> Cetak Kartu Digital
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <h6 class="font-weight-bold mb-3" style="font-size: 13px; letter-spacing: 0.5px; text-transform: uppercase; color: #0F172A;">
                            <i class="fa-solid fa-id-badge text-primary mr-1"></i> Kartu Pelajar Digital
                        </h6>

                        <div class="id-card-modern">
                            <div class="d-flex justify-content-between align-items-center">
                                <div style="font-weight: 900; line-height: 1; font-family:'Outfit'; font-size:16px;">
                                    SMK<br><span style="color:#10B981">SMART</span>
                                </div>
                                <i class="fa-solid fa-microchip text-warning" style="font-size: 26px;"></i>
                            </div>

                            <div class="my-3">
                                <h5 class="font-weight-bold mb-0 text-truncate" style="font-size: 16px; font-family:'Outfit';">
                                    <?= strtoupper(htmlspecialchars($nama_siswa)) ?>
                                </h5>
                                <p class="small text-white-50 mb-0">NIS: <?= htmlspecialchars($nis) ?></p>
                            </div>

                            <div class="d-flex justify-content-between align-items-end">
                                <div>
                                    <p class="small text-white-50 mb-0" style="font-size: 9px;">KELAS AKADEMIK</p>
                                    <p class="font-weight-bold mb-0" style="font-size: 12px;"><?= htmlspecialchars($kelas_nama) ?></p>
                                </div>
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data=<?= urlencode($nis) ?>&color=fff&bgcolor=0F172A" alt="QR" style="border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); width: 48px; height: 48px;">
                            </div>
                        </div>

                        <div class="alert mt-3 mb-0" style="background: #F8FAFC; border-radius: 16px; border: 1px solid #E2E8F0;">
                            <p class="small text-muted mb-0 text-center font-weight-bold" style="font-size: 11px;">
                                <i class="fa-solid fa-circle-info text-primary mr-1"></i> Kartu pelajar ini terintegrasi dengan mesin presensi <b>RFID</b> & <b>QR Code</b>.
                            </p>
                        </div>
                    </div>
                </div>

            </form>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imgPreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Cek parameter status=success di URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('status') === 'success') {
            Swal.fire({
                title: 'Profil Diperbarui! ✨',
                text: 'Data profil dan foto kamu berhasil disimpan.',
                icon: 'success',
                background: '#ffffff',
                confirmButtonColor: '#2563EB',
                borderRadius: '20px'
            });

            window.history.replaceState({}, document.title, "profil.php");
        }
    </script>
</body>

</html>