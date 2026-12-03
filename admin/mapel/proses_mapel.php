<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// ==========================================
// 1. PROSES TAMBAH MAPEL (POST: simpan)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $kode_mapel = mysqli_real_escape_string($conn, trim($_POST['kode_mapel'] ?? ''));
    $nama_mapel = mysqli_real_escape_string($conn, trim($_POST['nama_mapel'] ?? ''));
    $id_guru    = mysqli_real_escape_string($conn, trim($_POST['id_guru'] ?? ''));
    $jumlah_jp  = 0; // Otomatis mengikuti jadwal

    if ($kode_mapel === '' || $nama_mapel === '') {
        $_SESSION['error'] = "Kode Mapel dan Nama Mata Pelajaran wajib diisi!";
        header("Location: tambah_mapel.php");
        exit();
    }

    // Cek duplikasi kode mapel
    $cek_kode = mysqli_query($conn, "SELECT id FROM mapel WHERE kode_mapel = '$kode_mapel' LIMIT 1");
    if ($cek_kode && mysqli_num_rows($cek_kode) > 0) {
        $_SESSION['error'] = "Kode Mapel <b>" . htmlspecialchars($kode_mapel) . "</b> sudah terdaftar di sistem!";
        header("Location: tambah_mapel.php");
        exit();
    }

    $sql = "INSERT INTO mapel (kode_mapel, nama_mapel, id_guru, jumlah_jp) 
            VALUES ('$kode_mapel', '$nama_mapel', '$id_guru', '$jumlah_jp')";

    if (mysqli_query($conn, $sql)) {
        $_SESSION['edited_id'] = mysqli_insert_id($conn);
        $_SESSION['sukses']    = "Mata pelajaran <b>" . htmlspecialchars($nama_mapel) . "</b> berhasil ditambahkan!";
        header("Location: mapel.php");
        exit();
    } else {
        $_SESSION['error'] = "Gagal menambahkan data mata pelajaran: " . mysqli_error($conn);
        header("Location: tambah_mapel.php");
        exit();
    }
}

// ==========================================
// 2. PROSES EDIT MAPEL (POST: update)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id         = (int)($_POST['id'] ?? 0);
    $kode_mapel = mysqli_real_escape_string($conn, trim($_POST['kode_mapel'] ?? ''));
    $nama_mapel = mysqli_real_escape_string($conn, trim($_POST['nama_mapel'] ?? ''));
    $id_guru    = mysqli_real_escape_string($conn, trim($_POST['id_guru'] ?? ''));

    if ($id <= 0 || $kode_mapel === '' || $nama_mapel === '') {
        $_SESSION['error'] = "Kode Mapel dan Nama Mata Pelajaran wajib diisi!";
        header("Location: edit_mapel.php?id=$id");
        exit();
    }

    // Cek duplikasi kode mapel pada ID lain
    $cek_kode = mysqli_query($conn, "SELECT id FROM mapel WHERE kode_mapel = '$kode_mapel' AND id != '$id' LIMIT 1");
    if ($cek_kode && mysqli_num_rows($cek_kode) > 0) {
        $_SESSION['error'] = "Kode Mapel <b>" . htmlspecialchars($kode_mapel) . "</b> sudah digunakan oleh mapel lain!";
        header("Location: edit_mapel.php?id=$id");
        exit();
    }

    // Hitung otomatis total JP dari tabel jadwal agar selalu sinkron
    $q_jp = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_jp), 0) AS total_jp 
                                 FROM jadwal 
                                 WHERE id_mapel = '$id' 
                                   AND COALESCE(jenis, 'pelajaran') = 'pelajaran'");
    $d_jp      = ($q_jp) ? mysqli_fetch_assoc($q_jp) : [];
    $jumlah_jp = (int)($d_jp['total_jp'] ?? 0);

    $sql = "UPDATE mapel SET 
            kode_mapel = '$kode_mapel', 
            nama_mapel = '$nama_mapel', 
            id_guru    = '$id_guru', 
            jumlah_jp  = '$jumlah_jp' 
            WHERE id = '$id'";

    if (mysqli_query($conn, $sql)) {
        $_SESSION['edited_id'] = $id;
        $_SESSION['sukses']    = "Data mata pelajaran <b>" . htmlspecialchars($nama_mapel) . "</b> berhasil diperbarui!";
        header("Location: mapel.php");
        exit();
    } else {
        $_SESSION['error'] = "Gagal memperbarui data mata pelajaran: " . mysqli_error($conn);
        header("Location: edit_mapel.php?id=$id");
        exit();
    }
}

// ==========================================
// 3. PROSES HAPUS MAPEL (GET: hapus / id)
// ==========================================
if (isset($_GET['hapus']) || isset($_GET['id'])) {
    $id = (int)($_GET['hapus'] ?? $_GET['id'] ?? 0);

    if ($id > 0) {
        // Ambil nama mapel sebelum dihapus untuk teks alert
        $q_nama     = mysqli_query($conn, "SELECT nama_mapel FROM mapel WHERE id = '$id' LIMIT 1");
        $d_nama     = ($q_nama) ? mysqli_fetch_assoc($q_nama) : null;
        $nama_mapel = $d_nama['nama_mapel'] ?? '';

        // Cegah hapus jika mapel masih dipakai di jadwal
        $cek_jadwal = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM jadwal WHERE id_mapel = '$id'");
        $jml_jadwal = ($cek_jadwal) ? (int)(mysqli_fetch_assoc($cek_jadwal)['jml'] ?? 0) : 0;

        if ($jml_jadwal > 0) {
            $_SESSION['error'] = "Mata pelajaran <b>" . htmlspecialchars($nama_mapel) . "</b> tidak bisa dihapus karena masih terpakai di <b>$jml_jadwal sesi jadwal</b>.";
            header("Location: mapel.php");
            exit();
        }

        if (mysqli_query($conn, "DELETE FROM mapel WHERE id = '$id'")) {
            $_SESSION['sukses'] = "Mata pelajaran <b>" . htmlspecialchars($nama_mapel) . "</b> berhasil dihapus dari sistem!";
        } else {
            $_SESSION['error'] = "Gagal menghapus data mata pelajaran: " . mysqli_error($conn);
        }
    }

    header("Location: mapel.php");
    exit();
}

// Jika diakses langsung tanpa parameter yang valid
header("Location: mapel.php");
exit();
