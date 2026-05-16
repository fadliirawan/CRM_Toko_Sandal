<?php
require_once __DIR__ . '/../config/config.php';

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            $_SESSION['user_role'] = $row['role'];
            if ($row['role'] == 'admin') {
                header('Location: ../pages/admin/dashboard.php');
            } else {
                header('Location: ../pages/customer/dashboard.php');
            }
            exit();
        } else {
            $error = 'Password salah!';
        }
    } else {
        $error = 'Email tidak ditemukan!';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Login - Aminah Jaya</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        .password-wrapper {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-2%);
            cursor: pointer;
            user-select: none;
            font-size: 14px;
            color: #0d6efd;
        }
    </style>
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="col-md-4 mx-auto card p-4 shadow-sm">

        <h4 class="text-center mb-3">Login</h4>

        <?php
        if (isset($error)) {
            echo "<div class='alert alert-danger'>{$error}</div>";
        }
        ?>

        <form method="POST">

            <div class="mb-3">
                <label>Email</label>
                <input type="email"
                       name="email"
                       class="form-control"
                       required>
            </div>

            <div class="mb-3 password-wrapper">
                <label>Password</label>
                <input type="password"
                       name="password"
                       id="password"
                       class="form-control"
                       required>

                <span class="toggle-password" onclick="togglePassword()">Show</span>
            </div>

            <button name="login" class="btn btn-primary w-100">
                Login
            </button>

        </form>

        <div class="text-center mt-3">
            <small>
                Belum punya akun?
                <a href="register.php">Register</a>
            </small>
        </div>

    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");
    const toggle = document.querySelector(".toggle-password");

    if (password.type === "password") {
        password.type = "text";
        toggle.textContent = "Hide";
    } else {
        password.type = "password";
        toggle.textContent = "Show";
    }
}
</script>

</body>
</html>