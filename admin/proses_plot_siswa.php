<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['proses_tarik'])) {
    // 1. Tangkap ID Rombel Tujuan dan Array ID Siswa
    $id_target = mysqli_real_escape_string($conn, $_POST['target_rombel']);
    $daftar_siswa = isset($_POST['siswa_id']) ? $_POST['siswa_id'] : [];

    // 2. Validasi: Pastikan ada siswa yang dipilih
    if (!empty($daftar_siswa)) {
        $berhasil = 0;
        $gagal = 0;

        foreach ($daftar_siswa as $id_siswa) {
            $id_s = mysqli_real_escape_string($conn, $id_siswa);

            // 3. Update kolom id_kelas di tabel siswa
            $sql = "UPDATE siswa SET id_kelas = '$id_target' WHERE id = '$id_s'";

            if (mysqli_query($conn, $sql)) {
                $berhasil++;
            } else {
                $gagal++;
            }
        }

        // 4. Beri feedback dan kembalikan ke halaman detail rombel
        if ($gagal == 0) {
            echo "<script>
                alert('Berhasil! $berhasil siswa telah dimasukkan ke rombel.');
                window.location='detail_rombel.php?id=$id_target';
            </script>";
        } else {
            echo "<script>
                alert('Proses selesai dengan catatan: $berhasil berhasil, $gagal gagal.');
                window.location='detail_rombel.php?id=$id_target';
            </script>";
        }
    } else {
        // Jika klik simpan tapi tidak ada yang dicentang
        echo "<script>
            alert('Pilih minimal satu siswa!');
            window.location=document.referrer;
        </script>";
    }
} else {
    // Jika akses file ini tanpa melalui form
    header("Location: data_rombel.php");
    exit;
}
