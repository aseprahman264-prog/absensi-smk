<?php
session_start();
require_once '../includes/config.php';

/** @var mysqli $conn */

// --- CEK LOGIN & ROLE SISWA ---
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user_session = $_SESSION['id_user'];

// --- DATA USER SISWA ---
$q_siswa = mysqli_query($conn, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id = '$id_user_session'");
$d_siswa = $q_siswa ? mysqli_fetch_assoc($q_siswa) : null;

$id_siswa   = isset($d_siswa['id']) ? $d_siswa['id'] : '';
$nis_siswa  = isset($d_siswa['nis']) ? $d_siswa['nis'] : '';
$id_kelas   = isset($d_siswa['id_kelas']) ? $d_siswa['id_kelas'] : '';
$nama_kelas = isset($d_siswa['nama_kelas']) ? $d_siswa['nama_kelas'] : '-';

$swal_icon = '';
$swal_title = '';
$swal_text = '';

// --- LOGIKA FORM SUBMIT TUGAS (UNGGAH JAWABAN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tugas'])) {
    $id_tugas = mysqli_real_escape_string($conn, $_POST['id_tugas']);
    $catatan  = mysqli_real_escape_string($conn, $_POST['catatan_siswa'] ?? '');
    $tgl_kirim = date('Y-m-d H:i:s');

    // CEK TENGGAT TUGAS
    $q_cek_tenggat = mysqli_query($conn, "SELECT deadline FROM tugas WHERE id = '$id_tugas'");
    $d_tenggat = mysqli_fetch_assoc($q_cek_tenggat);
    $is_expired = (strtotime($d_tenggat['deadline'] ?? '') < time());

    // CEK APAKAH SUDAH PERNAH DIKIRIM (LOCK PERMANEN)
    $q_cek_terkirim = mysqli_query($conn, "SELECT id FROM pengumpulan_tugas WHERE id_tugas = '$id_tugas' AND id_siswa = '$id_siswa'");
    $is_submitted = ($q_cek_terkirim && mysqli_num_rows($q_cek_terkirim) > 0);

    if ($is_submitted) {
        $swal_icon = 'error';
        $swal_title = 'Akses Ditolak!';
        $swal_text = 'Tugas ini sudah kamu kirim sebelumnya dan tidak dapat diubah kembali.';
    } elseif ($is_expired) {
        $swal_icon = 'error';
        $swal_title = 'Waktu Habis!';
        $swal_text = 'Batas waktu pengumpulan tugas ini telah berakhir.';
    } else {
        $file_jawaban_name = '';

        if (isset($_FILES['file_jawaban']) && $_FILES['file_jawaban']['error'] === UPLOAD_ERR_OK) {
            $file_tmp  = $_FILES['file_jawaban']['tmp_name'];
            $file_orig = $_FILES['file_jawaban']['name'];
            $file_ext  = strtolower(pathinfo($file_orig, PATHINFO_EXTENSION));

            $allowed_ext = ['pdf', 'doc', 'docx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'txt'];

            if (in_array($file_ext, $allowed_ext)) {
                $upload_dir = '../uploads/jawaban_tugas/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_jawaban_name = 'jawaban_' . $id_tugas . '_' . $nis_siswa . '_' . time() . '.' . $file_ext;
                $target_file = $upload_dir . $file_jawaban_name;

                if (!move_uploaded_file($file_tmp, $target_file)) {
                    $swal_icon = 'error';
                    $swal_title = 'Gagal Upload!';
                    $swal_text = 'Berkas jawaban gagal diunggah ke server.';
                }
            } else {
                $swal_icon = 'warning';
                $swal_title = 'Format Tidak Sesuai!';
                $swal_text = 'Format berkas diizinkan hanya PDF, DOCX, ZIP, RAR, atau Gambar.';
            }
        }

        if (empty($swal_icon)) {
            $sql_in = "INSERT INTO pengumpulan_tugas (id_tugas, id_siswa, nis, file_jawaban, catatan_siswa, tanggal_dikirim, status) 
                       VALUES ('$id_tugas', '$id_siswa', '$nis_siswa', '$file_jawaban_name', '$catatan', '$tgl_kirim', 'Dikirim')";
            $exec = mysqli_query($conn, $sql_in);

            if ($exec) {
                $swal_icon = 'success';
                $swal_title = 'Berhasil Terkirim!';
                $swal_text = 'Jawaban tugas berhasil dikirim dan tersimpan.';
            } else {
                $swal_icon = 'error';
                $swal_title = 'Gagal Menyimpan!';
                $swal_text = 'Terjadi kesalahan sistem saat menyimpan jawaban.';
            }
        }
    }
}

// --- FILTER MAPEL ---
$filter_mapel = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, $_GET['mapel']) : '';

// --- QUERY STATISTIK TUGAS SISWA (DENGAN TUGAS DIKOREKSI) ---
$q_stat = mysqli_query($conn, "SELECT 
    COUNT(DISTINCT t.id) as total_tugas,
    COUNT(DISTINCT CASE WHEN t.deadline >= NOW() THEN t.id END) as tugas_aktif,
    COUNT(DISTINCT CASE WHEN t.deadline < NOW() THEN t.id END) as tugas_expired,
    COUNT(DISTINCT pt.id_tugas) as total_selesai,
    COUNT(DISTINCT t.mapel) as total_mapel,
    COUNT(DISTINCT CASE WHEN pt.nilai IS NOT NULL AND pt.nilai != '' THEN pt.id_tugas END) as total_dikoreksi
    FROM tugas t
    LEFT JOIN pengumpulan_tugas pt ON t.id = pt.id_tugas AND pt.id_siswa = '$id_siswa'
    WHERE t.id_kelas = '$id_kelas'");
$stat_data = $q_stat ? mysqli_fetch_assoc($q_stat) : [];

$tot_tugas     = (int)($stat_data['total_tugas'] ?? 0);
$tot_aktif     = (int)($stat_data['tugas_aktif'] ?? 0);
$tot_expired   = (int)($stat_data['tugas_expired'] ?? 0);
$tot_selesai   = (int)($stat_data['total_selesai'] ?? 0);
$tot_mapel     = (int)($stat_data['total_mapel'] ?? 0);
$tot_dikoreksi = (int)($stat_data['total_dikoreksi'] ?? 0);

// --- QUERY FILTER MAPEL DENGAN TUGAS DI KELAS SISWA ---
$q_filter_mapel = mysqli_query($conn, "SELECT DISTINCT mapel FROM tugas WHERE id_kelas = '$id_kelas' AND mapel IS NOT NULL AND mapel != ''");

// --- QUERY LIST TUGAS + STATUS PENGUMPULAN SISWA ---
$sql_tugas = "SELECT t.*, pt.id as id_pengumpulan, pt.file_jawaban, pt.catatan_siswa, pt.nilai, pt.status as status_pengumpulan, pt.tanggal_dikirim 
               FROM tugas t 
               LEFT JOIN pengumpulan_tugas pt ON t.id = pt.id_tugas AND pt.id_siswa = '$id_siswa'
               WHERE t.id_kelas = '$id_kelas'";

if (!empty($filter_mapel)) {
    $sql_tugas .= " AND t.mapel = '$filter_mapel'";
}

$sql_tugas .= " ORDER BY t.deadline ASC";
$q_tugas = mysqli_query($conn, $sql_tugas);

$list_tugas = [];
if ($q_tugas) {
    while ($row = mysqli_fetch_assoc($q_tugas)) {
        $list_tugas[] = $row;
    }
}

// Panggil sidebar untuk Desktop
include '../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas & Kuis Siswa | AbsenGo</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background: #F4F7FE;
            color: #1B2559;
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

        .tugas-banner {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
            border-radius: 24px;
            padding: 30px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(255, 145, 0, 0.25);
            margin-bottom: 25px;
        }

        .wm-bg-icon {
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 140px;
            color: rgba(255, 255, 255, 0.12);
            transform: rotate(-15deg);
            pointer-events: none;
        }

        /* 📊 GRID 6 CARD STATISTIK ATAS */
        .stat-grid-6 {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 12px;
            margin-bottom: 22px;
        }

        .card-stat-lux {
            border-radius: 20px;
            padding: 16px 12px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 105px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-stat-lux .wm-card-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 70px;
            color: rgba(255, 255, 255, 0.18);
            transform: rotate(-12deg);
            pointer-events: none;
        }

        .card-stat-lux .stat-badge-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            margin-bottom: 6px;
            color: white !important;
        }

        .card-stat-lux small {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.9;
        }

        .card-stat-lux h4 {
            font-size: 20px;
            font-weight: 800;
            margin: 0;
            line-height: 1;
        }

        /* GRADASI WARNA STATISTIK */
        .grad-orange {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        }

        .grad-green {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .grad-rose {
            background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%);
        }

        .grad-gray {
            background: linear-gradient(135deg, #64748B 0%, #475569 100%);
        }

        .grad-purple {
            background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        }

        .grad-cyan {
            background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        }

        .badge-new {
            background: #EF4444;
            color: white;
            font-size: 8px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
            animation: pulse-red 1.5s infinite;
        }

        @keyframes pulse-red {
            0% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.6);
            }

            70% {
                box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }

        .card-tugas {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            padding: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .card-tugas:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
            border-color: #FF9100;
        }

        .icon-tugas-box {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .icon-box-orange {
            background: #FFF7ED;
            color: #FF9100;
        }

        .icon-box-rose {
            background: #FFE4E6;
            color: #F43F5E;
        }

        .icon-box-purple {
            background: #F3E8FF;
            color: #7A52F4;
        }

        .icon-box-green {
            background: #ECFDF5;
            color: #10B981;
        }

        .icon-box-blue {
            background: #EFF6FF;
            color: #3B82F6;
        }

        .btn-upload-tugas {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
            color: white !important;
            border-radius: 12px;
            font-weight: 600;
            font-size: 12px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .btn-upload-tugas:hover {
            box-shadow: 0 6px 16px rgba(255, 145, 0, 0.35);
        }

        .filter-scroll {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 8px;
            margin-bottom: 20px;
            scrollbar-width: none;
        }

        .filter-scroll::-webkit-scrollbar {
            display: none;
        }

        .btn-filter-chip {
            background: white;
            color: #8F9BBA;
            border: 1px solid #E2E8F0;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-filter-chip.active,
        .btn-filter-chip:hover {
            background: #FF9100;
            color: white;
            border-color: #FF9100;
            box-shadow: 0 4px 12px rgba(255, 145, 0, 0.25);
        }

        .view-toggle-btn {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: white;
            border: 1px solid #E2E8F0;
            color: #8F9BBA;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.25s ease;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.03);
        }

        .view-toggle-btn.active {
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%) !important;
            color: white !important;
            border-color: #FF9100 !important;
            box-shadow: 0 6px 16px rgba(255, 145, 0, 0.35) !important;
            transform: scale(1.05);
        }

        .btn-back-icon-right {
            width: 36px;
            height: 36px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: white !important;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .mobile-ppob-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .card-ppob-tugas-clean {
            background: white;
            border-radius: 20px;
            padding: 14px;
            color: #1E293B;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 205px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
            border: 1px solid #E2E8F0;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .card-ppob-tugas-clean:active {
            transform: scale(0.97);
        }

        .card-ppob-tugas-clean .wm-card-icon {
            position: absolute;
            right: -12px;
            bottom: -15px;
            font-size: 85px;
            opacity: 0.05;
            transform: rotate(-15deg);
            pointer-events: none;
        }

        .card-ppob-tugas-clean .btn-action-mobile {
            border-radius: 12px;
            font-size: 10px;
            font-weight: 700;
            padding: 8px 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            text-align: center;
            border: none;
            width: 100%;
        }

        .progress-box {
            background: #F1F5F9;
            border-radius: 50px;
            height: 6px;
            width: 100%;
            overflow: hidden;
            margin-top: 4px;
        }

        .progress-bar-fill {
            height: 100%;
            border-radius: 50px;
            transition: width 0.5s ease;
        }

        .list-view-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 20px;
        }

        .item-list-tugas {
            background: white;
            border-radius: 18px;
            padding: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #F1F5F9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .modal-content-lux {
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }

        .swal2-popup-custom {
            border-radius: 24px !important;
            font-family: 'Poppins', sans-serif !important;
            padding: 25px !important;
        }

        .swal2-title-custom {
            font-size: 18px !important;
            font-weight: 800 !important;
            color: #1E293B !important;
        }

        .swal2-html-custom {
            font-size: 13px !important;
            color: #64748B !important;
        }

        .swal2-confirm-custom {
            border-radius: 12px !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            padding: 12px 24px !important;
            background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%) !important;
            box-shadow: 0 6px 16px rgba(255, 145, 0, 0.35) !important;
        }

        .swal2-cancel-custom {
            border-radius: 12px !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            padding: 12px 24px !important;
            background: #F1F5F9 !important;
            color: #64748B !important;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px !important;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .desktop-only {
                display: none !important;
            }

            .mobile-header-tugas {
                background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
                border-radius: 20px;
                padding: 20px;
                color: white;
                position: relative;
                overflow: hidden;
                margin-bottom: 15px;
            }

            .stat-grid-6 {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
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
                text-decoration: none !important;
                font-size: 10px;
                font-weight: 600;
            }

            .nav-item-mobile i {
                font-size: 19px;
                margin-bottom: 3px;
            }

            .nav-item-mobile.active {
                color: #1B2559 !important;
                font-weight: 700;
            }
        }

        @media (min-width: 993px) {
            .mobile-only {
                display: none !important;
            }

            .bottom-nav {
                display: none !important;
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(15px);
        }
    </style>
</head>

<body>
    <div class="main-content">

        <!-- ======================================================= -->
        <!-- 📱 1. TAMPILAN MOBILE PPOB                               -->
        <!-- ======================================================= -->
        <div class="mobile-only">

            <!-- HEADER MOBILE ALA PPOB -->
            <div class="mobile-header-tugas reveal">
                <i class="fi fi-rr-clip wm-bg-icon" style="font-size: 100px;"></i>

                <div class="d-flex align-items-center justify-content-between mb-2 position-relative" style="z-index: 2;">
                    <span class="badge badge-light font-weight-bold px-2.5 py-1" style="font-size: 9px; border-radius: 6px;">
                        <i class="fi fi-rr-school mr-1 text-warning"></i> KELAS <?= strtoupper($nama_kelas) ?>
                    </span>
                    <a href="dashboard.php" class="btn-back-icon-right" title="Kembali ke Beranda">
                        <i class="fi fi-rr-arrow-left"></i>
                    </a>
                </div>

                <h5 class="font-weight-bold mb-1 text-white position-relative" style="z-index: 2;">Tugas & Kuis Siswa</h5>
                <p class="mb-0 text-white-50 position-relative" style="font-size: 11px; z-index: 2;">Pantau deadline & kumpulkan tugas gurumu tepat waktu.</p>
            </div>

            <!-- 📊 6 CARD STATISTIK MOBILE (TERMASUK DIKOREKSI) -->
            <div class="stat-grid-6 reveal">
                <div class="card-stat-lux grad-orange">
                    <i class="fi fi-rr-clip wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-document"></i></div>
                    <div>
                        <small>TOTAL TUGAS</small>
                        <h4><?= $tot_tugas ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-green">
                    <i class="fi fi-rr-checkbox wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-check-circle"></i></div>
                    <div>
                        <small>SELESAI</small>
                        <h4><?= $tot_selesai ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-purple">
                    <i class="fi fi-rr-book-alt wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-apps"></i></div>
                    <div>
                        <small>MAPEL</small>
                        <h4><?= $tot_mapel ?></h4>
                    </div>
                </div>

                <!-- 🌟 CARD BARU: DIKOREKSI -->
                <div class="card-stat-lux grad-cyan">
                    <i class="fi fi-rr-edit wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-file-check"></i></div>
                    <div>
                        <small>DIKOREKSI</small>
                        <h4><?= $tot_dikoreksi ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-rose">
                    <i class="fi fi-rr-alarm-clock wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-time-fast"></i></div>
                    <div>
                        <small>BELUM EXPIRED</small>
                        <h4><?= $tot_aktif ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-gray">
                    <i class="fi fi-rr-lock wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-cross-circle"></i></div>
                    <div>
                        <small>EXPIRED</small>
                        <h4><?= $tot_expired ?></h4>
                    </div>
                </div>
            </div>

            <!-- FILTER & TOGGLE MODE VIEW MOBILE -->
            <div class="d-flex align-items-center justify-content-between mb-2 reveal">
                <small class="font-weight-bold text-muted text-uppercase" style="font-size: 10px; letter-spacing:0.5px;">Filter Mapel</small>
                <div class="d-flex" style="gap: 6px;">
                    <button class="view-toggle-btn active" id="btnGridMobile" onclick="switchView('grid')" title="Tampilan Card Grid">
                        <i class="fi fi-rr-grid"></i>
                    </button>
                    <button class="view-toggle-btn" id="btnListMobile" onclick="switchView('list')" title="Tampilan List">
                        <i class="fi fi-rr-list"></i>
                    </button>
                </div>
            </div>

            <!-- FILTER CHIP MAPEL MOBILE -->
            <div class="filter-scroll reveal">
                <a href="tugas.php" class="btn-filter-chip <?= empty($filter_mapel) ? 'active' : '' ?>">
                    <i class="fi fi-rr-apps"></i> Semua Mapel
                </a>
                <?php
                if ($q_filter_mapel && mysqli_num_rows($q_filter_mapel) > 0):
                    while ($fm = mysqli_fetch_assoc($q_filter_mapel)):
                        $act = ($filter_mapel == $fm['mapel']) ? 'active' : '';
                ?>
                        <a href="tugas.php?mapel=<?= urlencode($fm['mapel']) ?>" class="btn-filter-chip <?= $act ?>">
                            <i class="fi fi-rr-book-alt"></i> <?= htmlspecialchars($fm['mapel']) ?>
                        </a>
                <?php
                    endwhile;
                endif;
                ?>
            </div>

            <!-- CONTAINER LIST / GRID MOBILE -->
            <div class="reveal">
                <?php if (!empty($list_tugas)): ?>

                    <!-- A. TAMPILAN GRID CARD PPOB MOBILE -->
                    <div id="containerGrid" class="mobile-ppob-grid">
                        <?php
                        $icon_colors = ['icon-box-orange', 'icon-box-rose', 'icon-box-purple', 'icon-box-green', 'icon-box-blue'];
                        $idx = 0;
                        foreach ($list_tugas as $t):
                            $box_color = $icon_colors[$idx % count($icon_colors)];
                            $idx++;

                            $is_expired   = (strtotime($t['deadline']) < time());
                            $is_new       = (strtotime($t['tanggal_upload']) >= strtotime('-3 days'));
                            $is_submitted = !empty($t['id_pengumpulan']);
                            $is_graded    = ($is_submitted && isset($t['nilai']) && $t['nilai'] !== '');
                            $percent      = $is_submitted ? 100 : 0;

                            $file_ext   = !empty($t['file_tugas']) ? strtolower(pathinfo($t['file_tugas'], PATHINFO_EXTENSION)) : '';
                            $icon_file  = 'fi-rr-clip';
                            if (in_array($file_ext, ['pdf'])) $icon_file = 'fi-rr-file-pdf';
                            elseif (in_array($file_ext, ['doc', 'docx'])) $icon_file = 'fi-rr-document';
                            elseif (in_array($file_ext, ['zip', 'rar'])) $icon_file = 'fi-rr-box-alt';
                        ?>
                            <div class="card-ppob-tugas-clean" onclick="$('#modalTugas<?= $t['id'] ?>').modal('show')">
                                <i class="fi <?= $icon_file ?> wm-card-icon"></i>

                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="icon-tugas-box <?= $box_color ?>" style="width: 36px; height: 36px; font-size: 16px;">
                                            <i class="fi <?= $icon_file ?>"></i>
                                        </div>
                                        <?php if ($is_new): ?>
                                            <span class="badge-new">BARU</span>
                                        <?php else: ?>
                                            <span class="badge badge-light border text-muted font-weight-bold" style="font-size: 8px; border-radius: 4px;"><?= htmlspecialchars($t['mapel']) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <h6 class="font-weight-bold mb-1 text-dark text-truncate" style="font-size: 12.5px;" title="<?= htmlspecialchars($t['judul_tugas']) ?>">
                                        <?= htmlspecialchars($t['judul_tugas']) ?>
                                    </h6>

                                    <small class="text-muted d-block mb-1 text-truncate" style="font-size: 9.5px;">
                                        <i class="fi fi-rr-portrait mr-1 text-warning"></i> <?= htmlspecialchars($t['nama_guru'] ?? 'Guru Pengampu') ?>
                                    </small>

                                    <small class="text-muted d-block mb-2" style="font-size: 9px;">
                                        <i class="fi fi-rr-alarm-clock mr-1"></i> <?= date('d M Y, H:i', strtotime($t['deadline'])) ?>
                                    </small>

                                    <!-- INDIKATOR PERSENTASE PENGERJAAN -->
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="text-muted font-weight-bold" style="font-size: 8.5px;">Progres</small>
                                            <small class="font-weight-bold <?= $is_submitted ? 'text-success' : 'text-warning' ?>" style="font-size: 8.5px;"><?= $percent ?>%</small>
                                        </div>
                                        <div class="progress-box">
                                            <div class="progress-bar-fill <?= $is_submitted ? 'bg-success' : ($is_expired ? 'bg-danger' : 'bg-warning') ?>" style="width: <?= $percent ?>%;"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-2">
                                    <?php if ($is_graded): ?>
                                        <button class="btn-action-mobile bg-info text-white">
                                            <i class="fi fi-rr-file-check text-white"></i> Sudah Dikoreksi (Nilai: <?= $t['nilai'] ?>)
                                        </button>
                                    <?php elseif ($is_submitted): ?>
                                        <button class="btn-action-mobile bg-primary text-white">
                                            <i class="fi fi-rr-time-fast text-white"></i> Sedang Dikoreksi
                                        </button>
                                    <?php elseif ($is_expired): ?>
                                        <button class="btn-action-mobile bg-light text-danger border">
                                            <i class="fi fi-rr-lock text-danger"></i> Terkunci
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-action-mobile bg-warning text-white">
                                            <i class="fi fi-rr-paper-plane text-white"></i> Kerjakan
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- B. TAMPILAN LIST VIEW MOBILE -->
                    <div id="containerList" class="list-view-container d-none">
                        <?php foreach ($list_tugas as $t_list):
                            $is_expired_l   = (strtotime($t_list['deadline']) < time());
                            $is_new_l       = (strtotime($t_list['tanggal_upload']) >= strtotime('-3 days'));
                            $is_submitted_l = !empty($t_list['id_pengumpulan']);
                            $is_graded_l    = ($is_submitted_l && isset($t_list['nilai']) && $t_list['nilai'] !== '');
                        ?>
                            <div class="item-list-tugas" onclick="$('#modalTugas<?= $t_list['id'] ?>').modal('show')" style="cursor: pointer;">
                                <div class="d-flex align-items-center" style="gap: 12px;">
                                    <div class="icon-tugas-box icon-box-orange" style="width: 42px; height: 42px; font-size: 18px;">
                                        <i class="fi fi-rr-clip"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center" style="gap: 5px;">
                                            <span class="badge badge-light border font-weight-bold" style="font-size: 8px;"><?= htmlspecialchars($t_list['mapel']) ?></span>
                                            <?php if ($is_new_l): ?>
                                                <span class="badge-new">BARU</span>
                                            <?php endif; ?>
                                        </div>
                                        <h6 class="font-weight-bold mb-0 text-dark" style="font-size: 12.5px;"><?= htmlspecialchars($t_list['judul_tugas']) ?></h6>
                                        <small class="text-muted" style="font-size: 9.5px;"><i class="fi fi-rr-alarm-clock mr-1"></i> <?= date('d M Y, H:i', strtotime($t_list['deadline'])) ?></small>
                                    </div>
                                </div>
                                <div>
                                    <?php if ($is_graded_l): ?>
                                        <span class="badge badge-info font-weight-bold" style="font-size: 9px; padding: 4px 8px;"><i class="fi fi-rr-file-check"></i> Dikoreksi</span>
                                    <?php elseif ($is_submitted_l): ?>
                                        <span class="badge badge-primary text-white font-weight-bold" style="font-size: 9px; padding: 4px 8px;"><i class="fi fi-rr-time-fast"></i> Sedang Dikoreksi</span>
                                    <?php elseif ($is_expired_l): ?>
                                        <span class="badge badge-light border text-danger font-weight-bold" style="font-size: 9px; padding: 4px 8px;"><i class="fi fi-rr-lock"></i> Lock</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning text-white font-weight-bold" style="font-size: 9px; padding: 4px 8px;">Kerjakan <i class="fi fi-rr-angle-right"></i></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>
                    <div class="bg-white p-4 rounded-20 text-center reveal shadow-sm">
                        <i class="fi fi-rr-clip d-block text-muted mb-2" style="font-size: 32px;"></i>
                        <small class="text-muted font-weight-bold d-block">Belum Ada Tugas untuk Kelas <?= htmlspecialchars($nama_kelas) ?></small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ======================================================= -->
        <!-- 💻 2. TAMPILAN KHUSUS DESKTOP (PUTIH CLEAN WITH ICONS)   -->
        <!-- ======================================================= -->
        <div class="desktop-only">

            <!-- BANNER DESKTOP -->
            <div class="tugas-banner reveal">
                <i class="fi fi-rr-clip wm-bg-icon"></i>
                <div class="row align-items-center position-relative" style="z-index: 2;">
                    <div class="col-md-8">
                        <span class="badge badge-light font-weight-bold text-warning px-3 py-1 mb-2" style="border-radius: 50px; font-size: 11px;">
                            <i class="fi fi-rr-school mr-1"></i> DAFTAR TUGAS KELAS <?= strtoupper($nama_kelas) ?>
                        </span>
                        <h3 class="font-weight-bold text-white mb-2">Tugas & Kuis Pembelajaran</h3>
                        <p class="text-white-50 mb-0" style="font-size: 13px;">Kelola, kerjakan, dan unggah berkas tugas sekolah dari Guru Pengampu secara terorganisir.</p>
                    </div>
                </div>
            </div>

            <!-- 📊 6 CARD STATISTIK WARNA-WARNI DESKTOP -->
            <div class="stat-grid-6 reveal">
                <div class="card-stat-lux grad-orange">
                    <i class="fi fi-rr-clip wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-document"></i></div>
                    <div>
                        <small>TOTAL TUGAS</small>
                        <h4><?= $tot_tugas ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-green">
                    <i class="fi fi-rr-checkbox wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-check-circle"></i></div>
                    <div>
                        <small>TUGAS SELESAI</small>
                        <h4><?= $tot_selesai ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-purple">
                    <i class="fi fi-rr-book-alt wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-apps"></i></div>
                    <div>
                        <small>MATA PELAJARAN</small>
                        <h4><?= $tot_mapel ?></h4>
                    </div>
                </div>

                <!-- 🌟 CARD BARU: DIKOREKSI -->
                <div class="card-stat-lux grad-cyan">
                    <i class="fi fi-rr-edit wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-file-check"></i></div>
                    <div>
                        <small>DIKOREKSI</small>
                        <h4><?= $tot_dikoreksi ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-rose">
                    <i class="fi fi-rr-alarm-clock wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-time-fast"></i></div>
                    <div>
                        <small>BELUM EXPIRED</small>
                        <h4><?= $tot_aktif ?></h4>
                    </div>
                </div>

                <div class="card-stat-lux grad-gray">
                    <i class="fi fi-rr-lock wm-card-icon"></i>
                    <div class="stat-badge-icon"><i class="fi fi-rr-cross-circle"></i></div>
                    <div>
                        <small>EXPIRED</small>
                        <h4><?= $tot_expired ?></h4>
                    </div>
                </div>
            </div>

            <!-- FILTER MAPEL DESKTOP -->
            <div class="d-flex align-items-center justify-content-between mb-3 reveal">
                <h6 class="font-weight-bold m-0" style="font-size: 12px; color: #8F9BBA; text-transform: uppercase; letter-spacing: 0.5px;">
                    <i class="fi fi-rr-filter mr-1"></i> Filter Berdasarkan Mata Pelajaran
                </h6>
            </div>
            <div class="filter-scroll reveal mb-4">
                <a href="tugas.php" class="btn-filter-chip <?= empty($filter_mapel) ? 'active' : '' ?>">
                    <i class="fi fi-rr-apps"></i> Semua Mata Pelajaran
                </a>
                <?php
                if ($q_filter_mapel && mysqli_num_rows($q_filter_mapel) > 0):
                    mysqli_data_seek($q_filter_mapel, 0);
                    while ($fm = mysqli_fetch_assoc($q_filter_mapel)):
                        $act = ($filter_mapel == $fm['mapel']) ? 'active' : '';
                ?>
                        <a href="tugas.php?mapel=<?= urlencode($fm['mapel']) ?>" class="btn-filter-chip <?= $act ?>">
                            <i class="fi fi-rr-book-alt"></i> <?= htmlspecialchars($fm['mapel']) ?>
                        </a>
                <?php
                    endwhile;
                endif;
                ?>
            </div>

            <!-- GRID TUGAS DESKTOP -->
            <div class="row reveal">
                <?php if (!empty($list_tugas)): ?>
                    <?php
                    $icon_colors = ['icon-box-orange', 'icon-box-rose', 'icon-box-purple', 'icon-box-green', 'icon-box-blue'];
                    $idx_d = 0;
                    foreach ($list_tugas as $t):
                        $box_color_d  = $icon_colors[$idx_d % count($icon_colors)];
                        $idx_d++;

                        $is_expired   = (strtotime($t['deadline']) < time());
                        $is_new       = (strtotime($t['tanggal_upload']) >= strtotime('-3 days'));
                        $is_submitted = !empty($t['id_pengumpulan']);
                        $is_graded    = ($is_submitted && isset($t['nilai']) && $t['nilai'] !== '');
                        $percent      = $is_submitted ? 100 : 0;

                        $file_ext   = !empty($t['file_tugas']) ? strtolower(pathinfo($t['file_tugas'], PATHINFO_EXTENSION)) : '';
                        $icon_file  = 'fi-rr-clip';
                        if (in_array($file_ext, ['pdf'])) $icon_file = 'fi-rr-file-pdf';
                        elseif (in_array($file_ext, ['doc', 'docx'])) $icon_file = 'fi-rr-document';
                        elseif (in_array($file_ext, ['zip', 'rar'])) $icon_file = 'fi-rr-box-alt';
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="card-tugas">
                                <i class="fi <?= $icon_file ?> card-wm-dark" style="position: absolute; right: -15px; bottom: -15px; font-size: 110px; opacity: 0.03;"></i>

                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-3 position-relative" style="z-index: 2;">
                                        <div class="icon-tugas-box <?= $box_color_d ?>">
                                            <i class="fi <?= $icon_file ?>"></i>
                                        </div>
                                        <div>
                                            <?php if ($is_new): ?>
                                                <span class="badge-new mr-1">BARU</span>
                                            <?php endif; ?>
                                            <span class="badge badge-light border text-dark font-weight-bold" style="border-radius: 50px; font-size: 10px; padding: 4px 10px;"><i class="fi fi-rr-book-alt mr-1"></i> <?= htmlspecialchars($t['mapel']) ?></span>
                                        </div>
                                    </div>

                                    <h6 class="font-weight-bold mb-1 position-relative" style="font-size: 15px; color: #1B2559; line-height: 1.4; z-index: 2;"><?= htmlspecialchars($t['judul_tugas']) ?></h6>
                                    <small class="text-muted d-block mb-3 position-relative" style="font-size: 11px; z-index: 2;">
                                        <i class="fi fi-rr-portrait mr-1 text-warning"></i> <?= htmlspecialchars($t['nama_guru'] ?? 'Guru Pengampu') ?>
                                    </small>

                                    <?php if (!empty($t['deskripsi'])): ?>
                                        <p class="text-muted mb-3 position-relative" style="font-size: 12px; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; z-index: 2;">
                                            <?= htmlspecialchars($t['deskripsi']) ?>
                                        </p>
                                    <?php endif; ?>

                                    <!-- INDIKATOR PERSENTASE PENGERJAAN DESKTOP -->
                                    <div class="mb-3 position-relative" style="z-index: 2;">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="text-muted font-weight-bold" style="font-size: 10px;">Progres Pengerjaan</small>
                                            <small class="font-weight-bold <?= $is_submitted ? 'text-success' : 'text-warning' ?>" style="font-size: 10px;"><?= $percent ?>%</small>
                                        </div>
                                        <div class="progress-box">
                                            <div class="progress-bar-fill <?= $is_submitted ? 'bg-success' : ($is_expired ? 'bg-danger' : 'bg-warning') ?>" style="width: <?= $percent ?>%;"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-3 border-top mt-2 position-relative" style="z-index: 2;">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <small class="text-muted font-weight-bold" style="font-size: 10px;"><i class="fi fi-rr-alarm-clock mr-1"></i> Deadline: <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></small>

                                        <!-- BADGE STATUS PENGERJAAN/KOREKSI -->
                                        <?php if ($is_graded): ?>
                                            <span class="badge badge-pill badge-info" style="font-size: 9px; padding: 4px 8px;">
                                                DIKOREKSI (NILAI: <?= $t['nilai'] ?>)
                                            </span>
                                        <?php elseif ($is_submitted): ?>
                                            <span class="badge badge-pill badge-primary" style="font-size: 9px; padding: 4px 8px;">
                                                SEDANG DIKOREKSI
                                            </span>
                                        <?php elseif ($is_expired): ?>
                                            <span class="badge badge-pill badge-danger" style="font-size: 9px; padding: 4px 8px;">
                                                TERKUNCI
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-pill badge-warning text-white" style="font-size: 9px; padding: 4px 8px;">
                                                AKTIF
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <button onclick="$('#modalTugas<?= $t['id'] ?>').modal('show')" class="btn-upload-tugas w-100">
                                        <i class="fi fi-rr-paper-plane"></i>
                                        <?php
                                        if ($is_graded) {
                                            echo 'Sudah Dikoreksi (Lihat Nilai)';
                                        } elseif ($is_submitted) {
                                            echo 'Sedang Dikoreksi Guru';
                                        } elseif ($is_expired) {
                                            echo 'Lihat Detail Tugas';
                                        } else {
                                            echo 'Kerjakan Tugas';
                                        }
                                        ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5 bg-white rounded-24 shadow-sm">
                        <i class="fi fi-rr-clip d-block text-muted mb-3" style="font-size: 48px;"></i>
                        <h6 class="font-weight-bold text-muted mb-1">Belum Ada Tugas Sekolah</h6>
                        <small class="text-muted">Guru pengampu belum mengunggah lembar tugas untuk kelas ini.</small>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

    <!-- ======================================================= -->
    <!-- 📄 MODAL KERJAKAN & UNGGAH TUGAS (POPUP)                 -->
    <!-- ======================================================= -->
    <?php if (!empty($list_tugas)):
        foreach ($list_tugas as $m_t):
            $m_id        = $m_t['id'];
            $m_expired   = (strtotime($m_t['deadline']) < time());
            $m_submitted = !empty($m_t['id_pengumpulan']);
            $m_graded    = ($m_submitted && isset($m_t['nilai']) && $m_t['nilai'] !== '');
            $is_locked   = ($m_submitted || $m_expired);
    ?>
            <div class="modal fade" id="modalTugas<?= $m_id ?>" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                    <div class="modal-content modal-content-lux">
                        <div class="modal-header text-white p-4" style="background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%); border: none;">
                            <div>
                                <span class="badge badge-light px-2.5 py-1 font-weight-bold mb-2 text-warning" style="font-size: 9px; border-radius: 6px;"><?= htmlspecialchars($m_t['mapel']) ?></span>
                                <h5 class="modal-title font-weight-bold text-white mb-0" style="font-size: 16px;"><?= htmlspecialchars($m_t['judul_tugas']) ?></h5>
                                <small class="text-white-50" style="font-size: 11px;"><i class="fi fi-rr-portrait mr-1"></i> Guru: <?= htmlspecialchars($m_t['nama_guru'] ?? 'Guru Pengampu') ?></small>
                            </div>
                            <button type="button" class="close text-white opacity-100" data-dismiss="modal" aria-label="Close" style="outline: none;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <form id="formTugas<?= $m_id ?>" action="tugas.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id_tugas" value="<?= $m_id ?>">

                            <div class="modal-body p-4 bg-white">

                                <!-- DESKRIPSI SOAL TUGAS -->
                                <div class="p-3 rounded-16 mb-3" style="background: #FFF7ED; border: 1px solid #FFEDD5;">
                                    <h6 class="font-weight-bold text-warning mb-1" style="font-size: 12px;"><i class="fi fi-rr-info mr-1"></i> Petunjuk Tugas:</h6>
                                    <p class="mb-0 text-dark" style="font-size: 12px; line-height: 1.5;"><?= nl2br(htmlspecialchars($m_t['deskripsi'] ?: 'Tidak ada petunjuk tambahan.')) ?></p>
                                </div>

                                <!-- BERKAS SOAL & LINK JIKA ADA -->
                                <div class="d-flex flex-wrap gap-2 mb-3" style="gap: 8px;">
                                    <?php if (!empty($m_t['file_tugas'])): ?>
                                        <a href="../uploads/tugas/<?= $m_t['file_tugas'] ?>" download class="btn btn-sm btn-light border font-weight-bold text-primary">
                                            <i class="fi fi-rr-download mr-1"></i> Unduh File Soal
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!empty($m_t['link_tugas'])): ?>
                                        <a href="<?= htmlspecialchars($m_t['link_tugas']) ?>" target="_blank" class="btn btn-sm btn-light border font-weight-bold text-success">
                                            <i class="fi fi-rr-link mr-1"></i> Buka Link Soal
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <hr>

                                <!-- FORM UPLOAD HASIL TUGAS -->
                                <h6 class="font-weight-bold text-dark mb-2" style="font-size: 13px;"><i class="fi fi-rr-upload mr-1 text-primary"></i> Lembar Jawaban Kamu</h6>

                                <?php if ($m_graded): ?>
                                    <div class="alert alert-info rounded-12 p-3 mb-3 d-flex align-items-center justify-content-between">
                                        <div>
                                            <small class="font-weight-bold d-block"><i class="fi fi-rr-file-check mr-1"></i> Sudah Dikoreksi Guru</small>
                                            <small class="text-muted d-block" style="font-size: 10px;">Dikirim pada: <?= date('d M Y, H:i', strtotime($m_t['tanggal_dikirim'])) ?></small>
                                        </div>
                                        <span class="badge badge-success font-weight-bold p-2" style="font-size: 13px;">Nilai Kamu: <?= $m_t['nilai'] ?></span>
                                    </div>
                                <?php elseif ($m_submitted): ?>
                                    <div class="alert alert-primary rounded-12 p-3 mb-3 d-flex align-items-center justify-content-between">
                                        <div>
                                            <small class="font-weight-bold d-block"><i class="fi fi-rr-time-fast mr-1"></i> Jawaban Sedang Dikoreksi oleh Guru</small>
                                            <small class="text-muted d-block" style="font-size: 10px;">Dikirim pada: <?= date('d M Y, H:i', strtotime($m_t['tanggal_dikirim'])) ?></small>
                                        </div>
                                        <span class="badge badge-light border text-primary font-weight-bold p-2" style="font-size: 11px;">Belum Dinilai</span>
                                    </div>
                                <?php elseif ($m_expired): ?>
                                    <div class="alert alert-danger rounded-12 p-3 mb-3 font-weight-bold" style="font-size: 11px;">
                                        <i class="fi fi-rr-lock mr-1"></i> Tugas Terkunci: Waktu pengumpulan telah berakhir (Deadline: <?= date('d M Y, H:i', strtotime($m_t['deadline'])) ?>).
                                    </div>
                                <?php endif; ?>

                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-muted small mb-1">Upload Berkas Jawaban (PDF / DOCX / ZIP / Gambar)</label>
                                    <input type="file" name="file_jawaban" class="form-control-file p-2 border rounded-12" style="background: #F8FAFC; font-size: 12px;" <?= $is_locked ? 'disabled' : '' ?>>
                                    <?php if (!empty($m_t['file_jawaban'])): ?>
                                        <small class="text-success font-weight-bold mt-1 d-block" style="font-size: 10px;">
                                            <i class="fi fi-rr-file-check mr-1"></i> Berkas terunggah: <?= htmlspecialchars($m_t['file_jawaban']) ?>
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small mb-1">Catatan / Jawaban Teks</label>
                                    <textarea name="catatan_siswa" class="form-control rounded-12" rows="3" placeholder="Tuliskan catatan atau rangkuman jawabanmu di sini..." style="font-size: 12px; background: #F8FAFC;" <?= $is_locked ? 'disabled' : '' ?>><?= htmlspecialchars($m_t['catatan_siswa'] ?? '') ?></textarea>
                                </div>

                            </div>

                            <div class="modal-footer border-0 bg-light p-3">
                                <button type="button" class="btn btn-secondary font-weight-bold px-4" data-dismiss="modal" style="border-radius: 12px; font-size: 12px;">Tutup</button>

                                <?php if (!$is_locked): ?>
                                    <button type="button" onclick="confirmSubmitTugas(<?= $m_id ?>)" class="btn-upload-tugas px-4">
                                        <i class="fi fi-rr-paper-plane mr-1"></i> Kirim Jawaban
                                    </button>
                                    <button type="submit" id="btnRealSubmit<?= $m_id ?>" name="submit_tugas" class="d-none"></button>
                                <?php else: ?>
                                    <button disabled class="btn btn-secondary font-weight-bold px-4" style="border-radius: 12px; font-size: 12px;">
                                        <i class="fi fi-rr-lock mr-1"></i> Tugas Terkunci
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
    <?php endforeach;
    endif; ?>

    <!-- BOTTOM NAVIGATION BAR MOBILE SISWA -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="home">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="kehadiran.php" class="nav-item-mobile <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-qr-code" style="font-size: 22px;"></i>
            <span>Presensi</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <i class="fi fi-rr-comments"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            document.querySelectorAll('.reveal').forEach((el, i) => {
                setTimeout(() => {
                    el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, i * 120);
            });

            <?php if (!empty($swal_icon)): ?>
                Swal.fire({
                    icon: '<?= $swal_icon ?>',
                    title: '<?= $swal_title ?>',
                    text: '<?= $swal_text ?>',
                    customClass: {
                        popup: 'swal2-popup-custom',
                        title: 'swal2-title-custom',
                        htmlContainer: 'swal2-html-custom',
                        confirmButton: 'swal2-confirm-custom'
                    },
                    buttonsStyling: false
                });
            <?php endif; ?>
        });

        function confirmSubmitTugas(id) {
            Swal.fire({
                title: 'Kirim Jawaban Tugas?',
                text: 'Pastikan berkas dan catatan jawabanmu sudah benar. Jawaban yang sudah dikirim tidak dapat diubah kembali!',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Kirim Sekarang!',
                cancelButtonText: 'Batal',
                customClass: {
                    popup: 'swal2-popup-custom',
                    title: 'swal2-title-custom',
                    htmlContainer: 'swal2-html-custom',
                    confirmButton: 'swal2-confirm-custom',
                    cancelButton: 'swal2-cancel-custom'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('btnRealSubmit' + id).click();
                }
            });
        }

        function switchView(mode) {
            const gridContainer = document.getElementById('containerGrid');
            const listContainer = document.getElementById('containerList');
            const btnGrid = document.getElementById('btnGridMobile');
            const btnList = document.getElementById('btnListMobile');

            if (mode === 'list') {
                gridContainer.classList.add('d-none');
                listContainer.classList.remove('d-none');
                btnList.classList.add('active');
                btnGrid.classList.remove('active');
            } else {
                listContainer.classList.add('d-none');
                gridContainer.classList.remove('d-none');
                btnGrid.classList.add('active');
                btnList.classList.remove('active');
            }
        }
    </script>
</body>

</html>