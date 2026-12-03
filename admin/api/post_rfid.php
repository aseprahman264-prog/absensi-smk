<?php
include '../../includes/config.php';

/** @var mysqli $conn */

date_default_timezone_set('Asia/Jakarta');

// Matikan error warning HTML agar tidak merusak tampilan LCD ESP32
error_reporting(0);
ini_set('display_errors', 0);

if (ob_get_length()) ob_clean();

// Fungsi Pembantu 1: Format Nama Kapital & Rapi (Maks 16 Karakter)
function formatNamaLCD($namaLengkap)
{
    $namaLengkap = trim(strtoupper($namaLengkap));
    if (strlen($namaLengkap) <= 16) {
        return $namaLengkap;
    }

    $words = explode(" ", $namaLengkap);
    if (count($words) == 1) {
        return substr($words[0], 0, 16);
    }

    $namaSingkat = $words[0] . " " . $words[1];
    if (strlen($namaSingkat) <= 16) {
        return $namaSingkat;
    }

    $singkatan = $words[0] . " " . substr($words[1], 0, 1) . ".";
    return substr($singkatan, 0, 16);
}

// Fungsi Pembantu 2: Membuat Teks Rata Tengah (Center Alignment 16 Karakter)
function centerText($text)
{
    $text = trim(strtoupper($text));
    if (strlen($text) >= 16) {
        return substr($text, 0, 16);
    }
    return str_pad($text, 16, " ", STR_PAD_BOTH);
}

if (isset($_GET['uid'])) {
    $uid = mysqli_real_escape_string($conn, trim($_GET['uid']));
    $tgl_sekarang = date('Y-m-d');
    $jam_sekarang = date('H:i:s');

    // --- CONVERT NAMA HARI KE BAHASA INDONESIA ---
    $hari_en = date('l');
    $map_hari = array(
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu'
    );
    $hari_ini = isset($map_hari[$hari_en]) ? $map_hari[$hari_en] : 'Senin';

    // --- 1. CEK HARI LIBUR NASIONAL ---
    $cek_libur = mysqli_query($conn, "SELECT * FROM hari_libur WHERE tanggal = '$tgl_sekarang' LIMIT 1");
    if ($cek_libur && mysqli_num_rows($cek_libur) > 0) {
        $libur = mysqli_fetch_array($cek_libur);
        $ket_libur = !empty($libur['keterangan']) ? $libur['keterangan'] : "LIBUR NASIONAL";

        mysqli_query($conn, "DELETE FROM tmprfid");
        mysqli_query($conn, "INSERT INTO tmprfid (nokartu, tipe, metode) VALUES ('$uid', 'holiday', 'RFID')");

        echo centerText("HARI LIBUR") . "\n" . centerText($ket_libur);
        exit();
    }

    // --- 2. CEK JIKA HARI MINGGU ---
    if ($hari_ini == "Minggu") {
        mysqli_query($conn, "DELETE FROM tmprfid");
        mysqli_query($conn, "INSERT INTO tmprfid (nokartu, tipe, metode) VALUES ('$uid', 'holiday', 'RFID')");
        echo centerText("HARI MINGGU") . "\n" . centerText("LIBUR SEKOLAH");
        exit();
    }

    // --- 3. AMBIL JADWAL BERDASARKAN HARI ---
    $query_jadwal = mysqli_query($conn, "SELECT * FROM jadwal_absensi WHERE hari = '$hari_ini' LIMIT 1");
    $jadwal = $query_jadwal ? mysqli_fetch_array($query_jadwal) : null;

    if (!$jadwal || (isset($jadwal['is_libur']) && $jadwal['is_libur'] == 1)) {
        echo centerText("HARI INI") . "\n" . centerText("TIADA JADWAL");
        exit();
    }

    // --- 4. CEK IDENTITAS (SISWA / GURU) ---
    $cari_siswa = mysqli_query($conn, "SELECT nama, nis, id_kelas FROM siswa WHERE uid_rfid = '$uid' LIMIT 1");
    $cari_guru  = mysqli_query($conn, "SELECT nama, nip FROM guru WHERE uid_rfid = '$uid' LIMIT 1");

    if ($cari_siswa && mysqli_num_rows($cari_siswa) > 0) {
        $data = mysqli_fetch_array($cari_siswa);
        $role = "siswa";
        $nama_tampil = centerText(formatNamaLCD($data['nama']));
        $id_pengenal = $data['nis'];
        $tabel_tujuan = "absensi_siswa";
        $kolom_id = "nis";
        $tambahan_kolom = ", id_kelas";
        $tambahan_value = ", '" . $data['id_kelas'] . "'";
    } else if ($cari_guru && mysqli_num_rows($cari_guru) > 0) {
        $data = mysqli_fetch_array($cari_guru);
        $role = "guru";
        $nama_tampil = centerText(formatNamaLCD($data['nama']));
        $id_pengenal = $data['nip'];
        $tabel_tujuan = "absensi_guru";
        $kolom_id = "nip";
        $tambahan_kolom = "";
        $tambahan_value = "";
    } else {
        mysqli_query($conn, "DELETE FROM tmprfid");
        mysqli_query($conn, "INSERT INTO tmprfid (nokartu, tipe, metode) VALUES ('$uid', 'unknown', 'RFID')");
        echo centerText("KARTU BARU") . "\n" . centerText("SILAHKAN DAFTAR");
        exit();
    }

    // --- 5. CEK STATUS GLOBAL & MODE ABSENSI ---
    $status_global = 'buka';
    $is_pulang_cepat = false;

    $q_setting = mysqli_query($conn, "SELECT * FROM setting_absensi WHERE id = 1 LIMIT 1");
    if ($q_setting && mysqli_num_rows($q_setting) > 0) {
        $s_setting = mysqli_fetch_assoc($q_setting);

        if (isset($s_setting['status_absensi'])) {
            $status_global = strtolower($s_setting['status_absensi']);
        }

        if ((isset($s_setting['mode_absen']) && strpos(strtolower($s_setting['mode_absen']), 'cepat') !== false) ||
            (isset($s_setting['pulang_cepat']) && $s_setting['pulang_cepat'] == 1) ||
            (isset($s_setting['mode']) && strpos(strtolower($s_setting['mode']), 'pulang') !== false)
        ) {
            $is_pulang_cepat = true;
        }
    }

    if ($status_global == 'tutup') {
        mysqli_query($conn, "DELETE FROM tmprfid");
        mysqli_query($conn, "INSERT INTO tmprfid (nokartu, tipe, metode) VALUES ('$uid', 'closed_hit', 'RFID')");
        echo $nama_tampil . "\n" . centerText("ABSENSI TUTUP");
        exit();
    }

    // --- 6. LOGIKA INPUT ABSENSI ---
    $cek_absen = mysqli_query($conn, "SELECT * FROM $tabel_tujuan WHERE $kolom_id = '$id_pengenal' AND tanggal = '$tgl_sekarang'");
    $data_absen = $cek_absen ? mysqli_fetch_array($cek_absen) : null;

    $jam_buka  = !empty($jadwal['jam_buka']) ? $jadwal['jam_buka'] : '06:00:00';
    $jam_batas = !empty($jadwal['jam_terlambat']) ? $jadwal['jam_terlambat'] : $jadwal['jam_masuk'];

    $msg_lcd = "";
    if (!$data_absen) {
        // TOLAK JIKA SEBELUM JAM BUKA
        if ($jam_sekarang < $jam_buka) {
            $msg_lcd = $nama_tampil . "\n" . centerText("BELUM BUKA ABSEN");
        }
        // TOLAK JIKA SUDAH MELEWATI BATAS JAM MASUK / TERLAMBAT
        else if ($jam_sekarang > $jam_batas) {
            $msg_lcd = $nama_tampil . "\n" . centerText("DILUAR JAM ABSEN");
        }
        // PROSES SIMPAN JIKA MASIH DI DALAM JAM YANG DITENTUKAN
        else {
            $status = ($jam_sekarang <= $jadwal['jam_masuk']) ? "HADIR" : "TERLAMBAT";

            $query_ins = "INSERT INTO $tabel_tujuan ($kolom_id, tanggal, jam_masuk, status, keterangan $tambahan_kolom) 
                          VALUES ('$id_pengenal', '$tgl_sekarang', '$jam_sekarang', '$status', 'MESIN RFID' $tambahan_value)";

            if (mysqli_query($conn, $query_ins)) {
                $msg_lcd = $nama_tampil . "\n" . centerText($status);
            } else {
                $msg_lcd = centerText("ERROR SISTEM") . "\n" . centerText("GAGAL SIMPAN");
            }
        }
    } else if (empty($data_absen['jam_pulang']) || $data_absen['jam_pulang'] == '00:00:00') {
        // PROSES ABSEN PULANG (Tetap diizinkan jika sudah ada record absen masuk)
        if ($is_pulang_cepat || $jam_sekarang >= $jadwal['jam_pulang']) {
            mysqli_query($conn, "UPDATE $tabel_tujuan SET jam_pulang = '$jam_sekarang' WHERE $kolom_id = '$id_pengenal' AND tanggal = '$tgl_sekarang'");
            $msg_lcd = $nama_tampil . "\n" . centerText("BERHASIL PULANG");
        } else {
            $msg_lcd = $nama_tampil . "\n" . centerText("SDH ABSEN MASUK");
        }
    } else {
        $msg_lcd = $nama_tampil . "\n" . centerText("SDH ABSEN PULANG");
    }

    // UPDATE MONITOR TMPRFID FOR WEBSOCKET/DASHBOARD
    mysqli_query($conn, "DELETE FROM tmprfid");
    mysqli_query($conn, "INSERT INTO tmprfid (nokartu, tipe, metode) VALUES ('$uid', '$role', 'RFID')");

    echo $msg_lcd;
}
exit();
