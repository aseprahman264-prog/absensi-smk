<?php
session_start();
require_once '../includes/config.php';

// Header standar untuk SweetAlert2 dan Font Elite
echo '<html>
<head>
    <meta charset="UTF-8">
    <title>Processing...</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; background-color: #F8FAFD; }
    </style>
</head>
<body>';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tgl = date('Y-m-d');
    $jam_sekarang = date('H:i:s');

    // Proteksi input id_kelas
    $id_kelas_asal = isset($_POST['id_kelas']) ? mysqli_real_escape_string($conn, $_POST['id_kelas']) : '';

    if (isset($_POST['status']) && is_array($_POST['status'])) {
        $status_list = $_POST['status'];
        $sukses = 0;
        $sudah_ada = 0;

        foreach ($status_list as $id_siswa => $status) {
            $id_siswa = mysqli_real_escape_string($conn, $id_siswa);
            $status = mysqli_real_escape_string($conn, $status);

            // 1. Ambil NIS berdasarkan ID (PENTING: Variabel harus sinkron $q_s)
            $q_s = mysqli_query($conn, "SELECT nis FROM siswa WHERE id = '$id_siswa'");

            if ($q_s && mysqli_num_rows($q_s) > 0) {
                $d_s = mysqli_fetch_assoc($q_s);
                $nis = $d_s['nis'];

                // 2. Cek apakah sudah ada data di tabel absensi_siswa (Hasil RFID)
                $cek = mysqli_query($conn, "SELECT id_absensi FROM absensi_siswa WHERE nis = '$nis' AND tanggal = '$tgl'");

                if (mysqli_num_rows($cek) == 0) {
                    // 3. Jika belum ada, lakukan INSERT manual
                    $query = "INSERT INTO absensi_siswa (nis, id_kelas, tanggal, jam_masuk, status, keterangan) 
                              VALUES ('$nis', '$id_kelas_asal', '$tgl', '$jam_sekarang', '$status', 'Input Manual Guru')";

                    if (mysqli_query($conn, $query)) {
                        $sukses++;
                    }
                } else {
                    // Jika data sudah ada (sudah tap RFID), hitung sebagai data yang terkunci
                    $sudah_ada++;
                }
            }
        }

        // TAMPILAN NOTIFIKASI
        if ($sukses > 0) {
            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Presensi Berhasil!',
                    text: '$sukses data siswa telah disimpan dan dikunci.',
                    confirmButtonColor: '#3D38FF',
                    confirmButtonText: 'MANTAP',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location='presensi.php?id_kelas=$id_kelas_asal';
                    }
                });
            </script>";
        } else if ($sudah_ada > 0) {
            echo "<script>
                Swal.fire({
                    icon: 'info',
                    title: 'Sudah Terkunci',
                    text: 'Semua siswa sudah melakukan presensi melalui sistem RFID.',
                    confirmButtonColor: '#3D38FF'
                }).then(() => {
                    window.location='presensi.php?id_kelas=$id_kelas_asal';
                });
            </script>";
        } else {
            echo "<script>
                window.location='presensi.php?id_kelas=$id_kelas_asal';
            </script>";
        }
    }
} else {
    header("Location: presensi.php");
    exit;
}

echo '</body></html>';
