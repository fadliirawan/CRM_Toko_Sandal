<?php
include __DIR__ . "/../config/config.php";

if (isset($_POST['reset'])) {
    $email = $_POST['email'];
    $new_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if (mysqli_num_rows($cek) > 0) {
        mysqli_query($conn, "
            UPDATE users 
            SET password = '$new_password' 
            WHERE email = '$email'
        ");
        $msg = "Password berhasil direset";
    } else {
        $msg = "Email tidak ditemukan";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
</head>
<body>

<h2>Reset Password (Tanpa Login)</h2>

<?php if (isset($msg)) echo "<p>$msg</p>"; ?>

<form method="post">
    <label>Email</label><br>
    <input type="email" name="email" required><br><br>

    <label>Password Baru</label><br>
    <input type="password" name="password" required><br><br>

    <button type="submit" name="reset">Reset Password</button>
</form>

</body>
</html>