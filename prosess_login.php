<?php
session_start();
include 'includes/config.php';

if (isset($_POST['login'])) {
    $user_input = mysqli_real_escape_string($conn, $_POST['user_input']);
    $password_input = $_POST['password'];

    // --- TAHAP 1: CEK TABEL ADMIN ---
    $query_admin = mysqli_query($conn, "SELECT * FROM admin WHERE (username = '$user_input' OR email = '$user_input') LIMIT 1");
    if (mysqli_num_rows($query_admin) === 1) {
        $data = mysqli_fetch_assoc($query_admin);
        if (password_verify($password_input, $data['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['id_user'] = $data['id_admin'];
            $_SESSION['nama'] = $data['nama_admin'];
            $_SESSION['role'] = 'admin';
            header("Location: admin/dashboard.php");
            exit;
        }
    }

    // --- TAHAP 2: CEK TABEL GURU ---
    $query_guru = mysqli_query($conn, "SELECT * FROM guru WHERE (username = '$user_input' OR email = '$user_input') LIMIT 1");
    if (mysqli_num_rows($query_guru) === 1) {
        $data = mysqli_fetch_assoc($query_guru);
        if (password_verify($password_input, $data['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['id_user'] = $data['id_guru'];
            $_SESSION['nama'] = $data['nama'];
            $_SESSION['role'] = 'guru';
            header("Location: guru/dashboard.php");
            exit;
        }
    }

    // --- TAHAP 3: CEK TABEL SISWA ---
    $query_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE (nis = '$user_input' OR email = '$user_input') LIMIT 1");
    if (mysqli_num_rows($query_siswa) === 1) {
        $data = mysqli_fetch_assoc($query_siswa);
        if (password_verify($password_input, $data['password'])) {
            // Khusus siswa, cek status aktif
            if ($data['status'] !== 'aktif') {
                header("Location: login.php?pesan=nonaktif");
                exit;
            }
            $_SESSION['login'] = true;
            $_SESSION['id_user'] = $data['id'];
            $_SESSION['nama'] = $data['nama'];
            $_SESSION['role'] = 'siswa';
            header("Location: siswa/dashboard.php");
            exit;
        }
    }

    // JIKA TIDAK ADA YANG COCOK
    header("Location: login.php?pesan=gagal");
    exit;
}
