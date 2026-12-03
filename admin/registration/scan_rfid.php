<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// PAKSA MODE RFID
@mysqli_query($conn, "UPDATE setting_pendaftaran SET mode = 'RFID' WHERE id = 1");

// TARIK DAFTAR KELAS YANG TERDAFTAR DARI TABEL SISWA
// TARIK DAFTAR KELAS DARI TABEL KELAS
$opt_kelas = '<option value="">-- Semua Kelas --</option>';
$q_kelas = @mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
if ($q_kelas && mysqli_num_rows($q_kelas) > 0) {
    while ($rk = mysqli_fetch_assoc($q_kelas)) {
        $id_k   = htmlspecialchars($rk['id_kelas'], ENT_QUOTES);
        $nama_k = htmlspecialchars($rk['nama_kelas'], ENT_QUOTES);
        $opt_kelas .= '<option value="' . $id_k . '">' . $nama_k . '</option>';
    }
}

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONTS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA LUXURY -->
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(24px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-animated {
        animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 24px 30px;
    }

    a,
    a:hover,
    a:focus {
        text-decoration: none !important;
    }

    /* SYSTEM ICON BADGES (TANPA WARNA UNGU) */
    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    /* BADGE GRADIENT COLORS */
    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: white !important;
    }

    .badge-grad-red {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    .btn-luxury-back {
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        color: #1B2559 !important;
        border-radius: 50px;
        height: 36px;
        padding: 0 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
        white-space: nowrap;
        cursor: pointer;
    }

    .btn-luxury-back:hover {
        background: #F8FAFC;
        transform: translateY(-2px);
        color: #1B2559 !important;
    }

    /* CARD CONTAINER ELITE */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 28px;
        box-shadow: 0 15px 35px rgba(112, 144, 176, 0.1);
        border: 1px solid #E0E5F2;
    }

    /* RADAR PULSE ANIMATION */
    @keyframes radarPulse {
        0% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.45);
        }

        70% {
            transform: scale(1);
            box-shadow: 0 0 0 28px rgba(59, 130, 246, 0);
        }

        100% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
        }
    }

    .scan-circle {
        width: 132px;
        height: 132px;
        border-radius: 50%;
        margin: 0 auto;
        background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
        animation: radarPulse 2.2s infinite;
        border: 2px solid rgba(59, 130, 246, 0.2);
    }

    .uid-box {
        background: #F4F7FE;
        border: 2px dashed #3B82F6;
        border-radius: 20px;
        padding: 18px 20px;
        margin-top: 24px;
        transition: all 0.3s ease;
    }

    .uid-box.detected {
        background: #EFF6FF;
        border-style: solid;
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.15);
    }

    .uid-text {
        font-size: 28px;
        font-weight: 800;
        color: #1D4ED8;
        letter-spacing: 5px;
        font-family: 'Courier New', monospace;
    }

    .mini-item {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-left: 4px solid #3B82F6;
        border-radius: 14px;
        padding: 13px 15px;
        margin-bottom: 10px;
        transition: all 0.25s ease;
    }

    .mini-item:hover {
        background: #FFFFFF;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.05);
        transform: translateY(-2px);
    }

    .custom-select-swal {
        width: 100%;
        padding: 10px 14px;
        height: 44px;
        border-radius: 12px;
        border: 1.5px solid #CBD5E1;
        background: #F8FAFC;
        margin-top: 8px;
        font-weight: 700;
        font-size: 13px;
        color: #1B2559;
        outline: none;
    }

    .custom-select-swal:focus {
        border-color: #3B82F6;
        background: #FFFFFF;
    }

    .reveal {
        opacity: 0;
        transform: translateY(24px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER STASIUN RFID -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 19px; gap: 8px;">
                <span class="icon-badge badge-grad-blue" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-credit-card"></i></span>
                Stasiun Registrasi RFID Tap
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Tempelkan kartu Proximity / RFID Tag ke mesin pemindai untuk menautkan identitas siswa atau guru
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <span style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 0 16px; height: 36px; border-radius: 50px; font-weight: 700; font-size: 11.5px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);">
                <i class="fi fi-rr-wifi"></i> READER READY
            </span>
            <button type="button" onclick="resetScanner(true)" class="btn-luxury-back" title="Bersihkan Reader">
                <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-refresh"></i></span> Reset Scan
            </button>
            <a href="../identifikasi.php" class="btn-luxury-back">
                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Hub
            </a>
        </div>
    </div>

    <!-- CONTENT SCANNER -->
    <div class="row">
        <!-- SCANNER BOX (KIRI) -->
        <div class="col-lg-8 mb-4">
            <div class="elite-card text-center reveal" style="height: 100%; display: flex; flex-direction: column; justify-content: center;">
                <div class="d-flex justify-content-center mb-3">
                    <span style="background: #EFF6FF; color: #1D4ED8; padding: 4px 14px; border-radius: 50px; font-size: 10px; font-weight: 800; letter-spacing: 0.6px;">
                        STATION 01 • RFID PROXIMITY READER
                    </span>
                </div>

                <div class="scan-circle my-3">
                    <span class="icon-badge badge-grad-blue" style="width: 72px; height: 72px; font-size: 32px; border-radius: 50%; box-shadow: 0 10px 25px rgba(59, 130, 246, 0.35);">
                        <i class="fi fi-rr-credit-card"></i>
                    </span>
                </div>

                <h5 class="font-weight-bold mt-4 mb-1" style="color: #1B2559; font-size: 17px;">Siap Memindai Kartu RFID</h5>
                <p class="text-muted small mb-0" style="font-size: 11.5px;">Tempelkan kartu RFID pada alat reader untuk membaca nomor UID secara otomatis.</p>

                <div class="uid-box" id="uid-box-wrap">
                    <div style="font-size: 10px; font-weight: 800; color: #64748B; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 4px;">
                        NOMOR UID TERDETEKSI
                    </div>
                    <div id="display-uid" class="uid-text">--------</div>
                </div>

                <div id="scan-status-text" class="mt-3 font-weight-bold d-flex align-items-center justify-content-center" style="color: #3B82F6; font-size: 12px; gap: 6px;">
                    <i class="fi fi-rr-time-fast"></i> Menunggu tempelan kartu pada reader...
                </div>

                <div class="p-3 mt-4 rounded-pill text-muted small d-inline-flex align-items-center justify-content-center mx-auto" style="background: #F4F7FE; font-size: 11px; gap: 6px; max-width: 480px;">
                    <i class="fi fi-rr-info text-primary"></i> Pastikan kartu ditempelkan stabil hingga bunyi notifikasi pemindaian terdengar.
                </div>
            </div>
        </div>

        <!-- ANTREAN & RIWAYAT (KANAN) -->
        <div class="col-lg-4">
            <!-- ANTREAN -->
            <div class="elite-card mb-4 reveal" style="border-top: 4px solid #3B82F6;">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <h6 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 13.5px; gap: 8px;">
                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-time-past"></i></span> Antrean Registrasi
                    </h6>
                    <span id="badge-queue-count" style="background: #EFF6FF; color: #1D4ED8; padding: 2px 9px; border-radius: 50px; font-size: 10px; font-weight: 800;">0</span>
                </div>
                <p class="text-muted small mb-3" style="font-size: 11px;">Kartu yang ditunda dan menunggu pendaftaran.</p>
                <div id="load_baru"></div>
            </div>

            <!-- BERHASIL -->
            <div class="elite-card reveal" style="border-top: 4px solid #10B981;">
                <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                    <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-check"></i></span>
                    <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 13.5px;">Registrasi Berhasil</h6>
                </div>
                <p class="text-muted small mb-3" style="font-size: 11px;">Riwayat kartu RFID yang baru saja ditautkan.</p>
                <div id="load_terdaftar"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `
        .swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, .swal2-deny:focus, button:focus {
            outline: none !important;
            box-shadow: none !important;
        }
    `;
    document.head.appendChild(styleNoOutline);

    // SIMPAN OPTION KELAS DARI PHP KE VARIABEL JS
    const kelasOptionsHTML = `<?php echo $opt_kelas; ?>`;

    let isModalActive = false;
    let scannedQueue = [];

    const sndScan = new Audio('../../assets/audio/scan.mp3');
    const sndDenied = new Audio('../../assets/audio/alert.mp3');
    const sndSuccess = new Audio('../../assets/audio/success.mp3');

    function playSafe(audioObj) {
        if (audioObj && typeof audioObj.play === 'function') {
            audioObj.currentTime = 0;
            audioObj.play().catch(() => {});
        }
    }

    function resetScanner(showToast = false) {
        $.get('../reset_tmp.php', function() {
            $('#display-uid').text("--------");
            $('#uid-box-wrap').removeClass('detected');
            $('#scan-status-text').html('<i class="fi fi-rr-time-fast"></i> Menunggu tempelan kartu pada reader...').css('color', '#3B82F6');
            isModalActive = false;

            if (showToast) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'Reader berhasil di-reset',
                    showConfirmButton: false,
                    timer: 1500
                });
            }
        });
    }

    function renderQueue() {
        $('#badge-queue-count').text(scannedQueue.length);
        let html = '';
        if (scannedQueue.length === 0) {
            html = `<div class="text-center text-muted py-3 small" style="background: #F8FAFC; border-radius: 14px; border: 1px dashed #CBD5E1; font-size: 11px;">Belum ada kartu dalam antrean</div>`;
        } else {
            scannedQueue.forEach((uid, index) => {
                html += `
                    <div class="mini-item d-flex align-items-center justify-content-between">
                        <div>
                            <div class="font-weight-bold text-dark" style="font-size: 11px;">UID #${index + 1}</div>
                            <span class="d-block text-primary font-weight-bold" style="font-family: 'Courier New', monospace; font-size: 13px;">${uid}</span>
                        </div>
                        <button type="button" onclick="showRegistrationModal('${uid}')" class="btn btn-primary btn-sm rounded-pill px-3 font-weight-bold" style="font-size: 10.5px; background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); border: none; box-shadow: 0 3px 10px rgba(59, 130, 246, 0.25);">
                            <i class="fi fi-rr-user-add mr-1"></i> Daftarkan
                        </button>
                    </div>
                `;
            });
        }
        $('#load_baru').html(html);
    }

    function showDetectedPopup(uid) {
        isModalActive = true;
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 350px !important; }
                    .rfid-icon-box { width: 62px; height: 62px; background: #EFF6FF; border: 2.5px solid #3B82F6; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(59, 130, 246, 0.18); }
                    .rfid-icon-box i { font-size: 28px; color: #2563EB !important; line-height: 1; }
                    .rfid-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .rfid-uid-pill { background: #F1F5F9; border: 1.5px dashed #3B82F6; border-radius: 12px; padding: 8px 14px; font-family: 'Courier New', monospace; font-size: 16px; font-weight: 800; color: #1D4ED8; letter-spacing: 2px; margin: 8px 0 14px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 8px !important; flex-wrap: wrap !important; width: 100% !important; }
                    .btn-rfid-now { background: linear-gradient(135deg, #3B82F6, #1D4ED8) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 16px !important; font-weight: 600 !important; font-size: 12.5px !important; border: none !important; cursor: pointer; }
                    .btn-rfid-later { background: linear-gradient(135deg, #10B981, #059669) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 16px !important; font-weight: 600 !important; font-size: 12.5px !important; border: none !important; cursor: pointer; }
                    .btn-rfid-close { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10px 16px !important; font-weight: 600 !important; font-size: 12.5px !important; border: none !important; cursor: pointer; }
                </style>
                <div class="rfid-icon-box"><i class="fi fi-rr-credit-card"></i></div>
                <div class="rfid-title">Kartu RFID Terdeteksi!</div>
                <div style="font-size: 12px; color: #64748B;">Nomor UID kartu baru berhasil dibaca:</div>
                <div class="rfid-uid-pill">${uid}</div>
            `,
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: 'Daftarkan Sekarang',
            denyButtonText: 'Masuk Antrean',
            cancelButtonText: 'Tutup',
            customClass: {
                confirmButton: 'btn-rfid-now',
                denyButton: 'btn-rfid-later',
                cancelButton: 'btn-rfid-close'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                showRegistrationModal(uid);
            } else if (result.isDenied) {
                if (!scannedQueue.includes(uid)) {
                    scannedQueue.push(uid);
                    renderQueue();
                }
                resetScanner();
            } else {
                resetScanner();
            }
        });
    }

    function showRegistrationModal(uid) {
        isModalActive = true;
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 350px !important; }
                    .role-icon-box { width: 62px; height: 62px; background: #FFFBEB; border: 2.5px solid #FF9100; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; }
                    .role-icon-box i { font-size: 28px; color: #EA580C !important; line-height: 1; }
                    .role-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 8px !important; flex-wrap: wrap !important; width: 100% !important; margin-top: 14px !important; }
                    .btn-role-siswa { background: linear-gradient(135deg, #3B82F6, #1D4ED8) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 20px !important; font-weight: 700 !important; font-size: 12.5px !important; border: none !important; cursor: pointer; }
                    .btn-role-guru { background: linear-gradient(135deg, #10B981, #059669) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 20px !important; font-weight: 700 !important; font-size: 12.5px !important; border: none !important; cursor: pointer; }
                    .btn-role-batal { background: #FEF2F2 !important; color: #EF4444 !important; border-radius: 12px !important; padding: 10px 18px !important; font-weight: 700 !important; font-size: 12.5px !important; border: none !important; cursor: pointer; }
                </style>
                <div class="role-icon-box"><i class="fi fi-rr-users-alt"></i></div>
                <div class="role-title">Pilih Pemilik Kartu</div>
                <p style="font-size: 12.5px; color: #64748B; margin-bottom: 4px;">UID <b style="color: #1D4ED8;">${uid}</b> akan ditautkan ke:</p>
            `,
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: 'SISWA',
            cancelButtonText: 'GURU',
            denyButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-role-siswa',
                cancelButton: 'btn-role-guru',
                denyButton: 'btn-role-batal'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            let role = null;
            if (result.isConfirmed) {
                role = 'siswa';
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                role = 'guru';
            } else {
                resetScanner();
                return;
            }

            if (role) {
                Swal.fire({
                    title: 'Memuat Daftar ' + role.toUpperCase() + '...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.get('get_list_user.php', {
                    role: role
                }, function(options) {
                    // TAMPILKAN FILTER KELAS KHUSUS JIKA ROLE ADALAH SISWA
                    let filterKelasHTML = '';
                    if (role === 'siswa') {
                        filterKelasHTML = `
                            <div style="text-align: left; margin-top: 10px;">
                                <label style="font-size: 11px; font-weight: 700; color: #64748B; margin: 0;">Filter Kelas:</label>
                                <select id="filter_kelas" class="custom-select-swal" style="margin-top: 4px; margin-bottom: 8px;">
                                    ${kelasOptionsHTML}
                                </select>
                            </div>
                        `;
                    }

                    Swal.fire({
                        html: `
                            <style>
                                .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 370px !important; }
                                .pick-title { font-size: 16px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                .swal2-actions { display: flex !important; justify-content: center !important; gap: 10px !important; width: 100% !important; margin-top: 16px !important; }
                                .btn-link-ok { background: linear-gradient(135deg, #10B981, #059669) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; }
                                .btn-link-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; }
                            </style>
                            <div class="pick-title">Pilih Nama ${role.toUpperCase()}</div>
                            <p style="font-size: 12px; color: #64748B; margin-bottom: 8px;">Tautkan UID <b>${uid}</b> ke akun berikut:</p>
                            ${filterKelasHTML}
                            <div style="text-align: left;">
                                <label style="font-size: 11px; font-weight: 700; color: #64748B; margin: 0;">Nama ${role === 'siswa' ? 'Siswa' : 'Guru'}:</label>
                                <select id="user_id" class="custom-select-swal" style="margin-top: 4px;">${options}</select>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Tautkan Kartu',
                        cancelButtonText: 'Batal',
                        customClass: {
                            confirmButton: 'btn-link-ok',
                            cancelButton: 'btn-link-cancel'
                        },
                        buttonsStyling: false,
                        allowOutsideClick: false,
                        didOpen: () => {
                            // EVENT SAAT DROPDOWN FILTER KELAS DIGANTI
                            const popup = Swal.getPopup();
                            const selectKelas = popup.querySelector('#filter_kelas');
                            const selectUser = popup.querySelector('#user_id');

                            if (selectKelas) {
                                selectKelas.addEventListener('change', function() {
                                    const kelasVal = this.value;
                                    selectUser.innerHTML = '<option value="">Memuat data...</option>';
                                    selectUser.disabled = true;

                                    $.get('get_list_user.php', {
                                        role: 'siswa',
                                        kelas: kelasVal
                                    }, function(newOptions) {
                                        selectUser.innerHTML = newOptions;
                                        selectUser.disabled = false;
                                    });
                                });
                            }
                        },
                        preConfirm: () => {
                            const id = Swal.getPopup().querySelector('#user_id').value;
                            if (!id) {
                                Swal.showValidationMessage('Silakan pilih nama terlebih dahulu!');
                            }
                            return {
                                id: id
                            };
                        }
                    }).then((finalResult) => {
                        if (finalResult.isConfirmed) {
                            $.post('proses_update_rfid.php', {
                                role: role,
                                user_id: finalResult.value.id,
                                uid: uid
                            }, function(resp) {
                                if (resp.trim() === 'success') {
                                    playSafe(sndSuccess);
                                    if (typeof confetti === 'function') {
                                        confetti({
                                            particleCount: 75,
                                            spread: 65,
                                            origin: {
                                                y: 0.65
                                            },
                                            colors: ['#10B981', '#3B82F6', '#F59E0B', '#06B6D4']
                                        });
                                    }

                                    Swal.fire({
                                        html: `
                                            <style>
                                                .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                                                .green-check-perfect { width: 62px; height: 62px; background: #ECFDF5; border: 2.5px solid #10B981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.18); animation: popCheck 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
                                                .green-check-perfect svg { width: 34px; height: 34px; stroke: #10B981; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; fill: none; }
                                                @keyframes popCheck { 0% { transform: scale(0.4); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
                                                .alert-green-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                                                .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                                                .btn-confirm-ok { width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer !important; }
                                            </style>
                                            <div class="green-check-perfect">
                                                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            </div>
                                            <div class="alert-green-title">Kartu Tertaut!</div>
                                            <p class="succ-text">Kartu RFID <b>${uid}</b> berhasil ditautkan ke data ${role}.</p>
                                        `,
                                        confirmButtonText: 'Oke, Lanjut Scan',
                                        customClass: {
                                            confirmButton: 'btn-confirm-ok'
                                        },
                                        buttonsStyling: false
                                    }).then(() => {
                                        resetScanner();
                                    });

                                    scannedQueue = scannedQueue.filter(item => item !== uid);
                                    renderQueue();
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Gagal Menautkan!',
                                        text: 'Terjadi kesalahan saat menyimpan ke database.',
                                        confirmButtonColor: '#EF4444'
                                    }).then(() => {
                                        resetScanner();
                                    });
                                }
                            });
                        } else {
                            resetScanner();
                        }
                    });
                });
            }
        });
    }

    function fetchUpdate() {
        if (isModalActive) return;

        $.ajax({
            url: '../fetch_uid_log.php',
            method: 'GET',
            success: function(res) {
                const data = $('<div>').html(res);
                const uid = data.find('#latest_uid_val').val();
                const status = data.find('#latest_status_val').val();
                const owner = data.find('#latest_owner_val').val();

                $('#load_terdaftar').html(data.find('#data_terdaftar').html());

                if (uid && uid !== "") {
                    $('#display-uid').text(uid);
                    $('#uid-box-wrap').addClass('detected');
                    $('#scan-status-text').html('<i class="fi fi-rr-check-circle"></i> Kartu RFID terbaca! Memproses data...').css('color', '#10B981');

                    if (status === 'yes') {
                        isModalActive = true;
                        playSafe(sndDenied);
                        Swal.fire({
                            html: `
                                <style>
                                    .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 330px !important; }
                                    .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                                    .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                                    .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                    .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                                    .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; }
                                </style>
                                <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                                <div class="alert-err-title">Kartu Sudah Terdaftar!</div>
                                <p class="err-text">UID <b style="color: #EF4444;">${uid}</b> sudah terdaftar atas nama:<br><b style="color: #1E293B;">${owner}</b></p>
                            `,
                            confirmButtonText: 'Tutup',
                            customClass: {
                                confirmButton: 'btn-retry'
                            },
                            buttonsStyling: false,
                            timer: 3500
                        }).then(() => {
                            resetScanner();
                        });
                        return;
                    }

                    if (!scannedQueue.includes(uid)) {
                        playSafe(sndScan);
                        showDetectedPopup(uid);
                    }
                }
            }
        });
    }

    $(document).ready(function() {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 110);
        });

        renderQueue();
        setInterval(fetchUpdate, 1500);
    });
</script>

<?php include_once '../../includes/footer.php'; ?>