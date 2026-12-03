<?php
session_start();

// 1. KONEKSI UTAMA
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. PROSES UPDATE SETTING SEKOLAH & ERAPOR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengaturan'])) {
    $nama_sekolah   = mysqli_real_escape_string($conn, $_POST['nama_sekolah'] ?? '');
    $npsn           = mysqli_real_escape_string($conn, $_POST['npsn'] ?? '');
    $alamat         = mysqli_real_escape_string($conn, $_POST['alamat'] ?? '');
    $telepon        = mysqli_real_escape_string($conn, $_POST['telepon'] ?? '');
    $email          = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $website        = mysqli_real_escape_string($conn, $_POST['website'] ?? '');
    $kepala_sekolah = mysqli_real_escape_string($conn, $_POST['kepala_sekolah'] ?? '');
    $nip_kepsek     = mysqli_real_escape_string($conn, $_POST['nip_kepala_sekolah'] ?? '');
    $semester       = mysqli_real_escape_string($conn, $_POST['semester'] ?? '1');
    $tahun_ajaran   = mysqli_real_escape_string($conn, $_POST['tahun_ajaran'] ?? '2026/2027');
    $kota           = mysqli_real_escape_string($conn, $_POST['kota'] ?? 'Sukabumi');
    $tanggal_rapor  = mysqli_real_escape_string($conn, $_POST['tanggal_rapor'] ?? '');

    // Cek keberadaan entri di setting_sekolah
    $q_check = mysqli_query($conn, "SELECT id FROM setting_sekolah LIMIT 1");

    if (mysqli_num_rows($q_check) > 0) {
        $q_update = "UPDATE setting_sekolah SET 
                        nama_sekolah='$nama_sekolah',
                        npsn='$npsn',
                        alamat='$alamat',
                        telepon='$telepon',
                        email='$email',
                        website='$website',
                        kepala_sekolah='$kepala_sekolah',
                        nip_kepala_sekolah='$nip_kepsek',
                        semester='$semester',
                        tahun_ajaran='$tahun_ajaran',
                        kota='$kota',
                        tanggal_rapor='$tanggal_rapor'
                    LIMIT 1";
    } else {
        $q_update = "INSERT INTO setting_sekolah (nama_sekolah, npsn, alamat, telepon, email, website, kepala_sekolah, nip_kepala_sekolah, semester, tahun_ajaran, kota, tanggal_rapor) 
                    VALUES ('$nama_sekolah', '$npsn', '$alamat', '$telepon', '$email', '$website', '$kepala_sekolah', '$nip_kepsek', '$semester', '$tahun_ajaran', '$kota', '$tanggal_rapor')";
    }

    if (mysqli_query($conn, $q_update)) {
        $_SESSION['sukses'] = "Pengaturan E-Rapor berhasil diperbarui!";
    } else {
        $_SESSION['error'] = "Gagal memperbarui pengaturan: " . mysqli_error($conn);
    }

    header("Location: erapor_pengaturan.php");
    exit();
}

// 3. AMBIL DATA SETTING TERKINI
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_set && mysqli_num_rows($query_set) > 0) ? mysqli_fetch_array($query_set) : [];

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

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

    .badge-grad-slate {
        background: linear-gradient(135deg, #475569 0%, #64748b 100%);
    }
</style>

<div class="main-content erapor-wrapper">
    <div class="p-4 sm:p-5 space-y-6 max-w-5xl mx-auto">

        <!-- HEADER TITLE -->
        <div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center">
                <span class="icon-badge badge-grad-slate mr-2.5 shadow-sm"><i class="fi fi-rr-settings flex items-center"></i></span>
                Pengaturan E-Rapor
            </h1>
            <p class="text-xs text-slate-500 font-medium mt-1">
                Kelola identitas sekolah, periode semester aktif, dan informasi tanda tangan cetak rapor
            </p>
        </div>

        <form action="" method="POST" class="space-y-6">
            <input type="hidden" name="simpan_pengaturan" value="1">

            <!-- 1. PERIODE AKADEMIK & TANGGAL CETAK -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                <h3 class="font-extrabold text-slate-800 text-sm flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <i class="fi fi-rr-calendar text-teal-600"></i>
                    <span>Periode Rapor & Cetak</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Ajaran Aktif <span class="text-rose-500">*</span></label>
                        <input type="text" name="tahun_ajaran" value="<?= htmlspecialchars($s['tahun_ajaran'] ?? '2026/2027') ?>" placeholder="misal: 2026/2027" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-bold text-teal-700 outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Semester Aktif <span class="text-rose-500">*</span></label>
                        <select name="semester" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-semibold outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="1 (Ganjil)" <?= (($s['semester'] ?? '1') === '1 (Ganjil)' || ($s['semester'] ?? '') === '1') ? 'selected' : '' ?>>1 (Ganjil)</option>
                            <option value="2 (Genap)" <?= (($s['semester'] ?? '') === '2 (Genap)' || ($s['semester'] ?? '') === '2') ? 'selected' : '' ?>>2 (Genap)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota Tempat Pembagian Rapor</label>
                        <input type="text" name="kota" value="<?= htmlspecialchars($s['kota'] ?? 'Sukabumi') ?>" placeholder="misal: Sukabumi" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Titimangsa Rapor</label>
                        <input type="text" name="tanggal_rapor" value="<?= htmlspecialchars($s['tanggal_rapor'] ?? '19 Desember 2026') ?>" placeholder="misal: 19 Desember 2026" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                </div>
            </div>

            <!-- 2. IDENTITAS SEKOLAH & KEPALA SEKOLAH -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                <h3 class="font-extrabold text-slate-800 text-sm flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <i class="fi fi-rr-building text-teal-600"></i>
                    <span>Identitas Satuan Pendidikan & Kepala Sekolah</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sekolah <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_sekolah" value="<?= htmlspecialchars($s['nama_sekolah'] ?? 'SMKS PUTRA KABANDUNGAN') ?>" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-bold text-slate-800 outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NPSN</label>
                        <input type="text" name="npsn" value="<?= htmlspecialchars($s['npsn'] ?? '20254000') ?>" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Sekolah</label>
                        <input type="text" name="alamat" value="<?= htmlspecialchars($s['alamat'] ?? 'Jl. Raya Kabandungan No. 45, Kab. Sukabumi') ?>" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Telepon / Kontak</label>
                        <input type="text" name="telepon" value="<?= htmlspecialchars($s['telepon'] ?? '(0266) 123456') ?>" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email Sekolah</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($s['email'] ?? 'info@smksputrakabandungan.sch.id') ?>" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kepala Sekolah <span class="text-rose-500">*</span></label>
                        <input type="text" name="kepala_sekolah" value="<?= htmlspecialchars($s['kepala_sekolah'] ?? 'Dr. H. Ahmad Dahlan, M.Pd.') ?>" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-bold text-slate-800 outline-none focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIP Kepala Sekolah</label>
                        <input type="text" name="nip_kepala_sekolah" value="<?= htmlspecialchars($s['nip_kepala_sekolah'] ?? '19750812 199903 1 004') ?>" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" class="px-6 py-3 bg-[#0d9488] text-white font-bold text-xs rounded-xl shadow-lg shadow-teal-600/30 hover:bg-teal-700 transition flex items-center space-x-2">
                        <i class="fi fi-rr-disk"></i>
                        <span>Simpan Pengaturan E-Rapor</span>
                    </button>
                </div>
            </div>

        </form>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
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