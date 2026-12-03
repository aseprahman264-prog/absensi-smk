<?php
if (!session_id()) session_start();
include '../../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['import'])) {
    if (!isset($_FILES['file_siswa']) || $_FILES['file_siswa']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Gagal mengunggah file! Pastikan file sudah dipilih.";
        header("Location: data_siswa.php");
        exit();
    }

    $file_tmp  = $_FILES['file_siswa']['tmp_name'];
    $raw_text  = file_get_contents($file_tmp);

    // Hapus UTF-8 BOM jika ada
    $raw_text = preg_replace('/^\xEF\xBB\xBF/', '', $raw_text);

    // Ambil daftar kolom aktual yang ada di tabel `siswa` agar INSERT 100% aman
    $kolom_db = [];
    $q_cols   = mysqli_query($conn, "SHOW COLUMNS FROM siswa");
    if ($q_cols) {
        while ($c = mysqli_fetch_assoc($q_cols)) {
            $kolom_db[] = $c['Field'];
        }
    }

    // Perbaiki otomatis jika ada baris lama yang terlanjur memiliki id = 0
    if (in_array('id', $kolom_db)) {
        $q_zero = mysqli_query($conn, "SELECT nis FROM siswa WHERE id = 0 OR id IS NULL");
        if ($q_zero && mysqli_num_rows($q_zero) > 0) {
            $q_max_fix = mysqli_query($conn, "SELECT COALESCE(MAX(id), 0) AS max_id FROM siswa");
            $fix_id    = ($q_max_fix) ? ((int)(mysqli_fetch_assoc($q_max_fix)['max_id'] ?? 0) + 1) : 1;
            while ($z = mysqli_fetch_assoc($q_zero)) {
                $z_nis = mysqli_real_escape_string($conn, $z['nis']);
                mysqli_query($conn, "UPDATE siswa SET id = '$fix_id' WHERE nis = '$z_nis' AND (id = 0 OR id IS NULL)");
                $fix_id++;
            }
        }
    }

    $rows_data = [];

    // CEK APAKAH FILE BERUPA HTML-XLS (Template lama) ATAU CSV MURNI
    if (stripos($raw_text, '<table') !== false) {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $raw_text);
        $trs = $dom->getElementsByTagName('tr');
        foreach ($trs as $tr) {
            $row = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell->nodeName === 'td' || $cell->nodeName === 'th') {
                    $row[] = trim($cell->textContent);
                }
            }
            if (!empty($row)) {
                $rows_data[] = $row;
            }
        }
    } else {
        // Parse CSV (deteksi otomatis delimiter `;` atau `,`)
        $lines = preg_split("/\r\n|\n|\r/", $raw_text);
        $first_line = $lines[0] ?? '';
        $delimiter  = (substr_count($first_line, ';') >= substr_count($first_line, ',')) ? ';' : ',';

        foreach ($lines as $line) {
            if (trim($line) === '') continue;
            $rows_data[] = str_getcsv($line, $delimiter);
        }
    }

    // Siapkan ID unik berikutnya agar tidak pernah bernilai 0 jika kolom `id` tidak AUTO_INCREMENT
    $q_max_id = mysqli_query($conn, "SELECT COALESCE(MAX(id), 0) AS max_id FROM siswa");
    $next_id  = ($q_max_id) ? ((int)(mysqli_fetch_assoc($q_max_id)['max_id'] ?? 0) + 1) : 1;

    $berhasil     = 0;
    $duplikat     = 0;
    $gagal_kelas  = 0;
    $kelas_miss   = [];

    foreach ($rows_data as $data) {
        // Minimal harus punya kolom sampai KELAS (index 6)
        if (count($data) < 7) continue;

        $nis_raw  = trim($data[0] ?? '');
        $nama_raw = trim($data[2] ?? '');

        // Lewati baris judul, baris header ("NIS *"), atau baris kosong
        if (
            empty($nis_raw) ||
            empty($nama_raw) ||
            stripos($nis_raw, 'NIS') === 0 ||
            stripos($nis_raw, 'TEMPLATE') !== false ||
            stripos($nis_raw, 'Isi data') !== false ||
            stripos($nis_raw, 'HAPUS BARIS') !== false
        ) {
            continue;
        }

        // Lewati baris contoh bawaan template jika tidak dihapus user
        if (($nis_raw === '2223001' && strcasecmp($nama_raw, 'Asep Rahman') === 0) ||
            ($nis_raw === '2223002' && strcasecmp($nama_raw, 'Yusuf') === 0)
        ) {
            continue;
        }

        // Mapping 18 Kolom sesuai Template
        $nis           = mysqli_real_escape_string($conn, $nis_raw);
        $nisn          = mysqli_real_escape_string($conn, trim($data[1] ?? ''));
        $nama          = mysqli_real_escape_string($conn, $nama_raw);
        $jk_raw        = strtoupper(trim($data[3] ?? 'L'));
        $jenis_kelamin = ($jk_raw === 'P' || $jk_raw === 'PEREMPUAN') ? 'P' : 'L';
        $tempat_lahir  = mysqli_real_escape_string($conn, trim($data[4] ?? ''));
        $tgl_lahir_raw = trim($data[5] ?? '');
        $tgl_lahir     = (!empty($tgl_lahir_raw) && strtotime($tgl_lahir_raw)) ? date('Y-m-d', strtotime($tgl_lahir_raw)) : '';
        $kelas         = mysqli_real_escape_string($conn, trim($data[6] ?? ''));
        $jurusan       = mysqli_real_escape_string($conn, trim($data[7] ?? ''));
        $email_raw     = trim($data[8] ?? '');
        // Auto-generate email jika dikosongkan
        $email         = mysqli_real_escape_string($conn, !empty($email_raw) ? $email_raw : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nis_raw)) . '@siswa.sch.id');
        $nama_ortu     = mysqli_real_escape_string($conn, trim($data[9] ?? ''));
        $wa_ortu       = mysqli_real_escape_string($conn, trim($data[10] ?? ''));
        $wa_siswa      = mysqli_real_escape_string($conn, trim($data[11] ?? ''));
        $alamat        = mysqli_real_escape_string($conn, trim($data[12] ?? ''));
        $uid_rfid      = mysqli_real_escape_string($conn, trim($data[13] ?? ''));
        $uid_qr        = mysqli_real_escape_string($conn, trim($data[14] ?? ''));
        $uid_face      = mysqli_real_escape_string($conn, trim($data[15] ?? ''));
        $kode_peserta  = mysqli_real_escape_string($conn, trim($data[16] ?? ''));
        $sesi          = mysqli_real_escape_string($conn, trim($data[17] ?? ''));

        // Cari ID Kelas (abaikan spasi & huruf besar/kecil)
        $q_kelas = mysqli_query($conn, "SELECT id_kelas FROM kelas WHERE LOWER(REPLACE(nama_kelas, ' ', '')) = LOWER(REPLACE('$kelas', ' ', '')) LIMIT 1");
        $d_kelas = ($q_kelas) ? mysqli_fetch_assoc($q_kelas) : null;

        if (!$d_kelas) {
            $gagal_kelas++;
            if (!empty($kelas) && !in_array($kelas, $kelas_miss)) {
                $kelas_miss[] = $kelas;
            }
            continue;
        }

        $id_kelas = $d_kelas['id_kelas'];

        // Cari ID Jurusan jika ada kolom id_jurusan di tabel siswa
        $id_jurusan = '';
        if (in_array('id_jurusan', $kolom_db) && !empty($jurusan)) {
            $q_jur = mysqli_query($conn, "SELECT id_jurusan FROM jurusan WHERE LOWER(REPLACE(nama_jurusan, ' ', '')) = LOWER(REPLACE('$jurusan', ' ', '')) LIMIT 1");
            if ($q_jur && ($d_jur = mysqli_fetch_assoc($q_jur))) {
                $id_jurusan = $d_jur['id_jurusan'];
            }
        }

        // Cek NIS Duplikat
        $cek = mysqli_query($conn, "SELECT nis FROM siswa WHERE nis = '$nis' LIMIT 1");
        if ($cek && mysqli_num_rows($cek) > 0) {
            $duplikat++;
            continue;
        }

        // Susun pasangan kolom => nilai hanya untuk kolom yang tersedia di tabel `siswa`
        $candidate_data = [
            'id'            => $next_id,
            'nis'           => $nis,
            'nisn'          => $nisn,
            'nama'          => $nama,
            'jenis_kelamin' => $jenis_kelamin,
            'tempat_lahir'  => $tempat_lahir,
            'tgl_lahir'     => $tgl_lahir,
            'id_kelas'      => $id_kelas,
            'id_jurusan'    => $id_jurusan,
            'email'         => $email,
            'password'      => password_hash($nis_raw, PASSWORD_DEFAULT),
            'nama_ortu'     => $nama_ortu,
            'wa_ortu'       => $wa_ortu,
            'wa_siswa'      => $wa_siswa,
            'alamat'        => $alamat,
            'uid_rfid'      => $uid_rfid,
            'uid_qr'        => $uid_qr,
            'uid_face'      => $uid_face,
            'kode_peserta'  => $kode_peserta,
            'sesi'          => $sesi,
            'status'        => 'aktif'
        ];

        $insert_cols = [];
        $insert_vals = [];
        foreach ($candidate_data as $col => $val) {
            if (in_array($col, $kolom_db)) {
                // Jika tanggal lahir atau kolom UID kosong, kirim NULL agar tidak melanggar UNIQUE/DATE di MySQL
                if ($val === '' && in_array($col, ['tgl_lahir', 'uid_rfid', 'uid_qr', 'uid_face', 'nisn', 'id_jurusan', 'sesi'])) {
                    $insert_cols[] = "`$col`";
                    $insert_vals[] = "NULL";
                } else {
                    $insert_cols[] = "`$col`";
                    $insert_vals[] = "'$val'";
                }
            }
        }

        $sql = "INSERT INTO siswa (" . implode(', ', $insert_cols) . ") VALUES (" . implode(', ', $insert_vals) . ")";
        if (mysqli_query($conn, $sql)) {
            $berhasil++;
            $next_id++;
        }
    }

    // Notifikasi hasil import
    if ($berhasil > 0) {
        $info_tambahan = [];
        if ($duplikat > 0) $info_tambahan[] = "$duplikat duplikat dilewati";
        if ($gagal_kelas > 0) $info_tambahan[] = "$gagal_kelas kelas tidak ditemukan (" . implode(', ', $kelas_miss) . ")";
        $extra = !empty($info_tambahan) ? " (" . implode("; ", $info_tambahan) . ")" : "";

        $_SESSION['sukses'] = "Berhasil mengimpor $berhasil data siswa!$extra";
    } else {
        $alasan = [];
        if ($duplikat > 0) $alasan[] = "$duplikat NIS sudah terdaftar";
        if ($gagal_kelas > 0) $alasan[] = "Nama kelas tidak cocok di sistem: " . implode(', ', $kelas_miss);
        $detail = !empty($alasan) ? implode(" | ", $alasan) : "Pastikan format file sesuai template.";

        $_SESSION['error'] = "Import gagal (0 data masuk). $detail";
    }

    header("Location: data_siswa.php");
    exit();
}
