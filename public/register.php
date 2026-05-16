<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$notif = ""; // tempat menyimpan alert

if (isset($_POST['register'])) {

    $name     = mysqli_real_escape_string($conn, $_POST['name']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password_hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $role     = "customer"; // otomatis jadi customer
    $address  = "";

    // Cek apakah email sudah dipakai
    $cek = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
    if (mysqli_num_rows($cek) > 0) {
        $notif = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Gagal!</strong> Email sudah digunakan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
    } else {

        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO users (name, email, password, role, address) VALUES (?, ?, ?, ?, ?)'
        );

        mysqli_stmt_bind_param($stmt, 'sssss',
            $name,
            $email,
            $password_hash,
            $role,
            $address
        );

        if (mysqli_stmt_execute($stmt)) {

            // AUTO LOGIN setelah register
            $newId = mysqli_insert_id($conn);
            $_SESSION['user_id'] = $newId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = $role;

            // Notifikasi sukses modern
            echo "<script>
                    setTimeout(function(){
                        window.location='/pages/customer/dashboard.php';
                    },1000);
                  </script>";

            $notif = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Berhasil!</strong> Akun Anda dibuat. Mengalihkan ke dashboard...
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';

        } else {
            $notif = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Gagal!</strong> Terjadi kesalahan saat membuat akun.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Register - Aminah Jaya</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="col-md-5 mx-auto card p-4 shadow-sm">

        <h4 class="text-center mb-3">Registration</h4>

        <?= $notif ?> <!-- tampilkan notifikasi -->

        <form method="POST">

            <div class="mb-3">
                <label>Nama Lengkap</label>
                <input type="text"
                       name="name"
                       class="form-control"
                       required>
            </div>

            <div class="mb-3">
                <label>Email</label>
                <input type="email"
                       name="email"
                       class="form-control"
                       required>
            </div>

            <div class="mb-3">
                <label>Password</label>
                <input type="password"
                       name="password"
                       class="form-control"
                       required>
            </div>

            <button name="register"
                    class="btn btn-success w-100">
                Register
            </button>

        </form>

        <div class="text-center mt-3">
            <small>
                Sudah punya akun?
                <a href="login.php">Login</a>
            </small>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>