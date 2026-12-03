<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 1. KONEKSI UTAMA
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. DETEKSI OTOMATIS NAMA KOLOM PRIMARY KEY
$res = mysqli_query($conn, "SHOW COLUMNS FROM ekskul");
$col = mysqli_fetch_array($res);
$pk  = $col['Field'] ?? 'id_ekskul';

$act = isset($_GET['act']) ? trim($_GET['act']) : '';

// --- AKSI TAMBAH EKSKUL ---
if ($act == 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama_ekskul'] ?? ''));
    $pembina  = mysqli_real_escape_string($conn, trim($_POST['id_pembina'] ?? ''));
    $kategori = mysqli_real_escape_string($conn, trim($_POST['kategori'] ?? ''));
    $hari     = mysqli_real_escape_string($conn, trim($_POST['hari'] ?? ''));
    $jam      = mysqli_real_escape_string($conn, trim($_POST['jam'] ?? ''));

    // Handle jika id_pembina kosong agar diset NULL/empty
    $pembina_val = !empty($pembina) ? "'$pembina'" : "NULL";

    $sql = "INSERT INTO ekskul (`nama_ekskul`, `id_pembina`, `kategori`, `hari`, `jam`) 
            VALUES ('$nama', $pembina_val, '$kategori', '$hari', '$jam')";

    if (mysqli_query($conn, $sql)) {
        $_SESSION['sukses'] = "Ekstrakurikuler <b>" . htmlspecialchars($nama) . "</b> berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambah ekstrakurikuler: " . mysqli_error($conn);
    }

    header("Location: ekskul.php");
    exit();
}

// --- AKSI EDIT EKSKUL ---
elseif ($act == 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_db    = mysqli_real_escape_string($conn, trim($_POST['id_database'] ?? ''));
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama_ekskul'] ?? ''));
    $pembina  = mysqli_real_escape_string($conn, trim($_POST['id_pembina'] ?? ''));
    $kategori = mysqli_real_escape_string($conn, trim($_POST['kategori'] ?? ''));
    $hari     = mysqli_real_escape_string($conn, trim($_POST['hari'] ?? ''));
    $jam      = mysqli_real_escape_string($conn, trim($_POST['jam'] ?? ''));

    $pembina_val = !empty($pembina) ? "'$pembina'" : "NULL";

    $sql = "UPDATE ekskul SET 
            `nama_ekskul` = '$nama', 
            `id_pembina`  = $pembina_val, 
            `kategori`    = '$kategori', 
            `hari`        = '$hari', 
            `jam`         = '$jam' 
            WHERE `$pk`   = '$id_db'";

    if (mysqli_query($conn, $sql)) {
        $_SESSION['sukses'] = "Data ekstrakurikuler <b>" . htmlspecialchars($nama) . "</b> berhasil diperbarui!";
    } else {
        $_SESSION['error'] = "Gagal mengedit ekstrakurikuler: " . mysqli_error($conn);
    }

    header("Location: ekskul.php");
    exit();
}

// --- AKSI HAPUS EKSKUL ---
elseif ($act == 'hapus') {
    $id_hapus = mysqli_real_escape_string($conn, trim($_GET['id'] ?? ''));

    // Ambil nama ekskul untuk notifikasi SweetAlert
    $get_name = mysqli_query($conn, "SELECT nama_ekskul FROM ekskul WHERE `$pk` = '$id_hapus'");
    $data_name = mysqli_fetch_assoc($get_name);
    $nama_deleted = $data_name['nama_ekskul'] ?? 'Ekstrakurikuler';

    $sql = "DELETE FROM ekskul WHERE `$pk` = '$id_hapus'";

    if (mysqli_query($conn, $sql)) {
        $_SESSION['sukses'] = "Ekstrakurikuler <b>" . htmlspecialchars($nama_deleted) . "</b> telah berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus ekstrakurikuler: " . mysqli_error($conn);
    }

    header("Location: ekskul.php");
    exit();
}

// REDIRECT DEFAULT
header("Location: ekskul.php");
exit();
