<?php
session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

/**
 * Fungsi Helper: Validasi bentrok slot jam di kelas & hari yang sama
 */
function cekJadwalBentrok($conn, $id_kelas, $hari, $jam_m, $jam_s, $exclude_id = 0)
{
    $cond_exclude = $exclude_id > 0 ? "AND j.id_jadwal != '$exclude_id'" : "";
    $q = mysqli_query($conn, "SELECT COALESCE(m.nama_mapel, j.keterangan, 'Agenda lain') AS nama_agenda,
                                     TIME_FORMAT(j.jam_mulai, '%H:%i') AS jm,
                                     TIME_FORMAT(j.jam_selesai, '%H:%i') AS js
                              FROM jadwal j
                              LEFT JOIN mapel m ON j.id_mapel = m.id
                              WHERE j.id_kelas = '$id_kelas'
                                AND j.hari = '$hari'
                                $cond_exclude
                                AND ('$jam_m' < j.jam_selesai AND '$jam_s' > j.jam_mulai)
                              LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        return mysqli_fetch_assoc($q);
    }
    return null;
}

/**
 * Fungsi Helper: Sinkronisasi otomatis ke tabel master `jam_pelajaran`
 * per hari + id_kelas + jam_mulai + jam_selesai, sekaligus menyusun ulang
 * urutan & nomor Jam Ke-1, Jam Ke-2... secara kronologis (jam_mulai ASC).
 */
function syncKeMasterJam($conn, $id_kelas, $hari, $jenis, $jam_m, $jam_s, $ruangan, $nama_sesi_baru)
{
    $jam_m_norm   = (strlen($jam_m) === 5) ? $jam_m . ':00' : $jam_m;
    $jam_s_norm   = (strlen($jam_s) === 5) ? $jam_s . ':00' : $jam_s;
    $id_kelas_int = (int)$id_kelas;

    // 1. Cek apakah slot jam_mulai & jam_selesai untuk kelas & hari tersebut sudah ada
    $q_cek = mysqli_query($conn, "SELECT id_jam FROM jam_pelajaran 
                                  WHERE hari = '$hari' 
                                  AND id_kelas = '$id_kelas_int'
                                  AND TIME_FORMAT(jam_mulai, '%H:%i') = TIME_FORMAT('$jam_m_norm', '%H:%i') 
                                  AND TIME_FORMAT(jam_selesai, '%H:%i') = TIME_FORMAT('$jam_s_norm', '%H:%i') 
                                  LIMIT 1");

    if ($q_cek && mysqli_num_rows($q_cek) > 0) {
        $existing = mysqli_fetch_assoc($q_cek);
        $id_jam   = (int)$existing['id_jam'];

        if ($jenis === 'istirahat') {
            mysqli_query($conn, "UPDATE jam_pelajaran SET 
                                    nama_sesi = '$nama_sesi_baru',
                                    ruangan   = '-',
                                    jenis     = 'istirahat'
                                 WHERE id_jam = '$id_jam'");
        } else {
            mysqli_query($conn, "UPDATE jam_pelajaran SET 
                                    ruangan = '$ruangan',
                                    jenis   = 'pelajaran'
                                 WHERE id_jam = '$id_jam'");
        }
    } else {
        $label_awal = ($jenis === 'istirahat') ? $nama_sesi_baru : 'Jam Ke-1';
        $ruang_save = ($jenis === 'istirahat') ? '-' : $ruangan;

        mysqli_query($conn, "INSERT INTO jam_pelajaran (hari, id_kelas, urutan, nama_sesi, ruangan, jenis, jam_mulai, jam_selesai) 
                             VALUES ('$hari', '$id_kelas_int', 999, '$label_awal', '$ruang_save', '$jenis', '$jam_m_norm', '$jam_s_norm')");
    }

    // 2. Susun ulang seluruh slot di hari & kelas tersebut secara kronologis (jam_mulai ASC)
    $q_all = mysqli_query($conn, "SELECT id_jam, jenis FROM jam_pelajaran 
                                  WHERE hari = '$hari' AND id_kelas = '$id_kelas_int' 
                                  ORDER BY jam_mulai ASC, jam_selesai ASC");
    if ($q_all) {
        $urut_baru = 1;
        $ke_kbm    = 1;
        while ($row = mysqli_fetch_assoc($q_all)) {
            $id_j = (int)$row['id_jam'];
            if ($row['jenis'] === 'pelajaran') {
                $sesi_label = "Jam Ke-" . $ke_kbm;
                mysqli_query($conn, "UPDATE jam_pelajaran SET urutan = '$urut_baru', nama_sesi = '$sesi_label' WHERE id_jam = '$id_j'");
                $ke_kbm++;
            } else {
                mysqli_query($conn, "UPDATE jam_pelajaran SET urutan = '$urut_baru' WHERE id_jam = '$id_j'");
            }
            $urut_baru++;
        }
    }
}

// --- LOGIKA SIMPAN (INSERT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $jenis    = mysqli_real_escape_string($conn, $_POST['jenis'] ?? 'pelajaran');
    $id_kelas = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $hari     = mysqli_real_escape_string($conn, $_POST['hari']);
    $jam_m    = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_s    = mysqli_real_escape_string($conn, $_POST['jam_selesai']);

    if ($jam_m >= $jam_s) {
        $_SESSION['error'] = "<b>Jam Selesai</b> harus lebih akhir daripada <b>Jam Mulai</b>!";
        header("Location: tambah_jadwal.php?id_kelas=$id_kelas&hari=$hari");
        exit();
    }

    $bentrok = cekJadwalBentrok($conn, $id_kelas, $hari, $jam_m, $jam_s);
    if ($bentrok) {
        $_SESSION['error'] = "Slot waktu <b>{$bentrok['jm']} - {$bentrok['js']}</b> sudah terisi oleh <b>" . htmlspecialchars($bentrok['nama_agenda']) . "</b> pada kelas & hari tersebut!";
        header("Location: tambah_jadwal.php?id_kelas=$id_kelas&hari=$hari");
        exit();
    }

    if ($jenis === 'istirahat') {
        $keterangan = mysqli_real_escape_string($conn, trim($_POST['keterangan'] ?? 'Istirahat'));
        if ($keterangan === '') $keterangan = 'Istirahat';

        $q = "INSERT INTO jadwal (id_mapel, jenis, keterangan, id_kelas, hari, jumlah_jp, ruangan, jam_mulai, jam_selesai) 
              VALUES (NULL, 'istirahat', '$keterangan', '$id_kelas', '$hari', 0, '-', '$jam_m', '$jam_s')";
        $label_sukses = "Agenda <b>" . htmlspecialchars($keterangan) . "</b> berhasil ditambahkan & disinkronkan ke Master Jam!";
        $ruangan_sync = '-';
        $nama_sync    = $keterangan;
    } else {
        $id_mapel  = mysqli_real_escape_string($conn, $_POST['id_mapel']);
        $jumlah_jp = mysqli_real_escape_string($conn, $_POST['jumlah_jp']);
        $ruangan   = mysqli_real_escape_string($conn, trim($_POST['ruangan']));

        $q_mapel = mysqli_query($conn, "SELECT nama_mapel FROM mapel WHERE id = '$id_mapel'");
        $d_mapel = mysqli_fetch_assoc($q_mapel);
        $nama_mapel = $d_mapel['nama_mapel'] ?? 'Mata Pelajaran';

        $q = "INSERT INTO jadwal (id_mapel, jenis, keterangan, id_kelas, hari, jumlah_jp, ruangan, jam_mulai, jam_selesai) 
              VALUES ('$id_mapel', 'pelajaran', NULL, '$id_kelas', '$hari', '$jumlah_jp', '$ruangan', '$jam_m', '$jam_s')";
        $label_sukses = "Jadwal pelajaran <b>" . htmlspecialchars($nama_mapel) . "</b> berhasil ditambahkan & disinkronkan ke Master Jam!";
        $ruangan_sync = $ruangan;
        $nama_sync    = $nama_mapel;
    }

    if (mysqli_query($conn, $q)) {
        $_SESSION['edited_id'] = mysqli_insert_id($conn);
        $_SESSION['sukses']    = $label_sukses;

        // Otomatis sinkronkan & urutkan ke tabel master jam_pelajaran
        syncKeMasterJam($conn, $id_kelas, $hari, $jenis, $jam_m, $jam_s, $ruangan_sync, $nama_sync);

        header("Location: jadwal.php?id_kelas=$id_kelas&hari=$hari");
    } else {
        $_SESSION['error'] = "Gagal menambahkan jadwal: " . mysqli_error($conn);
        header("Location: tambah_jadwal.php?id_kelas=$id_kelas&hari=$hari");
    }
    exit();
}

// --- LOGIKA UPDATE (EDIT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $id_jadwal = mysqli_real_escape_string($conn, $_POST['id_jadwal']);
    $jenis     = mysqli_real_escape_string($conn, $_POST['jenis'] ?? 'pelajaran');
    $id_kelas  = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $hari      = mysqli_real_escape_string($conn, $_POST['hari']);
    $jam_m     = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_s     = mysqli_real_escape_string($conn, $_POST['jam_selesai']);

    if ($jam_m >= $jam_s) {
        $_SESSION['error'] = "<b>Jam Selesai</b> harus lebih akhir daripada <b>Jam Mulai</b>!";
        header("Location: edit_jadwal.php?id=$id_jadwal");
        exit();
    }

    $bentrok = cekJadwalBentrok($conn, $id_kelas, $hari, $jam_m, $jam_s, (int)$id_jadwal);
    if ($bentrok) {
        $_SESSION['error'] = "Slot waktu <b>{$bentrok['jm']} - {$bentrok['js']}</b> sudah terisi oleh <b>" . htmlspecialchars($bentrok['nama_agenda']) . "</b> pada kelas & hari tersebut!";
        header("Location: edit_jadwal.php?id=$id_jadwal");
        exit();
    }

    if ($jenis === 'istirahat') {
        $keterangan = mysqli_real_escape_string($conn, trim($_POST['keterangan'] ?? 'Istirahat'));
        if ($keterangan === '') $keterangan = 'Istirahat';

        $q = "UPDATE jadwal SET 
                id_mapel    = NULL,
                jenis       = 'istirahat',
                keterangan  = '$keterangan',
                id_kelas    = '$id_kelas', 
                hari        = '$hari', 
                jumlah_jp   = 0, 
                ruangan     = '-', 
                jam_mulai   = '$jam_m', 
                jam_selesai = '$jam_s' 
              WHERE id_jadwal = '$id_jadwal'";
        $label_sukses = "Agenda <b>" . htmlspecialchars($keterangan) . "</b> berhasil diperbarui & disinkronkan ke Master Jam!";
        $ruangan_sync = '-';
        $nama_sync    = $keterangan;
    } else {
        $id_mapel  = mysqli_real_escape_string($conn, $_POST['id_mapel']);
        $jumlah_jp = mysqli_real_escape_string($conn, $_POST['jumlah_jp']);
        $ruangan   = mysqli_real_escape_string($conn, trim($_POST['ruangan']));

        $q_mapel = mysqli_query($conn, "SELECT nama_mapel FROM mapel WHERE id = '$id_mapel'");
        $d_mapel = mysqli_fetch_assoc($q_mapel);
        $nama_mapel = $d_mapel['nama_mapel'] ?? 'Mata Pelajaran';

        $q = "UPDATE jadwal SET 
                id_mapel    = '$id_mapel',
                jenis       = 'pelajaran',
                keterangan  = NULL,
                id_kelas    = '$id_kelas', 
                hari        = '$hari', 
                jumlah_jp   = '$jumlah_jp', 
                ruangan     = '$ruangan', 
                jam_mulai   = '$jam_m', 
                jam_selesai = '$jam_s' 
              WHERE id_jadwal = '$id_jadwal'";
        $label_sukses = "Jadwal pelajaran <b>" . htmlspecialchars($nama_mapel) . "</b> berhasil diperbarui & disinkronkan ke Master Jam!";
        $ruangan_sync = $ruangan;
        $nama_sync    = $nama_mapel;
    }

    if (mysqli_query($conn, $q)) {
        $_SESSION['edited_id'] = $id_jadwal;
        $_SESSION['sukses']    = $label_sukses;

        // Otomatis sinkronkan & urutkan ke tabel master jam_pelajaran
        syncKeMasterJam($conn, $id_kelas, $hari, $jenis, $jam_m, $jam_s, $ruangan_sync, $nama_sync);

        header("Location: jadwal.php?id_kelas=$id_kelas&hari=$hari");
    } else {
        $_SESSION['error'] = "Gagal memperbarui jadwal: " . mysqli_error($conn);
        header("Location: edit_jadwal.php?id=$id_jadwal");
    }
    exit();
}

// --- LOGIKA HAPUS (DELETE) ---
if (isset($_GET['hapus'])) {
    $id       = mysqli_real_escape_string($conn, $_GET['hapus']);
    $hari     = mysqli_real_escape_string($conn, $_GET['hari']);
    $id_kelas = mysqli_real_escape_string($conn, $_GET['id_kelas']);

    $q_nama = mysqli_query($conn, "SELECT j.jenis, j.keterangan, m.nama_mapel FROM jadwal j LEFT JOIN mapel m ON j.id_mapel = m.id WHERE j.id_jadwal = '$id'");
    $d_nama = mysqli_fetch_assoc($q_nama);
    $nama_item = ($d_nama && ($d_nama['jenis'] ?? '') === 'istirahat')
        ? ($d_nama['keterangan'] ?: 'Jam Istirahat')
        : ($d_nama['nama_mapel'] ?? 'Mata Pelajaran');

    $q_hapus = "DELETE FROM jadwal WHERE id_jadwal = '$id'";
    if (mysqli_query($conn, $q_hapus)) {
        $_SESSION['sukses'] = "Agenda <b>" . htmlspecialchars($nama_item) . "</b> berhasil dihapus!";
        header("Location: jadwal.php?id_kelas=$id_kelas&hari=$hari");
    } else {
        $_SESSION['error'] = "Gagal menghapus jadwal: " . mysqli_error($conn);
        header("Location: jadwal.php?id_kelas=$id_kelas&hari=$hari");
    }
    exit();
}

header("Location: jadwal.php");
exit();
