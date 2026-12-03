<?php
// lms/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login di LMS / Sistem Utama
if (!isset($_SESSION['login'])) {
    // Jika belum login, arahkan ke login LMS atau login utama
    header("Location: ../login.php");
    exit;
}

$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'] ?? 'Siswa';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard LMS - Learning Management System</title>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 40px;
        }

        .welcome-card {
            background: #fff;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
        }

        .btn-back {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #0084FF;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="welcome-card">
        <i class="uil uil-graduation-cap" style="font-size: 60px; color: #FF512F;"></i>
        <h2>Selamat Datang di Portal LMS</h2>
        <p>Halo <strong><?php echo htmlspecialchars($nama_user); ?></strong> (Role: <?php echo htmlspecialchars($role_user); ?>), Anda berhasil masuk ke ruang kelas digital.</p>
        <a href="../index.php" class="btn-back"><i class="uil uil-arrow-left"></i> Kembali ke Landing Page</a>
    </div>

</body>

</html>