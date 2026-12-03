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
<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

    .face-container {
        position: relative;
        width: 100%;
        max-width: 640px;
        height: 480px;
        margin: 0 auto;
        border-radius: 24px;
        overflow: hidden;
        border: 3px solid #EF4444;
        background: #000;
        box-shadow: 0 10px 30px rgba(239, 68, 68, 0.2);
    }

    video,
    canvas {
        position: absolute;
        top: 0;
        left: 0;
        width: 100% !important;
        height: 100% !important;
        object-fit: cover;
    }

    /* Loading Overlay */
    #loader-ai {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(27, 37, 89, 0.95);
        z-index: 100;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        color: white;
    }

    .face-guide {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 240px;
        height: 310px;
        border: 3px dashed #10B981;
        border-radius: 50%;
        z-index: 10;
        pointer-events: none;
        box-shadow: 0 0 0 1000px rgba(27, 37, 89, 0.4);
    }

    .swal-select-custom {
        width: 100%;
        padding: 10px 14px;
        border-radius: 12px;
        border: 2px solid #E0E5F2;
        margin-top: 10px;
        font-weight: 700;
        color: #1B2559;
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content" id="content-to-blur">
    <!-- HEADER STASIUN FACE VISION -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-red mr-2"><i class="fi fi-rr-user-viewfinder"></i></span>
                Stasiun Registrasi Face Vision AI
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Pindai dan tautkan data biometrik wajah siswa / guru menggunakan AI Recognition
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <div id="status-camera" class="badge-status-grad badge-grad-red" style="padding: 6px 16px; border-radius: 50px; font-weight: 800; font-size: 12px;">
                <i class="fi fi-rr-time-fast mr-1"></i> MEMUAT AI...
            </div>
            <a href="../identifikasi.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 36px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Hub
            </a>
        </div>
    </div>

    <!-- CONTENT SCANNER -->
    <div class="row">
        <!-- VIDEO SCANNER BOX (KIRI) -->
        <div class="col-lg-8 mb-4">
            <div class="elite-card reveal">
                <div class="face-container" id="video-container">
                    <div id="loader-ai">
                        <div class="spinner-border text-primary mb-3"></div>
                        <p class="font-weight-bold small mb-0">Mengunduh Model AI (6.4MB)...</p>
                    </div>

                    <video id="video" width="640" height="480" autoplay muted playsinline></video>
                    <div class="face-guide"></div>
                </div>
            </div>
        </div>

        <!-- LOG LOG AKTIVITAS (KANAN) -->
        <div class="col-lg-4">
            <div class="elite-card reveal">
                <h6 class="font-weight-bold mb-1 d-flex align-items-center" style="color: #1B2559; font-size: 13px;">
                    <span class="icon-badge badge-grad-purple mr-2"><i class="fi fi-rr-time-past"></i></span> Log Wajah Terdaftar
                </h6>
                <p class="text-muted small mb-3" style="font-size: 11px;">Riwayat penautan biometrik wajah terbaru</p>

                <div id="load_data_face" class="pt-2"></div>
            </div>
        </div>
    </div>
</div>

<script>
    const video = document.getElementById('video');
    let isProcessing = false;

    // 1. Load Model AI
    async function loadModels() {
        const MODEL_URL = 'https://raw.githubusercontent.com/vladmandic/face-api/master/model/';
        try {
            await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
            await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
            await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
            startVideo();
        } catch (e) {
            console.error("Gagal load model AI", e);
        }
    }

    // 2. Start Kamera
    async function startVideo() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {}
            });
            video.srcObject = stream;
            $('#status-camera').removeClass('badge-grad-red').addClass('badge-grad-green').html('<i class="fi fi-rr-check-circle mr-1"></i> KAMERA AKTIF');
            $('#loader-ai').fadeOut();
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Kamera Error',
                text: 'Gagal mengakses kamera!',
                borderRadius: '20px'
            });
        }
    }

    // 3. Deteksi Wajah Otomatis
    video.addEventListener('play', () => {
        const canvas = faceapi.createCanvasFromMedia(video);
        document.getElementById('video-container').append(canvas);
        const displaySize = {
            width: video.width,
            height: video.height
        };
        faceapi.matchDimensions(canvas, displaySize);

        setInterval(async () => {
            const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks();

            if (detections.length > 0 && !isProcessing) {
                isProcessing = true;
                triggerFaceScan();
            }

            const resizedDetections = faceapi.resizeResults(detections, displaySize);
            canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
            faceapi.draw.drawDetections(canvas, resizedDetections);
        }, 200);
    });

    // 4. Trigger Scan & Munculkan Pilihan
    async function triggerFaceScan() {
        const faceUID = "FACE-" + Math.random().toString(36).substr(2, 9).toUpperCase();
        document.getElementById('content-to-blur').style.filter = 'blur(10px)';

        const result = await Swal.fire({
            title: 'WAJAH TERDETEKSI!',
            text: 'Daftarkan sebagai siapa?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Siswa',
            cancelButtonText: 'Guru',
            confirmButtonColor: '#3B82F6',
            cancelButtonColor: '#10B981',
            borderRadius: '20px',
            allowOutsideClick: false
        });

        let selectedRole = result.isConfirmed ? 'siswa' : (result.dismiss === Swal.DismissReason.cancel ? 'guru' : null);

        if (!selectedRole) {
            resetScanner();
            return;
        }

        // AJAX Ambil Data Berdasarkan Role
        $.ajax({
            url: 'get_users_list_face.php',
            type: 'GET',
            data: {
                role: selectedRole
            },
            dataType: 'json',
            success: function(response) {
                if (response.length === 0) {
                    Swal.fire({
                        title: 'Data Kosong',
                        text: `Tidak ada ${selectedRole} yang perlu didaftarkan.`,
                        icon: 'info',
                        borderRadius: '20px'
                    }).then(resetScanner);
                    return;
                }

                let selectHtml = `<select id="user-select" class="swal-select-custom">
                                    <option value="">-- Pilih Nama --</option>`;
                response.forEach(user => {
                    selectHtml += `<option value="${user.id}">${user.nama} (${user.identifier})</option>`;
                });
                selectHtml += `</select>`;

                Swal.fire({
                    title: `Daftar ${selectedRole.toUpperCase()}`,
                    html: selectHtml,
                    confirmButtonText: 'Tautkan Wajah',
                    showCancelButton: true,
                    confirmButtonColor: '#3B82F6',
                    borderRadius: '20px',
                    allowOutsideClick: false,
                    preConfirm: () => {
                        const val = document.getElementById('user-select').value;
                        if (!val) {
                            Swal.showValidationMessage('Pilih nama dulu!');
                        }
                        return val;
                    }
                }).then((res) => {
                    if (res.isConfirmed) {
                        saveToDB(selectedRole, res.value, faceUID);
                    } else {
                        resetScanner();
                    }
                });
            },
            error: function(xhr) {
                console.error("DEBUG:", xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal mengambil data dari server!',
                    borderRadius: '20px'
                }).then(resetScanner);
            }
        });
    }

    // 5. Simpan ke Database
    function saveToDB(role, id, faceUID) {
        $.post('proses_update_face.php', {
            role: role,
            id: id,
            face_uid: faceUID
        }, function(resp) {
            if (resp.trim() === 'success') {
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Wajah berhasil didaftarkan.',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false,
                    borderRadius: '20px'
                }).then(resetScanner);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: resp,
                    borderRadius: '20px'
                }).then(resetScanner);
            }
        });
    }

    // 6. Reset Status Scanner
    function resetScanner() {
        isProcessing = false;
        document.getElementById('content-to-blur').style.filter = 'blur(0px)';
    }

    // 7. Init on Ready
    $(document).ready(function() {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 120);
        });

        loadModels();
        setInterval(() => {
            $('#load_data_face').load('../fetch_uid_log.php?method=FACE');
        }, 2000);
    });
</script>

<?php include '../../includes/footer.php'; ?>