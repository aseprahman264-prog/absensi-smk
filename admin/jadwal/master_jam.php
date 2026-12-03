<?php
session_start();

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

$daftar_hari  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$hari_aktif   = isset($_GET['hari']) && in_array($_GET['hari'], $daftar_hari) ? $_GET['hari'] : 'Senin';
$filter_kelas = isset($_GET['id_kelas']) ? (int)$_GET['id_kelas'] : 0;

$query_param_filter = $filter_kelas > 0 ? "&id_kelas=" . $filter_kelas : "";

// Helper susun ulang urutan kronologis berdasarkan jam_mulai ASC
function urutkanUlangSlot($conn, $hari, $id_kelas_sql)
{
    $cond_kelas = ($id_kelas_sql === "NULL") ? "id_kelas IS NULL" : "id_kelas = $id_kelas_sql";
    $q_all = mysqli_query($conn, "SELECT id_jam, jenis FROM jam_pelajaran 
                                  WHERE hari = '$hari' AND $cond_kelas 
                                  ORDER BY jam_mulai ASC, jam_selesai ASC");
    if ($q_all) {
        $urut = 1;
        while ($r = mysqli_fetch_assoc($q_all)) {
            $id_j = (int)$r['id_jam'];
            mysqli_query($conn, "UPDATE jam_pelajaran SET urutan = '$urut' WHERE id_jam = '$id_j'");
            $urut++;
        }
    }
}

// Ambil daftar kelas untuk dropdown form & filter
$daftar_kelas = [];
$q_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
if ($q_kelas) {
    while ($k = mysqli_fetch_assoc($q_kelas)) {
        $daftar_kelas[] = $k;
    }
}

// 1. PROSES TAMBAH SLOT JAM
if (isset($_POST['simpan_jam'])) {
    $hari        = mysqli_real_escape_string($conn, $_POST['hari']);
    $id_kelas    = !empty($_POST['id_kelas']) ? (int)$_POST['id_kelas'] : "NULL";
    $urutan      = (int)$_POST['urutan'];
    $nama_sesi   = mysqli_real_escape_string($conn, trim($_POST['nama_sesi']));
    $ruangan     = mysqli_real_escape_string($conn, trim($_POST['ruangan'] ?? ''));
    $jenis       = mysqli_real_escape_string($conn, $_POST['jenis']);
    $jam_mulai   = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_selesai = mysqli_real_escape_string($conn, $_POST['jam_selesai']);

    if ($jenis === 'istirahat' && $ruangan === '') {
        $ruangan = '-';
    }

    if (empty($nama_sesi) || empty($jam_mulai) || empty($jam_selesai)) {
        $_SESSION['error'] = "Semua kolom slot waktu wajib dilengkapi!";
    } elseif ($jenis === 'pelajaran' && empty($ruangan)) {
        $_SESSION['error'] = "Kolom <b>Ruangan</b> wajib diisi untuk sesi Jam Pelajaran!";
    } elseif ($jam_mulai >= $jam_selesai) {
        $_SESSION['error'] = "<b>Jam Selesai</b> harus lebih akhir daripada <b>Jam Mulai</b>!";
    } else {
        mysqli_query($conn, "INSERT INTO jam_pelajaran (hari, id_kelas, urutan, nama_sesi, ruangan, jenis, jam_mulai, jam_selesai) 
                             VALUES ('$hari', $id_kelas, '$urutan', '$nama_sesi', '$ruangan', '$jenis', '$jam_mulai', '$jam_selesai')");
        $_SESSION['edited_slot_id'] = mysqli_insert_id($conn);
        urutkanUlangSlot($conn, $hari, $id_kelas);
        $_SESSION['sukses'] = "Slot <b>$nama_sesi</b> hari <b>$hari</b> berhasil ditambahkan!";
    }
    header("Location: master_jam.php?hari=" . urlencode($hari) . $query_param_filter);
    exit;
}

// 2. PROSES EDIT / UPDATE SLOT JAM
if (isset($_POST['update_jam'])) {
    $id_jam      = (int)$_POST['id_jam'];
    $hari        = mysqli_real_escape_string($conn, $_POST['hari']);
    $id_kelas    = !empty($_POST['id_kelas']) ? (int)$_POST['id_kelas'] : "NULL";
    $urutan      = (int)$_POST['urutan'];
    $nama_sesi   = mysqli_real_escape_string($conn, trim($_POST['nama_sesi']));
    $ruangan     = mysqli_real_escape_string($conn, trim($_POST['ruangan'] ?? ''));
    $jenis       = mysqli_real_escape_string($conn, $_POST['jenis']);
    $jam_mulai   = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_selesai = mysqli_real_escape_string($conn, $_POST['jam_selesai']);

    if ($jenis === 'istirahat' && $ruangan === '') {
        $ruangan = '-';
    }

    if (empty($nama_sesi) || empty($jam_mulai) || empty($jam_selesai)) {
        $_SESSION['error'] = "Semua kolom slot waktu wajib dilengkapi!";
    } elseif ($jenis === 'pelajaran' && empty($ruangan)) {
        $_SESSION['error'] = "Kolom <b>Ruangan</b> wajib diisi untuk sesi Jam Pelajaran!";
    } elseif ($jam_mulai >= $jam_selesai) {
        $_SESSION['error'] = "<b>Jam Selesai</b> harus lebih akhir daripada <b>Jam Mulai</b>!";
    } else {
        mysqli_query($conn, "UPDATE jam_pelajaran SET 
                             id_kelas    = $id_kelas,
                             urutan      = '$urutan',
                             nama_sesi   = '$nama_sesi',
                             ruangan     = '$ruangan',
                             jenis       = '$jenis',
                             jam_mulai   = '$jam_mulai',
                             jam_selesai = '$jam_selesai'
                             WHERE id_jam = '$id_jam'");
        $_SESSION['edited_slot_id'] = $id_jam;
        urutkanUlangSlot($conn, $hari, $id_kelas);
        $_SESSION['sukses'] = "Slot <b>$nama_sesi</b> berhasil diperbarui!";
    }
    header("Location: master_jam.php?hari=" . urlencode($hari) . $query_param_filter);
    exit;
}

// 3. PROSES SALIN DARI HARI LAIN
if (isset($_POST['salin_hari'])) {
    $dari_hari = mysqli_real_escape_string($conn, $_POST['dari_hari']);
    $ke_hari   = mysqli_real_escape_string($conn, $_POST['ke_hari']);

    if ($dari_hari !== $ke_hari) {
        $q_sumber = mysqli_query($conn, "SELECT * FROM jam_pelajaran WHERE hari = '$dari_hari' ORDER BY id_kelas ASC, jam_mulai ASC");
        if ($q_sumber && mysqli_num_rows($q_sumber) > 0) {
            mysqli_query($conn, "DELETE FROM jam_pelajaran WHERE hari = '$ke_hari'");
            while ($s = mysqli_fetch_assoc($q_sumber)) {
                $ik = !empty($s['id_kelas']) ? (int)$s['id_kelas'] : "NULL";
                $u  = (int)$s['urutan'];
                $ns = mysqli_real_escape_string($conn, $s['nama_sesi']);
                $rg = mysqli_real_escape_string($conn, $s['ruangan'] ?? '-');
                $jn = mysqli_real_escape_string($conn, $s['jenis']);
                $jm = mysqli_real_escape_string($conn, $s['jam_mulai']);
                $js = mysqli_real_escape_string($conn, $s['jam_selesai']);
                mysqli_query($conn, "INSERT INTO jam_pelajaran (hari, id_kelas, urutan, nama_sesi, ruangan, jenis, jam_mulai, jam_selesai) 
                                     VALUES ('$ke_hari', $ik, '$u', '$ns', '$rg', '$jn', '$jm', '$js')");
            }
            $_SESSION['sukses'] = "Susunan jam hari <b>$dari_hari</b> berhasil disalin ke hari <b>$ke_hari</b>!";
        } else {
            $_SESSION['error'] = "Slot jam hari <b>$dari_hari</b> masih kosong, tidak ada yang bisa disalin.";
        }
    }
    header("Location: master_jam.php?hari=" . urlencode($ke_hari) . $query_param_filter);
    exit;
}

// 4. PROSES HAPUS SLOT JAM
if (isset($_GET['hapus'])) {
    $id_jam = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM jam_pelajaran WHERE id_jam = '$id_jam'");
    $_SESSION['sukses'] = "Slot waktu berhasil dihapus dari daftar!";
    header("Location: master_jam.php?hari=" . urlencode($hari_aktif) . $query_param_filter);
    exit;
}

// AMBIL DATA & JOIN KE JADWAL -> MAPEL -> GURU AGAR NAMA GURU & MAPEL IKUT TAMPIL
$where_kelas = ($filter_kelas > 0) ? " AND jp.id_kelas = '$filter_kelas'" : "";

$q_jam = mysqli_query($conn, "SELECT jp.*, k.nama_kelas,
                                     m.nama_mapel, g.nama AS nama_guru,
                                     j.keterangan AS ket_jadwal
                              FROM jam_pelajaran jp 
                              LEFT JOIN kelas k ON jp.id_kelas = k.id_kelas 
                              LEFT JOIN jadwal j ON j.hari = jp.hari 
                                   AND (jp.id_kelas IS NULL OR j.id_kelas = jp.id_kelas)
                                   AND TIME_FORMAT(j.jam_mulai, '%H:%i') = TIME_FORMAT(jp.jam_mulai, '%H:%i')
                                   AND TIME_FORMAT(j.jam_selesai, '%H:%i') = TIME_FORMAT(jp.jam_selesai, '%H:%i')
                              LEFT JOIN mapel m ON j.id_mapel = m.id
                              LEFT JOIN guru g ON m.id_guru = g.id OR m.id_guru = g.nip
                              WHERE jp.hari = '$hari_aktif' $where_kelas 
                              GROUP BY jp.id_jam
                              ORDER BY k.nama_kelas ASC, jp.jam_mulai ASC, jp.jam_selesai ASC");

$list_slot       = [];
$total_slot      = 0;
$total_pelajaran = 0;
$total_istirahat = 0;
$total_menit     = 0;

if ($q_jam) {
    while ($row = mysqli_fetch_assoc($q_jam)) {
        $dur = max(0, round((strtotime($row['jam_selesai']) - strtotime($row['jam_mulai'])) / 60));
        $row['durasi_menit'] = $dur;
        $list_slot[] = $row;

        $total_slot++;
        $total_menit += $dur;
        if ($row['jenis'] === 'istirahat') {
            $total_istirahat++;
        } else {
            $total_pelajaran++;
        }
    }
}

$edited_slot_id = $_SESSION['edited_slot_id'] ?? null;
$sess_sukses    = $_SESSION['sukses'] ?? null;
$sess_error     = $_SESSION['error'] ?? null;

unset($_SESSION['edited_slot_id'], $_SESSION['sukses'], $_SESSION['error']);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-animated {
        animation: slideUpFade 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .hero-card-anim-1 {
        animation: slideUpFade 0.5s ease 0.08s both;
    }

    .hero-card-anim-2 {
        animation: slideUpFade 0.5s ease 0.16s both;
    }

    .hero-card-anim-3 {
        animation: slideUpFade 0.5s ease 0.24s both;
    }

    .hero-card-anim-4 {
        animation: slideUpFade 0.5s ease 0.32s both;
    }

    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 22px 26px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 12.5px;
        overflow-x: hidden;
    }

    a,
    a:hover,
    a:focus {
        text-decoration: none !important;
    }

    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-red {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-purple {
        background: linear-gradient(135deg, #6366F1 0%, #4338CA 100%);
        color: #FFFFFF !important;
    }

    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 16px 18px;
        color: #FFFFFF !important;
        overflow: hidden;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        display: block;
    }

    .card-hero:hover {
        transform: translateY(-5px);
        box-shadow: 0 14px 28px rgba(67, 24, 255, 0.16);
    }

    .card-hero-purple {
        background: linear-gradient(135deg, #4318FF 0%, #6AD2FF 100%);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    }

    .card-hero-amber {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
    }

    .card-hero-cyan {
        background: linear-gradient(135deg, #0284C7 0%, #38BDF8 100%);
    }

    .wm-icon {
        position: absolute;
        bottom: -14px;
        right: -10px;
        font-size: 78px;
        opacity: 0.17;
        color: #FFFFFF !important;
        pointer-events: none;
        transform: rotate(-8deg);
        transition: transform 0.4s ease, opacity 0.4s ease;
    }

    .card-hero:hover .wm-icon {
        transform: scale(1.12) rotate(0deg);
        opacity: 0.26;
    }

    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        font-weight: 600;
        position: relative;
        z-index: 2;
    }

    .hero-icon-circle {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        color: #FFFFFF;
    }

    .hero-val {
        font-size: 22px;
        font-weight: 800;
        margin: 7px 0 3px 0;
        line-height: 1.1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 10.5px;
        opacity: 0.92;
        font-weight: 500;
        position: relative;
        z-index: 2;
    }

    .badge-luxury-trans {
        padding: 3px 8px;
        border-radius: 14px;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF !important;
    }

    .btn-back-pill {
        height: 34px;
        font-size: 11px;
        border: 1px solid #E0E5F2;
        background: #FFFFFF;
        color: #64748B;
        font-weight: 700;
        border-radius: 50px;
        padding: 0 15px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .btn-back-pill:hover {
        background: #E2E8F0;
        color: #1E293B;
    }

    .hari-tab-bar {
        display: flex;
        gap: 6px;
        background: #FFFFFF;
        padding: 6px;
        border-radius: 16px;
        border: 1px solid #E2E8F0;
        margin-bottom: 18px;
        flex-wrap: wrap;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
    }

    .hari-tab-item {
        flex: 1;
        text-align: center;
        padding: 7px 10px;
        border-radius: 11px;
        font-size: 12px;
        font-weight: 700;
        color: #64748B;
        transition: all 0.2s ease;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }

    .hari-tab-item:hover {
        background: #F1F5F9;
        color: #1E293B;
    }

    .hari-tab-item.active {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        color: #FFFFFF !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
    }

    .card-box {
        background: #FFFFFF;
        border-radius: 18px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.035);
    }

    .form-label-compact {
        font-size: 10.5px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .input-compact {
        height: 36px;
        font-size: 12px;
        border-radius: 10px;
        border: 1px solid #CBD5E1;
        color: #1E293B;
        font-weight: 600;
    }

    .input-compact:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
    }

    .quick-room-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 5px;
    }

    .room-chip-btn {
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        color: #475569;
        font-size: 9.5px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .room-chip-btn:hover {
        background: #EFF6FF;
        border-color: #93C5FD;
        color: #1D4ED8;
    }

    .table-full {
        width: 100%;
        border-collapse: collapse;
    }

    .table-full th {
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748B;
        padding: 11px 12px;
        border-top: none;
        border-bottom: 1.5px solid #E2E8F0;
        white-space: nowrap;
    }

    .table-full td {
        font-size: 12px;
        padding: 10px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #F1F5F9;
        color: #334155;
    }

    .table-full tbody tr:hover {
        background-color: #F8FAFC;
    }

    .tr-highlight-edited {
        background-color: #ECFDF5 !important;
    }

    .urutan-badge {
        width: 25px;
        height: 25px;
        border-radius: 7px;
        background: #F1F5F9;
        color: #1E293B;
        font-size: 11px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #E2E8F0;
    }

    .pill-kelas {
        background: #EEF2FF;
        color: #4338CA;
        border: 1px solid #C7D2FE;
        font-weight: 700;
        font-size: 10.5px;
        padding: 3px 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .pill-pelajaran {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
        font-weight: 700;
        font-size: 10px;
        padding: 3px 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .pill-istirahat {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
        font-weight: 700;
        font-size: 10px;
        padding: 3px 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .pill-ruangan {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
        font-weight: 700;
        font-size: 10.5px;
        padding: 3px 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .pill-durasi {
        background: #F0F9FF;
        color: #0369A1;
        border: 1px solid #BAE6FD;
        font-weight: 800;
        font-size: 10.5px;
        padding: 3px 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .time-chip {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        padding: 4px 10px;
        border-radius: 9px;
        font-size: 11px;
        font-weight: 700;
        color: #1E293B;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
    }

    .guru-tag {
        font-size: 10.5px;
        font-weight: 600;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .btn-action-solid-edit {
        width: 29px;
        height: 29px;
        border-radius: 8px;
        background: #3B82F6;
        color: #FFFFFF !important;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 8px rgba(59, 130, 246, 0.28);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-action-solid-edit:hover {
        background: #1D4ED8;
        transform: translateY(-2px);
    }

    .btn-action-solid-delete {
        width: 29px;
        height: 29px;
        border-radius: 8px;
        background: #EF4444;
        color: #FFFFFF !important;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.28);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-action-solid-delete:hover {
        background: #DC2626;
        transform: translateY(-2px);
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 17px; gap: 8px;">
                <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-time-fast"></i></span>
                Master Slot Jam Pelajaran, Ruangan & Istirahat
            </h4>
            <p class="text-muted m-0 mt-1" style="font-size: 11px;">
                Tersusun otomatis secara kronologis dari pagi hingga siang lengkap dengan ruangan & guru pengampu
            </p>
        </div>
        <a href="jadwal.php" class="btn-back-pill">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-arrow-left"></i></span> Kembali ke Jadwal
        </a>
    </div>

    <!-- 4 CARDS HERO DENGAN WATERMARK FLATICON -->
    <div class="row mb-3">
        <div class="col-md-3 col-6 mb-2 mb-md-0 hero-card-anim-1">
            <div class="card-hero card-hero-purple">
                <i class="fi fi-rr-layers wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Slot (<?= $hari_aktif ?>)</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-layers"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_slot) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Sesi Terdaftar</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-calendar"></i> <?= strtoupper($hari_aktif) ?></span>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6 mb-2 mb-md-0 hero-card-anim-2">
            <div class="card-hero card-hero-green">
                <i class="fi fi-rr-book-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Jam Pelajaran</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-book-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_pelajaran) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Slot KBM Aktif</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-graduation-cap"></i> KBM</span>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6 mb-2 mb-md-0 hero-card-anim-3">
            <div class="card-hero card-hero-amber">
                <i class="fi fi-rr-mug-hot-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Jam Istirahat</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-mug-hot-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_istirahat) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Jeda / Upacara / Ishoma</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-bell"></i> BREAK</span>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6 mb-2 mb-md-0 hero-card-anim-4">
            <div class="card-hero card-hero-cyan">
                <i class="fi fi-rr-hourglass-end wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Durasi</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-hourglass-end"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_menit) ?> <small style="font-size: 12px; font-weight: 600;">Mnt</small></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Akumulasi Waktu</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-clock"></i> DURASI</span>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB NAVIGASI HARI -->
    <div class="hari-tab-bar">
        <?php foreach ($daftar_hari as $h):
            $q_cnt = mysqli_query($conn, "SELECT COUNT(*) as c FROM jam_pelajaran WHERE hari = '$h'" . ($filter_kelas > 0 ? " AND id_kelas = '$filter_kelas'" : ""));
            $cnt_h = ($q_cnt) ? (mysqli_fetch_assoc($q_cnt)['c'] ?? 0) : 0;
        ?>
            <a href="?hari=<?= $h ?><?= $query_param_filter ?>" class="hari-tab-item <?= ($hari_aktif === $h) ? 'active' : '' ?>">
                <?php if ($hari_aktif === $h): ?>
                    <span class="icon-badge icon-badge-sm" style="width: 15px; height: 15px; font-size: 8px; background: rgba(255,255,255,0.25); color: #fff;"><i class="fi fi-rr-calendar"></i></span>
                <?php endif; ?>
                <?= $h ?>
                <span class="badge" style="background: <?= ($hari_aktif === $h) ? 'rgba(255,255,255,0.25)' : '#E2E8F0' ?>; color: <?= ($hari_aktif === $h) ? '#FFF' : '#475569' ?>; border-radius: 12px; font-size: 10px; padding: 2px 7px;">
                    <?= $cnt_h ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- BARIS ATAS: FORM TAMBAH SLOT (KIRI) & SALIN SUSUNAN (KANAN) -->
    <div class="row mb-3">
        <!-- FORM TAMBAH / EDIT SLOT -->
        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="card-box p-3 h-100" id="boxFormSlot">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="font-weight-bold m-0 d-flex align-items-center" id="formTitle" style="color: #1E293B; font-size: 12.5px; gap: 7px;">
                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-add"></i></span>
                        Tambah Slot (<span class="text-primary"><?= $hari_aktif ?></span>)
                    </h6>
                    <button type="button" id="btnBatalEdit" onclick="resetFormTambah()" class="btn btn-sm btn-light text-danger font-weight-bold d-none" style="font-size: 10.5px; border-radius: 8px; padding: 2px 9px;">
                        <i class="fi fi-rr-cross-small"></i> Batal Edit
                    </button>
                </div>

                <form method="POST" id="formSlotJam" novalidate>
                    <input type="hidden" name="hari" value="<?= $hari_aktif ?>">
                    <input type="hidden" name="id_jam" id="inputIdJam" value="">
                    <input type="hidden" name="simpan_jam" id="inputActionSlot" value="1">

                    <div class="row">
                        <!-- KELAS -->
                        <div class="col-md-4 mb-2">
                            <label class="form-label-compact">
                                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-building"></i></span> Kelas
                            </label>
                            <select name="id_kelas" id="inputIdKelas" class="form-control input-compact">
                                <option value="">-- Umum / Semua Kelas --</option>
                                <?php foreach ($daftar_kelas as $k): ?>
                                    <option value="<?= $k['id_kelas'] ?>" <?= ($filter_kelas == $k['id_kelas']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kelas']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- URUTAN -->
                        <div class="col-md-2 col-4 mb-2">
                            <label class="form-label-compact">
                                <span class="icon-badge icon-badge-sm badge-grad-purple" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-list-check"></i></span> Urutan
                            </label>
                            <input type="number" name="urutan" id="inputUrutan" class="form-control input-compact" value="<?= $total_slot + 1 ?>">
                        </div>

                        <!-- JENIS SESI -->
                        <div class="col-md-3 col-8 mb-2">
                            <label class="form-label-compact">
                                <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-apps"></i></span> Jenis Sesi
                            </label>
                            <select name="jenis" id="inputJenis" class="form-control input-compact" onchange="autoLabelSesi()">
                                <option value="pelajaran">Jam Pelajaran (KBM)</option>
                                <option value="istirahat">Istirahat / Non-KBM</option>
                            </select>
                        </div>

                        <!-- NAMA SLOT -->
                        <div class="col-md-3 mb-2">
                            <label class="form-label-compact">
                                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-tags"></i></span> Nama Slot
                            </label>
                            <input type="text" name="nama_sesi" id="inputNamaSesi" class="form-control input-compact" placeholder="Contoh: Jam Ke-1" autocomplete="off">
                        </div>

                        <!-- RUANGAN + CHIP CEPAT -->
                        <div class="col-md-5 mb-2" id="groupInputRuangan">
                            <label class="form-label-compact">
                                <span class="icon-badge icon-badge-sm badge-grad-cyan" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-door-open"></i></span> Ruangan / Tempat
                            </label>
                            <input type="text" name="ruangan" id="inputRuangan" class="form-control input-compact" placeholder="Contoh: Ruang Kelas / Lab Komputer" autocomplete="off">
                            <div class="quick-room-chips">
                                <button type="button" class="room-chip-btn" onclick="pilihRuanganCepat('Ruang Kelas')">Ruang Kelas</button>
                                <button type="button" class="room-chip-btn" onclick="pilihRuanganCepat('Lab Komputer')">Lab Komputer</button>
                                <button type="button" class="room-chip-btn" onclick="pilihRuanganCepat('Lab Otomotif')">Lab Otomotif</button>
                                <button type="button" class="room-chip-btn" onclick="pilihRuanganCepat('Lapangan')">Lapangan</button>
                            </div>
                        </div>

                        <!-- JAM MULAI -->
                        <div class="col-md-2 col-6 mb-2">
                            <label class="form-label-compact">
                                <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-clock"></i></span> Jam Mulai
                            </label>
                            <input type="time" name="jam_mulai" id="inputJamMulai" class="form-control input-compact">
                        </div>

                        <!-- JAM SELESAI -->
                        <div class="col-md-2 col-6 mb-2">
                            <label class="form-label-compact">
                                <span class="icon-badge icon-badge-sm badge-grad-red" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-alarm-clock"></i></span> Jam Selesai
                            </label>
                            <input type="time" name="jam_selesai" id="inputJamSelesai" class="form-control input-compact">
                        </div>

                        <!-- TOMBOL SIMPAN -->
                        <div class="col-md-3 mb-2 d-flex align-items-start" style="padding-top: 21px;">
                            <button type="submit" id="btnSubmitSlot" class="btn btn-primary btn-block font-weight-bold d-flex align-items-center justify-content-center" style="border-radius: 10px; font-size: 11.5px; height: 36px; gap: 6px; background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); border: none; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);">
                                <i class="fi fi-rr-disk"></i> Simpan Slot
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD SALIN SUSUNAN -->
        <div class="col-lg-4">
            <div class="card-box p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center mb-2 pb-2 border-bottom" style="gap: 7px;">
                        <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-copy"></i></span>
                        <h6 class="font-weight-bold m-0" style="color: #1E293B; font-size: 12.5px;">
                            Salin Susunan ke <?= $hari_aktif ?>
                        </h6>
                    </div>
                    <p class="text-muted mb-3" style="font-size: 11px; line-height: 1.5;">
                        Duplikasi cepat susunan jam & ruangan semua kelas dari hari lain ke hari <b><?= $hari_aktif ?></b> tanpa input ulang satu per satu.
                    </p>
                </div>

                <form method="POST" id="formSalinHari">
                    <input type="hidden" name="ke_hari" value="<?= $hari_aktif ?>">
                    <input type="hidden" name="salin_hari" value="1">
                    <label class="form-label-compact">Pilih Hari Sumber</label>
                    <div class="d-flex" style="gap: 6px;">
                        <select name="dari_hari" id="selectDariHari" class="form-control input-compact font-weight-bold" style="font-size: 11.5px;">
                            <?php foreach ($daftar_hari as $dh): if ($dh === $hari_aktif) continue; ?>
                                <option value="<?= $dh ?>">Dari hari <?= $dh ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" onclick="confirmSalinHari()" class="btn btn-primary font-weight-bold px-3 d-inline-flex align-items-center" style="border-radius: 10px; font-size: 11.5px; height: 36px; white-space: nowrap; gap: 5px; background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%); border: none;">
                            <i class="fi fi-rr-copy"></i> Salin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- BAGIAN BAWAH (FULL WIDTH): TABEL DAFTAR SLOT WAKTU, RUANGAN & GURU PENGAMPU -->
    <div class="row">
        <div class="col-12">
            <div class="card-box overflow-hidden">
                <div class="px-3 py-2 border-bottom d-flex flex-wrap justify-content-between align-items-center" style="background: #F8FAFC; gap: 8px;">
                    <span class="font-weight-bold d-flex align-items-center" style="color: #1E293B; font-size: 12.5px; gap: 7px;">
                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-list"></i></span>
                        Daftar Slot Waktu, Ruangan & Guru Pengampu — Hari <?= $hari_aktif ?>
                    </span>

                    <!-- FILTER KELAS DI TABEL -->
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <select id="filterKelasSelect" onchange="window.location.href='?hari=<?= urlencode($hari_aktif) ?>' + (this.value ? '&id_kelas=' + this.value : '')" class="form-control" style="height: 30px; font-size: 11px; font-weight: 700; border-radius: 8px; padding: 2px 10px; border: 1px solid #CBD5E1; color: #1E293B;">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($daftar_kelas as $fk): ?>
                                <option value="<?= $fk['id_kelas'] ?>" <?= ($filter_kelas == $fk['id_kelas']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fk['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <span class="badge badge-primary" style="border-radius: 8px; font-size: 10.5px; padding: 5px 10px; white-space: nowrap;">
                            <?= $total_slot ?> Slot
                        </span>
                    </div>
                </div>

                <div>
                    <table class="table table-full mb-0">
                        <thead style="background: #FFFFFF;">
                            <tr>
                                <th class="text-center" style="width: 45px;">No</th>
                                <th>Kelas</th>
                                <th>Nama Sesi</th>
                                <th>Mata Pelajaran & Guru Pengampu</th>
                                <th>Ruangan</th>
                                <th>Jenis</th>
                                <th class="text-center">Waktu</th>
                                <th class="text-center">Durasi</th>
                                <th class="text-center" style="width: 85px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($list_slot)): ?>
                                <?php
                                $no_urut = 1;
                                foreach ($list_slot as $jm):
                                    $is_row_edited = ($edited_slot_id && $jm['id_jam'] == $edited_slot_id);
                                    $ruangan_slot  = !empty($jm['ruangan']) ? $jm['ruangan'] : '-';
                                    $nama_kelas_jm = !empty($jm['nama_kelas']) ? $jm['nama_kelas'] : 'Umum';
                                    $nama_mapel_jm = $jm['nama_mapel'] ?? '';
                                    $nama_guru_jm  = $jm['nama_guru'] ?? '';
                                ?>
                                    <tr class="<?= $is_row_edited ? 'tr-highlight-edited' : '' ?>">
                                        <td class="text-center">
                                            <span class="urutan-badge"><?= $no_urut++ ?></span>
                                        </td>
                                        <td>
                                            <span class="pill-kelas">
                                                <i class="fi fi-rr-building" style="font-size: 9px;"></i>
                                                <?= htmlspecialchars($nama_kelas_jm) ?>
                                            </span>
                                        </td>
                                        <td class="font-weight-bold" style="color: #1E293B;">
                                            <div class="d-flex align-items-center" style="gap: 7px;">
                                                <?php if ($jm['jenis'] === 'istirahat'): ?>
                                                    <span class="icon-badge icon-badge-sm badge-grad-orange" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-mug-hot-alt"></i></span>
                                                <?php else: ?>
                                                    <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 18px; height: 18px; font-size: 9px;"><i class="fi fi-rr-book-alt"></i></span>
                                                <?php endif; ?>
                                                <span><?= htmlspecialchars($jm['nama_sesi']) ?></span>
                                                <?php if ($is_row_edited): ?>
                                                    <span class="badge badge-success" style="font-size: 9px; border-radius: 6px;">Baru</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($jm['jenis'] === 'istirahat'): ?>
                                                <span class="text-muted" style="font-size: 11px; font-style: italic;">Jeda / Non-KBM</span>
                                            <?php elseif (!empty($nama_mapel_jm)): ?>
                                                <div class="font-weight-bold" style="color: #1E293B; font-size: 11.5px; line-height: 1.25;">
                                                    <?= htmlspecialchars($nama_mapel_jm) ?>
                                                </div>
                                                <div class="guru-tag mt-1">
                                                    <i class="fi fi-rr-user text-primary" style="font-size: 9.5px;"></i>
                                                    <?= !empty($nama_guru_jm) ? htmlspecialchars($nama_guru_jm) : '<span class="text-muted">Guru belum diplot</span>' ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size: 11px;">Belum diplot di jadwal</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ruangan_slot !== '-'): ?>
                                                <span class="pill-ruangan">
                                                    <i class="fi fi-rr-door-open" style="font-size: 9.5px;"></i>
                                                    <?= htmlspecialchars($ruangan_slot) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted font-weight-bold" style="font-size: 11px;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($jm['jenis'] === 'istirahat'): ?>
                                                <span class="pill-istirahat"><i class="fi fi-rr-bell" style="font-size: 9px;"></i> Istirahat</span>
                                            <?php else: ?>
                                                <span class="pill-pelajaran"><i class="fi fi-rr-graduation-cap" style="font-size: 9px;"></i> Pelajaran</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="time-chip">
                                                <i class="fi fi-rr-clock text-primary" style="font-size: 10px;"></i>
                                                <?= substr($jm['jam_mulai'], 0, 5) ?> - <?= substr($jm['jam_selesai'], 0, 5) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="pill-durasi">
                                                <i class="fi fi-rr-hourglass-end" style="font-size: 9px;"></i>
                                                <?= number_format($jm['durasi_menit']) ?> Mnt
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex" style="gap: 6px;">
                                                <button type="button"
                                                    class="btn-action-solid-edit"
                                                    title="Edit Slot"
                                                    onclick='editSlot(<?= json_encode([
                                                                            "id_jam"      => $jm["id_jam"],
                                                                            "id_kelas"    => $jm["id_kelas"] ?? "",
                                                                            "urutan"      => $jm["urutan"],
                                                                            "nama_sesi"   => $jm["nama_sesi"],
                                                                            "ruangan"     => $jm["ruangan"] ?? "",
                                                                            "jenis"       => $jm["jenis"],
                                                                            "jam_mulai"   => substr($jm["jam_mulai"], 0, 5),
                                                                            "jam_selesai" => substr($jm["jam_selesai"], 0, 5)
                                                                        ]) ?>)'>
                                                    <i class="fi fi-rr-edit" style="font-size: 11.5px;"></i>
                                                </button>
                                                <button type="button"
                                                    class="btn-action-solid-delete"
                                                    title="Hapus Slot"
                                                    onclick="confirmDeleteSlot(<?= $jm['id_jam'] ?>, '<?= addslashes(htmlspecialchars($jm['nama_sesi'] . ' (' . $nama_kelas_jm . ')')) ?>')">
                                                    <i class="fi fi-rr-trash" style="font-size: 11.5px;"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted" style="font-size: 12px;">
                                        <i class="fi fi-rr-calendar-exclamation d-block mb-2" style="font-size: 28px; opacity: 0.35;"></i>
                                        Belum ada slot waktu untuk hari <b><?= $hari_aktif ?></b>.<br>Tambahkan jadwal di menu Jadwal atau isi manual melalui form di atas.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    const defaultUrutan = <?= $total_slot + 1 ?>;
    const hariAktif = "<?= $hari_aktif ?>";
    const filterKelas = "<?= $filter_kelas > 0 ? '&id_kelas=' . $filter_kelas : '' ?>";

    const styleNoOutline = document.createElement('style');
    styleNoOutline.innerHTML = `.swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, .swal2-cancel:focus, button:focus { outline: none !important; box-shadow: none !important; }`;
    document.head.appendChild(styleNoOutline);

    function pilihRuanganCepat(namaRuangan) {
        const input = document.getElementById('inputRuangan');
        input.value = namaRuangan;
        input.focus();
    }

    function autoLabelSesi() {
        const jenis = document.getElementById('inputJenis').value;
        const input = document.getElementById('inputNamaSesi');
        const groupRuang = document.getElementById('groupInputRuangan');
        const inputRuang = document.getElementById('inputRuangan');

        if (jenis === 'istirahat') {
            input.placeholder = 'Contoh: Upacara Bendera / Istirahat 1';
            groupRuang.style.display = 'none';
            inputRuang.value = '-';
        } else {
            input.placeholder = 'Contoh: Jam Ke-1';
            groupRuang.style.display = 'block';
            if (inputRuang.value === '-') inputRuang.value = '';
        }
    }

    function showValidationAlert(pesanError, fokusEl) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                    .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                    .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                    .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                    .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                    .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                    .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; }
                </style>
                <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                <div class="alert-err-title">Data Belum Lengkap!</div>
                <p class="err-text">${pesanError}</p>
            `,
            confirmButtonText: 'Lengkapi Sekarang',
            customClass: {
                confirmButton: 'btn-retry'
            },
            buttonsStyling: false
        }).then(() => {
            if (fokusEl) fokusEl.focus();
        });
    }

    document.getElementById('formSlotJam').addEventListener('submit', function(e) {
        const urutan = document.getElementById('inputUrutan');
        const jenis = document.getElementById('inputJenis').value;
        const namaSesi = document.getElementById('inputNamaSesi');
        const ruangan = document.getElementById('inputRuangan');
        const jamMulai = document.getElementById('inputJamMulai');
        const jamSelesai = document.getElementById('inputJamSelesai');

        if (!urutan.value || parseInt(urutan.value) < 1) {
            e.preventDefault();
            showValidationAlert('Kolom <b>Urutan</b> wajib diisi minimal angka 1.', urutan);
            return;
        }
        if (!namaSesi.value.trim()) {
            e.preventDefault();
            showValidationAlert('Kolom <b>Nama Slot</b> tidak boleh kosong.', namaSesi);
            return;
        }
        if (jenis === 'pelajaran' && !ruangan.value.trim()) {
            e.preventDefault();
            showValidationAlert('Kolom <b>Ruangan / Tempat</b> wajib diisi (contoh: Ruang Kelas / Lab Komputer).', ruangan);
            return;
        }
        if (!jamMulai.value) {
            e.preventDefault();
            showValidationAlert('Silakan tentukan <b>Jam Mulai</b> terlebih dahulu.', jamMulai);
            return;
        }
        if (!jamSelesai.value) {
            e.preventDefault();
            showValidationAlert('Silakan tentukan <b>Jam Selesai</b> terlebih dahulu.', jamSelesai);
            return;
        }
        if (jamMulai.value >= jamSelesai.value) {
            e.preventDefault();
            showValidationAlert('<b>Jam Selesai</b> harus lebih akhir daripada <b>Jam Mulai</b>.', jamSelesai);
            return;
        }
    });

    function editSlot(data) {
        document.getElementById('formTitle').innerHTML = '<span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-edit"></i></span> Edit Slot (<span class="text-primary">' + hariAktif + '</span>)';
        document.getElementById('btnBatalEdit').classList.remove('d-none');

        document.getElementById('inputIdJam').value = data.id_jam;
        document.getElementById('inputIdKelas').value = data.id_kelas || '';
        document.getElementById('inputUrutan').value = data.urutan;
        document.getElementById('inputJenis').value = data.jenis;
        document.getElementById('inputNamaSesi').value = data.nama_sesi;
        document.getElementById('inputRuangan').value = (data.ruangan && data.ruangan !== '-') ? data.ruangan : '';
        document.getElementById('inputJamMulai').value = data.jam_mulai;
        document.getElementById('inputJamSelesai').value = data.jam_selesai;
        document.getElementById('inputActionSlot').name = 'update_jam';

        autoLabelSesi();

        const btnSubmit = document.getElementById('btnSubmitSlot');
        btnSubmit.style.background = 'linear-gradient(135deg, #F59E0B 0%, #D97706 100%)';
        btnSubmit.style.boxShadow = '0 4px 12px rgba(245, 158, 11, 0.3)';
        btnSubmit.innerHTML = '<i class="fi fi-rr-check"></i> Perbarui Slot';

        const box = document.getElementById('boxFormSlot');
        box.style.borderColor = '#F59E0B';
        box.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
    }

    function resetFormTambah() {
        document.getElementById('formTitle').innerHTML = '<span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-add"></i></span> Tambah Slot (<span class="text-primary">' + hariAktif + '</span>)';
        document.getElementById('btnBatalEdit').classList.add('d-none');

        document.getElementById('inputIdJam').value = '';
        document.getElementById('inputUrutan').value = defaultUrutan;
        document.getElementById('inputJenis').value = 'pelajaran';
        document.getElementById('inputNamaSesi').value = '';
        document.getElementById('inputRuangan').value = '';
        document.getElementById('inputJamMulai').value = '';
        document.getElementById('inputJamSelesai').value = '';
        document.getElementById('inputActionSlot').name = 'simpan_jam';

        autoLabelSesi();

        const btnSubmit = document.getElementById('btnSubmitSlot');
        btnSubmit.style.background = 'linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%)';
        btnSubmit.style.boxShadow = '0 4px 12px rgba(37, 99, 235, 0.25)';
        btnSubmit.innerHTML = '<i class="fi fi-rr-disk"></i> Simpan Slot';

        document.getElementById('boxFormSlot').style.borderColor = '#E2E8F0';
    }

    function showActionSpinner(titleText, subText, callback) {
        Swal.fire({
            title: '',
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 320px !important; }
                    .dual-ring-wrapper { position: relative; width: 60px; height: 60px; margin: 6px auto 14px; display: flex; align-items: center; justify-content: center; }
                    .ring-outer { position: absolute; width: 100%; height: 100%; border: 4px solid rgba(67, 24, 255, 0.15); border-top-color: #4318FF; border-right-color: #FF9100; border-bottom-color: #10B981; border-radius: 50%; animation: ringRotate 0.9s linear infinite; }
                    .ring-inner { position: absolute; width: 68%; height: 68%; border: 3.5px solid rgba(16, 185, 129, 0.15); border-top-color: #10B981; border-left-color: #EF4444; border-radius: 50%; animation: ringRotateReverse 0.7s linear infinite; }
                    .ring-icon { font-size: 22px; color: #10B981; animation: colorMorph 1.2s infinite alternate; }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #4318FF; } 50% { color: #FF9100; } 100% { color: #10B981; } }
                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper"><div class="ring-outer"></div><div class="ring-inner"></div><i class="fi fi-rr-time-fast ring-icon"></i></div>
                <div class="spin-title">${titleText}</div>
                <div class="spin-sub">${subText}</div>
            `,
            showConfirmButton: false,
            allowOutsideClick: false,
            timer: 1000
        }).then(() => {
            if (typeof callback === 'function') callback();
        });
    }

    function confirmDeleteSlot(id, namaSlot) {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 340px !important; }
                    .delete-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18); }
                    .delete-icon-box i { font-size: 30px; color: #EF4444 !important; line-height: 1; }
                    .delete-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .delete-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                    .btn-delete-confirm { background: linear-gradient(135deg, #EF4444, #DC2626) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important; cursor: pointer !important; outline: none !important; }
                    .btn-delete-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer !important; outline: none !important; }
                </style>
                <div class="delete-icon-box"><i class="fi fi-rr-trash"></i></div>
                <div class="delete-title">Hapus Slot Waktu?</div>
                <p class="delete-text">Slot <b style="color: #1E293B;">${namaSlot}</b> akan terhapus dari master jam hari <b>${hariAktif}</b>.</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-delete-confirm',
                cancelButton: 'btn-delete-cancel'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '?hari=' + encodeURIComponent(hariAktif) + filterKelas + '&hapus=' + id;
            }
        });
    }

    function confirmSalinHari() {
        const dariHari = document.getElementById('selectDariHari').value;
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 340px !important; }
                    .copy-icon-box { width: 62px; height: 62px; background: #EFF6FF; border: 2.5px solid #2563EB; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(37, 99, 235, 0.18); }
                    .copy-icon-box i { font-size: 28px; color: #2563EB !important; line-height: 1; }
                    .copy-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                    .copy-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                    .swal2-actions { display: flex !important; justify-content: center !important; gap: 14px !important; width: 100% !important; margin-top: 10px !important; }
                    .btn-copy-confirm { background: linear-gradient(135deg, #2563EB, #1D4ED8) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35) !important; cursor: pointer !important; outline: none !important; }
                    .btn-copy-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer !important; outline: none !important; }
                </style>
                <div class="copy-icon-box"><i class="fi fi-rr-copy"></i></div>
                <div class="copy-title">Salin Susunan Jam?</div>
                <p class="copy-text">Slot jam & ruangan semua kelas hari <b style="color: #1E293B;">${hariAktif}</b> akan diganti mengikuti hari <b style="color: #2563EB;">${dariHari}</b>.</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Salin',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-copy-confirm',
                cancelButton: 'btn-copy-cancel'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('formSalinHari').submit();
            }
        });
    }

    $(document).ready(function() {
        <?php if ($sess_sukses): ?>
            showActionSpinner("Memproses Data", "Menyinkronkan ke database...", function() {
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 75,
                        spread: 65,
                        origin: {
                            y: 0.65
                        },
                        colors: ['#10B981', '#3B82F6', '#F59E0B', '#EC4899']
                    });
                }
                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 330px !important; }
                            .green-check-perfect { width: 62px; height: 62px; background: #ECFDF5; border: 2.5px solid #10B981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.18); }
                            .green-check-perfect svg { width: 34px; height: 34px; stroke: #10B981; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; fill: none; }
                            .alert-green-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                            .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                            .succ-text b, .succ-text strong { color: #1E293B !important; font-weight: 700 !important; }
                            .btn-confirm-ok { width: 100% !important; background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 11px 20px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important; cursor: pointer !important; outline: none !important; }
                        </style>
                        <div class="green-check-perfect"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
                        <div class="alert-green-title">Aksi Berhasil!</div>
                        <p class="succ-text"><?= $sess_sukses ?></p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-confirm-ok'
                    },
                    buttonsStyling: false
                });
            });
        <?php endif; ?>

        <?php if ($sess_error): ?>
            showActionSpinner("Memvalidasi Aksi", "Mengecek kendala sistem...", function() {
                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                            .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                            .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                            .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                            .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                            .err-text b, .err-text strong { color: #EF4444 !important; font-weight: 700 !important; }
                            .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; }
                        </style>
                        <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                        <div class="alert-err-title">Terjadi Kesalahan!</div>
                        <p class="err-text"><?= $sess_error ?></p>
                    `,
                    confirmButtonText: 'Tutup',
                    customClass: {
                        confirmButton: 'btn-retry'
                    },
                    buttonsStyling: false
                });
            });
        <?php endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>