<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- LOGIKA SANITASI INPUT ---
$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : null;

/**
 * Mengambil susunan palet warna gradien untuk card kelas berdasarkan indeks
 * 
 * @param int $index
 * @return array
 */
function getCardGradients(int $index): array
{
    $palettes = [
        ['#7A52F4', '#9E7BFF', 'rgba(122, 82, 244, 0.25)'],
        ['#3B82F6', '#1D4ED8', 'rgba(59, 130, 246, 0.25)'],
        ['#00C6FF', '#0072FF', 'rgba(0, 198, 255, 0.25)'],
        ['#10B981', '#059669', 'rgba(16, 185, 129, 0.25)'],
        ['#FF9100', '#FF6D00', 'rgba(255, 145, 0, 0.25)'],
        ['#EF4444', '#DC2626', 'rgba(239, 68, 68, 0.25)']
    ];
    return $palettes[$index % count($palettes)];
}

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<style>
    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 30px;
    }

    /* SYSTEM ICON BADGES */
    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    /* BADGE GRADIENT COLORS */
    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: white !important;
    }

    .badge-grad-red {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
    }

    .badge-grad-purple {
        background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
        color: white !important;
    }

    /* CARD MEWAH FULL COLOR DENGAN WATERMARK */
    .card-full-color {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        height: 220px;
        border-radius: 24px;
        padding: 25px;
        color: #fff !important;
        text-decoration: none !important;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 10px 25px var(--glow);
        margin-bottom: 25px;
        border: none;
        background: linear-gradient(135deg, var(--c1) 0%, var(--c2) 100%);
    }

    .card-full-color:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 35px var(--glow);
        filter: brightness(1.05);
    }

    .icon-bg-wm {
        position: absolute;
        right: -15px;
        bottom: -15px;
        font-size: 110px;
        color: #ffffff;
        opacity: 0.12;
        z-index: 1;
        pointer-events: none;
    }

    .text-wm-card {
        position: absolute;
        left: -10px;
        bottom: -10px;
        font-size: 50px;
        font-weight: 900;
        color: #ffffff;
        opacity: 0.12;
        font-style: italic;
        z-index: 1;
        user-select: none;
        pointer-events: none;
        letter-spacing: -2px;
    }

    .glass-footer {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        border-radius: 50px;
        padding: 8px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 800;
        font-size: 11px;
        letter-spacing: 0.5px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: background 0.3s ease;
    }

    .card-full-color:hover .glass-footer {
        background: rgba(255, 255, 255, 0.35);
    }

    .badge-status-grad {
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content">

    <?php if ($id_kelas): ?>
        <!-- VIEW 2: PILIH MAPEL SESUAI KELAS -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                    <span class="icon-badge badge-grad-purple mr-2"><i class="fi fi-rr-book-alt"></i></span>
                    Pilih Mata Pelajaran
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Silakan pilih mata pelajaran untuk mengelola input nilai siswa
                </p>
            </div>
            <a href="nilai.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Pilih Kelas Lain
            </a>
        </div>

        <div class="row">
            <?php
            $i = 0;
            $q_mapel = mysqli_query($conn, "SELECT * FROM mapel ORDER BY nama_mapel ASC");
            if ($q_mapel && mysqli_num_rows($q_mapel) > 0):
                while ($m = mysqli_fetch_assoc($q_mapel)):
                    $colors = getCardGradients($i);
            ?>
                    <div class="col-lg-4 col-md-6">
                        <a href="pilih_kategori.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $m['id'] ?>" class="card-full-color reveal" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                            <div class="text-wm-card"><?= strtoupper(substr($m['nama_mapel'], 0, 10)) ?></div>
                            <i class="fi fi-rr-book-alt icon-bg-wm"></i>

                            <div style="z-index: 2; position: relative;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                        <i class="fi fi-rr-document"></i>
                                    </span>
                                </div>

                                <h3 style="font-weight: 800; font-size: 20px; margin-top: 4px; margin-bottom: 4px; color: white;"><?= htmlspecialchars($m['nama_mapel']) ?></h3>
                                <p style="font-size: 11px; opacity: 0.9; margin: 0; color: white;">Klik untuk mulai menginputkan nilai siswa</p>
                            </div>

                            <div class="glass-footer" style="z-index: 2; position: relative;">
                                <span>KELOLA NILAI</span>
                                <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                            </div>
                        </a>
                    </div>
                <?php
                    $i++;
                endwhile;
            else:
                ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted font-weight-bold small m-0">Belum ada mata pelajaran yang terdaftar.</p>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- VIEW 1: PILIH KELAS DASHBOARD UTAMA -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
            <div>
                <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                    <span class="icon-badge badge-grad-cyan mr-2"><i class="fi fi-rr-edit"></i></span>
                    Input & Pengelolaan Nilai Siswa
                </h4>
                <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                    Pilih rombongan belajar kelas untuk melakukan penilaian evaluasi akademik
                </p>
            </div>
        </div>

        <div class="row">
            <?php
            $i = 0;
            $q_kelas = mysqli_query($conn, "
                SELECT k.*, 
                (SELECT nama FROM guru WHERE guru.id = k.wali_kelas OR guru.nama = k.wali_kelas LIMIT 1) AS nama_wali,
                (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas) AS total_siswa
                FROM kelas k ORDER BY k.nama_kelas ASC
            ");

            if ($q_kelas && mysqli_num_rows($q_kelas) > 0):
                while ($k = mysqli_fetch_assoc($q_kelas)):
                    $colors = getCardGradients($i);
            ?>
                    <div class="col-lg-4 col-md-6">
                        <a href="nilai.php?id_kelas=<?= $k['id_kelas'] ?>" class="card-full-color reveal" style="--c1: <?= $colors[0] ?>; --c2: <?= $colors[1] ?>; --glow: <?= $colors[2] ?>;">
                            <div class="text-wm-card"><?= strtoupper($k['nama_kelas']) ?></div>
                            <i class="fi fi-rr-building icon-bg-wm"></i>

                            <div style="z-index: 2; position: relative;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="icon-badge" style="background: rgba(255,255,255,0.25); color: white; width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                                        <i class="fi fi-rr-building"></i>
                                    </span>
                                    <span class="badge-status-grad badge-grad-cyan" style="padding: 4px 12px; border-radius: 50px; font-weight: 700; font-size: 11px;">
                                        <i class="fi fi-rr-user mr-1"></i> <?= $k['total_siswa']; ?> SISWA
                                    </span>
                                </div>

                                <h3 style="font-weight: 800; font-size: 22px; margin-top: 4px; margin-bottom: 4px; color: white;"><?= htmlspecialchars($k['nama_kelas']) ?></h3>
                                <p style="font-size: 11px; opacity: 0.9; margin: 0; color: white;" class="d-flex align-items-center">
                                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 12px; height: 12px; font-size: 7px;"><i class="fi fi-rr-user"></i></span>
                                    Wali: <?= !empty($k['nama_wali']) ? htmlspecialchars($k['nama_wali']) : 'Belum Ditentukan' ?>
                                </p>
                            </div>

                            <div class="glass-footer" style="z-index: 2; position: relative;">
                                <span>PILIH KELAS</span>
                                <span class="icon-badge icon-badge-sm" style="background: rgba(255,255,255,0.3); color: white; width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-right"></i></span>
                            </div>
                        </a>
                    </div>
                <?php
                    $i++;
                endwhile;
            else:
                ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted font-weight-bold small m-0">Belum ada kelas yang terdaftar.</p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 120);
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>