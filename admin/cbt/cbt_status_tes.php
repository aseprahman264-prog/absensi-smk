<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

// Proteksi Khusus Admin / Proktor
if (!isset($_SESSION['login']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'guru')) {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page = basename($_SERVER['PHP_SELF']);

// Durasi Masa Berlaku Token (Default: 15 Menit, bisa diubah proktor via dropdown)
if (isset($_GET['set_durasi'])) {
    $dur_in = (int)$_GET['set_durasi'];
    if (in_array($dur_in, [10, 15, 20, 30, 45, 60])) {
        $_SESSION['durasi_token_menit'] = $dur_in;
    }
    header("Location: cbt_status_tes.php");
    exit;
}
$durasi_token_menit = (int)($_SESSION['durasi_token_menit'] ?? 15);
$durasi_token_detik = $durasi_token_menit * 60;

// --- ACTION: RELEASE / SET TOKEN PER KELAS (HANYA JIKA BELUM ADA TOKEN / SUDAH KEDALUWARSA) ---
if (isset($_GET['action_release_id'])) {
    $id_target = (int)$_GET['action_release_id'];
    if ($id_target > 0) {
        // Cek apakah token saat ini masih dalam masa berlaku (countdown masih jalan)
        $q_cek = mysqli_query($conn, "SELECT token, token_updated_at FROM ujian WHERE id_ujian = '$id_target' LIMIT 1");
        $d_cek = ($q_cek && mysqli_num_rows($q_cek) > 0) ? mysqli_fetch_assoc($q_cek) : null;

        $masih_aktif = false;
        $sisa_menit_info = '';
        if ($d_cek && !empty($d_cek['token']) && !empty($d_cek['token_updated_at']) && $d_cek['token_updated_at'] !== '0000-00-00 00:00:00') {
            $sisa_cek = (strtotime($d_cek['token_updated_at']) + $durasi_token_detik) - time();
            if ($sisa_cek > 0) {
                $masih_aktif = true;
                $sisa_menit_info = gmdate("i:s", $sisa_cek);
            }
        }

        if ($masih_aktif) {
            $_SESSION['gagal'] = "Token <b>" . htmlspecialchars($d_cek['token']) . "</b> masih aktif (sisa waktu <b>$sisa_menit_info</b>). Tunggu hingga countdown habis untuk merilis ulang token.";
        } else {
            $token_baru = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6));
            $now = date('Y-m-d H:i:s');

            $update = mysqli_query($conn, "UPDATE ujian SET token = '$token_baru', status = 'Aktif', token_updated_at = '$now' WHERE id_ujian = '$id_target'");

            if ($update) {
                $_SESSION['sukses'] = "Token Ujian Berhasil Dirilis: <b>$token_baru</b><br><small>Berlaku selama <b>$durasi_token_menit menit</b> hingga pukul <b>" . date('H:i', strtotime("+$durasi_token_menit minutes")) . " WIB</b></small>";
            } else {
                $_SESSION['gagal'] = "Gagal merilis token: " . mysqli_error($conn);
            }
        }

        header("Location: cbt_status_tes.php");
        exit;
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';

// Fetch Data Ujian beserta jumlah soal, peserta aktif, dan peserta selesai
$q_ujian = mysqli_query($conn, "
    SELECT 
        u.*, 
        (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) AS total_soal,
        (SELECT COUNT(*) FROM akses_ujian_siswa aus WHERE aus.id_ujian = u.id_ujian AND aus.is_active = 1) AS total_aktif,
        (SELECT COUNT(DISTINCT nu.nisn) FROM nilai_ujian nu WHERE nu.id_ujian = u.id_ujian AND (LOWER(COALESCE(nu.status, '')) IN ('selesai', 'test selesai') OR nu.status = '1' OR (nu.waktu_selesai IS NOT NULL AND nu.waktu_selesai != '' AND nu.waktu_selesai != '0000-00-00 00:00:00'))) AS total_selesai
    FROM ujian u 
    ORDER BY u.id_ujian DESC
");
?>

<!-- CDN FLATICON UICONS & FONT POPPINS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    * {
        font-family: 'Poppins', sans-serif !important;
        box-sizing: border-box;
    }

    .anbk-header {
        background: #FFFFFF;
        padding: 18px 28px;
        border-bottom: 1px solid #E9EDF7;
        margin: -20px -25px 25px -25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .anbk-title {
        font-size: 15px;
        font-weight: 700;
        color: #1E293B;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        margin: 0;
    }

    .anbk-breadcrumb {
        font-size: 12px;
        color: #64748B;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .anbk-breadcrumb a,
    .anbk-breadcrumb a:hover,
    .anbk-breadcrumb a:focus {
        color: #64748B !important;
        text-decoration: none !important;
        font-weight: 500;
        transition: color 0.2s ease;
    }

    .anbk-breadcrumb a:hover {
        color: #475569 !important;
    }

    .anbk-breadcrumb span.sep {
        color: #CBD5E1;
    }

    .card-luxury {
        background: #FFFFFF;
        border-radius: 18px;
        padding: 22px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
    }

    .form-control-luxury {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 10px;
        padding: 5px 12px;
        font-size: 11.5px;
        font-weight: 600;
        color: #1E293B;
        height: 36px;
    }

    .table-luxury {
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .table-luxury tbody tr {
        background: #FFFFFF;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        border-radius: 10px;
        transition: transform 0.2s ease;
    }

    .table-luxury tbody tr:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
    }

    .table-luxury td {
        padding: 12px 14px;
        vertical-align: middle;
        border: none;
    }

    .table-luxury td:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }

    .table-luxury td:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    .txt-bold-title {
        font-weight: 600 !important;
        color: #0F172A !important;
        font-size: 13px !important;
    }

    .badge-kelas-solid {
        background: #2563EB;
        color: #FFFFFF !important;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
        padding: 5px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
        white-space: nowrap;
    }

    .badge-progres-pill {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
        border-radius: 50px;
        font-size: 10.5px;
        font-weight: 600;
        padding: 4px 12px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
    }

    /* TOMBOL TERKUNCI SAAT COUNTDOWN BERJALAN */
    .btn-set-locked {
        background-color: #F1F5F9;
        color: #94A3B8 !important;
        font-weight: 600;
        font-size: 11.5px;
        border-radius: 8px;
        padding: 6px 16px;
        border: 1px solid #E2E8F0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        cursor: not-allowed;
        user-select: none;
    }

    .btn-set-expired {
        background-color: #F59E0B;
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 11.5px;
        border-radius: 8px;
        padding: 6px 16px;
        border: none;
        box-shadow: 0 3px 8px rgba(245, 158, 11, 0.3);
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        text-decoration: none !important;
    }

    .btn-set-expired:hover {
        background-color: #D97706;
        transform: translateY(-1px);
        color: #FFFFFF !important;
    }

    .btn-set-gray {
        background-color: #00A3FF;
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 11.5px;
        border-radius: 8px;
        padding: 6px 20px;
        border: none;
        box-shadow: 0 3px 8px rgba(0, 163, 255, 0.3);
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        text-decoration: none !important;
    }

    .btn-set-gray:hover {
        background-color: #008BE6;
        transform: translateY(-1px);
        color: #FFFFFF !important;
    }

    .btn-rilis-gray {
        background-color: #94A3B8;
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 11.5px;
        border-radius: 8px;
        padding: 6px 18px;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none !important;
        cursor: pointer;
        box-shadow: 0 2px 6px rgba(148, 163, 184, 0.2);
    }

    .btn-rilis-gray:hover {
        background-color: #64748B;
        color: #FFFFFF !important;
    }

    .token-box-copy {
        background: #EFF6FF;
        border: 1.5px dashed #2563EB;
        border-radius: 8px;
        padding: 5px 12px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .token-box-copy:hover {
        background: #DBEAFE;
        transform: translateY(-1px);
    }

    .token-box-expired {
        background: #FEF2F2;
        border: 1.5px dashed #EF4444;
        border-radius: 8px;
        padding: 5px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #DC2626;
        font-size: 11px;
        font-weight: 600;
    }

    .token-text-display {
        font-family: 'Courier New', Courier, monospace;
        font-weight: 700;
        font-size: 14px;
        letter-spacing: 1.5px;
        color: #1E293B;
    }

    .badge-timer-live {
        font-size: 10.5px;
        font-weight: 600;
        color: #047857;
        margin-top: 4px;
        display: block;
    }

    .empty-state-container {
        padding: 40px 0;
        text-align: center;
        color: #64748B;
    }

    /* --- SWEETALERT LUX STYLING --- */
    .swal2-popup-lux {
        width: 440px !important;
        max-width: 90vw !important;
        border-radius: 18px !important;
        padding: 28px 24px 22px 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08) !important;
    }

    .swal2-confirm-lux,
    .swal2-styled.swal2-confirm {
        background: #00A3FF !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 28px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        box-shadow: 0 4px 12px rgba(0, 163, 255, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-document-signed mr-2 text-primary"></i> Status Tes & Release Token (CBT)</h5>
            <div class="anbk-breadcrumb">
                <a href="cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_status_tes.php"><i class="fi fi-rr-key mr-1"></i> Status Tes & Token</a>
            </div>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <span class="text-muted font-weight-600" style="font-size: 11.5px;"><i class="fi fi-rr-clock mr-1 text-primary"></i> Masa Berlaku Token:</span>
            <select class="form-control-luxury" onchange="window.location.href='cbt_status_tes.php?set_durasi=' + this.value">
                <option value="10" <?= ($durasi_token_menit == 10) ? 'selected' : '' ?>>10 Menit</option>
                <option value="15" <?= ($durasi_token_menit == 15) ? 'selected' : '' ?>>15 Menit</option>
                <option value="20" <?= ($durasi_token_menit == 20) ? 'selected' : '' ?>>20 Menit</option>
                <option value="30" <?= ($durasi_token_menit == 30) ? 'selected' : '' ?>>30 Menit</option>
                <option value="45" <?= ($durasi_token_menit == 45) ? 'selected' : '' ?>>45 Menit</option>
                <option value="60" <?= ($durasi_token_menit == 60) ? 'selected' : '' ?>>60 Menit</option>
            </select>
        </div>
    </div>

    <!-- TABEL STATUS TES & SET TOKEN -->
    <div class="card-luxury">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
            <h6 class="font-weight-bold d-flex align-items-center m-0" style="color: #1E293B; font-size: 13px;">
                <i class="fi fi-rr-document text-primary mr-2"></i> List Status Tes Diterbitkan Guru
            </h6>
            <small class="text-muted" style="font-size: 11.5px;">Tombol rilis terkunci selama countdown berjalan dan aktif kembali setelah <b><?= $durasi_token_menit ?> menit</b></small>
        </div>

        <div class="table-responsive">
            <table class="table table-luxury align-middle mb-0" style="font-size: 12px;">
                <thead>
                    <tr class="text-muted" style="font-size: 11px;">
                        <th class="py-2 pl-3" style="width: 45px;"><i class="fi fi-rr-list mr-1"></i> No</th>
                        <th class="py-2"><i class="fi fi-rr-document mr-1"></i> Ujian & Guru Pengampu</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-school mr-1"></i> Kelas Target</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-list-check mr-1"></i> Total Soal</th>
                        <th class="py-2 text-center"><i class="fi fi-rr-users-alt mr-1"></i> Progres Tes</th>
                        <th class="py-2 text-center" style="width: 145px;"><i class="fi fi-rr-settings mr-1"></i> Action</th>
                        <th class="py-2 text-center" style="width: 185px;"><i class="fi fi-rr-key mr-1"></i> Token Tes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($q_ujian && mysqli_num_rows($q_ujian) > 0) :
                        $no = 1;
                        $now_ts = time();
                        while ($row = mysqli_fetch_assoc($q_ujian)) :
                            $has_token  = !empty($row['token']);
                            $upd_raw    = $row['token_updated_at'] ?? '';
                            $upd_ts     = (!empty($upd_raw) && $upd_raw !== '0000-00-00 00:00:00') ? strtotime($upd_raw) : 0;
                            $sisa_detik = ($has_token && $upd_ts > 0) ? (($upd_ts + $durasi_token_detik) - $now_ts) : 0;

                            $is_valid_token = ($has_token && $sisa_detik > 0);
                            $is_expired     = ($has_token && $sisa_detik <= 0);

                            $tot_aktif   = (int)$row['total_aktif'];
                            $tot_selesai = (int)$row['total_selesai'];
                    ?>
                            <tr>
                                <td class="pl-3 font-weight-500 text-muted"><?= $no++ ?></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="txt-bold-title"><?= htmlspecialchars($row['judul_ujian']) ?></span>
                                        <small class="text-muted" style="font-size: 11px; margin-top: 2px;">
                                            <i class="fi fi-rr-user-tie text-primary mr-1"></i> <?= htmlspecialchars($row['nama_guru']) ?> (<?= htmlspecialchars($row['mapel']) ?>)
                                        </small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-kelas-solid">
                                        <i class="fi fi-rr-school"></i> <?= htmlspecialchars($row['kelas']) ?>
                                    </span>
                                </td>
                                <td class="text-center font-weight-600" style="color: #2563EB;">
                                    <?= (int)$row['total_soal'] ?> Soal
                                </td>
                                <td class="text-center">
                                    <span class="badge-progres-pill" title="Jumlah siswa selesai / siswa diaktifkan">
                                        <i class="fi fi-rr-badge-check"></i> <?= $tot_selesai ?> Selesai &bull; <?= $tot_aktif ?> Aktif
                                    </span>
                                </td>

                                <!-- TOMBOL ACTION (TERKUNCI SAAT COUNTDOWN BERJALAN) -->
                                <td class="text-center">
                                    <?php if ($is_valid_token) : ?>
                                        <button type="button" disabled class="btn-set-locked" title="Tidak dapat diubah selama countdown token masih berjalan">
                                            <i class="fi fi-rr-lock"></i> Terkunci
                                        </button>
                                    <?php elseif ($is_expired) : ?>
                                        <a href="cbt_status_tes.php?action_release_id=<?= $row['id_ujian'] ?>" class="btn-set-expired" title="Token Kedaluwarsa - Klik untuk Rilis Ulang">
                                            <i class="fi fi-rr-rotate-right"></i> Rilis Ulang
                                        </a>
                                    <?php else : ?>
                                        <a href="cbt_status_tes.php?action_release_id=<?= $row['id_ujian'] ?>" class="btn-set-gray" title="Rilis Token Pertama Kali">
                                            <i class="fi fi-rr-key"></i> Set
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <!-- TAMPILAN TOKEN & COUNTDOWN -->
                                <td class="text-center">
                                    <?php if ($is_valid_token) : ?>
                                        <div class="token-box-copy" onclick="copyToken('<?= htmlspecialchars($row['token']) ?>')" title="Klik untuk menyalin token">
                                            <span class="token-text-display"><?= htmlspecialchars($row['token']) ?></span>
                                            <i class="fi fi-rr-copy text-primary" style="font-size: 12px;"></i>
                                        </div>
                                        <span class="badge-timer-live token-countdown" data-sisa="<?= $sisa_detik ?>" data-id="<?= $row['id_ujian'] ?>">
                                            <i class="fi fi-rr-hourglass-end mr-1"></i> Sisa: <b class="cd-text"><?= gmdate("i:s", $sisa_detik) ?></b>
                                        </span>
                                    <?php elseif ($is_expired) : ?>
                                        <div class="token-box-expired" title="Token lama (<?= htmlspecialchars($row['token']) ?>) sudah melewati batas <?= $durasi_token_menit ?> menit">
                                            <i class="fi fi-rr-time-delete"></i>
                                            <span>Token Kedaluwarsa</span>
                                        </div>
                                    <?php else : ?>
                                        <a href="cbt_status_tes.php?action_release_id=<?= $row['id_ujian'] ?>" class="btn-rilis-gray">
                                            Rilis Token
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php
                        endwhile;
                    else :
                        ?>
                        <tr>
                            <td colspan="7" class="border-0">
                                <div class="empty-state-container">
                                    <i class="fi fi-rr-info text-muted d-block mb-2" style="font-size: 32px; opacity: 0.5;"></i>
                                    <div class="font-weight-bold small">Belum ada modul ujian yang dibuat oleh guru</div>
                                </div>
                            </td>
                        </tr>
                    <?php
                    endif;
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    function copyToken(tokenText) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(tokenText);
        } else {
            const el = document.createElement('textarea');
            el.value = tokenText;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
        }

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Token ' + tokenText + ' disalin!',
            showConfirmButton: false,
            timer: 1800
        });
    }

    // LIVE COUNTDOWN MASA BERLAKU TOKEN
    document.addEventListener("DOMContentLoaded", function() {
        const timers = document.querySelectorAll('.token-countdown');
        if (timers.length > 0) {
            setInterval(function() {
                timers.forEach(function(el) {
                    let sisa = parseInt(el.getAttribute('data-sisa'), 10);
                    if (sisa > 0) {
                        sisa--;
                        el.setAttribute('data-sisa', sisa);
                        let m = Math.floor(sisa / 60);
                        let s = sisa % 60;
                        let formatted = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                        let textSpan = el.querySelector('.cd-text');
                        if (textSpan) textSpan.textContent = formatted;

                        // Peringatan warna merah jika sisa waktu di bawah 2 menit
                        if (sisa <= 120) {
                            el.style.color = '#DC2626';
                        }
                    } else if (sisa === 0) {
                        el.setAttribute('data-sisa', -1);
                        location.reload();
                    }
                });
            }, 1000);
        }
    });

    $(document).ready(function() {
        <?php if (isset($_SESSION['sukses'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                html: '<?= $_SESSION['sukses'] ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-lux'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['sukses']);
        endif; ?>

        <?php if (isset($_SESSION['gagal'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                html: '<?= $_SESSION['gagal'] ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-lux'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['gagal']);
        endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>