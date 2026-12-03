<?php
session_start();
require_once '../includes/config.php';

/** @var mysqli $conn */

if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

$id_login = $_SESSION['id_user'];
$role_login = $_SESSION['role'];

$get_kontak = isset($_GET['kontak']) ? $_GET['kontak'] : '';
$get_role = isset($_GET['role']) ? $_GET['role'] : '';

// --- LOGIKA KIRIM PESAN ---
if (isset($_POST['send'])) {
    $penerima = mysqli_real_escape_string($conn, $_POST['id_penerima']);
    $role_p_target = mysqli_real_escape_string($conn, $_POST['role_penerima']);
    $msg = mysqli_real_escape_string($conn, $_POST['message']);
    $file_lampiran = null;

    if (!empty($_FILES['attachment']['name'])) {
        $filename = time() . '_' . $_FILES['attachment']['name'];
        $path = "../assets/img/chat/" . $filename;
        if (!is_dir("../assets/img/chat/")) {
            mkdir("../assets/img/chat/", 0777, true);
        }
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $path)) {
            $file_lampiran = $filename;
        }
    }

    if (!empty($msg) || !empty($file_lampiran)) {
        $query = "INSERT INTO pesan (id_pengirim, role_pengirim, id_penerima, role_penerima, isi_pesan, file_lampiran, status_pesan) 
                  VALUES ('$id_login', '$role_login', '$penerima', '$role_p_target', '$msg', '$file_lampiran', 'unread')";
        mysqli_query($conn, $query);
        header("Location: chat.php?kontak=$penerima&role=$role_p_target");
        exit;
    }
}

// --- LOGIKA UPDATE STATUS READ ---
if (!empty($get_kontak) && !empty($get_role)) {
    mysqli_query($conn, "UPDATE pesan SET status_pesan = 'read' 
        WHERE id_pengirim = '$get_kontak' 
        AND role_pengirim = '$get_role' 
        AND id_penerima = '$id_login' 
        AND role_penerima = '$role_login' 
        AND status_pesan = 'unread'");
}

// --- FUNGSI RENDER KONTAK (MURNI 1 BARIS PER KONTAK) ---
function renderKontak($conn, $id_login, $role_login, $get_kontak, $get_role)
{
    // 1. Ambil semua akun pengguna
    $sql_users = "
        SELECT id_user AS id, nama_lengkap AS nama, role, foto FROM admin 
        UNION ALL SELECT id, nama, 'guru' AS role, foto FROM guru 
        UNION ALL SELECT id, nama, 'siswa' AS role, foto FROM siswa
    ";
    $q_users = mysqli_query($conn, $sql_users);

    $list_chat = [];

    if ($q_users && mysqli_num_rows($q_users) > 0) {
        while ($u = mysqli_fetch_assoc($q_users)) {
            // Mengabaikan akun sendiri
            if ($u['id'] == $id_login && $u['role'] == $role_login) continue;

            $u_id = $u['id'];
            $u_role = $u['role'];

            // 2. Ambil hanya 1 pesan paling baru (terakhir)
            $sql_msg = "SELECT isi_pesan, tanggal_kirim, id_pengirim, file_lampiran 
                        FROM pesan 
                        WHERE (id_pengirim = '$id_login' AND role_pengirim = '$role_login' AND id_penerima = '$u_id' AND role_penerima = '$u_role')
                           OR (id_pengirim = '$u_id' AND role_pengirim = '$u_role' AND id_penerima = '$id_login' AND role_penerima = '$role_login')
                        ORDER BY id_pesan DESC LIMIT 1";

            $q_msg = mysqli_query($conn, $sql_msg);

            if ($q_msg && mysqli_num_rows($q_msg) > 0) {
                $last_msg = mysqli_fetch_assoc($q_msg);

                // 3. Hitung pesan yang belum dibaca dari lawan bicara ini
                $sql_unread = "SELECT COUNT(*) as unread FROM pesan 
                               WHERE id_pengirim = '$u_id' AND role_pengirim = '$u_role' 
                                 AND id_penerima = '$id_login' AND role_penerima = '$role_login' 
                                 AND status_pesan = 'unread'";
                $q_unread = mysqli_query($conn, $sql_unread);
                $unread_row = mysqli_fetch_assoc($q_unread);

                $list_chat[] = [
                    'id' => $u['id'],
                    'nama' => $u['nama'],
                    'role' => $u['role'],
                    'foto' => $u['foto'],
                    'isi_pesan' => $last_msg['isi_pesan'] ?: 'Lampiran File',
                    'tanggal_kirim' => $last_msg['tanggal_kirim'],
                    'id_pengirim' => $last_msg['id_pengirim'],
                    'jml_unread' => $unread_row['unread'] ?? 0
                ];
            }
        }
    }

    // Urutkan daftar percakapan berdasarkan waktu kirim pesan terbaru
    usort($list_chat, function ($a, $b) {
        return strtotime($b['tanggal_kirim']) - strtotime($a['tanggal_kirim']);
    });

    // 4. Render tampilan kontak
    if (!empty($list_chat)) {
        foreach ($list_chat as $row) {
            $active = ($get_kontak == $row['id'] && $get_role == $row['role']) ? 'active' : '';
            $src = (!empty($row['foto']) && file_exists("../assets/img/" . $row['role'] . "/" . $row['foto']))
                ? "../assets/img/" . $row['role'] . "/" . $row['foto']
                : '../assets/img/default.png';

            $prefix_msg = ($row['id_pengirim'] == $id_login) ? '<span style="color:#00A884; font-weight:600;">Anda: </span>' : '';

            echo '<a href="?kontak=' . $row['id'] . '&role=' . $row['role'] . '" class="contact-card ' . $active . '">';
            echo '<img src="' . $src . '" class="avatar-wa">';
            echo '<div style="flex: 1; overflow: hidden;">';
            echo '<div style="display: flex; justify-content: space-between; align-items: baseline;">';
            echo '<span style="font-weight: 600; color: #111b21;">' . htmlspecialchars($row['nama']) . ' <small style="font-size:10px; color:#667781;">(' . ucfirst($row['role']) . ')</small></span>';
            echo '<div style="display: flex; flex-direction: column; align-items: flex-end;">';
            echo '<small style="color: ' . ($row['jml_unread'] > 0 ? '#00A884' : '#667781') . '; font-size: 11px;">' . (!empty($row['tanggal_kirim']) ? date('H:i', strtotime($row['tanggal_kirim'])) : '') . '</small>';
            if ($row['jml_unread'] > 0) {
                echo '<span class="badge-unread" style="background:#25D366; color:white; min-width:20px; height:20px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:10px; font-weight:bold; margin-top:5px;">' . $row['jml_unread'] . '</span>';
            }
            echo '</div></div>';
            echo '<div style="font-size: 13px; color: #667781; white-space: nowrap; text-overflow: ellipsis; overflow: hidden;">' . $prefix_msg . htmlspecialchars($row['isi_pesan']) . '</div>';
            echo '</div></a>';
        }
    } else {
        echo '<div style="padding:20px; text-align:center; color:#667781; font-size:13px;">Belum ada percakapan aktif.</div>';
    }
}

// Handle AJAX Sidebar
if (isset($_GET['ajax_sidebar'])) {
    renderKontak($conn, $id_login, $role_login, $get_kontak, $get_role);
    exit;
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
<style>
    :root {
        --wa-bg: #F0F2F5;
        --wa-white: #FFFFFF;
        --wa-accent: #00A884;
        --wa-bubble-me: #D9FDD3;
        --wa-bubble-you: #FFFFFF;
    }

    a,
    a:hover {
        text-decoration: none !important;
        color: inherit;
    }

    .main-content {
        padding: 15px !important;
        background: #DADBD3;
        min-height: 100vh;
    }

    .chat-wrapper {
        display: flex;
        height: calc(100vh - 100px);
        background: var(--wa-white);
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    .contacts-side {
        width: 350px;
        border-right: 1px solid rgba(0, 0, 0, 0.08);
        display: flex;
        flex-direction: column;
        background: white;
    }

    .side-header {
        padding: 15px;
        background: #F0F2F5;
    }

    .search-wrapper {
        background: white;
        border-radius: 8px;
        padding: 8px 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .search-wrapper input {
        border: none;
        outline: none;
        width: 100%;
        font-size: 14px;
        background: transparent;
    }

    .contacts-list {
        flex: 1;
        overflow-y: auto;
    }

    .contact-card {
        padding: 12px 15px;
        display: flex;
        align-items: center;
        gap: 15px;
        border-bottom: 1px solid #f8f9fa;
        transition: 0.2s;
        cursor: pointer;
    }

    .contact-card:hover {
        background: #f5f6f6;
    }

    .contact-card.active {
        background: #ebebeb;
    }

    .avatar-wa {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
        background: #eee;
    }

    .main-chat {
        flex: 1;
        display: flex;
        flex-direction: column;
        background-color: #efeae2;
        background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png');
    }

    .chat-head {
        padding: 10px 20px;
        background: #F0F2F5;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }

    .chat-content {
        flex: 1;
        padding: 20px 40px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .msg {
        max-width: 65%;
        padding: 8px 12px;
        font-size: 14.5px;
        position: relative;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.1);
        line-height: 1.4;
    }

    .msg.sent {
        align-self: flex-end;
        background: var(--wa-bubble-me);
        border-radius: 8px 0px 8px 8px;
    }

    .msg.received {
        align-self: flex-start;
        background: var(--wa-bubble-you);
        border-radius: 0px 8px 8px 8px;
    }

    .msg-time {
        font-size: 10px;
        color: #667781;
        float: right;
        margin-top: 5px;
        margin-left: 10px;
    }

    .chat-input-area {
        padding: 10px 15px;
        background: #F0F2F5;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .input-box-wrapper {
        flex: 1;
        background: white;
        border-radius: 8px;
        padding: 10px 15px;
    }

    .input-box-wrapper input {
        border: none;
        outline: none;
        width: 100%;
        font-size: 15px;
    }

    .btn-send-wa {
        color: #00A884;
        font-size: 28px;
        cursor: pointer;
        border: none;
        background: none;
    }
</style>

<div class="main-content">
    <div class="chat-wrapper">
        <div class="contacts-side">
            <div class="side-header">
                <div class="search-wrapper">
                    <i class="mdi mdi-magnify" style="color: #54656f;"></i>
                    <input type="text" id="contactSearch" placeholder="Cari kontak...">
                </div>
            </div>
            <div class="contacts-list" id="contactsList">
                <?php renderKontak($conn, $id_login, $role_login, $get_kontak, $get_role); ?>
            </div>
        </div>

        <div class="main-chat">
            <?php if (!empty($get_kontak) && !empty($get_role)):
                $table = ($get_role == 'admin') ? 'admin' : (($get_role == 'guru') ? 'guru' : 'siswa');
                $id_col = ($get_role == 'admin') ? 'id_user' : 'id';
                $name_col = ($get_role == 'admin') ? 'nama_lengkap' : 'nama';
                $q_user = mysqli_query($conn, "SELECT $name_col as nama, foto FROM $table WHERE $id_col = '$get_kontak'");
                $user = mysqli_fetch_assoc($q_user);
                if ($user):
                    $src_target = (!empty($user['foto']) && file_exists("../assets/img/$get_role/" . $user['foto'])) ? "../assets/img/$get_role/" . $user['foto'] : '../assets/img/default.png';
            ?>
                    <div class="chat-head">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <img src="<?= $src_target ?>" class="avatar-wa" style="width: 40px; height: 40px;">
                            <div>
                                <span style="font-weight: 600;"><?= htmlspecialchars($user['nama']) ?></span>
                                <small style="color: #00A884; display: block;">online</small>
                            </div>
                        </div>
                        <i class="mdi mdi-delete-sweep" onclick="bersihkanChat()" style="font-size: 24px; color: #667781; cursor: pointer;" title="Bersihkan Chat"></i>
                    </div>

                    <div class="chat-content" id="chatBox"></div>

                    <form action="" method="POST" enctype="multipart/form-data" class="chat-input-area">
                        <input type="hidden" name="id_penerima" value="<?= $get_kontak ?>">
                        <input type="hidden" name="role_penerima" value="<?= $get_role ?>">

                        <label for="file-input" style="cursor: pointer; margin-right: 5px; margin-bottom:0;">
                            <i class="mdi mdi-paperclip" id="clip-icon" style="font-size: 24px; color: #667781;"></i>
                        </label>
                        <input type="file" name="attachment" id="file-input" style="display: none;" onchange="previewFile()">

                        <div class="input-box-wrapper">
                            <input type="text" name="message" id="messageInput" placeholder="Ketik pesan..." autocomplete="off" autofocus>
                            <div id="file-status" style="display:none; font-size: 11px; color: #00A884; margin-top: 2px;">
                                <i class="mdi mdi-check-all"></i> File terpilih
                            </div>
                        </div>
                        <button type="submit" name="send" class="btn-send-wa"><i class="mdi mdi-send"></i></button>
                    </form>
                <?php else: ?>
                    <div style="padding:20px; text-align:center; color:#667781;">User tidak ditemukan.</div>
                <?php endif; ?>
            <?php else: ?>
                <div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #667781; background: #F0F2F5;">
                    <i class="mdi mdi-whatsapp" style="font-size: 100px; opacity: 0.05;"></i>
                    <h5 style="margin-top: 20px; font-weight: 400;">Pusat Pesan Admin</h5>
                    <p style="font-size: 13px; opacity: 0.6;">Pilih kontak di sebelah kiri untuk memulai pesan.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<audio id="notifSound" preload="auto">
    <source src="../assets/audio/notif.mp3" type="audio/mpeg">
</audio>

<script>
    const chatBox = document.getElementById('chatBox');
    const kId = "<?= $get_kontak ?>";
    const rId = "<?= $get_role ?>";

    let totalUnreadLama = 0;
    let audioUnlocked = false;
    let titleTimer = null;
    const originalTitle = document.title;

    function previewFile() {
        const fileInput = document.getElementById('file-input');
        const status = document.getElementById('file-status');
        const icon = document.getElementById('clip-icon');
        if (fileInput.files.length > 0) {
            status.style.display = 'block';
            icon.style.color = '#00A884';
            document.getElementById('messageInput').placeholder = "Kirim file: " + fileInput.files[0].name;
        }
    }

    function unlockAudio() {
        if (!audioUnlocked) {
            const sound = document.getElementById('notifSound');
            sound.play().then(() => {
                sound.pause();
                sound.currentTime = 0;
                audioUnlocked = true;
                document.removeEventListener('mousedown', unlockAudio);
            }).catch(e => console.log("Menunggu klik user..."));
        }
    }
    document.addEventListener('mousedown', unlockAudio);

    function startFlashTitle() {
        if (titleTimer) return;
        titleTimer = setInterval(() => {
            document.title = (document.title === originalTitle) ? "(!!!) PESAN BARU" : originalTitle;
        }, 1000);
    }

    window.onfocus = function() {
        clearInterval(titleTimer);
        titleTimer = null;
        document.title = originalTitle;
    };

    function loadChat() {
        if (!kId || !rId) return;
        const xhr = new XMLHttpRequest();
        xhr.open('GET', 'get_chat.php?kontak=' + kId + '&role=' + rId, true);
        xhr.onload = function() {
            if (this.status === 200) {
                const isAtBottom = chatBox.scrollHeight - chatBox.clientHeight <= chatBox.scrollTop + 50;
                chatBox.innerHTML = this.responseText;
                if (isAtBottom) chatBox.scrollTop = chatBox.scrollHeight;
            }
        };
        xhr.send();
    }

    function loadSidebar() {
        if (document.activeElement.id === 'contactSearch') return;

        const xhr = new XMLHttpRequest();
        xhr.open('GET', 'chat.php?ajax_sidebar=1&kontak=' + kId + '&role=' + rId, true);
        xhr.onload = function() {
            if (this.status === 200) {
                const list = document.getElementById('contactsList');
                list.innerHTML = this.responseText;

                let badges = list.querySelectorAll('.badge-unread');
                let totalUnreadBaru = 0;
                badges.forEach(b => {
                    totalUnreadBaru += parseInt(b.innerText);
                });

                if (totalUnreadBaru > totalUnreadLama) {
                    const sound = document.getElementById('notifSound');
                    sound.currentTime = 0;
                    sound.play().catch(e => console.log("Suara tertahan Autoplay Browser"));
                    startFlashTitle();
                }
                totalUnreadLama = totalUnreadBaru;
            }
        };
        xhr.send();
    }

    if (kId && rId) {
        setInterval(loadChat, 2000);
    }
    setInterval(loadSidebar, 4000);

    setTimeout(() => {
        if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
    }, 500);

    function bersihkanChat() {
        if (confirm('Yakin hapus chat?')) {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', '../hapus_chat.php?target_id=' + kId + '&target_role=' + rId, true);
            xhr.onload = function() {
                if (this.responseText.trim() === "success") {
                    chatBox.innerHTML = '<div style="text-align:center; color:#667781; font-size:12px; margin-top:20px;">Chat bersih.</div>';
                }
            };
            xhr.send();
        }
    }

    document.getElementById('contactSearch').addEventListener('input', function() {
        let keyword = this.value.toLowerCase();
        let allCards = document.querySelectorAll('.contact-card');
        allCards.forEach(card => {
            let name = card.querySelector('span').innerText.toLowerCase();
            card.style.display = (name.indexOf(keyword) > -1) ? "flex" : "none";
        });
    });
</script>