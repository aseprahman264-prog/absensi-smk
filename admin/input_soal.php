<?php
require_once '../includes/config.php';

/** @var mysqli $conn */

if (session_status() === PHP_SESSION_NONE) session_start();

// 1. Validasi ID Ujian
$id_ujian = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_ujian <= 0) {
    header("Location: ujian_online.php");
    exit;
}

// 2. Ambil Detail Ujian
$res_ujian = mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$id_ujian'");
$u = mysqli_fetch_assoc($res_ujian);
if (!$u) exit("Ujian tidak ditemukan!");

// --- LOGIKA IMPORT ---
if (isset($_POST['btn_import'])) {
    if (is_uploaded_file($_FILES['file_csv']['tmp_name'])) {
        $handle = fopen($_FILES['file_csv']['tmp_name'], "r");
        $first_line = fgets($handle);
        $sep = (strpos($first_line, ';') !== false) ? ';' : ',';
        rewind($handle);
        $row = 0;
        $success = 0;
        while (($data = fgetcsv($handle, 1000, $sep)) !== FALSE) {
            $row++;
            if ($row == 1 || empty($data[0])) continue;
            $tanya = mysqli_real_escape_string($conn, $data[0]);
            if ($u['mode_ujian'] == 'Pilihan Ganda') {
                $a = mysqli_real_escape_string($conn, isset($data[1]) ? $data[1] : '');
                $b = mysqli_real_escape_string($conn, isset($data[2]) ? $data[2] : '');
                $c = mysqli_real_escape_string($conn, isset($data[3]) ? $data[3] : '');
                $d = mysqli_real_escape_string($conn, isset($data[4]) ? $data[4] : '');
                $e = mysqli_real_escape_string($conn, isset($data[5]) ? $data[5] : '');
                $k = mysqli_real_escape_string($conn, strtoupper(trim(isset($data[6]) ? $data[6] : '')));
                $sql = "INSERT INTO soal (id_ujian, pertanyaan, pg_a, pg_b, pg_c, pg_d, pg_e, kunci_jawaban) VALUES ('$id_ujian', '$tanya', '$a', '$b', '$c', '$d', '$e', '$k')";
            } else {
                $k = mysqli_real_escape_string($conn, isset($data[1]) ? $data[1] : '');
                $sql = "INSERT INTO soal (id_ujian, pertanyaan, kunci_jawaban) VALUES ('$id_ujian', '$tanya', '$k')";
            }
            if (mysqli_query($conn, $sql)) $success++;
        }
        fclose($handle);
        echo "<script>alert('$success soal berhasil diimport!'); window.location.href='input_soal.php?id=$id_ujian';</script>";
    }
}

// --- LOGIKA SIMPAN MANUAL ---
if (isset($_POST['btn_manual'])) {
    $p = mysqli_real_escape_string($conn, $_POST['pertanyaan']);
    $k = mysqli_real_escape_string($conn, $_POST['kunci']);
    if ($u['mode_ujian'] == 'Pilihan Ganda') {
        $a = mysqli_real_escape_string($conn, $_POST['a']);
        $b = mysqli_real_escape_string($conn, $_POST['b']);
        $c = mysqli_real_escape_string($conn, $_POST['c']);
        $d = mysqli_real_escape_string($conn, $_POST['d']);
        $e = mysqli_real_escape_string($conn, $_POST['e']);
        $sql = "INSERT INTO soal (id_ujian, pertanyaan, pg_a, pg_b, pg_c, pg_d, pg_e, kunci_jawaban) VALUES ('$id_ujian', '$p', '$a', '$b', '$c', '$d', '$e', '$k')";
    } else {
        $sql = "INSERT INTO soal (id_ujian, pertanyaan, kunci_jawaban) VALUES ('$id_ujian', '$p', '$k')";
    }
    mysqli_query($conn, $sql);
    header("Location: input_soal.php?id=$id_ujian");
}

// --- LOGIKA HAPUS ---
if (isset($_GET['hapus'])) {
    $id_s = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM soal WHERE id_soal = '$id_s'");
    header("Location: input_soal.php?id=$id_ujian");
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    :root {
        --primary: #4318FF;
        --bg: #F4F7FE;
        --dark: #1B2559;
        --success: #10B981;
    }

    .main-wrapper {
        margin-left: 280px;
        padding: 30px;
        background: var(--bg);
        min-height: 100vh;
        font-family: 'Plus Jakarta Sans', sans-serif;
        color: var(--dark);
    }

    /* Tombol Modern - No Underline */
    .btn-custom {
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 14px;
        transition: 0.3s;
        border: none;
        cursor: pointer;
    }

    .btn-primary-blue {
        background: var(--primary);
        color: white !important;
        box-shadow: 0 4px 12px rgba(67, 24, 255, 0.2);
    }

    .btn-outline-white {
        background: rgba(255, 255, 255, 0.2);
        color: white !important;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .btn-warning-gold {
        background: #FFB800;
        color: white !important;
        box-shadow: 0 4px 12px rgba(255, 184, 0, 0.2);
    }

    .btn-custom:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        opacity: 0.9;
    }

    /* Layout */
    .header-banner {
        background: linear-gradient(135deg, #4318FF, #707EFF);
        color: white;
        padding: 30px;
        border-radius: 24px;
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-white {
        background: white;
        padding: 25px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02);
        border: 1px solid #f0f0f0;
    }

    .form-input {
        width: 100%;
        padding: 14px;
        border: 1px solid #E0E5F2;
        border-radius: 14px;
        margin-bottom: 15px;
        font-weight: 600;
        outline: none;
    }

    .form-input:focus {
        border-color: var(--primary);
        background: #fcfcff;
    }

    /* Soal List */
    .soal-card {
        border: 1px solid #F4F7FE;
        padding: 20px;
        border-radius: 18px;
        margin-bottom: 20px;
        background: #fff;
    }

    .badge-no {
        background: #E9EDF7;
        color: var(--dark);
        padding: 5px 12px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 800;
    }

    .opsi-item {
        padding: 12px;
        border-radius: 12px;
        border: 1px solid #F4F7FE;
        background: #FAFBFF;
        margin-top: 8px;
        font-size: 14px;
        display: flex;
        justify-content: space-between;
    }

    .opsi-item.is-kunci {
        border-color: var(--success);
        background: #F0FFF4;
        color: #166534;
        font-weight: 700;
    }
</style>

<div class="main-wrapper">
    <div class="header-banner">
        <div>
            <h1 style="margin:0; font-size: 24px; font-weight: 800;"><?= $u['judul_ujian'] ?></h1>
            <p style="margin:5px 0 0 0; opacity: 0.8; font-weight: 500;"><?= $u['mapel'] ?> • Kelas <?= $u['kelas'] ?> • <b><?= $u['mode_ujian'] ?></b></p>
        </div>
        <div style="display: flex; gap: 12px;">
            <a href="download_template.php?mode=<?= $u['mode_ujian'] ?>" class="btn-custom btn-outline-white">
                <i class="mdi mdi-download"></i> Template <?= ($u['mode_ujian'] == 'Pilihan Ganda') ? 'PG' : 'Essai' ?>
            </a>
            <button onclick="document.getElementById('modalImport').style.display='flex'" class="btn-custom btn-warning-gold">
                <i class="mdi mdi-upload"></i> Import Massal
            </button>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1.6fr; gap: 30px; align-items: start;">
        <div class="card-white">
            <h3 style="margin-top:0; margin-bottom: 20px; font-weight: 800;">Tambah Soal</h3>
            <form action="" method="POST">
                <label style="font-size: 12px; font-weight: 700; color: #A3AED0;">PERTANYAAN</label>
                <textarea name="pertanyaan" class="form-input" rows="4" placeholder="Ketik pertanyaan..." required></textarea>

                <?php if ($u['mode_ujian'] == 'Pilihan Ganda'): ?>
                    <label style="font-size: 12px; font-weight: 700; color: #A3AED0;">OPSI JAWABAN</label>
                    <input type="text" name="a" placeholder="Opsi A" class="form-input" required>
                    <input type="text" name="b" placeholder="Opsi B" class="form-input" required>
                    <input type="text" name="c" placeholder="Opsi C" class="form-input" required>
                    <input type="text" name="d" placeholder="Opsi D" class="form-input" required>
                    <input type="text" name="e" placeholder="Opsi E" class="form-input" required>
                    <label style="font-size: 12px; font-weight: 700; color: #A3AED0;">KUNCI JAWABAN</label>
                    <select name="kunci" class="form-input">
                        <?php foreach (['A', 'B', 'C', 'D', 'E'] as $k) echo "<option value='$k'>Kunci Jawaban: $k</option>"; ?>
                    </select>
                <?php else: ?>
                    <label style="font-size: 12px; font-weight: 700; color: #A3AED0;">KATA KUNCI JAWABAN</label>
                    <input type="text" name="kunci" placeholder="Jawaban benar..." class="form-input">
                <?php endif; ?>

                <button type="submit" name="btn_manual" class="btn-custom btn-primary-blue" style="width: 100%;">Simpan Soal</button>
            </form>
        </div>

        <div class="card-white">
            <h3 style="margin-top:0; margin-bottom: 20px; font-weight: 800;">Daftar Soal</h3>
            <div style="max-height: 750px; overflow-y: auto; padding-right: 10px;">
                <?php
                // Pakai ASC agar soal pertama yang dibuat muncul di nomor 1 paling atas
                $q = mysqli_query($conn, "SELECT * FROM soal WHERE id_ujian = '$id_ujian' ORDER BY id_soal ASC");
                $no = 1;
                if (mysqli_num_rows($q) == 0) echo "<p style='text-align:center; padding:50px; color:#A3AED0;'>Belum ada data soal.</p>";
                while ($s = mysqli_fetch_assoc($q)):
                ?>
                    <div class="soal-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <span class="badge-no">NOMOR <?= $no++ ?></span>
                            <a href="input_soal.php?id=<?= $id_ujian ?>&hapus=<?= $s['id_soal'] ?>" onclick="return confirm('Hapus soal ini?')" style="color:#FF5B5B; text-decoration:none; font-weight:700; font-size: 13px;">HAPUS</a>
                        </div>
                        <p style="margin:0 0 15px 0; font-weight:700; line-height: 1.6;"><?= $s['pertanyaan'] ?></p>

                        <?php if ($u['mode_ujian'] == 'Pilihan Ganda'): ?>
                            <div>
                                <?php
                                $opsi = ['A' => $s['pg_a'], 'B' => $s['pg_b'], 'C' => $s['pg_c'], 'D' => $s['pg_d'], 'E' => $s['pg_e']];
                                foreach ($opsi as $h => $t):
                                    $is_kunci = (strtoupper(trim($s['kunci_jawaban'])) == $h);
                                ?>
                                    <div class="opsi-item <?= $is_kunci ? 'is-kunci' : '' ?>">
                                        <span><b><?= $h ?>.</b> <?= $t ?></span>
                                        <?php if ($is_kunci) echo "<span style='font-size:10px;'>KUNCI</span>"; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div style="margin-top:10px; padding:15px; background: #F0FFF4; border-radius: 12px; border: 1px solid #C6F6D5;">
                                <small style="color:#2F855A; font-weight:800;">KUNCI JAWABAN:</small><br>
                                <span style="font-weight:700; color:#22543D;"><?= $s['kunci_jawaban'] ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<div id="modalImport" style="display: none; position: fixed; top:0; left:0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; z-index: 9999; backdrop-filter: blur(4px);">
    <div class="card-white" style="width: 420px; text-align: center;">
        <h3 style="font-weight: 800;">Import Massal</h3>
        <p style="color: #A3AED0; font-size: 14px; margin-bottom: 25px;">Pilih file CSV sesuai template mode ujian.</p>
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="file" name="file_csv" accept=".csv" class="form-input" style="padding: 20px; border: 2px dashed #E0E5F2;" required>
            <div style="display: flex; gap: 12px;">
                <button type="button" onclick="document.getElementById('modalImport').style.display='none'" class="btn-custom btn-outline-white" style="background:#E9EDF7; color:var(--dark) !important; flex:1; justify-content: center;">Batal</button>
                <button type="submit" name="btn_import" class="btn-custom btn-primary-blue" style="flex:1; justify-content: center;">Upload</button>
            </div>
        </form>
    </div>
</div>