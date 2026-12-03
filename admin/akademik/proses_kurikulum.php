<?php
session_start();

// 1. KONEKSI DENGAN PATH SLASH STANDAR (Aman dari Parse Error)
require_once '../../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['aksi']) || isset($_GET['aksi'])) {
    $aksi = isset($_POST['aksi']) ? trim($_POST['aksi']) : trim($_GET['aksi']);

    // --- PROSES TAMBAH DATA ---
    if ($aksi === 'tambah') {
        $nama_kurikulum = mysqli_real_escape_string($conn, isset($_POST['nama_kurikulum']) ? trim($_POST['nama_kurikulum']) : '');
        $tahun          = mysqli_real_escape_string($conn, isset($_POST['tahun']) ? trim($_POST['tahun']) : '');
        $tahun_mulai    = isset($_POST['tahun_mulai']) && trim($_POST['tahun_mulai']) !== '' ? mysqli_real_escape_string($conn, trim($_POST['tahun_mulai'])) : $tahun;
        $status         = mysqli_real_escape_string($conn, isset($_POST['status']) ? trim($_POST['status']) : 'Aktif');
        $keterangan     = mysqli_real_escape_string($conn, isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '');

        if ($nama_kurikulum === '' || $tahun === '') {
            $_SESSION['error'] = "Pastikan <b>Nama Kurikulum</b> dan <b>Tahun Mulai</b> telah diisi dengan benar.";
            header("Location: tambah_kurikulum.php");
            exit();
        }

        // Cek duplikasi nama kurikulum pada tahun yang sama
        $cek_dup = mysqli_query($conn, "SELECT id_kurikulum FROM kurikulum WHERE LOWER(nama_kurikulum) = LOWER('$nama_kurikulum') AND tahun = '$tahun' LIMIT 1");
        if ($cek_dup && mysqli_num_rows($cek_dup) > 0) {
            $_SESSION['error'] = "Kurikulum <b>" . htmlspecialchars($nama_kurikulum) . " (" . htmlspecialchars($tahun) . ")</b> sudah terdaftar di sistem.";
            header("Location: tambah_kurikulum.php");
            exit();
        }

        $query = "INSERT INTO kurikulum (nama_kurikulum, tahun, tahun_mulai, status, keterangan) 
                  VALUES ('$nama_kurikulum', '$tahun', '$tahun_mulai', '$status', '$keterangan')";

        if (mysqli_query($conn, $query)) {
            $_SESSION['sukses'] = "Kurikulum <b>" . htmlspecialchars($nama_kurikulum) . " (" . htmlspecialchars($tahun) . ")</b> berhasil ditambahkan ke sistem.";
            header("Location: data_kurikulum.php");
            exit();
        } else {
            $_SESSION['error'] = "Gagal menyimpan kurikulum: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
            header("Location: tambah_kurikulum.php");
            exit();
        }
    }

    // --- PROSES EDIT DATA ---
    elseif ($aksi === 'edit') {
        $id_kurikulum   = isset($_POST['id_kurikulum']) ? (int)$_POST['id_kurikulum'] : 0;
        $nama_kurikulum = mysqli_real_escape_string($conn, isset($_POST['nama_kurikulum']) ? trim($_POST['nama_kurikulum']) : '');
        $tahun          = mysqli_real_escape_string($conn, isset($_POST['tahun']) ? trim($_POST['tahun']) : '');
        $tahun_mulai    = isset($_POST['tahun_mulai']) && trim($_POST['tahun_mulai']) !== '' ? mysqli_real_escape_string($conn, trim($_POST['tahun_mulai'])) : $tahun;
        $status         = mysqli_real_escape_string($conn, isset($_POST['status']) ? trim($_POST['status']) : 'Aktif');
        $keterangan     = mysqli_real_escape_string($conn, isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '');

        if ($id_kurikulum <= 0 || $nama_kurikulum === '' || $tahun === '') {
            $_SESSION['error'] = "Data kurikulum tidak lengkap atau tidak valid untuk diperbarui.";
            $redirect = $id_kurikulum > 0 ? "edit_kurikulum.php?id=$id_kurikulum" : "data_kurikulum.php";
            header("Location: $redirect");
            exit();
        }

        // Cek duplikasi nama kurikulum pada tahun yang sama (kecuali ID sendiri)
        $cek_dup = mysqli_query($conn, "SELECT id_kurikulum FROM kurikulum WHERE LOWER(nama_kurikulum) = LOWER('$nama_kurikulum') AND tahun = '$tahun' AND id_kurikulum != '$id_kurikulum' LIMIT 1");
        if ($cek_dup && mysqli_num_rows($cek_dup) > 0) {
            $_SESSION['error'] = "Kurikulum <b>" . htmlspecialchars($nama_kurikulum) . " (" . htmlspecialchars($tahun) . ")</b> sudah digunakan oleh data lain.";
            header("Location: edit_kurikulum.php?id=$id_kurikulum");
            exit();
        }

        $query = "UPDATE kurikulum SET 
                    nama_kurikulum = '$nama_kurikulum', 
                    tahun = '$tahun', 
                    tahun_mulai = '$tahun_mulai', 
                    status = '$status', 
                    keterangan = '$keterangan' 
                  WHERE id_kurikulum = '$id_kurikulum'";

        if (mysqli_query($conn, $query)) {
            $_SESSION['sukses'] = "Data kurikulum <b>" . htmlspecialchars($nama_kurikulum) . " (" . htmlspecialchars($tahun) . ")</b> berhasil diperbarui.";
            header("Location: data_kurikulum.php");
            exit();
        } else {
            $_SESSION['error'] = "Gagal memperbarui kurikulum: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
            header("Location: edit_kurikulum.php?id=$id_kurikulum");
            exit();
        }
    }

    // --- PROSES HAPUS DATA ---
    elseif ($aksi === 'hapus') {
        $id_kurikulum = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        // Ambil nama kurikulum sebelum dihapus untuk pesan notifikasi
        $q_info = mysqli_query($conn, "SELECT nama_kurikulum FROM kurikulum WHERE id_kurikulum = '$id_kurikulum' LIMIT 1");
        $d_info = $q_info ? mysqli_fetch_assoc($q_info) : null;
        $nama_del = $d_info ? $d_info['nama_kurikulum'] : 'Kurikulum';

        // Proteksi relasi agar tidak error database
        $cek = mysqli_query($conn, "SELECT id_rombel FROM rombel WHERE id_kurikulum = '$id_kurikulum'");
        if ($cek && mysqli_num_rows($cek) > 0) {
            $_SESSION['error'] = "Kurikulum <b>" . htmlspecialchars($nama_del) . "</b> tidak dapat dihapus karena masih digunakan oleh data <b>Rombel</b>.";
        } else {
            if (mysqli_query($conn, "DELETE FROM kurikulum WHERE id_kurikulum = '$id_kurikulum'")) {
                $_SESSION['sukses'] = "Data kurikulum <b>" . htmlspecialchars($nama_del) . "</b> telah berhasil dihapus dari sistem.";
            } else {
                $_SESSION['error'] = "Gagal menghapus kurikulum: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
            }
        }
        header("Location: data_kurikulum.php");
        exit();
    }
}

header("Location: data_kurikulum.php");
exit();
