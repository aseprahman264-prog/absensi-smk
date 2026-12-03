<?php
session_start();
require_once '../includes/config.php';

// Proteksi Halaman: Pastikan siswa sudah login
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

// Mengambil ID Siswa menggunakan kunci yang benar ('id_user')
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_siswa = $_SESSION['id_user'];
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil ID Mapel dari URL
if (!isset($_GET['id_mapel']) || empty($_GET['id_mapel'])) {
    header("Location: nilai.php");
    exit;
}

$id_mapel = mysqli_real_escape_string($conn, $_GET['id_mapel']);

// 1. Ambil Data Mapel untuk Judul Halaman
$query_m = mysqli_query($conn, "SELECT nama_mapel, kode_mapel FROM mapel WHERE id = '$id_mapel'");
$mapel = mysqli_fetch_assoc($query_m);

if (!$mapel) {
    echo "Mata pelajaran tidak ditemukan.";
    exit;
}

// 2. QUERY UTAMA - Mengambil Rata-rata Nilai & Mengatur Urutan (ORDER BY Kaku)
$sql = "SELECT 
            CASE 
                WHEN jenis_nilai LIKE '%UH%' OR jenis_nilai LIKE '%Ulangan%' THEN 'ULANGAN HARIAN'
                WHEN jenis_nilai LIKE '%STS_GANJIL%' THEN 'STS GANJIL'
                WHEN jenis_nilai LIKE '%SUMATIF%' OR jenis_nilai LIKE '%SAS%' THEN 'SUMATIF AKHIR'
                WHEN jenis_nilai LIKE '%STS_GENAP%' THEN 'STS GENAP'
                WHEN jenis_nilai LIKE '%AKHIR_JENJANG%' OR jenis_nilai LIKE '%UAS%' THEN 'AKHIR JENJANG'
                WHEN jenis_nilai LIKE '%TP%' THEN 'TP'
                ELSE jenis_nilai 
            END as jenis_nilai_baru,
            AVG(skor) as rata_rata_skor,
            MAX(tgl_input) as tgl_terakhir
        FROM nilai 
        WHERE id_siswa = '$id_siswa' 
        AND id_mapel = '$id_mapel' 
        GROUP BY jenis_nilai_baru
        ORDER BY 
            CASE jenis_nilai_baru
                WHEN 'ULANGAN HARIAN' THEN 1
                WHEN 'STS GANJIL' THEN 2
                WHEN 'SUMATIF AKHIR' THEN 3
                WHEN 'STS GENAP' THEN 4
                WHEN 'AKHIR JENJANG' THEN 5
                WHEN 'TP' THEN 6
                ELSE 7
            END ASC";
$query_nilai = mysqli_query($conn, $sql);

$list_nilai = [];
if ($query_nilai) {
    while ($r = mysqli_fetch_assoc($query_nilai)) {
        $list_nilai[] = $r;
    }
}

include '../includes/sidebar_siswa.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Nilai <?= htmlspecialchars($mapel['nama_mapel']) ?> | Smart Attendance</title>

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

        /* HEADER MOBILE BANNER PPOB */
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

        /* CARD NILAI COMPACT PPOB STYLE */
        .ppob-score-card {
            background: white;
            border-radius: 20px;
            padding: 16px 18px;
            margin-bottom: 12px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.03);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .badge-jenis-ppob {
            font-size: 10px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
            margin-bottom: 4px;
        }

        .badge-pass {
            background: #ECFDF5;
            color: #10B981;
        }

        .badge-remed {
            background: #FEF2F2;
            color: #EF4444;
        }

        .score-circle-box {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            font-family: 'Outfit', sans-serif;
            font-weight: 900;
            font-size: 18px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
            flex-shrink: 0;
        }

        .score-grad-pass {
            background: linear-gradient(135deg, #10B981, #059669);
        }

        .score-grad-remed {
            background: linear-gradient(135deg, #EF4444, #DC2626);
        }

        /* TABLE DESKTOP BENTO STYLE */
        .card-table-lux {
            background: white;
            border-radius: 24px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            border: 1px solid #E2E8F0;
        }

        .table thead th {
            background: #F8FAFC;
            border: none;
            color: #64748B;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 800;
            padding: 14px 18px;
        }

        .table td {
            vertical-align: middle;
            padding: 16px 18px;
            border-top: 1px solid #F1F5F9;
            color: #1E293B;
            font-weight: 700;
            font-size: 13px;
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

        <!-- MOBILE BANNER HEADER MEWAH -->
        <div class="mobile-only-header mobile-header-ppob">
            <i class="fa-solid fa-chart-column wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 9px; padding: 4px 8px; border-radius: 6px;">
                    KODE: <?= htmlspecialchars($mapel['kode_mapel']) ?>
                </span>
                <a href="nilai.php" class="btn-back-icon-only">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 18px; font-family:'Outfit';">
                <?= htmlspecialchars($mapel['nama_mapel']) ?>
            </h5>
            <p class="mb-0 text-white-50" style="font-size: 11px;">
                <i class="fa-solid fa-layer-group mr-1 text-warning"></i> Total <b><?= count($list_nilai) ?></b> Komponen Penilaian
            </p>
        </div>

        <!-- DESKTOP HEADER -->
        <div class="d-none d-lg-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center">
                <a href="nilai.php" class="btn btn-white border mr-3 px-3 py-2" style="border-radius:14px; background:white; box-shadow:0 4px 12px rgba(0,0,0,0.03);" title="Kembali">
                    <i class="fa-solid fa-arrow-left text-primary"></i>
                </a>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h3 class="font-weight-bold mb-0 text-dark" style="font-family:'Outfit'; font-size:24px;"><?= htmlspecialchars($mapel['nama_mapel']) ?></h3>
                        <span class="badge badge-primary font-weight-bold ml-2" style="border-radius: 8px; padding: 6px 12px; font-size: 11px;">
                            <?= htmlspecialchars($mapel['kode_mapel']) ?>
                        </span>
                    </div>
                    <p class="text-muted small font-weight-bold mb-0">Rincian nilai hasil belajar berdasarkan komponen penilaian aktif.</p>
                </div>
            </div>

            <div class="bg-white border px-3 py-2 text-center" style="border-radius: 16px;">
                <small class="text-muted font-weight-bold d-block" style="font-size: 9px; text-transform: uppercase;">KOMPONEN</small>
                <span class="font-weight-bold text-primary" style="font-size: 18px; font-family:'Outfit';"><?= count($list_nilai) ?> Evaluasi</span>
            </div>
        </div>

        <!-- LIST CARD UNTUK TAMPILAN MOBILE & BENTO TABLE DESKTOP -->
        <div class="d-lg-none">
            <?php if (!empty($list_nilai)): ?>
                <?php foreach ($list_nilai as $row):
                    $rata_rata = round($row['rata_rata_skor']);
                    $is_remedial = $rata_rata < 75;
                ?>
                    <div class="ppob-score-card">
                        <div>
                            <span class="badge-jenis-ppob <?= $is_remedial ? 'badge-remed' : 'badge-pass' ?>">
                                <i class="fa-solid <?= $is_remedial ? 'fa-triangle-exclamation' : 'fa-circle-check' ?> mr-1"></i>
                                <?= $is_remedial ? 'REMEDIAL' : 'TUNTAS' ?>
                            </span>
                            <h6 class="font-weight-bold mb-1" style="font-size: 14px; color: #0F172A;">
                                <?= ucwords(htmlspecialchars($row['jenis_nilai_baru'])) ?>
                            </h6>
                            <small class="text-muted font-weight-bold d-block" style="font-size: 10px;">
                                <i class="fa-regular fa-calendar mr-1 text-primary"></i>
                                <?= date('d M Y', strtotime($row['tgl_terakhir'])) ?>
                            </small>
                        </div>

                        <div class="score-circle-box <?= $is_remedial ? 'score-grad-remed' : 'score-grad-pass' ?>">
                            <span><?= $rata_rata ?></span>
                            <small style="font-size: 7px; opacity: 0.8; font-weight: 700; margin-top: -3px;">SKOR</small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="bg-white p-4 text-center rounded-20 border text-muted small font-weight-bold shadow-sm">
                    <i class="fa-solid fa-file-circle-xmark d-block mb-2 text-primary" style="font-size: 32px;"></i>
                    Belum ada data nilai yang diinputkan.
                </div>
            <?php endif; ?>
        </div>

        <!-- TABLE VIEW KHUSUS DESKTOP -->
        <div class="d-none d-lg-block card-table-lux">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th class="pl-3" style="width: 60px;">No</th>
                            <th>Komponen Evaluasi</th>
                            <th class="text-center">Rata-rata Skor</th>
                            <th class="text-center">Status Ketuntasan</th>
                            <th class="text-right pr-3">Update Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($list_nilai)): ?>
                            <?php $no = 1;
                            foreach ($list_nilai as $row):
                                $rata_rata = round($row['rata_rata_skor']);
                                $is_remedial = $rata_rata < 75;
                            ?>
                                <tr>
                                    <td class="pl-3 text-muted font-weight-bold"><?= $no++ ?></td>
                                    <td>
                                        <span class="badge badge-light px-3 py-2 font-weight-bold" style="border-radius: 8px; font-size: 12px; color: #1E293B; background: #F1F5F9;">
                                            <?= ucwords(htmlspecialchars($row['jenis_nilai_baru'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge font-weight-bold px-3 py-2 text-white" style="border-radius: 10px; font-size: 14px; background: <?= $is_remedial ? '#EF4444' : '#10B981' ?>;">
                                            <?= $rata_rata ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($is_remedial): ?>
                                            <span class="badge badge-pill badge-danger px-3 py-1.5 font-weight-bold" style="font-size: 10px;">
                                                <i class="fa-solid fa-triangle-exclamation mr-1"></i> REMEDIAL
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-pill badge-success px-3 py-1.5 font-weight-bold" style="font-size: 10px;">
                                                <i class="fa-solid fa-circle-check mr-1"></i> TUNTAS
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right pr-3 text-muted small font-weight-bold">
                                        <i class="fa-regular fa-calendar-days mr-1 text-primary"></i>
                                        <?= date('d M Y', strtotime($row['tgl_terakhir'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-folder-open d-block mb-2" style="font-size: 36px; opacity: 0.3;"></i>
                                    Belum ada data nilai untuk mata pelajaran ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- BOTTOM NAVIGATION MOBILE SISWA -->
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