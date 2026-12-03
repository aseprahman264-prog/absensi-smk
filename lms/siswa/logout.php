<?php
// lms/siswa/logout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Unset session spesifik LMS
unset($_SESSION['lms_login']);
unset($_SESSION['lms_username']);
unset($_SESSION['lms_role']);
unset($_SESSION['nis']);

// 2. Bersihkan seluruh session & cookie
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

// 3. Redirect dari lms/siswa/ ke lms-info.php di folder root (Tanda petik sudah diperbaiki)
header("Location: ../../lms-info.php");
exit;
