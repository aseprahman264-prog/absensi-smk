<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// 1. PROTEKSI LOGIN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

$id_session = $_SESSION['id_user'];
$query_admin = mysqli_query($conn, "SELECT * FROM admin WHERE id_user = '$id_session'");
$data_admin  = mysqli_fetch_assoc($query_admin);

$nama_petugas    = $data_admin['nama_lengkap'];
$id_petugas_asli = $data_admin['id_user'];
$hari_ini        = date('Y-m-d');
$current_page    = basename($_SERVER['PHP_SELF']);

// AMBIL HARI DALAM BAHASA INDONESIA
function getHariIndo($date)
{
    $datetime = new DateTime($date);
    $dayList = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    return $dayList[$datetime->format('l')];
}
$hari_indo = getHariIndo($hari_ini);

// 2. PROSES CRUD
if (isset($_POST['save_agenda'])) {
    $nip    = mysqli_real_escape_string($conn, $_POST['nip_guru']);
    $jp     = mysqli_real_escape_string($conn, $_POST['jp']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $ket    = mysqli_real_escape_string($conn, $_POST['keterangan']);

    $cek_double = mysqli_query($conn, "SELECT id_agenda FROM agenda_guru WHERE nip_guru = '$nip' AND tanggal = '$hari_ini'");

    if (mysqli_num_rows($cek_double) > 0) {
        $_SESSION['msg'] = "double";
    } else {
        if (mysqli_query($conn, "INSERT INTO agenda_guru (hari, tanggal, nip_guru, jp, status, id_petugas, keterangan) VALUES ('$hari_indo', '$hari_ini', '$nip', '$jp', '$status', '$id_session', '$ket')")) {
            $_SESSION['msg'] = "simpan";
        }
    }
    header("Location: agenda_piket.php");
    exit;
}

if (isset($_POST['update_agenda'])) {
    $id_edit = $_POST['id_agenda'];
    $jp      = $_POST['jp'];
    $status  = $_POST['status'];
    $ket     = $_POST['keterangan'];

    if (mysqli_query($conn, "UPDATE agenda_guru SET jp='$jp', status='$status', keterangan='$ket' WHERE id_agenda='$id_edit'")) {
        $_SESSION['msg'] = "update";
    }
    header("Location: agenda_piket.php");
    exit;
}

if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    if (mysqli_query($conn, "DELETE FROM agenda_guru WHERE id_agenda = '$id_hapus'")) {
        $_SESSION['msg'] = "hapus";
    }
    header("Location: agenda_piket.php");
    exit;
}

// 3. QUERY DATA SINKRONISASI (MENGAMBIL JAM MASUK & JAM PULANG)
$sql = "(SELECT 
            'rfid' as tipe, 
            a.id_absensi as id_agenda, 
            g.nama as nama_guru, 
            GROUP_CONCAT(DISTINCT m.nama_mapel SEPARATOR ', ') as nama_mapel, 
            IFNULL((
                SELECT SUM(j.jumlah_jp) 
                FROM jadwal j 
                JOIN mapel mp ON j.id_mapel = mp.id 
                WHERE (mp.id_guru = g.id OR mp.id_guru = g.nip OR mp.id_guru = a.nip) 
                AND j.hari = '$hari_indo'
            ), 0) as jp, 
            CASE WHEN a.jam_masuk > '07:15:00' THEN 'Hadir Terlambat' ELSE 'Hadir' END as status, 
            CONCAT('Presensi: ', a.jam_masuk) as keterangan, 
            '$nama_petugas' as nama_piket, 
            a.jam_masuk as waktu,
            a.jam_pulang as waktu_pulang
        FROM absensi_guru a 
        JOIN guru g ON a.nip = g.nip 
        LEFT JOIN mapel m ON m.id_guru = g.id OR m.id_guru = g.nip
        WHERE a.tanggal = '$hari_ini'
        GROUP BY a.nip) 
        UNION ALL 
        (SELECT 
            'manual' as tipe, 
            ag.id_agenda, 
            g.nama as nama_guru, 
            GROUP_CONCAT(DISTINCT m.nama_mapel SEPARATOR ', ') as nama_mapel, 
            ag.jp, 
            ag.status, 
            ag.keterangan, 
            adm.nama_lengkap as nama_piket, 
            ag.created_at as waktu,
            NULL as waktu_pulang
        FROM agenda_guru ag 
        JOIN guru g ON ag.nip_guru = g.nip 
        JOIN admin adm ON ag.id_petugas = adm.id_user 
        LEFT JOIN mapel m ON m.id_guru = g.id OR m.id_guru = g.nip
        WHERE ag.tanggal = '$hari_ini'
        GROUP BY ag.id_agenda) 
        ORDER BY waktu DESC";

$res_agenda = mysqli_query($conn, $sql);
$list_guru  = mysqli_query($conn, "SELECT nip, nama FROM guru ORDER BY nama ASC");

$data_agenda = [];
if ($res_agenda) {
    while ($r = mysqli_fetch_assoc($res_agenda)) {
        $data_agenda[] = $r;
    }
}

// FUNGSI BADGE STATUS WARNA
function getStatusBadgeClass($status_str)
{
    $st = strtolower(trim($status_str));
    if ($st === 'hadir terlambat') {
        return ['class' => 'bg-terlambat', 'icon' => 'fi-br-clock'];
    } elseif ($st === 'hadir' || $st === 'hadir tepat waktu') {
        return ['class' => 'bg-hadir', 'icon' => 'fi-br-badge-check'];
    } elseif ($st === 'izin') {
        return ['class' => 'bg-izin', 'icon' => 'fi-br-info'];
    } elseif ($st === 'sakit') {
        return ['class' => 'bg-sakit', 'icon' => 'fi-br-doctor'];
    } elseif ($st === 'alpa') {
        return ['class' => 'bg-alpa', 'icon' => 'fi-br-cross-circle'];
    }
    return ['class' => 'bg-hadir', 'icon' => 'fi-br-badge-check'];
}

include '../includes/sidebar_petugas.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="30">
    <title>Agenda Piket Guru</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        :root {
            --primary-blue: #3b82f6;
            --bg-body: #f8fafc;
        }

        body {
            background: var(--bg-body);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            color: #334155;
        }

        .main-content {
            margin-left: 260px;
            padding: 25px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .ic-purple {
            color: #8b5cf6;
        }

        .ic-blue {
            color: #3b82f6;
        }

        .ic-pink {
            color: #ec4899;
        }

        .ic-orange {
            color: #f59e0b;
        }

        .ic-green {
            color: #10b981;
        }

        .ic-red {
            color: #ef4444;
        }

        .ic-cyan {
            color: #06b6d4;
        }

        .header-piket {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: white;
            padding: 18px 22px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }

        .header-piket h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .glass-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        }

        .form-control {
            font-size: 12.5px;
            border-radius: 10px;
            height: 40px;
            border: 1px solid #cbd5e1;
        }

        .btn-colorful {
            background: #6366f1;
            color: white;
            border-radius: 10px;
            font-weight: 800;
            height: 40px;
            border: none;
            transition: 0.3s;
        }

        .btn-colorful:hover {
            background: #4f46e5;
            transform: translateY(-1px);
        }

        .badge-pro {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 10.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .bg-hadir {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .bg-terlambat {
            background: #fef9c3;
            color: #a16207;
            border: 1px solid #fef08a;
        }

        .bg-izin {
            background: #fff3e0;
            color: #ef6c00;
            border: 1px solid #ffe0b2;
        }

        .bg-sakit {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .bg-alpa {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .bg-jp {
            background: #eef2ff;
            color: #4338ca;
            border: 1px solid #c7d2fe;
        }

        .bg-mapel {
            background: #f8fafc;
            color: #3b82f6;
            border: 1px solid #e2e8f0;
            font-size: 9.5px;
        }

        .mapel-mobile-container {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-top: 6px;
            margin-bottom: 6px;
        }

        .mapel-mobile-item {
            display: inline-flex;
            align-items: center;
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 700;
            width: fit-content;
        }

        .activity-box {
            position: relative;
            padding-left: 12px;
        }

        .activity-box::before {
            content: "";
            position: absolute;
            left: 0;
            top: 4px;
            bottom: 4px;
            width: 3px;
            background: linear-gradient(to bottom, #6366f1, #a855f7);
            border-radius: 10px;
        }

        .text-aktivitas {
            font-size: 12.5px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 4px;
        }

        .chip-petugas {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 2px 7px;
            border-radius: 6px;
            font-size: 10px;
            color: #64748b;
        }

        /* 📱 BOTTOM NAV MOBILE (KONSISTEN DENGAN HALAMAN PELANGGARAN & DASHBOARD) */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 65px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-around;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.06);
            z-index: 1000;
            padding: 0 5px;
        }

        .nav-item-mobile {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none !important;
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            transition: all 0.2s ease;
        }

        .nav-item-mobile i {
            font-size: 18px;
            margin-bottom: 2px;
            transition: all 0.2s ease;
        }

        .nav-item-mobile.active {
            font-weight: 800;
            color: #1B2559;
        }

        .nav-item-mobile.active i {
            transform: translateY(-2px) scale(1.1);
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 15px !important;
            }

            .header-piket {
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
                padding: 14px 16px !important;
            }

            .header-piket .text-right {
                border-left: none !important;
                padding-left: 0 !important;
                text-align: right !important;
            }

            .desktop-table {
                display: none !important;
            }

            .mobile-cards {
                display: block !important;
            }

            .bottom-nav {
                display: flex !important;
            }
        }

        @media (min-width: 993px) {
            .mobile-cards {
                display: none !important;
            }

            .desktop-table {
                display: block !important;
            }

            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <!-- NOTIFIKASI SWEETALERT -->
    <?php if (isset($_SESSION['msg'])): ?>
        <script>
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            <?php if ($_SESSION['msg'] == 'simpan'): ?> Toast.fire({
                    icon: 'success',
                    title: 'Data berhasil disimpan!'
                });
            <?php elseif ($_SESSION['msg'] == 'update'): ?> Toast.fire({
                    icon: 'success',
                    title: 'Data berhasil diperbarui!'
                });
            <?php elseif ($_SESSION['msg'] == 'hapus'): ?> Toast.fire({
                    icon: 'success',
                    title: 'Data telah dihapus!'
                });
            <?php elseif ($_SESSION['msg'] == 'double'): ?> Toast.fire({
                    icon: 'error',
                    title: 'Guru ini sudah diinput hari ini!'
                });
            <?php endif; ?>
        </script>
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>

    <div class="main-content">
        <!-- HEADER UTAMA (TANGGAL & HARI MENYAMPING DI MOBILE) -->
        <div class="header-piket">
            <div class="d-flex align-items-center">
                <div class="mr-2 mr-md-3 p-2 bg-light rounded-lg text-primary shadow-sm">
                    <i class="fi fi-br-clipboard-list-check" style="font-size:18px;"></i>
                </div>
                <div>
                    <h2 style="font-size: 15px;">Agenda <span class="ic-blue">Piket Guru</span></h2>
                    <div class="d-none d-md-flex small text-muted mt-1">
                        <span class="mr-3"><i class="fi fi-br-circle-user ic-pink mr-1"></i>Petugas: <b><?= $nama_petugas ?></b></span>
                        <span><i class="fi fi-br-fingerprint ic-blue mr-1"></i>ID: <b><?= $id_petugas_asli ?></b></span>
                    </div>
                </div>
            </div>

            <!-- TANGGAL DAN HARI RAPI MENYAMPING -->
            <div class="text-right">
                <div class="font-weight-bold ic-orange d-inline-block d-md-block mr-1 mr-md-0" style="font-size: 13px;">
                    <i class="fi fi-br-calendar-star mr-1"></i><?= $hari_indo ?>,
                </div>
                <div class="small text-muted font-weight-bold d-inline-block d-md-block" style="font-size: 12px;">
                    <?= date('d M Y', strtotime($hari_ini)) ?>
                </div>
            </div>
        </div>

        <!-- FORM INPUT AGENDA -->
        <div class="glass-card">
            <form action="" method="POST">
                <div class="row align-items-end">
                    <div class="col-12 col-md-3 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted"><i class="fi fi-br-graduation-cap ic-blue mr-1"></i> GURU</label>
                        <select name="nip_guru" class="form-control" required>
                            <option value="">-- Pilih Guru --</option>
                            <?php mysqli_data_seek($list_guru, 0);
                            while ($g = mysqli_fetch_assoc($list_guru)): ?>
                                <option value="<?= $g['nip'] ?>"><?= $g['nama'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted"><i class="fi fi-br-clock-three ic-purple mr-1"></i> JP</label>
                        <input type="number" name="jp" class="form-control" placeholder="0" required>
                    </div>
                    <div class="col-6 col-md-2 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted"><i class="fi fi-br-stats ic-green mr-1"></i> STATUS</label>
                        <select name="status" class="form-control" required>
                            <option value="">-- Pilih --</option>
                            <option value="Izin">IZIN</option>
                            <option value="Sakit">SAKIT</option>
                            <option value="Alpa">ALPA</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 mb-3 mb-md-0">
                        <label class="font-weight-bold mb-1 small text-muted"><i class="fi fi-br-comment-alt ic-cyan mr-1"></i> KETERANGAN</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Tulis catatan...">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" name="save_agenda" class="btn btn-colorful w-100"><i class="fi fi-br-disk mr-1"></i> SIMPAN</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- TAMPILAN DESKTOP (TABEL) -->
        <div class="desktop-table glass-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table m-0">
                    <thead style="background: #f1f5f9; color: #475569; font-size: 10px; text-transform: uppercase;">
                        <tr>
                            <th class="pl-4"><i class="fi fi-br-user ic-blue mr-1"></i> GURU & MAPEL</th>
                            <th class="text-center"><i class="fi fi-br-shield-check ic-green mr-1"></i> STATUS</th>
                            <th class="text-center"><i class="fi fi-br-hourglass ic-purple mr-1"></i> JP</th>
                            <th><i class="fi fi-br-document-signed ic-orange mr-1"></i> AKTIVITAS & RIWAYAT</th>
                            <th class="text-right pr-4"><i class="fi fi-br-settings-sliders ic-red mr-1"></i> AKSI</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 12.5px;">
                        <?php if (!empty($data_agenda)): ?>
                            <?php foreach ($data_agenda as $row):
                                $badge_info  = getStatusBadgeClass($row['status']);
                                $display_jp  = ($row['jp'] == 0 || empty($row['jp'])) ? '0' : $row['jp'];
                                $label_mapel = !empty($row['nama_mapel']) ? $row['nama_mapel'] : 'UMUM / STAF TU';
                            ?>
                                <tr>
                                    <td class="pl-4">
                                        <div class="font-weight-bold text-dark"><?= htmlspecialchars($row['nama_guru']) ?></div>
                                        <span class="badge-pro bg-mapel mt-1"><i class="fi fi-br-book-open-reader mr-1"></i> <?= htmlspecialchars($label_mapel) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-pro <?= $badge_info['class'] ?>">
                                            <i class="fi <?= $badge_info['icon'] ?> mr-1"></i> <?= strtoupper($row['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-pro bg-jp"><i class="fi fi-br-time-fast mr-1"></i> <?= $display_jp ?> JP</span>
                                    </td>
                                    <td>
                                        <div class="activity-box">
                                            <div class="text-aktivitas">
                                                <?= htmlspecialchars($row['keterangan']) ?: '<span class="text-muted" style="font-weight: 400; font-style: italic;">Tidak ada catatan</span>' ?>
                                            </div>
                                            <div class="d-flex align-items-center" style="gap: 8px;">
                                                <div class="chip-petugas"><i class="fi fi-br-user-pen ic-orange"></i> <span>Piket: <b><?= htmlspecialchars($row['nama_piket']) ?></b></span></div>
                                                <div class="chip-petugas"><i class="fi fi-br-stopwatch ic-purple"></i> <span>IN: <b><?= !empty($row['waktu']) ? date('H:i', strtotime($row['waktu'])) : '-' ?></b></span></div>
                                                <?php if (!empty($row['waktu_pulang'])): ?>
                                                    <div class="chip-petugas"><i class="fi fi-br-sign-out-alt ic-blue"></i> <span>OUT: <b><?= date('H:i', strtotime($row['waktu_pulang'])) ?></b></span></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right pr-4">
                                        <?php if ($row['tipe'] == 'manual'): ?>
                                            <button class="btn btn-sm btn-light border p-2 ic-blue shadow-sm" onclick="editData('<?= $row['id_agenda'] ?>', '<?= $row['jp'] ?>', '<?= $row['status'] ?>', '<?= htmlspecialchars($row['keterangan'], ENT_QUOTES) ?>')"><i class="fi fi-br-edit"></i></button>
                                            <button class="btn btn-sm btn-light border p-2 ic-red shadow-sm ml-1" onclick="confirmDelete('<?= $row['id_agenda'] ?>')"><i class="fi fi-br-trash"></i></button>
                                        <?php else: ?>
                                            <span class="badge badge-light border text-primary" title="Data RFID"><i class="fi fi-br-signal-alt ic-blue mr-1"></i> RFID</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada agenda piket tercatat hari ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAMPILAN MOBILE (CARD VIEW RINGKAS IN & OUT) -->
        <div class="mobile-cards">
            <?php if (!empty($data_agenda)): ?>
                <?php foreach ($data_agenda as $row):
                    $badge_info = getStatusBadgeClass($row['status']);
                    $display_jp = ($row['jp'] == 0 || empty($row['jp'])) ? '0' : $row['jp'];
                    $mapel_array = !empty($row['nama_mapel']) ? explode(',', $row['nama_mapel']) : ['UMUM / STAF TU'];
                ?>
                    <div class="glass-card mb-3 p-3">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 13.5px;"><?= htmlspecialchars($row['nama_guru']) ?></h6>
                            </div>
                            <span class="badge-pro <?= $badge_info['class'] ?>">
                                <i class="fi <?= $badge_info['icon'] ?> mr-1"></i> <?= strtoupper($row['status']) ?>
                            </span>
                        </div>

                        <!-- MAPEL TAMPIL BERBARIS KE BAWAH DI MOBILE -->
                        <div class="mapel-mobile-container">
                            <?php foreach ($mapel_array as $mp_item): ?>
                                <div class="mapel-mobile-item">
                                    <i class="fi fi-br-book-open-reader mr-1"></i> <?= htmlspecialchars(trim($mp_item)) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="activity-box my-2">
                            <div class="text-aktivitas">
                                <?= htmlspecialchars($row['keterangan']) ?: '<span class="text-muted" style="font-weight: 400; font-style: italic;">Tidak ada catatan</span>' ?>
                            </div>

                            <!-- JAM DIBUAT RINGKAS IN & OUT MEMANFAATKAN SPACE -->
                            <div class="d-flex flex-wrap align-items-center mt-2" style="gap: 5px;">
                                <div class="chip-petugas"><i class="fi fi-br-time-fast ic-purple"></i> <span><b><?= $display_jp ?> JP</b></span></div>
                                <div class="chip-petugas"><i class="fi fi-br-enter ic-green"></i> <span>IN: <b><?= !empty($row['waktu']) ? date('H:i', strtotime($row['waktu'])) : '-' ?></b></span></div>
                                <?php if (!empty($row['waktu_pulang'])): ?>
                                    <div class="chip-petugas"><i class="fi fi-br-exit ic-red"></i> <span>OUT: <b><?= date('H:i', strtotime($row['waktu_pulang'])) ?></b></span></div>
                                <?php endif; ?>
                                <div class="chip-petugas"><i class="fi fi-br-user-pen ic-orange"></i> <span><b><?= htmlspecialchars($row['nama_piket']) ?></b></span></div>
                            </div>
                        </div>

                        <?php if ($row['tipe'] == 'manual'): ?>
                            <div class="d-flex justify-content-end mt-2 pt-2 border-top" style="gap: 8px;">
                                <button class="btn btn-sm btn-outline-primary px-3" style="border-radius: 8px; font-size: 11px;" onclick="editData('<?= $row['id_agenda'] ?>', '<?= $row['jp'] ?>', '<?= $row['status'] ?>', '<?= htmlspecialchars($row['keterangan'], ENT_QUOTES) ?>')">
                                    <i class="fi fi-br-edit mr-1"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-outline-danger px-3" style="border-radius: 8px; font-size: 11px;" onclick="confirmDelete('<?= $row['id_agenda'] ?>')">
                                    <i class="fi fi-br-trash mr-1"></i> Hapus
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="text-right mt-2 pt-1 border-top">
                                <span class="badge badge-light border text-primary" style="font-size: 10px;"><i class="fi fi-br-signal-alt ic-blue mr-1"></i> Presensi RFID</span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="glass-card text-center text-muted py-4">Belum ada agenda piket tercatat hari ini.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 📱 MOBILE BOTTOM NAV (SAMA PERSIS DENGAN HALAMAN PELANGGARAN & DASHBOARD) -->
    <div class="bottom-nav">
        <!-- 1. BERANDA -->
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-home ic-blue"></i>
            <span>Beranda</span>
        </a>
        <!-- 2. ABSEN SISWA -->
        <a href="absensi_siswa.php" class="nav-item-mobile <?= ($current_page == 'absensi_siswa.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user-check ic-green"></i>
            <span>Siswa</span>
        </a>
        <!-- 3. AGENDA GURU -->
        <a href="agenda_piket.php" class="nav-item-mobile <?= ($current_page == 'agenda_piket.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-clipboard-list ic-orange"></i>
            <span>Agenda</span>
        </a>
        <!-- 4. PELANGGARAN -->
        <a href="pelanggaran.php" class="nav-item-mobile <?= ($current_page == 'pelanggaran.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-shield-exclamation ic-red"></i>
            <span>Pelanggaran</span>
        </a>
        <!-- 5. PROFIL -->
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>">
            <i class="fi fi-br-user ic-purple"></i>
            <span>Profil</span>
        </a>
    </div>

    <!-- MODAL EDIT DATA -->
    <div class="modal fade" id="modalEdit" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content" style="border-radius: 16px; border:none; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title font-weight-bold"><i class="fi fi-br-edit-alt ic-blue mr-2"></i>Edit Agenda Piket</h6>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body py-3">
                        <input type="hidden" name="id_agenda" id="edit_id">
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-muted"><i class="fi fi-br-clock ic-purple mr-1"></i> Jam Pelajaran (JP)</label>
                            <input type="number" name="jp" id="edit_jp" class="form-control" required>
                        </div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-muted"><i class="fi fi-br-stats ic-green mr-1"></i> Status</label>
                            <select name="status" id="edit_status" class="form-control">
                                <option value="Izin">IZIN</option>
                                <option value="Sakit">SAKIT</option>
                                <option value="Alpa">ALPA</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold text-muted"><i class="fi fi-br-comment-dots ic-cyan mr-1"></i> Keterangan</label>
                            <input type="text" name="keterangan" id="edit_ket" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="submit" name="update_agenda" class="btn btn-colorful btn-block"><i class="fi fi-br-refresh mr-1"></i> UPDATE DATA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function editData(id, jp, status, ket) {
            $('#edit_id').val(id);
            $('#edit_jp').val(jp);
            $('#edit_status').val(status);
            $('#edit_ket').val(ket);
            $('#modalEdit').modal('show');
        }

        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus data?',
                text: "Data tidak bisa dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "?hapus=" + id;
                }
            });
        }
    </script>
</body>

</html>