<?php
session_start();
require_once '../../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['mode'])) {
    $new_mode = strtolower(trim($_POST['mode']));
    if (!in_array($new_mode, ['rfid', 'qr', 'face'], true)) {
        $new_mode = 'rfid';
    }

    $mode_safe = mysqli_real_escape_string($conn, $new_mode);
    $query     = "UPDATE attendance_config SET config_value = '$mode_safe', updated_at = NOW() WHERE config_name = 'active_mode'";
    $update    = mysqli_query($conn, $query);

    $label_map = [
        'rfid' => 'RFID TAP SENSOR',
        'qr'   => 'QR SCANNER BARCODE',
        'face' => 'FACE VISION RECOGNITION'
    ];
    $nama_mode = $label_map[$new_mode] ?? strtoupper($new_mode);

    if ($update) {
        $_SESSION['sukses'] = "Terminal presensi berhasil dialihkan ke mode <b>$nama_mode</b> dan siap digunakan.";
    } else {
        $_SESSION['error']  = "Gagal mengubah mode terminal: <b>" . htmlspecialchars(mysqli_error($conn)) . "</b>";
    }

    header("Location: absensi.php");
    exit();
}

header("Location: absensi.php");
exit();
