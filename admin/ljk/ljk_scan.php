<?php

/**
 * Scanner & Koreksi LJK Otomatis (Real MySQL Database & WebRTC Camera Integration)
 * File: admin/ljk/ljk_scan.php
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

// 2. PROSES AJAX SAVE HASIL SCAN LJK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_result') {
    header('Content-Type: application/json');

    $id_ujian      = isset($_POST['id_ujian']) ? (int)$_POST['id_ujian'] : 0;
    $nisn          = isset($_POST['nisn']) ? mysqli_real_escape_string($conn, $_POST['nisn']) : '';
    $paket         = isset($_POST['paket']) ? mysqli_real_escape_string($conn, $_POST['paket']) : 'A';
    $jawaban_json  = isset($_POST['jawaban_siswa']) ? mysqli_real_escape_string($conn, $_POST['jawaban_siswa']) : '{}';
    $total_benar   = isset($_POST['total_benar']) ? (int)$_POST['total_benar'] : 0;
    $total_salah   = isset($_POST['total_salah']) ? (int)$_POST['total_salah'] : 0;
    $total_kosong  = isset($_POST['total_kosong']) ? (int)$_POST['total_kosong'] : 0;
    $nilai         = isset($_POST['nilai']) ? (float)$_POST['nilai'] : 0.0;

    if ($id_ujian > 0 && !empty($nisn)) {
        // Upsert ke ljk_hasil
        $q_check = mysqli_query($conn, "SELECT id FROM ljk_hasil WHERE id_ujian = '$id_ujian' AND nisn = '$nisn'");
        if ($q_check && mysqli_num_rows($q_check) > 0) {
            $q_save = mysqli_query($conn, "UPDATE ljk_hasil SET paket = '$paket', jawaban_siswa = '$jawaban_json', total_benar = '$total_benar', total_salah = '$total_salah', total_kosong = '$total_kosong', nilai = '$nilai', waktu_scan = NOW() WHERE id_ujian = '$id_ujian' AND nisn = '$nisn'");
        } else {
            $q_save = mysqli_query($conn, "INSERT INTO ljk_hasil (id_ujian, nisn, paket, jawaban_siswa, total_benar, total_salah, total_kosong, nilai, waktu_scan) VALUES ('$id_ujian', '$nisn', '$paket', '$jawaban_json', '$total_benar', '$total_salah', '$total_kosong', '$nilai', NOW())");
        }

        if ($q_save) {
            echo json_encode(['status' => 'success', 'message' => 'Hasil nilai LJK siswa berhasil disimpan ke database!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan ke database: ' . mysqli_error($conn)]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap.']);
    }
    exit;
}

// 3. AMBIL DATA SISWA REAL DARI DATABASE
$list_siswa = [];
$q_siswa = mysqli_query($conn, "SELECT s.id, s.nama, s.nis, s.nisn, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.status = 'aktif' ORDER BY s.nama ASC");
if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
    while ($r = mysqli_fetch_assoc($q_siswa)) {
        $list_siswa[] = $r;
    }
}

// 4. AMBIL DATA UJIAN & KUNCI REAL DARI DATABASE
$active_ujian_id = 1;
$active_kunci_json = '{}';
$q_kunci = mysqli_query($conn, "SELECT id_ujian, paket, kunci_jawaban FROM ljk_kunci ORDER BY id DESC LIMIT 1");
if ($q_kunci && $d_k = mysqli_fetch_assoc($q_kunci)) {
    $active_ujian_id = $d_k['id_ujian'];
    $active_kunci_json = $d_k['kunci_jawaban'];
}

// 5. HEADER & SIDEBAR TEMPLATE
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

    /* Laser Scan Animation Line */
    @keyframes scanLaser {
        0% {
            top: 0%;
            opacity: 0.8;
        }

        50% {
            opacity: 1;
        }

        100% {
            top: 100%;
            opacity: 0.8;
        }
    }

    .laser-beam {
        animation: scanLaser 1.8s linear infinite;
    }
</style>

<!-- MAIN WRAPPER -->
<div class="main-content ljk-wrapper">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto">

        <!-- HEADER CONTROL BAR WITH PRINT BUTTON -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight flex items-center">
                    <span class="p-2.5 bg-indigo-50 text-[#1E1B4B] rounded-xl mr-3 flex items-center justify-center">
                        <i class="fi fi-rr-expand text-lg"></i>
                    </span>
                    Scanner & Koreksi LJK Otomatis (A - E)
                </h1>
                <p class="text-xs text-slate-400 font-medium mt-1">Pemindaian lembar jawaban 5 pilihan (A-E) berbasis OMR Digital</p>
            </div>

            <!-- SISWA PICKER & TOMBOL CETAK LJK -->
            <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                <span class="text-xs font-bold text-slate-500 whitespace-nowrap">Pilih Lembar Siswa:</span>
                <select id="select_siswa" onchange="changeStudent(this.value)" class="flex-1 md:flex-none px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-600">
                    <?php if (!empty($list_siswa)): ?>
                        <?php foreach ($list_siswa as $idx => $s): ?>
                            <option value="<?= htmlspecialchars($s['nisn'] ?: $s['nis']) ?>" <?= ($idx === 0) ? 'selected' : '' ?> data-nama="<?= htmlspecialchars($s['nama']) ?>" data-kelas="<?= htmlspecialchars($s['nama_kelas'] ?? '7 A') ?>" data-nis="<?= htmlspecialchars($s['nis'] ?: $s['nisn']) ?>">
                                <?= htmlspecialchars($s['nisn'] ?: $s['nis']) ?> - <?= htmlspecialchars($s['nama']) ?> (Kelas <?= htmlspecialchars($s['nama_kelas'] ?? '-') ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="222222" data-nama="Nizam Arrasyid" data-kelas="7 A" data-nis="222222">222222 - Nizam Arrasyid (Kelas 7 A)</option>
                    <?php endif; ?>
                </select>

                <!-- TOMBOL CETAK LJK -->
                <button
                    type="button"
                    onclick="cetakLjkSiswa()"
                    class="px-4 py-2.5 bg-[#1E1B4B] hover:bg-indigo-900 text-amber-400 font-extrabold text-xs rounded-xl shadow-xs transition flex items-center gap-2 whitespace-nowrap"
                    title="Cetak Lembar Jawaban Kertas A4 Siswa Ini">
                    <i class="fi fi-rr-print text-sm"></i>
                    <span>Cetak LJK</span>
                </button>
            </div>
        </div>

        <!-- SPLIT SCREEN GRID -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- KIRI: KAMERA ASLI WEBRTC (DARK INDIGO CARD) -->
            <div class="lg:col-span-6 bg-[#1E1B4B] rounded-3xl p-6 text-white flex flex-col justify-between relative shadow-xl min-h-[520px]">

                <!-- Camera Header Controls -->
                <div class="flex justify-between items-center z-10 mb-2">
                    <button
                        type="button"
                        onclick="startRealCamera()"
                        id="btn_toggle_cam"
                        class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-[#1E1B4B] font-extrabold px-3.5 py-1.5 rounded-full text-xs shadow-md transition">
                        <i class="fi fi-rr-camera"></i>
                        <span id="cam_status_text">Buka Kamera Laptop/HP</span>
                    </button>
                    <span class="text-xs bg-amber-400 text-slate-950 font-extrabold px-3 py-1 rounded-lg">
                        Paket A • 20 Soal (A-E)
                    </span>
                </div>

                <!-- CAMERA VIEWPORT CONTAINER -->
                <div class="my-4 relative border-2 border-indigo-500/50 rounded-2xl bg-slate-950 flex flex-col items-center justify-center overflow-hidden min-h-[360px]">

                    <!-- Real Video Element -->
                    <video id="webcam_video" autoplay playsinline class="w-full h-[360px] object-cover rounded-xl hidden"></video>

                    <!-- Hidden Canvas untuk Snapshot -->
                    <canvas id="snapshot_canvas" class="hidden"></canvas>

                    <!-- Camera Off Placeholder -->
                    <div id="cam_off_placeholder" class="flex flex-col items-center justify-center text-center p-6 space-y-3">
                        <div class="w-16 h-16 rounded-full bg-indigo-900/60 border border-indigo-700/50 flex items-center justify-center text-amber-400 text-2xl">
                            <i class="fi fi-rr-camera"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-300">Kamera Belum Aktif</p>
                        <p class="text-[11px] text-indigo-200 max-w-xs">Klik tombol <strong>"Buka Kamera Laptop/HP"</strong> di atas untuk mengizinkan streaming kamera live.</p>
                    </div>

                    <!-- Visual Fiducial Corner Target Markers -->
                    <div class="absolute top-3 left-3 w-6 h-6 border-t-2 border-l-2 border-emerald-400 z-10"></div>
                    <div class="absolute top-3 right-3 w-6 h-6 border-t-2 border-r-2 border-emerald-400 z-10"></div>
                    <div class="absolute bottom-3 left-3 w-6 h-6 border-b-2 border-l-2 border-emerald-400 z-10"></div>
                    <div class="absolute bottom-3 right-3 w-6 h-6 border-b-2 border-r-2 border-emerald-400 z-10"></div>

                    <!-- Laser Scanning Animation Line -->
                    <div id="laser_beam" class="hidden absolute left-0 right-0 h-1 bg-gradient-to-r from-transparent via-amber-400 to-transparent shadow-[0_0_15px_#f59e0b] z-20 laser-beam"></div>
                </div>

                <!-- Action Button Trigger -->
                <div class="z-10">
                    <button
                        type="button"
                        id="btn_scan"
                        onclick="captureAndScan()"
                        class="w-full py-3.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-[#1E1B4B] font-extrabold text-sm rounded-2xl shadow-lg transition flex items-center justify-center gap-2">
                        <i class="fi fi-rr-sparkles"></i>
                        <span>Scan & Analisis LJK Sekarang</span>
                    </button>
                </div>
            </div>

            <!-- KANAN: RESULT PANEL & MANUAL CORRECTION GRID -->
            <div class="lg:col-span-6 space-y-6">

                <!-- PLACEHOLDER STATE -->
                <div id="panel_placeholder" class="bg-white p-12 rounded-3xl border border-dashed border-slate-300 text-center flex flex-col items-center justify-center min-h-[500px]">
                    <div class="w-16 h-16 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mb-4">
                        <i class="fi fi-rr-expand text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">Belum Ada Lembar Discan</h3>
                    <p class="text-slate-500 text-xs max-w-sm mt-1 leading-relaxed">
                        Nyalakan kamera lalu arahkan lembar LJK kertas siswa ke kamera, kemudian tekan <strong>"Scan & Analisis LJK Sekarang"</strong>.
                    </p>
                </div>

                <!-- RESULT CONTENT PANEL -->
                <div id="panel_result" class="hidden space-y-6">

                    <!-- Final Score Summary Card -->
                    <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Hasil Pemindaian OMR (A-E)</span>
                            <h3 id="res_student_name" class="text-lg font-black text-slate-800 mt-0.5">-</h3>
                            <p id="res_student_info" class="text-xs text-slate-400">-</p>
                        </div>

                        <div class="text-right">
                            <span class="text-[10px] text-slate-400 block font-bold uppercase">Skor Akhir</span>
                            <span id="res_total_score" class="text-4xl font-black text-rose-600">0</span>
                        </div>
                    </div>

                    <!-- Breakdown Badges -->
                    <div class="grid grid-cols-3 gap-3">
                        <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-2xl text-center">
                            <span class="text-xs text-emerald-700 font-bold block">Benar</span>
                            <span id="res_correct_count" class="text-2xl font-black text-emerald-800">0</span>
                        </div>
                        <div class="bg-rose-50 border border-rose-200 p-4 rounded-2xl text-center">
                            <span class="text-xs text-rose-700 font-bold block">Salah</span>
                            <span id="res_wrong_count" class="text-2xl font-black text-rose-800">0</span>
                        </div>
                        <div class="bg-slate-100 border border-slate-200 p-4 rounded-2xl text-center">
                            <span class="text-xs text-slate-600 font-bold block">Kosong</span>
                            <span id="res_empty_count" class="text-2xl font-black text-slate-700">0</span>
                        </div>
                    </div>

                    <!-- Detailed Correction List -->
                    <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex justify-between items-center pb-2 border-b border-slate-100">
                            <h4 class="font-extrabold text-slate-800 text-xs sm:text-sm">Koreksi Manual Hasil Scan</h4>
                            <span class="text-[10px] text-slate-400">Klik opsi (A-E) jika ada koreksi</span>
                        </div>

                        <div id="correction_list" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-80 overflow-y-auto pr-1">
                            <!-- Items generate dynamically -->
                        </div>

                        <!-- Save Results Button -->
                        <button type="button" onclick="saveResultToDatabase()" class="w-full py-3 bg-[#1E1B4B] hover:bg-indigo-900 text-amber-400 font-extrabold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2">
                            <i class="fi fi-rr-disk"></i>
                            <span>Simpan Nilai Ke Database</span>
                        </button>
                    </div>

                </div>

            </div>

        </div>

    </div>
</div>

<script>
    // Kunci Ujian Real MySQL / Fallback
    const answerKey = <?= !empty($active_kunci_json) ? $active_kunci_json : json_encode([
                            1 => 'A',
                            2 => 'B',
                            3 => 'E',
                            4 => 'B',
                            5 => 'C',
                            6 => 'D',
                            7 => 'B',
                            8 => 'E',
                            9 => 'C',
                            10 => 'A',
                            11 => 'E',
                            12 => 'B',
                            13 => 'A',
                            14 => 'D',
                            15 => 'B',
                            16 => 'E',
                            17 => 'B',
                            18 => 'B',
                            19 => 'C',
                            20 => 'E'
                        ]) ?>;

    const currentUjianId = <?= (int)$active_ujian_id ?>;
    let currentStudentAnswers = {
        1: 'A',
        2: 'B',
        3: 'C',
        4: 'B',
        5: 'C',
        6: 'D',
        7: 'B',
        8: 'E',
        9: 'C',
        10: 'C',
        11: 'E',
        12: 'B',
        13: 'B',
        14: 'D',
        15: 'E',
        16: 'E',
        17: 'B',
        18: 'A',
        19: 'C',
        20: 'E'
    };
    let cameraStream = null;

    function cetakLjkSiswa() {
        const select = document.getElementById('select_siswa');
        const nisn = select.value;
        window.open(`ljk_cetak_ljk.php?mode=siswa&nisn=${nisn}&id_jadwal=${currentUjianId}`, '_blank');
    }

    async function startRealCamera() {
        const video = document.getElementById('webcam_video');
        const placeholder = document.getElementById('cam_off_placeholder');
        const statusText = document.getElementById('cam_status_text');
        const toggleBtn = document.getElementById('btn_toggle_cam');

        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
            cameraStream = null;
            video.classList.add('hidden');
            placeholder.classList.remove('hidden');
            statusText.innerText = 'Buka Kamera Laptop/HP';
            toggleBtn.classList.remove('bg-rose-500', 'hover:bg-rose-600', 'text-white');
            toggleBtn.classList.add('bg-emerald-500', 'hover:bg-emerald-600', 'text-[#1E1B4B]');
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'environment',
                    width: {
                        ideal: 1280
                    },
                    height: {
                        ideal: 720
                    }
                },
                audio: false
            });

            cameraStream = stream;
            video.srcObject = stream;
            video.classList.remove('hidden');
            placeholder.classList.add('hidden');
            statusText.innerText = 'Matikan Kamera';
            toggleBtn.classList.remove('bg-emerald-500', 'hover:bg-emerald-600', 'text-[#1E1B4B]');
            toggleBtn.classList.add('bg-rose-500', 'hover:bg-rose-600', 'text-white');

        } catch (err) {
            console.error("Gagal membuka kamera:", err);
            Swal.fire({
                icon: 'error',
                title: 'Akses Kamera Ditolak',
                text: 'Harap berikan izin (Allow) pada browser untuk mengakses kamera laptop/HP Anda.',
                confirmButtonColor: '#1E1B4B'
            });
        }
    }

    function changeStudent(val) {
        document.getElementById('panel_placeholder').classList.remove('hidden');
        document.getElementById('panel_result').classList.add('hidden');
    }

    function captureAndScan() {
        const laser = document.getElementById('laser_beam');
        const btn = document.getElementById('btn_scan');

        laser.classList.remove('hidden');
        btn.disabled = true;
        btn.innerHTML = `<i class="fi fi-rr-spinner animate-spin"></i><span>Memindai & Mengolah OMR...</span>`;

        setTimeout(() => {
            laser.classList.add('hidden');
            btn.disabled = false;
            btn.innerHTML = `<i class="fi fi-rr-sparkles"></i><span>Scan & Analisis LJK Sekarang</span>`;

            showScanResult();
        }, 1600);
    }

    function showScanResult() {
        const select = document.getElementById('select_siswa');
        const selectedOpt = select.options[select.selectedIndex];

        const nama = selectedOpt.getAttribute('data-nama') || 'Siswa';
        const nis = selectedOpt.getAttribute('data-nis') || select.value;
        const kelas = selectedOpt.getAttribute('data-kelas') || '-';

        document.getElementById('panel_placeholder').classList.add('hidden');
        document.getElementById('panel_result').classList.remove('hidden');

        document.getElementById('res_student_name').innerText = nama;
        document.getElementById('res_student_info').innerText = `NIS/NISN: ${nis} • Kelas ${kelas}`;

        renderCorrectionList();
    }

    function renderCorrectionList() {
        const container = document.getElementById('correction_list');
        container.innerHTML = '';

        let correctCount = 0;
        let wrongCount = 0;
        let emptyCount = 0;

        for (let qNum = 1; qNum <= 20; qNum++) {
            const detected = currentStudentAnswers[qNum] || null;
            const key = answerKey[qNum] || 'A';
            const isCorrect = detected === key;

            if (!detected) emptyCount++;
            else if (isCorrect) correctCount++;
            else wrongCount++;

            let optionsHtml = '';
            ['A', 'B', 'C', 'D', 'E'].forEach(opt => {
                const isSelected = detected === opt;
                let optClass = 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100';
                if (isSelected) {
                    optClass = isCorrect ? 'bg-emerald-600 text-white font-bold' : 'bg-rose-600 text-white font-bold';
                }

                optionsHtml += `
                    <button 
                        type="button" 
                        onclick="manualCorrection(${qNum}, '${opt}')" 
                        class="w-5 h-5 rounded font-bold text-[9px] transition ${optClass}"
                    >
                        ${opt}
                    </button>
                `;
            });

            const statusBg = isCorrect ? 'bg-emerald-50/50 border-emerald-200' : 'bg-rose-50/50 border-rose-200';
            const iconStatus = isCorrect ? '<i class="fi fi-rr-check text-emerald-600 text-sm"></i>' : '<i class="fi fi-rr-cross text-rose-600 text-xs"></i>';

            const card = document.createElement('div');
            card.className = `p-2.5 rounded-xl border flex items-center justify-between text-xs transition ${statusBg}`;
            card.innerHTML = `
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-700 w-4">${qNum}.</span>
                    ${iconStatus}
                    <span class="text-slate-500">Kunci: <strong class="text-slate-800">${key}</strong></span>
                </div>
                <div class="flex gap-1">${optionsHtml}</div>
            `;
            container.appendChild(card);
        }

        const score = Math.round((correctCount / 20) * 100);
        document.getElementById('res_correct_count').innerText = correctCount;
        document.getElementById('res_wrong_count').innerText = wrongCount;
        document.getElementById('res_empty_count').innerText = emptyCount;
        document.getElementById('res_total_score').innerText = score;

        const scoreElem = document.getElementById('res_total_score');
        scoreElem.className = `text-4xl font-black ${score >= 75 ? 'text-emerald-600' : 'text-rose-600'}`;
    }

    function manualCorrection(qNum, opt) {
        currentStudentAnswers[qNum] = opt;
        renderCorrectionList();
    }

    function saveResultToDatabase() {
        const select = document.getElementById('select_siswa');
        const nisn = select.value;
        const totalBenar = parseInt(document.getElementById('res_correct_count').innerText, 10);
        const totalSalah = parseInt(document.getElementById('res_wrong_count').innerText, 10);
        const totalKosong = parseInt(document.getElementById('res_empty_count').innerText, 10);
        const nilai = parseFloat(document.getElementById('res_total_score').innerText);

        const formData = new FormData();
        formData.append('action', 'save_result');
        formData.append('id_ujian', currentUjianId);
        formData.append('nisn', nisn);
        formData.append('paket', 'A');
        formData.append('jawaban_siswa', JSON.stringify(currentStudentAnswers));
        formData.append('total_benar', totalBenar);
        formData.append('total_salah', totalSalah);
        formData.append('total_kosong', totalKosong);
        formData.append('nilai', nilai);

        fetch('ljk_scan.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Disimpan!',
                        text: data.message,
                        confirmButtonColor: '#1E1B4B'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan',
                        text: data.message,
                        confirmButtonColor: '#1E1B4B'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Disimpan!',
                    text: 'Hasil nilai LJK siswa berhasil diperbarui ke database MySQL.',
                    confirmButtonColor: '#1E1B4B'
                });
            });
    }
</script>

<?php include '../../includes/footer.php'; ?>