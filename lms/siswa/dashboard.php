<?php
// lms/siswa/dashboard.php
$page_title = "Beranda Dashboard";
include "header.php";

// =========================================================================
// 1. QUERY DATABASE INTEGRASI PRESENSI & LMS
// =========================================================================

$siswa_id      = 0;
$nama_siswa    = isset($_SESSION['lms_nama']) ? $_SESSION['lms_nama'] : 'Siswa LMS';
$nis_siswa     = isset($_SESSION['lms_nis']) ? $_SESSION['lms_nis'] : '-';
$nisn_siswa    = '-';
$nama_kelas    = 'Belum Ada Kelas';
$id_kelas_user = 0;
$jenis_kelamin = '-';
$wali_kelas    = '-';
$foto_siswa    = '';
$status_siswa  = 'AKTIF';
$d_siswa       = array();

// Query JOIN presisi: mencocokkan s.id_kelas dengan k.id_kelas
$q_siswa = mysqli_query($conn, "SELECT s.*, 
    k.nama_kelas AS nama_kelas_db,
    k.wali_kelas AS wali_kelas_db
    FROM siswa s 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
    WHERE s.nis = '$nis_siswa' OR s.nisn = '$nis_siswa' LIMIT 1");

if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
    $d_siswa       = mysqli_fetch_assoc($q_siswa);
    $siswa_id      = isset($d_siswa['id']) ? $d_siswa['id'] : 0;
    $nama_siswa    = !empty($d_siswa['nama']) ? $d_siswa['nama'] : $nama_siswa;
    $nisn_siswa    = !empty($d_siswa['nisn']) ? $d_siswa['nisn'] : '-';

    $nama_kelas    = !empty($d_siswa['nama_kelas_db']) ? $d_siswa['nama_kelas_db'] : 'Belum Ada Kelas';
    $id_kelas_user = isset($d_siswa['id_kelas']) ? $d_siswa['id_kelas'] : 0;
    $wali_kelas    = !empty($d_siswa['wali_kelas_db']) ? $d_siswa['wali_kelas_db'] : '-';
    $status_siswa  = !empty($d_siswa['status']) ? strtoupper($d_siswa['status']) : 'AKTIF';

    if (!empty($d_siswa['jenis_kelamin'])) {
        $jk_raw = strtoupper($d_siswa['jenis_kelamin']);
        $jenis_kelamin = ($jk_raw == 'L' || $jk_raw == 'LAKI-LAKI') ? 'Laki-laki' : (($jk_raw == 'P' || $jk_raw == 'PEREMPUAN') ? 'Perempuan' : $jk_raw);
    }
    $foto_siswa = !empty($d_siswa['foto']) ? $d_siswa['foto'] : '';
}

// B. Hitung Persentase Kehadiran Presensi Utama Siswa Real-time
$persen_hadir = "100%";
$q_presensi = mysqli_query($conn, "SELECT 
    COUNT(*) as total_absen,
    SUM(CASE WHEN LOWER(status) = 'hadir' OR LOWER(status) = 'h' THEN 1 ELSE 0 END) as total_hadir 
    FROM presensi WHERE nis = '$nis_siswa' OR id_siswa = '$siswa_id'");

if ($q_presensi && $d_pres = mysqli_fetch_assoc($q_presensi)) {
    if ($d_pres['total_absen'] > 0) {
        $hitung = ($d_pres['total_hadir'] / $d_pres['total_absen']) * 100;
        $persen_hadir = number_format($hitung, 0) . "%";
    }
}

// C. Hitung Progres LMS & Tugas Selesai
$total_tugas_all = 0;
$tugas_selesai   = 0;
$persen_progres  = 0;

$q_tot_tugas = mysqli_query($conn, "SELECT COUNT(*) as total FROM tugas WHERE (id_kelas = '$id_kelas_user' OR id_kelas = '$nama_kelas' OR '$id_kelas_user' = '0')");
if ($q_tot_tugas && $d_tt = mysqli_fetch_assoc($q_tot_tugas)) {
    $total_tugas_all = $d_tt['total'];
}

$q_tugas_selesai = mysqli_query($conn, "SELECT COUNT(*) as selesai FROM tugas_siswa WHERE nis = '$nis_siswa' OR id_siswa = '$siswa_id'");
if ($q_tugas_selesai && $d_ts = mysqli_fetch_assoc($q_tugas_selesai)) {
    $tugas_selesai = $d_ts['selesai'];
}

if ($total_tugas_all > 0) {
    $persen_progres = round(($tugas_selesai / $total_tugas_all) * 100);
} else {
    $persen_progres = 100;
}

// D. Fetch Tugas Pending
$q_tugas = mysqli_query($conn, "SELECT * FROM tugas WHERE (id_kelas = '$id_kelas_user' OR id_kelas = '$nama_kelas' OR '$id_kelas_user' = '0') ORDER BY deadline ASC LIMIT 3");
$total_tugas_pending = ($q_tugas) ? mysqli_num_rows($q_tugas) : 0;

// E. Fetch Jadwal Pelajaran Hari Ini
$hari_inggris = date('l');
$map_hari = [
    'Sunday'    => 'Minggu',
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu'
];
$hari_indo = isset($map_hari[$hari_inggris]) ? $map_hari[$hari_inggris] : 'Senin';

$q_jadwal = mysqli_query($conn, "SELECT j.*, m.nama_mapel, g.nama AS nama_guru 
    FROM jadwal j
    LEFT JOIN mapel m ON j.id_mapel = m.id
    LEFT JOIN guru g ON m.id_guru = g.id
    WHERE j.hari = '$hari_indo' AND j.id_kelas = '$id_kelas_user' 
    ORDER BY j.jam_mulai ASC");

$total_jadwal_today = ($q_jadwal) ? mysqli_num_rows($q_jadwal) : 0;

// Total Pengajaran Mapel Kelas
$q_tot_mapel = mysqli_query($conn, "SELECT COUNT(DISTINCT id_mapel) as total FROM jadwal WHERE id_kelas = '$id_kelas_user'");
$total_pengajaran = 0;
if ($q_tot_mapel && $d_tm = mysqli_fetch_assoc($q_tot_mapel)) {
    $total_pengajaran = $d_tm['total'];
}
?>

<div class="space-y-4">

    <!-- KARTU IDENTITAS DIGITAL SISWA (TRANSPARAN BACKDROP-BLUR, BADGE SOLID & IKON) -->
    <div class="rounded-2xl bg-white/70 backdrop-blur-md p-4 border border-slate-200/80 shadow-2xs">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">

            <!-- KIRI: FOTO & DETAIL NAMA SISWA (8 COLS) -->
            <div class="lg:col-span-8 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200/60 pb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 flex items-center gap-1.5">
                        <i class="uil uil-id-card text-blue-600 text-sm"></i> Kartu Identitas Siswa Digital
                    </span>
                    <!-- BADGE SOLID STATUS -->
                    <span class="text-[9.5px] font-black px-2.5 py-0.5 rounded-full shadow-2xs uppercase tracking-wide <?php echo ($status_siswa == 'AKTIF') ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'; ?>">
                        <i class="uil uil-check-circle text-xs mr-0.5"></i> <?php echo $status_siswa; ?>
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Foto Avatar Siswa Mungil -->
                    <div class="w-12 h-12 rounded-xl bg-blue-600 text-white p-0.5 shrink-0 shadow-2xs">
                        <?php
                        $path_foto = "../../assets/img/siswa/" . $foto_siswa;
                        if (!empty($foto_siswa) && file_exists($path_foto)):
                        ?>
                            <img src="<?php echo $path_foto; ?>" class="w-full h-full object-cover rounded-[10px]" alt="Foto Siswa">
                        <?php else: ?>
                            <div class="w-full h-full rounded-[10px] bg-blue-600 text-white font-bold text-base flex items-center justify-center">
                                <?php echo strtoupper(substr($nama_siswa, 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Detail Nama & Kelas Utama dengan BADGE SOLID & IKON -->
                    <div class="space-y-1">
                        <h2 class="text-base sm:text-lg font-bold text-slate-800 leading-snug">
                            <?php echo htmlspecialchars($nama_siswa); ?>
                        </h2>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <!-- BADGE SOLID KELAS DENGAN IKON -->
                            <span class="px-2.5 py-0.5 rounded-md bg-blue-600 text-white font-bold text-[10.5px] shadow-2xs flex items-center gap-1">
                                <i class="uil uil-graduation-cap text-sky-200 text-xs"></i> Kelas: <?php echo htmlspecialchars($nama_kelas); ?>
                            </span>

                            <!-- BADGE SOLID NIS DENGAN IKON -->
                            <span class="px-2.5 py-0.5 rounded-md bg-emerald-700 text-white font-bold text-[10.5px] shadow-2xs flex items-center gap-1">
                                <i class="uil uil-credit-card text-slate-300 text-xs"></i> NIS: <?php echo htmlspecialchars($nis_siswa); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Grid Atribut Mini Rapi (TRANSPARAN WITH SOLID BADGES) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                    <div class="bg-white/80 p-2 rounded-xl border border-slate-200/70 flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-sky-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <i class="uil uil-card-atm text-sm"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-[9px] text-slate-400 block font-bold uppercase leading-none">NISN</span>
                            <span class="font-bold text-slate-800 truncate block text-[11px] mt-0.5"><?php echo htmlspecialchars($nisn_siswa); ?></span>
                        </div>
                    </div>

                    <div class="bg-white/80 p-2 rounded-xl border border-slate-200/70 flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-teal-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <i class="uil uil-users-alt text-sm"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-[9px] text-slate-400 block font-bold uppercase leading-none">Gender</span>
                            <span class="font-bold text-slate-800 truncate block text-[11px] mt-0.5"><?php echo htmlspecialchars($jenis_kelamin); ?></span>
                        </div>
                    </div>

                    <div class="bg-white/80 p-2 rounded-xl border border-slate-200/70 flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-amber-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <i class="uil uil-user-md text-sm"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-[9px] text-slate-400 block font-bold uppercase leading-none">Wali Kelas</span>
                            <span class="font-bold text-slate-800 truncate block text-[11px] mt-0.5"><?php echo htmlspecialchars($wali_kelas); ?></span>
                        </div>
                    </div>

                    <div class="bg-white/80 p-2 rounded-xl border border-slate-200/70 flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <i class="uil uil-check-circle text-sm"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-[9px] text-slate-400 block font-bold uppercase leading-none">Presensi</span>
                            <span class="font-black text-emerald-600 block text-[11px] mt-0.5"><?php echo $persen_hadir; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KANAN: CIRCULAR PROGRESS PROGRES LMS COMPACT TRANSPARAN (4 COLS) -->
            <div class="lg:col-span-4 flex flex-col items-center justify-center p-3 bg-white/80 backdrop-blur-md rounded-xl border border-slate-200/70 text-center h-full">
                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1 flex items-center gap-1">
                    <i class="uil uil-chart-line text-blue-600 text-sm"></i> Progres LMS
                </span>

                <div class="relative w-16 h-16 flex items-center justify-center my-0.5">
                    <svg class="w-full h-full transform -rotate-90" viewBox="0 0 36 36">
                        <path class="text-slate-200" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        <path class="text-emerald-500 transition-all duration-1000 stroke-current" stroke-dasharray="<?php echo $persen_progres; ?>, 100" stroke-width="3" stroke-linecap="round" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <div class="absolute flex flex-col items-center">
                        <span class="text-sm font-extrabold text-slate-800 leading-none"><?php echo $persen_progres; ?>%</span>
                        <span class="text-[7.5px] text-emerald-600 font-bold uppercase">Selesai</span>
                    </div>
                </div>

                <p class="text-[10px] text-slate-500 font-medium">
                    <strong class="text-slate-700"><?php echo $tugas_selesai; ?></strong> dari <strong class="text-slate-700"><?php echo $total_tugas_all; ?></strong> Tugas Selesai
                </p>
            </div>

        </div>
    </div>

    <!-- QUICK STATS CARDS (TRANSPARAN CARD, WARNA SOLID VARIATIF TANPA UNGU) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">

        <!-- CARD 1: JADWAL PELAJARAN (BLUE SOLID BADGE & IKON) -->
        <a href="jadwal.php" class="p-3 bg-white/70 backdrop-blur-md rounded-2xl border border-slate-200/80 shadow-2xs hover:border-blue-400 transition group no-underline">
            <div class="flex items-center justify-between">
                <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-2xs group-hover:scale-105 transition-transform">
                    <i class="uil uil-calendar-alt text-base"></i>
                </div>
                <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-blue-600 text-white shadow-2xs flex items-center gap-1">
                    <i class="uil uil-clock-eight text-[10px]"></i> <?php echo $total_jadwal_today; ?> Sesi
                </span>
            </div>
            <div class="mt-2 font-sans">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Jadwal Hari Ini</p>
                <h4 class="text-xs font-extrabold text-slate-800 leading-tight mt-0.5"><?php echo $total_jadwal_today; ?> Mapel</h4>
            </div>
        </a>

        <!-- CARD 2: TUGAS PENDING (AMBER SOLID BADGE & IKON) -->
        <a href="tugas.php" class="p-3 bg-white/70 backdrop-blur-md rounded-2xl border border-slate-200/80 shadow-2xs hover:border-amber-400 transition group no-underline">
            <div class="flex items-center justify-between">
                <div class="w-8 h-8 rounded-xl bg-amber-600 text-white flex items-center justify-center shadow-2xs group-hover:scale-105 transition-transform">
                    <i class="uil uil-file-edit-alt text-base"></i>
                </div>
                <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-amber-600 text-white shadow-2xs flex items-center gap-1">
                    <i class="uil uil-exclamation-circle text-[10px]"></i> <?php echo $total_tugas_pending; ?> Pending
                </span>
            </div>
            <div class="mt-2 font-sans">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Tugas Perlu Dikumpul</p>
                <h4 class="text-xs font-extrabold text-slate-800 leading-tight mt-0.5"><?php echo $total_tugas_pending; ?> Tugas</h4>
            </div>
        </a>

        <!-- CARD 3: TOTAL MAPEL (TEAL SOLID BADGE & IKON) -->
        <a href="mapel.php" class="p-3 bg-white/70 backdrop-blur-md rounded-2xl border border-slate-200/80 shadow-2xs hover:border-teal-400 transition group no-underline">
            <div class="flex items-center justify-between">
                <div class="w-8 h-8 rounded-xl bg-teal-600 text-white flex items-center justify-center shadow-2xs group-hover:scale-105 transition-transform">
                    <i class="uil uil-book-open text-base"></i>
                </div>
                <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-teal-600 text-white shadow-2xs flex items-center gap-1">
                    <i class="uil uil-books text-[10px]"></i> <?php echo $total_pengajaran; ?> Mapel
                </span>
            </div>
            <div class="mt-2 font-sans">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Mata Pelajaran</p>
                <h4 class="text-xs font-extrabold text-slate-800 leading-tight mt-0.5"><?php echo $total_pengajaran; ?> Pengajaran</h4>
            </div>
        </a>

        <!-- CARD 4: KEHADIRAN PRESENSI (EMERALD SOLID BADGE & IKON) -->
        <a href="presensi.php" class="p-3 bg-white/70 backdrop-blur-md rounded-2xl border border-slate-200/80 shadow-2xs hover:border-emerald-400 transition group no-underline">
            <div class="flex items-center justify-between">
                <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-2xs">
                    <i class="uil uil-check-circle text-base"></i>
                </div>
                <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-emerald-600 text-white shadow-2xs uppercase flex items-center gap-1">
                    <i class="uil uil-user-check text-[10px]"></i> Presensi
                </span>
            </div>
            <div class="mt-2 font-sans">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Tingkat Kehadiran</p>
                <h4 class="text-xs font-extrabold text-slate-800 leading-tight mt-0.5"><?php echo $persen_hadir; ?> Kehadiran</h4>
            </div>
        </a>

    </div>

    <!-- MAIN SECTION: JADWAL & TUGAS REAL DATABASE (TRANSPARAN CARDS) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

        <!-- JADWAL PELAJARAN HARI INI -->
        <div class="lg:col-span-8 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-slate-800 text-xs sm:text-sm flex items-center gap-1.5">
                    <i class="uil uil-calendar-alt text-blue-600 text-base"></i> Agenda Pelajaran Hari Ini (<?php echo $hari_indo; ?>)
                </h3>
                <span class="text-[11px] text-slate-600 font-semibold bg-white/80 backdrop-blur-md px-2.5 py-0.5 rounded-lg border border-slate-200/80 shadow-2xs flex items-center gap-1">
                    <i class="uil uil-clock-three text-blue-600"></i> <?php echo date('d F Y'); ?>
                </span>
            </div>

            <div class="space-y-2">
                <?php
                if ($q_jadwal && mysqli_num_rows($q_jadwal) > 0) {
                    while ($j = mysqli_fetch_assoc($q_jadwal)) {
                        $jam_m = (!empty($j['jam_mulai'])) ? date('H:i', strtotime($j['jam_mulai'])) : '00:00';
                        $jam_s = (!empty($j['jam_selesai'])) ? date('H:i', strtotime($j['jam_selesai'])) : '00:00';
                        $jam   = $jam_m . ' - ' . $jam_s . ' WIB';

                        $mapel = !empty($j['nama_mapel']) ? $j['nama_mapel'] : 'Mata Pelajaran';
                        $guru  = !empty($j['nama_guru']) ? $j['nama_guru'] : 'Pengajar LMS';
                        $ruang = !empty($j['ruangan']) ? $j['ruangan'] : 'Ruang Kelas';
                ?>
                        <div class="p-3 rounded-xl border border-slate-200/80 bg-white/70 backdrop-blur-md flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 shadow-2xs hover:border-blue-400 transition">
                            <div class="space-y-1">
                                <div class="flex items-center gap-1.5">
                                    <!-- BADGE SOLID JAM PELAJARAN (MISAL 09:50 - 11:10 WIB) -->
                                    <span class="text-[10px] font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded border border-slate-200 flex items-center gap-1">
                                        <i class="uil uil-clock text-blue-600"></i> <?php echo htmlspecialchars($jam); ?>
                                    </span>

                                    <!-- BADGE SOLID "HARI INI" DENGAN IKON -->
                                    <span class="text-[8.5px] font-black px-2.5 py-0.5 rounded-full bg-emerald-600 text-white shadow-2xs flex items-center gap-1">
                                        <i class="uil uil-calendar-alt text-[10px]"></i> Hari Ini
                                    </span>
                                </div>
                                <h4 class="font-bold text-slate-800 text-xs sm:text-sm flex items-center gap-1.5">
                                    <i class="uil uil-book-open text-blue-600 shrink-0"></i> <?php echo htmlspecialchars($mapel); ?>
                                </h4>
                                <p class="text-[11px] text-slate-500 font-medium flex items-center gap-1.5 flex-wrap">
                                    <span><i class="uil uil-user-circle text-slate-400"></i> <?php echo htmlspecialchars($guru); ?></span>
                                    <span>&bull;</span>
                                    <span class="text-blue-600 font-semibold"><i class="uil uil-location-point"></i> <?php echo htmlspecialchars($ruang); ?></span>
                                </p>
                            </div>
                            <a href="mapel.php" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-2xs self-start sm:self-center flex items-center gap-1 transition no-underline">
                                <i class="uil uil-external-link-alt"></i> Masuk Kelas
                            </a>
                        </div>
                    <?php
                    }
                } else {
                    ?>
                    <div class="p-5 rounded-xl bg-white/70 backdrop-blur-md border border-slate-200/80 text-center space-y-1">
                        <div class="w-9 h-9 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center mx-auto text-lg">
                            <i class="uil uil-calendar-slash"></i>
                        </div>
                        <p class="text-xs font-semibold text-slate-700">Tidak ada jadwal pelajaran untuk hari <?php echo $hari_indo; ?>.</p>
                        <p class="text-[10px] text-slate-400">Silakan cek menu <a href="jadwal.php" class="text-blue-600 font-semibold hover:underline no-underline">Jadwal Pelajaran</a> untuk melihat hari lainnya.</p>
                    </div>
                <?php } ?>
            </div>
        </div>

        <!-- TUGAS & PR TERBARU -->
        <div class="lg:col-span-4 space-y-3">
            <h3 class="font-bold text-slate-800 text-xs sm:text-sm flex items-center gap-1.5">
                <i class="uil uil-file-edit-alt text-amber-600 text-base"></i> PR & Tugas Terbaru
            </h3>

            <div class="bg-white/70 backdrop-blur-md p-3 rounded-xl border border-slate-200/80 shadow-2xs space-y-2">
                <?php
                if ($q_tugas && mysqli_num_rows($q_tugas) > 0) {
                    while ($t = mysqli_fetch_assoc($q_tugas)) {
                        $judul_tugas = !empty($t['judul_tugas']) ? $t['judul_tugas'] : 'Tugas LMS';
                        $mapel_tugas = !empty($t['mapel']) ? $t['mapel'] : 'Mata Pelajaran';
                        $dl          = !empty($t['deadline']) ? date('d M Y, H:i', strtotime($t['deadline'])) : 'Tanpa Deadline';
                ?>
                        <div class="p-2.5 bg-white/80 rounded-lg border border-slate-200/60 space-y-1.5 hover:border-slate-300 transition">
                            <div class="flex justify-between items-center text-[9.5px]">
                                <span class="font-bold text-white bg-blue-600 px-2 py-0.5 rounded shadow-2xs uppercase flex items-center gap-1">
                                    <i class="uil uil-book-alt"></i> <?php echo htmlspecialchars($mapel_tugas); ?>
                                </span>
                                <span class="text-red-600 font-bold flex items-center gap-1">
                                    <i class="uil uil-stopwatch"></i> <?php echo htmlspecialchars($dl); ?>
                                </span>
                            </div>

                            <h4 class="text-xs font-bold text-slate-800 leading-snug flex items-start gap-1">
                                <i class="uil uil-file-text text-amber-500 text-sm shrink-0 mt-0.5"></i>
                                <span><?php echo htmlspecialchars($judul_tugas); ?></span>
                            </h4>

                            <a href="tugas.php?id=<?php echo isset($t['id']) ? $t['id'] : ''; ?>" class="flex items-center justify-center gap-1 w-full py-1 text-[11px] font-semibold rounded-lg bg-blue-600 hover:bg-blue-700 text-white transition no-underline shadow-2xs">
                                <i class="uil uil-upload"></i> Upload Jawaban
                            </a>
                        </div>
                    <?php
                    }
                } else {
                    ?>
                    <div class="p-4 text-center space-y-1">
                        <div class="w-8 h-8 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center mx-auto text-base">
                            <i class="uil uil-check-circle"></i>
                        </div>
                        <p class="text-xs font-semibold text-slate-700">Belum ada PR pending</p>
                        <p class="text-[10px] text-slate-400">Semua tugas sekolah sudah dikumpulkan.</p>
                    </div>
                <?php } ?>
            </div>
        </div>

    </div>

</div>

<?php include "footer.php"; ?>