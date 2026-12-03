<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// 1. AMBIL DATA LAMA
$id = $_GET['id'];
$get_data = mysqli_query($conn, "SELECT * FROM pelanggaran_siswa WHERE id = '$id'");
$d = mysqli_fetch_assoc($get_data);

if (!$d) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='pelanggaran.php';</script>";
    exit;
}

// 2. PROSES UPDATE
if (isset($_POST['update'])) {
    $tanggal            = $_POST['tanggal'];
    $jenis_pelanggaran  = $_POST['jenis_pelanggaran'];
    $poin               = $_POST['poin'];
    $tindakan           = $_POST['tindakan'];

    $update = mysqli_query($conn, "UPDATE pelanggaran_siswa SET 
                tanggal = '$tanggal', 
                jenis_pelanggaran = '$jenis_pelanggaran', 
                poin = '$poin', 
                tindakan = '$tindakan' 
                WHERE id = '$id'");

    if ($update) {
        $_SESSION['msg'] = 'update'; // Set pesan update
        header("Location: pelanggaran.php");
        exit;
    } else {
        echo "<script>alert('Gagal update: " . mysqli_error($conn) . "');</script>";
    }
}

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Edit Pelanggaran</title>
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

        .card-edit {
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
            background: #fcfcfc;
        }

        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: none;
            background: white;
        }

        .form-control-static {
            background: #f1f5f9;
            cursor: not-allowed;
            font-weight: 600;
            color: #64748b;
        }

        label {
            font-weight: 700;
            color: #475569;
            font-size: 13px;
            margin-bottom: 8px;
            display: block;
        }

        .btn-update {
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 12px;
            height: 50px;
            font-weight: 800;
            width: 100%;
            transition: 0.3s;
            margin-top: 20px;
        }

        .btn-update:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
            color: white;
        }

        .ic-blue {
            color: #3b82f6;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="card-edit">
            <div class="d-flex align-items-center mb-4">
                <a href="pelanggaran.php" class="mr-3 text-dark"><i class="fi fi-br-arrow-left"></i></a>
                <h4 class="m-0 font-weight-extrabold">EDIT DATA <span class="ic-blue">PELANGGARAN</span></h4>
            </div>

            <form method="POST">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label>NAMA SISWA (Tidak dapat diubah)</label>
                        <input type="text" class="form-control form-control-static" value="<?= $d['nama_siswa'] ?>" readonly>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>TANGGAL</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= $d['tanggal'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>POIN</label>
                        <input type="number" name="poin" class="form-control" value="<?= $d['poin'] ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label>JENIS PELANGGARAN</label>
                    <input type="text" name="jenis_pelanggaran" class="form-control" value="<?= $d['jenis_pelanggaran'] ?>" required>
                </div>

                <div class="mb-3">
                    <label>TINDAKAN / SANKSI</label>
                    <input type="text" name="tindakan" class="form-control" value="<?= $d['tindakan'] ?>" required>
                </div>

                <button type="submit" name="update" class="btn-update">
                    <i class="fi fi-br-disk mr-2"></i> PERBARUI DATA
                </button>
            </form>
        </div>
    </div>

</body>

</html>