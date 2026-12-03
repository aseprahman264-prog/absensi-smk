<?php
include '../../includes/config.php';

// Ambil ID dari URL (yang dikirim JS tadi adalah angka 38)
if (!isset($_GET['id'])) {
    echo "ID/NIP Guru tidak ditemukan!";
    exit;
}

$identifier = mysqli_real_escape_string($conn, $_GET['id']);

// Query disesuaikan dengan kolom 'id' dan 'nip' yang ada di tabel kamu
$query_sql = "SELECT g.*, 
              GROUP_CONCAT(DISTINCT j.nama_jabatan SEPARATOR ' / ') as daftar_jabatan
              FROM guru g 
              LEFT JOIN guru_jabatan gj ON g.nip = gj.nip 
              LEFT JOIN master_jabatan j ON gj.id_jabatan = j.id_jabatan 
              WHERE g.id = '$identifier' OR g.nip = '$identifier' 
              GROUP BY g.id"; // Group by ID lebih aman karena ID pasti unik

$query = mysqli_query($conn, $query_sql);

if (!$query) {
    die("Gagal menjalankan query: " . mysqli_error($conn));
}

$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "Data Guru dengan ID/NIP ($identifier) tidak ditemukan!";
    exit;
}

// Mengambil data dari kolom-kolom yang kamu sebutkan tadi
$nama        = (!empty($data['nama'])) ? $data['nama'] : 'GURU';
$nip_display = (!empty($data['nip'])) ? $data['nip'] : '-';
$jabatan_raw = (!empty($data['daftar_jabatan'])) ? $data['daftar_jabatan'] : 'STAFF';
$rfid        = (!empty($data['uid_rfid'])) ? $data['uid_rfid'] : '-';
$foto        = (!empty($data['foto'])) ? $data['foto'] : 'default.jpg';
$qr_code     = (!empty($data['uid_qr'])) ? $data['uid_qr'] : $nip_display;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Chroma Elite - <?= $nama ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;600;900&family=Space+Grotesk:wght@500;700&display=swap');

        :root {
            --primary-grad: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #581c87 100%);
            --accent-color: #facc15;
            --glass: rgba(255, 255, 255, 0.1);
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            box-sizing: border-box;
        }

        body {
            background: #0f172a;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 0;
            margin: 0;
            font-family: 'Outfit', sans-serif;
            color: #fff;
        }

        /* --- UI CONTROLS --- */
        .no-print {
            margin-bottom: 40px;
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 15px;
            font-weight: 700;
            font-size: 12px;
            border: none;
            cursor: pointer;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .btn-print {
            background: var(--accent-color);
            color: #000;
            box-shadow: 0 10px 20px rgba(250, 204, 21, 0.3);
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* --- CARD CONTAINER --- */
        .card-container {
            display: flex;
            gap: 40px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .card {
            width: 380px;
            height: 580px;
            border-radius: 45px;
            position: relative;
            background: var(--primary-grad);
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 40px 80px rgba(0, 0, 0, 0.6);
        }

        /* Abstract Full Color Shapes */
        .card::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, #06b6d4 0%, transparent 70%);
            top: -100px;
            left: -100px;
            opacity: 0.4;
        }

        .card::after {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, #ec4899 0%, transparent 70%);
            bottom: -100px;
            right: -100px;
            opacity: 0.3;
        }

        /* Header */
        .card-header {
            padding: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 10;
        }

        .school-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-img {
            width: 45px;
            filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.5));
        }

        .school-name {
            font-weight: 900;
            font-size: 14px;
            line-height: 1;
            letter-spacing: 1px;
        }

        /* Photo Area */
        .photo-section {
            display: flex;
            justify-content: center;
            margin: 10px 0;
            position: relative;
            z-index: 10;
        }

        .photo-outer {
            width: 200px;
            height: 200px;
            padding: 10px;
            background: linear-gradient(45deg, var(--accent-color), #ec4899);
            border-radius: 60px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }

        .photo-inner {
            width: 100%;
            height: 100%;
            border-radius: 50px;
            overflow: hidden;
            background: #fff;
            border: 4px solid var(--primary-grad);
        }

        .photo-inner img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Info Section */
        .card-body {
            text-align: center;
            padding: 30px 40px;
            position: relative;
            z-index: 10;
        }

        .name-tag {
            font-size: 28px;
            font-weight: 900;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: -1px;
        }

        .id-tag {
            color: var(--accent-color);
            font-family: 'Space Grotesk';
            font-size: 14px;
            font-weight: 700;
            margin-top: 5px;
        }

        .job-pills {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 25px;
        }

        .pill {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 8px 18px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #e2e8f0;
        }

        /* Footer */
        .card-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 30px 40px;
            background: rgba(0, 0, 0, 0.2);
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 10;
        }

        .ver-label {
            font-size: 10px;
            font-weight: 300;
            opacity: 0.6;
            letter-spacing: 2px;
        }

        /* --- BACK CARD --- */
        .card-back {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .qr-wrapper {
            background: #fff;
            padding: 20px;
            border-radius: 35px;
            margin-bottom: 30px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
            border: 8px solid rgba(255, 255, 255, 0.1);
        }

        .qr-wrapper img {
            width: 160px;
            height: 160px;
        }

        .rules {
            font-size: 10px;
            text-align: center;
            line-height: 1.8;
            opacity: 0.5;
            padding: 0 40px;
            margin-top: 20px;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                background: #fff;
            }

            .card {
                box-shadow: none;
                border: 1px solid #eee;
                margin: 10px;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    <div class="no-print">
        <button class="btn btn-print" onclick="window.print()">Print Full Color Pass</button>
        <a href="profil_guru.php?nip=<?= $nip ?>" class="btn btn-back">Back to Dashboard</a>
    </div>

    <div class="card-container">
        <div class="card">
            <div class="card-header">
                <div class="school-info">
                    <img src="../../assets/img/logo.png" class="logo-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/2602/2602414.png'">
                    <div class="school-name">SMK PUTRA<br><span style="color: var(--accent-color)">KABANDUNGAN</span></div>
                </div>
                <div style="font-size: 10px; font-weight: 700; opacity: 0.4;">ID-SYSTEM</div>
            </div>

            <div class="photo-section">
                <div class="photo-outer">
                    <div class="photo-inner">
                        <?php
                        $foto_path = "../../assets/img/guru/" . $data['foto'];
                        $final_foto = (!empty($data['foto']) && file_exists($foto_path)) ? $foto_path : "https://ui-avatars.com/api/?name=" . urlencode($nama) . "&background=facc15&color=000&size=500&bold=true";
                        ?>
                        <img src="<?= $final_foto ?>">
                    </div>
                </div>
            </div>

            <div class="card-body">
                <h1 class="name-tag"><?= $nama ?></h1>
                <div class="id-tag">NIP. <?= $nip_display ?></div>

                <div class="job-pills">
                    <?php
                    $array_jabatan = explode(' / ', $jabatan_raw);
                    foreach ($array_jabatan as $jb) {
                        if (trim($jb) != "") echo "<div class='pill'>" . trim($jb) . "</div>";
                    }
                    ?>
                </div>
            </div>

            <div class="card-footer">
                <span class="ver-label">OFFICIAL PASS</span>
                <span class="ver-label">2026/2027</span>
            </div>
        </div>

        <div class="card card-back">
            <div class="ver-label" style="margin-bottom: 10px; opacity: 1; color: var(--accent-color);">AUTHENTICATION CODE</div>

            <div class="qr-wrapper">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=<?= urlencode($nip_display) ?>&bgcolor=ffffff&color=1e1b4b">
            </div>

            <div style="text-align: center;">
                <div style="font-size: 18px; font-weight: 900; letter-spacing: 5px;"><?= strtoupper($rfid) ?></div>
                <div style="font-size: 9px; opacity: 0.6; margin-top: 5px;">SCAN FOR DIGITAL ATTENDANCE</div>
            </div>

            <div class="rules">
                This document is a part of SMK Putra Kabandungan digital ecosystem.
                Keep this card visible at all times during school hours.
                Property of Educational Board.
            </div>
        </div>
    </div>

</body>

</html>