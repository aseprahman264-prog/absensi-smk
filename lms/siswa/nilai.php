<?php
// lms/siswa/nilai.php
$page_title = "Nilai & Transkrip";
include "header.php";

// =========================================================================
// 1. DATA SISWA & KELAS AKTIF DARI SESSION / DATABASE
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
// 2. QUERY DAFTAR NILAI KHUSUS MAPEL KELAS/JURUSAN SISWA AKTIF
// =========================================================================

// Hanya mengambil mapel yang ada di tabel jadwal kelas siswa ATAU ada di tugas kelas siswa
$sql_nilai = "SELECT 
    m.id AS id_mapel,
    m.nama_mapel,
    g.nama AS nama_guru,
    COALESCE(AVG(ts.nilai), 0) AS rerata_nilai,
    COUNT(DISTINCT ts.id) AS total_tugas_dikumpul,
    COALESCE(MAX(ts.nilai), 0) AS nilai_tertinggi
    FROM mapel m
    LEFT JOIN guru g ON m.id_guru = g.id
    INNER JOIN (
        SELECT id_mapel FROM jadwal WHERE id_kelas = '$id_kelas_user'
        UNION
        SELECT m2.id FROM tugas t2 JOIN mapel m2 ON t2.mapel = m2.nama_mapel WHERE t2.id_kelas = '$id_kelas_user' OR t2.id_kelas = '$nama_kelas'
    ) AS mapel_kelas ON m.id = mapel_kelas.id_mapel
    LEFT JOIN tugas t ON t.mapel = m.nama_mapel AND (t.id_kelas = '$id_kelas_user' OR t.id_kelas = '$nama_kelas')
    LEFT JOIN tugas_siswa ts ON t.id = ts.id_tugas AND (ts.nis = '$nis_siswa' OR ts.id_siswa = '$siswa_id')
    GROUP BY m.id, m.nama_mapel, g.nama
    ORDER BY m.nama_mapel ASC";

$q_nilai = mysqli_query($conn, $sql_nilai);

// Fallback jika kueri subquery kompleks belum ada data di jadwal: Filter mapel berdasarkan kueri langsung dari jadwal kelas
if (!$q_nilai || mysqli_num_rows($q_nilai) == 0) {
    $sql_nilai = "SELECT DISTINCT
        m.id AS id_mapel,
        m.nama_mapel,
        g.nama AS nama_guru,
        0 AS rerata_nilai,
        0 AS total_tugas_dikumpul,
        0 AS nilai_tertinggi
        FROM jadwal j
        JOIN mapel m ON j.id_mapel = m.id
        LEFT JOIN guru g ON m.id_guru = g.id
        WHERE j.id_kelas = '$id_kelas_user'
        ORDER BY m.nama_mapel ASC";
    $q_nilai = mysqli_query($conn, $sql_nilai);
}

// Hitung Statistik Umum Nilai
$total_mapel     = 0;
$sum_nilai       = 0;
$nilai_maksimal  = 0;
$jumlah_lulus    = 0;
$jumlah_remedial = 0;

$data_nilai_list = [];
if ($q_nilai) {
    while ($row = mysqli_fetch_assoc($q_nilai)) {
        $total_mapel++;
        $val_nilai = round($row['rerata_nilai'], 1);
        $sum_nilai += $val_nilai;

        if ($val_nilai > $nilai_maksimal) {
            $nilai_maksimal = $val_nilai;
        }

        if ($val_nilai >= 75) {
            $jumlah_lulus++;
        } else {
            $jumlah_remedial++;
        }

        $data_nilai_list[] = $row;
    }
}

$rata_rata_keseluruhan = ($total_mapel > 0) ? round($sum_nilai / $total_mapel, 1) : 0;
?>

<div class="space-y-5">

    <!-- PAGE HEADER BANNER OCEAN BLUE -->
    <div class="rounded-3xl bg-gradient-to-r from-blue-900 via-sky-900 to-slate-900 p-5 sm:p-6 text-white relative overflow-hidden shadow-lg border border-blue-800/40">
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-blue-500/10 rounded-full blur-2xl"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-500/20 text-blue-300 font-semibold text-[10px] uppercase tracking-wider border border-blue-400/30 flex items-center gap-1">
                        <i class="uil uil-award text-sky-400"></i> Transkrip Akademik
                    </span>
                    <span class="text-xs text-slate-300">&bull;</span>
                    <span class="text-xs font-medium text-slate-200">Kelas: <?php echo htmlspecialchars($nama_kelas); ?></span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Rapor & Evaluasi Nilai Kelas</h2>
                <p class="text-xs text-blue-100/80 font-normal">Pantau perolehan rerata nilai dan performa belajar khusus mata pelajaran kelas Anda.</p>
            </div>

            <!-- STAT KANAN: RERATA KESELURUHAN -->
            <div class="flex items-center gap-2 self-start md:self-center">
                <div class="px-4 py-2.5 bg-white/10 backdrop-blur-md rounded-2xl border border-white/15 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-2xs font-extrabold text-sm">
                        <?php echo $rata_rata_keseluruhan; ?>
                    </div>
                    <div class="text-left">
                        <span class="text-[9px] text-blue-200 block font-medium leading-none">RATA-RATA UMUM</span>
                        <span class="text-xs font-bold text-white mt-0.5 block">
                            <?php
                            if ($rata_rata_keseluruhan >= 85) echo 'Sangat Baik (A)';
                            else if ($rata_rata_keseluruhan >= 75) echo 'Baik (B)';
                            else if ($rata_rata_keseluruhan >= 60) echo 'Cukup (C)';
                            else echo 'Perlu Tingkat (D)';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QUICK STAT CARDS (WARNA SOLID VARIATIF TANPA UNGU) -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">

        <!-- CARD 1: RERATA NILAI -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-chart-line text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Rerata Nilai</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $rata_rata_keseluruhan; ?></span>
            </div>
        </div>

        <!-- CARD 2: NILAI TERTINGGI -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-teal-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-trophy text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Nilai Tertinggi</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $nilai_maksimal; ?></span>
            </div>
        </div>

        <!-- CARD 3: MAPEL TUNTAS -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-check-circle text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Tuntas (>=75)</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $jumlah_lulus; ?> Mapel</span>
            </div>
        </div>

        <!-- CARD 4: PERLU PERBAIKAN -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-exclamation-circle text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Perlu Remedial</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $jumlah_remedial; ?> Mapel</span>
            </div>
        </div>

    </div>

    <!-- TABEL HASIL EVALUASI NILAI MAPEL -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden space-y-3">

        <!-- HEADER TABEL -->
        <div class="p-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="uil uil-table text-blue-600 text-base"></i> Transkrip Nilai Kelas <?php echo htmlspecialchars($nama_kelas); ?>
            </h3>
            <span class="text-[11px] text-slate-500 font-medium">Total: <strong><?php echo $total_mapel; ?></strong> Mapel Kelas</span>
        </div>

        <?php if (!empty($data_nilai_list)): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-y border-slate-100 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                            <th class="py-3 px-4">Mata Pelajaran</th>
                            <th class="py-3 px-4">Guru Pengampu</th>
                            <th class="py-3 px-4 text-center">Tugas Dikumpul</th>
                            <th class="py-3 px-4 text-center">Rata-Rata</th>
                            <th class="py-3 px-4 text-center">Predikat</th>
                            <th class="py-3 px-4 text-center">Status KKM</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php foreach ($data_nilai_list as $n):
                            $mapel_nama   = !empty($n['nama_mapel']) ? $n['nama_mapel'] : 'Mata Pelajaran';
                            $guru_nama    = !empty($n['nama_guru']) ? $n['nama_guru'] : 'Pengajar LMS';
                            $tot_kumpul   = !empty($n['total_tugas_dikumpul']) ? $n['total_tugas_dikumpul'] : 0;
                            $nilai_rerata = round($n['rerata_nilai'], 1);

                            if ($nilai_rerata >= 85) {
                                $predikat = 'A (Sangat Baik)';
                                $badge_status = '<span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[9.5px] font-black shadow-2xs">Tuntas</span>';
                                $badge_pred = 'bg-blue-600 text-white';
                            } else if ($nilai_rerata >= 75) {
                                $predikat = 'B (Baik)';
                                $badge_status = '<span class="px-2.5 py-0.5 rounded-full bg-teal-600 text-white text-[9.5px] font-black shadow-2xs">Tuntas</span>';
                                $badge_pred = 'bg-teal-600 text-white';
                            } else if ($nilai_rerata > 0) {
                                $predikat = 'C (Cukup)';
                                $badge_status = '<span class="px-2.5 py-0.5 rounded-full bg-amber-600 text-white text-[9.5px] font-black shadow-2xs">Remedial</span>';
                                $badge_pred = 'bg-amber-600 text-white';
                            } else {
                                $predikat = 'Belum Ada Nilai';
                                $badge_status = '<span class="px-2.5 py-0.5 rounded-full bg-slate-700 text-white text-[9.5px] font-bold shadow-2xs">Belum Dinilai</span>';
                                $badge_pred = 'bg-slate-600 text-white';
                            }
                        ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <!-- MAPEL -->
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800 flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-xs">
                                            <i class="uil uil-book-open"></i>
                                        </div>
                                        <span><?php echo htmlspecialchars($mapel_nama); ?></span>
                                    </div>
                                </td>

                                <!-- GURU -->
                                <td class="py-3 px-4 text-slate-600 font-medium">
                                    <div class="flex items-center gap-1.5">
                                        <i class="uil uil-user-circle text-slate-400"></i>
                                        <span><?php echo htmlspecialchars($guru_nama); ?></span>
                                    </div>
                                </td>

                                <!-- TUGAS DIKUMPUL -->
                                <td class="py-3 px-4 text-center font-semibold text-slate-700">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-[11px]">
                                        <?php echo $tot_kumpul; ?> Tugas
                                    </span>
                                </td>

                                <!-- RERATA -->
                                <td class="py-3 px-4 text-center font-extrabold text-slate-900 text-sm">
                                    <?php echo ($nilai_rerata > 0) ? $nilai_rerata : '-'; ?>
                                </td>

                                <!-- PREDIKAT BADGE -->
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold shadow-2xs <?php echo $badge_pred; ?>">
                                        <?php echo $predikat; ?>
                                    </span>
                                </td>

                                <!-- STATUS KKM BADGE SOLID -->
                                <td class="py-3 px-4 text-center">
                                    <?php echo $badge_status; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <!-- EMPTY STATE -->
            <div class="p-8 text-center space-y-2">
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-2xl">
                    <i class="uil uil-award"></i>
                </div>
                <h4 class="text-xs font-bold text-slate-800">Belum Ada Data Nilai Kelas</h4>
                <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                    Data perolehan nilai mata pelajaran untuk kelas Anda akan muncul otomatis setelah ada tugas yang dinilai.
                </p>
            </div>
        <?php endif; ?>

    </div>

</div>

<?php include "footer.php"; ?>