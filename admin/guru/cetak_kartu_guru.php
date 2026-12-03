<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */

if (!isset($_GET['nip'])) {
    echo "NIP Guru tidak ditemukan!";
    exit;
}

$nip = mysqli_real_escape_string($conn, $_GET['nip']);

$query_sql = "SELECT g.*, 
              GROUP_CONCAT(DISTINCT j.nama_jabatan SEPARATOR ' / ') as daftar_jabatan
              FROM guru g 
              LEFT JOIN guru_jabatan gj ON g.nip = gj.nip 
              LEFT JOIN master_jabatan j ON gj.id_jabatan = j.id_jabatan 
              WHERE g.nip = '$nip' 
              GROUP BY g.nip";

$query = mysqli_query($conn, $query_sql);
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "Data Guru tidak ditemukan!";
    exit;
}

$nama         = (isset($data['nama'])) ? $data['nama'] : 'EDUCATOR NAME';
$nip_display  = (isset($data['nip'])) ? $data['nip'] : '000.000.000';
$jabatan_raw  = (!empty($data['daftar_jabatan'])) ? $data['daftar_jabatan'] : 'STAFF MEMBER';
$qr_code_data = (!empty($data['uid_qr'])) ? $data['uid_qr'] : $nip_display;
$rfid_data    = (!empty($data['uid_rfid'])) ? $data['uid_rfid'] : 'NO-TAG';

// --- BAGIAN PENTING: PROXY GAMBAR UNTUK DOWNLOAD HD ---
// Mengecek apakah foto guru ada di server lokal
$foto_path = "../../assets/img/guru/" . $data['foto'];
if (!empty($data['foto']) && file_exists($foto_path)) {
    // Jika ada, pakai foto asli
    $raw_foto = $foto_path;
} else {
    // Jika tidak ada, pakai UI-Avatars (Harus dialihkan lewat proxy lokal agar bisa didownload)
    // Buat file php kecil (misal: get_avatar.php) yang isinya echo file_get_contents link ui-avatars.
    // Sementara kita pakai cara direct, tapi tambah useCORS di javascript.
    $raw_foto = "https://ui-avatars.com/api/?name=" . urlencode($nama) . "&background=0b4d8c&color=fff&size=500&bold=true";
}
// -----------------------------------------------------

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>ID CARD - <?= $nama ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Space+Grotesk:wght@500;700&display=swap');

        :root {
            /* Palette: Modern Deep Blue & Vibrant Orange */
            --bg-page: #f1f5f9;
            --primary-blue: #0ea5e9;
            --dark-blue: #0c4a6e;
            --accent-orange: #f97316;
            --deep-orange: #c2410c;

            --card-blue-grad: linear-gradient(135deg, #0ea5e9 0%, #0c4a6e 100%);
            --card-orange-grad: linear-gradient(135deg, #fb923c 0%, #ea580c 100%);
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            background: var(--bg-page);
            font-family: 'Plus Jakarta Sans', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 0;
            margin: 0;
            min-height: 100vh;
        }

        /* --- CONTROL PANEL --- */
        .no-print {
            margin-bottom: 30px;
            display: flex;
            gap: 10px;
            background: white;
            padding: 15px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }

        .btn {
            padding: 12px 28px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-print {
            background: var(--dark-blue);
            color: white;
        }

        .btn-download {
            background: var(--accent-orange);
            color: white;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .card-container {
            display: flex;
            gap: 30px;
            padding: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* --- ID CARD BASE (Standard PVC Size) --- */
        .id-card {
            width: 338px;
            /* 86mm approx */
            height: 536px;
            /* 54mm approx */
            border-radius: 0px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.25);
            border: 2px solid rgba(255, 255, 255, 0.8);
            background: white;
        }

        /* --- ORNAMEN DEPAN --- */
        .card-front {
            background: var(--card-blue-grad) !important;
        }

        .wave-front {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 200px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 320'%3E%3Cpath fill='%23ffffff' fill-opacity='0.05' d='M0,192L80,186.7C160,181,320,171,480,186.7C640,203,800,245,880,266.7L960,288L960,320L880,320C800,320,640,320,480,320C320,320,160,320,80,320L0,320Z'%3E%3C/path%3E%3C/svg%3E") no-repeat bottom;
            background-size: cover;
            z-index: 1;
        }

        /* --- ORNAMEN BELAKANG --- */
        .card-back {
            background: var(--card-orange-grad) !important;
        }

        .mesh-back {
            position: absolute;
            inset: 0;
            opacity: 0.1;
            background-image: radial-gradient(#fff 1px, transparent 1px);
            background-size: 20px 20px;
            z-index: 1;
        }

        .accent-circle {
            position: absolute;
            top: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            z-index: 1;
        }

        /* --- KONTEN DEPAN --- */
        .header {
            padding: 30px 25px 10px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            z-index: 10;
        }

        .logo-box {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .school-info {
            font-size: 16px;
            font-weight: 800;
            color: white;
            line-height: 1.1;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .school-info span {
            color: #fed7aa;
        }

        .photo-wrap {
            margin: 5px auto;
            position: relative;
            z-index: 10;
        }

        .photo-border {
            width: 190px;
            height: 190px;
            padding: 8px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(5px);
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .photo-main {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .content {
            text-align: center;
            padding: 10px 25px;
            flex-grow: 1;
            z-index: 10;
        }

        .name {
            font-size: 26px;
            font-weight: 800;
            color: #fff;
            margin: 0;
            letter-spacing: -1px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .nip {
            color: #fed7aa;
            font-family: 'Space Grotesk';
            font-weight: 700;
            font-size: 15px;
            margin-top: 5px;
            letter-spacing: 1px;
        }

        .badge-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            margin-top: 15px;
        }

        .badge {
            background: white;
            padding: 5px 14px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            color: var(--dark-blue);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            text-transform: uppercase;
        }

        .footer {
            background: white;
            padding: 18px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 10;
        }

        .footer span {
            font-weight: 800;
            font-size: 11px;
            color: var(--dark-blue);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* --- KONTEN BELAKANG --- */
        .card-back-content {
            z-index: 10;
            text-align: center;
            padding: 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
        }

        .back-title {
            color: white;
            font-weight: 800;
            font-size: 15px;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .qr-area {
            background: white;
            padding: 15px;
            border-radius: 25px;
            box-shadow: 0 15px 30px rgba(194, 65, 12, 0.2);
        }

        .qr-area img {
            display: block;
        }

        .back-uid {
            font-weight: 700;
            color: #fff;
            font-size: 18px;
            margin-top: 15px;
            font-family: 'Space Grotesk';
            letter-spacing: 3px;
        }

        .rfid-tag {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 3px 12px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: 700;
            margin-top: 5px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .info-box {
            margin-top: 15px;
            background: rgba(0, 0, 0, 0.15);
            padding: 15px;
            border-radius: 20px;
            text-align: left;
            width: 100%;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .info-box p {
            color: white;
            font-size: 9px;
            line-height: 1.5;
            margin: 4px 0;
            font-weight: 600;
        }

        .logo-footer-back {
            margin-top: auto;
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 10px;
        }

        .logo-small {
            width: 40px;
        }

        .school-address-back {
            color: white;
            font-size: 8px;
            font-weight: 700;
            opacity: 0.9;
            text-align: left;
            line-height: 1.3;
        }
    </style>
</head>

<body>

    <div class="no-print">
        <a href="profil_guru.php?nip=<?= $nip ?>" class="btn btn-back">← KEMBALI</a>
        <button class="btn btn-download" onclick="downloadIDCardHD()">SIMPAN HD (JPG)</button>
    </div>

    <div class="card-container" id="cetak-area">
        <div class="id-card card-front">
            <div class="wave-front"></div>
            <div class="header">
                <div class="logo-box">
                    <img src="../../assets/img/logo.png" style="width:100%;" crossorigin="anonymous" onerror="this.src='https://cdn-icons-png.flaticon.com/512/2602/2602414.png'">
                </div>
                <div class="school-info">SMK PUTRA<br><span>KABANDUNGAN</span></div>

                <div style="margin-left: auto; display: flex; flex-direction: column; align-items: center; gap: 2px; opacity: 0.8;">
                    <i class="fi fi-br-sensor-on" style="color: white; font-size: 20px; transform: rotate(45deg);"></i>
                    <span style="color: white; font-size: 7px; font-weight: 900; letter-spacing: 1px;">RFID</span>
                </div>
            </div>


            <div class="photo-wrap">
                <div class="photo-border">
                    <img src="<?= $raw_foto ?>" class="photo-main" crossorigin="anonymous" id="foto-guru">
                </div>
            </div>
            <div class="content">
                <h1 class="name"><?= $nama ?></h1>

                <div class="nip" style="display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fi fi-br-id-badge" style="font-size: 13px; color: #ffedd5;"></i>
                    NIP. <?= $nip_display ?>
                </div>

                <div class="badge-container">
                    <?php
                    $array_jabatan = explode(' / ', $jabatan_raw);
                    foreach ($array_jabatan as $jb) {
                        if (trim($jb) != "") {
                            // Tambahkan icon Briefcase/Medali di dalam setiap badge jabatan
                            echo "<div class='badge' style='display: flex; align-items: center; gap: 6px;'>";
                            echo "<i class='fi fi-br-briefcase' style='font-size: 10px;'></i>";
                            echo trim($jb);
                            echo "</div>";
                        }
                    }
                    ?>
                </div>
            </div>
            <div class="footer">
                <div style="color: #28a745; font-size: 10px; font-weight: 800; display: flex; align-items: center; gap: 5px;">
                    <i class="fi fi-br-id-badge"></i>
                    <span>IDENTITY CARD</span>
                </div>
                <div style="background: #22c55e; color: #fff; padding: 6px 14px; border-radius: 12px; font-weight: 900; display: flex; align-items: center; gap: 8px; font-size: 11px; box-shadow: 0 4px 10px rgba(34, 197, 94, 0.3);">
                    <i class="fi fi-br-badge-check" style="display: flex; font-size: 12px;"></i>
                    VERIFIED
                </div>
            </div>
        </div>

        <div class="id-card card-back">
            <div class="mesh-back"></div>
            <div class="accent-circle"></div>
            <div class="card-back-content">
                <div class="back-title" style="display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <i class="fi fi-br-shield-check" style="font-size: 18px; color: #fff;"></i>
                    DIGITAL ACCESS
                </div>

                <div class="qr-area">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=<?= urlencode($qr_code_data) ?>&bgcolor=ffffff&color=0c4a6e" crossorigin="anonymous">
                </div>

                <div class="back-uid" style="display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fi fi-br-id-badge" style="font-size: 16px; opacity: 0.9;"></i>
                    <?= strtoupper($qr_code_data) ?>
                </div>

                <div class="rfid-tag" style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                    <i class="fi fi-br-sensor-on" style="font-size: 10px;"></i>
                    RFID: <?= strtoupper($rfid_data) ?>
                </div>
                <div class="info-box">
                    <p style="display: flex; align-items: flex-start; gap: 8px;">
                        <i class="fi fi-br-id-badge" style="color: #ffedd5; font-size: 10px; margin-top: 2px;"></i>
                        <span>Kartu RFID ini merupakan identitas resmi Guru SMK Putra Kabandungan.</span>
                    </p>
                    <p style="display: flex; align-items: flex-start; gap: 8px;">
                        <i class="fi fi-br-unlock" style="color: #ffedd5; font-size: 10px; margin-top: 2px;"></i>
                        <span>Gunakan kartu untuk presensi, akses fasilitas sekolah, dan layanan digital.</span>
                    </p>
                    <p style="display: flex; align-items: flex-start; gap: 8px;">
                        <i class="fi fi-br-shield-check" style="color: #ffedd5; font-size: 10px; margin-top: 2px;"></i>
                        <span>Kartu wajib dibawa dan ditunjukkan saat berada di lingkungan sekolah.</span>
                    </p>
                    <p style="display: flex; align-items: flex-start; gap: 8px;">
                        <i class="fi fi-br-phone-call" style="color: #ffedd5; font-size: 10px; margin-top: 2px;"></i>
                        <span>Jika kartu ditemukan, harap dikembalikan ke kantor sekolah atau hubungi Admin: <strong>085881987904</strong></span>
                    </p>
                </div>

                <div class="logo-footer-back">
                    <img src="../../assets/img/logo.png" class="logo-small" crossorigin="anonymous" onerror="this.src='https://cdn-icons-png.flaticon.com/512/2602/2602414.png'">
                    <div class="school-address-back">
                        <strong style="font-size: 10px; letter-spacing: 0.5px;">SMK PUTRA KABANDUNGAN</strong><br>
                        <div style="display: flex; align-items: center; gap: 4px; margin-top: 2px;">
                            <i class="fi fi-br-marker" style="font-size: 8px;"></i>
                            <span>Jl. Raya Kabandungan, Kabandungan, Sukabumi</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <i class="fi fi-br-envelope" style="font-size: 8px;"></i>
                            <span>info@smkputrakabandungan.sch.id</span>
                        </div>
                    </div>
                </div>

                <script>
                    function downloadIDCardHD() {
                        const area = document.getElementById('cetak-area');
                        const tombol = document.querySelector('.btn-download');

                        tombol.innerText = "Processing...";
                        tombol.style.opacity = "0.7";

                        // Pastikan gambar sudah load sempurna
                        setTimeout(() => {
                            html2canvas(area, {
                                useCORS: true, // WAJIB untuk QR Code & UI-Avatars
                                scale: 4, // Skala 4x untuk Ultra HD (Tajam)
                                backgroundColor: "#f1f5f9",
                                logging: false,
                                allowTaint: false
                            }).then(canvas => {
                                const link = document.createElement('a');
                                link.download = 'KARTU_HD_<?= str_replace(" ", "_", $nama) ?>.jpg';
                                // Pakai kualitas maksimal (1.0)
                                link.href = canvas.toDataURL("image/jpeg", 1.0);
                                link.click();

                                tombol.innerText = "SIMPAN HD (JPG)";
                                tombol.style.opacity = "1";
                            });
                        }, 500); // Beri delay 0.5 detik agar gambar load sempurna
                    }
                </script>
</body>

</html>