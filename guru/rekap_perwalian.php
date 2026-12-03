<?php
session_start();
include '../includes/config.php';
include '../includes/header.php';
include '../includes/sidebar.php';

// ASUMSI: Wali kelas login dan sistem tahu dia wali kelas mana.
// Misal kita ambil contoh ID Kelas dari session atau GET
$id_kelas_wali = "1"; // Ini nanti diganti sesuai session wali kelasnya

// 1. Ambil Nama Kelas & Wali
$kelas_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas_wali'"));

// 2. Ambil Semua Mapel untuk jadi Header Tabel
$list_mapel = mysqli_query($conn, "SELECT * FROM mapel ORDER BY nama_mapel ASC");
$mapels = [];
while ($m = mysqli_fetch_assoc($list_mapel)) {
    $mapels[] = $m;
}
?>

<style>
    .table-luxury {
        border-collapse: separate;
        border-spacing: 0 10px;
        width: 100%;
    }

    .table-luxury thead th {
        background: #f8f9fe;
        color: #8F9BBA;
        font-size: 11px;
        text-transform: uppercase;
        padding: 15px;
        border: none;
        text-align: center;
    }

    .tr-sultan {
        background: white;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.02);
        transition: 0.3s;
    }

    .tr-sultan:hover {
        transform: scale(1.005);
        box-shadow: 0 10px 25px rgba(67, 24, 255, 0.1);
    }

    .tr-sultan td {
        padding: 15px;
        border: none;
        text-align: center;
        color: #2D3748;
        font-weight: 600;
    }

    .tr-sultan td:first-child {
        border-radius: 15px 0 0 15px;
        text-align: left;
        background: #fcfcff;
    }

    .tr-sultan td:last-child {
        border-radius: 0 15px 15px 0;
    }

    .score-badge {
        width: 40px;
        height: 40px;
        line-height: 40px;
        border-radius: 12px;
        display: inline-block;
        background: #F4F7FE;
        color: #4318FF;
        font-weight: 800;
    }

    .score-empty {
        color: #CBD5E0;
        font-weight: 400;
        font-size: 12px;
    }
</style>

<div class="main-content" style="padding: 40px;">

    <div class="mb-5 animate__animated animate__fadeIn">
        <h1 class="font-weight-bold" style="letter-spacing: -2px;">Rekap <span class="text-primary">Perwalian</span></h1>
        <p class="text-muted font-weight-bold">
            <i class="mdi mdi-account-star text-warning"></i> Kelas: <?= $kelas_info['nama_kelas'] ?>
            <span class="mx-2">|</span>
            <i class="mdi mdi-account-tie text-primary"></i> Wali: <?= $kelas_info['wali_kelas'] ?>
        </p>
    </div>

    <div class="glass-card p-4 animate__animated animate__fadeInUp">
        <div class="table-responsive">
            <table class="table-luxury">
                <thead>
                    <tr>
                        <th style="text-align: left; width: 250px;">Nama Siswa</th>
                        <?php foreach ($mapels as $mp): ?>
                            <th><?= $mp['nama_mapel'] ?></th>
                        <?php endforeach; ?>
                        <th class="text-primary">RATA-RATA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Ambil semua siswa di kelas ini
                    $q_siswa = mysqli_query($conn, "SELECT * FROM siswa WHERE id_kelas = '$id_kelas_wali' ORDER BY nama ASC");
                    while ($s = mysqli_fetch_assoc($q_siswa)):
                        $total_nilai = 0;
                        $jumlah_mapel_ada_nilai = 0;
                    ?>
                        <tr class="tr-sultan">
                            <td class="font-weight-bold">
                                <?= $s['nama'] ?><br>
                                <small class="text-muted" style="font-size: 10px;">NIS: <?= $s['nis'] ?></small>
                            </td>

                            <?php foreach ($mapels as $mp):
                                $id_s = $s['id'];
                                $id_m = $mp['id'];

                                // QUERY SAKTI: Ambil rata-rata nilai siswa untuk mapel ini (dari semua jenis nilai)
                                $q_n = mysqli_query($conn, "SELECT AVG(skor) as rata FROM nilai WHERE id_siswa='$id_s' AND id_mapel='$id_m'");
                                $dn = mysqli_fetch_assoc($q_n);
                                $nilai = ($dn['rata']) ? round($dn['rata']) : 0;

                                if ($nilai > 0) {
                                    $total_nilai += $nilai;
                                    $jumlah_mapel_ada_nilai++;
                                }
                            ?>
                                <td>
                                    <?php if ($nilai > 0): ?>
                                        <div class="score-badge shadow-sm"><?= $nilai ?></div>
                                    <?php else: ?>
                                        <span class="score-empty">--</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>

                            <td>
                                <?php
                                $rerata_akhir = ($jumlah_mapel_ada_nilai > 0) ? round($total_nilai / $jumlah_mapel_ada_nilai, 1) : 0;
                                ?>
                                <div class="badge badge-primary p-2 shadow-sm" style="border-radius: 10px; font-size: 14px; width: 50px;">
                                    <?= $rerata_akhir ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>