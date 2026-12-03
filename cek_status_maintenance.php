<?php
include 'includes/config.php';
$q = mysqli_query($conn, "SELECT value FROM settings WHERE nama_setting = 'maintenance_mode'");
$row = mysqli_fetch_assoc($q);
echo $row['value']; // Outputnya hanya: off
