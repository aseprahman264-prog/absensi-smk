<?php

/** @var mysqli $conn */

include '../../includes/config.php';

// Nama file template
$filename = "Template_Import_Siswa_Lengkap_" . date('dMY') . ".xls";

// Header untuk Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

?>
<style>
    .header-main {
        background-color: #4318FF;
        color: #ffffff;
        font-weight: bold;
        text-align: center;
        border: 1px solid #ffffff;
    }

    .header-ref {
        background-color: #F4F7FE;
        color: #1B2559;
        font-weight: bold;
        text-align: center;
        border: 1px solid #E0E5F2;
    }

    .title {
        font-size: 16px;
        font-weight: bold;
        color: #1B2559;
    }

    .instruction {
        color: #A3AED0;
        font-size: 11px;
    }

    .cell-data {
        border: 1px solid #F0F0F0;
    }

    .cell-ref {
        border: 1px solid #E0E5F2;
        background-color: #fafafa;
        font-size: 11px;
    }

    .text-danger {
        color: #EE5D50;
        font-weight: bold;
    }
</style>

<table>
    <tr>
        <td colspan="17" class="title">TEMPLATE IMPORT DATA SISWA LENGKAP</td>
        <td></td>
        <td colspan="2" class="header-ref">PANDUAN PENGISIAN</td>
    </tr>
    <tr>
        <td colspan="17" class="instruction">Isi data di bawah ini. Kolom Bertanda (*) wajib diisi. Kosongkan Email jika ingin auto-generate. Format Tanggal Lahir: YYYY-MM-DD (Contoh: 2006-08-17).</td>
        <td></td>
        <td colspan="2" style="font-size: 10px; color: #EE5D50;">* Copy-Paste nama Kelas & Jurusan persis dari tabel referensi.</td>
    </tr>
</table>

<table border="0">
    <thead>
        <tr>
            <!-- DATA UTAMA & AKADEMIK -->
            <th class="header-main" width="120">NIS *</th>
            <th class="header-main" width="120">NISN</th>
            <th class="header-main" width="220">NAMA_LENGKAP *</th>
            <th class="header-main" width="100">JENIS_KELAMIN (L/P) *</th>
            <th class="header-main" width="140">TEMPAT_LAHIR</th>
            <th class="header-main" width="120">TGL_LAHIR (YYYY-MM-DD)</th>
            <th class="header-main" width="120">KELAS *</th>
            <th class="header-main" width="180">JURUSAN *</th>
            <th class="header-main" width="180">EMAIL</th>

            <!-- BIODATA KONTAK & ORTU -->
            <th class="header-main" width="180">NAMA_ORTU</th>
            <th class="header-main" width="130">WA_ORTU</th>
            <th class="header-main" width="130">WA_SISWA</th>
            <th class="header-main" width="220">ALAMAT</th>

            <!-- MULTI-UID & UJIAN -->
            <th class="header-main" width="130">UID_RFID</th>
            <th class="header-main" width="130">UID_QR</th>
            <th class="header-main" width="130">UID_FACE</th>
            <th class="header-main" width="120">KODE_PESERTA</th>
            <th class="header-main" width="80">SESI</th>

            <!-- KOLOM PEMBATAS -->
            <width="30">
                </th>

                <!-- KANAN: TABEL REFERENSI -->
                <th class="header-ref" width="120">REFERENSI KELAS</th>
                <th class="header-ref" width="180">REFERENSI JURUSAN</th>
        </tr>
    </thead>
    <tbody>
        <?php
        // Ambil data referensi
        $res_kel = mysqli_query($conn, "SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
        $res_jur = mysqli_query($conn, "SELECT nama_jurusan FROM jurusan ORDER BY nama_jurusan ASC");

        // Tampilkan 15 baris (3 baris pertama berisi contoh data)
        for ($i = 1; $i <= 15; $i++) {
            $k = mysqli_fetch_assoc($res_kel);
            $j = mysqli_fetch_assoc($res_jur);

            echo "<tr>";
            // Contoh baris dummy (1 s/d 3)
            if ($i == 1) {
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">2223001</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">0051234561</td>";
                echo "<td class='cell-data'>Asep Rahman</td>";
                echo "<td class='cell-data' align='center'>L</td>";
                echo "<td class='cell-data'>Sukabumi</td>";
                echo "<td class='cell-data' align='center'>2006-05-12</td>";
                echo "<td class='cell-data'>XII TKJ 1</td>";
                echo "<td class='cell-data'>Teknik Komputer dan Jaringan</td>";
                echo "<td class='cell-data' style='color: #707EAE;'>asep@gmail.com</td>";
                echo "<td class='cell-data'>Bapak Asep/Ibu Asep</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">081234567891</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">085812345671</td>";
                echo "<td class='cell-data'>Jl. Raya Kabandungan No. 12</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">87654321</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">SCH-001</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">FACE-001</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">KOD-001</td>";
                echo "<td class='cell-data' align='center'>1</td>";
            } elseif ($i == 2) {
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">2223002</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">0051234562</td>";
                echo "<td class='cell-data'>Yusuf</td>";
                echo "<td class='cell-data' align='center'>P</td>";
                echo "<td class='cell-data'>Sukabumi</td>";
                echo "<td class='cell-data' align='center'>2006-08-20</td>";
                echo "<td class='cell-data'>XII RPL 1</td>";
                echo "<td class='cell-data'>Rekayasa Perangkat Lunak</td>";
                echo "<td class='cell-data' style='color: #707EAE;'>yusuf@gmail.com</td>";
                echo "<td class='cell-data'>Bapak Yusuf/Ibu Yusuf</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">081234567892</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">085812345672</td>";
                echo "<td class='cell-data'>Kp. Tugubandung RT 02/01</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">87654322</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">SCH-002</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">FACE-002</td>";
                echo "<td class='cell-data' style=\"mso-number-format:'\@';\">KOD-002</td>";
                echo "<td class='cell-data' align='center'>2</td>";
            } else {
                // Baris kosong siap diisi user
                echo "<td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td><td class='cell-data'></td>";
            }

            // Kolom Jeda
            echo "<td></td>";

            // Bagian Referensi Kelas & Jurusan di Samping
            echo "<td class='cell-ref'>" . (isset($k['nama_kelas']) ? $k['nama_kelas'] : '') . "</td>";
            echo "<td class='cell-ref'>" . (isset($j['nama_jurusan']) ? $j['nama_jurusan'] : '') . "</td>";
            echo "</tr>";
        }
        ?>
    </tbody>
</table>

<table>
    <tr>
        <td></td>
    </tr>
    <tr>
        <td colspan="18" class="text-danger">* HAPUS BARIS CONTOH (Asep Rahman & Yusuf) SEBELUM MELAKUKAN IMPORT DATA ASLI.</td>
    </tr>
</table>