<?php
session_start();

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

date_default_timezone_set('Asia/Jakarta');

$filter_hari = isset($_GET['hari']) ? mysqli_real_escape_string($conn, $_GET['hari']) : '';
$where_hari  = ($filter_hari !== '') ? "AND j.hari = '$filter_hari'" : "";

// Cek apakah kolom 'foto' tersedia pada tabel guru agar query tetap aman
$has_foto_col = false;
$q_col = mysqli_query($conn, "SHOW COLUMNS FROM guru LIKE 'foto'");
if ($q_col && mysqli_num_rows($q_col) > 0) {
    $has_foto_col = true;
}

$select_foto   = $has_foto_col ? "COALESCE(g.foto, '') AS foto_guru," : "'' AS foto_guru,";
$group_by_foto = $has_foto_col ? ", g.foto" : "";

// Query Rekap Jam Mengajar Per Guru & Mapel (SEPARATOR '|||' agar mapel yang mengandung koma tidak terpecah)
$sql_rekap = "SELECT 
                COALESCE(g.id, 0) AS id_guru,
                COALESCE(g.nama, 'Guru Belum Diatur') AS nama_guru,
                COALESCE(g.nip, '-') AS nip_guru,
                $select_foto
                GROUP_CONCAT(DISTINCT m.nama_mapel ORDER BY m.nama_mapel ASC SEPARATOR '|||') AS daftar_mapel,
                GROUP_CONCAT(DISTINCT CONCAT(k.nama_kelas, ' (', j.hari, ')') ORDER BY k.nama_kelas ASC SEPARATOR ' • ') AS rincian_kelas,
                COUNT(DISTINCT j.id_kelas) AS jumlah_kelas,
                COUNT(j.id_jadwal) AS total_sesi,
                COALESCE(SUM(j.jumlah_jp), 0) AS total_jp
              FROM jadwal j
              JOIN mapel m ON j.id_mapel = m.id
              LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
              LEFT JOIN guru g ON (m.id_guru = g.id OR TRIM(m.id_guru) = TRIM(g.nip))
              WHERE COALESCE(j.jenis, 'pelajaran') = 'pelajaran' $where_hari
              GROUP BY COALESCE(g.id, 0), g.nama, g.nip $group_by_foto
              ORDER BY total_jp DESC, nama_guru ASC";

$q_rekap = mysqli_query($conn, $sql_rekap);

$data_guru = [];
$grand_total_jp = 0;
$grand_total_sesi = 0;
$top_guru_nama = '-';
$top_guru_jp = 0;

if ($q_rekap) {
    while ($row = mysqli_fetch_assoc($q_rekap)) {
        $data_guru[] = $row;
        $grand_total_jp += (int)$row['total_jp'];
        $grand_total_sesi += (int)$row['total_sesi'];
        if ((int)$row['total_jp'] > $top_guru_jp) {
            $top_guru_jp = (int)$row['total_jp'];
            $top_guru_nama = $row['nama_guru'];
        }
    }
}

$total_guru_aktif = count($data_guru);
$avg_jp_guru = ($total_guru_aktif > 0) ? round($grand_total_jp / $total_guru_aktif, 1) : 0;

// Helper resolve URL foto guru
function resolveFotoGuru($foto)
{
    $foto = trim((string)$foto);
    if ($foto === '') return '';
    if (preg_match('/^https?:\/\//i', $foto)) return $foto;

    $kandidat = [
        '../../uploads/guru/' . $foto,
        '../../assets/img/guru/' . $foto,
        '../../assets/uploads/guru/' . $foto,
        '../../uploads/' . $foto,
        '../../' . ltrim($foto, '/')
    ];

    foreach ($kandidat as $path) {
        if (file_exists(__DIR__ . '/' . $path)) {
            return $path;
        }
    }
    return '';
}

// Query Rincian Detail per Guru + Mapel
$sql_detail = "SELECT 
                COALESCE(g.id, 0) AS id_guru,
                m.nama_mapel,
                k.nama_kelas,
                j.hari,
                j.jam_mulai,
                j.jam_selesai,
                j.jumlah_jp
               FROM jadwal j
               JOIN mapel m ON j.id_mapel = m.id
               LEFT JOIN kelas k ON j.id_kelas = k.id_kelas
               LEFT JOIN guru g ON (m.id_guru = g.id OR TRIM(m.id_guru) = TRIM(g.nip))
               WHERE COALESCE(j.jenis, 'pelajaran') = 'pelajaran' $where_hari
               ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai ASC";

$q_detail = mysqli_query($conn, $sql_detail);
$detail_per_guru = [];
if ($q_detail) {
    while ($d = mysqli_fetch_assoc($q_detail)) {
        $detail_per_guru[$d['id_guru']][] = $d;
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
<link rel="stylesheet" href="../../assets/css/luxury-jadwal.css">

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
        animation: slideUpFade 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 24px 30px;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .card-hero {
        position: relative;
        border-radius: 20px;
        padding: 20px;
        color: #FFFFFF !important;
        overflow: hidden;
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card-hero:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px rgba(37, 99, 235, 0.16);
    }

    .card-hero-green {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    }

    .card-hero-cyan {
        background: linear-gradient(135deg, #0284C7 0%, #38BDF8 100%);
    }

    .card-hero-amber {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
    }

    .card-hero-blue {
        background: linear-gradient(135deg, #1D4ED8 0%, #3B82F6 100%);
    }

    .wm-icon {
        position: absolute;
        bottom: -12px;
        right: -12px;
        font-size: 82px;
        opacity: 0.16;
        color: #FFFFFF !important;
        pointer-events: none;
        transform: rotate(-8deg);
    }

    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 13px;
        font-weight: 600;
        position: relative;
        z-index: 2;
    }

    .hero-icon-circle {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.22);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .hero-val {
        font-size: 24px;
        font-weight: 800;
        margin: 10px 0 2px 0;
        line-height: 1;
        position: relative;
        z-index: 2;
    }

    .hero-sub {
        font-size: 11px;
        opacity: 0.92;
        font-weight: 500;
        position: relative;
        z-index: 2;
    }

    .badge-luxury-trans {
        padding: 3px 9px;
        border-radius: 14px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF !important;
    }

    .icon-badge {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        flex-shrink: 0;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.14);
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-amber {
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        color: #FFFFFF !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: #FFFFFF !important;
    }

    .btn-back-pill {
        height: 36px;
        font-size: 11.5px;
        border: 1px solid #DBEAFE;
        background: #FFFFFF;
        color: #1D4ED8;
        font-weight: 700;
        border-radius: 50px;
        padding: 0 18px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        text-decoration: none !important;
    }

    .btn-back-pill:hover {
        background: #EFF6FF;
        color: #1E40AF;
    }

    .rekap-card {
        background: #FFFFFF;
        border-radius: 20px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 8px 24px rgba(37, 99, 235, 0.04);
        overflow: hidden;
    }

    .table-rekap thead th {
        background: #F8FAFC;
        color: #1E3A8A;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1.5px solid #DBEAFE;
        padding: 14px 16px;
        white-space: nowrap;
    }

    .table-rekap tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #F1F5F9;
        font-size: 13px;
        color: #1E3A8A;
    }

    .table-rekap tbody tr.row-guru:hover {
        background: #F8FAFC;
    }

    .no-badge-solid {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        color: #FFFFFF;
        font-size: 11.5px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.24);
    }

    .avatar-guru {
        width: 44px;
        height: 44px;
        border-radius: 13px;
        background: linear-gradient(135deg, #0EA5E9 0%, #0284C7 100%);
        color: #FFFFFF;
        font-weight: 800;
        font-size: 15px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(2, 132, 199, 0.25);
        overflow: hidden;
        border: 2px solid #FFFFFF;
    }

    .avatar-guru img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .badge-nip-solid {
        background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
        color: #FFFFFF;
        font-size: 10px;
        font-weight: 700;
        padding: 2.5px 9px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 4px;
        box-shadow: 0 2px 5px rgba(2, 132, 199, 0.2);
    }

    /* Daftar Mata Pelajaran Diampu terpisah rapi per baris */
    .mapel-list-stack {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
    }

    .pill-mapel-solid {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        color: #FFFFFF;
        font-size: 11px;
        font-weight: 700;
        padding: 5px 11px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.22);
        line-height: 1.35;
    }

    .badge-kelas-solid {
        background: linear-gradient(135deg, #0EA5E9 0%, #0284C7 100%);
        color: #FFFFFF;
        font-size: 11px;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.22);
    }

    .badge-sesi-solid {
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        color: #FFFFFF;
        font-size: 10px;
        font-weight: 700;
        padding: 2.5px 9px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 4px;
        box-shadow: 0 2px 5px rgba(217, 119, 6, 0.2);
    }

    .pill-jp-solid {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF;
        font-weight: 800;
        font-size: 12px;
        padding: 6px 13px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 3px 10px rgba(16, 185, 129, 0.28);
        white-space: nowrap;
    }

    .search-box-rekap {
        border-radius: 12px;
        border: 1.5px solid #BFDBFE;
        padding: 8px 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: #1E3A8A;
        width: 260px;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .search-box-rekap:focus {
        border-color: #10B981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.14);
    }

    .btn-detail-solid {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        border: none;
        color: #FFFFFF;
        border-radius: 10px;
        padding: 6px 12px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.25);
        transition: all 0.2s;
        white-space: nowrap;
    }

    .btn-detail-solid:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(37, 99, 235, 0.35);
    }

    .badge-hari-solid {
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        color: #FFFFFF;
        font-size: 10.5px;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .badge-jam-solid {
        background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
        color: #FFFFFF;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .badge-alokasi-solid {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF;
        font-size: 10.5px;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
</style>

<div class="main-content page-animated">
    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1E3A8A; font-size: 19px; gap: 10px;">
                <span class="icon-badge badge-grad-green"><i class="fi fi-rr-clock"></i></span>
                Rekapitulasi Jam Mengajar Guru (JP / Minggu)
            </h4>
            <p class="m-0 small mt-1" style="font-size: 11.5px; color: #3B82F6; font-weight: 600;">
                Rincian total beban jam pelajaran tiap guru berdasarkan mata pelajaran dan kelas yang diampu
            </p>
        </div>

        <a href="jadwal.php" class="btn-back-pill">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-arrow-left"></i></span>
            Kembali ke Jadwal
        </a>
    </div>

    <!-- 4 CARD STATISTIK -->
    <div class="row mb-4">
        <div class="col-md-3 mb-2 mb-md-0">
            <div class="card-hero card-hero-green">
                <i class="fi fi-rr-clock wm-icon"></i>
                <div class="hero-top-row">
                    <span>Total Alokasi Jam</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-clock"></i></div>
                </div>
                <div class="hero-val"><?= number_format($grand_total_jp) ?> <small style="font-size: 13px;">JP</small></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub"><?= $filter_hari ? "Hari $filter_hari" : "Seluruh Minggu" ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-layers"></i> TOTAL JP</span>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-2 mb-md-0">
            <div class="card-hero card-hero-cyan">
                <i class="fi fi-rr-users-alt wm-icon"></i>
                <div class="hero-top-row">
                    <span>Guru Terjadwal</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-users-alt"></i></div>
                </div>
                <div class="hero-val"><?= number_format($total_guru_aktif) ?></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">Guru Pengampu Aktif</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-user-check"></i> PENGAMPU</span>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-2 mb-md-0">
            <div class="card-hero card-hero-amber">
                <i class="fi fi-rr-chart-histogram wm-icon"></i>
                <div class="hero-top-row">
                    <span>Rata-Rata Beban</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-chart-histogram"></i></div>
                </div>
                <div class="hero-val"><?= $avg_jp_guru ?> <small style="font-size: 13px;">JP</small></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub">JP Per Guru</span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-stats"></i> RATA-RATA</span>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-2 mb-md-0">
            <div class="card-hero card-hero-blue">
                <i class="fi fi-rr-trophy wm-icon"></i>
                <div class="hero-top-row">
                    <span>JP Tertinggi</span>
                    <div class="hero-icon-circle"><i class="fi fi-rr-trophy"></i></div>
                </div>
                <div class="hero-val"><?= number_format($top_guru_jp) ?> <small style="font-size: 13px;">JP</small></div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hero-sub text-truncate" style="max-width: 140px;" title="<?= htmlspecialchars($top_guru_nama) ?>"><?= htmlspecialchars($top_guru_nama) ?></span>
                    <span class="badge-luxury-trans"><i class="fi fi-rr-star"></i> TERBANYAK</span>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL REKAPITULASI -->
    <div class="rekap-card">
        <div class="p-4 d-flex flex-wrap justify-content-between align-items-center" style="border-bottom: 1px solid #EFF6FF; gap: 12px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <a href="rekap_jam_guru.php" class="btn btn-sm rounded-pill px-3 font-weight-bold d-inline-flex align-items-center <?= $filter_hari === '' ? 'btn-success' : 'btn-light text-primary' ?>" style="font-size: 11.5px; gap: 5px;">
                    <i class="fi fi-rr-calendar"></i> Semua Hari (Per Minggu)
                </a>
                <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h): ?>
                    <a href="?hari=<?= $h ?>" class="btn btn-sm rounded-pill px-3 font-weight-bold <?= $filter_hari === $h ? 'btn-success' : 'btn-light text-primary' ?>" style="font-size: 11.5px;">
                        <?= $h ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div>
                <input type="text" id="searchGuru" class="search-box-rekap" placeholder="Cari nama guru, NIP, atau mapel...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-rekap mb-0" id="tabelRekapGuru">
                <thead>
                    <tr>
                        <th width="55" class="text-center">No</th>
                        <th><i class="fi fi-rr-user mr-1 text-primary"></i> Nama Guru & NIP</th>
                        <th><i class="fi fi-rr-book-alt mr-1 text-primary"></i> Mata Pelajaran Diampu</th>
                        <th class="text-center"><i class="fi fi-rr-building mr-1 text-info"></i> Kelas & Sesi</th>
                        <th class="text-center"><i class="fi fi-rr-clock mr-1 text-success"></i> Total Jam <?= $filter_hari ? "($filter_hari)" : "/ Minggu" ?></th>
                        <th width="130" class="text-center"><i class="fi fi-rr-eye mr-1 text-primary"></i> Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data_guru)): ?>
                        <?php $no = 1;
                        foreach ($data_guru as $g):
                            $id_g      = $g['id_guru'];
                            $inisial   = strtoupper(substr(trim($g['nama_guru']), 0, 1));
                            $foto_url  = resolveFotoGuru($g['foto_guru'] ?? '');
                            $mapel_arr = array_filter(explode('|||', (string)$g['daftar_mapel']));
                        ?>
                            <tr class="row-guru">
                                <td class="text-center">
                                    <span class="no-badge-solid"><?= $no++ ?></span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 12px;">
                                        <div class="avatar-guru">
                                            <?php if ($foto_url !== ''): ?>
                                                <img src="<?= htmlspecialchars($foto_url) ?>" alt="<?= htmlspecialchars($g['nama_guru']) ?>" onerror="this.style.display='none'; this.parentElement.textContent='<?= htmlspecialchars($inisial) ?>';">
                                            <?php else: ?>
                                                <?= htmlspecialchars($inisial) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="font-weight-bold" style="color: #1E3A8A; font-size: 13.5px;">
                                                <?= htmlspecialchars($g['nama_guru']) ?>
                                            </div>
                                            <span class="badge-nip-solid">
                                                <i class="fi fi-rr-id-badge" style="font-size: 9.5px;"></i>
                                                NIP: <?= htmlspecialchars($g['nip_guru']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="mapel-list-stack">
                                        <?php foreach ($mapel_arr as $mp): ?>
                                            <span class="pill-mapel-solid">
                                                <i class="fi fi-rr-book-alt" style="font-size: 10.5px;"></i>
                                                <span><?= htmlspecialchars(trim($mp)) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-kelas-solid">
                                        <i class="fi fi-rr-building" style="font-size: 10px;"></i>
                                        <?= $g['jumlah_kelas'] ?> Kelas
                                    </span>
                                    <div class="d-block">
                                        <span class="badge-sesi-solid">
                                            <i class="fi fi-rr-calendar-check" style="font-size: 9px;"></i>
                                            <?= $g['total_sesi'] ?>x Pertemuan
                                        </span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="pill-jp-solid">
                                        <i class="fi fi-rr-clock"></i> <?= number_format($g['total_jp']) ?> JP
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn-detail-solid" onclick="toggleDetail(<?= $id_g ?>)">
                                        <i class="fi fi-rr-eye" style="font-size: 10.5px;"></i> Lihat Jadwal
                                    </button>
                                </td>
                            </tr>

                            <!-- BARIS RINCIAN JADWAL GURU -->
                            <tr id="detail-guru-<?= $id_g ?>" style="display: none; background: #F8FAFC;">
                                <td colspan="6" class="p-3">
                                    <div class="p-3" style="background: #FFFFFF; border: 1.5px solid #DBEAFE; border-radius: 14px;">
                                        <div class="font-weight-bold mb-2 d-flex align-items-center" style="font-size: 12px; color: #1E3A8A; gap: 6px;">
                                            <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-calendar"></i></span>
                                            Rincian Jadwal Mengajar — <?= htmlspecialchars($g['nama_guru']) ?>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm mb-0" style="font-size: 12px;">
                                                <thead>
                                                    <tr style="background: #EFF6FF;">
                                                        <th>Hari</th>
                                                        <th>Jam</th>
                                                        <th>Kelas</th>
                                                        <th>Mata Pelajaran</th>
                                                        <th class="text-center">Alokasi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach (($detail_per_guru[$id_g] ?? []) as $dt): ?>
                                                        <tr>
                                                            <td>
                                                                <span class="badge-hari-solid">
                                                                    <i class="fi fi-rr-calendar" style="font-size: 9.5px;"></i>
                                                                    <?= htmlspecialchars($dt['hari']) ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="badge-jam-solid">
                                                                    <i class="fi fi-rr-clock" style="font-size: 9.5px;"></i>
                                                                    <?= substr($dt['jam_mulai'], 0, 5) ?> - <?= substr($dt['jam_selesai'], 0, 5) ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="badge-kelas-solid" style="font-size: 10px; padding: 3px 8px;">
                                                                    <i class="fi fi-rr-building" style="font-size: 9px;"></i>
                                                                    <?= htmlspecialchars($dt['nama_kelas'] ?? '-') ?>
                                                                </span>
                                                            </td>
                                                            <td class="font-weight-bold" style="color: #1E3A8A;">
                                                                <i class="fi fi-rr-book-alt text-primary mr-1"></i>
                                                                <?= htmlspecialchars($dt['nama_mapel']) ?>
                                                            </td>
                                                            <td class="text-center">
                                                                <span class="badge-alokasi-solid">
                                                                    <i class="fi fi-rr-hourglass-end" style="font-size: 9px;"></i>
                                                                    <?= $dt['jumlah_jp'] ?> JP
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: #3B82F6;">
                                <i class="fi fi-rr-calendar-exclamation" style="font-size: 32px; opacity: 0.45;"></i>
                                <div class="mt-2 font-weight-bold">Belum ada data jadwal pelajaran yang tercatat.</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function toggleDetail(idGuru) {
        const row = document.getElementById('detail-guru-' + idGuru);
        if (row) {
            row.style.display = (row.style.display === 'none') ? 'table-row' : 'none';
        }
    }

    document.getElementById('searchGuru').addEventListener('keyup', function() {
        const keyword = this.value.toLowerCase();
        const rows = document.querySelectorAll('#tabelRekapGuru tbody tr.row-guru');
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const nextRow = row.nextElementSibling;
            if (text.includes(keyword)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
                if (nextRow && nextRow.id.startsWith('detail-guru-')) {
                    nextRow.style.display = 'none';
                }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>