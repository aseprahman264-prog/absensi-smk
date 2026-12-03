<?php
// lms/siswa/presensi.php
$page_title = "Presensi Harian";
include "header.php";

// =========================================================================
// 1. DATA SISWA & KELAS DARI SESSION / DATABASE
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

$tgl_hari_ini = date('Y-m-d');
$jam_sekarang = date('H:i:s');
$tgl_format_id = date('d F Y');

// =========================================================================
// 2. PROSES SUBMIT PRESENSI HARI INI
// =========================================================================

$pesan_sukses = '';
$pesan_error  = '';

if (isset($_POST['submit_presensi'])) {
    $status_hadir = mysqli_real_escape_string($conn, $_POST['status_kehadiran']); // Hadir, Sakit, Izin
    $keterangan   = mysqli_real_escape_string($conn, trim($_POST['keterangan']));

    // Cek apakah hari ini sudah melakukan presensi
    $q_cek = mysqli_query($conn, "SELECT id FROM presensi WHERE (id_siswa = '$siswa_id' OR nis = '$nis_siswa') AND tanggal = '$tgl_hari_ini' LIMIT 1");

    // Fallback jika tabel presensi belum ada kolom nis
    if (!$q_cek) {
        $q_cek = mysqli_query($conn, "SELECT id FROM presensi WHERE id_siswa = '$siswa_id' AND tanggal = '$tgl_hari_ini' LIMIT 1");
    }

    if ($q_cek && mysqli_num_rows($q_cek) > 0) {
        $pesan_error = "Anda sudah melakukan presensi untuk hari ini (" . $tgl_format_id . ").";
    } else {
        $ins_presensi = mysqli_query($conn, "INSERT INTO presensi (id_siswa, nis, id_kelas, tanggal, jam_masuk, status, keterangan) 
            VALUES ('$siswa_id', '$nis_siswa', '$id_kelas_user', '$tgl_hari_ini', '$jam_sekarang', '$status_hadir', '$keterangan')");

        if (!$ins_presensi) {
            // Fallback skema sederhana tabel presensi
            $ins_presensi = mysqli_query($conn, "INSERT INTO presensi (id_siswa, tanggal, status, keterangan) 
                VALUES ('$siswa_id', '$tgl_hari_ini', '$status_hadir', '$keterangan')");
        }

        if ($ins_presensi) {
            $pesan_sukses = "Berhasil mengisi presensi harian (" . $status_hadir . ")!";
        } else {
            $pesan_error = "Gagal menyimpan presensi. Silakan coba beberapa saat lagi.";
        }
    }
}

// =========================================================================
// 3. CEK STATUS PRESENSI HARI INI DARI DATABASE
// =========================================================================

$sudah_presensi_today = false;
$data_presensi_today  = null;

$q_today = mysqli_query($conn, "SELECT * FROM presensi WHERE (id_siswa = '$siswa_id' OR nis = '$nis_siswa') AND tanggal = '$tgl_hari_ini' LIMIT 1");
if ($q_today && $d_t = mysqli_fetch_assoc($q_today)) {
    $sudah_presensi_today = true;
    $data_presensi_today  = $d_t;
}

// =========================================================================
// 4. HITUNG RINGKASAN PRESENSI SISWA (TOTAL HADIR, SAKIT, IZIN, ALPA)
// =========================================================================

$stat_hadir = 0;
$stat_sakit = 0;
$stat_izin = 0;
$stat_alpa = 0;

$q_all_pres = mysqli_query($conn, "SELECT status, COUNT(*) as total FROM presensi WHERE (id_siswa = '$siswa_id' OR nis = '$nis_siswa') GROUP BY status");
if ($q_all_pres) {
    while ($sp = mysqli_fetch_assoc($q_all_pres)) {
        $st = strtolower($sp['status']);
        if ($st === 'hadir') $stat_hadir = $sp['total'];
        else if ($st === 'sakit') $stat_sakit = $sp['total'];
        else if ($st === 'izin') $stat_izin = $sp['total'];
        else if ($st === 'alpa' || $st === 'tanpa keterangan') $stat_alpa = $sp['total'];
    }
}

// =========================================================================
// 5. FETCH RIWAYAT PRESENSI BULAN INI
// =========================================================================

$q_riwayat = mysqli_query($conn, "SELECT * FROM presensi WHERE (id_siswa = '$siswa_id' OR nis = '$nis_siswa') ORDER BY tanggal DESC LIMIT 30");
?>

<div class="space-y-5">

    <!-- PAGE HEADER BANNER OCEAN BLUE -->
    <div class="rounded-3xl bg-gradient-to-r from-blue-900 via-sky-900 to-slate-900 p-5 sm:p-6 text-white relative overflow-hidden shadow-lg border border-blue-800/40">
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-blue-500/10 rounded-full blur-2xl"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-500/20 text-blue-300 font-semibold text-[10px] uppercase tracking-wider border border-blue-400/30 flex items-center gap-1">
                        <i class="uil uil-check-square text-sky-400"></i> Portal Kehadiran
                    </span>
                    <span class="text-xs text-slate-300">&bull;</span>
                    <span class="text-xs font-medium text-slate-200">Kelas: <?php echo htmlspecialchars($nama_kelas); ?></span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Presensi Harian Siswa</h2>
                <p class="text-xs text-blue-100/80 font-normal">Lakukan konfirmasi kehadiran harian Anda dan penuhi kewajiban presensi sekolah.</p>
            </div>

            <!-- STAT KANAN: BADGE TANGGAL HARI INI -->
            <div class="flex items-center gap-2 self-start md:self-center">
                <div class="px-3.5 py-2 bg-white/10 backdrop-blur-md rounded-2xl border border-white/15 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-2xs">
                        <i class="uil uil-calendar-alt text-lg"></i>
                    </div>
                    <div class="text-left">
                        <span class="text-[9px] text-blue-200 block font-medium leading-none">TANGGAL HARI INI</span>
                        <span class="text-xs font-bold text-white mt-0.5 block"><?php echo $tgl_format_id; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI SUKSES / ERROR -->
    <?php if (!empty($pesan_sukses)): ?>
        <div class="p-4 rounded-2xl bg-emerald-600 text-white shadow-xs flex items-center justify-between gap-2 text-xs font-semibold">
            <div class="flex items-center gap-2">
                <i class="uil uil-check-circle text-lg"></i>
                <span><?php echo $pesan_sukses; ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-white text-base font-bold">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (!empty($pesan_error)): ?>
        <div class="p-4 rounded-2xl bg-red-600 text-white shadow-xs flex items-center justify-between gap-2 text-xs font-semibold">
            <div class="flex items-center gap-2">
                <i class="uil uil-exclamation-triangle text-lg"></i>
                <span><?php echo $pesan_error; ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-white text-base font-bold">&times;</button>
        </div>
    <?php endif; ?>

    <!-- STATISTIK RINGKASAN KEHADIRAN (WARNA SOLID VARIATIF TANPA UNGU) -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">

        <!-- HADIR -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-check-circle text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Total Hadir</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $stat_hadir; ?> Hari</span>
            </div>
        </div>

        <!-- SAKIT -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-medical-square text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Sakit</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $stat_sakit; ?> Hari</span>
            </div>
        </div>

        <!-- IZIN -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-envelope-edit text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Izin</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $stat_izin; ?> Hari</span>
            </div>
        </div>

        <!-- ALPA -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-red-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                <i class="uil uil-times-circle text-lg"></i>
            </div>
            <div class="overflow-hidden">
                <span class="text-[10px] text-slate-400 font-bold uppercase block leading-none">Alpa / Tanpa Ket</span>
                <span class="text-base font-bold text-slate-800 mt-1 block"><?php echo $stat_alpa; ?> Hari</span>
            </div>
        </div>

    </div>

    <!-- FORM PRESENSI HARI INI & RIWAYAT GRID -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <!-- KARTU FORM INPUT PRESENSI HARI INI -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 h-fit">
            <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="uil uil-clock-three text-blue-600 text-base"></i> Presensi Hari Ini
                </h3>
                <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                    <?php echo date('H:i'); ?> WIB
                </span>
            </div>

            <?php if ($sudah_presensi_today):
                $st_today = !empty($data_presensi_today['status']) ? $data_presensi_today['status'] : 'Hadir';
                $jam_today = !empty($data_presensi_today['jam_masuk']) ? date('H:i', strtotime($data_presensi_today['jam_masuk'])) : date('H:i');

                $badge_today = 'bg-emerald-600 text-white';
                if ($st_today === 'Sakit') $badge_today = 'bg-amber-600 text-white';
                else if ($st_today === 'Izin') $badge_today = 'bg-blue-600 text-white';
                else if ($st_today === 'Alpa') $badge_today = 'bg-red-600 text-white';
            ?>
                <!-- TEKS SUDAH PRESENSI -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-center space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center mx-auto text-xl shadow-2xs">
                        <i class="uil uil-check-circle"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-800 text-xs">Presensi Telah Terrekam!</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Anda sudah mengisi presensi hari ini jam <strong><?php echo $jam_today; ?> WIB</strong>.</p>
                    </div>
                    <div class="pt-1">
                        <span class="px-3 py-1 rounded-full text-[10px] font-black shadow-2xs inline-block <?php echo $badge_today; ?>">
                            Status: <?php echo strtoupper($st_today); ?>
                        </span>
                    </div>
                </div>

            <?php else: ?>
                <!-- FORM INPUT SUBMIT PRESENSI -->
                <form method="POST" action="presensi.php" class="space-y-3.5">

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700 block">Pilih Status Kehadiran:</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="status_kehadiran" value="Hadir" checked class="peer sr-only">
                                <div class="py-2 px-1 text-center rounded-xl border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600 transition shadow-2xs">
                                    <i class="uil uil-check-circle block text-sm"></i> Hadir
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="status_kehadiran" value="Sakit" class="peer sr-only">
                                <div class="py-2 px-1 text-center rounded-xl border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-amber-600 peer-checked:text-white peer-checked:border-amber-600 transition shadow-2xs">
                                    <i class="uil uil-medical-square block text-sm"></i> Sakit
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="status_kehadiran" value="Izin" class="peer sr-only">
                                <div class="py-2 px-1 text-center rounded-xl border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 transition shadow-2xs">
                                    <i class="uil uil-envelope-edit block text-sm"></i> Izin
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700 block">Catatan / Keterangan (Opsional):</label>
                        <textarea name="keterangan" rows="2" placeholder="Tuliskan alasan jika Izin/Sakit..."
                            class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-blue-500 transition"></textarea>
                    </div>

                    <button type="submit" name="submit_presensi" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-2xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="uil uil-location-arrow text-sm"></i> Kirim Presensi Hari Ini
                    </button>

                </form>
            <?php endif; ?>

        </div>

        <!-- TABEL RIWAYAT PRESENSI -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden space-y-3 flex flex-col justify-between">

            <div class="space-y-3">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <i class="uil uil-history text-blue-600 text-base"></i> Riwayat Presensi Terbaru
                    </h3>
                    <span class="text-[11px] text-slate-500 font-medium">30 Hari Terakhir</span>
                </div>

                <?php if ($q_riwayat && mysqli_num_rows($q_riwayat) > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-y border-slate-100 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4 text-center">Jam Masuk</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                    <th class="py-3 px-4">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <?php while ($rw = mysqli_fetch_assoc($q_riwayat)):
                                    $tgl_row = !empty($rw['tanggal']) ? date('d M Y', strtotime($rw['tanggal'])) : '-';
                                    $jam_row = !empty($rw['jam_masuk']) ? date('H:i', strtotime($rw['jam_masuk'])) . ' WIB' : '-';
                                    $st_row  = !empty($rw['status']) ? $rw['status'] : 'Hadir';
                                    $ket_row = !empty($rw['keterangan']) ? $rw['keterangan'] : '-';

                                    $badge_rw = 'bg-emerald-600 text-white';
                                    if ($st_row === 'Sakit') $badge_rw = 'bg-amber-600 text-white';
                                    else if ($st_row === 'Izin') $badge_rw = 'bg-blue-600 text-white';
                                    else if ($st_row === 'Alpa') $badge_rw = 'bg-red-600 text-white';
                                ?>
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="py-3 px-4 font-bold text-slate-800">
                                            <?php echo $tgl_row; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center text-slate-600 font-medium">
                                            <?php echo $jam_row; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="px-2.5 py-0.5 rounded-full text-[9.5px] font-black shadow-2xs <?php echo $badge_rw; ?>">
                                                <?php echo strtoupper($st_row); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-slate-500 font-normal">
                                            <?php echo htmlspecialchars($ket_row); ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else: ?>
                    <div class="p-8 text-center space-y-2">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-2xl">
                            <i class="uil uil-calendar-slash"></i>
                        </div>
                        <h4 class="text-xs font-bold text-slate-800">Belum Ada Riwayat Presensi</h4>
                        <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                            Riwayat presensi harian Anda akan tercatat secara otomatis setelah Anda melakukan submit kehadiran.
                        </p>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</div>

<?php include "footer.php"; ?>