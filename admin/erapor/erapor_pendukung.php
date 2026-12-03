<?php
session_start();

// 1. KONEKSI UTAMA
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. AMBIL DATA SETTING SEKOLAH
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_set && mysqli_num_rows($query_set) > 0) ? mysqli_fetch_array($query_set) : [];
$nama_sekolah = $s['nama_sekolah'] ?? 'SMKS PUTRA KABANDUNGAN';
$smt_default  = $s['semester'] ?? '1';
$thn_default  = $s['tahun_ajaran'] ?? '2026/2027';

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

// 3. FITUR SIMPAN DATA PENDUKUNG WALI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pendukung'])) {
    $id_siswa     = (int)$_POST['id_siswa'];
    $catatan_p5   = mysqli_real_escape_string($conn, $_POST['catatan_p5'] ?? '');
    $catatan_wali = mysqli_real_escape_string($conn, $_POST['catatan_wali'] ?? '');
    $sakit        = (int)($_POST['sakit'] ?? 0);
    $izin         = (int)($_POST['izin'] ?? 0);
    $alpa         = (int)($_POST['alpa'] ?? 0);
    $smt          = mysqli_real_escape_string($conn, $_POST['smt'] ?? $smt_default);
    $tp_tahun     = mysqli_real_escape_string($conn, $_POST['tp_tahun'] ?? $thn_default);

    // Olah Data Ekstrakurikuler (Format JSON Array)
    $ekstra_data = [];
    if (isset($_POST['ekstra_nama']) && is_array($_POST['ekstra_nama'])) {
        foreach ($_POST['ekstra_nama'] as $idx => $nama_ex) {
            $nama_ex = trim($nama_ex);
            if (!empty($nama_ex)) {
                $ekstra_data[] = [
                    'nama' => $nama_ex,
                    'predikat' => $_POST['ekstra_predikat'][$idx] ?? 'Baik',
                    'keterangan' => $_POST['ekstra_ket'][$idx] ?? ''
                ];
            }
        }
    }
    $ekstra_json = mysqli_real_escape_string($conn, json_encode($ekstra_data));

    // Ambil id_kelas siswa
    $q_k = mysqli_query($conn, "SELECT id_kelas FROM siswa WHERE id='$id_siswa' LIMIT 1");
    $d_k = ($q_k && $rk = mysqli_fetch_assoc($q_k)) ? $rk['id_kelas'] : 'NULL';
    $id_kelas_val = (!empty($d_k) && $d_k !== 'NULL') ? (int)$d_k : "NULL";

    // Cek keberadaan data pendukung
    $q_check = mysqli_query($conn, "SELECT id FROM erapor_pendukung WHERE id_siswa='$id_siswa'");

    if (mysqli_num_rows($q_check) > 0) {
        $q_save = "UPDATE erapor_pendukung 
                   SET id_kelas=$id_kelas_val, 
                       sakit='$sakit', 
                       izin='$izin', 
                       alpa='$alpa', 
                       catatan_wali='$catatan_wali', 
                       ekstrakurikuler='$ekstra_json', 
                       projek_p5='$catatan_p5', 
                       smt='$smt', 
                       tp_tahun='$tp_tahun' 
                   WHERE id_siswa='$id_siswa'";
    } else {
        $q_save = "INSERT INTO erapor_pendukung (id_siswa, id_kelas, sakit, izin, alpa, catatan_wali, ekstrakurikuler, projek_p5, smt, tp_tahun) 
                   VALUES ('$id_siswa', $id_kelas_val, '$sakit', '$izin', '$alpa', '$catatan_wali', '$ekstra_json', '$catatan_p5', '$smt', '$tp_tahun')";
    }

    if (mysqli_query($conn, $q_save)) {
        $_SESSION['sukses'] = "Data pendukung wali kelas berhasil disimpan!";
    } else {
        $_SESSION['error'] = "Gagal menyimpan data: " . mysqli_error($conn);
    }

    header("Location: erapor_pendukung.php?siswa=" . $id_siswa);
    exit();
}

// 4. AMBIL MASTER DATA SISWA (KHUSUS SISWA AKTIF)
$q_siswa_sql = "SELECT s.id, s.nama, s.nisn, k.nama_kelas 
                FROM siswa s 
                LEFT JOIN kelas k ON s.id_kelas = k.id_kelas ";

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

// Siswa Terpilih (Target Select)
$selected_siswa_id = isset($_GET['siswa']) ? (int)$_GET['siswa'] : ($siswa_list[0]['id'] ?? 0);

// Ambil Data Pendukung Siswa Terpilih jika ada
$d_pendukung = [
    'sakit' => 0,
    'izin' => 0,
    'alpa' => 0,
    'catatan_wali' => '',
    'projek_p5' => '',
    'ekstrakurikuler' => '[]'
];

if ($selected_siswa_id > 0) {
    $q_pd = mysqli_query($conn, "SELECT * FROM erapor_pendukung WHERE id_siswa='$selected_siswa_id' LIMIT 1");
    if ($q_pd && mysqli_num_rows($q_pd) > 0) {
        $d_pendukung = mysqli_fetch_assoc($q_pd);
    }
}

$ekstra_array = json_decode($d_pendukung['ekstrakurikuler'] ?? '[]', true);
if (!is_array($ekstra_array)) {
    $ekstra_array = [];
}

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

    .badge-grad-teal {
        background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
    }
</style>

<div class="main-content erapor-wrapper">
    <div class="p-4 sm:p-5 space-y-6 max-w-7xl mx-auto">

        <!-- HEADER TITLE -->
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center">
                <span class="icon-badge badge-grad-teal mr-2.5 shadow-sm"><i class="fi fi-rr-document"></i></span>
                Data Pendukung Wali Kelas
            </h1>
            <p class="text-xs text-slate-500 font-medium mt-1">
                Input catatan Projek P5, ekstrakurikuler, presensi kehadiran, dan catatan perkembangan siswa
            </p>
        </div>

        <!-- SELECTOR SISWA TARGET -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 flex items-center space-x-3 shadow-xs">
            <span class="text-xs font-bold text-slate-500 pl-2">Pilih Siswa Target:</span>
            <select id="selectSiswaTarget" onchange="window.location.href='erapor_pendukung.php?siswa=' + this.value" class="text-xs font-bold bg-slate-100 border border-slate-200 px-3 py-2 rounded-xl outline-none focus:ring-2 focus:ring-teal-500 max-w-md">
                <?php foreach ($siswa_list as $st): ?>
                    <option value="<?= $st['id'] ?>" <?= ($selected_siswa_id == $st['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($st['nama']) ?> (<?= htmlspecialchars($st['nama_kelas'] ?? 'Siswa') ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- FORM DATA PENDUKUNG -->
        <form action="" method="POST" class="space-y-6">
            <input type="hidden" name="simpan_pendukung" value="1">
            <input type="hidden" name="id_siswa" value="<?= $selected_siswa_id ?>">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- KIRI: P5 & CATATAN WALI KELAS -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
                    <h3 class="font-extrabold text-slate-800 text-sm flex items-center space-x-2">
                        <i class="fi fi-rr-award text-teal-600"></i>
                        <span>Projek Penguatan Profil Pelajar Pancasila (P5)</span>
                    </h3>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Capaian Kokurikuler / P5</label>
                        <textarea name="catatan_p5" rows="4" class="w-full text-xs bg-slate-50 border border-slate-200 p-3 rounded-xl font-medium text-slate-700 outline-none focus:ring-2 focus:ring-teal-500 leading-relaxed" placeholder="Contoh: Aktif berpartisipasi dalam Projek Penguatan Profil Pelajar Pancasila (P5) tema Kewirausahaan..."><?= htmlspecialchars($d_pendukung['projek_p5'] ?? '') ?></textarea>
                    </div>

                    <h3 class="font-extrabold text-slate-800 text-sm flex items-center space-x-2 pt-3 border-t border-slate-100">
                        <i class="fi fi-rr-edit text-teal-600"></i>
                        <span>Catatan Wali Kelas</span>
                    </h3>
                    <div>
                        <textarea name="catatan_wali" rows="4" class="w-full text-xs bg-slate-50 border border-slate-200 p-3 rounded-xl font-medium text-slate-700 outline-none focus:ring-2 focus:ring-teal-500 leading-relaxed" placeholder="Contoh: Ananda menunjukkan prestasi akademik yang membanggakan. Pertahankan kerja keras belajarmu!"><?= htmlspecialchars($d_pendukung['catatan_wali'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- KANAN: PRESENSI KEHADIRAN & EKSTRAKURIKULER -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-5 flex flex-col justify-between">
                    <div class="space-y-4">
                        <h3 class="font-extrabold text-slate-800 text-sm flex items-center space-x-2">
                            <i class="fi fi-rr-user-check text-teal-600"></i>
                            <span>Presensi Kehadiran</span>
                        </h3>
                        <div class="grid grid-cols-3 gap-3">
                            <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200/80 text-center">
                                <span class="text-xs font-bold text-slate-500 block mb-1">Sakit (Hari)</span>
                                <input type="number" name="sakit" min="0" value="<?= (int)($d_pendukung['sakit'] ?? 0) ?>" class="w-full text-center font-bold text-teal-700 bg-white border border-slate-200 rounded-lg p-1.5 text-xs outline-none focus:ring-2 focus:ring-teal-500">
                            </div>
                            <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200/80 text-center">
                                <span class="text-xs font-bold text-slate-500 block mb-1">Izin (Hari)</span>
                                <input type="number" name="izin" min="0" value="<?= (int)($d_pendukung['izin'] ?? 0) ?>" class="w-full text-center font-bold text-teal-700 bg-white border border-slate-200 rounded-lg p-1.5 text-xs outline-none focus:ring-2 focus:ring-teal-500">
                            </div>
                            <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200/80 text-center">
                                <span class="text-xs font-bold text-slate-500 block mb-1">Tanpa Ket.</span>
                                <input type="number" name="alpa" min="0" value="<?= (int)($d_pendukung['alpa'] ?? 0) ?>" class="w-full text-center font-bold text-teal-700 bg-white border border-slate-200 rounded-lg p-1.5 text-xs outline-none focus:ring-2 focus:ring-teal-500">
                            </div>
                        </div>

                        <!-- EKSTRAKURIKULER CONTAINER -->
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                            <h3 class="font-extrabold text-slate-800 text-sm flex items-center space-x-2">
                                <i class="fi fi-rr-book-alt text-teal-600"></i>
                                <span>Kegiatan Ekstrakurikuler</span>
                            </h3>
                            <button type="button" onclick="addEkstraRow()" class="px-3 py-1 bg-teal-50 text-teal-700 font-bold text-[11px] rounded-lg border border-teal-200 hover:bg-teal-100 transition flex items-center gap-1">
                                <i class="fi fi-rr-plus"></i> Tambah Ekstra
                            </button>
                        </div>

                        <div id="ekstraContainer" class="space-y-3">
                            <?php if (!empty($ekstra_array)): ?>
                                <?php foreach ($ekstra_array as $ex): ?>
                                    <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 space-y-2 ekstra-item">
                                        <div class="flex items-center space-x-2">
                                            <input type="text" name="ekstra_nama[]" value="<?= htmlspecialchars($ex['nama'] ?? '') ?>" placeholder="Nama Ekstrakurikuler (misal: Pramuka)" class="w-2/3 text-xs bg-white border border-slate-200 p-2 rounded-xl font-bold text-slate-800 outline-none">
                                            <select name="ekstra_predikat[]" class="w-1/3 text-xs bg-white border border-slate-200 p-2 rounded-xl font-semibold outline-none">
                                                <option value="Sangat Baik" <?= (($ex['predikat'] ?? '') === 'Sangat Baik') ? 'selected' : '' ?>>Sangat Baik</option>
                                                <option value="Baik" <?= (($ex['predikat'] ?? '') === 'Baik') ? 'selected' : '' ?>>Baik</option>
                                                <option value="Cukup" <?= (($ex['predikat'] ?? '') === 'Cukup') ? 'selected' : '' ?>>Cukup</option>
                                            </select>
                                            <button type="button" onclick="$(this).closest('.ekstra-item').remove()" class="text-rose-500 p-1 hover:text-rose-700">
                                                <i class="fi fi-rr-trash"></i>
                                            </button>
                                        </div>
                                        <input type="text" name="ekstra_ket[]" value="<?= htmlspecialchars($ex['keterangan'] ?? '') ?>" placeholder="Keterangan singkat..." class="w-full text-xs bg-white border border-slate-200 p-2 rounded-xl font-medium outline-none">
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 space-y-2 ekstra-item">
                                    <div class="flex items-center space-x-2">
                                        <input type="text" name="ekstra_nama[]" placeholder="Nama Ekstrakurikuler (misal: Pramuka)" class="w-2/3 text-xs bg-white border border-slate-200 p-2 rounded-xl font-bold text-slate-800 outline-none">
                                        <select name="ekstra_predikat[]" class="w-1/3 text-xs bg-white border border-slate-200 p-2 rounded-xl font-semibold outline-none">
                                            <option value="Sangat Baik">Sangat Baik</option>
                                            <option value="Baik" selected>Baik</option>
                                            <option value="Cukup">Cukup</option>
                                        </select>
                                        <button type="button" onclick="$(this).closest('.ekstra-item').remove()" class="text-rose-500 p-1 hover:text-rose-700">
                                            <i class="fi fi-rr-trash"></i>
                                        </button>
                                    </div>
                                    <input type="text" name="ekstra_ket[]" placeholder="Keterangan singkat..." class="w-full text-xs bg-white border border-slate-200 p-2 rounded-xl font-medium outline-none">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 bg-[#0d9488] text-white font-bold text-xs rounded-xl shadow-lg shadow-teal-600/30 hover:bg-teal-700 transition mt-4">
                        Simpan Data Pendukung Wali Kelas
                    </button>
                </div>

            </div>
        </form>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function addEkstraRow() {
        const itemHtml = `
            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200/70 space-y-2 ekstra-item">
                <div class="flex items-center space-x-2">
                    <input type="text" name="ekstra_nama[]" placeholder="Nama Ekstrakurikuler (misal: Paskibra)" class="w-2/3 text-xs bg-white border border-slate-200 p-2 rounded-xl font-bold text-slate-800 outline-none">
                    <select name="ekstra_predikat[]" class="w-1/3 text-xs bg-white border border-slate-200 p-2 rounded-xl font-semibold outline-none">
                        <option value="Sangat Baik">Sangat Baik</option>
                        <option value="Baik" selected>Baik</option>
                        <option value="Cukup">Cukup</option>
                    </select>
                    <button type="button" onclick="$(this).closest('.ekstra-item').remove()" class="text-rose-500 p-1 hover:text-rose-700">
                        <i class="fi fi-rr-trash"></i>
                    </button>
                </div>
                <input type="text" name="ekstra_ket[]" placeholder="Keterangan singkat..." class="w-full text-xs bg-white border border-slate-200 p-2 rounded-xl font-medium outline-none">
            </div>
        `;
        $('#ekstraContainer').append(itemHtml);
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