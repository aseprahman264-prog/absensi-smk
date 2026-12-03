<?php
// lms/siswa/pengumuman.php
$page_title = "Pengumuman Sekolah";
include "header.php";

// =========================================================================
// 1. AMBIL DATA SISWA & KELAS AKTIF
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
// 2. FILTER & PENCARIAN PENGUMUMAN
// =========================================================================

$keyword     = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';
$filter_tipe = isset($_GET['kategori']) ? mysqli_real_escape_string($conn, $_GET['kategori']) : 'all';

$where_clause = " WHERE (p.target_kelas = '$id_kelas_user' OR p.target_kelas = '$nama_kelas' OR p.target_kelas = 'Semua' OR p.target_kelas IS NULL OR p.target_kelas = '') ";

if (!empty($keyword)) {
    $where_clause .= " AND (p.judul LIKE '%$keyword%' OR p.isi LIKE '%$keyword%' OR p.penulis LIKE '%$keyword%') ";
}

if ($filter_tipe !== 'all') {
    $where_clause .= " AND p.kategori = '$filter_tipe' ";
}

// Kueri utama fetch pengumuman
$sql_pengumuman = "SELECT p.* FROM pengumuman p $where_clause ORDER BY p.tanggal DESC";
$q_pengumuman   = mysqli_query($conn, $sql_pengumuman);

// Fallback jika nama kolom di tabel pengumuman sedikit berbeda (misal 'created_at' / 'kategori')
if (!$q_pengumuman) {
    $sql_pengumuman = "SELECT p.*, 
        COALESCE(p.judul_pengumuman, p.judul) as judul, 
        COALESCE(p.isi_pengumuman, p.isi) as isi,
        COALESCE(p.tgl_post, p.created_at, NOW()) as tanggal,
        COALESCE(p.tipe, 'Umum') as kategori
        FROM pengumuman p ORDER BY id DESC";
    $q_pengumuman = mysqli_query($conn, $sql_pengumuman);
}

$total_pengumuman = ($q_pengumuman) ? mysqli_num_rows($q_pengumuman) : 0;

// Style Badge Kategori Solid (Bebas Ungu)
$badge_kategori_styles = [
    'Penting'  => 'bg-red-600 text-white',
    'Akademik' => 'bg-blue-600 text-white',
    'Kegiatan' => 'bg-teal-600 text-white',
    'Umum'     => 'bg-slate-700 text-white'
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
                        <i class="uil uil-megaphone text-sky-400"></i> Informasi Sekolah
                    </span>
                    <span class="text-xs text-slate-300">&bull;</span>
                    <span class="text-xs font-medium text-slate-200">Kelas: <?php echo htmlspecialchars($nama_kelas); ?></span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Pusat Pengumuman & Berita</h2>
                <p class="text-xs text-blue-100/80 font-normal">Dapatkan edaran penting, agenda kegiatan, dan berita akademik terbaru dari sekolah.</p>
            </div>

            <!-- STAT KANAN: TOTAL PENGUMUMAN BADGE SOLID -->
            <div class="flex items-center gap-2 self-start md:self-center">
                <div class="px-3.5 py-2 bg-white/10 backdrop-blur-md rounded-2xl border border-white/15 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-2xs">
                        <i class="uil uil-bell text-lg"></i>
                    </div>
                    <div class="text-left">
                        <span class="text-[9px] text-blue-200 block font-medium leading-none">TOTAL BERITA</span>
                        <span class="text-xs font-bold text-white mt-0.5 block"><?php echo $total_pengumuman; ?> Informasi</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR TAB KATEGORI & PENCARIAN -->
    <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col md:flex-row items-center justify-between gap-3">

        <!-- FILTER TAB KATEGORI -->
        <div class="flex items-center gap-1.5 w-full md:w-auto overflow-x-auto">
            <a href="pengumuman.php?kategori=all"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'all') ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-apps text-sm"></i> Semua
            </a>

            <a href="pengumuman.php?kategori=Penting"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'Penting') ? 'bg-red-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-exclamation-circle text-sm"></i> Penting
            </a>

            <a href="pengumuman.php?kategori=Akademik"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'Akademik') ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-graduation-cap text-sm"></i> Akademik
            </a>

            <a href="pengumuman.php?kategori=Kegiatan"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition no-underline flex items-center gap-1.5 whitespace-nowrap
               <?php echo ($filter_tipe === 'Kegiatan') ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                <i class="uil uil-calendar-alt text-sm"></i> Kegiatan
            </a>
        </div>

        <!-- FORM PENCARIAN -->
        <form method="GET" action="pengumuman.php" class="relative flex items-center w-full md:w-60">
            <?php if ($filter_tipe !== 'all'): ?>
                <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($filter_tipe); ?>">
            <?php endif; ?>
            <input type="text" name="q" value="<?php echo htmlspecialchars($keyword); ?>"
                placeholder="Cari kata kunci berita..."
                class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-blue-500 transition">
            <i class="uil uil-search absolute left-2.5 text-slate-400 text-sm"></i>
        </form>

    </div>

    <!-- DAFTAR PENGUMUMAN GRID 2 KOLOM RAPI -->
    <div class="space-y-3.5">
        <?php if ($q_pengumuman && mysqli_num_rows($q_pengumuman) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php
                while ($p = mysqli_fetch_assoc($q_pengumuman)):
                    $id_p         = $p['id'];
                    $judul        = !empty($p['judul']) ? $p['judul'] : 'Informasi Sekolah';
                    $isi          = !empty($p['isi']) ? $p['isi'] : 'Tidak ada rincian isi pengumuman.';
                    $penulis      = !empty($p['penulis']) ? $p['penulis'] : 'Administrator LMS';
                    $kategori_val = !empty($p['kategori']) ? $p['kategori'] : 'Umum';

                    $tgl_raw      = !empty($p['tanggal']) ? $p['tanggal'] : date('Y-m-d H:i:s');
                    $tgl_format   = date('d M Y, H:i', strtotime($tgl_raw)) . ' WIB';

                    $file_attach  = !empty($p['file']) ? $p['file'] : (!empty($p['lampiran']) ? $p['lampiran'] : '');

                    $badge_class  = isset($badge_kategori_styles[$kategori_val]) ? $badge_kategori_styles[$kategori_val] : 'bg-slate-700 text-white';
                ?>
                    <div class="p-4.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs hover:border-blue-400 transition duration-150 flex flex-col justify-between gap-3 group">

                        <div class="space-y-2">
                            <!-- TOP BAR CARD: BADGE KATEGORI & TANGGAL -->
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                                <span class="font-black px-2.5 py-0.5 rounded-md text-[9.5px] uppercase shadow-2xs <?php echo $badge_class; ?>">
                                    <i class="uil uil-tag-alt"></i> <?php echo htmlspecialchars($kategori_val); ?>
                                </span>
                                <span class="text-[10.5px] text-slate-400 font-semibold flex items-center gap-1">
                                    <i class="uil uil-clock text-slate-400"></i> <?php echo $tgl_format; ?>
                                </span>
                            </div>

                            <!-- JUDUL & PENULIS -->
                            <div class="space-y-0.5">
                                <h4 class="font-bold text-slate-800 text-sm leading-snug group-hover:text-blue-600 transition line-clamp-2">
                                    <?php echo htmlspecialchars($judul); ?>
                                </h4>
                                <p class="text-[11px] text-slate-500 font-medium flex items-center gap-1">
                                    <i class="uil uil-user-circle text-slate-400"></i> Oleh: <span class="text-slate-700 font-semibold"><?php echo htmlspecialchars($penulis); ?></span>
                                </p>
                            </div>

                            <!-- ISI RINGKAS DALAM BOX COMPACT -->
                            <div class="bg-slate-50/80 p-2.5 rounded-xl border border-slate-100 text-xs text-slate-600 line-clamp-3 leading-relaxed">
                                <?php echo htmlspecialchars(strip_tags($isi)); ?>
                            </div>
                        </div>

                        <!-- FOOTER CARD ACTION -->
                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                            <div>
                                <?php if (!empty($file_attach)): ?>
                                    <a href="../../assets/pengumuman/<?php echo $file_attach; ?>" download class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-100 rounded-xl font-semibold text-[11px] flex items-center gap-1 transition no-underline">
                                        <i class="uil uil-paperclip text-blue-600"></i> Lampiran
                                    </a>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-400 font-medium flex items-center gap-1">
                                        <i class="uil uil-info-circle"></i> Edaran Digital
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- TOMBOL BACA SELENGKAPNYA -->
                            <button onclick="bacaPengumuman('<?php echo addslashes(htmlspecialchars($judul)); ?>', '<?php echo addslashes(nl2br(htmlspecialchars($isi))); ?>', '<?php echo $tgl_format; ?>', '<?php echo htmlspecialchars($penulis); ?>', '<?php echo $kategori_val; ?>')"
                                class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition shadow-2xs flex items-center gap-1 cursor-pointer">
                                <i class="uil uil-eye text-sm"></i> Baca Pengumuman
                            </button>
                        </div>

                    </div>
                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <!-- STATE EMPTY PENGUMUMAN KOSONG -->
            <div class="p-8 rounded-3xl bg-white border border-slate-200/80 text-center space-y-2">
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-2xl">
                    <i class="uil uil-bell-slash"></i>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Tidak Ada Pengumuman</h4>
                <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                    <?php echo !empty($keyword) ? 'Tidak ditemukan pengumuman yang cocok dengan pencarian.' : 'Belum ada pengumuman terbaru yang diterbitkan oleh pihak sekolah.'; ?>
                </p>
            </div>
        <?php endif; ?>

    </div>

</div>

<!-- MODAL POPUP BACA PENGUMUMAN CLEAN & MODERN -->
<div id="modalPengumuman" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-2xl border border-slate-100 transform transition-all">

        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="space-y-1">
                <span id="modalKategori" class="px-2.5 py-0.5 rounded-md text-[9.5px] font-black uppercase shadow-2xs bg-blue-600 text-white"></span>
                <h3 id="modalJudul" class="font-bold text-slate-800 text-base sm:text-lg leading-snug"></h3>
                <p class="text-[11px] text-slate-400 font-medium flex items-center gap-2">
                    <span><i class="uil uil-user-circle"></i> <span id="modalPenulis"></span></span>
                    <span>&bull;</span>
                    <span><i class="uil uil-clock"></i> <span id="modalTanggal"></span></span>
                </p>
            </div>
            <button onclick="tutupModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">&times;</button>
        </div>

        <!-- ISI PENGUMUMAN LENGKAP -->
        <div id="modalIsi" class="text-xs text-slate-600 leading-relaxed max-h-60 overflow-y-auto pr-1 space-y-2"></div>

        <div class="pt-2 border-t border-slate-100 flex justify-end">
            <button onclick="tutupModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl transition shadow-2xs">
                Tutup Informasi
            </button>
        </div>

    </div>
</div>

<script>
    function bacaPengumuman(judul, isi, tanggal, penulis, kategori) {
        document.getElementById('modalJudul').innerText = judul;
        document.getElementById('modalIsi').innerHTML = isi;
        document.getElementById('modalTanggal').innerText = tanggal;
        document.getElementById('modalPenulis').innerText = penulis;
        document.getElementById('modalKategori').innerText = kategori;

        document.getElementById('modalPengumuman').classList.remove('hidden');
    }

    function tutupModal() {
        document.getElementById('modalPengumuman').classList.add('hidden');
    }
</script>

<?php include "footer.php"; ?>