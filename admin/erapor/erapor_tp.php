<?php
session_start();

// 1. KONEKSI UTAMA (Relatif naik 2 tingkat ke folder includes)
require_once '../../includes/config.php';

/** @var mysqli $conn */

// OTO-CREATE TABEL ERAPOR_TP SESUAI STRUKTUR MYSQL ASLI
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS erapor_tp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_mapel INT NOT NULL,
    fase VARCHAR(20) DEFAULT 'Fase E',
    kode_tp VARCHAR(50) NOT NULL,
    elemen VARCHAR(100) DEFAULT 'Umum',
    deskripsi_tp TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// 2. AMBIL DATA SETTING SEKOLAH
$query_set = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = ($query_set && mysqli_num_rows($query_set) > 0) ? mysqli_fetch_array($query_set) : [];

$logo_sekolah = $s['logo_sekolah'] ?? 'default.png';
$nama_sekolah = $s['nama_sekolah'] ?? 'SMKS PUTRA KABANDUNGAN';

$current_page = basename($_SERVER['PHP_SELF']);
$base_url = "../../";

// 3. PROSES SIMPAN / EDIT / HAPUS TP (CRUD LOGIC)
$swal_notif = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id_mapel = isset($_POST['id_mapel']) ? (int)$_POST['id_mapel'] : 0;
    $fase = mysqli_real_escape_string($conn, $_POST['fase'] ?? 'Fase E');
    $kode_tp = mysqli_real_escape_string($conn, $_POST['kode_tp'] ?? '');
    $elemen = mysqli_real_escape_string($conn, $_POST['elemen'] ?? 'Umum');
    $deskripsi_tp = mysqli_real_escape_string($conn, $_POST['deskripsi_tp'] ?? '');

    if ($id_mapel == 0 || empty($kode_tp) || empty($deskripsi_tp)) {
        $swal_notif = ['type' => 'error', 'title' => 'Gagal!', 'text' => 'Mohon lengkapi semua kolom yang wajib diisi.'];
    } else {
        if ($action === 'tambah') {
            $q_insert = "INSERT INTO erapor_tp (id_mapel, fase, kode_tp, elemen, deskripsi_tp) 
                         VALUES ('$id_mapel', '$fase', '$kode_tp', '$elemen', '$deskripsi_tp')";
            if (mysqli_query($conn, $q_insert)) {
                $_SESSION['sukses'] = "Tujuan Pembelajaran ($kode_tp) berhasil ditambahkan!";
                header("Location: erapor_tp.php");
                exit();
            } else {
                $swal_notif = ['type' => 'error', 'title' => 'MySQL Error!', 'text' => 'Gagal simpan ke database: ' . addslashes(mysqli_error($conn))];
            }
        } elseif ($action === 'edit') {
            $id_tp = (int)$_POST['id_tp'];
            $q_update = "UPDATE erapor_tp 
                         SET id_mapel='$id_mapel', fase='$fase', kode_tp='$kode_tp', elemen='$elemen', deskripsi_tp='$deskripsi_tp' 
                         WHERE id='$id_tp'";
            if (mysqli_query($conn, $q_update)) {
                $_SESSION['sukses'] = "Tujuan Pembelajaran ($kode_tp) berhasil diperbarui!";
                header("Location: erapor_tp.php");
                exit();
            } else {
                $swal_notif = ['type' => 'error', 'title' => 'MySQL Error!', 'text' => 'Gagal update database: ' . addslashes(mysqli_error($conn))];
            }
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    if (mysqli_query($conn, "DELETE FROM erapor_tp WHERE id='$id_hapus'")) {
        $_SESSION['sukses'] = "Tujuan Pembelajaran berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus TP!";
    }
    header("Location: erapor_tp.php");
    exit();
}

// 4. QUERY MATA PELAJARAN & TP REAL DATABASE
$filter_mapel = isset($_GET['mapel']) ? (int)$_GET['mapel'] : 0;
$search_query = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Fetch Data Mapel (Primary key tabel mapel = id)
$q_mapel_sql = "SELECT m.id AS id_mapel_pk, m.*, g.nama as nama_guru FROM mapel m LEFT JOIN guru g ON m.id_guru = g.id";
if ($filter_mapel > 0) {
    $q_mapel_sql .= " WHERE m.id = '$filter_mapel'";
}
$q_mapel_sql .= " ORDER BY m.nama_mapel ASC";
$res_mapel = mysqli_query($conn, $q_mapel_sql);

$mapel_list = [];
if ($res_mapel && mysqli_num_rows($res_mapel) > 0) {
    while ($row = mysqli_fetch_assoc($res_mapel)) {
        $mapel_list[] = $row;
    }
}

// Fetch Data TP (Disesuaikan dengan struktur tabel erapor_tp)
$q_tp_sql = "SELECT tp.id, tp.id_mapel, tp.fase, tp.kode_tp, tp.elemen, tp.deskripsi_tp, tp.created_at, m.nama_mapel, m.kode_mapel 
             FROM erapor_tp tp 
             LEFT JOIN mapel m ON tp.id_mapel = m.id 
             WHERE 1=1";
if (!empty($search_query)) {
    $q_tp_sql .= " AND (tp.kode_tp LIKE '%$search_query%' OR tp.deskripsi_tp LIKE '%$search_query%' OR tp.elemen LIKE '%$search_query%')";
}
$q_tp_sql .= " ORDER BY tp.kode_tp ASC";
$res_tp = mysqli_query($conn, $q_tp_sql);

$tp_by_mapel = [];
if ($res_tp && mysqli_num_rows($res_tp) > 0) {
    while ($tp_row = mysqli_fetch_assoc($res_tp)) {
        $tp_by_mapel[$tp_row['id_mapel']][] = $tp_row;
    }
}

// 5. TAMPILAN HEADER & SIDEBAR TEMPLATE
include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- ASSETS STYLESHEET & TAILWIND -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>

<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Poppins', 'sans-serif'],
                }
            }
        }
    }
</script>

<style>
    /* HAPUS SEMUA GARIS BAWAH */
    a,
    a:hover,
    a:focus,
    a:active,
    button,
    span,
    div,
    h1,
    h2,
    h3,
    h4,
    h5,
    h6 {
        text-decoration: none !important;
    }

    body,
    html {
        font-family: 'Poppins', sans-serif !important;
        background-color: #f8fafc;
    }

    .erapor-wrapper {
        margin-top: -10px !important;
        padding-top: 5px !important;
    }

    .icon-badge {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        color: #FFFFFF !important;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        flex-shrink: 0;
    }

    .icon-badge-sm {
        width: 22px;
        height: 22px;
        border-radius: 7px;
        font-size: 10px;
    }

    .badge-grad-teal {
        background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
    }

    .badge-grad-rose {
        background: linear-gradient(135deg, #f43f5e 0%, #fb7185 100%);
    }
</style>

<!-- MAIN CONTENT AREA -->
<div class="main-content erapor-wrapper">
    <div class="p-4 sm:p-5 space-y-6 max-w-7xl mx-auto">

        <!-- HEADER TITLE & ACTION BUTTON -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center">
                    <span class="icon-badge badge-grad-rose mr-2.5 shadow-sm"><i class="fi fi-rr-bullseye"></i></span>
                    Tujuan Pembelajaran (TP)
                </h1>
                <p class="text-xs text-slate-500 font-medium mt-1">
                    Pengaturan deskripsi capaian pembelajaran per mata pelajaran untuk otomatisasi deskripsi rapor
                </p>
            </div>
            <button type="button" onclick="openModalTambah()" class="px-5 py-2.5 bg-[#0d9488] hover:bg-teal-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center space-x-2 shrink-0">
                <span class="icon-badge icon-badge-sm badge-grad-teal"><i class="fi fi-rr-plus"></i></span>
                <span>Tambah TP Baru</span>
            </button>
        </div>

        <!-- FILTER & SEARCH BAR -->
        <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row gap-3 items-center justify-between">
            <form action="" method="GET" class="w-full flex flex-col sm:flex-row gap-3 items-center">
                <div class="relative w-full sm:w-72">
                    <i class="fi fi-rr-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars($search_query) ?>" placeholder="Cari Kode TP / Deskripsi..." class="w-full pl-9 pr-4 py-2 bg-slate-50 text-xs text-slate-700 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/50">
                </div>

                <div class="w-full sm:w-64">
                    <select name="mapel" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 text-xs text-slate-700 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500/50">
                        <option value="">-- Semua Mata Pelajaran --</option>
                        <?php
                        $q_m_opt = mysqli_query($conn, "SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel ASC");
                        while ($m_opt = mysqli_fetch_assoc($q_m_opt)):
                        ?>
                            <option value="<?= $m_opt['id'] ?>" <?= ($filter_mapel == $m_opt['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m_opt['nama_mapel']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <?php if ($filter_mapel > 0 || !empty($search_query)): ?>
                    <a href="erapor_tp.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition flex items-center gap-1 shrink-0">
                        <i class="fi fi-rr-refresh text-xs"></i> Reset Filter
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- TP GRID PER MAPEL -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php if (!empty($mapel_list)): ?>
                <?php foreach ($mapel_list as $m):
                    $m_id = $m['id_mapel_pk'];
                    $mapelTps = $tp_by_mapel[$m_id] ?? [];
                    $kode_mp = !empty($m['kode_mapel']) ? $m['kode_mapel'] : 'MP';
                ?>
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 space-y-4">
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3.5">
                            <div>
                                <span class="text-[10px] font-bold text-teal-600 bg-teal-50 px-2.5 py-0.5 rounded-full border border-teal-200/60 uppercase">
                                    <?= htmlspecialchars($kode_mp) ?>
                                </span>
                                <h3 class="font-extrabold text-slate-800 text-sm mt-1.5"><?= htmlspecialchars($m['nama_mapel']) ?></h3>
                            </div>
                            <span class="text-xs text-slate-400 font-semibold bg-slate-50 px-3 py-1 rounded-full border border-slate-100">
                                <?= count($mapelTps) ?> TP Terdaftar
                            </span>
                        </div>

                        <div class="space-y-3">
                            <?php if (!empty($mapelTps)): ?>
                                <?php foreach ($mapelTps as $tp): ?>
                                    <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/60 space-y-2 hover:border-teal-300 transition">
                                        <div class="flex justify-between items-center">
                                            <span class="font-extrabold text-teal-700 text-xs bg-teal-100/60 px-2.5 py-0.5 rounded-md">
                                                <?= htmlspecialchars($tp['kode_tp']) ?>
                                            </span>
                                            <div class="flex items-center space-x-2">
                                                <?php if (!empty($tp['elemen'])): ?>
                                                    <span class="text-[10px] font-bold text-slate-500 bg-white px-2 py-0.5 rounded border border-slate-200">
                                                        Elemen: <?= htmlspecialchars($tp['elemen']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <button type="button" onclick='openModalEdit(<?= json_encode($tp) ?>)' class="text-indigo-600 hover:text-indigo-800 p-1">
                                                    <i class="fi fi-rr-edit text-xs"></i>
                                                </button>
                                                <button type="button" onclick="confirmDeleteTP(<?= $tp['id'] ?>, '<?= addslashes(htmlspecialchars($tp['kode_tp'])) ?>')" class="text-rose-500 hover:text-rose-700 p-1">
                                                    <i class="fi fi-rr-trash text-xs"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <p class="text-xs text-slate-700 leading-relaxed font-medium">
                                            <?= htmlspecialchars($tp['deskripsi_tp']) ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-xs text-slate-400 text-center py-6 italic border border-dashed border-slate-200 rounded-2xl bg-slate-50/50">
                                    Belum ada TP untuk mata pelajaran ini.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-2 bg-white rounded-3xl p-10 text-center text-slate-400 border border-slate-200/80">
                    <i class="fi fi-rr-info text-3xl mb-2 block text-slate-300"></i>
                    Belum ada data mata pelajaran yang ditemukan.
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- MODAL DIALOG TAMBAH / EDIT TP -->
<div id="modalTP" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl relative space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 id="modalTitle" class="font-extrabold text-slate-800 text-base flex items-center gap-2">
                Tambah Tujuan Pembelajaran (TP)
            </h3>
            <button type="button" onclick="closeModalTP()" class="text-slate-400 hover:text-slate-600">
                <i class="fi fi-rr-cross text-xs"></i>
            </button>
        </div>

        <form action="erapor_tp.php" method="POST" class="space-y-3.5">
            <input type="hidden" name="action" id="formAction" value="tambah">
            <input type="hidden" name="id_tp" id="formIdTp" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Mata Pelajaran <span class="text-rose-500">*</span></label>
                <select name="id_mapel" id="formIdMapel" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl font-medium outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    <?php
                    $q_m_opt2 = mysqli_query($conn, "SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel ASC");
                    while ($m_opt2 = mysqli_fetch_assoc($q_m_opt2)):
                    ?>
                        <option value="<?= $m_opt2['id'] ?>"><?= htmlspecialchars($m_opt2['nama_mapel']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Fase</label>
                    <input type="text" name="fase" id="formFase" value="Fase E" placeholder="Fase E / F" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl outline-none focus:ring-2 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode TP <span class="text-rose-500">*</span></label>
                    <input type="text" name="kode_tp" id="formKodeTp" placeholder="misal: TP 1.1" required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl outline-none focus:ring-2 focus:ring-teal-500 font-bold text-teal-700">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Elemen</label>
                <input type="text" name="elemen" id="formElemen" placeholder="misal: Aljabar / Web" class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi TP <span class="text-rose-500">*</span></label>
                <textarea name="deskripsi_tp" id="formDeskripsiTp" rows="3" placeholder="Tuliskan deskripsi TP..." required class="w-full text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl outline-none focus:ring-2 focus:ring-teal-500 leading-relaxed"></textarea>
            </div>

            <div class="flex justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModalTP()" class="px-4 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-[#0d9488] text-white text-xs font-bold rounded-xl shadow-md hover:bg-teal-700 transition">
                    Simpan TP
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function openModalTambah() {
        $('#formAction').val('tambah');
        $('#formIdTp').val('');
        $('#formIdMapel').val('');
        $('#formFase').val('Fase E');
        $('#formKodeTp').val('');
        $('#formElemen').val('');
        $('#formDeskripsiTp').val('');
        $('#modalTitle').html('Tambah Tujuan Pembelajaran (TP)');
        $('#modalTP').removeClass('hidden');
    }

    function openModalEdit(data) {
        $('#formAction').val('edit');
        $('#formIdTp').val(data.id);
        $('#formIdMapel').val(data.id_mapel);
        $('#formFase').val(data.fase);
        $('#formKodeTp').val(data.kode_tp);
        $('#formElemen').val(data.elemen);
        $('#formDeskripsiTp').val(data.deskripsi_tp);
        $('#modalTitle').html('Edit Tujuan Pembelajaran (TP)');
        $('#modalTP').removeClass('hidden');
    }

    function closeModalTP() {
        $('#modalTP').addClass('hidden');
    }

    function confirmDeleteTP(id, kode) {
        Swal.fire({
            title: 'Hapus ' + kode + '?',
            text: 'Tujuan pembelajaran ini akan terhapus secara permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f43f5e',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'erapor_tp.php?hapus=' + id;
            }
        });
    }

    $(document).ready(function() {
        <?php if (!empty($swal_notif)): ?>
            Swal.fire({
                icon: '<?= $swal_notif['type'] ?>',
                title: '<?= $swal_notif['title'] ?>',
                text: '<?= $swal_notif['text'] ?>'
            });
        <?php endif; ?>

        <?php if (isset($_SESSION['sukses'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?= $_SESSION['sukses'] ?>',
                timer: 2000,
                showConfirmButton: false
            });
        <?php unset($_SESSION['sukses']);
        endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '<?= $_SESSION['error'] ?>'
            });
        <?php unset($_SESSION['error']);
        endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>