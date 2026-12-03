<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Pastikan ada request POST[cite: 12]
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ambil nilai aksi, jika tidak ada set default kosong[cite: 12]
    $aksi = isset($_POST['aksi']) ? trim($_POST['aksi']) : '';

    // Bersihkan data input lainnya[cite: 12]
    $kode_ruangan = mysqli_real_escape_string($conn, isset($_POST['kode_ruangan']) ? trim($_POST['kode_ruangan']) : '');
    $nama_ruangan = mysqli_real_escape_string($conn, isset($_POST['nama_ruangan']) ? trim($_POST['nama_ruangan']) : '');
    $kapasitas    = (int)(isset($_POST['kapasitas']) ? $_POST['kapasitas'] : 0);
    $id_kelas     = isset($_POST['id_kelas']) && $_POST['id_kelas'] !== '' ? mysqli_real_escape_string($conn, trim($_POST['id_kelas'])) : '';

    // --- LOGIKA TAMBAH ---[cite: 12]
    if ($aksi === 'tambah') {
        if ($kode_ruangan === '' || $nama_ruangan === '' || $kapasitas <= 0) {
            $_SESSION['error'] = "Pastikan <b>Kode Ruangan</b>, <b>Nama Ruangan</b>, dan <b>Kapasitas</b> telah diisi dengan benar.";
            header("Location: tambah_ruangan.php");
            exit();
        }

        // Cek duplikasi kode ruangan
        $cek_kode = mysqli_query($conn, "SELECT id_ruangan FROM ruangan WHERE kode_ruangan = '$kode_ruangan' LIMIT 1");
        if ($cek_kode && mysqli_num_rows($cek_kode) > 0) {
            $_SESSION['error'] = "Kode ruangan <b>" . htmlspecialchars($kode_ruangan) . "</b> sudah terdaftar. Gunakan kode ruangan lain.";
            header("Location: tambah_ruangan.php");
            exit();
        }

        $sql = "INSERT INTO ruangan (kode_ruangan, nama_ruangan, kapasitas) 
                VALUES ('$kode_ruangan', '$nama_ruangan', '$kapasitas')";

        if (mysqli_query($conn, $sql)) {
            $id_ruangan_baru = mysqli_insert_id($conn);
            if (!empty($id_kelas)) {
                mysqli_query($conn, "UPDATE kelas SET id_ruangan = '$id_ruangan_baru' WHERE id_kelas = '$id_kelas'");
            }
            $_SESSION['sukses'] = "Ruangan <b>" . htmlspecialchars($nama_ruangan) . " (" . htmlspecialchars($kode_ruangan) . ")</b> berhasil ditambahkan ke sistem.";
            header("Location: data_ruangan.php");
            exit();
        } else {
            $_SESSION['error'] = "Gagal menambahkan ruangan: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
            header("Location: tambah_ruangan.php");
            exit();
        }
    }

    // --- LOGIKA EDIT ---[cite: 12]
    elseif ($aksi === 'edit') {
        $id_ruangan = isset($_POST['id_ruangan']) ? (int)$_POST['id_ruangan'] : 0;

        if ($id_ruangan <= 0 || $kode_ruangan === '' || $nama_ruangan === '' || $kapasitas <= 0) {
            $_SESSION['error'] = "Data ruangan tidak lengkap atau tidak valid untuk diperbarui.";
            $redirect = $id_ruangan > 0 ? "edit_ruangan.php?id=$id_ruangan" : "data_ruangan.php";
            header("Location: $redirect");
            exit();
        }

        // Cek duplikasi kode ruangan selain milik ruangan yang sedang diedit
        $cek_kode = mysqli_query($conn, "SELECT id_ruangan FROM ruangan WHERE kode_ruangan = '$kode_ruangan' AND id_ruangan != '$id_ruangan' LIMIT 1");
        if ($cek_kode && mysqli_num_rows($cek_kode) > 0) {
            $_SESSION['error'] = "Kode ruangan <b>" . htmlspecialchars($kode_ruangan) . "</b> sudah digunakan oleh ruangan lain.";
            header("Location: edit_ruangan.php?id=$id_ruangan");
            exit();
        }

        $sql = "UPDATE ruangan SET 
                kode_ruangan = '$kode_ruangan', 
                nama_ruangan = '$nama_ruangan', 
                kapasitas = '$kapasitas' 
                WHERE id_ruangan = '$id_ruangan'";

        if (mysqli_query($conn, $sql)) {
            // Reset dulu kelas yang sebelumnya pakai ruangan ini[cite: 12]
            mysqli_query($conn, "UPDATE kelas SET id_ruangan = NULL WHERE id_ruangan = '$id_ruangan'");

            // Set kelas baru jika dipilih[cite: 12]
            if (!empty($id_kelas)) {
                mysqli_query($conn, "UPDATE kelas SET id_ruangan = '$id_ruangan' WHERE id_kelas = '$id_kelas'");
            }
            $_SESSION['sukses'] = "Data ruangan <b>" . htmlspecialchars($nama_ruangan) . " (" . htmlspecialchars($kode_ruangan) . ")</b> berhasil diperbarui.";
            header("Location: data_ruangan.php");
            exit();
        } else {
            $_SESSION['error'] = "Gagal memperbarui data ruangan: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
            header("Location: edit_ruangan.php?id=$id_ruangan");
            exit();
        }
    }

    // Jika aksi tidak dikenali
    header("Location: data_ruangan.php");
    exit();
} else {
    // Jika diakses langsung tanpa POST[cite: 12]
    header("Location: data_ruangan.php");
    exit();
}
