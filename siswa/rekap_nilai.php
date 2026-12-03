<?php
session_start();
require_once '../includes/config.php';

// Proteksi Halaman
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

$id_siswa = $_SESSION['id_user'];

// 1. Ambil data Siswa, Kelas, dan Jurusan dengan JOIN
$query_siswa = mysqli_query($conn, "
    SELECT 
        s.nama, 
        k.nama_kelas, 
        j.nama_jurusan 
    FROM siswa s
    JOIN kelas k ON s.id_kelas = k.id_kelas
    JOIN jurusan j ON k.id_jurusan = j.id_jurusan
    WHERE s.id = '$id_siswa'
");
$data_siswa = mysqli_fetch_assoc($query_siswa);

// 2. Ambil semua Mapel
$query_mapel = mysqli_query($conn, "SELECT id, nama_mapel, kode_mapel FROM mapel ORDER BY nama_mapel ASC");

// 3. Daftar Kategori yang akan jadi KOLOM
$daftar_kategori = [
    'UH' => 'ULANGAN HARIAN',
    'STS GANJIL' => 'STS GANJIL',
    'SAS' => 'SUMATIF AKHIR',
    'STS GENAP' => 'STS GENAP',
    'AKHIR JENJANG' => 'AKHIR JENJANG',
    'TP' => 'TP'
];

include '../includes/sidebar_siswa.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rekap Nilai Rapor | SMK Premium</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4F46E5;
            --navy: #2B3674;
            --bg-body: #F4F7FE;
            --white: #ffffff;
            --danger: #FF512F;
            --text-muted: #A3AED0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-body);
            color: var(--navy);
            font-size: 14px;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
        }

        /* --- Card & Table Style --- */
        .card-custom {
            border-radius: 24px;
            border: none;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
            background: var(--white);
            margin-bottom: 30px;
        }

        .table-responsive {
            padding: 20px;
        }

        .table thead th {
            border: none;
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 1px;
            padding: 15px 10px;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            padding: 18px 10px;
            text-align: center;
            font-weight: 600;
            color: var(--navy);
            border-bottom: 1px solid #F4F7FE;
        }

        .table td:first-child {
            text-align: left;
        }

        .table-hover tbody tr:hover td {
            background-color: #F8FAFC;
        }

        /* --- Skor & Status --- */
        .score-box {
            font-size: 13px;
            font-weight: 800;
            padding: 8px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 48px;
        }

        .score-tuntas {
            background: #ECFDF5;
            color: #10B981;
        }

        .score-remedial {
            background: #FFF1F2;
            color: var(--danger);
            border: 1px solid #FECACA;
        }

        .score-empty {
            background: #F4F7FE;
            color: var(--text-muted);
        }

        .rata-final {
            font-size: 16px;
            font-weight: 800;
            color: var(--navy);
            background: #F4F7FE;
            padding: 8px 12px;
            border-radius: 10px;
        }

        .status-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 8px;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
        }

        @keyframes pulse-green {
            0% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4);
            }

            70% {
                box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        @media (max-width: 991px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">

        <div class="mb-5 p-4"
            style="background: #ffffff; border-radius: 35px; border: 1px solid #E0E5F2; box-shadow: 0 20px 40px rgba(0,0,0,0.03); position: relative; overflow: hidden;">

            <div style="position: absolute; left: 20px; bottom: -25px; font-size: 110px; font-weight: 900; color: rgba(79, 70, 229, 0.03); pointer-events: none; font-family: 'Arial Black', sans-serif; white-space: nowrap; z-index: 0;">
                REPORT
            </div>

            <div style="position: absolute; right: -30px; top: -30px; width: 200px; height: 200px; background: radial-gradient(circle, rgba(79, 70, 229, 0.07) 0%, rgba(255,255,255,0) 70%); border-radius: 50%;"></div>

            <i class="mdi mdi-rhombus-outline" style="position: absolute; right: 10%; top: 20%; font-size: 80px; color: rgba(79, 70, 229, 0.02); transform: rotate(15deg);"></i>

            <div style="z-index: 1; position: relative;">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="d-flex align-items-center">
                        <div style="position: relative; margin-right: 25px;">
                            <div style="position: absolute; inset: -5px; background: linear-gradient(135deg, #4F46E5, #9333EA); filter: blur(10px); opacity: 0.3; border-radius: 22px;"></div>
                            <div style="width: 65px; height: 65px; background: linear-gradient(135deg, #1E293B 0%, #4F46E5 100%); border-radius: 22px; display: flex; align-items: center; justify-content: center; position: relative; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 20px rgba(79, 70, 229, 0.2);">
                                <i class="mdi mdi-file-chart-outline text-white" style="font-size: 32px;"></i>
                            </div>
                        </div>

                        <div>
                            <h3 class="font-weight-bold mb-1" style="color: #2B3674; letter-spacing: -1.5px; font-size: 34px; line-height: 1;">Rekap Nilai Rapor</h3>
                            <div class="d-flex align-items-center">
                                <div style="background: #ECFDF5; color: #10B981; font-size: 10px; font-weight: 800; padding: 4px 12px; border-radius: 10px; border: 1px solid #D1FAE5; display: flex; align-items: center; margin-right: 12px; letter-spacing: 0.5px;">
                                    <span style="width: 6px; height: 6px; background: #10B981; border-radius: 50%; display: inline-block; margin-right: 6px; animation: pulse-green 2s infinite;"></span>
                                    DATA VALID
                                </div>
                                <span style="color: #A3AED0; font-size: 13px; font-weight: 600;">Tahun Ajaran <span style="color: #4F46E5;">2025/2026</span></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 40px; margin-top: 25px; padding-top: 20px; border-top: 1px solid #E0E5F2;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="font-size: 22px; color: #4F46E5; width: 45px; height: 45px; background: #F4F7FE; display: flex; align-items: center; justify-content: center; border-radius: 12px;"><i class="mdi mdi-account-circle-outline"></i></div>
                        <div>
                            <div style="font-size: 11px; color: #A3AED0; text-transform: uppercase; letter-spacing: 1px;">Siswa</div>
                            <div style="font-size: 15px; font-weight: 700; color: #2B3674;"><?= htmlspecialchars($data_siswa['nama']) ?></div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="font-size: 22px; color: #4F46E5; width: 45px; height: 45px; background: #F4F7FE; display: flex; align-items: center; justify-content: center; border-radius: 12px;"><i class="mdi mdi-door-sliding"></i></div>
                        <div>
                            <div style="font-size: 11px; color: #A3AED0; text-transform: uppercase; letter-spacing: 1px;">Kelas</div>
                            <div style="font-size: 15px; font-weight: 700; color: #2B3674;"><?= htmlspecialchars($data_siswa['nama_kelas']) ?></div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="font-size: 22px; color: #4F46E5; width: 45px; height: 45px; background: #F4F7FE; display: flex; align-items: center; justify-content: center; border-radius: 12px;"><i class="mdi mdi-shield-star-outline"></i></div>
                        <div>
                            <div style="font-size: 11px; color: #A3AED0; text-transform: uppercase; letter-spacing: 1px;">Jurusan</div>
                            <div style="font-size: 15px; font-weight: 700; color: #2B3674;"><?= htmlspecialchars($data_siswa['nama_jurusan']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-custom">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="text-left"><i class="mdi mdi-book-open-variant mr-2"></i>Mata Pelajaran</th>
                            <th><i class="mdi mdi-pencil-box-outline mr-1"></i>UH</th>
                            <th><i class="mdi mdi-calendar-clock mr-1"></i>STS_G</th>
                            <th><i class="mdi mdi-file-check mr-1"></i>SAS</th>
                            <th><i class="mdi mdi-calendar-alert mr-1"></i>STS_Gen</th>
                            <th><i class="mdi mdi-trophy-variant mr-1"></i>Akhir</th>
                            <th><i class="mdi mdi-target mr-1"></i>TP</th>
                            <th><i class="mdi mdi-sigma mr-1"></i>Rata2</th>
                            <th><i class="mdi mdi-shield-check mr-1"></i>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($mapel = mysqli_fetch_assoc($query_mapel)): ?>
                            <tr>
                                <td class="text-left">
                                    <div class="font-weight-bold text-navy" style="font-size: 14px;">
                                        <i class="mdi mdi-bookmark-outline text-primary mr-2"></i>
                                        <?= htmlspecialchars($mapel['nama_mapel']) ?>
                                    </div>
                                    <small class="text-muted ml-4"><?= htmlspecialchars($mapel['kode_mapel']) ?></small>
                                </td>
                                <?php
                                $total_skor = 0;
                                $jumlah_kategori = 0;

                                foreach ($daftar_kategori as $alias => $nama_kat):
                                    $sql_nilai = "SELECT AVG(skor) as rata_kat 
                                                  FROM nilai 
                                                  WHERE id_siswa = '$id_siswa' 
                                                  AND id_mapel = '{$mapel['id']}' 
                                                  AND (jenis_nilai LIKE '%$alias%' OR jenis_nilai LIKE '%$nama_kat%')";
                                    $q_nilai = mysqli_query($conn, $sql_nilai);
                                    $data_nilai = mysqli_fetch_assoc($q_nilai);
                                    $skor = $data_nilai['rata_kat'];

                                    if (is_null($skor)):
                                        echo '<td><span class="score-box score-empty">-</span></td>';
                                    else:
                                        $skor = round($skor);
                                        $total_skor += $skor;
                                        $jumlah_kategori++;
                                        $class = ($skor < 75) ? 'score-remedial' : 'score-tuntas';
                                        echo '<td><span class="score-box ' . $class . '">' . $skor . '</span></td>';
                                    endif;
                                endforeach;

                                // Hitung Rata-rata Akhir Mapel
                                $rata_akhir = ($jumlah_kategori > 0) ? round($total_skor / $jumlah_kategori) : 0;
                                $status_final = ($rata_akhir < 75 && $jumlah_kategori > 0) ? 'score-remedial' : 'score-tuntas';
                                $status_text = ($rata_akhir < 75 && $jumlah_kategori > 0) ? 'Remedial' : 'Tuntas';
                                $status_icon = ($rata_akhir < 75 && $jumlah_kategori > 0) ? 'mdi-alert-circle-outline' : 'mdi-check-circle-outline';

                                if ($jumlah_kategori == 0) {
                                    $rata_akhir = '-';
                                    $status_final = 'score-empty';
                                    $status_text = '-';
                                    $status_icon = 'mdi-minus';
                                }
                                ?>

                                <td><span class="rata-final"><?= $rata_akhir ?></span></td>
                                <td>
                                    <span class="status-badge <?= $status_final ?>">
                                        <i class="mdi <?= $status_icon ?> mr-1"></i><?= $status_text ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>