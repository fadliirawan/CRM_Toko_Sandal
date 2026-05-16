<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('customer');

$user_id = $_SESSION['user_id'] ?? 0;

/* DATA USER */
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* TOTAL TRANSAKSI */
$trx = $conn->prepare("SELECT COUNT(*) AS total FROM transactions WHERE user_id = ?");
$trx->bind_param("i", $user_id);
$trx->execute();
$totalTransaksi = $trx->get_result()->fetch_assoc()['total'] ?? 0;

/* TOTAL FEEDBACK */
$fb = $conn->prepare("SELECT COUNT(*) AS total FROM feedback WHERE user_id = ?");
$fb->bind_param("i", $user_id);
$fb->execute();
$totalFeedback = $fb->get_result()->fetch_assoc()['total'] ?? 0;

/* TOTAL & RATA-RATA RATING */
$ratingQ = $conn->prepare("
    SELECT COUNT(*) AS total_rating, AVG(rating) AS avg_rating
    FROM ratings WHERE user_id = ?
");
$ratingQ->bind_param("i", $user_id);
$ratingQ->execute();
$ratingData = $ratingQ->get_result()->fetch_assoc();

$totalRating = $ratingData['total_rating'] ?? 0;
$avgRating   = number_format($ratingData['avg_rating'] ?? 0, 1);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Customer</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
body { background:#f4f6f9; font-family:'Segoe UI', Arial, sans-serif; }
.sidebar { width:230px; height:100vh; background:linear-gradient(180deg,#2c3e50,#34495e); position:fixed; color:white; padding-top:20px; }
.sidebar h2 { text-align:center; color:#f1c40f; margin-bottom:30px; }
.sidebar a { display:flex; align-items:center; gap:10px; color:white; padding:12px 22px; text-decoration:none; transition:.2s; }
.sidebar a:hover { background:#3d566e; }
.main { margin-left:250px; padding:30px; }
.welcome-card { background:linear-gradient(135deg,#3498db,#6dd5fa); color:white; border-radius:16px; padding:25px; margin-bottom:25px; box-shadow:0 8px 20px rgba(0,0,0,0.15); }
.stat-box { background:white; border-radius:16px; padding:22px; box-shadow:0 6px 15px rgba(0,0,0,0.08); transition:.25s; position:relative; overflow:hidden; }
.stat-box:hover { transform:translateY(-4px); }
.stat-icon { font-size:28px; opacity:.15; position:absolute; right:18px; bottom:14px; }
.stat-box h3 { font-size:14px; color:#555; margin-bottom:6px; }
.stat-number { color:#000; font-size:32px; font-weight:bold; margin:0; }
.star { color:#f5c518; font-size:20px; }
.info-card { background:white; border-radius:16px; padding:25px; box-shadow:0 6px 15px rgba(0,0,0,0.08); margin-top:20px; }
.info-card ul li { margin-bottom:8px; }
</style>
</head>

<body>

<div class="sidebar">
    <h2>Aminah Jaya</h2>
    <a href="profile.php"><i class="fas fa-user"></i> Profil Saya</a>
    <a href="rating.php"><i class="fas fa-shopping-cart"></i> Rating</a>
    <a href="feedback.php"><i class="fas fa-comments"></i> Keluhan</a>
    <a href="ratings_product.php"><i class="fas fa-star"></i> Penilaian Produk</a>
    <a href="../../public/logout.php" class="text-danger fw-bold">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</div>

<div class="main">

    <div class="welcome-card">
        <h3>Selamat Datang, <?= htmlspecialchars($user['name']); ?></h3>
        <p class="mb-0">Pantau aktivitas transaksi, keluhan, dan rating Anda di sini.</p>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-box">
                <h3>Total Transaksi</h3>
                <p class="stat-number"><?= $totalTransaksi; ?></p>
                <i class="fas fa-receipt stat-icon"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box">
                <h3>Keluhan Dikirim</h3>
                <p class="stat-number"><?= $totalFeedback; ?></p>
                <i class="fas fa-comment-dots stat-icon"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box">
                <h3>Total Rating</h3>
                <p class="stat-number"><?= $totalRating; ?></p>
                <i class="fas fa-star stat-icon"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box">
                <h3>Rata-rata Rating</h3>
                <p class="stat-number"><?= $avgRating; ?> <span class="star">★</span></p>
                <i class="fas fa-chart-line stat-icon"></i>
            </div>
        </div>
    </div>

    <div class="info-card">
        <h4>Ringkasan Aktivitas Anda</h4>
        <ul class="mt-3">
            <li>Anda telah melakukan <strong><?= $totalTransaksi; ?></strong> transaksi</li>
            <li>Mengirim <strong><?= $totalFeedback; ?></strong> keluhan</li>
            <li>Memberikan <strong><?= $totalRating; ?></strong> rating produk</li>
            <li>Rata-rata penilaian Anda <strong><?= $avgRating; ?> ★</strong></li>
        </ul>
        <p class="mt-2 text-muted">
            Jika memberikan keluhan & rating  pertama kali mendapatkan kupon 10%. Kelipatan 10 aktivitas akan mendapatkan voucher Rp 50.000.
        </p>
    </div>

</div>

</body>
</html>