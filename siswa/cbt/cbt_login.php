<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Login Siswa
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$id_user_session = (int)($_SESSION['id_user'] ?? $_SESSION['id'] ?? 0);
$id_ujian        = (int)($_GET['id_ujian'] ?? $_POST['id_ujian'] ?? 0);

if ($id_ujian <= 0) {
    header("Location: cbt_ruang_ujian.php");
    exit;
}

// Fetch Identitas Siswa
$q_siswa = mysqli_query($conn, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id = '$id_user_session' LIMIT 1");
$d_siswa = ($q_siswa && mysqli_num_rows($q_siswa) > 0) ? mysqli_fetch_assoc($q_siswa) : null;

$nis_siswa      = $d_siswa['nis'] ?? '';
$nisn_siswa     = $d_siswa['nisn'] ?? $nis_siswa;
$nis_siswa_esc  = mysqli_real_escape_string($conn, $nis_siswa);
$nisn_siswa_esc = mysqli_real_escape_string($conn, $nisn_siswa);

// Deteksi kolom akses_ujian_siswa (nis / nisn)
$cols_akses = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM akses_ujian_siswa");
if ($q_cols) {
    while ($c = mysqli_fetch_assoc($q_cols)) {
        $cols_akses[] = $c['Field'];
    }
}
$cond_akses = [];
if (in_array('nis', $cols_akses)) {
    $cond_akses[] = "(aus.nis != '' AND (aus.nis = '$nis_siswa_esc' OR aus.nis = '$nisn_siswa_esc' OR aus.nis = '$id_user_session'))";
}
if (in_array('nisn', $cols_akses)) {
    $cond_akses[] = "(aus.nisn != '' AND (aus.nisn = '$nis_siswa_esc' OR aus.nisn = '$nisn_siswa_esc' OR aus.nisn = '$id_user_session'))";
}
$where_akses_sql = !empty($cond_akses) ? implode(' OR ', $cond_akses) : "aus.nis = '$nis_siswa_esc'";

// Fetch Detail Ujian & Pengecekan Akses
$q_uj = mysqli_query($conn, "SELECT u.*, 
                             COALESCE((
                                 SELECT is_active 
                                 FROM akses_ujian_siswa aus 
                                 WHERE aus.id_ujian = u.id_ujian 
                                   AND ($where_akses_sql) 
                                 ORDER BY aus.id DESC LIMIT 1
                             ), 0) as is_act 
                             FROM ujian u 
                             WHERE u.id_ujian = '$id_ujian'");
$ujian = ($q_uj && mysqli_num_rows($q_uj) > 0) ? mysqli_fetch_assoc($q_uj) : null;

if (!$ujian) {
    $_SESSION['gagal'] = "Ujian tidak ditemukan!";
    header("Location: cbt_ruang_ujian.php");
    exit;
}

if ((int)$ujian['is_act'] !== 1) {
    $_SESSION['gagal'] = "Akses ujian ini belum diaktifkan oleh Proktor/Admin!";
    header("Location: cbt_ruang_ujian.php");
    exit;
}

// Proteksi Jadwal Ujian (Tanggal & Jam Mulai - Selesai)
$tgl_uj_db = trim($ujian['tanggal_ujian'] ?? '');
$jam_m_db  = trim($ujian['jam_mulai'] ?? '');
$jam_s_db  = trim($ujian['jam_selesai'] ?? '');
$now_ts    = time();

if (!empty($tgl_uj_db) && !empty($jam_m_db)) {
    $ts_mulai_uj = strtotime("$tgl_uj_db $jam_m_db");
    if ($now_ts < $ts_mulai_uj) {
        $_SESSION['gagal'] = "Jadwal ujian belum dimulai!";
        header("Location: cbt_ruang_ujian.php");
        exit;
    }
}

if (!empty($tgl_uj_db) && !empty($jam_s_db)) {
    $ts_selesai_uj = strtotime("$tgl_uj_db $jam_s_db");
    if ($now_ts > $ts_selesai_uj) {
        $_SESSION['gagal'] = "Waktu jadwal ujian telah berakhir!";
        header("Location: cbt_ruang_ujian.php");
        exit;
    }
}

// Cek Apakah Siswa Sudah Selesai Mengerjakan Ujian Ini
$q_cek_status = mysqli_query($conn, "SELECT status FROM nilai_ujian WHERE id_ujian = '$id_ujian' AND (nisn = '$nis_siswa_esc' OR nisn = '$nisn_siswa_esc' OR nisn = '$id_user_session') ORDER BY id_nilai DESC LIMIT 1");
$d_status = ($q_cek_status && mysqli_num_rows($q_cek_status) > 0) ? mysqli_fetch_assoc($q_cek_status) : null;
$st_curr  = strtolower(trim($d_status['status'] ?? ''));

if (in_array($st_curr, ['selesai', 'test selesai', 'sudah mengerjakan', 'finish', 'completed', '1'])) {
    $_SESSION['gagal'] = "Anda sudah menyelesaikan ujian ini!";
    header("Location: cbt_ruang_ujian.php");
    exit;
}

// Durasi Masa Berlaku Token (Default 15 menit)
$durasi_token_menit = !empty($ujian['durasi_token']) ? (int)$ujian['durasi_token'] : 15;
$durasi_token_detik = $durasi_token_menit * 60;

// PROCESS LOGIN CBT & VERIFIKASI TOKEN
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_login_cbt'])) {
    $username_input = trim($_POST['username'] ?? '');
    $password_input = trim($_POST['password'] ?? '');
    $token_input    = strtoupper(trim($_POST['token'] ?? ''));

    // Verifikasi Username/NIS
    if (strtolower($username_input) !== strtolower($nis_siswa)) {
        $error_msg = "Username / NIS tidak cocok dengan akun login Anda!";
    } else {
        // Verifikasi Password Siswa
        $pass_valid = false;
        if (!empty($d_siswa['password'])) {
            if (password_verify($password_input, $d_siswa['password']) || md5($password_input) === $d_siswa['password'] || $password_input === $d_siswa['password']) {
                $pass_valid = true;
            }
        }

        if (!$pass_valid) {
            $error_msg = "Password peserta tes salah!";
        } else {
            // Verifikasi Token Ujian & Masa Berlaku Token
            $token_db  = strtoupper(trim($ujian['token'] ?? ''));
            $upd_raw   = $ujian['token_updated_at'] ?? '';
            $upd_ts    = (!empty($upd_raw) && $upd_raw !== '0000-00-00 00:00:00') ? strtotime($upd_raw) : 0;
            $sisa_det  = ($upd_ts > 0) ? (($upd_ts + $durasi_token_detik) - time()) : 0;

            if (empty($token_db)) {
                $error_msg = "Token ujian belum dirilis oleh Proktor! Silakan tunggu proktor merilis token.";
            } elseif ($token_db !== $token_input) {
                $error_msg = "Token ujian yang Anda masukkan salah!";
            } elseif ($upd_ts > 0 && $sisa_det <= 0) {
                $error_msg = "Token ujian sudah kedaluwarsa (melebihi $durasi_token_menit menit)! Silakan minta proktor untuk merilis ulang token baru.";
            } else {
                // 1. CATAT ATAU UPDATE SESI LOGIN KE TABEL `session_login_siswa`
                $ip_client  = mysqli_real_escape_string($conn, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
                $user_agent = mysqli_real_escape_string($conn, $_SERVER['HTTP_USER_AGENT'] ?? '');
                $waktu_now  = date('Y-m-d H:i:s');

                mysqli_query($conn, "INSERT INTO session_login_siswa (nisn, id_ujian, ip_address, user_agent, waktu_login, status_session) 
                                     VALUES ('$nis_siswa_esc', '$id_ujian', '$ip_client', '$user_agent', '$waktu_now', 'aktif') 
                                     ON DUPLICATE KEY UPDATE 
                                     ip_address = '$ip_client', 
                                     user_agent = '$user_agent', 
                                     waktu_login = '$waktu_now', 
                                     status_session = 'aktif'");

                // 2. SIMPAN ATAU UPDATE STATUS PENGERJAAN DI TABEL `nilai_ujian`
                if (!$d_status) {
                    mysqli_query($conn, "INSERT INTO nilai_ujian (id_ujian, nisn, waktu_mulai, status) VALUES ('$id_ujian', '$nis_siswa_esc', '$waktu_now', 'Sedang Mengerjakan')");
                } else {
                    mysqli_query($conn, "UPDATE nilai_ujian SET status = 'Sedang Mengerjakan' WHERE id_ujian = '$id_ujian' AND (nisn = '$nis_siswa_esc' OR nisn = '$nisn_siswa_esc' OR nisn = '$id_user_session')");
                }

                header("Location: cbt_lembar_ujian.php?id=" . $id_ujian);
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Peserta Ujian | CBT</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #F0F4F9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* STYLING SWEETALERT2 LUX ERROR */
        .swal2-popup-lux-error {
            width: 350px !important;
            max-width: 90vw !important;
            border-radius: 18px !important;
            padding: 28px 24px 24px 24px !important;
            box-shadow: 0 12px 32px rgba(239, 68, 68, 0.14) !important;
            border: 1px solid #FECACA !important;
        }

        .swal2-popup-lux-error .swal2-title {
            font-size: 16px !important;
            font-weight: 700 !important;
            color: #EF4444 !important;
            margin-top: 14px !important;
            margin-bottom: 2px !important;
        }

        .swal2-popup-lux-error .swal2-html-container {
            font-size: 13px !important;
            color: #4B5563 !important;
            font-weight: 500 !important;
            margin: 6px 0 22px 0 !important;
            line-height: 1.5 !important;
        }

        .swal2-popup-lux-error .swal2-icon.swal2-error {
            border-color: #FECACA !important;
            color: #EF4444 !important;
            margin: 4px auto 0 auto !important;
            transform: scale(0.85);
        }

        .swal2-popup-lux-error .swal2-icon.swal2-error [class^='swal2-x-mark-line'] {
            background-color: #EF4444 !important;
        }

        .swal2-confirm-lux-error {
            background: #EF4444 !important;
            color: #FFFFFF !important;
            border-radius: 10px !important;
            padding: 10px 34px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            border: none !important;
            box-shadow: 0 4px 14px rgba(239, 68, 68, 0.35) !important;
            transition: all 0.2s ease !important;
            outline: none !important;
            cursor: pointer;
        }

        .swal2-confirm-lux-error:hover {
            background: #DC2626 !important;
            transform: translateY(-1px) !important;
        }

        /* STYLING SWEETALERT2 LUX WARNING (VALIDASI FIELD KOSONG) */
        .swal2-popup-lux-warning {
            width: 350px !important;
            max-width: 90vw !important;
            border-radius: 18px !important;
            padding: 28px 24px 24px 24px !important;
            box-shadow: 0 12px 32px rgba(245, 158, 11, 0.14) !important;
            border: 1px solid #FDE68A !important;
        }

        .swal2-popup-lux-warning .swal2-title {
            font-size: 16px !important;
            font-weight: 700 !important;
            color: #D97706 !important;
            margin-top: 14px !important;
            margin-bottom: 2px !important;
        }

        .swal2-popup-lux-warning .swal2-html-container {
            font-size: 13px !important;
            color: #4B5563 !important;
            font-weight: 500 !important;
            margin: 6px 0 22px 0 !important;
            line-height: 1.5 !important;
        }

        .swal2-popup-lux-warning .swal2-icon.swal2-warning {
            border-color: #FDE68A !important;
            color: #F59E0B !important;
            margin: 4px auto 0 auto !important;
            transform: scale(0.85);
        }

        .swal2-confirm-lux-warning {
            background: #F59E0B !important;
            color: #FFFFFF !important;
            border-radius: 10px !important;
            padding: 10px 34px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            border: none !important;
            box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35) !important;
            transition: all 0.2s ease !important;
            outline: none !important;
            cursor: pointer;
        }

        .swal2-confirm-lux-warning:hover {
            background: #D97706 !important;
            transform: translateY(-1px) !important;
        }

        /* STYLING SWEETALERT2 LUX LOADING SPINNER */
        .swal2-popup-lux-loading {
            width: 340px !important;
            max-width: 90vw !important;
            border-radius: 20px !important;
            padding: 30px 24px 28px 24px !important;
            box-shadow: 0 15px 35px rgba(37, 99, 235, 0.15) !important;
            border: 1px solid #E2E8F0 !important;
        }

        .swal2-popup-lux-loading .swal2-title {
            font-size: 16px !important;
            font-weight: 700 !important;
            color: #1E293B !important;
            margin-top: 10px !important;
            margin-bottom: 4px !important;
        }

        .swal2-popup-lux-loading .swal2-html-container {
            font-size: 12.5px !important;
            color: #64748B !important;
            font-weight: 500 !important;
            margin: 4px 0 0 0 !important;
            line-height: 1.5 !important;
        }

        .swal2-popup-lux-loading .swal2-loader {
            border-color: #2563EB transparent #2563EB transparent !important;
            width: 2.6em !important;
            height: 2.6em !important;
            border-width: 0.28em !important;
        }

        .card-cbt-login {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #E2E8F0;
            width: 100%;
            max-width: 440px;
            overflow: hidden;
        }

        .cbt-login-header {
            background: #2563EB;
            padding: 25px;
            color: white;
            text-align: center;
            position: relative;
        }

        .form-control-cbt {
            border-radius: 10px;
            height: 44px;
            font-size: 13px;
            font-weight: 600;
            background: #F8FAFC;
            border: 1.5px solid #CBD5E1;
        }

        .form-control-cbt:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-wrapper .form-control-cbt {
            padding-right: 44px;
        }

        .btn-toggle-eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #64748B;
            font-size: 16px;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.2s ease;
            outline: none !important;
        }

        .btn-toggle-eye:hover {
            color: #2563EB;
        }

        .form-control-token {
            background: #FFF7ED;
            border: 2px dashed #FF7A00;
            text-align: center;
            font-family: monospace;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: #C2410C;
        }

        .btn-masuk-tes {
            background: #2563EB;
            color: white;
            font-weight: 700;
            border-radius: 12px;
            height: 46px;
            font-size: 13px;
            border: none;
            width: 100%;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
            transition: all 0.2s ease;
        }

        .btn-masuk-tes:hover {
            background: #1D4ED8;
            transform: translateY(-1px);
        }
    </style>
</head>

<body>

    <div class="card-cbt-login">
        <div class="cbt-login-header">
            <i class="fi fi-rr-computer d-block mb-2" style="font-size: 36px;"></i>
            <h6 class="font-weight-bold mb-0">KONFIRMASI PESERTA TES</h6>
            <small class="text-white-50"><?= htmlspecialchars($ujian['judul_ujian']) ?></small>
        </div>

        <form id="formLoginCbt" action="cbt_login.php?id_ujian=<?= $id_ujian ?>" method="POST" class="p-4" novalidate>
            <input type="hidden" name="id_ujian" value="<?= $id_ujian ?>">
            <input type="hidden" name="btn_login_cbt" value="1">

            <div class="form-group mb-3">
                <label class="small text-muted font-weight-bold mb-1">Nama Peserta</label>
                <input type="text" class="form-control form-control-cbt" value="<?= htmlspecialchars($d_siswa['nama'] ?? '') ?>" readonly style="background: #E2E8F0; color: #475569;">
            </div>

            <div class="form-group mb-3">
                <label class="small text-muted font-weight-bold mb-1">Username / NIS Peserta</label>
                <input type="text" name="username" id="inputUsernameCbt" class="form-control form-control-cbt" placeholder="Masukkan NIS Anda" autocomplete="off">
            </div>

            <div class="form-group mb-3">
                <label class="small text-muted font-weight-bold mb-1">Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="inputPasswordCbt" class="form-control form-control-cbt" placeholder="Masukkan Password">
                    <button type="button" class="btn-toggle-eye" onclick="togglePasswordCbt()" title="Lihat / Sembunyikan Password">
                        <i class="fi fi-rr-eye" id="iconEyeCbt"></i>
                    </button>
                </div>
            </div>

            <div class="form-group mb-4">
                <label class="small text-muted font-weight-bold mb-1">Token Ujian (6 Digit Proktor)</label>
                <input type="text" name="token" id="inputTokenCbt" class="form-control form-control-cbt form-control-token" maxlength="6" placeholder="XXXXXX" autocomplete="off">
            </div>

            <div class="d-flex align-items-center justify-content-between gap-2">
                <a href="cbt_ruang_ujian.php" class="btn btn-light font-weight-bold text-muted py-2 px-3 mr-2" style="border-radius: 12px; font-size: 13px;">Batal</a>
                <button type="submit" class="btn-masuk-tes">
                    <i class="fi fi-rr-sign-in-alt mr-1"></i> SUBMIT & MULAI TES
                </button>
            </div>
        </form>
    </div>

    <script>
        function togglePasswordCbt() {
            const inputPass = document.getElementById('inputPasswordCbt');
            const iconEye = document.getElementById('iconEyeCbt');
            if (!inputPass || !iconEye) return;

            if (inputPass.type === 'password') {
                inputPass.type = 'text';
                iconEye.className = 'fi fi-rr-eye-crossed';
            } else {
                inputPass.type = 'password';
                iconEye.className = 'fi fi-rr-eye';
            }
        }

        function showFieldWarning(pesan, targetEl) {
            Swal.fire({
                icon: 'warning',
                title: 'Data Belum Lengkap!',
                text: pesan,
                confirmButtonText: 'Lengkapi Sekarang',
                customClass: {
                    popup: 'swal2-popup-lux-warning',
                    confirmButton: 'swal2-confirm-lux-warning'
                },
                buttonsStyling: false
            }).then(() => {
                if (targetEl) {
                    setTimeout(() => targetEl.focus(), 150);
                }
            });
        }

        document.addEventListener("DOMContentLoaded", () => {
            const formLogin = document.getElementById('formLoginCbt');
            if (formLogin) {
                formLogin.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const elUser = document.getElementById('inputUsernameCbt');
                    const elPass = document.getElementById('inputPasswordCbt');
                    const elToken = document.getElementById('inputTokenCbt');

                    const valUser = elUser ? elUser.value.trim() : '';
                    const valPass = elPass ? elPass.value.trim() : '';
                    const valToken = elToken ? elToken.value.trim() : '';

                    if (valUser === '') {
                        showFieldWarning('Username / NIS peserta wajib diisi terlebih dahulu!', elUser);
                        return;
                    }
                    if (valPass === '') {
                        showFieldWarning('Password peserta tes wajib diisi terlebih dahulu!', elPass);
                        return;
                    }
                    if (valToken === '') {
                        showFieldWarning('Token ujian (6 digit) dari proktor wajib diisi!', elToken);
                        return;
                    }
                    if (valToken.length < 6) {
                        showFieldWarning('Token ujian harus terdiri dari 6 karakter!', elToken);
                        return;
                    }

                    Swal.fire({
                        title: 'Memverifikasi Token...',
                        html: '<span id="loadingLoginStep">Mencocokkan identitas peserta...</span>',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        customClass: {
                            popup: 'swal2-popup-lux-loading'
                        },
                        didOpen: () => {
                            Swal.showLoading();
                            setTimeout(() => {
                                const stepEl = document.getElementById('loadingLoginStep');
                                if (stepEl) stepEl.textContent = 'Validasi token & menyiapkan lembar soal...';
                            }, 550);

                            setTimeout(() => {
                                formLogin.submit();
                            }, 1150);
                        }
                    });
                });
            }

            <?php if (!empty($error_msg)): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Masuk Tes!',
                    text: '<?= addslashes($error_msg) ?>',
                    confirmButtonText: 'Coba Lagi',
                    customClass: {
                        popup: 'swal2-popup-lux-error',
                        confirmButton: 'swal2-confirm-lux-error'
                    },
                    buttonsStyling: false
                });
            <?php endif; ?>
        });
    </script>
</body>

</html>