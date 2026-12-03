<?php
session_start();

// 1. KONEKSI UTAMA
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. ENDPOINT AJAX: AMBIL DATA NILAI TERDAFTAR SISWA
if (isset($_GET['ajax_get_nilai'])) {
    header('Content-Type: application/json');
    $id_s = (int)$_GET['id_siswa'];
    $id_m = (int)$_GET['id_mapel'];

    $q_ex = mysqli_query($conn, "SELECT * FROM erapor_nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m' LIMIT 1");
    if ($q_ex && mysqli_num_rows($q_ex) > 0) {
        echo json_encode(['status' => 'found', 'data' => mysqli_fetch_assoc($q_ex)]);
    } else {
        echo json_encode(['status' => 'not_found']);
    }
    exit();
}

// 3. FITUR HAPUS NILAI
if (isset($_GET['hapus_nilai'])) {
    $id_hapus = (int)$_GET['hapus_nilai'];
    if (mysqli_query($conn, "DELETE FROM erapor_nilai WHERE id='$id_hapus'")) {
        $_SESSION['sukses'] = "Entri nilai berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus entri nilai!";
    }
    header("Location: erapor_input_nilai.php");
    exit();
}

// 4. SETTING SEKOLAH & PERIODE
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_set && mysqli_num_rows($query_set) > 0) ? mysqli_fetch_array($query_set) : [];
$nama_sekolah = $s['nama_sekolah'] ?? 'SMKS PUTRA KABANDUNGAN';
$smt_default  = $s['semester'] ?? '1';
$thn_default  = $s['tahun_ajaran'] ?? '2026/2027';

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

// 5. PROSES SIMPAN / UPDATE NILAI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_nilai'])) {
    $id_siswa        = (int)$_POST['id_siswa'];
    $id_mapel        = (int)$_POST['id_mapel'];
    $nilai_akhir     = (float)$_POST['nilai_akhir'];
    $tp_tertinggi_id = !empty($_POST['tp_highest']) ? (int)$_POST['tp_highest'] : "NULL";
    $tp_terendah_id  = !empty($_POST['tp_lowest']) ? (int)$_POST['tp_lowest'] : "NULL";
    $deskripsi       = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $smt             = mysqli_real_escape_string($conn, $_POST['smt'] ?? $smt_default);
    $tp_tahun        = mysqli_real_escape_string($conn, $_POST['tp_tahun'] ?? $thn_default);

    $q_k = mysqli_query($conn, "SELECT id_kelas FROM siswa WHERE id='$id_siswa' LIMIT 1");
    $d_k = ($q_k && $rk = mysqli_fetch_assoc($q_k)) ? $rk['id_kelas'] : 'NULL';
    $id_kelas_val = (!empty($d_k) && $d_k !== 'NULL') ? (int)$d_k : "NULL";

    $q_check = mysqli_query($conn, "SELECT id FROM erapor_nilai WHERE id_siswa='$id_siswa' AND id_mapel='$id_mapel'");

    if (mysqli_num_rows($q_check) > 0) {
        $q_save = "UPDATE erapor_nilai 
                   SET id_kelas=$id_kelas_val, nilai_akhir='$nilai_akhir', tp_tertinggi_id=$tp_tertinggi_id, tp_terendah_id=$tp_terendah_id, deskripsi_capaian='$deskripsi', smt='$smt', tp_tahun='$tp_tahun' 
                   WHERE id_siswa='$id_siswa' AND id_mapel='$id_mapel'";
    } else {
        $q_save = "INSERT INTO erapor_nilai (id_siswa, id_kelas, id_mapel, nilai_akhir, tp_tertinggi_id, tp_terendah_id, deskripsi_capaian, smt, tp_tahun) 
                   VALUES ('$id_siswa', $id_kelas_val, '$id_mapel', '$nilai_akhir', $tp_tertinggi_id, $tp_terendah_id, '$deskripsi', '$smt', '$tp_tahun')";
    }

    if (mysqli_query($conn, $q_save)) {
        $_SESSION['sukses'] = "Nilai Rapor & Deskripsi AI berhasil disimpan!";
    } else {
        $_SESSION['error'] = "Gagal menyimpan data: " . mysqli_error($conn);
    }

    header("Location: erapor_input_nilai.php");
    exit();
}

// 6. QUERY AMBIL MASTER DATA SISWA (KHUSUS SISWA AKTIF)
$q_siswa_sql = "SELECT s.id, s.nama, s.nisn, k.nama_kelas 
                FROM siswa s 
                LEFT JOIN kelas k ON s.id_kelas = k.id_kelas ";

// Cek ketersediaan kolom status di tabel siswa
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM siswa LIKE 'status'");
if ($check_col && mysqli_num_rows($check_col) > 0) {
    $q_siswa_sql .= " WHERE LOWER(s.status) = 'aktif' ";
}

$q_siswa_sql .= " ORDER BY s.nama ASC";
$q_siswa = mysqli_query($conn, $q_siswa_sql);

$siswa_list = [];
if ($q_siswa) {
    while ($row = mysqli_fetch_assoc($q_siswa)) {
        $siswa_list[] = $row;
    }
}

$q_mapel = mysqli_query($conn, "SELECT id, nama_mapel, kode_mapel FROM mapel ORDER BY nama_mapel ASC");
$mapel_list = [];
while ($row = mysqli_fetch_assoc($q_mapel)) {
    $mapel_list[] = $row;
}

$q_tp = mysqli_query($conn, "SELECT id, id_mapel, kode_tp, deskripsi_tp FROM erapor_tp ORDER BY kode_tp ASC");
$tp_list = [];
if ($q_tp) {
    while ($row = mysqli_fetch_assoc($q_tp)) {
        $tp_list[] = [
            'id' => (string)$row['id'],
            'id_mapel' => (string)$row['id_mapel'],
            'kode_tp' => $row['kode_tp'],
            'deskripsi_tp' => $row['deskripsi_tp']
        ];
    }
}

$q_nilai_saved = mysqli_query($conn, "SELECT n.*, s.nama as nama_siswa, m.nama_mapel FROM erapor_nilai n JOIN siswa s ON n.id_siswa=s.id JOIN mapel m ON n.id_mapel=m.id ORDER BY n.id DESC LIMIT 15");

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- ASSETS STYLESHEET & TAILWIND -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<style>
    a,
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
        font-family: 'Poppins', sans-serif !important;
        background-color: #f8fafc;
    }

    .erapor-wrapper {
        margin-top: -10px !important;
        padding-top: 5px !important;
    }

    .icon-badge {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        color: #FFFFFF !important;
    }

    .badge-grad-blue {
        background: linear-gradient(135deg, #4318FF 0%, #6AD2FF 100%);
    }
</style>

<div class="main-content erapor-wrapper">
    <div class="p-4 sm:p-5 space-y-6 max-w-7xl mx-auto">

        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center">
                <span class="icon-badge badge-grad-blue mr-2.5 shadow-sm"><i class="fi fi-rr-edit"></i></span>
                Input & Edit Nilai Rapor (AI-Logic)
            </h1>
            <p class="text-xs text-slate-500 font-medium mt-1">
                Olah nilai akhir siswa dan hasilkan deskripsi capaian kompetensi secara otomatis berbasis AI-Logic BSKAP
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- FORM INPUT / EDIT NILAI -->
            <div class="lg:col-span-2 bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
                <form action="" method="POST" class="space-y-4">
                    <input type="hidden" name="simpan_nilai" value="1">
                    <input type="hidden" name="smt" value="<?= htmlspecialchars($smt_default) ?>">
                    <input type="hidden" name="tp_tahun" value="<?= htmlspecialchars($thn_default) ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Siswa (Aktif) <span class="text-rose-500">*</span></label>
                            <select name="id_siswa" id="selectSiswa" onchange="checkExistingGrade()" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium focus:ring-2 focus:ring-teal-500 outline-none">
                                <option value="">-- Pilih Siswa --</option>
                                <?php foreach ($siswa_list as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama']) ?> (<?= htmlspecialchars($s['nama_kelas'] ?? 'Siswa') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Mata Pelajaran <span class="text-rose-500">*</span></label>
                            <select name="id_mapel" id="selectMapel" onchange="onMapelChange()" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium focus:ring-2 focus:ring-teal-500 outline-none">
                                <option value="">-- Pilih Mapel --</option>
                                <?php foreach ($mapel_list as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama_mapel']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nilai Akhir Rapor (0 - 100) <span class="text-rose-500">*</span></label>
                        <input type="number" name="nilai_akhir" id="nilaiAkhir" min="0" max="100" step="0.01" placeholder="Contoh: 88" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-bold text-teal-700 focus:ring-2 focus:ring-teal-500 outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-bold text-emerald-700 mb-1">TP Optimal (Capaian Tertinggi)</label>
                            <select name="tp_highest" id="tpHighest" onchange="generateAiDescription()" class="w-full text-xs bg-emerald-50/50 border border-emerald-200 p-2.5 rounded-xl font-medium focus:ring-2 focus:ring-teal-500 outline-none">
                                <option value="">-- Pilih TP Tertinggi --</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-rose-700 mb-1">TP Perlu Bimbingan (Capaian Terendah)</label>
                            <select name="tp_lowest" id="tpLowest" onchange="generateAiDescription()" class="w-full text-xs bg-rose-50/50 border border-rose-200 p-2.5 rounded-xl font-medium focus:ring-2 focus:ring-teal-500 outline-none">
                                <option value="">-- Pilih TP Terendah --</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-xs font-bold text-slate-700">Preview Deskripsi Otomatis (BSKAP)</label>
                            <button type="button" onclick="forceGenerateAi()" class="text-[11px] text-teal-600 hover:text-teal-800 font-bold flex items-center gap-1 transition">
                                <i class="fi fi-rr-sparkles text-rose-500"></i>
                                <span>Regenerate AI</span>
                            </button>
                        </div>
                        <textarea name="deskripsi" id="txtDeskripsi" rows="4" required class="w-full text-xs bg-slate-50 border border-slate-200 p-3 rounded-xl font-medium text-slate-700 focus:ring-2 focus:ring-teal-500 outline-none leading-relaxed" placeholder="Pilih Mapel & TP di atas..."></textarea>
                    </div>

                    <button type="submit" class="w-full py-3 bg-[#0d9488] text-white font-bold text-xs rounded-xl shadow-lg shadow-teal-600/30 hover:bg-teal-700 transition">
                        Simpan Perubahan Nilai & Deskripsi
                    </button>
                </form>
            </div>

            <!-- RIWAYAT NILAI TERSIMPAN DENGAN TOMBOL EDIT -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                <h3 class="font-extrabold text-slate-800 text-sm">Entri Nilai Tersimpan</h3>
                <div class="space-y-3 max-h-[500px] overflow-y-auto pr-1">
                    <?php if (mysqli_num_rows($q_nilai_saved) > 0): ?>
                        <?php while ($gn = mysqli_fetch_assoc($q_nilai_saved)): ?>
                            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/60 space-y-2 hover:border-teal-300 transition">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-xs"><?= htmlspecialchars($gn['nama_siswa']) ?></h4>
                                        <p class="text-[10px] text-teal-700 font-semibold"><?= htmlspecialchars($gn['nama_mapel']) ?></p>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xs font-black text-teal-600 bg-teal-100/70 px-2.5 py-0.5 rounded-lg">
                                            <?= number_format($gn['nilai_akhir'], 0) ?>
                                        </span>
                                        <button type="button" onclick='loadToForm(<?= json_encode($gn) ?>)' class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 flex items-center justify-center transition" title="Edit Nilai">
                                            <i class="fi fi-rr-edit text-[10px]"></i>
                                        </button>
                                        <button type="button" onclick="confirmDeleteNilai(<?= $gn['id'] ?>)" class="w-6 h-6 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 flex items-center justify-center transition" title="Hapus Nilai">
                                            <i class="fi fi-rr-trash text-[10px]"></i>
                                        </button>
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-600 leading-snug line-clamp-2">
                                    <?= htmlspecialchars($gn['deskripsi_capaian']) ?>
                                </p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-xs text-slate-400 text-center py-8 italic border border-dashed border-slate-200 rounded-2xl">
                            Belum ada entri nilai yang tersimpan.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const rawTpData = <?= json_encode($tp_list) ?>;

    function onMapelChange() {
        filterTpOptions();
        checkExistingGrade();
    }

    function filterTpOptions() {
        const mapelId = String($('#selectMapel').val());
        const $tpHighest = $('#tpHighest');
        const $tpLowest = $('#tpLowest');

        $tpHighest.empty().append('<option value="">-- Pilih TP Tertinggi --</option>');
        $tpLowest.empty().append('<option value="">-- Pilih TP Terendah --</option>');

        if (!mapelId) return;

        const filtered = rawTpData.filter(t => String(t.id_mapel) === mapelId);

        if (filtered.length === 0) {
            $tpHighest.append('<option value="" disabled>Belum ada data TP di Mapel ini</option>');
            $tpLowest.append('<option value="" disabled>Belum ada data TP di Mapel ini</option>');
            return;
        }

        filtered.forEach(tp => {
            const shortDesc = tp.deskripsi_tp.length > 50 ? tp.deskripsi_tp.substring(0, 50) + '...' : tp.deskripsi_tp;
            const optHtml = `<option value="${tp.id}">${tp.kode_tp} - ${shortDesc}</option>`;
            $tpHighest.append(optHtml);
            $tpLowest.append(optHtml);
        });
    }

    function generateAiDescription() {
        const mapelId = String($('#selectMapel').val());
        const highestId = String($('#tpHighest').val());
        const lowestId = String($('#tpLowest').val());

        if (!mapelId) return;

        let highestObj = rawTpData.find(t => String(t.id) === highestId);
        let lowestObj = rawTpData.find(t => String(t.id) === lowestId);

        let resultText = "";

        if (highestObj && highestObj.deskripsi_tp) {
            let descH = highestObj.deskripsi_tp.trim();
            descH = descH.charAt(0).toLowerCase() + descH.slice(1);
            resultText += `Menunjukkan penguasaan yang sangat baik dalam ${descH}. `;
        }

        if (lowestObj && lowestObj.deskripsi_tp && String(lowestObj.id) !== highestId) {
            let descL = lowestObj.deskripsi_tp.trim();
            descL = descL.charAt(0).toLowerCase() + descL.slice(1);
            resultText += `Perlu peningkatan dan bimbingan lebih lanjut dalam ${descL}.`;
        } else if (highestObj) {
            resultText += `Telah mencapai seluruh kriteria capaian pembelajaran dengan memuaskan.`;
        }

        if (resultText.trim() !== "") {
            $('#txtDeskripsi').val(resultText.trim());
        }
    }

    function forceGenerateAi() {
        const mapelId = String($('#selectMapel').val());
        if (!mapelId) {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Mapel',
                text: 'Pilih Mata Pelajaran terlebih dahulu!'
            });
            return;
        }

        const filtered = rawTpData.filter(t => String(t.id_mapel) === mapelId);
        if (filtered.length === 0) {
            Swal.fire({
                icon: 'error',
                title: 'TP Kosong',
                text: 'Belum ada Tujuan Pembelajaran yang diinputkan untuk Mapel ini!'
            });
            return;
        }

        if (!$('#tpHighest').val() && filtered[0]) {
            $('#tpHighest').val(filtered[0].id);
        }

        if (!$('#tpLowest').val()) {
            if (filtered.length > 1) {
                $('#tpLowest').val(filtered[1].id);
            } else if (filtered[0]) {
                $('#tpLowest').val(filtered[0].id);
            }
        }

        generateAiDescription();
    }

    function loadToForm(data) {
        if (!data) return;

        $('#selectSiswa').val(String(data.id_siswa));
        $('#selectMapel').val(String(data.id_mapel));

        filterTpOptions();

        $('#nilaiAkhir').val(data.nilai_akhir);

        if (data.tp_tertinggi_id) {
            $('#tpHighest').val(String(data.tp_tertinggi_id));
        } else {
            $('#tpHighest').val('');
        }

        if (data.tp_terendah_id) {
            $('#tpLowest').val(String(data.tp_terendah_id));
        } else {
            $('#tpLowest').val('');
        }

        $('#txtDeskripsi').val(data.deskripsi_capaian || '');

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }

    function checkExistingGrade() {
        const idSiswa = $('#selectSiswa').val();
        const idMapel = $('#selectMapel').val();

        if (!idSiswa || !idMapel) return;

        $.ajax({
            url: 'erapor_input_nilai.php',
            type: 'GET',
            data: {
                ajax_get_nilai: 1,
                id_siswa: idSiswa,
                id_mapel: idMapel
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'found') {
                    const d = res.data;
                    $('#nilaiAkhir').val(d.nilai_akhir);
                    $('#tpHighest').val(d.tp_tertinggi_id ? String(d.tp_tertinggi_id) : '');
                    $('#tpLowest').val(d.tp_terendah_id ? String(d.tp_terendah_id) : '');
                    $('#txtDeskripsi').val(d.deskripsi_capaian || '');
                }
            }
        });
    }

    function confirmDeleteNilai(id) {
        Swal.fire({
            title: 'Hapus Entri Nilai?',
            text: 'Data nilai siswa ini akan terhapus dari database.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f43f5e',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'erapor_input_nilai.php?hapus_nilai=' + id;
            }
        });
    }

    <?php if (isset($_SESSION['sukses'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: '<?= $_SESSION['sukses'] ?>',
            timer: 2000,
            showConfirmButton: false
        });
    <?php unset($_SESSION['sukses']);
    endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: '<?= $_SESSION['error'] ?>'
        });
    <?php unset($_SESSION['error']);
    endif; ?>
</script>

<?php include '../../includes/footer.php'; ?>