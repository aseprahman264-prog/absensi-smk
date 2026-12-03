<?php
// admin/reset_tmp.php
include '../includes/config.php';

/** @var mysqli $conn */

// Mengosongkan tabel tmprfid agar siap untuk scan baru
mysqli_query($conn, "DELETE FROM tmprfid");
echo "reset_ok";
