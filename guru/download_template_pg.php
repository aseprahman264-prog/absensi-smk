<?php
// guru/download_template_pg.php
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=Template_Soal_Pilihan_Ganda.csv");

$output = fopen("php://output", "w");

// Header Kolom khusus PG
fputcsv($output, ['No', 'Teks Pertanyaan Soal', 'Opsi Jawaban A', 'Opsi Jawaban B', 'Opsi Jawaban C', 'Opsi Jawaban D', 'Opsi Jawaban E', 'Kunci Jawaban (A/B/C/D/E)']);

// Baris Contoh Data
fputcsv($output, [
    '1',
    'Apa singkatan dari HTML dalam pemrograman web?',
    'Hypertext Markup Language',
    'Hyperlink Text Machine Language',
    'High Text Transfer Language',
    'Hyper Transfer Markup Level',
    'Home Tool Markup Language',
    'A'
]);

fputcsv($output, [
    '2',
    'Tag HTML yang digunakan untuk membuat judul utama adalah...',
    '<h1>',
    '<p>',
    '<div>',
    '<span>',
    '<a>',
    'A'
]);

fclose($output);
exit;
