<?php
// Ambil mode dari URL (Pilihan Ganda atau Essai)
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'Pilihan Ganda';

// Beri tahu browser kalau ini adalah file CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Template_Soal_' . str_replace(' ', '_', $mode) . '.csv');

// Buka output stream
$output = fopen('php://output', 'w');

// LOGIKA PEMISAH KOLOM
if ($mode == 'Pilihan Ganda') {
    // Jika PG, kasih 7 kolom
    fputcsv($output, array('pertanyaan', 'pg_a', 'pg_b', 'pg_c', 'pg_d', 'pg_e', 'kunci_jawaban'));
} else {
    // Jika Essai (atau lainnya), cuma kasih 2 kolom
    fputcsv($output, array('pertanyaan', 'kunci_jawaban'));
}

fclose($output);
exit;
