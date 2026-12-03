<?php
include 'includes/config.php';

// 1. Bersihkan tabel user dulu biar gak duplikat
mysqli_query($conn, "DELETE FROM admin");

// 2. Buat password hash baru untuk 'admin123'
$pass_asli = "admin123";
$pass_hash = password_hash($pass_asli, PASSWORD_DEFAULT);

// 3. Masukkan ke database
$query = "INSERT INTO users (nama_lengkap, username, password, role) 
          VALUES ('Super Admin', 'admin', '$pass_hash', 'admin')";

if (mysqli_query($conn, $query)) {
    echo "<h3>✅ RESET BERHASIL, BESTIW!</h3>";
    echo "Sekarang login pakai:<br>";
    echo "Username: <b>admin</b><br>";
    echo "Password: <b>admin123</b><br><br>";
    echo "<a href='login.php'>Klik di sini untuk ke halaman Login</a>";
} else {
    echo "❌ Waduh, gagal reset: " . mysqli_error($conn);
}
