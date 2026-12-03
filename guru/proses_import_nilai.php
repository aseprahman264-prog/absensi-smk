<?php
session_start();
require_once '../includes/config.php';

// Cek apakah ada file yang dikirim
if (isset($_FILES['file_excel'])) {
    $id_kelas = $_POST['id_kelas'];
    $id_mapel = $_POST['id_mapel'];
    $kat      = $_POST['kat'];
    $file     = $_FILES['file_excel']['tmp_name'];

    if (empty($file) || !is_uploaded_file($file)) {
        echo "Error: File gagal diunggah.";
        exit;
    }

    // Buka file CSV
    $handle = fopen($file, "r");
    $success = 0;
    $row_count = 0;

    // Konfigurasi Kategori
    $jenis_config = [
        'UH'            => ['UH1', 'UH2', 'UH3', 'UH4'],
        'STS_GANJIL'    => ['STS_GANJIL'],
        'SAS'           => ['SAS'],
        'STS_GENAP'     => ['STS_GENAP'],
        'AKHIR_JENJANG' => ['AKHIR_JENJANG'],
        'TP'            => ['TP']
    ];
    $kolom_target = $jenis_config[$kat];

    // Mulai proses pembacaan baris demi baris
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $row_count++;
        if ($row_count == 1) continue; // Skip header

        // Ambil NIS (Kolom 1 / Index 0) - Bersihkan dari karakter non-angka
        $nis = preg_replace('/[^0-9]/', '', $data[0]);

        if (empty($nis)) continue;

        // Cari ID Siswa di Database
        $q_siswa = mysqli_query($conn, "SELECT id FROM siswa WHERE nis = '$nis'");
        if ($siswa = mysqli_fetch_assoc($q_siswa)) {
            $id_siswa = $siswa['id'];

            foreach ($kolom_target as $index => $nama_jenis) {
                // Skor di CSV mulai dari Kolom 3 (Index 2)
                $skor_raw = isset($data[2 + $index]) ? $data[2 + $index] : '';

                // Bersihkan skor (ganti koma jadi titik agar terbaca DECIMAL di DB)
                $skor = str_replace(',', '.', trim($skor_raw));

                // Pastikan skor adalah angka
                if ($skor !== "" && is_numeric($skor)) {
                    // Cek apakah nilai sudah ada untuk diupdate atau diinsert baru
                    $cek = mysqli_query($conn, "SELECT id_nilai FROM nilai WHERE id_siswa='$id_siswa' AND id_mapel='$id_mapel' AND jenis_nilai='$nama_jenis'");

                    if (mysqli_num_rows($cek) > 0) {
                        $query = "UPDATE nilai SET skor='$skor', tgl_input=NOW() 
                                  WHERE id_siswa='$id_siswa' AND id_mapel='$id_mapel' AND jenis_nilai='$nama_jenis'";
                    } else {
                        $query = "INSERT INTO nilai (id_siswa, id_mapel, jenis_nilai, skor, tgl_input) 
                                  VALUES ('$id_siswa', '$id_mapel', '$nama_jenis', '$skor', NOW())";
                    }

                    if (mysqli_query($conn, $query)) {
                        $success++;
                    }
                }
            }
        }
    }
    fclose($handle);

    // Jawaban ini yang akan ditangkap oleh SweetAlert 'response'
    if ($success > 0) {
        echo "Sultan System: Berhasil sinkronisasi " . $success . " data nilai ke database!";
    } else {
        echo "Gagal: Tidak ada data yang cocok. Pastikan NIS benar dan file berformat CSV.";
    }
} else {
    echo "Akses ditolak!";
}
