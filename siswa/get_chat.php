<?php
session_start();
require_once '../includes/config.php';

if (!isset($_GET['kontak']) || !isset($_GET['role'])) {
    exit;
}

$id_login    = $_SESSION['id_user'];
$role_login  = $_SESSION['role'];
$target_id   = mysqli_real_escape_string($conn, $_GET['kontak']);
$target_role = mysqli_real_escape_string($conn, $_GET['role']);

// 1. Update status jadi read
mysqli_query($conn, "UPDATE pesan SET status_pesan = 'read' 
    WHERE id_pengirim = '$target_id' 
    AND role_pengirim = '$target_role' 
    AND id_penerima = '$id_login' 
    AND role_penerima = '$role_login' 
    AND status_pesan = 'unread'");

// 2. Ambil data chat
$sql = "SELECT * FROM pesan WHERE 
    (id_pengirim = '$id_login' AND role_pengirim = '$role_login' AND id_penerima = '$target_id' AND role_penerima = '$target_role') 
    OR 
    (id_pengirim = '$target_id' AND role_pengirim = '$target_role' AND id_penerima = '$id_login' AND role_penerima = '$role_login') 
    ORDER BY id_pesan ASC";

$chats = mysqli_query($conn, $sql);

if (!$chats) {
    echo "Error SQL: " . mysqli_error($conn);
    exit;
}

if (mysqli_num_rows($chats) == 0) {
    echo '<div style="text-align:center; color:#94A3B8; font-size:12px; margin-top:20px;">Belum ada pesan. Mulai obrolan sekarang.</div>';
    exit;
}

while ($m = mysqli_fetch_assoc($chats)):
    $is_me = ($m['id_pengirim'] == $id_login && $m['role_pengirim'] == $role_login);
?>
    <div class="msg-bubble-container <?= $is_me ? 'me' : 'you' ?>">
        <div class="msg-bubble">
            <?php
            if (!empty($m['file_lampiran'])):
                $file   = $m['file_lampiran'];
                $path   = "../assets/img/chat/" . $file;
                $ext    = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

                if ($is_img): ?>
                    <a href="<?= $path ?>" target="_blank">
                        <img src="<?= $path ?>" style="max-width: 240px; width: 100%; border-radius: 10px; margin-bottom: 6px; display: block;">
                    </a>
                <?php else: ?>
                    <a href="<?= $path ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; background: rgba(37,99,235,0.08); padding: 6px 10px; border-radius: 8px; margin-bottom: 6px; text-decoration: none; color: #2563EB; font-size: 11.5px; font-weight: 600;">
                        <i class="fi fi-rr-file"></i> <?= htmlspecialchars($file) ?>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($m['isi_pesan'])): ?>
                <div style="word-wrap: break-word;">
                    <?= nl2br(htmlspecialchars($m['isi_pesan'])) ?>
                </div>
            <?php endif; ?>

            <div class="msg-meta">
                <span><?= date('H:i', strtotime($m['tanggal_kirim'])) ?></span>
                <?php if ($is_me): ?>
                    <?php if ($m['status_pesan'] == 'read'): ?>
                        <i class="fi fi-rr-check-double" style="color: #2563EB;"></i>
                    <?php else: ?>
                        <i class="fi fi-rr-check" style="color: #94A3B8;"></i>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endwhile; ?>