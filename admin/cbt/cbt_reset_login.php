<?php
require_once '../../includes/config.php';

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) session_start();

// Proteksi Khusus Admin / Proktor / Guru
if (!isset($_SESSION['login']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'guru')) {
    header("Location: ../../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$current_page = basename($_SERVER['PHP_SELF']);

// --- AUTO CHECK TABEL RESET LOGIN ---
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS reset_login_siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(50) NOT NULL,
    status ENUM('pending', 'approved') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (nis, status)
)");

// --- PROSES BULK RESET LOGIN SELECTED ---
if (isset($_POST['btn_reset_selected'])) {
    $selected_nis = $_POST['nis_check'] ?? [];

    if (!empty($selected_nis)) {
        $count = 0;
        foreach ($selected_nis as $nis) {
            $nis_esc = mysqli_real_escape_string($conn, $nis);

            // 1. Hapus status login / token sesi di tabel siswa
            mysqli_query($conn, "UPDATE siswa SET is_login = 0 WHERE nis = '$nis_esc' OR nisn = '$nis_esc'");

            // 2. Tandai permintaan reset sebagai approved/selesai di tabel reset
            mysqli_query($conn, "DELETE FROM reset_login_siswa WHERE nis = '$nis_esc'");

            $count++;
        }
        $_SESSION['sukses'] = "Berhasil mereset login untuk <b>$count</b> siswa terpilih!";
    } else {
        $_SESSION['gagal'] = "Pilih minimal 1 siswa untuk di-reset loginnya!";
    }
    header("Location: cbt_reset_login.php");
    exit;
}

// Fetch Data Request Reset Login (status = 'pending')
$q_reset = mysqli_query($conn, "SELECT 
                                    r.id, 
                                    r.nis, 
                                    r.created_at,
                                    s.nama 
                                FROM reset_login_siswa r
                                JOIN siswa s ON (r.nis = s.nis OR r.nis = s.nisn)
                                WHERE r.status = 'pending'
                                ORDER BY r.created_at DESC");

$tot_request = $q_reset ? mysqli_num_rows($q_reset) : 0;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<!-- CDN FLATICON UICONS & FONT POPPINS -->
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    * {
        font-family: 'Poppins', sans-serif !important;
        box-sizing: border-box;
    }

    .anbk-header {
        background: #FFFFFF;
        padding: 18px 28px;
        border-bottom: 1px solid #E9EDF7;
        margin: -20px -25px 25px -25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .anbk-title {
        font-size: 15px;
        font-weight: 700;
        color: #1E293B;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        margin: 0;
    }

    /* BREADCRUMB DENGAN TEKS & IKON ABU-ABU NETRAL */
    .anbk-breadcrumb {
        font-size: 12px;
        color: #64748B;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .anbk-breadcrumb a,
    .anbk-breadcrumb a:hover,
    .anbk-breadcrumb a:focus {
        color: #64748B !important;
        text-decoration: none !important;
        font-weight: 500;
        transition: color 0.2s ease;
    }

    .anbk-breadcrumb a:hover {
        color: #475569 !important;
    }

    .anbk-breadcrumb span.sep {
        color: #CBD5E1;
    }

    .card-luxury {
        background: #FFFFFF;
        border-radius: 18px;
        padding: 22px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
    }

    .search-box-anbk {
        position: relative;
        width: 100%;
        max-width: 380px;
    }

    .search-input-field {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 10px;
        padding: 6px 14px 6px 36px;
        font-size: 12px;
        font-weight: 500;
        color: #1E293B;
        height: 38px;
        width: 100%;
        outline: none !important;
        transition: all 0.2s ease;
    }

    .search-input-field:focus {
        background: #FFFFFF;
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
    }

    .search-icon-inside {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94A3B8;
        font-size: 13px;
        pointer-events: none;
    }

    .btn-reload-anbk {
        background-color: #2563EB;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 10px;
        height: 38px;
        font-size: 12px;
        border: none;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-reload-anbk:hover {
        background-color: #1D4ED8;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(37, 99, 235, 0.4);
    }

    .btn-reset-selected-anbk {
        background-color: #EF4444;
        color: #FFFFFF !important;
        font-weight: 600;
        border-radius: 10px;
        height: 38px;
        font-size: 12px;
        border: none;
        padding: 0 22px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-reset-selected-anbk:hover {
        background-color: #DC2626;
        transform: translateY(-1px);
        box-shadow: 0 5px 12px rgba(239, 68, 68, 0.4);
    }

    .table-luxury {
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .table-luxury tbody tr {
        background: #FFFFFF;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        border-radius: 10px;
        transition: transform 0.2s ease;
    }

    .table-luxury tbody tr:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
    }

    .table-luxury td {
        padding: 12px 14px;
        vertical-align: middle;
        border: none;
    }

    .table-luxury td:first-child {
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }

    .table-luxury td:last-child {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    .txt-bold-title {
        font-weight: 600 !important;
        color: #0F172A !important;
        font-size: 13px !important;
    }

    .custom-chk {
        width: 17px;
        height: 17px;
        cursor: pointer;
        accent-color: #2563EB;
    }

    .empty-state-container {
        padding: 40px 0;
        text-align: center;
        color: #64748B;
    }

    /* --- SWEETALERT LUX STYLING (PRESISI DENGAN HALAMAN SEBELUMNYA) --- */
    .swal2-popup-lux {
        width: 440px !important;
        max-width: 90vw !important;
        border-radius: 18px !important;
        padding: 28px 24px 22px 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08) !important;
    }

    .swal2-popup-lux .swal2-actions {
        gap: 12px !important;
        margin-top: 20px !important;
    }

    .swal2-popup-lux .swal2-icon {
        box-sizing: content-box !important;
        border-width: 4px !important;
    }

    .swal2-popup-lux .swal2-title {
        font-size: 17px !important;
        font-weight: 700 !important;
        color: #1E293B !important;
        margin: 12px 0 4px 0 !important;
        padding: 0 !important;
    }

    .swal2-popup-lux .swal2-html-container {
        font-size: 13px !important;
        color: #64748B !important;
        font-weight: 500 !important;
        margin: 6px 0 18px 0 !important;
        line-height: 1.45 !important;
    }

    /* TOMBOL BLUE UTAMA (UNTUK NOTIFIKASI INFORMASI / SUKSES) */
    .swal2-confirm-blue,
    .swal2-styled.swal2-confirm-blue {
        background: #2563EB !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 28px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }

    /* TOMBOL MERAH (KHUSUS ACTION RESET KONFIRMASI) */
    .swal2-confirm-lux,
    .swal2-styled.swal2-confirm {
        background: #EF4444 !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 26px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
        margin: 0 6px !important;
    }

    .swal2-cancel-lux,
    .swal2-styled.swal2-cancel {
        background: #94A3B8 !important;
        color: #FFFFFF !important;
        border-radius: 8px !important;
        padding: 9px 24px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        border: none !important;
        outline: none !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
        margin: 0 6px !important;
    }
</style>

<div class="main-content">

    <!-- HEADER TOP BAR DENGAN BREADCRUMB ABU-ABU NETRAL -->
    <div class="anbk-header">
        <div>
            <h5 class="anbk-title"><i class="fi fi-rr-unlock mr-2 text-primary"></i> Request Reset Login Siswa (CBT / ANBK)</h5>
            <div class="anbk-breadcrumb">
                <a href="../cbt/cbt_beranda.php"><i class="fi fi-rr-home mr-1"></i> Beranda</a>
                <span class="sep">|</span>
                <a href="cbt_reset_login.php"><i class="fi fi-rr-lock mr-1"></i> Reset Login</a>
            </div>
        </div>
        <div>
            <span class="badge badge-primary px-3 py-2 font-weight-normal" style="border-radius: 8px; font-size: 11px; background: #2563EB;">
                <i class="fi fi-rr-user-time mr-1"></i> Pending Requests: <?= number_format($tot_request) ?>
            </span>
        </div>
    </div>

    <!-- CARD UTAMA REQUEST RESET LOGIN -->
    <div class="card-luxury">
        <form action="cbt_reset_login.php" method="POST" id="formResetLogin">
            <input type="hidden" name="btn_reset_selected" value="1">

            <!-- KONTROL ATAS: SEARCH, RELOAD, RESET SELECTED -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap: 16px;">
                <!-- SEARCH INPUT REAL-TIME -->
                <div class="search-box-anbk">
                    <i class="fi fi-rr-search search-icon-inside"></i>
                    <input type="text" id="liveSearchInput" placeholder="Cari NIS / Username atau Nama Siswa..." class="search-input-field" onkeyup="filterTableLive()">
                </div>

                <!-- TOMBOL ACTION: RELOAD & RESET SELECTED -->
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <button type="button" onclick="location.reload()" class="btn-reload-anbk">
                        <i class="fi fi-rr-refresh"></i> Reload
                    </button>
                    <button type="button" onclick="submitResetSelected()" class="btn-reset-selected-anbk">
                        <i class="fi fi-rr-lock"></i> Request Reset Login Selected
                    </button>
                </div>
            </div>

            <!-- TABEL DAFTAR REQUEST RESET LOGIN -->
            <div class="table-responsive">
                <table class="table table-luxury align-middle mb-0" id="resetTable" style="font-size: 12px;">
                    <thead>
                        <tr class="text-muted" style="font-size: 11px;">
                            <th class="py-2 pl-3" style="width: 50px;">
                                <input type="checkbox" id="checkAll" onclick="toggleSelectAll(this)" class="custom-chk">
                            </th>
                            <th class="py-2"><i class="fi fi-rr-id-badge mr-1"></i> Username / NIS</th>
                            <th class="py-2"><i class="fi fi-rr-user mr-1"></i> Nama Peserta</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($q_reset && mysqli_num_rows($q_reset) > 0) :
                            while ($r = mysqli_fetch_assoc($q_reset)) :
                                $nis_val  = htmlspecialchars($r['nis']);
                                $nama_val = htmlspecialchars($r['nama']);
                        ?>
                                <tr class="row-siswa">
                                    <td class="pl-3">
                                        <input type="checkbox" name="nis_check[]" value="<?= $nis_val ?>" class="chk-item custom-chk">
                                    </td>
                                    <td class="font-weight-600 text-dark col-username">
                                        <i class="fi fi-rr-key text-primary mr-1"></i> <?= $nis_val ?>
                                    </td>
                                    <td class="txt-bold-title col-nama">
                                        <?= $nama_val ?>
                                    </td>
                                </tr>
                            <?php
                            endwhile;
                        else :
                            ?>
                            <tr>
                                <td colspan="3" class="border-0">
                                    <div class="empty-state-container">
                                        <i class="fi fi-rr-info text-muted d-block mb-2" style="font-size: 32px; opacity: 0.5;"></i>
                                        <div class="font-weight-bold small">Tidak ada permintaan reset login siswa saat ini</div>
                                    </div>
                                </td>
                            </tr>
                        <?php
                        endif;
                        ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>

</div>

<script>
    // FITUR LIVE SEARCH
    function filterTableLive() {
        var input = document.getElementById("liveSearchInput");
        var filter = input.value.toLowerCase().trim();
        var rows = document.querySelectorAll("#resetTable tbody tr.row-siswa");

        rows.forEach(function(row) {
            var namaCell = row.querySelector(".col-nama");
            var nisCell = row.querySelector(".col-username");

            var namaText = namaCell ? namaCell.textContent.toLowerCase() : "";
            var nisText = nisCell ? nisCell.textContent.toLowerCase() : "";

            if (namaText.indexOf(filter) > -1 || nisText.indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    // TOGGLE CHECK ALL
    function toggleSelectAll(master) {
        var checkboxes = document.querySelectorAll('.chk-item');
        for (var i = 0; i < checkboxes.length; i++) {
            var parentRow = checkboxes[i].closest('tr');
            if (parentRow && parentRow.style.display !== "none") {
                checkboxes[i].checked = master.checked;
            }
        }
    }

    // SUBMIT RESET SELECTED DENGAN ALERT SAMA PERSIS HALAMAN SEBELUMNYA
    function submitResetSelected() {
        var checkboxes = document.querySelectorAll('.chk-item:checked');
        if (checkboxes.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Siswa!',
                text: 'Centang minimal 1 siswa untuk memproses reset login.',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-blue'
                },
                buttonsStyling: false
            });
            return;
        }

        Swal.fire({
            title: 'Reset Login Siswa?',
            text: 'Apakah Anda yakin ingin menyetujui reset login untuk ' + checkboxes.length + ' siswa terpilih?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Reset!',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup-lux',
                confirmButton: 'swal2-confirm-lux',
                cancelButton: 'swal2-cancel-lux'
            },
            buttonsStyling: false
        }).then(function(res) {
            if (res.isConfirmed) {
                document.getElementById('formResetLogin').submit();
            }
        });
    }

    $(document).ready(function() {
        <?php if (isset($_SESSION['sukses'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                html: '<?= $_SESSION['sukses'] ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-blue'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['sukses']);
        endif; ?>

        <?php if (isset($_SESSION['gagal'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                html: '<?= $_SESSION['gagal'] ?>',
                customClass: {
                    popup: 'swal2-popup-lux',
                    confirmButton: 'swal2-confirm-lux'
                },
                buttonsStyling: false
            });
        <?php unset($_SESSION['gagal']);
        endif; ?>
    });
</script>

<?php include '../../includes/footer.php'; ?>