<?php
include '../../includes/config.php';

/** @var mysqli $conn */

if (!isset($_GET['id'])) {
    echo "ID Siswa tidak ditemukan!";
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

// 1. QUERY DATA SISWA
$query_sql = "SELECT s.*, k.nama_kelas, k.wali_kelas, j.nama_jurusan 
              FROM siswa s
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
              LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan
              WHERE s.id = '$id'";

$query = mysqli_query($conn, $query_sql);
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "Data Siswa tidak ditemukan!";
    exit;
}

// 2. QUERY DYNAMIC DARI TABEL SETTING / SETTING_SEKOLAH
$nama_kepsek = "Hermawanto, S.Sos.I.S.Pd.M.Pd";
$nip_kepsek  = "19750812 200501 1 004";
$nama_sekolah_db = "SMK PUTRA KABANDUNGAN";
$alamat_sekolah  = "Jl. Raya Kabandungan No. 12, Sukabumi";
$telp_sekolah    = "(0266) 123456 / 0858-8198-7904";
$email_sekolah   = "info@smkputrakabandungan.sch.id";

$q_setting = mysqli_query($conn, "SELECT * FROM setting LIMIT 1");
if (!$q_setting) {
    $q_setting = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
}

if ($q_setting && mysqli_num_rows($q_setting) > 0) {
    $d_setting = mysqli_fetch_assoc($q_setting);
    if (!empty($d_setting['kepsek'])) {
        $nama_kepsek = $d_setting['kepsek'];
    }
    if (!empty($d_setting['nip_kepsek'])) {
        $nip_kepsek = $d_setting['nip_kepsek'];
    }
    if (!empty($d_setting['nama_sekolah'])) {
        $nama_sekolah_db = strtoupper($d_setting['nama_sekolah']);
    }
    if (!empty($d_setting['alamat'])) {
        $alamat_sekolah = $d_setting['alamat'];
    }
    if (!empty($d_setting['no_telp']) || !empty($d_setting['telepon'])) {
        $telp_sekolah = !empty($d_setting['no_telp']) ? $d_setting['no_telp'] : $d_setting['telepon'];
    }
    if (!empty($d_setting['email'])) {
        $email_sekolah = $d_setting['email'];
    }
}

$nama         = (isset($data['nama'])) ? strtoupper($data['nama']) : 'NAMA SISWA';
$nis_display  = (isset($data['nis'])) ? $data['nis'] : '000.000.000';
$nisn_display = (!empty($data['nisn'])) ? $data['nisn'] : '-';
$kelas        = (isset($data['nama_kelas'])) ? $data['nama_kelas'] : '-';
$jurusan      = (isset($data['nama_jurusan'])) ? $data['nama_jurusan'] : '-';
$jk_display   = (isset($data['jenis_kelamin']) && $data['jenis_kelamin'] == 'P') ? 'Perempuan' : 'Laki-laki';
$alamat_disp  = (!empty($data['alamat'])) ? $data['alamat'] : '-';
$qr_code_data = (!empty($data['uid_qr'])) ? $data['uid_qr'] : $nis_display;

// Format Tempat, Tanggal Lahir
$tmp_lahir = !empty($data['tempat_lahir']) ? $data['tempat_lahir'] : '';
$tgl_lahir = (!empty($data['tgl_lahir']) && $data['tgl_lahir'] != '0000-00-00') ? date('d-m-Y', strtotime($data['tgl_lahir'])) : '';
if (!empty($tmp_lahir) && !empty($tgl_lahir)) {
    $ttl_display = $tmp_lahir . ', ' . $tgl_lahir;
} elseif (!empty($tmp_lahir)) {
    $ttl_display = $tmp_lahir;
} elseif (!empty($tgl_lahir)) {
    $ttl_display = $tgl_lahir;
} else {
    $ttl_display = '-';
}

$tema = getTemaJurusan($jurusan);
$primary = $tema['utama'];

$foto_path = "../../assets/img/siswa/" . $data['foto'];
$raw_foto = (!empty($data['foto']) && file_exists($foto_path)) ? $foto_path : "https://ui-avatars.com/api/?name=" . urlencode($nama) . "&background=" . str_replace('#', '', $primary) . "&color=fff&size=500&bold=true";

// CEK FOTO TTD & STEMPEL KEPALA SEKOLAH (DENGAN BYPASS CACHE)
$ttd_path_relative = "../../assets/img/ttd_kepsek.png";
$has_ttd = file_exists($ttd_path_relative);
$ttd_src = $ttd_path_relative . "?v=" . time();

// SVG DOT PATTERNS HD
$svg_dot_front = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='22' height='22'><circle cx='4' cy='4' r='1.5' fill='rgba(255,255,255,0.45)'/></svg>";
$svg_dot_back  = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='22' height='22'><circle cx='4' cy='4' r='1.5' fill='%2394a3b8'/></svg>";
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>KARTU PELAJAR - <?= $nama ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Space+Grotesk:wght@500;700&display=swap');

        :root {
            --primary: <?= $primary ?>;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            background: #f1f5f9;
            font-family: 'Plus Jakarta Sans', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 0;
            margin: 0;
        }

        .no-print {
            margin-bottom: 30px;
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 12px 22px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            border: none;
            color: white;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .card-container {
            display: flex;
            gap: 25px;
            align-items: flex-start;
        }

        .id-card-wrapper {
            width: 338px;
            height: 536px;
            position: relative;
        }

        .id-card {
            width: 338px !important;
            height: 536px !important;
            border-radius: 0px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
            background: white;
        }

        /* --- SISI DEPAN --- */
        .card-front {
            background: var(--primary) !important;
            color: white;
        }

        .dot-pattern-front {
            position: absolute;
            inset: 0;
            background-image: url("<?= $svg_dot_front ?>");
            background-repeat: repeat;
            z-index: 2;
            pointer-events: none;
        }

        .front-wave-1 {
            position: absolute;
            top: -10%;
            left: -10%;
            width: 90%;
            height: 65%;
            background: rgba(255, 255, 255, 0.25);
            border-radius: 40% 60% 80% 30%;
            z-index: 1;
        }

        .front-wave-2 {
            position: absolute;
            top: 15%;
            right: -15%;
            width: 80%;
            height: 55%;
            background: rgba(0, 0, 0, 0.15);
            border-radius: 50% 30% 20% 60%;
            z-index: 1;
        }

        .rfid-icon {
            position: absolute;
            top: 18px;
            right: 18px;
            font-size: 20px;
            color: rgba(255, 255, 255, 0.85);
            z-index: 10;
            transform: rotate(90deg);
        }

        .header {
            padding: 14px 20px 0px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 5px;
            z-index: 10;
            position: relative;
        }

        .logo-box {
            width: 42px;
            height: 42px;
            background: white;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
        }

        .logo-box img {
            width: 35px;
            height: 35px;
            object-fit: contain;
        }

        .photo-wrap {
            margin: 6px auto 0px;
            position: relative;
            z-index: 10;
            display: flex;
            justify-content: center;
        }

        .photo-main {
            width: 105px !important;
            height: 130px !important;
            border-radius: 12px;
            object-fit: cover !important;
            object-position: center top !important;
            border: 3px solid white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
            display: block;
            background: rgba(255, 255, 255, 0.2);
        }

        .content {
            padding: 0 16px;
            flex-grow: 1;
            z-index: 10;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-top: 4px;
        }

        .name {
            font-size: 15.5px;
            font-weight: 800;
            margin: 0;
            line-height: 1.2;
            letter-spacing: -0.2px;
        }

        .nis-sub {
            opacity: 0.95;
            font-family: 'Space Grotesk';
            font-weight: 700;
            font-size: 10px;
            margin-top: 2px;
            margin-bottom: 4px;
            display: flex;
            gap: 6px;
            align-items: center;
            justify-content: center;
        }

        /* CARD BIODATA DEPAN TRANSPARAN GLASSMORPHISM */
        .info-card-container {
            background: rgba(255, 255, 255, 0.22) !important;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: #ffffff;
            border-radius: 12px;
            padding: 6px 10px;
            width: 100%;
            border: 1px solid rgba(255, 255, 255, 0.35);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            gap: 3px;
            text-align: left;
        }

        .info-row {
            display: flex;
            align-items: flex-start;
            font-size: 9.5px;
            line-height: 1.25;
        }

        .info-label {
            font-weight: 700;
            color: rgba(255, 255, 255, 0.95);
            width: 82px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 8.5px;
            text-transform: uppercase;
        }

        .info-val {
            font-weight: 700;
            color: #ffffff;
            font-size: 9.5px;
            word-break: break-word;
        }

        /* SEKSI TTD KEPALA SEKOLAH (RATA KIRI) */
        .ttd-section {
            margin-top: auto;
            margin-bottom: 0px;
            width: 100%;
            display: flex;
            justify-content: flex-end;
        }

        .ttd-box-plain {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            font-size: 7.5px;
            line-height: 1.2;
            color: white;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
            min-width: 125px;
        }

        .ttd-image-area {
            height: 58px;
            width: 125px;
            margin: 1px 0;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            position: relative;
        }

        .ttd-image-area img {
            max-height: 100%;
            max-width: 100%;
            object-fit: contain;
        }

        .validity-text {
            margin-top: 2px;
            margin-bottom: 3px;
            font-size: 7.5px;
            opacity: 0.95;
            font-weight: 600;
            font-style: italic;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            z-index: 10;
        }

        /* --- SISI BELAKANG --- */
        .card-back {
            background: #ffffff !important;
        }

        .dot-pattern-back {
            position: absolute;
            inset: 0;
            background-image: url("<?= $svg_dot_back ?>");
            background-repeat: repeat;
            z-index: 2;
            pointer-events: none;
        }

        .back-ornament-orange {
            position: absolute;
            top: -20px;
            left: -20px;
            width: 250px;
            height: 180px;
            background: #FF8F00;
            border-radius: 0 0 100px 100px;
            transform: rotate(-15deg);
            z-index: 1;
        }

        .back-ornament-blue-bottom {
            position: absolute;
            bottom: -30px;
            right: -20px;
            width: 220px;
            height: 180px;
            background: #00ACC1;
            border-radius: 100px 0 0 0;
            z-index: 1;
        }

        .back-inner {
            z-index: 10;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            padding: 16px 14px;
        }

        .glass-label-orange {
            background: rgba(255, 143, 0, 0.55);
            backdrop-filter: blur(8px);
            padding: 5px 18px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        /* KOTAK TATA TERTIB BATAS BAWAH DINAIKKAN KE 156px (TIDAK MENUTUPI ORNAMEN BIRU SAMA SEKALI) */
        .back-info-box-transparan {
            position: absolute;
            top: 48px;
            bottom: 156px;
            /* Naik lebih atas agar ornamen biru bersih 100% */
            left: 14px;
            right: 14px;
            background: rgba(255, 255, 255, 0.52) !important;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 8px 11px;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.75);
            display: flex;
            flex-direction: column;
            justify-content: space-around;
        }

        /* BOTTOM AREA (SEJAJAR ANTARA INFO KONTAK SEKOLAH & QR CODE) */
        .bottom-info-row {
            position: absolute;
            bottom: 44px;
            left: 14px;
            right: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            z-index: 12;
        }

        .school-contact-card {
            flex: 1;
            background: rgba(255, 255, 255, 0.65) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 131, 143, 0.3);
            border-radius: 12px;
            padding: 5px 8px;
            display: flex;
            flex-direction: column;
            gap: 3px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 7.8px;
            color: #1e293b;
            font-weight: 600;
        }

        .contact-item i {
            color: #00838f;
            font-size: 8px;
            flex-shrink: 0;
        }

        .qr-frame-bottom-right {
            background: white;
            padding: 5px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            border: 1px solid rgba(0, 131, 143, 0.2);
            flex-shrink: 0;
        }

        .footer-address-card-blue {
            position: absolute;
            bottom: 8px;
            left: 50%;
            transform: translateX(-50%);
            width: calc(100% - 24px);
            padding: 6px 12px;
            background: rgba(0, 131, 143, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            z-index: 10;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>

    <div class="no-print">
        <a href="data_siswa.php" class="btn" style="background: #334155;">← KEMBALI</a>
        <button class="btn" style="background: #2563eb;" onclick="downloadSingleCard('card-front', 'DEPAN')">
            <i class="fi fi-br-download"></i> KARTU DEPAN (JPG HD)
        </button>
        <button class="btn" style="background: #ea580c;" onclick="downloadSingleCard('card-back', 'BELAKANG')">
            <i class="fi fi-br-download"></i> KARTU BELAKANG (JPG HD)
        </button>
    </div>

    <div class="card-container">

        <!-- SISI DEPAN -->
        <div class="id-card-wrapper">
            <div class="id-card card-front" id="card-front">
                <div class="rfid-icon" title="RFID Multi-Gateway"><i class="fi fi-br-wifi"></i></div>

                <div class="dot-pattern-front"></div>
                <div class="front-wave-1"></div>
                <div class="front-wave-2"></div>

                <div class="header">
                    <div class="logo-box">
                        <img src="../../assets/img/logo.png" crossorigin="anonymous">
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: center; text-align: center;">
                        <div style="font-weight: 800; font-size: 13.5px; line-height: 1.1; letter-spacing: 0.3px;"><?= $nama_sekolah_db ?></div>
                        <span style="font-size: 7.5px; font-weight: 700; opacity: 0.95; letter-spacing: 1px; text-transform: uppercase; margin-top: 2px;">KARTU TANDA PELAJAR</span>
                    </div>
                </div>

                <div class="photo-wrap">
                    <img src="<?= $raw_foto ?>" class="photo-main" crossorigin="anonymous">
                </div>

                <div class="content">
                    <h1 class="name"><?= $nama ?></h1>

                    <div class="nis-sub">
                        <span>NIS: <strong><?= $nis_display ?></strong></span>
                        <span style="opacity: 0.5;">|</span>
                        <span>NISN: <strong><?= $nisn_display ?></strong></span>
                    </div>

                    <!-- CARD BIODATA DEPAN TRANSPARAN GLASSMORPHISM -->
                    <div class="info-card-container">
                        <div class="info-row">
                            <div class="info-label"><i class="fi fi-br-calendar" style="font-size: 8px;"></i> TTL</div>
                            <div style="margin-right: 4px;">:</div>
                            <div class="info-val"><?= htmlspecialchars($ttl_display) ?></div>
                        </div>

                        <div class="info-row">
                            <div class="info-label"><i class="fi fi-br-user" style="font-size: 8px;"></i> J. Kelamin</div>
                            <div style="margin-right: 4px;">:</div>
                            <div class="info-val"><?= $jk_display ?></div>
                        </div>

                        <div class="info-row">
                            <div class="info-label"><i class="fi fi-br-school" style="font-size: 8px;"></i> Kelas</div>
                            <div style="margin-right: 4px;">:</div>
                            <div class="info-val"><?= $kelas ?></div>
                        </div>

                        <div class="info-row">
                            <div class="info-label"><i class="fi fi-br-settings-sliders" style="font-size: 8px;"></i> Jurusan</div>
                            <div style="margin-right: 4px;">:</div>
                            <div class="info-val" style="font-size: 9px;"><?= $jurusan ?></div>
                        </div>

                        <div class="info-row">
                            <div class="info-label"><i class="fi fi-br-marker" style="font-size: 8px;"></i> Alamat</div>
                            <div style="margin-right: 4px;">:</div>
                            <div class="info-val" style="font-size: 8.8px; font-weight: 600; line-height: 1.25;"><?= htmlspecialchars($alamat_disp) ?></div>
                        </div>
                    </div>

                    <!-- SEKSI TTD KEPALA SEKOLAH (RATA KIRI) -->
                    <div class="ttd-section">
                        <div class="ttd-box-plain">
                            <span>Kabandungan, <?= date('d M Y') ?></span>
                            <span style="font-weight: 700; margin-top: 1px;">Kepala Sekolah</span>

                            <div class="ttd-image-area">
                                <?php if ($has_ttd): ?>
                                    <img src="<?= $ttd_src ?>" crossorigin="anonymous">
                                <?php else: ?>
                                    <span style="font-size: 6px; font-style: italic; opacity: 0.65;">( TTD / Stempel )</span>
                                <?php endif; ?>
                            </div>

                            <span style="font-weight: 800; text-decoration: underline;"><?= $nama_kepsek ?></span>
                            <span style="font-size: 6.5px; opacity: 0.9;">NIP. <?= $nip_kepsek ?></span>
                        </div>
                    </div>

                    <div class="validity-text">
                        <i class="fi fi-br-info" style="font-size: 7px;"></i>
                        <span>Kartu ini berlaku selama menjadi siswa/i <?= ucwords(strtolower($nama_sekolah_db)) ?></span>
                    </div>

                </div>

                <div style="background: white; padding: 6px 16px; display: flex; justify-content: space-between; align-items: center; z-index: 10; margin-top: auto;">
                    <div style="display: flex; align-items: center; gap: 5px; color: #64748b;">
                        <i class="fi fi-br-user-tag" style="font-size: 9.5px; color: var(--primary);"></i>
                        <span style="font-weight: 800; font-size: 8.5px; color: #1e293b; letter-spacing: 0.5px;">STUDENT CARD</span>
                    </div>

                    <div style="background: #10b981; color: white; padding: 3px 8px; border-radius: 6px; font-size: 7.5px; font-weight: 800; display: flex; align-items: center; gap: 4px;">
                        <i class="fi fi-br-badge-check" style="font-size: 8.5px;"></i>
                        <span>VERIFIED</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- SISI BELAKANG -->
        <div class="id-card-wrapper">
            <div class="id-card card-back" id="card-back">
                <img src="../../assets/img/logo.png" style="position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%); width: 170px; opacity: 0.05; filter: grayscale(1); pointer-events: none; z-index: 0;">

                <div class="dot-pattern-back"></div>
                <div class="back-ornament-orange"></div>
                <div class="back-ornament-blue-bottom"></div>

                <div class="back-inner">
                    <!-- HEADER BADGE -->
                    <div class="glass-label-orange">
                        <div style="color: white; font-weight: 800; font-size: 11px; letter-spacing: 1.2px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                            <i class="fi fi-br-fingerprint" style="font-size: 12px;"></i>
                            <span>SMART ATTENDANCE SYSTEM</span>
                        </div>
                    </div>

                    <!-- TATA TERTIB (BERSIH DI ATAS ORNAMEN BIRU) -->
                    <div class="back-info-box-transparan">
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Kartu ini berlaku selama pemiliknya berstatus siswa/(i) resmi</strong> <?= ucwords(strtolower($nama_sekolah_db)) ?>.</span>
                        </p>
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Wajib dibawa setiap hari sekolah</strong> untuk fasilitas presensi mandiri & perpus.</span>
                        </p>
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Kartu tidak boleh dipinjamkan atau dipergunakan</strong> oleh orang lain.</span>
                        </p>
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Dilarang mencoret, merusak, atau memalsukan</strong> data fisik kartu ini.</span>
                        </p>
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Jagalah fisik kartu & QR Code</strong> agar dapat terdeteksi mesin scanner.</span>
                        </p>
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Jika kehilangan / menemukan kartu ini</strong>, harap segera hubungi Sekolah.</span>
                        </p>
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Wajib mengembalikan kartu ini</strong> saat telah lulus / pindah sekolah.</span>
                        </p>
                        <p style="font-size: 8.5px; margin: 0; color: #0f172a; line-height: 1.3; display: flex; gap: 5px; align-items: flex-start;">
                            <span style="color: #ea580c; font-size: 8px; margin-top: 1px;">■</span>
                            <span><strong>Penyalahgunaan kartu akan ditindak tegas</strong> sesuai tata tertib berlaku.</span>
                        </p>
                    </div>

                    <!-- AREA SEJAJAR: CARD INFO KONTAK SEKOLAH (KIRI) & QR CODE (KANAN) -->
                    <div class="bottom-info-row">
                        <!-- KONTAK SEKOLAH TRANSPARAN -->
                        <div class="school-contact-card">
                            <div class="contact-item">
                                <i class="fi fi-br-marker"></i>
                                <span style="max-height: 18px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;"><?= htmlspecialchars($alamat_sekolah) ?></span>
                            </div>
                            <div class="contact-item">
                                <i class="fi fi-br-phone-call"></i>
                                <span><?= htmlspecialchars($telp_sekolah) ?></span>
                            </div>
                            <div class="contact-item">
                                <i class="fi fi-br-envelope"></i>
                                <span style="max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($email_sekolah) ?></span>
                            </div>
                        </div>

                        <!-- QR CODE SUPER HD -->
                        <div class="qr-frame-bottom-right">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=<?= urlencode($qr_code_data) ?>&color=00838F" style="width: 66px; height: 66px; display: block;" crossorigin="anonymous">
                        </div>
                    </div>

                    <div class="footer-address-card-blue">
                        <img src="../../assets/img/logo.png" style="width: 20px;" crossorigin="anonymous">
                        <div style="color: white; display: flex; flex-direction: column; text-align: center; gap: 1px;">
                            <strong style="font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.1;"><?= $nama_sekolah_db ?></strong>
                            <span style="font-size: 6.5px; opacity: 0.85; display: flex; align-items: center; justify-content: center; gap: 3px;">
                                <i class="fi fi-br-copyright" style="font-size: 6.5px;"></i>
                                Smart Attendance & Student Identification System
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- SCRIPT EXPORT SUPER HD ULTRA DPI -->
    <script>
        function downloadSingleCard(elementId, jenis) {
            const element = document.getElementById(elementId);

            html2canvas(element, {
                useCORS: true,
                allowTaint: true,
                scale: 6,
                width: 338,
                height: 536,
                backgroundColor: null,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high'
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'KARTU_PELAJAR_' + jenis + '_<?= str_replace(" ", "_", $nama) ?>.jpg';
                link.href = canvas.toDataURL("image/jpeg", 1.0);
                link.click();
            });
        }
    </script>
</body>

</html>