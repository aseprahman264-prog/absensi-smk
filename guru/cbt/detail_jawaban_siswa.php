<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/config.php';

/** @var mysqli $conn */

// Proteksi Login Guru
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

$id_ujian = isset($_GET['id_ujian']) ? (int)$_GET['id_ujian'] : 0;
$nis      = isset($_GET['nis']) ? mysqli_real_escape_string($conn, $_GET['nis']) : '';

if ($id_ujian <= 0 || empty($nis)) {
    header("Location: cbt_guru.php");
    exit;
}

// Fetch Detail Ujian
$q_uj = mysqli_query($conn, "SELECT * FROM ujian WHERE id_ujian = '$id_ujian'");
$ujian = mysqli_fetch_assoc($q_uj);

// Fetch Data Siswa
$q_s  = mysqli_query($conn, "SELECT * FROM siswa WHERE nis = '$nis' OR id = '$nis'");
$siswa = mysqli_fetch_assoc($q_s);
$id_siswa_fix = $siswa['id'] ?? 0;
$nis_siswa_fix = $siswa['nis'] ?? $nis;

// Fetch Lembar Jawaban Siswa (Pencocokan NIS & ID)
$sql_jawaban = "SELECT s.*, j.jawaban_siswa, j.similarity_score, j.nilai_soal
                FROM soal s
                LEFT JOIN jawaban_siswa j ON (j.id_soal = s.id_soal AND (j.nisn = '$nis_siswa_fix' OR j.nisn = '$id_siswa_fix') AND j.id_ujian = '$id_ujian')
                WHERE s.id_ujian = '$id_ujian'
                ORDER BY s.id_soal ASC";
$q_jawaban = mysqli_query($conn, $sql_jawaban);

include_once '../../includes/header.php';
include_once '../../includes/sidebar_guru.php';
?>

<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<style>
    .glass-card {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 28px;
        box-shadow: 0 10px 30px rgba(112, 144, 176, 0.05);
        border: 1px solid #E9EDF7;
    }

    .item-jawaban-card {
        background: #F8FAFC;
        border-radius: 18px;
        padding: 20px;
        border: 1px solid #E2E8F0;
        margin-bottom: 16px;
    }
</style>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="pantau_ujian.php?id=<?= $id_ujian ?>" class="btn btn-sm btn-light font-weight-bold mb-2 shadow-sm border" style="border-radius: 10px; font-size: 11px;">
                <i class="fi fi-rr-arrow-left mr-1"></i> Kembali ke Monitoring Ujian
            </a>
            <h4 class="font-weight-bold mb-1" style="font-size: 22px; color: #0F172A;">Lembar Jawaban Siswa</h4>
            <p class="text-muted small font-weight-bold mb-0">
                Siswa: <b class="text-primary"><?= htmlspecialchars($siswa['nama'] ?? 'Siswa') ?></b> &bull; NIS: <b><?= htmlspecialchars($nis_siswa_fix) ?></b>
            </p>
        </div>
    </div>

    <div class="glass-card">
        <h6 class="font-weight-bold mb-4" style="color: #0F172A; font-size: 16px;">
            <i class="fi fi-rr-document-signed text-primary mr-2"></i> Rincian Jawaban Per Nomor Soal
        </h6>

        <?php
        $no = 1;
        if ($q_jawaban && mysqli_num_rows($q_jawaban) > 0) :
            while ($j = mysqli_fetch_assoc($q_jawaban)) :
                $jawaban_user = trim($j['jawaban_siswa'] ?? '');
                $kunci_acuan  = trim($j['kunci']);
        ?>
                <div class="item-jawaban-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge badge-primary font-weight-bold px-3 py-1" style="border-radius: 8px;">Soal No. <?= $no++ ?></span>
                        <span class="badge badge-light text-primary font-weight-bold border px-3 py-1" style="border-radius: 8px;"><?= htmlspecialchars($j['jenis']) ?></span>
                    </div>

                    <p class="font-weight-bold text-dark my-2" style="font-size: 14px; line-height: 1.5;">
                        <?= nl2br(htmlspecialchars($j['soal'])) ?>
                    </p>

                    <?php if ($j['jenis'] === 'Pilihan Ganda') :
                        $is_correct = (strtoupper($jawaban_user) === strtoupper($kunci_acuan));
                    ?>
                        <div class="mt-3 p-3 bg-white rounded-lg border">
                            <div class="row small font-weight-bold">
                                <div class="col-6">Jawaban Siswa: <b class="<?= $is_correct ? 'text-success' : 'text-danger' ?>"><?= !empty($jawaban_user) ? $jawaban_user : 'Tidak Diisi' ?></b></div>
                                <div class="col-6 text-right">Kunci Benar: <b class="text-success"><?= $kunci_acuan ?></b></div>
                            </div>
                        </div>
                    <?php else : ?>
                        <div class="mt-3 p-3 bg-white rounded-lg border">
                            <div class="mb-2">
                                <small class="text-muted font-weight-bold d-block">Jawaban Siswa:</small>
                                <span class="text-dark font-weight-bold"><?= !empty($jawaban_user) ? nl2br(htmlspecialchars($jawaban_user)) : '<i class="text-muted">Tidak Diisi</i>' ?></span>
                            </div>
                            <hr class="my-2">
                            <div class="mb-2">
                                <small class="text-muted font-weight-bold d-block">Kunci Jawaban Acuan Guru:</small>
                                <span class="text-primary font-weight-bold"><?= nl2br(htmlspecialchars($kunci_acuan)) ?></span>
                            </div>
                            <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                                <small class="text-muted font-weight-bold">Skor Similarity (Auto-Grade):</small>
                                <span class="badge badge-info px-3 py-1 font-weight-bold" style="font-size: 12px;">
                                    <?= (float)($j['similarity_score'] ?? 0) ?>% Match
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
        <?php
            endwhile;
        endif;
        ?>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>