<?php
// lms/lms_cek_login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../includes/config.php';

if (isset($_POST['login_lms'])) {
    $user_input     = mysqli_real_escape_string($conn, trim($_POST['user_input']));
    $password_input = $_POST['password'];
    $role_pilihan   = strtolower(trim($_POST['role_input']));

    // ===================================================
    // 1. ROLE SISWA LMS
    // ===================================================
    if ($role_pilihan === 'siswa') {
        // Query mencocokkan NIS atau Email dari tabel siswa
        $query_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE (nis = '$user_input' OR email = '$user_input') LIMIT 1");

        if ($query_siswa && mysqli_num_rows($query_siswa) === 1) {
            $data_s = mysqli_fetch_assoc($query_siswa);
            $pass_db = $data_s['password'];

            $is_pass_correct = false;
            // 1. Cek jika password kosong/NULL di DB, izinkan login pakai NIS
            if (empty($pass_db) && $password_input === $data_s['nis']) {
                $is_pass_correct = true;
            }
            // 2. Cek BCRYPT (password_hash)
            else if (password_verify($password_input, $pass_db)) {
                $is_pass_correct = true;
            }
            // 3. Cek Plain Text
            else if ($password_input === $pass_db) {
                $is_pass_correct = true;
            }
            // 4. Cek MD5
            else if (md5($password_input) === $pass_db) {
                $is_pass_correct = true;
            }
            // 5. Cek jika password di DB diset sama dengan NIS
            else if ($password_input === $data_s['nis']) {
                $is_pass_correct = true;
            }

            if ($is_pass_correct) {
                // CEK KETAT STATUS AKTIVASI SISWA (HARUS 'aktif')
                $status_siswa = strtolower(trim($data_s['status'] ?? $data_s['status_siswa'] ?? 'aktif'));
                if ($status_siswa !== 'aktif') {
                    header("Location: login.php?status=inactive&nama=" . urlencode($data_s['nama']));
                    exit;
                }

                // SESSION MANDIRI MANDIRI MODUL LMS
                $_SESSION['lms_login']   = true;
                $_SESSION['lms_id_user'] = $data_s['id'];
                $_SESSION['lms_nis']     = $data_s['nis'];
                $_SESSION['lms_nama']    = $data_s['nama'];
                $_SESSION['lms_role']    = 'siswa';

                // Lempar balik ke lms/login.php agar SweetAlert Spinner + Confetti Aktif
                header("Location: login.php?status=success_login&role=siswa");
                exit;
            }
        }
    }

    // ===================================================
    // 2. ROLE GURU LMS
    // ===================================================
    if ($role_pilihan === 'guru') {
        $query_guru = mysqli_query($conn, "SELECT * FROM guru WHERE (nip = '$user_input' OR username = '$user_input' OR email = '$user_input') LIMIT 1");

        if ($query_guru && mysqli_num_rows($query_guru) === 1) {
            $data_g = mysqli_fetch_assoc($query_guru);

            $is_pass_correct = false;
            if (password_verify($password_input, $data_g['password'])) {
                $is_pass_correct = true;
            } else if ($password_input === $data_g['password']) {
                $is_pass_correct = true;
            } else if (md5($password_input) === $data_g['password']) {
                $is_pass_correct = true;
            }

            if ($is_pass_correct) {
                // CEK STATUS AKTIVASI GURU
                if (isset($data_g['status'])) {
                    $status_guru = strtolower(trim($data_g['status']));
                    if ($status_guru !== 'aktif') {
                        header("Location: login.php?status=inactive&nama=" . urlencode($data_g['nama']));
                        exit;
                    }
                }

                $_SESSION['lms_login']   = true;
                $_SESSION['lms_id_user'] = isset($data_g['id']) ? $data_g['id'] : $data_g['nip'];
                $_SESSION['lms_nip']     = $data_g['nip'];
                $_SESSION['lms_nama']    = $data_g['nama'];
                $_SESSION['lms_role']    = 'guru';

                header("Location: login.php?status=success_login&role=guru");
                exit;
            }
        }
    }

    // Jika Kredensial Salah / Tidak Ditemukan
    header("Location: login.php?status=error");
    exit;
} else {
    header("Location: login.php");
    exit;
}
