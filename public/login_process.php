<?php
session_start();
include_once '../includes/config.php';

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

$query = $conn->prepare("SELECT * FROM users WHERE email = ? AND password = ? LIMIT 1");
$query->bind_param("ss", $email, $password);
$query->execute();
$result = $query->get_result();

if ($row = $result->fetch_assoc()) {
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['user_role'] = $row['role'];
    $_SESSION['email'] = $row['email'];

    if ($row['role'] === 'admin') {
        header("Location: /crm-php-sandal/pages/admin/dashboard.php");
    } else {
        header("Location: /crm-php-sandal/pages/customer/dashboard.php");
    }
    exit();
} else {
    echo "<script>alert('email atau password salah!'); window.location.href='login.php';</script>";
}
?>