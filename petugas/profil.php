<?php
session_start();
include '../includes/config.php';

/** @var mysqli $conn */

// 1. Proteksi Halaman
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../login.php");
    exit;
}

// 2. Ambil Data Petugas
$id_user = $_SESSION['id_user'];
$query = mysqli_query($conn, "SELECT * FROM admin WHERE id_user = '$id_user'");
$data = mysqli_fetch_assoc($query);

// 3. LOGIC UPDATE PROFIL (Otomatis Tersimpan)
$pesan = "";
if (isset($_POST['update_profil'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $kontak = mysqli_real_escape_string($conn, $_POST['kontak']);
    $pass1 = $_POST['pass1'];
    $pass2 = $_POST['pass2'];

    // Update Dasar
    $sql_update = "UPDATE admin SET nama_lengkap = '$nama', email = '$kontak' WHERE id_user = '$id_user'";

    // Jika ganti password
    if (!empty($pass1)) {
        if ($pass1 === $pass2) {
            $password_baru = password_hash($pass1, PASSWORD_DEFAULT);
            $sql_update = "UPDATE admin SET nama_lengkap = '$nama', email = '$kontak', password = '$password_baru' WHERE id_user = '$id_user'";
        } else {
            $pesan = "error_pass";
        }
    }

    // Jika upload foto
    if ($_FILES['foto']['name'] != "") {
        $ekstensi = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nama_foto = "user_" . time() . "." . $ekstensi;
        move_uploaded_file($_FILES['foto']['tmp_name'], "../assets/img/users/" . $nama_foto);
        $sql_update = "UPDATE admin SET nama_lengkap = '$nama', email = '$kontak', foto = '$nama_foto' WHERE id_user = '$id_user'";
    }

    if (mysqli_query($conn, $sql_update)) {
        $pesan = "sukses";
        // Refresh data setelah update
        $query = mysqli_query($conn, "SELECT * FROM admin WHERE id_user = '$id_user'");
        $data = mysqli_fetch_assoc($query);
    }
}

include '../includes/sidebar_petugas.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic Profile | Smart Officer</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <!-- Flaticon UIcons Colorful -->
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-bold-rounded/css/uicons-bold-rounded.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --p-grad: linear-gradient(135deg, #FF3D68 0%, #FF8453 100%);
            /* Pink-Orange */
            --s-grad: linear-gradient(135deg, #4318FF 0%, #B298FE 100%);
            /* Blue-Purple */
            --g-grad: linear-gradient(135deg, #2DCE89 0%, #2DCECC 100%);
            /* Green-Teal */
            --bg-main: #F0F2F5;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-main);
            color: #1B2559;
        }

        .main-content {
            margin-left: 280px;
            padding: 100px 30px 40px;
        }

        /* NEUMORPHIC GLASS CARD */
        .card-luxe {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border-radius: 35px;
            border: 1px solid #ffffff;
            box-shadow: 20px 20px 60px #d9dadb, -20px -20px 60px #ffffff;
            overflow: hidden;
            transition: 0.4s;
        }

        /* COLORFUL ICONS BOX */
        .icon-circle {
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            margin-right: 15px;
            color: white;
            font-size: 20px;
        }

        .bg-gradient-pink {
            background: var(--p-grad);
            box-shadow: 0 5px 15px rgba(255, 61, 104, 0.3);
        }

        .bg-gradient-blue {
            background: var(--s-grad);
            box-shadow: 0 5px 15px rgba(67, 24, 255, 0.3);
        }

        .bg-gradient-green {
            background: var(--g-grad);
            box-shadow: 0 5px 15px rgba(45, 206, 137, 0.3);
        }

        /* PROFILE STYLE */
        .profile-cover {
            height: 180px;
            background: url('https://images.unsplash.com/photo-1614850523296-e84529ecad42?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
        }

        .avatar-wrapper {
            width: 150px;
            height: 150px;
            margin: -75px auto 20px;
            position: relative;
        }

        .avatar-img {
            width: 100%;
            height: 100%;
            border-radius: 50px;
            border: 8px solid white;
            object-fit: cover;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        /* FORM INPUTS */
        .form-luxe-input {
            background: #F4F7FE;
            border: 2px solid transparent;
            border-radius: 18px;
            padding: 15px 20px;
            font-weight: 700;
            color: #1B2559;
            transition: 0.3s;
        }

        .form-luxe-input:focus {
            background: white;
            border-color: #4318FF;
            box-shadow: 0 10px 20px rgba(67, 24, 255, 0.05);
        }

        label {
            font-weight: 800;
            color: #A3AED0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-left: 10px;
        }

        .btn-update {
            background: var(--s-grad);
            border: none;
            border-radius: 20px;
            padding: 15px 40px;
            font-weight: 800;
            color: white;
            box-shadow: 0 10px 25px rgba(67, 24, 255, 0.3);
            width: 100%;
            transition: 0.3s;
        }

        .btn-update:hover {
            transform: scale(1.02);
            color: white;
        }
    </style>
</head>

<body>

    <div class="main-content">
        <!-- NOTIFIKASI SWAL -->
        <?php if ($pesan == "sukses"): ?>
            <script>
                Swal.fire('Berhasil!', 'Profil kamu sudah terupdate, makin keren!', 'success');
            </script>
        <?php elseif ($pesan == "error_pass"): ?>
            <script>
                Swal.fire('Waduh!', 'Password konfirmasi tidak cocok nih.', 'error');
            </script>
        <?php endif; ?>

        <div class="container-fluid">
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="row">
                    <!-- KIRI: KARTU IDENTITAS -->
                    <div class="col-lg-4">
                        <div class="card-luxe mb-4">
                            <div class="profile-cover"></div>
                            <div class="avatar-wrapper">
                                <?php
                                $foto_path = (!empty($data['foto']) && file_exists("../assets/img/users/" . $data['foto']))
                                    ? "../assets/img/users/" . $data['foto']
                                    : "https://ui-avatars.com/api/?name=" . urlencode($data['nama_lengkap']) . "&background=4318FF&color=fff&size=200";
                                ?>
                                <img src="<?= $foto_path ?>" class="avatar-img" id="display-foto">
                                <label for="upload_foto" style="position: absolute; bottom: 0; right: 0; cursor: pointer;">
                                    <div class="bg-gradient-pink p-2 rounded-circle shadow">
                                        <i class="fi fi-sr-camera text-white" style="font-size: 20px;"></i>
                                    </div>
                                </label>
                                <input type="file" id="upload_foto" name="foto" style="display:none">
                            </div>

                            <div class="text-center px-4 pb-5">
                                <h3 class="font-weight-800 mb-0"><?= $data['nama_lengkap'] ?></h3>
                                <p class="text-muted font-weight-bold">@<?= $data['username'] ?></p>

                                <div class="d-flex align-items-center justify-content-center mt-4 p-3 rounded-pill shadow-sm" style="background: white;">
                                    <div class="icon-circle bg-gradient-green m-0" style="width:30px; height:30px; font-size:12px;">
                                        <i class="fi fi-sr-badge-check"></i>
                                    </div>
                                    <span class="ml-2 font-weight-800 small">Verified Official Officer</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- KANAN: FORM EDIT WARNA-WARNI -->
                    <div class="col-lg-8">
                        <div class="card-luxe p-5">
                            <div class="d-flex align-items-center mb-5">
                                <div class="icon-circle bg-gradient-blue" style="width: 60px; height: 60px; border-radius: 20px;">
                                    <i class="fi fi-sr-settings-sliders" style="font-size: 24px;"></i>
                                </div>
                                <div>
                                    <h4 class="font-weight-800 mb-0">Edit Personal Profile</h4>
                                    <p class="text-muted mb-0">Ubah info datamu biar selalu update!</p>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fi fi-sr-id-badge text-primary mr-2"></i>
                                        <label class="m-0">Nama Lengkap</label>
                                    </div>
                                    <input type="text" name="nama" class="form-control form-luxe-input" value="<?= $data['nama_lengkap'] ?>">
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fi fi-sr-at text-danger mr-2"></i>
                                        <label class="m-0">Username (ID)</label>
                                    </div>
                                    <input type="text" class="form-control form-luxe-input" value="<?= $data['username'] ?>" readonly>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fi fi-sr-envelope text-success mr-2"></i>
                                    <label class="m-0">Email / Kontak Kerja</label>
                                </div>
                                <input type="email" name="kontak" class="form-control form-luxe-input" value="<?= isset($data['email']) ? $data['email'] : '' ?>" placeholder="nama@luxury.com">
                            </div>

                            <div class="p-4 mt-5 rounded-xl shadow-sm" style="background: rgba(67, 24, 255, 0.03); border: 2px dashed #B298FE; border-radius: 25px;">
                                <h6 class="font-weight-800 mb-4 d-flex align-items-center">
                                    <i class="fi fi-sr-lock text-warning mr-2"></i> Keamanan Akun
                                </h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Password Baru</label>
                                        <input type="password" name="pass1" class="form-control form-luxe-input" placeholder="••••••••">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Konfirmasi Password</label>
                                        <input type="password" name="pass2" class="form-control form-luxe-input" placeholder="••••••••">
                                    </div>
                                </div>
                                <small class="text-muted">*Kosongkan jika tidak ingin mengubah password.</small>
                            </div>

                            <div class="mt-5">
                                <button type="submit" name="update_profil" class="btn btn-update">
                                    <i class="fi fi-sr-disk mr-2"></i> SIMPAN SEMUA PERUBAHAN
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Preview foto instan
        document.getElementById('upload_foto').onchange = function(evt) {
            const [file] = this.files
            if (file) {
                document.getElementById('display-foto').src = URL.createObjectURL(file)
            }
        }
    </script>
</body>

</html>