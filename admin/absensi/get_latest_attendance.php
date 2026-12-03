<?php

/** @var mysqli $conn */

session_start();
require_once '../../includes/config.php';
date_default_timezone_set('Asia/Jakarta');

/**
 * 0. CHECK SYSTEM STATUS
 */
$status_sistem_aktif = 'buka';
$cek_tabel = mysqli_query($conn, "SHOW TABLES LIKE 'setting_absensi'");
if ($cek_tabel && mysqli_num_rows($cek_tabel) > 0) {
    $cek_sistem = mysqli_query($conn, "SELECT status_absensi FROM setting_absensi WHERE id = 1");
    if ($cek_sistem && mysqli_num_rows($cek_sistem) > 0) {
        $s = mysqli_fetch_assoc($cek_sistem);
        $status_sistem_aktif = strtolower(trim($s['status_absensi']));
    }
}

// 1. INISIALISASI NAMA HARI BAHASA INDONESIA
$daftar_hari = [
    'Sunday'    => 'Minggu',
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu'
];

if (isset($_GET['override_day']) && $_GET['override_day'] !== 'today') {
    $hari_sekarang = mysqli_real_escape_string($conn, $_GET['override_day']);
} else {
    $hari_en = date('l');
    $hari_sekarang = $daftar_hari[$hari_en] ?? 'Senin';
}

$jam_sekarang  = date('H:i:s');
$tgl_sekarang  = date('Y-m-d');
$waktu_tampil  = date('H:i');

// 2. AMBIL ATURAN JADWAL BERDASARKAN HARI INDONESIA
$q_jadwal = mysqli_query($conn, "SELECT * FROM jadwal_absensi WHERE hari = '$hari_sekarang' LIMIT 1");
$j = ($q_jadwal) ? mysqli_fetch_assoc($q_jadwal) : null;

/**
 * LOGIC TAMBAHAN: CEK PULANG CEPAT
 */
$is_pulang_cepat = false;
if (isset($_SESSION['mode_pulang_cepat']) && $_SESSION['mode_pulang_cepat'] === true) {
    $is_pulang_cepat = true;
} else {
    $cek_cepat = mysqli_query($conn, "SELECT status_pulang_cepat FROM setting_absensi WHERE id = 1 LIMIT 1");
    if ($cek_cepat && mysqli_num_rows($cek_cepat) > 0) {
        $cp = mysqli_fetch_assoc($cek_cepat);
        if (isset($cp['status_pulang_cepat']) && in_array(strtolower($cp['status_pulang_cepat']), ['aktif', 'on', '1'])) {
            $is_pulang_cepat = true;
        }
    }
}

// Helper: Cari path foto yang benar-benar ada di disk
function cariFotoUser($fotoDb, $folderRelatif)
{
    $fallbackList = [
        '../../assets/img/default.jpg',
        '../../assets/img/default.png',
        '../../assets/img/unknown.png',
        '../../assets/img/user.png'
    ];
    $foto_default = '../../assets/img/default.jpg';
    foreach ($fallbackList as $fb) {
        if (file_exists($fb)) {
            $foto_default = $fb;
            break;
        }
    }

    if (empty($fotoDb)) {
        return $foto_default;
    }

    $namaFile = basename(trim($fotoDb));
    $pathLengkap = rtrim($folderRelatif, '/') . '/' . $namaFile;

    if (file_exists($pathLengkap)) {
        return $pathLengkap;
    }

    return $foto_default;
}

// 3. AMBIL DATA SCAN TERAKHIR DARI TABEL TEMPORARY (tmprfid)
$q_tmp = mysqli_query($conn, "SELECT * FROM tmprfid ORDER BY id DESC LIMIT 1");
$data_tmp = ($q_tmp) ? mysqli_fetch_assoc($q_tmp) : null;

if ($data_tmp) {
    $uid    = mysqli_real_escape_string($conn, trim($data_tmp['nokartu']));
    $id_tmp = $data_tmp['id'];
    $foto_default = cariFotoUser('', '../../assets/img/');

    // Hapus antrean sementara
    mysqli_query($conn, "DELETE FROM tmprfid WHERE id = '$id_tmp'");

    $userData   = null;
    $role       = "";
    $info       = "";
    $foto       = $foto_default;
    $primary_id = "";

    /**
     * 4. IDENTIFIKASI USER (GURU / SISWA)
     */
    $q_guru = mysqli_query($conn, "SELECT * FROM guru WHERE TRIM(uid_rfid) = '$uid' LIMIT 1");
    if ($q_guru && mysqli_num_rows($q_guru) > 0) {
        $userData   = mysqli_fetch_assoc($q_guru);
        $role       = 'guru';
        $info       = (!empty($userData['jabatan'])) ? $userData['jabatan'] : "Staff Pengajar";
        $foto       = cariFotoUser($userData['foto'] ?? '', '../../assets/img/guru');
        $primary_id = $userData['nip'] ?? $userData['id'] ?? '0';
    } else {
        $q_siswa = mysqli_query($conn, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE TRIM(s.uid_rfid) = '$uid' LIMIT 1");
        if ($q_siswa && mysqli_num_rows($q_siswa) > 0) {
            $userData   = mysqli_fetch_assoc($q_siswa);
            $role       = 'siswa';
            $info       = (!empty($userData['nama_kelas'])) ? "Kelas " . $userData['nama_kelas'] : "Siswa";
            $foto       = cariFotoUser($userData['foto'] ?? '', '../../assets/img/siswa');
            $primary_id = $userData['nis'] ?? $userData['id'] ?? '0';
        }
    }

    if ($userData && !empty($primary_id) && $primary_id != '0') {
        $nama            = $userData['nama'];
        $status_absen    = "";
        $status_response = "masuk";

        $tabel    = ($role === 'guru') ? 'absensi_guru' : 'absensi_siswa';
        $kolom_id = ($role === 'guru') ? 'nip' : 'nis';

        // Ambil record absensi hari ini yang memiliki jam_masuk valid
        $cek = mysqli_query($conn, "SELECT id_absensi, jam_masuk, jam_pulang, status FROM $tabel WHERE $kolom_id = '$primary_id' AND tanggal = '$tgl_sekarang' AND jam_masuk IS NOT NULL AND jam_masuk != '00:00:00' ORDER BY id_absensi DESC LIMIT 1");
        $data_exist = ($cek) ? mysqli_fetch_assoc($cek) : null;

        if ($status_sistem_aktif === 'tutup') {
            $status_absen    = "DITOLAK: ABSENSI TUTUP";
            $status_response = "closed_hit";
        } elseif (!$j || (isset($j['is_libur']) && $j['is_libur'] == 1 && !$is_pulang_cepat)) {
            $status_absen    = "DITOLAK: HARI LIBUR";
            $status_response = "closed_hit";
        } else {
            $jam_buka  = !empty($j['jam_buka']) ? $j['jam_buka'] : '06:00:00';
            $jam_batas = !empty($j['jam_terlambat']) ? $j['jam_terlambat'] : $j['jam_masuk'];

            if (!$data_exist) {
                // Belum pernah absen masuk hari ini -> cek apakah di luar jam absen
                if ($jam_sekarang < $jam_buka) {
                    $status_absen    = "DITOLAK: BELUM BUKA ABSEN";
                    $status_response = "closed_hit";
                } elseif ($jam_sekarang > $jam_batas) {
                    $status_absen    = "DITOLAK: ABSENSI DI LUAR JAM";
                    $status_response = "closed_hit";
                } else {
                    $status_absen    = ($jam_sekarang <= $j['jam_masuk']) ? "MASUK TEPAT WAKTU" : "MASUK TERLAMBAT";
                    $status_response = ($jam_sekarang <= $j['jam_masuk']) ? "masuk" : "terlambat";
                }
            } else {
                // Sudah absen masuk hari ini
                $waktu_masuk_db = strtotime($tgl_sekarang . ' ' . $data_exist['jam_masuk']);
                $selisih_masuk  = time() - $waktu_masuk_db;
                $sudah_pulang   = (!empty($data_exist['jam_pulang']) && $data_exist['jam_pulang'] != '00:00:00');

                if ($selisih_masuk <= 10 && !$sudah_pulang) {
                    $st_db = strtoupper($data_exist['status']);
                    if (strpos($st_db, 'TERLAMBAT') !== false) {
                        $status_absen    = "MASUK TERLAMBAT";
                        $status_response = "terlambat";
                    } else {
                        $status_absen    = "MASUK TEPAT WAKTU";
                        $status_response = "masuk";
                    }
                } elseif ($sudah_pulang) {
                    $waktu_pulang_db = strtotime($tgl_sekarang . ' ' . $data_exist['jam_pulang']);
                    $selisih_pulang  = time() - $waktu_pulang_db;

                    if ($selisih_pulang <= 10) {
                        $status_absen    = "BERHASIL PULANG";
                        $status_response = "pulang";
                    } else {
                        $status_absen    = "DITOLAK: SUDAH ABSEN PULANG";
                        $status_response = "already_scanned";
                    }
                } else {
                    $status_absen    = "DITOLAK: SUDAH ABSEN MASUK";
                    $status_response = "already_scanned";
                }
            }
        }

        // 7. HASIL RESPON UNTUK MONITOR UI
        $res = [
            'status'       => $status_response,
            'role'         => $role,
            'nama'         => $nama,
            'info'         => ($status_sistem_aktif == 'tutup') ? 'Maaf, absensi belum dibuka' : $info,
            'foto'         => $foto,
            'id'           => $id_tmp . "_" . time(),
            'waktu'        => $waktu_tampil,
            'status_label' => $status_absen,
            'unix_time'    => time(),
            'debug_hari'   => $hari_sekarang
        ];
    } else {
        $res = [
            'status'       => 'unregistered',
            'nama'         => 'Kartu Tidak Terdaftar',
            'info'         => 'Silahkan Daftarkan Kartu',
            'foto'         => $foto_default,
            'id'           => $id_tmp . "_" . time(),
            'waktu'        => $waktu_tampil,
            'status_label' => 'DITOLAK: KARTU BELUM TERDAFTAR',
            'unix_time'    => time()
        ];
    }

    echo json_encode($res);
} else {
    echo json_encode(['status' => 'waiting']);
}
