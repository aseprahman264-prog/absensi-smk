<?php

/**
 * Hasil & Rekapitulasi Nilai LJK Digital (Dark Indigo & Amber Theme - 100% Real MySQL)
 * File: admin/ljk/ljk_rekap.php
 */

// 1. KONEKSI & GLOBAL DATA (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';
require_once '../../includes/global_data.php';

/** @var mysqli $conn */

// Cek autentikasi user/admin
if (!isset($_SESSION['id_user'])) {
    header("Location: " . $base_url . "login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

// 2. QUERY METRIK DARI DATABASE REAL `ljk_hasil`

// Total LJK Terkoreksi
$q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM ljk_hasil");
$total_terkoreksi = ($q_total && $d = mysqli_fetch_assoc($q_total)) ? (int)$d['total'] : 0;

// Rata-rata & Nilai Tertinggi
$q_stats = mysqli_query($conn, "SELECT AVG(nilai) as avg_n, MAX(nilai) as max_n FROM ljk_hasil");
$stats = ($q_stats && $d = mysqli_fetch_assoc($q_stats)) ? $d : [];

$avg_nilai = ($stats['avg_n'] !== null) ? number_format((float)$stats['avg_n'], 1) : '0.0';
$max_nilai = ($stats['max_n'] !== null) ? number_format((float)$stats['max_n'], 1) : '0.0';

// Ketuntasan (Batas KKM = 75)
$q_tuntas = mysqli_query($conn, "SELECT COUNT(*) as total FROM ljk_hasil WHERE nilai >= 75");
$total_tuntas = ($q_tuntas && $d = mysqli_fetch_assoc($q_tuntas)) ? (int)$d['total'] : 0;
$total_belum = $total_terkoreksi - $total_tuntas;
$persen_tuntas = ($total_terkoreksi > 0) ? round(($total_tuntas / $total_terkoreksi) * 100, 1) : 0;

// Nama Siswa Peraih Nilai Tertinggi
$siswa_top = "-";
if ($stats['max_n'] !== null) {
    $q_top = mysqli_query($conn, "SELECT s.nama, k.nama_kelas FROM ljk_hasil h JOIN siswa s ON h.nisn = s.nisn OR h.nisn = s.nis LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE h.nilai = '{$stats['max_n']}' LIMIT 1");
    if ($q_top && $d_top = mysqli_fetch_assoc($q_top)) {
        $siswa_top = htmlspecialchars($d_top['nama']) . " (" . htmlspecialchars($d_top['nama_kelas'] ?? '-') . ")";
    }
}

// 3. QUERY TABEL DAFTAR REKAP NILAI (JOIN ljk_hasil + siswa + kelas + ujian)
$list_rekap = [];
$q_rekap = mysqli_query($conn, "
    SELECT 
        h.*, 
        s.nama as nama_siswa, 
        s.nis, 
        k.nama_kelas,
        u.judul_ujian
    FROM ljk_hasil h
    LEFT JOIN siswa s ON h.nisn = s.nisn OR h.nisn = s.nis
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
    LEFT JOIN ujian u ON h.id_ujian = u.id_ujian
    ORDER BY h.id DESC
");

if ($q_rekap && mysqli_num_rows($q_rekap) > 0) {
    while ($r = mysqli_fetch_assoc($q_rekap)) {
        $list_rekap[] = $r;
    }
}

// Data Ujian untuk Filter Dropdown
$list_ujian = [];
$q_u = mysqli_query($conn, "SELECT id_ujian, judul_ujian FROM ujian ORDER BY id_ujian DESC");
if ($q_u && mysqli_num_rows($q_u) > 0) {
    while ($ru = mysqli_fetch_assoc($q_u)) {
        $list_ujian[] = $ru;
    }
}

// 4. HEADER & SIDEBAR TEMPLATE
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- ASSETS STYLESHEET & TAILWIND -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Plus Jakarta Sans', 'sans-serif'],
                }
            }
        }
    }
</script>

<style>
    a,
    a:hover,
    a:focus,
    a:active,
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
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        background-color: #F1F5F9;
    }

    .ljk-wrapper {
        margin-top: -10px !important;
        padding-top: 5px !important;
    }

    @media print {
        .no-print {
            display: none !important;
        }

        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
    }
</style>

<!-- MAIN WRAPPER -->
<div class="main-content ljk-wrapper">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto">

        <!-- HEADER CONTROL BAR -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs no-print">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight flex items-center">
                    <span class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl mr-3 flex items-center justify-center">
                        <i class="fi fi-rr-stats text-lg"></i>
                    </span>
                    Hasil & Rekapitulasi Nilai LJK
                </h1>
                <p class="text-xs text-slate-400 font-medium mt-1">Laporan pengolahan nilai hasil koreksi LJK digital siswa</p>
            </div>

            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <button type="button" onclick="exportToExcel()" class="flex-1 sm:flex-none px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-2 shadow-xs">
                    <i class="fi fi-rr-file-excel"></i> Ekspor Excel
                </button>
                <button type="button" onclick="window.print()" class="flex-1 sm:flex-none px-4 py-2.5 bg-[#1E1B4B] hover:bg-indigo-900 text-amber-400 text-xs font-bold rounded-xl transition flex items-center justify-center gap-2 shadow-xs">
                    <i class="fi fi-rr-print"></i> Cetak Laporan
                </button>
            </div>
        </div>

        <!-- RINGKASAN METRIK CARD (REAL DATA MYSQL) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 no-print">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Total Terkoreksi</span>
                    <h3 class="text-2xl font-black text-slate-800 mt-0.5"><?= $total_terkoreksi ?> Siswa</h3>
                    <span class="text-[10px] text-emerald-600 font-bold mt-1 block">LJK Terproses</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-[#1E1B4B] flex items-center justify-center">
                    <i class="fi fi-rr-checkbox text-lg"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Rata-Rata Nilai</span>
                    <h3 class="text-2xl font-black text-slate-800 mt-0.5"><?= $avg_nilai ?></h3>
                    <span class="text-[10px] text-amber-600 font-bold mt-1 block">Batas KKM: 75</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fi fi-rr-star text-lg"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Nilai Tertinggi</span>
                    <h3 class="text-2xl font-black text-emerald-600 mt-0.5"><?= $max_nilai ?></h3>
                    <span class="text-[10px] text-slate-400 font-bold mt-1 block max-w-[130px] truncate" title="<?= $siswa_top ?>"><?= $siswa_top ?></span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fi fi-rr-trophy text-lg"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Tuntas / Belum</span>
                    <h3 class="text-2xl font-black text-slate-800 mt-0.5"><?= $total_tuntas ?> <span class="text-xs font-bold text-slate-400">/ <?= $total_belum ?></span></h3>
                    <span class="text-[10px] text-rose-500 font-bold mt-1 block"><?= $persen_tuntas ?>% Ketuntasan</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="fi fi-rr-user-check text-lg"></i>
                </div>
            </div>
        </div>

        <!-- FILTER & REKAP TABLE CARD -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-5">

            <!-- FILTER PANEL (NO PRINT) -->
            <div class="flex flex-col md:flex-row items-center justify-between gap-4 border-b border-slate-100 pb-5 no-print">
                <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Pilih Ujian</label>
                        <select id="filter_ujian" onchange="filterTable()" class="px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-600">
                            <option value="all">Semua Ujian</option>
                            <?php foreach ($list_ujian as $u): ?>
                                <option value="<?= htmlspecialchars($u['judul_ujian']) ?>"><?= htmlspecialchars($u['judul_ujian']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Status</label>
                        <select id="filter_status" onchange="filterTable()" class="px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-600">
                            <option value="all">Semua Status</option>
                            <option value="TUNTAS">Tuntas (≥75)</option>
                            <option value="REMEDIAL">Remedial (&lt;75)</option>
                        </select>
                    </div>
                </div>

                <div class="w-full md:w-auto">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Cari Siswa</label>
                    <div class="relative">
                        <input type="text" id="search_input" onkeyup="filterTable()" placeholder="Cari nama atau NIS..." class="w-full md:w-64 pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-600">
                        <i class="fi fi-rr-search absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    </div>
                </div>
            </div>

            <!-- TABEL HASIL SCAN LJK REAL -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" id="table_rekap">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider text-[10px] bg-slate-50/50">
                            <th class="py-3 px-4 font-black">No</th>
                            <th class="py-3 px-4 font-black">NIS/NISN</th>
                            <th class="py-3 px-4 font-black">Nama Siswa</th>
                            <th class="py-3 px-4 font-black">Kelas</th>
                            <th class="py-3 px-4 font-black text-center">Paket</th>
                            <th class="py-3 px-4 font-black text-center">Benar</th>
                            <th class="py-3 px-4 font-black text-center">Salah</th>
                            <th class="py-3 px-4 font-black text-center">Kosong</th>
                            <th class="py-3 px-4 font-black text-center">Nilai Akhir</th>
                            <th class="py-3 px-4 font-black text-center">Status</th>
                            <th class="py-3 px-4 font-black text-right no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">

                        <?php if (!empty($list_rekap)): ?>
                            <?php foreach ($list_rekap as $idx => $r):
                                $is_tuntas = (float)$r['nilai'] >= 75;
                                $status_badge = $is_tuntas
                                    ? '<span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 text-[10px] font-extrabold rounded-lg">TUNTAS</span>'
                                    : '<span class="px-2.5 py-1 bg-rose-100 text-rose-800 text-[10px] font-extrabold rounded-lg">REMEDIAL</span>';
                                $score_color = $is_tuntas ? 'text-emerald-600' : 'text-rose-600';
                            ?>
                                <tr class="hover:bg-slate-50/80 transition" data-ujian="<?= htmlspecialchars($r['judul_ujian'] ?? '') ?>" data-status="<?= $is_tuntas ? 'TUNTAS' : 'REMEDIAL' ?>">
                                    <td class="py-3.5 px-4 font-bold text-slate-500"><?= $idx + 1 ?></td>
                                    <td class="py-3.5 px-4 font-mono font-bold text-slate-700"><?= htmlspecialchars($r['nisn'] ?: ($r['nis'] ?? '-')) ?></td>
                                    <td class="py-3.5 px-4">
                                        <span class="font-extrabold text-slate-800 block"><?= htmlspecialchars($r['nama_siswa'] ?? 'Siswa') ?></span>
                                        <span class="text-[10px] text-slate-400">Scan: <?= date('d M Y, H:i', strtotime($r['waktu_scan'])) ?></span>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-600"><?= htmlspecialchars($r['nama_kelas'] ?? '-') ?></td>
                                    <td class="py-3.5 px-4 text-center font-bold text-slate-700">Paket <?= htmlspecialchars($r['paket']) ?></td>
                                    <td class="py-3.5 px-4 text-center font-mono font-bold text-emerald-600"><?= $r['total_benar'] ?></td>
                                    <td class="py-3.5 px-4 text-center font-mono font-bold text-rose-500"><?= $r['total_salah'] ?></td>
                                    <td class="py-3.5 px-4 text-center font-mono text-slate-400"><?= $r['total_kosong'] ?></td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="text-sm font-black <?= $score_color ?>"><?= number_format((float)$r['nilai'], 1) ?></span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <?= $status_badge ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-right no-print">
                                        <a href="ljk_scan.php?nisn=<?= htmlspecialchars($r['nisn']) ?>" class="p-2 bg-slate-100 hover:bg-indigo-50 text-indigo-600 rounded-lg transition inline-block" title="Review Detail LJK">
                                            <i class="fi fi-rr-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="py-8 text-center text-slate-400 text-xs font-bold">
                                    Belum ada data rekapitulasi LJK yang tersimpan. Lakukan scan di menu <strong>Scanner LJK</strong>.
                                </td>
                            </tr>
                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>

    </div>
</div>

<script>
    function filterTable() {
        const searchFilter = document.getElementById("search_input").value.toUpperCase();
        const statusFilter = document.getElementById("filter_status").value;
        const ujianFilter = document.getElementById("filter_ujian").value;

        const table = document.getElementById("table_rekap");
        const tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            const row = tr[i];
            const tdNis = row.getElementsByTagName("td")[1];
            const tdName = row.getElementsByTagName("td")[2];

            if (tdName && tdNis) {
                const nameValue = tdName.textContent || tdName.innerText;
                const nisValue = tdNis.textContent || tdNis.innerText;
                const rowStatus = row.getAttribute("data-status") || "";
                const rowUjian = row.getAttribute("data-ujian") || "";

                const matchSearch = (nameValue.toUpperCase().indexOf(searchFilter) > -1 || nisValue.toUpperCase().indexOf(searchFilter) > -1);
                const matchStatus = (statusFilter === "all" || rowStatus === statusFilter);
                const matchUjian = (ujianFilter === "all" || rowUjian === ujianFilter);

                if (matchSearch && matchStatus && matchUjian) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            }
        }
    }

    function exportToExcel() {
        const table = document.getElementById("table_rekap");
        const html = table.outerHTML;
        const url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
        const downloadLink = document.createElement("a");

        document.body.appendChild(downloadLink);
        downloadLink.href = url;
        downloadLink.download = 'Rekap_Nilai_LJK_' + new Date().toISOString().slice(0, 10) + '.xls';
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
</script>

<?php include '../../includes/footer.php'; ?>