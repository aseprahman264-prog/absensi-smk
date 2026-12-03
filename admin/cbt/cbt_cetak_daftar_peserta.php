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

// --- FILTER ---
$filter_kelas   = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, trim($_GET['kelas'])) : '';
$filter_ruangan = isset($_GET['ruangan']) ? mysqli_real_escape_string($conn, trim($_GET['ruangan'])) : '';
$search_keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, trim($_GET['q'])) : '';

// Label Filter Ruangan untuk Header Dokumen
$label_ruangan_header = 'Semua Ruangan';
if (!empty($filter_ruangan)) {
    if ($filter_ruangan === 'belum') {
        $label_ruangan_header = 'Belum Dapat Ruangan';
    } else {
        $id_r_cek = (int)$filter_ruangan;
        $q_nm_r = mysqli_query($conn, "SELECT kode_ruang, nama_ruang FROM cbt_ruangan WHERE id = '$id_r_cek'");
        if ($q_nm_r && mysqli_num_rows($q_nm_r) > 0) {
            $dr = mysqli_fetch_assoc($q_nm_r);
            $label_ruangan_header = $dr['nama_ruang'] . ' (' . $dr['kode_ruang'] . ')';
        }
    }
}

// Build Where Clause
$where_conditions = array("(LOWER(s.status) = 'aktif' OR s.status = '1')");

if (!empty($filter_kelas)) {
    $where_conditions[] = "(TRIM(k.nama_kelas) = '$filter_kelas' OR TRIM(s.id_kelas) = '$filter_kelas' OR k.nama_kelas LIKE '%$filter_kelas%')";
}

if (!empty($filter_ruangan)) {
    if ($filter_ruangan === 'belum') {
        $where_conditions[] = "pr.id_ruangan IS NULL";
    } else {
        $id_r_filter = (int)$filter_ruangan;
        $where_conditions[] = "pr.id_ruangan = '$id_r_filter'";
    }
}

if (!empty($search_keyword)) {
    $where_conditions[] = "(s.nama LIKE '%$search_keyword%' OR s.nis LIKE '%$search_keyword%' OR s.kode_peserta LIKE '%$search_keyword%' OR r.nama_ruang LIKE '%$search_keyword%')";
}

$where_clause = implode(" AND ", $where_conditions);

// Query Data Peserta + Relasi ke Ruangan Ujian
$q_peserta = mysqli_query($conn, "
    SELECT 
        s.*,
        COALESCE(k.nama_kelas, s.id_kelas) AS nama_kelas_display,
        r.kode_ruang,
        r.nama_ruang,
        pr.no_kursi,
        pr.sesi AS sesi_plot
    FROM siswa s 
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
    LEFT JOIN cbt_peserta_ruang pr ON pr.id_siswa = s.id
    LEFT JOIN cbt_ruangan r ON r.id = pr.id_ruangan
    WHERE $where_clause 
    ORDER BY r.kode_ruang ASC, pr.no_kursi ASC, nama_kelas_display ASC, s.nama ASC
");

$tot_peserta = $q_peserta ? mysqli_num_rows($q_peserta) : 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Daftar Peserta Ujian CBT</title>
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

        .no-print-bar {
            max-width: 960px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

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

        .doc-meta {
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 12px;
        }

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

        .badge-kode-peserta {
            background: #F1F5F9;
            color: #1E293B;
            font-family: 'Courier New', Courier, monospace;
            font-weight: 700;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 6px;
            border: 1px dashed #CBD5E1;
            display: inline-block;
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

        .badge-ruang-solid {
            background: #7C3AED;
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

        .st-belunset {
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }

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

            .badge-ruang-solid {
                background-color: #7C3AED !important;
                color: #FFFFFF !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .badge-kode-peserta,
            .st-berlangsung,
            .st-belunset {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <div class="no-print-bar">
        <a href="cbt_daftar_peserta.php" class="btn btn-sm btn-outline-secondary font-weight-500" style="border-radius: 8px;">
            <i class="fi fi-rr-arrow-left mr-1"></i> Kembali ke Daftar Peserta
        </a>
        <button onclick="window.print()" class="btn btn-sm btn-primary font-weight-500" style="border-radius: 8px; background: #10B981; border: none;">
            <i class="fi fi-rr-print mr-1"></i> Cetak / Simpan PDF
        </button>
    </div>

    <div class="print-container">

        <div class="kop-header">
            <div class="kop-title">
                <h4>DAFTAR PESERTA UJIAN CBT</h4>
                <h6>SMKS PUTRA KABANDUNGAN</h6>
                <p>Sistem Informasi Akademik & Asesmen CBT</p>
            </div>
        </div>

        <div class="doc-meta">
            <div>
                <strong>Filter Rombel / Kelas:</strong> <?= !empty($filter_kelas) ? 'Kelas ' . htmlspecialchars($filter_kelas) : 'Semua Kelas' ?><br>
                <strong>Filter Ruangan Ujian:</strong> <?= htmlspecialchars($label_ruangan_header) ?>
            </div>
            <div class="text-right">
                <strong>Tanggal Cetak:</strong> <?= date('d F Y, H:i') ?> WIB<br>
                <strong>Total Peserta Tampil:</strong> <?= number_format($tot_peserta) ?> Siswa
            </div>
        </div>

        <table class="table-print">
            <thead>
                <tr>
                    <th style="width: 35px;">No</th>
                    <th style="width: 135px;">Kode Peserta</th>
                    <th>Nama Peserta & NIS</th>
                    <th style="width: 105px;">Kelas Asal</th>
                    <th style="width: 135px;">Ruangan Ujian</th>
                    <th style="width: 85px;">Sesi Ujian</th>
                    <th style="width: 90px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($q_peserta && mysqli_num_rows($q_peserta) > 0) :
                    $no = 1;
                    while ($s = mysqli_fetch_assoc($q_peserta)) :
                        $kode_p = !empty($s['kode_peserta']) ? $s['kode_peserta'] : 'P' . sprintf('%04d', $s['id'] ?? $no);

                        $sesi_raw = !empty($s['sesi_plot']) ? $s['sesi_plot'] : ($s['sesi'] ?? 'Sesi 1');
                        $sesi_label = is_numeric($sesi_raw) ? 'Sesi ' . (int)$sesi_raw : $sesi_raw;

                        $status_st = strtolower($s['status'] ?? '');
                        $status_aktif = ($status_st === 'aktif' || $status_st === '1');
                        $nama_display = htmlspecialchars($s['nama'] ?? '-');
                        $nis_display  = htmlspecialchars($s['nis'] ?? '-');
                        $kelas_display = htmlspecialchars($s['nama_kelas_display'] ?? '-');

                        $sudah_plot = !empty($s['nama_ruang']);
                        $ruang_display = $sudah_plot ? htmlspecialchars($s['nama_ruang']) : '';
                ?>
                        <tr>
                            <td class="text-center font-weight-bold"><?= $no++ ?></td>
                            <td class="text-center">
                                <span class="badge-kode-peserta"><?= htmlspecialchars($kode_p) ?></span>
                            </td>
                            <td>
                                <strong style="color: #0F172A; font-size: 12px;"><?= $nama_display ?></strong><br>
                                <small class="text-muted">NIS: <?= $nis_display ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge-kelas-solid"><?= $kelas_display ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($sudah_plot) : ?>
                                    <span class="badge-ruang-solid"><?= $ruang_display ?></span>
                                <?php else : ?>
                                    <span class="badge-status st-belunset">Belum Di-plot</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center font-weight-bold">
                                <?= htmlspecialchars($sesi_label) ?>
                            </td>
                            <td class="text-center">
                                <?php if ($status_aktif) : ?>
                                    <span class="badge-status st-berlangsung">AKTIF</span>
                                <?php else : ?>
                                    <span class="badge-status st-belunset">NON-AKTIF</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                <?php
                    endwhile;
                else :
                    echo "<tr><td colspan='7' class='text-center py-4 text-muted'>Tidak ada data peserta ditemukan</td></tr>";
                endif;
                ?>
            </tbody>
        </table>

        <div class="ttd-wrapper">
            <div class="ttd-box">
                <p>Mengetahui,<br><strong>Kepala Sekolah</strong></p>
                <div class="ttd-space"></div>
                <p><strong>________________________</strong><br>NIP. -</p>
            </div>
            <div class="ttd-box">
                <p>Kabandungan, <?= date('d F Y') ?><br><strong>Proktor / Panitia CBT</strong></p>
                <div class="ttd-space"></div>
                <p><strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Administrator') ?></strong><br>NIP. -</p>
            </div>
        </div>

    </div>

</body>

</html>