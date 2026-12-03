<?php
include '../includes/config.php';

/** @var mysqli $conn */

date_default_timezone_set('Asia/Jakarta');

$id_kelas = $_GET['id_kelas'] ?? 0;
$hari = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'][date('l')];
$now = date('H:i:s');

// 1. Ambil Data Kelas
$q_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas' LIMIT 1");
$data_kelas = mysqli_fetch_assoc($q_kelas);
$nama_kelas = $data_kelas ? $data_kelas['nama_kelas'] : 'Unknown';

// 2. Query Jadwal Hari Ini
$sql = "SELECT j.*, m.nama_mapel, g.nama as nama_guru, g.jabatan, g.foto as foto_guru
        FROM jadwal j 
        INNER JOIN mapel m ON j.id_mapel = m.id 
        LEFT JOIN guru g ON (m.id_guru = g.id OR m.id_guru = g.nip)
        WHERE j.id_kelas = '$id_kelas' AND LOWER(j.hari) = LOWER('$hari') 
        ORDER BY j.jam_mulai ASC";

$q = mysqli_query($conn, $sql);
$aktif = null;
$lain = [];

if ($q && mysqli_num_rows($q) > 0) {
    while ($r = mysqli_fetch_assoc($q)) {
        if ($now >= $r['jam_mulai'] && $now <= $r['jam_selesai']) {
            $aktif = $r;
        } else {
            $lain[] = $r;
        }
    }
}
?>

<style>
    /* PALET GRADASI WARNA-WARNI MEWAH PPOB */
    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .badge-grad-purple {
        background: linear-gradient(135deg, #7A52F4 0%, #9E7BFF 100%);
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
    }

    .badge-grad-pink {
        background: linear-gradient(135deg, #EC4899 0%, #DB2777 100%);
    }

    .badge-grad-active {
        background: linear-gradient(135deg, #6366F1 0%, #4318FF 100%);
    }

    /* CARD CONTAINER UTAMA PUTIH BERSIH */
    .card-header-monitor {
        background: white;
        border-radius: 20px;
        padding: 22px 30px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }

    .card-active-session {
        background: linear-gradient(135deg, #3B82F6 0%, #2563EB 50%, #1D4ED8 100%);
        border-radius: 24px;
        padding: 35px 40px;
        color: white;
        box-shadow: 0 10px 25px rgba(37, 99, 235, 0.25);
        margin-bottom: 25px;
        position: relative;
        overflow: hidden;
    }

    .card-free-session {
        background: white;
        border-radius: 24px;
        padding: 35px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        margin-bottom: 25px;
        position: relative;
        overflow: hidden;
    }

    .card-jadwal-item {
        background: white;
        padding: 16px;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        transition: all 0.25s ease;
    }

    .card-jadwal-item:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.06);
    }

    .past-session {
        opacity: 0.45;
        background: #f8fafc;
        filter: grayscale(0.8);
    }
</style>

<!-- 👑 1. HEADER MONITORING KELAS PUTIH BERSIH -->
<div class="card-header-monitor d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center">
        <div class="badge-grad-purple p-3 text-white shadow-sm" style="border-radius: 16px;">
            <i class="fi fi-br-school" style="font-size: 26px;"></i>
        </div>
        <div class="ml-3">
            <small class="text-muted font-weight-bold text-uppercase" style="letter-spacing: 2px; font-size: 10px;">MONITORING CLASSROOM</small>
            <h2 class="mb-0 font-weight-bold" style="font-size: 28px; color: #1B2559;"><?= htmlspecialchars($nama_kelas) ?></h2>
        </div>
    </div>
    <div class="text-right">
        <h1 class="font-weight-bold m-0" style="font-size: 2.8rem; line-height: 1; color: #1B2559;"><?= date('H:i') ?></h1>
        <div class="small font-weight-bold mt-1 text-primary text-uppercase" style="letter-spacing: 1.5px;">
            <i class="fi fi-br-calendar-star mr-1"></i><?= strtoupper($hari) ?>, <?= date('d M Y') ?>
        </div>
    </div>
</div>

<!-- ⚡ 2. SESI JADWAL SEDANG BERLANGSUNG -->
<?php if ($aktif): ?>
    <div class="card-active-session">
        <!-- Watermark Ikon Transparan -->
        <i class="fi fi-br-book-open-reader" style="position: absolute; right: -20px; bottom: -30px; font-size: 220px; color: rgba(255, 255, 255, 0.12); transform: rotate(-12deg); pointer-events: none;"></i>

        <div class="row align-items-center position-relative" style="z-index: 2;">
            <div class="col-md-3 text-center border-right" style="border-color: rgba(255,255,255,0.25) !important;">
                <small class="font-weight-bold text-white-50 text-uppercase d-block mb-2" style="letter-spacing: 1px;">Waktu Sesi</small>
                <h1 class="font-weight-bold mb-0 text-white" style="font-size: 3rem; line-height: 1;"><?= substr($aktif['jam_mulai'], 0, 5) ?></h1>
                <div class="my-1 font-weight-bold text-white-50 small">S/D</div>
                <h2 class="font-weight-bold text-white-50 mb-0" style="font-size: 2.2rem; opacity: 0.8;"><?= substr($aktif['jam_selesai'], 0, 5) ?></h2>
            </div>

            <div class="col-md-9 pl-md-5 mt-3 mt-md-0">
                <div class="bg-white text-primary px-3 py-1 mb-3" style="border-radius: 50px; display: inline-flex; align-items: center; gap: 8px; font-weight: 800; font-size: 11px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                    <span class="spinner-grow spinner-grow-sm text-primary"></span> SEDANG BERLANGSUNG
                </div>

                <h1 class="font-weight-bold mb-3 text-white" style="font-size: 2.3rem; letter-spacing: -0.5px;"><?= htmlspecialchars($aktif['nama_mapel']) ?></h1>

                <div class="d-flex align-items-center flex-wrap" style="gap: 15px;">
                    <div style="width: 55px; height: 55px; border-radius: 16px; overflow: hidden; border: 2px solid #ffffff; box-shadow: 0 4px 10px rgba(0,0,0,0.15);">
                        <img src="../assets/img/guru/<?= $aktif['foto_guru'] ?>" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($aktif['nama_guru']) ?>&background=random'">
                    </div>
                    <div>
                        <h5 class="font-weight-bold mb-1 text-white" style="font-size: 15px;"><?= htmlspecialchars($aktif['nama_guru']) ?></h5>
                        <span class="badge badge-light text-primary font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 10px;"><?= htmlspecialchars($aktif['jabatan'] ?? 'Guru Pengajar') ?></span>
                    </div>

                    <?php if (!empty($aktif['ruangan'])): ?>
                        <div class="ml-auto text-right d-none d-md-block">
                            <small class="d-block text-white-50 font-weight-bold" style="font-size: 10px;">LOKASI RUANGAN</small>
                            <h5 class="font-weight-bold text-white mb-0"><i class="fi fi-br-marker mr-1"></i><?= htmlspecialchars($aktif['ruangan']) ?></h5>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- ☕ JIKA TIDAK ADA MAPEL / ISTIRAHAT -->
    <div class="card-free-session text-center">
        <i class="fi fi-br-coffee" style="position: absolute; right: -15px; bottom: -20px; font-size: 180px; color: rgba(0,0,0,0.03); transform: rotate(-10deg); pointer-events: none;"></i>

        <div class="position-relative" style="z-index: 2;">
            <div class="badge-grad-orange mx-auto mb-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; border-radius: 18px;">
                <i class="fi fi-br-mug-hot text-white" style="font-size: 26px;"></i>
            </div>
            <h4 class="font-weight-bold text-dark mb-1" style="font-size: 18px; letter-spacing: 1px;">FREE TIME / ISTIRAHAT</h4>
            <p class="text-muted small font-weight-semibold mb-0">Tidak ada aktivitas kegiatan belajar mengajar saat ini.</p>
        </div>
    </div>
<?php endif; ?>

<!-- 📅 3. LIST JADWAL SESI LAINNYA -->
<div class="d-flex align-items-center justify-content-between mb-3">
    <h6 class="font-weight-bold m-0" style="color: #1B2559; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">
        <i class="fi fi-br-list-check text-primary mr-1"></i> SEMUA JADWAL HARI INI
    </h6>
    <small class="text-muted font-weight-bold" style="font-size: 10px;">Total <?= count($lain) + ($aktif ? 1 : 0) ?> Sesi</small>
</div>

<div class="row">
    <?php if (!empty($lain)): ?>
        <?php foreach ($lain as $l):
            $past = ($now > $l['jam_selesai']); ?>
            <div class="col-md-3 col-6 mb-3">
                <div class="card-jadwal-item <?= $past ? 'past-session' : '' ?>">
                    <div class="badge-grad-blue text-white px-2 py-2 text-center font-weight-bold mr-3" style="border-radius: 12px; font-size: 11px; min-width: 52px;">
                        <?= substr($l['jam_mulai'], 0, 5) ?>
                    </div>
                    <div class="overflow-hidden">
                        <h6 class="mb-0 font-weight-bold text-truncate text-dark" style="font-size: 12px;"><?= htmlspecialchars($l['nama_mapel']) ?></h6>
                        <small class="text-muted text-truncate d-block font-weight-semibold" style="font-size: 10px;"><?= htmlspecialchars($l['nama_guru']) ?></small>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <?php if (!$aktif): ?>
            <div class="col-12 text-center py-4 text-muted small font-weight-bold">
                Tidak ada jadwal pelajaran terdaftar untuk hari <?= $hari ?>.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>