<?php
include '../includes/config.php';
$conn = isset($koneksi) ? $koneksi : $conn;

$act = $_GET['act'] ?? '';

// --- 1. PROSES KONTEN UTAMA (SLIDESHOW) ---
if ($act == 'add_utama') {
    $judul  = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi    = mysqli_real_escape_string($conn, $_POST['isi']);
    $tipe   = $_POST['tipe_media'];
    $durasi = (int)$_POST['durasi'];
    $file_name = "";

    // Logika Upload File Lokal (Gambar/Video)
    if (!empty($_FILES['file_media']['name'])) {
        $target_dir = "../uploads/";

        // Buat folder jika belum ada
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_ext  = pathinfo($_FILES['file_media']['name'], PATHINFO_EXTENSION);
        $file_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['file_media']['name']);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES['file_media']['tmp_name'], $target_file)) {
            // File berhasil diupload
        } else {
            $file_name = ""; // Gagal upload
        }
    } else {
        // Jika tidak upload file, cek apakah ada URL manual
        $file_name = mysqli_real_escape_string($conn, $_POST['url_media'] ?? '');
    }

    $query = "INSERT INTO info_utama (judul, isi, tipe_media, url_media, durasi, is_active) 
              VALUES ('$judul', '$isi', '$tipe', '$file_name', $durasi, 1)";

    if (mysqli_query($conn, $query)) {
        header("Location: disfo.php?status=success#utama");
    }
}

// Aktifkan / Matikan Slide
if ($act == 'toggle_utama') {
    $id = (int)$_GET['id'];
    mysqli_query($conn, "UPDATE info_utama SET is_active = 1 - is_active WHERE id = $id");
    header("Location: disfo.php#utama");
}

// Hapus Slide
if ($act == 'del_utama') {
    $id = (int)$_GET['id'];

    // Hapus file fisik di folder uploads agar tidak penuh
    $cek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT url_media FROM info_utama WHERE id = $id"));
    if ($cek['url_media'] != "" && file_exists("../uploads/" . $cek['url_media'])) {
        unlink("../uploads/" . $cek['url_media']);
    }

    mysqli_query($conn, "DELETE FROM info_utama WHERE id = $id");
    header("Location: disfo.php?status=deleted#utama");
}


// --- 2. PROSES WIDGET SIDEBAR ---
if ($act == 'add_sidebar') {
    $label = mysqli_real_escape_string($conn, $_POST['label']);
    $value = mysqli_real_escape_string($conn, $_POST['value']);
    $icon  = mysqli_real_escape_string($conn, $_POST['icon']);
    $color = mysqli_real_escape_string($conn, $_POST['warna_bg']);

    $query = "INSERT INTO info_sidebar (label, value, icon, warna_bg) 
              VALUES ('$label', '$value', '$icon', '$color')";

    if (mysqli_query($conn, $query)) {
        header("Location: disfo.php?status=success#sidebar");
    }
}

if ($act == 'del_sidebar') {
    $id = (int)$_GET['id'];
    mysqli_query($conn, "DELETE FROM info_sidebar WHERE id = $id");
    header("Location: disfo.php#sidebar");
}


// --- 3. PROSES RUNNING TEXT ---
if ($act == 'update_running') {
    $pesan  = mysqli_real_escape_string($conn, $_POST['pesan']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // Cek apakah sudah ada data id 1
    $cek = mysqli_query($conn, "SELECT id FROM running_text LIMIT 1");
    if (mysqli_num_rows($cek) > 0) {
        $query = "UPDATE running_text SET pesan = '$pesan', status = '$status' WHERE id = 1";
    } else {
        $query = "INSERT INTO running_text (pesan, status) VALUES ('$pesan', '$status')";
    }

    if (mysqli_query($conn, $query)) {
        header("Location: disfo.php?status=updated#running");
    }
}


// --- 4. PROSES SETTING GLOBAL ---
if ($act == 'update_setting') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_instansi']);
    $tema = mysqli_real_escape_string($conn, $_POST['tema_warna']);

    $query = "UPDATE setting_display SET nama_instansi = '$nama', tema_warna = '$tema' WHERE id = 1";

    if (mysqli_query($conn, $query)) {
        header("Location: disfo.php?status=updated#config");
    }
}
