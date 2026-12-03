<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// =========================================================================
// 1. PROSES TAMBAH SISWA BARU (POST: simpan)
// =========================================================================
if (isset($_POST['simpan'])) {
    $nama          = mysqli_real_escape_string($conn, $_POST['nama']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin'] ?? 'L');
    $nis           = mysqli_real_escape_string($conn, $_POST['nis']);
    $nisn          = mysqli_real_escape_string($conn, $_POST['nisn'] ?? '');
    $id_kelas      = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $email         = mysqli_real_escape_string($conn, $_POST['email']);
    $status        = mysqli_real_escape_string($conn, $_POST['status'] ?? 'aktif');

    // Field Tempat & Tanggal Lahir
    $tempat_lahir  = mysqli_real_escape_string($conn, $_POST['tempat_lahir'] ?? '');
    $tgl_lahir_val = !empty($_POST['tgl_lahir']) ? "'" . mysqli_real_escape_string($conn, $_POST['tgl_lahir']) . "'" : "NULL";

    // Field Kontak & Ortu
    $nama_ortu     = mysqli_real_escape_string($conn, $_POST['nama_ortu'] ?? '');
    $wa_ortu       = mysqli_real_escape_string($conn, $_POST['wa_ortu'] ?? '');
    $wa_siswa      = mysqli_real_escape_string($conn, $_POST['wa_siswa'] ?? '');
    $alamat        = mysqli_real_escape_string($conn, $_POST['alamat'] ?? '');

    // Logika Password (Default: 123456 jika kosong)
    $pass_input      = !empty($_POST['password']) ? $_POST['password'] : '123456';
    $hashed_password = password_hash($pass_input, PASSWORD_DEFAULT);

    // Logika UID (Handle NULL)
    $uid_rfid = !empty($_POST['uid_rfid']) ? "'" . mysqli_real_escape_string($conn, $_POST['uid_rfid']) . "'" : "NULL";
    $uid_qr   = !empty($_POST['uid_qr'])   ? "'" . mysqli_real_escape_string($conn, $_POST['uid_qr']) . "'"   : "NULL";
    $uid_face = !empty($_POST['uid_face']) ? "'" . mysqli_real_escape_string($conn, $_POST['uid_face']) . "'" : "NULL";

    // Logika Foto
    $foto_baru = "default.png";
    if (!empty($_FILES['foto']['name'])) {
        $ekstensi  = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_baru = "siswa_" . $nis . "_" . time() . "." . $ekstensi;
        move_uploaded_file($_FILES['foto']['tmp_name'], "../../assets/img/siswa/" . $foto_baru);
    }

    // Simpan Data Utama ke Tabel Siswa
    $sql = "INSERT INTO siswa (nis, nisn, nama, jenis_kelamin, tempat_lahir, tgl_lahir, id_kelas, email, password, uid_rfid, uid_qr, uid_face, foto, status, nama_ortu, wa_ortu, wa_siswa, alamat) 
            VALUES ('$nis', '$nisn', '$nama', '$jenis_kelamin', '$tempat_lahir', $tgl_lahir_val, '$id_kelas', '$email', '$hashed_password', $uid_rfid, $uid_qr, $uid_face, '$foto_baru', '$status', '$nama_ortu', '$wa_ortu', '$wa_siswa', '$alamat')";

    if (mysqli_query($conn, $sql)) {
        $id_siswa_baru = mysqli_insert_id($conn);

        // Pengaman jika kolom `id` di database tidak AUTO_INCREMENT (menghasilkan 0)
        if ($id_siswa_baru == 0) {
            $q_max = mysqli_query($conn, "SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM siswa");
            $id_siswa_baru = ($q_max) ? (int)(mysqli_fetch_assoc($q_max)['next_id'] ?? 1) : 1;
            mysqli_query($conn, "UPDATE siswa SET id = '$id_siswa_baru' WHERE nis = '$nis' AND (id = 0 OR id IS NULL)");
        }

        // Simpan Ekskul yang Dicentang
        if (!empty($_POST['id_ekskul']) && is_array($_POST['id_ekskul'])) {
            foreach ($_POST['id_ekskul'] as $id_ex) {
                $id_ex = mysqli_real_escape_string($conn, $id_ex);
                mysqli_query($conn, "INSERT INTO siswa_ekskul (id_siswa, id_ekskul) VALUES ('$id_siswa_baru', '$id_ex')");
            }
        }

        $_SESSION['sukses'] = "Siswa baru bernama <b>" . htmlspecialchars($nama) . "</b> berhasil ditambahkan.";
        header("Location: data_siswa.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal simpan: " . mysqli_error($conn);
        header("Location: tambah_siswa.php");
        exit;
    }
}

// =========================================================================
// 2. PROSES UPDATE PROFIL SISWA (POST: update)
// =========================================================================
if (isset($_POST['update'])) {
    $id            = mysqli_real_escape_string($conn, $_POST['id']);
    $nama          = mysqli_real_escape_string($conn, $_POST['nama']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin'] ?? 'L');
    $nis           = mysqli_real_escape_string($conn, $_POST['nis']);
    $nisn          = mysqli_real_escape_string($conn, $_POST['nisn'] ?? '');
    $id_kelas      = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $email         = mysqli_real_escape_string($conn, $_POST['email']);
    $status        = mysqli_real_escape_string($conn, $_POST['status']);

    // Field Tempat & Tanggal Lahir
    $tempat_lahir  = mysqli_real_escape_string($conn, $_POST['tempat_lahir'] ?? '');
    $tgl_lahir_val = !empty($_POST['tgl_lahir']) ? "'" . mysqli_real_escape_string($conn, $_POST['tgl_lahir']) . "'" : "NULL";

    // Field Kontak & Ortu
    $nama_ortu     = mysqli_real_escape_string($conn, $_POST['nama_ortu'] ?? '');
    $wa_ortu       = mysqli_real_escape_string($conn, $_POST['wa_ortu'] ?? '');
    $wa_siswa      = mysqli_real_escape_string($conn, $_POST['wa_siswa'] ?? '');
    $alamat        = mysqli_real_escape_string($conn, $_POST['alamat'] ?? '');

    $uid_rfid = !empty($_POST['uid_rfid']) ? "'" . mysqli_real_escape_string($conn, $_POST['uid_rfid']) . "'" : "NULL";
    $uid_qr   = !empty($_POST['uid_qr'])   ? "'" . mysqli_real_escape_string($conn, $_POST['uid_qr']) . "'"   : "NULL";
    $uid_face = !empty($_POST['uid_face']) ? "'" . mysqli_real_escape_string($conn, $_POST['uid_face']) . "'" : "NULL";

    // Logika Password (hanya jika diisi)
    $sql_password = "";
    if (!empty($_POST['password'])) {
        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql_password    = ", password = '$hashed_password'";
    }

    // Logika Foto
    $sql_foto = "";
    if (!empty($_FILES['foto']['name'])) {
        $query_lama = mysqli_query($conn, "SELECT foto FROM siswa WHERE id='$id'");
        $lama       = mysqli_fetch_assoc($query_lama);
        if (!empty($lama['foto']) && $lama['foto'] != "default.png" && file_exists("../../assets/img/siswa/" . $lama['foto'])) {
            unlink("../../assets/img/siswa/" . $lama['foto']);
        }

        $ekstensi  = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_baru = "siswa_" . $nis . "_" . time() . "." . $ekstensi;
        move_uploaded_file($_FILES['foto']['tmp_name'], "../../assets/img/siswa/" . $foto_baru);
        $sql_foto = ", foto = '$foto_baru'";
    }

    // Update Tabel Siswa
    $sql_update = "UPDATE siswa SET 
                    nis           = '$nis',
                    nisn          = '$nisn',
                    nama          = '$nama',
                    jenis_kelamin = '$jenis_kelamin',
                    tempat_lahir  = '$tempat_lahir',
                    tgl_lahir     = $tgl_lahir_val,
                    id_kelas      = '$id_kelas',
                    email         = '$email',
                    uid_rfid      = $uid_rfid, 
                    uid_qr        = $uid_qr,
                    uid_face      = $uid_face,
                    `status`      = '$status',
                    nama_ortu     = '$nama_ortu',
                    wa_ortu       = '$wa_ortu',
                    wa_siswa      = '$wa_siswa',
                    alamat        = '$alamat'
                    $sql_password
                    $sql_foto 
                  WHERE id = '$id'";

    if (mysqli_query($conn, $sql_update)) {
        // Update Multi-Ekskul
        mysqli_query($conn, "DELETE FROM siswa_ekskul WHERE id_siswa = '$id'");

        if (!empty($_POST['id_ekskul']) && is_array($_POST['id_ekskul'])) {
            foreach ($_POST['id_ekskul'] as $id_ex) {
                $id_ex = mysqli_real_escape_string($conn, $id_ex);
                mysqli_query($conn, "INSERT INTO siswa_ekskul (id_siswa, id_ekskul) VALUES ('$id', '$id_ex')");
            }
        }

        $_SESSION['sukses'] = "Profil <b>" . htmlspecialchars($nama) . "</b> berhasil diperbarui.";
        header("Location: data_siswa.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal update: " . mysqli_error($conn);
        header("Location: data_siswa.php");
        exit;
    }
}

// =========================================================================
// 3. PROSES HAPUS SISWA (GET: id / aksi=hapus)
// =========================================================================
if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // Ambil data foto & nama
    $query_cek  = mysqli_query($conn, "SELECT foto, nama FROM siswa WHERE id = '$id'");
    $data_siswa = mysqli_fetch_assoc($query_cek);

    if ($data_siswa) {
        $nama_siswa = $data_siswa['nama'];
        $nama_file  = $data_siswa['foto'];
        $path_foto  = "../../assets/img/siswa/" . $nama_file;

        // Hapus file fisik foto (jika bukan default.png)
        if (!empty($nama_file) && $nama_file != "default.png" && file_exists($path_foto)) {
            unlink($path_foto);
        }

        // Hapus data relasi ekskul terlebih dahulu
        mysqli_query($conn, "DELETE FROM siswa_ekskul WHERE id_siswa = '$id'");

        // Hapus data dari tabel siswa
        $delete = mysqli_query($conn, "DELETE FROM siswa WHERE id = '$id'");

        if ($delete) {
            $_SESSION['sukses'] = "Data siswa <b>" . htmlspecialchars($nama_siswa) . "</b> berhasil dihapus dari sistem.";
        } else {
            $_SESSION['error'] = "Gagal menghapus data: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['error'] = "Data siswa tidak ditemukan atau sudah dihapus sebelumnya.";
    }

    header("Location: data_siswa.php");
    exit;
}

// Jika diakses langsung tanpa parameter yang valid
header("Location: data_siswa.php");
exit;
