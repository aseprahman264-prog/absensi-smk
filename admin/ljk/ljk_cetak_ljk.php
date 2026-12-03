<?php

/**
 * Generator & Template Cetak LJK Digital A4 (Dual Mode: Blank & Data Siswa Real MySQL + Logo Sekolah)
 * File: admin/ljk/ljk_cetak_ljk.php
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

// 2. AMBIL PARAMETER MODE, SISWA & UJIAN
$mode       = isset($_GET['mode']) ? $_GET['mode'] : 'siswa'; // 'blank' atau 'siswa'
$nisn_param = isset($_GET['nisn']) ? mysqli_real_escape_string($conn, $_GET['nisn']) : '';
$id_ujian   = isset($_GET['id_jadwal']) ? mysqli_real_escape_string($conn, $_GET['id_jadwal']) : (isset($_GET['id_ujian']) ? mysqli_real_escape_string($conn, $_GET['id_ujian']) : '1');

// Query Data Sekolah & Logo Real Database
$q_set = @mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($q_set && mysqli_num_rows($q_set) > 0) ? mysqli_fetch_array($q_set) : [];
$nama_sekolah = $s['nama_sekolah'] ?? 'SMP EDUDIGITAL';

// Deteksi file logo sekolah dari database / lokasi folder assets
$logo_sekolah = '';
if (!empty($s['logo']) && file_exists("../../uploads/" . $s['logo'])) {
    $logo_sekolah = "../../uploads/" . $s['logo'];
} elseif (!empty($s['foto']) && file_exists("../../uploads/" . $s['foto'])) {
    $logo_sekolah = "../../uploads/" . $s['foto'];
} elseif (file_exists("../../assets/img/logo.png")) {
    $logo_sekolah = "../../assets/img/logo.png";
}

// Query Data Ujian dari Tabel `ujian`
$nama_mapel = "UH Matematika Bab 3";
$q_u = @mysqli_query($conn, "SELECT judul_ujian, mapel, kelas FROM ujian WHERE id_ujian = '$id_ujian' LIMIT 1");
if ($q_u && $d_u = mysqli_fetch_assoc($q_u)) {
    $nama_mapel = $d_u['judul_ujian'] ?: $d_u['mapel'];
}

// Kondisi data berdasarkan mode cetak (Blank vs Siswa Real MySQL)
if ($mode === 'blank') {
    $nama_siswa  = "........................................";
    $kelas_siswa = "..........";
    $nisn_siswa  = "....................";
    $qr_payload  = "LJK-{$id_ujian}-BLANK-A";
} else {
    $nama_siswa  = "Nizam Arrasyid";
    $kelas_siswa = "7 A";
    $nisn_siswa  = !empty($nisn_param) ? $nisn_param : '222222';

    if (!empty($nisn_param)) {
        $q_siswa = @mysqli_query($conn, "SELECT s.nama, s.nis, s.nisn, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.nisn = '$nisn_param' OR s.nis = '$nisn_param' LIMIT 1");
        if ($q_siswa && $d_s = mysqli_fetch_assoc($q_siswa)) {
            $nama_siswa  = $d_s['nama'];
            $kelas_siswa = $d_s['nama_kelas'] ?? '7 A';
            $nisn_siswa  = $d_s['nisn'] ?: $d_s['nis'];
        }
    }
    $qr_payload = "LJK-{$id_ujian}-{$nisn_siswa}-A";
}

$qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($qr_payload);

// 3. HEADER & SIDEBAR TEMPLATE
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- ASSETS STYLESHEET & TAILWIND -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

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

    /* KERTAS A4 PRINT SPECIFICATION */
    .a4-sheet {
        width: 210mm;
        min-height: 297mm;
        padding: 12mm 15mm;
        margin: 0 auto;
        background: #FFFFFF;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        position: relative;
        box-sizing: border-box;
        color: #000000;
        font-family: 'Space Mono', monospace;
    }

    /* FIDUCIAL REGISTRATION MARKS UNTUK OPENCV SCANNER */
    .fiducial-mark {
        width: 8mm;
        height: 8mm;
        background-color: #000000;
        position: absolute;
    }

    .fid-tl {
        top: 6mm;
        left: 6mm;
    }

    .fid-tr {
        top: 6mm;
        right: 6mm;
    }

    .fid-bl {
        bottom: 6mm;
        left: 6mm;
    }

    .fid-br {
        bottom: 6mm;
        right: 6mm;
    }

    /* CSS CETAK / PRINT MEDIA OVERRIDE */
    @media print {
        @page {
            size: A4 portrait;
            margin: 0;
        }

        body,
        html {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .no-print,
        header,
        nav,
        .sidebar,
        .topbar,
        footer {
            display: none !important;
        }

        .main-content,
        .ljk-wrapper {
            margin-left: 0 !important;
            padding: 0 !important;
            margin-top: 0 !important;
        }

        .a4-sheet {
            box-shadow: none !important;
            width: 100% !important;
            height: 100% !important;
            padding: 10mm 12mm !important;
        }
    }
</style>

<!-- MAIN WRAPPER -->
<div class="main-content ljk-wrapper">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto">

        <!-- HEADER TOOLBAR CONTROL WITH DUAL MODE SWITCH -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4 no-print">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight flex items-center">
                    <span class="p-2.5 bg-indigo-50 text-[#1E1B4B] rounded-xl mr-3 flex items-center justify-center">
                        <i class="fi fi-rr-print text-lg"></i>
                    </span>
                    Pratinjau Cetak LJK A4
                </h1>
                <p class="text-xs text-slate-400 font-medium mt-1">Mode Cetak Saat Ini: <strong class="text-indigo-900 uppercase"><?= ($mode === 'blank') ? 'LJK Kosong / Massal' : 'LJK Data Siswa' ?></strong></p>
            </div>

            <!-- DUAL MODE SWITCH BUTTONS & ACTION PRINT -->
            <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                <div class="flex bg-slate-100 p-1 rounded-xl border border-slate-200">
                    <a href="ljk_cetak_ljk.php?mode=blank&id_jadwal=<?= $id_ujian ?>" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition <?= ($mode === 'blank') ? 'bg-[#1E1B4B] text-amber-400 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                        <i class="fi fi-rr-document mr-1"></i> LJK Kosong (Blank)
                    </a>
                    <a href="ljk_cetak_ljk.php?mode=siswa&nisn=<?= $nisn_param ?>&id_jadwal=<?= $id_ujian ?>" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition <?= ($mode === 'siswa') ? 'bg-[#1E1B4B] text-amber-400 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                        <i class="fi fi-rr-user mr-1"></i> LJK Data Siswa
                    </a>
                </div>

                <a href="ljk_scan.php" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center justify-center gap-2">
                    <i class="fi fi-rr-arrow-left"></i> Kembali
                </a>
                <button type="button" onclick="window.print()" class="px-5 py-2.5 bg-[#1E1B4B] hover:bg-indigo-900 text-amber-400 font-extrabold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2">
                    <i class="fi fi-rr-print"></i> Cetak Sekarang
                </button>
            </div>
        </div>

        <!-- PRINTABLE CANVAS (KERTAS LEMBAR A4) -->
        <div class="overflow-x-auto pb-8">
            <div class="a4-sheet border border-slate-300 rounded-sm">

                <!-- 4 FIDUCIAL CORNER MARKS -->
                <div class="fiducial-mark fid-tl"></div>
                <div class="fiducial-mark fid-tr"></div>
                <div class="fiducial-mark fid-bl"></div>
                <div class="fiducial-mark fid-br"></div>

                <!-- KOP LJK SEKOLAH WITH LOGO -->
                <div class="border-b-4 border-black pb-3 mb-4 flex items-center justify-center gap-4 relative">
                    <?php if (!empty($logo_sekolah)): ?>
                        <img src="<?= $logo_sekolah ?>" alt="Logo Sekolah" class="w-14 h-14 object-contain absolute left-2 top-0">
                    <?php endif; ?>

                    <div class="text-center">
                        <h2 class="text-xl font-black tracking-widest uppercase text-black"><?= strtoupper(htmlspecialchars($nama_sekolah)) ?></h2>
                        <h3 class="text-sm font-bold tracking-wider uppercase text-black mt-0.5">LEMBAR JAWABAN KOMPUTER (LJK) DIGITAL</h3>
                        <p class="text-[10px] text-black font-semibold mt-0.5">Penilaian Sumatif / Ulangan Harian • Tahun Ajaran 2026/2027</p>
                    </div>
                </div>

                <!-- METADATA SISWA & QR CODE CONTAINER -->
                <div class="grid grid-cols-12 gap-3 mb-4">
                    <!-- Data Diri Siswa (Dinamis Blank / Terisi) -->
                    <div class="col-span-8 border-2 border-black p-3 rounded-md text-xs space-y-1.5 bg-white">
                        <div class="flex justify-between border-b border-black/20 pb-1">
                            <span class="font-bold text-black">Mata Pelajaran :</span>
                            <span class="font-black text-black"><?= htmlspecialchars($nama_mapel) ?></span>
                        </div>
                        <div class="flex justify-between border-b border-black/20 pb-1">
                            <span class="font-bold text-black">Nama Siswa :</span>
                            <span class="font-black text-black"><?= htmlspecialchars($nama_siswa) ?></span>
                        </div>
                        <div class="flex justify-between border-b border-black/20 pb-1">
                            <span class="font-bold text-black">NISN / No. ID :</span>
                            <span class="font-black text-black"><?= htmlspecialchars($nisn_siswa) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-bold text-black">Kelas / Paket :</span>
                            <span class="font-black text-black"><?= htmlspecialchars($kelas_siswa) ?> / PAKET A</span>
                        </div>
                    </div>

                    <!-- QR Code OMR Decoder -->
                    <div class="col-span-4 border-2 border-black p-2 rounded-md flex flex-col items-center justify-center text-center bg-white">
                        <img src="<?= $qr_code_url ?>" alt="QR Code" class="w-16 h-16 object-contain border border-black p-0.5">
                        <span class="text-[9px] font-mono font-bold mt-1 tracking-wider text-black"><?= $qr_payload ?></span>
                    </div>
                </div>

                <!-- PETUNJUK PENGISIAN LJK -->
                <div class="p-2 border border-black text-[9.5px] mb-4 leading-snug font-bold text-black bg-slate-50">
                    PETUNJUK: Hitamkan bulatan secara penuh menggunakan pensil 2B pada opsi A, B, C, D, atau E.
                    Contoh pengisian benar: [A] [B] (●) [D] [E]. Hapus hingga bersih jika ingin mengganti jawaban.
                </div>

                <!-- MATRIKS KISI BULATAN JAWABAN (20 SOAL - 5 OPSI A TO E) -->
                <div class="border-2 border-black p-4 rounded-md">
                    <h4 class="text-xs font-black uppercase text-center border-b-2 border-black pb-2 mb-3 tracking-widest">
                        MATRIKS JAWABAN PILIHAN GANANDA (A - E)
                    </h4>

                    <div class="grid grid-cols-2 gap-x-8 gap-y-2 text-xs">
                        <?php for ($i = 1; $i <= 10; $i++):
                            $q1 = $i;
                            $q2 = $i + 10;
                        ?>
                            <!-- Kiri: Nomor 1-10 -->
                            <div class="flex items-center justify-between border-b border-black/30 pb-1.5">
                                <span class="font-black text-black w-6 text-xs"><?= sprintf('%02d', $q1) ?>.</span>
                                <div class="flex gap-2">
                                    <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                                        <div class="w-5 h-5 rounded-full border-2 border-black flex items-center justify-center text-[10px] font-black text-black">
                                            <?= $opt ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Kanan: Nomor 11-20 -->
                            <div class="flex items-center justify-between border-b border-black/30 pb-1.5">
                                <span class="font-black text-black w-6 text-xs"><?= sprintf('%02d', $q2) ?>.</span>
                                <div class="flex gap-2">
                                    <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                                        <div class="w-5 h-5 rounded-full border-2 border-black flex items-center justify-center text-[10px] font-black text-black">
                                            <?= $opt ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- FOOTER DOKUMEN CETAK -->
                <div class="mt-6 flex justify-between items-end text-[10px] font-bold text-black border-t border-black/30 pt-2">
                    <div>
                        <span>Sistem Koreksi LJK OMR Digital</span>
                    </div>
                    <div>
                        <span>Dicetak pada: <?= date('d/m/Y H:i') ?> WIB</span>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>