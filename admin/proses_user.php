<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// Proteksi Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Ambil Data Input
$aksi = isset($_REQUEST['aksi']) ? $_REQUEST['aksi'] : '';
$id   = isset($_REQUEST['id']) ? $_REQUEST['id'] : '';
$nama = isset($_POST['nama']) ? mysqli_real_escape_string($conn, $_POST['nama']) : '';
$user = isset($_POST['username']) ? mysqli_real_escape_string($conn, $_POST['username']) : '';
$role = isset($_POST['role']) ? mysqli_real_escape_string($conn, $_POST['role']) : '';
$pass = isset($_POST['password']) ? $_POST['password'] : '';

// --- NAMA KOLOM FIXED (Sesuai Struktur Abang) ---
$col_id   = 'id_user';
$col_nama = 'nama_lengkap';
$col_foto = 'foto';

$result = false;

// --- LOGIKA UPLOAD FOTO ---
$nama_file_baru = "";
if (isset($_FILES['foto']['name']) && $_FILES['foto']['name'] != "") {
    $ekstensi_boleh = array('png', 'jpg', 'jpeg', 'webp');
    $x = explode('.', $_FILES['foto']['name']);
    $ekstensi = strtolower(end($x));
    $file_tmp = $_FILES['foto']['tmp_name'];

    // Nama unik: timestamp-username.ext
    $nama_file_baru = time() . "-" . $user . "." . $ekstensi;

    if (in_array($ekstensi, $ekstensi_boleh)) {
        // Pastikan folder ini ada: ../assets/img/users/
        if (!file_exists('../assets/img/users/')) {
            mkdir('../assets/img/users/', 0777, true);
        }

        if (move_uploaded_file($file_tmp, '../assets/img/users/' . $nama_file_baru)) {
            // Hapus foto lama jika sedang EDIT
            if ($aksi == 'edit' && !empty($id)) {
                $old_data = mysqli_query($conn, "SELECT $col_foto FROM admin WHERE $col_id='$id'");
                $row_old = mysqli_fetch_assoc($old_data);
                if (!empty($row_old[$col_foto]) && file_exists('../assets/img/users/' . $row_old[$col_foto])) {
                    unlink('../assets/img/users/' . $row_old[$col_foto]);
                }
            }
        }
    }
}

// --- EKSEKUSI DATABASE ---
if ($aksi == 'tambah') {
    $password_fix = password_hash($pass, PASSWORD_DEFAULT);

    // Query INSERT: Pastikan kolom 'role' masuk
    $query = "INSERT INTO admin ($col_nama, username, password, role, $col_foto) 
              VALUES ('$nama', '$user', '$password_fix', '$role', '$nama_file_baru')";
    $result = mysqli_query($conn, $query);
} elseif ($aksi == 'edit' && !empty($id)) {
    // Update Data Utama
    $query = "UPDATE admin SET $col_nama='$nama', username='$user', role='$role' WHERE $col_id='$id'";
    $result = mysqli_query($conn, $query);

    // Update Foto jika ada yang baru
    if ($nama_file_baru != "") {
        mysqli_query($conn, "UPDATE admin SET $col_foto='$nama_file_baru' WHERE $col_id='$id'");
    }

    // Update Password jika diisi
    if (!empty($pass)) {
        $password_fix = password_hash($pass, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE admin SET password='$password_fix' WHERE $col_id='$id'");
    }
} elseif ($aksi == 'hapus' && !empty($id)) {
    // Ambil info foto sebelum hapus data
    $get_foto = mysqli_query($conn, "SELECT $col_foto FROM admin WHERE $col_id='$id'");
    $data_f = mysqli_fetch_assoc($get_foto);
    if (!empty($data_f[$col_foto]) && file_exists('../assets/img/users/' . $data_f[$col_foto])) {
        unlink('../assets/img/users/' . $data_f[$col_foto]);
    }

    $query = "DELETE FROM admin WHERE $col_id='$id'";
    $result = mysqli_query($conn, $query);
}

// --- REDIRECT ---
if ($result) {
    header("Location: users.php?status=sukses");
} else {
    // Debugging jika gagal
    die("Gagal eksekusi! Error: " . mysqli_error($conn) . " | Query: " . $query);
}
