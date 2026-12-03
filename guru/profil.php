<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// 1. Proteksi Halaman Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// 2. Ambil Data Guru Sesuai Struktur Tabel DB
$query_guru = mysqli_query($conn, "SELECT * FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$g = mysqli_fetch_assoc($query_guru);

// Fallback variabel jika data kosong
$nama_guru_login = $g['nama'] ?? '';
$username_guru   = $g['username'] ?? '-';
$nip_guru        = $g['nip'] ?? '-';
$mapel_guru      = $g['mapel'] ?? 'Umum';
$jabatan_guru    = $g['jabatan'] ?? 'Guru Pengajar';
$email_guru      = $g['email'] ?? '-';
$status_guru     = $g['status'] ?? 'Aktif';
$transport_rate  = (float)($g['transport'] ?? 0);
$tunj_jabatan    = (float)($g['tunjangan_jabatan'] ?? 0);

// 3. Logika Label Wali Kelas
$nama_kelas_label = "Pengajar Utama";
$q_cek_wali = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE (
    TRIM(wali_kelas) = CAST('$id_user' AS CHAR) OR 
    TRIM(wali_kelas) = TRIM('$nama_guru_login')
) LIMIT 1");

if ($q_cek_wali && mysqli_num_rows($q_cek_wali) > 0) {
    $dk = mysqli_fetch_assoc($q_cek_wali);
    $nama_kelas_label = "Wali Kelas " . $dk['nama_kelas'];
}

// 4. HITUNG LOGIKA GAJI REAL BERDASARKAN KEHADIRAN & JADWAL BULAN INI
$tarif_per_jp = 9000; // Nominal 1 JP = Rp 9.000
$bulan_ini    = date('m');
$tahun_ini    = date('Y');

// Ambil Seluruh Record Jurnal / Presensi Guru di Bulan Ini
$sql_jurnal = "
    SELECT 
        tanggal, 
        status, 
        IFNULL(jam_ke, 0) as jp_mengajar 
    FROM jurnal_guru 
    WHERE (id_guru = '$id_user' OR nama_guru = '$nama_guru_login') 
      AND MONTH(tanggal) = '$bulan_ini' 
      AND YEAR(tanggal) = '$tahun_ini'
";

$q_jurnal = mysqli_query($conn, $sql_jurnal);

$total_jp_real           = 0;
$total_transport_real    = 0;
$total_hadir_mengajar    = 0;
$total_hadir_tanpa_jam   = 0;

if ($q_jurnal && mysqli_num_rows($q_jurnal) > 0) {
    while ($row = mysqli_fetch_assoc($q_jurnal)) {
        $status_absen = strtolower($row['status']);
        $jp           = (int)$row['jp_mengajar'];

        // Cek Kehadiran (Hadir / Masuk)
        $is_hadir = in_array($status_absen, ['h', 'hadir', 'masuk tepat waktu', 'masuk terlambat']);

        if ($is_hadir) {
            if ($jp > 0) {
                // HADIR & ADA JADWAL JAM: Transport + (JP * 9000)
                $total_jp_real += $jp;
                $total_transport_real += $transport_rate;
                $total_hadir_mengajar++;
            } else {
                // HADIR & TIDAK ADA JADWAL JAM: Hanya Transport
                $total_transport_real += $transport_rate;
                $total_hadir_tanpa_jam++;
            }
        }
    }
}

// Kalkulasi Total Nominal
$total_gaji_jp_real  = $total_jp_real * $tarif_per_jp;
$estimasi_gaji_total = $total_gaji_jp_real + $total_transport_real + $tunj_jabatan;

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil & Payroll Guru | SMART SCHOOL</title>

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

        /* 💎 KARTU MEWAH WATERMARK & GRADASI */
        .card-luxury {
            border: none;
            border-radius: 16px;
            padding: 16px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .card-luxury:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .card-luxury .wm-icon {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 75px;
            opacity: 0.15;
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .card-luxury .icon-circle-box {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
        }

        .bg-grad-gaji {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .bg-grad-jp {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .bg-grad-transport {
            background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        }

        .bg-grad-kehadiran {
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        /* 💻 GLASS CARD CONTAINER */
        .glass-card {
            background: white;
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
            position: relative;
        }

        .avatar-guru-lg {
            width: 85px;
            height: 85px;
            border-radius: 20px;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
            flex-shrink: 0;
            background-color: #F1F5F9;
        }

        .status-pill {
            background: #F8FAFC;
            padding: 8px 12px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 8px;
            border: 1px solid #E2E8F0;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10B981;
            display: inline-block;
            margin-right: 5px;
            animation: pulse-green 2s infinite;
        }

        @keyframes pulse-green {
            0% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }

            70% {
                box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        .badge-role-container {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
            margin-bottom: 12px;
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

        <!-- 📱 HEADER BANNER MOBILE -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-user-gear wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-id-badge mr-1"></i> TEACHER PROFILE
                </span>
                <small style="font-size: 9.5px; opacity: 0.85;"><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Profil & Payroll Guru</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Rincian pendapatan & token biometrik.</p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                        <i class="fi fi-rr-user-gear text-primary mr-2"></i>Profil & Gaji Real Biometrik
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0">Rincian pendapatan berdasarkan kalkulasi absensi riil bulan <?= date('F Y') ?>.</p>
                </div>
                <a href="edit_profil.php" class="btn btn-primary font-weight-bold px-3 py-2" style="border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border:none; box-shadow: 0 4px 12px rgba(37,99,235,0.2); font-size: 11.5px;">
                    <i class="fi fi-rr-edit mr-1"></i> Edit Profil
                </a>
            </div>
        </div>

        <!-- 1️⃣ CARD URUTAN PERTAMA: INFORMASI PROFIL GURU -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="glass-card position-relative overflow-hidden text-center">
                    <i class="fi fi-rr-id-badge position-absolute" style="right: -15px; bottom: -20px; font-size: 120px; color: rgba(37, 99, 235, 0.03); pointer-events: none;"></i>

                    <?php
                    $foto_path = '../assets/img/guru/' . ($g['foto'] ?? '');
                    $avatar = (!empty($g['foto']) && file_exists($foto_path)) ? $foto_path : 'https://api.dicebear.com/7.x/micah/svg?seed=' . ($g['username'] ?? 'guru');
                    ?>
                    <img src="<?= $avatar ?>" class="avatar-guru-lg mx-auto mb-2" alt="Foto Profil Guru">

                    <h5 class="font-weight-bold text-dark mb-1" style="font-size: 15px;"><?= htmlspecialchars($nama_guru_login) ?></h5>
                    <p class="text-muted small font-weight-bold mb-2" style="font-size: 11px;">
                        <i class="fi fi-rr-id-badge text-primary mr-1"></i> NIP: <b><?= htmlspecialchars($nip_guru) ?></b>
                    </p>

                    <!-- CONTAINER BADGE TAMPIL LEGA -->
                    <div class="badge-role-container">
                        <span class="badge px-3 py-2 border font-weight-bold" style="background: #EFF6FF; color: #1D4ED8; border-radius: 8px; font-size: 10px;">
                            <i class="fi fi-rr-user-gear mr-1"></i> <?= htmlspecialchars($jabatan_guru) ?>
                        </span>
                        <span class="badge px-3 py-2 border font-weight-bold" style="background: #FEF2F2; color: #B91C1C; border-radius: 8px; font-size: 10px;">
                            <i class="fi fi-rr-chalkboard-user mr-1"></i> <?= htmlspecialchars($nama_kelas_label) ?>
                        </span>
                    </div>

                    <!-- TOMBOL EDIT MOBILE -->
                    <div class="mobile-only-view mb-3">
                        <a href="edit_profil.php" class="btn btn-outline-primary btn-block font-weight-bold py-2" style="border-radius:10px; font-size:11.5px;">
                            <i class="fi fi-rr-edit mr-1"></i> Edit Informasi Profil
                        </a>
                    </div>

                    <div class="text-left mt-2 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                            <span class="text-muted small font-weight-semibold"><i class="fi fi-rr-settings text-primary mr-2"></i> Username System</span>
                            <span class="font-weight-bold text-dark small"><code style="font-size:11.5px; color:#2563EB;">@<?= htmlspecialchars($username_guru) ?></code></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                            <span class="text-muted small font-weight-semibold"><i class="fi fi-rr-book-alt text-warning mr-2"></i> Mata Pelajaran</span>
                            <span class="font-weight-bold text-dark small"><?= htmlspecialchars($mapel_guru) ?></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                            <span class="text-muted small font-weight-semibold"><i class="fi fi-rr-envelope text-success mr-2"></i> Email Resmi</span>
                            <span class="font-weight-bold text-dark small"><?= htmlspecialchars($email_guru) ?></span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                            <span class="text-muted small font-weight-semibold"><i class="fi fi-rr-check-circle text-info mr-2"></i> Status Kepegawaian</span>
                            <span class="badge badge-success px-2 py-1 font-weight-bold" style="border-radius: 6px; font-size: 10px;">
                                <i class="fi fi-sr-check-circle mr-1"></i> <?= htmlspecialchars($status_guru) ?>
                            </span>
                        </div>

                        <div class="d-flex align-items-center justify-content-between py-2">
                            <span class="text-muted small font-weight-semibold"><i class="fi fi-rr-building text-primary mr-2"></i> Instansi</span>
                            <span class="font-weight-bold text-primary small">SMK PUTRA KABANDUNGAN</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2️⃣ CARD URUTAN KEDUA: 4 CARD GAJI REAL & KEHADIRAN FISIK -->
        <div class="row mb-1">
            <!-- Total Gaji Real Berjalan -->
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card-luxury bg-grad-gaji">
                    <i class="fi fi-rr-money-bill-wave wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">GAJI REAL DITERIMA</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 18px; line-height: 1.2;">
                            Rp <?= number_format($estimasi_gaji_total, 0, ',', '.') ?>
                        </h3>
                    </div>
                    <div class="icon-circle-box">
                        <i class="fi fi-rr-usd-circle"></i>
                    </div>
                </div>
            </div>

            <!-- Jam Mengajar Real (JP) -->
            <div class="col-6 col-md-6 col-lg-3">
                <div class="card-luxury bg-grad-jp">
                    <i class="fi fi-rr-clock-three wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TOTAL JP RIIL</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 18px; line-height: 1.2;">
                            <?= $total_jp_real ?> <small style="font-size: 10px;">JP Terisi</small>
                        </h3>
                    </div>
                    <div class="icon-circle-box">
                        <i class="fi fi-rr-time-past"></i>
                    </div>
                </div>
            </div>

            <!-- Transport Real Cair -->
            <div class="col-6 col-md-6 col-lg-3">
                <div class="card-luxury bg-grad-transport">
                    <i class="fi fi-rr-coins wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">TRANSPORT CAIR</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 18px; line-height: 1.2;">
                            Rp <?= number_format($total_transport_real, 0, ',', '.') ?>
                        </h3>
                    </div>
                    <div class="icon-circle-box">
                        <i class="fi fi-rr-coins"></i>
                    </div>
                </div>
            </div>

            <!-- Kehadiran Real -->
            <div class="col-12 col-md-6 col-lg-3">
                <div class="card-luxury bg-grad-kehadiran">
                    <i class="fi fi-rr-calendar-check wm-icon"></i>
                    <div>
                        <small class="text-white-50 text-uppercase font-weight-bold d-block" style="font-size: 8.5px; letter-spacing: 0.5px;">KEHADIRAN FISIK</small>
                        <h3 class="font-weight-bold mb-0 text-white" style="font-size: 18px; line-height: 1.2;">
                            <?= ($total_hadir_mengajar + $total_hadir_tanpa_jam) ?> <small style="font-size: 10px;">Hari</small>
                        </h3>
                    </div>
                    <div class="icon-circle-box">
                        <i class="fi fi-rr-user-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3️⃣ CARD URUTAN KETIGA: DETAIL RINCIAN GAJI REAL & TOKEN BIOMETRIK -->
        <div class="row">
            <div class="col-12 mb-3">
                <div class="glass-card position-relative overflow-hidden h-100">
                    <i class="fi fi-rr-bank position-absolute" style="right: 10px; top: 10px; font-size: 90px; color: rgba(0,0,0,0.02); pointer-events: none;"></i>

                    <h5 class="font-weight-bold text-dark mb-3" style="font-size: 14.5px;">
                        <i class="fi fi-rr-document-signed text-primary mr-2"></i>Rincian Gaji Real Berdasarkan Kehadiran
                    </h5>

                    <!-- TABEL KALKULASI DEKOMPOSISI GAJI REAL -->
                    <div class="p-3 mb-3 bg-light text-left" style="border: 1px dashed #CBD5E1; border-radius: 12px;">
                        <small class="font-weight-bold text-uppercase text-muted d-block mb-2" style="font-size: 9.5px; letter-spacing: 0.5px;">LOGIKA PRESENSI BULAN <?= strtoupper(date('F Y')) ?></small>

                        <div class="d-flex justify-content-between py-1 small font-weight-semibold text-dark">
                            <span>Honor Mengajar (<?= $total_jp_real ?> JP Hadir × Rp <?= number_format($tarif_per_jp, 0, ',', '.') ?>)</span>
                            <span>Rp <?= number_format($total_gaji_jp_real, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 small font-weight-semibold text-dark">
                            <span>Tunjangan Jabatan (<?= htmlspecialchars($jabatan_guru) ?>)</span>
                            <span>Rp <?= number_format($tunj_jabatan, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-1 small font-weight-semibold text-success">
                            <span>Transport (<?= ($total_hadir_mengajar + $total_hadir_tanpa_jam) ?> Hari Hadir × Rp <?= number_format($transport_rate, 0, ',', '.') ?>)</span>
                            <span>+ Rp <?= number_format($total_transport_real, 0, ',', '.') ?></span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between font-weight-bold text-dark" style="font-size: 13px;">
                            <span>Total Gaji Real Diterima</span>
                            <span class="text-success font-weight-bold">Rp <?= number_format($estimasi_gaji_total, 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <!-- KEAMANAN BIOMETRIK MEWAH -->
                    <h6 class="font-weight-bold text-dark mb-2" style="font-size: 12.5px;">
                        <i class="fi fi-rr-shield-check text-warning mr-2"></i>Token Keamanan & Akses Presensi
                    </h6>

                    <div class="status-pill">
                        <span class="small font-weight-semibold text-muted"><i class="fi fi-rr-credit-card text-primary mr-2"></i> RFID CARD TOKEN</span>
                        <span class="small font-weight-bold text-dark"><?= htmlspecialchars($g['uid_rfid'] ?? 'BELUM DISET') ?></span>
                    </div>

                    <div class="status-pill">
                        <span class="small font-weight-semibold text-muted"><i class="fi fi-rr-qr-code text-info mr-2"></i> QR CODE TOKEN</span>
                        <span class="small font-weight-bold text-dark"><?= htmlspecialchars($g['uid_qr'] ?? 'UNAVAILABLE') ?></span>
                    </div>

                    <div class="status-pill">
                        <span class="small font-weight-semibold text-muted"><i class="fi fi-rr-smile text-success mr-2"></i> FACE SCAN BIOMETRIC</span>
                        <span class="small font-weight-bold <?= !empty($g['uid_face']) ? 'text-success' : 'text-danger' ?>">
                            <?= !empty($g['uid_face']) ? '<span class="status-dot"></span>ACTIVE' : 'INACTIVE' ?>
                        </span>
                    </div>
                </div>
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