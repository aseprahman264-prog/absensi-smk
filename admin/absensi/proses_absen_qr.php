<?php
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

include '../../includes/config.php';

/** @var mysqli $conn */

date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');

// 1. Bersihkan input QR (hapus spasi, enter/newline, dan ekstrak parameter jika QR berisi URL)
$raw_qr   = isset($_POST['qr_code']) ? trim($_POST['qr_code']) : '';
$qr_clean = preg_replace('/[\r\n\t]+/', '', $raw_qr);

// Jika QR berupa URL (contoh: http://domain.com/kartu.php?uid=ABC123 atau ?id=5), ambil nilai terakhirnya
$id_from_url = '';
if (filter_var($qr_clean, FILTER_VALIDATE_URL)) {
    $parsed_url = parse_url($qr_clean);
    if (!empty($parsed_url['query'])) {
        parse_str($parsed_url['query'], $params);
        $id_from_url = $params['uid_qr'] ?? $params['uid'] ?? $params['nip'] ?? $params['nis'] ?? $params['id'] ?? '';
    }
}

$qr_input = mysqli_real_escape_string($conn, $qr_clean);
$qr_alt   = mysqli_real_escape_string($conn, trim($id_from_url));

// Tangkap override_day jika dipilih dari dropdown dashboard
$override_day = isset($_POST['override_day']) ? trim($_POST['override_day']) : 'today';
$hari_ini     = ($override_day !== '' && $override_day !== 'today') ? mysqli_real_escape_string($conn, $override_day) : date('l');
$tgl_ini      = date('Y-m-d');
$jam_ini      = date('H:i:s');
$waktu_tampil = date('H:i');

// 2. Ambil Status Sistem, Mode Pulang Cepat & Jadwal Operasional
$status_sistem = 'buka';
$mode_pulang   = 'nonaktif';
$q_sys = mysqli_query($conn, "SELECT * FROM setting_absensi WHERE id = 1");
if ($q_sys && mysqli_num_rows($q_sys) > 0) {
    $row_sys       = mysqli_fetch_assoc($q_sys);
    $status_sistem = $row_sys['status_absensi'] ?? 'buka';
    $mode_pulang   = $row_sys['mode_pulang'] ?? ($row_sys['mode_absensi'] ?? 'nonaktif');
}

$q_jadwal = mysqli_query($conn, "SELECT * FROM jadwal_absensi WHERE hari = '$hari_ini' LIMIT 1");
$j        = ($q_jadwal && mysqli_num_rows($q_jadwal) > 0) ? mysqli_fetch_assoc($q_jadwal) : null;

// 3. Identifikasi User (Cek Guru Dulu, Baru Siswa)
$userData   = null;
$role       = "";
$primary_id = "";
$db_id      = "";
$folder     = "siswa";
$tabel      = "absensi_siswa";
$kolom      = "nis";

$where_guru = "TRIM(uid_qr) = '$qr_input' OR TRIM(nip) = '$qr_input'";
if ($qr_alt !== '') {
    $where_guru .= " OR TRIM(uid_qr) = '$qr_alt' OR TRIM(nip) = '$qr_alt' OR id = '$qr_alt'";
}

$q_g = mysqli_query($conn, "SELECT * FROM guru WHERE $where_guru LIMIT 1");

if ($q_g && mysqli_num_rows($q_g) > 0) {
    $userData   = mysqli_fetch_assoc($q_g);
    $role       = 'guru';
    $primary_id = $userData['nip'];
    $db_id      = $userData['id'];
    $folder     = "guru";
    $tabel      = "absensi_guru";
    $kolom      = "nip";
} else {
    $where_siswa = "TRIM(s.uid_qr) = '$qr_input' OR TRIM(s.nis) = '$qr_input'";
    if ($qr_alt !== '') {
        $where_siswa .= " OR TRIM(s.uid_qr) = '$qr_alt' OR TRIM(s.nis) = '$qr_alt' OR s.id = '$qr_alt'";
    }

    $q_s = mysqli_query($conn, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE $where_siswa LIMIT 1");
    if ($q_s && mysqli_num_rows($q_s) > 0) {
        $userData   = mysqli_fetch_assoc($q_s);
        $role       = 'siswa';
        $primary_id = $userData['nis'];
        $db_id      = $userData['id'];
        $folder     = "siswa";
        $tabel      = "absensi_siswa";
        $kolom      = "nis";
    }
}

// 4. Eksekusi Logika Absensi jika User Ditemukan
if ($userData) {
    $nama         = $userData['nama'];
    $status_label = "";
    $pesan_info   = "";
    $bg_type      = "success";

    // Fallback jadwal default jika hari ini belum ada di tabel jadwal_absensi
    $jam_buka      = $j['jam_buka'] ?? '06:00:00';
    $jam_terlambat = $j['jam_terlambat'] ?? '07:30:00';
    $jam_pulang    = $j['jam_pulang'] ?? '14:00:00';

    $q_cek = mysqli_query($conn, "SELECT * FROM $tabel WHERE $kolom = '$primary_id' AND tanggal = '$tgl_ini' LIMIT 1");
    $exist = ($q_cek && mysqli_num_rows($q_cek) > 0) ? mysqli_fetch_assoc($q_cek) : null;

    // KONDISI: SISTEM TUTUP
    if ($status_sistem === 'tutup') {
        $status_label = "SISTEM DITUTUP";
        $pesan_info   = "Maaf $nama, absen ditutup silahkan hubungi operator.";
        $bg_type      = "danger";
    }
    // KONDISI: BELUM BUKA (kecuali mode pulang cepat aktif)
    elseif ($mode_pulang !== 'aktif' && $jam_ini < $jam_buka) {
        $status_label = "BELUM DIBUKA";
        $pesan_info   = "Maaf $nama, absen belum dibuka.";
        $bg_type      = "danger";
    }
    // KONDISI: JAM PULANG ATAU MODE PULANG CEPAT AKTIF
    elseif ($mode_pulang === 'aktif' || $jam_ini >= $jam_pulang) {
        if ($exist && !empty($exist['jam_pulang']) && $exist['jam_pulang'] !== "00:00:00") {
            $status_label = "SUDAH PULANG";
            $pesan_info   = "Maaf $nama, kamu sudah absen pulang hari ini.";
            $bg_type      = "warning";
        } else {
            if ($exist) {
                mysqli_query($conn, "UPDATE $tabel SET jam_pulang = '$jam_ini', status = 'BERHASIL PULANG' WHERE $kolom = '$primary_id' AND tanggal = '$tgl_ini'");
            } else {
                $q_p = ($role === 'guru')
                    ? "INSERT INTO $tabel ($kolom, tanggal, jam_pulang, status) VALUES ('$primary_id', '$tgl_ini', '$jam_ini', 'PULANG')"
                    : "INSERT INTO $tabel ($kolom, id_kelas, tanggal, jam_pulang, status) VALUES ('$primary_id', '" . $userData['id_kelas'] . "', '$tgl_ini', '$jam_ini', 'PULANG')";
                mysqli_query($conn, $q_p);
            }
            $status_label = "BERHASIL PULANG";
            $pesan_info   = "Terima kasih $nama, hati-hati di jalan!";
            $bg_type      = "success";
        }
    }
    // KONDISI: JAM MASUK
    else {
        if ($exist) {
            $status_label = "SUDAH ABSEN";
            $pesan_info   = "Maaf $nama, kamu sudah absen masuk hari ini.";
            $bg_type      = "warning";
        } else {
            $is_late      = ($jam_ini > $jam_terlambat);
            $status_label = $is_late ? "MASUK TERLAMBAT" : "HADIR TEPAT WAKTU";
            $pesan_info   = $is_late ? "Aduh $nama terlambat, jangan diulangi ya!" : "Selamat pagi $nama, semangat beraktivitas!";
            $bg_type      = $is_late ? "warning" : "success";

            $q_ins = ($role === 'guru')
                ? "INSERT INTO $tabel ($kolom, tanggal, jam_masuk, status) VALUES ('$primary_id', '$tgl_ini', '$jam_ini', '$status_label')"
                : "INSERT INTO $tabel ($kolom, id_kelas, tanggal, jam_masuk, status) VALUES ('$primary_id', '" . $userData['id_kelas'] . "', '$tgl_ini', '$jam_ini', '$status_label')";
            mysqli_query($conn, $q_ins);
        }
    }

    // Ambil Jam Terakhir untuk UI
    $q_final = mysqli_query($conn, "SELECT jam_masuk, jam_pulang FROM $tabel WHERE $kolom = '$primary_id' AND tanggal = '$tgl_ini' LIMIT 1");
    $f       = ($q_final && mysqli_num_rows($q_final) > 0) ? mysqli_fetch_assoc($q_final) : [];

    $jam_in_val  = (!empty($f['jam_masuk']) && $f['jam_masuk'] !== '00:00:00') ? date('H:i', strtotime($f['jam_masuk'])) : '--:--';
    $jam_out_val = (!empty($f['jam_pulang']) && $f['jam_pulang'] !== '00:00:00') ? date('H:i', strtotime($f['jam_pulang'])) : '--:--';

    $foto_file = !empty($userData['foto']) ? "../../assets/img/$folder/" . $userData['foto'] : "../../assets/img/default.jpg";

    $res = [
        'status'       => 'valid',
        'nama'         => $nama,
        'role'         => $role,
        'primary_id'   => $db_id,
        'info'         => $pesan_info,
        'foto'         => $foto_file,
        'status_label' => $status_label,
        'waktu'        => $waktu_tampil,
        'bg_type'      => $bg_type,
        'jam_in'       => $jam_in_val,
        'jam_out'      => $jam_out_val
    ];
} else {
    // GAGAL: TIDAK TERDAFTAR (Tampilkan cuplikan QR yang terbaca agar mudah dicek)
    $res = [
        'status'       => 'unknown',
        'nama'         => 'Tidak Dikenal',
        'status_label' => 'DITOLAK',
        'info'         => 'QR (' . htmlspecialchars(mb_strimwidth($qr_clean, 0, 25, '...')) . ') tidak terdaftar.',
        'foto'         => '../../assets/img/default.jpg',
        'bg_type'      => 'danger',
        'role'         => 'unknown',
        'waktu'        => $waktu_tampil,
        'jam_in'       => '--:--',
        'jam_out'      => '--:--'
    ];
}

@mysqli_query($conn, "DELETE FROM tmpqr WHERE uid_qr = '$qr_input'");
ob_end_clean();
echo json_encode($res);
