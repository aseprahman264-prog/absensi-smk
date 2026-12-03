<?php
include '../includes/config.php';

if (!isset($_GET['id'])) {
    echo "ID Siswa tidak ditemukan!";
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

// Query Join untuk ambil nama_jurusan agar bisa menentukan warna
$query = mysqli_query($conn, "SELECT siswa.*, kelas.nama_kelas, jurusan.nama_jurusan 
                              FROM siswa 
                              LEFT JOIN kelas ON siswa.id_kelas = kelas.id_kelas 
                              LEFT JOIN jurusan ON kelas.id_jurusan = jurusan.id_jurusan
                              WHERE siswa.id = '$id'");
$data = mysqli_fetch_array($query);

if (!$data) {
    echo "Data tidak ditemukan!";
    exit;
}

// === LOGIKA WARNA JURUSAN ===
// Menggunakan fungsi sakti dari config.php
$nama_jur = isset($data['nama_jurusan']) ? $data['nama_jurusan'] : '';
$tema = getTemaJurusan($nama_jur);
$utama = $tema['utama']; // Warna utama (Biru/Orange/Hijau)
$soft  = $tema['soft'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kartu Siswa - <?= $data['nama'] ?></title>
    <style>
        /* Variabel CSS untuk kemudahan */
        :root {
            --theme-color: <?= $utama ?>;
            --soft-color: <?= $soft ?>;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            margin: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }

        .print-area {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
            justify-content: center;
            margin-top: 20px;
        }

        .card {
            width: 330px;
            height: 520px;
            border-radius: 20px;
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        /* SISI DEPAN - WARNA DINAMIS */
        .front {
            background: linear-gradient(180deg, #ffffff 32%, var(--theme-color) 32%);
            text-align: center;
        }

        .header-logo {
            padding: 25px 10px;
            height: 160px;
        }

        .logo-img {
            width: 55px;
            margin-bottom: 5px;
        }

        .sch-name {
            font-size: 15px;
            font-weight: 800;
            color: #1B2559;
            margin: 0;
            text-transform: uppercase;
        }

        .photo-wrap {
            width: 140px;
            height: 140px;
            margin: -30px auto 15px;
            border-radius: 50%;
            border: 6px solid white;
            overflow: hidden;
            background: #eee;
        }

        .photo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .info-user {
            color: white;
            padding: 0 15px;
        }

        .info-user h2 {
            font-size: 20px;
            margin: 0 0 5px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .info-user p {
            font-size: 12px;
            background: rgba(0, 0, 0, 0.2);
            display: inline-block;
            padding: 2px 15px;
            border-radius: 50px;
            margin: 0;
            text-transform: uppercase;
            font-weight: bold;
        }

        .nisn-box {
            margin-top: 35px;
            padding: 12px;
            background: rgba(255, 255, 255, 0.15);
            border-top: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* SISI BELAKANG - WARNA DINAMIS */
        .back {
            background: linear-gradient(135deg, var(--theme-color) 0%, #1B2559 100%);
            display: flex;
            flex-direction: column;
            padding: 30px 25px;
            color: white;
            text-align: center;
        }

        .back-header {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 1px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.4);
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .qr-container {
            background: white;
            padding: 15px;
            border-radius: 20px;
            display: inline-block;
            margin: 10px auto;
        }

        .qr-img {
            width: 165px;
            height: 165px;
            display: block;
        }

        .uid-label {
            margin-top: 10px;
            font-family: monospace;
            font-size: 13px;
            font-weight: bold;
        }

        .rules {
            font-size: 10px;
            text-align: left;
            line-height: 1.5;
            margin: 20px 0;
            background: rgba(0, 0, 0, 0.1);
            padding: 10px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .signature {
            margin-top: auto;
            text-align: right;
            position: relative;
        }

        .signature p {
            margin: 2px 0;
            font-size: 11px;
        }

        .stamp-img {
            position: absolute;
            width: 70px;
            right: 20px;
            bottom: 20px;
            opacity: 0.7;
            filter: brightness(0) invert(1);
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                background: white;
                padding: 0;
            }

            .card {
                box-shadow: none;
                border: 1px solid #eee;
                margin: 5px;
            }
        }

        .btn-print {
            background: var(--theme-color);
            color: white;
            padding: 15px 35px;
            border: none;
            border-radius: 50px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 15px var(--soft-color);
            margin-bottom: 20px;
            transition: 0.3s;
        }

        .btn-print:hover {
            transform: scale(1.05);
        }
    </style>
</head>

<body>

    <button class="btn-print no-print" onclick="window.print()">🖨️ CETAK KARTU SISWA</button>

    <div class="print-area">
        <div class="card front">
            <div class="header-logo">
                <img src="../assets/img/logo.png" class="logo-img">
                <p class="sch-name">SMK PUTRA KABANDUNGAN</p>
            </div>

            <div class="photo-wrap">
                <?php if ($data['foto'] != "" && file_exists("../assets/img/siswa/" . $data['foto'])): ?>
                    <img src="../assets/img/siswa/<?= $data['foto'] ?>">
                <?php else: ?>
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($data['nama']) ?>&background=<?= str_replace('#', '', $utama) ?>&color=fff&size=150">
                <?php endif; ?>
            </div>

            <div class="info-user">
                <h2><?= $data['nama'] ?></h2>
                <p><?= $data['nama_jurusan'] ?></p>
                <div style="margin-top: 5px; font-size: 11px; font-weight: bold;">KELAS: <?= $data['nama_kelas'] ?></div>

                <div class="nisn-box">
                    <small style="display:block; font-size: 9px; opacity: 0.8;">NOMOR INDUK SISWA</small>
                    <span style="font-size: 17px; font-weight: bold; letter-spacing: 2px;"><?= $data['nis'] ?></span>
                </div>
            </div>
            <div style="position: absolute; bottom: 0; width: 100%; height: 10px; background: rgba(255,255,255,0.3);"></div>
        </div>

        <div class="card back">
            <div class="back-header">STUDENT IDENTIFICATION CARD</div>

            <div class="qr-container">
                <img src="https://quickchart.io/qr?text=<?= (!empty($data['uid_qr'])) ? $data['uid_qr'] : $data['nis'] ?>&size=200&margin=1" class="qr-img">
            </div>

            <div class="uid-label">
                ID RFID: <?= (!empty($data['uid_rfid'])) ? $data['uid_rfid'] : '-' ?>
            </div>

            <div class="rules">
                <ol style="padding-left: 15px; margin: 0;">
                    <li>Kartu ini wajib dibawa setiap hari sekolah.</li>
                    <li>Digunakan untuk Presensi & Pinjam Buku Perpus.</li>
                    <li>Kehilangan kartu segera lapor ke bagian Kesiswaan.</li>
                    <li>Kartu dilarang dipindahtangankan ke orang lain.</li>
                </ol>
            </div>

            <div class="signature">
                <p>Kepala Sekolah,</p>
                <br><br><br>
                <img src="../assets/img/stamp.png" class="stamp-img">
                <p><strong>Drs. Nama Kepala Sekolah</strong></p>
                <p style="opacity: 0.9;">NIP. 19827364552233</p>
            </div>
        </div>
    </div>

</body>

</html>