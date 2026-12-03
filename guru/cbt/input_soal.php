<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Khusus Login Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);

// Ambil ID Ujian dari Query String
$id_ujian = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_ujian <= 0) {
    header("Location: cbt_guru.php");
    exit;
}

// 2. Query Detail Modul Ujian
$q_detail = mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$id_ujian'");
$ujian = mysqli_fetch_assoc($q_detail);

if (!$ujian) {
    echo "<script>alert('Modul Ujian tidak ditemukan!'); window.location='cbt_guru.php';</script>";
    exit;
}

$id_ujian_fix = $ujian['id_ujian'];

// --- LOGIKA 1: SIMPAN / EDIT SOAL MANUAL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_soal'])) {
    $id_soal    = isset($_POST['id_soal']) ? (int)$_POST['id_soal'] : 0;
    $soal_text  = mysqli_real_escape_string($conn, trim($_POST['soal']));
    $jenis_soal = mysqli_real_escape_string($conn, $_POST['jenis_soal'] ?? 'Pilihan Ganda');

    if ($jenis_soal === 'Pilihan Ganda') {
        $pg_a  = mysqli_real_escape_string($conn, trim($_POST['pg_a'] ?? ''));
        $pg_b  = mysqli_real_escape_string($conn, trim($_POST['pg_b'] ?? ''));
        $pg_c  = mysqli_real_escape_string($conn, trim($_POST['pg_c'] ?? ''));
        $pg_d  = mysqli_real_escape_string($conn, trim($_POST['pg_d'] ?? ''));
        $pg_e  = mysqli_real_escape_string($conn, trim($_POST['pg_e'] ?? ''));
        $kunci = mysqli_real_escape_string($conn, $_POST['kunci_jawaban_pg'] ?? '');
    } else {
        // Mode Essai
        $pg_a = $pg_b = $pg_c = $pg_d = $pg_e = '';
        $kunci = mysqli_real_escape_string($conn, trim($_POST['kunci_jawaban_essai'] ?? ''));
    }

    if (!empty($soal_text)) {
        if ($id_soal > 0) {
            $q_sql = "UPDATE soal SET 
                        soal = '$soal_text', 
                        pg_a = '$pg_a', pg_b = '$pg_b', pg_c = '$pg_c', pg_d = '$pg_d', pg_e = '$pg_e', 
                        kunci = '$kunci', 
                        jenis = '$jenis_soal' 
                      WHERE id_soal = '$id_soal' AND id_ujian = '$id_ujian_fix'";
            $msg = "Soal berhasil diperbarui!";
        } else {
            $q_sql = "INSERT INTO soal (id_ujian, soal, pg_a, pg_b, pg_c, pg_d, pg_e, kunci, jenis) 
                      VALUES ('$id_ujian_fix', '$soal_text', '$pg_a', '$pg_b', '$pg_c', '$pg_d', '$pg_e', '$kunci', '$jenis_soal')";
            $msg = "Soal baru berhasil ditambahkan!";
        }

        if (mysqli_query($conn, $q_sql)) {
            $_SESSION['sukses'] = $msg;
            header("Location: input_soal.php?id=" . $id_ujian_fix);
            exit;
        } else {
            $_SESSION['gagal'] = "Gagal menyimpan soal: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['gagal'] = "Teks pertanyaan soal wajib diisi!";
    }
}

// --- LOGIKA 2: IMPORT SOAL DARI CSV / EXCEL (PG & ESSAI TERPISAH) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_import_soal'])) {
    if (isset($_FILES['file_import']) && $_FILES['file_import']['error'] == 0) {
        $file_tmp   = $_FILES['file_import']['tmp_name'];
        $file_name  = $_FILES['file_import']['name'];
        $jenis_imp  = mysqli_real_escape_string($conn, $_POST['jenis_import'] ?? 'Pilihan Ganda');
        $ext        = pathinfo($file_name, PATHINFO_EXTENSION);

        if (in_array(strtolower($ext), ['csv', 'txt'])) {
            $handle = fopen($file_tmp, "r");
            $berhasil = 0;
            $row_count = 0;

            while (($data = fgetcsv($handle, 3000, ",")) !== FALSE) {
                $row_count++;
                if ($row_count == 1) continue; // Skip header

                if ($jenis_imp === 'Pilihan Ganda') {
                    $soal  = mysqli_real_escape_string($conn, trim($data[1] ?? ''));
                    $pg_a  = mysqli_real_escape_string($conn, trim($data[2] ?? ''));
                    $pg_b  = mysqli_real_escape_string($conn, trim($data[3] ?? ''));
                    $pg_c  = mysqli_real_escape_string($conn, trim($data[4] ?? ''));
                    $pg_d  = mysqli_real_escape_string($conn, trim($data[5] ?? ''));
                    $pg_e  = mysqli_real_escape_string($conn, trim($data[6] ?? ''));
                    $kunci = strtoupper(mysqli_real_escape_string($conn, trim($data[7] ?? '')));

                    if (!empty($soal)) {
                        $q_imp = "INSERT INTO soal (id_ujian, soal, pg_a, pg_b, pg_c, pg_d, pg_e, kunci, jenis) 
                                  VALUES ('$id_ujian_fix', '$soal', '$pg_a', '$pg_b', '$pg_c', '$pg_d', '$pg_e', '$kunci', 'Pilihan Ganda')";
                        if (mysqli_query($conn, $q_imp)) $berhasil++;
                    }
                } else {
                    $soal  = mysqli_real_escape_string($conn, trim($data[1] ?? ''));
                    $kunci = mysqli_real_escape_string($conn, trim($data[2] ?? ''));

                    if (!empty($soal)) {
                        $q_imp = "INSERT INTO soal (id_ujian, soal, pg_a, pg_b, pg_c, pg_d, pg_e, kunci, jenis) 
                                  VALUES ('$id_ujian_fix', '$soal', '', '', '', '', '', '$kunci', 'Essai')";
                        if (mysqli_query($conn, $q_imp)) $berhasil++;
                    }
                }
            }
            fclose($handle);

            if ($berhasil > 0) {
                $_SESSION['sukses'] = "Berhasil mengimpor $berhasil soal $jenis_imp!";
            } else {
                $_SESSION['gagal'] = "Tidak ada soal yang terimpor. Cek kembali kelengkapan isi file CSV!";
            }
        } else {
            $_SESSION['gagal'] = "Harap pilih file dengan ekstensi .CSV sesuai template!";
        }
    } else {
        $_SESSION['gagal'] = "Silakan pilih file terlebih dahulu!";
    }
    header("Location: input_soal.php?id=" . $id_ujian_fix);
    exit;
}

// --- LOGIKA 3: HAPUS SOAL ---
if (isset($_GET['hapus_soal'])) {
    $id_soal_hapus = (int)$_GET['hapus_soal'];
    mysqli_query($conn, "DELETE FROM soal WHERE id_soal = '$id_soal_hapus' AND id_ujian = '$id_ujian_fix'");
    $_SESSION['sukses'] = "Soal berhasil dihapus!";
    header("Location: input_soal.php?id=" . $id_ujian_fix);
    exit;
}

// Query Ambil Daftar Soal
$q_soal_list = mysqli_query($conn, "SELECT * FROM soal WHERE id_ujian = '$id_ujian_fix' ORDER BY id_soal ASC");
$total_soal_saat_ini = $q_soal_list ? mysqli_num_rows($q_soal_list) : 0;

include '../../includes/sidebar_guru.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Soal | SMART SCHOOL</title>

    <!-- FONT POPPINS & FLATICON UICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F8FAFD;
            margin: 0;
            color: #1E293B;
            font-size: 12.5px;
            -webkit-font-smoothing: antialiased;
        }

        a,
        a:hover {
            text-decoration: none !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 28px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
        }

        .glass-card {
            background: #FFFFFF;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 4px 18px rgba(112, 144, 176, 0.04);
            border: 1px solid #F1F5F9;
        }

        .badge-kelas {
            background: #EFF6FF;
            color: #1D4ED8;
            padding: 5px 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 11px;
            display: inline-block;
            border: 1px solid #BFDBFE;
        }

        .form-control-luxury {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 12px;
            font-weight: 500;
            color: #0F172A;
            transition: all 0.25s ease;
        }

        .form-control-luxury:focus {
            background: #FFFFFF;
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .pg-option-wrapper {
            background: #F8FAFC;
            border-radius: 12px;
            padding: 8px 12px;
            border: 1px solid #E2E8F0;
            margin-bottom: 10px;
        }

        .badge-option-letter {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: #2563EB;
            color: #FFFFFF;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex-shrink: 0;
        }

        .soal-item-card {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 18px;
            border: 1px solid #E2E8F0;
            margin-bottom: 14px;
            position: relative;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }

        .soal-item-card:hover {
            border-color: #BFDBFE;
            box-shadow: 0 4px 16px rgba(37, 99, 235, 0.06);
        }

        .soal-number-tag {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            color: #10B981;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }

        /* BUTTON BACK ICON ONLY MOBILE HEADER */
        .btn-back-icon-mobile {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            color: #FFFFFF !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.2s ease;
        }

        .btn-back-icon-mobile:active {
            transform: scale(0.92);
            background: rgba(255, 255, 255, 0.35);
        }

        .btn-download-tpl {
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 14px !important;
            }

            .mobile-header-ppob {
                background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #2563EB 100%);
                border-radius: 18px;
                padding: 16px 14px;
                color: #FFFFFF;
                margin-bottom: 14px;
                box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
                position: relative;
                overflow: hidden;
            }

            .desktop-only-view {
                display: none !important;
            }

            .mobile-only-view {
                display: block !important;
            }

            /* BOTTOM NAV MOBILE WARNA WARNI */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 62px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 18px 18px 0 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #94A3B8;
                font-size: 9.5px;
                font-weight: 600;
                text-decoration: none !important;
                transition: all 0.2s ease;
            }

            .nav-item-mobile i {
                font-size: 18px;
                margin-bottom: 2px;
                transition: transform 0.2s ease;
            }

            /* WARNA WARNI IKON NAV MOBILE */
            .nav-item-mobile[data-nav="beranda"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #8B5CF6;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #F59E0B;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #0F172A !important;
                font-weight: 700;
            }

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .mobile-only-view {
                display: none !important;
            }

            .desktop-only-view {
                display: block !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">

        <!-- A. HEADER BANNER MOBILE (DENGAN TOMBOL KEMBALI HANYA IKON DI KANAN) -->
        <div class="mobile-only-view mobile-header-ppob">
            <i class="fi fi-rr-file-add" style="position: absolute; right: -10px; bottom: -15px; font-size: 85px; opacity: 0.15; color: #fff;"></i>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge badge-light text-primary font-weight-bold" style="font-size: 8.5px; padding: 3px 8px; border-radius: 6px;">
                    <i class="fi fi-rr-form mr-1"></i> INSTRUMEN SOAL
                </span>

                <!-- TOMBOL KEMBALI KANAN HEADER (IKON SAJA) -->
                <a href="cbt_guru.php" class="btn-back-icon-mobile" title="Kembali ke CBT">
                    <i class="fi fi-rr-angle-left"></i>
                </a>
            </div>
            <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;"><?= htmlspecialchars($ujian['judul_ujian']) ?></h5>
            <p class="mb-0 text-white-50" style="font-size: 10px;">Target: Kelas <?= htmlspecialchars($ujian['kelas']) ?> &bull; <?= $total_soal_saat_ini ?> Soal Terdaftar</p>
        </div>

        <!-- B. HEADER DESKTOP -->
        <div class="desktop-only-view mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="cbt_guru.php" class="btn btn-sm btn-light font-weight-bold mb-2 shadow-sm border" style="border-radius: 10px; font-size: 11px;">
                        <i class="fi fi-rr-arrow-left mr-1"></i> Kembali ke List Modul Ujian
                    </a>
                    <h4 class="font-weight-bold mb-1" style="font-size: 20px; color: #0F172A;">
                        <i class="fi fi-rr-edit-alt text-primary mr-2"></i>Kelola Bank Soal Guru
                    </h4>
                    <p class="text-muted small font-weight-bold mb-0">
                        Modul: <b class="text-primary"><i class="fi fi-rr-document-signed mr-1"></i><?= htmlspecialchars($ujian['judul_ujian']) ?></b> &bull; Mapel: <b><i class="fi fi-rr-notebook mr-1"></i><?= htmlspecialchars($ujian['mapel']) ?></b>
                    </p>
                </div>
                <div class="text-right d-flex align-items-center gap-2">
                    <button class="btn btn-success font-weight-bold shadow-sm px-3 py-2 d-flex align-items-center justify-content-center" style="border-radius: 10px; font-size: 11.5px; background: linear-gradient(135deg, #10B981, #059669); border: none;" data-toggle="modal" data-target="#modalImportSoal">
                        <i class="fi fi-rr-file-import mr-2"></i> Import Soal CSV
                    </button>
                    <div>
                        <span class="badge-kelas mb-1 d-block"><i class="fi fi-rr-graduation-cap mr-1"></i>Kelas <?= htmlspecialchars($ujian['kelas']) ?></span>
                        <span class="badge badge-primary px-3 py-1 font-weight-bold" style="border-radius: 8px; font-size: 10.5px; background: rgba(37, 99, 235, 0.1); color: #2563EB;">
                            <i class="fi fi-rr-apps mr-1"></i> Total <?= $total_soal_saat_ini ?> Soal
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- TOMBOL MOBILE UNTUK IMPORT SOAL -->
        <div class="mobile-only-view mb-3">
            <button class="btn btn-success btn-block font-weight-bold shadow-sm py-2 d-flex align-items-center justify-content-center" style="border-radius: 12px; font-size: 12px; background: linear-gradient(135deg, #10B981, #059669); border: none;" data-toggle="modal" data-target="#modalImportSoal">
                <i class="fi fi-rr-file-import mr-2"></i> Import Soal CSV / Excel
            </button>
        </div>

        <div class="row">

            <!-- FORM INPUT SOAL (KIRI / ATAS) -->
            <div class="col-lg-5 mb-4 mb-lg-0">
                <div class="glass-card">
                    <h6 class="font-weight-bold d-flex align-items-center mb-3" style="color: #0F172A; font-size: 14px;">
                        <i class="fi fi-rr-edit text-primary mr-2"></i> Input / Edit Pertanyaan
                    </h6>

                    <form action="input_soal.php?id=<?= $id_ujian_fix ?>" method="POST" id="formSoal">
                        <input type="hidden" name="id_soal" id="id_soal" value="0">

                        <div class="form-group mb-3">
                            <label class="font-weight-bold small text-muted mb-1"><i class="fi fi-rr-settings-sliders mr-1 text-primary"></i>Jenis Soal</label>
                            <select name="jenis_soal" id="jenis_soal" class="form-control-luxury w-100" onchange="toggleJenisSoal()" required>
                                <option value="Pilihan Ganda">Pilihan Ganda</option>
                                <option value="Essai">Essai (Auto-Koreksi Similarity)</option>
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold small text-muted mb-1"><i class="fi fi-rr-document-signed mr-1 text-primary"></i>Teks Pertanyaan Soal</label>
                            <textarea name="soal" id="input_soal" rows="4" class="form-control-luxury w-100" placeholder="Tuliskan pertanyaan soal secara rinci..." required></textarea>
                        </div>

                        <!-- PILIHAN GANDA FORM SECTION -->
                        <div id="section_pg">
                            <label class="font-weight-bold small text-muted mb-2"><i class="fi fi-rr-list mr-1 text-primary"></i>Opsi Pilihan Jawaban (A - E)</label>

                            <div class="pg-option-wrapper d-flex align-items-center gap-2">
                                <span class="badge-option-letter" style="background: linear-gradient(135deg, #2563EB, #1D4ED8);">A</span>
                                <input type="text" name="pg_a" id="pg_a" class="form-control-luxury w-100 border-0 bg-transparent" placeholder="Jawaban Opsi A...">
                            </div>

                            <div class="pg-option-wrapper d-flex align-items-center gap-2">
                                <span class="badge-option-letter" style="background: linear-gradient(135deg, #10B981, #059669);">B</span>
                                <input type="text" name="pg_b" id="pg_b" class="form-control-luxury w-100 border-0 bg-transparent" placeholder="Jawaban Opsi B...">
                            </div>

                            <div class="pg-option-wrapper d-flex align-items-center gap-2">
                                <span class="badge-option-letter" style="background: linear-gradient(135deg, #8B5CF6, #6D28D9);">C</span>
                                <input type="text" name="pg_c" id="pg_c" class="form-control-luxury w-100 border-0 bg-transparent" placeholder="Jawaban Opsi C...">
                            </div>

                            <div class="pg-option-wrapper d-flex align-items-center gap-2">
                                <span class="badge-option-letter" style="background: linear-gradient(135deg, #F59E0B, #D97706);">D</span>
                                <input type="text" name="pg_d" id="pg_d" class="form-control-luxury w-100 border-0 bg-transparent" placeholder="Jawaban Opsi D...">
                            </div>

                            <div class="pg-option-wrapper d-flex align-items-center gap-2">
                                <span class="badge-option-letter" style="background: linear-gradient(135deg, #EC4899, #BE185D);">E</span>
                                <input type="text" name="pg_e" id="pg_e" class="form-control-luxury w-100 border-0 bg-transparent" placeholder="Jawaban Opsi E...">
                            </div>

                            <div class="form-group mb-4">
                                <label class="font-weight-bold small text-muted mb-1"><i class="fi fi-rr-key mr-1 text-primary"></i>Pilih Kunci Jawaban Benar</label>
                                <select name="kunci_jawaban_pg" id="kunci_jawaban_pg" class="form-control-luxury w-100">
                                    <option value="">-- Kunci Jawaban PG --</option>
                                    <option value="A">Opsi A</option>
                                    <option value="B">Opsi B</option>
                                    <option value="C">Opsi C</option>
                                    <option value="D">Opsi D</option>
                                    <option value="E">Opsi E</option>
                                </select>
                            </div>
                        </div>

                        <!-- ESSAI FORM SECTION -->
                        <div id="section_essai" style="display: none;">
                            <div class="alert alert-info small font-weight-semibold mb-3" style="border-radius: 12px; font-size: 11px;">
                                <i class="fi fi-rr-info mr-1"></i> Mode Essai Auto-Koreksi: Masukkan kunci jawaban acuan lengkap yang akan digunakan sistem untuk menghitung persentase similarity dengan jawaban siswa.
                            </div>
                            <div class="form-group mb-4">
                                <label class="font-weight-bold small text-muted mb-1"><i class="fi fi-rr-key mr-1 text-primary"></i>Kunci Jawaban Acuan (Essai)</label>
                                <textarea name="kunci_jawaban_essai" id="kunci_jawaban_essai" rows="4" class="form-control-luxury w-100" placeholder="Tuliskan kunci/jawaban ideal yang dijadikan acuan perhitungan similarity..."></textarea>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="button" onclick="resetForm()" class="btn btn-light font-weight-semibold py-2 px-3" style="border-radius: 10px; font-size: 12px;">Reset</button>
                            <button type="submit" name="btn_simpan_soal" class="btn btn-primary flex-fill font-weight-semibold py-2 px-3" style="border-radius: 10px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border: none; font-size: 12px;">
                                <i class="fi fi-rr-disk mr-1"></i> Simpan Soal
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- REKAP DAFTAR SOAL (KANAN / BAWAH) -->
            <div class="col-lg-7">
                <div class="glass-card">
                    <h6 class="font-weight-bold d-flex align-items-center mb-3" style="color: #0F172A; font-size: 14px;">
                        <i class="fi fi-rr-list text-primary mr-2"></i> Daftar Instrumen Soal Terdaftar
                    </h6>

                    <?php if ($total_soal_saat_ini > 0) :
                        $no_soal = 1;
                        while ($s = mysqli_fetch_assoc($q_soal_list)) :
                    ?>
                            <div class="soal-item-card">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="soal-number-tag"><?= $no_soal++ ?></div>
                                        <div>
                                            <span class="badge font-weight-bold" style="border-radius: 6px; font-size: 9.5px; background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;">
                                                <i class="fi fi-rr-settings-sliders mr-1"></i><?= htmlspecialchars($s['jenis']) ?>
                                            </span>
                                            <?php if ($s['jenis'] === 'Pilihan Ganda') : ?>
                                                <span class="badge font-weight-bold ml-1" style="border-radius: 6px; font-size: 9.5px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">
                                                    <i class="fi fi-rr-key mr-1"></i>KUNCI: <?= htmlspecialchars($s['kunci']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button type="button" onclick='viewSoalDetail(<?= json_encode($s) ?>)' class="btn btn-sm btn-light border text-info rounded-circle p-1" style="width: 30px; height: 30px;" title="Lihat Detail & Kunci Jawaban">
                                            <i class="fi fi-rr-eye" style="font-size: 11px;"></i>
                                        </button>
                                        <button type="button" onclick='editSoal(<?= json_encode($s) ?>)' class="btn btn-sm btn-light border text-primary rounded-circle p-1" style="width: 30px; height: 30px;" title="Edit Soal">
                                            <i class="fi fi-rr-edit" style="font-size: 11px;"></i>
                                        </button>
                                        <button type="button" onclick="confirmHapusSoal(<?= $s['id_soal'] ?>)" class="btn btn-sm btn-light border text-danger rounded-circle p-1" style="width: 30px; height: 30px;" title="Hapus Soal">
                                            <i class="fi fi-rr-trash" style="font-size: 11px;"></i>
                                        </button>
                                    </div>
                                </div>

                                <p class="font-weight-medium text-dark my-2" style="font-size: 12.5px; line-height: 1.5; text-align: justify;">
                                    <?= nl2br(htmlspecialchars($s['soal'])) ?>
                                </p>

                                <?php if ($s['jenis'] === 'Pilihan Ganda') : ?>
                                    <div class="row mt-2 text-muted font-weight-medium" style="font-size: 11px;">
                                        <div class="col-md-6 mb-1 <?= $s['kunci'] === 'A' ? 'text-success font-weight-bold' : '' ?>"><b>A.</b> <?= htmlspecialchars($s['pg_a']) ?></div>
                                        <div class="col-md-6 mb-1 <?= $s['kunci'] === 'B' ? 'text-success font-weight-bold' : '' ?>"><b>B.</b> <?= htmlspecialchars($s['pg_b']) ?></div>
                                        <div class="col-md-6 mb-1 <?= $s['kunci'] === 'C' ? 'text-success font-weight-bold' : '' ?>"><b>C.</b> <?= htmlspecialchars($s['pg_c']) ?></div>
                                        <div class="col-md-6 mb-1 <?= $s['kunci'] === 'D' ? 'text-success font-weight-bold' : '' ?>"><b>D.</b> <?= htmlspecialchars($s['pg_d']) ?></div>
                                        <div class="col-md-6 mb-1 <?= $s['kunci'] === 'E' ? 'text-success font-weight-bold' : '' ?>"><b>E.</b> <?= htmlspecialchars($s['pg_e']) ?></div>
                                    </div>
                                <?php else : ?>
                                    <div class="mt-2 p-2 bg-light rounded-lg text-muted small border" style="font-size: 11px;">
                                        <b class="text-dark d-block mb-1"><i class="fi fi-rr-key text-primary mr-1"></i> Kunci Jawaban Acuan (Similarity):</b>
                                        <span class="text-dark font-weight-semibold"><?= nl2br(htmlspecialchars($s['kunci'])) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php
                        endwhile;
                    else :
                        ?>
                        <div class="text-center py-5">
                            <i class="fi fi-rr-document-signed text-muted" style="font-size: 40px; opacity: 0.3;"></i>
                            <h6 class="font-weight-bold text-dark mt-2 mb-1" style="font-size: 13px;">Bank Soal Masih Kosong</h6>
                            <p class="text-muted small mb-0" style="font-size: 11px;">Gunakan formulir di sebelah kiri atau tombol import di atas.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL VIEW DETAIL SOAL & KUNCI JAWABAN -->
    <div class="modal fade" id="modalViewSoal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title font-weight-bold" style="color: #0F172A; font-size: 15px;">
                        <i class="fi fi-rr-eye text-primary mr-2"></i>Detail Instrumen Soal
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3 d-flex align-items-center gap-2">
                        <span class="badge badge-primary font-weight-bold" id="view_jenis_soal" style="border-radius: 6px; font-size: 10px;">-</span>
                    </div>
                    <h6 class="font-weight-bold text-dark mb-3" style="line-height: 1.5; font-size: 13px;" id="view_teks_soal">-</h6>

                    <div id="view_box_pg" style="display: none;">
                        <hr>
                        <label class="font-weight-bold small text-muted mb-2"><i class="fi fi-rr-list mr-1"></i>Opsi Jawaban & Kunci Benar:</label>
                        <div class="p-3 bg-light rounded-lg" style="font-size: 12px;">
                            <p class="mb-2" id="v_pg_a"><b>A.</b> <span>-</span></p>
                            <p class="mb-2" id="v_pg_b"><b>B.</b> <span>-</span></p>
                            <p class="mb-2" id="v_pg_c"><b>C.</b> <span>-</span></p>
                            <p class="mb-2" id="v_pg_d"><b>D.</b> <span>-</span></p>
                            <p class="mb-0" id="v_pg_e"><b>E.</b> <span>-</span></p>
                        </div>
                    </div>

                    <div id="view_box_essai" style="display: none;">
                        <hr>
                        <label class="font-weight-bold small text-muted mb-1"><i class="fi fi-rr-key text-primary mr-1"></i> Kunci Jawaban Acuan (Similarity):</label>
                        <div class="p-3 bg-light rounded-lg border text-dark font-weight-bold" style="font-size: 12px;" id="v_kunci_essai">
                            -
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4">
                    <button type="button" class="btn btn-light font-weight-semibold px-4" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL IMPORT SOAL (DENGAN TEMPLATE CSV) -->
    <div class="modal fade" id="modalImportSoal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title font-weight-bold" style="color: #0F172A; font-size: 15px;">
                        <i class="fi fi-rr-file-import text-success mr-2"></i>Import Soal CSV / Excel
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="input_soal.php?id=<?= $id_ujian_fix ?>" method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <label class="font-weight-bold small text-muted mb-2"><i class="fi fi-rr-download mr-1 text-primary"></i>1. Download Template Sesuai Jenis Soal</label>
                        <div class="row mb-3">
                            <div class="col-6">
                                <a href="download_template_pg.php" class="btn btn-outline-primary btn-block btn-download-tpl">
                                    <i class="fi fi-rr-download"></i> Template PG
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="download_template_essai.php" class="btn btn-outline-info btn-block btn-download-tpl">
                                    <i class="fi fi-rr-download"></i> Template Essai
                                </a>
                            </div>
                        </div>

                        <hr class="my-3">

                        <label class="font-weight-bold small text-muted mb-2"><i class="fi fi-rr-settings-sliders mr-1 text-primary"></i>2. Pilih Jenis Soal yang Akan Diimpor</label>
                        <div class="form-group mb-3">
                            <select name="jenis_import" class="form-control-luxury w-100" required>
                                <option value="Pilihan Ganda">Pilihan Ganda</option>
                                <option value="Essai">Essai</option>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <label class="font-weight-bold small text-muted mb-1"><i class="fi fi-rr-document mr-1 text-primary"></i>3. Pilih File Import (.CSV)</label>
                            <input type="file" name="file_import" class="form-control-file p-2 border rounded-lg w-100" accept=".csv" required style="font-size: 11.5px;">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 px-4">
                        <button type="button" class="btn btn-light font-weight-semibold px-3" style="border-radius: 10px; font-size: 12px;" data-dismiss="modal">Batal</button>
                        <button type="submit" name="btn_import_soal" class="btn btn-success font-weight-semibold px-4" style="border-radius: 10px; font-size: 12px; background: linear-gradient(135deg, #10B981, #059669); border: none;">
                            <i class="fi fi-rr-check mr-1"></i> Import Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- F. BOTTOM NAV MOBILE WARNA WARNI (BERANDA, PRESENSI, JADWAL, PESAN, PROFIL) -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="beranda">
            <i class="fi fi-rr-home"></i>
            <span>Beranda</span>
        </a>
        <a href="presensi.php" class="nav-item-mobile <?= ($current_page == 'presensi.php') ? 'active' : ''; ?>" data-nav="presensi">
            <i class="fi fi-rr-calendar-check"></i>
            <span>Presensi</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <i class="fi fi-rr-calendar"></i>
            <span>Jadwal</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <i class="fi fi-rr-comment-alt"></i>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <i class="fi fi-rr-user"></i>
            <span>Profil</span>
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function toggleJenisSoal() {
            var jenis = $('#jenis_soal').val();
            if (jenis === 'Essai') {
                $('#section_pg').hide();
                $('#section_essai').show();
                $('#section_pg input, #section_pg select').prop('required', false);
                $('#kunci_jawaban_essai').prop('required', true);
            } else {
                $('#section_pg').show();
                $('#section_essai').hide();
                $('#section_pg input, #section_pg select').prop('required', true);
                $('#kunci_jawaban_essai').prop('required', false);
            }
        }

        function editSoal(data) {
            $('#id_soal').val(data.id_soal);
            $('#jenis_soal').val(data.jenis);
            toggleJenisSoal();

            $('#input_soal').val(data.soal);
            if (data.jenis === 'Pilihan Ganda') {
                $('#pg_a').val(data.pg_a);
                $('#pg_b').val(data.pg_b);
                $('#pg_c').val(data.pg_c);
                $('#pg_d').val(data.pg_d);
                $('#pg_e').val(data.pg_e);
                $('#kunci_jawaban_pg').val(data.kunci);
                $('#kunci_jawaban_essai').val('');
            } else {
                $('#pg_a, #pg_b, #pg_c, #pg_d, #pg_e, #kunci_jawaban_pg').val('');
                $('#kunci_jawaban_essai').val(data.kunci);
            }

            $('html, body').animate({
                scrollTop: 0
            }, 'slow');
        }

        function viewSoalDetail(data) {
            $('#view_jenis_soal').text(data.jenis);
            $('#view_teks_soal').text(data.soal);

            if (data.jenis === 'Pilihan Ganda') {
                $('#view_box_pg').show();
                $('#view_box_essai').hide();

                $('#v_pg_a span').text(data.pg_a).parent().removeClass('text-success font-weight-bold');
                $('#v_pg_b span').text(data.pg_b).parent().removeClass('text-success font-weight-bold');
                $('#v_pg_c span').text(data.pg_c).parent().removeClass('text-success font-weight-bold');
                $('#v_pg_d span').text(data.pg_d).parent().removeClass('text-success font-weight-bold');
                $('#v_pg_e span').text(data.pg_e).parent().removeClass('text-success font-weight-bold');

                if (data.kunci === 'A') $('#v_pg_a span').parent().addClass('text-success font-weight-bold');
                if (data.kunci === 'B') $('#v_pg_b span').parent().addClass('text-success font-weight-bold');
                if (data.kunci === 'C') $('#v_pg_c span').parent().addClass('text-success font-weight-bold');
                if (data.kunci === 'D') $('#v_pg_d span').parent().addClass('text-success font-weight-bold');
                if (data.kunci === 'E') $('#v_pg_e span').parent().addClass('text-success font-weight-bold');
            } else {
                $('#view_box_pg').hide();
                $('#view_box_essai').show();
                $('#v_kunci_essai').text(data.kunci);
            }

            $('#modalViewSoal').modal('show');
        }

        function resetForm() {
            $('#id_soal').val(0);
            $('#formSoal')[0].reset();
            toggleJenisSoal();
        }

        function confirmHapusSoal(idSoal) {
            Swal.fire({
                title: 'Hapus Soal Ini?',
                text: "Soal akan dihapus secara permanen dari instrumen ujian.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `input_soal.php?id=<?= $id_ujian_fix ?>&hapus_soal=${idSoal}`;
                }
            });
        }

        $(document).ready(function() {
            toggleJenisSoal();

            <?php if (isset($_SESSION['sukses'])): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '<?= $_SESSION['sukses'] ?>',
                    borderRadius: '16px',
                    confirmButtonColor: '#2563EB'
                });
            <?php unset($_SESSION['sukses']);
            endif; ?>

            <?php if (isset($_SESSION['gagal'])): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: '<?= $_SESSION['gagal'] ?>',
                    borderRadius: '16px',
                    confirmButtonColor: '#E11D48'
                });
            <?php unset($_SESSION['gagal']);
            endif; ?>
        });
    </script>
</body>

</html>