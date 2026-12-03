<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Relatif naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. AMBIL DATA SETTING SEKOLAH
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_set && mysqli_num_rows($query_set) > 0) ? mysqli_fetch_array($query_set) : [];

$logo_sekolah = $s['logo_sekolah'] ?? 'default.png';
$nama_sekolah = $s['nama_sekolah'] ?? 'SMKS PUTRA KABANDUNGAN';

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

// --- 3. QUERY DATABASE REAL SISWA, GURU, KELAS, MAPEL ---
$q_siswa_tot = @mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa");
$total_siswa_real = ($q_siswa_tot && $row_s = mysqli_fetch_assoc($q_siswa_tot)) ? (int)$row_s['total'] : 0;

$q_guru_tot = @mysqli_query($conn, "SELECT COUNT(*) as total FROM guru");
$total_guru_real = ($q_guru_tot && $row_g = mysqli_fetch_assoc($q_guru_tot)) ? (int)$row_g['total'] : 0;

$q_kelas_tot = @mysqli_query($conn, "SELECT COUNT(*) as total FROM kelas");
$total_rombel_real = ($q_kelas_tot && $row_k = mysqli_fetch_assoc($q_kelas_tot)) ? (int)$row_k['total'] : 0;

$q_mapel_tot = @mysqli_query($conn, "SELECT COUNT(*) as total FROM mapel");
$total_mapel_real = ($q_mapel_tot && $row_m = mysqli_fetch_assoc($q_mapel_tot)) ? (int)$row_m['total'] : 0;

$q_tp_tot = @mysqli_query($conn, "SELECT COUNT(*) as total FROM erapor_tp");
$total_tp = ($q_tp_tot && $row_t = mysqli_fetch_assoc($q_tp_tot)) ? (int)$row_t['total'] : 0;

// --- 4. RATA-RATA NILAI & TOTAL ENTRI REAL ---
$q_avg_erapor = @mysqli_query($conn, "SELECT AVG(nilai_akhir) as rerata, COUNT(*) as total_entri FROM erapor_nilai");
$data_erapor = ($q_avg_erapor) ? mysqli_fetch_assoc($q_avg_erapor) : null;

$is_using_erapor_nilai = false;

if ($data_erapor && (int)$data_erapor['total_entri'] > 0) {
    $avg_nilai = round((float)$data_erapor['rerata'], 1);
    $total_nilai_masuk = (int)$data_erapor['total_entri'];
    $is_using_erapor_nilai = true;
} else {
    $q_avg_lama = @mysqli_query($conn, "SELECT AVG(nilai) as rerata, COUNT(*) as total_entri FROM nilai");
    $data_lama = ($q_avg_lama) ? mysqli_fetch_assoc($q_avg_lama) : null;

    if ($data_lama && (int)$data_lama['total_entri'] > 0) {
        $avg_nilai = round((float)$data_lama['rerata'], 1);
        $total_nilai_masuk = (int)$data_lama['total_entri'];
    } else {
        $avg_nilai = 0.0;
        $total_nilai_masuk = 0;
    }
}

// Predikat Sekolah
if ($avg_nilai >= 85) {
    $predikat_sekolah = "Sangat Baik";
} elseif ($avg_nilai >= 75) {
    $predikat_sekolah = "Baik";
} elseif ($avg_nilai >= 60) {
    $predikat_sekolah = "Cukup";
} elseif ($avg_nilai > 0) {
    $predikat_sekolah = "Perlu Bimbingan";
} else {
    $predikat_sekolah = "Belum Ada Nilai";
}

// --- 5. HITUNG DISTRIBUSI CAPAIAN (A, B, C, D) REAL DARI DATABASE ---
$count_A = 0;
$count_B = 0;
$count_C = 0;
$count_D = 0;
$pct_A = 0;
$pct_B = 0;
$pct_C = 0;
$pct_D = 0;

if ($is_using_erapor_nilai) {
    $q_dist = @mysqli_query($conn, "SELECT 
        SUM(CASE WHEN nilai_akhir >= 85 THEN 1 ELSE 0 END) as count_a,
        SUM(CASE WHEN nilai_akhir >= 75 AND nilai_akhir < 85 THEN 1 ELSE 0 END) as count_b,
        SUM(CASE WHEN nilai_akhir >= 60 AND nilai_akhir < 75 THEN 1 ELSE 0 END) as count_c,
        SUM(CASE WHEN nilai_akhir < 60 THEN 1 ELSE 0 END) as count_d,
        COUNT(*) as total_row
        FROM erapor_nilai");
} else {
    $q_dist = @mysqli_query($conn, "SELECT 
        SUM(CASE WHEN nilai >= 85 THEN 1 ELSE 0 END) as count_a,
        SUM(CASE WHEN nilai >= 75 AND nilai < 85 THEN 1 ELSE 0 END) as count_b,
        SUM(CASE WHEN nilai >= 60 AND nilai < 75 THEN 1 ELSE 0 END) as count_c,
        SUM(CASE WHEN nilai < 60 THEN 1 ELSE 0 END) as count_d,
        COUNT(*) as total_row
        FROM nilai");
}

if ($q_dist && $row_d = mysqli_fetch_assoc($q_dist)) {
    $tot_row = (int)$row_d['total_row'];
    if ($tot_row > 0) {
        $count_A = (int)$row_d['count_a'];
        $count_B = (int)$row_d['count_b'];
        $count_C = (int)$row_d['count_c'];
        $count_D = (int)$row_d['count_d'];

        $pct_A = round(($count_A / $tot_row) * 100);
        $pct_B = round(($count_B / $tot_row) * 100);
        $pct_C = round(($count_C / $tot_row) * 100);
        $pct_D = round(($count_D / $tot_row) * 100);
    }
}

// --- 6. MAPEL AKTIF REAL DATABASE ---
$mapel_aktif = [];
$q_mapel = @mysqli_query($conn, "SELECT nama_mapel, kode_mapel FROM mapel LIMIT 6");
if ($q_mapel && mysqli_num_rows($q_mapel) > 0) {
    $icon_styles = [
        ['bg' => 'bg-teal-50 text-teal-600 border-teal-100', 'icon' => 'fi-rr-laptop-code'],
        ['bg' => 'bg-amber-50 text-amber-600 border-amber-100', 'icon' => 'fi-rr-calculator'],
        ['bg' => 'bg-indigo-50 text-indigo-600 border-indigo-100', 'icon' => 'fi-rr-book-alt'],
        ['bg' => 'bg-rose-50 text-rose-600 border-rose-100', 'icon' => 'fi-rr-atom'],
        ['bg' => 'bg-sky-50 text-sky-600 border-sky-100', 'icon' => 'fi-rr-globe'],
        ['bg' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'icon' => 'fi-rr-diploma']
    ];
    $idx = 0;
    while ($m = mysqli_fetch_assoc($q_mapel)) {
        $st = $icon_styles[$idx % count($icon_styles)];
        $mapel_aktif[] = [
            'kode' => !empty($m['kode_mapel']) ? $m['kode_mapel'] : 'MP',
            'nama' => $m['nama_mapel'],
            'fase' => 'X-E1 (Fase E)',
            'icon' => $st['icon'],
            'bg'   => $st['bg']
        ];
        $idx++;
    }
}

// --- 7. SISWA STATUS REAL DATABASE ---
$siswa_status = [];
$q_siswa_list = @mysqli_query($conn, "SELECT s.id, s.nama, s.nisn, s.nis, k.nama_kelas 
                                    FROM siswa s 
                                    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                    ORDER BY s.nama ASC LIMIT 5");

if ($q_siswa_list && mysqli_num_rows($q_siswa_list) > 0) {
    while ($row = mysqli_fetch_assoc($q_siswa_list)) {
        $id_s = $row['id'];
        $nil_rata = 0;

        $q_n = @mysqli_query($conn, "SELECT AVG(nilai_akhir) as rerata FROM erapor_nilai WHERE id_siswa = '$id_s'");
        if ($q_n && $d_n = mysqli_fetch_assoc($q_n)) {
            if ($d_n['rerata']) {
                $nil_rata = round($d_n['rerata']);
            }
        }

        if ($nil_rata == 0) {
            $q_nl = @mysqli_query($conn, "SELECT AVG(nilai) as rerata FROM nilai WHERE id_siswa = '$id_s'");
            if ($q_nl && $d_nl = mysqli_fetch_assoc($q_nl)) {
                $nil_rata = ($d_nl['rerata']) ? round($d_nl['rerata']) : 0;
            }
        }

        $siswa_status[] = [
            'nama'  => $row['nama'],
            'nisn'  => !empty($row['nisn']) ? $row['nisn'] : '-',
            'nis'   => !empty($row['nis']) ? $row['nis'] : '',
            'kelas' => !empty($row['nama_kelas']) ? $row['nama_kelas'] : 'Tanpa Kelas',
            'rata'  => $nil_rata
        ];
    }
}

// 8. TAMPILAN HEADER & SIDEBAR DARI TEMPLATE
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- ASSETS STYLESHEET & TAILWIND -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Poppins', 'sans-serif'],
                }
            }
        }
    }
</script>

<style>
    /* 1. MENGHILANGKAN SEMUA GARIS BAWAH */
    a,
    a:hover,
    a:focus,
    a:active,
    button,
    span,
    div,
    h1,
    h2,
    h3,
    h4,
    h5,
    h6 {
        text-decoration: none !important;
    }

    body,
    html {
        font-family: 'Poppins', sans-serif !important;
        background-color: #f8fafc;
    }

    /* 2. POSISI KONTEN NAIK RATA ATAS PAS */
    .erapor-wrapper {
        margin-top: -10px !important;
        padding-top: 5px !important;
    }

    /* 3. ICON BADGE & WATERMARK ICON STYLES (STYLE DATA SISWA) */
    .icon-badge {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        color: #FFFFFF !important;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 22px;
        height: 22px;
        border-radius: 7px;
        font-size: 10px;
    }

    .badge-grad-teal {
        background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
    }

    .badge-grad-blue {
        background: linear-gradient(135deg, #4318FF 0%, #6AD2FF 100%);
    }

    .badge-grad-rose {
        background: linear-gradient(135deg, #f43f5e 0%, #fb7185 100%);
    }

    .badge-grad-amber {
        background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);
    }

    .badge-grad-purple {
        background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
    }

    /* WATERMARK ICON FLATICON HOVER EFEK */
    .wm-icon-lg {
        position: absolute;
        bottom: -20px;
        right: -20px;
        font-size: 130px;
        opacity: 0.12;
        color: #FFFFFF !important;
        pointer-events: none;
        transform: rotate(-10deg);
        transition: transform 0.4s ease, opacity 0.4s ease;
    }

    .card-banner-hover:hover .wm-icon-lg {
        transform: scale(1.1) rotate(0deg);
        opacity: 0.22;
    }

    .wm-icon-card {
        position: absolute;
        bottom: -10px;
        right: -10px;
        font-size: 70px;
        opacity: 0.06;
        color: #0d9488 !important;
        pointer-events: none;
        transform: rotate(-5deg);
        transition: transform 0.3s ease, opacity 0.3s ease;
    }

    .square-card-item:hover .wm-icon-card {
        transform: scale(1.15) rotate(0deg);
        opacity: 0.14;
    }
</style>

<!-- WRAPPER UTAMA MENGIKUTI FRAMEWORK ABSENSI (POSISI LEBIH NAIK KATAS) -->
<div class="main-content erapor-wrapper">
    <div class="p-4 sm:p-5 space-y-5 max-w-7xl mx-auto">

        <!-- PAGE TITLE & TOP BUTTONS -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight flex items-center">
                    <span class="icon-badge badge-grad-teal mr-2.5 shadow-sm"><i class="fi fi-rr-apps"></i></span>
                    Dashboard Akademik
                </h1>
                <p class="text-xs text-slate-400 font-medium mt-1">Ringkasan capaian penginputan nilai dan distribusi predikat Kurikulum Merdeka</p>
            </div>
            <div class="flex items-center space-x-3">
                <a href="erapor_input_nilai.php" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center space-x-2">
                    <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-edit"></i></span>
                    <span>Input Nilai Rapor</span>
                </a>
                <a href="erapor_cetak.php" class="px-5 py-2.5 bg-[#0d9488] hover:bg-teal-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center space-x-2">
                    <span class="icon-badge icon-badge-sm badge-grad-teal"><i class="fi fi-rr-print"></i></span>
                    <span>Cetak Rapor</span>
                </a>
            </div>
        </div>

        <!-- 1. KOTAK TEAL HIJAU UTAMA (CARD BERKAPASITAS WATERMARK ICON LG) -->
        <div class="bg-[#0d9488] rounded-[28px] p-6 shadow-sm text-white relative overflow-hidden card-banner-hover">
            <!-- Watermark Icon Flaticon Rapor Besar di Pojok Teal Card -->
            <i class="fi fi-rr-document-signed wm-icon-lg"></i>

            <div class="flex flex-col lg:flex-row items-stretch gap-6 relative z-10">

                <!-- ELEMEN 1: Circle Rata-Rata Hijau -->
                <div class="w-36 h-36 rounded-full border-2 border-white/30 bg-[#0d9488] text-white flex flex-col items-center justify-center shrink-0 text-center shadow-lg my-auto mx-auto lg:mx-0">
                    <span class="text-3xl font-extrabold leading-none tracking-tight"><?= number_format($avg_nilai, 1) ?></span>
                    <span class="text-[9px] font-extrabold text-teal-100 uppercase tracking-widest mt-1">RATA - RATA</span>
                    <span class="text-[9px] bg-[#10b981] text-white px-3 py-0.5 rounded-full font-bold mt-1 shadow-xs flex items-center gap-1">
                        <i class="fi fi-rr-star text-[8px]"></i> <?= $predikat_sekolah ?>
                    </span>
                </div>

                <!-- ELEMEN 2: Card Putih 1 (Data Nilai & TP) -->
                <div class="bg-white text-slate-800 rounded-[24px] p-6 shadow-sm flex-1 flex flex-col justify-center space-y-4">
                    <div>
                        <span class="text-[11px] font-extrabold text-slate-800 tracking-wide uppercase flex items-center gap-1.5 mb-1">
                            <span class="icon-badge icon-badge-sm badge-grad-teal"><i class="fi fi-rr-database"></i></span>
                            Data Nilai Masuk
                        </span>
                        <div class="flex items-center justify-between text-xs font-medium text-slate-600 mt-2">
                            <div>Tersimpan: <strong class="text-slate-900 font-bold"><?= $total_nilai_masuk ?> Entri</strong></div>
                            <span class="bg-[#ccfbf1] text-[#0f766e] text-[10px] font-extrabold px-2.5 py-0.5 rounded-md shrink-0 flex items-center gap-1">
                                <i class="fi fi-rr-book-alt text-[9px]"></i> <?= $total_mapel_real ?> Mapel
                            </span>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-3">
                        <span class="text-[11px] font-extrabold text-slate-800 tracking-wide uppercase flex items-center gap-1.5 mb-1">
                            <span class="icon-badge icon-badge-sm badge-grad-rose"><i class="fi fi-rr-bullseye"></i></span>
                            Tujuan Pembelajaran
                        </span>
                        <div class="flex items-center justify-between text-xs font-medium text-slate-600 mt-2">
                            <div>Terdaftar: <strong class="text-slate-900 font-bold"><?= $total_tp ?> TP</strong></div>
                            <span class="bg-[#ffe4e6] text-[#e11d48] text-[10px] font-extrabold px-2.5 py-0.5 rounded-md shrink-0 flex items-center gap-1">
                                <i class="fi fi-rr-users text-[9px]"></i> <?= $total_siswa_real ?> Siswa
                            </span>
                        </div>
                    </div>
                </div>

                <!-- ELEMEN 3: Card Putih 2 (DISTRIBUSI CAPAIAN REAL DATABASE) -->
                <div class="bg-white text-slate-800 rounded-[24px] p-6 shadow-sm flex-[1.4] flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-extrabold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                            <span class="icon-badge icon-badge-sm badge-grad-purple"><i class="fi fi-rr-chart-histogram"></i></span>
                            DISTRIBUSI CAPAIAN
                        </span>
                        <span class="text-[10px] text-teal-700 font-semibold bg-teal-50 px-2 py-0.5 rounded-full border border-teal-100">Kurikulum Merdeka</span>
                    </div>

                    <!-- Bar Visual Pin Kapsul Real Calc -->
                    <div class="grid grid-cols-4 gap-4 items-end h-28 pt-2">
                        <!-- BAR A -->
                        <div class="flex flex-col items-center gap-2 h-full justify-end">
                            <span class="text-[10px] font-bold text-slate-400"><?= $pct_A ?>%</span>
                            <div class="w-1.5 bg-slate-100 rounded-full h-16 relative overflow-hidden flex items-end justify-center">
                                <div class="bg-[#0d9488] w-full rounded-full transition-all duration-500" style="height: <?= $pct_A ?>%"></div>
                            </div>
                            <div class="w-6 h-6 rounded-full bg-teal-50 text-[#0d9488] font-bold text-xs flex items-center justify-center border border-teal-100">A</div>
                        </div>

                        <!-- BAR B -->
                        <div class="flex flex-col items-center gap-2 h-full justify-end">
                            <span class="text-[10px] font-bold text-slate-400"><?= $pct_B ?>%</span>
                            <div class="w-1.5 bg-slate-100 rounded-full h-16 relative overflow-hidden flex items-end justify-center">
                                <div class="bg-[#0d9488] w-full rounded-full transition-all duration-500" style="height: <?= $pct_B ?>%"></div>
                            </div>
                            <div class="w-6 h-6 rounded-full bg-teal-50 text-[#0d9488] font-bold text-xs flex items-center justify-center border border-teal-100">B</div>
                        </div>

                        <!-- BAR C -->
                        <div class="flex flex-col items-center gap-2 h-full justify-end">
                            <span class="text-[10px] font-bold text-slate-400"><?= $pct_C ?>%</span>
                            <div class="w-1.5 bg-slate-100 rounded-full h-16 relative overflow-hidden flex items-end justify-center">
                                <div class="bg-amber-400 w-full rounded-full transition-all duration-500" style="height: <?= $pct_C ?>%"></div>
                            </div>
                            <div class="w-6 h-6 rounded-full bg-amber-50 text-amber-600 font-bold text-xs flex items-center justify-center border border-amber-100">C</div>
                        </div>

                        <!-- BAR D -->
                        <div class="flex flex-col items-center gap-2 h-full justify-end">
                            <span class="text-[10px] font-bold text-slate-400"><?= $pct_D ?>%</span>
                            <div class="w-1.5 bg-slate-100 rounded-full h-16 relative overflow-hidden flex items-end justify-center">
                                <div class="bg-rose-400 w-full rounded-full transition-all duration-500" style="height: <?= $pct_D ?>%"></div>
                            </div>
                            <div class="w-6 h-6 rounded-full bg-rose-50 text-rose-600 font-bold text-xs flex items-center justify-center border border-rose-100">D</div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- 2. BANNER CORAL PINK AI-LOGIC (WATERMARK ICON GEM & SPARKLES) -->
        <div class="bg-gradient-to-r from-[#fb7185] to-[#f43f5e] rounded-[28px] p-7 text-white shadow-md relative overflow-hidden space-y-4 card-banner-hover">
            <i class="fi fi-rr-magic-wand wm-icon-lg"></i>

            <div class="relative z-10 space-y-3">
                <div class="inline-flex items-center gap-1.5 bg-white/20 text-white text-[10px] font-extrabold px-3.5 py-1 rounded-full uppercase tracking-wider backdrop-blur-md">
                    <i class="fi fi-rr-sparkles"></i> DESKRIPSI OTOMATIS AI-LOGIC
                </div>
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight">Generate Capaian Kompetensi Otomatis!</h2>
                    <p class="text-xs text-rose-100 mt-1 max-w-3xl leading-relaxed">
                        Cukup pilih TP Tertinggi & TP Bimbingan, kalimat deskripsi rapor siswa langsung tersusun sesuai panduan BSKAP.
                    </p>
                </div>

                <div class="bg-white rounded-full p-2 flex items-center justify-between w-full shadow-md">
                    <span class="text-xs font-bold text-slate-700 pl-4 flex items-center gap-2">
                        <span class="icon-badge icon-badge-sm badge-grad-rose"><i class="fi fi-rr-play"></i></span> Olah Nilai Sekarang
                    </span>
                    <a href="erapor_input_nilai.php" class="px-6 py-2.5 bg-[#f43f5e] hover:bg-rose-600 text-white text-xs font-bold rounded-full transition flex items-center space-x-2 shadow-xs shrink-0">
                        <span>Buka Modul</span>
                        <i class="fi fi-rr-angle-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- 3. BOTTOM GRID: MAPEL AKTIF & STATUS RAPOR SISWA -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pt-1">

            <!-- KIRI: MATA PELAJARAN AKTIF (PERSEGI CLEAN + ICON WM WATERMARK) -->
            <div class="lg:col-span-2 bg-white rounded-[24px] p-6 border border-slate-100 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="icon-badge icon-badge-sm badge-grad-teal"><i class="fi fi-rr-book-alt"></i></span>
                        <h3 class="font-extrabold text-slate-800 text-sm">Mata Pelajaran Aktif</h3>
                        <span class="bg-[#fef3c7] text-[#92400e] text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">Kurikulum Merdeka</span>
                    </div>
                    <a href="../mapel/mapel.php" class="text-xs text-slate-500 hover:text-teal-600 font-bold flex items-center gap-1">
                        <i class="fi fi-rr-settings text-[11px]"></i> Kelola Mapel
                    </a>
                </div>

                <?php if (!empty($mapel_aktif)): ?>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        <?php foreach ($mapel_aktif as $m): ?>
                            <div class="p-5 rounded-2xl bg-slate-50/80 border border-slate-100 hover:border-teal-300 transition flex flex-col items-center justify-center text-center space-y-2.5 aspect-square relative overflow-hidden square-card-item">
                                <!-- Watermark Icon per Mapel Card -->
                                <i class="fi <?= $m['icon'] ?> wm-icon-card"></i>

                                <div class="w-12 h-12 rounded-2xl <?= $m['bg'] ?> border flex items-center justify-center text-lg shrink-0 shadow-2xs relative z-10">
                                    <i class="fi <?= $m['icon'] ?>"></i>
                                </div>
                                <div class="w-full px-1 relative z-10">
                                    <h4 class="font-extrabold text-slate-800 text-xs leading-snug line-clamp-2" title="<?= htmlspecialchars($m['nama']) ?>">
                                        <?= htmlspecialchars($m['nama']) ?>
                                    </h4>
                                    <span class="text-[10px] text-slate-400 font-semibold block mt-1">
                                        <?= htmlspecialchars($m['fase']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="p-6 text-center text-slate-400 text-xs bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        Belum ada data mata pelajaran di database MySQL.
                    </div>
                <?php endif; ?>
            </div>

            <!-- KANAN: STATUS RAPOR SISWA -->
            <div class="bg-white rounded-[24px] p-6 border border-slate-100 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-id-badge"></i></span>
                        <h3 class="font-extrabold text-slate-800 text-sm">Status Rapor Siswa</h3>
                    </div>
                    <span class="bg-[#ccfbf1] text-[#0f766e] text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">Data Wali Kelas</span>
                </div>

                <div class="space-y-3">
                    <?php if (!empty($siswa_status)): ?>
                        <?php foreach ($siswa_status as $std): ?>
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                                <div class="flex items-center space-x-3 overflow-hidden">
                                    <div class="w-9 h-9 rounded-full bg-slate-200 text-slate-800 font-extrabold text-xs flex flex-col items-center justify-center shrink-0 border border-slate-300/50">
                                        <span><?= $std['rata'] ?></span>
                                        <span class="text-[6px] text-slate-400 uppercase font-bold leading-none">RATA2</span>
                                    </div>
                                    <div class="truncate">
                                        <h5 class="text-xs font-bold text-slate-800 truncate"><?= htmlspecialchars($std['nama']) ?></h5>
                                        <p class="text-[10px] text-slate-400 truncate mt-0.5">
                                            NISN: <?= htmlspecialchars($std['nisn']) ?> <?= !empty($std['nis']) ? '• NIS: ' . $std['nis'] : '' ?>
                                        </p>
                                        <p class="text-[10px] text-slate-400 font-medium">
                                            (<?= htmlspecialchars($std['kelas']) ?>)
                                        </p>
                                    </div>
                                </div>
                                <a href="erapor_cetak.php?nisn=<?= $std['nisn'] ?>" class="text-[11px] text-teal-600 font-bold hover:text-teal-800 shrink-0 ml-2 flex items-center gap-1">
                                    Lihat Rapor <i class="fi fi-rr-angle-right text-[9px]"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-6 text-center text-slate-400 text-xs bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                            Belum ada data siswa di database MySQL.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>