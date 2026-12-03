<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kelas = isset($_POST['id_kelas']) ? $_POST['id_kelas'] : '';
    $id_mapel = isset($_POST['id_mapel']) ? $_POST['id_mapel'] : '';
    $id_siswa_list = isset($_POST['id_siswa']) ? $_POST['id_siswa'] : array();
    $skor_data     = isset($_POST['skor']) ? $_POST['skor'] : array();

    $berhasil = 0;

    foreach ($id_siswa_list as $id_s) {
        if (isset($skor_data[$id_s])) {
            foreach ($skor_data[$id_s] as $jenis => $nilai) {

                // 1. Bersihkan nilai (Jika kosong abaikan atau set 0)
                if ($nilai === '') continue; // Lewati jika tidak ada input baru
                $nilai_clean = mysqli_real_escape_string($conn, $nilai);

                // 2. LOGIKA ANTI-GANDA: Cek apakah kombinasi Siswa+Mapel+Jenis sudah ada
                $sql_cek = "SELECT * FROM nilai 
                            WHERE id_siswa = '$id_s' 
                            AND id_mapel = '$id_mapel' 
                            AND jenis_nilai = '$jenis'";

                $eksekusi_cek = mysqli_query($conn, $sql_cek);

                if (mysqli_num_rows($eksekusi_cek) > 0) {
                    // 3. JIKA ADA: UPDATE (Jangan nambah baris baru!)
                    $query = "UPDATE nilai SET 
                                skor = '$nilai_clean', 
                                tgl_input = NOW() 
                              WHERE id_siswa = '$id_s' 
                              AND id_mapel = '$id_mapel' 
                              AND jenis_nilai = '$jenis'";
                } else {
                    // 4. JIKA TIDAK ADA: BARU INSERT
                    $query = "INSERT INTO nilai (id_siswa, id_mapel, jenis_nilai, skor, tgl_input) 
                              VALUES ('$id_s', '$id_mapel', '$jenis', '$nilai_clean', NOW())";
                }

                if (mysqli_query($conn, $query)) {
                    $berhasil++;
                }
            }
        }
    }

    // Feedback Mewah
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;800&display=swap' rel='stylesheet'>
        <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Sync Berhasil!',
                html: 'Database sudah di-update. <b>$berhasil</b> data nilai telah disinkronkan.',
                confirmButtonColor: '#4318FF',
                confirmButtonText: 'Oke, Sip!',
                backdrop: `rgba(11, 20, 55, 0.8)`
            }).then((result) => {
                window.location = 'pilih_kategori.php?id_kelas=$id_kelas&id_mapel=$id_mapel';
            });
        </script>
    </body>
    </html>";
}
