<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// --- 1. PROSES TAMBAH ATURAN JADWAL (CREATE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_jadwal'])) {
    $hari          = mysqli_real_escape_string($conn, trim($_POST['hari'] ?? ''));
    $jam_buka      = mysqli_real_escape_string($conn, trim($_POST['jam_buka'] ?? ''));
    $jam_masuk     = mysqli_real_escape_string($conn, trim($_POST['jam_masuk'] ?? ''));
    $jam_terlambat = mysqli_real_escape_string($conn, trim($_POST['jam_terlambat'] ?? ''));
    $jam_pulang    = mysqli_real_escape_string($conn, trim($_POST['jam_pulang'] ?? ''));
    $is_libur      = isset($_POST['is_libur']) ? 1 : 0;

    // Cek duplikasi hari
    $cek_hari = mysqli_query($conn, "SELECT id FROM jadwal_absensi WHERE LOWER(hari) = LOWER('$hari')");
    if (mysqli_num_rows($cek_hari) > 0) {
        $_SESSION['error'] = "Aturan jadwal untuk hari <b>" . htmlspecialchars($hari) . "</b> sudah ada!";
        header("Location: tambah_jadwal_absensi.php");
        exit();
    }

    $insert_query = "INSERT INTO jadwal_absensi (hari, jam_buka, jam_masuk, jam_terlambat, jam_pulang, is_libur) 
                     VALUES ('$hari', '$jam_buka', '$jam_masuk', '$jam_terlambat', '$jam_pulang', '$is_libur')";

    if (mysqli_query($conn, $insert_query)) {
        $_SESSION['edited_id'] = mysqli_insert_id($conn);
        $_SESSION['sukses']    = "Aturan jam absensi hari <b>" . htmlspecialchars($hari) . "</b> berhasil ditambahkan!";
        header("Location: jadwal_absensi.php");
    } else {
        $_SESSION['error'] = "Gagal menambah jadwal: " . mysqli_error($conn);
        header("Location: tambah_jadwal_absensi.php");
    }
    exit();
}

// --- 2. PROSES UPDATE JADWAL (UPDATE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_jadwal'])) {
    $id            = (int)$_POST['id'];
    $hari          = mysqli_real_escape_string($conn, trim($_POST['hari'] ?? ''));
    $jam_buka      = mysqli_real_escape_string($conn, trim($_POST['jam_buka'] ?? ''));
    $jam_masuk     = mysqli_real_escape_string($conn, trim($_POST['jam_masuk'] ?? ''));
    $jam_terlambat = mysqli_real_escape_string($conn, trim($_POST['jam_terlambat'] ?? ''));
    $jam_pulang    = mysqli_real_escape_string($conn, trim($_POST['jam_pulang'] ?? ''));
    $is_libur      = isset($_POST['is_libur']) ? 1 : 0;

    $update_query = "UPDATE jadwal_absensi SET 
                        jam_buka      = '$jam_buka', 
                        jam_masuk     = '$jam_masuk', 
                        jam_terlambat = '$jam_terlambat', 
                        jam_pulang    = '$jam_pulang',
                        is_libur      = '$is_libur'
                     WHERE id = '$id'";

    if (mysqli_query($conn, $update_query)) {
        $_SESSION['edited_id'] = $id;
        $_SESSION['sukses']    = "Aturan jam absensi hari <b>" . htmlspecialchars($hari) . "</b> berhasil diperbarui!";
        header("Location: jadwal_absensi.php");
    } else {
        $_SESSION['error'] = "Gagal memperbarui jadwal: " . mysqli_error($conn);
        header("Location: edit_jadwal_absensi.php?id=$id");
    }
    exit();
}

// --- 3. PROSES HAPUS JADWAL (DELETE) ---
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id'])) {
    $id_hapus = (int)$_GET['id'];

    $q_hari = mysqli_query($conn, "SELECT hari FROM jadwal_absensi WHERE id = '$id_hapus'");
    $d_hari = mysqli_fetch_assoc($q_hari);
    $hari_nama = $d_hari['hari'] ?? 'yang dipilih';

    $delete_query = "DELETE FROM jadwal_absensi WHERE id = '$id_hapus'";

    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['sukses'] = "Aturan jam absensi hari <b>" . htmlspecialchars($hari_nama) . "</b> berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus jadwal: " . mysqli_error($conn);
    }
    header("Location: jadwal_absensi.php");
    exit();
}

header("Location: jadwal_absensi.php");
exit();
