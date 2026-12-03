<?php
// guru/download_template_essai.php
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=Template_Soal_Essai.csv");

$output = fopen("php://output", "w");

// Header Kolom khusus Essai
fputcsv($output, ['No', 'Teks Pertanyaan Soal', 'Kunci Jawaban Acuan (Persentase Similarity)']);

// Baris Contoh Data
fputcsv($output, [
    '1',
    'Jelaskan fungsi utama dari tag <head> dalam struktur dokumen HTML!',
    'Tag head berfungsi untuk menyimpan metadata dokumen seperti judul halaman, stylesheet CSS, script JavaScript, serta informasi SEO.'
]);

fputcsv($output, [
    '2',
    'Jelaskan perbedaan mendasar antara method GET dan POST pada form HTML!',
    'Method GET mengirimkan data melalui URL sehingga terlihat oleh pengguna, sedangkan method POST mengirimkan data secara tersembunyi di dalam HTTP request body.'
]);

fclose($output);
exit;
