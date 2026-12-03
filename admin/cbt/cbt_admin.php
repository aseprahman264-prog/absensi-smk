<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

// Proteksi Khusus Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit;
}

// -----------------------------------------------------------------------------
// STRUCTURAL DB AUTO-CHECK (Memastikan Kolom Waktu Token & Status Akses Tersedia)
// -----------------------------------------------------------------------------
@mysqli_query($conn, "ALTER TABLE ujian ADD COLUMN IF NOT EXISTS token_updated_at DATETIME NULL");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS akses_ujian_siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_ujian INT NOT NULL,
    nisn VARCHAR(50) NOT NULL,
    is_active TINYINT(1) DEFAULT 0,
    UNIQUE KEY (id_ujian, nisn)
)");

// -----------------------------------------------------------------------------
// 1. HANDLER GENERATE / RELEASE TOKEN BARU (MANUAL ATAU AUTO BY AJAX)
// -----------------------------------------------------------------------------
if (isset($_POST['btn_release_token']) || isset($_GET['ajax_release_token'])) {
    $id_ujian = (int)($_POST['id_ujian'] ?? $_GET['id_ujian'] ?? 0);
    if ($id_ujian > 0) {
        $token_baru = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6));
        $now = date('Y-m-d H:i:s');

        $update = mysqli_query($conn, "UPDATE ujian SET token = '$token_baru', status = 'Aktif', token_updated_at = '$now' WHERE id_ujian = '$id_ujian'");

        if (isset($_GET['ajax_release_token'])) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'token' => $token_baru, 'time' => $now]);
            exit;
        }

        if ($update) {
            $_SESSION['sukses'] = "Token Ujian Berhasil Diterbitkan: <b>$token_baru</b>";
            header("Location: cbt_admin.php?id_ujian=" . $id_ujian);
            exit;
        } else {
            $_SESSION['gagal'] = "Gagal mengupdate token: " . mysqli_error($conn);
        }
    }
}

// -----------------------------------------------------------------------------
// 2. HANDLER TOGGLE AKTIVASI AKSES SISWA (SINGLE / BULK)
// -----------------------------------------------------------------------------
if (isset($_GET['toggle_akses'])) {
    $nisn     = mysqli_real_escape_string($conn, $_GET['toggle_akses']);
    $id_ujian = (int)$_GET['id_ujian'];
    $status   = (int)$_GET['status']; // 1 = Aktifkan, 0 = Nonaktifkan

    $query = mysqli_query($conn, "INSERT INTO akses_ujian_siswa (id_ujian, nisn, is_active) 
                                  VALUES ('$id_ujian', '$nisn', '$status') 
                                  ON DUPLICATE KEY UPDATE is_active = '$status'");

    if ($query) {
        $_SESSION['sukses'] = "Status akses siswa ($nisn) berhasil diperbarui!";
    } else {
        $_SESSION['gagal'] = "Gagal memperbarui akses siswa: " . mysqli_error($conn);
    }
    header("Location: cbt_admin.php?id_ujian=" . $id_ujian);
    exit;
}

// Bulk Toggle Akses Semua Siswa di Kelas Ini
if (isset($_POST['btn_bulk_akses'])) {
    $id_ujian = (int)$_POST['id_ujian'];
    $status   = (int)$_POST['status_bulk']; // 1 = Aktifkan Semua, 0 = Matikan Semua
    $kelas    = mysqli_real_escape_string($conn, $_POST['kelas_target']);

    $q_siswa_kelas = mysqli_query($conn, "SELECT nisn FROM siswa WHERE kelas = '$kelas'");
    if ($q_siswa_kelas && mysqli_num_rows($q_siswa_kelas) > 0) {
        while ($s = mysqli_fetch_assoc($q_siswa_kelas)) {
            $n_siswa = mysqli_real_escape_string($conn, $s['nisn']);
            mysqli_query($conn, "INSERT INTO akses_ujian_siswa (id_ujian, nisn, is_active) 
                                 VALUES ('$id_ujian', '$n_siswa', '$status') 
                                 ON DUPLICATE KEY UPDATE is_active = '$status'");
        }
        $_SESSION['sukses'] = ($status == 1) ? "Seluruh siswa kelas $kelas berhasil DIAKTIFKAN!" : "Seluruh akses siswa kelas $kelas berhasil DINONAKTIFKAN!";
    }
    header("Location: cbt_admin.php?id_ujian=" . $id_ujian);
    exit;
}

// -----------------------------------------------------------------------------
// 3. RELEASE / RESET STATUS SISWA (RESET NILAI & JAWABAN)
// -----------------------------------------------------------------------------
if (isset($_GET['release_nisn'])) {
    $nisn     = mysqli_real_escape_string($conn, $_GET['release_nisn']);
    $id_ujian = (int)$_GET['id_ujian'];

    $del_nilai   = mysqli_query($conn, "DELETE FROM nilai_ujian WHERE nisn = '$nisn' AND id_ujian = '$id_ujian'");
    $del_jawaban = mysqli_query($conn, "DELETE FROM jawaban_siswa WHERE nisn = '$nisn' AND id_ujian = '$id_ujian'");

    if ($del_nilai) {
        $_SESSION['sukses'] = "Akses pengerjaan siswa (NISN: $nisn) berhasil di-reset!";
        header("Location: cbt_admin.php?id_ujian=" . $id_ujian);
        exit;
    } else {
        $_SESSION['gagal'] = "Gagal memproses reset pengerjaan siswa: " . mysqli_error($conn);
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';

// Ambil list ujian dari seluruh Guru
$q_ujian = mysqli_query($conn, "SELECT u.*, (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal FROM ujian u ORDER BY u.id_ujian DESC");

// Ujian terpilih untuk monitoring
$id_selected = $_GET['id_ujian'] ?? null;
$ujian_detail = null;
$sisa_detik_token = 180; // Default 3 Menit (180 Detik)

if ($id_selected) {
    $id_selected = (int)$id_selected;
    $ujian_detail = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$id_selected'"));

    // Hitung Sisa Waktu Token 3 Menit
    if (!empty($ujian_detail['token_updated_at'])) {
        $last_update = strtotime($ujian_detail['token_updated_at']);
        $diff = time() - $last_update;
        $sisa_detik_token = max(0, 180 - $diff);
    }
}
?>

<!-- CDN FLATICON UICONS & LUXURY STYLING -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="../../assets/css/luxury-table.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    .card-luxury {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 28px;
        border: 1px solid #E9EDF7;
        box-shadow: 0 10px 30px rgba(112, 144, 176, 0.08);
    }

    .token-box-display {
        background: linear-gradient(135deg, #111827 0%, #1F2937 100%);
        color: #05CD99;
        font-family: 'Courier New', Courier, monospace;
        font-size: 28px;
        font-weight: 800;
        letter-spacing: 6px;
        padding: 12px 24px;
        border-radius: 16px;
        border: 2px dashed #05CD99;
        display: inline-block;
        box-shadow: 0 8px 20px rgba(5, 205, 153, 0.2);
    }

    .form-control-luxury {
        background: #F9FAFD;
        border: 1.5px solid #E0E5F2;
        border-radius: 14px;
        padding: 10px 16px;
        font-size: 13px;
        font-weight: 600;
        color: #1B2559;
        height: 48px;
    }

    .btn-release {
        background: linear-gradient(135deg, #05CD99 0%, #00EBAC 100%);
        color: #FFFFFF !important;
        border: none;
        border-radius: 50px;
        height: 44px;
        font-size: 12px;
        font-weight: 700;
        box-shadow: 0 6px 16px rgba(5, 205, 153, 0.35);
        transition: all 0.3s ease;
    }

    .btn-release:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(5, 205, 153, 0.45);
    }

    /* Switch Custom Active */
    .switch-custom {
        position: relative;
        display: inline-block;
        width: 44px;
        height: 22px;
    }

    .switch-custom input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider-custom {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #CBD5E1;
        transition: .3s;
        border-radius: 34px;
    }

    .slider-custom:before {
        position: absolute;
        content: "";
        height: 16px;
        width: 16px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .3s;
        border-radius: 50%;
    }

    input:checked+.slider-custom {
        background-color: #10B981;
    }

    input:checked+.slider-custom:before {
        transform: translateX(22px);
    }
</style>

<div class="main-content">

    <!-- HEADER PAGE -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-blue mr-2"><i class="fi fi-rr-key"></i></span>
                Pusat Kontrol, Token & Aktivasi Siswa CBT
            </h4>
            <p class="text-muted m-0 small mt-1" style="font-size: 11px;">
                Kelola rilis token otomatis (per 3 menit), aktivasi akses pengerjaan siswa, dan reset riwayat ujian.
            </p>
        </div>
    </div>

    <!-- ROW TOKEN RELEASE & DAFTAR UJIAN -->
    <div class="row mb-4">

        <!-- PANEL RILIS TOKEN -->
        <div class="col-lg-5 mb-4 mb-lg-0">
            <div class="card-luxury">
                <h6 class="font-weight-bold d-flex align-items-center mb-3" style="color: #1B2559; font-size: 15px;">
                    <span class="icon-badge icon-badge-sm badge-grad-cyan mr-2"><i class="fi fi-rr-lock"></i></span> Release Token Ujian
                </h6>

                <form action="cbt_admin.php" method="POST" id="formToken">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold small text-uppercase" style="color: #1B2559; font-size: 10px;">Pilih Ujian (Masuk dari Guru)</label>
                        <select name="id_ujian" class="form-control-luxury w-100" required onchange="location = 'cbt_admin.php?id_ujian=' + this.value;">
                            <option value="">-- Pilih Paket Ujian --</option>
                            <?php
                            if ($q_ujian && mysqli_num_rows($q_ujian) > 0) :
                                mysqli_data_seek($q_ujian, 0);
                                while ($u = mysqli_fetch_assoc($q_ujian)) :
                                    $sel = ($u['id_ujian'] == $id_selected) ? 'selected' : '';
                            ?>
                                    <option value="<?= $u['id_ujian'] ?>" <?= $sel ?>>
                                        [Kelas <?= $u['kelas'] ?>] <?= htmlspecialchars($u['judul_ujian']) ?> - <?= htmlspecialchars($u['mapel']) ?> (<?= $u['total_soal'] ?> Soal)
                                    </option>
                            <?php
                                endwhile;
                            endif;
                            ?>
                        </select>
                    </div>

                    <?php if ($ujian_detail) : ?>
                        <input type="hidden" name="id_ujian" id="id_ujian_val" value="<?= $ujian_detail['id_ujian'] ?>">
                        <div class="text-center my-3">
                            <small class="text-muted d-block mb-1 font-weight-bold" style="font-size: 10px; letter-spacing: 1px;">TOKEN AKTIF SAAT INI</small>
                            <div class="token-box-display" id="token_box">
                                <?= !empty($ujian_detail['token']) ? htmlspecialchars($ujian_detail['token']) : 'BELUM ADA' ?>
                            </div>

                            <!-- TIMER COUNTDOWN RELEASE TOKEN (3 MENIT SEKALI) -->
                            <div class="mt-3 p-2 bg-light rounded-pill border d-flex align-items-center justify-content-center" style="font-size: 11px;">
                                <i class="fi fi-rr-clock text-warning mr-2"></i> Auto Release Token dalam:
                                <b id="timer_token" class="text-danger ml-1 font-weight-bold">03:00</b>
                            </div>
                        </div>

                        <button type="submit" name="btn_release_token" class="btn btn-release btn-block font-weight-bold d-flex align-items-center justify-content-center">
                            <span class="icon-badge icon-badge-sm badge-grad-green mr-2" style="width: 18px; height: 18px; font-size: 9px; background: rgba(255,255,255,0.25);"><i class="fi fi-rr-refresh"></i></span>
                            RELEASE TOKEN SEKARANG (MANUAL)
                        </button>
                    <?php else : ?>
                        <div class="alert alert-light border text-center small text-muted my-3" style="border-radius: 12px;">
                            Pilih paket ujian terlebih dahulu untuk merilis token.
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- PANEL RINGKASAN MONITORING -->
        <div class="col-lg-7">
            <div class="card-luxury h-100">
                <h6 class="font-weight-bold d-flex align-items-center mb-3" style="color: #1B2559; font-size: 15px;">
                    <span class="icon-badge icon-badge-sm badge-grad-purple mr-2"><i class="fi fi-rr-document"></i></span> Ujian Diterbitkan Guru
                </h6>

                <div class="table-responsive">
                    <table class="table table-hover table-luxury align-middle mb-0" style="font-size: 11px;">
                        <thead>
                            <tr class="text-muted uppercase" style="background: #F9FAFD;">
                                <th class="border-0 py-2 pl-3">Ujian & Guru Pengampu</th>
                                <th class="border-0 py-2 text-center">Kelas</th>
                                <th class="border-0 py-2 text-center">Total Soal</th>
                                <th class="border-0 py-2 text-center">Token Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($q_ujian && mysqli_num_rows($q_ujian) > 0) :
                                mysqli_data_seek($q_ujian, 0);
                                while ($row = mysqli_fetch_assoc($q_ujian)) :
                            ?>
                                    <tr>
                                        <td class="py-2 pl-3">
                                            <span class="font-weight-bold text-dark d-block"><?= htmlspecialchars($row['judul_ujian']) ?></span>
                                            <small class="text-muted"><i class="fi fi-rr-user-tie"></i> <?= htmlspecialchars($row['nama_guru']) ?> (<?= htmlspecialchars($row['mapel']) ?>)</small>
                                        </td>
                                        <td class="py-2 text-center">
                                            <span class="badge badge-light text-primary font-weight-bold" style="border: 1px solid #BFDBFE;">Kelas <?= htmlspecialchars($row['kelas']) ?></span>
                                        </td>
                                        <td class="py-2 text-center font-weight-bold" style="color: #4318FF;">
                                            <?= (int)$row['total_soal'] ?> Soal
                                        </td>
                                        <td class="py-2 text-center">
                                            <?php if (!empty($row['token'])) : ?>
                                                <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 10px; font-family: monospace;">
                                                    <?= htmlspecialchars($row['token']) ?>
                                                </span>
                                            <?php else : ?>
                                                <span class="badge badge-secondary px-2 py-1" style="border-radius: 6px; font-size: 10px;">Kosong</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                            <?php
                                endwhile;
                            else :
                                echo "<tr><td colspan='4' class='text-center py-3 text-muted'>Belum ada modul ujian yang dibuat guru</td></tr>";
                            endif;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- TABEL MONITORING & AKTIVASI AKSES SISWA -->
    <?php if ($ujian_detail) : ?>
        <div class="card-luxury">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h6 class="font-weight-bold d-flex align-items-center m-0" style="color: #1B2559; font-size: 15px;">
                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-users"></i></span> Aktivasi Akses & Monitor Siswa Ujian
                    </h6>
                    <small class="text-muted">Aktifkan saklar agar siswa dapat mengakses halaman pengerjaan ujian.</small>
                </div>

                <!-- BULK BUTTON (AKTIFKAN / NONAKTIFKAN SEMUA SISWA SEKALIGUS) -->
                <div class="d-flex align-items-center gap-2">
                    <form action="cbt_admin.php?id_ujian=<?= $id_selected ?>" method="POST" class="d-inline">
                        <input type="hidden" name="id_ujian" value="<?= $id_selected ?>">
                        <input type="hidden" name="kelas_target" value="<?= htmlspecialchars($ujian_detail['kelas']) ?>">
                        <input type="hidden" name="status_bulk" value="1">
                        <button type="submit" name="btn_bulk_akses" class="btn btn-sm btn-success rounded-pill font-weight-bold px-3" style="font-size: 11px;">
                            <i class="fi fi-rr-check-circle mr-1"></i> Aktifkan Semua Siswa
                        </button>
                    </form>
                    <form action="cbt_admin.php?id_ujian=<?= $id_selected ?>" method="POST" class="d-inline ml-1">
                        <input type="hidden" name="id_ujian" value="<?= $id_selected ?>">
                        <input type="hidden" name="kelas_target" value="<?= htmlspecialchars($ujian_detail['kelas']) ?>">
                        <input type="hidden" name="status_bulk" value="0">
                        <button type="submit" name="btn_bulk_akses" class="btn btn-sm btn-outline-danger rounded-pill font-weight-bold px-3" style="font-size: 11px;">
                            <i class="fi fi-rr-cross-circle mr-1"></i> Nonaktifkan Semua
                        </button>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-luxury align-middle mb-0" style="font-size: 12px;">
                    <thead>
                        <tr class="text-muted uppercase" style="background: #F9FAFD;">
                            <th class="border-0 py-3 pl-3">Siswa</th>
                            <th class="border-0 py-3 text-center">NISN / Kelas</th>
                            <th class="border-0 py-3 text-center">Akses Ujian (Aktifkan)</th>
                            <th class="border-0 py-3 text-center">Status Pengerjaan</th>
                            <th class="border-0 py-3 text-center">Nilai Akhir</th>
                            <th class="border-0 py-3 text-center">Aksi Reset</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $kelas_ujian = mysqli_real_escape_string($conn, $ujian_detail['kelas']);

                        // Query Siswa + Status Akses + Status Pengerjaan
                        $q_siswa = mysqli_query($conn, "SELECT s.*, n.nilai_akhir, n.status AS status_ujian, COALESCE(a.is_active, 0) AS status_akses 
                                                       FROM siswa s 
                                                       LEFT JOIN nilai_ujian n ON s.nisn = n.nisn AND n.id_ujian = '$id_selected' 
                                                       LEFT JOIN akses_ujian_siswa a ON s.nisn = a.nisn AND a.id_ujian = '$id_selected'
                                                       WHERE s.kelas = '$kelas_ujian' 
                                                       ORDER BY s.nama_siswa ASC");

                        if ($q_siswa && mysqli_num_rows($q_siswa) > 0) :
                            while ($s = mysqli_fetch_assoc($q_siswa)) :
                                $status = $s['status_ujian'] ?? 'Belum Ujian';
                                $nama_siswa_safe = htmlspecialchars($s['nama_siswa'] ?? $s['nama'] ?? 'Siswa');
                                $nisn_siswa = htmlspecialchars($s['nisn']);
                                $is_active = (int)$s['status_akses'];
                        ?>
                                <tr>
                                    <td class="py-3 pl-3">
                                        <p class="m-0 font-weight-bold" style="color: #1B2559;"><?= $nama_siswa_safe ?></p>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="text-muted font-weight-bold"><?= $nisn_siswa ?></span> / <b>Kelas <?= htmlspecialchars($s['kelas']) ?></b>
                                    </td>

                                    <!-- SAKLAR / TOGGLE AKTIVASI SISWA -->
                                    <td class="py-3 text-center">
                                        <div class="d-flex align-items-center justify-content-center">
                                            <label class="switch-custom mb-0 mr-2">
                                                <input type="checkbox" <?= ($is_active == 1) ? 'checked' : '' ?> onchange="toggleAkses('<?= $nisn_siswa ?>', '<?= $id_selected ?>', this.checked ? 1 : 0)">
                                                <span class="slider-custom"></span>
                                            </label>
                                            <span class="badge <?= ($is_active == 1) ? 'badge-success' : 'badge-light text-muted border' ?>" style="font-size: 10px;">
                                                <?= ($is_active == 1) ? 'BISA AKSES' : 'TERKUNCI' ?>
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-3 text-center">
                                        <?php if ($status === 'Selesai') : ?>
                                            <span class="badge badge-success px-3 py-1 font-weight-bold" style="border-radius: 8px; font-size: 11px;">
                                                <i class="fi fi-rr-check-circle mr-1"></i> SELESAI
                                            </span>
                                        <?php elseif ($status === 'Sedang Mengerjakan') : ?>
                                            <span class="badge badge-warning text-dark px-3 py-1 font-weight-bold" style="border-radius: 8px; font-size: 11px;">
                                                <i class="fi fi-rr-time-fast mr-1"></i> SEDANG UJIAN
                                            </span>
                                        <?php else : ?>
                                            <span class="badge badge-secondary px-3 py-1 font-weight-bold" style="border-radius: 8px; font-size: 11px;">
                                                <i class="fi fi-rr-cross-circle mr-1"></i> BELUM UJIAN
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 text-center font-weight-bold" style="color: #2563EB; font-size: 14px;">
                                        <?= ($s['nilai_akhir'] !== null) ? (float)$s['nilai_akhir'] : '-' ?>
                                    </td>
                                    <td class="py-3 text-center">
                                        <?php if ($status !== 'Belum Ujian') : ?>
                                            <button type="button" onclick="confirmRelease('<?= $nisn_siswa ?>', '<?= $id_selected ?>', '<?= addslashes($nama_siswa_safe) ?>')" class="btn btn-sm btn-outline-danger rounded-pill font-weight-bold px-3" style="font-size: 10px;">
                                                <i class="fi fi-rr-refresh mr-1"></i> Reset Pengerjaan
                                            </button>
                                        <?php else : ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                        <?php
                            endwhile;
                        else :
                            echo "<tr><td colspan='6' class='text-center py-4 text-muted small'>Tidak ada data siswa terdaftar di kelas $kelas_ujian</td></tr>";
                        endif;
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

<script>
    // 1. DYNAMIC AUTO REFRESH TOKEN (EVERY 3 MINUTES = 180 SECONDS)
    let sisaWaktu = <?= (int)$sisa_detik_token ?>;
    let idUjianSelect = <?= (int)($id_selected ?? 0) ?>;

    function updateTimerDisplay() {
        let menit = Math.floor(sisaWaktu / 60);
        let detik = sisaWaktu % 60;
        let strTimer = (menit < 10 ? "0" + menit : menit) + ":" + (detik < 10 ? "0" + detik : detik);
        $('#timer_token').text(strTimer);

        if (sisaWaktu <= 0) {
            if (idUjianSelect > 0) {
                // Auto Ajax Release Token
                $.ajax({
                    url: 'cbt_admin.php?ajax_release_token=1&id_ujian=' + idUjianSelect,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (res.status === 'success') {
                            $('#token_box').text(res.token);
                            sisaWaktu = 180; // Reset ke 3 Menit
                            const Toast = Swal.mixin({
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true
                            });
                            Toast.fire({
                                icon: 'info',
                                title: 'Token Ujian Otomatis Didepan (Auto Release): ' + res.token
                            });
                        }
                    }
                });
            } else {
                sisaWaktu = 180;
            }
        } else {
            sisaWaktu--;
        }
    }

    if (idUjianSelect > 0) {
        setInterval(updateTimerDisplay, 1000);
    }

    // 2. TOGGLE AKTIVASI AKSES SISWA
    function toggleAkses(nisn, idUjian, status) {
        window.location.href = `cbt_admin.php?toggle_akses=${nisn}&id_ujian=${idUjian}&status=${status}`;
    }

    // 3. RESET AKSES PENGERJAAN
    function confirmRelease(nisn, idUjian, namaSiswa) {
        Swal.fire({
            title: 'Reset Pengerjaan Siswa?',
            html: `Status & jawaban siswa <b>${namaSiswa}</b> akan di-reset agar siswa dapat ujian kembali dari awal.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            cancelButtonColor: '#A3AED0',
            confirmButtonText: 'Ya, Reset!',
            cancelButtonText: 'Batal',
            borderRadius: '16px'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `cbt_admin.php?release_nisn=${nisn}&id_ujian=${idUjian}`;
            }
        });
    }

    $(document).ready(function() {
        <?php if (isset($_SESSION['sukses'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                html: '<?= $_SESSION['sukses'] ?>',
                borderRadius: '16px',
                confirmButtonColor: '#2563EB'
            });
        <?php unset($_SESSION['sukses']);
        endif; ?>

        <?php if (isset($_SESSION['gagal'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                html: '<?= $_SESSION['gagal'] ?>',
                borderRadius: '16px',
                confirmButtonColor: '#EF4444'
            });
        <?php unset($_SESSION['gagal']);
        endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>