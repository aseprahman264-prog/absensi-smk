<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. AMBIL DATA SETTING SEKOLAH (JIKA DIBUTUHKAN)
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = $query_set ? mysqli_fetch_array($query_set) : null;

// Cek kolom JP bawaan di tabel mapel (jumlah_jp / jp)
$cols_m_check = [];
$q_cmc = mysqli_query($conn, "SHOW COLUMNS FROM mapel");
if ($q_cmc) {
    while ($cmc = mysqli_fetch_assoc($q_cmc)) {
        $cols_m_check[] = $cmc['Field'];
    }
}
$col_jp_m = in_array('jumlah_jp', $cols_m_check) ? "COALESCE(m.jumlah_jp, 0)" : (in_array('jp', $cols_m_check) ? "COALESCE(m.jp, 0)" : "0");

// 3. PANGGIL TAMPILAN HEADER & SIDEBAR
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<style>
    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 30px;
    }

    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.14);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    .icon-badge-xs {
        width: 16px;
        height: 16px;
        border-radius: 4px;
        font-size: 8px;
    }

    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        color: white !important;
    }

    .badge-grad-red {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        border: 1px solid #DBEAFE;
        box-shadow: 0 10px 30px rgba(37, 99, 235, 0.04);
        margin-bottom: 20px;
    }

    .mapel-grid-system {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .check-bestie input {
        display: none;
    }

    .check-box-horizontal {
        background: #F8FAFC;
        border: 1.5px solid #BFDBFE;
        border-radius: 14px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s ease;
        cursor: pointer;
        min-height: 46px;
    }

    .check-bestie input:checked~.check-box-horizontal {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
        border-color: #10B981 !important;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important;
    }

    .check-bestie input:checked~.check-box-horizontal span,
    .check-bestie input:checked~.check-box-horizontal i,
    .check-bestie input:checked~.check-box-horizontal small {
        color: white !important;
    }

    .check-bestie input:checked~.check-box-horizontal .badge-code {
        background: rgba(255, 255, 255, 0.25) !important;
        color: white !important;
    }

    .blue-card-lux .check-bestie input:checked~.check-box-horizontal {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
        border-color: #10B981 !important;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.4) !important;
    }

    .blue-card-lux .check-bestie input:checked~.check-box-horizontal span {
        color: white !important;
    }

    .blue-card-lux .check-bestie input:checked~.check-box-horizontal .icon-badge {
        background: rgba(255, 255, 255, 0.25) !important;
        box-shadow: none !important;
    }

    .input-fancy {
        width: 100%;
        border-radius: 14px;
        border: 1.5px solid #BFDBFE;
        padding: 10px 16px;
        font-weight: 600;
        transition: all 0.3s ease;
        font-size: 13px;
        color: #1E3A8A;
        background: #F8FAFC;
    }

    .input-fancy:focus {
        border-color: #10B981;
        outline: none;
        background: #FFFFFF;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.12);
    }

    .label-fancy {
        font-weight: 700;
        font-size: 11px;
        color: #3B82F6;
        text-transform: uppercase;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
        letter-spacing: 0.5px;
    }

    .gender-radio-group {
        display: flex;
        gap: 10px;
    }

    .gender-option {
        flex: 1;
        cursor: pointer;
        margin: 0;
    }

    .gender-option input {
        display: none;
    }

    .gender-box {
        background: #F8FAFC;
        border: 1.5px solid #BFDBFE;
        border-radius: 14px;
        padding: 8px 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 700;
        color: #1E3A8A;
        transition: all 0.3s ease;
        height: 42px;
    }

    .gender-option input:checked+.gender-box-l {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        border-color: #3B82F6;
        color: white;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
    }

    .gender-option input:checked+.gender-box-p {
        background: linear-gradient(135deg, #EC4899 0%, #DB2777 100%);
        border-color: #EC4899;
        color: white;
        box-shadow: 0 4px 12px rgba(236, 72, 153, 0.25);
    }

    .btn-save-guru-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
        border: none;
        border-radius: 50px;
        padding: 12px 24px;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.5px;
        width: 100%;
        margin-top: 10px;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
    }

    .btn-save-guru-green:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.45);
        filter: brightness(1.05);
    }

    .badge-code {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        color: white;
        padding: 3px 8px;
        border-radius: 8px;
        font-size: 10px;
        font-weight: 800;
        transition: all 0.3s ease;
    }

    .blue-card-lux {
        background: linear-gradient(135deg, #1E3A8A 0%, #0284C7 100%);
        border-radius: 24px;
        padding: 25px;
        color: white;
        box-shadow: 0 10px 30px rgba(30, 58, 138, 0.18);
        margin-bottom: 20px;
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1E3A8A; font-size: 18px;">
                <span class="icon-badge badge-grad-green mr-2"><i class="fi fi-rr-user-add"></i></span> Tambah Guru Baru
            </h4>
            <p class="m-0 small d-flex align-items-center mt-1" style="font-size: 11px; color: #3B82F6; font-weight: 600;">
                Registrasi data pendidik, penugasan mata pelajaran, dan konfigurasi payroll
            </p>
        </div>
        <a href="data_guru.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-primary d-flex align-items-center" style="height: 38px; font-size: 12px; border: 1px solid #DBEAFE; text-decoration: none;">
            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
        </a>
    </div>

    <form action="proses_guru.php" method="POST" enctype="multipart/form-data">
        <div class="row">
            <div class="col-lg-8 mb-3 mb-lg-0">
                <div class="elite-card reveal">
                    <div class="d-flex align-items-center mb-4">
                        <span class="icon-badge badge-grad-blue mr-2" style="width: 32px; height: 32px; font-size: 14px; border-radius: 10px;">
                            <i class="fi fi-rr-id-badge"></i>
                        </span>
                        <h6 class="font-weight-bold m-0" style="color: #1E3A8A; font-size: 14px;">Informasi Akun Utama</h6>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-blue"><i class="fi fi-rr-key"></i></span> NIP / NUPTK
                            </label>
                            <input type="text" name="nip" class="input-fancy" placeholder="Masukkan NIP" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-cyan"><i class="fi fi-rr-user"></i></span> Nama Lengkap & Gelar
                            </label>
                            <input type="text" name="nama" id="input_nama" class="input-fancy" placeholder="Contoh: Budi, S.Pd" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-cyan"><i class="fi fi-rr-venus-mars"></i></span> Jenis Kelamin
                            </label>
                            <div class="gender-radio-group">
                                <label class="gender-option">
                                    <input type="radio" name="jenis_kelamin" value="L" checked>
                                    <div class="gender-box gender-box-l">
                                        <i class="fi fi-rr-mars"></i> Laki-laki (L)
                                    </div>
                                </label>
                                <label class="gender-option">
                                    <input type="radio" name="jenis_kelamin" value="P">
                                    <div class="gender-box gender-box-p">
                                        <i class="fi fi-rr-venus"></i> Perempuan (P)
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-cyan"><i class="fi fi-rr-at"></i></span> Username
                            </label>
                            <input type="text" name="username" class="input-fancy" placeholder="username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-orange"><i class="fi fi-rr-envelope"></i></span> Email
                            </label>
                            <input type="email" name="email" class="input-fancy" placeholder="email@sekolah.id" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-red"><i class="fi fi-rr-lock"></i></span> Password
                            </label>
                            <input type="password" name="password" class="input-fancy" placeholder="••••••" required>
                        </div>
                    </div>
                </div>

                <div class="elite-card reveal">
                    <div class="d-flex align-items-center mb-4">
                        <span class="icon-badge badge-grad-cyan mr-2" style="width: 32px; height: 32px; font-size: 14px; border-radius: 10px;">
                            <i class="fi fi-rr-book-alt"></i>
                        </span>
                        <h6 class="font-weight-bold m-0" style="color: #1E3A8A; font-size: 14px;">Penugasan Mata Pelajaran</h6>
                    </div>

                    <div class="mapel-grid-system">
                        <?php
                        $q_mapel = mysqli_query($conn, "SELECT m.id,
                                                               m.kode_mapel, 
                                                               m.nama_mapel,
                                                               $col_jp_m AS jp_bawaan,
                                                               COALESCE(jdw.total_jp, 0) AS jp_jadwal
                                                        FROM mapel m
                                                        LEFT JOIN (
                                                            SELECT id_mapel, SUM(jumlah_jp) AS total_jp
                                                            FROM jadwal
                                                            WHERE COALESCE(jenis, 'pelajaran') = 'pelajaran'
                                                            GROUP BY id_mapel
                                                        ) jdw ON jdw.id_mapel = m.id
                                                        ORDER BY m.nama_mapel ASC");
                        if ($q_mapel && mysqli_num_rows($q_mapel) > 0):
                            while ($m = mysqli_fetch_assoc($q_mapel)):
                                $jp_item = ((int)$m['jp_jadwal'] > 0) ? (int)$m['jp_jadwal'] : (int)$m['jp_bawaan'];
                        ?>
                                <label class="check-bestie m-0">
                                    <input type="checkbox" name="mapel[]" value="<?= $m['id'] ?>" data-jp="<?= $jp_item ?>" class="mapel-checkbox">
                                    <div class="check-box-horizontal shadow-sm">
                                        <div class="badge-code"><?= htmlspecialchars($m['kode_mapel'] ?: '-') ?></div>
                                        <div class="d-flex flex-column" style="line-height: 1.2;">
                                            <span class="font-weight-bold" style="font-size: 11px; color: #1E3A8A;"><?= htmlspecialchars($m['nama_mapel']) ?></span>
                                            <small class="d-flex align-items-center mt-1" style="font-size: 9px; gap: 3px; color: #3B82F6; font-weight: 600;">
                                                <i class="fi fi-rr-time-fast" style="font-size: 10px;"></i> <?= $jp_item ?> JP
                                            </small>
                                        </div>
                                    </div>
                                </label>
                        <?php
                            endwhile;
                        else:
                            echo "<small style='color: #3B82F6;'>Belum ada data mata pelajaran.</small>";
                        endif;
                        ?>
                    </div>
                </div>

                <div class="elite-card reveal">
                    <div class="d-flex align-items-center mb-4">
                        <span class="icon-badge badge-grad-green mr-2" style="width: 32px; height: 32px; font-size: 14px; border-radius: 10px;">
                            <i class="fi fi-rr-wallet"></i>
                        </span>
                        <h6 class="font-weight-bold m-0" style="color: #1E3A8A; font-size: 14px;">Konfigurasi Payroll & Beban Kerja</h6>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-orange"><i class="fi fi-rr-clock"></i></span> Total JP
                            </label>
                            <input type="number" name="total_jp" id="total_jp_input" class="input-fancy" value="0" style="background-color: #EFF6FF; border-color: #93C5FD; color: #1D4ED8; font-weight: 800;">
                            <small class="d-block mt-1" style="font-size: 9.5px; color: #3B82F6; font-weight: 600;">
                                <i class="fi fi-rr-calendar mr-1"></i>Otomatis dari mapel / input manual
                            </small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-green"><i class="fi fi-rr-car"></i></span> Uang Transport
                            </label>
                            <input type="number" name="transport" class="input-fancy" placeholder="Rp 0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="label-fancy">
                                <span class="icon-badge icon-badge-xs badge-grad-cyan"><i class="fi fi-rr-coins"></i></span> Tunjangan Jabatan
                            </label>
                            <input type="number" name="tunjangan_jabatan" class="input-fancy" placeholder="Rp 0">
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN -->
            <div class="col-lg-4">
                <div class="elite-card text-center p-4 reveal">
                    <div class="position-relative d-inline-block">
                        <img id="preview_img" src="https://ui-avatars.com/api/?name=G&background=EFF6FF&color=1D4ED8&size=128" class="rounded-circle shadow-sm" style="width: 90px; height: 90px; border: 3px solid white; object-fit: cover;">
                        <label for="fotoInput" class="position-absolute p-0" style="bottom: 0; right: 0; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid white; background: linear-gradient(135deg, #10B981 0%, #059669 100%); box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25);">
                            <i class="fi fi-rr-camera" style="font-size: 13px; color: white;"></i>
                        </label>
                    </div>
                    <input type="file" name="foto" id="fotoInput" class="d-none" accept="image/*">
                    <h6 id="preview_nama" class="mt-3 font-weight-bold mb-0" style="font-size: 14px; color: #1E3A8A;">Nama Guru</h6>
                    <p id="preview_jabatan" class="font-weight-bold text-uppercase mb-0 mt-1" style="font-size: 10px; color: #10B981;">PILIH JABATAN</p>
                </div>

                <div class="blue-card-lux reveal">
                    <div class="d-flex align-items-center mb-3">
                        <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-star"></i></span>
                        <h6 class="font-weight-bold m-0 text-uppercase" style="font-size: 11px; letter-spacing: 0.5px; color: rgba(255,255,255,0.9);">STRUKTUR JABATAN (BISA > 1)</h6>
                    </div>

                    <div class="jabatan-list mb-3" style="display: grid; gap: 8px;">
                        <?php
                        $q_jab = mysqli_query($conn, "SELECT * FROM master_jabatan ORDER BY nama_jabatan ASC");
                        if ($q_jab && mysqli_num_rows($q_jab) > 0):
                            while ($j = mysqli_fetch_assoc($q_jab)):
                        ?>
                                <label class="check-bestie m-0">
                                    <input type="checkbox" name="jabatan[]" value="<?= $j['id_jabatan'] ?>" data-nama="<?= $j['nama_jabatan'] ?>" class="jabatan-checkbox">
                                    <div class="check-box-horizontal d-flex justify-content-between align-items-center" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.18); min-height: 40px; padding: 6px 12px; border-radius: 12px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="icon-badge icon-badge-sm badge-grad-green mr-2" style="width: 22px; height: 22px; font-size: 10px;">
                                                <i class="fi fi-rr-briefcase"></i>
                                            </div>
                                            <span style="color: rgba(255,255,255,0.9); font-size: 11px; font-weight: 700;"><?= htmlspecialchars($j['nama_jabatan']) ?></span>
                                        </div>
                                    </div>
                                </label>
                        <?php
                            endwhile;
                        else:
                            echo "<small class='text-white-50'>Belum ada master jabatan.</small>";
                        endif;
                        ?>
                    </div>

                    <div class="mb-3">
                        <label class="label-fancy text-white-50" style="font-size: 10px;">
                            <span class="icon-badge icon-badge-xs badge-grad-blue"><i class="fi fi-rr-credit-card"></i></span> RFID UID
                        </label>
                        <input type="text" name="uid_rfid" class="input-fancy text-white" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); height: 38px; font-size: 11px;" placeholder="Scan Kartu RFID...">
                    </div>
                    <div class="mb-3">
                        <label class="label-fancy text-white-50" style="font-size: 10px;">
                            <span class="icon-badge icon-badge-xs badge-grad-cyan"><i class="fi fi-rr-qrcode"></i></span> QR Code
                        </label>
                        <input type="text" name="uid_qr" class="input-fancy text-white" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); height: 38px; font-size: 11px;" placeholder="Scan Kode QR...">
                    </div>
                    <div class="mb-0">
                        <label class="label-fancy text-white-50" style="font-size: 10px;">
                            <span class="icon-badge icon-badge-xs badge-grad-green"><i class="fi fi-rr-shield-check"></i></span> Status Pendidik
                        </label>
                        <select name="status" class="input-fancy text-white" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); height: 38px; font-size: 11px;">
                            <option value="aktif" style="color: #1E3A8A;">Aktif</option>
                            <option value="non-aktif" style="color: #1E3A8A;">Non-Aktif</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn-save-guru-green reveal">
                    <span class="icon-badge icon-badge-sm badge-grad-green" style="box-shadow:none; background: rgba(255,255,255,0.25);"><i class="fi fi-rr-disk"></i></span>
                    SIMPAN GURU BARU
                </button>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll('.reveal').forEach((el, i) => {
            setTimeout(() => {
                el.style.transition = 'all 0.6s cubic-bezier(0.2, 1, 0.3, 1)';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, i * 120);
        });
    });

    $(document).ready(function() {
        function updateJabatanPreview() {
            let selected = [];
            $('.jabatan-checkbox:checked').each(function() {
                selected.push($(this).data('nama'));
            });
            $('#preview_jabatan').text(selected.length > 0 ? selected.join(' & ').toUpperCase() : "PILIH JABATAN");
        }

        $('#input_nama').on('input', function() {
            $('#preview_nama').text($(this).val() || "Nama Guru");
        });

        $('.jabatan-checkbox').on('change', function() {
            updateJabatanPreview();
        });

        // Otomatis hitung Total JP saat mapel dicentang/dilepas
        $('.mapel-checkbox').on('change', function() {
            let totalJp = 0;
            $('.mapel-checkbox:checked').each(function() {
                totalJp += parseInt($(this).data('jp')) || 0;
            });
            $('#total_jp_input').val(totalJp);
        });

        $("#fotoInput").change(function() {
            if (this.files && this.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#preview_img').attr('src', e.target.result);
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>