<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Helper URL kembali sesuai halaman terakhir (misal: page=2)
function getRedirectUrl()
{
    $page   = isset($_REQUEST['return_page']) ? max(1, (int)$_REQUEST['return_page']) : (isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1);
    $limit  = isset($_REQUEST['return_limit']) ? (int)$_REQUEST['return_limit'] : (isset($_GET['limit']) ? (int)$_GET['limit'] : 10);
    $status = $_REQUEST['return_status'] ?? ($_GET['status'] ?? '');
    $q      = $_REQUEST['return_q'] ?? ($_GET['q'] ?? '');

    $params = [];
    if ($page > 1)     $params['page'] = $page;
    if ($limit !== 10) $params['limit'] = $limit;
    if ($status !== '') $params['status'] = $status;
    if ($q !== '')      $params['q'] = $q;

    return "data_guru.php" . (!empty($params) ? "?" . http_build_query($params) : "");
}

// Cek daftar kolom aktual di tabel guru & pastikan kolom mapel/jabatan bertipe TEXT agar tidak terpotong
$cols_guru = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM guru");
if ($q_cols) {
    while ($c = mysqli_fetch_assoc($q_cols)) {
        $cols_guru[] = $c['Field'];
        if (($c['Field'] === 'mapel' || $c['Field'] === 'jabatan') && stripos($c['Type'], 'varchar') !== false) {
            @mysqli_query($conn, "ALTER TABLE guru MODIFY COLUMN `{$c['Field']}` TEXT NULL");
        }
    }
}

// Cek kolom referensi foreign key untuk mapel.id_guru (apakah guru.nip atau guru.id)
$mapel_ref_col = 'id';
$q_fk = mysqli_query($conn, "SELECT REFERENCED_COLUMN_NAME 
                             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                             WHERE TABLE_SCHEMA = DATABASE() 
                               AND TABLE_NAME = 'mapel' 
                               AND COLUMN_NAME = 'id_guru' 
                               AND REFERENCED_TABLE_NAME = 'guru' LIMIT 1");
if ($q_fk && $fk = mysqli_fetch_assoc($q_fk)) {
    if ($fk['REFERENCED_COLUMN_NAME'] === 'nip') {
        $mapel_ref_col = 'nip';
    }
}

// Helper hitung JP dari mapel yang dipilih jika jadwal masih kosong
function hitungJpDariMapel($conn, $list_mapel)
{
    if (empty($list_mapel)) return 0;

    $cols_m = [];
    $q_cm = mysqli_query($conn, "SHOW COLUMNS FROM mapel");
    if ($q_cm) {
        while ($cm = mysqli_fetch_assoc($q_cm)) {
            $cols_m[] = $cm['Field'];
        }
    }
    $kolom_jp = in_array('jumlah_jp', $cols_m) ? 'jumlah_jp' : (in_array('jp', $cols_m) ? 'jp' : '');
    if ($kolom_jp === '') return 0;

    $ids = [];
    foreach ($list_mapel as $val) {
        $ids[] = "'" . mysqli_real_escape_string($conn, $val) . "'";
    }
    $in_str = implode(',', $ids);

    $q_sum = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_jp), 0) AS total_jp FROM mapel WHERE id IN ($in_str) OR kode_mapel IN ($in_str)");
    if ($q_sum && $r = mysqli_fetch_assoc($q_sum)) {
        return (int)($r['total_jp'] ?? 0);
    }
    return 0;
}

// ==========================================
// 1. PROSES TAMBAH GURU (POST tanpa old_nip)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['old_nip'])) {
    $redirect_url   = getRedirectUrl();
    $nip            = mysqli_real_escape_string($conn, trim($_POST['nip'] ?? ''));
    $nama           = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $jenis_kelamin  = mysqli_real_escape_string($conn, $_POST['jenis_kelamin'] ?? 'L');
    $username       = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $email          = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $password       = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);

    $total_jp       = !empty($_POST['total_jp']) ? (int)$_POST['total_jp'] : 0;
    if ($total_jp === 0 && !empty($_POST['mapel'])) {
        $total_jp = hitungJpDariMapel($conn, $_POST['mapel']);
    }

    $transport      = !empty($_POST['transport']) ? (int)$_POST['transport'] : 0;
    $tunjangan      = !empty($_POST['tunjangan_jabatan']) ? (int)$_POST['tunjangan_jabatan'] : 0;
    $uid_rfid       = mysqli_real_escape_string($conn, trim($_POST['uid_rfid'] ?? ''));
    $uid_qr         = mysqli_real_escape_string($conn, trim($_POST['uid_qr'] ?? ''));
    $status         = mysqli_real_escape_string($conn, $_POST['status'] ?? 'aktif');

    // Cek NIP Duplikat
    $cek_nip = mysqli_query($conn, "SELECT nip FROM guru WHERE nip = '$nip' LIMIT 1");
    if ($cek_nip && mysqli_num_rows($cek_nip) > 0) {
        $_SESSION['error'] = "NIP <b>" . htmlspecialchars($nip) . "</b> sudah digunakan oleh guru lain!";
        header("Location: $redirect_url");
        exit;
    }

    // Konversi Jabatan
    $jabatan_names = [];
    if (!empty($_POST['jabatan'])) {
        foreach ($_POST['jabatan'] as $id_jabatan) {
            $id_jabatan = mysqli_real_escape_string($conn, $id_jabatan);
            $res = mysqli_query($conn, "SELECT nama_jabatan FROM master_jabatan WHERE id_jabatan = '$id_jabatan'");
            $row = ($res) ? mysqli_fetch_assoc($res) : null;
            if ($row) $jabatan_names[] = $row['nama_jabatan'];
        }
    }
    $jabatan_txt = mysqli_real_escape_string($conn, implode(", ", $jabatan_names));

    // Konversi Mapel
    $mapel_names = [];
    if (!empty($_POST['mapel'])) {
        foreach ($_POST['mapel'] as $val_m) {
            $val_m = mysqli_real_escape_string($conn, $val_m);
            $res = mysqli_query($conn, "SELECT nama_mapel FROM mapel WHERE id = '$val_m' OR kode_mapel = '$val_m' LIMIT 1");
            $row = ($res) ? mysqli_fetch_assoc($res) : null;
            if ($row) $mapel_names[] = $row['nama_mapel'];
        }
    }
    $mapel_txt = mysqli_real_escape_string($conn, implode(" || ", $mapel_names));

    // Upload Foto
    $foto_name = "default.jpg";
    if (!empty($_FILES['foto']['name'])) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_name = "guru_" . $nip . "_" . time() . "." . $ext;
        if (!is_dir("../../assets/img/guru/")) {
            mkdir("../../assets/img/guru/", 0777, true);
        }
        move_uploaded_file($_FILES['foto']['tmp_name'], "../../assets/img/guru/" . $foto_name);
    }

    mysqli_begin_transaction($conn);
    try {
        $fields = ["nip", "nama", "jenis_kelamin", "username", "email", "password", "total_jp", "transport", "tunjangan_jabatan", "uid_rfid", "uid_qr", "foto", "status"];
        $values = ["'$nip'", "'$nama'", "'$jenis_kelamin'", "'$username'", "'$email'", "'$password'", "'$total_jp'", "'$transport'", "'$tunjangan'", "'$uid_rfid'", "'$uid_qr'", "'$foto_name'", "'$status'"];

        if (in_array('jabatan', $cols_guru)) {
            $fields[] = "jabatan";
            $values[] = "'$jabatan_txt'";
        }
        if (in_array('mapel', $cols_guru)) {
            $fields[] = "mapel";
            $values[] = "'$mapel_txt'";
        }

        $sql_guru = "INSERT INTO guru (" . implode(", ", $fields) . ") VALUES (" . implode(", ", $values) . ")";
        if (!mysqli_query($conn, $sql_guru)) throw new Exception(mysqli_error($conn));

        $id_guru_baru    = mysqli_insert_id($conn);
        $target_guru_ref = ($mapel_ref_col === 'nip') ? $nip : $id_guru_baru;

        if (!empty($_POST['jabatan'])) {
            foreach ($_POST['jabatan'] as $id_jabatan) {
                $id_jabatan = mysqli_real_escape_string($conn, $id_jabatan);
                mysqli_query($conn, "INSERT INTO guru_jabatan (nip, id_jabatan) VALUES ('$nip', '$id_jabatan')");
            }
        }

        if (!empty($_POST['mapel'])) {
            foreach ($_POST['mapel'] as $val_m) {
                $val_m = mysqli_real_escape_string($conn, $val_m);
                $upd_m = "UPDATE mapel SET id_guru = '$target_guru_ref' WHERE id = '$val_m' OR kode_mapel = '$val_m'";
                if (!mysqli_query($conn, $upd_m)) throw new Exception(mysqli_error($conn));
            }
        }

        mysqli_commit($conn);
        $_SESSION['sukses'] = "Data guru <b>" . htmlspecialchars($nama) . "</b> berhasil ditambahkan!";
        header("Location: $redirect_url");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Gagal menambah guru: " . $e->getMessage();
        header("Location: $redirect_url");
        exit;
    }
}

// ==========================================
// 2. PROSES EDIT GURU (POST dengan old_nip)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['old_nip'])) {
    $redirect_url   = getRedirectUrl();
    $old_nip        = mysqli_real_escape_string($conn, trim($_POST['old_nip'] ?? ''));
    $nip            = mysqli_real_escape_string($conn, trim($_POST['nip'] ?? ''));
    $nama           = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $jenis_kelamin  = mysqli_real_escape_string($conn, $_POST['jenis_kelamin'] ?? 'L');
    $username       = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $email          = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $transport      = !empty($_POST['transport']) ? (int)$_POST['transport'] : 0;
    $tunjangan      = !empty($_POST['tunjangan_jabatan']) ? (int)$_POST['tunjangan_jabatan'] : 0;
    $uid_rfid       = mysqli_real_escape_string($conn, trim($_POST['uid_rfid'] ?? ''));
    $uid_qr         = mysqli_real_escape_string($conn, trim($_POST['uid_qr'] ?? ''));
    $status         = mysqli_real_escape_string($conn, $_POST['status'] ?? 'aktif');

    $sql_foto = "";
    if (!empty($_FILES['foto']['name'])) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_name = "guru_" . $nip . "_" . time() . "." . $ext;
        if (!is_dir("../../assets/img/guru/")) {
            mkdir("../../assets/img/guru/", 0777, true);
        }
        if (move_uploaded_file($_FILES['foto']['tmp_name'], "../../assets/img/guru/" . $foto_name)) {
            $sql_foto = ", foto = '$foto_name'";
        }
    }

    $sql_pw = "";
    if (!empty($_POST['password'])) {
        $pw = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql_pw = ", password = '$pw'";
    }

    mysqli_begin_transaction($conn);
    try {
        $q_get_id = mysqli_query($conn, "SELECT id FROM guru WHERE nip = '$old_nip' LIMIT 1");
        $data_guru_asli = ($q_get_id) ? mysqli_fetch_assoc($q_get_id) : null;
        if (!$data_guru_asli) throw new Exception("Data guru tidak ditemukan!");

        $id_guru_asli    = $data_guru_asli['id'];
        $target_guru_ref = ($mapel_ref_col === 'nip') ? $nip : $id_guru_asli;

        // Cek NIP duplikat pada guru lain
        $cek_nip = mysqli_query($conn, "SELECT id FROM guru WHERE nip = '$nip' AND id != '$id_guru_asli' LIMIT 1");
        if ($cek_nip && mysqli_num_rows($cek_nip) > 0) {
            throw new Exception("NIP $nip sudah digunakan oleh guru lain!");
        }

        // Prioritas JP: 1. Dari jadwal (jika ada), 2. Input form $_POST['total_jp'], 3. Sum JP mapel terpilih
        $q_jp = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_jp), 0) AS total_jp 
                                     FROM jadwal 
                                     WHERE (TRIM(id_guru) = '$old_nip' OR TRIM(id_guru) = '$nip' OR TRIM(id_guru) = '$id_guru_asli') 
                                       AND COALESCE(jenis, 'pelajaran') = 'pelajaran'");
        $d_jp   = ($q_jp) ? mysqli_fetch_assoc($q_jp) : [];
        $jp_jdw = (int)($d_jp['total_jp'] ?? 0);

        if ($jp_jdw > 0) {
            $total_jp = $jp_jdw;
        } else {
            $total_jp = !empty($_POST['total_jp']) ? (int)$_POST['total_jp'] : 0;
            if ($total_jp === 0 && !empty($_POST['mapel'])) {
                $total_jp = hitungJpDariMapel($conn, $_POST['mapel']);
            }
        }

        $jabatan_names = [];
        if (!empty($_POST['jabatan'])) {
            foreach ($_POST['jabatan'] as $id_j) {
                $id_j = mysqli_real_escape_string($conn, $id_j);
                $res = mysqli_query($conn, "SELECT nama_jabatan FROM master_jabatan WHERE id_jabatan = '$id_j'");
                $row = ($res) ? mysqli_fetch_assoc($res) : null;
                if ($row) $jabatan_names[] = $row['nama_jabatan'];
            }
        }
        $jabatan_txt = mysqli_real_escape_string($conn, implode(", ", $jabatan_names));

        $mapel_names = [];
        if (!empty($_POST['mapel'])) {
            foreach ($_POST['mapel'] as $val_m) {
                $val_m = mysqli_real_escape_string($conn, $val_m);
                $res = mysqli_query($conn, "SELECT nama_mapel FROM mapel WHERE id = '$val_m' OR kode_mapel = '$val_m' LIMIT 1");
                $row = ($res) ? mysqli_fetch_assoc($res) : null;
                if ($row) $mapel_names[] = $row['nama_mapel'];
            }
        }
        $mapel_txt = mysqli_real_escape_string($conn, implode(" || ", $mapel_names));

        $extra_set = "";
        if (in_array('jabatan', $cols_guru)) {
            $extra_set .= ", jabatan = '$jabatan_txt'";
        }
        if (in_array('mapel', $cols_guru)) {
            $extra_set .= ", mapel = '$mapel_txt'";
        }

        $sql_update = "UPDATE guru SET 
                        nip = '$nip', 
                        nama = '$nama', 
                        jenis_kelamin = '$jenis_kelamin',
                        username = '$username', 
                        email = '$email',
                        total_jp = '$total_jp',
                        transport = '$transport',
                        tunjangan_jabatan = '$tunjangan',
                        uid_rfid = '$uid_rfid',
                        uid_qr = '$uid_qr',
                        status = '$status'
                        $extra_set
                        $sql_foto 
                        $sql_pw
                       WHERE id = '$id_guru_asli'";

        if (!mysqli_query($conn, $sql_update)) throw new Exception("Gagal Update Guru: " . mysqli_error($conn));

        // Jika NIP berubah, sinkronkan juga id_guru di tabel jadwal
        if ($old_nip !== $nip) {
            mysqli_query($conn, "UPDATE jadwal SET id_guru = '$nip' WHERE TRIM(id_guru) = '$old_nip'");
        }

        mysqli_query($conn, "DELETE FROM guru_jabatan WHERE nip = '$old_nip' OR nip = '$nip'");

        if (!empty($_POST['jabatan'])) {
            foreach ($_POST['jabatan'] as $id_j) {
                $id_j = mysqli_real_escape_string($conn, $id_j);
                $ins_jab = "INSERT INTO guru_jabatan (nip, id_jabatan) VALUES ('$nip', '$id_j')";
                if (!mysqli_query($conn, $ins_jab)) throw new Exception("Gagal Simpan Jabatan: " . mysqli_error($conn));
            }
        }

        // Reset relasi mapel lama milik guru ini
        mysqli_query($conn, "UPDATE mapel SET id_guru = NULL WHERE TRIM(id_guru) = '$id_guru_asli' OR TRIM(id_guru) = '$old_nip' OR TRIM(id_guru) = '$nip'");

        // Simpan pilihan mapel baru
        if (!empty($_POST['mapel'])) {
            foreach ($_POST['mapel'] as $val_m) {
                $val_m = mysqli_real_escape_string($conn, $val_m);
                $upd_mapel = "UPDATE mapel SET id_guru = '$target_guru_ref' WHERE id = '$val_m' OR kode_mapel = '$val_m'";
                if (!mysqli_query($conn, $upd_mapel)) throw new Exception("Gagal Update Mapel: " . mysqli_error($conn));
            }
        }

        mysqli_commit($conn);
        $_SESSION['sukses'] = "Data guru <b>" . htmlspecialchars($nama) . "</b> berhasil diperbarui!";
        header("Location: $redirect_url");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Gagal memperbarui data: " . $e->getMessage();
        header("Location: $redirect_url");
        exit;
    }
}

// ==========================================
// 3. PROSES HAPUS GURU (GET: hapus / nip)
// ==========================================
if (isset($_GET['hapus']) || isset($_GET['nip'])) {
    $redirect_url = getRedirectUrl();
    $nip = mysqli_real_escape_string($conn, trim($_GET['hapus'] ?? $_GET['nip'] ?? ''));

    if ($nip !== '') {
        $q_guru = mysqli_query($conn, "SELECT id, nama, foto FROM guru WHERE nip = '$nip' LIMIT 1");
        $data = ($q_guru) ? mysqli_fetch_assoc($q_guru) : null;

        if ($data) {
            $id_guru   = $data['id'];
            $nama_guru = $data['nama'];
            $foto_lama = $data['foto'];

            mysqli_begin_transaction($conn);
            try {
                mysqli_query($conn, "DELETE FROM guru_jabatan WHERE nip = '$nip'");
                mysqli_query($conn, "UPDATE mapel SET id_guru = NULL WHERE TRIM(id_guru) = '$nip' OR TRIM(id_guru) = '$id_guru'");

                $delete = mysqli_query($conn, "DELETE FROM guru WHERE id = '$id_guru'");

                if ($delete) {
                    if ($foto_lama != "" && $foto_lama != "default.jpg") {
                        $path = "../../assets/img/guru/" . $foto_lama;
                        if (file_exists($path)) {
                            unlink($path);
                        }
                    }

                    mysqli_commit($conn);
                    $_SESSION['sukses'] = "Data guru <b>" . htmlspecialchars($nama_guru) . "</b> telah berhasil dihapus!";
                } else {
                    throw new Exception(mysqli_error($conn));
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $_SESSION['error'] = "Gagal menghapus guru: " . $e->getMessage();
            }
        }
    }

    header("Location: $redirect_url");
    exit;
}

header("Location: data_guru.php");
exit;
