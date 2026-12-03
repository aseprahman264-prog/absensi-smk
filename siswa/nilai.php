<?php
session_start();
require_once '../includes/config.php';

// Proteksi Halaman: Pastikan siswa sudah login
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$current_page    = basename($_SERVER['PHP_SELF']);
$id_user_session = $_SESSION['id_user'];

// Hitung pesan unread untuk badge bottom nav
$q_unread_msg = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan 
                                     WHERE id_penerima = '$id_user_session' 
                                       AND role_penerima = 'siswa' 
                                       AND status_pesan = 'unread'");
$row_unread_msg   = $q_unread_msg ? mysqli_fetch_assoc($q_unread_msg) : ['total' => 0];
$total_pesan_baru = (int)($row_unread_msg['total'] ?? 0);

// 1. STATISTIK HEADER - Hitung total mapel
$total_mapel = 0;
$query_m     = mysqli_query($conn, "SELECT COUNT(*) as total FROM mapel");
if ($query_m) {
    $d_total_m   = mysqli_fetch_assoc($query_m);
    $total_mapel = isset($d_total_m['total']) ? $d_total_m['total'] : 0;
}

// 2. QUERY UTAMA - Data mapel & guru pengampu
$sql = "SELECT 
            m.id as id_mapel, 
            m.nama_mapel, 
            m.kode_mapel,
            m.jumlah_jp,                
            g.nama as nama_guru,
            g.nip as nip_guru,
            g.foto as foto_guru
        FROM mapel m
        LEFT JOIN guru g ON m.id_guru = g.id
        ORDER BY m.nama_mapel ASC";
$query_mapel = mysqli_query($conn, $sql);

$data_mapel = [];
if ($query_mapel) {
    while ($row = mysqli_fetch_assoc($query_mapel)) {
        $data_mapel[] = $row;
    }
}

// 3. FUNGSI IKON PINTAR FLATICON
function getNilaiIconFI($nama_mapel)
{
    $nama = strtolower((string)$nama_mapel);
    if (strpos($nama, 'web') !== false || strpos($nama, 'pemrograman') !== false || strpos($nama, 'rpl') !== false) return 'fi-rr-code-window';
    if (strpos($nama, 'jaringan') !== false || strpos($nama, 'network') !== false || strpos($nama, 'tkj') !== false) return 'fi-rr-network-cloud';
    if (strpos($nama, 'matematika') !== false) return 'fi-rr-calculator';
    if (strpos($nama, 'olahraga') !== false || strpos($nama, 'pjok') !== false) return 'fi-rr-football';
    if (strpos($nama, 'agama') !== false || strpos($nama, 'pai') !== false) return 'fi-rr-moon-stars';
    if (strpos($nama, 'inggris') !== false || strpos($nama, 'bahasa') !== false) return 'fi-rr-globe';
    if (strpos($nama, 'fisika') !== false || strpos($nama, 'kimia') !== false || strpos(strtoupper($nama), 'IPA') !== false) return 'fi-rr-flask';
    if (strpos($nama, 'sejarah') !== false || strpos($nama, 'ips') !== false) return 'fi-rr-bank';
    if (strpos($nama, 'seni') !== false || strpos($nama, 'desain') !== false || strpos($nama, 'dkv') !== false) return 'fi-rr-palette';
    return 'fi-rr-trophy';
}

include '../includes/sidebar_siswa.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerbang Nilai | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #3B82F6;
            --bg-body: #F4F7FE;
        }

        body,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        p,
        span,
        a,
        div,
        button,
        input,
        small {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-body);
            color: #1B2559;
            margin: 0;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        i[class^="fi-"],
        i[class*=" fi-"] {
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        /* HEADER BANNER PAKAI FOTO LOKAL */
        /* Simpan foto kamu di folder: assets/img/header-nilai.jpg */
        .header-photo-banner {
            background-color: #1E293B;
            background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.72) 0%, rgba(15, 23, 42, 0.42) 100%), url('../assets/img/atribut/header-nilai.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            border-radius: 24px;
            padding: 26px 24px;
            color: white;
            margin-bottom: 22px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
            position: relative;
            overflow: hidden;
        }

        .btn-back-icon-only {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            border: 1px solid rgba(255, 255, 255, 0.28);
            transition: all 0.2s ease;
        }

        .btn-back-icon-only:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .btn-rekap-solid {
            background: #10B981;
            color: white !important;
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 11.5px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-rekap-solid:hover {
            background: #059669;
            transform: translateY(-1px);
            color: white !important;
        }

        /* PPOB GRID MENU CONTAINER */
        .ppob-grid-card {
            background: white;
            border-radius: 24px;
            padding: 22px 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            border: 1px solid #E2E8F0;
            margin-bottom: 25px;
        }

        /* GRID LAYOUT */
        .ppob-mapel-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px 10px;
        }

        @media (min-width: 993px) {
            .ppob-mapel-grid {
                grid-template-columns: repeat(6, 1fr);
                gap: 25px 15px;
            }
        }

        .ppob-item-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .ppob-item-card:hover {
            transform: translateY(-4px);
        }

        .ppob-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white !important;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.08);
            margin-bottom: 8px;
            position: relative;
        }

        .ppob-jp-badge {
            position: absolute;
            top: -5px;
            right: -6px;
            background: #0F172A;
            color: #fff;
            font-size: 8px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 50px;
            border: 2px solid white;
        }

        .ppob-label-title {
            font-size: 11px;
            font-weight: 700;
            color: #1E293B;
            line-height: 1.25;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ppob-label-code {
            font-size: 9px;
            font-weight: 700;
            color: #94A3B8;
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* PALET WARNA IKON PPOB */
        .ppob-grad-red {
            background: linear-gradient(135deg, #EF4444, #DC2626);
        }

        .ppob-grad-amber {
            background: linear-gradient(135deg, #F59E0B, #D97706);
        }

        .ppob-grad-purple {
            background: linear-gradient(135deg, #7A52F4, #9E7BFF);
        }

        .ppob-grad-blue {
            background: linear-gradient(135deg, #3B82F6, #1D4ED8);
        }

        .ppob-grad-green {
            background: linear-gradient(135deg, #10B981, #059669);
        }

        .ppob-grad-pink {
            background: linear-gradient(135deg, #EC4899, #BE185D);
        }

        .modal-content-lux {
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }

        /* BADGE NOTIFIKASI PESAN */
        .nav-badge-notif {
            position: absolute;
            top: -5px;
            right: -9px;
            background: #EF4444;
            color: #FFFFFF !important;
            font-size: 9px;
            font-weight: 800;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #FFFFFF;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.45);
            line-height: 1;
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
                padding: 15px !important;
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
                font-weight: 600;
            }

            .nav-icon-wrap {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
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
                font-weight: 700;
            }
        }

        @media (min-width: 993px) {
            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- HEADER BANNER FOTO LOKAL (MOBILE & DESKTOP) -->
        <div class="header-photo-banner">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="badge px-2.5 py-1 font-weight-bold d-inline-flex align-items-center" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); color: #fff; font-size: 9.5px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.25); gap: 5px;">
                    <i class="fi fi-rr-trophy"></i> PORTAL NILAI SISWA
                </span>

                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="dashboard.php" class="btn-back-icon-only" title="Kembali ke Beranda">
                        <i class="fi fi-rr-arrow-left"></i>
                    </a>
                </div>
            </div>

            <div>
                <h4 class="font-weight-bold mb-1 text-white" style="font-size: 21px;">
                    Gerbang Nilai Akademik
                </h4>
                <p class="mb-2 text-white d-flex align-items-center flex-wrap" style="font-size: 11.5px; opacity: 0.9; gap: 5px;">
                    <i class="fi fi-rr-stats"></i> Klik mata pelajaran untuk rincian nilai atau buka rekap transkrip
                </p>
                <a href="rekap_nilai.php" class="btn-rekap-solid">
                    <i class="fi fi-rr-document"></i>
                    <span>Lihat Rekap Nilai Transkrip</span>
                </a>
            </div>
        </div>

        <!-- GRID MATA PELAJARAN PPOB -->
        <div class="ppob-grid-card">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="font-weight-bold text-dark d-inline-flex align-items-center" style="font-size: 12px; letter-spacing: 0.5px; text-transform: uppercase; gap: 6px;">
                    <i class="fi fi-rr-star text-warning"></i> MATA PELAJARAN DIUJI
                </span>
                <small class="text-muted font-weight-bold" style="font-size: 10px;">Total <?= $total_mapel ?> Mapel</small>
            </div>

            <?php if (!empty($data_mapel)): ?>
                <div class="ppob-mapel-grid">
                    <?php
                    $grads = ['ppob-grad-red', 'ppob-grad-amber', 'ppob-grad-purple', 'ppob-grad-blue', 'ppob-grad-green', 'ppob-grad-pink'];
                    $idx_g = 0;

                    foreach ($data_mapel as $m):
                        $cur_grad       = $grads[$idx_g++ % count($grads)];
                        $mapel_id       = isset($m['id_mapel']) ? $m['id_mapel'] : (isset($m['id']) ? $m['id'] : 0);
                        $modal_nilai_id = "modalNilai" . $mapel_id;
                        $icon_fi        = getNilaiIconFI($m['nama_mapel']);
                    ?>
                        <div class="ppob-item-card" onclick="$('#<?= $modal_nilai_id ?>').modal('show')">
                            <div class="ppob-icon-box <?= $cur_grad ?>">
                                <i class="fi <?= $icon_fi ?>"></i>
                                <span class="ppob-jp-badge"><?= $m['jumlah_jp'] ?>JP</span>
                            </div>
                            <span class="ppob-label-title"><?= htmlspecialchars($m['nama_mapel']) ?></span>
                            <span class="ppob-label-code"><?= htmlspecialchars($m['kode_mapel']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-muted small font-weight-bold">
                    <i class="fi fi-rr-folder-open d-block mb-2 text-primary" style="font-size: 32px;"></i>
                    Belum ada data mata pelajaran yang diuji.
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- MODAL POPUP DETAIL NILAI -->
    <?php if (!empty($data_mapel)):
        foreach ($data_mapel as $m_modal):
            $mapel_id_modal = isset($m_modal['id_mapel']) ? $m_modal['id_mapel'] : (isset($m_modal['id']) ? $m_modal['id'] : 0);
            $m_id           = "modalNilai" . $mapel_id_modal;
            $nama_g         = !empty($m_modal['nama_guru']) ? $m_modal['nama_guru'] : "Guru Belum Diplot";
            $nip_g          = !empty($m_modal['nip_guru']) ? $m_modal['nip_guru'] : "-";

            $path_f = "../assets/img/guru/" . ($m_modal['foto_guru'] ?? '');
            $foto_g = (!empty($m_modal['foto_guru']) && file_exists($path_f))
                ? $path_f
                : "https://ui-avatars.com/api/?name=" . urlencode($nama_g) . "&background=2563EB&color=fff&bold=true";

            $icon_fi_m = getNilaiIconFI($m_modal['nama_mapel']);
    ?>
            <div class="modal fade" id="<?= $m_id ?>" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content modal-content-lux border-0">
                        <div class="modal-header text-white p-4" style="background: linear-gradient(135deg, #0F172A 0%, #2563EB 100%); border: none; position: relative; overflow: hidden;">
                            <i class="fi <?= $icon_fi_m ?>" style="position: absolute; right: 15px; bottom: 5px; font-size: 80px; opacity: 0.15; pointer-events: none;"></i>
                            <div>
                                <span class="badge badge-light text-primary px-2.5 py-1 text-uppercase font-weight-bold mb-2" style="font-size: 9px; border-radius: 6px;">KODE: <?= htmlspecialchars($m_modal['kode_mapel']) ?></span>
                                <h5 class="modal-title font-weight-bold text-white mb-0" style="font-size: 18px;"><?= htmlspecialchars($m_modal['nama_mapel']) ?></h5>
                                <small class="text-white-50 d-inline-flex align-items-center mt-1" style="font-size: 11px; gap: 5px;">
                                    <i class="fi fi-rr-clock"></i> Beban: <b><?= $m_modal['jumlah_jp'] ?> JP</b> / minggu
                                </small>
                            </div>
                            <button type="button" class="close text-white opacity-100" data-dismiss="modal" aria-label="Close" style="outline: none;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body p-4 bg-white">
                            <small class="text-muted font-weight-bold d-block mb-2 text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">GURU PENGAJAR AKADEMIK</small>
                            <div class="d-flex align-items-center p-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 16px;">
                                <img src="<?= $foto_g ?>" class="mr-3" style="width: 48px; height: 48px; border-radius: 14px; object-fit: cover; border: 2px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.08);">
                                <div class="overflow-hidden">
                                    <h6 class="font-weight-bold mb-0 text-truncate" style="font-size: 13px; color: #1E293B;"><?= htmlspecialchars($nama_g) ?></h6>
                                    <small class="text-muted d-block font-weight-bold" style="font-size: 10px;">NIP: <?= htmlspecialchars($nip_g) ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 bg-light p-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary font-weight-bold px-3" data-dismiss="modal" style="border-radius: 12px; font-size: 12px;">Batal</button>

                            <a href="detail_nilai.php?id_mapel=<?= $mapel_id_modal ?>" class="btn btn-primary font-weight-bold px-4 d-inline-flex align-items-center" style="border-radius: 12px; font-size: 12px; gap: 6px;">
                                <i class="fi fi-rr-chart-histogram"></i> Buka Rincian Nilai
                            </a>
                        </div>
                    </div>
                </div>
            </div>
    <?php endforeach;
    endif; ?>

    <!-- BOTTOM NAVIGATION MOBILE -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="home">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-home"></i>
            </div>
            <span>Beranda</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar"></i>
            </div>
            <span>Jadwal</span>
        </a>
        <a href="kehadiran.php" class="nav-item-mobile <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>" data-nav="presensi">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar-check" style="font-size: 22px;"></i>
            </div>
            <span>Presensi</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-comments"></i>
                <span id="badgeNavPesan" class="nav-badge-notif" style="<?= $total_pesan_baru > 0 ? '' : 'display:none;' ?>">
                    <?= $total_pesan_baru > 99 ? '99+' : $total_pesan_baru ?>
                </span>
            </div>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-user"></i>
            </div>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cekPesanMasuk() {
            fetch('chat.php?ajax_unread=1')
                .then(res => res.json())
                .then(data => {
                    const jml = parseInt(data.unread) || 0;
                    const el = document.getElementById('badgeNavPesan');
                    if (!el) return;
                    if (jml > 0) {
                        el.innerText = jml > 99 ? '99+' : jml;
                        el.style.display = 'inline-flex';
                    } else {
                        el.style.display = 'none';
                    }
                })
                .catch(() => {});
        }
        setInterval(cekPesanMasuk, 5000);
    </script>
</body>

</html>