<?php
session_start();
include '../../includes/config.php';
require_once '../dompdf/autoload.inc.php';

/** @var mysqli $conn */

use Dompdf\Dompdf;
use Dompdf\Options;

$admin_nama   = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Administrator';
$filter_level = isset($_GET['level']) ? mysqli_real_escape_string($conn, $_GET['level']) : '';
$search_query = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$filter_kelas = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';

function getBase64Image($path)
{
    if (file_exists($path)) {
        $type = pathinfo($path, PATHINFO_EXTENSION);
        $data = file_get_contents($path);
        return 'data:image/' . $type . ';base64,' . base64_encode($data);
    }
    return '';
}

$logoKiri  = getBase64Image(__DIR__ . "/../assets/img/logo1.png");
$logoKanan = getBase64Image(__DIR__ . "/../assets/img/logo.png");

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Helvetica');
$dompdf = new Dompdf($options);

ob_start();
?>
<!DOCTYPE html>
<html>

<head>
    <style>
        @page {
            margin: 0.8cm;
        }

        body {
            font-family: 'Helvetica', sans-serif;
            color: #1B2559;
            font-size: 8px;
        }

        .kop-surat {
            width: 100%;
            border-bottom: 2px solid #1B2559;
            padding-bottom: 5px;
            margin-bottom: 12px;
        }

        .logo {
            width: 45px;
        }

        .isi-kop {
            text-align: center;
        }

        .isi-kop h1 {
            margin: 2px 0;
            font-size: 15px;
        }

        .isi-kop p {
            margin: 1px 0;
            font-size: 8.5px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.data-table th {
            background-color: #4318FF;
            color: white;
            padding: 5px 4px;
            font-size: 7.5px;
            text-align: left;
            border: 1px solid #312E81;
        }

        table.data-table td {
            padding: 4px;
            border: 1px solid #E0E5F2;
            vertical-align: top;
            font-size: 7.5px;
        }

        .status-aktif {
            color: #05CD99;
            font-weight: bold;
        }

        .status-non {
            color: #EE5D50;
            font-weight: bold;
        }

        .sub-text {
            color: #64748B;
            font-size: 7px;
        }

        .badge-sub {
            background: #F1F5F9;
            padding: 1px 3px;
            border-radius: 3px;
            font-size: 6.5px;
            border: 1px solid #CBD5E1;
        }
    </style>
</head>

<body>
    <table class="kop-surat">
        <tr>
            <td width="50"><?php if ($logoKiri): ?><img src="<?= $logoKiri ?>" class="logo"><?php endif; ?></td>
            <td class="isi-kop">
                <p style="font-weight: bold;">PEMERINTAH PROVINSI JAWA BARAT</p>
                <h1>SMK PUTRA KABANDUNGAN</h1>
                <p>Jl. Raya Kabandungan No. 12, Sukabumi - Jawa Barat | email: info@smkputrakabandungan.sch.id</p>
            </td>
            <td width="50" style="text-align: right;"><?php if ($logoKanan): ?><img src="<?= $logoKanan ?>" class="logo"><?php endif; ?></td>
        </tr>
    </table>

    <h2 style="text-align: center; font-size: 11px; margin: 0 0 10px 0; text-transform: uppercase; letter-spacing: 0.5px;">LAPORAN DATA SISWA AKTIF & MULTI-GATEWAY</h2>

    <table class="data-table">
        <thead>
            <tr>
                <th width="15">NO</th>
                <th width="110">NAMA & BIODATA SISWA</th>
                <th width="75">NIS / NISN</th>
                <th width="85">KELAS & JURUSAN</th>
                <th width="105">GATEWAY MULTI-UID (RFID / QR / FACE)</th>
                <th width="110">KONTAK & NAMA ORTU</th>
                <th width="75">UJIAN & SESI</th>
                <th width="45">STATUS CETAK / NAIK</th>
                <th width="35">STATUS</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $sql = "SELECT siswa.*, kelas.nama_kelas, jurusan.nama_jurusan 
                    FROM siswa 
                    LEFT JOIN kelas ON siswa.id_kelas = kelas.id_kelas 
                    LEFT JOIN jurusan ON kelas.id_jurusan = jurusan.id_jurusan 
                    WHERE LOWER(TRIM(siswa.status)) = 'aktif'";

            if (!empty($filter_level)) {
                $sql .= " AND kelas.nama_kelas LIKE '$filter_level %'";
            }
            if (!empty($search_query)) {
                $sql .= " AND (siswa.nama LIKE '%$search_query%' OR siswa.nis LIKE '%$search_query%')";
            }
            if (!empty($filter_kelas)) {
                $sql .= " AND siswa.id_kelas = '$filter_kelas'";
            }

            $sql .= " ORDER BY siswa.nama ASC";

            $query = mysqli_query($conn, $sql);

            if ($query && mysqli_num_rows($query) > 0) {
                while ($row = mysqli_fetch_array($query)):
                    $status_class = (strtolower($row['status']) == 'aktif') ? 'status-aktif' : 'status-non';

                    // Format Tempat & Tanggal Lahir
                    $tmp_lahir = !empty($row['tempat_lahir']) ? $row['tempat_lahir'] : '';
                    $tgl_lahir = (!empty($row['tgl_lahir']) && $row['tgl_lahir'] != '0000-00-00') ? date('d/m/Y', strtotime($row['tgl_lahir'])) : '';
                    if (!empty($tmp_lahir) && !empty($tgl_lahir)) {
                        $ttl_display = $tmp_lahir . ', ' . $tgl_lahir;
                    } elseif (!empty($tmp_lahir)) {
                        $ttl_display = $tmp_lahir;
                    } elseif (!empty($tgl_lahir)) {
                        $ttl_display = $tgl_lahir;
                    } else {
                        $ttl_display = '-';
                    }

                    $jk_text = ($row['jenis_kelamin'] == 'P') ? 'P' : 'L';
            ?>
                    <tr>
                        <td style="text-align: center;"><?= $no++ ?></td>
                        <td>
                            <strong><?= strtoupper($row['nama']) ?></strong> (<?= $jk_text ?>)<br>
                            <span class="sub-text">TTL: <?= htmlspecialchars($ttl_display) ?></span><br>
                            <span class="sub-text">Alamat: <?= htmlspecialchars($row['alamat'] ?? '-') ?></span>
                        </td>
                        <td>
                            <strong>NIS:</strong> <?= $row['nis'] ?><br>
                            <span class="sub-text">NISN: <?= !empty($row['nisn']) ? $row['nisn'] : '-' ?></span>
                        </td>
                        <td>
                            <strong><?= isset($row['nama_kelas']) ? $row['nama_kelas'] : '-' ?></strong><br>
                            <span class="sub-text"><?= isset($row['nama_jurusan']) ? $row['nama_jurusan'] : '-' ?></span>
                        </td>
                        <td>
                            <span class="badge-sub">RFID: <?= !empty($row['uid_rfid']) ? $row['uid_rfid'] : '-' ?></span><br>
                            <span class="badge-sub">QR: <?= !empty($row['uid_qr']) ? $row['uid_qr'] : '-' ?></span><br>
                            <span class="badge-sub">FACE: <?= !empty($row['uid_face']) ? $row['uid_face'] : '-' ?></span>
                        </td>
                        <td>
                            <strong>Ortu:</strong> <?= htmlspecialchars($row['nama_ortu'] ?? '-') ?><br>
                            <span class="sub-text">WA Ort: <?= htmlspecialchars($row['wa_ortu'] ?? '-') ?></span><br>
                            <span class="sub-text">WA Sis: <?= htmlspecialchars($row['wa_siswa'] ?? '-') ?></span>
                        </td>
                        <td>
                            <span class="sub-text">Kd Peserta: <?= htmlspecialchars($row['kode_peserta'] ?? '-') ?></span><br>
                            <span class="sub-text">Sesi: <?= htmlspecialchars($row['sesi'] ?? '-') ?></span>
                        </td>
                        <td style="text-align: center;">
                            <span class="sub-text">Cetak: <?= htmlspecialchars($row['status_cetak'] ?? '-') ?></span><br>
                            <span class="sub-text">Naik: <?= htmlspecialchars($row['status_kenaikan'] ?? '-') ?></span>
                        </td>
                        <td style="text-align: center;">
                            <span class="<?= $status_class ?>"><?= strtoupper($row['status'] ?? 'AKTIF') ?></span>
                        </td>
                    </tr>
            <?php
                endwhile;
            } else {
                echo '<tr><td colspan="9" style="text-align:center;">Tidak ada data siswa aktif ditemukan</td></tr>';
            }
            ?>
        </tbody>
    </table>

    <table style="width: 100%; margin-top: 15px; font-size: 8px;">
        <tr>
            <td width="70%"></td>
            <td style="text-align: right;">
                <p>Sukabumi, <?= date('d F Y') ?></p>
                <p style="margin-bottom: 40px;">Dicetak oleh Administrator,</p>
                <p><strong><?= htmlspecialchars($admin_nama) ?></strong></p>
            </td>
        </tr>
    </table>
</body>

</html>
<?php
$html = ob_get_clean();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("Laporan_Data_Siswa_Aktif_" . date('Y-m-d') . ".pdf", ["Attachment" => false]);
?>