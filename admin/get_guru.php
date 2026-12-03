<?php
include '../includes/config.php';

$query = mysqli_query($conn, "SELECT id_guru, nama_guru FROM guru ORDER BY nama_guru ASC");
$data_guru = array(); // Pakai array() gaya lama biar aman

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $data_guru[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode($data_guru);
