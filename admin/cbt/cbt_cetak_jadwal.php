<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

// Proteksi Khusus Admin / Proktor / Guru
if (!isset($_SESSION['login']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'guru')) {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

// --- FILTER DATA JADWAL ---
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, trim($_GET['kelas'])) : '';
$filter_mapel   = isset($_GET['mapel']) ? mysqli_real_escape_string($conn, trim($_GET['mapel'])) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';

$where_conditions = array("1=1");

if (!empty($filter_kelas)) {
    $where_conditions[] = "(u.kelas = '$filter_kelas' OR u.kelas LIKE '%$filter_kelas%')";
}

if (!empty($filter_mapel)) {
    $where_conditions[] = "u.mapel = '$filter_mapel'";
}

if (!empty($search_keyword)) {
    $where_conditions[] = "(u.judul_ujian LIKE '%$search_keyword%' OR u.mapel LIKE '%$search_keyword%')";
}

$where_clause = implode(" AND ", $where_conditions);

$sql_ujian = "SELECT u.*, 
              (SELECT COUNT(*) FROM soal s WHERE s.id_ujian = u.id_ujian) as total_soal
              FROM ujian u 
              WHERE $where_clause 
              ORDER BY u.tanggal_ujian ASC, u.jam_mulai ASC, u.id_ujian ASC";
$q_ujian = mysqli_query($conn, $sql_ujian);

$now_ts = time();
$tot_ujian = $q_ujian ? mysqli_num_rows($q_ujian) : 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Jadwal Pelaksanaan Ujian CBT / ANBK</title>
    <!-- CDN Bootstrap & Font Poppins -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
            box-sizing: border-box;
        }

        body {
            background-color: #F8FAFC;
            color: #1E293B;
            padding: 20px 0;
        }

        .print-container {
            max-width: 960px;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #E2E8F0;
        }

        /* BARIS TOMBOL AKSI ATAS */
        .no-print-bar {
            max-width: 960px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* KOP SURAT / KOP DOKUMEN */
        .kop-header {
            border-bottom: 3px double #1E293B;
            padding-bottom: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .kop-title {
            text-align: center;
            flex-grow: 1;
        }

        .kop-title h4 {
            font-weight: 700;
            font-size: 18px;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0F172A;
        }

        .kop-title h6 {
            font-weight: 600;
            font-size: 14px;
            margin: 4px 0 0 0;
            color: #2563EB;
        }

        .kop-title p {
            font-size: 11px;
            color: #64748B;
            margin: 2px 0 0 0;
        }

        /* SUB HEADER DOKUMEN */
        .doc-meta {
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 12px;
        }

        /* TABEL JADWAL PRINT */
        .table-print {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-bottom: 30px;
        }

        .table-print th,
        .table-print td {
            border: 1px solid #CBD5E1;
            padding: 8px 10px;
            vertical-align: middle;
        }

        .table-print th {
            background-color: #F1F5F9 !important;
            color: #0F172A;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10.5px;
            text-align: center;
        }

        .badge-kelas-solid {
            background: #2563EB;
            color: #FFFFFF;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
            padding: 3px 8px;
            display: inline-block;
        }

        .badge-status {
            font-size: 10px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 50px;
            display: inline-block;
        }

        .st-berlangsung {
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .st-upcoming {
            background: #F0F9FF;
            color: #0284C7;
            border: 1px solid #BAE6FD;
        }

        .st-selesai {
            background: #F1F5F9;
            color: #64748B;
            border: 1px solid #CBD5E1;
        }

        .st-belunset {
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }

        /* TANDA TANGAN FOOTER */
        .ttd-wrapper {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            font-size: 12px;
            page-break-inside: avoid;
        }

        .ttd-box {
            text-align: center;
            width: 220px;
        }

        .ttd-space {
            height: 65px;
        }

        /* MEDIA PRINT (KHUSUS PADA SAAT DICETAK) */
        @media print {
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
            }

            .no-print-bar {
                display: none !important;
            }

            .print-container {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }

            .table-print th {
                background-color: #F1F5F9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .badge-kelas-solid {
                background-color: #2563EB !important;
                color: #FFFFFF !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .st-berlangsung,
            .st-upcoming,
            .st-selesai,
            .st-belunset {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <!-- TOMBOL AKSI (TIDAK TAMPIL SAAT DICETAK) -->
    <div class="no-print-bar">
        <a href="cbt_jadwal.php" class="btn btn-sm btn-outline-secondary font-weight-500" style="border-radius: 8px;">
            <i class="fi fi-rr-arrow-left mr-1"></i> Kembali ke Kelola Jadwal
        </a>
        <button onclick="window.print()" class="btn btn-sm btn-primary font-weight-500" style="border-radius: 8px; background: #2563EB; border: none;">
            <i class="fi fi-rr-print mr-1"></i> Cetak / Simpan PDF
        </button>
    </div>

    <!-- KONTAINER UTAMA DOKUMEN CETAK -->
    <div class="print-container">

        <!-- KOP SURAT SEKOLAH -->
        <div class="kop-header">
            <div class="kop-title">
                <h4>LAPORAN JADWAL PELAKSANAAN UJIAN CBT / ANBK</h4>
                <h6>SISTEM INFORMASI AKADEMIK & ASESMEN Cerdas</h6>
                <p>Alamat Sekolah / Instansi Pendidikan | Telp: (021) 1234567 | Website: www.sekolah.sch.id</p>
            </div>
        </div>

        <!-- METADATA DOKUMEN -->
        <div class="doc-meta">
            <div>
                <strong>Filter Kelas:</strong> <?= !empty($filter_kelas) ? 'Kelas ' . htmlspecialchars($filter_kelas) : 'Semua Kelas' ?><br>
                <strong>Mata Pelajaran:</strong> <?= !empty($filter_mapel) ? htmlspecialchars($filter_mapel) : 'Semua Mata Pelajaran' ?>
            </div>
            <div class="text-right">
                <strong>Tanggal Cetak:</strong> <?= date('d F Y, H:i') ?> WIB<br>
                <strong>Total Jadwal:</strong> <?= number_format($tot_ujian) ?> Ujian
            </div>
        </div>

        <!-- TABEL DATA JADWAL -->
        <table class="table-print">
            <thead>
                <tr>
                    <th style="width: 35px;">No</th>
                    <th>Nama Ujian & Mapel</th>
                    <th style="width: 90px;">Kelas</th>
                    <th style="width: 100px;">Durasi & Soal</th>
                    <th>Tanggal & Waktu Ujian</th>
                    <th style="width: 110px;">Status Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($q_ujian && mysqli_num_rows($q_ujian) > 0) :
                    $no = 1;
                    while ($u = mysqli_fetch_assoc($q_ujian)) :
                        $tgl_uj_raw = $u['tanggal_ujian'] ?? '';
                        $jam_m_raw  = $u['jam_mulai'] ?? '';
                        $jam_s_raw  = $u['jam_selesai'] ?? '';

                        $ts_mulai   = (!empty($tgl_uj_raw) && !empty($jam_m_raw)) ? strtotime("$tgl_uj_raw $jam_m_raw") : 0;
                        $ts_selesai = (!empty($tgl_uj_raw) && !empty($jam_s_raw)) ? strtotime("$tgl_uj_raw $jam_s_raw") : 0;

                        if ($ts_mulai == 0) {
                            $st_badge = '<span class="badge-status st-belunset">Belum Set</span>';
                        } elseif ($now_ts >= $ts_mulai && ($ts_selesai == 0 || $now_ts <= $ts_selesai)) {
                            $st_badge = '<span class="badge-status st-berlangsung">Berlangsung</span>';
                        } elseif ($now_ts < $ts_mulai) {
                            $st_badge = '<span class="badge-status st-upcoming">Belum Dimulai</span>';
                        } else {
                            $st_badge = '<span class="badge-status st-selesai">Selesai</span>';
                        }
                ?>
                        <tr>
                            <td class="text-center font-weight-bold"><?= $no++ ?></td>
                            <td>
                                <strong style="color: #0F172A; font-size: 12px;"><?= htmlspecialchars($u['judul_ujian']) ?></strong><br>
                                <small class="text-muted">Mapel: <?= htmlspecialchars($u['mapel'] ?? 'Umum') ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge-kelas-solid"><?= htmlspecialchars($u['kelas'] ?? 'Semua') ?></span>
                            </td>
                            <td class="text-center">
                                <strong><?= (int)($u['durasi'] ?? 0) ?> Mnt</strong><br>
                                <small class="text-muted"><?= (int)($u['total_soal'] ?? 0) ?> Soal</small>
                            </td>
                            <td>
                                <?php if ($ts_mulai > 0) : ?>
                                    <strong><?= date('d M Y', strtotime($tgl_uj_raw)) ?></strong><br>
                                    <small class="text-muted">Jam: <?= date('H:i', strtotime($jam_m_raw)) ?> - <?= !empty($jam_s_raw) ? date('H:i', strtotime($jam_s_raw)) : 'Selesai' ?> WIB</small>
                                <?php else : ?>
                                    <span class="text-muted font-italic">Belum di-set</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?= $st_badge ?>
                            </td>
                        </tr>
                <?php
                    endwhile;
                else :
                    echo "<tr><td colspan='6' class='text-center py-4 text-muted'>Tidak ada data jadwal ujian ditemukan</td></tr>";
                endif;
                ?>
            </tbody>
        </table>

        <!-- TANDA TANGAN (TTD) -->
        <div class="ttd-wrapper">
            <div class="ttd-box">
                <p>Mengetahui,<br><strong>Kepala Sekolah</strong></p>
                <div class="ttd-space"></div>
                <p><strong>________________________</strong><br>NIP. -</p>
            </div>
            <div class="ttd-box">
                <p><?= date('d F Y') ?><br><strong>Proktor / Panitia CBT</strong></p>
                <div class="ttd-space"></div>
                <p><strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Administrator') ?></strong><br>NIP. -</p>
            </div>
        </div>

    </div>

</body>

</html>