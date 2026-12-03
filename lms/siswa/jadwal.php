<?php
// lms/siswa/jadwal.php
$page_title = "Jadwal Pelajaran";
include "header.php";

// =========================================================================
// 1. AMBIL DATA KELAS SISWA AKTIF DARI SESSION / DATABASE
// =========================================================================

$siswa_id      = 0;
$nis_siswa     = isset($_SESSION['lms_nis']) ? $_SESSION['lms_nis'] : '-';
$nama_kelas    = 'Belum Ada Kelas';
$id_kelas_user = 0;

$q_siswa = mysqli_query($conn, "SELECT s.id, s.id_kelas, k.nama_kelas 
    FROM siswa s 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
    WHERE s.nis = '$nis_siswa' OR s.nisn = '$nis_siswa' LIMIT 1");

if ($q_siswa && $d_s = mysqli_fetch_assoc($q_siswa)) {
    $siswa_id      = $d_s['id'];
    $id_kelas_user = isset($d_s['id_kelas']) ? $d_s['id_kelas'] : 0;
    $nama_kelas    = !empty($d_s['nama_kelas']) ? $d_s['nama_kelas'] : 'Belum Ada Kelas';
}

// Daftar Hari dalam Seminggu
$daftar_hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

// Deteksi Hari Ini dalam Bahasa Indonesia
$hari_inggris = date('l');
$map_hari = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
];
$hari_ini_real = isset($map_hari[$hari_inggris]) ? $map_hari[$hari_inggris] : 'Senin';

// Filter Hari yang Dipilih (Default Hari Ini)
$hari_pilihan = isset($_GET['hari']) ? $_GET['hari'] : ($hari_ini_real === 'Minggu' ? 'Senin' : $hari_ini_real);

// =========================================================================
// 2. QUERY JOIN STRUCTUR PRESISI SAMA PERSIS DENGAN PHPMYADMIN
// =========================================================================
$q_jadwal = mysqli_query($conn, "SELECT 
    j.id_jadwal,
    j.hari,
    j.jam_mulai,
    j.jam_selesai,
    j.jumlah_jp,
    j.ruangan,
    m.nama_mapel,
    g.nama AS nama_guru
    FROM jadwal j
    LEFT JOIN mapel m ON j.id_mapel = m.id
    LEFT JOIN guru g ON m.id_guru = g.id
    WHERE j.hari = '$hari_pilihan' 
    AND j.id_kelas = '$id_kelas_user'
    ORDER BY j.jam_mulai ASC");

$total_jadwal = ($q_jadwal) ? mysqli_num_rows($q_jadwal) : 0;
$jam_sekarang = date('H:i:s');
?>

<div class="space-y-5">

    <!-- PAGE HEADER BANNER CLEAN -->
    <div class="rounded-3xl bg-gradient-to-r from-blue-900 via-sky-900 to-slate-900 p-5 sm:p-6 text-white relative overflow-hidden shadow-lg border border-blue-800/40">
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-blue-500/10 rounded-full blur-2xl"></div>

        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-500/20 text-blue-300 font-semibold text-[10px] uppercase tracking-wider border border-blue-400/30 flex items-center gap-1">
                        <i class="uil uil-calendar-alt text-sky-400"></i> Semester Aktif
                    </span>
                    <span class="text-xs text-slate-300">&bull;</span>
                    <span class="text-xs font-medium text-slate-200">Kelas: <?php echo htmlspecialchars($nama_kelas); ?></span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Jadwal Pelajaran Kelas</h2>
                <p class="text-xs text-blue-100/80 font-normal">Pantau waktu kegiatan belajar mengajar harian Anda secara fleksibel.</p>
            </div>

            <!-- TOTAL SESI BADGE SOLID EMERALD -->
            <div class="flex items-center gap-2 self-start sm:self-center">
                <div class="px-3 py-2 bg-white/10 backdrop-blur-md rounded-2xl border border-white/15 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-2xs">
                        <i class="uil uil-book-open text-base"></i>
                    </div>
                    <div class="text-left">
                        <span class="text-[9px] text-blue-200 block font-medium leading-none">TOTAL MATERI</span>
                        <span class="text-xs font-bold text-white mt-0.5 block"><?php echo $total_jadwal; ?> Sesi Pelajaran</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER PILIHAN HARI -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center justify-between gap-1 overflow-x-auto">
        <?php foreach ($daftar_hari as $h):
            $is_selected = ($hari_pilihan === $h);
            $is_today    = ($hari_ini_real === $h);
        ?>
            <a href="jadwal.php?hari=<?php echo urlencode($h); ?>"
                class="flex-1 min-w-[90px] py-2 px-3 rounded-xl text-xs font-semibold text-center transition duration-150 no-underline flex flex-col items-center gap-0.5 relative
               <?php echo $is_selected
                    ? 'bg-blue-600 text-white shadow-xs'
                    : 'text-slate-600 hover:bg-slate-100/70 hover:text-slate-900'; ?>">

                <span class="text-[11px]"><?php echo $h; ?></span>

                <?php if ($is_today): ?>
                    <span class="text-[8.5px] font-black px-1.5 py-0.2 rounded-full <?php echo $is_selected ? 'bg-red-600 text-white shadow-2xs' : 'bg-red-600 text-white'; ?>">
                        Hari Ini
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- DAFTAR JADWAL PELAJARAN CONTAINER -->
    <div class="space-y-3">

        <div class="flex items-center justify-between px-1">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="uil uil-clock-three text-blue-600 text-base"></i> Agenda Hari <?php echo htmlspecialchars($hari_pilihan); ?>
            </h3>
            <span class="text-[11px] font-medium text-slate-500">Menampilkan <?php echo $total_jadwal; ?> Sesi</span>
        </div>

        <?php if ($q_jadwal && mysqli_num_rows($q_jadwal) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <?php
                while ($j = mysqli_fetch_assoc($q_jadwal)):
                    $jam_mulai   = !empty($j['jam_mulai']) ? date('H:i', strtotime($j['jam_mulai'])) : '00:00';
                    $jam_selesai = !empty($j['jam_selesai']) ? date('H:i', strtotime($j['jam_selesai'])) : '00:00';
                    $raw_mulai   = !empty($j['jam_mulai']) ? $j['jam_mulai'] : '00:00:00';
                    $raw_selesai = !empty($j['jam_selesai']) ? $j['jam_selesai'] : '00:00:00';

                    $mapel     = !empty($j['nama_mapel']) ? $j['nama_mapel'] : 'Mata Pelajaran';
                    $guru      = !empty($j['nama_guru']) ? $j['nama_guru'] : 'Pengajar LMS';
                    $ruang     = !empty($j['ruangan']) ? $j['ruangan'] : 'Ruang Kelas';
                    $jumlah_jp = !empty($j['jumlah_jp']) ? $j['jumlah_jp'] : '1';

                    // PENENTUAN BADGE STATUS REAL-TIME WARNA HIJAU SOLID DENGAN IKON
                    $status_badge = '';
                    if ($hari_pilihan === $hari_ini_real) {
                        if ($jam_sekarang >= $raw_mulai && $jam_sekarang <= $raw_selesai) {
                            $status_badge = '<span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[9px] font-black shadow-xs flex items-center gap-1 animate-pulse"><i class="uil uil-play text-xs"></i> Berlangsung</span>';
                        } else if ($jam_sekarang > $raw_selesai) {
                            $status_badge = '<span class="px-2.5 py-0.5 rounded-full bg-slate-700 text-white text-[9px] font-bold shadow-xs flex items-center gap-1"><i class="uil uil-check-circle text-xs"></i> Selesai</span>';
                        } else {
                            $status_badge = '<span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[9px] font-bold shadow-xs flex items-center gap-1"><i class="uil uil-clock-eight text-xs"></i> Terjadwal</span>';
                        }
                    } else {
                        // BADGE TERJADWAL HIJAU SOLID BERIKON
                        $status_badge = '<span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[9px] font-black shadow-xs flex items-center gap-1"><i class="uil uil-clock-eight text-xs"></i> Terjadwal</span>';
                    }
                ?>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs hover:border-blue-400 transition duration-150 space-y-3 flex flex-col justify-between">

                        <div class="space-y-2">
                            <!-- TOP BAR CARD: JAM BIRU SOLID & BADGE STATUS HIJAU SOLID BERIKON -->
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <span class="text-[11px] font-black text-white bg-blue-600 px-2.5 py-0.5 rounded-md shadow-xs flex items-center gap-1">
                                    <i class="uil uil-clock"></i> <?php echo $jam_mulai . ' - ' . $jam_selesai; ?> WIB
                                </span>
                                <?php echo $status_badge; ?>
                            </div>

                            <!-- DETAIL MATERI, GURU, RUANG, JP -->
                            <div class="space-y-1">
                                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-1.5">
                                    <i class="uil uil-book-open text-blue-600 text-base shrink-0"></i>
                                    <span class="truncate"><?php echo htmlspecialchars($mapel); ?></span>
                                </h4>
                                <div class="text-xs text-slate-500 font-medium space-y-1 pt-0.5">
                                    <p class="flex items-center gap-1.5">
                                        <i class="uil uil-user-circle text-slate-400"></i> Guru: <span class="text-slate-700 font-semibold"><?php echo htmlspecialchars($guru); ?></span>
                                    </p>
                                    <div class="flex items-center gap-3 text-[11px]">
                                        <span class="flex items-center gap-1 text-sky-600 font-semibold">
                                            <i class="uil uil-location-point"></i> Ruang: <?php echo htmlspecialchars($ruang); ?>
                                        </span>
                                        <span class="text-slate-300">&bull;</span>
                                        <span class="flex items-center gap-1 text-slate-600 font-medium">
                                            <i class="uil uil-hourglass"></i> Beban: <?php echo htmlspecialchars($jumlah_jp); ?> JP
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- FOOTER CARD ACTION -->
                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-[10px] text-slate-400 font-medium flex items-center gap-1">
                                <i class="uil uil-info-circle text-slate-400"></i> Hadir Tepat Waktu
                            </span>
                            <a href="mapel.php" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-2xs flex items-center gap-1 transition no-underline">
                                <i class="uil uil-external-link-alt"></i> Buka Materi
                            </a>
                        </div>

                    </div>
                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <!-- STATE EMPTY JADWAL KOSONG -->
            <div class="p-8 rounded-3xl bg-white border border-slate-200/80 text-center space-y-2">
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-2xl">
                    <i class="uil uil-calendar-slash"></i>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Tidak Ada Kegiatan Belajar</h4>
                <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                    Tidak ditemukan jadwal mata pelajaran untuk hari <strong><?php echo htmlspecialchars($hari_pilihan); ?></strong> di kelas Anda. Silakan pilih tab hari lain di atas.
                </p>
            </div>
        <?php endif; ?>

    </div>

</div>

<?php include "footer.php"; ?>