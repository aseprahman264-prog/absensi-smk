<?php
include_once '../includes/config.php';

/** @var mysqli $conn */

$conn = isset($koneksi) ? $koneksi : $conn;
$target = isset($_GET['target']) ? $_GET['target'] : '';

if ($target == 'utama') {
    $q = mysqli_query($conn, "SELECT * FROM info_utama WHERE is_active = 1 ORDER BY urutan ASC");
    $data = [];
    while ($r = mysqli_fetch_assoc($q)) {
        $data[] = $r;
    }
    echo json_encode($data);
}

if ($target == 'sidebar_kiri' || $target == 'sidebar_kanan') {
    // Logika: Kiri ambil 3 data pertama, Kanan ambil data setelahnya
    $offset = ($target == 'sidebar_kanan') ? 3 : 0;
    $q = mysqli_query($conn, "SELECT * FROM info_sidebar LIMIT 3 OFFSET $offset");

    while ($r = mysqli_fetch_assoc($q)) {
        echo '
        <div class="widget-card fade-in">
            <div class="d-flex align-items-center justify-content-center text-white" 
                 style="background:' . $r['warna_bg'] . '; width:50px; height:50px; border-radius:12px; font-size:1.4rem">
                <i class="mdi ' . $r['icon'] . '"></i>
            </div>
            <div class="overflow-hidden">
                <div class="small fw-bold text-muted text-uppercase" style="font-size:0.65rem; letter-spacing:1px">' . $r['label'] . '</div>
                <div class="h6 m-0 fw-800 text-truncate">' . $r['value'] . '</div>
            </div>
        </div>';
    }
}

if ($target == 'running') {
    $q = mysqli_query($conn, "SELECT pesan FROM running_text WHERE status = 'aktif' LIMIT 1");
    $r = mysqli_fetch_assoc($q);

    // Perbaikan format agar kompatibel dengan PHP versi lama
    echo (isset($r['pesan']) && !empty($r['pesan'])) ? $r['pesan'] : 'Sistem Informasi Digital Siap Digunakan.';
}
