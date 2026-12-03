<?php
session_start();
require_once '../includes/config.php';

if (!isset($_GET['kontak']) || !isset($_GET['role'])) {
    exit;
}

$id_login = $_SESSION['id_user'];
$role_login = $_SESSION['role'];
$target_id = mysqli_real_escape_string($conn, $_GET['kontak']);
$target_role = mysqli_real_escape_string($conn, $_GET['role']);

// 1. Update status pesan menjadi 'read'
mysqli_query($conn, "UPDATE pesan SET status_pesan = 'read' 
    WHERE id_pengirim = '$target_id' 
    AND role_pengirim = '$target_role' 
    AND id_penerima = '$id_login' 
    AND role_penerima = '$role_login' 
    AND status_pesan = 'unread'");

// 2. Ambil riwayat percakapan
$sql = "SELECT * FROM pesan WHERE 
    (id_pengirim = '$id_login' AND role_pengirim = '$role_login' AND id_penerima = '$target_id' AND role_penerima = '$target_role') 
    OR 
    (id_pengirim = '$target_id' AND role_pengirim = '$target_role' AND id_penerima = '$id_login' AND role_penerima = '$role_login') 
    ORDER BY tanggal_kirim ASC";

$chats = mysqli_query($conn, $sql);

if (!$chats) {
    echo "Error SQL: " . mysqli_error($conn);
    exit;
}

if (mysqli_num_rows($chats) == 0) {
    echo '<div style="text-align:center; color:#667781; font-size:12px; margin-top:20px;">Belum ada pesan. Mulai obrolan sekarang.</div>';
    exit;
}

while ($m = mysqli_fetch_assoc($chats)):
    $is_me = ($m['id_pengirim'] == $id_login && $m['role_pengirim'] == $role_login);
?>
    <div class="msg <?= $is_me ? 'sent' : 'received' ?>">

        <?php
        if (!empty($m['file_lampiran'])):
            $file = $m['file_lampiran'];
            $path = "../assets/img/chat/" . $file;
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

            if ($is_img): ?>
                <a href="<?= $path ?>" target="_blank">
                    <img src="<?= $path ?>" style="max-width: 250px; width: 100%; border-radius: 8px; margin-bottom: 5px; display: block;">
                </a>
            <?php else: ?>
                <a href="<?= $path ?>" target="_blank" style="display: block; background: rgba(0,0,0,0.05); padding: 8px; border-radius: 5px; margin-bottom: 5px; text-decoration: none; color: #0275d8; font-size: 13px;">
                    <i class="mdi mdi-file-download"></i> <?= htmlspecialchars($file) ?>
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($m['isi_pesan'])): ?>
            <div style="word-wrap: break-word;">
                <?= htmlspecialchars($m['isi_pesan']) ?>
            </div>
        <?php endif; ?>

        <span class="msg-time">
            <?= date('H:i', strtotime($m['tanggal_kirim'])) ?>
            <?php if ($is_me):
                $is_read = ($m['status_pesan'] == 'read');
                $icon_color = $is_read ? '#53bdeb' : '#667781';
            ?>
                <i class="mdi mdi-check-all" style="color: <?= $icon_color ?>; margin-left: 3px;"></i>
            <?php endif; ?>
        </span>
    </div>
<?php endwhile; ?>