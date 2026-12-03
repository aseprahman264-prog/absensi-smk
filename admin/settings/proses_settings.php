<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Deteksi ID Admin (Default ke ID 3 jika session kosong)
$id_user = (isset($_SESSION['id_user'])) ? $_SESSION['id_user'] : 3;

// --- 1. PROSES UPDATE PROFIL ADMIN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_update_admin'])) {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap'] ?? ''));
    $user = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $mail = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $pass = $_POST['password_baru'] ?? '';

    $update = mysqli_query($conn, "UPDATE admin SET nama_lengkap='$nama', username='$user', email='$mail' WHERE id_user='$id_user'");

    // Update password jika diisi
    if (!empty($pass)) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE admin SET password='$hash' WHERE id_user='$id_user'");
    }

    // Upload foto admin
    if (isset($_FILES['foto']['name']) && $_FILES['foto']['name'] != "") {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $fn = "adm_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], "../assets/img/users/" . $fn)) {
                mysqli_query($conn, "UPDATE admin SET foto='$fn' WHERE id_user='$id_user'");
            }
        }
    }

    if ($update) {
        $_SESSION['sukses'] = "Profil Administrator <b>" . htmlspecialchars($user) . "</b> berhasil diperbarui!";
    } else {
        $_SESSION['error'] = "Gagal memperbarui profil admin: " . mysqli_error($conn);
    }

    header("Location: settings.php");
    exit();
}

// --- 2. PROSES UPDATE IDENTITAS SEKOLAH ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_save_school'])) {
    $ns = mysqli_real_escape_string($conn, trim($_POST['nama_sekolah'] ?? ''));
    $np = mysqli_real_escape_string($conn, trim($_POST['npsn'] ?? ''));
    $ta = mysqli_real_escape_string($conn, trim($_POST['tahun_ajaran'] ?? ''));
    $es = mysqli_real_escape_string($conn, trim($_POST['email_sekolah'] ?? ''));
    $ts = mysqli_real_escape_string($conn, trim($_POST['telp_sekolah'] ?? ''));
    $ks = mysqli_real_escape_string($conn, trim($_POST['kepsek'] ?? ''));
    $kk = mysqli_real_escape_string($conn, trim($_POST['kabupaten_kota'] ?? ''));
    $al = mysqli_real_escape_string($conn, trim($_POST['alamat'] ?? ''));

    $update_s = mysqli_query($conn, "UPDATE setting_sekolah SET 
                nama_sekolah='$ns', npsn='$np', tahun_ajaran='$ta', email_sekolah='$es', 
                telp_sekolah='$ts', kepsek='$ks', kabupaten_kota='$kk', alamat='$al' 
                WHERE id_setting=1");

    // Upload logo sekolah
    if (isset($_FILES['logo_sekolah']['name']) && $_FILES['logo_sekolah']['name'] != "") {
        $ext = strtolower(pathinfo($_FILES['logo_sekolah']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (in_array($ext, $allowed)) {
            $ln = "logo_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['logo_sekolah']['tmp_name'], "../assets/img/" . $ln)) {
                mysqli_query($conn, "UPDATE setting_sekolah SET logo_sekolah='$ln' WHERE id_setting=1");
            }
        }
    }

    if ($update_s) {
        $_SESSION['sukses'] = "Identitas sekolah <b>" . htmlspecialchars($ns) . "</b> berhasil diperbarui!";
    } else {
        $_SESSION['error'] = "Gagal menyimpan identitas sekolah: " . mysqli_error($conn);
    }

    header("Location: settings.php");
    exit();
}

// Redirect default
header("Location: settings.php");
exit();
