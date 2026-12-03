<?php
// lms/siswa/detail_tugas.php
$page_title = "Detail Tugas LMS";
include "header.php";

// =========================================================================
// 0. AMBIL VARIABEL SISWA DARI SESSION & DATABASE LOKAL
// =========================================================================
$siswa_id  = isset($_SESSION['lms_id']) ? intval($_SESSION['lms_id']) : 0;
$nis_siswa = isset($_SESSION['lms_nis']) ? mysqli_real_escape_string($conn, $_SESSION['lms_nis']) : '';

if ($siswa_id == 0 && !empty($nis_siswa)) {
    $q_fetch_s = mysqli_query($conn, "SELECT id FROM siswa WHERE nis = '$nis_siswa' OR nisn = '$nis_siswa' LIMIT 1");
    if ($q_fetch_s && $d_fs = mysqli_fetch_assoc($q_fetch_s)) {
        $siswa_id = intval($d_fs['id']);
    }
}

// 1. Ambil ID Tugas dari Parameter URL
$id_tugas = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_tugas <= 0) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                html: `
                    <style>
                        .swal2-popup { font-family: 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                        .alert-icon-box { width: 60px; height: 60px; background: #FEE2E2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.2); }
                        .alert-icon-box i { font-size: 32px; color: #EF4444 !important; }
                        .alert-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                        .alert-text { font-size: 12px; color: #64748B; margin-bottom: 16px; }
                        .btn-alert-action { width: 100%; background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 16px !important; font-weight: 600 !important; font-size: 12.5px !important; border: none !important; box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35) !important; cursor: pointer !important; outline: none !important; }
                    </style>
                    <div class=\"alert-icon-box\"><i class=\"mdi mdi-alert-circle-outline\"></i></div>
                    <div class=\"alert-title\">ID Tugas Tidak Valid</div>
                    <p class=\"alert-text\">Parameter ID tugas yang Anda akses tidak sesuai atau telah diubah.</p>
                `,
                showConfirmButton: true,
                confirmButtonText: 'Kembali ke Daftar Tugas',
                customClass: { confirmButton: 'btn-alert-action' },
                buttonsStyling: false,
                allowOutsideClick: false
            }).then(() => { window.location.href = 'tugas.php'; });
        });
    </script>";
    exit;
}

// 2. QUERY DETAIL TUGAS
$q_tugas = mysqli_query($conn, "SELECT t.*, 
    COALESCE(t.mapel, m.nama_mapel, 'Mata Pelajaran') AS nama_mapel_fix, 
    COALESCE(t.nama_guru, g.nama, 'Pengajar LMS') AS nama_guru_fix
    FROM tugas t
    LEFT JOIN mapel m ON t.mapel = m.nama_mapel
    LEFT JOIN guru g ON (t.id_guru = g.id OR m.id_guru = g.id)
    WHERE t.id = '$id_tugas' LIMIT 1");

if (!$q_tugas || mysqli_num_rows($q_tugas) == 0) {
    $q_tugas = mysqli_query($conn, "SELECT * FROM tugas WHERE id = '$id_tugas' LIMIT 1");
}

if (!$q_tugas || mysqli_num_rows($q_tugas) == 0) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                html: `
                    <style>
                        .swal2-popup { font-family: 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                        .alert-icon-box { width: 60px; height: 60px; background: #FEF3C7; border: 2.5px solid #F59E0B; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; box-shadow: 0 8px 20px rgba(245, 158, 11, 0.25); }
                        .alert-icon-box i { font-size: 32px; color: #F59E0B !important; }
                        .alert-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                        .alert-text { font-size: 12px; color: #64748B; margin-bottom: 16px; }
                        .btn-alert-action { width: 100%; background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 16px !important; font-weight: 600 !important; font-size: 12.5px !important; border: none !important; box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35) !important; cursor: pointer !important; outline: none !important; }
                    </style>
                    <div class=\"alert-icon-box\"><i class=\"mdi mdi-clipboard-remove-outline\"></i></div>
                    <div class=\"alert-title\">Tugas Tidak Ditemukan</div>
                    <p class=\"alert-text\">Data tugas ini telah dihapus oleh pengajar atau tidak ditujukan untuk kelas Anda.</p>
                `,
                showConfirmButton: true,
                confirmButtonText: 'Kembali ke Tugas',
                customClass: { confirmButton: 'btn-alert-action' },
                buttonsStyling: false,
                allowOutsideClick: false
            }).then(() => { window.location.href = 'tugas.php'; });
        });
    </script>";
    exit;
}

$d_tugas     = mysqli_fetch_assoc($q_tugas);
$judul_tugas = !empty($d_tugas['judul_tugas']) ? $d_tugas['judul_tugas'] : (!empty($d_tugas['judul']) ? $d_tugas['judul'] : 'Detail Tugas LMS');
$tipe_tugas  = !empty($d_tugas['tipe']) ? $d_tugas['tipe'] : 'Tugas';
$nama_mapel  = !empty($d_tugas['nama_mapel_fix']) ? $d_tugas['nama_mapel_fix'] : (!empty($d_tugas['mapel']) ? $d_tugas['mapel'] : 'Mata Pelajaran');
$nama_guru   = !empty($d_tugas['nama_guru_fix']) ? $d_tugas['nama_guru_fix'] : (!empty($d_tugas['nama_guru']) ? $d_tugas['nama_guru'] : 'Pengajar LMS');
$deskripsi   = !empty($d_tugas['deskripsi']) ? $d_tugas['deskripsi'] : 'Tidak ada instruksi tambahan dari guru.';
$lampiran    = !empty($d_tugas['file_tugas']) ? $d_tugas['file_tugas'] : (!empty($d_tugas['file']) ? $d_tugas['file'] : '');
$deadline_raw = !empty($d_tugas['deadline']) ? $d_tugas['deadline'] : null;

$deadline_formatted = $deadline_raw ? date('d M Y, H:i', strtotime($deadline_raw)) . ' WIB' : 'Tanpa Batas Waktu';
$is_expired = ($deadline_raw && strtotime($deadline_raw) < time());

// 3. Cek Apakah Siswa Sudah Mengumpulkan Jawaban di Tabel pengumpulan_tugas
$q_jawaban = mysqli_query($conn, "SELECT * FROM pengumpulan_tugas WHERE id_tugas = '$id_tugas' AND (nis = '$nis_siswa' OR id_siswa = '$siswa_id') LIMIT 1");
$sudah_dikumpul = ($q_jawaban && mysqli_num_rows($q_jawaban) > 0);
$d_jawaban = $sudah_dikumpul ? mysqli_fetch_assoc($q_jawaban) : null;

// Cek Nilai Real-time
$ada_nilai = ($sudah_dikumpul && isset($d_jawaban['nilai']) && $d_jawaban['nilai'] !== '' && $d_jawaban['nilai'] !== null);
$nilai_tugas = $ada_nilai ? floatval($d_jawaban['nilai']) : 0;

// STATUS LOCK: Terkunci jika sudah dikumpul atau sudah dinilai
$is_locked = ($sudah_dikumpul || $ada_nilai);

// Style Badge Tipe Solid Variatif
$bg_badge_tipe = 'bg-blue-600 text-white';
$icon_tipe     = 'uil-file-text';
if ($tipe_tugas === 'Quiz') {
    $bg_badge_tipe = 'bg-amber-600 text-white';
    $icon_tipe     = 'uil-question-circle';
} else if ($tipe_tugas === 'PR') {
    $bg_badge_tipe = 'bg-emerald-600 text-white';
    $icon_tipe     = 'uil-home';
}

// 4. PROSES SUBMIT JAWABAN SISWA (HANYA JIKA BELUM TERKUNCI)
if (isset($_POST['kirim_jawaban'])) {

    if ($is_locked) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'warning',
                    title: 'Jawaban Terkunci!',
                    text: 'Anda sudah mengumpulkan tugas ini dan tidak dapat mengubah jawaban lagi.',
                    confirmButtonText: 'Mengerti',
                    customClass: { confirmButton: 'bg-amber-600 text-white font-bold rounded-xl px-4 py-2' }
                });
            });
        </script>";
    } else {
        $catatan_siswa = mysqli_real_escape_string($conn, trim($_POST['catatan_siswa']));
        $file_jawaban  = '';

        if (isset($_FILES['file_jawaban']) && $_FILES['file_jawaban']['error'] === UPLOAD_ERR_OK) {
            $file_tmp  = $_FILES['file_jawaban']['tmp_name'];
            $file_name = $_FILES['file_jawaban']['name'];
            $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_ext = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip', 'rar'];
            if (in_array($file_ext, $allowed_ext)) {
                $new_name = 'jawaban_' . $id_tugas . '_' . $nis_siswa . '_' . time() . '.' . $file_ext;

                // DISAMAKAN: FOLDER DESTINASI UPLOAD
                $dir_jawaban = '../../assets/uploads/jawaban_tugas/';
                $upload_path = $dir_jawaban . $new_name;

                if (!is_dir($dir_jawaban)) {
                    mkdir($dir_jawaban, 0777, true);
                }

                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $file_jawaban = $new_name;
                }
            }
        }

        $i_sql = "INSERT INTO pengumpulan_tugas (id_tugas, id_siswa, nis, catatan_siswa, file_jawaban, tanggal_dikirim, status) 
                  VALUES ('$id_tugas', '$siswa_id', '$nis_siswa', '$catatan_siswa', '$file_jawaban', NOW(), 'Dikumpul')";
        $run_query = mysqli_query($conn, $i_sql);

        if ($run_query) {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        html: `
                            <style>
                                .swal2-popup { font-family: 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                                .alert-icon-box { width: 60px; height: 60px; background: #D1FAE5; border: 2.5px solid #10B981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.25); }
                                .alert-icon-box i { font-size: 32px; color: #10B981 !important; }
                                .alert-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                .alert-text { font-size: 12px; color: #64748B; margin-bottom: 16px; }
                                .btn-alert-success { width: 100%; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 16px !important; font-weight: 600 !important; font-size: 12.5px !important; border: none !important; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important; cursor: pointer !important; outline: none !important; }
                            </style>
                            <div class=\"alert-icon-box\"><i class=\"mdi mdi-check-circle-outline\"></i></div>
                            <div class=\"alert-title\">Jawaban Berhasil Dikirim!</div>
                            <p class=\"alert-text\">Jawaban tugas Anda telah tersimpan dan tugas otomatis dikunci.</p>
                        `,
                        showConfirmButton: true,
                        confirmButtonText: 'Selesai',
                        customClass: { confirmButton: 'btn-alert-success' },
                        buttonsStyling: false,
                        allowOutsideClick: false
                    }).then(() => { window.location.href = 'detail_tugas.php?id=$id_tugas'; });
                });
            </script>";
            exit;
        }
    }
}
?>

<div class="space-y-4">

    <!-- BREADCRUMB & HEADER NAVIGASI -->
    <div class="flex items-center justify-between">
        <a href="tugas.php" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-blue-600 transition bg-white/70 backdrop-blur-md px-3 py-1.5 rounded-xl border border-slate-200/80 shadow-2xs no-underline">
            <i class="uil uil-arrow-circle-left text-base"></i> Kembali
        </a>
        <span class="text-[11px] text-slate-600 font-semibold bg-white/70 backdrop-blur-md px-2.5 py-1 rounded-lg border border-slate-200/80 shadow-2xs flex items-center gap-1">
            <i class="uil uil-book-alt text-blue-600"></i> <?php echo htmlspecialchars($nama_mapel); ?>
        </span>
    </div>

    <!-- MAIN GRID CONTAINER DETAIL & FORM JAWABAN -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

        <!-- KIRI: INSTRUKSI & DETAIL TUGAS (8 COLS) -->
        <div class="lg:col-span-8 space-y-4">

            <!-- CARD TUGAS TRANSPARAN MODEREN -->
            <div class="bg-white/70 backdrop-blur-md rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">

                <!-- HEADER DETAIL TUGAS -->
                <div class="space-y-2 border-b border-slate-200/60 pb-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <!-- BADGE SOLID TIPE TUGAS -->
                        <span class="px-2.5 py-0.5 rounded-md font-black text-[10px] shadow-2xs uppercase tracking-wide flex items-center gap-1 <?php echo $bg_badge_tipe; ?>">
                            <i class="uil <?php echo $icon_tipe; ?> text-xs"></i> <?php echo htmlspecialchars($tipe_tugas); ?>
                        </span>

                        <!-- BADGE STATUS PENGERJAAN SISWA -->
                        <?php if ($ada_nilai): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-600 text-white font-black text-[9.5px] shadow-2xs uppercase tracking-wide flex items-center gap-1">
                                <i class="uil uil-award text-xs"></i> Sudah Dinilai (<?php echo $nilai_tugas; ?>)
                            </span>
                        <?php elseif ($sudah_dikumpul): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white font-black text-[9.5px] shadow-2xs uppercase tracking-wide flex items-center gap-1">
                                <i class="uil uil-check-circle text-xs"></i> Sudah Dikirim (Terkunci)
                            </span>
                        <?php elseif ($is_expired): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-red-600 text-white font-black text-[9.5px] shadow-2xs uppercase tracking-wide flex items-center gap-1">
                                <i class="uil uil-times-circle text-xs"></i> Terlambat
                            </span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-600 text-white font-black text-[9.5px] shadow-2xs uppercase tracking-wide flex items-center gap-1">
                                <i class="uil uil-clock text-xs"></i> Belum Dikumpul
                            </span>
                        <?php endif; ?>
                    </div>

                    <h1 class="text-base sm:text-xl font-extrabold text-slate-800 leading-snug">
                        <?php echo htmlspecialchars($judul_tugas); ?>
                    </h1>

                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 font-medium">
                        <span class="flex items-center gap-1">
                            <i class="uil uil-user-circle text-blue-600 text-sm"></i> Guru: <strong class="text-slate-700"><?php echo htmlspecialchars($nama_guru); ?></strong>
                        </span>
                        <span>&bull;</span>
                        <span class="flex items-center gap-1">
                            <i class="uil uil-stopwatch text-red-600 text-sm"></i> Deadline: <strong class="text-slate-700"><?php echo $deadline_formatted; ?></strong>
                        </span>
                    </div>
                </div>

                <!-- INSTRUKSI SOAL TUGAS -->
                <div class="space-y-2">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="uil uil-notes text-blue-600 text-base"></i> Instruksi & Deskripsi Tugas
                    </h3>
                    <div class="p-3.5 rounded-xl bg-white/80 border border-slate-200/70 text-xs sm:text-sm text-slate-700 leading-relaxed font-sans whitespace-pre-line">
                        <?php echo nl2br(htmlspecialchars($deskripsi)); ?>
                    </div>
                </div>

                <!-- LAMPIRAN BERKAS GURU -->
                <?php if (!empty($lampiran)): ?>
                    <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-100 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 overflow-hidden">
                            <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                                <i class="uil uil-paperclip text-base"></i>
                            </div>
                            <div class="overflow-hidden">
                                <span class="text-[9px] font-bold text-slate-400 uppercase leading-none block">Berkas Lampiran Soal</span>
                                <span class="text-xs font-bold text-slate-800 truncate block mt-0.5"><?php echo htmlspecialchars($lampiran); ?></span>
                            </div>
                        </div>
                        <a href="../../assets/file_tugas/<?php echo $lampiran; ?>" download class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-2xs transition shrink-0 no-underline flex items-center gap-1">
                            <i class="uil uil-download-alt"></i> Unduh File
                        </a>
                    </div>
                <?php endif; ?>

            </div>

        </div>

        <!-- KANAN: FORM SUBMISSION & BOX NILAI HASIL EVALUASI (4 COLS) -->
        <div class="lg:col-span-4 space-y-4">

            <!-- KARTU HASIL EVALUASI NILAI GURU (JIKA SUDAH DINILAI) -->
            <?php if ($ada_nilai): ?>
                <div class="bg-white/80 backdrop-blur-md rounded-2xl border border-emerald-500/30 p-4 shadow-sm space-y-2 text-center">
                    <div class="flex items-center justify-center gap-1 text-[11px] font-bold text-emerald-700 uppercase tracking-wider">
                        <i class="uil uil-award text-base text-emerald-600"></i> Nilai Tugas Anda
                    </div>
                    <div class="text-4xl font-black text-emerald-600 my-1">
                        <?php echo $nilai_tugas; ?>
                    </div>
                    <div class="pt-1 border-t border-slate-100 text-[11px] text-slate-600">
                        <?php if (!empty($d_jawaban['catatan_guru'])): ?>
                            <p class="font-semibold text-slate-700 text-left bg-emerald-50 p-2.5 rounded-xl border border-emerald-100 mt-1">
                                <i class="uil uil-comment-alt-notes text-emerald-600"></i> Catatan Guru: <span class="font-normal block text-slate-600 mt-0.5"><?php echo htmlspecialchars($d_jawaban['catatan_guru']); ?></span>
                            </p>
                        <?php else: ?>
                            <span class="text-slate-400 italic">Tugas telah berhasil dikoreksi oleh guru.</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- CARD SUBMISSION JAWABAN (TRANSPARAN BACKDROP-BLUR) -->
            <div class="bg-white/70 backdrop-blur-md rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200/60 pb-2">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="uil uil-upload-alt text-emerald-600 text-base"></i> Pengumpulan Jawaban
                    </h3>
                    <?php if ($is_locked): ?>
                        <span class="text-[9.5px] font-black px-2 py-0.5 rounded bg-slate-200 text-slate-600 flex items-center gap-1">
                            <i class="uil uil-lock text-xs"></i> Terkunci
                        </span>
                    <?php endif; ?>
                </div>

                <!-- FORM UNTUK KIRIM JAWABAN -->
                <form action="" method="POST" enctype="multipart/form-data" class="space-y-3">

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-slate-600 flex items-center gap-1">
                            <i class="uil uil-comment-alt-notes text-blue-600"></i> Catatan Jawaban / Ringkasan
                        </label>
                        <textarea name="catatan_siswa" rows="4" <?php echo $is_locked ? 'disabled' : ''; ?> class="w-full p-2.5 bg-white/80 border border-slate-200/80 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-blue-500 transition resize-none placeholder-slate-400 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed" placeholder="<?php echo $is_locked ? 'Jawaban telah dikunci.' : 'Tuliskan keterangan atau jawaban singkat di sini...'; ?>"><?php echo $sudah_dikumpul ? htmlspecialchars($d_jawaban['catatan_siswa']) : ''; ?></textarea>
                    </div>

                    <?php if (!$is_locked): ?>
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-slate-600 flex items-center gap-1">
                                <i class="uil uil-file-upload text-blue-600"></i> Unggah File Jawaban
                            </label>
                            <input type="file" name="file_jawaban" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 file:cursor-pointer file:transition border border-slate-200/80 rounded-xl bg-white/80 p-1">
                            <span class="text-[9px] text-slate-400 block mt-0.5">*Format yang diizinkan: PDF, DOC, DOCX, PNG, JPG, ZIP (Maks 10MB)</span>
                        </div>
                    <?php endif; ?>

                    <!-- LINK FILE JAWABAN YANG DIBERSIHKAN DAN DIESKAPING SESUAI FOLDER TARGET -->
                    <?php if ($sudah_dikumpul && !empty($d_jawaban['file_jawaban'])): ?>
                        <div class="p-2.5 rounded-lg bg-slate-100/70 border border-slate-200 text-xs flex items-center justify-between">
                            <span class="truncate text-slate-700 font-medium text-[11px] flex items-center gap-1">
                                <i class="uil uil-file text-blue-600"></i> <?php echo htmlspecialchars($d_jawaban['file_jawaban']); ?>
                            </span>
                            <a href="../../assets/uploads/jawaban_tugas/<?php echo $d_jawaban['file_jawaban']; ?>" target="_blank" class="text-blue-600 hover:underline font-bold text-[10px] shrink-0 no-underline">Lihat File</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_locked): ?>
                        <div class="w-full py-2.5 bg-slate-200 text-slate-500 font-bold text-xs rounded-xl text-center flex items-center justify-center gap-1.5 cursor-not-allowed select-none">
                            <i class="uil uil-padlock text-sm"></i> Jawaban Telah Terkunci
                        </div>
                    <?php else: ?>
                        <button type="submit" name="kirim_jawaban" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-2xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="uil uil-message text-sm"></i> Kirim Jawaban Tugas
                        </button>
                    <?php endif; ?>
                </form>
            </div>

        </div>

    </div>

</div>

<?php include "footer.php"; ?>