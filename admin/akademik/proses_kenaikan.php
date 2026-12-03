<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kelas_asal = mysqli_real_escape_string($conn, $_POST['id_kelas_asal'] ?? '');
    $siswa_dipilih = isset($_POST['siswa']) ? $_POST['siswa'] : [];

    if (!empty($siswa_dipilih)) {
        mysqli_begin_transaction($conn);

        try {
            // 1. Ambil data kelas asal
            $res_asal = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_kelas = '$id_kelas_asal'");
            $data_asal = $res_asal ? mysqli_fetch_assoc($res_asal) : null;

            if (!$data_asal) {
                throw new Exception("Kelas asal tidak ditemukan di database!");
            }

            // Sanitasi spasi ganda / berlebih
            $nama_asal_clean = trim(preg_replace('/\s+/', ' ', $data_asal['nama_kelas']));
            $bagian = explode(' ', $nama_asal_clean);
            $tingkat = strtoupper($bagian[0]);
            $jurusan = count($parts = $bagian) > 1 ? implode(' ', array_slice($bagian, 1)) : '';

            // Tentukan tingkat tujuan (X -> XI, XI -> XII)
            if ($tingkat === 'X') {
                $tingkat_tujuan = 'XI';
            } elseif ($tingkat === 'XI') {
                $tingkat_tujuan = 'XII';
            } else {
                throw new Exception("Tingkat kelas asal (<b>$tingkat</b>) tidak valid untuk kenaikan kelas.");
            }

            $nama_kelas_tujuan = trim($tingkat_tujuan . ' ' . $jurusan);

            // 2. Cari ID kelas tujuan di database
            $res_tujuan = mysqli_query($conn, "SELECT id_kelas FROM kelas WHERE nama_kelas = '$nama_kelas_tujuan'");
            $data_tujuan = $res_tujuan ? mysqli_fetch_assoc($res_tujuan) : null;

            if (!$data_tujuan) {
                throw new Exception("Kelas tujuan <b>$nama_kelas_tujuan</b> belum dibuat di menu Master Kelas!");
            }
            $id_kelas_tujuan = $data_tujuan['id_kelas'];

            // 3. Update id_kelas & status_kenaikan siswa
            $jumlah_diproses = 0;
            foreach ($siswa_dipilih as $id_siswa) {
                $id_siswa_clean = mysqli_real_escape_string($conn, $id_siswa);
                $update = mysqli_query($conn, "
                    UPDATE siswa 
                    SET id_kelas = '$id_kelas_tujuan', 
                        status_kenaikan = 1 
                    WHERE id = '$id_siswa_clean'
                ");

                if (!$update) {
                    throw new Exception("Gagal mengupdate data siswa ID: <b>$id_siswa_clean</b>");
                }
                $jumlah_diproses++;
            }

            mysqli_commit($conn);

            $_SESSION['sukses'] = "Sebanyak <b>{$jumlah_diproses} siswa</b> berhasil dinaikkan ke kelas <b>{$nama_kelas_tujuan}</b>.";
            header("Location: kenaikan_kelas.php?id_kelas=$id_kelas_asal&status=sudah");
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = $e->getMessage();
            header("Location: kenaikan_kelas.php?id_kelas=$id_kelas_asal&status=belum");
            exit();
        }
    } else {
        $_SESSION['error'] = "Silakan centang minimal <b>satu siswa</b> terlebih dahulu sebelum memproses kenaikan kelas.";
        header("Location: kenaikan_kelas.php?id_kelas=$id_kelas_asal&status=belum");
        exit();
    }
} else {
    header("Location: kenaikan_kelas.php");
    exit();
}
