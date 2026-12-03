<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$hari_ini = date('Y-m-d');

// 1. Ambil data guru & kelas perwalian
$q_guru = mysqli_query($conn, "SELECT nama FROM guru WHERE id = '$id_user'");
$data_guru = mysqli_fetch_assoc($q_guru);
$nama_guru = $data_guru['nama'];

$q_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE wali_kelas = '$nama_guru'");
$is_wali = mysqli_num_rows($q_kelas) > 0;

if (!$is_wali) {
    echo "<script>alert('Akses Ditolak! Hanya Wali Kelas yang dapat input manual.'); window.location='dashboard.php';</script>";
    exit;
}

$data_kelas = mysqli_fetch_assoc($q_kelas);
$id_kelas = $data_kelas['id_kelas'];

// 2. PROSES UPDATE STATUS (Jika Form Dikirim)
if (isset($_POST['update_status'])) {
    $id_siswa = $_POST['id_siswa'];
    $status_baru = $_POST['status'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);

    // Cek apakah data presensi sudah ada hari ini
    $cek = mysqli_query($conn, "SELECT id FROM presensi WHERE id_siswa = '$id_siswa' AND tanggal = '$hari_ini'");

    if (mysqli_num_rows($cek) > 0) {
        $sql = "UPDATE presensi SET status = '$status_baru', keterangan = '$keterangan' WHERE id_siswa = '$id_siswa' AND tanggal = '$hari_ini'";
    } else {
        $sql = "INSERT INTO presensi (id_siswa, tanggal, status, keterangan, jam_masuk) VALUES ('$id_siswa', '$hari_ini', '$status_baru', '$keterangan', '--:--')";
    }

    if (mysqli_query($conn, $sql)) {
        $success = "Status berhasil diperbarui!";
    }
}

// 3. Ambil daftar siswa di kelas tersebut beserta status absen hari ini
$sql_siswa = "SELECT s.id, s.nama, s.nis, p.status, p.keterangan 
              FROM siswa s 
              LEFT JOIN presensi p ON s.id = p.id_siswa AND p.tanggal = '$hari_ini'
              WHERE s.id_kelas = '$id_kelas' 
              ORDER BY s.nama ASC";
$res_siswa = mysqli_query($conn, $sql_siswa);

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Input Manual | SMK RFID</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #1B2559;
            --primary: #4318FF;
            --accent-pink: #FF5B8E;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F4F7FE;
        }

        .main-content {
            margin-left: 280px;
            padding: 35px;
        }

        .glass-card {
            background: white;
            border-radius: 30px;
            border: none;
            box-shadow: 0 10px 30px rgba(112, 144, 176, 0.08);
            padding: 30px;
        }

        .search-box {
            background: #F4F7FE;
            border: none;
            border-radius: 15px;
            padding: 12px 20px;
            font-weight: 600;
        }

        .table thead th {
            border: none;
            color: #A3AED0;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 1px;
            padding: 20px;
        }

        .table tbody td {
            padding: 20px;
            vertical-align: middle;
            color: var(--navy);
            font-weight: 600;
            border-top: 1px solid #F4F7FE;
        }

        .status-badge {
            padding: 8px 15px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 800;
        }

        .badge-hadir {
            background: #E6FFF5;
            color: #05CD99;
        }

        .badge-izin {
            background: #FFF8E6;
            color: #FFB100;
        }

        .badge-sakit {
            background: #FFF0F0;
            color: #FF5B5B;
        }

        .badge-alpa {
            background: #F4F7FE;
            color: #A3AED0;
        }

        .btn-update {
            background: var(--primary);
            color: white;
            border-radius: 12px;
            font-weight: 700;
            border: none;
            padding: 8px 15px;
        }

        /* Modal Style */
        .modal-content {
            border-radius: 30px;
            border: none;
            padding: 20px;
        }

        .form-control-custom {
            border-radius: 15px;
            padding: 12px;
            background: #F4F7FE;
            border: 2px solid transparent;
        }

        .form-control-custom:focus {
            border-color: var(--primary);
            box-shadow: none;
            background: white;
        }

        .vivid-footer {
            text-align: center;
            padding: 40px 0;
        }

        .footer-tag {
            background-image: linear-gradient(to right, var(--primary), var(--accent-pink));
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
            font-weight: 800;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="font-weight-bold" style="color: var(--navy);">Input Presensi Manual</h2>
                <p class="text-muted">Kelas: <strong><?= $data_kelas['nama_kelas'] ?></strong> | <?= date('d F Y') ?></p>
            </div>
            <a href="dashboard.php" class="btn btn-white shadow-sm font-weight-bold" style="border-radius: 15px;">
                <i class="mdi mdi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 15px;">
                <i class="mdi mdi-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <div class="glass-card">
            <div class="row mb-4">
                <div class="col-md-4">
                    <input type="text" id="searchInput" class="form-control search-box" placeholder="🔍 Cari nama siswa...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table" id="siswaTable">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>NIS</th>
                            <th>Status Saat Ini</th>
                            <th>Keterangan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($s = mysqli_fetch_assoc($res_siswa)):
                            $status = $s['status'] ?: 'Alpa';
                            $badge_class = 'badge-' . strtolower($status);
                        ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm mr-3" style="width: 40px; height: 40px; background: #F4F7FE; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--primary);">
                                            <?= substr($s['nama'], 0, 1) ?>
                                        </div>
                                        <?= $s['nama'] ?>
                                    </div>
                                </td>
                                <td><span class="text-muted"><?= $s['nis'] ?></span></td>
                                <td><span class="status-badge <?= $badge_class ?>"><?= strtoupper($status) ?></span></td>
                                <td><small class="text-muted"><?= $s['keterangan'] ?: '-' ?></small></td>
                                <td class="text-right">
                                    <button class="btn-update" data-toggle="modal" data-target="#modalEdit<?= $s['id'] ?>">
                                        <i class="mdi mdi-pencil-box-outline"></i> Edit
                                    </button>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEdit<?= $s['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <h5 class="font-weight-bold mb-4">Update Status: <?= $s['nama'] ?></h5>
                                            <input type="hidden" name="id_siswa" value="<?= $s['id'] ?>">

                                            <div class="form-group">
                                                <label class="small font-weight-bold">PILIH STATUS</label>
                                                <select name="status" class="form-control form-control-custom" required>
                                                    <option value="Hadir" <?= ($status == 'Hadir') ? 'selected' : '' ?>>Hadir (Manual)</option>
                                                    <option value="Izin" <?= ($status == 'Izin') ? 'selected' : '' ?>>Izin</option>
                                                    <option value="Sakit" <?= ($status == 'Sakit') ? 'selected' : '' ?>>Sakit</option>
                                                    <option value="Alpa" <?= ($status == 'Alpa') ? 'selected' : '' ?>>Alpa (Bolos)</option>
                                                </select>
                                            </div>

                                            <div class="form-group">
                                                <label class="small font-weight-bold">KETERANGAN / ALASAN</label>
                                                <textarea name="keterangan" class="form-control form-control-custom" rows="3" placeholder="Contoh: Surat dokter terlampir..."><?= $s['keterangan'] ?></textarea>
                                            </div>

                                            <div class="text-right mt-4">
                                                <button type="button" class="btn btn-light font-weight-bold" data-dismiss="modal" style="border-radius: 12px;">Batal</button>
                                                <button type="submit" name="update_status" class="btn btn-primary font-weight-bold" style="border-radius: 12px; padding: 10px 25px;">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="vivid-footer">
            <span class="footer-tag">SMART ATTENDANCE SYSTEM • CORONA SMK ACADEMIC 2026</span>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Live Search Logic
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll('#siswaTable tbody tr');

            rows.forEach(row => {
                let name = row.cells[0].textContent.toLowerCase();
                row.style.display = name.includes(filter) ? '' : 'none';
            });
        });
    </script>

</body>

</html>