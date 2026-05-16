<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

/* =====================
   DATA STATISTIK
===================== */
$prod_count = 0;
$cust_count = 0;
$trans_count = 0;
$omzet = 0;

$r = mysqli_query($conn, "SELECT COUNT(*) c FROM products");
if ($r) $prod_count = mysqli_fetch_assoc($r)['c'];

$r = mysqli_query($conn, "SELECT COUNT(*) c FROM users WHERE role='customer'");
if ($r) $cust_count = mysqli_fetch_assoc($r)['c'];

$r = mysqli_query($conn, "SELECT COUNT(*) c FROM transactions");
if ($r) $trans_count = mysqli_fetch_assoc($r)['c'];

$r = mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) s FROM transactions");
if ($r) $omzet = mysqli_fetch_assoc($r)['s'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Admin - Aminah Jaya</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
.small-box h3 { font-size: 30px; }
.small-box p { font-size: 16px; }
.card { border-radius: 12px; }
</style>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<!-- ================= NAVBAR ================= -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a>
        </li>
    </ul>

    <ul class="navbar-nav ms-auto">
        <li class="nav-item">
            <a href="../../public/logout.php" class="nav-link text-danger fw-bold">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</nav>

<!-- ================= SIDEBAR ================= -->
<aside class="main-sidebar sidebar-light-primary elevation-4">
    <a href="dashboard.php" class="brand-link text-center">
        <span class="brand-text fw-bold">Aminah Jaya</span>
    </a>
    <div class="sidebar">
        <nav class="mt-3">
            <ul class="nav nav-pills nav-sidebar flex-column">
                <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="nav-icon fas fa-chart-line"></i><p>Dashboard</p></a></li>
                <li class="nav-item"><a href="products.php" class="nav-link"><i class="nav-icon fas fa-box"></i><p>Produk</p></a></li>
                <li class="nav-item"><a href="transactions.php" class="nav-link"><i class="nav-icon fas fa-shopping-cart"></i><p>Transaksi</p></a></li>
                <li class="nav-item"><a href="reports.php" class="nav-link"><i class="nav-icon fas fa-file-invoice-dollar"></i><p>Laporan Penjualan</p></a></li>
                <li class="nav-item"><a href="ratings.php" class="nav-link"><i class="nav-icon fas fa-star"></i><p>Rating</p></a></li>
                <li class="nav-item"><a href="../customer/feedback_list.php" class="nav-link"><i class="nav-icon fas fa-comments"></i><p>Keluhan</p></a></li>
                <li class="nav-item"><a href="feedback_reports.php" class="nav-link"><i class="nav-icon fas fa-file-alt"></i><p>Laporan Keluhan</p></a></li>
                <li class="nav-item"><a href="ratings_reports.php" class="nav-link"><i class="nav-icon fas fa-chart-bar"></i><p>Laporan Rating</p></a></li>
                <li class="nav-item"><a href="laporan_pembelian_customer.php" class="nav-link"><i class="nav-icon fas fa-chart-bar"></i><p>Laporan Pembelian Custommer</p></a></li>
            </ul>
        </nav>
    </div>
</aside>

<!-- ================= CONTENT ================= -->
<div class="content-wrapper">
<section class="content-header">
    <div class="container-fluid"><h1 class="fw-bold">Dashboard Admin</h1></div>
</section>

<section class="content">
<div class="container-fluid">

<!-- STAT BOX -->
<div class="row">
<div class="col-lg-3 col-6"><div class="small-box bg-info"><div class="inner"><h3><?= $prod_count ?></h3><p>Total Produk</p></div><div class="icon"><i class="fas fa-box"></i></div></div></div>
<div class="col-lg-3 col-6"><div class="small-box bg-success"><div class="inner"><h3><?= $cust_count ?></h3><p>Customer</p></div><div class="icon"><i class="fas fa-users"></i></div></div></div>
<div class="col-lg-3 col-6"><div class="small-box bg-warning"><div class="inner"><h3><?= $trans_count ?></h3><p>Transaksi</p></div><div class="icon"><i class="fas fa-receipt"></i></div></div></div>
<div class="col-lg-3 col-6"><div class="small-box bg-danger"><div class="inner"><h3>Rp <?= number_format($omzet,0,',','.') ?></h3><p>Omzet</p></div><div class="icon"><i class="fas fa-money-bill-wave"></i></div></div></div>
</div>

<!-- TRANSAKSI TERBARU -->
<div class="card mt-4">
    <div class="card-header bg-primary text-white"><h5 class="mb-0">Transaksi Terbaru</h5></div>
    <div class="card-body">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Customer</th>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $trx = mysqli_query($conn,"
                SELECT t.date, u.name AS customer, p.name AS product, d.quantity, (d.quantity*d.price) AS total
                FROM transactions t
                JOIN users u ON t.user_id=u.id
                JOIN detail_transactions d ON d.transaction_id = t.id
                JOIN products p ON d.product_id = p.id
                ORDER BY t.id DESC, d.id ASC
                LIMIT 5
            ");
            while($t = mysqli_fetch_assoc($trx)){
                echo "<tr>
                        <td>{$t['date']}</td>
                        <td>{$t['customer']}</td>
                        <td>{$t['product']}</td>
                        <td>{$t['quantity']}</td>
                        <td>Rp ".number_format($t['total'],0,',','.')."</td>
                      </tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

</div>
</section>
</div>

</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>