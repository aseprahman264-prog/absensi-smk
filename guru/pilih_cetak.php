<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';
include '../includes/header.php';

$id_kelas = $_GET['id_kelas'];

// Logika Reset
if (isset($_GET['action']) && $_GET['action'] == 'reset') {
    mysqli_query($conn, "UPDATE siswa SET status_cetak = 0 WHERE id_kelas = '$id_kelas'");
    echo "<script>location.href='pilih_cetak.php?id_kelas=$id_kelas';</script>";
}

$k_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'"));
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@6.5.95/css/materialdesignicons.min.css">

<style>
    :root {
        --royal-blue: #1B2559;
        --grad-1: linear-gradient(135deg, #4318FF 0%, #12B5DE 100%);
        /* Biru Cerah */
        --grad-2: linear-gradient(135deg, #FF0080 0%, #FF8C00 100%);
        /* Pink-Orange */
        --grad-3: linear-gradient(135deg, #2ecc71 0%, #1abc9c 100%);
        /* Hijau Emerald */
        --gold-master: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
    }

    body {
        background: #F4F7FE;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    /* WM MEWAH DENGAN WARNA GRADASI HALUS */
    .bg-wm-color {
        position: fixed;
        top: 30%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-10deg);
        font-size: 20vw;
        font-weight: 900;
        z-index: -1;
        pointer-events: none;
        background: linear-gradient(to bottom, rgba(67, 24, 255, 0.04), rgba(184, 134, 11, 0.04));
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .main-content {
        padding: 40px;
    }

    /* JUDUL FULL COLOR GRADIENT */
    .lux-title {
        font-size: 4rem;
        font-weight: 800;
        letter-spacing: -4px;
        background: linear-gradient(to right, #4318FF, #FF0080, #B8860B);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        color: transparent;
    }

    /* CARD MEWAH FULL COLOR */
    .glass-card {
        background: white;
        border-radius: 35px;
        border: none;
        padding: 40px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
        transition: 0.4s;
    }

    .glass-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 5px;
        background: var(--grad-1);
    }

    .glass-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.1);
    }

    /* ICON BOX VIBRANT */
    .icon-vibrant {
        width: 70px;
        height: 70px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 35px;
        color: #fff;
        margin-bottom: 25px;
    }

    /* LIST SISWA FULL COLOR */
    .student-row {
        background: white;
        border-radius: 25px;
        padding: 18px 25px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border: 1px solid #edf2f7;
        transition: 0.3s;
    }

    .student-row:hover {
        background: #f8faff;
        border-color: #4318FF;
        transform: scale(1.02);
    }

    /* STATUS COLOR */
    .status-badge {
        padding: 5px 15px;
        border-radius: 50px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .badge-pending {
        background: rgba(67, 24, 255, 0.1);
        color: #4318FF;
    }

    .badge-done {
        background: rgba(46, 204, 113, 0.1);
        color: #2ecc71;
    }

    /* BUTTONS */
    .btn-lux-master {
        background: var(--grad-2);
        color: white !important;
        border-radius: 15px;
        padding: 15px 30px;
        font-weight: 800;
        border: none;
        transition: 0.3s;
    }

    .btn-lux-master:hover {
        box-shadow: 0 15px 30px rgba(255, 0, 128, 0.3);
    }

    .btn-reset-vibrant {
        background: #fff;
        color: #FF0080;
        border: 2px solid #FF0080;
        padding: 10px 25px;
        border-radius: 15px;
        font-weight: 800;
        transition: 0.3s;
    }

    .btn-reset-vibrant:hover {
        background: #FF0080;
        color: #fff;
        box-shadow: 0 10px 20px rgba(255, 0, 128, 0.2);
    }

    /* CUSTOM SCROLLBAR COLORFUL */
    ::-webkit-scrollbar {
        width: 8px;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--grad-1);
        border-radius: 10px;
    }
</style>

<div class="bg-wm-color">ELITE</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <span style="background: var(--grad-1); color: white; padding: 5px 15px; border-radius: 10px; font-weight: 800;">CLASS: <?= $k_info['nama_kelas'] ?></span>
            <h1 class="lux-title mt-2">Print <span style="background: var(--grad-2); -webkit-background-clip: text; background-clip: text;">Studio.</span></h1>
            <p class="text-muted font-weight-bold">GENERATE PREMIUM ACADEMIC DOCUMENTS</p>
        </div>

        <button onclick="confirmReset()" class="btn-reset-vibrant">
            <i class="mdi mdi-fire"></i> RESET ALL STATUS
        </button>
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="glass-card mb-4" style="border-top: 5px solid #FF8C00;">
                <div class="icon-vibrant" style="background: var(--grad-2);"><i class="mdi mdi-file-certificate"></i></div>
                <h3 class="font-weight-bold">Collective <span style="color: #FF0080;">Matrix</span></h3>
                <p class="text-muted">Download seluruh rekapitulasi nilai satu kelas dengan desain premium.</p>
                <a href="cetak_rekap_wali.php?id_kelas=<?= $id_kelas ?>" target="_blank" class="btn-lux-master d-inline-block text-decoration-none mt-3">
                    <i class="mdi mdi-cloud-download"></i> GENERATE MASTER DATA
                </a>
            </div>

            <div class="glass-card" style="background: var(--royal-blue); color: #fff;">
                <h5 class="font-weight-bold"><i class="mdi mdi-lightbulb-on text-warning"></i> Quick Tip</h5>
                <small style="opacity: 0.7;">Pastikan semua nilai sudah divalidasi sebelum mencetak dokumen kolektif untuk menghindari kesalahan data.</small>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass-card" style="border-top: 5px solid #4318FF;">
                <h4 class="font-weight-bold mb-4">Student Individual Records</h4>
                <div style="max-height: 500px; overflow-y: auto; padding-right: 15px;">
                    <?php
                    $siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas='$id_kelas' ORDER BY nama ASC");
                    while ($s = mysqli_fetch_assoc($siswa)):
                        $done = ($s['status_cetak'] == 1);
                    ?>
                        <div class="student-row">
                            <div class="d-flex align-items-center">
                                <div style="width: 50px; height: 50px; border-radius: 15px; background: <?= $done ? 'var(--grad-3)' : 'var(--grad-1)' ?>; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-right: 15px; box-shadow: 0 10px 15px rgba(0,0,0,0.1);">
                                    <i class="mdi <?= $done ? 'mdi-check-bold' : 'mdi-account-star' ?>"></i>
                                </div>
                                <div>
                                    <div style="font-weight: 800; font-size: 15px; color: var(--royal-blue);"><?= strtoupper($s['nama']) ?></div>
                                    <span class="status-badge <?= $done ? 'badge-done' : 'badge-pending' ?>">
                                        <?= $done ? 'Verified' : 'Ready to Print' ?>
                                    </span>
                                </div>
                            </div>
                            <a href="cetak_raport_siswa.php?id_siswa=<?= $s['id'] ?>" target="_blank"
                                class="btn <?= $done ? 'btn-success' : 'btn-primary' ?>"
                                style="border-radius: 12px; font-weight: 800; background: <?= $done ? 'var(--grad-3)' : 'var(--grad-1)' ?>; border: none; padding: 8px 18px;">
                                <?= $done ? 'RE-PRINT' : 'PRINT' ?>
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function confirmReset() {
        Swal.fire({
            title: 'RESET DATA PRINT?',
            text: "Status 'Sudah Dicetak' akan dikosongkan. Lanjutkan?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#FF0080',
            cancelButtonColor: '#1B2559',
            confirmButtonText: 'YA, RESET SEKARANG!',
            cancelButtonText: 'BATAL',
            background: '#fff',
            customClass: {
                title: 'font-weight-bold',
                popup: 'border-radius-25'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Updating Database...',
                    timer: 800,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                }).then(() => {
                    location.href = 'pilih_cetak.php?id_kelas=<?= $id_kelas ?>&action=reset';
                });
            }
        })
    }
</script>