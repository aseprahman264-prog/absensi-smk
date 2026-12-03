<?php
include '../includes/config.php';

/** @var mysqli $conn */

if (isset($_POST['nokartu'])) {
    $scan_id = mysqli_real_escape_string($conn, $_POST['nokartu']);

    // 1. CEK: Apakah ID ini SUDAH terdaftar sebagai QR milik seseorang?
    // Ini untuk mencegah 1 QR dipakai 2 orang berbeda.
    $query_eksisting = "SELECT nama FROM guru WHERE uid_qr = '$scan_id'
                        UNION
                        SELECT nama FROM siswa WHERE uid_qr = '$scan_id'";
    $res_eksisting = mysqli_query($conn, $query_eksisting);

    if (mysqli_num_rows($res_eksisting) > 0) {
        $data_qr = mysqli_fetch_assoc($res_eksisting);
        echo json_encode([
            'status' => 'registered', // Status khusus: QR ini sudah ada pemiliknya
            'name' => $data_qr['nama']
        ]);
        exit;
    }

    // 2. CARI PEMILIK: Jika QR belum terdaftar, cek apakah SCAN_ID ini adalah 
    // UID RFID atau UID FACE milik user yang sudah ada (untuk migrasi/nambah mode)
    $query_cari = "SELECT nama, 'guru' as role FROM guru WHERE uid_rfid = '$scan_id' OR uid_face = '$scan_id'
                   UNION
                   SELECT nama, 'siswa' as role FROM siswa WHERE uid_rfid = '$scan_id' OR uid_face = '$scan_id'";

    $result_cari = mysqli_query($conn, $query_cari);

    // Bersihkan log lama & Masukkan log baru
    mysqli_query($conn, "DELETE FROM tmprfid WHERE tipe = 'QR'");
    mysqli_query($conn, "INSERT INTO tmprfid (nokartu, tipe) VALUES ('$scan_id', 'QR')");

    if (mysqli_num_rows($result_cari) > 0) {
        $user = mysqli_fetch_assoc($result_cari);

        echo json_encode([
            'status' => 'recognized', // Pemilik ada (lewat RFID/Face), tawarkan update ke QR
            'name' => $user['nama'],
            'role' => $user['role'],
            'generated_id' => $scan_id
        ]);
    } else {
        // 3. Jika benar-benar ID baru (belum ada di RFID, QR, maupun FACE)
        echo json_encode([
            'status' => 'success', // User baru total
            'generated_id' => $scan_id
        ]);
    }
}
