<?php
session_start();
require_once '../../includes/config.php';
include '../../includes/header.php';
include '../../includes/sidebar.php';

/** @var mysqli $conn */

// 1. Ambil data guru untuk dropdown SweetAlert
$guru_query = mysqli_query($conn, "SELECT id, nama FROM guru ORDER BY nama ASC");
$list_guru = array();
if ($guru_query) {
    while ($g = mysqli_fetch_assoc($guru_query)) {
        $list_guru[$g['nama']] = $g['nama'];
    }
}
$json_guru = json_encode($list_guru);

// 2. Ambil level kelas dari URL
$level = isset($_GET['level']) ? mysqli_real_escape_string($conn, $_GET['level']) : 'X';
$query_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE nama_kelas LIKE '$level %' ORDER BY nama_kelas ASC");
?>

<!-- CDN FLATICON UICONS & ANIMATE CSS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<!-- PANGGIL FILE CSS UTAMA AGAR BADGE IKON & TABEL SAMA PERSIS -->
<link rel="stylesheet" href="../../assets/css/luxury-table.css">

<style>
    :root {
        --primary: #2563EB;
        --primary-dark: #1D4ED8;
        --cyan: #0891B2;
        --secondary: #3B82F6;
        --dark: #1E3A8A;
        --light-bg: #F4F7FE;
        --border-color: #DBEAFE;
        --success: #10B981;
    }

    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .main-content {
        background: var(--light-bg);
        min-height: 100vh;
        padding: 30px 25px;
        animation: slideUpFade 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%) !important;
        color: #FFFFFF !important;
    }

    /* Card Styling */
    .class-group-card {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 28px 30px;
        margin-bottom: 28px;
        border: 1px solid var(--border-color);
        box-shadow: 0 8px 24px rgba(37, 99, 235, 0.05);
        position: relative;
        overflow: hidden;
    }

    /* Wali Box */
    .wali-box {
        background: #F8FAFC;
        padding: 10px 16px;
        border-radius: 18px;
        border: 1px solid var(--border-color);
        display: inline-flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.04);
    }

    /* Foto Avatar Siswa */
    .avatar-mewah-img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2);
    }

    .table-siswa thead th {
        color: var(--dark);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border: none;
    }

    .badge-translucent {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .badge-trans-green {
        background-color: rgba(16, 185, 129, 0.1);
        color: #047857;
        border-color: rgba(16, 185, 129, 0.2);
    }

    .badge-trans-blue {
        background-color: rgba(59, 130, 246, 0.1);
        color: #1D4ED8;
        border-color: rgba(59, 130, 246, 0.2);
    }
</style>

<div class="main-content">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <span class="badge badge-pill bg-white mb-2 shadow-sm px-3 py-2 font-weight-bold d-inline-flex align-items-center" style="color: #1E3A8A; border: 1px solid #DBEAFE;">
                <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-calendar"></i></span> T.A 2025/2026
            </span>
            <h2 class="font-weight-bold d-flex align-items-center m-0" style="color: var(--dark); font-size: 24px; letter-spacing: -0.5px;">
                <span class="icon-badge badge-grad-cyan mr-2" style="width: 34px; height: 34px; font-size: 15px;"><i class="fi fi-rr-apps"></i></span>
                Rombongan Belajar <span class="ml-2" style="color: var(--primary);">Kelas <?= htmlspecialchars($level) ?></span>
            </h2>
            <p class="small d-flex align-items-center mt-1 mb-0" style="color: #3B82F6; font-weight: 600; font-size: 11px;">
                <span class="icon-badge icon-badge-sm badge-grad-green mr-2" style="width: 16px; height: 16px; font-size: 9px;"><i class="fi fi-rr-check"></i></span> Kelola data siswa terintegrasi dengan Multi-UID Scanner.
            </p>
        </div>
        <a href="data_siswa.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-primary d-inline-flex align-items-center mt-2 mt-md-0" style="height: 36px; font-size: 12px; border: 1px solid #DBEAFE; text-decoration: none; background: #FFFFFF;">
            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
        </a>
    </div>

    <?php while ($kelas = mysqli_fetch_array($query_kelas)) :
        $id_kelas = $kelas['id_kelas'];
        $nama_kelas = $kelas['nama_kelas'];
        $wali = ($kelas['wali_kelas'] != '') ? $kelas['wali_kelas'] : 'Belum Ditentukan';

        // FILTER HANYA SISWA AKTIF (BUKAN ALUMNI) UNTUK HITUNGAN TOTAL
        $q_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = '$id_kelas' AND status = 'aktif' AND status != 'alumni'");
        $total_siswa = mysqli_fetch_assoc($q_count)['total'] ?? 0;
    ?>
        <div class="class-group-card animate__animated animate__fadeInUp">
            <div class="row align-items-center mb-4">
                <div class="col-md-12 d-flex flex-column flex-md-row justify-content-between align-items-md-end">
                    <div>
                        <div class="d-flex align-items-center mb-3">
                            <span class="icon-badge badge-grad-blue mr-3" style="width: 42px; height: 42px; font-size: 18px; border-radius: 13px;"><i class="fi fi-rr-building"></i></span>
                            <h3 class="font-weight-bold m-0" style="color: var(--dark); font-size: 22px;"><?= htmlspecialchars($nama_kelas) ?></h3>
                        </div>

                        <div class="wali-box">
                            <span class="icon-badge badge-grad-orange" style="width: 32px; height: 32px; font-size: 14px;"><i class="fi fi-rr-shield-check"></i></span>
                            <div>
                                <small class="d-block font-weight-bold" style="font-size: 9px; letter-spacing: 0.5px; color: #3B82F6;">WALI KELAS</small>
                                <span class="font-weight-bold" style="color: var(--dark); font-size: 13px;"><?= htmlspecialchars($wali) ?></span>
                            </div>
                            <button onclick="editWali(<?= $id_kelas ?>, '<?= addslashes(htmlspecialchars($nama_kelas)) ?>', '<?= addslashes(htmlspecialchars($wali)) ?>')"
                                class="btn ml-2 rounded-pill px-3 py-1 font-weight-bold shadow-sm d-inline-flex align-items-center"
                                style="background: #EFF6FF; color: var(--primary); font-size: 11px; border: 1px solid #BFDBFE;">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 15px; height: 15px; font-size: 8px;"><i class="fi fi-rr-edit"></i></span> Atur Guru
                            </button>
                        </div>
                    </div>

                    <div class="text-md-right mt-3 mt-md-0">
                        <h1 class="font-weight-bold m-0" style="color: #2563EB; opacity: 0.18; font-size: 46px; line-height: 1;"><?= number_format($total_siswa) ?></h1>
                        <p class="font-weight-bold small m-0" style="font-size: 10px; color: #3B82F6; letter-spacing: 0.4px;">PESERTA DIDIK AKTIF</p>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-luxury align-middle mb-0 table-siswa" style="font-size: 12px;">
                    <thead>
                        <tr class="uppercase" style="background: #F8FAFC; color: #1E3A8A; letter-spacing: 0.5px;">
                            <th width="42%" class="border-0 py-3 pl-3">
                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1"><i class="fi fi-rr-user"></i></span> Info Siswa
                            </th>
                            <th width="28%" class="border-0 py-3">
                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1"><i class="fi fi-rr-key"></i></span> NIS & NISN
                            </th>
                            <th width="16%" class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-orange mr-1"><i class="fi fi-rr-shield-check"></i></span> Status
                            </th>
                            <th width="14%" class="border-0 py-3 text-center">
                                <span class="icon-badge icon-badge-sm badge-grad-red mr-1"><i class="fi fi-rr-settings-sliders"></i></span> Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody style="color: #1E3A8A; font-weight: 500;">
                        <?php
                        // QUERY HANYA MENAMPILKAN SISWA AKTIF & BUKAN ALUMNI
                        $siswa_query = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas = '$id_kelas' AND status = 'aktif' AND status != 'alumni' ORDER BY nama ASC");

                        if (mysqli_num_rows($siswa_query) > 0) :
                            while ($s = mysqli_fetch_array($siswa_query)) :
                                $id_siswa = $s['id'];
                                $jk       = $s['jenis_kelamin'] ?? 'L';

                                // LOGIKA CEK FOTO SISWA
                                $nama_foto = $s['foto'] ?? '';
                                $path_foto = "../../assets/img/siswa/" . $nama_foto;

                                if (!empty($nama_foto) && file_exists($path_foto)) {
                                    $img_src = $path_foto;
                                } else {
                                    $img_src = "https://ui-avatars.com/api/?name=" . urlencode($s['nama']) . "&background=2563EB&color=fff&bold=true";
                                }
                        ?>
                                <tr>
                                    <td class="py-3 pl-3">
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $img_src ?>" class="avatar-mewah-img mr-3" alt="Foto Siswa">
                                            <div>
                                                <p class="m-0 font-weight-bold" style="font-size: 12px; color: #1E3A8A;">
                                                    <?= htmlspecialchars($s['nama']) ?>
                                                    <span class="badge badge-pill <?= $jk == 'P' ? 'badge-light text-danger' : 'badge-light text-primary' ?> ml-1" style="font-size: 9px;">
                                                        <?= $jk == 'P' ? 'P' : 'L' ?>
                                                    </span>
                                                </p>
                                                <div class="d-flex flex-wrap mt-1" style="gap: 6px;">
                                                    <?php
                                                    $ekskul_query = mysqli_query($conn, "SELECT e.nama_ekskul 
                                                                                        FROM siswa_ekskul se 
                                                                                        JOIN ekskul e ON se.id_ekskul = e.id_ekskul 
                                                                                        WHERE se.id_siswa = '$id_siswa'");
                                                    if (mysqli_num_rows($ekskul_query) > 0) {
                                                        while ($e = mysqli_fetch_assoc($ekskul_query)) {
                                                            echo '<small style="color: #059669; font-size: 9px; font-weight: 700;" class="d-inline-flex align-items-center"><span class="icon-badge icon-badge-sm badge-grad-orange mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-trophy"></i></span>' . strtoupper(htmlspecialchars($e['nama_ekskul'])) . '</small>';
                                                        }
                                                    } else {
                                                        echo '<small style="font-size: 10px; color: #3B82F6;">Reguler</small>';
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="d-flex flex-column" style="gap: 3px;">
                                            <small class="font-weight-bold d-inline-flex align-items-center" style="font-size: 10.5px; color: #3B82F6;">
                                                <span class="icon-badge icon-badge-sm badge-grad-blue mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-key"></i></span> NIS: <?= htmlspecialchars($s['nis']) ?>
                                            </small>
                                            <small class="font-weight-bold d-inline-flex align-items-center" style="font-size: 10.5px; color: #0E7490;">
                                                <span class="icon-badge icon-badge-sm badge-grad-cyan mr-1" style="width: 14px; height: 14px; font-size: 8px;"><i class="fi fi-rr-id-card-clip-alt"></i></span> NISN: <?= !empty($s['nisn']) ? htmlspecialchars($s['nisn']) : '-' ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge-translucent badge-trans-green">
                                            <span class="icon-badge icon-badge-sm badge-grad-green" style="width: 16px; height: 16px; font-size: 9px;">
                                                <i class="fi fi-rr-check-circle"></i>
                                            </span>
                                            AKTIF
                                        </span>
                                    </td>
                                    <td class="py-3 text-center">
                                        <a href="profil_siswa.php?id=<?= $id_siswa ?>" class="btn-circle-action badge-grad-green" title="Lihat Profil">
                                            <i class="fi fi-rr-eye" style="font-size: 11px;"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php
                            endwhile;
                        else:
                            ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 small" style="color: #3B82F6;">
                                    <i class="fi fi-rr-info mr-1"></i> Belum ada data siswa aktif di kelas ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function editWali(idKelas, namaKelas, waliSekarang) {
        const optionsGuru = <?= $json_guru ?>;
        Swal.fire({
            title: '<h4 class="font-weight-bold" style="color: #1E3A8A;">Assign Wali Kelas</h4>',
            html: `<p style="color: #64748B; font-size: 13px;">Tentukan tenaga pendidik untuk rombel <b style="color: #1E3A8A;">${namaKelas}</b></p>`,
            input: 'select',
            inputOptions: optionsGuru,
            inputValue: waliSekarang,
            inputPlaceholder: '-- Pilih Tenaga Pendidik --',
            showCancelButton: true,
            confirmButtonText: '<i class="fi fi-rr-check mr-1"></i> Verifikasi',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#2563EB',
            cancelButtonColor: '#EF4444'
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                window.location.href = `update_wali.php?id_kelas=${idKelas}&nama_guru=${encodeURIComponent(result.value)}&level=<?= urlencode($level) ?>`;
            }
        });
    }
</script>

<?php include '../../includes/footer.php'; ?>