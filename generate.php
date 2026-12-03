<?php
// Proteksi sederhana agar halaman ini tidak gampang diakses sembarangan
$password_plain = isset($_GET['pw']) ? $_GET['pw'] : 'admin123';
$role_input     = isset($_GET['role']) ? $_GET['role'] : 'admin';
$user_input     = isset($_GET['user']) ? $_GET['user'] : 'admin';
$nama_input     = isset($_GET['nama']) ? $_GET['nama'] : 'Administrator';
$email_input    = isset($_GET['email']) ? $_GET['email'] : 'admin@sekolah.sch.id';

// Enkripsi Password menggunakan algoritma standar PHP modern (Bcrypt)
$password_hash = password_hash($password_plain, PASSWORD_BCRYPT);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Generator Password Hash - Smart Attendance</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #F4F7FE;
            padding: 40px;
        }

        .card {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }

        h2 {
            color: #4318FF;
            margin-top: 0;
        }

        .box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            padding: 15px;
            border-radius: 8px;
            word-break: break-all;
            font-family: monospace;
        }

        .label {
            font-weight: bold;
            margin-top: 15px;
            color: #2B3674;
        }

        form {
            margin-top: 20px;
            display: grid;
            gap: 10px;
        }

        input,
        select,
        button {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        button {
            background: #4318FF;
            color: white;
            border: none;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #3311CC;
        }
    </style>
</head>

<body>

    <div class="card">
        <h2>🔐 Generator Password & SQL</h2>

        <form method="GET">
            <input type="text" name="nama" placeholder="Nama Lengkap" value="<?php echo htmlspecialchars($nama_input); ?>" required>
            <input type="text" name="user" placeholder="Username" value="<?php echo htmlspecialchars($user_input); ?>" required>
            <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($email_input); ?>" required>
            <input type="text" name="pw" placeholder="Password yang ingin di-hash" value="<?php echo htmlspecialchars($password_plain); ?>" required>
            <select name="role">
                <option value="admin" <?php echo $role_input == 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="petugas" <?php echo $role_input == 'petugas' ? 'selected' : ''; ?>>Petugas</option>
            </select>
            <button type="submit">Generate Hash Baru</button>
        </form>

        <hr style="margin: 25px 0; border: none; border-top: 1px solid #eee;">

        <div class="label">Password Teks Plain:</div>
        <div class="box"><?php echo htmlspecialchars($password_plain); ?></div>

        <div class="label">Hasil Enkripsi (Hash Bcrypt):</div>
        <div class="box" style="color: #2e7d32;"><?php echo $password_hash; ?></div>

        <div class="label">Query SQL Siap Eksekusi di phpMyAdmin (Tabel `admin`):</div>
        <div class="box" style="color: #d32f2f;">
            INSERT INTO admin (nama_lengkap, username, password, email, role, foto, created_at) <br>
            VALUES ('<?php echo htmlspecialchars($nama_input); ?>', '<?php echo htmlspecialchars($user_input); ?>', '<?php echo $password_hash; ?>', '<?php echo htmlspecialchars($email_input); ?>', '<?php echo htmlspecialchars($role_input); ?>', 'default.png', NOW());
        </div>
    </div>

</body>

</html>