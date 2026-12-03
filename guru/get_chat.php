<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login'])) {
    exit;
}

$id_login = $_SESSION['id_user'] ?? $_SESSION['id'] ?? null;
$role_login = $_SESSION['role'] ?? 'guru';

$kontak = isset($_GET['kontak']) ? mysqli_real_escape_string($conn, $_GET['kontak']) : '';
$role = isset($_GET['role']) ? mysqli_real_escape_string($conn, $_GET['role']) : '';

if (empty($kontak) || empty($role)) exit;

$sql = "SELECT * FROM pesan 
        WHERE (id_pengirim = '$id_login' AND role_pengirim = '$role_login' AND id_penerima = '$kontak' AND role_penerima = '$role')
           OR (id_pengirim = '$kontak' AND role_pengirim = '$role' AND id_penerima = '$id_login' AND role_penerima = '$role_login')
        ORDER BY tanggal_kirim ASC";

$query = mysqli_query($conn, $sql);

if ($query && mysqli_num_rows($query) > 0) {
    while ($row = mysqli_fetch_assoc($query)) {
        $is_me = ($row['id_pengirim'] == $id_login && $row['role_pengirim'] == $role_login);
        $side = $is_me ? 'me' : 'you';
        $time = date('H:i', strtotime($row['tanggal_kirim']));

        // Indikator centang terkirim / terbaca
        $status_icon = '';
        if ($is_me) {
            $is_read = ($row['status_pesan'] == 'read');
            $icon_color = $is_read ? '#2563EB' : '#94A3B8';
            $status_icon = '<i class="fi fi-rr-check-double ml-1" style="color: ' . $icon_color . '; font-size: 11px;"></i>';
        }

        echo '<div class="msg-bubble-container ' . $side . '">';
        echo '<div class="msg-bubble">';

        // Lampiran File jika ada
        if (!empty($row['file_lampiran'])) {
            $file_ext = strtolower(pathinfo($row['file_lampiran'], PATHINFO_EXTENSION));
            $is_img = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

            if ($is_img) {
                echo '<div class="mb-2"><a href="../assets/img/chat/' . $row['file_lampiran'] . '" target="_blank"><img src="../assets/img/chat/' . $row['file_lampiran'] . '" style="max-width: 220px; border-radius: 10px;"></a></div>';
            } else {
                echo '<div class="mb-2"><a href="../assets/img/chat/' . $row['file_lampiran'] . '" target="_blank" class="btn btn-sm btn-light font-weight-bold" style="border-radius:8px; font-size:11px;"><i class="fi fi-rr-download mr-1"></i> Unduh Lampiran</a></div>';
            }
        }

        if (!empty($row['isi_pesan'])) {
            echo htmlspecialchars($row['isi_pesan']);
        }

        echo '</div>';
        echo '<div class="msg-meta"><span>' . $time . '</span>' . $status_icon . '</div>';
        echo '</div>';
    }
} else {
    echo '<div class="text-center py-4 text-muted small font-weight-bold" style="font-size: 11.5px;">
            <i class="fi fi-rr-lock text-primary mr-1"></i> Pesan terenkripsi. Belum ada riwayat pesan.
          </div>';
}
