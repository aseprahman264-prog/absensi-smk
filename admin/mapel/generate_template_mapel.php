<?php
session_start();
require_once '../../includes/config.php';

// Set Header Download Template Excel
$filename = "Template_Import_Mapel.xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: sans-serif;
            font-size: 11px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th {
            background-color: #1D4ED8;
            color: #ffffff;
            padding: 10px;
            border: 1px solid #2563EB;
            text-align: center;
            font-weight: bold;
        }

        td {
            padding: 8px;
            border: 1px solid #BFDBFE;
            vertical-align: middle;
            color: #1E3A8A;
        }

        .text-center {
            text-align: center;
        }

        .note {
            background-color: #FEF3C7;
            color: #92400E;
            padding: 10px;
            border: 1px solid #FCD34D;
            font-size: 10.5px;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>
    <div class="note">
        <b>PETUNJUK PENGISIAN TEMPLATE:</b><br>
        1. Jangan mengubah nama/posisi Kolom Header (Baris Warna Biru).<br>
        2. <b>Kode Mapel</b> dan <b>Nama Mapel</b> wajib diisi.<br>
        3. <b>NIP Guru</b> boleh dikosongkan jika mapel belum ada pengampunya.<br>
        4. <b>Beban Jam (JP)</b> tidak perlu diisi karena akan otomatis mengikuti data dari menu Jadwal Pelajaran.
    </div>

    <table>
        <thead>
            <tr>
                <th width="25%">kode_mapel</th>
                <th width="45%">nama_mapel</th>
                <th width="30%">nip_guru</th>
            </tr>
        </thead>
        <tbody>
            <!-- DATA CONTOH 1 -->
            <tr>
                <td class="text-center">MP-BIN10</td>
                <td>Bahasa Indonesia Kelas 10</td>
                <td class="text-center">198501012010011001</td>
            </tr>
            <!-- DATA CONTOH 2 -->
            <tr>
                <td class="text-center">MP-MTK11</td>
                <td>Matematika Wajib Kelas 11</td>
                <td class="text-center"></td>
            </tr>
        </tbody>
    </table>
</body>

</html>