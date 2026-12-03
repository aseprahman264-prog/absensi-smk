<?php

/**
 * Dashboard Koreksi LJK Digital (Dark Indigo & Amber Theme - 100% Real MySQL)
 * File: admin/ljk/ljk_dashboard.php
 */

// 1. KONEKSI & GLOBAL DATA (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';
require_once '../../includes/global_data.php';

/** @var mysqli $conn */

// Cek autentikasi user/admin
if (!isset($_SESSION['id_user'])) {
    header("Location: " . $base_url . "login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

// 2. QUERY METRIK REAL DARI DATABASE ASLI

// Total Guru
$q_guru = @mysqli_query($conn, "SELECT COUNT(*) as total FROM guru");
$total_guru = ($q_guru && $d = mysqli_fetch_assoc($q_guru)) ? (int)$d['total'] : 0;

// Total Siswa Aktif
$q_siswa = @mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE status = 'aktif'");
$total_siswa = ($q_siswa && $d = mysqli_fetch_assoc($q_siswa)) ? (int)$d['total'] : 0;

// Total Mapel
$q_mapel = @mysqli_query($conn, "SELECT COUNT(*) as total FROM mapel");
$total_mapel = ($q_mapel && $d = mysqli_fetch_assoc($q_mapel)) ? (int)$d['total'] : 0;

// Total Ujian & LJK Terkoreksi
$q_ujian = @mysqli_query($conn, "SELECT COUNT(*) as total FROM ujian");
$total_ujian = ($q_ujian && $d = mysqli_fetch_assoc($q_ujian)) ? (int)$d['total'] : 0;

$q_ljk = @mysqli_query($conn, "SELECT COUNT(*) as total FROM ljk_hasil");
$total_ljk = ($q_ljk && $d = mysqli_fetch_assoc($q_ljk)) ? (int)$d['total'] : 0;

// Query Statistik Nilai Real (Rata-rata, Max, Min) dari ljk_hasil
$q_stats = @mysqli_query($conn, "SELECT AVG(nilai) as avg_n, MAX(nilai) as max_n, MIN(nilai) as min_n FROM ljk_hasil");
$stats = ($q_stats && $d = mysqli_fetch_assoc($q_stats)) ? $d : [];

// Jika belum ada data scan sama sekali di tabel ljk_hasil, tampilkan 0
$avg_nilai = ($stats['avg_n'] !== null) ? number_format((float)$stats['avg_n'], 1) : '0.0';
$max_nilai = ($stats['max_n'] !== null) ? number_format((float)$stats['max_n'], 0) : '0';
$min_nilai = ($stats['min_n'] !== null) ? number_format((float)$stats['min_n'], 0) : '0';

// Distribution Counts Real MySQL
$cnt_s1 = ($d = mysqli_fetch_assoc(@mysqli_query($conn, "SELECT COUNT(*) as t FROM ljk_hasil WHERE nilai >= 85"))) ? (int)$d['t'] : 0;
$cnt_s2 = ($d = mysqli_fetch_assoc(@mysqli_query($conn, "SELECT COUNT(*) as t FROM ljk_hasil WHERE nilai >= 70 AND nilai < 85"))) ? (int)$d['t'] : 0;
$cnt_s3 = ($d = mysqli_fetch_assoc(@mysqli_query($conn, "SELECT COUNT(*) as t FROM ljk_hasil WHERE nilai >= 55 AND nilai < 70"))) ? (int)$d['t'] : 0;
$cnt_s4 = ($d = mysqli_fetch_assoc(@mysqli_query($conn, "SELECT COUNT(*) as t FROM ljk_hasil WHERE nilai < 55"))) ? (int)$d['t'] : 0;

// List Ujian Terbaru (Tabel `ujian`)
$list_ujian = [];
$q_list_u = @mysqli_query($conn, "SELECT * FROM ujian ORDER BY tanggal_ujian DESC LIMIT 3");
if ($q_list_u && mysqli_num_rows($q_list_u) > 0) {
    while ($r = mysqli_fetch_assoc($q_list_u)) {
        $list_ujian[] = $r;
    }
}

// 3. HEADER & SIDEBAR TEMPLATE
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- ASSETS STYLESHEET & TAILWIND -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Plus Jakarta Sans', 'sans-serif'],
                }
            }
        }
    }
</script>

<style>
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
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        background-color: #F1F5F9;
    }

    .ljk-wrapper {
        margin-top: -10px !important;
        padding-top: 5px !important;
    }
</style>

<!-- MAIN WRAPPER -->
<div class="main-content ljk-wrapper">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto">

        <!-- BANNER WELCOME CARD -->
        <div class="bg-amber-100 border border-amber-200 rounded-3xl p-6 lg:p-8 flex flex-col md:flex-row justify-between items-start md:items-center relative overflow-hidden shadow-xs">
            <div class="z-10 space-y-2 max-w-xl">
                <h2 class="text-2xl lg:text-3xl font-extrabold text-slate-800 tracking-tight">
                    Selamat datang, <span class="text-[#1E1B4B]"><?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator') ?>!</span>
                </h2>
                <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                    Atur jadwal, cetak LJK 5 opsi (A-E), lalu scan lembar jawaban siswa dengan kamera. Nilai langsung dihitung otomatis.
                </p>
            </div>

            <!-- Graphic Element OMR Status -->
            <div class="mt-4 md:mt-0 flex items-center gap-4 bg-white/80 backdrop-blur p-4 rounded-2xl border border-amber-200/80 shadow-xs z-10 shrink-0">
                <div class="grid grid-cols-5 gap-1.5 p-2 bg-slate-100 rounded-xl">
                    <?php foreach (['A', 'B', 'C', 'D', 'E'] as $i => $opt): ?>
                        <div class="w-4 h-4 rounded-full flex items-center justify-center text-[7px] font-bold <?= ($i === 1 || $i === 4) ? 'bg-[#1E1B4B] text-white' : 'bg-slate-300 text-slate-600' ?>">
                            <?= $opt ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div>
                    <div class="text-xs text-slate-500 font-semibold">Status OMR</div>
                    <div class="text-sm font-bold text-slate-800">20 Soal • A-E Mode</div>
                </div>
            </div>
        </div>

        <!-- TOP CARDS GRID (DATA REAL DATABASE) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md transition">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="text-slate-700 font-bold text-sm">Data Guru</h3>
                        <p class="text-xs text-slate-400 mt-1"><?= $total_guru ?> guru terdaftar</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-indigo-50 text-[#1E1B4B]">
                        <i class="fi fi-rr-user-check text-lg"></i>
                    </div>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="h-full bg-indigo-600 rounded-full" style="width: 100%"></div>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md transition">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="text-slate-700 font-bold text-sm">Data Siswa</h3>
                        <p class="text-xs text-slate-400 mt-1"><?= $total_siswa ?> siswa aktif</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-amber-50 text-amber-600">
                        <i class="fi fi-rr-users text-lg"></i>
                    </div>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="h-full bg-amber-400 rounded-full" style="width: 100%"></div>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md transition">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="text-slate-700 font-bold text-sm">Mata Pelajaran</h3>
                        <p class="text-xs text-slate-400 mt-1"><?= $total_mapel ?> mapel terdata</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-cyan-50 text-cyan-600">
                        <i class="fi fi-rr-book-alt text-lg"></i>
                    </div>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="h-full bg-cyan-400 rounded-full" style="width: 100%"></div>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md transition">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="text-slate-700 font-bold text-sm">Jadwal Ujian</h3>
                        <p class="text-xs text-slate-400 mt-1"><?= $total_ujian ?> ujian • <?= $total_ljk ?> LJK</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600">
                        <i class="fi fi-rr-calendar text-lg"></i>
                    </div>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="h-full bg-rose-400 rounded-full" style="width: 100%"></div>
                </div>
            </div>

        </div>

        <!-- MAIN STATS SECTION -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- KIRI: UJIAN TERDEKAT -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col justify-between space-y-6">
                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-slate-800 text-base">Ujian Terdekat</h3>
                        <a href="ljk_rekap.php" class="text-xs text-indigo-600 font-semibold hover:underline">Lihat semua</a>
                    </div>

                    <div class="space-y-3">
                        <?php if (!empty($list_ujian)): ?>
                            <?php foreach ($list_ujian as $u): ?>
                                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2.5 bg-amber-100 text-amber-700 rounded-xl">
                                            <i class="fi fi-rr-book"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-xs sm:text-sm"><?= htmlspecialchars($u['judul_ujian']) ?></p>
                                            <p class="text-[11px] text-slate-400"><?= date('d M Y', strtotime($u['tanggal_ujian'])) ?> • <?= htmlspecialchars($u['kelas']) ?> • <?= htmlspecialchars($u['mapel']) ?></p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-bold px-2.5 py-1 bg-amber-100 text-amber-800 rounded-lg">AKTIF</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-4 bg-slate-50 text-center rounded-2xl border border-slate-200/60 text-slate-400 text-xs">
                                Belum ada data jadwal ujian di database.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Shortcut Scan CTA Button -->
                <a href="ljk_scan.php" class="w-full py-3.5 bg-gradient-to-r from-[#1E1B4B] to-indigo-900 text-amber-400 font-bold rounded-2xl shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 text-sm">
                    <i class="fi fi-rr-expand text-lg"></i>
                    <span>Mulai Scan LJK Ujian</span>
                </a>
            </div>

            <!-- KANAN: STATISTIK NILAI REAL AUTOMATIC -->
            <div class="lg:col-span-2 bg-[#1E1B4B] text-white p-6 sm:p-7 rounded-3xl shadow-xl flex flex-col justify-between relative overflow-hidden">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h3 class="font-bold text-lg">Statistik Nilai</h3>
                        <p class="text-xs text-indigo-200">Kalkulasi Otomatis Hasil Scan LJK (Opsi A - E)</p>
                    </div>
                    <div class="p-2 bg-indigo-900/60 rounded-xl border border-indigo-700/50 text-amber-400">
                        <i class="fi fi-rr-stats text-xl"></i>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">

                    <div class="space-y-4">
                        <div class="p-4 bg-indigo-900/60 rounded-2xl border border-indigo-700/50 flex justify-between items-center">
                            <span class="text-slate-300 text-sm font-medium">Rata-rata Nilai</span>
                            <span class="text-3xl font-black text-amber-400"><?= $avg_nilai ?></span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3.5 bg-indigo-900/40 rounded-xl border border-indigo-800/40">
                                <span class="text-xs text-slate-400 block font-semibold">Tertinggi</span>
                                <span class="text-xl font-bold text-emerald-400"><?= $max_nilai ?></span>
                            </div>
                            <div class="p-3.5 bg-indigo-900/40 rounded-xl border border-indigo-800/40">
                                <span class="text-xs text-slate-400 block font-semibold">Terendah</span>
                                <span class="text-xl font-bold text-rose-400"><?= $min_nilai ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col items-center justify-center relative">
                        <div class="relative w-44 h-44 flex items-center justify-center">
                            <svg class="w-full h-full transform -rotate-90" viewBox="0 0 36 36">
                                <path class="text-indigo-900" stroke-width="3.5" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                <path class="text-emerald-400" stroke-dasharray="50, 100" stroke-width="3.5" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                <path class="text-amber-400" stroke-dasharray="30, 100" stroke-dashoffset="-50" stroke-width="3.5" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            </svg>
                            <div class="absolute flex flex-col items-center">
                                <span class="text-3xl font-black text-white"><?= round((float)$avg_nilai) ?></span>
                                <span class="text-[9px] uppercase tracking-widest text-amber-300 font-extrabold">Rata-rata</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-x-4 gap-y-2 mt-4 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                                <span class="text-slate-300 font-medium">≥85 (<?= $cnt_s1 ?> Siswa)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                                <span class="text-slate-300 font-medium">70-84 (<?= $cnt_s2 ?> Siswa)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span>
                                <span class="text-slate-300 font-medium">55-69 (<?= $cnt_s3 ?> Siswa)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span>
                                <span class="text-slate-300 font-medium">&lt;55 (<?= $cnt_s4 ?> Siswa)</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>