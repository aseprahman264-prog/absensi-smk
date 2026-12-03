<?php
// lms/siswa/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek Autentikasi Login LMS Siswa
if (!isset($_SESSION['lms_login']) || $_SESSION['lms_login'] !== true || $_SESSION['lms_role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

include "../../includes/config.php";

$query_setting = mysqli_query($conn, "SELECT nama_sekolah, logo_sekolah FROM setting_sekolah LIMIT 1");
$data_setting  = $query_setting ? mysqli_fetch_array($query_setting) : null;

$nama_sekolah = !empty($data_setting['nama_sekolah']) ? $data_setting['nama_sekolah'] : "SMA Garuda Nusantara";
$logo_sekolah = !empty($data_setting['logo_sekolah']) ? $data_setting['logo_sekolah'] : "default-logo.png";

$nama_siswa   = isset($_SESSION['lms_nama']) ? $_SESSION['lms_nama'] : (isset($_SESSION['lms_username']) ? $_SESSION['lms_username'] : 'Siswa LMS');
$nis_siswa    = isset($_SESSION['lms_nis']) ? $_SESSION['lms_nis'] : '-';

// Ambil Foto & ID Kelas Siswa dari Database
$foto_siswa_header = '';
$id_kelas_siswa    = 0;
$nama_kelas_header = 'Siswa';
$q_foto_h = mysqli_query($conn, "SELECT s.id_kelas, s.foto, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas=k.id_kelas WHERE s.nis = '$nis_siswa' OR s.nisn = '$nis_siswa' LIMIT 1");
if ($q_foto_h && $d_fh = mysqli_fetch_assoc($q_foto_h)) {
    $foto_siswa_header = !empty($d_fh['foto']) ? $d_fh['foto'] : '';
    $id_kelas_siswa    = isset($d_fh['id_kelas']) ? $d_fh['id_kelas'] : 0;
    $nama_kelas_header = !empty($d_fh['nama_kelas']) ? $d_fh['nama_kelas'] : 'Siswa';
}

// 1. QUERY REAL-TIME: HITUNG TOTAL AGENDAS TUGAS & PENGUMUMAN UNTUK BADGE MENU
$total_pengumuman = 0;
$q_cnt_peng = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengumuman WHERE target_kelas = '$id_kelas_siswa' OR target_kelas = '$nama_kelas_header' OR target_kelas = 'Semua' OR target_kelas IS NULL OR target_kelas = ''");
if ($q_cnt_peng && $d_cp = mysqli_fetch_assoc($q_cnt_peng)) {
    $total_pengumuman = $d_cp['total'];
}

$total_tugas_pending = 0;
$q_cnt_tugas = mysqli_query($conn, "SELECT COUNT(*) as total FROM tugas WHERE id_kelas = '$id_kelas_siswa' OR id_kelas = '$nama_kelas_header' OR id_kelas IS NULL OR id_kelas = ''");
if ($q_cnt_tugas && $d_ct = mysqli_fetch_assoc($q_cnt_tugas)) {
    $total_tugas_pending = $d_ct['total'];
}

$total_mapel = 0;
$q_cnt_mapel = mysqli_query($conn, "SELECT COUNT(DISTINCT id_mapel) as total FROM jadwal WHERE id_kelas = '$id_kelas_siswa'");
if ($q_cnt_mapel && $d_cm = mysqli_fetch_assoc($q_cnt_mapel)) {
    $total_mapel = $d_cm['total'];
}

// 2. QUERY REAL-TIME NOTIFIKASI DROPDOWN DARI DATABASE DENGAN IKON LENGKAP
$list_notifikasi = array();

// Fetch 3 Tugas Terbaru Kelas Siswa
$q_notif_tugas = mysqli_query($conn, "SELECT id, judul_tugas, mapel, tipe, tanggal_upload FROM tugas WHERE (id_kelas = '$id_kelas_siswa' OR id_kelas = '$nama_kelas_header' OR id_kelas IS NULL OR id_kelas = '') ORDER BY id DESC LIMIT 3");
if ($q_notif_tugas) {
    while ($nt = mysqli_fetch_assoc($q_notif_tugas)) {
        $tgl = !empty($nt['tanggal_upload']) ? date('H:i', strtotime($nt['tanggal_upload'])) : 'Baru';
        $tipe_val = !empty($nt['tipe']) ? $nt['tipe'] : 'Tugas';

        // Pilih Ikon berdasarkan Tipe Tugas
        $icon_tipe = 'uil-file-text';
        if ($tipe_val === 'Quiz') $icon_tipe = 'uil-question-circle';
        else if ($tipe_val === 'PR') $icon_tipe = 'uil-home';

        $list_notifikasi[] = [
            'tipe'      => 'Tugas Baru',
            'tipe_tugas' => $tipe_val,
            'icon'      => $icon_tipe,
            'bg'        => 'bg-blue-600 text-white',
            'judul'     => !empty($nt['judul_tugas']) ? $nt['judul_tugas'] : 'Tugas Baru',
            'sub'       => !empty($nt['mapel']) ? $nt['mapel'] : 'Mata Pelajaran',
            'waktu'     => $tgl
        ];
    }
}

// Fetch 2 Pengumuman Terbaru
$q_notif_peng = mysqli_query($conn, "SELECT id, judul, created_at FROM pengumuman WHERE (target_kelas = '$id_kelas_siswa' OR target_kelas = '$nama_kelas_header' OR target_kelas = 'Semua' OR target_kelas IS NULL OR target_kelas = '') ORDER BY id DESC LIMIT 2");
if (!$q_notif_peng) {
    $q_notif_peng = mysqli_query($conn, "SELECT id, judul, NOW() as created_at FROM pengumuman ORDER BY id DESC LIMIT 2");
}

if ($q_notif_peng) {
    while ($np = mysqli_fetch_assoc($q_notif_peng)) {
        $tgl_p = !empty($np['created_at']) ? date('H:i', strtotime($np['created_at'])) : 'Info';
        $list_notifikasi[] = [
            'tipe'      => 'Pengumuman',
            'tipe_tugas' => 'Info',
            'icon'      => 'uil-megaphone',
            'bg'        => 'bg-teal-600 text-white',
            'judul'     => !empty($np['judul']) ? $np['judul'] : 'Info Sekolah',
            'sub'       => 'Pengumuman LMS',
            'waktu'     => $tgl_p
        ];
    }
}

$total_notif = count($list_notifikasi);

// Deteksi nama file halaman aktif
$current_page = basename($_SERVER['PHP_SELF']);

// DAFTAR NAVIGASI MENU LMS SISWA
$nav_items = [
    'dashboard.php'   => ['label' => 'Beranda', 'icon' => 'uil-grid', 'icon_color' => 'text-blue-600', 'bg_active' => 'bg-blue-600 text-white font-bold shadow-xs'],
    'jadwal.php'      => ['label' => 'Jadwal Pelajaran', 'icon' => 'uil-calendar-alt', 'icon_color' => 'text-sky-600', 'bg_active' => 'bg-blue-600 text-white font-bold shadow-xs'],
    'presensi.php'    => ['label' => 'Presensi Hari Ini', 'icon' => 'uil-check-square', 'icon_color' => 'text-emerald-600', 'bg_active' => 'bg-blue-600 text-white font-bold shadow-xs'],
    'mapel.php'       => ['label' => 'Mata Pelajaran', 'icon' => 'uil-book-open', 'badge' => ($total_mapel > 0 ? $total_mapel : null), 'icon_color' => 'text-teal-600', 'bg_active' => 'bg-blue-600 text-white font-bold shadow-xs'],
    'tugas.php'       => ['label' => 'Tugas & PR', 'icon' => 'uil-file-edit-alt', 'badge' => ($total_tugas_pending > 0 ? $total_tugas_pending : null), 'icon_color' => 'text-amber-600', 'bg_active' => 'bg-blue-600 text-white font-bold shadow-xs'],
    'nilai.php'       => ['label' => 'Nilai & Rapor', 'icon' => 'uil-chart-line', 'icon_color' => 'text-blue-600', 'bg_active' => 'bg-blue-600 text-white font-bold shadow-xs'],
    'pengumuman.php'  => ['label' => 'Pengumuman', 'icon' => 'uil-megaphone', 'badge' => ($total_pengumuman > 0 ? $total_pengumuman : null), 'icon_color' => 'text-red-600', 'bg_active' => 'bg-blue-600 text-white font-bold shadow-xs'],
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'LMS Siswa'; ?> - <?php echo htmlspecialchars($nama_sekolah); ?></title>
    <link rel="icon" type="image/png" href="../../assets/img/<?php echo htmlspecialchars($logo_sekolah); ?>">

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">

    <!-- SweetAlert2 Plugin -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif']
                    },
                    colors: {
                        blue: {
                            50: '#EFF6FF',
                            100: '#DBEAFE',
                            500: '#3B82F6',
                            600: '#2563EB',
                            700: '#1D4ED8',
                            800: '#1E40AF',
                            900: '#1E3A8A'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
            text-decoration: none !important;
        }

        a,
        button {
            text-decoration: none !important;
        }

        body {
            background-color: #F8FAFC;
        }

        .swal2-styled:focus,
        .swal2-styled:active,
        button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    </style>
</head>

<body class="min-h-screen text-slate-800 flex flex-col antialiased">

    <!-- NAVBAR ATAS (WHITE CLEAN MODERN) -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md text-slate-800 shadow-xs border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 border-b border-slate-100/80">
            <div class="flex items-center justify-between h-16 gap-3">

                <!-- BRAND & LOGO SEKOLAH -->
                <a href="dashboard.php" class="flex items-center gap-3 group shrink-0 no-underline">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-50 to-indigo-50 flex items-center justify-center p-1.5 border border-blue-100 shadow-xs group-hover:scale-105 transition-transform overflow-hidden">
                        <img src="../../assets/img/<?php echo htmlspecialchars($logo_sekolah); ?>"
                            alt="Logo Sekolah"
                            class="w-full h-full object-contain"
                            onerror="this.onerror=null; this.parentElement.innerHTML='<i class=\'mdi mdi-school text-2xl text-blue-600\'></i>';">
                    </div>

                    <div class="flex flex-col">
                        <span class="font-extrabold text-sm sm:text-base md:text-lg tracking-tight text-slate-900 leading-tight truncate max-w-[170px] sm:max-w-none">
                            <?php echo htmlspecialchars($nama_sekolah); ?>
                        </span>
                        <span class="text-[9px] sm:text-[10px] font-bold text-blue-600 uppercase tracking-wider">Learning Management System</span>
                    </div>
                </a>

                <!-- ACTION RIGHT: NOTIFIKASI REAL-TIME & PROFIL SISWA -->
                <div class="flex items-center gap-3 shrink-0">

                    <!-- 1. NOTIFIKASI LONCENG REAL-TIME -->
                    <div class="relative">
                        <button id="btnNotifToggle" type="button" class="relative p-2.5 text-slate-600 hover:text-blue-600 transition flex items-center justify-center rounded-2xl hover:bg-slate-100/70 border border-transparent hover:border-slate-200">
                            <i class="uil uil-bell text-2xl"></i>

                            <!-- BADGE MERAH REAL-TIME -->
                            <span id="notifPulseWrapper" class="absolute top-1.5 right-1.5 flex h-4 w-4">
                                <?php if ($total_notif > 0): ?>
                                    <span id="notifPing" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                <?php endif; ?>
                                <span id="notifBadge" class="relative inline-flex rounded-full h-4 w-4 bg-red-600 text-white text-[9px] font-black items-center justify-center shadow-xs">
                                    <?php echo $total_notif; ?>
                                </span>
                            </span>
                        </button>

                        <!-- DROPDOWN NOTIFIKASI REAL-TIME DENGAN IKON TIPE -->
                        <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-72 sm:w-80 bg-white rounded-3xl shadow-xl border border-slate-200/80 py-2.5 z-50">
                            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
                                <span class="font-bold text-xs text-slate-800 flex items-center gap-1.5">
                                    <i class="uil uil-bell text-red-600 text-base"></i> Notifikasi Terbaru
                                </span>
                                <button id="btnClearNotif" type="button" class="text-[10px] font-bold text-blue-600 hover:text-blue-700 transition cursor-pointer">
                                    Tandai Dibaca
                                </button>
                            </div>

                            <div id="notifListContainer" class="max-h-64 overflow-y-auto divide-y divide-slate-50">
                                <?php if ($total_notif > 0): ?>
                                    <?php foreach ($list_notifikasi as $n): ?>
                                        <div class="p-3 hover:bg-slate-50/80 transition flex items-start gap-3">
                                            <!-- BADGE IKON TIPE TUGAS -->
                                            <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center text-xs font-bold shadow-2xs <?php echo $n['bg']; ?>">
                                                <i class="uil <?php echo $n['icon']; ?> text-sm"></i>
                                            </div>
                                            <div class="flex-1 space-y-0.5 overflow-hidden">
                                                <div class="flex justify-between items-center text-[10px]">
                                                    <span class="font-bold text-slate-700 uppercase flex items-center gap-1">
                                                        <i class="uil <?php echo $n['icon']; ?> text-blue-600"></i> <?php echo $n['tipe']; ?>
                                                    </span>
                                                    <span class="text-slate-400 font-medium"><?php echo $n['waktu']; ?></span>
                                                </div>
                                                <p class="text-xs font-bold text-slate-800 truncate"><?php echo htmlspecialchars($n['judul']); ?></p>
                                                <p class="text-[10px] text-slate-500 font-medium flex items-center gap-1">
                                                    <i class="uil uil-book-alt text-slate-400"></i> <?php echo htmlspecialchars($n['sub']); ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="p-6 text-center text-slate-400 space-y-1">
                                        <i class="uil uil-bell-slash text-2xl text-slate-300"></i>
                                        <p class="text-xs font-semibold text-slate-500">Tidak ada notifikasi baru (0)</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- 2. AVATAR PROFIL SISWA DROPDOWN -->
                    <div class="relative">
                        <button id="btnProfileToggle" type="button" class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold flex items-center justify-center text-sm overflow-hidden shadow-xs border-2 border-blue-500/20 hover:scale-105 transition duration-150">
                            <?php
                            $path_foto_h = "../../assets/img/siswa/" . $foto_siswa_header;
                            if (!empty($foto_siswa_header) && file_exists($path_foto_h)):
                            ?>
                                <img src="<?php echo $path_foto_h; ?>" class="w-full h-full object-cover" alt="Foto Profile">
                            <?php else: ?>
                                <?php echo strtoupper(substr($nama_siswa, 0, 1)); ?>
                            <?php endif; ?>
                        </button>

                        <!-- DROPDOWN MENU PROFIL SISWA -->
                        <div id="profileDropdown" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-3xl shadow-xl border border-slate-200/80 p-3.5 z-50 space-y-3">
                            <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                                <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-black text-sm flex items-center justify-center overflow-hidden shrink-0 shadow-xs">
                                    <?php if (!empty($foto_siswa_header) && file_exists($path_foto_h)): ?>
                                        <img src="<?php echo $path_foto_h; ?>" class="w-full h-full object-cover" alt="Foto">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($nama_siswa, 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="overflow-hidden">
                                    <h4 class="font-extrabold text-xs text-slate-900 truncate"><?php echo htmlspecialchars($nama_siswa); ?></h4>
                                    <p class="text-[10px] text-blue-600 font-bold mt-0.5"><?php echo htmlspecialchars($nama_kelas_header); ?> &bull; NIS: <?php echo htmlspecialchars($nis_siswa); ?></p>
                                </div>
                            </div>

                            <div class="space-y-1">
                                <a href="dashboard.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition no-underline">
                                    <i class="uil uil-id-card text-blue-600 text-base"></i> Kartu Digital Siswa
                                </a>
                                <a href="presensi.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition no-underline">
                                    <i class="uil uil-check-square text-emerald-600 text-base"></i> Presensi Harian
                                </a>
                                <a href="tugas.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 transition no-underline">
                                    <i class="uil uil-file-alt text-amber-500 text-base"></i> Tugas Pending
                                </a>
                            </div>

                            <div class="pt-2 border-t border-slate-100">
                                <a href="logout.php" id="btnLogoutNav" class="flex items-center justify-center gap-2 w-full py-2 bg-red-50 hover:bg-red-500 text-red-600 hover:text-white rounded-xl text-xs font-bold transition no-underline">
                                    <i class="uil uil-sign-out-alt text-base"></i> Keluar dari LMS
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- TOMBOL TOGGLE MENU MOBILE -->
                    <button id="btnToggleMobile" type="button" class="lg:hidden p-2 rounded-2xl bg-slate-100 text-slate-600 hover:text-blue-600 hover:bg-slate-200/80 transition">
                        <i id="iconMobileMenu" class="uil uil-bars text-xl"></i>
                    </button>
                </div>

            </div>
        </div>

        <!-- DESKTOP NAVIGATION BAR -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 hidden lg:block">
            <nav class="flex items-center space-x-1.5 py-2 overflow-x-auto">
                <?php foreach ($nav_items as $file => $item):
                    $isActive = ($current_page === $file);
                    $btnClass = $isActive
                        ? $item['bg_active']
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70 font-semibold';
                ?>
                    <a href="<?php echo $file; ?>" class="relative inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs transition-all duration-150 whitespace-nowrap no-underline <?php echo $btnClass; ?>">
                        <i class="uil <?php echo $item['icon']; ?> text-base <?php echo $isActive ? 'text-white' : $item['icon_color']; ?>"></i>
                        <span class="relative pr-1"><?php echo $item['label']; ?></span>

                        <!-- FLOATING BADGE MERAH PRESISI -->
                        <?php if (isset($item['badge']) && $item['badge'] !== null): ?>
                            <span class="inline-flex items-center justify-center h-3.5 min-w-[15px] px-1 rounded-full bg-red-600 text-white text-[8.5px] font-black shadow-xs ring-2 ring-white -mt-2 -ml-0.5">
                                <?php echo $item['badge']; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <!-- MOBILE NAVIGATION DROPDOWN -->
        <div id="mobileMenuDropdown" class="hidden lg:hidden border-t border-slate-100 bg-white px-4 pt-3 pb-4 space-y-1.5 shadow-lg">
            <div class="px-2 pb-2 text-[11px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 mb-2">
                Menu Utama LMS Siswa
            </div>
            <?php foreach ($nav_items as $file => $item):
                $isActive = ($current_page === $file);
                $btnClass = $isActive
                    ? 'bg-blue-600 text-white font-bold'
                    : 'text-slate-700 hover:bg-slate-50 font-semibold';
            ?>
                <a href="<?php echo $file; ?>" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs transition duration-150 no-underline <?php echo $btnClass; ?>">
                    <div class="flex items-center gap-3">
                        <i class="uil <?php echo $item['icon']; ?> text-lg <?php echo $isActive ? 'text-white' : $item['icon_color']; ?>"></i>
                        <span><?php echo $item['label']; ?></span>
                    </div>
                    <?php if (isset($item['badge']) && $item['badge'] !== null): ?>
                        <span class="px-1.5 py-0.2 text-[9px] bg-red-600 text-white rounded-full font-black shadow-xs">
                            <?php echo $item['badge']; ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </header>

    <!-- SCRIPT EVENT TOGGLE & SWEETALERT LOGOUT -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnNotifToggle = document.getElementById('btnNotifToggle');
            const notifDropdown = document.getElementById('notifDropdown');
            const btnClearNotif = document.getElementById('btnClearNotif');
            const notifPing = document.getElementById('notifPing');
            const notifBadge = document.getElementById('notifBadge');
            const notifListContainer = document.getElementById('notifListContainer');

            const btnProfileToggle = document.getElementById('btnProfileToggle');
            const profileDropdown = document.getElementById('profileDropdown');

            const btnLogoutNav = document.getElementById('btnLogoutNav');
            const btnToggleMobile = document.getElementById('btnToggleMobile');
            const mobileMenuDropdown = document.getElementById('mobileMenuDropdown');
            const iconMobileMenu = document.getElementById('iconMobileMenu');

            // 1. TOGGLE NOTIFIKASI
            if (btnNotifToggle && notifDropdown) {
                btnNotifToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (profileDropdown) profileDropdown.classList.add('hidden');
                    notifDropdown.classList.toggle('hidden');
                });
            }

            // CLEAR NOTIFIKASI ACTION
            if (btnClearNotif) {
                btnClearNotif.addEventListener('click', function() {
                    if (notifPing) notifPing.remove();
                    if (notifBadge) notifBadge.textContent = '0';

                    if (notifListContainer) {
                        notifListContainer.innerHTML = `
                            <div class="p-6 text-center text-slate-400 space-y-1">
                                <i class="uil uil-bell-slash text-2xl text-slate-300"></i>
                                <p class="text-xs font-semibold text-slate-500">Tidak ada notifikasi baru (0)</p>
                            </div>
                        `;
                    }
                });
            }

            // 2. TOGGLE PROFILE DROPDOWN
            if (btnProfileToggle && profileDropdown) {
                btnProfileToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (notifDropdown) notifDropdown.classList.add('hidden');
                    profileDropdown.classList.toggle('hidden');
                });
            }

            // TUTUP DROPDOWN SAAT KLIK OUTSIDE
            document.addEventListener('click', function(e) {
                if (notifDropdown && !notifDropdown.contains(e.target) && !btnNotifToggle.contains(e.target)) {
                    notifDropdown.classList.add('hidden');
                }
                if (profileDropdown && !profileDropdown.contains(e.target) && !btnProfileToggle.contains(e.target)) {
                    profileDropdown.classList.add('hidden');
                }
            });

            // 3. TOGGLE MOBILE MENU
            if (btnToggleMobile && mobileMenuDropdown) {
                btnToggleMobile.addEventListener('click', function() {
                    mobileMenuDropdown.classList.toggle('hidden');
                    if (mobileMenuDropdown.classList.contains('hidden')) {
                        iconMobileMenu.classList.remove('uil-multiply');
                        iconMobileMenu.classList.add('uil-bars');
                    } else {
                        iconMobileMenu.classList.remove('uil-bars');
                        iconMobileMenu.classList.add('uil-multiply');
                    }
                });
            }

            // 4. POPUP CONFIRMATION LOGOUT SWEETALERT2
            if (btnLogoutNav) {
                btnLogoutNav.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetUrl = this.href;

                    Swal.fire({
                        html: `
                        <style>
                            .swal2-popup { 
                                font-family: 'Poppins', sans-serif !important; 
                                border-radius: 24px !important; 
                                padding: 24px 20px !important; 
                                width: 320px !important; 
                            }
                            .logout-icon-box {
                                width: 60px;
                                height: 60px;
                                background: #FEE2E2;
                                border: 2.5px solid #EF4444;
                                border-radius: 50%;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                margin: 4px auto 14px;
                                box-shadow: 0 8px 20px rgba(239, 68, 68, 0.2);
                            }
                            .logout-icon-box i {
                                font-size: 32px;
                                color: #EF4444 !important;
                            }
                            .logout-title {
                                font-size: 17px;
                                font-weight: 700;
                                color: #1E293B;
                                margin-bottom: 4px;
                            }
                            .logout-text {
                                font-size: 12px;
                                color: #64748B;
                                margin-bottom: 16px;
                            }
                            .btn-confirm-logout {
                                width: 100%;
                                background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%) !important;
                                color: #FFFFFF !important;
                                border-radius: 12px !important;
                                padding: 11px 16px !important;
                                font-weight: 600 !important;
                                font-size: 12.5px !important;
                                border: none !important;
                                box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important;
                                cursor: pointer !important;
                                margin-bottom: 8px;
                                outline: none !important;
                            }
                            .btn-cancel-logout {
                                width: 100%;
                                background: #F1F5F9 !important;
                                color: #64748B !important;
                                border-radius: 12px !important;
                                padding: 9px 16px !important;
                                font-weight: 600 !important;
                                font-size: 12px !important;
                                border: none !important;
                                cursor: pointer !important;
                                outline: none !important;
                            }
                        </style>
                        <div class="logout-icon-box">
                            <i class="mdi mdi-logout-variant"></i>
                        </div>
                        <div class="logout-title">Konfirmasi Keluar</div>
                        <p class="logout-text">Apakah Anda yakin ingin mengakhiri sesi kelas LMS?</p>
                    `,
                        showConfirmButton: true,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Keluar Sekarang',
                        cancelButtonText: 'Batal',
                        customClass: {
                            confirmButton: 'btn-confirm-logout',
                            cancelButton: 'btn-cancel-logout'
                        },
                        buttonsStyling: false,
                        allowOutsideClick: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Swal.fire({
                                title: '',
                                html: `
                                <style>
                                    .swal2-popup { 
                                        font-family: 'Poppins', sans-serif !important; 
                                        border-radius: 24px !important; 
                                        padding: 24px 20px !important; 
                                        width: 320px !important; 
                                    }
                                    .dual-ring-wrapper {
                                        position: relative;
                                        width: 60px;
                                        height: 60px;
                                        margin: 6px auto 14px;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                    }
                                    .ring-outer {
                                        position: absolute;
                                        width: 100%;
                                        height: 100%;
                                        border: 4px solid rgba(239, 68, 68, 0.15);
                                        border-top-color: #EF4444;
                                        border-right-color: #F59E0B;
                                        border-bottom-color: #3B82F6;
                                        border-radius: 50%;
                                        animation: ringRotate 0.9s linear infinite;
                                    }
                                    .ring-inner {
                                        position: absolute;
                                        width: 68%;
                                        height: 68%;
                                        border: 3.5px solid rgba(239, 68, 68, 0.15);
                                        border-top-color: #EF4444;
                                        border-left-color: #F59E0B;
                                        border-radius: 50%;
                                        animation: ringRotateReverse 0.7s linear infinite;
                                    }
                                    .ring-icon {
                                        font-size: 22px;
                                        color: #EF4444;
                                    }
                                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                                </style>
                                <div class="dual-ring-wrapper">
                                    <div class="ring-outer"></div>
                                    <div class="ring-inner"></div>
                                    <i class="mdi mdi-power ring-icon"></i>
                                </div>
                                <div class="spin-title">Mengakhiri Sesi</div>
                                <div class="spin-sub">Membersihkan session login LMS...</div>
                            `,
                                showConfirmButton: false,
                                allowOutsideClick: false,
                                timer: 1000
                            }).then(() => {
                                window.location.href = targetUrl;
                            });
                        }
                    });
                });
            }
        });
    </script>

    <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 space-y-6">