<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// 1. Proteksi Halaman Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
$id_user = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_guru'] ?? null;

// Ambil Data Guru Login
$q_guru = mysqli_query($conn, "SELECT id, nama FROM guru WHERE id = '$id_user' OR nip = '$id_user'");
$d_guru = mysqli_fetch_assoc($q_guru);
$id_guru_login   = $d_guru['id'] ?? $id_user;
$nama_guru_login = $d_guru['nama'] ?? 'Guru';

// 2. LOGIKA TAMBAH / EDIT / HAPUS CATATAN PELANGGARAN SISWA (MENGGUNAKAN POST-REDIRECT-GET)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_catatan'])) {
    $action            = $_POST['action_catatan'];
    $id_catatan        = $_POST['id_catatan'] ?? '';
    $id_siswa          = mysqli_real_escape_string($conn, $_POST['id_siswa']);
    $jenis_pelanggaran = mysqli_real_escape_string($conn, $_POST['jenis_pelanggaran']);
    $poin              = (int)($_POST['poin'] ?? 0);
    $tindakan          = mysqli_real_escape_string($conn, $_POST['tindakan']);
    $tanggal           = mysqli_real_escape_string($conn, $_POST['tanggal']);

    // Ambil info NIS, Nama Siswa, dan Kelas dari DB Siswa
    $q_sw = mysqli_query($conn, "SELECT s.nis, s.nama, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.id = '$id_siswa' OR s.nis = '$id_siswa'");
    $d_sw = mysqli_fetch_assoc($q_sw);
    $nis_siswa   = $d_sw['nis'] ?? '';
    $nama_siswa  = $d_sw['nama'] ?? '';
    $kelas_siswa = $d_sw['nama_kelas'] ?? '';

    if ($action === 'tambah') {
        $sql_simpan = "INSERT INTO pelanggaran_siswa (tanggal, nis, nama_siswa, kelas, jenis_pelanggaran, poin, tindakan, id_petugas) 
                       VALUES ('$tanggal', '$nis_siswa', '$nama_siswa', '$kelas_siswa', '$jenis_pelanggaran', '$poin', '$tindakan', '$id_guru_login')";
        if (mysqli_query($conn, $sql_simpan)) {
            $_SESSION['flash_msg'] = "Swal.fire('Berhasil!', 'Catatan pelanggaran siswa berhasil ditambahkan.', 'success');";
        } else {
            $err_db = mysqli_real_escape_string($conn, mysqli_error($conn));
            $_SESSION['flash_msg'] = "Swal.fire('Gagal!', 'Terjadi kesalahan sistem: " . $err_db . "', 'error');";
        }
    } elseif ($action === 'edit' && !empty($id_catatan)) {
        $sql_update = "UPDATE pelanggaran_siswa SET 
                        tanggal = '$tanggal',
                        nis = '$nis_siswa',
                        nama_siswa = '$nama_siswa',
                        kelas = '$kelas_siswa',
                        jenis_pelanggaran = '$jenis_pelanggaran',
                        poin = '$poin',
                        tindakan = '$tindakan'
                       WHERE id = '$id_catatan'";
        if (mysqli_query($conn, $sql_update)) {
            $_SESSION['flash_msg'] = "Swal.fire('Berhasil!', 'Catatan siswa berhasil diperbarui.', 'success');";
        } else {
            $_SESSION['flash_msg'] = "Swal.fire('Gagal!', 'Gagal memperbarui catatan.', 'error');";
        }
    }

    // REDIRECT UNTUK MENCEGAH REFRESH DOUBLE INPUT
    header("Location: catatan_siswa.php");
    exit;
}

// B. HAPUS CATATAN
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM pelanggaran_siswa WHERE id = '$id_hapus'");
    $_SESSION['flash_msg'] = "Swal.fire('Terhapus!', 'Catatan siswa berhasil dihapus.', 'success');";

    header("Location: catatan_siswa.php");
    exit;
}

// AMBIL DAN HAPUS FLASH MESSAGE
$flash_msg = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

// 3. FILTER KELAS & PENCARIAN
$filter_kelas = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$search_q     = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Data Kelas
$q_kelas = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = [];
if ($q_kelas) {
    while ($k = mysqli_fetch_assoc($q_kelas)) {
        $list_kelas[] = $k;
    }
}

// Data Seluruh Siswa untuk JavaScript Dynamic Filtering Modal
$q_siswa_all = mysqli_query($conn, "SELECT s.id, s.nama, s.nis, s.id_kelas, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas ORDER BY s.nama ASC");
$list_siswa_json = [];
if ($q_siswa_all) {
    while ($sw = mysqli_fetch_assoc($q_siswa_all)) {
        $list_siswa_json[] = $sw;
    }
}

// Query Utama Pelanggaran Siswa
$sql_catatan = "SELECT c.*, s.foto 
                FROM pelanggaran_siswa c 
                LEFT JOIN siswa s ON (c.nis = s.nis AND s.nis != '')
                WHERE 1=1";

if ($filter_kelas !== '') {
    $sql_catatan .= " AND c.kelas = '$filter_kelas'";
}
if ($search_q !== '') {
    $sql_catatan .= " AND (c.nama_siswa LIKE '%$search_q%' OR c.jenis_pelanggaran LIKE '%$search_q%' OR c.nis LIKE '%$search_q%')";
}

$sql_catatan .= " ORDER BY c.tanggal DESC, c.id DESC";
$query_catatan = mysqli_query($conn, $sql_catatan);

include '../includes/sidebar_guru.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Siswa | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 28px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        .glass-card {
            background: white;
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            border: 1px solid #F1F5F9;
        }

        .avatar-siswa-box {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            object-fit: cover;
            border: 1.5px solid #E2E8F0;
            flex-shrink: 0;
            margin-right: 10px;
            background-color: #F1F5F9;
        }

        .mobile-header-ppob {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
            border-radius: 18px;
            padding: 16px 14px;
            color: white;
            margin-bottom: 14px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
            position: relative;
            overflow: hidden;
        }

        .mobile-header-ppob .wm-bg {
            position: absolute;
            right: -10px;
            bottom: -15px;
            font-size: 85px;
            opacity: 0.15;
            color: #fff;
            transform: rotate(-12deg);
            pointer-events: none;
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
                width: 100% !important;
                padding: 14px !important;
            }

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 62px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 18px 18px 0 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #94A3B8;
                font-size: 9.5px;
                font-weight: 600;
                text-decoration: none !important;
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
            }

            .nav-item-mobile[data-nav="beranda"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #8B5CF6;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #F59E0B;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #0F172A !important;
                font-weight: 700;
            }
        }

        @media (min-width: 993px) {
            .mobile-only-view {
                display: none !important;
            }

            .desktop-only-view {
                display: block !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- 📱 HEADER MOBILE -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-notebook wm-bg"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-edit mr-1"></i> STUDENT NOTES
                </span>
                <small style="font-size: 9.5px; opacity: 0.85;"><?= date('d M Y') ?></small>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;">Catatan & Pelanggaran</h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Pencatatan rekam jejak, poin pelanggaran, & kedisiplinan.</p>
        </div>

        <!-- 💻 HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h2 style="font-weight:800; font-size:22px; margin:0; color:#0F172A;">
                        <i class="fi fi-rr-notebook text-primary mr-2"></i>Catatan Pelanggaran Siswa
                    </h2>
                    <p class="text-muted font-weight-semibold small mb-0">Rekam jejak perilaku, kedisiplinan, poin pelanggaran, dan tindakan sekolah.</p>
                </div>
                <button type="button" class="btn btn-primary font-weight-bold px-3 py-2" style="border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border:none; box-shadow: 0 4px 12px rgba(37,99,235,0.2); font-size: 11.5px;" onclick="openModalTambah()">
                    <i class="fi fi-rr-plus mr-1"></i> Tambah Pelanggaran
                </button>
            </div>
        </div>

        <!-- TOMBOL MOBILE -->
        <div class="mobile-only-view mb-3">
            <button type="button" class="btn btn-primary btn-block font-weight-bold py-2" style="border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border:none; font-size: 11.5px;" onclick="openModalTambah()">
                <i class="fi fi-rr-plus mr-1"></i> Tambah Pelanggaran Siswa
            </button>
        </div>

        <!-- 🔍 FILTER & SEARCH -->
        <div class="glass-card mb-3">
            <form method="GET" action="" class="row align-items-center">
                <div class="col-6 col-md-4 mb-2 mb-md-0">
                    <select name="kelas" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px; background:#F8FAFC; border:1px solid #E2E8F0; height:42px;" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($list_kelas as $k): ?>
                            <option value="<?= $k['nama_kelas'] ?>" <?= ($filter_kelas == $k['nama_kelas']) ? 'selected' : '' ?>>
                                Kelas <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-5 mb-2 mb-md-0">
                    <input type="text" name="q" value="<?= htmlspecialchars($search_q) ?>" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px; background:#F8FAFC; border:1px solid #E2E8F0; height:42px;" placeholder="Cari nama siswa / jenis pelanggaran / NIS...">
                </div>

                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-secondary btn-block font-weight-bold" style="border-radius: 10px; font-size: 11.5px; height:42px; background:#64748B; border:none;">
                        <i class="fi fi-rr-search mr-1"></i> Cari Catatan
                    </button>
                </div>
            </form>
        </div>

        <!-- 📋 TABEL CATATAN SISWA -->
        <div class="glass-card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr style="background:#F8FAFC; color:#64748B; font-size:10px; text-transform:uppercase;">
                            <th width="50" class="text-center">NO</th>
                            <th>SISWA & KELAS</th>
                            <th>JENIS PELANGGARAN</th>
                            <th>TINDAKAN / PENANGANAN</th>
                            <th class="text-center">POIN</th>
                            <th class="text-center">TANGGAL</th>
                            <th class="text-center" width="100">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if ($query_catatan && mysqli_num_rows($query_catatan) > 0):
                            while ($c = mysqli_fetch_assoc($query_catatan)):
                                $foto_siswa = !empty($c['foto']) ? $c['foto'] : '';
                                $foto_url = (!empty($foto_siswa) && file_exists('../uploads/siswa/' . $foto_siswa))
                                    ? '../uploads/siswa/' . $foto_siswa
                                    : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
                        ?>
                                <tr>
                                    <td class="text-muted text-center font-weight-bold"><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $foto_url ?>" alt="Foto" class="avatar-siswa-box">
                                            <div>
                                                <div class="font-weight-bold text-dark" style="font-size: 12.5px; line-height: 1.2;"><?= htmlspecialchars($c['nama_siswa']) ?></div>
                                                <small class="text-muted font-weight-semibold" style="font-size: 10px;">Kelas <?= htmlspecialchars($c['kelas'] ?? 'N/A') ?> • NIS: <?= htmlspecialchars($c['nis'] ?: '-') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold text-dark" style="font-size: 12px;">
                                            <i class="fi fi-rr-cross-circle text-danger mr-1"></i> <?= htmlspecialchars($c['jenis_pelanggaran']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted font-weight-semibold" style="font-size: 11px;"><?= htmlspecialchars($c['tindakan'] ?: '-') ?></small>
                                    </td>
                                    <td class="text-center font-weight-bold" style="font-size:12px;">
                                        <span class="badge badge-danger px-2 py-1" style="border-radius: 6px;">
                                            -<?= $c['poin'] ?>
                                        </span>
                                    </td>
                                    <td class="text-center small font-weight-semibold text-muted" style="font-size: 11px;">
                                        <?= date('d M Y', strtotime($c['tanggal'])) ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-warning btn-sm" style="border-radius:8px; padding: 3px 7px;" onclick='openModalEdit(<?= json_encode($c) ?>)' title="Edit">
                                            <i class="fi fi-rr-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" style="border-radius:8px; padding: 3px 7px;" onclick="konfirmasiHapus(<?= $c['id'] ?>)" title="Hapus">
                                            <i class="fi fi-rr-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <!-- EMPTY STATE RINGKAS 1 BARIS -->
                            <tr>
                                <td colspan="7" class="text-center py-3">
                                    <div class="d-flex align-items-center justify-content-center text-muted" style="gap: 8px;">
                                        <i class="fi fi-rr-notebook" style="font-size: 16px; opacity: 0.6;"></i>
                                        <span class="font-weight-bold small mb-0" style="font-size: 11.5px;">Belum ada catatan pelanggaran siswa yang tersimpan.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- 🛠️ MODAL FORM TAMBAH / EDIT CATATAN -->
    <div class="modal fade" id="modalCatatan" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalCatatanTitle" style="font-size: 15px;">
                        Tambah Pelanggaran Siswa
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action_catatan" id="action_catatan" value="tambah">
                        <input type="hidden" name="id_catatan" id="id_catatan" value="">

                        <!-- 1. FILTER KELAS DI MODAL -->
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-muted mb-1">1. Filter Kelas Siswa</label>
                            <select id="modal_filter_kelas" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px; background:#F8FAFC;" onchange="filterSiswaByKelas()">
                                <option value="">-- Semua Kelas --</option>
                                <?php foreach ($list_kelas as $k): ?>
                                    <option value="<?= $k['id_kelas'] ?>">Kelas <?= htmlspecialchars($k['nama_kelas']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- 2. PENCARIAN SISWA REALTIME -->
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-muted mb-1">2. Cari Nama / NIS Siswa</label>
                            <input type="text" id="modal_search_siswa" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px; background:#F8FAFC;" placeholder="Ketik nama atau NIS..." onkeyup="filterSiswaByKelas()">
                        </div>

                        <!-- 3. DROPDOWN SISWA HASIL FILTER -->
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-muted mb-1">3. Pilih Siswa <span class="text-danger">*</span></label>
                            <select name="id_siswa" id="id_siswa" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px;" required>
                                <option value="">-- Pilih Siswa --</option>
                            </select>
                            <small id="count_siswa_info" class="text-primary font-weight-bold d-block mt-1" style="font-size: 10px;"></small>
                        </div>

                        <div class="row">
                            <div class="col-8 form-group mb-2">
                                <label class="small font-weight-bold text-muted mb-1">Jenis Pelanggaran <span class="text-danger">*</span></label>
                                <input type="text" name="jenis_pelanggaran" id="jenis_pelanggaran" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px;" required placeholder="Contoh: Terlambat / Atribut Tidak Lengkap">
                            </div>
                            <div class="col-4 form-group mb-2">
                                <label class="small font-weight-bold text-muted mb-1">Poin</label>
                                <input type="number" name="poin" id="poin" value="5" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px;">
                            </div>
                        </div>

                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-muted mb-1">Tanggal Kejadian <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" id="tanggal" value="<?= date('Y-m-d') ?>" class="form-control font-weight-bold" style="border-radius: 10px; font-size: 12px;" required>
                        </div>

                        <div class="form-group mb-0">
                            <label class="small font-weight-bold text-muted mb-1">Tindakan / Penanganan</label>
                            <textarea name="tindakan" id="tindakan" rows="3" class="form-control font-weight-semibold" style="border-radius: 10px; font-size: 12px;" placeholder="Contoh: Teguran lisan & pemanggilan guru BK..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light font-weight-bold" style="border-radius: 10px; font-size: 11.5px;" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary font-weight-bold" style="border-radius: 10px; font-size: 11.5px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border:none;">
                            Simpan Pelanggaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- F. BOTTOM NAV MOBILE -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="presensi.php" class="nav-item-mobile <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <i class="fi fi-rr-comment-alt"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        <?= $flash_msg ?>

        const allSiswa = <?= json_encode($list_siswa_json) ?>;

        function filterSiswaByKelas(selectedSiswaId = null) {
            const selectedKelas = $('#modal_filter_kelas').val();
            const searchKeyword = $('#modal_search_siswa').val().toLowerCase().trim();
            const $selectSiswa = $('#id_siswa');

            $selectSiswa.empty().append('<option value="">-- Pilih Siswa --</option>');

            let count = 0;
            allSiswa.forEach(s => {
                const matchKelas = !selectedKelas || s.id_kelas == selectedKelas;
                const matchKeyword = !searchKeyword || s.nama.toLowerCase().includes(searchKeyword) || (s.nis && s.nis.toLowerCase().includes(searchKeyword));

                if (matchKelas && matchKeyword) {
                    const isSelected = selectedSiswaId && (s.id == selectedSiswaId || s.nis == selectedSiswaId);
                    const option = `<option value="${s.id}" ${isSelected ? 'selected' : ''}>${s.nama} (${s.nama_kelas || 'N/A'} - NIS: ${s.nis || '-'})</option>`;
                    $selectSiswa.append(option);
                    count++;
                }
            });

            $('#count_siswa_info').text(`Ditemukan ${count} siswa.`);
        }

        function openModalTambah() {
            $('#action_catatan').val('tambah');
            $('#id_catatan').val('');
            $('#modal_filter_kelas').val('');
            $('#modal_search_siswa').val('');
            $('#jenis_pelanggaran').val('');
            $('#poin').val('5');
            $('#tanggal').val('<?= date('Y-m-d') ?>');
            $('#tindakan').val('');
            $('#modalCatatanTitle').text('Tambah Pelanggaran Siswa');

            filterSiswaByKelas();
            $('#modalCatatan').modal('show');
        }

        function openModalEdit(data) {
            $('#action_catatan').val('edit');
            $('#id_catatan').val(data.id);
            $('#modal_filter_kelas').val('');
            $('#modal_search_siswa').val('');
            $('#jenis_pelanggaran').val(data.jenis_pelanggaran || '');
            $('#poin').val(data.poin || 0);
            $('#tanggal').val(data.tanggal);
            $('#tindakan').val(data.tindakan || '');
            $('#modalCatatanTitle').text('Edit Pelanggaran Siswa');

            filterSiswaByKelas(data.nis || data.nama_siswa);
            $('#modalCatatan').modal('show');
        }

        function konfirmasiHapus(id) {
            Swal.fire({
                title: 'Hapus Catatan?',
                text: "Data catatan ini akan dihapus secara permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'catatan_siswa.php?hapus=' + id;
                }
            });
        }
    </script>
</body>

</html>