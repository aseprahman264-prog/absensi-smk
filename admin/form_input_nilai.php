<?php
session_start();
include '../includes/config.php';
include '../includes/header.php';
include '../includes/sidebar.php';

$id_kelas = $_GET['id_kelas'];
$id_mapel = $_GET['id_mapel'];
$jenis_nilai = $_GET['jenis_nilai'];

$kelas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id_kelas = '$id_kelas'"));
$mapel = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mapel WHERE id = '$id_mapel'"));

// Ambil semua siswa di kelas tersebut beserta nilai mereka jika sudah ada
$sql = "SELECT s.id as id_siswa, s.nama, s.nis, n.skor 
        FROM siswa s 
        LEFT JOIN nilai n ON s.id = n.id_siswa 
        AND n.id_mapel = '$id_mapel' 
        AND n.jenis_nilai = '$jenis_nilai'
        WHERE s.id_kelas = '$id_kelas' 
        ORDER BY s.nama ASC";
$res = mysqli_query($conn, $sql);
?>

<style>
    :root {
        --primary-grad: linear-gradient(135deg, #4318FF 0%, #707EFE 100%);
        --bg-light: #F4F7FE;
    }

    body {
        background: var(--bg-light);
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .form-container {
        max-width: 900px;
        margin: 20px auto;
        background: white;
        border-radius: 40px;
        padding: 40px;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.03);
    }

    .input-score {
        width: 80px;
        height: 45px;
        background: #F4F7FE;
        border: 2px solid transparent;
        border-radius: 12px;
        text-align: center;
        font-weight: 800;
        font-size: 16px;
        transition: 0.3s;
    }

    .input-score:focus {
        border-color: #4318FF;
        background: white;
        outline: none;
        box-shadow: 0 10px 20px rgba(67, 24, 255, 0.1);
    }

    .row-siswa {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 15px 20px;
        border-radius: 20px;
        margin-bottom: 10px;
        background: #fbfbfb;
        transition: 0.2s;
    }

    .row-siswa:hover {
        background: #f1f4ff;
    }

    .sticky-header {
        position: sticky;
        top: 0;
        background: white;
        z-index: 10;
        padding-bottom: 20px;
        border-bottom: 2px solid #F4F7FE;
        margin-bottom: 20px;
    }
</style>

<div class="main-content">
    <div class="form-container animate__animated animate__fadeInUp">
        <form action="proses_simpan_nilai.php" method="POST">
            <div class="sticky-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="font-weight-bold text-dark m-0">Input Nilai Digital</h3>
                        <p class="text-muted m-0 small"><?= $mapel['nama_mapel'] ?> | Kelas <?= $kelas['nama_kelas'] ?> | <b><?= $jenis_nilai ?></b></p>
                    </div>
                    <div class="text-right">
                        <a href="detail_nilai.php?id_kelas=<?= $id_kelas ?>&id_mapel=<?= $id_mapel ?>&jenis_nilai=<?= $jenis_nilai ?>" class="btn btn-light rounded-pill px-4 font-weight-bold small mr-2">Batal</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 font-weight-bold shadow">Simpan Nilai</button>
                    </div>
                </div>

                <div class="mt-4 p-3 d-flex align-items-center justify-content-center" style="background: #F4F7FE; border-radius: 20px;">
                    <i class="mdi mdi-flash text-warning mr-2"></i>
                    <span class="small font-weight-bold mr-3 text-muted">ISI SEMUA :</span>
                    <input type="number" id="fastFill" class="form-control text-center" style="width: 70px; border-radius: 10px; font-weight: 800;" placeholder="0">
                </div>
            </div>

            <input type="hidden" name="id_kelas" value="<?= $id_kelas ?>">
            <input type="hidden" name="id_mapel" value="<?= $id_mapel ?>">
            <input type="hidden" name="jenis_nilai" value="<?= $jenis_nilai ?>">

            <div class="list-input mt-2">
                <?php while ($row = mysqli_fetch_assoc($res)): ?>
                    <div class="row-siswa">
                        <div class="d-flex align-items-center">
                            <div class="mr-3" style="width: 40px; height: 40px; background: white; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #4318FF; border: 1px solid #eee;">
                                <?= strtoupper(substr($row['nama'], 0, 1)) ?>
                            </div>
                            <div>
                                <div class="font-weight-bold text-dark small"><?= $row['nama'] ?></div>
                                <small class="text-muted" style="font-size: 10px;"><?= $row['nis'] ?></small>
                            </div>
                        </div>

                        <div>
                            <input type="number"
                                name="nilai[<?= $row['id_siswa'] ?>]"
                                class="input-score field-nilai"
                                value="<?= $row['skor'] ?>"
                                max="100" min="0">
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-lg btn-block rounded-pill font-weight-bold shadow-lg py-3">
                    <i class="mdi mdi-cloud-upload-outline mr-2"></i> KONFIRMASI & SIMPAN DATA
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Script Fast Fill
    document.getElementById('fastFill').addEventListener('input', function() {
        const val = this.value;
        document.querySelectorAll('.field-nilai').forEach(el => {
            el.value = val;
        });
    });
</script>

<?php include '../includes/footer.php'; ?>