<?php
session_start();

// 1. KONEKSI UTAMA
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. SETTING SEKOLAH & IDENTITAS KOP
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_set && mysqli_num_rows($query_set) > 0) ? mysqli_fetch_array($query_set) : [];

$nama_sekolah   = $s['nama_sekolah'] ?? 'SMKS PUTRA KABANDUNGAN';
$npsn           = $s['npsn'] ?? '20254000';
$alamat_sekolah = $s['alamat'] ?? 'Jl. Raya Kabandungan No. 45, Kab. Sukabumi';
$telepon        = $s['telepon'] ?? '(0266) 123456';
$email          = $s['email'] ?? 'info@smksputrakabandungan.sch.id';
$website        = $s['website'] ?? 'www.smksputrakabandungan.sch.id';
$kepala_sekolah = $s['kepala_sekolah'] ?? 'Dr. H. Ahmad Dahlan, M.Pd.';
$nip_kepsek     = $s['nip_kepala_sekolah'] ?? '19750812 199903 1 004';
$smt_default    = $s['semester'] ?? '1 (Ganjil)';
$thn_default    = $s['tahun_ajaran'] ?? '2026/2027';
$kota_cetak     = $s['kota'] ?? 'Sukabumi';
$tanggal_rapor  = $s['tanggal_rapor'] ?? '19 Desember 2026';

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

// 3. AMBIL LIST SISWA AKTIF DENGAN KELAS
$q_siswa_sql = "SELECT s.id, s.nama, s.nisn, s.nis, s.id_kelas, k.nama_kelas, k.wali_kelas 
                FROM siswa s 
                LEFT JOIN kelas k ON s.id_kelas = k.id_kelas ";

$check_col = mysqli_query($conn, "SHOW COLUMNS FROM siswa LIKE 'status'");
if ($check_col && mysqli_num_rows($check_col) > 0) {
    $q_siswa_sql .= " WHERE LOWER(s.status) = 'aktif' ";
}
$q_siswa_sql .= " ORDER BY s.nama ASC";

$res_siswa = mysqli_query($conn, $q_siswa_sql);
$siswa_list = [];
while ($row = mysqli_fetch_assoc($res_siswa)) {
    $siswa_list[] = $row;
}

// Target Siswa Terpilih
$selected_siswa_id = isset($_GET['siswa']) ? (int)$_GET['siswa'] : ($siswa_list[0]['id'] ?? 0);

// Ambil Detail Siswa Aktif
$siswa_detail = null;
foreach ($siswa_list as $st) {
    if ((int)$st['id'] === $selected_siswa_id) {
        $siswa_detail = $st;
        break;
    }
}
if (!$siswa_detail && !empty($siswa_list)) {
    $siswa_detail = $siswa_list[0];
    $selected_siswa_id = (int)$siswa_detail['id'];
}

// 4. AMBIL MAPEL YANG HANYA DIIKUTI/DIINPUT NILAINYA OLEH SISWA TERSEBUT (JOIN DENGAN ERAPOR_NILAI)
$q_nilai_mapel = mysqli_query($conn, "
    SELECT n.*, m.nama_mapel, m.kode_mapel 
    FROM erapor_nilai n 
    JOIN mapel m ON n.id_mapel = m.id 
    WHERE n.id_siswa = '$selected_siswa_id' 
    ORDER BY m.nama_mapel ASC
");

$nilai_siswa_list = [];
if ($q_nilai_mapel && mysqli_num_rows($q_nilai_mapel) > 0) {
    while ($row_n = mysqli_fetch_assoc($q_nilai_mapel)) {
        $nilai_siswa_list[] = $row_n;
    }
}

// 5. AMBIL DATA PENDUKUNG SISWA TERPILIH (P5, PRESENSI, EKSTRA, WALI KELAS)
$d_pendukung = [
    'sakit' => 0,
    'izin' => 0,
    'alpa' => 0,
    'catatan_wali' => 'Tingkatkan terus prestasi dan kebiasaan positif di sekolah.',
    'projek_p5' => 'Belum ada data kokurikuler / P5 yang diinputkan.',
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

    @media print {
        body * {
            visibility: hidden;
        }

        .printable-area,
        .printable-area * {
            visibility: visible;
        }

        .printable-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            background: #ffffff !important;
        }

        .no-print {
            display: none !important;
        }
    }
</style>

<div class="main-content erapor-wrapper">
    <div class="p-4 sm:p-5 space-y-6 max-w-5xl mx-auto">

        <!-- HEADER ACTION BAR (NO PRINT) -->
        <div class="no-print flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm gap-4">
            <div class="flex items-center space-x-3">
                <span class="text-xs font-bold text-slate-600">Pilih Siswa:</span>
                <select id="selectSiswaPrint" onchange="window.location.href='erapor_cetak.php?siswa=' + this.value" class="text-xs font-bold bg-slate-100 border border-slate-200 px-3 py-2 rounded-xl outline-none focus:ring-2 focus:ring-teal-500">
                    <?php foreach ($siswa_list as $st): ?>
                        <option value="<?= $st['id'] ?>" <?= ($selected_siswa_id == $st['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($st['nama']) ?> (<?= htmlspecialchars($st['nama_kelas'] ?? 'Siswa') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button onclick="window.print()" class="px-5 py-2.5 bg-[#0d9488] text-white font-bold text-xs rounded-xl shadow-lg shadow-teal-600/30 hover:bg-teal-700 transition flex items-center space-x-2">
                <i class="fi fi-rr-print"></i>
                <span>Cetak / Download Rapor (PDF)</span>
            </button>
        </div>

        <!-- PRINTABLE OFFICIAL RAPOR DOCUMENT -->
        <div class="bg-white p-8 md:p-12 rounded-3xl border border-slate-200 shadow-xl text-slate-900 printable-area font-serif text-xs leading-normal">

            <!-- KOP SURAT SEKOLAH -->
            <div class="text-center border-b-4 border-double border-slate-900 pb-3 mb-6">
                <h2 class="text-lg font-bold uppercase tracking-wider text-slate-900"><?= htmlspecialchars($nama_sekolah) ?></h2>
                <p class="text-[11px] font-sans text-slate-700 mt-0.5">
                    <?= htmlspecialchars($alamat_sekolah) ?> | Telp: <?= htmlspecialchars($telepon) ?>
                </p>
                <p class="text-[10px] font-sans text-slate-600">
                    Email: <?= htmlspecialchars($email) ?> | Website: <?= htmlspecialchars($website) ?>
                </p>
            </div>

            <!-- JUDUL DOKUMEN -->
            <div class="text-center mb-6">
                <h3 class="text-sm font-bold uppercase tracking-widest text-slate-900">LAPORAN HASIL BELAJAR (RAPOR)</h3>
                <p class="text-xs font-semibold font-sans text-slate-700">KURIKULUM MERDEKA</p>
            </div>

            <!-- INFORMASI PROFILE SISWA GRID -->
            <div class="grid grid-cols-2 gap-x-8 gap-y-1.5 mb-6 font-sans text-xs">
                <div>
                    <div class="flex">
                        <span class="w-32 font-medium text-slate-600">Nama Siswa</span>
                        <span class="font-bold text-slate-900">: <?= htmlspecialchars($siswa_detail['nama'] ?? '-') ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-medium text-slate-600">NIS / NISN</span>
                        <span class="text-slate-900">: <?= htmlspecialchars($siswa_detail['nis'] ?? '-') ?> / <?= htmlspecialchars($siswa_detail['nisn'] ?? '-') ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-medium text-slate-600">Sekolah</span>
                        <span class="text-slate-900">: <?= htmlspecialchars($nama_sekolah) ?></span>
                    </div>
                </div>
                <div>
                    <div class="flex">
                        <span class="w-32 font-medium text-slate-600">Kelas / Fase</span>
                        <span class="text-slate-900">: <?= htmlspecialchars($siswa_detail['nama_kelas'] ?? 'Fase E') ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-medium text-slate-600">Semester</span>
                        <span class="text-slate-900">: Sem <?= htmlspecialchars($smt_default) ?></span>
                    </div>
                    <div class="flex">
                        <span class="w-32 font-medium text-slate-600">Tahun Ajaran</span>
                        <span class="text-slate-900">: <?= htmlspecialchars($thn_default) ?></span>
                    </div>
                </div>
            </div>

            <!-- TABEL A: NILAI AKADEMIK & CAPAIAN KOMPETENSI (HANYA MAPEL TERDAPAT NILAI) -->
            <div class="mb-6 font-sans">
                <h4 class="font-bold mb-2 text-xs uppercase tracking-wider text-slate-900">A. NILAI AKADEMIK & CAPAIAN KOMPETENSI</h4>
                <table class="w-full border-collapse border border-slate-900 text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-slate-900 font-bold">
                            <th class="border border-slate-900 p-2 text-center w-8">No</th>
                            <th class="border border-slate-900 p-2 text-left w-48">Mata Pelajaran</th>
                            <th class="border border-slate-900 p-2 text-center w-16">Nilai Akhir</th>
                            <th class="border border-slate-900 p-2 text-left">Capaian Kompetensi / Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($nilai_siswa_list)): ?>
                            <?php foreach ($nilai_siswa_list as $idx => $ns): ?>
                                <tr>
                                    <td class="border border-slate-900 p-2 text-center font-medium"><?= $idx + 1 ?></td>
                                    <td class="border border-slate-900 p-2 font-semibold text-slate-900"><?= htmlspecialchars($ns['nama_mapel']) ?></td>
                                    <td class="border border-slate-900 p-2 text-center font-bold text-sm text-slate-900"><?= number_format($ns['nilai_akhir'], 0) ?></td>
                                    <td class="border border-slate-900 p-2 text-[11px] leading-relaxed font-normal text-slate-800 text-justify"><?= htmlspecialchars($ns['deskripsi_capaian']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="border border-slate-900 p-4 text-center italic text-slate-500">
                                    Belum ada entri nilai mata pelajaran yang diinputkan untuk siswa ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- SEKSI B: PROJEK PENGUATAN PROFIL PELAJAR PANCASILA (P5) -->
            <div class="mb-6 font-sans text-xs">
                <h4 class="font-bold mb-2 uppercase tracking-wider text-slate-900">B. PROJEK PENGUATAN PROFIL PELAJAR PANCASILA (P5)</h4>
                <div class="border border-slate-900 p-3 bg-slate-50/50 leading-relaxed text-[11px] text-slate-800 text-justify">
                    <?= htmlspecialchars($d_pendukung['projek_p5'] ?? 'Belum ada catatan P5.') ?>
                </div>
            </div>

            <!-- SEKSI C & D: EKSTRAKURIKULER & KETIDAKHADIRAN -->
            <div class="grid grid-cols-3 gap-4 mb-6 font-sans text-xs">
                <div class="col-span-2">
                    <h4 class="font-bold mb-2 uppercase tracking-wider text-slate-900">C. EKSTRAKURIKULER</h4>
                    <table class="w-full border-collapse border border-slate-900">
                        <thead>
                            <tr class="bg-slate-100 font-bold text-slate-900">
                                <th class="border border-slate-900 p-1.5 text-center w-8">No</th>
                                <th class="border border-slate-900 p-1.5 text-left">Kegiatan</th>
                                <th class="border border-slate-900 p-1.5 text-center w-24">Predikat</th>
                                <th class="border border-slate-900 p-1.5 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($ekstra_array)): ?>
                                <?php foreach ($ekstra_array as $i => $ex): ?>
                                    <tr>
                                        <td class="border border-slate-900 p-1.5 text-center"><?= $i + 1 ?></td>
                                        <td class="border border-slate-900 p-1.5 font-medium"><?= htmlspecialchars($ex['nama'] ?? '-') ?></td>
                                        <td class="border border-slate-900 p-1.5 text-center font-bold"><?= htmlspecialchars($ex['predikat'] ?? '-') ?></td>
                                        <td class="border border-slate-900 p-1.5 text-[11px] text-justify"><?= htmlspecialchars($ex['keterangan'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="border border-slate-900 p-2 text-center italic text-slate-400">Tidak mengikuti kegiatan ekstrakurikuler.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div>
                    <h4 class="font-bold mb-2 uppercase tracking-wider text-slate-900">D. KETIDAKHADIRAN</h4>
                    <table class="w-full border-collapse border border-slate-900">
                        <tbody>
                            <tr>
                                <td class="border border-slate-900 p-1.5 font-medium">Sakit</td>
                                <td class="border border-slate-900 p-1.5 text-center font-bold"><?= (int)($d_pendukung['sakit'] ?? 0) ?> hari</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-900 p-1.5 font-medium">Izin</td>
                                <td class="border border-slate-900 p-1.5 text-center font-bold"><?= (int)($d_pendukung['izin'] ?? 0) ?> hari</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-900 p-1.5 font-medium">Tanpa Keterangan</td>
                                <td class="border border-slate-900 p-1.5 text-center font-bold"><?= (int)($d_pendukung['alpa'] ?? 0) ?> hari</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SEKSI E: CATATAN WALI KELAS -->
            <div class="mb-8 font-sans text-xs">
                <h4 class="font-bold mb-2 uppercase tracking-wider text-slate-900">E. CATATAN WALI KELAS</h4>
                <div class="border border-slate-900 p-3 italic text-[11px] text-slate-800 text-justify">
                    "<?= htmlspecialchars($d_pendukung['catatan_wali'] ?? 'Tingkatkan terus semangat belajar!') ?>"
                </div>
            </div>

            <!-- LEMBAR TANDA TANGAN RESMI -->
            <div class="grid grid-cols-3 gap-4 text-center font-sans text-xs mt-12 pt-4 leading-relaxed">
                <div>
                    <p>Mengetahui,</p>
                    <p class="mb-16">Orang Tua / Wali Siswa</p>
                    <p class="font-bold border-b border-slate-900 inline-block px-8">...................................</p>
                </div>
                <div>
                    <p><?= htmlspecialchars($kota_cetak) ?>, <?= htmlspecialchars($tanggal_rapor) ?></p>
                    <p class="mb-16">Wali Kelas</p>
                    <p class="font-bold underline text-slate-900"><?= htmlspecialchars($siswa_detail['wali_kelas'] ?? 'Wali Kelas') ?></p>
                </div>
                <div>
                    <p>Mengetahui,</p>
                    <p class="mb-16">Kepala Sekolah</p>
                    <p class="font-bold underline text-slate-900"><?= htmlspecialchars($kepala_sekolah) ?></p>
                    <p class="text-[10px] text-slate-600">NIP. <?= htmlspecialchars($nip_kepsek) ?></p>
                </div>
            </div>

        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>