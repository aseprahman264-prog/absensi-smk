<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// PANGGIL TAMPILAN (Naik 2 tingkat ke folder includes)
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN LIBRARIES & ICON -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://unpkg.com/html5-qrcode"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>
    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 30px;
    }

    /* SYSTEM ICON BADGES */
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

    .badge-grad-purple {
        background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
        color: white !important;
    }

    /* CARD CONTAINER ELITE */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
    }

    /* SCANNER UI */
    .scanner-container {
        position: relative;
        width: 100%;
        max-width: 380px;
        margin: 0 auto;
        border-radius: 24px;
        overflow: hidden;
        border: 3px solid #3B82F6;
        background: #000;
        box-shadow: 0 10px 30px rgba(59, 130, 246, 0.2);
    }

    #reader {
        width: 100% !important;
        border: none !important;
    }

    .scan-line {
        position: absolute;
        width: 90%;
        height: 2px;
        background: #10B981;
        left: 5%;
        top: 20%;
        z-index: 10;
        box-shadow: 0 0 12px #10B981;
        animation: scan-anim 2.5s infinite ease-in-out;
        pointer-events: none;
    }

    @keyframes scan-anim {

        0%,
        100% {
            top: 20%;
        }

        50% {
            top: 80%;
        }
    }

    .modern-select {
        width: 100%;
        padding: 10px 14px;
        background: #F4F7FE;
        border: 2px solid #E0E5F2;
        border-radius: 12px;
        color: #1B2559;
        font-weight: 700;
        margin-top: 10px;
        outline: none;
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }

    /* Print Hidden Element */
    #print-area {
        display: none;
    }

    @media print {
        body * {
            visibility: hidden;
        }

        #print-area,
        #print-area * {
            visibility: visible;
        }

        #print-area {
            display: block;
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            text-align: center;
            color: black;
        }
    }
</style>

<div class="main-content" id="content-to-blur">
    <!-- HEADER STASIUN QR -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-green mr-2"><i class="fi fi-rr-qr-scan"></i></span>
                Stasiun Registrasi QR Code
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Sistem Pendaftaran Identitas Cepat Berbasis Kode QR
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <button onclick="generateSystemID()" class="btn btn-primary rounded-pill px-3 font-weight-bold d-flex align-items-center" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); border: none; height: 36px; font-size: 12px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);">
                <span class="icon-badge icon-badge-sm badge-grad-green mr-1"><i class="fi fi-rr-plus-small"></i></span> Generate New ID
            </button>
            <a href="../identifikasi.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Hub
            </a>
        </div>
    </div>

    <!-- SCANNER CONTAINER CARD -->
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="elite-card text-center reveal">
                <div id="status-kamera" class="badge-status-grad badge-grad-blue mb-3" style="padding: 6px 16px; border-radius: 50px; font-weight: 700; font-size: 11px;">
                    <i class="fi fi-rr-time-fast mr-1"></i> Inisialisasi Kamera...
                </div>

                <div class="scanner-container my-2">
                    <div id="reader"></div>
                    <div class="scan-line"></div>
                </div>

                <h6 class="font-weight-bold mt-4 mb-1" style="color: #1B2559;">Arahkan Kamera ke QR Code</h6>
                <p class="text-muted small m-0" style="font-size: 11px;">Pastikan pencahayaan cukup untuk pemindaian optimal</p>
            </div>
        </div>
    </div>
</div>

<div id="print-area">
    <div style="padding: 20px; border: 2px solid #000; display: inline-block; border-radius: 10px;">
        <h3 id="print-name" style="margin: 0;">NAMA USER</h3>
        <p id="print-role" style="margin: 5px 0; color: #666;">ROLE</p>
        <div id="qrcode-result" style="margin: 15px auto; display: flex; justify-content: center;"></div>
        <b id="print-uid" style="font-family: monospace; font-size: 18px;">ID-12345</b>
    </div>
</div>

<script>
    let html5QrCode;
    let isLocked = false;

    // Audio SFX
    const sndScan = new Audio('../../assets/audio/scan.mp3');
    const sndSuccess = new Audio('../../assets/audio/success.mp3');
    const sndError = new Audio('../../assets/audio/alert.mp3');

    function startScanner() {
        html5QrCode = new Html5Qrcode("reader");
        const config = {
            fps: 20,
            qrbox: {
                width: 220,
                height: 220
            }
        };
        html5QrCode.start({
                facingMode: "environment"
            }, config, onScanSuccess)
            .then(() => {
                $("#status-kamera").html('<i class="fi fi-rr-check-circle mr-1"></i> Scanner Aktif')
                    .removeClass('badge-grad-blue').addClass('badge-grad-green');
            })
            .catch(err => {
                $("#status-kamera").html('<i class="fi fi-rr-cross-circle mr-1"></i> Kamera Tidak Ditemukan')
                    .removeClass('badge-grad-blue').addClass('badge-grad-red');
            });
    }

    function generateSystemID() {
        $.get('generate_uid_qr.php', function(newUID) {
            showRegistrationDialog(newUID.trim());
        });
    }

    function onScanSuccess(decodedText) {
        if (isLocked) return;
        isLocked = true;

        sndScan.play().catch(e => {});
        document.getElementById('content-to-blur').style.filter = 'blur(8px)';

        $.get('generate_uid_qr.php', function(newUID) {
            showRegistrationDialog(newUID.trim());
        });
    }

    function showRegistrationDialog(uid) {
        Swal.fire({
            title: 'REGISTRASI ID BARU',
            html: `Sistem membuat ID Random: <b class="text-primary" style="font-family:monospace;">${uid}</b><br><br>Tautkan sebagai:`,
            icon: 'question',
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: 'Siswa',
            denyButtonText: 'Guru',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#3B82F6',
            denyButtonColor: '#10B981',
            borderRadius: '20px'
        }).then((result) => {
            if (result.isConfirmed) fetchUsers('siswa', uid);
            else if (result.isDenied) fetchUsers('guru', uid);
            else unlockScanner();
        });
    }

    function fetchUsers(role, uid) {
        Swal.fire({
            title: 'Memuat Data...',
            didOpen: () => Swal.showLoading(),
            borderRadius: '20px'
        });

        $.get('get_list_user_qr.php?role=' + role, function(options) {
            Swal.fire({
                title: `PILIH ${role.toUpperCase()}`,
                html: `<select id="user-select" class="modern-select">${options}</select>`,
                showCancelButton: true,
                confirmButtonText: 'Simpan & Kunci',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#3B82F6',
                borderRadius: '20px',
                preConfirm: () => {
                    const selectEl = document.getElementById('user-select');
                    const id = selectEl.value;
                    const text = $("#user-select option:selected").text();
                    if (!id) return Swal.showValidationMessage('Pilih nama terlebih dahulu!');
                    return {
                        id: id,
                        nama: text
                    };
                }
            }).then((res) => {
                if (res.isConfirmed) {
                    saveToDatabase(role, res.value.id, uid, res.value.nama);
                } else {
                    unlockScanner();
                }
            });
        });
    }

    function saveToDatabase(role, userId, uid, nama) {
        $.post('proses_update_qr.php', {
            role: role,
            user_id: userId,
            uid: uid
        }, function(resp) {
            if (resp.trim() === 'success') {
                if (typeof sndSuccess !== "undefined") sndSuccess.play().catch(e => {});

                Swal.fire({
                    title: 'Update Berhasil!',
                    text: 'QR Code untuk ' + nama + ' telah diperbarui.',
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonColor: '#3B82F6',
                    cancelButtonColor: '#A3AED0',
                    confirmButtonText: '<i class="fi fi-rr-print mr-1"></i> Cetak Kartu',
                    cancelButtonText: 'Tutup',
                    borderRadius: '20px'
                }).then((result) => {
                    if (result.isConfirmed) {
                        let urlCetak = "";
                        if (role === 'siswa') {
                            urlCetak = 'cetak_kartu_siswa.php?id=' + userId;
                        } else if (role === 'guru') {
                            urlCetak = 'cetak_kartu_guru.php?id=' + userId;
                        }

                        if (urlCetak !== "") {
                            window.open(urlCetak, '_blank');
                        }
                    }
                    if (typeof unlockScanner === "function") unlockScanner();
                });

            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Simpan',
                    text: resp,
                    borderRadius: '20px'
                });
                if (typeof unlockScanner === "function") unlockScanner();
            }
        }).fail(function() {
            if (typeof unlockScanner === "function") unlockScanner();
        });
    }

    function preparePrint(nama, role, uid) {
        document.getElementById('print-name').innerText = nama.toUpperCase();
        document.getElementById('print-role').innerText = role.toUpperCase();
        document.getElementById('print-uid').innerText = uid;
        document.getElementById('qrcode-result').innerHTML = "";

        new QRCode(document.getElementById("qrcode-result"), {
            text: uid,
            width: 150,
            height: 150,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });

        setTimeout(() => {
            window.print();
            unlockScanner();
        }, 500);
    }

    function unlockScanner() {
        document.getElementById('content-to-blur').style.filter = 'blur(0px)';
        setTimeout(() => {
            isLocked = false;
        }, 1000);
    }

    $(document).ready(function() {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 120);
        });

        startScanner();
    });
</script>

<?php include '../../includes/footer.php'; ?>