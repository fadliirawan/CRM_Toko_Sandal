<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_role'])) {
    header("Location: /crm-php-sandal/public/login.php");
    exit();
}

function checkRole($role)
{
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != $role) {
        header("Location: /crm-php-sandal/public/login.php");
        exit();
    }
}

function redirectByRole($role)
{
    if ($role === 'admin') {
        header("Location: /crm-php-sandal/pages/admin/dashboard.php");
        exit();
    } elseif ($role === 'customer') {
        header("Location: /crm-php-sandal/pages/customer/dashboard.php");
        exit();
    } else {
        header("Location: /crm-php-sandal/public/login.php");
        exit();
    }
}
?>
