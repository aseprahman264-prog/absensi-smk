<?php
session_start();

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';

/** @var mysqli $conn */

if (!isset($_GET['id'])) {
    header("Location: jadwal.php");
    exit();
}

$id_jadwal = mysqli_real_escape_string($conn, $_GET['id']);
$query_old = mysqli_query($conn, "SELECT * FROM jadwal WHERE id_jadwal = '$id_jadwal'");
$data = mysqli_fetch_assoc($query_old);

if (!$data) {
    header("Location: jadwal.php");
    exit();
}

$jenis_lama       = !empty($data['jenis']) ? $data['jenis'] : 'pelajaran';
$jam_mulai_lama   = substr($data['jam_mulai'], 0, 5);
$jam_selesai_lama = substr($data['jam_selesai'], 0, 5);

$sess_error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$query_mapel = mysqli_query($conn, "SELECT mapel.*, guru.nama AS nama_guru 
                                    FROM mapel 
                                    LEFT JOIN guru ON mapel.id_guru = guru.id OR mapel.id_guru = guru.nip 
                                    ORDER BY nama_mapel ASC");

$query_kelas = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");

// Ambil daftar slot jam unik dari master jam_pelajaran untuk chip klik cepat
$slot_jam_unik = [];
$q_slot = mysqli_query($conn, "SELECT hari, nama_sesi, jenis, 
                                      TIME_FORMAT(jam_mulai, '%H:%i') AS jm, 
                                      TIME_FORMAT(jam_selesai, '%H:%i') AS js
                               FROM jam_pelajaran 
                               GROUP BY hari, jm, js
                               ORDER BY FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jm ASC");
if ($q_slot) {
    while ($s = mysqli_fetch_assoc($q_slot)) {
        $slot_jam_unik[$s['hari']][] = [
            'nama_sesi' => $s['nama_sesi'],
            'jenis'     => $s['jenis'],
            'jm'        => $s['jm'],
            'js'        => $s['js'],
        ];
    }
}

// Ambil daftar jadwal lain yang sudah terpakai per kelas & hari (kecuali jadwal yang sedang diedit)
$jadwal_terpakai = [];
$q_used = mysqli_query($conn, "SELECT j.id_kelas, j.hari,
                                      TIME_FORMAT(j.jam_mulai, '%H:%i') AS jm,
                                      TIME_FORMAT(j.jam_selesai, '%H:%i') AS js,
                                      COALESCE(m.nama_mapel, j.keterangan, 'Terpakai') AS label_pakai
                               FROM jadwal j
                               LEFT JOIN mapel m ON j.id_mapel = m.id
                               WHERE j.id_jadwal != '$id_jadwal'");
if ($q_used) {
    while ($u = mysqli_fetch_assoc($q_used)) {
        $jadwal_terpakai[$u['id_kelas']][$u['hari']][] = [
            'jm'    => $u['jm'],
            'js'    => $u['js'],
            'label' => $u['label_pakai']
        ];
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-animated {
        animation: slideUpFade 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .main-content {
        background: #F4F7FE;
        min-height: 100vh;
        padding: 24px 30px;
    }

    .icon-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        font-size: 10px;
    }

    .badge-grad-blue {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white !important;
    }

    .badge-grad-orange {
        background: linear-gradient(135deg, #FF9100 0%, #FF6D00 100%);
        color: white !important;
    }

    .badge-grad-red {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: white !important;
    }

    .badge-grad-green {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white !important;
    }

    .badge-grad-cyan {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);
        color: white !important;
    }

    .glass-card {
        background: white;
        border-radius: 20px;
        border: 1px solid rgba(224, 229, 242, 0.8);
        box-shadow: 0 10px 30px rgba(67, 24, 255, 0.04);
        overflow: hidden;
    }

    .card-header-custom {
        background: linear-gradient(135deg, #4318FF 0%, #3B82F6 100%);
        padding: 22px 28px;
        color: white;
    }

    .form-group label {
        color: #1B2559;
        font-weight: 700;
        font-size: 11px;
        letter-spacing: 0.3px;
        margin-bottom: 8px;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-control-modern {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        padding: 10px 16px;
        height: 44px;
        font-size: 12.5px;
        font-weight: 600;
        color: #1E293B;
        transition: all 0.25s ease;
        width: 100%;
    }

    .form-control-modern:focus {
        background: #FFFFFF;
        border-color: #4318FF;
        box-shadow: 0 4px 12px rgba(67, 24, 255, 0.12);
        color: #1E293B;
        outline: none;
    }

    .quick-room-chips,
    .quick-time-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 6px;
    }

    .room-chip-btn {
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        color: #475569;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .room-chip-btn:hover {
        background: #EFF6FF;
        border-color: #93C5FD;
        color: #1D4ED8;
    }

    .time-slot-chip {
        background: #EFF6FF;
        border: 1.5px solid #BFDBFE;
        color: #1D4ED8;
        font-size: 11px;
        font-weight: 700;
        padding: 5px 11px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .time-slot-chip:hover {
        background: #DBEAFE;
        border-color: #3B82F6;
        transform: translateY(-1px);
    }

    .time-slot-chip.active-chip {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        border-color: #1D4ED8;
        color: #FFFFFF;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.25);
    }

    .time-slot-chip.chip-break {
        background: #FFFBEB;
        border-color: #FDE68A;
        color: #B45309;
    }

    .time-slot-chip.chip-break:hover {
        background: #FEF3C7;
        border-color: #F59E0B;
    }

    .time-slot-chip.chip-break.active-chip {
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        border-color: #D97706;
        color: #FFFFFF;
    }

    .time-slot-chip.chip-locked {
        background: #F1F5F9 !important;
        border-color: #CBD5E1 !important;
        color: #94A3B8 !important;
        cursor: not-allowed !important;
        opacity: 0.78;
        transform: none !important;
        box-shadow: none !important;
    }

    .jenis-switcher {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .jenis-option {
        position: relative;
        cursor: pointer;
        margin: 0 !important;
    }

    .jenis-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .jenis-card {
        width: 100%;
        padding: 12px 14px;
        border-radius: 14px;
        border: 2px solid #E2E8F0;
        background: #F8FAFC;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.2s ease;
        text-transform: none;
    }

    .jenis-option input:checked+.jenis-card.opt-pelajaran {
        border-color: #3B82F6;
        background: #EFF6FF;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
    }

    .jenis-option input:checked+.jenis-card.opt-istirahat {
        border-color: #F59E0B;
        background: #FFFBEB;
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.15);
    }

    .btn-save {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
        color: white;
        border: none;
        border-radius: 50px;
        padding: 9px 26px;
        font-weight: 700;
        font-size: 12px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.4);
        color: white;
    }

    .btn-cancel {
        background: #F1F5F9;
        color: #64748B;
        border: 1px solid #E2E8F0;
        border-radius: 50px;
        padding: 9px 22px;
        font-weight: 700;
        font-size: 12px;
        transition: all 0.2s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-cancel:hover {
        background: #E2E8F0;
        color: #1E293B;
    }
</style>

<div class="main-content page-animated">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="font-weight-bold m-0 d-flex align-items-center" style="color: #1B2559; font-size: 18px; gap: 8px;">
                <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-edit"></i></span>
                Edit Jadwal Pelajaran / Istirahat
            </h4>
            <p class="text-muted m-0 small d-flex align-items-center mt-1" style="font-size: 11px;">
                Perbarui alokasi jam, kelas, mata pelajaran, atau jam istirahat untuk ID: #<?= $data['id_jadwal'] ?>
            </p>
        </div>
        <a href="jadwal.php?id_kelas=<?= $data['id_kelas'] ?>&hari=<?= $data['hari'] ?>" class="btn btn-light rounded-pill px-3 font-weight-bold text-secondary d-flex align-items-center" style="height: 34px; font-size: 11px; border: 1px solid #E0E5F2; text-decoration: none; gap: 6px;">
            <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-arrow-left"></i></span> Kembali
        </a>
    </div>

    <div class="row justify-content-center mt-4">
        <div class="col-lg-8 col-md-10">
            <div class="glass-card">
                <div class="card-header-custom d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="font-weight-bold mb-1 d-flex align-items-center" style="font-size: 15px; gap: 10px;">
                            <span class="icon-badge badge-grad-blue" style="width: 30px; height: 30px; font-size: 13px; background: rgba(255, 255, 255, 0.22); backdrop-filter: blur(4px);"><i class="fi fi-rr-calendar"></i></span>
                            Perbarui Data Agenda Jadwal
                        </h5>
                        <p class="mb-0 text-white-50 small" style="font-size: 11px;">Slot jam yang sudah dipakai agenda lain otomatis terkunci agar tidak bentrok.</p>
                    </div>
                </div>

                <div class="card-body p-4">
                    <form id="formEditJadwal" action="proses_jadwal.php" method="POST" novalidate>
                        <input type="hidden" name="id_jadwal" value="<?= $data['id_jadwal'] ?>">

                        <div class="row">
                            <!-- JENIS AGENDA -->
                            <div class="col-12 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-apps"></i></span> JENIS AGENDA
                                    </label>
                                    <div class="jenis-switcher">
                                        <label class="jenis-option">
                                            <input type="radio" name="jenis" value="pelajaran" <?= ($jenis_lama === 'pelajaran') ? 'checked' : '' ?>>
                                            <div class="jenis-card opt-pelajaran">
                                                <span class="icon-badge badge-grad-blue"><i class="fi fi-rr-book-alt"></i></span>
                                                <div>
                                                    <div style="font-size: 12.5px; font-weight: 800; color: #1E293B;">Mata Pelajaran</div>
                                                    <div style="font-size: 10px; color: #64748B; font-weight: 500;">Sesi KBM dengan guru & JP</div>
                                                </div>
                                            </div>
                                        </label>

                                        <label class="jenis-option">
                                            <input type="radio" name="jenis" value="istirahat" <?= ($jenis_lama === 'istirahat') ? 'checked' : '' ?>>
                                            <div class="jenis-card opt-istirahat">
                                                <span class="icon-badge badge-grad-orange"><i class="fi fi-rr-mug-hot-alt"></i></span>
                                                <div>
                                                    <div style="font-size: 12.5px; font-weight: 800; color: #1E293B;">Jam Istirahat</div>
                                                    <div style="font-size: 10px; color: #64748B; font-weight: 500;">Jeda istirahat / Ishoma</div>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- MATA PELAJARAN -->
                            <div class="col-md-6 mb-3 field-pelajaran">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-book-alt"></i></span> MATA PELAJARAN & PENGAMPU
                                    </label>
                                    <select id="id_mapel" name="id_mapel" class="form-control-modern" data-name="Mata Pelajaran">
                                        <option value="">-- Pilih Mata Pelajaran --</option>
                                        <?php while ($m = mysqli_fetch_assoc($query_mapel)): ?>
                                            <option value="<?= $m['id'] ?>" <?= ($m['id'] == $data['id_mapel']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($m['kode_mapel'] ?: '-') ?> — <?= htmlspecialchars($m['nama_mapel']) ?> (Pengampu: <?= !empty($m['nama_guru']) ? htmlspecialchars($m['nama_guru']) : 'Belum Diplot' ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- KETERANGAN ISTIRAHAT -->
                            <div class="col-md-6 mb-3 field-istirahat" style="display: none;">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-mug-hot-alt"></i></span> KETERANGAN ISTIRAHAT
                                    </label>
                                    <input type="text" id="keterangan" name="keterangan" class="form-control-modern" value="<?= htmlspecialchars($data['keterangan'] ?? 'Istirahat') ?>" placeholder="Contoh: Istirahat Pertama / Ishoma" data-name="Keterangan Istirahat" autocomplete="off">
                                </div>
                            </div>

                            <!-- TARGET KELAS -->
                            <div class="col-md-6 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-building"></i></span> TARGET KELAS
                                    </label>
                                    <select id="id_kelas" name="id_kelas" class="form-control-modern" data-name="Target Kelas">
                                        <?php
                                        mysqli_data_seek($query_kelas, 0);
                                        while ($k = mysqli_fetch_assoc($query_kelas)):
                                        ?>
                                            <option value="<?= $k['id_kelas'] ?>" <?= ($k['id_kelas'] == $data['id_kelas']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($k['nama_kelas']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- HARI -->
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-orange"><i class="fi fi-rr-calendar"></i></span> HARI
                                    </label>
                                    <select id="hari" name="hari" class="form-control-modern" data-name="Hari">
                                        <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h): ?>
                                            <option value="<?= $h ?>" <?= ($h == $data['hari']) ? 'selected' : '' ?>><?= $h ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- JUMLAH JP -->
                            <div class="col-md-4 mb-3 field-pelajaran">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-cyan"><i class="fi fi-rr-clock"></i></span> JUMLAH JP
                                    </label>
                                    <input type="number" id="jumlah_jp" name="jumlah_jp" class="form-control-modern" value="<?= htmlspecialchars($data['jumlah_jp']) ?>" placeholder="Contoh: 2" min="1" max="20" data-name="Jumlah JP">
                                </div>
                            </div>

                            <!-- RUANGAN -->
                            <div class="col-md-4 mb-3 field-pelajaran">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-green"><i class="fi fi-rr-door-open"></i></span> RUANGAN
                                    </label>
                                    <input type="text" id="ruangan" name="ruangan" class="form-control-modern" value="<?= htmlspecialchars($data['ruangan']) ?>" placeholder="Contoh: Lab RPL 1" data-name="Ruangan" autocomplete="off">
                                    <div class="quick-room-chips">
                                        <button type="button" class="room-chip-btn" onclick="pilihRuangan('Ruang Kelas')">Ruang Kelas</button>
                                        <button type="button" class="room-chip-btn" onclick="pilihRuangan('Lab Komputer')">Lab Komputer</button>
                                        <button type="button" class="room-chip-btn" onclick="pilihRuangan('Lab Otomotif')">Lab Otomotif</button>
                                        <button type="button" class="room-chip-btn" onclick="pilihRuangan('Lapangan')">Lapangan</button>
                                    </div>
                                </div>
                            </div>

                            <!-- CHIP PILIH JAM CEPAT DARI MASTER JAM -->
                            <div class="col-12 mb-3" id="boxQuickTime">
                                <div class="p-3" style="background: #F8FAFC; border: 1.5px dashed #CBD5E1; border-radius: 14px;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span style="font-size: 10.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: 0.3px;">
                                            <i class="fi fi-rr-bolt text-primary mr-1"></i> Klik Cepat Slot Jam (Hari <span id="labelHariChip"><?= htmlspecialchars($data['hari']) ?></span>)
                                        </span>
                                        <span style="font-size: 10px; color: #64748B;">Slot terkunci = sudah dipakai agenda lain</span>
                                    </div>
                                    <div class="quick-time-chips" id="containerQuickTime"></div>
                                </div>
                            </div>

                            <!-- JAM MULAI -->
                            <div class="col-md-6 mb-3 col-jam">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-blue"><i class="fi fi-rr-time-fast"></i></span> JAM MULAI
                                    </label>
                                    <input type="time" id="jam_mulai" name="jam_mulai" class="form-control-modern" value="<?= htmlspecialchars($jam_mulai_lama) ?>" data-name="Jam Mulai">
                                </div>
                            </div>

                            <!-- JAM SELESAI -->
                            <div class="col-md-6 mb-3 col-jam">
                                <div class="form-group mb-0">
                                    <label>
                                        <span class="icon-badge icon-badge-sm badge-grad-red"><i class="fi fi-rr-time-check"></i></span> JAM SELESAI
                                    </label>
                                    <input type="time" id="jam_selesai" name="jam_selesai" class="form-control-modern" value="<?= htmlspecialchars($jam_selesai_lama) ?>" data-name="Jam Selesai">
                                </div>
                            </div>
                        </div>

                        <hr class="my-3" style="border-top: 1px dashed #E0E5F2;">

                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <a href="jadwal.php?id_kelas=<?= $data['id_kelas'] ?>&hari=<?= $data['hari'] ?>" class="btn btn-cancel">
                                <span class="icon-badge icon-badge-sm badge-grad-red" style="width: 16px; height: 16px; font-size: 8px;"><i class="fi fi-rr-cross"></i></span> Batal
                            </a>
                            <button type="submit" name="update" id="btnUpdate" class="btn btn-save">
                                <span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-check"></i></span> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const masterSlotJam = <?= json_encode($slot_jam_unik) ?>;
    const jadwalTerpakai = <?= json_encode($jadwal_terpakai) ?>;

    function pilihRuangan(nama) {
        $('#ruangan').val(nama).focus();
    }

    function pilihJamCepat(jm, js, btnEl, namaSesi, jenis) {
        $('#jam_mulai').val(jm);
        $('#jam_selesai').val(js);
        $('.time-slot-chip').removeClass('active-chip');
        if (btnEl) $(btnEl).addClass('active-chip');

        if (jenis === 'istirahat' && $('input[name="jenis"]:checked').val() === 'istirahat') {
            $('#keterangan').val(namaSesi);
        }
    }

    function cekBentrokSlot(listUsed, jm, js) {
        for (let i = 0; i < listUsed.length; i++) {
            const u = listUsed[i];
            if (jm < u.js && js > u.jm) {
                return u.label;
            }
        }
        return null;
    }

    function renderQuickTimeChips() {
        const hari = $('#hari').val();
        const idKelas = $('#id_kelas').val();
        $('#labelHariChip').text(hari);
        const list = masterSlotJam[hari] || [];
        const listUsed = (idKelas && jadwalTerpakai[idKelas] && jadwalTerpakai[idKelas][hari]) ?
            jadwalTerpakai[idKelas][hari] : [];
        const container = $('#containerQuickTime');
        container.empty();

        if (list.length === 0) {
            $('#boxQuickTime').hide();
            return;
        }
        $('#boxQuickTime').show();

        const curJm = ($('#jam_mulai').val() || '').substring(0, 5);
        const curJs = ($('#jam_selesai').val() || '').substring(0, 5);

        list.forEach(function(item) {
            const isBreak = item.jenis === 'istirahat';
            const bentrokLabel = cekBentrokSlot(listUsed, item.jm, item.js);
            const isLocked = bentrokLabel !== null;
            const isActive = !isLocked && (curJm === item.jm && curJs === item.js);

            const btn = $('<button type="button" class="time-slot-chip"></button>');
            if (isLocked) {
                btn.addClass('chip-locked').prop('disabled', true);
                btn.attr('title', 'Sudah terisi: ' + bentrokLabel);
                btn.html(`<i class="fi fi-rr-lock" style="font-size:10px;"></i> ${item.jm} - ${item.js} <span style="font-weight:600;">(${item.nama_sesi} • Terisi: ${bentrokLabel})</span>`);
            } else {
                if (isBreak) btn.addClass('chip-break');
                if (isActive) btn.addClass('active-chip');
                btn.html(`<i class="fi ${isBreak ? 'fi-rr-mug-hot-alt' : 'fi-rr-clock'}" style="font-size:10px;"></i> ${item.jm} - ${item.js} <span style="opacity:0.85;font-weight:600;">(${item.nama_sesi})</span>`);
                btn.on('click', function() {
                    pilihJamCepat(item.jm, item.js, this, item.nama_sesi, item.jenis);
                });
            }
            container.append(btn);
        });
    }

    $(document).ready(function() {
        const styleNoOutline = document.createElement('style');
        styleNoOutline.innerHTML = `.swal2-styled:focus, .swal2-styled:active, .swal2-confirm:focus, button:focus { outline: none !important; box-shadow: none !important; }`;
        document.head.appendChild(styleNoOutline);

        function toggleJenisFields() {
            let jenis = $('input[name="jenis"]:checked').val();
            if (jenis === 'istirahat') {
                $('.field-pelajaran').hide();
                $('.field-istirahat').show();
                if (!$('#keterangan').val()) {
                    $('#keterangan').val('Istirahat');
                }
            } else {
                $('.field-istirahat').hide();
                $('.field-pelajaran').show();
            }
        }

        $('input[name="jenis"]').on('change', toggleJenisFields);
        $('#hari, #id_kelas').on('change', renderQuickTimeChips);
        $('#jam_mulai, #jam_selesai').on('change', renderQuickTimeChips);

        toggleJenisFields();
        renderQuickTimeChips();

        $('#formEditJadwal').on('submit', function(e) {
            let fieldEmpty = '';
            let emptyInput = null;

            $(this).find('select:visible, input:visible').each(function() {
                if ($(this).attr('type') === 'radio') return;
                if (!$(this).val() || $(this).val().trim() === '') {
                    fieldEmpty = $(this).data('name') || 'Bidang ini';
                    emptyInput = $(this);
                    return false;
                }
            });

            if (fieldEmpty !== '') {
                e.preventDefault();
                if (emptyInput) emptyInput.focus();

                Swal.fire({
                    html: `
                        <style>
                            .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 330px !important; }
                            .warn-icon-box { width: 62px; height: 62px; background: #FFFBEB; border: 2.5px solid #F59E0B; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; box-shadow: 0 8px 20px rgba(245, 158, 11, 0.18); }
                            .warn-icon-box i { font-size: 32px; color: #F59E0B !important; line-height: 1; }
                            .alert-warn-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                            .warn-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 14px; }
                            .warn-text b { color: #D97706 !important; font-weight: 700 !important; }
                            .btn-understood { width: 100% !important; background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; box-shadow: 0 6px 16px rgba(245, 158, 11, 0.3) !important; cursor: pointer; outline: none !important; }
                        </style>
                        <div class="warn-icon-box"><i class="fi fi-rr-exclamation"></i></div>
                        <div class="alert-warn-title">Bidang Belum Diisi!</div>
                        <p class="warn-text">Kolom <b>${fieldEmpty}</b> wajib diisi terlebih dahulu ya.</p>
                    `,
                    confirmButtonText: 'Oke, Mengerti',
                    customClass: {
                        confirmButton: 'btn-understood'
                    },
                    buttonsStyling: false
                });
            } else {
                const btn = $('#btnUpdate');
                btn.html('<span class="icon-badge icon-badge-sm badge-grad-blue" style="width: 16px; height: 16px; font-size: 8px; background: rgba(255,255,255,0.3);"><i class="fi fi-rr-refresh"></i></span> Menyimpan...');
                btn.css({
                    'opacity': '0.7',
                    'pointer-events': 'none'
                });
            }
        });
    });

    <?php if ($sess_error): ?>
        Swal.fire({
            html: `
                <style>
                    .swal2-popup { font-family: 'Plus Jakarta Sans', sans-serif !important; border-radius: 24px !important; padding: 22px 18px !important; width: 320px !important; }
                    .err-icon-box { width: 62px; height: 62px; background: #FEF2F2; border: 2.5px solid #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 4px auto 14px; }
                    .err-icon-box i { font-size: 32px; color: #EF4444 !important; line-height: 1; }
                    .alert-err-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                    .err-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 12px; }
                    .btn-retry { width: 100% !important; background: #EF4444 !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10px 24px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; cursor: pointer; outline: none !important; }
                </style>
                <div class="err-icon-box"><i class="fi fi-rr-cross-circle"></i></div>
                <div class="alert-err-title">Gagal Memperbarui!</div>
                <p class="err-text"><?= $sess_error ?></p>
            `,
            confirmButtonText: 'Tutup',
            customClass: {
                confirmButton: 'btn-retry'
            },
            buttonsStyling: false
        });
    <?php endif; ?>
</script>

<?php include '../../includes/footer.php'; ?>