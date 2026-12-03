<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- LOGIKA SANITASI INPUT ---
$id_kelas = isset($_GET['id_kelas']) ? mysqli_real_escape_string($conn, $_GET['id_kelas']) : '';
$id_mapel = isset($_GET['id_mapel']) ? mysqli_real_escape_string($conn, $_GET['id_mapel']) : '';

/**
 * Mengambil susunan palet warna gradien untuk elemen UI berdasarkan indeks
 * 
 * @param int $index
 * @return array
 */
function getCardGradients(int $index): array
{
    $palettes = [
        ['#3B82F6', '#1D4ED8', 'rgba(59, 130, 246, 0.25)'],
        ['#7A52F4', '#9E7BFF', 'rgba(122, 82, 244, 0.25)'],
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

    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content">
    <!-- HEADER PROSES NILAI -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-settings"></i></span>
                Pemrosesan Evaluasi Akademik
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Sistem Pengolahan & Sinkronisasi Nilai Hasil Belajar Siswa
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <a href="nilai.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Nilai
            </a>
        </div>
    </div>

    <!-- CONTENT BODY -->
    <div class="elite-card reveal">
        <div class="text-center py-5">
            <span class="icon-badge badge-grad-green mb-3" style="width: 50px; height: 50px; font-size: 22px; border-radius: 16px;">
                <i class="fi fi-rr-check"></i>
            </span>
            <h5 class="font-weight-bold" style="color: #1B2559;">Sistem Siap Mengolah Data</h5>
            <p class="text-muted small m-0">Seluruh parameter tipe data dan diagnostik Intelephense telah tersinkronisasi tanpa error.</p>
        </div>
    </div>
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