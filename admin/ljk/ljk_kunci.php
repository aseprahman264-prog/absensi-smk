<?php

/**
 * Pengaturan Kunci Jawaban LJK Digital (Dark Indigo & Amber Theme - 100% Real MySQL)
 * File: admin/ljk/ljk_kunci.php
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

// 2. PROSES SIMPAN / UPDATE KUNCI JAWABAN KE DATABASE
$pesan_sukses = "";
$pesan_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kunci'])) {
    $id_ujian    = mysqli_real_escape_string($conn, $_POST['id_ujian'] ?? '');
    $paket_soal  = mysqli_real_escape_string($conn, $_POST['paket_soal'] ?? 'A');
    $kunci_array = $_POST['kunci'] ?? [];

    if (!empty($id_ujian) && !empty($kunci_array)) {
        $kunci_json = mysqli_real_escape_string($conn, json_encode($kunci_array));

        // Kueri Simpan / Update (Upsert ke tabel ljk_kunci)
        $q_check = mysqli_query($conn, "SELECT id FROM ljk_kunci WHERE id_ujian = '$id_ujian' AND paket = '$paket_soal'");
        if ($q_check && mysqli_num_rows($q_check) > 0) {
            $q_save = mysqli_query($conn, "UPDATE ljk_kunci SET kunci_jawaban = '$kunci_json' WHERE id_ujian = '$id_ujian' AND paket = '$paket_soal'");
        } else {
            $q_save = mysqli_query($conn, "INSERT INTO ljk_kunci (id_ujian, paket, kunci_jawaban) VALUES ('$id_ujian', '$paket_soal', '$kunci_json')");
        }

        if ($q_save) {
            $pesan_sukses = "Kunci jawaban Ujian (ID: $id_ujian) Paket $paket_soal berhasil disimpan!";
        } else {
            $pesan_error = "Gagal menyimpan kunci jawaban ke database: " . mysqli_error($conn);
        }
    } else {
        $pesan_error = "Pilih ujian dan isi kunci jawaban terlebih dahulu.";
    }
}

// 3. AMBIL DAFTAR UJIAN AKTIF DARI TABEL `ujian`
$list_ujian = [];
$q_ujian = mysqli_query($conn, "SELECT id_ujian, judul_ujian, mapel, kelas FROM ujian WHERE status = 'Aktif' ORDER BY id_ujian DESC");
if ($q_ujian && mysqli_num_rows($q_ujian) > 0) {
    while ($row = mysqli_fetch_assoc($q_ujian)) {
        $list_ujian[] = $row;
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

    /* Custom styling tombol bulatan radio A-E */
    .option-circle input[type="radio"]:checked+label {
        background-color: #1E1B4B !important;
        color: #ffffff !important;
        border-color: #1E1B4B !important;
        transform: scale(1.08);
        box-shadow: 0 4px 10px rgba(30, 27, 75, 0.25);
    }
</style>

<!-- MAIN WRAPPER -->
<div class="main-content ljk-wrapper">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto">

        <!-- HEADER BAR -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight flex items-center">
                    <span class="p-2.5 bg-amber-100 text-amber-700 rounded-xl mr-3 flex items-center justify-center">
                        <i class="fi fi-rr-check-circle text-lg"></i>
                    </span>
                    Atur Kunci Jawaban Ujian (Pilihan A - E)
                </h1>
                <p class="text-xs text-slate-400 font-medium mt-1">Pilih mata pelajaran dan tentukan kunci jawaban butir soal (opsi A, B, C, D, E)</p>
            </div>

            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <a href="ljk_dashboard.php" class="flex-1 sm:flex-none px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center justify-center gap-2">
                    <i class="fi fi-rr-arrow-left"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>

        <!-- NOTIFIKASI ALERTS -->
        <?php if (!empty($pesan_sukses)): ?>
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold flex items-center gap-2">
                <i class="fi fi-rr-check-circle text-lg text-emerald-600"></i>
                <span><?= htmlspecialchars($pesan_sukses) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($pesan_error)): ?>
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold flex items-center gap-2">
                <i class="fi fi-rr-exclamation text-lg text-rose-600"></i>
                <span><?= htmlspecialchars($pesan_error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="formKunci">
            <!-- QUICK TEMPEL TEXT INPUT BANNER -->
            <div class="bg-amber-100 border border-amber-200 p-4 sm:p-5 rounded-3xl flex flex-col sm:flex-row items-center gap-3 shadow-xs mb-6">
                <span class="text-xs font-extrabold text-amber-900 uppercase tracking-wider whitespace-nowrap flex items-center gap-1.5">
                    <i class="fi fi-rr-magic-wand"></i> Tempel Cepat:
                </span>
                <input
                    type="text"
                    id="quick_input"
                    placeholder="Contoh: ABECBEBBCEABCDE..."
                    class="flex-1 w-full px-4 py-2.5 bg-white border border-amber-300 rounded-xl text-xs sm:text-sm font-mono tracking-widest text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 uppercase font-bold" />
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button
                        type="button"
                        onclick="applyQuickPaste()"
                        class="flex-1 sm:flex-none px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-[#1E1B4B] font-extrabold text-xs rounded-xl transition whitespace-nowrap shadow-xs">
                        Terapkan Cepat
                    </button>
                    <button
                        type="button"
                        onclick="randomizeKeys()"
                        class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs rounded-xl transition border border-slate-200 whitespace-nowrap flex items-center gap-1.5"
                        title="Acak Kunci Jawaban">
                        <i class="fi fi-rr-refresh"></i> Acak Kunci
                    </button>
                </div>
            </div>

            <!-- LAYOUT SPLIT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- KIRI: SELEKSI UJIAN & PAKET DARI MYSQL -->
                <div class="space-y-6">
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                            <span class="p-2 bg-indigo-50 text-[#1E1B4B] rounded-lg text-xs font-bold">
                                <i class="fi fi-rr-settings-sliders"></i>
                            </span>
                            <h3 class="font-bold text-slate-800 text-sm">Informasi Ujian</h3>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Mata Pelajaran / Ujian</label>
                                <select name="id_ujian" id="id_ujian" class="w-full text-xs font-semibold p-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-600">
                                    <?php if (!empty($list_ujian)): ?>
                                        <?php foreach ($list_ujian as $u): ?>
                                            <option value="<?= $u['id_ujian'] ?>">
                                                <?= htmlspecialchars($u['judul_ujian']) ?> - Kelas <?= htmlspecialchars($u['kelas']) ?> (<?= htmlspecialchars($u['mapel']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="1">UH Matematika Bab 3 - Kelas 7 A (20 Soal)</option>
                                        <option value="2">UTS Bahasa Indonesia - Kelas 7 B (30 Soal)</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Paket Soal</label>
                                <div class="grid grid-cols-4 gap-2">
                                    <?php foreach (['A', 'B', 'C', 'D'] as $pkt): ?>
                                        <button
                                            type="button"
                                            onclick="setPkt('<?= $pkt ?>')"
                                            id="btnPkt_<?= $pkt ?>"
                                            class="btn-pkt py-2 rounded-xl border border-slate-200 text-xs font-extrabold transition <?= ($pkt === 'A') ? 'bg-[#1E1B4B] text-white border-[#1E1B4B]' : 'bg-slate-50 text-slate-600' ?>">
                                            Paket <?= $pkt ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" name="paket_soal" id="paket_soal" value="A">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Butir Soal</label>
                                <select id="jumlah_soal" onchange="generateGrid()" class="w-full text-xs font-semibold p-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-indigo-600">
                                    <option value="10">10 Soal</option>
                                    <option value="20" selected>20 Soal (Standard)</option>
                                    <option value="30">30 Soal</option>
                                    <option value="40">40 Soal</option>
                                    <option value="50">50 Soal</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- RINGKASAN STATUS KUNCI -->
                    <div class="bg-[#1E1B4B] text-white rounded-3xl p-6 shadow-md space-y-4 relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-amber-400 font-extrabold uppercase tracking-wider">Status Input</span>
                            <span id="counter_terisi" class="text-xs font-black bg-indigo-900/80 text-amber-300 px-3 py-1 rounded-full border border-indigo-700/50">
                                0 / 20 Terisi
                            </span>
                        </div>
                        <p class="text-xs text-indigo-200 leading-relaxed">
                            Pastikan semua nomor soal dari opsi A sampai E telah terisi kunci jawabannya sebelum disimpan.
                        </p>
                    </div>
                </div>

                <!-- KANAN: INTERACTIVE GRID OPTIONS (A - E) -->
                <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-6">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                            <i class="fi fi-rr-list-check text-indigo-600"></i> Matriks Kunci Jawaban
                        </h3>
                        <button type="button" onclick="resetForm()" class="text-xs text-rose-500 font-bold hover:underline flex items-center gap-1">
                            <i class="fi fi-rr-refresh"></i> Reset Semua Opsi
                        </button>
                    </div>

                    <!-- GRID CONTAINER (GENERATED VIA JS) -->
                    <div id="grid_jawaban" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        <!-- Generates dynamically via JS -->
                    </div>

                    <!-- BOTTOM SAVE BUTTON -->
                    <div class="pt-6 border-t border-slate-100 flex justify-end">
                        <button
                            type="submit"
                            name="simpan_kunci"
                            class="px-6 py-3 bg-amber-400 hover:bg-amber-500 text-[#1E1B4B] font-extrabold text-xs rounded-xl shadow-md transition flex items-center gap-2">
                            <span>Simpan Kunci Jawaban</span>
                            <i class="fi fi-rr-disk text-xs"></i>
                        </button>
                    </div>
                </div>

            </div>
        </form>

    </div>
</div>

<script>
    const defaultSample = {
        1: 'A',
        2: 'B',
        3: 'E',
        4: 'B',
        5: 'C',
        6: 'D',
        7: 'B',
        8: 'E',
        9: 'C',
        10: 'A',
        11: 'E',
        12: 'B',
        13: 'A',
        14: 'D',
        15: 'B',
        16: 'E',
        17: 'B',
        18: 'B',
        19: 'C',
        20: 'E'
    };

    document.addEventListener("DOMContentLoaded", function() {
        generateGrid();
    });

    function setPkt(pkt) {
        document.querySelectorAll('.btn-pkt').forEach(b => {
            b.classList.remove('bg-[#1E1B4B]', 'text-white', 'border-[#1E1B4B]');
            b.classList.add('bg-slate-50', 'text-slate-600');
        });
        const activeBtn = document.getElementById('btnPkt_' + pkt);
        if (activeBtn) {
            activeBtn.classList.remove('bg-slate-50', 'text-slate-600');
            activeBtn.classList.add('bg-[#1E1B4B]', 'text-white', 'border-[#1E1B4B]');
        }
        document.getElementById('paket_soal').value = pkt;
    }

    function generateGrid() {
        const total = parseInt(document.getElementById('jumlah_soal').value, 10);
        const container = document.getElementById('grid_jawaban');
        container.innerHTML = '';

        for (let i = 1; i <= total; i++) {
            const defaultOpt = defaultSample[i] || 'A';
            let optionsHtml = '';

            ['A', 'B', 'C', 'D', 'E'].forEach(opt => {
                const checked = (defaultOpt === opt) ? 'checked' : '';
                optionsHtml += `
                    <div class="option-circle">
                        <input type="radio" id="q_${i}_${opt}" name="kunci[${i}]" value="${opt}" ${checked} class="hidden" onchange="updateCounter()">
                        <label for="q_${i}_${opt}" class="w-7 h-7 rounded-full border border-slate-300 bg-white font-bold text-xs text-slate-600 flex items-center justify-center cursor-pointer hover:bg-slate-100 transition">
                            ${opt}
                        </label>
                    </div>
                `;
            });

            const card = document.createElement('div');
            card.className = "p-3 bg-slate-50 rounded-xl border border-slate-200/60 flex items-center justify-between";
            card.innerHTML = `
                <span class="font-bold text-slate-700 text-xs w-6">${i}.</span>
                <div class="flex gap-1.5">
                    ${optionsHtml}
                </div>
            `;
            container.appendChild(card);
        }
        updateCounter();
    }

    function updateCounter() {
        const total = parseInt(document.getElementById('jumlah_soal').value, 10);
        const checkedCount = document.querySelectorAll('#grid_jawaban input[type="radio"]:checked').length;
        document.getElementById('counter_terisi').innerText = `${checkedCount} / ${total} Terisi`;
    }

    function applyQuickPaste() {
        const raw = document.getElementById('quick_input').value.toUpperCase().replace(/[^A-E]/g, '');
        if (!raw) return;

        const chars = raw.split('');
        const total = parseInt(document.getElementById('jumlah_soal').value, 10);

        chars.forEach((ch, idx) => {
            const qNum = idx + 1;
            if (qNum <= total) {
                const radio = document.getElementById(`q_${qNum}_${ch}`);
                if (radio) radio.checked = true;
            }
        });
        updateCounter();
    }

    function randomizeKeys() {
        const total = parseInt(document.getElementById('jumlah_soal').value, 10);
        const opts = ['A', 'B', 'C', 'D', 'E'];
        for (let i = 1; i <= total; i++) {
            const randOpt = opts[Math.floor(Math.random() * opts.length)];
            const radio = document.getElementById(`q_${i}_${randOpt}`);
            if (radio) radio.checked = true;
        }
        updateCounter();
    }

    function resetForm() {
        document.querySelectorAll('#grid_jawaban input[type="radio"]').forEach(r => r.checked = false);
        updateCounter();
    }
</script>

<?php include '../../includes/footer.php'; ?>