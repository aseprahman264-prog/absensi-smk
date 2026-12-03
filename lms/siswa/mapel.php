<?php
// lms/siswa/mapel.php
$page_title = "Mata Pelajaran";
include "header.php";

// =========================================================================
// 1. QUERY IDENTITAS SISWA & KELAS AKTIF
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

// Search Filter Mapel
$keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';
$where_search = "";
if (!empty($keyword)) {
    $where_search = " AND (m.nama_mapel LIKE '%$keyword%' OR g.nama LIKE '%$keyword%') ";
}

// =========================================================================
// 2. QUERY DAFTAR MATA PELAJARAN (JOIN GURU)
// =========================================================================

$q_mapel = mysqli_query($conn, "SELECT 
    m.id AS id_mapel,
    m.kode_mapel,
    m.nama_mapel,
    m.jumlah_jp,
    m.id_guru,
    g.nama AS nama_guru
    FROM mapel m
    LEFT JOIN guru g ON m.id_guru = g.id
    WHERE 1=1 $where_search
    ORDER BY m.nama_mapel ASC");

$total_mapel = ($q_mapel) ? mysqli_num_rows($q_mapel) : 0;

// Daftar Warna Solid untuk Header Card Mapel (Tanpa Ungu)
$badge_colors = [
    ['bg' => 'bg-blue-600', 'text' => 'text-white'],
    ['bg' => 'bg-emerald-600', 'text' => 'text-white'],
    ['bg' => 'bg-teal-600', 'text' => 'text-white'],
    ['bg' => 'bg-sky-600', 'text' => 'text-white'],
    ['bg' => 'bg-amber-600', 'text' => 'text-white'],
    ['bg' => 'bg-slate-700', 'text' => 'text-white'],
];
?>

<div class="space-y-5">

    <!-- PAGE HEADER BANNER OCEAN BLUE -->
    <div class="rounded-3xl bg-gradient-to-r from-blue-900 via-sky-900 to-slate-900 p-5 sm:p-6 text-white relative overflow-hidden shadow-lg border border-blue-800/40">
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-blue-500/10 rounded-full blur-2xl"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-500/20 text-blue-300 font-semibold text-[10px] uppercase tracking-wider border border-blue-400/30 flex items-center gap-1">
                        <i class="uil uil-book-open text-sky-400"></i> Portal Akademik
                    </span>
                    <span class="text-xs text-slate-300">&bull;</span>
                    <span class="text-xs font-medium text-slate-200">Kelas: <?php echo htmlspecialchars($nama_kelas); ?></span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Daftar Mata Pelajaran</h2>
                <p class="text-xs text-blue-100/80 font-normal">Akses materi pengajaran, modul, dan tugas harian dari guru pengampu Anda.</p>
            </div>

            <!-- STAT KANAN: TOTAL MAPEL BADGE -->
            <div class="flex items-center gap-2 self-start md:self-center">
                <div class="px-3.5 py-2 bg-white/10 backdrop-blur-md rounded-2xl border border-white/15 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-2xs">
                        <i class="uil uil-books text-lg"></i>
                    </div>
                    <div class="text-left">
                        <span class="text-[9px] text-blue-200 block font-medium leading-none">TOTAL MATA PELAJARAN</span>
                        <span class="text-xs font-bold text-white mt-0.5 block"><?php echo $total_mapel; ?> Pengajaran</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BAR CARI MAPEL & FILTER RINGKAS -->
    <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="GET" action="mapel.php" class="w-full sm:w-80 relative flex items-center">
            <input type="text" name="q" value="<?php echo htmlspecialchars($keyword); ?>"
                placeholder="Cari mata pelajaran atau guru..."
                class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-blue-500 focus:bg-white transition">
            <i class="uil uil-search absolute left-3 text-slate-400 text-sm"></i>
            <?php if (!empty($keyword)): ?>
                <a href="mapel.php" class="absolute right-3 text-slate-400 hover:text-red-500 text-xs no-underline"><i class="uil uil-times-circle"></i></a>
            <?php endif; ?>
        </form>

        <div class="flex items-center gap-2 self-end sm:self-center">
            <span class="text-xs text-slate-500 font-medium">Menampilkan <strong><?php echo $total_mapel; ?></strong> Mata Pelajaran</span>
        </div>
    </div>

    <!-- GRID MATA PELAJARAN CARD -->
    <?php if ($q_mapel && mysqli_num_rows($q_mapel) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php
            $i = 0;
            while ($m = mysqli_fetch_assoc($q_mapel)):
                $id_mp      = $m['id_mapel'];
                $kode_mp    = !empty($m['kode_mapel']) ? $m['kode_mapel'] : 'MP-' . str_pad($id_mp, 3, '0', STR_PAD_LEFT);
                $nama_mp    = !empty($m['nama_mapel']) ? $m['nama_mapel'] : 'Mata Pelajaran';
                $guru_mp    = !empty($m['nama_guru']) ? $m['nama_guru'] : 'Pengajar LMS';
                $jp_mp      = !empty($m['jumlah_jp']) ? $m['jumlah_jp'] : '1';

                // Hitung Jumlah Tugas Aktif untuk Mapel ini
                $q_tugas_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM tugas WHERE mapel = '$nama_mp' OR id_kelas = '$id_kelas_user'");
                $tot_tugas_mp = ($q_tugas_count && $dt = mysqli_fetch_assoc($q_tugas_count)) ? $dt['total'] : 0;

                // Pilih Skema Warna Solid bergantian
                $color_scheme = $badge_colors[$i % count($badge_colors)];
                $i++;
            ?>
                <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs hover:border-blue-400 transition duration-150 flex flex-col justify-between space-y-3.5 group">

                    <div class="space-y-3">
                        <!-- HEADER CARD: KODE & BADGE SOLID -->
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-md flex items-center gap-1">
                                <i class="uil uil-tag-alt text-slate-400"></i> <?php echo htmlspecialchars($kode_mp); ?>
                            </span>
                            <span class="text-[9px] font-black px-2.5 py-0.5 rounded-full shadow-2xs <?php echo $color_scheme['bg'] . ' ' . $color_scheme['text']; ?> flex items-center gap-1">
                                <i class="uil uil-hourglass text-xs"></i> <?php echo htmlspecialchars($jp_mp); ?> JP / Minggu
                            </span>
                        </div>

                        <!-- TITLE MAPEL & PENGAJAR -->
                        <div class="space-y-1.5">
                            <div class="flex items-start gap-2">
                                <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                    <i class="uil uil-book-open text-lg"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <h4 class="font-bold text-slate-800 text-sm leading-snug group-hover:text-blue-600 transition">
                                        <?php echo htmlspecialchars($nama_mp); ?>
                                    </h4>
                                    <p class="text-xs text-slate-500 font-medium flex items-center gap-1 mt-0.5">
                                        <i class="uil uil-user-circle text-slate-400 text-sm"></i>
                                        <span class="truncate"><?php echo htmlspecialchars($guru_mp); ?></span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- STAT RINGKASAN TUGAS PER MAPEL -->
                        <div class="bg-slate-50/80 p-2.5 rounded-xl border border-slate-100 flex items-center justify-between text-xs">
                            <span class="text-slate-500 text-[11px] font-medium flex items-center gap-1">
                                <i class="uil uil-file-text text-amber-500"></i> Tugas & Modul
                            </span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-100">
                                <?php echo $tot_tugas_mp; ?> Materi & PR
                            </span>
                        </div>
                    </div>

                    <!-- FOOTER ACTION BUTTONS -->
                    <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
                        <a href="tugas.php?mapel=<?php echo urlencode($nama_mp); ?>"
                            class="flex-1 text-center py-1.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition no-underline flex items-center justify-center gap-1">
                            <i class="uil uil-file-alt text-sm"></i> Tugas
                        </a>
                        <a href="detail_mapel.php?id=<?php echo $id_mp; ?>"
                            class="flex-1 text-center py-1.5 px-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition no-underline shadow-2xs flex items-center justify-center gap-1">
                            <i class="uil uil-arrow-right text-sm"></i> Masuk Kelas
                        </a>
                    </div>

                </div>
            <?php endwhile; ?>
        </div>

    <?php else: ?>
        <!-- EMPTY STATE MATA PELAJARAN -->
        <div class="p-8 rounded-3xl bg-white border border-slate-200/80 text-center space-y-2">
            <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-2xl">
                <i class="uil uil-books"></i>
            </div>
            <h4 class="text-xs font-bold text-slate-800">Mata Pelajaran Tidak Ditemukan</h4>
            <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                <?php echo !empty($keyword) ? 'Tidak ada mata pelajaran yang cocok dengan kata kunci "<strong>' . htmlspecialchars($keyword) . '</strong>".' : 'Belum ada data mata pelajaran yang terdaftar untuk kelas Anda.'; ?>
            </p>
            <?php if (!empty($keyword)): ?>
                <a href="mapel.php" class="inline-block mt-2 px-3.5 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-xl no-underline shadow-2xs">
                    Tampilkan Semua Mapel
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<?php include "footer.php"; ?>