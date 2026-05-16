<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('customer');

$uid = $_SESSION['user_id'];

$rewardCoupon  = null;
$rewardVoucher = null;

// SUBMIT FEEDBACK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {

    $text = trim($_POST['message'] ?? '');

    if ($text != '') {
        // Insert feedback dengan kolom date otomatis NOW()
        $stmt = mysqli_prepare($conn, "INSERT INTO feedback (user_id, message, date) VALUES (?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, "is", $uid, $text);
        mysqli_stmt_execute($stmt);

        // Cek kupon feedback pertama
        $cekKuponFb = mysqli_query($conn,"
            SELECT id FROM coupons 
            WHERE user_id='$uid' AND description LIKE '%feedback%'
        ");

        if (mysqli_num_rows($cekKuponFb) == 0) {
            $kode = 'FDB10-' . strtoupper(substr(md5(time()),0,5));
            $expired = date('Y-m-d', strtotime('+1 day'));

            $stmt = mysqli_prepare($conn, "
                INSERT INTO coupons (user_id, code, discount, expired_date, description)
                VALUES (?, ?, 10, ?, 'Kupon dari feedback pertama')
            ");
            mysqli_stmt_bind_param($stmt, "iss", $uid, $kode, $expired);
            mysqli_stmt_execute($stmt);

            $rewardCoupon = [
                'code'=>$kode,
                'discount'=>10,
                'expired'=>$expired
            ];
        }

        // Hitung total aktivitas rating + feedback
        $q = mysqli_query($conn,"
            SELECT 
              (SELECT COUNT(*) FROM ratings WHERE user_id='$uid') +
              (SELECT COUNT(*) FROM feedback WHERE user_id='$uid') AS total
        ");
        $total = (int)mysqli_fetch_assoc($q)['total'];

        // Voucher kelipatan 10
        if ($total % 10 == 0) {
            $kode = 'LOYAL50-' . strtoupper(substr(md5(time()),0,5));
            $expired = date('Y-m-d', strtotime('+4 day'));

            $stmt = mysqli_prepare($conn, "
                INSERT INTO vouchers (user_id, code, amount, expired_date, description)
                VALUES (?, ?, 50000, ?, 'Voucher loyal (kelipatan 10 aktivitas)')
            ");
            mysqli_stmt_bind_param($stmt, "iss", $uid, $kode, $expired);
            mysqli_stmt_execute($stmt);

            $rewardVoucher = [
                'code'=>$kode,
                'amount'=>50000,
                'expired'=>$expired
            ];
        }
    }
}

// Ambil semua feedback user
$res = mysqli_query($conn,
    'SELECT * FROM feedback 
     WHERE user_id=' . intval($uid) . ' 
     ORDER BY date DESC'
);
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Keluhan Customer</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.feedback-header {
    background: linear-gradient(135deg, #0d6efd, #0a58ca);
    color: white;
    padding: 20px;
    border-radius: 10px;
}
.feedback-card {
    border-left: 5px solid #0d6efd;
}
.reply-box {
    background: #f8f9fa;
    border-left: 4px solid #198754;
}
</style>
</head>
<body class="bg-light">

<div class="container my-4">

    <!-- HEADER -->
    <div class="feedback-header mb-4 shadow-sm">
        <h4 class="mb-1">Keluhan Customer</h4>
        <small>Sampaikan keluhan, kritik & saran Anda untuk meningkatkan layanan</small>
    </div>

    <!-- ALERT KUPOUN / VOUCHER LANGSUNG -->
    <?php if ($rewardCoupon): ?>
        <div class="alert alert-success mt-2">
            <h6>🎉 Kupon Anda</h6>
            Kode: <strong><?= htmlspecialchars($rewardCoupon['code']) ?></strong><br>
            Diskon <?= $rewardCoupon['discount'] ?>%<br>
            Berlaku sampai <?= date('d-m-Y', strtotime($rewardCoupon['expired'])) ?>
        </div>
    <?php endif; ?>

    <?php if ($rewardVoucher): ?>
        <div class="alert alert-warning mt-2">
            <h6>🎁 Voucher Anda</h6>
            Kode: <strong><?= htmlspecialchars($rewardVoucher['code']) ?></strong><br>
            Nominal Rp<?= number_format($rewardVoucher['amount']) ?><br>
            Berlaku sampai <?= date('d-m-Y', strtotime($rewardVoucher['expired'])) ?>
        </div>
    <?php endif; ?>

    <!-- FORM INPUT -->
    <div class="card shadow mb-4">
        <div class="card-header bg-white fw-bold">Tulis Keluhan</div>
        <div class="card-body">
            <form method="post">
                <textarea name="message"
                          class="form-control mb-3"
                          rows="4"
                          placeholder="Tuliskan pengalaman, kritik, atau saran Anda..."
                          required></textarea>
                <div class="text-end">
                    <button class="btn btn-primary px-4">Kirim Keluhan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- LIST FEEDBACK -->
    <h5 class="mb-3">Riwayat Keluhan</h5>
    <?php if (mysqli_num_rows($res) == 0): ?>
        <div class="alert alert-info">Belum ada keluhan yang dikirim.</div>
    <?php endif; ?>

    <?php while ($f = mysqli_fetch_assoc($res)): ?>
        <?php $feedbackDate = $f['date'] ?? ''; ?>
        <div class="card mb-3 shadow-sm feedback-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted"><?= htmlspecialchars(date('d-m-Y', strtotime($feedbackDate))) ?></small>
                    <?php if (!empty($f['reply'])): ?>
                        <span class="badge bg-success">✔ Sudah Ditanggapi</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">⏳ Menunggu Tanggapan</span>
                    <?php endif; ?>
                </div>
                <p class="mt-2 mb-2"><?= nl2br(htmlspecialchars($f['message'])) ?></p>
                <?php if (!empty($f['reply'])): ?>
                    <div class="reply-box p-3 rounded mt-2">
                        <strong>Balasan Admin:</strong><br>
                        <?= nl2br(htmlspecialchars($f['reply'])) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endwhile; ?>

    <a href="dashboard.php" class="btn btn-secondary mt-3">Kembali</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>