<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// PROSES SIMPAN DATA
if (isset($_POST['simpan'])) {
    $tanggal            = $_POST['tanggal'];
    $nis                = $_POST['nis'];
    $jenis_pelanggaran  = $_POST['jenis_pelanggaran'];
    $poin               = $_POST['poin'];
    $tindakan           = $_POST['tindakan'];
    $id_petugas         = $_SESSION['id_user'];

    // --- PERBAIKAN DI SINI ---
    // Kita join ke tabel kelas untuk mendapatkan 'nama_kelas' berdasarkan 'id_kelas' si siswa
    $query_siswa = mysqli_query($conn, "
        SELECT s.nama, k.nama_kelas 
        FROM siswa s 
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
        WHERE s.nis = '$nis'
    ");

    $data_siswa  = mysqli_fetch_assoc($query_siswa);

    // Pastikan data siswa ditemukan
    if ($data_siswa) {
        $nama_siswa  = $data_siswa['nama'];
        $kelas       = $data_siswa['nama_kelas']; // Sekarang isinya sudah "XI TKJ 1", bukan "4" lagi
    } else {
        $nama_siswa  = "Tidak Dikenal";
        $kelas       = "-";
    }
    // -------------------------

    $insert = mysqli_query($conn, "INSERT INTO pelanggaran_siswa 
        (tanggal, nis, nama_siswa, kelas, jenis_pelanggaran, poin, tindakan, id_petugas) 
        VALUES 
        ('$tanggal', '$nis', '$nama_siswa', '$kelas', '$jenis_pelanggaran', '$poin', '$tindakan', '$id_petugas')");

    if ($insert) {
        $_SESSION['msg'] = 'simpan'; // Set pesan simpan
        header("Location: pelanggaran.php");
        exit;
    } else {
        echo "<script>alert('Gagal: " . mysqli_error($conn) . "');</script>";
    }
}

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Input Pelanggaran Baru</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body {
            background: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .main-content {
            margin-left: 260px;
            padding: 40px;
        }

        .card-input {
            background: white;
            border-radius: 20px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 30px;
            max-width: 700px;
            margin: auto;
        }

        .form-control {
            border-radius: 10px;
            height: 45px;
            border: 1px solid #e2e8f0;
            font-size: 14px;
        }

        label {
            font-weight: 700;
            color: #475569;
            font-size: 13px;
            margin-bottom: 8px;
            display: block;
        }

        .btn-save {
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 12px;
            height: 50px;
            font-weight: 800;
            width: 100%;
            transition: 0.3s;
            margin-top: 20px;
        }

        .btn-save:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
        }

        .ic-red {
            color: #ef4444;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="card-input">
            <div class="d-flex align-items-center mb-4">
                <a href="pelanggaran.php" class="mr-3 text-dark"><i class="fi fi-br-arrow-left"></i></a>
                <h4 class="m-0 font-weight-extrabold">INPUT <span class="ic-red">PELANGGARAN</span></h4>
            </div>

            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>TANGGAL KEJADIAN</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>PILIH SISWA (NIS)</label>
                        <select name="nis" class="form-control" required>
                            <option value="">-- Cari Siswa --</option>
                            <?php
                            $siswa = mysqli_query($conn, "SELECT nis, nama FROM siswa ORDER BY nama ASC");
                            while ($s = mysqli_fetch_assoc($siswa)) {
                                echo "<option value='" . $s['nis'] . "'>" . $s['nis'] . " - " . $s['nama'] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label>JENIS PELANGGARAN</label>
                    <input type="text" name="jenis_pelanggaran" class="form-control" placeholder="Contoh: Terlambat, Atribut tidak lengkap" required>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label>POIN</label>
                        <input type="number" name="poin" class="form-control" placeholder="0" required>
                    </div>
                    <div class="col-md-8 mb-3">
                        <label>TINDAKAN / SANKSI</label>
                        <input type="text" name="tindakan" class="form-control" placeholder="Contoh: Teguran lisan, Bersihkan lapangan" required>
                    </div>
                </div>

                <button type="submit" name="simpan" class="btn-save">
                    <i class="fi fi-br-disk mr-2"></i> SIMPAN DATA PELANGGARAN
                </button>
            </form>
        </div>
    </div>

</body>

</html>