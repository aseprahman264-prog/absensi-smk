<?php
session_start();
require_once '../includes/config.php';

// Proteksi Halaman
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

// Ambil ID Siswa
if (isset($_SESSION['id'])) {
    $id_user = $_SESSION['id'];
} elseif (isset($_SESSION['id_user'])) {
    $id_user = $_SESSION['id_user'];
} else {
    $id_user = '';
}

// Logika Filter Tanggal
$filter_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : '';
$filter_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : '';

$query_str = "SELECT * FROM presensi WHERE id_siswa = '$id_user'";

if ($filter_mulai != '' && $filter_selesai != '') {
    $query_str .= " AND tanggal BETWEEN '$filter_mulai' AND '$filter_selesai'";
}

$query_str .= " ORDER BY tanggal DESC";
$query_riwayat = mysqli_query($conn, $query_str);

include '../includes/sidebar_siswa.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Presensi | CORONA SMK</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F4F7FE;
        }

        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: white;
            padding: 30px;
            border-right: 1px solid #f0f2f9;
            z-index: 1050;
        }

        .logo h4 {
            color: #1B2559;
            letter-spacing: -1px;
            font-weight: 800;
        }

        .nav-link-premium {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            margin-bottom: 8px;
            border-radius: 15px;
            color: #A3AED0;
            font-weight: 700;
            transition: 0.3s;
            text-decoration: none !important;
        }

        .nav-link-premium i {
            font-size: 22px;
            margin-right: 15px;
        }

        .nav-link-premium:hover {
            color: #05CD99;
            background: #f8fffb;
        }

        .nav-link-premium.active {
            background: #05CD99;
            color: white !important;
            box-shadow: 0 10px 20px rgba(5, 205, 153, 0.2);
        }

        .main-content {
            margin-left: 280px;
            padding: 40px;
            width: calc(100% - 280px);
        }

        .card-premium {
            background: white;
            border-radius: 25px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(112, 144, 176, 0.08);
            border: none;
            margin-bottom: 30px;
        }

        .premium-input {
            border-radius: 12px;
            border: 2px solid #F4F7FE;
            padding: 12px 15px;
            font-weight: 600;
            color: #1B2559;
            transition: 0.3s;
        }

        .premium-input:focus {
            border-color: #4318FF;
            box-shadow: none;
            background: #F8F9FD;
        }

        .btn-filter {
            background: #4318FF;
            color: white;
            border-radius: 12px;
            padding: 10px 25px;
            font-weight: 700;
            border: none;
            height: 50px;
            transition: 0.3s;
        }

        .btn-filter:hover {
            background: #3311CC;
            box-shadow: 0 10px 20px rgba(67, 24, 255, 0.2);
        }

        .pill-status {
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 800;
        }

        .pill-hadir {
            background: #E6F9F0;
            color: #05CD99;
        }

        .pill-izin {
            background: #FFF4E6;
            color: #FFB547;
        }

        .pill-sakit {
            background: #F2EFFF;
            color: #8A70FF;
        }

        .pill-alpha {
            background: #FFE6E6;
            color: #FF5B5B;
        }

        .table thead th {
            border: none;
            color: #A3AED0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .table td {
            vertical-align: middle;
            color: #1B2559;
            font-weight: 700;
            border-top: 1px solid #F4F7FE;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="mb-4">
            <h3 class="font-weight-bold" style="color: #1B2559;">Riwayat Presensi</h3>
            <p class="text-muted">Cari dan pantau seluruh data kehadiranmu.</p>
        </div>

        <div class="card-premium">
            <form method="GET" action="">
                <div class="row align-items-end">
                    <div class="col-md-4">
                        <label class="small font-weight-bold text-muted">TANGGAL MULAI</label>
                        <input type="date" name="tgl_mulai" class="form-control premium-input" value="<?= $filter_mulai ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="small font-weight-bold text-muted">TANGGAL SELESAI</label>
                        <input type="date" name="tgl_selesai" class="form-control premium-input" value="<?= $filter_selesai ?>">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn-filter btn-block">
                            <i class="mdi mdi-magnify mr-2"></i> Filter Riwayat
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-premium">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Hari & Tanggal</th>
                            <th>Jam</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if (mysqli_num_rows($query_riwayat) > 0) :
                            while ($row = mysqli_fetch_assoc($query_riwayat)) :
                                $tgl = date('l, d M Y', strtotime($row['tanggal']));
                                $jam = date('H:i', strtotime($row['created_at']));
                                $status = $row['status'];
                                $st_class = strtolower($status);
                        ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= $tgl ?></td>
                                    <td style="color: #4318FF;"><?= $jam ?></td>
                                    <td><span class="pill-status pill-<?= $st_class ?>"><?= strtoupper($status) ?></span></td>
                                    <td class="text-muted font-weight-normal"><?= $row['keterangan'] ? $row['keterangan'] : '-' ?></td>
                                </tr>
                            <?php
                            endwhile;
                        else :
                            ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">Data tidak ditemukan untuk rentang tanggal ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>

</html>