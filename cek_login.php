<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'includes/config.php';

if (isset($_POST['login'])) {
    $user_input     = mysqli_real_escape_string($conn, trim($_POST['user_input']));
    $password_input = $_POST['password'];
    $role_pilihan   = strtolower(trim($_POST['role_input']));

    // ===================================================
    // 1. ROLE ADMIN & PETUGAS
    // ===================================================
    if ($role_pilihan === 'admin' || $role_pilihan === 'petugas') {
        $query_admin = mysqli_query($conn, "SELECT * FROM admin WHERE (username = '$user_input' OR email = '$user_input') AND role = '$role_pilihan' LIMIT 1");

        if ($query_admin && mysqli_num_rows($query_admin) === 1) {
            $data = mysqli_fetch_assoc($query_admin);

            $is_password_correct = false;
            if (password_verify($password_input, $data['password'])) {
                $is_password_correct = true;
            } else if ($password_input === $data['password']) {
                $is_password_correct = true;
            } else if (md5($password_input) === $data['password']) {
                $is_password_correct = true;
            }

            if ($is_password_correct) {
                // CEK STATUS AKTIVASI ADMIN/PETUGAS (JIKA ADA KOLOM STATUS)
                if (isset($data['status'])) {
                    $status_adm = strtolower(trim($data['status']));
                    if ($status_adm !== 'aktif') {
                        $nama_user = !empty($data['nama_lengkap']) ? $data['nama_lengkap'] : $data['username'];
                        header("Location: login.php?status=inactive&nama=" . urlencode($nama_user));
                        exit;
                    }
                }

                if ($data['role'] === 'petugas') {
                    // --- JALUR BYPASS PETUGAS ---
                    $id_user = $data['id_user'];
                    $nama    = base64_encode($data['nama_lengkap']);
                    $time    = time();
                    $token   = md5($id_user . $time . "SALTASEPRAHMAN2026");

                    header("Location: login.php?status=success_login&role=petugas&uid=" . $id_user . "&usr=" . $nama . "&t=" . $time . "&tok=" . $token);
                    exit;
                } else {
                    // Admin Session
                    $_SESSION['login']   = true;
                    $_SESSION['id_user'] = $data['id_user'];
                    $_SESSION['nama']    = $data['nama_lengkap'];
                    $_SESSION['role']    = $data['role'];

                    header("Location: login.php?status=success_login&role=admin");
                    exit;
                }
            }
        }
    }

    // ===================================================
    // 2. ROLE GURU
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

                $_SESSION['login']   = true;
                $_SESSION['id_user'] = isset($data_g['id']) ? $data_g['id'] : $data_g['nip'];
                $_SESSION['nip']     = $data_g['nip'];
                $_SESSION['nama']    = $data_g['nama'];
                $_SESSION['role']    = 'guru';

                header("Location: login.php?status=success_login&role=guru");
                exit;
            }
        }
    }

    // ===================================================
    // 3. ROLE SISWA (PENGECEKAN KETAT STATUS AKTIF)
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

                $_SESSION['login']   = true;
                $_SESSION['id_user'] = $data_s['id'];
                $_SESSION['nis']     = $data_s['nis'];
                $_SESSION['nama']    = $data_s['nama'];
                $_SESSION['role']    = 'siswa';

                header("Location: login.php?status=success_login&role=siswa");
                exit;
            }
        }
    }

    // Jika tidak ditemukan atau password salah
    header("Location: login.php?status=error");
    exit;
}
