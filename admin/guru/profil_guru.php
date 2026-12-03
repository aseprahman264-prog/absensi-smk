<?php
session_start();

// 1. KONEKSI HARUS NOMOR SATU (Naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// 2. PANGGIL TAMPILAN HEADER & SIDEBAR
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';

$nip = isset($_GET['nip']) ? mysqli_real_escape_string($conn, $_GET['nip']) : '';
$bulan_ini = date('m');
$tahun_ini = date('Y');

// --- 1. QUERY DATA GURU ---
$sql = "SELECT g.*, 
        GROUP_CONCAT(DISTINCT j.nama_jabatan SEPARATOR ', ') as daftar_jabatan,
        (SELECT SUM(jumlah_jp) FROM mapel WHERE id_guru = g.nip OR id_guru = g.id) as real_jp
        FROM guru g 
        LEFT JOIN guru_jabatan gj ON g.nip = gj.nip 
        LEFT JOIN master_jabatan j ON gj.id_jabatan = j.id_jabatan 
        WHERE g.nip = '$nip' 
        GROUP BY g.nip";
$res = mysqli_query($conn, $sql);
$data = $res ? mysqli_fetch_assoc($res) : null;

if (!$data) {
    echo "<script>window.location='data_guru.php';</script>";
    exit;
}

$id_guru_pk = $data['id'];

// --- 2. STATISTIK KEHADIRAN ---
$q_stats = mysqli_query($conn, "SELECT 
    COUNT(CASE WHEN status = 'Hadir' THEN 1 END) as total_hadir,
    COUNT(CASE WHEN keterangan = 'Terlambat' THEN 1 END) as total_telat,
    COUNT(CASE WHEN status IN ('Izin', 'Sakit') THEN 1 END) as total_izin
    FROM absensi_guru 
    WHERE nip = '$nip' AND MONTH(tanggal) = '$bulan_ini' AND YEAR(tanggal) = '$tahun_ini'");
$stats = $q_stats ? mysqli_fetch_assoc($q_stats) : null;

$hadir = (isset($stats['total_hadir'])) ? $stats['total_hadir'] : 0;
$telat = (isset($stats['total_telat'])) ? $stats['total_telat'] : 0;
$izin  = (isset($stats['total_izin']))  ? $stats['total_izin']  : 0;
$ratio = ($hadir > 0) ? round(($hadir / 22) * 100) : 0;

// --- 3. BREAKDOWN HONOR ---
$jp_final = (isset($data['real_jp'])) ? $data['real_jp'] : 0;
$honor_mengajar = $jp_final * 15000;
$tunjangan = (isset($data['tunjangan_jabatan'])) ? $data['tunjangan_jabatan'] : 0;
$val_transport = (isset($data['transport'])) ? $data['transport'] : 0;
$transport = $val_transport * $hadir;
$total_gaji = $honor_mengajar + $tunjangan + $transport;
?>

<!-- CDN FLATICON UICONS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<style>
    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 30px;
    }

    /* SYSTEM ICON BADGES */
    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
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

    /* BADGE GRADIENT COLORS */
    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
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

    .badge-grad-purple {
        background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #00C6FF 0%, #0072FF 100%);
        color: white !important;
    }

    /* ELITE CARD SYSTEM */
    .elite-card {
        background: white;
        border-radius: 24px;
        padding: 25px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }

    /* HERO PROFILE BANNER */
    .header-profile-banner {
        background: linear-gradient(135deg, #1B2559 0%, #111C44 100%);
        border-radius: 24px;
        padding: 28px;
        color: white;
        box-shadow: 0 10px 30px rgba(27, 37, 89, 0.15);
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }

    .img-profile-vibrant {
        width: 105px;
        height: 105px;
        border-radius: 22px;
        object-fit: cover;
        border: 4px solid rgba(255, 255, 255, 0.25);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .teacher-name {
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -0.5px;
    }

    .pill-glass {
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.18);
        padding: 6px 12px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* STAT CARDS LUXURY */
    .stat-card-lux {
        background: white;
        border-radius: 20px;
        padding: 18px 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .stat-card-lux:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 35px rgba(0, 0, 0, 0.06);
    }

    /* TABLE MODERN UI */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0 6px;
        width: 100%;
    }

    .table-modern thead th {
        border: none !important;
        color: #A3AED0 !important;
        font-size: 11px !important;
        letter-spacing: 0.5px;
        padding-bottom: 10px !important;
        text-transform: uppercase;
    }

    .table-modern tbody tr {
        background: #F9FAFD;
        transition: all 0.3s ease;
        border-radius: 14px;
    }

    .table-modern tbody tr:hover {
        transform: translateY(-2px);
        background: #FFFFFF;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
    }

    .table-modern td {
        border: none !important;
        padding: 14px 18px !important;
        color: #1B2559;
    }

    .table-modern td:first-child {
        border-radius: 14px 0 0 14px;
    }

    .table-modern td:last-child {
        border-radius: 0 14px 14px 0;
    }

    /* AUTH METHOD BOXES */
    .auth-box {
        border-radius: 18px;
        padding: 18px;
        transition: all 0.3s ease;
        border: 1.5px solid #E0E5F2;
        background: #F9FAFD;
    }

    .auth-box.active-status {
        border-color: #10B981;
        background: rgba(16, 185, 129, 0.05);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.12);
    }

    .badge-status-grad {
        padding: 5px 14px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
    }

    .reveal {
        opacity: 0;
        transform: translateY(30px);
    }
</style>

<div class="main-content">
    <!-- HEADER DAFTAR GURU -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 15px;">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px;">
                <span class="icon-badge badge-grad-purple mr-2"><i class="fi fi-rr-id-badge"></i></span> Profil & Detail Pendidik
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Informasi rincian profil, penugasan mengajar, dan rekapitulasi kehadiran guru
            </p>
        </div>
        <a href="data_guru.php" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 38px; font-size: 12px; border: 1px solid #E0E5F2; text-decoration: none;">
            <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-arrow-left"></i></span> Kembali
        </a>
    </div>

    <!-- BANNER PROFIL UTAMA -->
    <div class="header-profile-banner reveal">
        <div class="row align-items-center">
            <div class="col-md-auto text-center mb-3 mb-md-0">
                <img src="<?php echo (!empty($data['foto'])) ? "../../assets/img/guru/" . $data['foto'] : "https://ui-avatars.com/api/?name=" . urlencode($data['nama']) . "&background=fff&color=1B2559&size=200"; ?>" class="img-profile-vibrant">
            </div>

            <div class="col-md px-md-3">
                <div class="d-flex align-items-center flex-wrap mb-2" style="gap: 10px;">
                    <h2 class="teacher-name m-0 text-white"><?php echo htmlspecialchars($data['nama']); ?></h2>
                    <span class="badge-status-grad badge-grad-green">
                        <i class="fi fi-rr-check-circle mr-1"></i> <?php echo strtoupper(htmlspecialchars($data['status'])); ?>
                    </span>
                </div>

                <div class="d-flex flex-column" style="gap: 8px;">
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        <?php
                        if (!empty($data['daftar_jabatan'])) {
                            $jabatans = explode(', ', $data['daftar_jabatan']);
                            foreach ($jabatans as $jb): ?>
                                <span class="pill-glass" style="background: rgba(122, 82, 244, 0.3);">
                                    <i class="fi fi-rr-briefcase text-info"></i> <?php echo htmlspecialchars(trim($jb)); ?>
                                </span>
                        <?php endforeach;
                        } ?>
                    </div>

                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        <span class="pill-glass"><i class="fi fi-rr-envelope text-warning"></i> <?php echo htmlspecialchars($data['email']); ?></span>
                        <span class="pill-glass"><i class="fi fi-rr-key text-danger"></i> NIP: <?php echo htmlspecialchars($data['nip']); ?></span>
                    </div>
                </div>
            </div>

            <div class="col-md-auto mt-3 mt-md-0 text-md-right d-flex flex-column" style="gap: 8px;">
                <a href="edit_guru.php?nip=<?php echo htmlspecialchars($data['nip']); ?>" class="btn btn-light rounded-pill px-3 font-weight-bold text-dark d-inline-flex align-items-center justify-content-center" style="height: 38px; font-size: 12px; text-decoration: none;">
                    <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-edit"></i></span> EDIT PROFIL
                </a>
                <a href="cetak_kartu_guru.php?nip=<?php echo htmlspecialchars($data['nip']); ?>" target="_blank" class="btn btn-warning rounded-pill px-3 font-weight-bold text-white d-inline-flex align-items-center justify-content-center" style="height: 38px; font-size: 12px; background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%); border: none; text-decoration: none;">
                    <span class="icon-badge icon-badge-sm badge-grad-orange mr-2" style="background: rgba(255,255,255,0.2);"><i class="fi fi-rr-print"></i></span> CETAK KARTU
                </a>
            </div>
        </div>
    </div>

    <!-- STATISTIK RINGKAS -->
    <div class="row mb-3">
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="stat-card-lux reveal">
                <div>
                    <small class="text-muted font-weight-bold" style="font-size: 10px; text-transform: uppercase;">Kehadiran</small>
                    <h3 class="font-weight-bold m-0" style="color: #10B981; font-size: 20px;"><?php echo $hadir; ?> <small style="font-size: 11px; color: #A3AED0;">Hari</small></h3>
                </div>
                <span class="icon-badge badge-grad-green" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                    <i class="fi fi-rr-check-circle"></i>
                </span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="stat-card-lux reveal">
                <div>
                    <small class="text-muted font-weight-bold" style="font-size: 10px; text-transform: uppercase;">Terlambat</small>
                    <h3 class="font-weight-bold m-0" style="color: #EF4444; font-size: 20px;"><?php echo $telat; ?> <small style="font-size: 11px; color: #A3AED0;">Kali</small></h3>
                </div>
                <span class="icon-badge badge-grad-red" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                    <i class="fi fi-rr-time-fast"></i>
                </span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="stat-card-lux reveal">
                <div>
                    <small class="text-muted font-weight-bold" style="font-size: 10px; text-transform: uppercase;">Izin / Sakit</small>
                    <h3 class="font-weight-bold m-0" style="color: #FF9100; font-size: 20px;"><?php echo $izin; ?> <small style="font-size: 11px; color: #A3AED0;">Hari</small></h3>
                </div>
                <span class="icon-badge badge-grad-orange" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                    <i class="fi fi-rr-document"></i>
                </span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="stat-card-lux reveal">
                <div>
                    <small class="text-muted font-weight-bold" style="font-size: 10px; text-transform: uppercase;">Performa Kehadiran</small>
                    <h3 class="font-weight-bold m-0" style="color: #3B82F6; font-size: 20px;"><?php echo $ratio; ?>%</h3>
                </div>
                <span class="icon-badge badge-grad-blue" style="width: 42px; height: 42px; font-size: 18px; border-radius: 12px;">
                    <i class="fi fi-rr-stats"></i>
                </span>
            </div>
        </div>
    </div>

    <!-- DETAIL TUGAS & HONOR -->
    <div class="row">
        <!-- TABEL MATA PELAJARAN -->
        <div class="col-lg-8 mb-3">
            <div class="elite-card h-100 mb-0 reveal">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 13px;">
                        <span class="icon-badge icon-badge-sm badge-grad-blue mr-2"><i class="fi fi-rr-book-alt"></i></span>
                        Mata Pelajaran Diampu
                    </h6>
                    <span class="badge-status-grad badge-grad-purple">
                        Total: <?php echo $jp_final; ?> JP
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="padding-left: 18px !important;">Nama Mata Pelajaran</th>
                                <th>Kode Mapel</th>
                                <th class="text-center" style="padding-right: 18px !important;">Beban JP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q_mapel = mysqli_query($conn, "SELECT * FROM mapel WHERE id_guru = '$nip' OR id_guru = '$id_guru_pk' ORDER BY nama_mapel ASC");
                            if ($q_mapel && mysqli_num_rows($q_mapel) > 0) {
                                while ($m = mysqli_fetch_assoc($q_mapel)): ?>
                                    <tr>
                                        <td style="padding-left: 18px !important;">
                                            <span class="font-weight-bold" style="color: #1B2559; font-size: 13px;"><?php echo htmlspecialchars($m['nama_mapel']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge-status-grad badge-grad-cyan" style="padding: 2px 10px; font-size: 10px;">
                                                #<?php echo htmlspecialchars($m['kode_mapel']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center" style="padding-right: 18px !important;">
                                            <span class="badge-status-grad badge-grad-blue">
                                                <?php echo htmlspecialchars($m['jumlah_jp']); ?> JP
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr>
                                    <td colspan="2" class="text-right font-weight-bold" style="color: #1B2559; font-size: 12px;">TOTAL SELURUH BEBAN JP</td>
                                    <td class="text-center font-weight-bold" style="color: #3B82F6; font-size: 13px; padding-right: 18px !important;"><?php echo $jp_final; ?> JP</td>
                                </tr>
                            <?php
                            } else {
                                echo "<tr><td colspan='3' class='text-center text-muted py-4 small'>Belum ada mata pelajaran yang diampu.</td></tr>";
                            } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ESTIMASI HONOR & QR CODE -->
        <div class="col-lg-4 mb-3">
            <div class="elite-card h-100 mb-0 d-flex flex-column reveal" style="background: linear-gradient(135deg, #1B2559 0%, #111C44 100%); color: white;">
                <div class="d-flex align-items-center mb-3">
                    <span class="icon-badge icon-badge-sm badge-grad-green mr-2"><i class="fi fi-rr-wallet"></i></span>
                    <h6 class="font-weight-bold m-0 text-uppercase" style="font-size: 11px; letter-spacing: 0.5px; color: rgba(255,255,255,0.85);">Estimasi Honor Bulan Ini</h6>
                </div>

                <div class="d-flex justify-content-between mb-2 small" style="font-size: 11px; opacity: 0.85;">
                    <span>Honor Mengajar</span>
                    <span class="font-weight-bold">Rp <?php echo number_format($honor_mengajar); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small" style="font-size: 11px; opacity: 0.85;">
                    <span>Tunjangan Jabatan</span>
                    <span class="font-weight-bold">Rp <?php echo number_format($tunjangan); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 small" style="font-size: 11px; opacity: 0.85;">
                    <span>Transport (<?php echo $hadir; ?> Hari)</span>
                    <span class="font-weight-bold">Rp <?php echo number_format($transport); ?></span>
                </div>

                <div class="p-3 mb-3 text-center" style="background: rgba(255,255,255,0.06); border-radius: 16px; border: 1px dashed rgba(255,255,255,0.18);">
                    <small class="font-weight-bold d-block mb-1 text-uppercase" style="font-size: 9px; opacity: 0.6; letter-spacing: 0.5px;">ESTIMASI TAKE HOME PAY</small>
                    <h4 class="font-weight-bold m-0" style="color: #10B981; font-size: 20px;">Rp <?php echo number_format($total_gaji); ?></h4>
                </div>

                <div class="text-center mt-auto pt-2">
                    <?php $qr_data = (!empty($data['uid_qr'])) ? $data['uid_qr'] : $data['nip']; ?>
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=90x90&data=<?php echo urlencode($qr_data); ?>" class="bg-white p-2 rounded-xl shadow-sm" style="width: 85px; height: 85px; border-radius: 12px;">
                    <small class="d-block text-white-50 mt-2" style="font-size: 10px;">Scan QR Identitas Guru</small>
                </div>
            </div>
        </div>
    </div>

    <!-- METODE AUTENTIKASI -->
    <div class="row">
        <div class="col-12">
            <div class="elite-card mb-0 reveal">
                <div class="d-flex align-items-center mb-3">
                    <span class="icon-badge icon-badge-sm badge-grad-cyan mr-2"><i class="fi fi-rr-shield-check"></i></span>
                    <h6 class="font-weight-bold m-0 text-uppercase" style="color: #1B2559; font-size: 12px; letter-spacing: 0.5px;">
                        Status Metode Autentikasi
                    </h6>
                </div>

                <div class="row text-center">
                    <div class="col-md-4 mb-3 mb-md-0">
                        <?php $has_rfid = !empty($data['uid_rfid']); ?>
                        <div class="auth-box <?php echo $has_rfid ? 'active-status' : ''; ?>">
                            <span class="icon-badge <?php echo $has_rfid ? 'badge-grad-green' : 'badge-grad-blue'; ?> mb-2" style="width: 36px; height: 36px; font-size: 16px; border-radius: 10px;">
                                <i class="fi fi-rr-credit-card"></i>
                            </span>
                            <small class="font-weight-bold d-block text-muted" style="font-size: 10px;">RFID CARD</small>
                            <span class="font-weight-bold d-block mt-1" style="color: #1B2559; font-size: 12px;"><?php echo $has_rfid ? htmlspecialchars($data['uid_rfid']) : 'BELUM SET'; ?></span>
                            <span class="badge-status-grad <?php echo $has_rfid ? 'badge-grad-green' : 'badge-grad-orange'; ?> mt-2" style="padding: 2px 10px; font-size: 9px;">
                                <?php echo $has_rfid ? 'TERDAFTAR' : 'NON-AKTIF'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3 mb-md-0">
                        <?php $has_qr = !empty($data['uid_qr']); ?>
                        <div class="auth-box <?php echo $has_qr ? 'active-status' : ''; ?>">
                            <span class="icon-badge <?php echo $has_qr ? 'badge-grad-green' : 'badge-grad-cyan'; ?> mb-2" style="width: 36px; height: 36px; font-size: 16px; border-radius: 10px;">
                                <i class="fi fi-rr-qrcode"></i>
                            </span>
                            <small class="font-weight-bold d-block text-muted" style="font-size: 10px;">QR IDENTITY</small>
                            <span class="font-weight-bold d-block mt-1" style="color: #1B2559; font-size: 12px;"><?php echo $has_qr ? htmlspecialchars($data['uid_qr']) : 'BELUM SET'; ?></span>
                            <span class="badge-status-grad <?php echo $has_qr ? 'badge-grad-green' : 'badge-grad-orange'; ?> mt-2" style="padding: 2px 10px; font-size: 9px;">
                                <?php echo $has_qr ? 'TERDAFTAR' : 'NON-AKTIF'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <?php $has_face = !empty($data['face_data']); ?>
                        <div class="auth-box <?php echo $has_face ? 'active-status' : ''; ?>">
                            <span class="icon-badge <?php echo $has_face ? 'badge-grad-green' : 'badge-grad-purple'; ?> mb-2" style="width: 36px; height: 36px; font-size: 16px; border-radius: 10px;">
                                <i class="fi fi-rr-user-robot"></i>
                            </span>
                            <small class="font-weight-bold d-block text-muted" style="font-size: 10px;">FACE AI RECOGNITION</small>
                            <span class="font-weight-bold d-block mt-1" style="color: #1B2559; font-size: 12px;"><?php echo $has_face ? 'VERIFIED' : 'BELUM SCAN'; ?></span>
                            <span class="badge-status-grad <?php echo $has_face ? 'badge-grad-green' : 'badge-grad-orange'; ?> mt-2" style="padding: 2px 10px; font-size: 9px;">
                                <?php echo $has_face ? 'TERDAFTAR' : 'NON-AKTIF'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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
</script>

<?php include '../../includes/footer.php'; ?>