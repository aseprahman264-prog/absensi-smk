<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['import'])) {
    // Cek apakah file diunggah
    if (!isset($_FILES['file_mapel']) || $_FILES['file_mapel']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Silakan pilih file Excel terlebih dahulu!";
        header("Location: mapel.php");
        exit();
    }

    $file_tmp  = $_FILES['file_mapel']['tmp_name'];
    $file_name = $_FILES['file_mapel']['name'];
    $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Validasi Ekstensi File
    $allowed_ext = ['xls', 'xlsx', 'csv'];
    if (!in_array($ext, $allowed_ext)) {
        $_SESSION['error'] = "Format file tidak didukung! Harap unggah file berformat .xls, .xlsx, atau .csv";
        header("Location: mapel.php");
        exit();
    }

    $sukses_count = 0;
    $gagal_count  = 0;

    $content = file_get_contents($file_tmp);

    // Menggunakan DOMDocument untuk parsing tabel HTML dari template XLS
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML($content);
    libxml_clear_errors();

    $rows = $dom->getElementsByTagName('tr');

    if ($rows->length > 1) {
        // Mode 1: Membaca format HTML Table (kompatibel untuk 3 kolom maupun 4 kolom)
        for ($i = 1; $i < $rows->length; $i++) {
            $cols = $rows->item($i)->getElementsByTagName('td');
            if ($cols->length >= 2) {
                $kode = mysqli_real_escape_string($conn, trim($cols->item(0)->nodeValue ?? ''));
                $nama = mysqli_real_escape_string($conn, trim($cols->item(1)->nodeValue ?? ''));
                $guru = mysqli_real_escape_string($conn, trim($cols->item(2)->nodeValue ?? ''));
                $jp   = 0; // Otomatis mengikuti jadwal

                if (!empty($nama)) {
                    $sql = "INSERT INTO mapel (kode_mapel, nama_mapel, id_guru, jumlah_jp) 
                            VALUES ('$kode', '$nama', '$guru', '$jp')";
                    if (mysqli_query($conn, $sql)) {
                        $sukses_count++;
                    } else {
                        $gagal_count++;
                    }
                }
            }
        }
    } else {
        // Mode 2: Membaca format CSV standar
        if (($handle = fopen($file_tmp, "r")) !== FALSE) {
            $header = fgetcsv($handle, 1000, ","); // Skip baris header
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $kode = mysqli_real_escape_string($conn, trim($data[0] ?? ''));
                $nama = mysqli_real_escape_string($conn, trim($data[1] ?? ''));
                $guru = mysqli_real_escape_string($conn, trim($data[2] ?? ''));
                $jp   = 0; // Otomatis mengikuti jadwal

                if (!empty($nama)) {
                    $sql = "INSERT INTO mapel (kode_mapel, nama_mapel, id_guru, jumlah_jp) 
                            VALUES ('$kode', '$nama', '$guru', '$jp')";
                    if (mysqli_query($conn, $sql)) {
                        $sukses_count++;
                    } else {
                        $gagal_count++;
                    }
                }
            }
            fclose($handle);
        }
    }

    // Set Session Pesan Hasil Import
    if ($sukses_count > 0) {
        $_SESSION['sukses'] = "Berhasil mengimpor <b>" . $sukses_count . " data mata pelajaran</b> baru ke database!";
    } else {
        $_SESSION['error'] = "Gagal mengimpor data! Pastikan format file sesuai dengan template.";
    }

    header("Location: mapel.php");
    exit();
} else {
    header("Location: mapel.php");
    exit();
}
