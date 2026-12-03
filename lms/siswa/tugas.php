<?php
// lms/siswa/tugas.php
$page_title = "Tugas & PR Siswa";
include "header.php";

// =========================================================================
// 1. AMBIL DATA KELAS SISWA AKTIF DARI SESSION & DATABASE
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

// =========================================================================
// 2. FILTER PENCARIAN & QUERY
// =========================================================================

$mapel_select = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, $_GET['mapel']) : '';
$keyword      = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';
$filter_tipe  = isset($_GET['tipe']) ? mysqli_real_escape_string($conn, $_GET['tipe']) : 'all';

$where_clause = " WHERE (t.id_kelas = '$id_kelas_user' OR t.id_kelas = '$nama_kelas' OR '$id_kelas_user' = '0' OR t.id_kelas IS NULL OR t.id_kelas = '') ";

if (!empty($mapel_select)) {
    $where_clause .= " AND t.mapel = '$mapel_select' ";
}

if (!empty($keyword)) {
    $where_clause .= " AND (t.judul_tugas LIKE '%$keyword%' OR t.mapel LIKE '%$keyword%' OR t.nama_guru LIKE '%$keyword%') ";
}

if ($filter_tipe !== 'all') {
    $where_clause .= " AND t.tipe = '$filter_tipe' ";
}

$sql_tugas   = "SELECT t.* FROM tugas t $where_clause ORDER BY t.deadline ASC";
$q_tugas     = mysqli_query($conn, $sql_tugas);
$total_tugas = ($q_tugas) ? mysqli_num_rows($q_tugas) : 0;

$badge_tipe_styles = [
    'Tugas' => 'bg-blue-600 text-white',
    'PR'    => 'bg-emerald-600 text-white',
    'Quiz'  => 'bg-amber-600 text-white'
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
                        <i class="uil uil-file-edit-alt text-sky-400"></i> Modul Evaluasi
                    </span>
                    <span class="text-xs text-slate-300">&bull;</span>
                    <span class="text-xs font-medium text-slate-200">Kelas: <?php echo htmlspecialchars($nama_kelas); ?></span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Daftar Tugas & PR Sekolah</h2>
                <p class="text-xs text-blue-100/80 font-normal">Unduh materi soal, pantau tenggat waktu, dan buka instruksi pengumpulan tugas.</p>
            </div>

            <!-- STAT KANAN -->
            <div class="flex items-center gap-2 self-start md:self-center">
                <div class="px-3.5 py-2 bg-white/10 backdrop-blur-md rounded-2xl border border-white/15 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-2xs">
                        <i class="uil uil-clipboard-notes text-lg"></i>
                    </div>
                    <div class="text-left">
                        <span class="text-[9px] text-blue-200 block font-medium leading-none">TOTAL AGENDAS</span>
                        <span class="text-xs font-bold text-white mt-0.5 block"><?php echo $total_tugas; ?> Tugas Terdaftar</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR TAB & PENCARIAN -->
    <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col md:flex-row items-center justify-between gap-3">

        <!-- FILTER TAB TIPE -->
        <div class="flex items-center gap-1.5 w-full md:w-auto overflow-x-auto">
            <a href="tugas.php?tipe=all<?php echo !empty($mapel_select) ? '&mapel=' . urlencode($mapel_select) : ''; ?>"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'all') ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-list-ui-alt text-sm"></i> Semua Tipe
            </a>

            <a href="tugas.php?tipe=Tugas<?php echo !empty($mapel_select) ? '&mapel=' . urlencode($mapel_select) : ''; ?>"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'Tugas') ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-file-alt text-sm"></i> Tugas
            </a>

            <a href="tugas.php?tipe=PR<?php echo !empty($mapel_select) ? '&mapel=' . urlencode($mapel_select) : ''; ?>"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'PR') ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-home text-sm"></i> PR
            </a>

            <a href="tugas.php?tipe=Quiz<?php echo !empty($mapel_select) ? '&mapel=' . urlencode($mapel_select) : ''; ?>"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'Quiz') ? 'bg-amber-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-question-circle text-sm"></i> Quiz
            </a>
        </div>

        <!-- FORM CARI -->
        <div class="flex items-center gap-2 w-full md:w-auto">
            <?php if (!empty($mapel_select)): ?>
                <span class="text-xs bg-blue-50 text-blue-700 px-2.5 py-1 rounded-xl border border-blue-100 font-semibold flex items-center gap-1">
                    Mapel: <?php echo htmlspecialchars($mapel_select); ?>
                    <a href="tugas.php" class="text-blue-500 hover:text-red-500 ml-1 no-underline"><i class="uil uil-times"></i></a>
                </span>
            <?php endif; ?>

            <form method="GET" action="tugas.php" class="relative flex items-center w-full md:w-60">
                <?php if ($filter_tipe !== 'all'): ?>
                    <input type="hidden" name="tipe" value="<?php echo htmlspecialchars($filter_tipe); ?>">
                <?php endif; ?>
                <input type="text" name="q" value="<?php echo htmlspecialchars($keyword); ?>"
                    placeholder="Cari judul atau mata pelajaran..."
                    class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-blue-500 transition">
                <i class="uil uil-search absolute left-2.5 text-slate-400 text-sm"></i>
            </form>
        </div>

    </div>

    <!-- LIST CONTAINER TUGAS (GRID CARD SANGAT RAPI & COMPACT) -->
    <div class="space-y-3.5">
        <?php if ($q_tugas && mysqli_num_rows($q_tugas) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php
                while ($t = mysqli_fetch_assoc($q_tugas)):
                    $id_tugas    = $t['id'];
                    $judul_tugas = !empty($t['judul_tugas']) ? $t['judul_tugas'] : 'Judul Tugas Pelajaran';
                    $mapel_tugas = !empty($t['mapel']) ? $t['mapel'] : 'Mata Pelajaran';
                    $guru_tugas  = !empty($t['nama_guru']) ? $t['nama_guru'] : 'Pengajar LMS';
                    $tipe_val    = !empty($t['tipe']) ? $t['tipe'] : 'Tugas';
                    $deskripsi   = !empty($t['deskripsi']) ? $t['deskripsi'] : 'Tidak ada instruksi tambahan dari guru.';
                    $file_lamp   = !empty($t['file_tugas']) ? $t['file_tugas'] : '';
                    $link_lamp   = !empty($t['link_tugas']) ? $t['link_tugas'] : '';

                    $deadline_raw = !empty($t['deadline']) ? $t['deadline'] : '';
                    $dl_format    = !empty($deadline_raw) ? date('d M Y, H:i', strtotime($deadline_raw)) . ' WIB' : 'Tanpa Batas Waktu';
                    $is_expired   = (!empty($deadline_raw) && strtotime($deadline_raw) < time());

                    $badge_tipe_class = isset($badge_tipe_styles[$tipe_val]) ? $badge_tipe_styles[$tipe_val] : 'bg-blue-600 text-white';
                ?>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs hover:border-blue-400 transition duration-150 flex flex-col justify-between gap-3 group">

                        <!-- BARIS ATAS: BADGES -->
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-1.5 border-b border-slate-100 pb-2.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-white bg-blue-600 px-2.5 py-0.5 rounded-md shadow-2xs text-[10px] uppercase tracking-wide flex items-center gap-1">
                                        <i class="uil uil-book-alt"></i> <?php echo htmlspecialchars($mapel_tugas); ?>
                                    </span>
                                    <span class="font-black px-2 py-0.5 rounded-md text-[9.5px] uppercase shadow-2xs <?php echo $badge_tipe_class; ?>">
                                        <?php echo htmlspecialchars($tipe_val); ?>
                                    </span>
                                </div>

                                <?php if ($is_expired): ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-red-600 text-white text-[9.5px] font-black shadow-2xs flex items-center gap-1">
                                        <i class="uil uil-exclamation-triangle"></i> Terlewat
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[9.5px] font-bold shadow-2xs flex items-center gap-1">
                                        <i class="uil uil-clock-eight"></i> <?php echo $dl_format; ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- JUDUL & GURU PENGAJAR -->
                            <div class="space-y-0.5">
                                <h4 class="font-bold text-slate-800 text-sm leading-snug group-hover:text-blue-600 transition line-clamp-1">
                                    <?php echo htmlspecialchars($judul_tugas); ?>
                                </h4>
                                <p class="text-[11px] text-slate-500 font-medium flex items-center gap-1">
                                    <i class="uil uil-user-circle text-slate-400"></i> Guru: <span class="text-slate-700 font-semibold"><?php echo htmlspecialchars($guru_tugas); ?></span>
                                </p>
                            </div>

                            <!-- DESKRIPSI DALAM BOX PROPORSIAL -->
                            <div class="bg-slate-50/80 p-2.5 rounded-xl border border-slate-100 text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                <?php echo htmlspecialchars($deskripsi); ?>
                            </div>
                        </div>

                        <!-- BARIS BAWAH: ACTION BUTTONS & LAMPIRAN SEJAJAR -->
                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                            <!-- BUTTON DOWNLOAD FILE (JIKA ADA) -->
                            <div>
                                <?php if (!empty($file_lamp)): ?>
                                    <a href="../../assets/file_tugas/<?php echo $file_lamp; ?>" download class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-100 rounded-xl font-semibold text-[11px] flex items-center gap-1 transition no-underline">
                                        <i class="uil uil-paperclip text-blue-600"></i> File Soal
                                    </a>
                                <?php elseif (!empty($link_lamp)): ?>
                                    <a href="<?php echo $link_lamp; ?>" target="_blank" class="px-2.5 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 rounded-xl font-semibold text-[11px] flex items-center gap-1 transition no-underline">
                                        <i class="uil uil-external-link-alt text-sky-600"></i> Link Soal
                                    </a>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-400 font-medium flex items-center gap-1">
                                        <i class="uil uil-info-circle"></i> Tanpa Lampiran
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- TOMBOL DETAIL TUGAS -->
                            <a href="detail_tugas.php?id=<?php echo $id_tugas; ?>"
                                class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition no-underline shadow-2xs flex items-center gap-1">
                                <i class="uil uil-arrow-right text-sm"></i> Buka Detail Tugas
                            </a>
                        </div>

                    </div>
                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <!-- STATE EMPTY TUGAS KOSONG -->
            <div class="p-8 rounded-3xl bg-white border border-slate-200/80 text-center space-y-2">
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-2xl">
                    <i class="uil uil-clipboard-blank"></i>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Tidak Ada Tugas Ditemukan</h4>
                <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                    <?php echo !empty($keyword) ? 'Tidak ada tugas yang cocok dengan kata kunci pencarian Anda.' : 'Belum ada data tugas atau PR yang terdaftar di kelas Anda.'; ?>
                </p>
                <?php if (!empty($keyword) || $filter_tipe !== 'all'): ?>
                    <a href="tugas.php" class="inline-block mt-2 px-3.5 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-xl no-underline shadow-2xs">
                        Reset Filter
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

</div>

<?php include "footer.php"; ?>