<?php
// Lokasi: admin/fetch_uid_log.php
include '../includes/config.php';

// 1. Ambil DATA TERAKHIR untuk trigger SweetAlert (Data paling baru di tmprfid)
$query_limit = mysqli_query($conn, "SELECT nokartu FROM tmprfid ORDER BY id DESC LIMIT 1");
$row_limit = mysqli_fetch_assoc($query_limit);
$uid = isset($row_limit['nokartu']) ? $row_limit['nokartu'] : '';

$status = 'no';
$owner = '';

if (!empty($uid)) {
    $cek_siswa = mysqli_query($conn, "SELECT nama FROM siswa WHERE uid_rfid = '$uid' LIMIT 1");
    if ($cek_siswa && mysqli_num_rows($cek_siswa) > 0) {
        $d = mysqli_fetch_assoc($cek_siswa);
        $status = 'yes';
        $owner = $d['nama'] . ' (Siswa)';
    } else {
        $cek_guru = mysqli_query($conn, "SELECT nama FROM guru WHERE uid_rfid = '$uid' LIMIT 1");
        if ($cek_guru && mysqli_num_rows($cek_guru) > 0) {
            $d = mysqli_fetch_assoc($cek_guru);
            $status = 'yes';
            $owner = $d['nama'] . ' (Guru)';
        }
    }
}
?>

<input type="hidden" id="latest_uid_val" value="<?php echo $uid; ?>">
<input type="hidden" id="latest_status_val" value="<?php echo $status; ?>">
<input type="hidden" id="latest_owner_val" value="<?php echo $owner; ?>">

<div id="data_terdaftar">
    <?php
    // Ambil 5 riwayat siswa/guru yang sudah terdaftar
    $log_terdaftar = mysqli_query($conn, "SELECT s.nama, s.uid_rfid FROM siswa s WHERE s.uid_rfid != '' ORDER BY s.id DESC LIMIT 5");
    while ($row = mysqli_fetch_assoc($log_terdaftar)): ?>
        <div class="alert alert-danger shadow-sm border-0 mb-2 py-2">
            <small class="d-block text-muted" style="font-size: 10px;">TERDAFTAR</small>
            <i class="mdi mdi-account-check mr-1"></i> <b><?php echo $row['uid_rfid']; ?></b> - <?php echo $row['nama']; ?>
        </div>
    <?php endwhile; ?>
</div>

<div id="data_baru">
    <?php
    // Bagian ini tetap menampilkan kartu yang sedang di-scan (karena belum masuk database utama)
    if ($status == 'no' && !empty($uid)): ?>
        <div class="alert alert-primary shadow-sm border-0 mb-2 py-3 animate__animated animate__fadeIn">
            <i class="mdi mdi-account-plus-outline mr-2"></i>
            <b><?php echo $uid; ?></b> - Kartu Baru Terdeteksi
        </div>
    <?php else: ?>
        <p class="text-center text-muted small mt-4">Menunggu scan kartu baru...</p>
    <?php endif; ?>
</div>