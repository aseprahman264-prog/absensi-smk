<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

$filter_level = isset($_GET['level']) ? mysqli_real_escape_string($conn, $_GET['level']) : '';
$search_query = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$filter_kelas = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';

$filename = "Data_Siswa_Aktif_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
?>
<table border="1">
    <thead>
        <tr>
            <th colspan="24" style="background-color:#4318FF; color:white; height:35px; font-weight:bold; font-size:14px; text-align:center;">
                DATABASE DATA SISWA AKTIF - SMK PUTRA KABANDUNGAN
            </th>
        </tr>
        <tr style="background-color: #111827; color: white; font-size: 11px;">
            <th>NO</th>
            <th>ID</th>
            <th>NAMA SISWA</th>
            <th>NIS</th>
            <th>NISN</th>
            <th>J. KELAMIN</th>
            <th>TEMPAT LAHIR</th>
            <th>TGL LAHIR</th>
            <th>KELAS</th>
            <th>JURUSAN</th>
            <th>EMAIL</th>
            <th>WA SISWA</th>
            <th>NAMA ORTU / WALI</th>
            <th>WA ORTU</th>
            <th>ALAMAT</th>
            <th>UID RFID</th>
            <th>UID QR CODE</th>
            <th>UID FACE ID</th>
            <th>KODE PESERTA</th>
            <th>SESI</th>
            <th>STATUS CETAK</th>
            <th>STATUS KENAIKAN</th>
            <th>STATUS AKTIF</th>
            <th>TGL TERDAFTAR</th>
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
        while ($d = mysqli_fetch_array($query)) {
            $color_status = ($d['status'] == 'aktif') ? '#05CD99' : '#EE5D50';
            $tgl_lahir = (!empty($d['tgl_lahir']) && $d['tgl_lahir'] != '0000-00-00') ? date('d-m-Y', strtotime($d['tgl_lahir'])) : '-';
            $created_at = (!empty($d['created_at'])) ? date('d-m-Y H:i', strtotime($d['created_at'])) : '-';
            $jk_text = ($d['jenis_kelamin'] == 'P') ? 'Perempuan' : 'Laki-laki';
        ?>
            <tr>
                <td align="center"><?= $no++; ?></td>
                <td align="center"><?= $d['id']; ?></td>
                <td><b><?= strtoupper($d['nama']); ?></b></td>
                <td style="mso-number-format:'\@';"><?= $d['nis']; ?></td>
                <td style="mso-number-format:'\@';"><?= !empty($d['nisn']) ? $d['nisn'] : '-'; ?></td>
                <td align="center"><?= $jk_text; ?></td>
                <td><?= htmlspecialchars($d['tempat_lahir'] ?? '-'); ?></td>
                <td align="center"><?= $tgl_lahir; ?></td>
                <td><?= isset($d['nama_kelas']) ? $d['nama_kelas'] : '-'; ?></td>
                <td><?= isset($d['nama_jurusan']) ? $d['nama_jurusan'] : '-'; ?></td>
                <td><?= htmlspecialchars($d['email'] ?? '-'); ?></td>
                <td style="mso-number-format:'\@';"><?= htmlspecialchars($d['wa_siswa'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($d['nama_ortu'] ?? '-'); ?></td>
                <td style="mso-number-format:'\@';"><?= htmlspecialchars($d['wa_ortu'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($d['alamat'] ?? '-'); ?></td>
                <td style="mso-number-format:'\@';"><?= !empty($d['uid_rfid']) ? $d['uid_rfid'] : '-'; ?></td>
                <td style="mso-number-format:'\@';"><?= !empty($d['uid_qr']) ? $d['uid_qr'] : '-'; ?></td>
                <td style="mso-number-format:'\@';"><?= !empty($d['uid_face']) ? $d['uid_face'] : '-'; ?></td>
                <td style="mso-number-format:'\@';"><?= htmlspecialchars($d['kode_peserta'] ?? '-'); ?></td>
                <td align="center"><?= htmlspecialchars($d['sesi'] ?? '-'); ?></td>
                <td align="center"><?= htmlspecialchars($d['status_cetak'] ?? '-'); ?></td>
                <td align="center"><?= htmlspecialchars($d['status_kenaikan'] ?? '-'); ?></td>
                <td align="center" style="color: <?= $color_status ?>; font-weight: bold;">
                    <?= strtoupper($d['status'] ?? 'AKTIF'); ?>
                </td>
                <td align="center"><?= $created_at; ?></td>
            </tr>
        <?php } ?>
    </tbody>
</table>