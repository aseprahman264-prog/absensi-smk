<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$id_login     = $_SESSION['id_user'] ?? $_SESSION['id'] ?? null;
$role_login   = $_SESSION['role'] ?? 'siswa';
$current_page = basename($_SERVER['PHP_SELF']);

$get_kontak = isset($_GET['kontak']) ? $_GET['kontak'] : '';
$get_role   = isset($_GET['role']) ? $_GET['role'] : '';

// --- HITUNG TOTAL PESAN UNREAD UNTUK BADGE ---
$q_total_unread = mysqli_query($conn, "SELECT COUNT(*) as total FROM pesan 
                                       WHERE id_penerima = '$id_login' 
                                         AND role_penerima = '$role_login' 
                                         AND status_pesan = 'unread'");
$row_total_unread = $q_total_unread ? mysqli_fetch_assoc($q_total_unread) : ['total' => 0];
$total_unread_all = (int)($row_total_unread['total'] ?? 0);

// Endpoint JSON cek unread real-time
if (isset($_GET['ajax_unread'])) {
    header('Content-Type: application/json');
    echo json_encode(['unread' => $total_unread_all]);
    exit;
}

// --- LOGIKA KIRIM PESAN ---
if (isset($_POST['send'])) {
    $penerima      = mysqli_real_escape_string($conn, $_POST['id_penerima']);
    $role_p_target = mysqli_real_escape_string($conn, $_POST['role_penerima']);
    $msg           = mysqli_real_escape_string($conn, $_POST['message']);
    $file_lampiran = null;

    if (!empty($_FILES['attachment']['name'])) {
        $filename = time() . '_' . $_FILES['attachment']['name'];
        $path     = "../assets/img/chat/" . $filename;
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

// --- FUNGSI RENDER DAFTAR CHAT AKTIF (1 BARIS PER KONTAK) ---
function renderKontakChat($conn, $id_login, $role_login, $get_kontak, $get_role)
{
    $sql_users = "
        SELECT id_user AS id, nama_lengkap AS nama, 'admin' AS role, foto FROM admin 
        UNION ALL SELECT id, nama, 'guru' AS role, foto FROM guru 
        UNION ALL SELECT id, nama, 'siswa' AS role, foto FROM siswa
    ";
    $q_users = mysqli_query($conn, $sql_users);

    $list_chat = [];

    if ($q_users && mysqli_num_rows($q_users) > 0) {
        while ($u = mysqli_fetch_assoc($q_users)) {
            if ($u['id'] == $id_login && $u['role'] == $role_login) continue;

            $u_id   = $u['id'];
            $u_role = $u['role'];

            $sql_msg = "SELECT isi_pesan, tanggal_kirim, id_pengirim, role_pengirim, file_lampiran 
                        FROM pesan 
                        WHERE (id_pengirim = '$id_login' AND role_pengirim = '$role_login' AND id_penerima = '$u_id' AND role_penerima = '$u_role')
                           OR (id_pengirim = '$u_id' AND role_pengirim = '$u_role' AND id_penerima = '$id_login' AND role_penerima = '$role_login')
                        ORDER BY id_pesan DESC LIMIT 1";

            $q_msg = mysqli_query($conn, $sql_msg);

            if ($q_msg && mysqli_num_rows($q_msg) > 0) {
                $last_msg = mysqli_fetch_assoc($q_msg);

                $sql_unread = "SELECT COUNT(*) as unread FROM pesan 
                               WHERE id_pengirim = '$u_id' AND role_pengirim = '$u_role' 
                                 AND id_penerima = '$id_login' AND role_penerima = '$role_login' 
                                 AND status_pesan = 'unread'";
                $q_unread   = mysqli_query($conn, $sql_unread);
                $unread_row = mysqli_fetch_assoc($q_unread);

                $list_chat[] = [
                    'id'            => $u['id'],
                    'nama'          => $u['nama'],
                    'role'          => $u['role'],
                    'foto'          => $u['foto'],
                    'isi_pesan'     => $last_msg['isi_pesan'] ?: 'Lampiran File',
                    'tanggal_kirim' => $last_msg['tanggal_kirim'],
                    'id_pengirim'   => $last_msg['id_pengirim'],
                    'role_pengirim' => $last_msg['role_pengirim'],
                    'jml_unread'    => (int)($unread_row['unread'] ?? 0)
                ];
            }
        }
    }

    usort($list_chat, function ($a, $b) {
        return strtotime($b['tanggal_kirim']) - strtotime($a['tanggal_kirim']);
    });

    if (!empty($list_chat)) {
        foreach ($list_chat as $row) {
            $active = ($get_kontak == $row['id'] && $get_role == $row['role']) ? 'active' : '';

            $folder = ($row['role'] == 'admin') ? 'users' : $row['role'];
            $src = (!empty($row['foto']) && file_exists("../assets/img/" . $folder . "/" . $row['foto']))
                ? "../assets/img/" . $folder . "/" . $row['foto']
                : 'https://api.dicebear.com/7.x/micah/svg?seed=' . urlencode($row['nama']);

            $prefix_msg = ($row['id_pengirim'] == $id_login && $row['role_pengirim'] == $role_login)
                ? '<span style="color:#2563EB; font-weight:700;">Anda: </span>'
                : '';

            echo '<a href="?kontak=' . $row['id'] . '&role=' . $row['role'] . '" class="contact-card ' . $active . '">';
            echo '<img src="' . $src . '" class="avatar-wa">';
            echo '<div style="flex: 1; overflow: hidden;">';
            echo '<div style="display: flex; justify-content: space-between; align-items: baseline;">';
            echo '<span style="font-weight: 700; color: #0F172A; font-size: 13.5px;">' . htmlspecialchars($row['nama']) . ' <small style="font-size:9.5px; color:#64748B;">(' . ucfirst($row['role']) . ')</small></span>';
            echo '<div style="display: flex; flex-direction: column; align-items: flex-end;">';
            echo '<small style="color: ' . ($row['jml_unread'] > 0 ? '#2563EB' : '#94A3B8') . '; font-size: 10.5px; font-weight:600;">' . (!empty($row['tanggal_kirim']) ? date('H:i', strtotime($row['tanggal_kirim'])) : '') . '</small>';

            if ($row['jml_unread'] > 0) {
                echo '<span class="badge-unread" style="background:#2563EB; color:white; min-width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:9.5px; font-weight:bold; margin-top:2px;">' . $row['jml_unread'] . '</span>';
            }

            echo '</div></div>';
            echo '<div style="font-size: 12.5px; color: #64748B; white-space: nowrap; text-overflow: ellipsis; overflow: hidden; margin-top:2px;">' . $prefix_msg . htmlspecialchars($row['isi_pesan']) . '</div>';
            echo '</div></a>';
        }
    } else {
        echo '<div class="text-center py-5 px-3 text-muted">
                <i class="fi fi-rr-comments text-muted mb-2" style="font-size:32px; opacity:0.3;"></i>
                <p class="small font-weight-bold mb-1">Belum ada obrolan</p>
                <small class="d-block" style="font-size:11px;">Klik tombol <b>"Chat Baru"</b> di atas untuk mulai percakapan.</small>
              </div>';
    }
}

if (isset($_GET['ajax_sidebar'])) {
    renderKontakChat($conn, $id_login, $role_login, $get_kontak, $get_role);
    exit;
}

$q_all_users = mysqli_query($conn, "
    SELECT id_user AS id, nama_lengkap AS nama, 'admin' AS role, foto FROM admin 
    UNION SELECT id, nama, 'guru' AS role, foto FROM guru 
    UNION SELECT id, nama, 'siswa' AS role, foto FROM siswa
    ORDER BY nama ASC
");

include '../includes/sidebar_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Pesan | Smart Attendance</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/uicons-solid-rounded/css/uicons-solid-rounded.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            background-color: #F4F7FE;
            margin: 0;
            color: #1B2559;
            font-size: 12.5px;
        }

        a,
        a:hover {
            text-decoration: none !important;
            color: inherit;
        }

        .main-content {
            margin-left: 280px;
            padding: 24px;
            width: calc(100% - 280px);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        .chat-wrapper {
            display: flex;
            height: calc(100vh - 95px);
            background: #FFFFFF;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            border: 1px solid #F1F5F9;
        }

        .contacts-side {
            width: 360px;
            border-right: 1px solid #F1F5F9;
            display: flex;
            flex-direction: column;
            background: white;
        }

        .side-header {
            padding: 16px;
            background: #F8FAFC;
            border-bottom: 1px solid #F1F5F9;
        }

        .search-wrapper {
            background: white;
            border-radius: 12px;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #E2E8F0;
        }

        .search-wrapper input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 12px;
            background: transparent;
            font-weight: 600;
        }

        .contacts-list {
            flex: 1;
            overflow-y: auto;
        }

        .contact-card {
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid #F8FAFC;
            transition: 0.2s ease;
            cursor: pointer;
        }

        .contact-card:hover {
            background: #F8FAFC;
        }

        .contact-card.active {
            background: #EFF6FF;
            border-left: 4px solid #2563EB;
        }

        .avatar-wa {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            object-fit: cover;
            flex-shrink: 0;
            background: #F1F5F9;
            border: 1.5px solid #E2E8F0;
        }

        .main-chat {
            flex: 1;
            display: flex;
            flex-direction: column;
            background-color: #F8FAFC;
        }

        .chat-head {
            padding: 12px 20px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #F1F5F9;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }

        .chat-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .msg-bubble-container {
            display: flex;
            flex-direction: column;
            width: 100%;
        }

        .msg-bubble-container.me {
            align-items: flex-end;
        }

        .msg-bubble-container.you {
            align-items: flex-start;
        }

        .msg-bubble {
            max-width: 68%;
            padding: 10px 14px;
            font-size: 12.5px;
            position: relative;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
            line-height: 1.45;
            font-weight: 500;
        }

        .msg-bubble-container.me .msg-bubble {
            background: #EFF6FF;
            color: #1E293B;
            border-radius: 16px 16px 2px 16px;
            border: 1px solid #DBEAFE;
        }

        .msg-bubble-container.you .msg-bubble {
            background: #FFFFFF;
            color: #1E293B;
            border-radius: 16px 16px 16px 2px;
            border: 1px solid #F1F5F9;
        }

        .msg-meta {
            font-size: 9.5px;
            color: #94A3B8;
            margin-top: 4px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .msg-bubble-container.me .msg-meta {
            justify-content: flex-end;
        }

        .chat-input-area {
            padding: 12px 16px;
            background: white;
            display: flex;
            align-items: center;
            gap: 10px;
            border-top: 1px solid #F1F5F9;
        }

        .input-box-wrapper {
            flex: 1;
            background: #F8FAFC;
            border-radius: 12px;
            padding: 8px 14px;
            border: 1px solid #E2E8F0;
        }

        .input-box-wrapper input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 12.5px;
            background: transparent;
            font-weight: 500;
        }

        .btn-send-wa {
            color: white;
            background: linear-gradient(135deg, #2563EB, #1D4ED8);
            width: 40px;
            height: 40px;
            border-radius: 12px;
            cursor: pointer;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
            transition: all 0.2s ease;
        }

        /* BADGE NOTIFIKASI PESAN MASUK */
        .nav-badge-notif {
            position: absolute;
            top: -5px;
            right: -9px;
            background: #EF4444;
            color: #FFFFFF !important;
            font-size: 9px;
            font-weight: 800;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #FFFFFF;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.45);
            line-height: 1;
        }

        @media (max-width: 992px) {
            body {
                padding-bottom: 75px;
            }

            .sidebar,
            .mobile-toggle,
            .sidebar-overlay {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 15px !important;
            }

            .chat-wrapper {
                height: calc(100vh - 95px);
                border-radius: 20px;
            }

            <?php if (!empty($get_kontak) && !empty($get_role)): ?>.contacts-side {
                display: none !important;
            }

            .main-chat {
                display: flex !important;
                width: 100%;
            }

            <?php else: ?>.contacts-side {
                width: 100% !important;
                display: flex !important;
            }

            .main-chat {
                display: none !important;
            }

            <?php endif; ?>

            /* BOTTOM NAV IDENTIK DENGAN DASHBOARD.PHP */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 65px;
                background: white;
                display: flex;
                align-items: center;
                justify-content: space-around;
                border-radius: 20px 20px 0 0;
                box-shadow: 0 -5px 25px rgba(0, 0, 0, 0.08);
                z-index: 1000;
            }

            .nav-item-mobile {
                display: flex;
                flex-direction: column;
                align-items: center;
                color: #A3AED0;
                text-decoration: none !important;
                font-size: 10px;
                font-weight: 600;
                transition: all 0.2s ease;
            }

            .nav-icon-wrap {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .nav-item-mobile i {
                font-size: 19px;
                margin-bottom: 3px;
                transition: all 0.2s ease;
            }

            .nav-item-mobile[data-nav="home"] i {
                color: #3B82F6;
            }

            .nav-item-mobile[data-nav="jadwal"] i {
                color: #10B981;
            }

            .nav-item-mobile[data-nav="presensi"] i {
                color: #7A52F4;
            }

            .nav-item-mobile[data-nav="pesan"] i {
                color: #FF9100;
            }

            .nav-item-mobile[data-nav="profil"] i {
                color: #EC4899;
            }

            .nav-item-mobile.active {
                color: #1B2559 !important;
                font-weight: 700;
            }

            .nav-item-mobile.active i {
                transform: translateY(-2px) scale(1.15);
            }
        }

        @media (min-width: 993px) {
            .bottom-nav {
                display: none !important;
            }
        }
    </style>
</head>

<body>

    <div class="main-content">
        <div class="chat-wrapper">

            <!-- KONTAK SIDEBAR -->
            <div class="contacts-side">
                <div class="side-header">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="font-weight-bold mb-0 text-dark" style="font-size: 14px;">
                            <i class="fi fi-rr-comments text-primary mr-2"></i>Pesan Siswa
                        </h6>
                        <button class="btn btn-primary btn-sm font-weight-bold px-2 py-1" style="border-radius:8px; font-size:11px; background: linear-gradient(135deg, #2563EB, #1D4ED8); border:none;" data-toggle="modal" data-target="#modalNewChat">
                            <i class="fi fi-rr-plus mr-1"></i> Chat Baru
                        </button>
                    </div>
                    <div class="search-wrapper">
                        <i class="fi fi-rr-search text-muted" style="font-size: 12px;"></i>
                        <input type="text" id="contactSearch" placeholder="Cari percakapan...">
                    </div>
                </div>

                <div class="contacts-list" id="contactsList">
                    <?php renderKontakChat($conn, $id_login, $role_login, $get_kontak, $get_role); ?>
                </div>
            </div>

            <!-- MAIN CHAT AREA -->
            <div class="main-chat">
                <?php if (!empty($get_kontak) && !empty($get_role)):
                    $table    = ($get_role == 'admin') ? 'admin' : (($get_role == 'guru') ? 'guru' : 'siswa');
                    $id_col   = ($get_role == 'admin') ? 'id_user' : 'id';
                    $name_col = ($get_role == 'admin') ? 'nama_lengkap' : 'nama';
                    $q_user   = mysqli_query($conn, "SELECT $name_col as nama, foto FROM $table WHERE $id_col = '$get_kontak'");
                    $user     = mysqli_fetch_assoc($q_user);
                    if ($user):
                        $folder_target = ($get_role == 'admin') ? 'users' : $get_role;
                        $src_target = (!empty($user['foto']) && file_exists("../assets/img/$folder_target/" . $user['foto']))
                            ? "../assets/img/$folder_target/" . $user['foto']
                            : 'https://api.dicebear.com/7.x/micah/svg?seed=' . urlencode($user['nama']);
                ?>
                        <div class="chat-head">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <a href="chat.php" class="d-lg-none mr-1" style="font-size: 16px; color: #2563EB;">
                                    <i class="fi fi-rr-angle-left"></i>
                                </a>
                                <img src="<?= $src_target ?>" class="avatar-wa" style="width: 38px; height: 38px;">
                                <div>
                                    <span style="font-weight: 700; font-size: 13.5px; color: #0F172A;"><?= htmlspecialchars($user['nama']) ?></span>
                                    <small style="color: #10B981; display: block; font-size: 10px; font-weight: 700;">
                                        <i class="fi fi-sr-bullet" style="font-size: 8px; vertical-align: middle;"></i> Terhubung
                                    </small>
                                </div>
                            </div>
                            <i class="fi fi-rr-trash text-muted" onclick="bersihkanChat()" style="font-size: 16px; cursor: pointer;" title="Hapus Riwayat Chat"></i>
                        </div>

                        <div class="chat-content" id="chatBox"></div>

                        <form action="" method="POST" enctype="multipart/form-data" class="chat-input-area">
                            <input type="hidden" name="id_penerima" value="<?= $get_kontak ?>">
                            <input type="hidden" name="role_penerima" value="<?= $get_role ?>">

                            <label for="file-input" style="cursor: pointer; margin-bottom: 0;">
                                <i class="fi fi-rr-paperclip text-muted" id="clip-icon" style="font-size: 18px;"></i>
                            </label>
                            <input type="file" name="attachment" id="file-input" style="display: none;" onchange="previewFile()">

                            <div class="input-box-wrapper">
                                <input type="text" name="message" id="messageInput" placeholder="Ketik pesan..." autocomplete="off" autofocus>
                                <div id="file-status" style="display:none; font-size: 9.5px; color: #10B981; margin-top: 2px; font-weight:700;">
                                    <i class="fi fi-rr-check"></i> File terlampir
                                </div>
                            </div>
                            <button type="submit" name="send" class="btn-send-wa"><i class="fi fi-rr-paper-plane"></i></button>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">Kontak tidak ditemukan.</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #94A3B8; background: #F8FAFC;">
                        <i class="fi fi-rr-comments" style="font-size: 64px; opacity: 0.15; color: #2563EB;"></i>
                        <h6 style="margin-top: 14px; font-weight: 700; color: #0F172A;">Pusat Pesan Smart School</h6>
                        <p style="font-size: 11.5px; color: #64748B;">Pilih obrolan di sebelah kiri atau buat pesan baru.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- MODAL MULAI CHAT BARU -->
    <div class="modal fade" id="modalNewChat" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title font-weight-bold text-dark">Mulai Obrolan Baru</h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="text" id="searchNewUser" class="form-control mb-3 font-weight-semibold" style="border-radius:10px; font-size:12px; background:#F8FAFC;" placeholder="Cari nama guru, admin, atau siswa...">

                    <div style="max-height: 320px; overflow-y: auto;" id="listNewUsers">
                        <?php while ($u = mysqli_fetch_assoc($q_all_users)):
                            if ($u['id'] == $id_login && $u['role'] == $role_login) continue;
                            $folder_u = ($u['role'] == 'admin') ? 'users' : $u['role'];
                            $src_u = (!empty($u['foto']) && file_exists("../assets/img/$folder_u/" . $u['foto']))
                                ? "../assets/img/$folder_u/" . $u['foto']
                                : 'https://api.dicebear.com/7.x/micah/svg?seed=' . urlencode($u['nama']);
                        ?>
                            <a href="?kontak=<?= $u['id'] ?>&role=<?= $u['role'] ?>" class="user-row-item d-flex align-items-center p-2 mb-1 text-dark" style="border-radius:10px; transition:0.2s;">
                                <img src="<?= $src_u ?>" class="avatar-wa mr-2" style="width:36px; height:36px;">
                                <div>
                                    <div class="font-weight-bold" style="font-size:12.5px;"><?= htmlspecialchars($u['nama']) ?></div>
                                    <small class="text-muted" style="font-size:10px;"><?= ucfirst($u['role']) ?></small>
                                </div>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BOTTOM NAVIGATION BAR MOBILE (IDENTIK DENGAN DASHBOARD.PHP) -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item-mobile <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>" data-nav="home">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-home"></i>
            </div>
            <span>Beranda</span>
        </a>
        <a href="jadwal.php" class="nav-item-mobile <?= ($current_page == 'jadwal.php') ? 'active' : ''; ?>" data-nav="jadwal">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar"></i>
            </div>
            <span>Jadwal</span>
        </a>
        <a href="kehadiran.php" class="nav-item-mobile <?= ($current_page == 'kehadiran.php') ? 'active' : ''; ?>" data-nav="presensi">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-calendar-check" style="font-size: 22px;"></i>
            </div>
            <span>Presensi</span>
        </a>
        <a href="chat.php" class="nav-item-mobile <?= ($current_page == 'chat.php') ? 'active' : ''; ?>" data-nav="pesan">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-comments"></i>
                <span id="badgeNavPesan" class="nav-badge-notif" style="<?= $total_unread_all > 0 ? '' : 'display:none;' ?>">
                    <?= $total_unread_all > 99 ? '99+' : $total_unread_all ?>
                </span>
            </div>
            <span>Pesan</span>
        </a>
        <a href="profil.php" class="nav-item-mobile <?= ($current_page == 'profil.php') ? 'active' : ''; ?>" data-nav="profil">
            <div class="nav-icon-wrap">
                <i class="fi fi-rr-user"></i>
            </div>
            <span>Profil</span>
        </a>
    </div>

    <audio id="notifSound" preload="auto">
        <source src="../assets/audio/notif.mp3" type="audio/mpeg">
    </audio>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const chatBox = document.getElementById('chatBox');
        const kId = "<?= $get_kontak ?>";
        const rId = "<?= $get_role ?>";
        let totalUnreadLama = <?= $total_unread_all ?>;
        let audioUnlocked = false;
        let titleTimer = null;
        const originalTitle = document.title;

        function previewFile() {
            const fileInput = document.getElementById('file-input');
            const status = document.getElementById('file-status');
            const icon = document.getElementById('clip-icon');
            if (fileInput.files.length > 0) {
                status.style.display = 'block';
                icon.style.color = '#2563EB';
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
                }).catch(e => {});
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

        function updateBadgePesan(total) {
            const badgeNav = document.getElementById('badgeNavPesan');
            if (!badgeNav) return;
            if (total > 0) {
                badgeNav.innerText = total > 99 ? '99+' : total;
                badgeNav.style.display = 'inline-flex';
            } else {
                badgeNav.style.display = 'none';
            }
        }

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
                        totalUnreadBaru += parseInt(b.innerText) || 0;
                    });

                    updateBadgePesan(totalUnreadBaru);

                    if (totalUnreadBaru > totalUnreadLama) {
                        const sound = document.getElementById('notifSound');
                        sound.currentTime = 0;
                        sound.play().catch(e => {});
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
            if (confirm('Bersihkan riwayat obrolan ini?')) {
                const xhr = new XMLHttpRequest();
                xhr.open('GET', '../hapus_chat.php?target_id=' + kId + '&target_role=' + rId, true);
                xhr.onload = function() {
                    if (this.responseText.trim() === "success") {
                        chatBox.innerHTML = '<div class="text-center text-muted small py-3">Obrolan dibersihkan.</div>';
                    }
                };
                xhr.send();
            }
        }

        document.getElementById('contactSearch').addEventListener('input', function() {
            let keyword = this.value.toLowerCase();
            let cards = document.querySelectorAll('.contact-card');
            cards.forEach(card => {
                let name = card.innerText.toLowerCase();
                card.style.display = (name.includes(keyword)) ? "flex" : "none";
            });
        });

        document.getElementById('searchNewUser').addEventListener('input', function() {
            let keyword = this.value.toLowerCase();
            let items = document.querySelectorAll('.user-row-item');
            items.forEach(item => {
                let name = item.innerText.toLowerCase();
                item.style.display = (name.includes(keyword)) ? "flex" : "none";
            });
        });
    </script>
</body>

</html>